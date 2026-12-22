<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tables that have an `author` column which should be renamed to `author_id`.
     */
    protected array $tables = [
        'genepos_coupons',
        'genepos_customers_addresses',
        'genepos_customers_coupons',
        'genepos_customers_groups',
        'genepos_orders',
        'genepos_orders_addresses',
        'genepos_orders_coupons',
        'genepos_orders_metas',
        'genepos_orders_payments',
        'genepos_orders_products',
        'genepos_orders_products_refunds',
        'genepos_payments_types',
        'genepos_procurements',
        'genepos_procurements_products',
        'genepos_products',
        'genepos_products_categories',
        'genepos_products_galleries',
        'genepos_products_histories',
        'genepos_products_metas',
        'genepos_products_subitems',
        'genepos_products_taxes',
        'genepos_providers',
        'genepos_registers',
        'genepos_registers_history',
        'genepos_rewards_system',
        'genepos_rewards_system_rules',
        'genepos_roles',
        'genepos_scale_ranges',
        'genepos_taxes',
        'genepos_taxes_groups',
        'genepos_transactions',
        'genepos_transactions_accounts',
        'genepos_transactions_histories',
        'genepos_units',
        'genepos_units_groups',
        'genepos_users',
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach ( $this->tables as $table ) {
            if ( Schema::hasTable( $table ) && Schema::hasColumn( $table, 'author' ) && ! Schema::hasColumn( $table, 'author_id' ) ) {
                Schema::table( $table, function ( Blueprint $table ) {
                    $table->renameColumn( 'author', 'author_id' );
                } );
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach ( $this->tables as $table ) {
            if ( Schema::hasTable( $table ) && Schema::hasColumn( $table, 'author_id' ) && ! Schema::hasColumn( $table, 'author' ) ) {
                Schema::table( $table, function ( Blueprint $table ) {
                    $table->renameColumn( 'author_id', 'author' );
                } );
            }
        }
    }
};
