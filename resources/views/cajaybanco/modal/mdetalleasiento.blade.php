<div id="modal-detalle-asiento" class="modal-container colored-header colored-header-primary modal-effect-8">
    <div class="modal-content">
        <div class="modal-header">
            <button type="button" data-dismiss="modal" aria-hidden="true" class="close modal-close"><span class="mdi mdi-close"></span></button>
            <h3 class="modal-title">Detalle de Asiento - {{ $asiento->COD_ASIENTO }}</h3>
        </div>
        <div class="modal-body">
            <div class="row" style="margin-bottom: 15px; border-bottom: 1px solid #eee; padding-bottom: 10px;">
                <div class="col-md-6">
                    <p><strong>Tipo Asiento:</strong> {{ $asiento->TXT_CATEGORIA_TIPO_ASIENTO }}</p>
                    <p><strong>Glosa Cabecera:</strong> {{ $asiento->TXT_GLOSA }}</p>
                </div>
                <div class="col-md-6 text-right">
                     <p><strong>Moneda:</strong> {{ $asiento->TXT_CATEGORIA_MONEDA }}</p>
                     <p><strong>Referencia:</strong> {{ $asiento->TXT_REFERENCIA }}</p>
                     <p><strong>Fecha:</strong> {{ date('d-m-Y', strtotime($asiento->FEC_ASIENTO)) }}</p>
                </div>
            </div>
            <div class="scroll-modal-detalle" style="max-height: 400px; overflow-y: auto;">
                <table class="table table-condensed table-hover table-bordered">
                    <thead style="background: #34495e; color: #fff;">
                        <tr>
                            <th>Línea</th>
                            <th>Cuenta</th>
                            <th>Glosa Detalle</th>
                            <th class="text-right">Debe</th>
                            <th class="text-right">Haber</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($detalle as $item)
                            <tr>
                                <td class="text-center">{{ $item->NRO_LINEA }}</td>
                                <td>
                                    <strong>{{ $item->TXT_CUENTA_CONTABLE }}</strong><br>
                                    <small>{{ $item->COD_CUENTA_CONTABLE }}</small>
                                </td>
                                <td><small>{{ $item->TXT_GLOSA }}</small></td>
                                <td class="text-right">{{ number_format($item->CAN_DEBE_MN, 2) }}</td>
                                <td class="text-right">{{ number_format($item->CAN_HABER_MN, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot style="background: #f5f5f5; font-weight: bold;">
                        <tr>
                            <th colspan="3" class="text-right uppercase">Total :</th>
                            <th class="text-right">{{ number_format($asiento->CAN_TOTAL_DEBE, 2) }}</th>
                            <th class="text-right">{{ number_format($asiento->CAN_TOTAL_HABER, 2) }}</th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" data-dismiss="modal" class="btn btn-primary modal-close">Ok, Cerrar</button>
        </div>
    </div>
</div>
<div class="modal-overlay"></div>
