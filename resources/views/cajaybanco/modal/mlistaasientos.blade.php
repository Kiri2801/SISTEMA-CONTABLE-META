<div class="modal-header">
    <button type="button" data-dismiss="modal" aria-hidden="true" class="close modal-close"><span class="mdi mdi-close"></span></button>
    <h3 class="modal-title">Listado de Asientos - {{ $nom_empresa }}</h3>
</div>
<div class="modal-body">
    <div class="scroll-modal" style="max-height: 450px; overflow-y: auto;">
        <table class="table table-striped table-hover table-fw-widget" id="table-asientos">
            <thead>
                <tr>
                    <th>Código</th>
                    <th>Fec. Asiento</th>
                    <th>Documento</th>
                    <th>Glosa</th>
                    <th class="text-right">Debe</th>
                    <th class="text-right">Haber</th>
                    <th>Acción</th>
                </tr>
            </thead>
            <tbody>
                @foreach($lista_asientos as $item)
                    <tr>
                        <td>{{ $item->COD_ASIENTO }}</td>
                        <td>{{ date('d-m-Y', strtotime($item->FEC_ASIENTO)) }}</td>
                        <td>{{ $item->TXT_CATEGORIA_TIPO_DOCUMENTO }} {{ $item->NRO_SERIE }}-{{ $item->NRO_DOC }}</td>
                        <td><small>{{ $item->TXT_GLOSA }}</small></td>
                        <td class="text-right">{{ number_format($item->CAN_TOTAL_DEBE, 2) }}</td>
                        <td class="text-right">{{ number_format($item->CAN_TOTAL_HABER, 2) }}</td>
                        <td class="text-center">
                            <button class="btn btn-default btn-sm ver-detalle-asiento" data-id="{{ $item->COD_ASIENTO }}" title="Ver Detalle">
                                <i class="mdi mdi-eye"></i>
                            </button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
<div class="modal-footer">
    <button type="button" data-dismiss="modal" class="btn btn-default modal-close">Cerrar</button>
</div>
