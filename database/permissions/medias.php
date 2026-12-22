<?php

use App\Models\Permission;

if ( defined( 'NEXO_CREATE_PERMISSIONS' ) ) {
    $medias = Permission::firstOrNew( [ 'namespace' => 'genepos.upload.medias' ] );
    $medias->name = __( 'Upload Medias' );
    $medias->namespace = 'genepos.upload.medias';
    $medias->description = __( 'Let the user upload medias.' );
    $medias->save();

    $medias = Permission::firstOrNew( [ 'namespace' => 'genepos.see.medias' ] );
    $medias->name = __( 'See Medias' );
    $medias->namespace = 'genepos.see.medias';
    $medias->description = __( 'Let the user see medias.' );
    $medias->save();

    $medias = Permission::firstOrNew( [ 'namespace' => 'genepos.delete.medias' ] );
    $medias->name = __( 'Delete Medias' );
    $medias->namespace = 'genepos.delete.medias';
    $medias->description = __( 'Let the user delete medias.' );
    $medias->save();

    $medias = Permission::firstOrNew( [ 'namespace' => 'genepos.update.medias' ] );
    $medias->name = __( 'Update Medias' );
    $medias->namespace = 'genepos.update.medias';
    $medias->description = __( 'Let the user update uploaded medias.' );
    $medias->save();
}
