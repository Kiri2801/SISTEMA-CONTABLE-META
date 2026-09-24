<div class="modal-header">
    <button type="button" data-dismiss="modal" aria-hidden="true" class="close modal-close">
        <span class="mdi mdi-close"></span>
    </button>
    <h4 class="modal-title">
        <strong>Asignar / Cambiar Cuenta de Gasto</strong>
    </h4>
    <span class="text-muted" style="font-size: 11px;">Actualización en <code>WEB.SERV_CONT_SERV_OSIRIS</code></span>
</div>

<div class="modal-body">
    <div class="row">
        <div class="col-xs-12">
            <div class="form-group">
                <label class="control-label negrita">Empresa:</label>
                <input type="text" class="form-control input-sm" value="{{ $nom_empr }} ({{ $cod_empr }})" disabled>
            </div>
        </div>

        <div class="col-xs-12 col-sm-4">
            <div class="form-group">
                <label class="control-label negrita">Ejercicio:</label>
                <input type="text" class="form-control input-sm" value="{{ $ejercicio }}" disabled>
            </div>
        </div>

        <div class="col-xs-12 col-sm-8">
            <div class="form-group">
                <label class="control-label negrita">Código Servicio:</label>
                <input type="text" class="form-control input-sm" value="{{ $cod_producto }}" disabled>
            </div>
        </div>

        <div class="col-xs-12">
            <div class="form-group">
                <label class="control-label negrita">Servicio:</label>
                <input type="text" class="form-control input-sm" value="{{ $servicio }}" disabled>
            </div>
        </div>

        <div class="col-xs-12">
            <div class="form-group">
                <label class="control-label negrita">Cuenta de Gasto Actual:</label>
                <div>
                    @if(!empty(trim($nro_cuenta_actual)))
                        <span class="label label-success" style="font-size: 13px; padding: 5px 10px;">
                            {{ $nro_cuenta_actual }} - {{ $nombre_cuenta_actual }}
                        </span>
                    @else
                        <span class="label label-danger" style="font-size: 13px; padding: 5px 10px;">
                            Sin Cuenta Asignada
                        </span>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-xs-12" style="margin-top: 10px;">
            <div class="form-group">
                <label class="control-label negrita" style="color: #1e508c;">
                    Seleccionar Nueva Cuenta de Gasto:
                </label>
                <select id="modal_cuenta_contable_id" name="modal_cuenta_contable_id" class="form-control select2 input-sm" style="width: 100%;">
                    <option value="">-- Sin Cuenta / Quitar Cuenta --</option>
                    @foreach($cuentas as $c)
                        <option value="{{ $c->id }}" {{ $c->nro_cuenta == $nro_cuenta_actual ? 'selected' : '' }}>
                            {{ $c->nro_cuenta }} - {{ $c->nombre }}
                        </option>
                    @endforeach
                </select>
                <span class="help-block" style="font-size: 11px;">
                    Busque por número de cuenta o descripción (cuentas de la empresa para el ejercicio {{ $ejercicio }}).
                </span>
            </div>
        </div>

        <input type="hidden" id="modal_cod_producto" value="{{ $cod_producto }}">
        <input type="hidden" id="modal_cod_empr" value="{{ $cod_empr }}">
        <input type="hidden" id="modal_ejercicio" value="{{ $ejercicio }}">
    </div>
</div>

<div class="modal-footer">
    <button type="button" data-dismiss="modal" class="btn btn-default modal-close">
        <i class="mdi mdi-close"></i> Cancelar
    </button>
    <button type="button" class="btn btn-success btn-guardar-cuenta-gasto">
        <i class="mdi mdi-check"></i> Guardar Cuenta de Gasto
    </button>
</div>

<script type="text/javascript">
    $(document).ready(function () {
        if ($.fn.select2) {
            $('#modal_cuenta_contable_id').select2({
                dropdownParent: $('#modal-cambiar-cuenta')
            });
        }
    });
</script>
