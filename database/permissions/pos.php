<?php

use App\Models\Permission;
use App\Models\Role;

if ( ! Permission::namespace( 'genepos.pos.edit-purchase-price' ) instanceof Permission ) {
    $pos = Permission::firstOrNew( [ 'namespace' => 'genepos.pos.edit-purchase-price' ] );
    $pos->name = __( 'Edit Purchase Price' );
    $pos->namespace = 'genepos.pos.edit-purchase-price';
    $pos->description = __( 'Let the user edit the purchase price of products.' );
    $pos->save();
}

if ( ! Permission::namespace( 'genepos.pos.edit-settings' ) instanceof Permission ) {
    $pos = Permission::firstOrNew( [ 'namespace' => 'genepos.pos.edit-settings' ] );
    $pos->name = __( 'Edit Order Settings' );
    $pos->namespace = 'genepos.pos.edit-settings';
    $pos->description = __( 'Let the user edit the order settings.' );
    $pos->save();
}

if ( ! Permission::namespace( 'genepos.pos.products-discount' ) instanceof Permission ) {
    $pos = Permission::firstOrNew( [ 'namespace' => 'genepos.pos.products-discount' ] );
    $pos->name = __( 'Edit Product Discounts' );
    $pos->namespace = 'genepos.pos.products-discount';
    $pos->description = __( 'Let the user add discount on products.' );
    $pos->save();
}

if ( ! Permission::namespace( 'genepos.pos.cart-discount' ) instanceof Permission ) {
    $pos = Permission::firstOrNew( [ 'namespace' => 'genepos.pos.cart-discount' ] );
    $pos->name = __( 'Edit Cart Discounts' );
    $pos->namespace = 'genepos.pos.cart-discount';
    $pos->description = __( 'Let the user add discount on cart.' );
    $pos->save();
}

if ( ! Permission::namespace( 'genepos.pos.delete-order-product' ) instanceof Permission ) {
    $pos = Permission::firstOrNew( [ 'namespace' => 'genepos.pos.delete-order-product' ] );
    $pos->name = __( 'POS: Delete Order Products' );
    $pos->namespace = 'genepos.pos.delete-order-product';
    $pos->description = __( 'Let the user delete order products on POS.' );
    $pos->save();
}

// Create POS cart action permissions
$posCartPermissions = [
    'genepos.cart.product-discount' => __( 'Cart: Change Product Discount' ),
    'genepos.cart.product-price' => __( 'Cart: Edit Product Price' ),
    'genepos.cart.product-wholesale-price' => __( 'Cart: Use Wholesale Price' ),
    'genepos.cart.product-delete' => __( 'Cart: Product Delete' ),
    'genepos.cart.settings' => __( 'Cart: Change Settings' ),
    'genepos.cart.taxes' => __( 'Cart: Set Taxes' ),
    'genepos.cart.comments' => __( 'Cart: Add Comments' ),
    'genepos.cart.order-type' => __( 'Cart: Change Order Type' ),
    'genepos.cart.coupons' => __( 'Cart: Apply Coupons' ),
    'genepos.cart.products' => __( 'Cart: Create Quick Product' ),
    'genepos.cart.void' => __( 'Cart: Void Order' ),
    'genepos.cart.discount' => __( 'Cart: Apply Discount' ),
    'genepos.cart.hold' => __( 'Cart: Hold Order' ),
];

foreach ( $posCartPermissions as $namespace => $name ) {
    $permission = Permission::firstOrNew( [ 'namespace' => $namespace ] );
    $permission->name = $name;
    $permission->namespace = $namespace;
    $permission->description = sprintf( __( 'Allow access to %s feature in POS cart.' ), strtolower( $name ) );
    $permission->save();
}

/**
 * Assign new permissions to admin role
 */
$admin = Role::namespace( 'admin' );
if ( $admin instanceof Role ) {
    $admin->addPermissions( array_keys( $posCartPermissions ) );
}
