<div class="panel panel-default">
  <div class="tab-container">
    <ul class="nav nav-tabs">
      <li class="active"><a href="#ccomp" data-toggle="tab">Orden Venta con Comprobante sin Orden Salida</a></li>
      <li><a href="#cpago" data-toggle="tab">Orden Venta con Pago sin Orden Salida</a></li>
      <li><a href="#cpagocmp" data-toggle="tab">Orden Venta con Pago y Comprobante sin Orden Salida</a></li>
      <li><a href="#cgrr" data-toggle="tab">Orden Venta con Guia Remisión sin Orden Salida</a></li>
    </ul>

    <div class="tab-content">
      <div id="ccomp" class="tab-pane active cont">
        @include('reporte.ajax.alistaovcmpnos')
      </div>

      <div id="cpago" class="tab-pane cont">
        @include('reporte.ajax.alistaovpagonos')
      </div>

      <div id="cpagocmp" class="tab-pane cont">
        @include('reporte.ajax.alistaovpagocmpnos')
      </div>

      <div id="cgrr" class="tab-pane cont">
        @include('reporte.ajax.alistaovgrrnos')
      </div>

    </div>
    
  </div>
</div>

@if(isset($ajax))
  <script type="text/javascript">
    $(document).ready(function(){
       App.dataTables();
    });
  </script> 
@endif







