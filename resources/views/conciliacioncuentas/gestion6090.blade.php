@extends('template_lateral')
@section('style')
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datatables/css/dataTables.bootstrap.min.css') }}"/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datatables/css/buttons.dataTables.min.css') }}"/>
    <style>
        .compact-table th, .compact-table td {
            padding: 4px 8px !important;
            font-size: 11px !important;
            vertical-align: middle !important;
        }
        .row-group-header {
            background-color: #f5f5f5;
            font-weight: bold;
            font-size: 12px !important;
        }
        .row-detail {
            background-color: #ffffff;
        }
        .text-right {
            text-align: right;
        }
        .text-bold {
            font-weight: bold;
        }
        .collapse-icon {
            cursor: pointer;
            margin-right: 5px;
        }
    </style>
@stop

@section('section')
    <div class="be-content">
        <div class="main-content container-fluid">
            <div class="row">
                <div class="col-sm-12">
                    <div class="panel panel-default panel-border-color panel-border-color-primary">
                        <div class="panel-heading panel-heading-divider" style="padding-bottom: 5px;">
                            Conciliación 60-90
                            <span class="panel-subtitle">Agrupado por Cuenta 6 y Cuenta 9</span>
                        </div>
                        
                        <div class="panel-body">
                            <div class="pull-right" style="margin-bottom: 10px;">
                                <button class="btn btn-success" onclick="exportarExcel('tabla-6090', 'Conciliacion_6090.xls')">
                                    <i class="fa fa-file-excel-o"></i> Descargar Excel
                                </button>
                            </div>
                            
                            <div class="table-responsive">
                                <table class="table table-bordered compact-table" id="tabla-6090">
                                    <thead>
                                        <tr>
                                            <th style="background-color: #e3f2fd; color:#0d47a1;">Etiquetas de fila</th>
                                            <th style="background-color: #e3f2fd; color:#0d47a1;" class="text-right">Suma de TOTAL_CTA6</th>
                                            <th style="background-color: #e3f2fd; color:#0d47a1;" class="text-right">Suma de TOTAL_CTA9</th>
                                            <th style="background-color: #ffebee; color:#b71c1c;" class="text-right">Diferencia</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @php 
                                            $gran_total_6 = 0;
                                            $gran_total_9 = 0;
                                        @endphp
                                        @foreach($reporte_agrupado as $cta6 => $data)
                                            @php 
                                                $gran_total_6 += $data['total_cta6'];
                                                $gran_total_9 += $data['total_cta9'];
                                                $dif_group = round($data['total_cta6'] - $data['total_cta9'], 2);
                                            @endphp
                                            <tr class="row-group-header">
                                                <td>
                                                    <i class="fa fa-minus-square collapse-icon" onclick="toggleRows('group-{{$cta6}}', this)"></i>
                                                    {{$cta6}}
                                                </td>
                                                <td class="text-right" style="cursor: pointer;" title="Doble clic para descargar detalle" 
                                                    ondblclick="window.location='{{ url('/descargar-excel-detalle-6090') }}/{{$cta6}}'">
                                                    {{ number_format($data['total_cta6'], 2) }}
                                                </td>
                                                <td class="text-right">{{ number_format($data['total_cta9'], 2) }}</td>
                                                <td class="text-right" style="{{ $dif_group != 0 ? 'color: red;' : 'color: green;' }}">
                                                    {{ number_format($dif_group, 2) }}
                                                </td>
                                            </tr>
                                            @foreach($data['detalles'] as $cta9 => $detalle)
                                                @php 
                                                    $dif_item = round($detalle['total_cta6'] - $detalle['total_cta9'], 2);
                                                @endphp
                                                <tr class="row-detail group-{{$cta6}}">
                                                    <td style="padding-left: 30px !important;">{{$cta9}}</td>
                                                    <td class="text-right" style="cursor: pointer;" title="Doble clic para descargar detalle"
                                                        ondblclick="window.location='{{ url('/descargar-excel-detalle-6090') }}/{{$cta6}}/{{$cta9}}'">
                                                        {{ number_format($detalle['total_cta6'], 2) }}
                                                    </td>
                                                    <td class="text-right">{{ number_format($detalle['total_cta9'], 2) }}</td>
                                                    <td class="text-right" style="{{ $dif_item != 0 ? 'color: red;' : 'color: green;' }}">
                                                        {{ number_format($dif_item, 2) }}
                                                    </td>
                                                </tr>
                                            @endforeach
                                        @endforeach
                                    </tbody>
                                    <tfoot>
                                        <tr class="row-group-header" style="background-color: #eeeeee;">
                                            <td class="text-bold">Total General</td>
                                            <td class="text-right text-bold">{{ number_format($gran_total_6, 2) }}</td>
                                            <td class="text-right text-bold">{{ number_format($gran_total_9, 2) }}</td>
                                            <td class="text-right text-bold" style="{{ round($gran_total_6 - $gran_total_9, 2) != 0 ? 'color: red;' : 'color: green;' }}">
                                                {{ number_format($gran_total_6 - $gran_total_9, 2) }}
                                            </td>
                                        </tr>
                                    </tfoot>
                                </table>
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

        function toggleRows(className, icon) {
            var rows = document.getElementsByClassName(className);
            for (var i = 0; i < rows.length; i++) {
                if (rows[i].style.display === 'none') {
                    rows[i].style.display = '';
                    icon.className = 'fa fa-minus-square collapse-icon';
                } else {
                    rows[i].style.display = 'none';
                    icon.className = 'fa fa-plus-square collapse-icon';
                }
            }
        }

        function exportarExcel(tableID, filename = '') {
            var dataType = 'application/vnd.ms-excel;charset=utf-8';
            var tableSelect = document.getElementById(tableID);
            var tableHTML = tableSelect.outerHTML.replace(/ /g, '%20');
            
            filename = filename ? filename : 'excel_data.xls';
            var downloadLink = document.createElement("a");
            document.body.appendChild(downloadLink);
            
            if (navigator.msSaveOrOpenBlob) {
                var blob = new Blob(['\ufeff', tableHTML], { type: dataType });
                navigator.msSaveOrOpenBlob(blob, filename);
            } else {
                downloadLink.href = 'data:' + dataType + ', ' + encodeURIComponent(tableHTML);
                downloadLink.download = filename;
                downloadLink.click();
            }
            document.body.removeChild(downloadLink);
        }
    </script>
@stop
