<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SmsService
{
    public const PROVIDER_ARKESEL = 'arkesel';

    public const PROVIDER_HUBTEL = 'hubtel';

    public function isEnabled(): bool
    {
        return ns()->option->get( 'ns_sms_enabled', 'no' ) === 'yes';
    }

    public function getProvider(): string
    {
        $provider = (string) ns()->option->get( 'ns_sms_provider', self::PROVIDER_ARKESEL );

        return in_array( $provider, [ self::PROVIDER_ARKESEL, self::PROVIDER_HUBTEL ], true )
            ? $provider
            : self::PROVIDER_ARKESEL;
    }

    /**
     * Normalize Ghana phone numbers to the 233XXXXXXXXX format.
     * Returns null when the number cannot be understood.
     */
    public function normalizePhone( string $phone ): ?string
    {
        $digits = preg_replace( '/\D+/', '', $phone );

        if ( ! is_string( $digits ) || $digits === '' ) {
            return null;
        }

        if ( strlen( $digits ) === 10 && str_starts_with( $digits, '0' ) ) {
            return '233' . substr( $digits, 1 );
        }

        if ( strlen( $digits ) === 12 && str_starts_with( $digits, '233' ) ) {
            return $digits;
        }

        return null;
    }

    /**
     * Send an SMS. Never throws, SMS must never break a sale.
     *
     * @return array{status: string, message: string}
     */
    public function send( string $to, string $message ): array
    {
        if ( ! $this->isEnabled() ) {
            return [ 'status' => 'skipped', 'message' => __( 'SMS notifications are disabled.' ) ];
        }

        $recipient = $this->normalizePhone( $to );

        if ( $recipient === null ) {
            return [ 'status' => 'failed', 'message' => __( 'The recipient phone number is invalid.' ) ];
        }

        if ( trim( $message ) === '' ) {
            return [ 'status' => 'failed', 'message' => __( 'The SMS message is empty.' ) ];
        }

        return $this->getProvider() === self::PROVIDER_HUBTEL
            ? $this->sendViaHubtel( $recipient, $message )
            : $this->sendViaArkesel( $recipient, $message );
    }

    /**
     * @return array{status: string, message: string}
     */
    protected function sendViaArkesel( string $recipient, string $message ): array
    {
        $apiKey = (string) ns()->option->get( 'ns_sms_arkesel_api_key', '' );
        $sender = (string) ns()->option->get( 'ns_sms_sender_id', 'GenePOS' );

        if ( $apiKey === '' ) {
            return [ 'status' => 'failed', 'message' => __( 'The Arkesel API key is not configured.' ) ];
        }

        try {
            $response = Http::timeout( 15 )->withHeaders( [
                'api-key' => $apiKey,
                'Content-Type' => 'application/json',
            ] )->post( 'https://sms.arkesel.com/api/v2/sms/send', [
                'sender' => mb_substr( $sender !== '' ? $sender : 'GenePOS', 0, 11 ),
                'message' => $message,
                'recipients' => [ $recipient ],
            ] );

            $data = $response->json();

            if ( $response->successful() && ( $data['status'] ?? null ) === 'success' ) {
                return [ 'status' => 'success', 'message' => __( 'The SMS has been sent.' ) ];
            }

            Log::warning( 'Arkesel SMS failed.', [ 'response' => $response->body() ] );

            return [ 'status' => 'failed', 'message' => is_string( $data['message'] ?? null ) ? $data['message'] : __( 'The SMS provider rejected the message.' ) ];
        } catch ( \Exception $e ) {
            Log::error( 'Arkesel SMS exception: ' . $e->getMessage() );

            return [ 'status' => 'failed', 'message' => __( 'Unable to reach the SMS provider.' ) ];
        }
    }

    /**
     * @return array{status: string, message: string}
     */
    protected function sendViaHubtel( string $recipient, string $message ): array
    {
        $clientId = (string) ns()->option->get( 'ns_sms_hubtel_client_id', '' );
        $clientSecret = (string) ns()->option->get( 'ns_sms_hubtel_client_secret', '' );
        $sender = (string) ns()->option->get( 'ns_sms_sender_id', 'GenePOS' );
        $endpoint = (string) ns()->option->get( 'ns_sms_hubtel_endpoint', 'https://api.hubtel.com/v1/messages/send' );

        if ( $clientId === '' || $clientSecret === '' ) {
            return [ 'status' => 'failed', 'message' => __( 'The Hubtel API credentials are not configured.' ) ];
        }

        try {
            $response = Http::timeout( 15 )->withBasicAuth( $clientId, $clientSecret )->post(
                $endpoint !== '' ? $endpoint : 'https://api.hubtel.com/v1/messages/send',
                [
                    'From' => mb_substr( $sender !== '' ? $sender : 'GenePOS', 0, 11 ),
                    'To' => '+' . $recipient,
                    'Content' => $message,
                ]
            );

            if ( $response->successful() ) {
                return [ 'status' => 'success', 'message' => __( 'The SMS has been sent.' ) ];
            }

            Log::warning( 'Hubtel SMS failed.', [ 'response' => $response->body() ] );

            return [ 'status' => 'failed', 'message' => __( 'The SMS provider rejected the message.' ) ];
        } catch ( \Exception $e ) {
            Log::error( 'Hubtel SMS exception: ' . $e->getMessage() );

            return [ 'status' => 'failed', 'message' => __( 'Unable to reach the SMS provider.' ) ];
        }
    }

    /**
     * Send the order receipt SMS to the customer, if enabled.
     * Returns null when there is nothing to send.
     */
    public function sendOrderNotification( Order $order ): ?array
    {
        if ( ! $this->isEnabled() || ns()->option->get( 'ns_pos_order_sms', 'no' ) !== 'yes' ) {
            return null;
        }

        $customer = $order->customer;

        if ( $customer === null || empty( $customer->phone ) ) {
            return null;
        }

        $template = (string) ns()->option->get(
            'ns_sms_order_template',
            __( 'Thank you for shopping at {store}. Order {code}: {total}.' )
        );

        return $this->send( (string) $customer->phone, $this->parseTemplate( $template, $order ) );
    }

    public function parseTemplate( string $template, Order $order ): string
    {
        return str_replace(
            [ '{store}', '{code}', '{total}' ],
            [
                (string) ns()->option->get( 'ns_store_name', 'GenePOS' ),
                (string) $order->code,
                $this->formatAmount( $order->total ),
            ],
            $template
        );
    }

    protected function formatAmount( $amount ): string
    {
        $symbol = (string) ns()->option->get( 'ns_currency_symbol', '' );
        $formatted = number_format( (float) $amount, 2 );

        return trim( $symbol . ' ' . $formatted );
    }
}
