<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;
use PDO;
use Exception;
use Box\Spout\Common\Entity\Style\Border;
use Box\Spout\Common\Entity\Style\CellAlignment;
use Box\Spout\Common\Entity\Style\Color;
use Box\Spout\Writer\Common\Creator\Style\BorderBuilder;
use Box\Spout\Writer\Common\Creator\Style\StyleBuilder;
use Box\Spout\Writer\Common\Creator\WriterEntityFactory;

use App\Modelos\WEBServContServOsiris;
use App\Modelos\WEBCuentaContable;

class ReporteServicioPlanillaController extends Controller
{
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Vista principal del reporte de servicios en planillas contables
     */
    public function actionListarServiciosPlanilla($idopcion = '')
    {
        /******************* VALIDAR URL **********************/
        if (!empty($idopcion)) {
            $validarurl = $this->funciones->getUrl($idopcion, 'Ver');
            if ($validarurl <> 'true') {
                return $validarurl;
            }
        }
        /******************************************************/

        View::share('titulo', 'Servicios en Planilla y Cuentas Contables');

        $empresa_actual = Session::get('empresas_meta');
        $cod_empr = $empresa_actual ? $empresa_actual->COD_EMPR : 'IACHEM0000010394';

        $fecha_inicio = date('Y-01-01');
        $fecha_fin = date('Y-m-d');

        // Combo de empresas activas
        $combo_empresa = DB::connection('sqlsrv')
            ->table('STD.EMPRESA')
            ->where('COD_ESTADO', 1)
            ->orderBy('NOM_EMPR', 'asc')
            ->pluck('NOM_EMPR', 'COD_EMPR')
            ->toArray();

        // Consulta inicial
        $listaservicios = $this->ejecutarSpServiciosPlanilla($fecha_inicio, $fecha_fin, $cod_empr);

        return View::make('reporte/serviciosplanilla', [
            'idopcion'        => $idopcion,
            'funcion'         => $this,
            'fecha_inicio'    => $fecha_inicio,
            'fecha_fin'       => $fecha_fin,
            'cod_empr'        => $cod_empr,
            'combo_empresa'   => $combo_empresa,
            'listaservicios'  => $listaservicios,
            'ajax'            => false,
        ]);
    }

    /**
     * Consulta AJAX con filtros interactivos
     */
    public function actionAjaxListarServiciosPlanilla(Request $request)
    {
        $fecha_inicio = $request->input('fecha_inicio', date('Y-01-01'));
        $fecha_fin = $request->input('fecha_fin', date('Y-m-d'));
        $cod_empr = $request->input('cod_empr', '');
        $estado_cuenta = $request->input('estado_cuenta', 'TODOS');
        $idopcion = $request->input('idopcion', '');

        if (empty($cod_empr)) {
            $empresa_actual = Session::get('empresas_meta');
            $cod_empr = $empresa_actual ? $empresa_actual->COD_EMPR : '';
        }

        $listaservicios = $this->ejecutarSpServiciosPlanilla($fecha_inicio, $fecha_fin, $cod_empr);

        // Filtrado adicional si el usuario desea solo ver con o sin cuenta
        if ($estado_cuenta === 'CON_CUENTA') {
            $listaservicios = array_filter($listaservicios, function ($item) {
                return !empty(trim($item['NRO_CUENTA']));
            });
        } elseif ($estado_cuenta === 'SIN_CUENTA') {
            $listaservicios = array_filter($listaservicios, function ($item) {
                return empty(trim($item['NRO_CUENTA']));
            });
        }

        return View::make('reporte/ajax/alistaserviciosplanilla', [
            'listaservicios' => $listaservicios,
            'idopcion'       => $idopcion,
            'funcion'        => $this,
            'ajax'           => true,
        ]);
    }

    /**
     * Modal para ver y cambiar la cuenta de gasto asignada en WEB.SERV_CONT_SERV_OSIRIS
     */
    public function actionAjaxModalCambiarCuentaGasto(Request $request)
    {
        $cod_producto = $request->input('cod_producto');
        $servicio = $request->input('servicio');
        $cod_empr = $request->input('cod_empr');
        $ejercicio = (int) $request->input('ejercicio', date('Y'));

        if (empty($cod_empr)) {
            $cod_empr = Session::get('empresas_meta') ? Session::get('empresas_meta')->COD_EMPR : 'IACHEM0000010394';
        }

        $empresa = DB::connection('sqlsrv')->table('STD.EMPRESA')->where('COD_EMPR', $cod_empr)->first();
        $nom_empr = $empresa ? $empresa->NOM_EMPR : $cod_empr;

        // Buscar registro actual en WEB.SERV_CONT_SERV_OSIRIS
        $serv_cont = WEBServContServOsiris::where('COD_PRODUCTO', $cod_producto)
            ->where('COD_EMPR', $cod_empr)
            ->where('EJERCICIO', $ejercicio)
            ->where('COD_ESTADO', 1)
            ->first();

        $nro_cuenta_actual = $serv_cont ? trim($serv_cont->NRO_CUENTA_GASTO) : '';
        $nombre_cuenta_actual = '';

        if (!empty($nro_cuenta_actual)) {
            $cuenta_obj = WEBCuentaContable::where('empresa_id', $cod_empr)
                ->where('anio', $ejercicio)
                ->where('nro_cuenta', $nro_cuenta_actual)
                ->first();
            if ($cuenta_obj) {
                $nombre_cuenta_actual = $cuenta_obj->nombre;
            }
        }

        // Cuentas contables de la empresa para el ejercicio
        $cuentas = WEBCuentaContable::where('empresa_id', $cod_empr)
            ->where('anio', $ejercicio)
            ->where('activo', 1)
            ->orderBy('nro_cuenta', 'asc')
            ->get(['id', 'nro_cuenta', 'nombre']);

        return View::make('reporte/modal/mcambiarcuentagasto', [
            'cod_producto'         => $cod_producto,
            'servicio'             => $servicio,
            'cod_empr'             => $cod_empr,
            'nom_empr'             => $nom_empr,
            'ejercicio'            => $ejercicio,
            'nro_cuenta_actual'    => $nro_cuenta_actual,
            'nombre_cuenta_actual' => $nombre_cuenta_actual,
            'cuentas'              => $cuentas,
        ]);
    }

    /**
     * Guarda la nueva cuenta de gasto en WEB.SERV_CONT_SERV_OSIRIS
     */
    public function actionAjaxGuardarCuentaGasto(Request $request)
    {
        try {
            $cod_producto = $request->input('cod_producto');
            $cod_empr = $request->input('cod_empr');
            $ejercicio = (int) $request->input('ejercicio', date('Y'));
            $cuenta_id = $request->input('cuenta_id', '');

            if (empty($cod_producto) || empty($cod_empr)) {
                return response()->json([
                    'error' => true,
                    'mensaje' => 'Parámetros incompletos (producto o empresa no definidos).'
                ]);
            }

            $cod_cuenta_gasto = '';
            $nro_cuenta_gasto = '';

            if (!empty($cuenta_id)) {
                $cuenta = WEBCuentaContable::where('id', $cuenta_id)->first();
                if ($cuenta) {
                    $cod_cuenta_gasto = $cuenta->id;
                    $nro_cuenta_gasto = $cuenta->nro_cuenta;
                }
            }

            $usuario_id = Session::get('usuario_meta') ? Session::get('usuario_meta')->id : '1CIX00000001';
            $fecha_actual = date('d-m-Y H:i:s');

            $serv_cont = WEBServContServOsiris::where('COD_PRODUCTO', $cod_producto)
                ->where('COD_EMPR', $cod_empr)
                ->where('EJERCICIO', $ejercicio)
                ->where('COD_ESTADO', 1)
                ->first();

            if ($serv_cont) {
                $serv_cont->COD_CUENTA_GASTO = $cod_cuenta_gasto;
                $serv_cont->NRO_CUENTA_GASTO = $nro_cuenta_gasto;
                $serv_cont->COD_USUARIO_MODIF_AUD = $usuario_id;
                $serv_cont->FEC_USUARIO_MODIF_AUD = $fecha_actual;
                $serv_cont->save();
            } else {
                $producto = DB::connection('sqlsrv')->table('ALM.PRODUCTO')->where('COD_PRODUCTO', $cod_producto)->first();
                $categoria = $producto ? DB::connection('sqlsrv')->table('CMP.CATEGORIA')->where('COD_CATEGORIA', $producto->COD_CATEGORIA_SERVICIO)->first() : null;

                $nuevo_id = $this->funciones->getCreateIdMaestraId('WEB.SERV_CONT_SERV_OSIRIS', 'COD_SERV_CONT_SERV_OSIRIS');

                $nuevo = new WEBServContServOsiris();
                $nuevo->COD_SERV_CONT_SERV_OSIRIS = $nuevo_id;
                $nuevo->COD_TIPO_PRODUCTO = 'CTP0000000000001';
                $nuevo->TXT_TIPO_PRODUCTO = 'SERVICIO';
                $nuevo->COD_CAT_SERV_CONT = '';
                $nuevo->TXT_CAT_SERV_CONT = '';
                $nuevo->COD_SERV_CONT = '';
                $nuevo->TXT_SERV_CONT = '';
                $nuevo->COD_CATEGORIA_PRODUCTO = $producto ? $producto->COD_CATEGORIA_SERVICIO : '';
                $nuevo->TXT_CATEGORIA_PRODUCTO = $categoria ? $categoria->NOM_CATEGORIA : '';
                $nuevo->COD_PRODUCTO = $cod_producto;
                $nuevo->TXT_PRODUCTO = $producto ? $producto->NOM_PRODUCTO : '';
                $nuevo->COD_EMPR = $cod_empr;
                $nuevo->EJERCICIO = $ejercicio;
                $nuevo->COD_CUENTA_VENTA_TERCERO = '';
                $nuevo->NRO_CUENTA_VENTA_TERCERO = '';
                $nuevo->COD_CUENTA_VENTA_RELACIONADO = '';
                $nuevo->NRO_CUENTA_VENTA_RELACIONADO = '';
                $nuevo->COD_CUENTA_GASTO = $cod_cuenta_gasto;
                $nuevo->NRO_CUENTA_GASTO = $nro_cuenta_gasto;
                $nuevo->COD_CUENTA_COSTO = '';
                $nuevo->NRO_CUENTA_COSTO = '';
                $nuevo->COD_CUENTA_EXISTENCIA = '';
                $nuevo->NRO_CUENTA_EXISTENCIA = '';
                $nuevo->COD_CUENTA_COSTO_VENTA = '';
                $nuevo->NRO_CUENTA_COSTO_VENTA = '';
                $nuevo->COD_CUENTA_COMPRA = '';
                $nuevo->NRO_CUENTA_COMPRA = '';
                $nuevo->COD_CUENTA_CONSUMO = '';
                $nuevo->NRO_CUENTA_CONSUMO = '';
                $nuevo->COD_CUENTA_VENTA_TERCERO_NO_EMITIDA = '';
                $nuevo->NRO_CUENTA_VENTA_TERCERO_NO_EMITIDA = '';
                $nuevo->COD_CUENTA_VENTA_RELACIONADO_NO_EMITIDA = '';
                $nuevo->NRO_CUENTA_VENTA_RELACIONADO_NO_EMITIDA = '';
                $nuevo->COD_CUENTA_EXISTENCIA_NO_EMITIDA = '';
                $nuevo->NRO_CUENTA_EXISTENCIA_NO_EMITIDA = '';
                $nuevo->COD_CUENTA_COSTO_VENTA_NO_EMITIDA = '';
                $nuevo->NRO_CUENTA_COSTO_VENTA_NO_EMITIDA = '';
                $nuevo->COD_USUARIO_CREA_AUD = $usuario_id;
                $nuevo->FEC_USUARIO_CREA_AUD = $fecha_actual;
                $nuevo->COD_ESTADO = 1;
                $nuevo->IND_CENTRO_COSTO = 0;
                $nuevo->IND_ESTIBA = 0;
                $nuevo->IND_TRANSPORTE = 0;
                $nuevo->COD_CUENTA_COSTO_NO_EMITIDA = '';
                $nuevo->NRO_CUENTA_COSTO_NO_EMITIDA = '';
                $nuevo->COD_CUENTA_GASTO_NO_EMITIDA = '';
                $nuevo->NRO_CUENTA_GASTO_NO_EMITIDA = '';
                $nuevo->GLOSA = '';
                $nuevo->IND_ENERGIA = 0;
                $nuevo->save();
            }

            return response()->json([
                'error' => false,
                'mensaje' => 'Cuenta de gasto guardada correctamente en WEB.SERV_CONT_SERV_OSIRIS.',
                'nro_cuenta' => $nro_cuenta_gasto
            ]);
        } catch (Exception $e) {
            return response()->json([
                'error' => true,
                'mensaje' => 'Error al guardar la cuenta de gasto: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Exportación de resultados a Excel (.xlsx)
     */
    public function actionDescargarExcel(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '-1');

        $fecha_inicio = $request->input('fecha_inicio', date('Y-01-01'));
        $fecha_fin = $request->input('fecha_fin', date('Y-m-d'));
        $cod_empr = $request->input('cod_empr', '');
        $estado_cuenta = $request->input('estado_cuenta', 'TODOS');

        if (empty($cod_empr)) {
            $empresa_actual = Session::get('empresas_meta');
            $cod_empr = $empresa_actual ? $empresa_actual->COD_EMPR : '';
        }

        $listaservicios = $this->ejecutarSpServiciosPlanilla($fecha_inicio, $fecha_fin, $cod_empr);

        if ($estado_cuenta === 'CON_CUENTA') {
            $listaservicios = array_filter($listaservicios, function ($item) {
                return !empty(trim($item['NRO_CUENTA']));
            });
        } elseif ($estado_cuenta === 'SIN_CUENTA') {
            $listaservicios = array_filter($listaservicios, function ($item) {
                return empty(trim($item['NRO_CUENTA']));
            });
        }

        $dir = storage_path('reportes');
        if (!file_exists($dir)) {
            mkdir($dir, 0777, true);
        }

        $nombreArchivo = 'Servicios_Planilla_Cuentas_' . date('Ymd_His') . '.xlsx';
        $path = $dir . '/' . $nombreArchivo;

        $writer = WriterEntityFactory::createXLSXWriter();
        $writer->openToFile($path);

        $border = (new BorderBuilder())
            ->setBorderRight(Color::BLACK, Border::WIDTH_THIN, Border::STYLE_SOLID)
            ->setBorderLeft(Color::BLACK, Border::WIDTH_THIN, Border::STYLE_SOLID)
            ->setBorderTop(Color::BLACK, Border::WIDTH_THIN, Border::STYLE_SOLID)
            ->setBorderBottom(Color::BLACK, Border::WIDTH_THIN, Border::STYLE_SOLID)
            ->build();

        $styleCabecera = (new StyleBuilder())
            ->setFontName('Arial')
            ->setFontBold()
            ->setFontSize(11)
            ->setFontColor(Color::WHITE)
            ->setBackgroundColor(Color::rgb(30, 80, 140))
            ->setCellAlignment(CellAlignment::CENTER)
            ->setBorder($border)
            ->build();

        $styleTexto = (new StyleBuilder())
            ->setFontName('Arial')
            ->setFontSize(10)
            ->setBorder($border)
            ->build();

        $styleCentro = (new StyleBuilder())
            ->setFontName('Arial')
            ->setFontSize(10)
            ->setCellAlignment(CellAlignment::CENTER)
            ->setBorder($border)
            ->build();

        $styleConCuenta = (new StyleBuilder())
            ->setFontName('Arial')
            ->setFontSize(10)
            ->setFontBold()
            ->setFontColor(Color::rgb(20, 120, 40))
            ->setCellAlignment(CellAlignment::CENTER)
            ->setBorder($border)
            ->build();

        $styleSinCuenta = (new StyleBuilder())
            ->setFontName('Arial')
            ->setFontSize(10)
            ->setFontBold()
            ->setFontColor(Color::rgb(180, 20, 20))
            ->setCellAlignment(CellAlignment::CENTER)
            ->setBorder($border)
            ->build();

        // Fila de encabezados
        $headerCells = [
            WriterEntityFactory::createCell('#', $styleCabecera),
            WriterEntityFactory::createCell('EMPRESA', $styleCabecera),
            WriterEntityFactory::createCell('CÓDIGO PRODUCTO', $styleCabecera),
            WriterEntityFactory::createCell('SERVICIO', $styleCabecera),
            WriterEntityFactory::createCell('CATEGORÍA SERVICIO', $styleCabecera),
            WriterEntityFactory::createCell('NRO CUENTA GASTO', $styleCabecera),
            WriterEntityFactory::createCell('ESTADO', $styleCabecera),
        ];
        $writer->addRow(WriterEntityFactory::createRow($headerCells));

        $nro = 1;
        foreach ($listaservicios as $item) {
            $tieneCuenta = !empty(trim($item['NRO_CUENTA']));
            $rowCells = [
                WriterEntityFactory::createCell($nro++, $styleCentro),
                WriterEntityFactory::createCell($item['EMPRESA'], $styleTexto),
                WriterEntityFactory::createCell($item['COD_PRODUCTO'], $styleCentro),
                WriterEntityFactory::createCell($item['SERVICIO'], $styleTexto),
                WriterEntityFactory::createCell($item['CATEGORIA_SERVICIO'], $styleTexto),
                WriterEntityFactory::createCell($item['NRO_CUENTA'] ?: 'SIN CUENTA', $tieneCuenta ? $styleCentro : $styleSinCuenta),
                WriterEntityFactory::createCell($tieneCuenta ? 'CONFIGURADO' : 'SIN CONFIGURAR', $tieneCuenta ? $styleConCuenta : $styleSinCuenta),
            ];
            $writer->addRow(WriterEntityFactory::createRow($rowCells));
        }

        $writer->close();

        return Response::download($path)->deleteFileAfterSend(true);
    }

    /**
     * Invoca el Stored Procedure WEB.RPT_SERVICIOS_PLANILLA_CUENTAS
     */
    private function ejecutarSpServiciosPlanilla($fecha_inicio, $fecha_fin, $cod_empr)
    {
        try {
            $ejercicio = (int) date('Y', strtotime($fecha_inicio));
            $stmt = DB::connection('sqlsrv')->getPdo()->prepare(
                'SET NOCOUNT ON; EXEC WEB.RPT_SERVICIOS_PLANILLA_CUENTAS @FEC_INICIO = ?, @FEC_FIN = ?, @COD_EMPR = ?, @EJERCICIO = ?'
            );
            $stmt->bindParam(1, $fecha_inicio, PDO::PARAM_STR);
            $stmt->bindParam(2, $fecha_fin, PDO::PARAM_STR);
            $stmt->bindParam(3, $cod_empr, PDO::PARAM_STR);
            $stmt->bindParam(4, $ejercicio, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            return [];
        }
    }
}
