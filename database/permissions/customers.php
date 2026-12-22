<?php

use App\Models\Permission;

if ( defined( 'NEXO_CREATE_PERMISSIONS' ) ) {
    $customers = Permission::firstOrNew( [ 'namespace' => 'genepos.create.customers' ] );
    $customers->name = __( 'Create Customers' );
    $customers->namespace = 'genepos.create.customers';
    $customers->description = __( 'Let the user create customers.' );
    $customers->save();

    $customers = Permission::firstOrNew( [ 'namespace' => 'genepos.delete.customers' ] );
    $customers->name = __( 'Delete Customers' );
    $customers->namespace = 'genepos.delete.customers';
    $customers->description = __( 'Let the user delete customers.' );
    $customers->save();

    $customers = Permission::firstOrNew( [ 'namespace' => 'genepos.update.customers' ] );
    $customers->name = __( 'Update Customers' );
    $customers->namespace = 'genepos.update.customers';
    $customers->description = __( 'Let the user update customers.' );
    $customers->save();

    $customers = Permission::firstOrNew( [ 'namespace' => 'genepos.read.customers' ] );
    $customers->name = __( 'Read Customers' );
    $customers->namespace = 'genepos.read.customers';
    $customers->description = __( 'Let the user read customers.' );
    $customers->save();

    $customers = Permission::firstOrNew( [ 'namespace' => 'genepos.import.customers' ] );
    $customers->name = __( 'Import Customers' );
    $customers->namespace = 'genepos.import.customers';
    $customers->description = __( 'Let the user import customers.' );
    $customers->save();

    $permission = Permission::firstOrNew( [ 'namespace' => 'genepos.customers.manage-account-history' ] );
    $permission->namespace = 'genepos.customers.manage-account-history';
    $permission->name = __( 'Manage Customer Account History' );
    $permission->description = __( 'Can add, deduct amount from each customers account.' );
    $permission->save();
}
