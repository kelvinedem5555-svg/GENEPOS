<?php

use App\Models\Permission;

$permission = Permission::firstOrNew( [ 'namespace' => 'genepos.manage-payments-types' ] );
$permission->namespace = 'genepos.manage-payments-types';
$permission->name = __( 'Manage Order Payments' );
$permission->description = __( 'Allow to create, update and delete payments type.' );
$permission->save();
