<div class="panel panel-default">
    <div class="tab-container">
        <ul class="nav nav-tabs">
            <!--li class="active negrita"><a href="#cnoemitido" data-toggle="tab">Lista Ventas No Emitidas</a></li-->
            <li class="active negrita"><a href="#cemitido" data-toggle="tab">Lista Ventas Emitidas</a></li>
            <!--li class="negrita"><a href="#sorden" data-toggle="tab">Lista Ventas Emitidas Sin OS</a></li>
            <li class="negrita"><a href="#corden" data-toggle="tab">Lista Reversion Ventas Sin OS</a></li-->
        </ul>

        <div class="tab-content">
            {{--<div id="cnoemitido" class="tab-pane active cont">
              @include('reporte.ajax.aventasnoemitidas')
            </div>--}}
            <div id="cemitido" class="tab-pane active cont">
                @include('reporte.ajax.aventasemitidas')
            </div>
            {{--<div id="sorden" class="tab-pane cont">
              @include('reporte.ajax.aventasemitidassinos')
            </div>
            <div id="corden" class="tab-pane cont">
              @include('reporte.ajax.aventasemitidasconos')
            </div>--}}
        </div>

    </div>
</div>

@if(isset($ajax))
    <script type="text/javascript">
        $(document).ready(function () {
            App.dataTables();
        });
    </script>
@endif







