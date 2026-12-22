<?php

use App\Models\Permission;

if ( defined( 'NEXO_CREATE_PERMISSIONS' ) ) {
    $procurements = Permission::firstOrNew( [ 'namespace' => 'genepos.create.procurements' ] );
    $procurements->name = __( 'Create Procurements' );
    $procurements->namespace = 'genepos.create.procurements';
    $procurements->description = __( 'Let the user create procurements' );
    $procurements->save();

    $procurements = Permission::firstOrNew( [ 'namespace' => 'genepos.delete.procurements' ] );
    $procurements->name = __( 'Delete Procurements' );
    $procurements->namespace = 'genepos.delete.procurements';
    $procurements->description = __( 'Let the user delete procurements' );
    $procurements->save();

    $procurements = Permission::firstOrNew( [ 'namespace' => 'genepos.update.procurements' ] );
    $procurements->name = __( 'Update Procurements' );
    $procurements->namespace = 'genepos.update.procurements';
    $procurements->description = __( 'Let the user update procurements' );
    $procurements->save();

    $procurements = Permission::firstOrNew( [ 'namespace' => 'genepos.read.procurements' ] );
    $procurements->name = __( 'Read Procurements' );
    $procurements->namespace = 'genepos.read.procurements';
    $procurements->description = __( 'Let the user read procurements' );
    $procurements->save();
}
