@extends('template_lateral')
@section('style')
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datatables/css/dataTables.bootstrap.min.css') }} "/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/select2/css/select2.min.css') }} "/>
@stop

@section('section')
<div class="be-content">
    <div class="main-content container-fluid">
        <div class="row">
            <div class="col-sm-12">
                <div class="panel panel-default panel-border-color panel-border-color-primary">
                    <div class="panel-heading panel-heading-divider">
                        Auditoría de Asientos Descuadrados
                        <span class="panel-subtitle">{{ Session::get('empresas_meta')->NOM_EMPR }}</span>
                    </div>
                    <div class="panel-body">
                        <div class="row">
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label>Año</label>
                                    <select id="anio" class="form-control input-sm">
                                        @foreach($anios as $a)
                                            <option value="{{ $a->COD_ANIO }}" {{ $a->COD_ANIO == $anio ? 'selected' : '' }}>{{ $a->COD_ANIO }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Mes Inicio</label>
                                    <select id="mes_ini" class="form-control input-sm">
                                        @foreach($periodos as $p)
                                            <option value="{{ (int)$p->COD_MES }}" {{ (int)$p->COD_MES == 1 ? 'selected' : '' }}>{{ $p->TXT_NOMBRE }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Mes Fin</label>
                                    <select id="mes_fin" class="form-control input-sm">
                                        @foreach($periodos as $p)
                                            <option value="{{ (int)$p->COD_MES }}" {{ (int)$p->COD_MES == 10 ? 'selected' : '' }}>{{ $p->TXT_NOMBRE }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label>&nbsp;</label>
                                    <button id="btnBuscar" class="btn btn-primary btn-block btn-sm">
                                        <i class="mdi mdi-search"></i> Buscar Descuadrados
                                    </button>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label>&nbsp;</label>
                                    <button id="btnBuscarComprasSinAsiento" class="btn btn-warning btn-block btn-sm">
                                        <i class="mdi mdi-search"></i> Buscar Compras sin Asiento
                                    </button>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label>&nbsp;</label>
                                    <button id="btnBuscarTcDiferente" class="btn btn-info btn-block btn-sm">
                                        <i class="mdi mdi-search"></i> Buscar T.C. Diferente
                                    </button>
                                </div>
                            </div>
                        </div>

                        <hr>

                        <ul class="nav nav-tabs" role="tablist">
                            <li role="presentation" class="active">
                                <a href="#tab-descuadrados" aria-controls="tab-descuadrados" role="tab" data-toggle="tab">Asientos Descuadrados</a>
                            </li>
                            <li role="presentation">
                                <a href="#tab-compras-sin-asiento" aria-controls="tab-compras-sin-asiento" role="tab" data-toggle="tab">Compras sin Asiento</a>
                            </li>
                            <li role="presentation">
                                <a href="#tab-tc-diferente" aria-controls="tab-tc-diferente" role="tab" data-toggle="tab">T.C. Diferente</a>
                            </li>
                        </ul>

                        <div class="tab-content" style="padding-top: 15px;">
                            <div role="tabpanel" class="tab-pane active" id="tab-descuadrados">
                                <div class="table-responsive">
                                    <table id="tablaAsientos" class="table table-striped table-hover table-condensed table-bordered">
                                        <thead>
                                            <tr>
                                                <th>Periodo</th>
                                                <th>Fecha</th>
                                                <th>Cod. Asiento</th>
                                                <th>Nro. Asiento</th>
                                                <th>Glosa</th>
                                                <th class="text-right">Total Debe</th>
                                                <th class="text-right">Total Haber</th>
                                                <th class="text-right">Diferencia</th>
                                                <th class="text-center">Acciones</th>
                                            </tr>
                                        </thead>
                                        <tbody></tbody>
                                    </table>
                                </div>
                            </div>

                            <div role="tabpanel" class="tab-pane" id="tab-compras-sin-asiento">
                                <div class="row" style="margin-bottom: 10px;">
                                    <div class="col-md-4">
                                        <input type="text" id="buscarComprasSinAsiento" class="form-control input-sm" placeholder="Buscar por documento, serie-nro, proveedor, glosa o asiento...">
                                    </div>
                                </div>
                                <div class="table-responsive">
                                    <table id="tablaComprasSinAsiento" class="table table-striped table-hover table-condensed table-bordered">
                                        <thead>
                                            <tr>
                                                <th>Periodo</th>
                                                <th>Fecha</th>
                                                <th>Cod. Documento</th>
                                                <th>Serie - Nro</th>
                                                <th>Proveedor</th>
                                                <th class="text-right">Total</th>
                                                <th>Glosa</th>
                                                <th>Estado Asiento</th>
                                            </tr>
                                        </thead>
                                        <tbody></tbody>
                                    </table>
                                </div>
                            </div>

                            <div role="tabpanel" class="tab-pane" id="tab-tc-diferente">
                                <div class="table-responsive">
                                    <table id="tablaTcDiferente" class="table table-striped table-hover table-condensed table-bordered">
                                        <thead>
                                            <tr>
                                                <th>Periodo</th>
                                                <th>Fecha</th>
                                                <th>Cod. Asiento</th>
                                                <th>Serie - Nro</th>
                                                <th>Glosa</th>
                                                <th class="text-right">T.C. Asiento</th>
                                                <th class="text-right">T.C. SUNAT</th>
                                                <th class="text-right">Total Debe MN</th>
                                                <th class="text-center">Acción</th>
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

<!-- Modal Detalle y Regularización -->
<div id="modalDetalle" class="modal fade" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                <h4 class="modal-title">Detalle de Asiento: <span id="mdl_cod_asiento"></span> (<span id="mdl_nro_asiento"></span>)</h4>
            </div>
            <div class="modal-body">
                <p id="mdl_glosa" class="text-muted"></p>
                <table class="table table-bordered table-condensed" id="tablaDetalle">
                    <thead>
                        <tr>
                            <th>Línea</th>
                            <th>Cuenta</th>
                            <th>Glosa</th>
                            <th class="text-right">Debe MN</th>
                            <th class="text-right">Haber MN</th>
                            <th class="text-right">Debe ME</th>
                            <th class="text-right">Haber ME</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>

                <hr>
                <h5>Agregar Línea de Contrapartida / Ajuste</h5>
                <div class="row">
                    <div class="col-md-4">
                        <label>Cuenta Contable</label>
                        <select id="add_cuenta" class="form-control input-sm select2" style="width:100%"></select>
                    </div>
                    <div class="col-md-2">
                        <label>Tipo</label>
                        <select id="add_tipo" class="form-control input-sm">
                            <option value="D">DEBE</option>
                            <option value="H">HABER</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label>Monto MN (S/)</label>
                        <input type="number" step="0.0001" id="add_monto_mn" class="form-control input-sm">
                    </div>
                    <div class="col-md-3">
                        <label>Monto ME ($)</label>
                        <input type="number" step="0.0001" id="add_monto_me" class="form-control input-sm" value="0">
                    </div>
                </div>
                <div class="row" style="margin-top:10px;">
                    <div class="col-md-9">
                        <input type="text" id="add_glosa" class="form-control input-sm" placeholder="Glosa del movimiento" value="REGULARIZACION DE ASIENTO">
                    </div>
                    <div class="col-md-3">
                        <button id="btnAgregarLinea" class="btn btn-success btn-sm btn-block">Agregar Línea</button>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" id="btnAnularAsiento" class="btn btn-danger pull-left">Anular Asiento (COD_ESTADO=0)</button>
                <button type="button" class="btn btn-default" data-dismiss="modal">Cerrar</button>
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
    var dt = null;
    var currentAsiento = null;

    function buscar() {
        $.post("{{ url('/ajax-auditoria-asientos-descuadrados-buscar') }}", {
            _token: "{{ csrf_token() }}",
            anio: $('#anio').val(),
            mes_ini: $('#mes_ini').val(),
            mes_fin: $('#mes_fin').val()
        }, function(res) {
            if (dt) { dt.clear().destroy(); dt = null; }
            var rows = '';
            $.each(res.asientos, function(i, a) {
                rows += '<tr>' +
                    '<td>' + a.PERIODO_NOMBRE + '</td>' +
                    '<td>' + a.FEC_ASIENTO + '</td>' +
                    '<td><b>' + a.COD_ASIENTO + '</b></td>' +
                    '<td>' + a.NRO_ASIENTO + '</td>' +
                    '<td>' + (a.TXT_GLOSA || '') + '</td>' +
                    '<td class="text-right">' + parseFloat(a.TOTAL_DEBE).toFixed(4) + '</td>' +
                    '<td class="text-right">' + parseFloat(a.TOTAL_HABER).toFixed(4) + '</td>' +
                    '<td class="text-right text-danger"><b>' + parseFloat(a.DIFERENCIA).toFixed(4) + '</b></td>' +
                    '<td class="text-center"><button class="btn btn-xs btn-info btnDetalle" data-cod="' + a.COD_ASIENTO + '">Revisar</button></td>' +
                '</tr>';
            });
            $('#tablaAsientos tbody').html(rows);
            if ($.fn.DataTable) {
                dt = $('#tablaAsientos').DataTable({ pageLength: 25, order: [] });
            }
        }).fail(function(xhr) {
            alert('Error al buscar: ' + (xhr.responseText || xhr.status));
        });
    }

    $('#btnBuscar').click(buscar);
    $('#anio, #mes_ini, #mes_fin').change(buscar);

    $(document).on('click', '.btnDetalle', function() {
        currentAsiento = $(this).data('cod');
        $.post("{{ url('/ajax-auditoria-asientos-descuadrados-detalle') }}", {
            _token: "{{ csrf_token() }}",
            cod_asiento: currentAsiento,
            anio: $('#anio').val()
        }, function(res) {
            $('#mdl_cod_asiento').text(res.cabecera.COD_ASIENTO);
            $('#mdl_nro_asiento').text(res.cabecera.NRO_ASIENTO);
            $('#mdl_glosa').text(res.cabecera.TXT_GLOSA);

            var sumD = 0, sumH = 0, html = '';
            $.each(res.movimientos, function(i, m) {
                sumD += parseFloat(m.CAN_DEBE_MN);
                sumH += parseFloat(m.CAN_HABER_MN);
                html += '<tr>' +
                    '<td>' + m.NRO_LINEA + '</td>' +
                    '<td>' + m.TXT_CUENTA_CONTABLE + '</td>' +
                    '<td>' + (m.TXT_GLOSA || '') + '</td>' +
                    '<td class="text-right">' + parseFloat(m.CAN_DEBE_MN).toFixed(4) + '</td>' +
                    '<td class="text-right">' + parseFloat(m.CAN_HABER_MN).toFixed(4) + '</td>' +
                    '<td class="text-right">' + parseFloat(m.CAN_DEBE_ME).toFixed(4) + '</td>' +
                    '<td class="text-right">' + parseFloat(m.CAN_HABER_ME).toFixed(4) + '</td>' +
                '</tr>';
            });
            $('#tablaDetalle tbody').html(html);

            var diff = sumD - sumH;
            $('#add_tipo').val(diff < 0 ? 'D' : 'H');
            $('#add_monto_mn').val(Math.abs(diff).toFixed(4));
            var tc = parseFloat(res.cabecera.CAN_TIPO_CAMBIO) || 1;
            $('#add_monto_me').val((Math.abs(diff) / tc).toFixed(4));

            var opts = '<option value="">Seleccione cuenta...</option>';
            $.each(res.cuentas, function(i, c) {
                opts += '<option value="' + c.id + '" data-nro="' + c.nro_cuenta + '">' + c.nro_cuenta + ' - ' + c.nombre + '</option>';
            });
            $('#add_cuenta').html(opts).select2({ dropdownParent: $('#modalDetalle') });
            $('#modalDetalle').modal('show');
        });
    });

    $('#btnAgregarLinea').click(function() {
        var nro = $('#add_cuenta option:selected').data('nro');
        $.post("{{ url('/ajax-auditoria-asientos-descuadrados-agregar') }}", {
            _token: "{{ csrf_token() }}",
            cod_asiento: currentAsiento,
            cuenta_id: $('#add_cuenta').val(),
            nro_cuenta: nro,
            tipo: $('#add_tipo').val(),
            monto_mn: $('#add_monto_mn').val(),
            monto_me: $('#add_monto_me').val(),
            glosa: $('#add_glosa').val()
        }, function(res) {
            alert(res.msg);
            $('#modalDetalle').modal('hide');
            function buscarTcDiferente() {
        var tbody = $('#tablaTcDiferente tbody');
        tbody.html('<tr><td colspan="9" class="text-center">Cargando...</td></tr>');
        $.post("{{ url('/ajax-auditoria-asientos-descuadrados-tc-diferente') }}", {
            _token: "{{ csrf_token() }}",
            anio: $('#anio').val(),
            mes_ini: $('#mes_ini').val(),
            mes_fin: $('#mes_fin').val()
        }, function(res) {
            tbody.empty();
            if (!res.asientos || res.asientos.length === 0) {
                tbody.html('<tr><td colspan="9" class="text-center text-success">No se encontraron diferencias de Tipo de Cambio.</td></tr>');
                return;
            }
            res.asientos.forEach(function(a) {
                tbody.append(
                    '<tr>' +
                    '<td>' + a.PERIODO_NOMBRE + '</td>' +
                    '<td>' + a.FEC_ASIENTO + '</td>' +
                    '<td>' + a.COD_ASIENTO + '</td>' +
                    '<td>' + (a.NRO_SERIE || '') + '-' + (a.NRO_DOC || '') + '</td>' +
                    '<td>' + (a.TXT_GLOSA || '') + '</td>' +
                    '<td class="text-right">' + parseFloat(a.TC_ASIENTO).toFixed(4) + '</td>' +
                    '<td class="text-right"><strong>' + parseFloat(a.TC_SUNAT).toFixed(4) + '</strong></td>' +
                    '<td class="text-right">' + parseFloat(a.CAN_TOTAL_DEBE || 0).toFixed(2) + '</td>' +
                    '<td class="text-center"><button class="btn btn-xs btn-info btn-recalcular-tc" data-asiento="' + a.COD_ASIENTO + '" data-tc="' + a.TC_SUNAT + '">Recalcular T.C.</button></td>' +
                    '</tr>'
                );
            });
        });
    }

    $('#btnBuscarTcDiferente').click(function() {
        $('a[href="#tab-tc-diferente"]').tab('show');
        buscarTcDiferente();
    });

    $(document).on('click', '.btn-recalcular-tc', function() {
        var codAsiento = $(this).data('asiento');
        var tc = $(this).data('tc');
        if (!confirm('¿Recalcular ' + codAsiento + ' con T.C. ' + tc + '?')) return;
        $.post("{{ url('/ajax-auditoria-asientos-descuadrados-recalcular-tc') }}", {
            _token: "{{ csrf_token() }}",
            cod_asiento: codAsiento,
            tc_sunat: tc
        }, function(res) {
            alert(res.msg);
            buscarTcDiferente();
        });
    });

    buscar();
        }).fail(function(xhr) {
            alert(xhr.responseJSON ? xhr.responseJSON.msg : 'Error al agregar línea');
        });
    });

    $('#btnAnularAsiento').click(function() {
        if (!confirm('¿Seguro de anular el asiento ' + currentAsiento + ' (COD_ESTADO = 0)?')) return;
        $.post("{{ url('/ajax-auditoria-asientos-descuadrados-anular') }}", {
            _token: "{{ csrf_token() }}",
            cod_asiento: currentAsiento
        }, function(res) {
            alert(res.msg);
            $('#modalDetalle').modal('hide');
            function buscarTcDiferente() {
        var tbody = $('#tablaTcDiferente tbody');
        tbody.html('<tr><td colspan="9" class="text-center">Cargando...</td></tr>');
        $.post("{{ url('/ajax-auditoria-asientos-descuadrados-tc-diferente') }}", {
            _token: "{{ csrf_token() }}",
            anio: $('#anio').val(),
            mes_ini: $('#mes_ini').val(),
            mes_fin: $('#mes_fin').val()
        }, function(res) {
            tbody.empty();
            if (!res.asientos || res.asientos.length === 0) {
                tbody.html('<tr><td colspan="9" class="text-center text-success">No se encontraron diferencias de Tipo de Cambio.</td></tr>');
                return;
            }
            res.asientos.forEach(function(a) {
                tbody.append(
                    '<tr>' +
                    '<td>' + a.PERIODO_NOMBRE + '</td>' +
                    '<td>' + a.FEC_ASIENTO + '</td>' +
                    '<td>' + a.COD_ASIENTO + '</td>' +
                    '<td>' + (a.NRO_SERIE || '') + '-' + (a.NRO_DOC || '') + '</td>' +
                    '<td>' + (a.TXT_GLOSA || '') + '</td>' +
                    '<td class="text-right">' + parseFloat(a.TC_ASIENTO).toFixed(4) + '</td>' +
                    '<td class="text-right"><strong>' + parseFloat(a.TC_SUNAT).toFixed(4) + '</strong></td>' +
                    '<td class="text-right">' + parseFloat(a.CAN_TOTAL_DEBE || 0).toFixed(2) + '</td>' +
                    '<td class="text-center"><button class="btn btn-xs btn-info btn-recalcular-tc" data-asiento="' + a.COD_ASIENTO + '" data-tc="' + a.TC_SUNAT + '">Recalcular T.C.</button></td>' +
                    '</tr>'
                );
            });
        });
    }

    $('#btnBuscarTcDiferente').click(function() {
        $('a[href="#tab-tc-diferente"]').tab('show');
        buscarTcDiferente();
    });

    $(document).on('click', '.btn-recalcular-tc', function() {
        var codAsiento = $(this).data('asiento');
        var tc = $(this).data('tc');
        if (!confirm('¿Recalcular ' + codAsiento + ' con T.C. ' + tc + '?')) return;
        $.post("{{ url('/ajax-auditoria-asientos-descuadrados-recalcular-tc') }}", {
            _token: "{{ csrf_token() }}",
            cod_asiento: codAsiento,
            tc_sunat: tc
        }, function(res) {
            alert(res.msg);
            buscarTcDiferente();
        });
    });

    buscar();
        });
    });

    function buscarComprasSinAsiento() {
        var tbody = $('#tablaComprasSinAsiento tbody');
        tbody.html('<tr><td colspan="8" class="text-center">Cargando...</td></tr>');
        $.post("{{ url('/ajax-auditoria-asientos-descuadrados-compras-sin-asiento') }}", {
            _token: "{{ csrf_token() }}",
            anio: $('#anio').val(),
            mes_ini: $('#mes_ini').val(),
            mes_fin: $('#mes_fin').val()
        }, function(res) {
            tbody.empty();
            if (!res.documentos || res.documentos.length === 0) {
                tbody.html('<tr><td colspan="8" class="text-center text-success">No se encontraron compras sin asiento en el rango seleccionado.</td></tr>');
                return;
            }
            res.documentos.forEach(function(d) {
                var estado = '<span class="label label-warning">Inactivo (' + d.ASIENTO_INACTIVO + ')</span> ' +
                    '<button class="btn btn-xs btn-success btn-reactivar" data-asiento="' + d.ASIENTO_INACTIVO + '">Reactivar</button>';
                tbody.append(
                    '<tr>' +
                    '<td>' + d.PERIODO_NOMBRE + '</td>' +
                    '<td>' + d.FEC_EMISION + '</td>' +
                    '<td>' + d.COD_DOCUMENTO_CTBLE + '</td>' +
                    '<td>' + (d.NRO_SERIE || '') + '-' + (d.NRO_DOC || '') + '</td>' +
                    '<td>' + (d.TXT_EMPR_EMISOR || '') + '</td>' +
                    '<td class="text-right">' + parseFloat(d.CAN_TOTAL || 0).toFixed(2) + '</td>' +
                    '<td>' + (d.TXT_GLOSA || '') + '</td>' +
                    '<td>' + estado + '</td>' +
                    '</tr>'
                );
            });
        });
    }

    $('#buscarComprasSinAsiento').on('keyup', function() {
        var val = $(this).val().toLowerCase();
        $('#tablaComprasSinAsiento tbody tr').filter(function() {
            $(this).toggle($(this).text().toLowerCase().indexOf(val) > -1);
        });
    });

    $('#btnBuscarComprasSinAsiento').click(function() {
        $('a[href="#tab-compras-sin-asiento"]').tab('show');
        buscarComprasSinAsiento();
    });

    $(document).on('click', '.btn-reactivar', function() {
        var codAsiento = $(this).data('asiento');
        if (!confirm('¿Reactivar el asiento ' + codAsiento + ' y sus movimientos (COD_ESTADO = 1)?')) return;
        $.post("{{ url('/ajax-auditoria-asientos-descuadrados-reactivar') }}", {
            _token: "{{ csrf_token() }}",
            cod_asiento: codAsiento
        }, function(res) {
            alert(res.msg);
            buscarComprasSinAsiento();
        });
    });

    function buscarTcDiferente() {
        var tbody = $('#tablaTcDiferente tbody');
        tbody.html('<tr><td colspan="9" class="text-center">Cargando...</td></tr>');
        $.post("{{ url('/ajax-auditoria-asientos-descuadrados-tc-diferente') }}", {
            _token: "{{ csrf_token() }}",
            anio: $('#anio').val(),
            mes_ini: $('#mes_ini').val(),
            mes_fin: $('#mes_fin').val()
        }, function(res) {
            tbody.empty();
            if (!res.asientos || res.asientos.length === 0) {
                tbody.html('<tr><td colspan="9" class="text-center text-success">No se encontraron diferencias de Tipo de Cambio.</td></tr>');
                return;
            }
            res.asientos.forEach(function(a) {
                tbody.append(
                    '<tr>' +
                    '<td>' + a.PERIODO_NOMBRE + '</td>' +
                    '<td>' + a.FEC_ASIENTO + '</td>' +
                    '<td>' + a.COD_ASIENTO + '</td>' +
                    '<td>' + (a.NRO_SERIE || '') + '-' + (a.NRO_DOC || '') + '</td>' +
                    '<td>' + (a.TXT_GLOSA || '') + '</td>' +
                    '<td class="text-right">' + parseFloat(a.TC_ASIENTO).toFixed(4) + '</td>' +
                    '<td class="text-right"><strong>' + parseFloat(a.TC_SUNAT).toFixed(4) + '</strong></td>' +
                    '<td class="text-right">' + parseFloat(a.CAN_TOTAL_DEBE || 0).toFixed(2) + '</td>' +
                    '<td class="text-center"><button class="btn btn-xs btn-info btn-recalcular-tc" data-asiento="' + a.COD_ASIENTO + '" data-tc="' + a.TC_SUNAT + '">Recalcular T.C.</button></td>' +
                    '</tr>'
                );
            });
        });
    }

    $('#btnBuscarTcDiferente').click(function() {
        $('a[href="#tab-tc-diferente"]').tab('show');
        buscarTcDiferente();
    });

    $(document).on('click', '.btn-recalcular-tc', function() {
        var codAsiento = $(this).data('asiento');
        var tc = $(this).data('tc');
        if (!confirm('¿Recalcular ' + codAsiento + ' con T.C. ' + tc + '?')) return;
        $.post("{{ url('/ajax-auditoria-asientos-descuadrados-recalcular-tc') }}", {
            _token: "{{ csrf_token() }}",
            cod_asiento: codAsiento,
            tc_sunat: tc
        }, function(res) {
            alert(res.msg);
            buscarTcDiferente();
        });
    });

    buscar();
});
</script>
@stop
