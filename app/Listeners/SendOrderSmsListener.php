<?php

namespace App\Listeners;

use App\Events\OrderAfterPaymentStatusChangedEvent;
use App\Models\Order;
use App\Services\SmsService;
use Illuminate\Support\Facades\Log;

class SendOrderSmsListener
{
    public function __construct( private SmsService $smsService ) {}

    public function handle( OrderAfterPaymentStatusChangedEvent $event ): void
    {
        if ( $event->new !== Order::PAYMENT_PAID || $event->previous === Order::PAYMENT_PAID ) {
            return;
        }

        try {
            $this->smsService->sendOrderNotification( $event->order );
        } catch ( \Exception $e ) {
            Log::error( 'Order SMS failed: ' . $e->getMessage() );
        }
    }
}
