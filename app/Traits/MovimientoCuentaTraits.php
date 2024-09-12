<?php

namespace App\Traits;

use App\Modelos\WEBHistorialMigrar;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Crypt;
use App\Modelos\WEBViewMigrarCompras;
use App\Modelos\WEBAsientoModelo;
use App\Modelos\WEBAsiento;
use App\Modelos\WEBAsientoMovimiento;

use App\Modelos\CMPReferecenciaAsoc;
use App\Modelos\CMPOrden;
use App\Modelos\STDEmpresa;
use App\Modelos\WEBCuentaDetraccion;
use App\Modelos\CMPCategoria;
use App\Modelos\WEBCuentaContable;

use View;
use Session;
use Hashids;
Use Nexmo;
use Keygen;
use PDO;

trait MovimientoCuentaTraits
{

    public function obtener_tabla_movimiento_cuenta($fecha_inicio, $fecha_fin, $cod_empresa, $nro_cuenta, $decimales)
    {
        $array_lista_movimiento_cuenta = array();

        $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.MOVIMIENTO_CUENTA_XFECHA
                                                            @FECHA_INICIO = ?,
                                                            @FECHA_FIN = ?,
                                                            @COD_EMPRESA = ?,
                                                            @COD_CUENTA = ?,
                                                            @CAN_DIGITOS = ?');

        $stmt->bindParam(1, $fecha_inicio , PDO::PARAM_STR);
        $stmt->bindParam(2, $fecha_fin ,PDO::PARAM_STR);
        $stmt->bindParam(3, $cod_empresa  ,PDO::PARAM_STR);
        $stmt->bindParam(4, $nro_cuenta ,PDO::PARAM_STR);
        $stmt->bindParam(5, $decimales  ,PDO::PARAM_INT);
        $stmt->execute();

        while ($row = $stmt->fetch()){
            array_push($array_lista_movimiento_cuenta, $row);
        }

        return $array_lista_movimiento_cuenta;
    }

    public function obtener_tabla_analisis_cuenta($anio, $mes, $ind_del_al, $nro_cuentas, $ind_empresa,
                                                  $cod_empresa_ini, $cod_empresa_fin, $cod_moneda,
                                                  $orden_reporte, $ind_analisis)
    {
        $array_lista_analisis_cuenta = array();

        $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.ANALISIS_XREFERENCIA_XDOCUMENTO
                                                            @ANIO = ?,
                                                            @MES = ?,
                                                            @IND_DEL_AL = ?,
                                                            @COD_EMPRESA = ?,
                                                            @NRO_CUENTAS = ?,
                                                            @IND_CLIENTE_PROVEEDOR = ?,
                                                            @COD_CLIPROV_INI = ?,
                                                            @COD_CLIPROV_FIN = ?,
                                                            @COD_MONEDA = ?,
                                                            @ORDEN_REPORTE = ?,
                                                            @IND_ANALISIS = ?');

        $cod_empresa = Session::get('empresas_meta')->COD_EMPR;

        $stmt->bindParam(1, $anio , PDO::PARAM_STR);
        $stmt->bindParam(2, $mes ,PDO::PARAM_STR);
        $stmt->bindParam(3, $ind_del_al  ,PDO::PARAM_STR);
        $stmt->bindParam(4, $cod_empresa ,PDO::PARAM_STR);
        $stmt->bindParam(5, $nro_cuentas  ,PDO::PARAM_STR);
        $stmt->bindParam(6, $ind_empresa , PDO::PARAM_STR);
        $stmt->bindParam(7, $cod_empresa_ini ,PDO::PARAM_STR);
        $stmt->bindParam(8, $cod_empresa_fin  ,PDO::PARAM_STR);
        $stmt->bindParam(9, $cod_moneda ,PDO::PARAM_STR);
        $stmt->bindParam(10, $orden_reporte  ,PDO::PARAM_STR);
        $stmt->bindParam(11, $ind_analisis  ,PDO::PARAM_STR);
        $stmt->execute();

        while ($row = $stmt->fetch()){
            array_push($array_lista_analisis_cuenta, $row);
        }

        return $array_lista_analisis_cuenta;
    }

}