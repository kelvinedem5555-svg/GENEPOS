<?php

use App\Models\Permission;

if ( defined( 'NEXO_CREATE_PERMISSIONS' ) ) {
    $reward = Permission::firstOrNew( [ 'namespace' => 'genepos.create.rewards' ] );
    $reward->name = __( 'Create Rewards' );
    $reward->namespace = 'genepos.create.rewards';
    $reward->description = __( 'Let the user create Rewards' );
    $reward->save();

    $reward = Permission::firstOrNew( [ 'namespace' => 'genepos.delete.rewards' ] );
    $reward->name = __( 'Delete Rewards' );
    $reward->namespace = 'genepos.delete.rewards';
    $reward->description = __( 'Let the user delete Rewards' );
    $reward->save();

    $reward = Permission::firstOrNew( [ 'namespace' => 'genepos.update.rewards' ] );
    $reward->name = __( 'Update Rewards' );
    $reward->namespace = 'genepos.update.rewards';
    $reward->description = __( 'Let the user update Rewards' );
    $reward->save();

    $reward = Permission::firstOrNew( [ 'namespace' => 'genepos.read.rewards' ] );
    $reward->name = __( 'Read Rewards' );
    $reward->namespace = 'genepos.read.rewards';
    $reward->description = __( 'Let the user read Rewards' );
    $reward->save();
}
