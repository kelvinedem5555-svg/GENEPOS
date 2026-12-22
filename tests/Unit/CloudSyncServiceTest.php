<?php

namespace Tests\Unit;

use App\Models\Option;
use App\Models\User;
use App\Services\CloudSyncService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CloudSyncServiceTest extends TestCase
{
    private string $cloudPath;

    private array $backedUpOptions = [];

    private array $cloudOptions = [
        'ns_cloud_enabled',
        'ns_cloud_url',
        'ns_cloud_host',
        'ns_cloud_port',
        'ns_cloud_database',
        'ns_cloud_username',
        'ns_cloud_password',
        'ns_cloud_sync_genepos_users',
        'ns_cloud_sync_cloud_scratch',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        Artisan::call( 'migrate', [ '--force' => true ] );

        User::where( 'username', 'like', 'cloud%' )->delete();

        foreach ( [ 'genepos_options', 'genepos_users' ] as $table ) {
            if ( ! Schema::hasTable( $table ) ) {
                ns()->update->executeMigrationFromFileName(
                    $table === 'genepos_options'
                        ? '2017_12_29_174613_create_options_table'
                        : '2014_10_13_000000_create_users_table'
                );
            }
        }

        foreach ( $this->cloudOptions as $key ) {
            $this->backedUpOptions[ $key ] = ns()->option->get( $key );
        }

        /**
         * Mirror the local schema by copying the test database
         * file, then empty the mirrored users table.
         */
        $this->cloudPath = storage_path( 'cloud-test.sqlite' );

        @unlink( $this->cloudPath );

        copy( config( 'database.connections.sqlite.database' ), $this->cloudPath );

        config( [
            'database.connections.cloud_test' => [
                'driver' => 'sqlite',
                'database' => $this->cloudPath,
                'prefix' => env( 'DB_PREFIX', '' ),
                'foreign_key_constraints' => true,
            ],
        ] );

        DB::purge( 'cloud_test' );
        DB::connection( 'cloud_test' )->table( 'genepos_users' )->delete();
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

        DB::purge( 'cloud_test' );
        @unlink( $this->cloudPath );

        parent::tearDown();
    }

    private function makeService(): CloudSyncService
    {
        ns()->option->set( 'ns_cloud_enabled', 'yes' );
        ns()->option->set( 'ns_cloud_host', 'localhost' );
        ns()->option->set( 'ns_cloud_password', 'secret' );

        return ( new CloudSyncService )->withConnection( 'cloud_test' );
    }

    public function test_sync_pushes_new_rows_to_cloud(): void
    {
        $user = new User;
        $user->username = 'cloudcustomer';
        $user->email = 'cloudcustomer@example.com';
        $user->password = bcrypt( 'secret' );
        $user->active = true;
        $user->save();

        $result = $this->makeService()->syncTable( 'genepos_users' );

        $this->assertSame( 'success', $result[ 'status' ] );
        $this->assertGreaterThanOrEqual( 1, $result[ 'pushed' ] );
        $this->assertDatabaseHas( 'genepos_users', [ 'username' => 'cloudcustomer' ], 'cloud_test' );
        $this->assertNotNull( ns()->option->get( 'ns_cloud_sync_genepos_users' ) );

        $user->delete();
    }

    public function test_sync_updates_changed_rows_only(): void
    {
        $user = new User;
        $user->username = 'cloudrepeat';
        $user->email = 'cloudrepeat@example.com';
        $user->password = bcrypt( 'secret' );
        $user->active = true;
        $user->save();

        $service = $this->makeService();
        $service->syncTable( 'genepos_users' );

        $user->email = 'cloudchanged@example.com';
        $user->save();

        $result = $service->syncTable( 'genepos_users' );

        $this->assertGreaterThanOrEqual( 1, $result[ 'pushed' ] );
        $this->assertDatabaseHas( 'genepos_users', [ 'email' => 'cloudchanged@example.com' ], 'cloud_test' );

        $service->syncTable( 'genepos_users' );

        $this->assertSame(
            1,
            DB::connection( 'cloud_test' )->table( 'genepos_users' )->where( 'username', 'cloudrepeat' )->count()
        );

        $user->delete();
    }

    public function test_sync_requires_configuration(): void
    {
        $service = new CloudSyncService;

        $this->assertSame( 'failed', $service->testConnection()[ 'status' ] );
    }

    public function test_connection_url_is_parsed_and_preferred(): void
    {
        $url = 'postgresql://postgres.demo:p%40ssword@db.example.supabase.co:5432/postgres';
        $parsed = CloudSyncService::parseConnectionUrl( $url );

        $this->assertSame( 'db.example.supabase.co', $parsed[ 'host' ] );
        $this->assertSame( '5432', $parsed[ 'port' ] );
        $this->assertSame( 'postgres', $parsed[ 'database' ] );
        $this->assertSame( 'postgres.demo', $parsed[ 'username' ] );
        $this->assertSame( 'p@ssword', $parsed[ 'password' ] );

        $this->assertSame( [], CloudSyncService::parseConnectionUrl( 'not-a-url' ) );
        $this->assertSame( [], CloudSyncService::parseConnectionUrl( '' ) );

        ns()->option->set( 'ns_cloud_url', $url );
        ns()->option->set( 'ns_cloud_host', 'ignored-host' );

        $service = ( new CloudSyncService )->withConnection( 'cloud_test' );
        $service->configureConnection();

        $this->assertSame( 'db.example.supabase.co', config( 'database.connections.cloud_test.host' ) );
        $this->assertSame( 'p@ssword', config( 'database.connections.cloud_test.password' ) );
    }

    private function makeScratchTables(): void
    {
        foreach ( [ null, 'cloud_test' ] as $connection ) {
            Schema::connection( $connection )->dropIfExists( 'cloud_scratch' );
            Schema::connection( $connection )->create( 'cloud_scratch', function ( Blueprint $table ) {
                $table->bigIncrements( 'id' );
                $table->string( 'name' )->nullable();
                $table->timestamps();
            } );
        }
    }

    private function dropScratchTables(): void
    {
        foreach ( [ null, 'cloud_test' ] as $connection ) {
            Schema::connection( $connection )->dropIfExists( 'cloud_scratch' );
        }
    }

    private function scratchRow( ?string $connection, string $name ): void
    {
        $now = now()->toDateTimeString();

        DB::connection( $connection )->table( 'cloud_scratch' )->insert( [
            'name' => $name,
            'created_at' => $now,
            'updated_at' => $now,
        ] );
    }

    public function test_sync_removes_cloud_rows_missing_locally(): void
    {
        $this->makeScratchTables();

        try {
            $this->scratchRow( null, 'keep' );
            $this->scratchRow( null, 'remove-me' );
            $this->scratchRow( 'cloud_test', 'keep' );
            $this->scratchRow( 'cloud_test', 'remove-me' );
            $this->scratchRow( 'cloud_test', 'stale' );

            DB::table( 'cloud_scratch' )->where( 'name', 'remove-me' )->delete();

            $service = $this->makeService();
            $result = $service->syncTable( 'cloud_scratch' );

            $this->assertSame( 'success', $result[ 'status' ] );
            $this->assertSame( 2, $result[ 'deleted' ] );
            $this->assertDatabaseHas( 'cloud_scratch', [ 'name' => 'keep' ], 'cloud_test' );
            $this->assertDatabaseMissing( 'cloud_scratch', [ 'name' => 'remove-me' ], 'cloud_test' );
            $this->assertDatabaseMissing( 'cloud_scratch', [ 'name' => 'stale' ], 'cloud_test' );
        } finally {
            $this->dropScratchTables();
        }
    }

    public function test_sync_tables_cover_every_store_table(): void
    {
        $tables = ( new CloudSyncService )->getSyncTables();

        $this->assertGreaterThan( 50, count( $tables ) );

        foreach ( [ 'genepos_users', 'genepos_products', 'genepos_orders', 'genepos_orders_products', 'genepos_orders_payments', 'genepos_options' ] as $table ) {
            $this->assertContains( $table, $tables );
        }
    }

    public function test_sync_tables_place_parents_before_children(): void
    {
        Schema::dropIfExists( 'genepos_zzz_child' );
        Schema::dropIfExists( 'genepos_zzz_parent' );

        Schema::create( 'genepos_zzz_parent', function ( Blueprint $table ) {
            $table->bigIncrements( 'id' );
        } );

        Schema::create( 'genepos_zzz_child', function ( Blueprint $table ) {
            $table->bigIncrements( 'id' );
            $table->foreignId( 'genepos_zzz_parent_id' )->constrained( 'genepos_zzz_parent' );
        } );

        try {
            $tables = ( new CloudSyncService )->getSyncTables();

            $parentIndex = array_search( 'genepos_zzz_parent', $tables, true );
            $childIndex = array_search( 'genepos_zzz_child', $tables, true );

            $this->assertNotFalse( $parentIndex );
            $this->assertNotFalse( $childIndex );
            $this->assertLessThan( $childIndex, $parentIndex );
        } finally {
            Schema::dropIfExists( 'genepos_zzz_child' );
            Schema::dropIfExists( 'genepos_zzz_parent' );
        }
    }

    public function test_sync_pushes_tables_without_timestamps_fully(): void
    {
        foreach ( [ null, 'cloud_test' ] as $connection ) {
            Schema::connection( $connection )->dropIfExists( 'cloud_scratch_plain' );
            Schema::connection( $connection )->create( 'cloud_scratch_plain', function ( Blueprint $table ) {
                $table->bigIncrements( 'id' );
                $table->string( 'name' )->nullable();
            } );
        }

        try {
            DB::table( 'cloud_scratch_plain' )->insert( [ 'name' => 'plain-row' ] );

            $service = $this->makeService();
            $result = $service->syncTable( 'cloud_scratch_plain' );

            $this->assertSame( 'success', $result[ 'status' ] );
            $this->assertSame( 1, $result[ 'pushed' ] );
            $this->assertDatabaseHas( 'cloud_scratch_plain', [ 'name' => 'plain-row' ], 'cloud_test' );
            $this->assertNull( ns()->option->get( 'ns_cloud_sync_cloud_scratch_plain' ) );
        } finally {
            foreach ( [ null, 'cloud_test' ] as $connection ) {
                Schema::connection( $connection )->dropIfExists( 'cloud_scratch_plain' );
            }
        }
    }

    public function test_sync_never_wipes_cloud_when_local_is_empty(): void
    {
        $this->makeScratchTables();

        try {
            $this->scratchRow( 'cloud_test', 'precious' );

            $service = $this->makeService();
            $result = $service->syncTable( 'cloud_scratch' );

            $this->assertSame( 'success', $result[ 'status' ] );
            $this->assertSame( 0, $result[ 'deleted' ] );
            $this->assertDatabaseHas( 'cloud_scratch', [ 'name' => 'precious' ], 'cloud_test' );
        } finally {
            $this->dropScratchTables();
        }
    }
}
