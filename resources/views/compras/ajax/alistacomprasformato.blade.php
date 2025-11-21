<div class="panel panel-default">
  <div class="tab-container">
    <ul class="nav nav-tabs">
      <li class="active negrita"><a href="#cemitido" data-toggle="tab">Emitidas</a></li>
      <!--li class="negrita"><a href="#cnoemitido" data-toggle="tab">No Emitidas</a></li-->
      <!--li><a href="#pm_dti" data-toggle="tab">Lista Documento Transporte Interno</a></li-->
    </ul>

    <div class="tab-content">
      <div id="cemitido" class="tab-pane cont active">
        @include('compras.ajax.alistacomprasformatoasiento')
      </div>
      <!--div id="cnoemitido" class="tab-pane cont">
        {{--@include('compras.ajax.alistacomprasformatoasientone')--}}
      </div-->
      <!--div id="pm_dti" class="tab-pane cont">
        {{--@include('compras.ajax.alistacomprasformatoasientopmdti')--}}
      </div-->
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







