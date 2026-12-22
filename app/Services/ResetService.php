<?php

namespace App\Services;

use App\Classes\Hook;
use App\Classes\Schema;
use App\Events\AfterHardResetEvent;
use App\Events\BeforeHardResetEvent;
use App\Models\Customer;
use App\Models\Option;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

class ResetService
{
    public function softReset()
    {
        $tables = Hook::filter( 'ns-wipeable-tables', [
            'genepos_coupons',
            'genepos_coupons_products',
            'genepos_coupons_categories',
            'genepos_coupons_customers',
            'genepos_coupons_customers_groups',

            'genepos_customers_account_history',
            'genepos_customers_addresses',
            'genepos_customers_coupons',
            'genepos_customers_groups',
            'genepos_customers_rewards',

            'genepos_dashboard_days',
            'genepos_dashboard_weeks',
            'genepos_dashboard_months',

            'genepos_transactions_histories',
            'genepos_accounting_journals',
            'genepos_transactions_actions_rule_lines',
            'genepos_transactions_actions_rules',
            'genepos_transactions',
            'genepos_transactions_accounts',
            'genepos_transactions_balance_days',
            'genepos_transactions_balance_months',

            'genepos_medias',
            'genepos_notifications',

            'genepos_orders',
            'genepos_orders_addresses',
            'genepos_orders_count',
            'genepos_orders_coupons',
            'genepos_orders_metas',
            'genepos_orders_payments',
            'genepos_orders_products',
            'genepos_orders_products_refunds',
            'genepos_orders_refunds',
            'genepos_orders_storage',
            'genepos_orders_taxes',

            'genepos_procurements',
            'genepos_procurements_products',

            'genepos_products',
            'genepos_products_categories',
            'genepos_products_histories',
            'genepos_products_histories_combined',
            'genepos_products_galleries',
            'genepos_products_metas',
            'genepos_products_taxes',
            'genepos_products_unit_quantities',

            'genepos_payments_types',

            'genepos_providers',

            'genepos_registers',
            'genepos_registers_history',

            'genepos_rewards_system',
            'genepos_rewards_system_rules',

            'genepos_taxes',
            'genepos_taxes_groups',

            'genepos_units',
            'genepos_units_groups',
        ] );

        foreach ( $tables as $table ) {
            if ( Hook::filter( 'ns-reset-table', $table ) !== false && Schema::hasTable( Hook::filter( 'ns-reset-table', $table ) ) ) {
                DB::table( Hook::filter( 'ns-table-name', $table ) )->truncate();
            }
        }

        /**
         * @var CustomerService $customerService
         */
        $customerService = app()->make( CustomerService::class );

        /**
         * Customers stills needs to be cleared
         * so we'll remove them manually.
         */
        Customer::get()->each( fn( $customer ) => $customerService->delete( $customer ) );

        /**
         * We'll delete all options where key starts with "ns_"
         * as this is a reserved key for the system, we can safely delete it
         * but excluding some options provided in an array
         */
        Option::where( 'key', 'LIKE', 'ns\_%' )
            ->where( 'key', 'NOT LIKE', 'ns\_pa_%' )
            ->where( 'key', 'NOT LIKE', 'ns\_gastro_%' )
            ->where( 'key', 'NOT LIKE', 'ns\_sms_%' )
            ->where( 'key', 'NOT LIKE', 'ns\_cloud\_%' )
            ->where( 'key', 'NOT LIKE', 'ns\_email_%' )
            ->where( 'key', 'NOT LIKE', 'ns-stocktransfers%' )
            ->whereNotIn( 'key', [
                'ns_store_name',
                'ns_store_email',
                'ns_date_format',
                'ns_datetime_format',
                'ns_currency_precision',
                'ns_currency_iso',
                'ns_currency_symbol',
                'enabled_modules',
                'ns_pos_order_types',
            ] )->delete();

        return [
            'status' => 'success',
            'message' => __( 'The table has been truncated.' ),
        ];
    }

    /**
     * Will completely wipe the database
     * forcing a new installation to be made
     */
    public function hardReset(): array
    {
        BeforeHardResetEvent::dispatch();

        /**
         * this will only apply clearing all tables
         * when we're not using sqlite.
         */
        if ( env( 'DB_CONNECTION' ) !== 'sqlite' ) {
            $tables = DB::select( 'SHOW TABLES' );

            foreach ( $tables as $table ) {
                $table_name = array_values( (array) $table )[0];
                DB::statement( 'SET FOREIGN_KEY_CHECKS = 0' );
                DB::statement( "DROP TABLE `$table_name`" );
                DB::statement( 'SET FOREIGN_KEY_CHECKS = 1' );
            }
        } else {
            /**
             * Only wipe the sqlite file the application is actually
             * configured to use, so test runs never touch the live database.
             */
            $database = config( 'database.connections.sqlite.database', database_path( 'database.sqlite' ) );

            if ( is_string( $database ) && $database !== '' && $database !== ':memory:' ) {
                if ( ! preg_match( '/^([A-Za-z]:)?[\/\\\\]/', $database ) ) {
                    $database = base_path( $database );
                }

                file_put_contents( $database, '' );
            }
        }

        Artisan::call( 'key:generate', [ '--force' => true ] );
        Artisan::call( 'ns:cookie generate' );

        exec( 'rm -rf public/storage' );

        AfterHardResetEvent::dispatch();

        return [
            'status' => 'success',
            'message' => __( 'The database has been wiped out.' ),
        ];
    }

    public function handleCustom( $data )
    {
        /**
         * @var string $mode
         * @var bool   $create_sales
         * @var bool   $create_procurements
         */
        extract( $data );

        return Hook::filter( 'ns-handle-custom-reset', [
            'status' => 'error',
            'message' => __( 'No custom handler for the reset "' . $mode . '"' ),
        ], $data );
    }
}
