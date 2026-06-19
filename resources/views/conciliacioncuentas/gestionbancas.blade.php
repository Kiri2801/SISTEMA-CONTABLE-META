@extends('template_lateral')
@section('style')
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datatables/css/dataTables.bootstrap.min.css') }}"/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datatables/css/buttons.dataTables.min.css') }}"/>
@stop

@section('section')
    <div class="be-content">
        <div class="main-content container-fluid">
            <div class="row">
                <div class="col-sm-12">
                    <div class="panel panel-default panel-border-color panel-border-color-primary">
                        <div class="panel-heading panel-heading-divider" style="padding-bottom: 5px;">
                            Consultar Conciliación Bancaria (OSIRIS vs SIC)
                            <span class="panel-subtitle">Conciliación de bancos.</span>
                        </div>
                        
                        <style>
                            .compact-table th, .compact-table td {
                                padding: 4px 6px !important;
                                font-size: 10px !important;
                                vertical-align: middle !important;
                                white-space: nowrap; 
                            }
                            .compact-table th {
                                font-size: 10px !important;
                            }
                            .modal-beautiful .modal-header {
                                background-color: #f5f5f5;
                                border-bottom: 2px solid #0d47a1;
                                border-radius: 6px 6px 0 0;
                            }
                            .modal-beautiful .modal-title {
                                font-weight: bold;
                                color: #0d47a1;
                                font-size: 16px;
                            }
                            .modal-beautiful .modal-footer {
                                background-color: #fcfcfc;
                                border-top: 1px solid #e0e0e0;
                            }
                        </style>

                        <div class="panel-body">
                            <div class='listajax'>
                                <div class="tab-container">
                                    <ul class="nav nav-tabs">
                                        <li class="active"><a href="#reporte-unificado" data-toggle="tab">Reporte Unificado (OSIRIS vs SIC)</a></li>
                                    </ul>
                                    <div class="tab-content" style="padding: 20px 0;">
                                        <!-- TAB 1: REPORTE UNIFICADO -->
                                        <div id="reporte-unificado" class="tab-pane active cont">
                                            @php
                                                $count_todos = count($reporte_conciliado);
                                                $count_solo_sic = 0;
                                                $count_solo_osiris = 0;
                                                $count_coincide = 0;
                                                $count_desconocido = 0;
                                                
                                                foreach($reporte_conciliado as $i) {
                                                    if($i->ESTADO_CONCILIACION == 'SOLO_SIC') $count_solo_sic++;
                                                    elseif($i->ESTADO_CONCILIACION == 'SOLO_OSIRIS') $count_solo_osiris++;
                                                    elseif($i->ESTADO_CONCILIACION == 'COINCIDE') $count_coincide++;
                                                    else $count_desconocido++;
                                                }
                                            @endphp
                                            <div style="margin-bottom: 15px; padding-bottom: 20px;">
                                                <div class="pull-right">
                                                    <button class="btn btn-success" onclick="exportarExcel('main-conciliacion-table', 'Conciliacion_Bancos.xls')"><i class="fa fa-file-excel-o"></i> Descargar Excel</button>
                                                </div>
                                                <b>Leyenda del Reporte de Conciliación (Haz clic para filtrar): </b><br><br>
                                                <span class="badge filter-btn" onclick="filtrarTabla('ESTADO_CONCILIACION', 'TODOS')" style="background-color: #6c757d; color: #fff; margin-right: 10px; border: 1px solid #ccc; cursor: pointer; padding: 8px;">Mostrar Todos ({{$count_todos}})</span>
                                                <span class="badge filter-btn" onclick="filtrarTabla('ESTADO_CONCILIACION', 'SOLO_SIC')" style="background-color: #ffe0b2; color: #333; margin-right: 10px; border: 1px solid #ccc; cursor: pointer; padding: 8px;">Solo en SIC [Falta Osiris] ({{$count_solo_sic}})</span>
                                                <span class="badge filter-btn" onclick="filtrarTabla('ESTADO_CONCILIACION', 'SOLO_OSIRIS')" style="background-color: #fff9c4; color: #333; margin-right: 10px; border: 1px solid #ccc; cursor: pointer; padding: 8px;">Solo en OSIRIS [Falta en SIC] ({{$count_solo_osiris}})</span>
                                                <span class="badge filter-btn" onclick="filtrarTabla('ESTADO_CONCILIACION', 'COINCIDE')" style="background-color: #fff; color: #333; border: 1px solid #ccc; cursor: pointer; padding: 8px;">Coinciden ({{$count_coincide}})</span>
                                                @if($count_desconocido > 0)
                                                    <span class="badge filter-btn" onclick="filtrarTabla('ESTADO_CONCILIACION', 'DESCONOCIDO')" style="background-color: #e2e3e5; color: #333; border: 1px solid #ccc; cursor: pointer; padding: 8px;">Desconocido ({{$count_desconocido}})</span>
                                                @endif
                                            </div>
                                            <div class='clearfix'></div>
                                            
                                            <div class='table-responsive'>
                                            <table class="table table-bordered table-striped table-hover table-fw-widget compact-table" id="main-conciliacion-table">
                                                <thead>
                                                    <tr>
                                                        <th colspan="{{ count($cols_sic) }}" class="text-center" style="background-color: #e3f2fd; color:#0d47a1;">DATA SIC (V_ASIENTO_SIC)</th>
                                                        <th colspan="{{ count($cols_osiris) }}" class="text-center" style="background-color: #e8f5e9; color:#1b5e20;">DATA OSIRIS (V_OSIRIS_BANCO)</th>
                                                        <th colspan="2" class="text-center" style="background-color: #fce4ec; color:#880e4f;">RESULTADO CONCILIACION</th>
                                                    </tr>
                                                    <tr>
                                                        <!-- SIC -->
                                                        @foreach($cols_sic as $col)
                                                            <th style="background-color: #e3f2fd; color:#0d47a1;">{{ $col }}</th>
                                                        @endforeach
                                                        <!-- OSIRIS -->
                                                        @foreach($cols_osiris as $col)
                                                            <th style="background-color: #e8f5e9; color:#1b5e20;">{{ $col }}</th>
                                                        @endforeach
                                                        <!-- ESTADO -->
                                                        <th style="background-color: #fce4ec; color:#880e4f;">ESTADO RUC</th>
                                                        <th style="background-color: #ffebee; color:#b71c1c;">DIF OBTENIDA</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach($reporte_conciliado as $item)
                                                        @php
                                                            $bgColor = '';
                                                            if($item->ESTADO_CONCILIACION == 'SOLO_SIC') $bgColor = 'background-color: #ffe0b2;'; 
                                                            if($item->ESTADO_CONCILIACION == 'SOLO_OSIRIS') $bgColor = 'background-color: #fff9c4;'; 
                                                            if($item->ESTADO_CONCILIACION == 'DESCONOCIDO') $bgColor = 'background-color: #e2e3e5;'; 
                                                            
                                                            // Comprobación de descuadres
                                                            $mismatch = false;
                                                            $tipo_doc = '';
                                                            if (isset($item->SIC_TXT_CATEGORIA_TIPO_DOCUMENTO)) {
                                                                $tipo_doc = strtoupper(trim($item->SIC_TXT_CATEGORIA_TIPO_DOCUMENTO));
                                                                $monto_sic = isset($item->SIC_DEBE) ? (float)$item->SIC_DEBE : 0;
                                                                
                                                                if (strpos($tipo_doc, 'INGRESO') !== false) {
                                                                    $monto_osiris = isset($item->OSIRIS_CAN_INGRESO) ? (float)$item->OSIRIS_CAN_INGRESO : 0;
                                                                    if (round($monto_sic, 2) != round($monto_osiris, 2)) $mismatch = true;
                                                                } elseif (strpos($tipo_doc, 'EGRESO') !== false) {
                                                                    $monto_osiris = isset($item->OSIRIS_CAN_EGRESO) ? (float)$item->OSIRIS_CAN_EGRESO : 0;
                                                                    if (round($monto_sic, 2) != round($monto_osiris, 2)) $mismatch = true;
                                                                }
                                                                $diferencia = round($monto_sic - $monto_osiris, 2);
                                                            } else {
                                                                $diferencia = 0;
                                                            }
                                                        @endphp
                                                        <tr style="{{$bgColor}}" class="conciliacion-row" data-estado="{{$item->ESTADO_CONCILIACION}}">
                                                            <!-- SIC (Sistema) -->
                                                            @foreach($cols_sic as $col)
                                                                @php 
                                                                    $prop = "SIC_" . $col; 
                                                                    $color = '';
                                                                    if ($mismatch && $prop == 'SIC_DEBE') {
                                                                        $color = 'color: #FF0000; font-weight: bold; font-style: italic;';
                                                                    }
                                                                @endphp
                                                                <td style="{{$color}}">{{ $item->$prop }}</td>
                                                            @endforeach
                                                            
                                                            <!-- OSIRIS -->
                                                            @foreach($cols_osiris as $col)
                                                                @php 
                                                                    $prop = "OSIRIS_" . $col; 
                                                                    $color = '';
                                                                    if ($mismatch && strpos($tipo_doc, 'INGRESO') !== false && $prop == 'OSIRIS_CAN_INGRESO') {
                                                                        $color = 'color: #FF0000; font-weight: bold; font-style: italic;';
                                                                    }
                                                                    if ($mismatch && strpos($tipo_doc, 'EGRESO') !== false && $prop == 'OSIRIS_CAN_EGRESO') {
                                                                        $color = 'color: #FF0000; font-weight: bold; font-style: italic;';
                                                                    }
                                                                @endphp
                                                                <td style="{{$color}}">{{ $item->$prop }}</td>
                                                            @endforeach
                                                            
                                                            <!-- ESTADO -->
                                                            <td style="font-weight:bold;">{{ $item->ESTADO_CONCILIACION }}</td>
                                                            
                                                            <!-- DIFERENCIA MATEMATICA EXPLICITA -->
                                                            <td style="font-weight:bold; {{$diferencia != 0 ? 'color: #FF0000;' : 'color: #008000;'}}">{{ $diferencia }}</td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@stop

@section('script')
    <script type="text/javascript">
        $(document).ready(function () {
            App.init();
        });

        function filtrarTabla(tipo, valor) {
            var filas = document.querySelectorAll('.conciliacion-row');
            
            filas.forEach(function(fila) {
                if (valor === 'TODOS') {
                    fila.style.display = ''; // Mostrar todo
                    return;
                }

                if (tipo === 'ESTADO_CONCILIACION') {
                    if (fila.getAttribute('data-estado') === valor) {
                        fila.style.display = '';
                    } else {
                        fila.style.display = 'none';
                    }
                }
            });
        }

        // Exportar a Excel (Tabla HTML nativa a .xls)
        function exportarExcel(tableID, filename = '') {
            var downloadLink;
            var dataType = 'application/vnd.ms-excel;charset=utf-8';
            var tableSelect = document.getElementById(tableID);
            
            // Clonamos la tabla para no modificar el DOM original
            var clone = tableSelect.cloneNode(true);
            
            // Eliminamos las filas que están ocultas actualmente por nuestro filtro
            var rows = clone.querySelectorAll('.conciliacion-row');
            rows.forEach(function(r) {
                if (r.style.display === 'none') {
                    r.parentNode.removeChild(r);
                }
            });

            var tableHTML = clone.outerHTML.replace(/ /g, '%20');
            var HTMLTemplate = '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40"><head><meta charset="utf-8"><!--[if gte mso 9]><xml><x:ExcelWorkbook><x:ExcelWorksheets><x:ExcelWorksheet><x:Name>Conciliacion</x:Name><x:WorksheetOptions><x:DisplayGridlines/></x:WorksheetOptions></x:ExcelWorksheet></x:ExcelWorksheets></x:ExcelWorkbook></xml><![endif]--></head><body>' + clone.outerHTML + '</body></html>';
            var uri = 'data:' + dataType + ',' + encodeURIComponent(HTMLTemplate);
            
            downloadLink = document.createElement("a");
            document.body.appendChild(downloadLink);
            
            if (navigator.msSaveOrOpenBlob) {
                var blob = new Blob(['\ufeff', HTMLTemplate], {
                    type: dataType
                });
                navigator.msSaveOrOpenBlob(blob, filename);
            } else {
                downloadLink.href = uri;
                downloadLink.download = filename;
                downloadLink.click();
            }
            document.body.removeChild(downloadLink);
        }
    </script>
@stop
