<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CloudPingCommandTest extends TestCase
{
    private string $cloudPath;

    private array $backedUpOptions = [];

    private array $cloudOptions = [
        'ns_cloud_url',
        'ns_cloud_host',
        'ns_cloud_port',
        'ns_cloud_database',
        'ns_cloud_username',
        'ns_cloud_password',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        foreach ( $this->cloudOptions as $key ) {
            $this->backedUpOptions[ $key ] = ns()->option->get( $key );

            if ( $this->backedUpOptions[ $key ] !== null ) {
                ns()->option->delete( $key );
            }
        }

        $this->cloudPath = storage_path( 'cloud-ping-test.sqlite' );
        @unlink( $this->cloudPath );
        touch( $this->cloudPath );

        config( [
            'database.connections.supabase' => [
                'driver' => 'sqlite',
                'database' => $this->cloudPath,
                'prefix' => '',
            ],
        ] );

        DB::purge( 'supabase' );
    }

    protected function tearDown(): void
    {
        foreach ( $this->backedUpOptions as $key => $value ) {
            if ( $value === null ) {
                ns()->option->delete( $key );
            } else {
                ns()->option->set( $key, $value );
            }
        }

        DB::purge( 'supabase' );
        @unlink( $this->cloudPath );

        parent::tearDown();
    }

    public function test_ping_does_nothing_when_cloud_is_not_configured(): void
    {
        $exitCode = Artisan::call( 'ns:cloud-ping' );

        $this->assertSame( 0, $exitCode );
        $this->assertStringContainsString( 'not configured', Artisan::output() );
    }

    public function test_ping_reaches_the_cloud_database(): void
    {
        ns()->option->set( 'ns_cloud_host', 'localhost' );
        ns()->option->set( 'ns_cloud_password', 'secret' );
        ns()->option->set( 'ns_cloud_database', $this->cloudPath );

        $exitCode = Artisan::call( 'ns:cloud-ping' );

        $this->assertSame( 0, $exitCode );
        $this->assertStringContainsString( 'pinged successfully', Artisan::output() );
    }

    public function test_ping_reports_failure_when_cloud_is_unreachable(): void
    {
        ns()->option->set( 'ns_cloud_host', 'localhost' );
        ns()->option->set( 'ns_cloud_password', 'secret' );

        /**
         * A directory can never be opened as an sqlite database,
         * which simulates an unreachable cloud server.
         */
        ns()->option->set( 'ns_cloud_database', storage_path() );

        $exitCode = Artisan::call( 'ns:cloud-ping' );

        $this->assertSame( 1, $exitCode );
        $this->assertStringContainsString( 'ping failed', Artisan::output() );
    }
}
