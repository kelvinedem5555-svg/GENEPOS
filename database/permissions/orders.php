<?php

use App\Models\Permission;

if ( defined( 'NEXO_CREATE_PERMISSIONS' ) ) {
    $orders = Permission::firstOrNew( [ 'namespace' => 'genepos.create.orders' ] );
    $orders->name = __( 'Create Orders' );
    $orders->namespace = 'genepos.create.orders';
    $orders->description = __( 'Let the user create orders' );
    $orders->save();

    $orders = Permission::firstOrNew( [ 'namespace' => 'genepos.delete.orders' ] );
    $orders->name = __( 'Delete Orders' );
    $orders->namespace = 'genepos.delete.orders';
    $orders->description = __( 'Let the user delete orders' );
    $orders->save();

    $orders = Permission::firstOrNew( [ 'namespace' => 'genepos.update.orders' ] );
    $orders->name = __( 'Update Orders' );
    $orders->namespace = 'genepos.update.orders';
    $orders->description = __( 'Let the user update orders' );
    $orders->save();

    $orders = Permission::firstOrNew( [ 'namespace' => 'genepos.read.orders' ] );
    $orders->name = __( 'Read Orders' );
    $orders->namespace = 'genepos.read.orders';
    $orders->description = __( 'Let the user read orders' );
    $orders->save();

    $orders = Permission::firstOrNew( [ 'namespace' => 'genepos.void.orders' ] );
    $orders->name = __( 'Void Order' );
    $orders->namespace = 'genepos.void.orders';
    $orders->description = __( 'Let the user void orders' );
    $orders->save();

    $orders = Permission::firstOrNew( [ 'namespace' => 'genepos.refund.orders' ] );
    $orders->name = __( 'Refund Order' );
    $orders->namespace = 'genepos.refund.orders';
    $orders->description = __( 'Let the user refund orders' );
    $orders->save();

    $orders = Permission::firstOrNew( [ 'namespace' => 'genepos.make-payment.orders' ] );
    $orders->name = __( 'Make Payment To orders' );
    $orders->namespace = 'genepos.make-payment.orders';
    $orders->description = __( 'Allow the user to make payments to orders.' );
    $orders->save();
}
