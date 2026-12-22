<?php

use App\Models\Permission;

if ( defined( 'NEXO_CREATE_PERMISSIONS' ) ) {
    $category = Permission::firstOrNew( [ 'namespace' => 'genepos.create.categories' ] );
    $category->name = __( 'Create Categories' );
    $category->namespace = 'genepos.create.categories';
    $category->description = __( 'Let the user create products categories.' );
    $category->save();

    $category = Permission::firstOrNew( [ 'namespace' => 'genepos.delete.categories' ] );
    $category->name = __( 'Delete Categories' );
    $category->namespace = 'genepos.delete.categories';
    $category->description = __( 'Let the user delete products categories.' );
    $category->save();

    $category = Permission::firstOrNew( [ 'namespace' => 'genepos.update.categories' ] );
    $category->name = __( 'Update Categories' );
    $category->namespace = 'genepos.update.categories';
    $category->description = __( 'Let the user update products categories.' );
    $category->save();

    $category = Permission::firstOrNew( [ 'namespace' => 'genepos.read.categories' ] );
    $category->name = __( 'Read Categories' );
    $category->namespace = 'genepos.read.categories';
    $category->description = __( 'Let the user read products categories.' );
    $category->save();
}
