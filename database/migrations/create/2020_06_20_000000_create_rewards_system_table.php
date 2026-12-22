<?php

/**
 * Table Migration
 **/

use App\Classes\Schema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if ( ! Schema::hasTable( 'genepos_rewards_system' ) ) {
            Schema::createIfMissing( 'genepos_rewards_system', function ( Blueprint $table ) {
                $table->bigIncrements( 'id' );
                $table->integer( 'author_id' );
                $table->string( 'name' );
                $table->decimal( 'target', 18, 5 )->default( 0 );
                $table->text( 'description' )->nullable();
                $table->integer( 'coupon_id' )->nullable();
                $table->string( 'uuid' )->nullable();
                $table->timestamps();
            } );
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        if ( Schema::hasTable( 'genepos_rewards_system' ) ) {
            Schema::dropIfExists( 'genepos_rewards_system' );
        }
    }
};
