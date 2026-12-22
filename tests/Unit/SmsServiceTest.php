<?php

namespace Tests\Unit;

use App\Models\Option;
use App\Services\SmsService;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SmsServiceTest extends TestCase
{
    private array $backedUpOptions = [];

    private array $smsOptions = [
        'ns_sms_enabled',
        'ns_sms_provider',
        'ns_sms_sender_id',
        'ns_sms_arkesel_api_key',
        'ns_sms_hubtel_client_id',
        'ns_sms_hubtel_client_secret',
        'ns_sms_hubtel_endpoint',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        foreach ( $this->smsOptions as $key ) {
            $this->backedUpOptions[ $key ] = ns()->option->get( $key );
        }
    }

    protected function tearDown(): void
    {
        foreach ( $this->backedUpOptions as $key => $value ) {
            if ( $value === null ) {
                Option::where( 'key', $key )->delete();
            } else {
                ns()->option->set( $key, $value );
            }
        }

        parent::tearDown();
    }

    private function enableSms( string $provider = SmsService::PROVIDER_ARKESEL ): void
    {
        ns()->option->set( 'ns_sms_enabled', 'yes' );
        ns()->option->set( 'ns_sms_provider', $provider );
        ns()->option->set( 'ns_sms_sender_id', 'GenePOS' );
        ns()->option->set( 'ns_sms_arkesel_api_key', 'test-key' );
        ns()->option->set( 'ns_sms_hubtel_client_id', 'test-id' );
        ns()->option->set( 'ns_sms_hubtel_client_secret', 'test-secret' );
    }

    public function test_normalize_phone_supports_ghana_formats(): void
    {
        $service = app()->make( SmsService::class );

        $this->assertSame( '233244000000', $service->normalizePhone( '0244000000' ) );
        $this->assertSame( '233244000000', $service->normalizePhone( '+233244000000' ) );
        $this->assertSame( '233244000000', $service->normalizePhone( '233 24 400 0000' ) );
        $this->assertNull( $service->normalizePhone( 'not-a-number' ) );
        $this->assertNull( $service->normalizePhone( '12345' ) );
    }

    public function test_send_is_skipped_when_disabled(): void
    {
        ns()->option->set( 'ns_sms_enabled', 'no' );

        $result = app()->make( SmsService::class )->send( '0244000000', 'Hello' );

        $this->assertSame( 'skipped', $result[ 'status' ] );
    }

    public function test_send_via_arkesel_posts_expected_payload(): void
    {
        $this->enableSms( SmsService::PROVIDER_ARKESEL );

        Http::fake( [
            'sms.arkesel.com/*' => Http::response( [ 'status' => 'success', 'data' => [ 'id' => 'msg_123' ] ], 200 ),
        ] );

        $result = app()->make( SmsService::class )->send( '0244000000', 'Hello GenePOS' );

        $this->assertSame( 'success', $result[ 'status' ] );

        Http::assertSent( function ( $request ) {
            return $request->url() === 'https://sms.arkesel.com/api/v2/sms/send'
                && $request->header( 'api-key' ) === [ 'test-key' ]
                && $request[ 'sender' ] === 'GenePOS'
                && $request[ 'message' ] === 'Hello GenePOS'
                && $request[ 'recipients' ] === [ '233244000000' ];
        } );
    }

    public function test_send_via_hubtel_uses_basic_auth(): void
    {
        $this->enableSms( SmsService::PROVIDER_HUBTEL );

        Http::fake( [
            'api.hubtel.com/*' => Http::response( [ 'messageId' => 'abc' ], 200 ),
        ] );

        $result = app()->make( SmsService::class )->send( '0244000000', 'Hello GenePOS' );

        $this->assertSame( 'success', $result[ 'status' ] );

        Http::assertSent( function ( $request ) {
            return str_starts_with( $request->url(), 'https://api.hubtel.com/v1/messages/send' )
                && str_starts_with( $request->header( 'Authorization' )[ 0 ] ?? '', 'Basic ' )
                && $request[ 'To' ] === '+233244000000'
                && $request[ 'Content' ] === 'Hello GenePOS';
        } );
    }

    public function test_send_rejects_invalid_numbers(): void
    {
        $this->enableSms();

        Http::fake();

        $result = app()->make( SmsService::class )->send( 'invalid', 'Hello' );

        $this->assertSame( 'failed', $result[ 'status' ] );

        Http::assertNothingSent();
    }
}
