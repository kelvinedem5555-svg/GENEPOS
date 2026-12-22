<?php

namespace App\Console\Commands;

use App\Services\CloudSyncService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

class CloudConnectCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'ns:cloud-connect
        {url? : The cloud PostgreSQL connection string (postgresql://user:password@host:port/database)}
        {--setup : Create the cloud schema once connected}
        {--sync : Push the store data once connected}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Connect GenePOS to your cloud database (Supabase) using a single connection string.';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $url = $this->argument( 'url' ) ?: $this->ask( __( 'Paste your Supabase connection string (postgresql://...)' ) );

        if ( ! is_string( $url ) || trim( $url ) === '' ) {
            $this->error( __( 'No connection string provided.' ) );

            return self::FAILURE;
        }

        $parsed = CloudSyncService::parseConnectionUrl( $url );

        if ( $parsed === [] ) {
            $this->error( __( 'That does not look like a PostgreSQL connection string. Expected something like postgresql://user:password@host:5432/postgres' ) );

            return self::FAILURE;
        }

        $this->info( sprintf( __( 'Testing connection to %s...' ), $parsed[ 'host' ] ) );

        config( [ 'database.connections.supabase' => array_merge(
            config( 'database.connections.supabase', [] ),
            $parsed
        ) ] );
        DB::purge( 'supabase' );

        try {
            DB::connection( 'supabase' )->getPdo();
        } catch ( \Throwable $e ) {
            $this->error( __( 'Unable to connect: ' ) . $e->getMessage() );

            return self::FAILURE;
        }

        ns()->option->set( 'ns_cloud_url', trim( $url ) );

        foreach ( $parsed as $key => $value ) {
            ns()->option->set( 'ns_cloud_' . $key, $value );
        }

        $this->info( __( 'Connected. The cloud database credentials have been saved.' ) );
        $this->line( __( 'The "Enable Cloud Sync" switch (Settings > Cloud Sync) controls automatic syncing after each sale.' ) );

        if ( $this->option( 'setup' ) ) {
            $this->info( __( 'Creating the cloud schema...' ) );
            Artisan::call( 'ns:cloud-setup', [], $this->output );
        }

        if ( $this->option( 'sync' ) ) {
            $this->info( __( 'Pushing the store data...' ) );
            Artisan::call( 'ns:cloud-sync', [], $this->output );
        }

        return self::SUCCESS;
    }
}
