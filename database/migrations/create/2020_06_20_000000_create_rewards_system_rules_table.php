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
        if ( ! Schema::hasTable( 'genepos_rewards_system_rules' ) ) {
            Schema::createIfMissing( 'genepos_rewards_system_rules', function ( Blueprint $table ) {
                $table->bigIncrements( 'id' );
                $table->decimal( 'from', 18, 5 );
                $table->decimal( 'to', 18, 5 );
                $table->decimal( 'reward', 18, 5 );
                $table->integer( 'reward_id' );
                $table->string( 'uuid' )->nullable();
                $table->integer( 'author_id' );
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
        if ( Schema::hasTable( 'genepos_rewards_system_rules' ) ) {
            Schema::dropIfExists( 'genepos_rewards_system_rules' );
        }
    }
};
