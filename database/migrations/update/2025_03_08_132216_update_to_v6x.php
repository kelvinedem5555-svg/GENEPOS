<?php

use App\Classes\Schema;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Artisan::call( 'ns:doctor', [
            '--purge-orphan-migrations' => true,
        ] );

        Schema::table( 'genepos_notifications', function ( Blueprint $table ) {
            if ( ! Schema::hasColumn( 'genepos_notifications', 'actions' ) ) {
                $table->json( 'actions' )->nullable();
            }
        } );

        /**
         * Create POS action permissions for v6.x
         */
        if ( ! defined( 'NEXO_CREATE_PERMISSIONS' ) ) {
            define( 'NEXO_CREATE_PERMISSIONS', true );
        }

        // Create POS cart action permissions
        $posCartPermissions = [
            'genepos.cart.product-discount' => __( 'Cart: Change Product Discount' ),
            'genepos.cart.product-price' => __( 'Cart: Edit Product Price' ),
            'genepos.cart.product-wholesale-price' => __( 'Cart: Use Wholesale Price' ),
            'genepos.cart.product-delete' => __( 'Cart: Product Delete' ),
            'genepos.cart.settings' => __( 'Cart: Change Settings' ),
            'genepos.cart.taxes' => __( 'Cart: Set Taxes' ),
            'genepos.cart.comments' => __( 'Cart: Add Comments' ),
            'genepos.cart.order-type' => __( 'Cart: Change Order Type' ),
            'genepos.cart.coupons' => __( 'Cart: Apply Coupons' ),
            'genepos.cart.products' => __( 'Cart: Create Quick Product' ),
            'genepos.cart.void' => __( 'Cart: Void Order' ),
            'genepos.cart.discount' => __( 'Cart: Apply Discount' ),
            'genepos.cart.hold' => __( 'Cart: Hold Order' ),
        ];

        foreach ( $posCartPermissions as $namespace => $name ) {
            $permission = Permission::firstOrNew( [ 'namespace' => $namespace ] );
            $permission->name = $name;
            $permission->namespace = $namespace;
            $permission->description = sprintf( __( 'Allow access to %s feature in POS cart.' ), strtolower( $name ) );
            $permission->save();
        }

        /**
         * Assign new permissions to admin role
         */
        $admin = Role::namespace( 'admin' );
        if ( $admin instanceof Role ) {
            $admin->addPermissions( array_keys( $posCartPermissions ) );
        }

        /**
         * We'll make the column "order_id" optional on the table
         * `genepos_customers_account_history`.
         */
        Schema::table( 'genepos_customers_account_history', function ( Blueprint $table ) {
            $table->integer( 'order_id' )->nullable()->change();
        } );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table( 'genepos_notifications', function ( Blueprint $table ) {
            $table->dropColumn( 'actions' );
        } );
    }
};
