<div class="row">
    <!-- Encabezado de la Compensación Operativa -->
    <div class="col-xs-12" style="margin-bottom: 15px;">
        <div class="panel panel-default" style="background-color: #f8fafc; border-left: 4px solid #1d3a6d; margin-bottom: 0;">
            <div class="panel-body" style="padding: 12px 18px;">
                <div class="row">
                    <div class="col-xs-12 col-sm-3">
                        <span class="text-muted" style="font-size: 11px;">Asiento Operativo ERP:</span><br>
                        <strong style="font-size: 14px; color: #1d3a6d;">{{ $asiento_origen->NRO_ASIENTO }}</strong>
                        <span class="text-muted">({{ $asiento_origen->COD_ASIENTO }})</span>
                    </div>
                    <div class="col-xs-12 col-sm-2">
                        <span class="text-muted" style="font-size: 11px;">Fecha Compensación:</span><br>
                        <strong>{{ date('d/m/Y', strtotime($asiento_origen->FEC_ASIENTO)) }}</strong>
                    </div>
                    <div class="col-xs-12 col-sm-3">
                        <span class="text-muted" style="font-size: 11px;">Moneda / T. Cambio:</span><br>
                        <span class="badge @if($asiento_origen->COD_CATEGORIA_MONEDA == 'MON0000000000001') badge-success @else badge-primary @endif">
                            {{ $asiento_origen->COD_CATEGORIA_MONEDA == 'MON0000000000001' ? 'SOLES' : 'DOLARES' }}
                        </span> 
                        <span class="text-muted">(T.C. {{ number_format($asiento_origen->CAN_TIPO_CAMBIO, 3) }})</span>
                    </div>
                    <div class="col-xs-12 col-sm-4">
                        <span class="text-muted" style="font-size: 11px;">Glosa Operativa:</span><br>
                        <span style="font-size: 12px;">{{ $asiento_origen->TXT_GLOSA }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Estado del Asiento Contable WEB -->
    <div class="col-xs-12" style="margin-bottom: 15px;">
        @if($asiento_web)
            <div class="alert alert-success" style="margin-bottom: 0; padding: 10px 15px;">
                <i class="mdi mdi-check-circle" style="font-size: 18px;"></i>
                <strong>Asiento Contable WEB Generado:</strong> N° Asiento: <strong>{{ $asiento_web->NRO_ASIENTO }}</strong> | Código: <code>{{ $asiento_web->COD_ASIENTO }}</code> | Fecha: {{ date('d/m/Y', strtotime($asiento_web->FEC_ASIENTO)) }} | Estado: <span class="badge badge-success">{{ $asiento_web->TXT_CATEGORIA_ESTADO_ASIENTO }}</span>
            </div>
        @else
            <div class="alert alert-warning" style="margin-bottom: 0; padding: 10px 15px;">
                <i class="mdi mdi-alert" style="font-size: 18px;"></i>
                <strong>Pendiente de Generar Asiento Contable:</strong> Esta compensación aún no tiene un asiento registrado en el libro diario de la contabilidad web.
            </div>
        @endif
    </div>

    <!-- Tabla 1: Movimientos Operativos Registrados (CON.ASIENTO_MOVIMIENTO) -->
    <div class="col-xs-12" style="margin-bottom: 15px;">
        <h5 class="negrita" style="color: #2c3e50; margin-bottom: 8px;">
            <i class="mdi mdi-format-list-numbers text-primary"></i> 1. Documentos y Cuentas Operativas (ERP / Navasoft)
            <span class="badge badge-primary">{{ count($movimientos_origen) }} líneas</span>
        </h5>

        @php
            $sum_debe_mn = 0;
            $sum_haber_mn = 0;
        @endphp

        <div class="table-responsive">
            <table class="table table-striped table-bordered table-condensed table-hover" style="font-size: 11.5px; margin-bottom: 0;">
                <thead style="background-color: #2c3e50; color: #fff;">
                    <tr>
                        <th class="text-center" style="width: 40px;">N°</th>
                        <th class="text-center" style="width: 80px;">Cuenta</th>
                        <th style="width: 180px;">Documento / Serie</th>
                        <th>Tercero (Titular)</th>
                        <th>Glosa Movimiento</th>
                        <th class="text-right" style="width: 95px;">Debe S/</th>
                        <th class="text-right" style="width: 95px;">Haber S/</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($movimientos_origen as $mo)
                        @php
                            $sum_debe_mn += (float)$mo->CAN_DEBE_MN;
                            $sum_haber_mn += (float)$mo->CAN_HABER_MN;
                        @endphp
                        <tr>
                            <td class="text-center">{{ $mo->NRO_LINEA }}</td>
                            <td class="text-center negrita" style="color: #2980b9;">{{ $mo->TXT_CUENTA_CONTABLE }}</td>
                            <td>
                                <strong>{{ $mo->NOM_TIPO_DOC }}</strong><br>
                                <span class="label label-default" style="font-size: 10px;">{{ $mo->NRO_DOCUMENTO }}</span>
                            </td>
                            <td>
                                <strong>{{ $mo->NOM_TERCERO }}</strong><br>
                                <small class="text-muted">{{ $mo->RUC_TERCERO }}</small>
                            </td>
                            <td style="font-size: 11px;">{{ $mo->TXT_GLOSA }}</td>
                            <td class="text-right negrita">{{ number_format($mo->CAN_DEBE_MN, 2) }}</td>
                            <td class="text-right negrita">{{ number_format($mo->CAN_HABER_MN, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot style="background-color: #f1f5f9; font-weight: bold;">
                    <tr>
                        <td colspan="5" class="text-right">TOTALES COMPENSACIÓN:</td>
                        <td class="text-right text-primary">S/ {{ number_format($sum_debe_mn, 2) }}</td>
                        <td class="text-right text-success">S/ {{ number_format($sum_haber_mn, 2) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <!-- Tabla 2: Movimientos Contables Generados en WEB (si existe) -->
    @if($asiento_web && count($movimientos_web) > 0)
        <div class="col-xs-12">
            <h5 class="negrita" style="color: #2c3e50; margin-bottom: 8px;">
                <i class="mdi mdi-book-open text-success"></i> 2. Asiento Contable Diario en WEB ({{ $asiento_web->COD_ASIENTO }})
                <span class="badge badge-success">{{ count($movimientos_web) }} líneas</span>
            </h5>

            @php
                $sum_wdebe_mn = 0;
                $sum_whaber_mn = 0;
            @endphp

            <div class="table-responsive">
                <table class="table table-striped table-bordered table-condensed table-hover" style="font-size: 11.5px; margin-bottom: 0;">
                    <thead style="background-color: #1e7e34; color: #fff;">
                        <tr>
                            <th class="text-center" style="width: 40px;">N°</th>
                            <th class="text-center" style="width: 80px;">Cuenta</th>
                            <th>Descripción Cuenta Contable</th>
                            <th>Glosa Contable</th>
                            <th class="text-right" style="width: 95px;">Debe S/</th>
                            <th class="text-right" style="width: 95px;">Haber S/</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($movimientos_web as $mw)
                            @php
                                $sum_wdebe_mn += (float)$mw->CAN_DEBE_MN;
                                $sum_whaber_mn += (float)$mw->CAN_HABER_MN;
                            @endphp
                            <tr>
                                <td class="text-center">{{ $mw->NRO_LINEA }}</td>
                                <td class="text-center negrita" style="color: #155724;">{{ $mw->TXT_CUENTA_CONTABLE }}</td>
                                <td>{{ $mw->NOM_CUENTA }}</td>
                                <td style="font-size: 11px;">{{ $mw->TXT_GLOSA }}</td>
                                <td class="text-right negrita">{{ number_format($mw->CAN_DEBE_MN, 2) }}</td>
                                <td class="text-right negrita">{{ number_format($mw->CAN_HABER_MN, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot style="background-color: #f1f5f9; font-weight: bold;">
                        <tr>
                            <td colspan="4" class="text-right">TOTALES ASIENTO WEB:</td>
                            <td class="text-right text-success">S/ {{ number_format($sum_wdebe_mn, 2) }}</td>
                            <td class="text-right text-success">S/ {{ number_format($sum_whaber_mn, 2) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    @endif
</div>

