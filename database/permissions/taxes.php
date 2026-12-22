<?php

use App\Models\Permission;

if ( defined( 'NEXO_CREATE_PERMISSIONS' ) ) {
    $taxes = Permission::firstOrNew( [ 'namespace' => 'genepos.create.taxes' ] );
    $taxes->name = __( 'Create Taxes' );
    $taxes->namespace = 'genepos.create.taxes';
    $taxes->description = __( 'Let the user create taxes' );
    $taxes->save();

    $taxes = Permission::firstOrNew( [ 'namespace' => 'genepos.delete.taxes' ] );
    $taxes->name = __( 'Delete Taxes' );
    $taxes->namespace = 'genepos.delete.taxes';
    $taxes->description = __( 'Let the user delete taxes' );
    $taxes->save();

    $taxes = Permission::firstOrNew( [ 'namespace' => 'genepos.update.taxes' ] );
    $taxes->name = __( 'Update Taxes' );
    $taxes->namespace = 'genepos.update.taxes';
    $taxes->description = __( 'Let the user update taxes' );
    $taxes->save();

    $taxes = Permission::firstOrNew( [ 'namespace' => 'genepos.read.taxes' ] );
    $taxes->name = __( 'Read Taxes' );
    $taxes->namespace = 'genepos.read.taxes';
    $taxes->description = __( 'Let the user read taxes' );
    $taxes->save();
}
