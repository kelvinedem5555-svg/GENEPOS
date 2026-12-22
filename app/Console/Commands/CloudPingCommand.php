<?php

namespace App\Console\Commands;

use App\Services\CloudSyncService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CloudPingCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'ns:cloud-ping';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send a tiny query to the cloud database so a free Supabase project is not paused for inactivity.';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        /**
         * @var CloudSyncService $service
         */
        $service = app()->make( CloudSyncService::class );

        if ( ! $service->isConfigured() ) {
            $this->line( __( 'Cloud database is not configured, nothing to ping.' ) );

            return self::SUCCESS;
        }

        try {
            DB::connection( 'supabase' )->select( 'select 1' );
            $this->info( __( 'Cloud database pinged successfully.' ) );

            return self::SUCCESS;
        } catch ( \Throwable $e ) {
            $this->warn( __( 'Cloud database ping failed: ' ) . $e->getMessage() );

            return self::FAILURE;
        }
    }
}
