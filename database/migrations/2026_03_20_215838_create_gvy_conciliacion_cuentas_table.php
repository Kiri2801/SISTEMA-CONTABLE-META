<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateGvyConciliacionCuentasTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('WEB.gvy_conciliacion_cuentas', function (Blueprint $table) {
            $table->increments('id');
            $table->string('COD_EMPR', 50);
            $table->string('ANO_AS', 4)->nullable();
            $table->string('COMPRO', 50)->nullable();
            $table->string('ORIGEN', 50)->nullable();
            $table->string('CUENTA', 50)->nullable();
            $table->string('CCOSTO', 50)->nullable();
            $table->string('CODDOC', 50)->nullable();
            $table->string('NRODOC', 50)->nullable();
            $table->string('DOCREF', 50)->nullable();
            $table->string('NROREF', 50)->nullable();
            $table->string('FVENCI', 100)->nullable();
            $table->string('IDREFE', 50)->nullable();
            $table->string('NOMREF', 255)->nullable();
            $table->string('RUCREF', 50)->nullable();
            $table->string('GLOSA', 500)->nullable();
            $table->string('TMOVIM', 50)->nullable();
            $table->decimal('DEBE', 18, 2)->default(0);
            $table->decimal('HABER', 18, 2)->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('WEB.gvy_conciliacion_cuentas');
    }
}
