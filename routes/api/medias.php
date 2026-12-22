<?php

use App\Http\Controllers\Dashboard\MediasController;
use App\Http\Middleware\NsRestrictMiddleware;
use Illuminate\Support\Facades\Route;

Route::get( 'medias', [ MediasController::class, 'getMedias' ] )->middleware( NsRestrictMiddleware::arguments( 'genepos.see.medias' ) );
Route::delete( 'medias/{id}', [ MediasController::class, 'deleteMedia' ] )->middleware( NsRestrictMiddleware::arguments( 'genepos.delete.medias' ) );
Route::put( 'medias/{media}', [ MediasController::class, 'updateMedia' ] )->middleware( NsRestrictMiddleware::arguments( 'genepos.update.medias' ) );
Route::post( 'medias/bulk-delete/', [ MediasController::class, 'bulkDeleteMedias' ] )->middleware( NsRestrictMiddleware::arguments( 'genepos.delete.medias' ) );
Route::post( 'medias', [ MediasController::class, 'uploadMedias' ] )->middleware( NsRestrictMiddleware::arguments( 'genepos.upload.medias' ) );
