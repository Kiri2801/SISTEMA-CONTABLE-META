<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Crypt;
use App\Modelos\WEBCuentaContable;
use App\Modelos\WEBProductoEmpresa;
use App\Modelos\ALMProducto;
use App\Modelos\WEBHistorialMigrar;

use View;
use Session;
use Hashids;
Use Nexmo;
use Keygen;

use App\Traits\GeneralesTraits;
use App\Traits\PlanContableTraits;
use App\Traits\ConfiguracionProductoTraits;
use App\Traits\MigrarCompraTraits;
use App\Traits\MigrarCompraLiquidacionTraits;


class MigrarCompraController extends Controller
{

	use GeneralesTraits;
	use PlanContableTraits;
	use ConfiguracionProductoTraits;
	use MigrarCompraTraits;
	use MigrarCompraLiquidacionTraits;

	public $tipo_asiento = 'TAS0000000000004';

	public function actionMigrarCompras()
	{

		set_time_limit(0);

		//BUSCAR ASIENTOS
		$lista_compras_migrar_emitido = $this->mv_lista_compras_migrar_agrupado_emitido($this->array_empresas,$this->anio_inicio);
		$lista_compras_migrar_anulado = $this->mv_lista_compras_migrar_agrupado_anulado($this->array_empresas,$this->anio_inicio);

        //$lista_compras_migrar_anulado = array();

        dd($lista_compras_migrar_emitido);
		$this->mv_agregar_historial_compras($lista_compras_migrar_emitido,$lista_compras_migrar_anulado,$this->tipo_asiento);

		foreach($lista_compras_migrar_emitido as $index => $item){
			$respuesta = $this->mv_update_historial_compras($item->COD_DOCUMENTO_CTBLE,$this->tipo_asiento);
		}
		foreach($lista_compras_migrar_anulado as $index => $item){
			$respuesta = $this->mv_update_historial_compras($item->COD_DOCUMENTO_CTBLE,$this->tipo_asiento);
		}

		// ASIGNAR ASIENTO
		$lista_compras = $this->mv_lista_compras_asignar($this->array_empresas,$this->tipo_asiento);

        //GENERAR ASIENTO
		foreach($lista_compras as $index => $item){
			//$respuesta2 = $this->mv_asignar_asiento_modelo($item,$this->tipo_asiento);
            $this->mv_asignar_asiento_modelo($item,$this->tipo_asiento);
		}

		//$this->mc_asignar_totales_ceros();
		print_r("Operación realizada con éxito");
		return Redirect::to('/bienvenido');

	}


	public function actionMigrarLiquidacionCompras()
	{

		set_time_limit(0);

		//buscar asiento
		$lista_compras_liquidacion_migra 	= 	$this->mvl_lista_compras_liquidacion_migrar_agrupado();
		foreach($lista_compras_liquidacion_migra as $index => $item){
			$respuesta2 = $this->mvl_asignar_asiento_liquidacion_compra($item,$this->tipo_asiento);
		}

		//$this->mc_asignar_totales_ceros();
		print_r("se realizo con exito");
		//return Redirect::to('/bienvenido');

	}

    public function actionMigrarComprasEmpresas()
    {

        set_time_limit(0);

        $anio = $this->anio;
        $mes = '';

        $this->ejecutar_asientos_compras_no_emitidas($anio, $mes, Session::get('empresas_meta')->COD_EMPR, 'TAS0000000000007');
        $this->ejecutar_asientos_compras_emitidas($anio, $mes, Session::get('empresas_meta')->COD_EMPR, $this->tipo_asiento);

        return Redirect::to('/bienvenido');

    }



}
