<?php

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
        if ( ! Schema::hasTable( 'genepos_users_widgets' ) ) {
            Schema::create( 'genepos_users_widgets', function ( Blueprint $table ) {
                $table->uuid( 'id' )->primary();
                $table->string( 'identifier' );
                $table->string( 'column' );
                $table->string( 'class_name' );
                $table->integer( 'position' );
                $table->string( 'layout', 3 )->nullable();
                $table->integer( 'user_id' );
                $table->timestamps();
                $table->unique( [ 'user_id', 'identifier' ], 'users_widgets_user_identifier_unique' );
                $table->index( [ 'user_id', 'position' ], 'users_widgets_user_position_index' );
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
        Schema::dropIfExists( 'genepos_users_widgets' );
    }
};
