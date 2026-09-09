@extends('template_lateral')
@section('style')
    <link rel="stylesheet" type="text/css"
          href="{{ asset('public/lib/datatables/css/dataTables.bootstrap.min.css') }} "/>
    <link rel="stylesheet" type="text/css"
          href="{{ asset('public/lib/datatables/css/responsive.dataTables.min.css') }} "/>
    <link rel="stylesheet" type="text/css"
          href="{{ asset('public/lib/datetimepicker/css/bootstrap-datetimepicker.min.css') }} "/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/select2/css/select2.min.css') }} "/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/bootstrap-slider/css/bootstrap-slider.css') }} "/>
    <style>
        /* Diseño Premium y Animaciones */
        .panel-heading {
            border-bottom: 1px solid #eaeaea;
            padding-bottom: 15px;
        }
        
        .company-badge {
            background: linear-gradient(135deg, #1f4068, #162447);
            color: #ffffff;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            display: inline-block;
            margin-top: 5px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.08);
        }

        .alert-info-premium {
            background-color: #f0f7ff;
            border-left: 4px solid #0056b3;
            color: #1e3a5f;
            border-radius: 6px;
            padding: 15px 20px;
            margin-bottom: 25px;
            box-shadow: 0 2px 6px rgba(0, 86, 179, 0.04);
            display: flex;
            align-items: center;
        }

        .alert-info-premium .icon-container {
            font-size: 24px;
            color: #0056b3;
            margin-right: 15px;
            line-height: 1;
        }

        .alert-info-premium .message {
            font-size: 13.5px;
            line-height: 1.5;
        }

        /* Drag & Drop Upload Zone */
        .upload-zone {
            border: 2px dashed #b5cddf;
            border-radius: 12px;
            padding: 35px 20px;
            background-color: #fafcfe;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
            position: relative;
            margin-bottom: 20px;
            box-shadow: inset 0 1px 3px rgba(0,0,0,0.02);
        }

        .upload-zone:hover, .upload-zone.dragover {
            border-color: #0056b3;
            background-color: #f1f7fc;
            box-shadow: 0 4px 12px rgba(0, 86, 179, 0.08);
        }

        .upload-zone input[type="file"] {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            opacity: 0;
            cursor: pointer;
            z-index: 10;
        }

        .upload-icon {
            font-size: 52px;
            color: #3b82f6;
            margin-bottom: 12px;
            display: inline-block;
            transition: transform 0.3s ease;
        }

        .upload-zone:hover .upload-icon {
            transform: translateY(-4px) scale(1.05);
            color: #2563eb;
        }

        .upload-title {
            font-size: 15px;
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 4px;
        }

        .upload-subtitle {
            font-size: 11.5px;
            color: #7f8c8d;
            margin-bottom: 0;
        }

        .file-display {
            margin-top: 15px;
            padding: 8px 16px;
            background: #e0f2fe;
            border: 1px solid #bae6fd;
            border-radius: 6px;
            display: inline-flex;
            align-items: center;
            color: #0369a1;
            font-weight: 600;
            font-size: 12px;
            animation: fadeIn 0.3s ease-out;
        }

        .file-display .file-icon {
            font-size: 16px;
            margin-right: 8px;
        }

        /* Botón de Enviar Premium */
        .btn-premium {
            background: linear-gradient(135deg, #2563eb, #1d4ed8) !important;
            border: none !important;
            color: white !important;
            font-weight: 600 !important;
            letter-spacing: 0.5px;
            padding: 12px 24px;
            border-radius: 8px;
            box-shadow: 0 4px 10px rgba(37, 99, 235, 0.2);
            transition: all 0.2s ease;
            height: auto;
        }

        .btn-premium:hover {
            background: linear-gradient(135deg, #1d4ed8, #1e40af) !important;
            transform: translateY(-1px);
            box-shadow: 0 6px 14px rgba(37, 99, 235, 0.3);
            color: white !important;
        }

        .btn-premium:active {
            transform: translateY(1px);
            box-shadow: 0 2px 6px rgba(37, 99, 235, 0.2);
        }

        /* Estilo general para alertas */
        .alert-dismissible {
            border-radius: 8px;
            border: none;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: scale(0.95); }
            to { opacity: 1; transform: scale(1); }
        }

        /* Badge del tab historial: texto blanco cuando el tab está activo */
        .nav-pills > li.active > a .badge {
            color: #ffffff;
        }
    </style>
@stop
@section('section')

    <div class="be-content contenido reporterh">
        <div class="main-content container-fluid">
            <div class="row">
                <div class="col-sm-12">
                    <div class="panel panel-default panel-border-color @if(Session::get('empresas_meta')->COD_EMPR == 'IACHEM0000010394') panel-border-color-danger @else @if(Session::get('empresas_meta')->COD_EMPR == 'IACHEM0000007086') panel-border-color-success @else panel-border-color-info @endif @endif">
                        
                        <div class="panel-heading negrita">
                            Reporte de Recibos por Honorarios Revertidos en SUNAT
                            <div>
                                <span class="company-badge">
                                    <i class="mdi mdi-city"></i> {{Session::get('empresas_meta')->NOM_EMPR}} (RUC: {{Session::get('empresas_meta')->NRO_DOCUMENTO}})
                                </span>
                            </div>
                        </div>

                        <div class="panel-body">
                            <!-- Banner Informativo Premium -->
                            <div class="alert-info-premium">
                                <div class="icon-container">
                                    <i class="mdi mdi-info-outline"></i>
                                </div>
                                <div class="message">
                                    Estás logueado en la empresa <strong>{{Session::get('empresas_meta')->NOM_EMPR}}</strong> con RUC <strong>{{Session::get('empresas_meta')->NRO_DOCUMENTO}}</strong>.<br>
                                    <span id="msg-auto" class="{{ (!isset($modo) || $modo === 'automatico') ? '' : 'hidden' }}">
                                        El sistema consultará y sincronizará automáticamente los comprobantes revertidos o anulados directamente desde SUNAT.
                                    </span>
                                    <span id="msg-historial" class="hidden">
                                        Visualizando el registro histórico de discrepancias, comprobantes acumulados y estado de regularización en OSIRIS.
                                    </span>
                                    <span id="msg-manual" class="{{ (isset($modo) && $modo === 'manual') ? '' : 'hidden' }}">
                                        Sube el archivo <strong>.txt</strong> generado por SUNAT. Asegúrate de que el archivo a subir pertenezca a esta misma empresa.
                                    </span>
                                </div>
                            </div>
                            <!-- Nav Tabs Modernos -->
                            <div class="row" style="margin-bottom: 20px;">
                                <div class="col-xs-12 col-md-10 col-md-offset-1">
                                    <ul class="nav nav-pills nav-justified" style="background: #f1f5f9; padding: 6px; border-radius: 10px;">
                                        <li class="{{ (!isset($modo) || $modo === 'automatico') ? 'active' : '' }}">
                                            <a href="#tab-auto" data-toggle="pill" style="font-weight: 600; border-radius: 8px;">
                                                <i class="mdi mdi-cloud-sync" style="font-size: 16px; margin-right: 5px;"></i> 
                                                Consulta en Vivo
                                            </a>
                                        </li>
                                        <li>
                                            <a href="#tab-historial" data-toggle="pill" style="font-weight: 600; border-radius: 8px;">
                                                <i class="mdi mdi-history" style="font-size: 16px; margin-right: 5px;"></i> 
                                                Historial de Discrepancias
                                                @if(isset($conteo_historial) && ($conteo_historial['hoy'] + $conteo_historial['acumulado']) > 0)
                                                    <span class="badge" style="background-color: #ef4444; margin-left: 4px;">{{ $conteo_historial['hoy'] + $conteo_historial['acumulado'] }}</span>
                                                @endif
                                            </a>
                                        </li>
                                        <li class="{{ (isset($modo) && $modo === 'manual') ? 'active' : '' }}">
                                            <a href="#tab-manual" data-toggle="pill" style="font-weight: 600; border-radius: 8px;">
                                                <i class="mdi mdi-file-upload" style="font-size: 16px; margin-right: 5px;"></i> 
                                                Carga Manual (.txt)
                                            </a>
                                        </li>
                                    </ul>
                                </div>
                            </div>

                            <div class="tab-content">
                                <!-- TAB 1: AUTOMATICO -->
                                <div id="tab-auto" class="tab-pane fade {{ (!isset($modo) || $modo === 'automatico') ? 'in active' : '' }}">
                                    <div class='filtrotabla row'>
                                        <div class="col-xs-12 col-md-10 col-md-offset-1">
                                            <div class="panel panel-default" style="border: 1px solid #e2e8f0; border-radius: 10px; padding: 25px 20px; background: #fafcfe; box-shadow: 0 2px 8px rgba(0,0,0,0.03);">
                                                <form method="POST" id="formAuto" action="{{ url('/reporte-rh/' . $idopcion) }}">
                                                    {{ csrf_field() }}
                                                    <input type="hidden" name="modo" value="automatico">
                                                    <input type="hidden" name="idopcion" value="{{$idopcion}}">

                                                    <div class="row" style="margin-bottom: 20px;">
                                                        <div class="col-sm-6">
                                                            <label class="control-label" style="font-weight: 600; color: #334155;">
                                                                <i class="mdi mdi-calendar" style="margin-right: 4px; color: #2563eb;"></i> Fecha Desde (Emisión):
                                                            </label>
                                                            <div data-min-view="2" data-date-format="dd/mm/yyyy" class="input-group date datetimepicker">
                                                                <input type="text" name="fecha_desde" id="fecha_desde" class="form-control input-sm" 
                                                                       value="{{ isset($fecha_desde) ? $fecha_desde : date('01/m/Y') }}" required>
                                                                <span class="input-group-addon btn btn-primary"><i class="icon-th mdi mdi-calendar"></i></span>
                                                            </div>
                                                        </div>
                                                        <div class="col-sm-6">
                                                            <label class="control-label" style="font-weight: 600; color: #334155;">
                                                                <i class="mdi mdi-calendar" style="margin-right: 4px; color: #2563eb;"></i> Fecha Hasta (Emisión):
                                                            </label>
                                                            <div data-min-view="2" data-date-format="dd/mm/yyyy" class="input-group date datetimepicker">
                                                                <input type="text" name="fecha_hasta" id="fecha_hasta" class="form-control input-sm" 
                                                                       value="{{ isset($fecha_hasta) ? $fecha_hasta : date('d/m/Y') }}" required>
                                                                <span class="input-group-addon btn btn-primary"><i class="icon-th mdi mdi-calendar"></i></span>
                                                            </div>
                                                        </div>
                                                        <div class="col-xs-12" style="margin-top: -8px; margin-bottom: 5px;">
                                                            <small style="color: #64748b; font-size: 12px; display: inline-flex; align-items: center;">
                                                                <i class="mdi mdi-information-outline" style="color: #2563eb; font-size: 15px; margin-right: 4px;"></i> 
                                                                <span><strong>Restricción SUNAT:</strong> El rango máximo de consulta es de <strong>1 mes</strong>.</span>
                                                            </small>
                                                        </div>
                                                    </div>

                                                    <div class="text-center" style="margin-top: 10px;">
                                                        <button type="submit" id="btnSincronizar" class="btn btn-premium btn-lg" style="width: 100%; max-width: 450px;">
                                                            <i class="mdi mdi-cloud-download" style="font-size: 18px; margin-right: 8px;"></i> 
                                                            CONSULTAR AUTOMÁTICAMENTE EN SUNAT
                                                        </button>
                                                        <div id="loadingSincro" class="hidden" style="margin-top: 15px;">
                                                            <div class="spinner-border text-primary" role="status">
                                                                <i class="mdi mdi-loading mdi-spin" style="font-size: 32px; color: #2563eb;"></i>
                                                            </div>
                                                            <p style="margin-top: 8px; color: #1e293b; font-weight: 600; font-size: 13.5px;">
                                                                Conectando a SUNAT y extrayendo comprobantes... Por favor, espere unos segundos.
                                                            </p>
                                                        </div>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- TAB 2: HISTORIAL Y ACUMULADOS -->
                                <div id="tab-historial" class="tab-pane fade">
                                    <div class='filtrotabla row'>
                                        <div class="col-xs-12">
                                            <div style="display: flex; justify-content: flex-end; margin-bottom: 12px;">
                                                <a href="{{ url('/reporte-rh-historial-excel') }}" class="btn btn-success btn-sm" style="font-weight: 600; border-radius: 6px;">
                                                    <i class="mdi mdi-file-excel"></i> Exportar Historial a Excel
                                                </a>
                                            </div>
                                            @include('reporte.ajax.alistahistorialdiscrepancias')
                                        </div>
                                    </div>
                                </div>

                                <!-- TAB 3: MANUAL -->
                                <div id="tab-manual" class="tab-pane fade {{ (isset($modo) && $modo === 'manual') ? 'in active' : '' }}">
                                    <div class='filtrotabla row'>
                                        <div class="col-xs-12 col-md-10 col-md-offset-1">
                                            <form method="POST" action="{{ url('/reporte-rh/' . $idopcion) }}" enctype="multipart/form-data">
                                                {{ csrf_field() }}
                                                <input type="hidden" name="modo" value="manual">
                                                <input type="hidden" name="idopcion" value="{{$idopcion}}">

                                                <!-- Drag and Drop Zone -->
                                                <div class="upload-zone" id="uploadZone">
                                                    <input type="file" name="select_file" id="formFile" accept=".txt">
                                                    <div class="upload-content">
                                                        <i class="mdi mdi-cloud-upload upload-icon"></i>
                                                        <h4 class="upload-title">Arrastra tu archivo .txt aquí o haz clic para buscar</h4>
                                                        <p class="upload-subtitle">Solo se admiten reportes en formato .txt descargados de la clave SOL de SUNAT</p>
                                                        <div id="fileDisplay" class="file-display hidden">
                                                            <i class="mdi mdi-file-text file-icon"></i>
                                                            <span id="fileName"></span>
                                                        </div>
                                                    </div>
                                                </div>
                                                
                                                <div class="text-center" style="margin-bottom: 25px;">
                                                    <button type="submit" id="upload" name="upload" class="btn btn-default btn-lg" style="font-weight: 600;">
                                                        <i class="icon mdi mdi-swap-vertical" style="margin-right: 5px;"></i> COMPARAR ARCHIVO MANUAL
                                                    </button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div id="seccionResultados">
                                @if (!empty($mensaje))
                                    <div class="row">
                                        <div class="col-xs-12 col-md-10 col-md-offset-1" style="margin-bottom: 15px;">
                                            <div class="alert {{ $tipo_mensaje }} alert-dismissible" role="alert" style="margin-bottom: 0;">
                                                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                                    <span aria-hidden="true">&times;</span>
                                                </button>
                                                <strong>Aviso: </strong> {{ $mensaje }}
                                            </div>
                                        </div>
                                    </div>
                                @endif

                                <div class='listajax' style="margin-top: 20px;">
                                    @include('reporte.ajax.alistareporterh')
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

    <script src="{{ asset('public/lib/datatables/js/jquery.dataTables.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/js/dataTables.bootstrap.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/dataTables.buttons.js') }}"
            type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/jszipoo.min.js') }}"
            type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/pdfmake.min.js') }}"
            type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/vfs_fonts.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/buttons.html5.js') }}"
            type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/buttons.flash.js') }}"
            type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/buttons.print.js') }}"
            type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/buttons.colVis.js') }}"
            type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/buttons.bootstrap.js') }}"
            type="text/javascript"></script>
    <script src="{{ asset('public/js/app-tables-datatables.js?v=10.4') }}" type="text/javascript"></script>

    <script src="{{ asset('public/lib/jquery-ui/jquery-ui.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/jquery.nestable/jquery.nestable.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/moment.js/min/moment.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datetimepicker/js/bootstrap-datetimepicker.min.js') }}"
            type="text/javascript"></script>
    <script src="{{ asset('public/lib/select2/js/select2.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/bootstrap-slider/js/bootstrap-slider.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/js/app-form-elements.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/parsley/parsley.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/jquery.niftymodals/dist/jquery.niftymodals.js') }}"
            type="text/javascript"></script>

    <script type="text/javascript">
        $.fn.niftyModal('setDefaults', {
            overlaySelector: '.modal-overlay',
            closeSelector: '.modal-close',
            classAddAfterOpen: 'modal-show',
        });

        $(document).ready(function () {
            //initialize the javascript
            App.init();
            App.formElements();
            App.dataTables();
            $('[data-toggle="tooltip"]').tooltip();

            // URL para el botón Excel (generado desde PHP con diseño premium)
            window.reporte_rh_excel_url = '{{ url('/reporte-rh-excel') }}';

            // Inicializar DataTable para el Historial de Discrepancias
            var tblHistorial = $('#tblHistorialDiscrepancias').DataTable({
                pageLength: 25,
                language: {
                    search: "Buscar en historial:",
                    lengthMenu: "Mostrar _MENU_ comprobantes",
                    info: "Mostrando _START_ a _END_ de _TOTAL_ comprobantes",
                    infoEmpty: "No hay registros en el historial",
                    zeroRecords: "No se encontraron coincidencias en el historial",
                    paginate: {
                        first: "Primero",
                        previous: "Anterior",
                        next: "Siguiente",
                        last: "Último"
                    }
                }
            });

            // Filtros rápidos de estado en el Historial
            $('#filtroEstadoHistorial button').on('click', function () {
                $('#filtroEstadoHistorial button').removeClass('active btn-primary').addClass('btn-default');
                $(this).addClass('active btn-primary').removeClass('btn-default');

                var filtro = $(this).data('filtro');
                if (filtro === 'TODOS') {
                    tblHistorial.column(0).search('').draw();
                } else {
                    tblHistorial.column(0).search(filtro).draw();
                }
            });

            // Limpiar la tabla de resultados y alternar mensaje al cambiar de pestaña
            $('a[data-toggle="pill"]').on('shown.bs.tab', function (e) {
                var target = $(e.target).attr("href");
                $('#msg-auto, #msg-historial, #msg-manual').addClass('hidden');

                if (target === '#tab-auto') {
                    $('#msg-auto').removeClass('hidden');
                    $('#seccionResultados').show();
                } else if (target === '#tab-historial') {
                    $('#msg-historial').removeClass('hidden');
                    $('#seccionResultados').hide();
                    tblHistorial.columns.adjust().draw();
                } else if (target === '#tab-manual') {
                    $('#msg-manual').removeClass('hidden');
                    $('#seccionResultados').hide();
                }
            });



            // Validación de rango máximo de 1 mes (restricción SUNAT) y estado de carga
            $('#formAuto').on('submit', function (e) {
                var desdeVal = $('#fecha_desde').val();
                var hastaVal = $('#fecha_hasta').val();

                if (desdeVal && hastaVal) {
                    var pD = desdeVal.split('/');
                    var pH = hastaVal.split('/');
                    if (pD.length === 3 && pH.length === 3) {
                        var dDesde = new Date(pD[2], pD[1] - 1, pD[0]);
                        var dHasta = new Date(pH[2], pH[1] - 1, pH[0]);

                        if (dDesde > dHasta) {
                            e.preventDefault();
                            alert('La Fecha Desde no puede ser posterior a la Fecha Hasta.');
                            return false;
                        }

                        var diffDays = Math.round((dHasta - dDesde) / (1000 * 60 * 60 * 24));
                        if (diffDays > 31) {
                            e.preventDefault();
                            alert('El portal de SUNAT solo permite consultar un rango máximo de 1 mes (31 días). El rango seleccionado tiene ' + diffDays + ' días. Por favor, reduzca el rango.');
                            return false;
                        }
                    }
                }

                $('#btnSincronizar').attr('disabled', true).html('<i class="mdi mdi-loading mdi-spin"></i> Conectando a SUNAT...');
                $('#loadingSincro').removeClass('hidden');
            });

            // Drag and Drop UI interactions
            const uploadZone = document.getElementById('uploadZone');
            const fileInput = document.getElementById('formFile');
            const fileDisplay = document.getElementById('fileDisplay');
            const fileNameSpan = document.getElementById('fileName');

            if (fileInput) {
                fileInput.addEventListener('change', function() {
                    if (fileInput.files.length > 0) {
                        fileNameSpan.textContent = fileInput.files[0].name;
                        fileDisplay.classList.remove('hidden');
                    } else {
                        fileDisplay.classList.add('hidden');
                    }
                });
            }

            if (uploadZone) {
                ['dragenter', 'dragover'].forEach(eventName => {
                    uploadZone.addEventListener(eventName, (e) => {
                        e.preventDefault();
                        uploadZone.classList.add('dragover');
                    }, false);
                });

                ['dragleave', 'drop'].forEach(eventName => {
                    uploadZone.addEventListener(eventName, (e) => {
                        e.preventDefault();
                        uploadZone.classList.remove('dragover');
                    }, false);
                });

                uploadZone.addEventListener('drop', (e) => {
                    const dt = e.dataTransfer;
                    const files = dt.files;
                    if (files.length > 0) {
                        fileInput.files = files;
                        fileNameSpan.textContent = files[0].name;
                        fileDisplay.classList.remove('hidden');
                    }
                });
            }
        });
    </script>

@stop
