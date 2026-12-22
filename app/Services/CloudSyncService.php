<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class CloudSyncService
{
    /**
     * Sales-critical tables synced right after each sale.
     * Parents first so foreign keys resolve while inserting.
     *
     * @var array<int, string>
     */
    public const CORE_SYNC_TABLES = [
        'genepos_users',
        'genepos_products',
        'genepos_orders',
        'genepos_orders_products',
        'genepos_orders_payments',
    ];

    public function __construct( private string $cloudConnection = 'supabase' ) {}

    public function withConnection( string $connection ): self
    {
        $this->cloudConnection = $connection;

        return $this;
    }

    /**
     * Split a PostgreSQL connection string (postgresql://user:password@host:port/database)
     * into the connection option keys. Returns an empty array when the URL is invalid.
     *
     * @return array{host?: string, port?: string, database?: string, username?: string, password?: string}
     */
    public static function parseConnectionUrl( string $url ): array
    {
        $url = trim( $url );

        if ( $url === '' || ! preg_match( '#^postgres(ql)?://#i', $url ) ) {
            return [];
        }

        $parts = parse_url( $url );

        if ( $parts === false || empty( $parts[ 'host' ] ) ) {
            return [];
        }

        return array_filter( [
            'host' => $parts[ 'host' ],
            'port' => isset( $parts[ 'port' ] ) ? (string) $parts[ 'port' ] : '',
            'database' => isset( $parts[ 'path' ] ) ? ltrim( $parts[ 'path' ], '/' ) : '',
            'username' => isset( $parts[ 'user' ] ) ? rawurldecode( $parts[ 'user' ] ) : '',
            'password' => isset( $parts[ 'pass' ] ) ? rawurldecode( $parts[ 'pass' ] ) : '',
        ], fn( $value ) => $value !== '' );
    }

    /**
     * Point the cloud connection at the stored credentials.
     * A connection string (ns_cloud_url / SUPABASE_DB_URL) wins when set;
     * otherwise the individual options win and SUPABASE_DB_* env values
     * are the fallback.
     */
    public function configureConnection(): void
    {
        $fromUrl = self::parseConnectionUrl( $this->setting( 'ns_cloud_url', 'SUPABASE_DB_URL', '' ) );

        $overrides = $fromUrl !== [] ? $fromUrl : array_filter( [
            'host' => $this->setting( 'ns_cloud_host', 'SUPABASE_DB_HOST', '' ),
            'port' => $this->setting( 'ns_cloud_port', 'SUPABASE_DB_PORT', '5432' ),
            'database' => $this->setting( 'ns_cloud_database', 'SUPABASE_DB_DATABASE', 'postgres' ),
            'username' => $this->setting( 'ns_cloud_username', 'SUPABASE_DB_USERNAME', 'postgres' ),
            'password' => $this->setting( 'ns_cloud_password', 'SUPABASE_DB_PASSWORD', '' ),
        ], fn( $value ) => $value !== '' );

        if ( $overrides !== [] ) {
            config( [ 'database.connections.' . $this->cloudConnection => array_merge(
                config( 'database.connections.' . $this->cloudConnection, [] ),
                $overrides
            ) ] );

            DB::purge( $this->cloudConnection );
        }
    }

    protected function setting( string $option, string $env, string $default ): string
    {
        $value = (string) ns()->option->get( $option, '' );

        if ( $value !== '' ) {
            return $value;
        }

        return (string) env( $env, $default );
    }

    public function isEnabled(): bool
    {
        return ns()->option->get( 'ns_cloud_enabled', 'no' ) === 'yes';
    }

    public function isConfigured(): bool
    {
        $this->configureConnection();

        $config = config( 'database.connections.' . $this->cloudConnection, [] );

        return ( $config['host'] ?? '' ) !== '' && ( $config['password'] ?? '' ) !== '';
    }

    /**
     * Check the cloud database can be reached.
     *
     * @return array{status: string, message: string}
     */
    public function testConnection(): array
    {
        if ( ! $this->isConfigured() ) {
            return [ 'status' => 'failed', 'message' => __( 'The cloud database credentials are not configured.' ) ];
        }

        try {
            DB::connection( $this->cloudConnection )->getPdo();

            return [ 'status' => 'success', 'message' => __( 'The cloud database connection was successful.' ) ];
        } catch ( \Exception $e ) {
            Log::warning( 'Cloud database connection failed: ' . $e->getMessage() );

            return [ 'status' => 'failed', 'message' => __( 'Unable to reach the cloud database.' ) ];
        }
    }

    protected function lastSyncKey( string $table ): string
    {
        return 'ns_cloud_sync_' . $table;
    }

    /**
     * Every store table that can be mirrored, parents first so foreign
     * keys resolve while inserting on the cloud. Tables without an
     * "updated_at" column are included: they are simply pushed fully
     * on each run.
     *
     * @return array<int, string>
     */
    public function getSyncTables(): array
    {
        $prefix = Schema::getConnection()->getTablePrefix();

        $normalize = function ( string $table ) use ( $prefix ): string {
            $table = str_contains( $table, '.' ) ? substr( $table, strrpos( $table, '.' ) + 1 ) : $table;

            return $prefix !== '' && str_starts_with( $table, $prefix ) ? substr( $table, strlen( $prefix ) ) : $table;
        };

        $tables = collect( Schema::getTableListing() )
            ->map( $normalize )
            ->filter( fn( $table ) => str_starts_with( $table, 'genepos_' ) && Schema::hasColumn( $table, 'id' ) )
            ->unique()
            ->values();

        $parents = [];

        foreach ( $tables as $table ) {
            $parents[ $table ] = collect( Schema::getForeignKeys( $table ) )
                ->pluck( 'foreign_table' )
                ->map( $normalize )
                ->filter( fn( $parent ) => $parent !== $table && $tables->contains( $parent ) )
                ->unique()
                ->values()
                ->all();
        }

        /**
         * Topological sort (parents first). Cycles fall back to the
         * remaining alphabetical order.
         */
        $sorted = [];
        $remaining = $tables->sort()->values()->all();

        while ( $remaining !== [] ) {
            $ready = array_values( array_filter( $remaining, fn( $table ) => array_diff( $parents[ $table ], $sorted ) === [] ) );

            if ( $ready === [] ) {
                $ready = $remaining;
            }

            foreach ( $ready as $table ) {
                $sorted[] = $table;
                $remaining = array_values( array_diff( $remaining, [ $table ] ) );
            }
        }

        return $sorted;
    }

    /**
     * Push new and updated rows for one table, then mirror deletions.
     *
     * @return array{table: string, status: string, pushed: int, deleted: int, message: string}
     */
    public function syncTable( string $table ): array
    {
        $hasTimestamp = Schema::hasColumn( $table, 'updated_at' );

        $lastSync = $hasTimestamp ? ns()->option->get( $this->lastSyncKey( $table ) ) : null;

        $query = DB::table( $table );

        if ( $hasTimestamp ) {
            $query->orderBy( 'updated_at' );

            /**
             * Greater-or-equal on purpose: sqlite only stores whole
             * seconds, so a strict comparison would miss rows updated
             * within the same second. Upserts keep re-pushes harmless.
             */
            if ( is_string( $lastSync ) && $lastSync !== '' ) {
                $query->where( 'updated_at', '>=', $lastSync );
            }
        }

        $pushed = 0;
        $maxStamp = is_string( $lastSync ) ? $lastSync : null;

        $query->chunkById( 200, function ( $rows ) use ( $table, $hasTimestamp, &$pushed, &$maxStamp ) {
            $records = $rows->map( fn( $row ) => (array) $row )->all();

            if ( $records === [] ) {
                return;
            }

            $updateColumns = array_values( array_diff( array_keys( $records[0] ), [ 'id' ] ) );

            DB::connection( $this->cloudConnection )->table( $table )->upsert( $records, [ 'id' ], $updateColumns );

            $pushed += count( $records );

            if ( $hasTimestamp ) {
                $maxStamp = max( array_merge( [ $maxStamp ], array_column( $records, 'updated_at' ) ) );
            }
        }, 'id' );

        if ( $hasTimestamp && is_string( $maxStamp ) && $maxStamp !== '' ) {
            ns()->option->set( $this->lastSyncKey( $table ), $maxStamp );
        }

        $deleted = $this->syncDeletions( $table );

        $this->fixSequence( $table );

        return [ 'table' => $table, 'status' => 'success', 'pushed' => $pushed, 'deleted' => $deleted, 'message' => __( 'Table synced.' ) ];
    }

    /**
     * Delete cloud rows that no longer exist locally. Skipped entirely
     * when the local table is empty, so an accidental local wipe can
     * never erase the cloud copy.
     */
    public function syncDeletions( string $table ): int
    {
        $localIds = DB::table( $table )->pluck( 'id' );

        if ( $localIds->isEmpty() ) {
            Log::warning( 'Cloud deletion sync skipped for ' . $table . ': local table is empty.' );

            return 0;
        }

        $staleIds = DB::connection( $this->cloudConnection )
            ->table( $table )
            ->whereNotIn( 'id', $localIds->all() )
            ->pluck( 'id' );

        if ( $staleIds->isEmpty() ) {
            return 0;
        }

        if ( $staleIds->count() > 100 ) {
            Log::warning( 'Cloud deletion sync removing ' . $staleIds->count() . ' rows from ' . $table . '.' );
        }

        $deleted = 0;

        foreach ( $staleIds->chunk( 500 ) as $chunk ) {
            $deleted += DB::connection( $this->cloudConnection )->table( $table )->whereIn( 'id', $chunk->all() )->delete();
        }

        return $deleted;
    }

    /**
     * Postgres sequences don't advance on explicit-id inserts,
     * so future cloud-side inserts would collide. Realign them.
     */
    protected function fixSequence( string $table ): void
    {
        try {
            $connection = DB::connection( $this->cloudConnection );

            if ( $connection->getDriverName() !== 'pgsql' ) {
                return;
            }

            if ( ! Schema::connection( $this->cloudConnection )->hasColumn( $table, 'id' ) ) {
                return;
            }

            /**
             * Tables keyed by uuid (or without a sequence) have
             * nothing to realign; asking for max(uuid) would error.
             */
            $sequence = $connection->selectOne( "SELECT pg_get_serial_sequence(?, 'id') AS sequence", [ $table ] )->sequence ?? null;

            if ( ! $sequence ) {
                return;
            }

            $max = $connection->table( $table )->max( 'id' );

            if ( is_numeric( $max ) ) {
                $connection->statement(
                    'SELECT setval(?, ?)',
                    [ $sequence, (int) $max ]
                );
            }
        } catch ( \Exception $e ) {
            Log::warning( 'Cloud sequence fix failed for ' . $table . ': ' . $e->getMessage() );
        }
    }

    /**
     * Push every mirrored table, parents first. When no table list
     * is provided, every store table is synced.
     *
     * @return array{status: string, tables: array, message: string}
     */
    public function syncAll( ?array $tables = null ): array
    {
        $this->configureConnection();

        $results = [];
        $failed = 0;

        foreach ( $tables ?? $this->getSyncTables() as $table ) {
            try {
                $results[] = $this->syncTable( $table );
            } catch ( \Exception $e ) {
                $failed++;

                Log::error( 'Cloud sync failed for ' . $table . ': ' . $e->getMessage() );

                $results[] = [ 'table' => $table, 'status' => 'failed', 'pushed' => 0, 'deleted' => 0, 'message' => $e->getMessage() ];
            }
        }

        return [
            'status' => $failed === 0 ? 'success' : 'partial',
            'tables' => $results,
            'message' => $failed === 0
                ? __( 'The cloud database is up to date.' )
                : __( 'Some tables failed to sync. Check the logs.' ),
        ];
    }
}
