<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Response;
use App\Modelos\CONPeriodo;
use App\Traits\GeneralesTraits;
use App\Traits\AsientoModeloTraits;
use App\Traits\PlanContableTraits;
use App\Traits\ArchivoTraits;
use App\Traits\ReporteTraits;
use View;
use Session;
use Maatwebsite\Excel\Facades\Excel;

class SituacionFinancieraNavaController extends Controller
{
    use GeneralesTraits;
    use AsientoModeloTraits;
    use PlanContableTraits;
    use ArchivoTraits;
    use ReporteTraits;

    public function actionGestionSituacionFinanciera($idopcion)
    {
        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Ver');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/
        View::share('titulo', 'Estado de situación financiera Nava');
        $sel_periodo = '';

        $anio = $this->anio;
        $array_anio_pc = $this->pc_array_anio_cuentas_contable(Session::get('empresas_meta')->COD_EMPR);
        $combo_anio_pc = $this->gn_generacion_combo_array('Seleccione año', '', $array_anio_pc);

        $combo_periodo = $this->gn_combo_periodo_xanio_xempresa($anio, Session::get('empresas_meta')->COD_EMPR, '', 'Seleccione periodo');
        $funcion = $this;
        $lista_situacion_fin = array();

        $combo_reporte = array('DETALLADO' => 'DETALLADO', 'CONSOLIDADO' => 'CONSOLIDADO');

        return View::make('reporte/situacionfinancieranava',
            [
                'combo_anio_pc' => $combo_anio_pc,
                'combo_periodo' => $combo_periodo,
                'combo_reporte' => $combo_reporte,
                'anio' => $anio,
                'sel_periodo' => $sel_periodo,
                'idopcion' => $idopcion,
                'funcion' => $funcion,
                'lista_situacion_fin' => $lista_situacion_fin,
            ]);
    }

    public function actionAjaxBuscarSituacionFinanciera(Request $request)
    {
        set_time_limit(0);
        ini_set("memory_limit", -1);
        ini_set('max_execution_time', 0);

        $anio = $request['anio'];
        $periodo_inicio_id = $request['periodo_inicio_id'];
        $periodo_fin_id = $request['periodo_fin_id'];
        $idopcion = $request['idopcion'];
        $reporte = $request['reporte'];

        // Procesar Excel Importado
        $data_excel = [];
        $full_data_excel = [];
        if ($request->hasFile('file_excel')) {
            $file = $request->file('file_excel');
            $path = $file->getRealPath();
            
            // Cargar sin cabeceras para usar índices numéricos (A=0, B=1, C=2, D=3, E=4)
            $datos = Excel::load($path, function($reader) {
                $reader->noHeading();
            })->toArray();

            // Si el Excel tiene múltiples hojas, Maatwebsite devuelve un array de hojas.
            // Si solo tiene una, a veces devuelve la hoja directamente o un array con la hoja en el índice 0.
            $filas = [];
            if (isset($datos[0]) && is_array($datos[0]) && (isset($datos[0][0]) || isset($datos[0][1]) || isset($datos[0][2]))) {
                $filas = $datos[0];
            } else {
                $filas = $datos;
            }

            foreach ($filas as $fila) {
                $nombre = isset($fila[2]) ? trim((string)$fila[2]) : '';
                $monto = isset($fila[4]) ? (float)$fila[4] : 0;

                // Solo agregar si hay un nombre y el monto es válido (o incluso si es 0, según requerimiento)
                if ($nombre != '' && $nombre != '0') {
                    $upper_nombre = mb_strtoupper($nombre, 'UTF-8');
                    $data_excel[$upper_nombre] = $monto;
                    $full_data_excel[] = [
                        'NOMBRE' => $nombre,
                        'MONTO' => $monto
                    ];
                }
            }
        }

        $periodoinicio = CONPeriodo::where('COD_PERIODO', '=', $periodo_inicio_id)->first();
        $periodofin = CONPeriodo::where('COD_PERIODO', '=', $periodo_fin_id)->first();

        $periodo_array = CONPeriodo::where('COD_ANIO', '=', $anio)
            ->where('COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
            ->where('CON.PERIODO.COD_MES', '>=', $periodoinicio->COD_MES)
            ->where('CON.PERIODO.COD_MES', '<=', $periodofin->COD_MES)
            ->orderBy('COD_PERIODO', 'ASC')
            ->pluck('COD_PERIODO')->toArray();

        $listaperiodos = CONPeriodo::where('COD_ANIO', '=', $anio)
            ->where('COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
            ->where('CON.PERIODO.COD_MES', '>=', $periodoinicio->COD_MES)
            ->where('CON.PERIODO.COD_MES', '<=', $periodofin->COD_MES)
            ->orderBy('COD_PERIODO', 'ASC')
            ->get();

        $periodos = "";
        $contador = 0;

        foreach ($periodo_array as $periodo) {
            if ($contador == 0) {
                $periodos = $periodos . "'" . $periodo . "'";
            } else {
                $periodos = $periodos . ",'" . $periodo . "'";
            }
            $contador++;
        }

        $funcion = $this;

        if ($reporte == 'DETALLADO') {
            $listacuentacontable = $this->generar_estado_situacion_financiera(Session::get('empresas_meta')->COD_EMPR, $periodos, 'D');

            return View::make('reporte/ajax/alistasituacionfinancieranavaa',
                [
                    'listacuentacontable' => $listacuentacontable,
                    'listaperiodo' => $listaperiodos,
                    'periodo_inicio_id' => $periodo_inicio_id,
                    'periodo_fin_id' => $periodo_fin_id,
                    'idopcion' => $idopcion,
                    'funcion' => $funcion,
                    'ajax' => true,
                    'data_excel' => $data_excel,
                    'full_data_excel' => $full_data_excel,
                ]);
        } else {
            $listacuentacontable = $this->generar_estado_situacion_financiera(Session::get('empresas_meta')->COD_EMPR, $periodos, '');

            return View::make('reporte/ajax/alistasituacionfinancieranavaconsolidadoa',
                [
                    'listacuentacontable' => $listacuentacontable,
                    'listaperiodo' => $listaperiodos,
                    'periodo_inicio_id' => $periodo_inicio_id,
                    'periodo_fin_id' => $periodo_fin_id,
                    'idopcion' => $idopcion,
                    'funcion' => $funcion,
                    'ajax' => true,
                    'data_excel' => $data_excel,
                    'full_data_excel' => $full_data_excel,
                ]);
        }
    }

    public function actionSituacionFinancieraExcel(Request $request)
    {
        set_time_limit(0);

        $anio = $request['anio'];
        $periodo_inicio_id = $request['periodo_inicio_id'];
        $periodo_fin_id = $request['periodo_fin_id'];
        $idopcion = $request['idopcion'];
        $reporte = $request['reporte'];

        $periodoinicio = CONPeriodo::where('COD_PERIODO', '=', $periodo_inicio_id)->first();
        $periodofin = CONPeriodo::where('COD_PERIODO', '=', $periodo_fin_id)->first();

        $periodo_array = CONPeriodo::where('COD_ANIO', '=', $anio)
            ->where('COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
            ->where('CON.PERIODO.COD_MES', '>=', $periodoinicio->COD_MES)
            ->where('CON.PERIODO.COD_MES', '<=', $periodofin->COD_MES)
            ->orderBy('COD_PERIODO', 'ASC')
            ->pluck('COD_PERIODO')->toArray();

        $listaperiodos = CONPeriodo::where('COD_ANIO', '=', $anio)
            ->where('COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
            ->where('CON.PERIODO.COD_MES', '>=', $periodoinicio->COD_MES)
            ->where('CON.PERIODO.COD_MES', '<=', $periodofin->COD_MES)
            ->orderBy('COD_PERIODO', 'ASC')
            ->get();

        $periodos = "";
        $contador = 0;

        foreach ($periodo_array as $periodo) {
            if ($contador == 0) {
                $periodos = $periodos . "'" . $periodo . "'";
            } else {
                $periodos = $periodos . ",'" . $periodo . "'";
            }
            $contador++;
        }

        // Procesar Excel Importado para el reporte exportado
        $data_excel = [];
        if ($request->hasFile('file_excel')) {
            $file = $request->file('file_excel');
            $path = $file->getRealPath();

            $datos = Excel::load($path, function($reader) {
                $reader->noHeading();
            })->toArray();

            $filas = [];
            if (isset($datos[0]) && is_array($datos[0]) && (isset($datos[0][0]) || isset($datos[0][1]) || isset($datos[0][2]))) {
                $filas = $datos[0];
            } else {
                $filas = $datos;
            }

            foreach ($filas as $fila) {
                $nombre = isset($fila[2]) ? trim((string)$fila[2]) : '';
                $monto = isset($fila[4]) ? (float)$fila[4] : 0;
                if ($nombre != '' && $nombre != '0') {
                    $upper_nombre = mb_strtoupper($nombre, 'UTF-8');
                    $data_excel[$upper_nombre] = $monto;
                }
            }
        }

        $textoalal = "";
        $ultimo = count($listaperiodos) - 1;

        \Carbon\Carbon::setLocale('es');
        setlocale(LC_TIME, 'es_ES.UTF-8');

        foreach ($listaperiodos as $index => $periodoaux) {
            $fecha = $periodoaux->FEC_INICIO;
            $texto = \Carbon\Carbon::parse($fecha)->formatLocalized('%d de %B del %Y');
            $fecha2 = $periodoaux->FEC_FIN;
            $texto2 = \Carbon\Carbon::parse($fecha2)->formatLocalized('%d de %B del %Y');
            if (0 === $index) {
                $textoalal = $textoalal . "Del " . $texto;
            }
            if ($index === $ultimo) {
                $textoalal = $textoalal . " Al " . $texto2;
            }
        }

        $textoacumulado = "Acumulado " . mb_convert_case(\Carbon\Carbon::parse($fecha2)->formatLocalized('%B %Y'), MB_CASE_TITLE, "UTF-8");
        $textoempresa = Session::get('empresas_meta')->NOM_EMPR;

        $letras = array("A", "B", "C", "D", "E", "F", "G", "H", "I", "J", "K", "L", "M", "N", "O", "P", "Q", "R", "S", "T", "U", "V", "W", "X", "Y", "Z", "AA", "AB", "AC", "AD");

        $lista = $this->generar_estado_situacion_financiera(Session::get('empresas_meta')->COD_EMPR, $periodos, '');
        $listacuentacontable = $lista;

        $listaestado = $this->generar_estado_resultado(Session::get('empresas_meta')->COD_EMPR, $periodos, 'F', '');
        $listaestadodetalle = $this->generar_estado_resultado(Session::get('empresas_meta')->COD_EMPR, $periodos, 'F', 'D');
        $listaestador = $this->generar_estado_resultado(Session::get('empresas_meta')->COD_EMPR, $periodos, 'N', '');
        $listaestadodetaller = $this->generar_estado_resultado(Session::get('empresas_meta')->COD_EMPR, $periodos, 'N', 'D');

        $activos = array();
        $pasivos = array();
        $activosaux = array();
        $pasivosaux = array();
        $listacuentacontablefinal = array();
        $auxiliares = [];

        foreach ($listacuentacontable as $index => $cuentacontable) {
            if ($cuentacontable['IND_CAB'] === 'D') {
                $auxiliares[] = $cuentacontable;
            }

            if ($index > 0 && $listacuentacontable[$index - 1]['IND_CAB'] === 'E' && in_array($cuentacontable['IND_CAB'], ['D', 'F', 'G', 'H'], true)) {
                $ultimoD = $auxiliares[count($auxiliares) - (count($auxiliares) >= 2 ? 2 : 1)];
                if ($ultimoD) {
                    $ultimoD['TITULO'] = "";
                    $ultimoD['IND_CAB'] = "F";
                    $aux = array("INDICADOR" => "0.0000000000000000", "IND_CAB" => "D", "TITULO" => "");
                    foreach ($listaperiodos as $periodoaux) { $aux[$periodoaux->COD_PERIODO] = "0"; }
                    $listacuentacontablefinal[] = $ultimoD;
                    $listacuentacontablefinal[] = $aux;
                }
            }

            if (in_array($cuentacontable['IND_CAB'], ['F', 'G', 'H'], true)) {
                $aux = array("INDICADOR" => "0.0000000000000000", "IND_CAB" => "D", "TITULO" => "");
                foreach ($listaperiodos as $periodoaux) { $aux[$periodoaux->COD_PERIODO] = "0"; }
                $listacuentacontablefinal[] = $aux;
            }

            $listacuentacontablefinal[] = $cuentacontable;

            if (in_array($cuentacontable['IND_CAB'], ['F', 'G', 'H'], true)) {
                $aux = array("INDICADOR" => "0.0000000000000000", "IND_CAB" => "D", "TITULO" => "");
                foreach ($listaperiodos as $periodoaux) { $aux[$periodoaux->COD_PERIODO] = "0"; }
                $listacuentacontablefinal[] = $aux;
            }

            if (in_array($cuentacontable['IND_CAB'], ['B', 'C', 'D', 'F', 'G', 'H'], true)) {
                if ($cuentacontable['INDICADOR'] >= 1.0 and $cuentacontable['INDICADOR'] < 2.0) {
                    $activosaux[] = $cuentacontable;
                } else {
                    $pasivosaux[] = $cuentacontable;
                }
            }
        }

        if (count($activosaux) > count($pasivosaux)) {
            $activos = $activosaux;
            foreach ($pasivosaux as $pasivoaux) {
                if ($pasivoaux['INDICADOR'] >= 3.0 and $pasivoaux['IND_CAB'] === "B") {
                    for ($i = 0; $i < count($activosaux) - count($pasivosaux); $i++) {
                        $aux = array("INDICADOR" => "0.0000000000000000", "IND_CAB" => "", "TITULO" => "");
                        foreach ($listaperiodos as $periodoaux) { $aux[$periodoaux->COD_PERIODO] = "0"; }
                        $pasivos[] = $aux;
                    }
                    $pasivos[] = $pasivoaux;
                } else {
                    $pasivos[] = $pasivoaux;
                }
            }
        } else {
            $pasivos = $pasivosaux;
            foreach ($activosaux as $activoaux) {
                if ($activoaux['INDICADOR'] >= 1.2 and $activoaux['IND_CAB'] === "C") {
                    for ($i = 0; $i < count($pasivosaux) - count($activosaux); $i++) {
                        $aux = array("INDICADOR" => "0.0000000000000000", "IND_CAB" => "", "TITULO" => "");
                        foreach ($listaperiodos as $periodoaux) { $aux[$periodoaux->COD_PERIODO] = "0"; }
                        $activos[] = $aux;
                    }
                    $activos[] = $activoaux;
                } else {
                    $activos[] = $activoaux;
                }
            }
        }

        $nombre = 'SITUACION_FINANCIERA_NAVA(' . $textoempresa . ')(' . $textoalal . ')';

        Excel::create($nombre, function ($excel) use ($textoempresa, $textoalal, $listaperiodos, $activos, $pasivos, $letras, $listacuentacontablefinal, $textoacumulado, $listaestado, $listaestadodetalle, $listaestador, $listaestadodetaller, $reporte, $data_excel) {
            $excel->sheet('SF', function ($sheet) use ($textoempresa, $textoalal, $listaperiodos, $activos, $pasivos, $letras, $data_excel) {
                $sheet->loadView('reporte/excel/contenedorsituacionfinancieranavaaux')->with('titulo', $textoempresa)
                    ->with('subtitulo', $textoalal)->with('periodos', $listaperiodos)->with('activos', $activos)->with('pasivos', $pasivos)->with('data_excel', $data_excel);

                $sheet->setStyle(['font' => ['name' => 'Cambria', 'size' => 10]]);
                $letramerge = $letras[(count($listaperiodos) * 2) + 4];
                $sheet->mergeCells('A1:' . $letramerge . '1');
                $sheet->mergeCells('A2:' . $letramerge . '2');
                $sheet->mergeCells('A3:' . $letramerge . '3');
                $sheet->mergeCells('A4:' . $letramerge . '4');
                $sheet->cell('A1:A4', function ($cell) { $cell->setFont(['bold' => true, 'italic' => true]); $cell->setAlignment('center'); });

                $letranumerica01 = $letras[1] . ':' . $letras[count($listaperiodos) + 1];
                $letranumerica02 = $letras[count($listaperiodos) + 4] . ':' . $letras[(count($listaperiodos) * 2) + 4];
                $sheet->setColumnFormat([$letranumerica01 => '#,##0.00', $letranumerica02 => '#,##0.00']);

                $letratitulos = 'A';
                $letratitulos01 = $letras[count($listaperiodos) + 3];

                foreach ($activos as $index => $activo) {
                    if (isset($activo["IND_CAB"]) && in_array($activo["IND_CAB"], ["G", "H", "C"])) {
                        $sheet->cell($letratitulos . ($index + 6), function ($cell) { $cell->setBorder('thin', 'none', 'double', 'none'); $cell->setFont(['bold' => true]); });
                        foreach ($listaperiodos as $index01 => $periodoaux) { $sheet->cell($letras[$index01 + 1] . ($index + 6), function ($cell) { $cell->setBorder('thin', 'none', 'double', 'none'); $cell->setFont(['bold' => true]); }); }
                        $sheet->cell($letras[count($listaperiodos) + 1] . ($index + 6), function ($cell) { $cell->setBorder('thin', 'none', 'double', 'none'); $cell->setFont(['bold' => true]); });
                        $sheet->cell($letras[count($listaperiodos) + 2] . ($index + 6), function ($cell) { $cell->setBorder('thin', 'none', 'double', 'none'); $cell->setFont(['bold' => true]); });
                    }
                    if (isset($activo["IND_CAB"]) && $activo["IND_CAB"] === "F") {
                        $sheet->cell($letratitulos . ($index + 6), function ($cell) { $cell->setBorder('double', 'none', 'none', 'none'); $cell->setFont(['bold' => true]); });
                        foreach ($listaperiodos as $index01 => $periodoaux) { $sheet->cell($letras[$index01 + 1] . ($index + 6), function ($cell) { $cell->setBorder('double', 'none', 'none', 'none'); $cell->setFont(['bold' => true]); }); }
                        $sheet->cell($letras[count($listaperiodos) + 1] . ($index + 6), function ($cell) { $cell->setBorder('double', 'none', 'none', 'none'); $cell->setFont(['bold' => true]); });
                        $sheet->cell($letras[count($listaperiodos) + 2] . ($index + 6), function ($cell) { $cell->setBorder('double', 'none', 'none', 'none'); $cell->setFont(['bold' => true]); });
                    }
                    if (isset($activo["IND_CAB"]) && $activo["IND_CAB"] === "B") {
                        $sheet->cell($letratitulos . ($index + 6), function ($cell) { $cell->setBorder('none', 'none', 'thin', 'none'); $cell->setFont(['bold' => true]); });
                        foreach ($listaperiodos as $index01 => $periodoaux) { $sheet->cell($letras[$index01 + 1] . ($index + 6), function ($cell) { $cell->setBorder('none', 'none', 'thin', 'none'); $cell->setFont(['bold' => true]); }); }
                        $sheet->cell($letras[count($listaperiodos) + 1] . ($index + 6), function ($cell) { $cell->setBorder('none', 'none', 'thin', 'none'); $cell->setFont(['bold' => true]); });
                        $sheet->cell($letras[count($listaperiodos) + 2] . ($index + 6), function ($cell) { $cell->setBorder('none', 'none', 'thin', 'none'); $cell->setFont(['bold' => true]); });
                    }
                }

                foreach ($pasivos as $index => $pasivo) {
                    if (isset($pasivo["IND_CAB"]) && in_array($pasivo["IND_CAB"], ["G", "H", "C"])) {
                        $sheet->cell($letratitulos01 . ($index + 6), function ($cell) { $cell->setBorder('thin', 'none', 'double', 'none'); $cell->setFont(['bold' => true]); });
                        foreach ($listaperiodos as $index01 => $periodoaux) { $sheet->cell($letras[$index01 + 5 + count($listaperiodos)] . ($index + 6), function ($cell) { $cell->setBorder('thin', 'none', 'double', 'none'); $cell->setFont(['bold' => true]); }); }
                        $sheet->cell($letras[(count($listaperiodos) * 2) + 5] . ($index + 6), function ($cell) { $cell->setBorder('thin', 'none', 'double', 'none'); $cell->setFont(['bold' => true]); });
                        $sheet->cell($letras[(count($listaperiodos) * 2) + 6] . ($index + 6), function ($cell) { $cell->setBorder('thin', 'none', 'double', 'none'); $cell->setFont(['bold' => true]); });
                    }
                    if (isset($pasivo["IND_CAB"]) && $pasivo["IND_CAB"] === "F") {
                        $sheet->cell($letratitulos01 . ($index + 6), function ($cell) { $cell->setBorder('double', 'none', 'none', 'none'); $cell->setFont(['bold' => true]); });
                        foreach ($listaperiodos as $index01 => $periodoaux) { $sheet->cell($letras[$index01 + 4 + count($listaperiodos)] . ($index + 6), function ($cell) { $cell->setBorder('double', 'none', 'none', 'none'); $cell->setFont(['bold' => true]); }); }
                        $sheet->cell($letras[(count($listaperiodos) * 2) + 4] . ($index + 6), function ($cell) { $cell->setBorder('double', 'none', 'none', 'none'); $cell->setFont(['bold' => true]); });
                    }
                    if (isset($pasivo["IND_CAB"]) && $pasivo["IND_CAB"] === "B") {
                        $sheet->cell($letratitulos01 . ($index + 6), function ($cell) { $cell->setBorder('none', 'none', 'thin', 'none'); $cell->setFont(['bold' => true]); });
                        foreach ($listaperiodos as $index01 => $periodoaux) { $sheet->cell($letras[$index01 + 4 + count($listaperiodos)] . ($index + 6), function ($cell) { $cell->setBorder('none', 'none', 'thin', 'none'); $cell->setFont(['bold' => true]); }); }
                        $sheet->cell($letras[(count($listaperiodos) * 2) + 4] . ($index + 6), function ($cell) { $cell->setBorder('none', 'none', 'thin', 'none'); $cell->setFont(['bold' => true]); });
                    }
                }
            });

            $excel->sheet('Anexo SF', function ($sheet) use ($textoempresa, $textoalal, $listaperiodos, $letras, $listacuentacontablefinal, $data_excel) {
                $sheet->loadView('reporte/excel/contenedorsituacionfinancieranavaauxdetalle')->with('titulo', $textoempresa)
                    ->with('subtitulo', $textoalal)->with('periodos', $listaperiodos)->with('listacuentacontable', $listacuentacontablefinal)->with('data_excel', $data_excel);
                $sheet->setStyle(['font' => ['name' => 'Cambria', 'size' => 9]]);
                $letramerge = $letras[count($listaperiodos) + 2];
                $sheet->mergeCells('A1:' . $letramerge . '1'); $sheet->mergeCells('A2:' . $letramerge . '2'); $sheet->mergeCells('A3:' . $letramerge . '3'); $sheet->mergeCells('A4:' . $letramerge . '4');
                $sheet->cell('A1:A4', function ($cell) { $cell->setFont(['bold' => true, 'italic' => true]); $cell->setAlignment('center'); });
                $letranumerica01 = $letras[1] . ':' . $letras[count($listaperiodos) + 2];
                $sheet->setColumnFormat([$letranumerica01 => '#,##0.00']);
                foreach ($listaperiodos as $index01 => $periodoaux) { $sheet->cell($letras[$index01 + 1] . '6', function ($cell) { $cell->setBorder('none', 'none', 'thin', 'none'); $cell->setFont(['bold' => true]); }); }
                $sheet->cell($letras[count($listaperiodos) + 1] . '6', function ($cell) { $cell->setBorder('none', 'none', 'thin', 'none'); $cell->setFont(['bold' => true]); });
                $sheet->cell($letras[count($listaperiodos) + 2] . '6', function ($cell) { $cell->setBorder('none', 'none', 'thin', 'none'); $cell->setFont(['bold' => true]); });
                $letratitulos01 = "A";
                foreach ($listacuentacontablefinal as $index => $pasivo) {
                    if (in_array($pasivo['IND_CAB'], ['B', 'C', 'D', 'F', 'G', 'H'], true)) { $sheet->cell($letratitulos01 . ($index + 6), function ($cell) { $cell->setFont(['bold' => true]); }); }
                    if (in_array($pasivo['IND_CAB'], ['F', 'G', 'H'], true)) { 
                        foreach ($listaperiodos as $index01 => $periodoaux) { $sheet->cell($letras[$index01 + 1] . ($index + 6), function ($cell) { $cell->setBorder('thin', 'none', 'double', 'none'); $cell->setFont(['bold' => true]); }); } 
                        $sheet->cell($letras[count($listaperiodos) + 1] . ($index + 6), function ($cell) { $cell->setBorder('thin', 'none', 'double', 'none'); $cell->setFont(['bold' => true]); });
                        $sheet->cell($letras[count($listaperiodos) + 2] . ($index + 6), function ($cell) { $cell->setBorder('thin', 'none', 'double', 'none'); $cell->setFont(['bold' => true]); });
                    }
                }
            });

            if ($reporte === 'CONSOLIDADO') {
                $excel->sheet('EGyP Fun', function ($sheet) use ($textoempresa, $textoalal, $listaperiodos, $letras, $textoacumulado, $listaestado) {
                    $sheet->loadView('reporte/excel/contenedorestadoresultados')->with('titulo', $textoempresa)
                        ->with('subtitulo', $textoalal)->with('periodos', $listaperiodos)->with('subtitulo02', $textoacumulado)->with('listacuentacontable', $listaestado);
                    $sheet->setStyle(['font' => ['name' => 'Cambria', 'size' => 10]]);
                    $letramerge = $letras[count($listaperiodos) + 2];
                    $sheet->mergeCells('A1:' . $letramerge . '1'); $sheet->mergeCells('A2:' . $letramerge . '2'); $sheet->mergeCells('A3:' . $letramerge . '3'); $sheet->mergeCells('A4:' . $letramerge . '4'); $sheet->mergeCells('A6:A7');
                    $sheet->cell('A1:A4', function ($cell) { $cell->setFont(['bold' => true, 'italic' => true]); $cell->setAlignment('center'); });
                    $letranumerica01 = $letras[1] . ':' . $letras[count($listaperiodos) + 2];
                    $sheet->setColumnFormat([$letranumerica01 => '#,##0.00']);
                    foreach ($listaperiodos as $index01 => $periodoaux) { $sheet->mergeCells($letras[$index01 + 1] . '6:' . $letras[$index01 + 1] . '7'); $sheet->cell($letras[$index01 + 1] . '6', function ($cell) { $cell->setBorder('thin', 'thin', 'thin', 'thin'); $cell->setFont(['bold' => true]); $cell->setAlignment('center', 'center'); $cell->setBackground('#D9D9D9'); }); }
                    $sheet->mergeCells($letras[count($listaperiodos) + 1] . '6:' . $letras[count($listaperiodos) + 2] . '6'); $sheet->cell($letras[count($listaperiodos) + 1] . '6', function ($cell) { $cell->setBorder('thin', 'thin', 'thin', 'thin'); $cell->setFont(['bold' => true]); $cell->setAlignment('center'); $cell->setBackground('#D9D9D9'); });
                    $sheet->cell($letras[count($listaperiodos) + 1] . '7', function ($cell) { $cell->setBorder('thin', 'thin', 'thin', 'thin'); $cell->setFont(['bold' => true]); $cell->setAlignment('center'); $cell->setBackground('#D9D9D9'); });
                    $sheet->cell($letras[count($listaperiodos) + 2] . '7', function ($cell) { $cell->setBorder('thin', 'thin', 'thin', 'thin'); $cell->setFont(['bold' => true]); $cell->setAlignment('center'); $cell->setBackground('#D9D9D9'); });
                    $letratitulos01 = "A";
                    foreach ($listaestado as $index => $pasivo) {
                        $b_cond = in_array($pasivo['IND_CAB'], ['B'], true);
                        $sheet->cell($letratitulos01 . ($index + 7), function ($cell) use ($b_cond) { $cell->setBorder('thin', 'thin', 'thin', 'thin'); if (!$b_cond) $cell->setFont(['bold' => true]); });
                        $sheet->cell($letras[count($listaperiodos) + 1] . ($index + 7), function ($cell) use ($b_cond) { $cell->setBorder('thin', 'thin', 'thin', 'thin'); if (!$b_cond) $cell->setFont(['bold' => true]); });
                        $sheet->cell($letras[count($listaperiodos) + 2] . ($index + 7), function ($cell) use ($b_cond) { $cell->setBorder('thin', 'thin', 'thin', 'thin'); if (!$b_cond) $cell->setFont(['bold' => true]); });
                        $g_cond = in_array($pasivo['IND_CAB'], ['G'], true);
                        foreach ($listaperiodos as $index01 => $periodoaux) { $sheet->cell($letras[$index01 + 1] . ($index + 7), function ($cell) use ($g_cond) { $cell->setBorder('thin', 'thin', 'thin', 'thin'); if ($g_cond) $cell->setFont(['bold' => true]); }); }
                    }
                });

                $excel->sheet('Anexo EGyP Fun', function ($sheet) use ($textoempresa, $textoalal, $listaperiodos, $letras, $textoacumulado, $listaestadodetalle) {
                    $sheet->loadView('reporte/excel/contenedorestadoresultadosdetalle')->with('titulo', $textoempresa)
                        ->with('subtitulo', $textoalal)->with('periodos', $listaperiodos)->with('subtitulo02', $textoacumulado)->with('listacuentacontable', $listaestadodetalle);
                    $sheet->setStyle(['font' => ['name' => 'Cambria', 'size' => 10]]);
                    $letramerge = $letras[count($listaperiodos) + 1];
                    $sheet->mergeCells('A1:' . $letramerge . '1'); $sheet->mergeCells('A2:' . $letramerge . '2'); $sheet->mergeCells('A3:' . $letramerge . '3'); $sheet->mergeCells('A4:' . $letramerge . '4');
                    $sheet->cell('A1:A4', function ($cell) { $cell->setFont(['bold' => true, 'italic' => true]); $cell->setAlignment('center'); });
                    $letranumerica01 = $letras[1] . ':' . $letras[count($listaperiodos) + 1];
                    $sheet->setColumnFormat([$letranumerica01 => '#,##0.00']);
                });

                $excel->sheet('EGyP Nat', function ($sheet) use ($textoempresa, $textoalal, $listaperiodos, $letras, $textoacumulado, $listaestador) {
                    $sheet->loadView('reporte/excel/contenedorestadoresultadosnaturaleza')->with('titulo', $textoempresa)
                        ->with('subtitulo', $textoalal)->with('periodos', $listaperiodos)->with('subtitulo02', $textoacumulado)->with('listacuentacontable', $listaestador);
                    $sheet->setStyle(['font' => ['name' => 'Cambria', 'size' => 10]]);
                    $letramerge = $letras[count($listaperiodos) + 2];
                    $sheet->mergeCells('A1:' . $letramerge . '1'); $sheet->mergeCells('A2:' . $letramerge . '2'); $sheet->mergeCells('A3:' . $letramerge . '3'); $sheet->mergeCells('A4:' . $letramerge . '4'); $sheet->mergeCells('A6:A7');
                    $sheet->cell('A1:A4', function ($cell) { $cell->setFont(['bold' => true, 'italic' => true]); $cell->setAlignment('center'); });
                    $letranumerica01 = $letras[1] . ':' . $letras[count($listaperiodos) + 2];
                    $sheet->setColumnFormat([$letranumerica01 => '#,##0.00']);
                    foreach ($listaperiodos as $index01 => $periodoaux) { $sheet->mergeCells($letras[$index01 + 1] . '6:' . $letras[$index01 + 1] . '7'); $sheet->cell($letras[$index01 + 1] . '6', function ($cell) { $cell->setBorder('thin', 'thin', 'thin', 'thin'); $cell->setFont(['bold' => true]); $cell->setAlignment('center', 'center'); $cell->setBackground('#D9D9D9'); }); }
                    $sheet->mergeCells($letras[count($listaperiodos) + 1] . '6:' . $letras[count($listaperiodos) + 2] . '6'); $sheet->cell($letras[count($listaperiodos) + 1] . '6', function ($cell) { $cell->setBorder('thin', 'thin', 'thin', 'thin'); $cell->setFont(['bold' => true]); $cell->setAlignment('center'); $cell->setBackground('#D9D9D9'); });
                    $sheet->cell($letras[count($listaperiodos) + 1] . '7', function ($cell) { $cell->setBorder('thin', 'thin', 'thin', 'thin'); $cell->setFont(['bold' => true]); $cell->setAlignment('center'); $cell->setBackground('#D9D9D9'); });
                    $sheet->cell($letras[count($listaperiodos) + 2] . '7', function ($cell) { $cell->setBorder('thin', 'thin', 'thin', 'thin'); $cell->setFont(['bold' => true]); $cell->setAlignment('center'); $cell->setBackground('#D9D9D9'); });
                    $letratitulos01 = "A";
                    foreach ($listaestador as $index => $pasivo) {
                        $b_cond = in_array($pasivo['IND_CAB'], ['B'], true);
                        $sheet->cell($letratitulos01 . ($index + 7), function ($cell) use ($b_cond) { $cell->setBorder('thin', 'thin', 'thin', 'thin'); if (!$b_cond) $cell->setFont(['bold' => true]); });
                        $sheet->cell($letras[count($listaperiodos) + 1] . ($index + 7), function ($cell) use ($b_cond) { $cell->setBorder('thin', 'thin', 'thin', 'thin'); if (!$b_cond) $cell->setFont(['bold' => true]); });
                        $sheet->cell($letras[count($listaperiodos) + 2] . ($index + 7), function ($cell) use ($b_cond) { $cell->setBorder('thin', 'thin', 'thin', 'thin'); if (!$b_cond) $cell->setFont(['bold' => true]); });
                        $g_cond = in_array($pasivo['IND_CAB'], ['G'], true);
                        foreach ($listaperiodos as $index01 => $periodoaux) { $sheet->cell($letras[$index01 + 1] . ($index + 7), function ($cell) use ($g_cond) { $cell->setBorder('thin', 'thin', 'thin', 'thin'); if ($g_cond) $cell->setFont(['bold' => true]); }); }
                    }
                });

                $excel->sheet('Anexo EGyP Nat', function ($sheet) use ($textoempresa, $textoalal, $listaperiodos, $letras, $textoacumulado, $listaestadodetaller) {
                    $sheet->loadView('reporte/excel/contenedorestadoresultadosdetallenaturaleza')->with('titulo', $textoempresa)
                        ->with('subtitulo', $textoalal)->with('periodos', $listaperiodos)->with('subtitulo02', $textoacumulado)->with('listacuentacontable', $listaestadodetaller);
                    $sheet->setStyle(['font' => ['name' => 'Cambria', 'size' => 10]]);
                    $letramerge = $letras[count($listaperiodos) + 1];
                    $sheet->mergeCells('A1:' . $letramerge . '1'); $sheet->mergeCells('A2:' . $letramerge . '2'); $sheet->mergeCells('A3:' . $letramerge . '3'); $sheet->mergeCells('A4:' . $letramerge . '4');
                    $sheet->cell('A1:A4', function ($cell) { $cell->setFont(['bold' => true, 'italic' => true]); $cell->setAlignment('center'); });
                    $letranumerica01 = $letras[1] . ':' . $letras[count($listaperiodos) + 1];
                    $sheet->setColumnFormat([$letranumerica01 => '#,##0.00']);
                });
            }
        })->export('xlsx');
    }
}
