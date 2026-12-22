<?php

declare(strict_types=1);

$applicationBasePath = realpath( dirname( __DIR__ ) );

if ( $applicationBasePath === false ||
    ! is_file( $applicationBasePath . '/bootstrap/app.php' ) ||
    ! is_file( $applicationBasePath . '/vendor/autoload.php' ) ) {
    throw new RuntimeException( 'Unable to locate the GenePOS application root.' );
}

$_ENV['APP_BASE_PATH'] = $applicationBasePath;
$_SERVER['APP_BASE_PATH'] = $applicationBasePath;

putenv( "APP_BASE_PATH={$applicationBasePath}" );

/**
 * A cached config ignores phpunit.xml environment overrides,
 * which would point the test suite at the live database.
 * Refuse to run until the cache is cleared.
 */
if ( is_file( $applicationBasePath . '/bootstrap/cache/config.php' ) ) {
    throw new RuntimeException( 'A cached configuration was detected. Run "php artisan config:clear" before running the test suite, otherwise tests would use the live database.' );
}

require_once $applicationBasePath . '/vendor/autoload.php';
