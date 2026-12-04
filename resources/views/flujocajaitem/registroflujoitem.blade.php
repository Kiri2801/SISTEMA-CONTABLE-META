@extends('template_lateral')

@section('style')
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datatables/css/dataTables.bootstrap.min.css') }}"/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datatables/css/responsive.dataTables.min.css') }}"/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/select2/css/select2.min.css') }}"/>
    <style>
        .flujo-premium .panel-premium {
            border: none;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(15, 23, 42, 0.08);
            overflow: hidden;
        }
        .flujo-premium .panel-heading-premium {
            background: linear-gradient(135deg, #1d3a6d 0%, #2b5499 100%);
            color: #ffffff;
            padding: 16px 24px;
            border-bottom: none;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .flujo-premium .panel-heading-premium h4 {
            margin: 0;
            font-weight: 600;
            font-size: 16px;
            letter-spacing: 0.3px;
            color: #ffffff !important;
        }
        .flujo-premium .badge-sync {
            background: rgba(255, 255, 255, 0.16);
            color: #e2e8f0;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 500;
        }
        .flujo-premium .nav-tabs-premium {
            border-bottom: 2px solid #e2e8f0;
            margin-bottom: 18px;
        }
        .flujo-premium .nav-tabs-premium > li > a {
            border: none;
            color: #64748b;
            font-weight: 600;
            padding: 12px 20px;
            border-bottom: 3px solid transparent;
            transition: all 0.2s ease;
        }
        .flujo-premium .nav-tabs-premium > li > a:hover {
            background: transparent;
            color: #1d3a6d;
        }
        .flujo-premium .nav-tabs-premium > li.active > a,
        .flujo-premium .nav-tabs-premium > li.active > a:focus,
        .flujo-premium .nav-tabs-premium > li.active > a:hover {
            border: none;
            border-bottom: 3px solid #1d3a6d;
            color: #1d3a6d;
            background: transparent;
        }
        .flujo-premium .filtro-card {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 14px 18px;
            margin-bottom: 18px;
        }
        .flujo-premium .filtro-label {
            font-size: 11px;
            font-weight: 700;
            color: #475569;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            margin-bottom: 5px;
            display: block;
        }
        .flujo-premium .table-premium thead th {
            background-color: #f1f5f9;
            color: #334155;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            border-bottom: 2px solid #cbd5e1;
        }
        .flujo-premium .table-premium tbody td {
            vertical-align: middle;
            font-size: 12.5px;
            color: #1e293b;
        }
        .pill-ingreso {
            background: #dcfce7;
            color: #166534;
            padding: 3px 10px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
        }
        .pill-salida {
            background: #fee2e2;
            color: #991b1b;
            padding: 3px 10px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
        }
        .pill-activo {
            background: #dbeafe;
            color: #1e40af;
            padding: 3px 10px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
        }
        .pill-inactivo {
            background: #f1f5f9;
            color: #64748b;
            padding: 3px 10px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
        }
        .modal-premium.in {
            display: flex !important;
            align-items: center;
            justify-content: center;
        }
        .modal-premium .modal-dialog {
            margin: 0 auto;
            width: 92%;
            max-width: 850px;
        }
        .modal-backdrop.in {
            opacity: 0.65;
            background-color: #0f172a;
        }
        body.modal-open .be-content {
            filter: blur(4px);
            transition: filter 0.2s ease;
        }
        .modal-premium .modal-content {
            border: none;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 10px 35px rgba(15, 23, 42, 0.28);
        }
        .modal-premium .modal-header {
            background: linear-gradient(135deg, #1d3a6d 0%, #2b5499 100%);
            color: #ffffff;
            padding: 15px 22px;
            border-bottom: none;
        }
        .modal-premium .modal-header .modal-title {
            color: #ffffff !important;
            font-weight: 600;
        }
        .modal-premium .modal-header .close {
            color: #ffffff;
            opacity: 0.85;
        }
        .modal-premium .section-subtitle {
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            color: #1d3a6d;
            border-bottom: 2px solid #e2e8f0;
            padding-bottom: 6px;
            margin: 18px 0 12px 0;
        }
        .btn-action-icon {
            border-radius: 6px;
            padding: 4px 8px;
        }
        .flujo-premium .dataTables_wrapper .dataTables_length,
        .flujo-premium .dataTables_wrapper .dataTables_filter {
            margin-bottom: 14px;
        }
        .flujo-premium .dataTables_wrapper .dataTables_info,
        .flujo-premium .dataTables_wrapper .dataTables_paginate {
            margin-top: 14px;
        }
        .uppercase-input {
            text-transform: uppercase;
        }
        #modalFlujoCaja .select2-container {
            width: 100% !important;
            max-width: 100% !important;
        }
        #toast-container-premium {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            z-index: 99999;
            width: 90%;
            max-width: 460px;
        }
        .toast-premium {
            display: flex;
            align-items: center;
            padding: 13px 18px;
            margin-bottom: 10px;
            border-radius: 10px;
            color: #ffffff;
            font-size: 13px;
            font-weight: 500;
            box-shadow: 0 8px 25px rgba(15, 23, 42, 0.22);
            animation: slideInRight 0.25s ease;
        }
        .toast-premium.toast-success { background: linear-gradient(135deg, #059669 0%, #10b981 100%); }
        .toast-premium.toast-error   { background: linear-gradient(135deg, #dc2626 0%, #ef4444 100%); }
        .toast-premium.toast-warning { background: linear-gradient(135deg, #d97706 0%, #f59e0b 100%); }
        .toast-premium i { font-size: 18px; margin-right: 10px; }
        @keyframes slideInRight {
            from { transform: translateX(40px); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
    </style>
@stop

@section('section')
<div class="be-content flujo-premium">
    <div class="main-content container-fluid">
        <div class="row">
            <div class="col-sm-12">
                <div class="panel panel-default panel-premium">
                    <div class="panel-heading-premium">
                        <h4><i class="mdi mdi-swap-horizontal"></i> &nbsp;Registro de Flujo Caja e Ítem Movimiento</h4>
                        <span class="badge-sync"><i class="mdi mdi-sync"></i> Replicación automática en todas las empresas</span>
                    </div>
                    <div class="panel-body" style="padding: 20px 24px;">
                        <ul class="nav nav-tabs nav-tabs-premium" role="tablist">
                            <li role="presentation" class="active">
                                <a href="#tab-flujo-caja" aria-controls="tab-flujo-caja" role="tab" data-toggle="tab">
                                    <i class="mdi mdi-cash-multiple"></i> Flujo Caja
                                </a>
                            </li>
                            <li role="presentation">
                                <a href="#tab-item-movimiento" aria-controls="tab-item-movimiento" role="tab" data-toggle="tab">
                                    <i class="mdi mdi-format-list-bulleted"></i> Ítem Movimiento
                                </a>
                            </li>
                        </ul>

                        <div class="tab-content">
                            <!-- ==================== TAB 1: FLUJO CAJA ==================== -->
                            <div role="tabpanel" class="tab-pane active" id="tab-flujo-caja">
                                <div class="filtro-card">
                                    <div class="row">
                                        <div class="col-md-5">
                                            <label class="filtro-label">Empresa</label>
                                            <select id="fc_filtro_empresa" class="form-control input-sm">
                                                @foreach($empresas as $emp)
                                                    <option value="{{ $emp->COD_EMPR }}" {{ $emp->COD_EMPR == $cod_empresa ? 'selected' : '' }}>
                                                        {{ $emp->NOM_EMPR }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-7 text-right" style="padding-top: 20px;">
                                            <button type="button" id="btn_fc_listar" class="btn btn-primary btn-sm">
                                                <i class="mdi mdi-refresh"></i> Listar
                                            </button>
                                            <button type="button" id="btn_fc_nuevo" class="btn btn-success btn-sm" style="margin-left: 6px;">
                                                <i class="mdi mdi-plus"></i> Nuevo Flujo Caja
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <div class="table-responsive">
                                    <table id="tbl_flujo_caja" class="table table-hover table-bordered table-premium" style="width:100%;">
                                        <thead>
                                            <tr>
                                                <th>Código</th>
                                                <th>Nombre</th>
                                                <th class="text-center">Movimiento</th>
                                                <th>Usuario Crea</th>
                                                <th>Fecha Crea</th>
                                                <th class="text-center">Estado</th>
                                                <th class="text-center" style="width:100px;">Acciones</th>
                                            </tr>
                                        </thead>
                                        <tbody></tbody>
                                    </table>
                                </div>
                            </div>

                            <!-- ==================== TAB 2: ITEM MOVIMIENTO ==================== -->
                            <div role="tabpanel" class="tab-pane" id="tab-item-movimiento">
                                <div class="filtro-card">
                                    <div class="row">
                                        <div class="col-md-5">
                                            <label class="filtro-label">Empresa</label>
                                            <select id="im_filtro_empresa" class="form-control input-sm">
                                                @foreach($empresas as $emp)
                                                    <option value="{{ $emp->COD_EMPR }}" {{ $emp->COD_EMPR == $cod_empresa ? 'selected' : '' }}>
                                                        {{ $emp->NOM_EMPR }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-7 text-right" style="padding-top: 20px;">
                                            <button type="button" id="btn_im_listar" class="btn btn-primary btn-sm">
                                                <i class="mdi mdi-refresh"></i> Listar
                                            </button>
                                            <button type="button" id="btn_im_nuevo" class="btn btn-success btn-sm" style="margin-left: 6px;">
                                                <i class="mdi mdi-plus"></i> Nuevo Ítem Movimiento
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <div class="table-responsive">
                                    <table id="tbl_item_movimiento" class="table table-hover table-bordered table-premium" style="width:100%;">
                                        <thead>
                                            <tr>
                                                <th>Código</th>
                                                <th>Nombre</th>
                                                <th>Tipo</th>
                                                <th class="text-center">Movimiento</th>
                                                <th>Usuario Crea</th>
                                                <th>Fecha Crea</th>
                                                <th class="text-center">Estado</th>
                                                <th class="text-center" style="width:100px;">Acciones</th>
                                            </tr>
                                        </thead>
                                        <tbody></tbody>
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

<!-- ==================== MODAL FLUJO CAJA ==================== -->
<div class="modal fade modal-premium" id="modalFlujoCaja" tabindex="-1" role="dialog" data-backdrop="static">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title" id="modalFlujoCajaTitle">Mantenimiento Flujo Caja</h4>
            </div>
            <div class="modal-body" style="padding: 20px 24px;">
                <input type="hidden" id="fc_cod_flujo_caja" value="">
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="filtro-label">Empresa Base</label>
                            <select id="fc_empresa" class="form-control input-sm">
                                @foreach($empresas as $emp)
                                    <option value="{{ $emp->COD_EMPR }}">{{ $emp->NOM_EMPR }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label class="filtro-label">Código</label>
                            <input type="text" id="fc_codigo" class="form-control input-sm uppercase-input" maxlength="20" placeholder="Opcional">
                        </div>
                    </div>
                    <div class="col-md-3" style="padding-top: 24px;">
                        <label class="checkbox-inline">
                            <input type="checkbox" id="fc_activo" checked> <strong>Activo</strong>
                        </label>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="filtro-label">Nombre <span class="text-danger">*</span></label>
                            <input type="text" id="fc_nombre" class="form-control input-sm uppercase-input" placeholder="Nombre del flujo de caja">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label class="filtro-label">Movimiento <span class="text-danger">*</span></label>
                            <div style="padding-top: 4px;">
                                <label class="radio-inline">
                                    <input type="radio" name="fc_movimiento" value="1" checked> Ingreso
                                </label>
                                <label class="radio-inline">
                                    <input type="radio" name="fc_movimiento" value="-1"> Salida
                                </label>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label class="filtro-label">Tipo Flujo <span class="text-danger">*</span></label>
                            <select id="fc_tipo_flujo" class="form-control input-sm">
                                <option value="">-- Seleccione --</option>
                                @foreach($tipos_flujo as $tf)
                                    <option value="{{ $tf->COD_CATEGORIA }}">{{ $tf->NOM_CATEGORIA }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                <div class="section-subtitle"><i class="mdi mdi-link-variant"></i> Ítems de Movimiento Asociados</div>
                <div class="row" style="margin-bottom: 12px;">
                    <div class="col-md-9">
                        <select id="fc_cmb_item_mov" class="form-control input-sm" style="width: 100%;"></select>
                    </div>
                    <div class="col-md-3">
                        <button type="button" id="btn_fc_agregar_item" class="btn btn-info btn-sm btn-block">
                            <i class="mdi mdi-plus"></i> Añadir Ítem
                        </button>
                    </div>
                </div>

                <div class="table-responsive" style="max-height: 220px; overflow-y: auto;">
                    <table class="table table-bordered table-condensed table-striped table-premium">
                        <thead>
                            <tr>
                                <th>Código Ítem</th>
                                <th>Nombre Ítem Movimiento</th>
                                <th class="text-center" style="width: 70px;">Quitar</th>
                            </tr>
                        </thead>
                        <tbody id="fc_tbody_items"></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer" style="background: #f8fafc; border-top: 1px solid #e2e8f0;">
                <button type="button" class="btn btn-default btn-sm" data-dismiss="modal">Cancelar</button>
                <button type="button" id="btn_fc_guardar" class="btn btn-primary btn-sm">
                    <i class="mdi mdi-content-save"></i> Guardar y Replicar
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ==================== MODAL ITEM MOVIMIENTO ==================== -->
<div class="modal fade modal-premium" id="modalItemMovimiento" tabindex="-1" role="dialog" data-backdrop="static">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title" id="modalItemMovTitle">Mantenimiento Ítem Movimiento</h4>
            </div>
            <div class="modal-body" style="padding: 20px 24px;">
                <input type="hidden" id="im_cod_item_mov" value="">
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="filtro-label">Empresa Base</label>
                            <select id="im_empresa" class="form-control input-sm">
                                @foreach($empresas as $emp)
                                    <option value="{{ $emp->COD_EMPR }}">{{ $emp->NOM_EMPR }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label class="filtro-label">Código</label>
                            <input type="text" id="im_codigo" class="form-control input-sm uppercase-input" maxlength="20" placeholder="Opcional">
                        </div>
                    </div>
                    <div class="col-md-3" style="padding-top: 24px;">
                        <label class="checkbox-inline">
                            <input type="checkbox" id="im_activo" checked> <strong>Activo</strong>
                        </label>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-5">
                        <div class="form-group">
                            <label class="filtro-label">Nombre <span class="text-danger">*</span></label>
                            <input type="text" id="im_nombre" class="form-control input-sm uppercase-input" placeholder="Nombre del ítem">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label class="filtro-label">Movimiento <span class="text-danger">*</span></label>
                            <div style="padding-top: 4px;">
                                <label class="radio-inline">
                                    <input type="radio" name="im_movimiento" value="1" checked> Ingreso
                                </label>
                                <label class="radio-inline">
                                    <input type="radio" name="im_movimiento" value="-1"> Salida
                                </label>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label class="filtro-label">Tipo Ítem Movimiento <span class="text-danger">*</span></label>
                            <select id="im_tipo_item" class="form-control input-sm">
                                <option value="">-- Seleccione --</option>
                                @foreach($tipos_item_mov as $tim)
                                    <option value="{{ $tim->COD_CATEGORIA }}">{{ $tim->NOM_CATEGORIA }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

            </div>
            <div class="modal-footer" style="background: #f8fafc; border-top: 1px solid #e2e8f0;">
                <button type="button" class="btn btn-default btn-sm" data-dismiss="modal">Cancelar</button>
                <button type="button" id="btn_im_guardar" class="btn btn-primary btn-sm">
                    <i class="mdi mdi-content-save"></i> Guardar y Replicar
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ==================== TOAST & CONFIRM MODAL PREMIUM ==================== -->
<div id="toast-container-premium"></div>

<div class="modal fade modal-premium" id="modalConfirmPremium" tabindex="-1" role="dialog" data-backdrop="static">
    <div class="modal-dialog modal-sm" role="document" style="margin-top: 12%;">
        <div class="modal-content">
            <div class="modal-header" style="background: linear-gradient(135deg, #b91c1c 0%, #dc2626 100%);">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title"><i class="mdi mdi-alert-circle-outline"></i> Confirmar Acción</h4>
            </div>
            <div class="modal-body" style="padding: 18px 20px;">
                <p id="confirmPremiumMsg" style="margin: 0; font-size: 13.5px; color: #334155;"></p>
            </div>
            <div class="modal-footer" style="background: #f8fafc;">
                <button type="button" class="btn btn-default btn-sm" data-dismiss="modal">Cancelar</button>
                <button type="button" id="btnConfirmPremiumOk" class="btn btn-danger btn-sm">Sí, Eliminar</button>
            </div>
        </div>
    </div>
</div>
@stop

@section('script')
<script src="{{ asset('public/lib/datatables/js/jquery.dataTables.min.js') }}"></script>
<script src="{{ asset('public/lib/datatables/js/dataTables.bootstrap.min.js') }}"></script>
<script src="{{ asset('public/lib/select2/js/select2.min.js') }}"></script>

<script>
$(function() {
    var csrfToken = '{{ csrf_token() }}';
    var tblFlujoCaja = null;
    var tblItemMov = null;

    var fcItemsDetalle = [];
    var imCuentasDetalle = [];
    var allItemsMovCache = [];

    function showToast(msg, type) {
        type = type || 'success';
        var icon = type === 'success' ? 'mdi-check-circle' : (type === 'warning' ? 'mdi-alert' : 'mdi-close-circle');
        var $toast = $('<div class="toast-premium toast-' + type + '"><i class="mdi ' + icon + '"></i><span>' + msg + '</span></div>');
        $('#toast-container-premium').append($toast);
        setTimeout(function() {
            $toast.fadeOut(300, function() { $(this).remove(); });
        }, 4000);
    }

    var confirmCallback = null;
    function showConfirm(msg, onOk) {
        $('#confirmPremiumMsg').text(msg);
        confirmCallback = onOk;
        $('#modalConfirmPremium').modal('show');
    }
    $('#btnConfirmPremiumOk').on('click', function() {
        $('#modalConfirmPremium').modal('hide');
        if (typeof confirmCallback === 'function') confirmCallback();
    });

    $(document).on('input', '.uppercase-input', function() {
        this.value = this.value.toUpperCase();
    });

    $('#fc_cmb_item_mov').select2({
        dropdownParent: $('#modalFlujoCaja'),
        width: '100%',
        placeholder: '-- Seleccione Ítem Movimiento --',
        allowClear: true
    });

    cargarFlujoCaja();
    cargarItemMovimiento(true);

    $('#btn_fc_listar').on('click', cargarFlujoCaja);
    $('#btn_im_listar').on('click', function() { cargarItemMovimiento(false); });

    // =========================================================================
    // FLUJO CAJA
    // =========================================================================
    function badgeMovimiento(val) {
        return parseInt(val, 10) === 1
            ? '<span class="pill-ingreso">Ingreso (1)</span>'
            : '<span class="pill-salida">Salida (-1)</span>';
    }

    function badgeEstado(val) {
        return parseInt(val, 10) === 1
            ? '<span class="pill-activo">Activo</span>'
            : '<span class="pill-inactivo">Inactivo</span>';
    }

    function cargarFlujoCaja() {
        var codEmpr = $('#fc_filtro_empresa').val();
        $.get('{{ url("/ajax-listar-flujo-caja") }}', { cod_empr: codEmpr }, function(res) {
            if (tblFlujoCaja) tblFlujoCaja.destroy();
            var tbody = $('#tbl_flujo_caja tbody').empty();
            (res.data || []).forEach(function(row) {
                var tr = $('<tr>');
                tr.append('<td><strong>' + (row.TXT_CODIGO || '-') + '</strong></td>');
                tr.append('<td>' + (row.TXT_NOMBRE || '') + '</td>');
                tr.append('<td class="text-center">' + badgeMovimiento(row.IND_INGRESO_EGRESO) + '</td>');
                tr.append('<td>' + (row.COD_USUARIO_CREA_AUD || '') + '</td>');
                tr.append('<td>' + (row.FEC_USUARIO_CREA_AUD || '') + '</td>');
                tr.append('<td class="text-center">' + badgeEstado(row.IND_ACTIVO) + '</td>');

                var btnEdit = $('<button type="button" class="btn btn-xs btn-warning btn-action-icon" title="Editar"><i class="mdi mdi-edit"></i></button>').data('row', row);
                var btnDel  = $('<button type="button" class="btn btn-xs btn-danger btn-action-icon" title="Eliminar" style="margin-left:5px;"><i class="mdi mdi-delete"></i></button>').data('row', row);
                tr.append($('<td class="text-center">').append(btnEdit).append(btnDel));
                tbody.append(tr);
            });

            tblFlujoCaja = $('#tbl_flujo_caja').DataTable({
                language: { url: '//cdn.datatables.net/plug-ins/1.10.24/i18n/Spanish.json' },
                pageLength: 25,
                order: [[1, 'asc']]
            });
        });
    }

    function actualizarComboItemsFlujo() {
        var mov = parseInt($('input[name="fc_movimiento"]:checked').val(), 10);
        var cmb = $('#fc_cmb_item_mov').empty();
        cmb.append('<option value="">-- Seleccione Ítem Movimiento --</option>');
        allItemsMovCache.forEach(function(it) {
            var yaAgregado = fcItemsDetalle.some(function(d) {
                return d.cod_estado == 1 && d.cod_item_mov === it.COD_ITEM_MOVIMIENTO;
            });
            if (!yaAgregado && parseInt(it.IND_INGRESO_EGRESO, 10) === mov && parseInt(it.IND_ACTIVO, 10) === 1) {
                cmb.append('<option value="' + it.COD_ITEM_MOVIMIENTO + '">' + it.TXT_NOMBRE + '</option>');
            }
        });
        cmb.val('').trigger('change.select2');
    }

    $('input[name="fc_movimiento"]').on('change', actualizarComboItemsFlujo);

    function renderFcItemsDetalle() {
        var tbody = $('#fc_tbody_items').empty();
        fcItemsDetalle.forEach(function(it, idx) {
            if (it.cod_estado == 0) return;
            var tr = $('<tr>');
            tr.append('<td><code>' + it.cod_item_mov + '</code></td>');
            tr.append('<td>' + it.item_mov + '</td>');
            tr.append('<td class="text-center"><button type="button" class="btn btn-xs btn-danger btn-quitar-fc-item" data-idx="' + idx + '"><i class="mdi mdi-close"></i></button></td>');
            tbody.append(tr);
        });
    }

    $('#btn_fc_nuevo').on('click', function() {
        $('#modalFlujoCajaTitle').text('Nuevo Flujo Caja');
        $('#fc_cod_flujo_caja').val('');
        $('#fc_empresa').val($('#fc_filtro_empresa').val());
        $('#fc_codigo').val('');
        $('#fc_nombre').val('');
        $('#fc_glosa').val('');
        $('#fc_tipo_flujo').val('');
        $('#fc_activo').prop('checked', true);
        $('input[name="fc_movimiento"][value="1"]').prop('checked', true);
        fcItemsDetalle = [];
        actualizarComboItemsFlujo();
        renderFcItemsDetalle();
        $('#modalFlujoCaja').modal('show');
    });

    $('#tbl_flujo_caja').on('click', '.btn-warning', function() {
        var row = $(this).data('row');
        $('#modalFlujoCajaTitle').text('Editar Flujo Caja');
        $('#fc_cod_flujo_caja').val(row.COD_FLUJO_CAJA);
        $('#fc_empresa').val(row.COD_EMPR);
        $('#fc_codigo').val(row.TXT_CODIGO);
        $('#fc_nombre').val(row.TXT_NOMBRE);
        $('#fc_glosa').val(row.TXT_GLOSA);
        $('#fc_tipo_flujo').val(row.COD_TIPO_FLUJO);
        $('#fc_activo').prop('checked', row.IND_ACTIVO == 1);
        $('input[name="fc_movimiento"][value="' + (row.IND_INGRESO_EGRESO == -1 ? -1 : 1) + '"]').prop('checked', true);
        actualizarComboItemsFlujo();

        fcItemsDetalle = [];
        $.get('{{ url("/ajax-detalle-flujo-caja") }}', {
            cod_flujo_caja: row.COD_FLUJO_CAJA,
            cod_empr: row.COD_EMPR
        }, function(res) {
            (res.items || []).forEach(function(it) {
                fcItemsDetalle.push({
                    cod_flujo_caja_item_mov: it.COD_FLUJO_CAJA_ITEM_MOV,
                    cod_item_mov: it.COD_ITEM_MOV,
                    item_mov: it.TXT_ITEM_MOV,
                    cod_estado: it.COD_ESTADO ? 1 : 0
                });
            });
            renderFcItemsDetalle();
            $('#modalFlujoCaja').modal('show');
        });
    });

    $('#btn_fc_agregar_item').on('click', function() {
        var codItem = $('#fc_cmb_item_mov').val();
        var txtItem = $('#fc_cmb_item_mov option:selected').text();
        if (!codItem) {
            showToast('Seleccione un Ítem Movimiento válido.', 'warning');
            return;
        }
        var yaExiste = fcItemsDetalle.some(function(i) { return i.cod_estado == 1 && i.cod_item_mov === codItem; });
        if (yaExiste) {
            showToast('Ya se encuentra agregado este Ítem Movimiento.', 'warning');
            return;
        }
        $.get('{{ url("/ajax-validar-item-en-flujo") }}', {
            cod_item_mov: codItem,
            cod_empr: $('#fc_empresa').val()
        }, function(res) {
            if (res.existe) {
                showToast('Ya se encuentra agregado en el Flujo Caja: ' + res.flujo_caja, 'warning');
                return;
            }
            fcItemsDetalle.push({
                cod_flujo_caja_item_mov: '',
                cod_item_mov: codItem,
                item_mov: txtItem,
                cod_estado: 1
            });
            renderFcItemsDetalle();
            actualizarComboItemsFlujo();
            showToast('Ítem añadido correctamente.', 'success');
        });
    });

    $('#fc_tbody_items').on('click', '.btn-quitar-fc-item', function() {
        var idx = $(this).data('idx');
        if (fcItemsDetalle[idx].cod_flujo_caja_item_mov === '') {
            fcItemsDetalle.splice(idx, 1);
        } else {
            fcItemsDetalle[idx].cod_estado = 0;
        }
        renderFcItemsDetalle();
        actualizarComboItemsFlujo();
    });

    $('#btn_fc_guardar').on('click', function() {
        var $btn = $(this).prop('disabled', true).html('<i class="mdi mdi-loading mdi-spin"></i> Guardando...');
        $.ajax({
            url: '{{ url("/ajax-guardar-flujo-caja") }}',
            type: 'POST',
            timeout: 20000,
            data: {
                _token: csrfToken,
                cod_flujo_caja: $('#fc_cod_flujo_caja').val(),
                cod_empr: $('#fc_empresa').val(),
                codigo: $('#fc_codigo').val(),
                nombre: $('#fc_nombre').val(),
                ind_ingreso_egreso: $('input[name="fc_movimiento"]:checked').val(),
                cod_tipo_flujo: $('#fc_tipo_flujo').val(),
                glosa: '',
                ind_activo: $('#fc_activo').is(':checked') ? 1 : 0,
                items: fcItemsDetalle
            }
        }).done(function(res) {
            if (res.success) {
                $('#modalFlujoCaja').modal('hide');
                cargarFlujoCaja();
                showToast('Flujo de Caja guardado y replicado correctamente.', 'success');
            } else {
                showToast(res.message || 'Error al guardar.', 'error');
            }
        }).fail(function(xhr) {
            var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : ('Error ' + xhr.status + ': ' + (xhr.statusText || 'Error al guardar.'));
            showToast(msg, 'error');
        }).always(function() {
            $btn.prop('disabled', false).html('<i class="mdi mdi-content-save"></i> Guardar y Replicar');
        });
    });

    $('#tbl_flujo_caja').on('click', '.btn-danger', function() {
        var row = $(this).data('row');
        showConfirm('¿Está seguro que desea eliminar el Flujo de Caja "' + row.TXT_NOMBRE + '" en todas las empresas?', function() {
            $.post('{{ url("/ajax-eliminar-flujo-caja") }}', {
                _token: csrfToken,
                cod_flujo_caja: row.COD_FLUJO_CAJA,
                cod_empr: row.COD_EMPR,
                nombre: row.TXT_NOMBRE,
                ind_ingreso_egreso: row.IND_INGRESO_EGRESO
            }, function(res) {
                if (res.success) {
                    cargarFlujoCaja();
                    showToast('Flujo de Caja eliminado correctamente.', 'success');
                } else {
                    showToast(res.message || 'Error al eliminar.', 'error');
                }
            });
        });
    });

    // =========================================================================
    // ÍTEM MOVIMIENTO
    // =========================================================================
    function cargarItemMovimiento(soloCache) {
        var codEmpr = $('#im_filtro_empresa').val();
        $.get('{{ url("/ajax-listar-item-movimiento") }}', { cod_empr: codEmpr }, function(res) {
            allItemsMovCache = res.data || [];
            if (soloCache && tblItemMov) return;

            if (tblItemMov) tblItemMov.destroy();
            var tbody = $('#tbl_item_movimiento tbody').empty();
            allItemsMovCache.forEach(function(row) {
                var tr = $('<tr>');
                tr.append('<td><strong>' + (row.TXT_CODIGO || '-') + '</strong></td>');
                tr.append('<td>' + (row.TXT_NOMBRE || '') + '</td>');
                tr.append('<td>' + (row.TXT_TIPO_ITEM_MOV || '') + '</td>');
                tr.append('<td class="text-center">' + badgeMovimiento(row.IND_INGRESO_EGRESO) + '</td>');
                tr.append('<td>' + (row.COD_USUARIO_CREA_AUD || '') + '</td>');
                tr.append('<td>' + (row.FEC_USUARIO_CREA_AUD || '') + '</td>');
                tr.append('<td class="text-center">' + badgeEstado(row.IND_ACTIVO) + '</td>');

                var btnEdit = $('<button type="button" class="btn btn-xs btn-warning btn-action-icon" title="Editar"><i class="mdi mdi-edit"></i></button>').data('row', row);
                var btnDel  = $('<button type="button" class="btn btn-xs btn-danger btn-action-icon" title="Eliminar" style="margin-left:5px;"><i class="mdi mdi-delete"></i></button>').data('row', row);
                tr.append($('<td class="text-center">').append(btnEdit).append(btnDel));
                tbody.append(tr);
            });

            tblItemMov = $('#tbl_item_movimiento').DataTable({
                language: { url: '//cdn.datatables.net/plug-ins/1.10.24/i18n/Spanish.json' },
                pageLength: 25,
                order: [[1, 'asc']]
            });
        });
    }

    function cargarCuentasContables() {
        $.get('{{ url("/ajax-listar-cuentas-contables-item") }}', {
            cod_empr: $('#im_empresa').val(),
            ejercicio: $('#im_ejercicio').val()
        }, function(res) {
            llenarSelectCuentas('#im_cta_gasto', res.cta_gasto || []);
            llenarSelectCuentas('#im_cta_funcion', res.cta_funcion || []);
            llenarSelectCuentas('#im_cta_otros', res.cta_otros || []);
        });
    }

    function llenarSelectCuentas(selector, lista) {
        var sel = $(selector).empty().append('<option value="">--</option>');
        lista.forEach(function(c) {
            sel.append('<option value="' + c.nro + '">' + c.nro + ' - ' + c.desc + '</option>');
        });
    }

    $('#im_ejercicio, #im_empresa').on('change', cargarCuentasContables);

    function renderImCuentasDetalle() {
        var tbody = $('#im_tbody_cuentas').empty();
        imCuentasDetalle.forEach(function(c, idx) {
            if (c.cod_estado == 0) return;
            var tr = $('<tr>');
            tr.append('<td><strong>' + c.ejercicio + '</strong></td>');
            tr.append('<td>' + (c.cuenta_gasto || '-') + '</td>');
            tr.append('<td>' + (c.cuenta_funcion || '-') + '</td>');
            tr.append('<td>' + (c.cuenta_otros || '-') + '</td>');
            tr.append('<td class="text-center"><button type="button" class="btn btn-xs btn-danger btn-quitar-im-cta" data-idx="' + idx + '"><i class="mdi mdi-close"></i></button></td>');
            tbody.append(tr);
        });
    }

    $('#btn_im_nuevo').on('click', function() {
        $('#modalItemMovTitle').text('Nuevo Ítem Movimiento');
        $('#im_cod_item_mov').val('');
        $('#im_empresa').val($('#im_filtro_empresa').val());
        $('#im_codigo').val('');
        $('#im_nombre').val('');
        $('#im_tipo_item').val('');
        $('#im_activo').prop('checked', true);
        $('input[name="im_movimiento"][value="1"]').prop('checked', true);
        $('#modalItemMovimiento').modal('show');
    });

    $('#tbl_item_movimiento').on('click', '.btn-warning', function() {
        var row = $(this).data('row');
        $('#modalItemMovTitle').text('Editar Ítem Movimiento');
        $('#im_cod_item_mov').val(row.COD_ITEM_MOVIMIENTO);
        $('#im_empresa').val(row.COD_EMPR);
        $('#im_codigo').val(row.TXT_CODIGO);
        $('#im_nombre').val(row.TXT_NOMBRE);
        $('#im_tipo_item').val($.trim(row.COD_TIPO_ITEM_MOV || ''));
        $('#im_activo').prop('checked', row.IND_ACTIVO == 1);
        $('input[name="im_movimiento"][value="' + (row.IND_INGRESO_EGRESO == -1 ? -1 : 1) + '"]').prop('checked', true);
        $('#modalItemMovimiento').modal('show');
    });

    $('#btn_im_agregar_cta').on('click', function() {
        var ejercicio = parseInt($('#im_ejercicio').val(), 10);
        var yaExiste = imCuentasDetalle.some(function(c) { return c.cod_estado == 1 && parseInt(c.ejercicio, 10) === ejercicio; });
        if (yaExiste) {
            showToast('Ya existen cuentas configuradas para este Ejercicio.', 'warning');
            return;
        }
        imCuentasDetalle.push({
            cod_item_mov_cta_ctble: '',
            ejercicio: ejercicio,
            cuenta_gasto: $('#im_cta_gasto').val() || '',
            cuenta_funcion: $('#im_cta_funcion').val() || '',
            cuenta_otros: $('#im_cta_otros').val() || '',
            cod_estado: 1
        });
        renderImCuentasDetalle();
    });

    $('#im_tbody_cuentas').on('click', '.btn-quitar-im-cta', function() {
        var idx = $(this).data('idx');
        if (imCuentasDetalle[idx].cod_item_mov_cta_ctble === '') {
            imCuentasDetalle.splice(idx, 1);
        } else {
            imCuentasDetalle[idx].cod_estado = 0;
        }
        renderImCuentasDetalle();
    });

    $('#btn_im_guardar').on('click', function() {
        $.post('{{ url("/ajax-guardar-item-movimiento") }}', {
            _token: csrfToken,
            cod_item_mov: $('#im_cod_item_mov').val(),
            cod_empr: $('#im_empresa').val(),
            codigo: $('#im_codigo').val(),
            nombre: $('#im_nombre').val(),
            ingreso_egreso: $('input[name="im_movimiento"]:checked').val(),
            cod_tipo_item_mov: $('#im_tipo_item').val(),
            txt_tipo_item_mov: $('#im_tipo_item option:selected').text(),
            glosa: $('#im_glosa').val(),
            ind_activo: $('#im_activo').is(':checked') ? 1 : 0,
            cuentas: imCuentasDetalle
        }, function(res) {
            if (res.success) {
                $('#modalItemMovimiento').modal('hide');
                cargarItemMovimiento(false);
                showToast('Ítem Movimiento guardado y replicado correctamente.', 'success');
            } else {
                showToast(res.message || 'Error al guardar.', 'error');
            }
        }).fail(function(xhr) {
            var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : ('Error ' + xhr.status + ': ' + (xhr.statusText || 'Error al guardar.'));
            showToast(msg, 'error');
        });
    });

    $('#tbl_item_movimiento').on('click', '.btn-danger', function() {
        var row = $(this).data('row');
        showConfirm('¿Está seguro que desea eliminar el Ítem Movimiento "' + row.TXT_NOMBRE + '" en todas las empresas?', function() {
            $.post('{{ url("/ajax-eliminar-item-movimiento") }}', {
                _token: csrfToken,
                cod_item_mov: row.COD_ITEM_MOVIMIENTO,
                cod_empr: row.COD_EMPR,
                nombre: row.TXT_NOMBRE,
                ingreso_egreso: row.IND_INGRESO_EGRESO
            }, function(res) {
                if (res.success) {
                    cargarItemMovimiento(false);
                    showToast('Ítem Movimiento eliminado correctamente.', 'success');
                } else {
                    showToast(res.message || 'Error al eliminar.', 'error');
                }
            });
        });
    });
});
</script>
@stop
