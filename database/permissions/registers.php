<?php

use App\Models\Permission;

if ( defined( 'NEXO_CREATE_PERMISSIONS' ) ) {
    $registers = Permission::firstOrNew( [ 'namespace' => 'genepos.create.registers' ] );
    $registers->name = __( 'Create Registers' );
    $registers->namespace = 'genepos.create.registers';
    $registers->description = __( 'Let the user create registers' );
    $registers->save();

    $registers = Permission::firstOrNew( [ 'namespace' => 'genepos.delete.registers' ] );
    $registers->name = __( 'Delete Registers' );
    $registers->namespace = 'genepos.delete.registers';
    $registers->description = __( 'Let the user delete registers' );
    $registers->save();

    $registers = Permission::firstOrNew( [ 'namespace' => 'genepos.update.registers' ] );
    $registers->name = __( 'Update Registers' );
    $registers->namespace = 'genepos.update.registers';
    $registers->description = __( 'Let the user update registers' );
    $registers->save();

    $registers = Permission::firstOrNew( [ 'namespace' => 'genepos.read.registers' ] );
    $registers->name = __( 'Read Registers' );
    $registers->namespace = 'genepos.read.registers';
    $registers->description = __( 'Let the user read registers' );
    $registers->save();

    $registers = Permission::firstOrNew( [ 'namespace' => 'genepos.read.registers-history' ] );
    $registers->name = __( 'Read Registers History' );
    $registers->namespace = 'genepos.read.registers-history';
    $registers->description = __( 'Let the user read registers history' );
    $registers->save();

    $registers = Permission::firstOrNew( [ 'namespace' => 'genepos.use.registers' ] );
    $registers->name = __( 'Read Use Registers' );
    $registers->namespace = 'genepos.use.registers';
    $registers->description = __( 'Let the user use registers' );
    $registers->save();
}
