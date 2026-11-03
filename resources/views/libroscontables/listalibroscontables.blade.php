@extends('template_lateral')
@section('style')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.5.0/font/bootstrap-icons.min.css">
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datatables/css/dataTables.bootstrap.min.css') }}"/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datatables/css/responsive.dataTables.min.css') }}"/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/select2/css/select2.min.css') }}"/>

    <style>
        .libroscontables .panel-heading {
            background-color: #f7f9fa;
            border-bottom: 2px solid #1d3a6d;
            padding: 12px 20px;
        }

        .libroscontables .filtro-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 15px 15px 5px 15px;
            margin-bottom: 15px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        }

        .libroscontables .filtro-label {
            font-size: 11px;
            font-weight: 700;
            color: #334155;
            text-transform: uppercase;
            margin-bottom: 4px;
            display: block;
        }

        .libroscontables .input-sm,
        .libroscontables .select2-container--default .select2-selection--single {
            height: 32px;
            font-size: 12px;
            border-radius: 4px;
            border: 1px solid #cbd5e1;
        }

        /* Tabla Cabecera */
        .seccion-cabecera {
            margin-bottom: 20px;
        }

        .tabla-cabecera-wrapper {
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            overflow: hidden;
            box-shadow: 0 2px 4px rgba(0,0,0,0.04);
        }

        /* Espaciado y diseño elegante para los controles de DataTables (Mostrar X registros y Filtrar en tabla) */
        #tabla_asientos_wrapper > .row:first-child {
            padding: 10px 16px;
            margin: 0 !important;
            background-color: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 10px;
        }

        #tabla_asientos_wrapper > .row:first-child:before,
        #tabla_asientos_wrapper > .row:first-child:after,
        #tabla_asientos_wrapper > .row:last-child:before,
        #tabla_asientos_wrapper > .row:last-child:after {
            display: none !important;
        }

        #tabla_asientos_wrapper > .row:first-child .col-sm-6 {
            padding-left: 0;
            padding-right: 0;
            width: auto;
            float: none;
        }

        #tabla_asientos_wrapper .dataTables_length label,
        #tabla_asientos_wrapper .dataTables_filter label {
            margin-bottom: 0;
            font-size: 12px;
            font-weight: 600;
            color: #475569;
            display: inline-flex;
            align-items: center;
        }

        #tabla_asientos_wrapper .dataTables_length select {
            height: 30px;
            padding: 2px 8px;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            font-size: 12px;
            background: #ffffff;
            margin: 0 6px;
            outline: none;
        }

        #tabla_asientos_wrapper .dataTables_length select:focus {
            border-color: #1d3a6d;
            box-shadow: 0 0 0 2px rgba(29, 58, 109, 0.15);
        }

        #tabla_asientos_wrapper .dataTables_filter {
            text-align: right;
        }

        #tabla_asientos_wrapper .dataTables_filter input {
            height: 30px;
            padding: 4px 10px;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            font-size: 12px;
            background: #ffffff;
            margin-left: 8px;
            outline: none;
            transition: all 0.2s ease;
        }

        #tabla_asientos_wrapper .dataTables_filter input:focus {
            border-color: #1d3a6d;
            box-shadow: 0 0 0 2px rgba(29, 58, 109, 0.15);
        }

        /* Footer DataTables con espaciado adecuado */
        #tabla_asientos_wrapper > .row:last-child {
            padding: 10px 16px;
            margin: 0 !important;
            background-color: #f8fafc;
            border-top: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 10px;
        }

        #tabla_asientos_wrapper > .row:last-child .col-sm-5,
        #tabla_asientos_wrapper > .row:last-child .col-sm-7 {
            padding-left: 0;
            padding-right: 0;
            width: auto;
            float: none;
        }

        #tabla_asientos_wrapper .dataTables_info {
            padding-top: 0 !important;
            font-size: 12px;
            color: #64748b;
            font-weight: 500;
        }

        #tabla_asientos_wrapper .dataTables_paginate {
            text-align: right;
        }

        #tabla_asientos_wrapper .dataTables_paginate ul.pagination {
            margin: 0;
        }

        #tabla_asientos_wrapper .dataTables_paginate ul.pagination > li > a {
            padding: 4px 10px;
            font-size: 12px;
            color: #334155;
            border-color: #cbd5e1;
            border-radius: 4px;
            margin-left: 3px;
        }

        #tabla_asientos_wrapper .dataTables_paginate ul.pagination > li.active > a {
            background-color: #1d3a6d;
            border-color: #1d3a6d;
            color: #ffffff;
        }

        .encabezado-tabla-azul {
            background: #1d3a6d !important;
            color: #ffffff !important;
            font-weight: 600;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .encabezado-tabla-azul th {
            color: #ffffff !important;
            background: #1d3a6d !important;
            border-color: #162f59 !important;
            padding: 8px 10px !important;
            vertical-align: middle !important;
            text-align: center;
        }

        #tabla_asientos tbody tr {
            cursor: pointer;
            transition: background 0.15s ease-in-out;
            font-size: 12px;
        }

        #tabla_asientos tbody tr:hover {
            background-color: #e0f2fe !important;
        }

        #tabla_asientos tbody tr.selected {
            background-color: #bae6fd !important;
            color: #0369a1 !important;
            font-weight: 600;
        }

        #tabla_asientos tbody tr.fila-desactivada {
            background-color: #fee2e2 !important;
            color: #991b1b;
        }

        /* Sección Detalle */
        .seccion-detalle {
            margin-top: 15px;
        }

        .banner-detalle {
            background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 100%);
            color: #ffffff;
            padding: 10px 18px;
            border-radius: 6px 6px 0 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 4px rgba(0,0,0,0.06);
        }

        .banner-detalle .titulo-comprobante {
            font-size: 14px;
            font-weight: 700;
            letter-spacing: 0.3px;
        }

        .banner-detalle .badge-estado {
            background: rgba(255, 255, 255, 0.2);
            color: #ffffff;
            border-radius: 12px;
            padding: 4px 10px;
            font-size: 11px;
            font-weight: 600;
        }

        .tabla-detalle-container {
            border: 1px solid #cbd5e1;
            border-top: none;
            border-radius: 0 0 6px 6px;
            background: #ffffff;
            overflow-x: auto;
        }

        .tabla-detalle {
            margin-bottom: 0 !important;
            font-size: 11.5px;
        }

        .tabla-detalle thead th {
            background: #334155 !important;
            color: #ffffff !important;
            font-weight: 600;
            font-size: 11px;
            padding: 7px 9px !important;
            border-color: #1e293b !important;
            text-align: center;
            vertical-align: middle;
        }

        .tabla-detalle tbody td {
            padding: 6px 9px !important;
            vertical-align: middle;
            border-color: #e2e8f0;
        }

        .tabla-detalle tfoot th {
            background: #f1f5f9;
            font-weight: 700;
            padding: 8px 10px !important;
            border-top: 2px solid #cbd5e1;
        }

        .total-badge-cuadrado {
            color: #166534;
            background-color: #dcfce7;
            padding: 3px 8px;
            border-radius: 4px;
            font-weight: 700;
        }

        .total-badge-descuadrado {
            color: #991b1b;
            background-color: #fee2e2;
            padding: 3px 8px;
            border-radius: 4px;
            font-weight: 700;
        }

        /* Botones de acción */
        .btn-accion-reporte {
            border-radius: 4px;
            font-size: 12px;
            font-weight: 600;
            padding: 6px 14px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.2s ease;
        }

        .btn-excel,
        .btn-excel:hover,
        .btn-excel:focus,
        .btn-excel:active {
            background-color: #107c41 !important;
            color: #ffffff !important;
            border-color: #0b5e31 !important;
            outline: none !important;
        }

        .btn-excel:hover,
        .btn-excel:focus {
            background-color: #0e6b37 !important;
            color: #ffffff !important;
            border-color: #084c27 !important;
        }

        .btn-excel-detalle,
        .btn-excel-detalle:hover,
        .btn-excel-detalle:focus,
        .btn-excel-detalle:active {
            background-color: #059669 !important;
            color: #ffffff !important;
            border-color: #047857 !important;
            outline: none !important;
        }

        .btn-excel-detalle:hover,
        .btn-excel-detalle:focus {
            background-color: #047857 !important;
            color: #ffffff !important;
            border-color: #065f46 !important;
        }

        .btn-excel .mdi--file-excel,
        .btn-excel:hover .mdi--file-excel,
        .btn-excel:focus .mdi--file-excel,
        .btn-excel-detalle .mdi--file-excel,
        .btn-excel-detalle:hover .mdi--file-excel,
        .btn-excel-detalle:focus .mdi--file-excel {
            background-color: #ffffff !important;
            color: #ffffff !important;
        }

        .btn-accion-reporte.disabled,
        .btn-accion-reporte[disabled] {
            opacity: 0.6;
            cursor: not-allowed !important;
            pointer-events: none;
        }

        .mdi--file-excel {
            display: inline-block;
            width: 1.2em;
            height: 1.2em;
            --svg: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'%3E%3Cpath fill='%23fff' d='M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8zm1.8 18H14l-2-3.4l-2 3.4H8.2l2.9-4.5L8.2 11H10l2 3.4l2-3.4h1.8l-2.9 4.5zM13 9V3.5L18.5 9z'/%3E%3C/svg%3E");
            background-color: currentColor;
            -webkit-mask-image: var(--svg);
            mask-image: var(--svg);
            -webkit-mask-repeat: no-repeat;
            mask-repeat: no-repeat;
            -webkit-mask-size: 100% 100%;
            mask-size: 100% 100%;
        }
    </style>
@stop

@section('section')
    <div class="be-content contenido libroscontables">
        <div class="main-content container-fluid">
            <div class="row">
                <div class="col-sm-12">
                    <div class="panel panel-default panel-border-color panel-border-color-primary">
                        
                        <!-- Panel Heading -->
                        <div class="panel-heading">
                            <div class="row">
                                <div class="col-xs-12 col-md-6">
                                    <h4 class="negrita" style="margin: 0; color: #1d3a6d;">
                                        <i class="mdi mdi-book" style="margin-right: 6px;"></i> Reporte de Libros Contables
                                    </h4>
                                    <span class="panel-subtitle negrita" style="color: #64748b; font-size: 12px;">
                                        {{ Session::get('empresas_meta')->NOM_EMPR }} ({{ Session::get('empresas_meta')->NRO_DOCUMENTO }})
                                    </span>
                                </div>
                                <div class="col-xs-12 col-md-6 text-right" style="margin-top: 5px;">
                                    <span id="filtro_buscando_indicador" style="display:none; margin-right: 12px; font-size: 12px; color: #0284c7; font-weight: 600;">
                                        <i class="fa fa-spinner fa-spin"></i> Filtrando automáticamente...
                                    </span>
                                    <button type="button" class="btn btn-primary btn-accion-reporte btn-buscar-reporte" id="btnBuscar">
                                        <i class="mdi mdi-search"></i> Filtrar
                                    </button>
                                    <button type="button" class="btn btn-excel btn-accion-reporte btn-descargar-excel" id="btnExportarExcel" title="Exportar todos los comprobantes filtrados a Excel">
                                        <span class="mdi--file-excel"></span> Excel General
                                    </button>
                                    <button type="button" class="btn btn-excel-detalle btn-accion-reporte btn-descargar-excel-detalle" id="btnExportarExcelDetalleTop" title="Exportar únicamente el detalle del comprobante seleccionado">
                                        <span class="mdi--file-excel"></span> Excel Detalle Comprobante
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Panel Body -->
                        <div class="panel-body">

                            <!-- Formulario de Filtros -->
                            <div class="filtro-card">
                                <form method="POST" id="formLibrosContables" action="{{ url('/descargar-libros-contables-excel') }}" target="_blank">
                                    {{ csrf_field() }}
                                    <input type="hidden" name="idopcion" id="idopcion" value="{{ $idopcion }}">

                                    <div class="row">
                                        <!-- Libro / Tipo Asiento -->
                                        <div class="col-xs-12 col-sm-6 col-md-3">
                                            <div class="form-group">
                                                <label class="filtro-label">Libro / Tipo Asiento:</label>
                                                {!! Form::select('tipo_asiento_id', $combo_tipo_asiento, 'TODO', [
                                                    'class' => 'select2 form-control control input-sm',
                                                    'id'    => 'tipo_asiento_id'
                                                ]) !!}
                                            </div>
                                        </div>

                                        <!-- Año -->
                                        <div class="col-xs-6 col-sm-3 col-md-2">
                                            <div class="form-group">
                                                <label class="filtro-label">Año:</label>
                                                {!! Form::select('anio', $combo_anio_pc, $defecto_anio, [
                                                    'class' => 'select2 form-control control input-sm',
                                                    'id'    => 'anio',
                                                    'required' => ''
                                                ]) !!}
                                            </div>
                                        </div>

                                        <!-- Periodo Contable (CPeriodo Ajax) -->
                                        <div class="col-xs-12 col-sm-6 col-md-4 ajax_periodo_box">
                                            <div class="form-group">
                                                <label class="filtro-label">Periodo Contable:</label>
                                                {!! Form::select('periodo_id', $combo_periodo, $defecto_periodo, [
                                                    'class' => 'select2 form-control control input-sm',
                                                    'id'    => 'periodo_id'
                                                ]) !!}
                                            </div>
                                        </div>

                                        <!-- Día -->
                                        <div class="col-xs-6 col-sm-3 col-md-3">
                                            <div class="form-group">
                                                <label class="filtro-label">Día (0 = Todos):</label>
                                                <input type="number" min="0" max="31" name="dia" id="dia" class="form-control control input-sm" placeholder="1 - 31" value="">
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <!-- Tipo Documento (Combo Box) -->
                                        <div class="col-xs-12 col-sm-4 col-md-3">
                                            <div class="form-group">
                                                <label class="filtro-label">Tipo Comprobante:</label>
                                                {!! Form::select('tipo_documento', $combo_tipo_documento, '', [
                                                    'class' => 'select2 form-control control input-sm',
                                                    'id'    => 'tipo_documento'
                                                ]) !!}
                                            </div>
                                        </div>

                                        <!-- Nro Documento / Serie -->
                                        <div class="col-xs-12 col-sm-4 col-md-3">
                                            <div class="form-group">
                                                <label class="filtro-label">N° Documento (Serie-Nro):</label>
                                                <input type="text" name="numero_comprobante" id="numero_comprobante" class="form-control control input-sm" placeholder="Ej: F001-012864 o 012864">
                                            </div>
                                        </div>

                                        <!-- Cuenta Contable -->
                                        <div class="col-xs-12 col-sm-4 col-md-3">
                                            <div class="form-group">
                                                <label class="filtro-label">Cuenta Contable:</label>
                                                <input type="text" name="cuenta" id="cuenta" class="form-control control input-sm" placeholder="Ej: 604101 o 421202" maxlength="12">
                                            </div>
                                        </div>

                                        <!-- Código Asiento -->
                                        <div class="col-xs-12 col-sm-12 col-md-3">
                                            <div class="form-group">
                                                <label class="filtro-label">Código Asiento (Opcional):</label>
                                                <input type="text" name="codigo_asiento" id="codigo_asiento" class="form-control control input-sm" placeholder="Ej: ASCCCO0000021613">
                                            </div>
                                        </div>
                                    </div>
                                </form>
                            </div>

                            <!-- PARTE SUPERIOR: Tabla Cabecera (Comprobantes / Asientos) -->
                            <div class="seccion-cabecera">
                                <div class="tabla-cabecera-wrapper">
                                    <table id="tabla_asientos" class="table table-bordered table-striped table-hover display nowrap" style="width: 100%;">
                                        <thead class="encabezado-tabla-azul">
                                            <tr>
                                                <th>Aux.</th>
                                                <th>Fecha</th>
                                                <th>Compro</th>
                                                <th>Doc/Contab.</th>
                                                <th>Id.Refe</th>
                                                <th>Razón Social / Nombre</th>
                                                <th>N° Referencia</th>
                                                <th>NC/ND (Ref. Factura)</th>
                                                <th>N° Doc. Completo</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <!-- Se llena dinámicamente vía Datatables AJAX -->
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <!-- PARTE INFERIOR: Tabla Detalle (Movimientos / Cuentas) -->
                            <div class="seccion-detalle" id="contenedor_detalle">
                                <div class="banner-detalle">
                                    <div class="titulo-comprobante" id="banner_titulo">
                                        <i class="mdi mdi-format-list-bulleted" style="margin-right: 6px;"></i> Detalle de Cuentas del Comprobante
                                    </div>
                                    <div style="display: flex; align-items: center; gap: 8px;">
                                        <button type="button" class="btn btn-xs btn-excel-detalle btn-descargar-excel-detalle" id="btnExportarExcelDetalleBanner" style="font-weight: 600; padding: 4px 10px; border-radius: 4px; box-shadow: 0 1px 2px rgba(0,0,0,0.15); display: none;" title="Exportar detalle de cuentas a Excel">
                                            <span class="mdi--file-excel"></span> Exportar Detalle (Excel)
                                        </button>
                                        <div class="badge-estado" id="banner_estado">
                                            Haga clic en una fila superior para ver su detalle
                                        </div>
                                    </div>
                                </div>
                                <div class="tabla-detalle-container" id="detalle_asiento_ajax">
                                    <div class="text-center text-muted" style="padding: 30px;">
                                        <i class="mdi mdi-information-outline" style="font-size: 26px;"></i>
                                        <p style="margin-top: 8px;">Seleccione un comprobante de la lista superior para visualizar sus cuentas contables y montos en el Debe y Haber.</p>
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
    <script src="{{ asset('public/lib/datatables/js/jquery.dataTables.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/js/dataTables.bootstrap.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/select2/js/select2.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/js/libroscontables/libroscontables.js?v=' . ($version ?? '1.0') . '.' . time()) }}" type="text/javascript"></script>
    <script type="text/javascript">
        $(document).ready(function () {
            // Asegurar un único listener en el menú lateral y activar la plantilla Beagle
            $(".sidebar-elements > li > a").off("click");
            if (typeof App !== 'undefined') {
                App.init();
            }
        });
    </script>
@stop
