<?php

namespace App\Console\Commands;

use App\Services\SmsService;
use Illuminate\Console\Command;

class SmsTestCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'ns:sms-test {phone} {--message=}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send a test SMS using the configured provider.';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $service = app()->make( SmsService::class );
        $result = $service->send(
            $this->argument( 'phone' ),
            $this->option( 'message' ) ?: __( 'This is a test SMS from GenePOS.' )
        );

        $this->info( 'Status: ' . $result[ 'status' ] );
        $this->info( 'Message: ' . $result[ 'message' ] );

        return $result[ 'status' ] === 'success' ? self::SUCCESS : self::FAILURE;
    }
}
