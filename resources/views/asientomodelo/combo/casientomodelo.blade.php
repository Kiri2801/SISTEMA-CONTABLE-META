<div class="form-group">
    <label class="col-sm-12 control-label labelleft negrita">Asiento Modelo :</label>
    <div class="col-sm-12 abajocaja">
        <select name="asiento_modelo_id" id="asiento_modelo_id" class="form-control control input-xs select3" required="">
            <option value="">Seleccione un modelo</option>
            @foreach($listamodeloasiento as $item)
                <option value="{{ $item->ASIENTO_MODELO_ID }}">{{ $item->ASIENTO_MODELO_NOMBRE }}</option>
            @endforeach
        </select>
    </div>
</div>

@if(isset($ajax))
    <script type="text/javascript">
        $(".select3").select2({
            width: '100%'
        });
    </script>
@endif
