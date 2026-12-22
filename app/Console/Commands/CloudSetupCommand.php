<?php

namespace App\Console\Commands;

use App\Services\CloudSyncService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

class CloudSetupCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'ns:cloud-setup';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create the store schema on the cloud database (Supabase).';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $service = app()->make( CloudSyncService::class );

        if ( ! $service->isConfigured() ) {
            $this->error( __( 'The cloud database credentials are not configured. Fill them under Settings > Cloud Sync first.' ) );

            return self::FAILURE;
        }

        $test = $service->testConnection();

        if ( $test[ 'status' ] !== 'success' ) {
            $this->error( $test[ 'message' ] );

            return self::FAILURE;
        }

        $this->info( __( 'Cloud database reachable. Creating schema...' ) );

        $service->configureConnection();

        DB::purge( 'supabase' );

        /**
         * The bundled Telescope migrations pin their connection to the
         * telescope config instead of the migration connection, so point
         * that config at the cloud database for the duration of the setup.
         */
        config( [ 'telescope.storage.database.connection' => 'supabase' ] );

        Artisan::call( 'migrate:install', [
            '--database' => 'supabase',
        ] );

        app( 'migrator' )->usingConnection( 'supabase', function () {
            app( 'migrator' )->run( [ database_path( 'migrations' ) ], [
                'pretend' => false,
                'step' => false,
            ] );
        } );

        config( [ 'database.default' => 'supabase' ] );
        DB::purge();

        ns()->update
            ->getMigrations(
                directories: [ 'core', 'create' ],
                ignoreMigrations: true
            )
            ->each( function ( $file ) {
                $this->info( 'Migrating: ' . $file );
                ns()->update->executeMigrationFromFileName( $file );
            } );

        ns()->update
            ->getMigrations(
                directories: [ 'update' ],
                ignoreMigrations: true
            )
            ->each( function ( $file ) {
                ns()->update->assumeExecuted( $file );
            } );

        $this->info( __( 'Cloud schema is ready. Run ns:cloud-sync to push the store data.' ) );

        return self::SUCCESS;
    }
}
