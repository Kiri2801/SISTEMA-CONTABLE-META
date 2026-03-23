@extends('template_lateral')
@section('style')
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datatables/css/dataTables.bootstrap.min.css') }} "/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datatables/css/responsive.dataTables.min.css') }} "/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/bootstrap-slider/css/bootstrap-slider.css') }} "/>
@stop
@section('section')

    <div class="be-content contenido conciliacioncuenta">
        <div class="main-content container-fluid">
            <div class="row">
                <div class="col-sm-12">
                    <div class="panel panel-default panel-border-color panel-border-color-primary">
                        <div class="panel-heading panel-heading-divider" style="padding-bottom: 5px;">
                            Consultar Conciliación Gvy
                            <span class="panel-subtitle">Elige las opciones y genera la conciliación.</span>
                        </div>
                        
                        <style>
                            .compact-table th, .compact-table td {
                                padding: 4px 6px !important;
                                font-size: 10px !important;
                                vertical-align: middle !important;
                                white-space: nowrap; /* Evitar saltos de linea en celdas normales */
                            }
                            .compact-table td.glosa-cell {
                                white-space: normal; /* Permitir salto en la glosa porque es larga */
                                min-width: 150px;
                            }
                            .compact-table th {
                                font-size: 10px !important;
                            }
                            .modal-beautiful .modal-header {
                                background-color: #f5f5f5;
                                border-bottom: 2px solid #0d47a1;
                            }
                            .modal-beautiful .modal-title {
                                font-weight: bold;
                                color: #0d47a1;
                                font-size: 16px;
                            }
                        </style>

                        <div class="panel-body">
                            <form method="POST" action="{{ url('/gestion-de-conciliar-cuentas/'.$idopcion) }}" style="border-radius: 0px;" class="form-horizontal group-border-dashed" enctype="multipart/form-data">
                                {{ csrf_field() }}                       
                            </form>
                            <form method="post" enctype="multipart/form-data"
                                  action="{{ url('/gestion-de-conciliar-cuentas/Gvy/import') }}">
                                {{ csrf_field() }}
                                <div class="form-group row filtrotabla">
                                    <div class="col-xs-12 col-sm-12 col-md-6 col-lg-6">
                                        <input required type="file" class="form-control control input-sm"
                                               name="select_file" id="formFile">
                                    </div>
                                    <div class="col-xs-12 col-sm-12 col-md-3 col-lg-3">
                                        <button type="submit" id="upload" name="upload"
                                               class="btn btn-primary btn-lg btn-block">SUBIR ARCHIVO</button>
                                    </div>
                                </div>
                            </form>
                            <br/>
                            @if(session('success'))
                                <div class="alert alert-success" role="alert">
                                    {{ session('success') }}
                                </div>
                            @endif
                            @if(session('error'))
                                <div class="alert alert-danger" role="alert">
                                    {{ session('error') }}
                                </div>
                            @endif

                            <div class='listajax'>
                                <div class="tab-container">
                                    <ul class="nav nav-tabs">
                                        <li class="active"><a href="#reporte-unificado" data-toggle="tab">Reporte Unificado (SIC vs SIEMPRESOFT)</a></li>
                                        <li><a href="#cargados" data-toggle="tab">Datos Cargados (Excel)</a></li>
                                    </ul>
                                    <div class="tab-content" style="padding: 20px 0;">
                                        <!-- TAB 1: REPORTE UNIFICADO -->
                                        <div id="reporte-unificado" class="tab-pane active cont">
                                            @php
                                                $count_todos = count($reporte_conciliado);
                                                $count_solo_sic = 0;
                                                $count_solo_siempresoft = 0;
                                                $count_coincide = 0;
                                                $count_desconocido = 0;
                                                
                                                foreach($reporte_conciliado as $i) {
                                                    if($i->ESTADO == 'SOLO_SIC') $count_solo_sic++;
                                                    elseif($i->ESTADO == 'SOLO_SIEMPRESOFT') $count_solo_siempresoft++;
                                                    elseif($i->ESTADO == 'COINCIDE') $count_coincide++;
                                                    else $count_desconocido++;
                                                }
                                            @endphp
                                            <div style="margin-bottom: 15px; padding-bottom: 20px;">
                                                <div class="pull-right">
                                                    <button class="btn btn-success" onclick="exportarExcel('main-conciliacion-table', 'Reporte_Conciliacion_SIC_SIEMPRESOFT.xls')"><i class="fa fa-file-excel-o"></i> Descargar Excel</button>
                                                </div>
                                                <b>Leyenda del Reporte de Conciliación (Haz clic para filtrar): </b><br><br>
                                                <span class="badge filter-btn" onclick="filtrarTabla('ESTADO', 'TODOS')" style="background-color: #6c757d; color: #fff; margin-right: 10px; border: 1px solid #ccc; cursor: pointer; padding: 8px;">Mostrar Todos ({{$count_todos}})</span>
                                                <span class="badge filter-btn" onclick="filtrarTabla('ESTADO', 'SOLO_SIC')" style="background-color: #ffe0b2; color: #333; margin-right: 10px; border: 1px solid #ccc; cursor: pointer; padding: 8px;">Solo en SIC [Falta en Excel] ({{$count_solo_sic}})</span>
                                                <span class="badge filter-btn" onclick="filtrarTabla('ESTADO', 'SOLO_SIEMPRESOFT')" style="background-color: #fff9c4; color: #333; margin-right: 10px; border: 1px solid #ccc; cursor: pointer; padding: 8px;">Solo en SiempreSoft [Falta en SIC] ({{$count_solo_siempresoft}})</span>
                                                <span class="badge filter-btn" onclick="filtrarTabla('ESTADO', 'COINCIDE')" style="background-color: #fff; color: #333; border: 1px solid #ccc; cursor: pointer; padding: 8px;">Coinciden ({{$count_coincide}})</span>
                                                @if($count_desconocido > 0)
                                                    <span class="badge filter-btn" onclick="filtrarTabla('ESTADO', 'DESCONOCIDO')" style="background-color: #e2e3e5; color: #333; border: 1px solid #ccc; cursor: pointer; padding: 8px;">Desconocido ({{$count_desconocido}})</span>
                                                @endif
                                            </div>
                                            <div class='clearfix'></div>
                                            
                                            <style>
                                                .compact-table th, .compact-table td {
                                                    padding: 4px 6px !important;
                                                    font-size: 10px !important;
                                                    vertical-align: middle !important;
                                                    white-space: nowrap; /* Evitar saltos de linea en celdas normales para reducir altura */
                                                }
                                                .compact-table td.glosa-cell {
                                                    white-space: normal; /* Permitir salto solo en la glosa */
                                                    min-width: 150px;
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

                                            <div class='table-responsive'>
                                            <table class="table table-bordered table-striped table-hover table-fw-widget compact-table" id="main-conciliacion-table">
                                                <thead>
                                                    <tr>
                                                        <th colspan="6" class="text-center" style="background-color: #e3f2fd; color:#0d47a1;">DATA SIC (WEB.asientos)</th>
                                                        <th colspan="7" class="text-center" style="background-color: #e8f5e9; color:#1b5e20;">DATA SIEMPRESOFT (WEB.gvy)</th>
                                                        <th colspan="2" class="text-center" style="background-color: #ffebee; color:#b71c1c;">DIFERENCIAS</th>
                                                    </tr>
                                                    <tr>
                                                        <!-- SIC -->
                                                        <th style="background-color: #e3f2fd; color:#0d47a1;">RUC</th>
                                                        <th style="background-color: #e3f2fd; color:#0d47a1;">CLIENTE</th>
                                                        <th style="background-color: #e3f2fd; color:#0d47a1;">FECHA</th>
                                                        <th style="background-color: #e3f2fd; color:#0d47a1;">NROREF</th>
                                                        <th style="background-color: #e3f2fd; color:#0d47a1;">DEBE</th>
                                                        <th style="background-color: #e3f2fd; color:#0d47a1;">HABER</th>
                                                        <!-- SIEMPRESOFT -->
                                                        <th style="background-color: #e8f5e9; color:#1b5e20;">RUC</th>
                                                        <th style="background-color: #e8f5e9; color:#1b5e20;">CLIENTE</th>
                                                        <th style="background-color: #e8f5e9; color:#1b5e20;">FECHA</th>
                                                        <th style="background-color: #e8f5e9; color:#1b5e20;">NROREF</th>
                                                        <th style="background-color: #e8f5e9; color:#1b5e20;">DEBE</th>
                                                        <th style="background-color: #e8f5e9; color:#1b5e20;">HABER</th>
                                                        <th style="background-color: #e8f5e9; color:#1b5e20;">GLOSA</th>
                                                        <!-- DIF -->
                                                        <th style="background-color: #ffebee; color:#b71c1c;">DIF DEBE</th>
                                                        <th style="background-color: #ffebee; color:#b71c1c;">DIF HABER</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach($reporte_conciliado as $item)
                                                        @php
                                                            $bgColor = '';
                                                            if($item->ESTADO == 'SOLO_SIC') $bgColor = 'background-color: #ffe0b2;'; 
                                                            if($item->ESTADO == 'SOLO_SIEMPRESOFT') $bgColor = 'background-color: #fff9c4;'; 
                                                            if($item->ESTADO == 'DESCONOCIDO') $bgColor = 'background-color: #e2e3e5;'; 
                                                            
                                                            $nom_cliente = $item->SIC_CLIENTE ? $item->SIC_CLIENTE : $item->SIEMPRESOFT_CLIENTE;
                                                            $cliente_nombre = filter_var($nom_cliente, FILTER_SANITIZE_STRING);
                                                            $ruc_valor = $item->SIC_RUC ? $item->SIC_RUC : $item->SIEMPRESOFT_RUC;
                                                        @endphp
                                                        <tr style="{{$bgColor}}" class="conciliacion-row" data-estado="{{$item->ESTADO}}" data-cliente="{{$cliente_nombre}}" data-ruc="{{$ruc_valor}}">
                                                            <!-- SIC (Sistema) -->
                                                            <td ondblclick="verDetallesRuc('{{$ruc_valor}}')" style="cursor: pointer; color: #0d47a1; font-weight: bold;" title="Doble clic para ver detalles del RUC">{{$item->SIC_RUC}}</td>
                                                            <td>{{$item->SIC_CLIENTE}}</td>
                                                            <td>{{$item->SIC_FECHA}}</td>
                                                            <td>{{$item->SIC_NROREF}}</td>
                                                            <td>{{$item->SIC_DEBE}}</td>
                                                            <td>{{$item->SIC_HABER}}</td>
                                                            
                                                            <!-- SIEMPRESOFT (Excel) -->
                                                            <td ondblclick="verDetallesRuc('{{$ruc_valor}}')" style="cursor: pointer; color: #1b5e20; font-weight: bold;" title="Doble clic para ver detalles del RUC">{{$item->SIEMPRESOFT_RUC}}</td>
                                                            <td>{{$item->SIEMPRESOFT_CLIENTE}}</td>
                                                            <td>{{$item->SIEMPRESOFT_FECHA}}</td>
                                                            <td>{{$item->SIEMPRESOFT_NROREF}}</td>
                                                            <td>{{$item->SIEMPRESOFT_DEBE}}</td>
                                                            <td>{{$item->SIEMPRESOFT_HABER}}</td>
                                                            <td class="glosa-cell">{{$item->SIEMPRESOFT_GLOSA}}</td>
                                                            
                                                            <!-- DIF -->
                                                            <td style="{{ $item->DIF_DEBE != 0 ? 'color: red; font-weight: bold;' : 'color: green;' }}">{{$item->DIF_DEBE}}</td>
                                                            <td style="{{ $item->DIF_HABER != 0 ? 'color: red; font-weight: bold;' : 'color: green;' }}">{{$item->DIF_HABER}}</td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                            </div>
                                        </div>

                                        <!-- TAB 2: DATOS CARGADOS -->
                                        <div id="cargados" class="tab-pane cont">
                                            <div class='table-responsive'>
                                            <table id="tablagvy" class="table table-striped table-hover table-fw-widget">
                                                <thead>
                                                    <tr>
                                                        <th>Ano_as</th>
                                                        <th>Compro</th>
                                                        <th>Origen</th>
                                                        <th>Cuenta</th>
                                                        <th>Ccosto</th>
                                                        <th>Coddoc</th>
                                                        <th>Nrodoc</th>
                                                        <th>Docref</th>
                                                        <th>Nroref</th>
                                                        <th>Fvenci</th>
                                                        <th>Idrefe</th>
                                                        <th>Nomref</th>
                                                        <th>Rucref</th>
                                                        <th>Glosa</th>
                                                        <th>Tmovim</th>
                                                        <th>Debe</th>
                                                        <th>Haber</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach($lista_conciliacion as $item)
                                                        <tr>
                                                            <td>{{$item->ANO_AS}}</td>
                                                            <td>{{$item->COMPRO}}</td>
                                                            <td>{{$item->ORIGEN}}</td>
                                                            <td>{{$item->CUENTA}}</td>
                                                            <td>{{$item->CCOSTO}}</td>
                                                            <td>{{$item->CODDOC}}</td>
                                                            <td>{{$item->NRODOC}}</td>
                                                            <td>{{$item->DOCREF}}</td>
                                                            <td>{{$item->NROREF}}</td>
                                                            <td>{{$item->FVENCI}}</td>
                                                            <td>{{$item->IDREFE}}</td>
                                                            <td>{{$item->NOMREF}}</td>
                                                            <td>{{$item->RUCREF}}</td>
                                                            <td style="font-size: 10px;">{{$item->GLOSA}}</td>
                                                            <td>{{$item->TMOVIM}}</td>
                                                            <td>{{$item->DEBE}}</td>
                                                            <td>{{$item->HABER}}</td>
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

    <!-- Modal Detalle RUC -->
    <div id="modalRucDetalle" class="modal fade modal-beautiful" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-lg" style="width: 95%; max-width: 1400px;">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
                    <h4 class="modal-title" id="modalRucDetalleTitle">Detalles del RUC</h4>
                </div>
                <div class="modal-body table-responsive">
                    <table class="table table-bordered table-striped table-hover table-fw-widget compact-table" id="modal-conciliacion-table">
                        <thead>
                            <tr>
                                <th colspan="6" class="text-center" style="background-color: #e3f2fd; color:#0d47a1;">DATA SIC (WEB.asientos)</th>
                                <th colspan="7" class="text-center" style="background-color: #e8f5e9; color:#1b5e20;">DATA SIEMPRESOFT (WEB.gvy)</th>
                                <th colspan="2" class="text-center" style="background-color: #ffebee; color:#b71c1c;">DIFERENCIAS</th>
                            </tr>
                            <tr>
                                <th style="background-color: #e3f2fd; color:#0d47a1;">RUC</th>
                                <th style="background-color: #e3f2fd; color:#0d47a1;">CLIENTE</th>
                                <th style="background-color: #e3f2fd; color:#0d47a1;">FECHA</th>
                                <th style="background-color: #e3f2fd; color:#0d47a1;">NROREF</th>
                                <th style="background-color: #e3f2fd; color:#0d47a1;">DEBE</th>
                                <th style="background-color: #e3f2fd; color:#0d47a1;">HABER</th>
                                <th style="background-color: #e8f5e9; color:#1b5e20;">RUC</th>
                                <th style="background-color: #e8f5e9; color:#1b5e20;">CLIENTE</th>
                                <th style="background-color: #e8f5e9; color:#1b5e20;">FECHA</th>
                                <th style="background-color: #e8f5e9; color:#1b5e20;">NROREF</th>
                                <th style="background-color: #e8f5e9; color:#1b5e20;">DEBE</th>
                                <th style="background-color: #e8f5e9; color:#1b5e20;">HABER</th>
                                <th style="background-color: #e8f5e9; color:#1b5e20;">GLOSA</th>
                                <th style="background-color: #ffebee; color:#b71c1c;">DIF DEBE</th>
                                <th style="background-color: #ffebee; color:#b71c1c;">DIF HABER</th>
                            </tr>
                        </thead>
                        <tbody id="modalRucDetalleBody">
                        </tbody>
                    </table>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-success pull-left" onclick="exportarExcel('modal-conciliacion-table', 'Detalle_RUC_Conciliacion.xls')"><i class="fa fa-file-excel-o"></i> Descargar Excel del Modal</button>
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cerrar Detalle</button>
                </div>
            </div>
        </div>
    </div>

@stop

@section('script')
    <script src="{{ asset('public/lib/datatables/js/jquery.dataTables.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/js/dataTables.bootstrap.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/dataTables.buttons.js') }}" type="text/javascript"></script>
    <script type="text/javascript">
        $(document).ready(function () {
            App.init();
            $('#tablagvy').DataTable({
                "language": {
                    "url": "https://cdn.datatables.net/plug-ins/1.10.20/i18n/Spanish.json"
                }
            });
        });

        // Filtrado dinámico sin DataTable
        function filtrarTabla(tipo, valor) {
            var filas = document.querySelectorAll('.conciliacion-row');
            
            filas.forEach(function(fila) {
                if (valor === 'TODOS') {
                    fila.style.display = ''; // Mostrar todo
                    return;
                }

                if (tipo === 'ESTADO') {
                    if (fila.getAttribute('data-estado') === valor) {
                        fila.style.display = '';
                    } else {
                        fila.style.display = 'none';
                    }
                } else if (tipo === 'CLIENTE') {
                    if (fila.getAttribute('data-cliente') === valor) {
                        fila.style.display = '';
                    } else {
                        fila.style.display = 'none';
                    }
                }
            });
        }

        // Doble Clic para ver RUC
        function verDetallesRuc(ruc) {
            if(!ruc || ruc.trim() === '') return;
            $('#modalRucDetalleTitle').text('Documentos Asociados - RUC: ' + ruc);
            
            var targetTbody = $('#modalRucDetalleBody');
            targetTbody.empty();
            
            // Clonamos las filas directamente de la tabla principal a la tabla del modal
            var counter = 0;
            $('.conciliacion-row').each(function() {
                if($(this).attr('data-ruc') === ruc) {
                    var clonedRow = $(this).clone();
                    clonedRow.show(); // Forzar visualización por si estaban ocultas mediante filtro
                    targetTbody.append(clonedRow);
                    counter++;
                }
            });
            
            if (counter > 0) {
                $('#modalRucDetalle').modal('show');
            }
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

            // Reemplazamos espacios y agregamos BOM para tildes y caracteres especiales (como ñ)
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
