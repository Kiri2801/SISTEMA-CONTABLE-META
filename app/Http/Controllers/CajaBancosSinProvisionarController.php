<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Auth;
use View;
use Session;
use Response;

// Spout para Excel rápido y ligero
use Box\Spout\Writer\Common\Creator\WriterEntityFactory;
use Box\Spout\Common\Entity\Row;
use Box\Spout\Writer\Common\Creator\Style\StyleBuilder;
use Box\Spout\Common\Entity\Style\Color;
use Box\Spout\Common\Entity\Style\CellAlignment;
use Box\Spout\Writer\Common\Creator\Style\BorderBuilder;
use Box\Spout\Common\Entity\Style\Border;

use App\Traits\GeneralesTraits;
use App\Traits\AsientoModeloTraits;
use App\Traits\PlanContableTraits;

class CajaBancosSinProvisionarController extends Controller
{
    use GeneralesTraits;
    use AsientoModeloTraits;
    use PlanContableTraits;

    /**
     * Vista principal del Reporte Operaciones Caja Bancos sin Provisionar
     * Ruta: /caja-banco-sin-provisionar/{idopcion?} (Opción: ymw)
     */
    public function actionListarSinProvisionar($idopcion = 'ymw')
    {
        if (empty($idopcion)) {
            $idopcion = 'ymw';
        }

        /******************* Validar Permisos URL **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Ver');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /***************************************************************/

        View::share('titulo', 'Operaciones Caja Bancos sin Provisionar');

        $cod_empresa  = Session::get('empresas_meta')->COD_EMPR;
        $anio_defecto = date('Y');
        $mes_defecto  = date('m');

        // Combo de años contables
        $array_anio_pc = $this->pc_array_anio_cuentas_contable($cod_empresa);
        $combo_anio_pc = $this->gn_generacion_combo_array('Seleccione año', '', $array_anio_pc);

        // Combo de periodos para el año actual
        $combo_periodo = $this->gn_combo_periodo_xanio_xempresa($anio_defecto, $cod_empresa, '', 'TODOS LOS PERIODOS (AÑO COMPLETO)');

        // Periodo por defecto
        $array_periodo_pc = $this->gn_periodo_actual_xanio_xempresa($anio_defecto, $mes_defecto, $cod_empresa);
        $periodo_defecto = $array_periodo_pc ? $array_periodo_pc->COD_PERIODO : '';

        // Combo de Tipo de Asiento específico para Caja y Bancos
        $tiposAsientoCB = DB::table('CMP.CATEGORIA')
            ->where('COD_ESTADO', 1)
            ->where('TXT_GRUPO', 'TIPO_ASIENTO')
            ->where(function ($q) {
                $q->whereIn('COD_CATEGORIA', ['TAS0000000000001', 'TAS0000000000002'])
                  ->orWhere('NOM_CATEGORIA', 'like', '%CAJA%')
                  ->orWhere('NOM_CATEGORIA', 'like', '%BANCO%');
            })
            ->pluck('NOM_CATEGORIA', 'COD_CATEGORIA')
            ->toArray();

        $combo_tipo_asiento = ['TODO' => 'TODOS (CAJA Y BANCOS)'] + $tiposAsientoCB;

        return View::make('cajabancos_sin_provisionar.listasinprovisionar', [
            'idopcion'           => $idopcion,
            'combo_anio_pc'      => $combo_anio_pc,
            'defecto_anio'       => $anio_defecto,
            'combo_periodo'      => $combo_periodo,
            'defecto_periodo'    => $periodo_defecto,
            'combo_tipo_asiento' => $combo_tipo_asiento,
        ]);
    }

    /**
     * Construye la consulta de Asientos de Caja/Bancos que NO tienen provisión (sin DOCUMENTO_REF en ninguna línea)
     */
    private function construirConsulta(Request $request, $cod_empresa)
    {
        $tipo_asiento_id = $request->input('tipo_asiento_id', 'TODO');
        $anio            = $request->input('anio', date('Y'));
        $periodo_id      = $request->input('periodo_id', '');
        $dia             = $request->input('dia', '');
        $cuenta          = trim($request->input('cuenta', ''));
        $codigo_asiento  = trim($request->input('codigo_asiento', ''));
        $naturaleza      = trim($request->input('naturaleza', '')); // 'INGRESO', 'EGRESO'

        $query = DB::table('WEB.asientos as AST')
            ->leftJoin('STD.EMPRESA as EMP', 'EMP.COD_EMPR', '=', 'AST.COD_EMPR_CLI')
            ->where('AST.COD_EMPR', $cod_empresa)
            ->where('AST.COD_ESTADO', 1)
            ->whereIn('AST.COD_CATEGORIA_TIPO_ASIENTO', ['TAS0000000000001', 'TAS0000000000002'])
            // Condición fundamental: NINGUNA línea de este asiento debe tener DOCUMENTO_REF
            ->whereNotExists(function ($sub) {
                $sub->select(DB::raw(1))
                    ->from('WEB.asientomovimientos as M_REF')
                    ->whereRaw('M_REF.COD_ASIENTO = AST.COD_ASIENTO')
                    ->whereRaw("LEN(RTRIM(LTRIM(ISNULL(M_REF.DOCUMENTO_REF, '')))) > 0");
            });

        // Filtro por Asiento
        if (!empty($codigo_asiento)) {
            $query->where('AST.COD_ASIENTO', $codigo_asiento);
        } else {
            // Periodo
            if (!empty($periodo_id) && $periodo_id !== 'TODO') {
                $query->where('AST.COD_PERIODO', $periodo_id);
            } elseif (!empty($anio)) {
                $periodos = DB::table('CON.PERIODO')
                    ->where('COD_EMPR', $cod_empresa)
                    ->where('COD_ANIO', $anio)
                    ->pluck('COD_PERIODO')
                    ->toArray();
                if (!empty($periodos)) {
                    $query->whereIn('AST.COD_PERIODO', $periodos);
                }
            }

            // Tipo de Asiento (Caja o Bancos)
            if (!empty($tipo_asiento_id) && $tipo_asiento_id !== 'TODO') {
                $query->where('AST.COD_CATEGORIA_TIPO_ASIENTO', $tipo_asiento_id);
            }

            // Día
            if (!empty($dia) && (int)$dia > 0) {
                $query->whereRaw('DAY(AST.FEC_ASIENTO) = ?', [(int)$dia]);
            }

            // Filtro por Cuenta Contable (en cualquiera de sus movimientos)
            if (!empty($cuenta)) {
                $query->whereExists(function ($sub) use ($cuenta) {
                    $sub->select(DB::raw(1))
                        ->from('WEB.asientomovimientos as M_CTA')
                        ->whereRaw('M_CTA.COD_ASIENTO = AST.COD_ASIENTO')
                        ->where('M_CTA.TXT_CUENTA_CONTABLE', 'like', $cuenta . '%');
                });
            }
        }

        return $query;
    }

    /**
     * AJAX para listar las operaciones directas de Caja y Bancos sin provisionar
     */
    public function actionAjaxBuscarSinProvisionar(Request $request)
    {
        set_time_limit(0);
        ini_set("memory_limit", -1);

        $cod_empresa = Session::get('empresas_meta')->COD_EMPR;
        $query = $this->construirConsulta($request, $cod_empresa);

        $asientos = $query->select(
            'AST.COD_ASIENTO',
            'AST.FEC_ASIENTO',
            'AST.TXT_CATEGORIA_TIPO_ASIENTO as TIPO_LIBRO',
            'AST.NRO_ASIENTO',
            'AST.TXT_GLOSA',
            'AST.CAN_TOTAL_DEBE',
            'AST.CAN_TOTAL_HABER',
            'EMP.NRO_DOCUMENTO as RUC',
            'AST.TXT_EMPR_CLI as RAZON_SOCIAL'
        )
        ->orderBy('AST.FEC_ASIENTO', 'asc')
        ->orderBy('AST.COD_ASIENTO', 'asc')
        ->get();

        $codAsientos = $asientos->pluck('COD_ASIENTO')->toArray();
        $movimientosGroup = [];

        if (!empty($codAsientos)) {
            $chunks = array_chunk($codAsientos, 1500);
            foreach ($chunks as $chunk) {
                $movs = DB::table('WEB.asientomovimientos')
                    ->whereIn('COD_ASIENTO', $chunk)
                    ->where('COD_ESTADO', 1)
                    ->select(
                        'COD_ASIENTO_MOVIMIENTO',
                        'COD_ASIENTO',
                        'TXT_CUENTA_CONTABLE',
                        'CAN_DEBE_MN',
                        'CAN_HABER_MN',
                        'TXT_GLOSA'
                    )
                    ->orderBy('NRO_LINEA', 'asc')
                    ->get();

                foreach ($movs as $m) {
                    $movimientosGroup[$m->COD_ASIENTO][] = $m;
                }
            }
        }

        $data = [];
        $filtro_naturaleza = trim($request->input('naturaleza', '')); // 'INGRESO', 'EGRESO', ''

        foreach ($asientos as $ast) {
            $asientoId = $ast->COD_ASIENTO;
            $lineas = isset($movimientosGroup[$asientoId]) ? $movimientosGroup[$asientoId] : [];

            // Identificar cuenta 10 y cuenta de contrapartida (gasto, activo, etc.)
            $cuentas10 = [];
            $cuentasContra = [];
            $montoOperacion = 0;
            $tipoOperacion = 'OPERACIÓN DIRECTA';
            $listaLineas = [];

            $totalDebe = 0;
            $totalHaber = 0;

            foreach ($lineas as $l) {
                $cta = trim($l->TXT_CUENTA_CONTABLE);
                $debe = (float)$l->CAN_DEBE_MN;
                $haber = (float)$l->CAN_HABER_MN;
                $totalDebe += $debe;
                $totalHaber += $haber;

                $listaLineas[] = [
                    'cod_movimiento' => trim($l->COD_ASIENTO_MOVIMIENTO),
                    'cuenta'         => $cta,
                    'debe'           => $debe > 0 ? number_format($debe, 2, '.', ',') : '0.00',
                    'haber'          => $haber > 0 ? number_format($haber, 2, '.', ',') : '0.00',
                    'glosa'          => trim($l->TXT_GLOSA)
                ];

                if (substr($cta, 0, 2) === '10') {
                    $cuentas10[] = $cta;
                    if ($haber > 0) {
                        $tipoOperacion = 'EGRESO / PAGO DIRECTO';
                        $montoOperacion = $haber;
                    } elseif ($debe > 0) {
                        $tipoOperacion = 'INGRESO / COBRO DIRECTO';
                        $montoOperacion = $debe;
                    }
                } else {
                    $cuentasContra[] = $cta;
                    if ($montoOperacion == 0) {
                        $montoOperacion = ($debe > 0) ? $debe : $haber;
                    }
                }
            }

            // Filtro por naturaleza (Ingreso / Egreso)
            if ($filtro_naturaleza === 'INGRESO' && strpos($tipoOperacion, 'INGRESO') === false) {
                continue;
            }
            if ($filtro_naturaleza === 'EGRESO' && strpos($tipoOperacion, 'EGRESO') === false) {
                continue;
            }

            if ($montoOperacion == 0) {
                $montoOperacion = (float)$ast->CAN_TOTAL_DEBE;
            }

            $cta10Txt = !empty($cuentas10) ? implode(', ', array_unique($cuentas10)) : '-';
            $ctaContraTxt = !empty($cuentasContra) ? implode(', ', array_unique($cuentasContra)) : '-';

            $data[] = [
                'FEC_ASIENTO'      => $ast->FEC_ASIENTO ? date('d/m/Y', strtotime($ast->FEC_ASIENTO)) : '-',
                'COD_ASIENTO'      => trim($ast->COD_ASIENTO),
                'TIPO_LIBRO'       => trim($ast->TIPO_LIBRO),
                'CTA_BANCO'        => $cta10Txt,
                'CTA_CONTRAPARTIDA'=> $ctaContraTxt,
                'TIPO_OPERACION'   => $tipoOperacion,
                'MONTO_TOTAL'      => number_format($montoOperacion, 2, '.', ','),
                'MONTO_TOTAL_RAW'  => $montoOperacion,
                'TOTAL_DEBE_RAW'   => $totalDebe,
                'TOTAL_HABER_RAW'  => $totalHaber,
                'RUC'              => trim($ast->RUC) ?: '-',
                'RAZON_SOCIAL'     => trim($ast->RAZON_SOCIAL) ?: '-',
                'GLOSA'            => trim($ast->TXT_GLOSA) ?: '-',
                'NRO_LINEAS'       => count($lineas),
                'LISTA_LINEAS'     => $listaLineas
            ];
        }

        return Response::json(['data' => $data]);
    }

    /**
     * Exportar a Excel (Spout) con diseño limpio y detalle de líneas
     */
    public function actionDescargarExcel(Request $request)
    {
        set_time_limit(0);
        ini_set("memory_limit", -1);

        $cod_empresa = Session::get('empresas_meta')->COD_EMPR;
        $nom_empresa = Session::get('empresas_meta')->NOM_EMPR;
        $query = $this->construirConsulta($request, $cod_empresa);

        $asientos = $query->select(
            'AST.COD_ASIENTO',
            'AST.FEC_ASIENTO',
            'AST.TXT_CATEGORIA_TIPO_ASIENTO as TIPO_LIBRO',
            'AST.TXT_GLOSA',
            'AST.CAN_TOTAL_DEBE',
            'AST.CAN_TOTAL_HABER',
            'EMP.NRO_DOCUMENTO as RUC',
            'AST.TXT_EMPR_CLI as RAZON_SOCIAL'
        )
        ->orderBy('AST.FEC_ASIENTO', 'asc')
        ->orderBy('AST.COD_ASIENTO', 'asc')
        ->get();

        $codAsientos = $asientos->pluck('COD_ASIENTO')->toArray();
        $movimientosGroup = [];

        if (!empty($codAsientos)) {
            $chunks = array_chunk($codAsientos, 1500);
            foreach ($chunks as $chunk) {
                $movs = DB::table('WEB.asientomovimientos')
                    ->whereIn('COD_ASIENTO', $chunk)
                    ->where('COD_ESTADO', 1)
                    ->select(
                        'COD_ASIENTO_MOVIMIENTO',
                        'COD_ASIENTO',
                        'TXT_CUENTA_CONTABLE',
                        'CAN_DEBE_MN',
                        'CAN_HABER_MN',
                        'TXT_GLOSA'
                    )
                    ->orderBy('NRO_LINEA', 'asc')
                    ->get();

                foreach ($movs as $m) {
                    $movimientosGroup[$m->COD_ASIENTO][] = $m;
                }
            }
        }

        $fileName = 'Operaciones_Caja_Bancos_Sin_Provisionar_' . date('Ymd_His') . '.xlsx';
        $exportDir = storage_path('diario/exportar');
        if (!file_exists($exportDir)) {
            mkdir($exportDir, 0777, true);
        }
        $filePath = $exportDir . '/' . $fileName;

        $writer = WriterEntityFactory::createXLSXWriter();
        $writer->openToFile($filePath);

        $border = (new BorderBuilder())
            ->setBorderRight(Color::BLACK, Border::WIDTH_THIN, Border::STYLE_SOLID)
            ->setBorderLeft(Color::BLACK, Border::WIDTH_THIN, Border::STYLE_SOLID)
            ->setBorderTop(Color::BLACK, Border::WIDTH_THIN, Border::STYLE_SOLID)
            ->setBorderBottom(Color::BLACK, Border::WIDTH_THIN, Border::STYLE_SOLID)
            ->build();

        $styleTitle = (new StyleBuilder())
            ->setFontName('Calibri')
            ->setFontBold()
            ->setFontSize(13)
            ->setFontColor(Color::DARK_BLUE)
            ->build();

        $styleHeader = (new StyleBuilder())
            ->setFontName('Calibri')
            ->setFontBold()
            ->setFontSize(9)
            ->setFontColor(Color::WHITE)
            ->setBackgroundColor(Color::rgb(15, 23, 42))
            ->setCellAlignment(CellAlignment::CENTER)
            ->setBorder($border)
            ->build();

        $styleData = (new StyleBuilder())
            ->setFontName('Calibri')
            ->setFontSize(9)
            ->setFontColor(Color::BLACK)
            ->setBorder($border)
            ->build();

        $styleCenter = (new StyleBuilder())
            ->setFontName('Calibri')
            ->setFontSize(9)
            ->setFontColor(Color::BLACK)
            ->setCellAlignment(CellAlignment::CENTER)
            ->setBorder($border)
            ->build();

        $styleNumber = (new StyleBuilder())
            ->setFontName('Calibri')
            ->setFontSize(9)
            ->setFontColor(Color::BLACK)
            ->setCellAlignment(CellAlignment::RIGHT)
            ->setBorder($border)
            ->build();

        $styleSubData = (new StyleBuilder())
            ->setFontName('Calibri')
            ->setFontSize(8)
            ->setFontColor(Color::rgb(71, 85, 105))
            ->setBackgroundColor(Color::rgb(248, 250, 252))
            ->setBorder($border)
            ->build();

        $styleSubCenter = (new StyleBuilder())
            ->setFontName('Calibri')
            ->setFontSize(8)
            ->setFontColor(Color::rgb(71, 85, 105))
            ->setBackgroundColor(Color::rgb(248, 250, 252))
            ->setCellAlignment(CellAlignment::CENTER)
            ->setBorder($border)
            ->build();

        $styleSubNumber = (new StyleBuilder())
            ->setFontName('Calibri')
            ->setFontSize(8)
            ->setFontColor(Color::rgb(71, 85, 105))
            ->setBackgroundColor(Color::rgb(248, 250, 252))
            ->setCellAlignment(CellAlignment::RIGHT)
            ->setBorder($border)
            ->build();

        $styleSubTotal = (new StyleBuilder())
            ->setFontName('Calibri')
            ->setFontBold()
            ->setFontSize(8)
            ->setFontColor(Color::BLACK)
            ->setBackgroundColor(Color::rgb(226, 232, 240))
            ->setBorder($border)
            ->build();

        $styleTotal = (new StyleBuilder())
            ->setFontName('Calibri')
            ->setFontBold()
            ->setFontSize(9)
            ->setFontColor(Color::BLACK)
            ->setBackgroundColor(Color::rgb(255, 242, 204))
            ->setCellAlignment(CellAlignment::RIGHT)
            ->setBorder($border)
            ->build();

        // Títulos
        $writer->addRow(WriterEntityFactory::createRow([
            WriterEntityFactory::createCell($nom_empresa, $styleTitle)
        ]));
        $writer->addRow(WriterEntityFactory::createRow([
            WriterEntityFactory::createCell('REPORTE OPERACIONES DE CAJA Y BANCOS SIN PROVISIONAR (DIRECTAS A CUENTA 10)', $styleTitle)
        ]));
        $writer->addRow(WriterEntityFactory::createRow([
            WriterEntityFactory::createCell('Fecha de Emisión: ' . date('d/m/Y H:i:s'))
        ]));
        $writer->addRow(WriterEntityFactory::createRow([]));

        // Encabezados
        $headers = [
            WriterEntityFactory::createCell('Fecha', $styleHeader),
            WriterEntityFactory::createCell('Asiento Banco', $styleHeader),
            WriterEntityFactory::createCell('Libro', $styleHeader),
            WriterEntityFactory::createCell('Cuenta Banco (10)', $styleHeader),
            WriterEntityFactory::createCell('Cuenta Contrapartida', $styleHeader),
            WriterEntityFactory::createCell('Tipo Operación', $styleHeader),
            WriterEntityFactory::createCell('Debe S/', $styleHeader),
            WriterEntityFactory::createCell('Haber S/', $styleHeader),
            WriterEntityFactory::createCell('R.U.C.', $styleHeader),
            WriterEntityFactory::createCell('Razón Social / Beneficiario', $styleHeader),
            WriterEntityFactory::createCell('Glosa / Concepto', $styleHeader),
        ];
        $writer->addRow(WriterEntityFactory::createRow($headers));

        $totalGeneral = 0;
        $filtro_naturaleza = trim($request->input('naturaleza', ''));

        foreach ($asientos as $ast) {
            $asientoId = $ast->COD_ASIENTO;
            $lineas = isset($movimientosGroup[$asientoId]) ? $movimientosGroup[$asientoId] : [];

            $cuentas10 = [];
            $cuentasContra = [];
            $montoOperacion = 0;
            $tipoOperacion = 'OPERACIÓN DIRECTA';

            foreach ($lineas as $l) {
                $cta = trim($l->TXT_CUENTA_CONTABLE);
                $debe = (float)$l->CAN_DEBE_MN;
                $haber = (float)$l->CAN_HABER_MN;

                if (substr($cta, 0, 2) === '10') {
                    $cuentas10[] = $cta;
                    if ($haber > 0) {
                        $tipoOperacion = 'EGRESO / PAGO DIRECTO';
                        $montoOperacion = $haber;
                    } elseif ($debe > 0) {
                        $tipoOperacion = 'INGRESO / COBRO DIRECTO';
                        $montoOperacion = $debe;
                    }
                } else {
                    $cuentasContra[] = $cta;
                    if ($montoOperacion == 0) {
                        $montoOperacion = ($debe > 0) ? $debe : $haber;
                    }
                }
            }

            if ($filtro_naturaleza === 'INGRESO' && strpos($tipoOperacion, 'INGRESO') === false) {
                continue;
            }
            if ($filtro_naturaleza === 'EGRESO' && strpos($tipoOperacion, 'EGRESO') === false) {
                continue;
            }

            if ($montoOperacion == 0) {
                $montoOperacion = (float)$ast->CAN_TOTAL_DEBE;
            }

            $totalGeneral += $montoOperacion;

            $cta10Txt = !empty($cuentas10) ? implode(', ', array_unique($cuentas10)) : '-';
            $ctaContraTxt = !empty($cuentasContra) ? implode(', ', array_unique($cuentasContra)) : '-';
            $glosaLimpia = preg_replace('/\s+/', ' ', trim($ast->TXT_GLOSA));

            $debeOperacion = (strpos($tipoOperacion, 'INGRESO') !== false) ? $montoOperacion : 0;
            $haberOperacion = (strpos($tipoOperacion, 'EGRESO') !== false) ? $montoOperacion : 0;
            if ($debeOperacion == 0 && $haberOperacion == 0) {
                $haberOperacion = $montoOperacion;
            }

            $fila = [
                WriterEntityFactory::createCell($ast->FEC_ASIENTO ? date('d/m/Y', strtotime($ast->FEC_ASIENTO)) : '-', $styleCenter),
                WriterEntityFactory::createCell(trim($ast->COD_ASIENTO), $styleCenter),
                WriterEntityFactory::createCell(trim($ast->TIPO_LIBRO), $styleCenter),
                WriterEntityFactory::createCell($cta10Txt, $styleCenter),
                WriterEntityFactory::createCell($ctaContraTxt, $styleCenter),
                WriterEntityFactory::createCell($tipoOperacion, $styleCenter),
                WriterEntityFactory::createCell($debeOperacion > 0 ? number_format($debeOperacion, 2, '.', '') : '', $styleNumber),
                WriterEntityFactory::createCell($haberOperacion > 0 ? number_format($haberOperacion, 2, '.', '') : '', $styleNumber),
                WriterEntityFactory::createCell(trim($ast->RUC) ?: '-', $styleCenter),
                WriterEntityFactory::createCell(trim($ast->RAZON_SOCIAL) ?: '-', $styleData),
                WriterEntityFactory::createCell($glosaLimpia, $styleData),
            ];
            $writer->addRow(WriterEntityFactory::createRow($fila));

            // Desglose de cada apunte contable del asiento en Excel
            $subTotalDebeAst = 0;
            $subTotalHaberAst = 0;
            foreach ($lineas as $l) {
                $d = (float)$l->CAN_DEBE_MN;
                $h = (float)$l->CAN_HABER_MN;
                $subTotalDebeAst += $d;
                $subTotalHaberAst += $h;
                $subGlosa = preg_replace('/\s+/', ' ', trim($l->TXT_GLOSA));
                if (strlen($subGlosa) > 120) {
                    $subGlosa = substr($subGlosa, 0, 117) . '...';
                }

                $filaSub = [
                    WriterEntityFactory::createCell('  ↳', $styleSubCenter),
                    WriterEntityFactory::createCell(trim($l->COD_ASIENTO_MOVIMIENTO), $styleSubCenter),
                    WriterEntityFactory::createCell('', $styleSubCenter),
                    WriterEntityFactory::createCell(trim($l->TXT_CUENTA_CONTABLE), $styleSubCenter),
                    WriterEntityFactory::createCell('', $styleSubCenter),
                    WriterEntityFactory::createCell('', $styleSubCenter),
                    WriterEntityFactory::createCell($d > 0 ? number_format($d, 2, '.', '') : '', $styleSubNumber),
                    WriterEntityFactory::createCell($h > 0 ? number_format($h, 2, '.', '') : '', $styleSubNumber),
                    WriterEntityFactory::createCell('', $styleSubData),
                    WriterEntityFactory::createCell('', $styleSubData),
                    WriterEntityFactory::createCell($subGlosa, $styleSubData),
                ];
                $writer->addRow(WriterEntityFactory::createRow($filaSub));
            }

            // Fila de Total del Asiento al final del detalle alineada perfectamente
            $filaSubTotal = [
                WriterEntityFactory::createCell('  TOTAL ASIENTO:', $styleSubTotal),
                WriterEntityFactory::createCell(trim($ast->COD_ASIENTO), $styleSubTotal),
                WriterEntityFactory::createCell('', $styleSubTotal),
                WriterEntityFactory::createCell('', $styleSubTotal),
                WriterEntityFactory::createCell('', $styleSubTotal),
                WriterEntityFactory::createCell('TOTAL CUADRADO', $styleSubTotal),
                WriterEntityFactory::createCell(number_format($subTotalDebeAst, 2, '.', ''), $styleSubTotal),
                WriterEntityFactory::createCell(number_format($subTotalHaberAst, 2, '.', ''), $styleSubTotal),
                WriterEntityFactory::createCell('', $styleSubTotal),
                WriterEntityFactory::createCell('', $styleSubTotal),
                WriterEntityFactory::createCell('Debe = Haber (S/ ' . number_format($montoOperacion, 2, '.', '') . ')', $styleSubTotal),
            ];
            $writer->addRow(WriterEntityFactory::createRow($filaSubTotal));
        }

        // Totales
        $filaTotales = [
            WriterEntityFactory::createCell('TOTAL OPERACIONES:', $styleTotal),
            WriterEntityFactory::createCell('', $styleTotal),
            WriterEntityFactory::createCell('', $styleTotal),
            WriterEntityFactory::createCell('', $styleTotal),
            WriterEntityFactory::createCell('', $styleTotal),
            WriterEntityFactory::createCell('', $styleTotal),
            WriterEntityFactory::createCell(number_format($totalGeneral, 2, '.', ''), $styleTotal),
            WriterEntityFactory::createCell(number_format($totalGeneral, 2, '.', ''), $styleTotal),
            WriterEntityFactory::createCell('', $styleTotal),
            WriterEntityFactory::createCell('', $styleTotal),
            WriterEntityFactory::createCell('', $styleTotal),
        ];
        $writer->addRow(WriterEntityFactory::createRow($filaTotales));

        $writer->close();

        return Response::download($filePath)->deleteFileAfterSend(true);
    }
}
