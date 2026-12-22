<?php

namespace Tests\Feature;

use App\Exceptions\NotAllowedException;
use App\Services\ModulesService;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ModuleUploadLockTest extends TestCase
{
    public function test_manual_upload_remains_locked(): void
    {
        $originalLockValue = getenv( 'NS_LOCK_MODULES' );

        putenv( 'NS_LOCK_MODULES=true' );

        try {
            $this->expectException( NotAllowedException::class );

            app( ModulesService::class )->upload( UploadedFile::fake()->create( 'module.zip' ) );
        } finally {
            $originalLockValue === false
                ? putenv( 'NS_LOCK_MODULES' )
                : putenv( 'NS_LOCK_MODULES=' . $originalLockValue );
        }
    }
}
