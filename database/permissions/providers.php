<?php

use App\Models\Permission;

if ( defined( 'NEXO_CREATE_PERMISSIONS' ) ) {
    $providers = Permission::firstOrNew( [ 'namespace' => 'genepos.create.providers' ] );
    $providers->name = __( 'Create Providers' );
    $providers->namespace = 'genepos.create.providers';
    $providers->description = __( 'Let the user create providers' );
    $providers->save();

    $providers = Permission::firstOrNew( [ 'namespace' => 'genepos.delete.providers' ] );
    $providers->name = __( 'Delete Providers' );
    $providers->namespace = 'genepos.delete.providers';
    $providers->description = __( 'Let the user delete providers' );
    $providers->save();

    $providers = Permission::firstOrNew( [ 'namespace' => 'genepos.update.providers' ] );
    $providers->name = __( 'Update Providers' );
    $providers->namespace = 'genepos.update.providers';
    $providers->description = __( 'Let the user update providers' );
    $providers->save();

    $providers = Permission::firstOrNew( [ 'namespace' => 'genepos.read.providers' ] );
    $providers->name = __( 'Read Providers' );
    $providers->namespace = 'genepos.read.providers';
    $providers->description = __( 'Let the user read providers' );
    $providers->save();
}
