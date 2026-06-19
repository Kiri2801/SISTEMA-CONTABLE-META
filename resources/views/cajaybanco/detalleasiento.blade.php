@extends('template_lateral')
@section('style')
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datatables/css/dataTables.bootstrap.min.css') }} "/>
@stop
@section('section')
<div class="be-content">
    <div class="main-content container-fluid">
        <div class="row">
            <div class="col-md-12">
                <div class="panel panel-default panel-border-color panel-border-color-primary">
                    <div class="panel-heading negrita">
                        Detalle del Asiento: {{ $asiento->COD_ASIENTO }}
                        <span class="panel-subtitle">Referencia: {{ $asiento->TXT_REFERENCIA }}</span>
                    </div>
                    <div class="panel-body">
                        <div class="row">
                            <div class="col-md-6">
                                <table class="table table-bordered table-striped">
                                    <tr><th width="150">Empresa/Cliente:</th><td>{{ $asiento->TXT_EMPR_CLI }}</td></tr>
                                    <tr><th>Tipo Doc:</th><td>{{ $asiento->TXT_CATEGORIA_TIPO_DOCUMENTO }}</td></tr>
                                    <tr><th>Glosa:</th><td>{{ $asiento->TXT_GLOSA }}</td></tr>
                                </table>
                            </div>
                            <div class="col-md-6">
                                <table class="table table-bordered table-striped">
                                    <tr><th width="150">Moneda:</th><td>{{ $asiento->TXT_CATEGORIA_MONEDA }}</td></tr>
                                    <tr><th>Total Debe:</th><td class="negrita">{{ number_format($asiento->CAN_TOTAL_DEBE, 2) }}</td></tr>
                                    <tr><th>Total Haber:</th><td class="negrita">{{ number_format($asiento->CAN_TOTAL_HABER, 2) }}</td></tr>
                                </table>
                            </div>
                        </div>

                        <div class="row" style="margin-top: 20px;">
                            <div class="col-md-12">
                                <table id="table-detalle" class="table table-striped table-hover table-fw-widget">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Cuenta Contable</th>
                                            <th>Glosa Movimiento</th>
                                            <th>Debe MN</th>
                                            <th>Haber MN</th>
                                            <th>Debe ME</th>
                                            <th>Haber ME</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($lista_movimientos as $index => $item)
                                            <tr @if(substr($item->TXT_CUENTA_CONTABLE, 0, 2) == '10') class="warning" style="font-weight: bold;" @endif>
                                                <td>{{ $index + 1 }}</td>
                                                <td>{{ $item->TXT_CUENTA_CONTABLE }}</td>
                                                <td>{{ $item->TXT_GLOSA }}</td>
                                                <td class="text-right">{{ number_format($item->CAN_DEBE_MN, 2) }}</td>
                                                <td class="text-right">{{ number_format($item->CAN_HABER_MN, 2) }}</td>
                                                <td class="text-right">{{ number_format($item->CAN_DEBE_ME, 2) }}</td>
                                                <td class="text-right">{{ number_format($item->CAN_HABER_ME, 2) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                    <tfoot>
                                        <tr class="success">
                                            <th colspan="3" class="text-right">TOTALES:</th>
                                            <th class="text-right">{{ number_format($lista_movimientos->sum('CAN_DEBE_MN'), 2) }}</th>
                                            <th class="text-right">{{ number_format($lista_movimientos->sum('CAN_HABER_MN'), 2) }}</th>
                                            <th class="text-right">{{ number_format($lista_movimientos->sum('CAN_DEBE_ME'), 2) }}</th>
                                            <th class="text-right">{{ number_format($lista_movimientos->sum('CAN_HABER_ME'), 2) }}</th>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                    </div>
                    <div class="panel-footer">
                        <button type="button" onclick="window.close();" class="btn btn-default">Cerrar Pestaña</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@stop
@section('script')
    <script src="{{ asset('public/lib/datatables/js/jquery.dataTables.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/js/dataTables.bootstrap.min.js') }}" type="text/javascript"></script>
    <script type="text/javascript">
      $(document).ready(function(){
        App.init();
        $('#table-detalle').DataTable({
            "language": { "url": "//cdn.datatables.net/plug-ins/1.10.16/i18n/Spanish.json" },
            "paging": false,
            "info": false
        });
      });
    </script>
@stop
