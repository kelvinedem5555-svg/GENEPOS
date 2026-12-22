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
        if ( ! Schema::hasTable( 'genepos_taxes' ) ) {
            Schema::createIfMissing( 'genepos_taxes', function ( Blueprint $table ) {
                $table->bigIncrements( 'id' );
                $table->string( 'name' );
                $table->text( 'description' )->nullable();
                $table->float( 'rate', 18, 5 );
                $table->integer( 'tax_group_id' );
                $table->integer( 'author_id' );
                $table->string( 'uuid' )->nullable();
                $table->timestamps();
            } );
        }

        if ( ! Schema::hasTable( 'genepos_taxes_groups' ) ) {
            Schema::createIfMissing( 'genepos_taxes_groups', function ( Blueprint $table ) {
                $table->bigIncrements( 'id' );
                $table->string( 'name' );
                $table->text( 'description' )->nullable();
                $table->integer( 'author_id' );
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
        if ( Schema::hasTable( 'genepos_taxes' ) ) {
            Schema::dropIfExists( 'genepos_taxes' );
        }

        if ( Schema::hasTable( 'genepos_taxes_groups' ) ) {
            Schema::dropIfExists( 'genepos_taxes_groups' );
        }
    }
};
