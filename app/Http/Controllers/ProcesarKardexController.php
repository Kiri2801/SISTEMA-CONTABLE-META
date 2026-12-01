<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Modelos\ProcesarKardex;
use App\Modelos\WEBOpcion;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use DateTime;
use PDO;

use App\Traits\ProduccionLineal;
use App\Traits\HojaCostoTraits;
use App\Traits\CostoProduccionTraits;
use App\Traits\CostoProduccionValidacionTraits;
use App\Traits\CostoProduccionRecalculoTraits;
use App\Traits\CostoProduccionRecalculoCostoServTraits;
use App\Traits\ResumenCostoProduccionTraits;
use App\Traits\ComparacionCostoProduccionTraits;
use App\Traits\CostoProduccionTraitsContable;
use App\Traits\CostoProducciondetalleMesTraits;
use App\Traits\KardexMatAuxiliaresTraits;
use App\Traits\CostoCascaraTraits;
use App\Traits\CostoMaquilaTraits;
use App\Traits\GestionHistoricoKardexTrait;
use App\Traits\ValidacionCuentasPTTrait;

class ProcesarKardexController extends Controller
{
    use ProduccionLineal;
    use HojaCostoTraits;
    use CostoProduccionTraits;
    use CostoProduccionValidacionTraits;
    use CostoProduccionRecalculoTraits;
    use CostoProduccionRecalculoCostoServTraits;
    use ResumenCostoProduccionTraits;
    use ComparacionCostoProduccionTraits;
    use CostoProduccionTraitsContable;
    use CostoProducciondetalleMesTraits;
    use KardexMatAuxiliaresTraits;
    use CostoCascaraTraits;
    use CostoMaquilaTraits;
    use GestionHistoricoKardexTrait;
    use ValidacionCuentasPTTrait;

    /**
     * Muestra la vista principal de la opción "Procesar Kardex"
     */
    public function actionListarView($idopcion = 'opcion')
    {
        View::share('titulo', 'Procesar Kardex');

        $empresas = [
            'TOD'              => 'TODAS LAS EMPRESAS',
            'IACHEM0000007086' => 'INDUAMERICA COMERCIAL S.A.C.',
            'IACHEM0000010394' => 'INDUAMERICA INTERNACIONAL S.A.C.',
        ];

        $centros = [
            'TOD'              => 'TODOS LOS CENTROS',
            'CEN0000000000001' => 'CHICLAYO',
            'CEN0000000000004' => 'RIOJA',
            'CEN0000000000006' => 'BELLAVISTA',
            'CEN0000000000002' => 'LIMA',
        ];

        $meses = [
            1  => 'Enero',
            2  => 'Febrero',
            3  => 'Marzo',
            4  => 'Abril',
            5  => 'Mayo',
            6  => 'Junio',
            7  => 'Julio',
            8  => 'Agosto',
            9  => 'Setiembre',
            10 => 'Octubre',
            11 => 'Noviembre',
            12 => 'Diciembre',
        ];

        $anios = [];
        $currentYear = (int)date('Y');
        for ($y = $currentYear; $y >= 2022; $y--) {
            $anios[$y] = $y;
        }

        $mesActual = (int)date('n');
        $cod_empr_sel = Session::get('empresas_meta') ? Session::get('empresas_meta')->COD_EMPR : 'TOD';

        // Obtener métricas rápidas de los procesos históricos
        $totalProcesos  = ProcesarKardex::count();
        $exitosos       = ProcesarKardex::where('estado', 'EXITOSO')->count();
        $fallidos       = ProcesarKardex::where('estado', 'FALLIDO')->count();
        $ultimoProceso  = ProcesarKardex::orderBy('id', 'desc')->first();

        return view('opciones.listaprocesarkardex', [
            'idopcion'       => $idopcion,
            'empresas'       => $empresas,
            'centros'        => $centros,
            'meses'          => $meses,
            'anios'          => $anios,
            'mesActual'      => $mesActual,
            'anioActual'     => $currentYear,
            'cod_empr_sel'   => $cod_empr_sel,
            'totalProcesos'  => $totalProcesos,
            'exitosos'       => $exitosos,
            'fallidos'       => $fallidos,
            'ultimoProceso'  => $ultimoProceso,
        ]);
    }

    /**
     * Retorna la lista histórica de procesos en formato JSON para la tabla DataTables
     */
    public function actionListarHistorico(Request $request)
    {
        try {
            $cod_empr = $request->input('cod_empr');
            $anio     = $request->input('anio');
            $mes      = $request->input('mes');
            $estado   = $request->input('estado');

            $tipo_proceso = $request->input('tipo_proceso');
            $cod_centro   = $request->input('cod_centro');

            $query = ProcesarKardex::orderBy('id', 'desc');

            if (!empty($cod_empr) && $cod_empr !== 'TOD') {
                $query->where('cod_empr', $cod_empr);
            }
            if (!empty($cod_centro) && $cod_centro !== 'TOD') {
                $query->where('cod_centro', $cod_centro);
            }
            if (!empty($anio) && $anio !== 'TOD') {
                $query->where('anio', (int)$anio);
            }
            if (!empty($mes) && $mes !== 'TOD') {
                $query->where('mes', (int)$mes);
            }
            if (!empty($estado) && $estado !== 'TOD') {
                $query->where('estado', $estado);
            }
            if (!empty($tipo_proceso) && $tipo_proceso !== 'TOD') {
                $query->where('tipo_proceso', $tipo_proceso);
            }

            $historicos = $query->take(150)->get();

            return response()->json([
                'success' => true,
                'message' => 'Histórico obtenido exitosamente',
                'data'    => $historicos
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener el histórico: ' . $e->getMessage(),
                'data'    => []
            ], 500);
        }
    }

    /**
     * Obtiene el detalle de un proceso histórico específico
     */
    public function actionObtenerDetalle($id)
    {
        try {
            $proceso = ProcesarKardex::findOrFail($id);

            return response()->json([
                'success' => true,
                'message' => 'Detalle recuperado correctamente',
                'data'    => $proceso
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'No se encontró el registro: ' . $e->getMessage(),
                'data'    => null
            ], 404);
        }
    }

    /**
     * Ejecuta el procesamiento de Kardex:
     * - Si tipo_proceso == 'COMPLETO' (Por Defecto): 1° Procesar Cáscara y luego 2° Procesar Maquilas
     * - Si tipo_proceso == 'CASCARA': Solo Arroz Cáscara (Materia Prima)
     * - Si tipo_proceso == 'MAQUILAS': Solo Maquilas (PT y Procesos)
     * Guarda el historial indicando si culminó con éxito o el motivo del error si se cayó.
     */
    public function actionEjecutarProceso(Request $request)
    {
        // 1. Validación de Backend
        $this->validate($request, [
            'cod_empr' => 'required',
            'anio'     => 'required|numeric',
            'mes'      => 'required|numeric|min:1|max:12',
        ], [
            'cod_empr.required' => 'Debe seleccionar una empresa.',
            'anio.required'     => 'Debe indicar el año.',
            'mes.required'      => 'Debe seleccionar un mes válido entre 1 y 12.',
        ]);

        $cod_empr     = $request->input('cod_empr');
        $anio         = (int)$request->input('anio');
        $mes          = (int)$request->input('mes');
        $cod_centro   = $request->input('cod_centro', 'TOD');
        $tipo_proceso = $request->input('tipo_proceso', 'COMPLETO');

        if (!in_array($tipo_proceso, ['COMPLETO', 'CASCARA', 'MAQUILAS'])) {
            $tipo_proceso = 'COMPLETO';
        }

        $empresasNombres = [
            'IACHEM0000007086' => 'INDUAMERICA COMERCIAL S.A.C.',
            'IACHEM0000010394' => 'INDUAMERICA INTERNACIONAL S.A.C.',
        ];

        $centrosNombres = [
            'TOD'              => 'TODOS LOS CENTROS',
            'CEN0000000000001' => 'CHICLAYO',
            'CEN0000000000004' => 'RIOJA',
            'CEN0000000000006' => 'BELLAVISTA',
            'CEN0000000000002' => 'LIMA',
        ];

        // Verificar si ya hay un proceso en ejecución actualmente
        $enEjecucion = ProcesarKardex::where('estado', 'EN_PROCESO')->orderBy('id', 'desc')->first();
        if ($enEjecucion) {
            return response()->json([
                'success' => false,
                'message' => "Ya existe un proceso de Kardex en ejecución (#{$enEjecucion->id} para {$enEjecucion->nom_empr} - Periodo {$enEjecucion->anio}/" . str_pad($enEjecucion->mes, 2, '0', STR_PAD_LEFT) . "). Por favor espere a que finalice.",
                'data'    => $enEjecucion
            ]);
        }

        // Definir empresas a procesar
        if ($cod_empr === 'TOD') {
            $aEmpresa = ['IACHEM0000007086', 'IACHEM0000010394'];
            $nom_empr = 'TODAS (COMERCIAL E INTERNACIONAL)';
        } else {
            $aEmpresa = [$cod_empr];
            $nom_empr = $empresasNombres[$cod_empr] ?? $cod_empr;
        }

        $nom_centro = $centrosNombres[$cod_centro] ?? $cod_centro;

        $fecha_ini = date('Y-m-01', strtotime("$anio-$mes-01"));
        $fecha_fin = date('Y-m-t', strtotime("$anio-$mes-01"));

        // Datos del usuario ejecutor
        $cod_usuario = Session::get('usuario') ? Session::get('usuario')->id : (Auth::check() ? Auth::user()->id : 'SISTEMA');
        $nom_usuario = Session::get('usuario') ? Session::get('usuario')->nombre : (Auth::check() ? Auth::user()->name : 'USUARIO');

        $descTipo = ($tipo_proceso === 'COMPLETO') ? 'Completo (Cáscara y Maquilas)' : (($tipo_proceso === 'CASCARA') ? 'Solo Cáscara' : 'Solo Maquilas');
        if ($cod_centro !== 'TOD') {
            $descTipo .= " - Centro: {$nom_centro}";
        }

        try {
            // 2. Registrar inicio del proceso en el histórico con estado 'EN_PROCESO'
            $historico = ProcesarKardex::create([
                'cod_empr'          => $cod_empr,
                'nom_empr'          => $nom_empr,
                'cod_centro'        => $cod_centro,
                'nom_centro'        => $nom_centro,
                'anio'              => $anio,
                'mes'               => $mes,
                'fecha_ini'         => $fecha_ini,
                'fecha_fin'         => $fecha_fin,
                'tipo_proceso'      => $tipo_proceso,
                'estado'            => 'EN_PROCESO',
                'etapa_fallo'       => 'INICIO',
                'mensaje'           => "Proceso en cola de ejecución en segundo plano [{$descTipo}]...",
                'motivo_error'      => null,
                'registros_cascara' => 0,
                'registros_maquila' => 0,
                'tiempo_segundos'   => 0,
                'cod_usuario'       => $cod_usuario,
                'nom_usuario'       => $nom_usuario,
                'fecha_inicio'      => Carbon::now(),
            ]);

            // 3. Despachar el comando Artisan de forma desacoplada en segundo plano del SO (Windows/Laragon)
            $php = PHP_BINARY;
            if (!file_exists($php) || stripos($php, 'php.exe') === false) {
                if (file_exists('C:\\laragon\\bin\\php\\php-7.1.30-Win32-VC14-x64\\php.exe')) {
                    $php = 'C:\\laragon\\bin\\php\\php-7.1.30-Win32-VC14-x64\\php.exe';
                } else {
                    $php = 'php';
                }
            }
            $artisan = base_path('artisan');
            $logPath = storage_path('logs/kardex_cmd_' . $historico->id . '.log');

            if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
                $cmd = 'cmd /c start /B "" "' . $php . '" "' . $artisan . '" kardex:procesar-fondo ' . $historico->id . ' > "' . $logPath . '" 2>&1';
                pclose(popen($cmd, 'r'));
            } else {
                $cmd = '"' . $php . '" "' . $artisan . '" kardex:procesar-fondo ' . $historico->id . ' > "' . $logPath . '" 2>&1 &';
                exec($cmd);
            }

            return response()->json([
                'success' => true,
                'message' => "Proceso de Kardex (#{$historico->id}) iniciado en segundo plano. Puede cerrar esta pantalla o el navegador y continuará ejecutándose.",
                'data'    => $historico
            ]);
        } catch (\Throwable $e) {
            Log::error('Error al despachar proceso kardex en segundo plano: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Ocurrió un error al despachar el proceso en segundo plano: ' . $e->getMessage(),
                'data'    => null
            ], 500);
        }
    }

    /**
     * Consulta si hay algún proceso actualmente en ejecución (estado EN_PROCESO)
     */
    public function actionConsultarProcesoActivo()
    {
        try {
            $activo = ProcesarKardex::where('estado', 'EN_PROCESO')
                ->orderBy('id', 'desc')
                ->first();

            return response()->json([
                'success' => true,
                'message' => $activo ? 'Hay un proceso en ejecución' : 'No hay procesos activos',
                'data'    => $activo
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al consultar proceso activo: ' . $e->getMessage(),
                'data'    => null
            ], 500);
        }
    }

    /**
     * Elimina un registro del histórico (si es necesario por limpieza)
     */
    public function actionEliminarHistorico($id)
    {
        try {
            $registro = ProcesarKardex::findOrFail($id);
            $registro->delete();

            return response()->json([
                'success' => true,
                'message' => 'Registro de histórico eliminado exitosamente',
                'data'    => null
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'No se pudo eliminar el registro: ' . $e->getMessage(),
                'data'    => null
            ], 500);
        }
    }

    /**
     * Valida y concilia los comprobantes de compras entre Kardex y la Cuenta 201111
     */
    public function actionAjaxValidarComprasCuenta201111(Request $request)
    {
        try {
            $cod_empr = $request->input('cod_empr', 'IACHEM0000007086');
            $anio     = (int)$request->input('anio', date('Y'));
            $mes      = (int)$request->input('mes', date('m'));

            $fecha_ini = $request->input('fecha_ini') ?: date('Y-m-01', strtotime("$anio-$mes-01"));
            $fecha_fin = $request->input('fecha_fin') ?: date('Y-m-t', strtotime("$anio-$mes-01"));

            if ($cod_empr === 'TOD') {
                $empresas = ['IACHEM0000007086', 'IACHEM0000010394'];
            } else {
                $empresas = [$cod_empr];
            }

            $empresasNombres = [
                'IACHEM0000007086' => 'INDUAMERICA COMERCIAL S.A.C.',
                'IACHEM0000010394' => 'INDUAMERICA INTERNACIONAL S.A.C.',
            ];

            $resultadosEmpresas = [];
            foreach ($empresas as $emp) {
                $nomEmpr = $empresasNombres[$emp] ?? $emp;
                $conciliacion = $this->ConciliarComprasCuenta201111($emp, $fecha_ini, $fecha_fin);
                $conciliacion['cod_empr'] = $emp;
                $conciliacion['nom_empr'] = $nomEmpr;
                $resultadosEmpresas[$emp] = $conciliacion;
            }

            $html = View::make('opciones.ajax.modalconciliacion201111', [
                'resultados' => $resultadosEmpresas,
                'anio'       => $anio,
                'mes'        => $mes,
                'fecha_ini'  => $fecha_ini,
                'fecha_fin'  => $fecha_fin,
                'cod_empr'   => $cod_empr,
            ])->render();

            return response()->json([
                'success' => true,
                'message' => 'Conciliación de compras para cuenta 201111 generada exitosamente',
                'data'    => [
                    'html'       => $html,
                    'resultados' => $resultadosEmpresas
                ]
            ]);

        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al conciliar compras cuenta 201111: ' . $e->getMessage(),
                'data'    => null
            ], 500);
        }
    }

    /**
     * Valida y concilia las cuentas contables de Producto Terminado (PT / Maquilas),
     * comenzando con la verificación de la Clase 90 (Costo vs Prorrateado),
     * con arquitectura modular preparada para admitir múltiples cuentas de control.
     */
    public function actionAjaxValidarCuentasPT(Request $request)
    {
        try {
            $cod_empr = $request->input('cod_empr', 'IACHEM0000007086');
            $anio     = (int)$request->input('anio', date('Y'));
            $mes      = (int)$request->input('mes', date('m'));

            $fecha_ini = $request->input('fecha_ini') ?: date('Y-m-01', strtotime("$anio-$mes-01"));
            $fecha_fin = $request->input('fecha_fin') ?: date('Y-m-t', strtotime("$anio-$mes-01"));

            if ($cod_empr === 'TOD') {
                $empresas = ['IACHEM0000007086', 'IACHEM0000010394'];
            } else {
                $empresas = [$cod_empr];
            }

            $empresasNombres = [
                'IACHEM0000007086' => 'INDUAMERICA COMERCIAL S.A.C.',
                'IACHEM0000010394' => 'INDUAMERICA INTERNACIONAL S.A.C.',
            ];

            $resultadosEmpresas = [];
            foreach ($empresas as $emp) {
                $nomEmpr = $empresasNombres[$emp] ?? $emp;

                // 1. Conciliación Cuenta 201111 (Comercialización e Importado vs tb_DatosKardex)
                $conciliacion201111 = $this->ConciliarComprasCuenta201111PT($emp, $fecha_ini, $fecha_fin);
                $conciliacion201111['cod_empr'] = $emp;
                $conciliacion201111['nom_empr'] = $nomEmpr;

                // 2. Conciliación Cuenta 201113 (Fertilizantes vs tb_DatosKardex)
                $conciliacion201113 = $this->ConciliarComprasCuenta201113PT($emp, $fecha_ini, $fecha_fin);
                $conciliacion201113['cod_empr'] = $emp;
                $conciliacion201113['nom_empr'] = $nomEmpr;

                // 3. Conciliación Cuenta 261111 (Envases vs tb_DatosKardex)
                $conciliacion261111 = $this->ConciliarComprasCuenta261111PT($emp, $fecha_ini, $fecha_fin);
                $conciliacion261111['cod_empr'] = $emp;
                $conciliacion261111['nom_empr'] = $nomEmpr;

                // 4. Conciliación Cuenta 261112 (Bobinas vs tb_DatosKardex)
                $conciliacion261112 = $this->ConciliarComprasCuenta261112PT($emp, $fecha_ini, $fecha_fin);
                $conciliacion261112['cod_empr'] = $emp;
                $conciliacion261112['nom_empr'] = $nomEmpr;

                // 5. Conciliación Clase 90 (Costo de Producción vs Prorrateado)
                $conciliacion90 = $this->ConciliarCuenta90VsOperativo($emp, $anio, $mes);
                $conciliacion90['cod_empr'] = $emp;
                $conciliacion90['nom_empr'] = $nomEmpr;

                $resultadosEmpresas[$emp] = [
                    'cod_empr'      => $emp,
                    'nom_empr'      => $nomEmpr,
                    'cuenta_201111' => $conciliacion201111,
                    'cuenta_201113' => $conciliacion201113,
                    'cuenta_261111' => $conciliacion261111,
                    'cuenta_261112' => $conciliacion261112,
                    'cuenta_90'     => $conciliacion90,
                    // Espacio preparado para anexar las siguientes cuentas de validación de PT
                ];
            }

            $html = View::make('opciones.ajax.modalconciliacioncuenta90', [
                'resultados' => $resultadosEmpresas,
                'anio'       => $anio,
                'mes'        => $mes,
                'fecha_ini'  => $fecha_ini,
                'fecha_fin'  => $fecha_fin,
                'cod_empr'   => $cod_empr,
            ])->render();

            return response()->json([
                'success' => true,
                'message' => 'Validación de cuentas de Producto Terminado (Clase 90) generada exitosamente',
                'data'    => [
                    'html'       => $html,
                    'resultados' => $resultadosEmpresas
                ]
            ]);

        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al validar cuentas para PT (Clase 90): ' . $e->getMessage(),
                'data'    => null
            ], 500);
        }
    }

    /**
     * Obtiene registros de Cif_Produccion (pendientes de proceso y existentes)
     * para una cuenta y periodo determinados.
     */
    public function actionAjaxObtenerPendientesCif(Request $request)
    {
        try {
            $cod_empr = $request->input('cod_empr');
            $anio     = (int)$request->input('anio');
            $mes      = (int)$request->input('mes');
            $cuenta   = trim($request->input('cuenta'));

            $fechainicio = sprintf('%04d-%02d-01', $anio, $mes);
            $fechafin    = date('Y-m-t', strtotime($fechainicio));

            // Registros con PROCESO NULL o vacío
            $pendientes = DB::connection('sqlsrv')->select("
                SELECT 
                    ANIO, MES, FEC_PERIODO, COD_EMPR, TXT_CUENTA_CONTABLE,
                    saldo, nombre, cod_tabla, nombre_tabla, referencia,
                    COD_CENTRO, SERIE_NUMERO, NOMBRE_EMPRESA, RUC_DNI, PROCESO, FECHA_REGISTRO
                FROM dbo.Cif_Produccion (NOLOCK)
                WHERE COD_EMPR = ? 
                  AND FEC_PERIODO BETWEEN ? AND ?
                  AND LTRIM(RTRIM(TXT_CUENTA_CONTABLE)) = ?
                  AND (PROCESO IS NULL OR LTRIM(RTRIM(PROCESO)) = '')
                ORDER BY FECHA_REGISTRO DESC
            ", [$cod_empr, $fechainicio, $fechafin, $cuenta]);

            // Todos los registros de la cuenta en ese periodo
            $todos = DB::connection('sqlsrv')->select("
                SELECT 
                    ANIO, MES, FEC_PERIODO, COD_EMPR, TXT_CUENTA_CONTABLE,
                    saldo, nombre, cod_tabla, nombre_tabla, referencia,
                    COD_CENTRO, SERIE_NUMERO, NOMBRE_EMPRESA, RUC_DNI, PROCESO, FECHA_REGISTRO
                FROM dbo.Cif_Produccion (NOLOCK)
                WHERE COD_EMPR = ? 
                  AND FEC_PERIODO BETWEEN ? AND ?
                  AND LTRIM(RTRIM(TXT_CUENTA_CONTABLE)) = ?
                ORDER BY FECHA_REGISTRO DESC
            ", [$cod_empr, $fechainicio, $fechafin, $cuenta]);

            // Lista de centros activos
            $centros = DB::connection('sqlsrv')->select("
                SELECT COD_CENTRO, NOM_CENTRO 
                FROM ALM.CENTRO (NOLOCK) 
                WHERE COD_ESTADO = 1 
                ORDER BY NOM_CENTRO
            ");

            // Lista de procesos estándar
            $procesos = [
                'PILADO', 'EMBOLSADO', 'AÑEJAMIENTO', 'REPROCESO',
                'PERMAI', 'ENERGIA', 'COMPACTADO', 'MEZCLAARTESANAL',
                'ORDEN_COMPRA', 'REMUNERACION'
            ];

            return response()->json([
                'success' => true,
                'message' => 'Registros obtenidos exitosamente.',
                'data'    => [
                    'pendientes' => $pendientes,
                    'todos'      => $todos,
                    'centros'    => $centros,
                    'procesos'   => $procesos,
                ]
            ]);

        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener registros de Cif_Produccion: ' . $e->getMessage(),
                'data'    => null
            ], 500);
        }
    }

    /**
     * Guarda o actualiza la asignación de Cif_Produccion (PROCESO, CENTRO, etc.)
     */
    public function actionAjaxGuardarAsignacionCif(Request $request)
    {
        try {
            $validator = \Validator::make($request->all(), [
                'cod_empr'   => 'required',
                'anio'       => 'required|numeric',
                'mes'        => 'required|numeric',
                'cuenta'     => 'required',
                'cod_centro' => 'required',
                'proceso'    => 'required',
                'saldo'      => 'required|numeric',
                'modo'       => 'nullable|string',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => $validator->errors()->first(),
                    'data'    => null
                ], 422);
            }

            $cod_empr   = $request->input('cod_empr');
            $anio       = (int)$request->input('anio');
            $mes        = (int)$request->input('mes');
            $cuenta     = trim($request->input('cuenta'));
            $cod_centro = trim($request->input('cod_centro'));
            $proceso    = strtoupper(trim($request->input('proceso')));
            $saldo      = floatval($request->input('saldo'));
            $modo       = $request->input('modo', 'nuevo');

            $nombre         = trim($request->input('nombre', ''));
            $serie_numero   = trim($request->input('serie_numero', ''));
            $ruc_dni        = trim($request->input('ruc_dni', ''));
            $nombre_empresa = trim($request->input('nombre_empresa', ''));
            $referencia     = trim($request->input('referencia', ''));

            $fechainicio = sprintf('%04d-%02d-01', $anio, $mes);

            if ($modo === 'actualizar' && !empty($referencia)) {
                // Actualizar registro existente que no tenía proceso
                DB::connection('sqlsrv')->table('dbo.Cif_Produccion')
                    ->where('COD_EMPR', $cod_empr)
                    ->where('ANIO', (string)$anio)
                    ->where('MES', (string)$mes)
                    ->where('TXT_CUENTA_CONTABLE', $cuenta)
                    ->where('referencia', $referencia)
                    ->update([
                        'PROCESO'        => mb_substr($proceso, 0, 20),
                        'COD_CENTRO'     => mb_substr($cod_centro, 0, 20),
                        'FECHA_REGISTRO' => DB::raw('GETDATE()')
                    ]);

                $msg = "Se actualizó la asignación del registro (Ref: {$referencia}) con el proceso {$proceso}.";
            } else {
                // Insertar nuevo registro en Cif_Produccion para compensar la diferencia
                $refGenerada = !empty($referencia) ? mb_substr($referencia, 0, 64) : ('MAN_' . date('YmdHis') . '_' . rand(100, 999));
                $codTablaGenerada = 'ASIG_' . date('YmdHis');

                DB::connection('sqlsrv')->table('dbo.Cif_Produccion')->insert([
                    'ANIO'                => (string)$anio,
                    'MES'                 => (string)$mes,
                    'FEC_PERIODO'         => $fechainicio,
                    'COD_EMPR'            => $cod_empr,
                    'TXT_CUENTA_CONTABLE' => $cuenta,
                    'saldo'               => $saldo,
                    'nombre'              => !empty($nombre) ? mb_substr($nombre, 0, 5000) : 'Asignación Manual Cif',
                    'cod_tabla'           => $codTablaGenerada,
                    'nombre_tabla'        => 'WEB.asientos',
                    'referencia'          => mb_substr($refGenerada, 0, 64),
                    'COD_CENTRO'          => mb_substr($cod_centro, 0, 20),
                    'SERIE_NUMERO'        => !empty($serie_numero) ? mb_substr($serie_numero, 0, 64) : 'S/N',
                    'NOMBRE_EMPRESA'      => !empty($nombre_empresa) ? mb_substr($nombre_empresa, 0, 5000) : '',
                    'RUC_DNI'             => !empty($ruc_dni) ? mb_substr($ruc_dni, 0, 20) : '',
                    'PROCESO'             => mb_substr($proceso, 0, 20),
                    'FECHA_REGISTRO'      => DB::raw('GETDATE()')
                ]);

                $msg = "Se insertó exitosamente la asignación en Cif_Produccion por S/ " . number_format($saldo, 2) . " para la cuenta {$cuenta}.";
            }

            return response()->json([
                'success' => true,
                'message' => $msg,
                'data'    => [
                    'cuenta'     => $cuenta,
                    'proceso'    => $proceso,
                    'cod_centro' => $cod_centro,
                    'saldo'      => $saldo,
                    'modo'       => $modo
                ]
            ]);

        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al guardar la asignación en Cif_Produccion: ' . $e->getMessage(),
                'data'    => null
            ], 500);
        }
    }

    /**
     * Cancela y detiene la ejecución de un proceso de Kardex en segundo plano.
     * Detiene el proceso del sistema operativo, restaura los saldos limpios
     * y purga los cálculos parciales del periodo.
     */
    public function actionCancelarProceso($id)
    {
        try {
            $proceso = ProcesarKardex::findOrFail($id);

            // 1. Si el proceso ya culminó previamente
            if ($proceso->estado !== 'EN_PROCESO') {
                return response()->json([
                    'success' => false,
                    'message' => "El proceso #{$id} ya se encuentra en estado {$proceso->estado} y no está en ejecución.",
                    'data'    => $proceso
                ]);
            }

            // 2. Detener el proceso del sistema operativo (Windows / Linux)
            if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
                // Terminar proceso Artisan correspondiente a este ID
                $cmdKill = 'wmic process where "name=\'php.exe\' and commandline like \'%kardex:procesar-fondo ' . (int)$id . '%\'" call terminate';
                @pclose(@popen($cmdKill, 'r'));
                // Alternativa complementaria con PowerShell para garantizar la terminación inmediata
                $psKill = 'powershell -Command "Get-CimInstance Win32_Process | Where-Object { $_.CommandLine -like \'*kardex:procesar-fondo ' . (int)$id . '*\' } | ForEach-Object { Stop-Process -Id $_.ProcessId -Force }"';
                @exec($psKill);
            } else {
                $cmdKill = 'pkill -9 -f "kardex:procesar-fondo ' . (int)$id . '"';
                @exec($cmdKill);
            }

            // 3. Restaurar saldos iniciales del histórico y limpiar tablas transaccionales del periodo
            $mes       = (int)$proceso->mes;
            $anio      = (int)$proceso->anio;
            $fecha_ini = $proceso->fecha_ini ?: date('Y-m-01', strtotime("$anio-$mes-01"));
            $fecha_fin = $proceso->fecha_fin ?: date('Y-m-t', strtotime("$anio-$mes-01"));

            if ($proceso->cod_empr === 'TOD') {
                $aEmpresa = ['IACHEM0000007086', 'IACHEM0000010394'];
            } else {
                $aEmpresa = [$proceso->cod_empr];
            }

            $cod_centro = $proceso->cod_centro ?? 'TOD';
            if (!empty($cod_centro) && $cod_centro !== 'TOD') {
                $aCentro = [$cod_centro];
            } else {
                $aCentro = [
                    'CEN0000000000001',
                    'CEN0000000000004',
                    'CEN0000000000006',
                    'CEN0000000000002',
                ];
            }

            if (method_exists($this, 'restaurarHistoricoSaldos')) {
                $this->restaurarHistoricoSaldos($mes, $anio, $aEmpresa, $aCentro);
            }

            if (method_exists($this, 'limpiarTablasPeriodoKardex')) {
                $this->limpiarTablasPeriodoKardex($fecha_ini, $fecha_fin, $aEmpresa, $aCentro);
            }

            // 4. Calcular duración hasta la cancelación
            $ahora = Carbon::now();
            $segundos = 0;
            if ($proceso->fecha_inicio) {
                try {
                    $segundos = $ahora->diffInSeconds(Carbon::parse($proceso->fecha_inicio));
                } catch (\Throwable $t) {
                    $segundos = 0;
                }
            }

            // 5. Actualizar el registro a estado FALLIDO (Cancelado)
            $proceso->update([
                'estado'          => 'FALLIDO',
                'etapa_fallo'     => 'CANCELADO',
                'mensaje'         => 'Procesamiento cancelado manualmente por el usuario.',
                'motivo_error'    => 'Cancelación manual solicitada por el usuario.',
                'fecha_termino'   => $ahora,
                'tiempo_segundos' => $segundos,
            ]);

            return response()->json([
                'success' => true,
                'message' => "El proceso #{$id} ha sido cancelado y detenido correctamente.",
                'data'    => $proceso
            ]);

        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al cancelar el proceso: ' . $e->getMessage(),
                'data'    => null
            ], 500);
        }
    }
}

