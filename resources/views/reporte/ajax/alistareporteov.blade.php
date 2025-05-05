<div class="panel panel-default">
    <div class="tab-container">
        <ul class="nav nav-tabs">
            {{--
            <li class="active negrita"><a href="#ccomp" data-toggle="tab">Con Comprobante sin Orden Salida</a></li>
            <li class="negrita"><a href="#cpago" data-toggle="tab">Con Pago sin Orden Salida</a></li>
            <li class="negrita"><a href="#cpagocmp" data-toggle="tab">Con Pago y Comprobante sin Orden Salida</a></li>
            <li class="negrita"><a href="#cgrr" data-toggle="tab">Con Guia Remisión sin Orden Salida</a></li>
            <li class="negrita"><a href="#cos" data-toggle="tab">Con Orden Salida Sin Comprobante y Pago</a></li>
            --}}
            <li class="active negrita"><a href="#divconsincpe" data-toggle="tab">DIV Con o Sin CPE</a></li>
            <li class="negrita"><a href="#divconsincpea" data-toggle="tab">DIV Con o Sin CPE Pago</a></li>
            <li class="negrita"><a href="#ovcontraos" data-toggle="tab">OV Contra OS</a></li>
        </ul>

        <div class="tab-content">
            {{--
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

            <div id="cos" class="tab-pane cont">
              @include('reporte.ajax.alistaovossincmppago')
            </div>
            --}}

            <div id="divconsincpe" class="tab-pane active cont">
                @include('reporte.ajax.alistaovdivsinconcpe')
            </div>

            <div id="divconsincpea" class="tab-pane cont">
                @include('reporte.ajax.alistaovdivsinconcpea')
            </div>

            <div id="ovcontraos" class="tab-pane cont">
              @include('reporte.ajax.alistaovdivcontraos')
            </div>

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
