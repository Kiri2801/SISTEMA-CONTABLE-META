<div class="row" style="margin-bottom: 10px; margin-top: 10px">
  <div class="col-xs-12 col-sm-3 col-md-3 col-lg-3 cajareporte">
    <div class="form-group">
      <label class="col-sm-12 control-label labelleft">Rango de Registros por pagina :</label>
      <div class="col-sm-12 abajocaja">
        {!! Form::select( 'paginacion', $combo_stack, $stack,
                          [
                            'class'       => 'select4 form-control control input-xs' ,
                            'id'          => 'paginacion',
                            'required'    => '',
                            'data-aw'     => '1',
                          ]) !!}
      </div>
    </div>
  </div>
</div>
<table id="ple" class="table table-striped table-borderless table-hover td-color-borde td-padding-7">
  <thead>
    <tr>
      <th>Periodo</th>
      <th>Codigo de la cuenta</th>
      <th>Descripcion de la cuenta</th>
      <th>Codido del plan</th>
      <th>Descripcion del plan de cuentas</th>
      <th>Codigo de la cuenta contable corporativa</th>
      <th>Descripcion de la cuenta contable corporativa</th>
      <th>Estado</th>
      <th>Campo libre</th>
    </tr>
  </thead>
  <tbody>
    @foreach($lista_asiento as $index => $item)
      <tr>
        <td>{{$item['periodo_01']}}</td>
        <td>{{$item['cuenta_02']}}</td>
        <td>{{$item['nombre_cuenta_03']}}</td>
        <td>{{$item['valor_04']}}</td>
        <td>{{$item['valor_05']}}</td>
        <td>{{$item['valor_06']}}</td>
        <td>{{$item['valor_07']}}</td>
        <td>{{$item['valor_08']}}</td>
        <td>{{$item['valor_09']}}</td>
      </tr>
    @endforeach
  </tbody>
</table>

@if(isset($ajax))
  <script type="text/javascript">
    $(document).ready(function(){
       App.dataTables();
    });
    $(".select4").select2(); //reasignacion de estilos de clase
  </script>
@endif
