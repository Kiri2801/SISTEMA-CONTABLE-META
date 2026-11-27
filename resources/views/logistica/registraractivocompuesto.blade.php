@extends('template_lateral')
@section('style')
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datetimepicker/css/bootstrap-datetimepicker.min.css') }}"/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/select2/css/select2.min.css') }}"/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/css/activos-fijos.css?v='.time()) }}"/>
    <style>
      .compuesto-card {
        background: #ffffff;
        border-radius: 8px;
        box-shadow: 0 2px 12px rgba(52,152,219,0.08);
        border: 1px solid #edf2f9;
        padding: 20px;
        margin-bottom: 25px;
      }
      .compuesto-header-box {
        background: linear-gradient(135deg, #1a3a5c, #2980b9);
        color: #ffffff;
        border-radius: 8px;
        padding: 18px 25px;
        margin-bottom: 20px;
      }
      .live-counter-box {
        background: #f8fafc;
        border: 2px dashed #3498db;
        border-radius: 8px;
        padding: 15px 20px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-top: 15px;
        margin-bottom: 20px;
        flex-wrap: wrap;
        gap: 15px;
      }
      .live-stat-item {
        display: flex;
        flex-direction: column;
      }
      .live-stat-label {
        font-size: 12px;
        font-weight: 600;
        color: #7f8c8d;
        text-transform: uppercase;
      }
      .live-stat-value {
        font-size: 20px;
        font-weight: 800;
        color: #1a3a5c;
      }
    </style>
@stop

@section('section')
<div class="be-content crearcupon #activos-fijos">
  <div class="main-content container-fluid">
    <div class="row">
      <div class="col-md-12">
        <div class="panel panel-default panel-border-color panel-border-color-default">
          <div class="panel-heading panel-heading-divider">
            Transferencia de Activo Compuesto / Obra
            <span class="panel-subtitle">Agrupación y consolidación de ítems de la factura en un único Activo Fijo</span>
          </div>
          <div class="panel-body">
            @if (session()->has('errorbd'))
              <div class="alert alert-danger alert-dismissible">
                {{ session('errorbd') }}
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                  <span aria-hidden="true">&times;</span>
                </button>
              </div>
            @endif

            <form method="POST" id="form_activo_compuesto" action="{{ url('/registrar-activo-compuesto/'.$idopcion.'/'.$iddocumento) }}" class="form-horizontal">
              {{ csrf_field() }}

              <!-- INFORMACIÓN DE CABECERA DEL DOCUMENTO -->
              <div class="compuesto-header-box">
                <div class="row">
                  <div class="col-md-4">
                    <span style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; opacity: 0.85;">Documento / Factura</span>
                    <h3 style="margin: 3px 0 0 0; color: #fff; font-weight: 700;">{{ $doc_cabecera->NRO_SERIE }} - {{ $doc_cabecera->NRO_DOC }}</h3>
                    <small style="opacity: 0.8;">Ref: {{ $iddocumento }}</small>
                  </div>
                  <div class="col-md-5">
                    <span style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; opacity: 0.85;">Proveedor</span>
                    <h4 style="margin: 3px 0 0 0; color: #fff; font-weight: 600;">{{ $doc_cabecera->NOM_EMPR }}</h4>
                    <small style="opacity: 0.8;">RUC: {{ $doc_cabecera->NRO_DOCUMENTO }}</small>
                  </div>
                  <div class="col-md-3 text-right">
                    <span style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; opacity: 0.85;">Fecha de Compra</span>
                    <h4 style="margin: 3px 0 0 0; color: #fff; font-weight: 600;">{{ date("d/m/Y", strtotime($doc_cabecera->FEC_EMISION)) }}</h4>
                  </div>
                </div>
              </div>

              <input type="hidden" name="hfactura" value="{{ $doc_cabecera->NRO_SERIE }}-{{ $doc_cabecera->NRO_DOC }}">
              <input type="hidden" name="hruc_empresa" value="{{ $doc_cabecera->NRO_DOCUMENTO }}">
              <input type="hidden" name="hproveedor" value="{{ $doc_cabecera->NOM_EMPR }}">
              <input type="hidden" name="hfechaemision" value="{{ $doc_cabecera->FEC_EMISION }}">
              <input type="hidden" name="coddocumentoctble" value="{{ $iddocumento }}">

              <!-- PASO 1: SELECCIÓN DE ÍTEMS CON CHECKBOXES -->
              <div class="compuesto-card">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; flex-wrap: wrap; gap: 10px;">
                  <h4 style="margin: 0; color: #1a3a5c; font-weight: 700;">
                    <i class="mdi mdi-checkbox-marked-outline" style="color: #3498db;"></i> Paso 1: Selecciona los ítems que formarán el activo
                  </h4>
                  <div>
                    <button type="button" id="btn_toggle_all" class="btn btn-xs btn-default" style="font-weight: 600;">
                      <i class="mdi mdi-checkbox-multiple-marked"></i> Marcar / Desmarcar Todos
                    </button>
                  </div>
                </div>

                <div class="table-responsive" style="max-height: 420px; overflow-y: auto; border: 1px solid #edf2f9; border-radius: 6px;">
                  <table class="table table-striped table-hover" id="tabla_items_compuestos" style="margin: 0;">
                    <thead style="background: #f4faff; color: #1a3a5c; font-weight: 700;">
                      <tr>
                        <th style="width: 45px; text-align: center;">
                          <input type="checkbox" id="check_todos" checked style="transform: scale(1.2); cursor: pointer;">
                        </th>
                        <th>CÓDIGO</th>
                        <th>DESCRIPCIÓN DEL PRODUCTO / REPUESTO</th>
                        <th style="text-align: center; width: 180px;">CANTIDADES / HISTORIAL</th>
                        <th style="text-align: center; width: 130px;">CANT. A TRANSFERIR</th>
                        <th style="text-align: right;">PRECIO UNIT.</th>
                        <th style="text-align: right;">SUBTOTAL</th>
                      </tr>
                    </thead>
                    <tbody>
                      @foreach($items_documento as $i => $it)
                        @php
                          $subtotal_item = (float)$it->CAN_PRECIO_UNIT * (float)$it->CAN_PRODUCTO;
                          $stock_factura = (float)$it->STOCK;
                          $ya_transferido = (float)$it->CONSUMIDO;
                          $disponible = (float)$it->CAN_PRODUCTO;
                        @endphp
                        <tr>
                          <td style="text-align: center; vertical-align: middle;">
                            <input type="checkbox" 
                                   name="items_seleccionados[]" 
                                   value="{{ $it->COD_PRODUCTO }}" 
                                   class="check_item_compuesto" 
                                   id="chk_{{ $it->COD_PRODUCTO }}"
                                   data-precio="{{ $it->CAN_PRECIO_UNIT }}"
                                   data-nombre="{{ $it->NOM_PRODUCTO }}"
                                   checked 
                                   style="transform: scale(1.2); cursor: pointer;">
                            <input type="hidden" name="precios[{{ $it->COD_PRODUCTO }}]" value="{{ $it->CAN_PRECIO_UNIT }}">
                            <input type="hidden" name="nombres[{{ $it->COD_PRODUCTO }}]" value="{{ $it->NOM_PRODUCTO }}">
                          </td>
                          <td style="vertical-align: middle;"><small style="font-weight: 600; color: #555;">{{ $it->COD_PRODUCTO }}</small></td>
                          <td style="vertical-align: middle;">
                            <span style="font-weight: 600; color: #2c3e50; display: block; font-size: 13px;">{{ $it->NOM_PRODUCTO }}</span>
                          </td>
                          <td style="vertical-align: middle; text-align: left; font-size: 12px; line-height: 1.5;">
                            <div style="background: #ffffff; padding: 4px 8px; border-radius: 4px; border: 1px solid #e2e8f0;">
                              <div><b style="color: #475569;">Total Factura:</b> <span class="label label-default" style="font-weight: 700;">{{ number_format($stock_factura, 0) }}</span></div>
                              @if($ya_transferido > 0)
                                <div style="margin-top: 2px;"><b style="color: #e67e22;">Ya Transferido:</b> <span class="label label-warning" style="font-weight: 700;">{{ number_format($ya_transferido, 0) }}</span></div>
                              @endif
                              <div style="margin-top: 2px;"><b style="color: #27ae60;">Disponible / Saldo:</b> <span class="label label-success" style="font-weight: 700;">{{ number_format($disponible, 0) }}</span></div>
                            </div>
                          </td>
                          <td style="text-align: center; vertical-align: middle;">
                            <div style="display: inline-block; width: 110px;">
                              <input type="number" 
                                     name="cantidades[{{ $it->COD_PRODUCTO }}]" 
                                     id="cant_{{ $it->COD_PRODUCTO }}"
                                     class="form-control input-xs text-center input_cantidad_item"
                                     style="font-weight: 700; color: #1a3a5c; border: 2px solid #3498db; background-color: #f4faff; border-radius: 4px; height: 32px; font-size: 14px;"
                                     value="{{ intval($it->CAN_PRODUCTO) }}" 
                                     min="1" 
                                     max="{{ $it->CAN_PRODUCTO }}"
                                     data-cod="{{ $it->COD_PRODUCTO }}"
                                     step="1"
                                     title="Máximo disponible: {{ intval($it->CAN_PRODUCTO) }}">
                            </div>
                          </td>
                          <td style="text-align: right; vertical-align: middle;">S/ {{ number_format($it->CAN_PRECIO_UNIT, 4) }}</td>
                          <td style="text-align: right; vertical-align: middle; font-weight: 700; color: #27ae60;">
                            <span class="subtotal_item_lbl" id="subtotal_lbl_{{ $it->COD_PRODUCTO }}">S/ {{ number_format($subtotal_item, 2) }}</span>
                          </td>
                        </tr>
                      @endforeach
                    </tbody>
                  </table>
                </div>

                <!-- CONTADOR EN VIVO -->
                <div class="live-counter-box">
                  <div class="live-stat-item">
                    <span class="live-stat-label">Ítems Seleccionados</span>
                    <span class="live-stat-value" id="lbl_items_count">0 / {{ count($items_documento) }}</span>
                  </div>
                  <div class="live-stat-item">
                    <span class="live-stat-label">Base de Cálculo Total</span>
                    <span class="live-stat-value" style="color: #27ae60;" id="lbl_monto_total">S/ 0.00</span>
                    <input type="hidden" id="basedecalculo" name="basedecalculo" value="0.00">
                  </div>
                  <div class="live-stat-item">
                    <span class="live-stat-label">Control 1/4 UIT (Ref: S/ {{ number_format($cuarto_uit, 2) }})</span>
                    <span id="badge_uit_status" style="margin-top: 4px;"></span>
                  </div>
                </div>
              </div>

              <!-- PASO 2: CLASIFICACIÓN Y DATOS DEL ACTIVO CONSOLIDADO -->
              <div class="compuesto-card">
                <h4 style="margin: 0 0 15px 0; color: #1a3a5c; font-weight: 700;">
                  <i class="mdi mdi-settings" style="color: #3498db;"></i> Paso 2: Datos del Activo Fijo Resultante
                </h4>

                <div class="row">
                  <div class="col-md-6">
                    <div class="form-group">
                      <label class="control-label" style="font-weight: 700;">Nombre del Activo Fijo Consolidado <span class="text-danger">*</span></label>
                      <input type="text" name="nomproducto" id="nomproducto" required class="form-control input-sm" 
                             value="MEJORA / MANTENIMIENTO MAYOR: {{ strlen($doc_cabecera->NOM_EMPR) > 30 ? substr($doc_cabecera->NOM_EMPR, 0, 30) : $doc_cabecera->NOM_EMPR }}"
                             placeholder="Ej. REPOTENCIACIÓN DE MONTACARGA / INSTALACIÓN DE FAJA">
                    </div>
                  </div>
                  <div class="col-md-6">
                    <div class="form-group">
                      <label class="control-label" style="font-weight: 700;">Categoría de Activo Fijo <span class="text-danger">*</span></label>
                      {!! Form::select('categoria', $combo_categoria_activo_fijo, null, [
                          'class' => 'form-control control select2',
                          'id' => 'categoria',
                          'required' => ''
                      ]) !!}
                    </div>
                  </div>
                </div>

                <div class="row" style="margin-top: 10px;">
                  <div class="col-md-6">
                    <div class="form-group">
                      <label class="control-label" style="font-weight: 700;">Activo Principal / Obra Destino <span class="text-danger">*</span></label>
                      {!! Form::select('activoprincipal', $combo_obra, null, [
                          'class' => 'form-control control select2',
                          'id' => 'activoprincipal',
                          'required' => ''
                      ]) !!}
                      <small style="color: #7f8c8d;">Selecciona la Obra matriz o la Máquina existente a la cual se sumará esta compra.</small>
                    </div>
                  </div>
                  <div class="col-md-6">
                    <div class="form-group">
                      <label class="control-label" style="font-weight: 700;">Personal Asignado / Responsable <span class="text-danger">*</span></label>
                      {!! Form::select('trab_asigna_bien', $combo_trabajadores_asignar, $select_combo_trabajadores_asignar, [
                          'class' => 'form-control control select2',
                          'id' => 'trab_asigna_bien',
                          'required' => ''
                      ]) !!}
                      <input type="hidden" name="cad_trab_asigna_bien" id="cad_trab_asigna_bien" value="{{ $nombre_responsable_oc }}">
                    </div>
                  </div>
                </div>

                <div class="row" style="margin-top: 10px;">
                  <div class="col-md-3">
                    <div class="form-group">
                      <label class="control-label" style="font-weight: 700;">Tipo de Activo</label>
                      <input type="text" class="form-control input-sm" value="COMPUESTO" readonly style="font-weight: bold; background: #eef2f7; color: #1a3a5c;">
                      <input type="hidden" name="tipoactivo" value="COMPUESTO">
                    </div>
                  </div>
                  <div class="col-md-3">
                    <div class="form-group">
                      <label class="control-label" style="font-weight: 700;">Item PLE (Código Activo)</label>
                      <input type="text" name="itemple" id="itemple" class="form-control input-sm" 
                             value="{{ $item_ple }}" placeholder="Item PLE" maxlength="15">
                      <small style="color: #7f8c8d;">Generado automáticamente.</small>
                    </div>
                  </div>
                  <div class="col-md-3">
                    <div class="form-group">
                      <label class="control-label" style="font-weight: 700;">Estado del Activo <span class="text-danger">*</span></label>
                      {!! Form::select('estado', $combo_estado_activo_fijo, 'OPERATIVO', [
                          'class' => 'form-control control select2',
                          'id' => 'estado',
                          'required' => ''
                      ]) !!}
                    </div>
                  </div>
                  <div class="col-md-3">
                    <div class="form-group">
                      <label class="control-label" style="font-weight: 700;">Estado de Conservación <span class="text-danger">*</span></label>
                      {!! Form::select('estadoconservacion', $combo_estado_conservacion_activo_fijo, null, [
                          'class' => 'form-control control select2',
                          'id' => 'estadoconservacion',
                          'required' => ''
                      ]) !!}
                    </div>
                  </div>
                </div>

                <div class="row" style="margin-top: 10px;">
                  <div class="col-md-4">
                    <div class="form-group">
                      <label class="control-label" style="font-weight: 700;">Fecha Inicio Depreciación</label>
                      <input type="date" name="fechainiciodepreciacion" id="fechainiciodepreciacion" class="form-control input-sm" placeholder="dd/mm/aaaa">
                      <small style="color: #7f8c8d;">Si es Obra o no opera, déjalo vacío.</small>
                    </div>
                  </div>
                  <div class="col-md-8">
                    <div class="form-group">
                      <label class="control-label" style="font-weight: 700;">Observación / Justificación</label>
                      <input type="text" name="observacion" id="observacion" maxlength="200" class="form-control input-sm" 
                             placeholder="Detalle o justificación de la compra compuesta">
                    </div>
                  </div>
                </div>
              </div>

              <!-- BOTONES DE ACCIÓN -->
              <div class="row" style="margin-top: 25px; margin-bottom: 20px;">
                <div class="col-md-12" style="display: flex; justify-content: flex-end; align-items: center; gap: 15px;">
                  <a href="{{ url('gestion-almacen-activos/'.$idopcion) }}" class="btn btn-default btn-lg" style="min-width: 120px;">
                    <i class="mdi mdi-arrow-left"></i> Cancelar
                  </a>
                  <button type="submit" id="btn_guardar_compuesto" class="btn btn-primary btn-lg" style="min-width: 180px; font-weight: 700;">
                    <i class="mdi mdi-check"></i> Transferir Activo Compuesto
                  </button>
                </div>
              </div>

            </form>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
@stop

@section('script')
<script src="{{ asset('public/lib/select2/js/select2.min.js') }}" type="text/javascript"></script>
<script>
  $(document).ready(function() {
    $('.select2').select2({ width: '100%' });

    var cuartoUit = {{ (float)$cuarto_uit }};
    var totalItemsCount = {{ count($items_documento) }};

    function recalcularTotales() {
      var cantSel = 0;
      var sumaTotal = 0.0;

      $('.check_item_compuesto:checked').each(function() {
        cantSel++;
        var cod = $(this).val();
        var prec = parseFloat($(this).data('precio')) || 0;
        var cant = parseFloat($('#cant_' + cod).val()) || 1;
        var subt = cant * prec;
        sumaTotal += subt;
        $('#subtotal_lbl_' + cod).text('S/ ' + subt.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
      });

      $('#lbl_items_count').text(cantSel + ' / ' + totalItemsCount);
      $('#lbl_monto_total').text('S/ ' + sumaTotal.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
      $('#basedecalculo').val(sumaTotal.toFixed(4));

      if (cantSel === 0) {
        $('#badge_uit_status').html('<span class="label label-danger" style="font-size: 11px;"><i class="mdi mdi-close-circle"></i> Ningún ítem seleccionado</span>');
        $('#btn_guardar_compuesto').prop('disabled', true);
      } else {
        $('#btn_guardar_compuesto').prop('disabled', false);
        if (sumaTotal >= cuartoUit) {
          $('#badge_uit_status').html('<span class="label label-success" style="font-size: 11px; padding: 4px 8px;"><i class="mdi mdi-check-circle"></i> Supera 1/4 UIT (Válido para Activo Fijo)</span>');
        } else {
          $('#badge_uit_status').html('<span class="label label-warning" style="font-size: 11px; padding: 4px 8px;"><i class="mdi mdi-alert"></i> Menor a 1/4 UIT (Válido solo como parte de Obra/Mejora)</span>');
        }
      }
    }

    // Cambio en las cantidades editables
    $('.input_cantidad_item').on('input change', function() {
      var max = parseFloat($(this).attr('max')) || 9999;
      var val = parseFloat($(this).val()) || 0;
      if (val > max) { $(this).val(max); }
      if (val < 1) { $(this).val(1); }
      recalcularTotales();
    });

    // Eventos de checkboxes
    $('.check_item_compuesto').on('change', function() {
      var allChecked = $('.check_item_compuesto:checked').length === $('.check_item_compuesto').length;
      $('#check_todos').prop('checked', allChecked);
      recalcularTotales();
    });

    $('#check_todos, #btn_toggle_all').on('click', function(e) {
      if ($(this).is('button')) {
        var anyUnchecked = $('.check_item_compuesto:not(:checked)').length > 0;
        $('.check_item_compuesto').prop('checked', anyUnchecked);
        $('#check_todos').prop('checked', anyUnchecked);
      } else {
        var isChecked = $(this).is(':checked');
        $('.check_item_compuesto').prop('checked', isChecked);
      }
      recalcularTotales();
    });

    $('#trab_asigna_bien').on('change', function() {
      var texto = $('#trab_asigna_bien option:selected').text();
      $('#cad_trab_asigna_bien').val(texto);
    });

    $('#form_activo_compuesto').on('submit', function(e) {
      if ($('.check_item_compuesto:checked').length === 0) {
        e.preventDefault();
        alert('Debes seleccionar al menos un ítem de la factura.');
        return false;
      }
    });

    // Cálculo inicial
    recalcularTotales();
  });
</script>
@stop
