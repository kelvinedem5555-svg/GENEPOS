<template>
    <div class="w-95vw flex flex-col h-95vh shadow-lg md:w-[60vw] lg:w-[40vw] md:h-[60vh] ns-box">
        <div class="header ns-box-header border-b flex justify-between p-2 items-center">
            <h3>{{ __( 'Product / Service' ) }}</h3>
            <div>
                <ns-close-button @click="close()"></ns-close-button>
            </div>
        </div>
        <div class="ns-box-body p-2 flex-auto overflow-y-auto">
            <div class="h-full w-full flex justify-center items-center" v-if="! loaded">
                <ns-spinner></ns-spinner>
            </div>
            <template v-if="loaded">
                <template v-for="( field, key ) of fields">
                    <ns-field v-if="( field.show && field.show( form ) ) || ! field.show" :key="key" :field="field"></ns-field>
                </template>
            </template>
        </div>
        <div class="ns-box-footer border-t flex justify-between p-2">
            <div></div>
            <div>
                <ns-button @click="addProduct()" type="info">{{ __( 'Create' ) }}</ns-button>
            </div>
        </div>
    </div>
</template>
<script lang="ts">
import { __ } from '~/libraries/lang';
import FormValidation from '~/libraries/form-validation';
import popupResolver from '~/libraries/popup-resolver';
import popupCloser from '~/libraries/popup-closer';
import { forkJoin } from 'rxjs';
import { nsSnackBar } from '~/bootstrap';

declare const POS;

export default {
    name: 'ns-pos-quick-product-popup',
    props: [ 'popup', 'barcode', 'productName' ],
    methods: {
        __,
        popupCloser,
        popupResolver,

        close() {
            this.popupResolver( false );
        },

        async addProduct() {
            
            const extractedFields   =   this.validation.extractFields( this.fields );
            const fields =   this.fields.filter( field => typeof field.show === 'undefined' || ( typeof field.show === 'function' && field.show( extractedFields ) ) );
            const valid =   this.validation.validateFields( fields );

            if ( ! valid ) {
                return nsSnackBar.error( __( 'Unable to proceed. The form is not valid.' ) );
            }

            console.log( valid, extractedFields );

            let product       =   this.validation.extractFields( fields );

            /**
             * When a barcode is provided, the product is first saved
             * to the catalog so that the next scan finds it. Existing
             * products are never touched.
             */
            if ( product.barcode ) {
                try {
                    await this.persistProduct( product );
                } catch ( exception ) {
                    return nsSnackBar.error( exception?.message || __( 'Unable to save the product to the catalog.' ) );
                }
            }
            
            product.$original   =   () => {
                return {
                    stock_management: 'disabled',
                    category_id: 0,
                    tax_group: this.tax_groups.filter( taxGroup => parseInt( taxGroup.id ) === parseInt( product.tax_group_id ) )[0],
                    tax_group_id: product.tax_group_id,
                    tax_type: product.tax_type
                }
            }

            if ( product.product_type === 'product' ) {
                product.unit_name           =   this.units.filter( unit => unit.id === product.unit_id )[0].name;
                product.quantity            =   parseFloat( product.quantity );
                product.unit_price          =   parseFloat( product.unit_price );
                product.mode                =   'custom';
                product.price_gross         =   product.unit_price;
                product.price_net           =   product.unit_price;
                product.tax_value           =   0;
            } else {
                product.unit_name   =   __( 'N/A' );
                product.unit_price  =   0;
                product.quantity    =   1; // it's always 1
            }

            const quantities        =   await POS.defineQuantities( product, this.units );
            product.$quantities     =   () => quantities;

            /**
             * we initially need to compute the product
             * tax before adding that to the cart.
             */
            product     =   POS.computeProductTax( product );
            
            POS.addToCart( product );

            this.close();
        },

        persistProduct( product ) {
            const barcode       =   String( product.barcode ).trim();
            const barcodeType   =   barcode.length === 8 ? 'ean8' : ( barcode.length === 13 ? 'ean13' : ( barcode.length === 12 ? 'upca' : 'code128' ) );
            const unit          =   this.units.find( unit => unit.id === product.unit_id );
            const unitGroup     =   unit?.group_id || 1;

            return new Promise( ( resolve, reject ) => {
                nsHttpClient.post( '/api/products', {
                    name: product.name,
                    variations: [{
                        '$primary': true,
                        identification: {
                            category_id: this.category_id || 0,
                            name: product.name,
                            barcode,
                            barcode_type: barcodeType,
                            type: 'materialized',
                            status: 'available',
                            /**
                             * Quick-created items sell freely: a cashier
                             * scanning a new product must never be blocked
                             * by "not enough stock". Stock tracking can be
                             * enabled later from the product edit page.
                             */
                            stock_management: 'disabled',
                            pinned: 0,
                            description: '',
                        },
                        groups: {},
                        units: {
                            unit_group: unitGroup,
                            selling_group: [{
                                unit_id: product.unit_id,
                                sale_price_edit: parseFloat( product.unit_price ),
                                wholesale_price_edit: parseFloat( product.unit_price ),
                                quantity: parseFloat( product.quantity ),
                                convert_unit_id: '',
                                visible: 1,
                                low_quantity: 0,
                                stock_alert_enabled: 0,
                            }],
                        },
                        expiracy: { expires: false, on_expiration: 'prevent_sales' },
                        taxes: {
                            tax_group_id: product.tax_group_id || null,
                            tax_type: product.tax_type || 'exclusive',
                        },
                        images: [],
                    }],
                }).subscribe({ next: resolve, error: reject });
            } );
        },

        loadData() {
            this.loaded     =   false;

            forkJoin(
                nsHttpClient.get( `/api/units` ),
                nsHttpClient.get( `/api/taxes/groups` ),
                nsHttpClient.get( `/api/crud/ns.products-categories?page=1&per_page=1` ),
            ).subscribe({
                next: ( result ) => {
                    // ..
                    this.units          =   result[0];
                    this.tax_groups     =   result[1];
                    this.category_id    =   result[2]?.data?.[0]?.id || 0;

                    this.fields.filter( field => {
                        if ( field.name === 'tax_group_id' ) {
                            field.options   =   result[1].map( group => {
                                return {
                                    label: group.name,
                                    value: group.id,
                                }
                            });

                            // if we have at least one tax group, this latest is selected by default.
                            if ( result[1].length > 0 && result[1][0].id !== undefined ) {
                                field.value = result[1][0].id || this.options.ns_pos_tax_group;
                            }
                        }

                        if ( field.name === 'tax_type' ) {
                            field.value = this.options.tax_type || 'inclusive';
                        }

                        if ( field.name === 'unit_id' ) {
                            if ( ! [ 0, null, undefined ].includes( this.options.ns_pos_quick_product_default_unit ) ) {
                                field.value     =   this.options.ns_pos_quick_product_default_unit;
                            }

                            field.options   =   result[0].map( unit => {
                                return {
                                    label: unit.name,
                                    value: unit.id,
                                }
                            })
                        }
                    });

                    this.buildForm();
                },
                error: ( error ) => {
                    // ..
                }
            })
        },

        buildForm() {
            this.fields     =   this.validation.createFields( this.fields );
            this.loaded     =   true;

            setTimeout(() => {
                this.$el.querySelector( '#name' ).select();
            }, 100);
        }
    },
    computed: {
        form() {
            return this.validation.extractFields( this.fields );
        }
    },
    data() {
        return {
            units: [],
            category_id: 0,
            options: POS.options.getValue(),
            tax_group: {},
            loaded: false,
            validation: new FormValidation,
            fields: [
                {
                    label: __( 'Barcode' ),
                    name: 'barcode',
                    type: 'text',
                    description: __( 'Scan or type the barcode of the item. When provided, the product is saved to the catalog.' ),
                    value: this.barcode || '',
                }, {
                    label: __( 'Name' ),
                    name: 'name',
                    type: 'text',
                    description: __( 'Provide a unique name for the product.' ),
                    validation: 'required',
                    value: this.productName || '',
                }, {
                    label: __( 'Product Type' ),
                    name: 'product_type',
                    type: 'select',
                    description: __( 'Define the product type.' ),
                    options: [{
                        label: __( 'Normal' ),
                        value: 'product',
                    }, {
                        label: __( 'Dynamic' ),
                        value: 'dynamic',
                    }],
                    value: 'product',
                    validation: 'required',
                }, {
                    label: __( 'Rate' ),
                    name: 'rate',
                    type: 'text',
                    description: __( 'In case the product is computed based on a percentage, define the rate here.' ),
                    validation: 'required',
                    show( form ) {
                        return form.product_type === 'dynamic';
                    }
                }, {
                    label: __( 'Unit Price' ),
                    name: 'unit_price',
                    type: 'text',
                    description: __( 'Define what is the sale price of the item.' ),
                    validation: 'required',
                    value: 0,
                    show( form ) {
                        return form.product_type === 'product';
                    }
                }, {
                    label: __( 'Quantity' ),
                    name: 'quantity',
                    type: 'text',
                    value: 1,
                    description: __( 'Set the quantity of the product.' ),
                    validation: 'required',
                    show( form ) {
                        return form.product_type === 'product';
                    }
                }, {
                    label: __( 'Unit' ),
                    name: 'unit_id',
                    type: 'select',
                    options: [
                        // ...
                    ],
                    description: __( 'Assign a unit to the product.' ),
                    validation: 'required',  
                    show( form ) {
                        return form.product_type === 'product';
                    }                  
                }, {
                    label: __( 'Tax Type' ),
                    name: 'tax_type',
                    type: 'select',
                    options: [
                        {
                            label: __( 'Disabled' ),
                            value: '',
                        }, {
                            label: __( 'Inclusive' ),
                            value: 'inclusive',
                        }, {
                            label: __( 'Exclusive' ),
                            value: 'exclusive'
                        }
                    ],
                    description: __( 'Define what is tax type of the item.' ),  
                    show( form ) {
                        return form.product_type === 'product';
                    }             
                }, {
                    label: __( 'Tax Group' ),
                    name: 'tax_group_id',
                    type: 'select',
                    options: [
                        // ...
                    ],
                    description: __( 'Choose the tax group that should apply to the item.' ),  
                    show( form ) {
                        return form.product_type === 'product';
                    }                 
                }
            ]
        }
    },
    mounted() {
        this.popupCloser();
        this.loadData();
    }
}
</script>