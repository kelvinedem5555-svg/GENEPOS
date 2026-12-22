<?php

namespace Tests\Feature;

use App\Models\ProductCategory;
use App\Models\ProductUnitQuantity;
use App\Models\Role;
use App\Models\Unit;
use App\Models\UnitGroup;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProductInitialStockTest extends TestCase
{
    /**
     * The stock quantity entered when creating a product must be
     * stored on its unit quantity. It used to be silently dropped,
     * leaving every new product at 0 ("not enough stock" on the POS).
     */
    public function test_initial_stock_quantity_is_saved(): void
    {
        $admin = Role::namespace( 'admin' )->users->first();

        Sanctum::actingAs(
            $admin,
            [ '*' ]
        );

        $unitGroup = UnitGroup::first() ?: UnitGroup::create( [ 'name' => 'Test Group', 'author_id' => $admin->id ] );
        $unit = $unitGroup->units->first() ?: Unit::create( [
            'name' => 'Test Unit',
            'identifier' => 'test-unit-' . $unitGroup->id,
            'group_id' => $unitGroup->id,
            'value' => 1,
            'base_unit' => true,
            'author_id' => $admin->id,
        ] );
        $category = ProductCategory::first() ?: ProductCategory::create( [
            'name' => 'Test Category',
            'displays_on_pos' => true,
            'author_id' => $admin->id,
        ] );

        $response = $this
            ->withSession( $this->app[ 'session' ]->all() )
            ->json( 'POST', '/api/products', [
                'name' => 'Initial Stock Product',
                'variations' => [
                    [
                        '$primary' => true,
                        'expiracy' => [
                            'expires' => 0,
                            'on_expiration' => 'prevent_sales',
                        ],
                        'identification' => [
                            'barcode' => '',
                            'barcode_type' => 'ean13',
                            'category_id' => $category->id,
                            'description' => __( 'Created via tests' ),
                            'type' => 'materialized',
                            'sku' => 'initial-stock-sku',
                            'status' => 'available',
                            'stock_management' => 'enabled',
                        ],
                        'images' => [],
                        'taxes' => [
                            'tax_group_id' => null,
                            'tax_type' => 'exclusive',
                        ],
                        'units' => [
                            'unit_group' => $unitGroup->id,
                            'selling_group' => [
                                [
                                    'sale_price_edit' => 10,
                                    'wholesale_price_edit' => 8,
                                    'unit_id' => $unit->id,
                                    'quantity' => 25,
                                ],
                            ],
                        ],
                    ],
                ],
            ] );

        $response->assertStatus( 200 );

        $productId = data_get( $response->json(), 'data.product.id' );

        try {
            $this->assertNotNull( $productId );
            $this->assertSame(
                25.0,
                (float) ProductUnitQuantity::where( 'product_id', $productId )->value( 'quantity' )
            );
        } finally {
            ProductUnitQuantity::where( 'product_id', $productId )->delete();
            \App\Models\Product::where( 'id', $productId )->delete();
        }
    }
}
