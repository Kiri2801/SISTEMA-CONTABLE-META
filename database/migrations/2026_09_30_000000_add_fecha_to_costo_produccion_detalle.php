<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class AddFechaToCostoProduccionDetalle extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasColumn('web.costo_produccion_detalle', 'fecha')) {
            DB::statement("ALTER TABLE web.costo_produccion_detalle ADD fecha DATE NULL;");
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        if (Schema::hasColumn('web.costo_produccion_detalle', 'fecha')) {
            DB::statement("ALTER TABLE web.costo_produccion_detalle DROP COLUMN fecha;");
        }
    }
}
