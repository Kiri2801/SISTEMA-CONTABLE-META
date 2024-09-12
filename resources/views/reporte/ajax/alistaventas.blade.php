<div class="panel panel-default">
  <div class="tab-container">
    <ul class="nav nav-tabs">
      <li class="active"><a href="#cnoemitido" data-toggle="tab">Lista Ventas No Emitidas</a></li>
      <li><a href="#cemitido" data-toggle="tab">Lista Ventas Emitidas</a></li>
    </ul>

    <div class="tab-content">
      <div id="cnoemitido" class="tab-pane active cont">
        @include('reporte.ajax.aventasnoemitidas')
      </div>


      <div id="cemitido" class="tab-pane cont">
        @include('reporte.ajax.aventasemitidas')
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







