<div class="modal-header">
    <button type="button" data-dismiss="modal" aria-hidden="true" class="close modal-close"><span
                class="mdi mdi-close"></span></button>
    <h4 class="modal-title">
        <strong>@if($ind_registro == 1)
                Registrar
            @else
                Modificar
            @endif</strong> - Categoría Servicio Contabilidad
    </h4>
</div>
<div class="modal-body">
    <div class="row regla-modal">
        <div class="col-md-12">
            <div class="form-group col-sm-12">
                <label class="col-sm-12 control-label labelleft negrita">Nombre Categoría</label>
                <div class="col-sm-12">
                    <input type="text"
                           id="nombre" name='nombre'
                           value="@if(isset($categoriaservicio)){{$categoriaservicio->NOM_CATEGORIA}}@endif"
                           placeholder="Nombre Categoría"
                           required=""
                           autocomplete="off" class="form-control input-sm" data-aw="1"/>
                </div>
            </div>
            <div class="form-group col-sm-12" style="margin-top: 5px">
                <label class="col-sm-12 control-label labelleft negrita">Activo</label>
                <div class="col-sm-12">
                    <div class="be-radio has-success inline">
                        <input type="radio" value='1' name="activo" id="rad6"
                               @if(isset($categoriaservicio)) @if($categoriaservicio->COD_ESTADO == 1) checked
                               @endif @else checked @endif >
                        <label for="rad6">Activado</label>
                    </div>
                    <div class="be-radio has-danger inline">
                        <input type="radio" value='0' name="activo" id="rad8"
                               @if(isset($categoriaservicio)) @if($categoriaservicio->COD_ESTADO == 0) checked @endif @endif >
                        <label for="rad8">Desactivado</label>
                    </div>
                </div>
            </div>
            <input type="hidden" name="ind_registro" id="ind_registro" value="{{$ind_registro}}">
            <input type="hidden" name="categoria_servicio_id" id="categoria_servicio_id"
                   value="@if(isset($categoriaservicio)){{$categoriaservicio->COD_CAT_SERV_CONT}}@endif">
        </div>
    </div>
</div>
<div class="modal-footer">
    <button type="submit" data-dismiss="modal" class="btn btn-success btn-guardar-categoria-servicio">Guardar</button>
    <!--button type="submit" data-dismiss="modal" class="btn btn-danger btn-eliminar-categoria-servicio"
            @if($ind_registro == 1) disabled @endif>Eliminar
    </button-->
</div>

@if(isset($ajax))
    <script type="text/javascript">
        $(document).ready(function () {
            App.formElements();
        });
    </script>
@endif





