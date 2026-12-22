<?php

namespace App\Listeners;

use App\Events\OrderAfterPaymentStatusChangedEvent;
use App\Models\Order;
use App\Services\CloudSyncService;
use Illuminate\Support\Facades\Log;

class SyncOrderToCloudListener
{
    public function handle( OrderAfterPaymentStatusChangedEvent $event ): void
    {
        if ( $event->new !== Order::PAYMENT_PAID || $event->previous === Order::PAYMENT_PAID ) {
            return;
        }

        if ( ns()->option->get( 'ns_cloud_enabled', 'no' ) !== 'yes' ) {
            return;
        }

        try {
            $this->runSyncInBackground();
        } catch ( \Exception $e ) {
            Log::error( 'Cloud sync trigger failed: ' . $e->getMessage() );
        }
    }

    /**
     * Run the sync without slowing down the sale being recorded.
     * Only the sales-critical tables are pushed here; the full
     * table set is handled by the scheduled sync.
     */
    protected function runSyncInBackground(): void
    {
        $binary = PHP_BINARY;
        $artisan = base_path( 'artisan' );
        $tables = '--tables=' . implode( ',', CloudSyncService::CORE_SYNC_TABLES );

        if ( PHP_OS_FAMILY === 'Windows' ) {
            pclose( popen( 'start /B "" "' . $binary . '" "' . $artisan . '" ns:cloud-sync ' . $tables . ' > NUL 2>&1', 'r' ) );
        } else {
            exec( '"' . $binary . '" "' . $artisan . '" ns:cloud-sync ' . $tables . ' > /dev/null 2>&1 &' );
        }
    }
}
