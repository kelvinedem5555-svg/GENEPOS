<?php

namespace App\Console\Commands;

use App\Services\CloudSyncService;
use Illuminate\Console\Command;

class CloudSyncCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'ns:cloud-sync {--tables=}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Push new and updated store data to the cloud database.';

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

        $tables = $this->option( 'tables' ) !== null
            ? array_filter( array_map( 'trim', explode( ',', (string) $this->option( 'tables' ) ) ) )
            : null;

        /**
         * One sync at a time: sales keep triggering background syncs,
         * and the scheduled full sync must not overlap them.
         */
        $lockFile = storage_path( 'framework/cloud-sync.lock' );
        $lock = fopen( $lockFile, 'c' );

        if ( $lock === false || ! flock( $lock, LOCK_EX | LOCK_NB ) ) {
            $this->warn( __( 'Another cloud sync is already running, skipping.' ) );

            return self::SUCCESS;
        }

        try {
            $result = $service->syncAll( $tables === [] ? null : $tables );
        } finally {
            flock( $lock, LOCK_UN );
            fclose( $lock );
        }

        foreach ( $result[ 'tables' ] as $table ) {
            $this->info( sprintf( '%s: %s (pushed %d, deleted %d)', $table[ 'table' ], $table[ 'status' ], $table[ 'pushed' ], $table[ 'deleted' ] ) );
        }

        $this->info( $result[ 'message' ] );

        return $result[ 'status' ] === 'success' ? self::SUCCESS : self::FAILURE;
    }
}
