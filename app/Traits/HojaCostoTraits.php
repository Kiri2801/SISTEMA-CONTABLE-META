<?php

namespace App\Traits;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Storage;

use Excel;
use DateTime;
use PDO;

trait HojaCostoTraits
{

    public function ListarEnergiaHC($cod_empr, $cod_centro, $fec_ini, $fec_fin, $proceso)
    {

        $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.PROMEDIO_ENERGIA_PRODUCCION_KX @COD_EMPR = ?,@COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?, @PROCESO = ?');

        $stmt->bindParam(1, $cod_empr, PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_centro, PDO::PARAM_STR);
        $stmt->bindParam(3, $fec_ini, PDO::PARAM_STR);
        $stmt->bindParam(4, $fec_fin, PDO::PARAM_STR);
        $stmt->bindParam(5, $proceso, PDO::PARAM_STR);
        $stmt->execute();
        return $stmt;
    }

    public function ListarManoObraHC($cod_empr, $cod_centro, $fec_ini, $fec_fin, $proceso)
    {

        $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.PROMEDIO_MANO_OBRA_KX @COD_EMPR = ?,@COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?, @PROCESO = ?');

        $stmt->bindParam(1, $cod_empr, PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_centro, PDO::PARAM_STR);
        $stmt->bindParam(3, $fec_ini, PDO::PARAM_STR);
        $stmt->bindParam(4, $fec_fin, PDO::PARAM_STR);
        $stmt->bindParam(5, $proceso, PDO::PARAM_STR);
        $stmt->execute();
        return $stmt;
    }
    public function ListarManoObraProcesoReal($cod_empr,$cod_centro,$fecha_ini, $fecha_fin, $proceso){

        $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.PROMEDIO_MANO_OBRA_REAL @COD_EMPR = ?,@COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?, @PROCESO = ?');

        $stmt->bindParam(1, $cod_empr  ,PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_centro  ,PDO::PARAM_STR);
        $stmt->bindParam(3, $fecha_ini ,PDO::PARAM_STR);
        $stmt->bindParam(4, $fecha_fin ,PDO::PARAM_STR);
        $stmt->bindParam(5, $proceso ,PDO::PARAM_STR);
        $stmt->execute();
        return $stmt;
    }

    public function GenerarHojaTrabajoCosto($fecha_ini, $fecha_fin, $cod_empr, $cod_centro, $codProceso, $tipo)
    {
        $titulo = '';//'HOJA TRABAJO COSTOS - '. $codProceso .' - '. $this->ObtenerNombreEmpCen($cod_empr,$cod_centro) . ' ('.$fecha_ini.' al '.$fecha_fin.')';

        $fec_hora = $fecha_fin . ' 23:59:59';
        $anio = date("Y", strtotime($fecha_ini));
        $mes = date("m", strtotime($fecha_ini));
        $periodo = $anio . $mes;

        $mat_prima              =   $this->ListarMateriaPrima($cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$codProceso);
        $cos_vincu              =   $this->ListarCostosVinculados($cod_empr,$cod_centro,$fecha_ini, $fecha_fin ,$codProceso);
        $energia                =   $this->ListarEnergiaHC($cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$codProceso)->fetchAll(PDO::FETCH_ASSOC);
        //$man_obra               =   $this->ListarManoObraHC($cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$codProceso)->fetchAll(PDO::FETCH_ASSOC);

        //$man_obra               =   $this->ListarManoObraProcesoPromedio($cod_empr,$cod_centro,$periodo,$codProceso)->fetchAll(PDO::FETCH_ASSOC);
        $man_obra               =   $this->ListarManoObraProcesoReal($cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$codProceso)->fetchAll(PDO::FETCH_ASSOC);
        $prdc_mes               =   $this->ListarProduccionPTSUBHora($cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$codProceso);
        $depreciacion           =   $this->ListarDepreciacionProcesoPromedio($cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$codProceso)->fetchAll(PDO::FETCH_ASSOC);

        // Agrupar productos por categoría
        $g_producto = [];
        $g_productoCV = [];
        $g_venta = [];
        $g_ptsub = [];

        $g_energia_mes= [];
        $g_manobra_mes= [];
        $g_depreciacion_mes= [];

        $total_kg_producido_mes = 0;
        foreach ($prdc_mes as $item) {
           $total_kg_producido_mes += $item['CAN_KG'];
        }

        foreach ($mat_prima as $item) {
            $cod_pro = $item['COD_PRODUCTO'];
            $cod_cen = $item['COD_CENTRO'];
            $g_producto[$cod_pro][$cod_cen][] = $item;
        }

        foreach ($energia as $item) {
            $nro_mes = $item["NRO_MES"];
            if (!isset($g_energia_mes[$nro_mes])) {
                $g_energia_mes[$nro_mes] = 0;
            }
            $g_energia_mes[$nro_mes] += $item['PROPORCION'];
        }

        foreach ($man_obra as $item) {
            $nro_mes = $item["NRO_MES"];
            if (!isset($g_manobra_mes[$nro_mes])) { $g_manobra_mes[$nro_mes] = 0; }
            //$g_manobra_mes[$nro_mes] += $item['PROPORCION'];
            $g_manobra_mes[$nro_mes] += $item['IMPORTE'];
        }

        // Procesamos depreciacion
        foreach ($depreciacion as $item) {
            $nro_mes = $item["NRO_MES"];
            if (!isset($g_depreciacion_mes[$nro_mes])) { $g_depreciacion_mes[$nro_mes] = 0; }
            $g_depreciacion_mes[$nro_mes] += $item['CAN_TOTAL'];
        }

        foreach ($cos_vincu as $item) {
            $cod_pro = $item['COD_SERVICIO'];
            $cod_cen = $item['COD_CENTRO'];
            $g_productoCV[$cod_pro][$cod_cen][] = $item;
        }

        // Determinacion Costos Produccion X KG de 50 - Salidas de PT y SUB PT
        $data_PT = $this->ListarProduccionPTSUB($cod_empr, $cod_centro, $fecha_ini, $fecha_fin, $codProceso);

        $sumaPorMesOut = [];
        foreach ($data_PT as $item) {
            $cod_pro = $item['COD_PRODUCTO'];
            $cod_cen = $item['COD_CENTRO'];
            $g_ptsub[$cod_pro][$cod_cen][] = $item;

            // Guardamos la cantidad mensual por kilos
            $nro_mes = $item["NRO_MES"];
            if (!isset($sumaPorMesOut[$nro_mes])) {
                $sumaPorMesOut[$nro_mes] = 0;
            }
            $sumaPorMesOut[$nro_mes] += $item['CAN_KG'];
        }

        // guardamos el consumo de energia mensual
        $energia_mes = [];
        for ($i = 1; $i <= 12; $i++) {
            $energia_mes[$i] = ($g_energia_mes[$i] ?? 0) * ($sumaPorMesOut[$i] ?? 0);
        }
        // guardamos la mano de obra mensual
        $manobra_mes = [];

        for ($i = 1; $i <= 12; $i++){
            $factorManoObra =  ($g_manobra_mes[$i] ?? 0) / $total_kg_producido_mes;
            $total_manoobra_prod = $factorManoObra * ($sumaPorMesOut[$i] ?? 0);

            $manobra_mes[$i] =  $total_manoobra_prod;
           // $manobra_mes[$i] = ($g_manobra_mes[$i] ?? 0) * ($sumaPorMesOut[$i] ?? 0);
        }
        // guardamos la depreciacion mensual
        $depreciacion_mes = [];
        for ($i = 1; $i <= 12; $i++){
            $factorDepre =  ($g_depreciacion_mes[$i] ?? 0) / $total_kg_producido_mes;
            $total_depre = $factorDepre * ($sumaPorMesOut[$i] ?? 0);

            $depreciacion_mes[$i] =  $total_depre;
        }

        // Determinacion Precio de Venta X KG
        $data_Venta = $this->ListarVentasPTSUBPrdc($cod_empr, $cod_centro, $fecha_ini, $fecha_fin, $fec_hora, $codProceso);
        foreach ($data_Venta as $item) {
            $cod_pro = $item['COD_PRODUCTO'];
            $cod_cen = $item['COD_CENTRO'];
            $g_venta[$cod_pro][$cod_cen][] = $item;
        }

        if ($tipo == "HOC") {
            $titulo = 'DETERMINACIÓN COSTO PRODUCCIÓN - ' . $codProceso . ' - ' . $this->ObtenerNombreEmpCen($cod_empr, $cod_centro) . ' (' . $fecha_ini . ' al ' . $fecha_fin . ')';
        } else if ($tipo == "CXU") {
            $titulo = 'DETERMINACIÓN COSTO UNITARIO - ' . $codProceso . ' - ' . $this->ObtenerNombreEmpCen($cod_empr, $cod_centro) . ' (' . $fecha_ini . ' al ' . $fecha_fin . ')';
        }

        Excel::create($titulo, function($excel) use ($g_producto,$fecha_ini,$g_productoCV, $g_ptsub,$g_venta, $data_PT,$tipo, $cod_empr,$cod_centro,$codProceso,$energia_mes,$energia,$manobra_mes,$man_obra, $depreciacion_mes,$depreciacion)  {
            $stck_ini = 0;
            $fecha = new DateTime($fecha_ini);
            $mes = $fecha->format('m'); // Devuelve el mes en formato numérico (01-12)

            //Costo de Produccion - Resumen
            $sumaProductoMes = [];
            $sumaTotalPorMes = [];
            $sumaTotalPorProducto = [];

            foreach ($g_producto as $index => $item) {
                $can_producto = 0;
                $total_mes = 0;

                foreach ($item as $centros) {
                    foreach ($centros as $det) {

                        $nombre = $det['NOM_PRODUCTO'];
                        $precio_total = $det['CAN_PRECIO_TOTAL'];

                        $nro_mes = $det["NRO_MES"];
                        $total_mes += $precio_total;

                        if (!isset($sumaProductoMes[$nombre][$nro_mes])) {
                            $sumaProductoMes[$nombre][$nro_mes] = 0;
                        }
                        $sumaProductoMes[$nombre][$nro_mes] += $precio_total;

                        if (!isset($sumaTotalPorMes[$nro_mes])) {
                            $sumaTotalPorMes[$nro_mes] = 0;
                        }
                        $sumaTotalPorMes[$nro_mes] += $precio_total;

                        $index = array_search($nombre, array_column($sumaTotalPorProducto, 'producto'));
                        if ($index !== false) {
                            $sumaTotalPorProducto[$index]['total'] += $precio_total;
                        } else {
                            $sumaTotalPorProducto[] = ["producto" => $nombre, "total" => $precio_total];
                        }
                    }
                }
            }

            // Costo de Produccion - Costos Vinculados
            $sumaProductoMesCV = [];
            $sumaTotalPorMesCV = [];
            $sumaTotalPorProductoCV = [];

            foreach ($g_productoCV as $index => $item) {
                $sumaPorMes = [];
                $can_producto = 0;
                $total_mes = 0;

                foreach ($item as $centros) {
                    foreach ($centros as $det) {
                        $nombre = $det['TXT_NOMBRE_SERVICIO'];
                        $precio_total = $det['CAN_TOTAL_SERV'];

                        if (trim($nombre) != "") {
                            $nro_mes = $det["NRO_MES"];
                            $total_mes += $precio_total;

                            if (!isset($sumaProductoMesCV[$nombre][$nro_mes])) {
                                $sumaProductoMesCV[$nombre][$nro_mes] = 0;
                            }
                            $sumaProductoMesCV[$nombre][$nro_mes] += $precio_total;

                            if (!isset($sumaTotalPorMesCV[$nro_mes])) {
                                $sumaTotalPorMesCV[$nro_mes] = 0;
                            }
                            $sumaTotalPorMesCV[$nro_mes] += $precio_total;

                            $index = array_search($nombre, array_column($sumaTotalPorProductoCV, 'producto'));
                            if ($index !== false) {
                                $sumaTotalPorProductoCV[$index]['total'] += $precio_total;
                            } else {
                                $sumaTotalPorProductoCV[] = ["producto" => $nombre, "total" => $precio_total];
                            }
                        }
                    }
                }
            }

            // Agreamos la energia
            for ($i = 1; $i <= 12; $i++) {
                if (isset($sumaTotalPorMesCV[$i])) {
                    $nombre = "SERVICIO DE ELECTRICIDAD";
                    $monto = ($energia_mes[$i] ?? 0);

                    if ($monto <> 0) {
                        $sumaTotalPorMesCV[$i] += $monto;

                        if (!isset($sumaProductoMesCV[$nombre][$i])) {
                            $sumaProductoMesCV[$nombre][$i] = 0;
                        }
                        $sumaProductoMesCV[$nombre][$i] += $monto;

                        $sumaTotalPorProductoCV[] = ["producto" => $nombre, "total" => $monto];
                    }
                }
            }

            // Agreamos la depreciacion
             for ($i = 1; $i <= 12; $i++){
                if (isset($sumaTotalPorMesCV[$i])) {
                    $nombre = "DEPRECIACIÓN";
                    $monto = ($depreciacion_mes[$i] ?? 0);

                    if($monto <> 0){
                        $sumaTotalPorMesCV[$i] += $monto;

                        if (!isset($sumaProductoMesCV[$nombre][$i])) {
                            $sumaProductoMesCV[$nombre][$i] = 0;
                        }
                        $sumaProductoMesCV[$nombre][$i] += $monto;

                        $sumaTotalPorProductoCV[] = ["producto" => $nombre, "total" => $monto];
                    }
                }
            }

            // Agregamos la mano obra
            for ($i = 1; $i <= 12; $i++) {
                if (isset($sumaTotalPorMesCV[$i])) {
                    $nombre = "MANO DE OBRA";
                    $monto = ($manobra_mes[$i] ?? 0);

                    if ($monto <> 0) {
                        $sumaTotalPorMesCV[$i] += $monto;

                        // if (!isset($sumaProductoMesCV[$nombre][$i])) {
                        //     $sumaProductoMesCV[$nombre][$i] = 0;
                        // }
                        // $sumaProductoMesCV[$nombre][$i] += $monto;

                        // $sumaTotalPorProductoCV[] = ["producto" => $nombre, "total" => $monto];
                    }
                }
            }

            // Sumamos ambos arrays para obtener el total general por mes
            $sumaTotalPorMesGeneral = [];
            for ($i = 1; $i <= 12; $i++) {
                $cv = isset($sumaTotalPorMesCV[$i]) ? $sumaTotalPorMesCV[$i] : 0;
                $pt = isset($sumaTotalPorMes[$i]) ? $sumaTotalPorMes[$i] : 0;
                $sumaTotalPorMesGeneral[$i] = $cv + $pt;
            }
            $funcion = $this;

            if ($tipo == "HOC") {
                $this->AgregarHojaExcel($excel, "Materia Prima - Consumo Maquila", $g_producto);
                $this->AgregarHojaExcel($excel, "Costos Vinculados", $g_productoCV);
                $this->AgregarHojaExcelPlano($excel, "Energia", $energia);
                $this->AgregarHojaExcelPlano($excel, "Mano Obra", $man_obra);
                $this->AgregarHojaExcelPlano($excel, "Depreciacion", $depreciacion);

                $excel->sheet('Costo de Producción', function($sheet) use ($sumaProductoMes,$sumaTotalPorMes,$sumaTotalPorProducto, $sumaTotalPorMesGeneral,
                                                                       $sumaProductoMesCV,$sumaTotalPorMesCV,$sumaTotalPorProductoCV,$manobra_mes) {
                    $sheet->setWidth('A', 10);
                    $sheet->setWidth('B', 60);
                    $sheet->setWidth('C', 15);
                    $sheet->setWidth('D', 15);
                    $sheet->setWidth('E', 15);
                    $sheet->setWidth('F', 15);
                    $sheet->setWidth('G', 15);
                    $sheet->setWidth('H', 15);
                    $sheet->setWidth('I', 15);
                    $sheet->setWidth('J', 15);
                    $sheet->setWidth('K', 15);
                    $sheet->setWidth('L', 15);
                    $sheet->setWidth('M', 15);
                    $sheet->setWidth('N', 15);
                    $sheet->setWidth('O', 15);

                    $sheet->loadView('kardex/ajax/hojaCostoProduccion')->with('sumaProductoMes',$sumaProductoMes)
                                                                        ->with('sumaTotalPorMes',$sumaTotalPorMes)
                                                                        ->with('sumaTotalPorProducto',$sumaTotalPorProducto)
                                                                        ->with('sumaProductoMesCV',$sumaProductoMesCV)
                                                                        ->with('sumaTotalPorMesCV',$sumaTotalPorMesCV)
                                                                        ->with('sumaTotalPorProductoCV',$sumaTotalPorProductoCV)
                                                                        ->with('sumaTotalPorMesGeneral',$sumaTotalPorMesGeneral)
                                                                        ->with('manobra_mes',$manobra_mes);
                });

            } else {
                $this->AgregarHojaExcel($excel, "Detalle Ingreso Produccion", $g_ptsub);
                $this->AgregarHojaExcel($excel, "Detalle Ventas de Producciones", $g_venta);

                // Produccion y ventas en KG
                $excel->sheet('Determiación CU', function ($sheet) use ($g_ptsub, $mes, $stck_ini, $g_venta, $sumaTotalPorMesGeneral, $cod_empr, $cod_centro, $codProceso, $fecha_ini, $funcion) {
                    $sheet->setWidth('A', 10);
                    $sheet->setWidth('B', 60);
                    $sheet->setWidth('C', 15);
                    $sheet->setWidth('D', 15);
                    $sheet->setWidth('E', 15);
                    $sheet->setWidth('F', 15);
                    $sheet->setWidth('G', 15);
                    $sheet->setWidth('H', 15);
                    $sheet->setWidth('I', 15);
                    $sheet->setWidth('J', 15);
                    $sheet->setWidth('K', 15);
                    $sheet->setWidth('L', 15);
                    $sheet->setWidth('M', 15);
                    $sheet->setWidth('N', 15);
                    $sheet->setWidth('O', 20);
                    $sheet->loadView('kardex/ajax/hojaCostoPTSub')->with('lsData', $g_ptsub)
                        ->with('lsDataVenta', $g_venta)
                        ->with('lsDataProdMes', $sumaTotalPorMesGeneral)
                        ->with('funcion', $funcion)
                        ->with('mes', $mes)
                        ->with('empresa_id', $cod_empr)
                        ->with('centro_id', $cod_centro)
                        ->with('proceso', $codProceso)
                        ->with('anio', date("Y", strtotime($fecha_ini)));
                });
            }

        })->export('xls');
    }

    public function GenerarHojaTrabajoCostoArray($fecha_ini, $fecha_fin, $cod_empr, $cod_centro, $codProceso, $tipo)
    {
        $fec_hora = $fecha_fin . ' 23:59:59';
        $anio = date("Y", strtotime($fecha_ini));
        $mes = date("m", strtotime($fecha_ini));
        $periodo = $anio . $mes;

        $mat_prima = $this->ListarMateriaPrima($cod_empr, $cod_centro, $fecha_ini, $fecha_fin, $codProceso);
        $cos_vincu = $this->ListarCostosVinculados($cod_empr, $cod_centro, $fecha_ini, $fecha_fin, $codProceso);
        $energia = $this->ListarEnergiaHC($cod_empr, $cod_centro, $fecha_ini, $fecha_fin, $codProceso)->fetchAll(PDO::FETCH_ASSOC);
        //$man_obra = $this->ListarManoObraHC($cod_empr, $cod_centro, $fecha_ini, $fecha_fin, $codProceso)->fetchAll(PDO::FETCH_ASSOC);
        //$man_obra               =   $this->ListarManoObraProcesoPromedio($cod_empr,$cod_centro,$periodo,$codProceso)->fetchAll(PDO::FETCH_ASSOC);
        $man_obra               =   $this->ListarManoObraProcesoReal($cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$codProceso)->fetchAll(PDO::FETCH_ASSOC);
        $prdc_mes               =   $this->ListarProduccionPTSUBHora($cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$codProceso);
        $depreciacion           =   $this->ListarDepreciacionProcesoPromedio($cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$codProceso)->fetchAll(PDO::FETCH_ASSOC);

        // Agrupar productos por categoría
        $g_producto = [];
        $g_productoCV = [];
        $g_venta = [];
        $g_ptsub = [];

        $g_energia_mes = [];
        $g_manobra_mes = [];
        $g_depreciacion_mes= [];

        $total_kg_producido_mes = 0;
        foreach ($prdc_mes as $item) {
            $total_kg_producido_mes += $item['CAN_KG'];
        }

        foreach ($mat_prima as $item) {
            $cod_pro = $item['COD_PRODUCTO'];
            $cod_cen = $item['COD_CENTRO'];
            $g_producto[$cod_pro][$cod_cen][] = $item;
        }

        foreach ($energia as $item) {
            $nro_mes = $item["NRO_MES"];
            if (!isset($g_energia_mes[$nro_mes])) {
                $g_energia_mes[$nro_mes] = 0;
            }
            $g_energia_mes[$nro_mes] += $item['PROPORCION'];
        }

        foreach ($man_obra as $item) {
            $nro_mes = $item["NRO_MES"];
            if (!isset($g_manobra_mes[$nro_mes])) { $g_manobra_mes[$nro_mes] = 0; }
            //$g_manobra_mes[$nro_mes] += $item['PROPORCION'];
            $g_manobra_mes[$nro_mes] += $item['IMPORTE'];
        }

        // Procesamos depreciacion
        foreach ($depreciacion as $item) {
            $nro_mes = $item["NRO_MES"];
            if (!isset($g_depreciacion_mes[$nro_mes])) { $g_depreciacion_mes[$nro_mes] = 0; }
            $g_depreciacion_mes[$nro_mes] += $item['CAN_TOTAL'];
        }

        foreach ($cos_vincu as $item) {
            $cod_pro = $item['COD_SERVICIO'];
            $cod_cen = $item['COD_CENTRO'];
            $g_productoCV[$cod_pro][$cod_cen][] = $item;
        }

        // Determinacion Costos Produccion X KG de 50 - Salidas de PT y SUB PT
        $data_PT = $this->ListarProduccionPTSUB($cod_empr, $cod_centro, $fecha_ini, $fecha_fin, $codProceso);

        $sumaPorMesOut = [];
        foreach ($data_PT as $item) {
            $cod_pro = $item['COD_PRODUCTO'];
            $cod_cen = $item['COD_CENTRO'];
            $g_ptsub[$cod_pro][$cod_cen][] = $item;

            // Guardamos la cantidad mensual por kilos
            $nro_mes = $item["NRO_MES"];
            if (!isset($sumaPorMesOut[$nro_mes])) {
                $sumaPorMesOut[$nro_mes] = 0;
            }
            $sumaPorMesOut[$nro_mes] += $item['CAN_KG'];
        }

        // guardamos el consumo de energia mensual
        $energia_mes = [];
        for ($i = 1; $i <= 12; $i++) {
            $energia_mes[$i] = ($g_energia_mes[$i] ?? 0) * ($sumaPorMesOut[$i] ?? 0);
        }
        // guardamos la mano de obra mensual
        $manobra_mes = [];
        for ($i = 1; $i <= 12; $i++){
            $factorManoObra =  ($g_manobra_mes[$i] ?? 0) / $total_kg_producido_mes;
            $total_manoobra_prod = $factorManoObra * ($sumaPorMesOut[$i] ?? 0);

            $manobra_mes[$i] =  $total_manoobra_prod;
            // $manobra_mes[$i] = ($g_manobra_mes[$i] ?? 0) * ($sumaPorMesOut[$i] ?? 0);
        }
        // guardamos la depreciacion mensual
        $depreciacion_mes = [];
        for ($i = 1; $i <= 12; $i++){
            $factorDepre =  ($g_depreciacion_mes[$i] ?? 0) / $total_kg_producido_mes;
            $total_depre = $factorDepre * ($sumaPorMesOut[$i] ?? 0);

            $depreciacion_mes[$i] =  $total_depre;
        }

        // Determinacion Precio de Venta X KG
        $data_Venta = $this->ListarVentasPTSUBPrdc($cod_empr, $cod_centro, $fecha_ini, $fecha_fin, $fec_hora, $codProceso);
        foreach ($data_Venta as $item) {
            $cod_pro = $item['COD_PRODUCTO'];
            $cod_cen = $item['COD_CENTRO'];
            $g_venta[$cod_pro][$cod_cen][] = $item;
        }

        $stck_ini = 0;
        $fecha = new DateTime($fecha_ini);
        $mes = $fecha->format('m'); // Devuelve el mes en formato numérico (01-12)

        //Costo de Produccion - Resumen
        $sumaProductoMes = [];
        $sumaTotalPorMes = [];
        $sumaTotalPorProducto = [];

        foreach ($g_producto as $index => $item) {
            $can_producto = 0;
            $total_mes = 0;

            foreach ($item as $centros) {
                foreach ($centros as $det) {

                    $nombre = $det['NOM_PRODUCTO'];
                    $precio_total = $det['CAN_PRECIO_TOTAL'];

                    $nro_mes = $det["NRO_MES"];
                    $total_mes += $precio_total;

                    if (!isset($sumaProductoMes[$nombre][$nro_mes])) {
                        $sumaProductoMes[$nombre][$nro_mes] = 0;
                    }
                    $sumaProductoMes[$nombre][$nro_mes] += $precio_total;

                    if (!isset($sumaTotalPorMes[$nro_mes])) {
                        $sumaTotalPorMes[$nro_mes] = 0;
                    }
                    $sumaTotalPorMes[$nro_mes] += $precio_total;

                    $index = array_search($nombre, array_column($sumaTotalPorProducto, 'producto'));
                    if ($index !== false) {
                        $sumaTotalPorProducto[$index]['total'] += $precio_total;
                    } else {
                        $sumaTotalPorProducto[] = ["producto" => $nombre, "total" => $precio_total];
                    }
                }
            }
        }

        // Costo de Produccion - Costos Vinculados
        $sumaProductoMesCV = [];
        $sumaTotalPorMesCV = [];
        $sumaTotalPorProductoCV = [];

        foreach ($g_productoCV as $index => $item) {
            $sumaPorMes = [];
            $can_producto = 0;
            $total_mes = 0;

            foreach ($item as $centros) {
                foreach ($centros as $det) {
                    $nombre = $det['TXT_NOMBRE_SERVICIO'];
                    $precio_total = $det['CAN_TOTAL_SERV'];

                    if (trim($nombre) != "") {
                        $nro_mes = $det["NRO_MES"];
                        $total_mes += $precio_total;

                        if (!isset($sumaProductoMesCV[$nombre][$nro_mes])) {
                            $sumaProductoMesCV[$nombre][$nro_mes] = 0;
                        }
                        $sumaProductoMesCV[$nombre][$nro_mes] += $precio_total;

                        if (!isset($sumaTotalPorMesCV[$nro_mes])) {
                            $sumaTotalPorMesCV[$nro_mes] = 0;
                        }
                        $sumaTotalPorMesCV[$nro_mes] += $precio_total;

                        $index = array_search($nombre, array_column($sumaTotalPorProductoCV, 'producto'));
                        if ($index !== false) {
                            $sumaTotalPorProductoCV[$index]['total'] += $precio_total;
                        } else {
                            $sumaTotalPorProductoCV[] = ["producto" => $nombre, "total" => $precio_total];
                        }
                    }
                }
            }
        }

        // Agreamos la energia
        for ($i = 1; $i <= 12; $i++) {
            if (isset($sumaTotalPorMesCV[$i])) {
                $nombre = "SERVICIO DE ELECTRICIDAD";
                $monto = ($energia_mes[$i] ?? 0);

                if ($monto <> 0) {
                    $sumaTotalPorMesCV[$i] += $monto;

                    if (!isset($sumaProductoMesCV[$nombre][$i])) {
                        $sumaProductoMesCV[$nombre][$i] = 0;
                    }
                    $sumaProductoMesCV[$nombre][$i] += $monto;

                    $sumaTotalPorProductoCV[] = ["producto" => $nombre, "total" => $monto];
                }
            }
        }

        // Agreamos la depreciacion
        for ($i = 1; $i <= 12; $i++){
            if (isset($sumaTotalPorMesCV[$i])) {
                $nombre = "DEPRECIACIÓN";
                $monto = ($depreciacion_mes[$i] ?? 0);

                if($monto <> 0){
                    $sumaTotalPorMesCV[$i] += $monto;

                    if (!isset($sumaProductoMesCV[$nombre][$i])) {
                        $sumaProductoMesCV[$nombre][$i] = 0;
                    }
                    $sumaProductoMesCV[$nombre][$i] += $monto;

                    $sumaTotalPorProductoCV[] = ["producto" => $nombre, "total" => $monto];
                }
            }
        }

        // Agregamos la mano obra
        for ($i = 1; $i <= 12; $i++) {
            if (isset($sumaTotalPorMesCV[$i])) {
                $nombre = "MANO DE OBRA";
                $monto = ($manobra_mes[$i] ?? 0);

                if ($monto <> 0) {
                    $sumaTotalPorMesCV[$i] += $monto;

//                    if (!isset($sumaProductoMesCV[$nombre][$i])) {
//                        $sumaProductoMesCV[$nombre][$i] = 0;
//                    }
//                    $sumaProductoMesCV[$nombre][$i] += $monto;
//
//                    $sumaTotalPorProductoCV[] = ["producto" => $nombre, "total" => $monto];
                }
            }
        }

        // Sumamos ambos arrays para obtener el total general por mes
        $sumaTotalPorMesGeneral = [];
        for ($i = 1; $i <= 12; $i++) {
            $cv = isset($sumaTotalPorMesCV[$i]) ? $sumaTotalPorMesCV[$i] : 0;
            $pt = isset($sumaTotalPorMes[$i]) ? $sumaTotalPorMes[$i] : 0;
            $sumaTotalPorMesGeneral[$i] = $cv + $pt;
        }
        $funcion = $this;

        $array_devuelve = array();

        array_push($array_devuelve, $g_producto);
        array_push($array_devuelve, $g_productoCV);
        array_push($array_devuelve, $energia);
        array_push($array_devuelve, $man_obra);

        $data = [
            'sumaProductoMes'        => $sumaProductoMes,
            'sumaTotalPorMes'        => $sumaTotalPorMes,
            'sumaTotalPorProducto'   => $sumaTotalPorProducto,
            'sumaProductoMesCV'      => $sumaProductoMesCV,
            'sumaTotalPorMesCV'      => $sumaTotalPorMesCV,
            'sumaTotalPorProductoCV' => $sumaTotalPorProductoCV,
            'sumaTotalPorMesGeneral' => $sumaTotalPorMesGeneral,
            'manobra_mes' => $manobra_mes,
        ];

        array_push($array_devuelve, $data);

        return $array_devuelve;

    }

    public function ListarMateriaPrima($cod_empr, $cod_centro, $fec_ini, $fec_fin, $proceso)
    {

        $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.HT_MATERIA_PRIMA_KX @COD_EMPR = ?,@COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?, @PROCESO = ?');

        $stmt->bindParam(1, $cod_empr, PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_centro, PDO::PARAM_STR);
        $stmt->bindParam(3, $fec_ini, PDO::PARAM_STR);
        $stmt->bindParam(4, $fec_fin, PDO::PARAM_STR);
        $stmt->bindParam(5, $proceso, PDO::PARAM_STR);
        $stmt->execute();
        return $stmt;
    }

    public function ListarCostosVinculados($cod_empr, $cod_centro, $fec_ini, $fec_fin, $proceso)
    {

        $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.HT_COSTOS_VINCULADOS_KX @COD_EMPR = ?,@COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?, @PROCESO = ?');

        $stmt->bindParam(1, $cod_empr, PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_centro, PDO::PARAM_STR);
        $stmt->bindParam(3, $fec_ini, PDO::PARAM_STR);
        $stmt->bindParam(4, $fec_fin, PDO::PARAM_STR);
        $stmt->bindParam(5, $proceso, PDO::PARAM_STR);
        $stmt->execute();
        return $stmt;
    }

    public function ListarManoObraProceso($cod_empr, $cod_centro, $fec_ini, $fec_fin, $proceso)
    {

        $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC RPS.FN_MANO_OBRA_PROCESO @COD_EMPR = ?,@COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?, @PROCESO = ?');

        $stmt->bindParam(1, $cod_empr, PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_centro, PDO::PARAM_STR);
        $stmt->bindParam(3, $fec_ini, PDO::PARAM_STR);
        $stmt->bindParam(4, $fec_fin, PDO::PARAM_STR);
        $stmt->bindParam(5, $proceso, PDO::PARAM_STR);
        $stmt->execute();
        return $stmt;
    }

    public function ListarProduccionPTSUB($cod_empr, $cod_centro, $fec_ini, $fec_fin, $codProceso)
    {

        $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.PRODUCCION_PT_SUB_KX @COD_EMPR = ?,@COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?, @PROCESO = ?');

        $stmt->bindParam(1, $cod_empr, PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_centro, PDO::PARAM_STR);
        $stmt->bindParam(3, $fec_ini, PDO::PARAM_STR);
        $stmt->bindParam(4, $fec_fin, PDO::PARAM_STR);
        $stmt->bindParam(5, $codProceso, PDO::PARAM_STR);
        $stmt->execute();
        return $stmt;
    }

    public function ListarVentasPTSUBPrdc($cod_empr, $cod_centro, $fec_ini, $fec_fin, $fec_hora, $codProceso)
    {

        $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.VENTAS_PT_SUB_PRDC_KX @COD_EMPR = ?,@COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?, @FEC_HORA=?, @PROCESO = ?');

        $stmt->bindParam(1, $cod_empr, PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_centro, PDO::PARAM_STR);
        $stmt->bindParam(3, $fec_ini, PDO::PARAM_STR);
        $stmt->bindParam(4, $fec_fin, PDO::PARAM_STR);
        $stmt->bindParam(5, $fec_hora, PDO::PARAM_STR);
        $stmt->bindParam(6, $codProceso, PDO::PARAM_STR);
        $stmt->execute();
        return $stmt;
    }

    public function AgregarHojaExcel($excel, $titulo, $datos)
    {
        $excel->sheet($titulo, function ($sheet) use ($datos) {
            // Aplanar para exportar
            $flatten = [];
            foreach ($datos as $centros) {
                foreach ($centros as $items) {
                    foreach ($items as $fila) {
                        $flatten[] = $fila;
                    }
                }
            }
            // Encabezados
            if (!empty($flatten)) {
                $encabezados = array_keys(array_filter($flatten[0], 'is_string', ARRAY_FILTER_USE_KEY));
                $sheet->row(1, $encabezados);

                // Poner encabezados en negrita y centrados
                $ultimaColumna = \PHPExcel_Cell::stringFromColumnIndex(count($encabezados) - 1);
                $sheet->cells("A1:{$ultimaColumna}1", function ($cells) {
                    $cells->setFont(['bold' => true]);
                    $cells->setAlignment('center');
                });

                // Datos
                $fila = 2;
                foreach ($flatten as $registro) {
                    $sheet->row($fila, array_values(array_filter($registro, 'is_string', ARRAY_FILTER_USE_KEY)));
                    $fila++;
                }
            }
        });
    }

    public function AgregarHojaExcelPlano($excel, $titulo, $datos){
        $excel->sheet($titulo, function($sheet) use ($datos) {
             // Aplanar para exportar
            $flatten = [];
            foreach ($datos as $fila) {
                $flatten[] = $fila;
            }

            // Encabezados
            if (!empty($flatten)) {
                $encabezados = array_keys(array_filter($flatten[0], 'is_string', ARRAY_FILTER_USE_KEY));
                $sheet->row(1, $encabezados);

                // Poner encabezados en negrita y centrados
                $ultimaColumna = \PHPExcel_Cell::stringFromColumnIndex(count($encabezados) - 1);
                $sheet->cells("A1:{$ultimaColumna}1", function ($cells) {
                    $cells->setFont(['bold' => true]);
                    $cells->setAlignment('center');
                });

                // Datos
                $fila = 2;
                foreach ($flatten as $registro) {
                    $sheet->row($fila, array_values(array_filter($registro, 'is_string', ARRAY_FILTER_USE_KEY)));
                    $fila++;
                }
            }
        });
    }


}
