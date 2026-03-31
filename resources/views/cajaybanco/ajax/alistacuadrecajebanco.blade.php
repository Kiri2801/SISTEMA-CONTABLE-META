@php
    $total_debe = $listadatos->sum('CAN_TOTAL_DEBE');
    $total_haber = $listadatos->sum('CAN_TOTAL_HABER');
    $contador = count($listadatos);
    
    // Suma especial: Si es OPC0000000000002 se resta del debe
    $total_egreso_debe = 0;
    $total_egreso_dolar = 0;
    foreach($listadatos as $item){
        $tipo_cambio = ($item->CAN_TIPO_CAMBIO > 0) ? $item->CAN_TIPO_CAMBIO : 1;
        $monto_dolar = $item->CAN_TOTAL_DEBE / $tipo_cambio;

        if($item->COD_CATEGORIA_TIPO_DOCUMENTO == 'OPC0000000000002'){
            $total_egreso_debe -= $item->CAN_TOTAL_DEBE;
            $total_egreso_dolar -= $monto_dolar;
        }else{
            $total_egreso_debe += $item->CAN_TOTAL_DEBE;
            $total_egreso_dolar += $monto_dolar;
        }
    }
@endphp

<div class="col-xs-12">
    <div class="panel panel-default">
        <div class="panel-body">
            
            <div class="row" style="margin-bottom: 15px;">
                <div class="col-md-12">
                    <div class="alert alert-info" style="padding: 10px; margin-bottom: 10px; font-weight: bold;">
                        <i class="mdi mdi-info"></i> Validando existencia de cuenta: <span style="color: #e67e22; font-size: 1.2em;">{{ $cuenta_banco }}</span>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="alert alert-danger" style="padding: 10px; margin-bottom: 5px;">
                        <b style="font-size: 1.0em;">Total Debe (S/):</b> 
                        <span style="font-size: 1.1em; font-weight: bold; float: right;">{{ number_format($total_egreso_debe, 2) }}</span>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="alert alert-success" style="padding: 10px; margin-bottom: 5px; background-color: #dff0d8; border-color: #d6e9c6; color: #3c763d;">
                        <b style="font-size: 1.0em;">Total Debe ($):</b> 
                        <span style="font-size: 1.1em; font-weight: bold; float: right;">{{ number_format($total_egreso_dolar, 2) }}</span>
                    </div>
                </div>                
                <div class="col-md-2 text-center">
                    <div class="alert alert-warning" style="padding: 10px; margin-bottom: 5px;">
                        <b style="font-size: 1.0em;">Cant:</b> 
                        <span style="font-size: 1.10em; font-weight: bold;">{{ $contador }}</span>
                    </div>
                </div>
                <div class="col-md-4 text-right">
                    <button type="button" class="btn btn-warning btn-xs btn_ver_diferentes_uno" data-ver="0" style="margin-bottom: 5px;">
                        <i class="mdi mdi-alert-circle-outline"></i> Diferentes a 1
                    </button>
                    <button type="button" class="btn btn-danger btn-xs btn_ver_repetidos" data-ver="0" style="margin-bottom: 5px;">
                        <i class="mdi mdi-filter-list"></i> Repetidos
                    </button>
                    <button type="button" class="btn btn-primary btn-xs btn_ver_10_16" data-ver="0" style="margin-bottom: 5px; background-color: #673ab7; border-color: #512da8;">
                        <i class="mdi mdi-layers"></i> Ver 10 y 16
                    </button>
                    <small style="display: block; color: #a5a5a5;">Doble clic para ver detalle</small>
                </div>
            </div>

            <style>
                .repetido_10_16 { background-color: #f3e5f5 !important; } /* Morado muy claro */
            </style>

            <table id="table_cuadre" class="table table-striped table-hover table-fw-widget">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>CÓDIGO ASIENTO</th>
                        <th class="text-center">VECES CUENTA</th>
                        <th class="text-center">CUENTA BANCO</th>
                        <th class="text-center">ESTADO POSICIÓN</th>
                        <th class="text-right">DIFERENCIA</th>
                        <th>EMPRESA / CLIENTE</th>
                        <th>TIPO DOCUMENTO</th>
                        <th>TOTAL DEBE</th>
                        <th>TOTAL HABER</th>
                        <th>MONEDA</th>
                        <th>REFERENCIA</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($listadatos as $index => $item)
                        @php
                            $tipo = strtoupper($item->TXT_CATEGORIA_TIPO_DOCUMENTO);
                            $posicion_ok = true;
                            $msg_posicion = "";
                            
                            // Lógica de Validación de Posición
                            if (str_contains($tipo, 'EGRESO')) {
                                if ($item->HABER_BANCO <= 0) { $posicion_ok = false; $msg_posicion = "Egreso debería estar en el Haber"; }
                            } elseif (str_contains($tipo, 'INGRESO')) {
                                if ($item->DEBE_BANCO <= 0) { $posicion_ok = false; $msg_posicion = "Ingreso debería estar en el Debe"; }
                            }

                            // Cálculo de Diferencia
                            $monto_banco = $item->DEBE_BANCO + $item->HABER_BANCO;
                            $diferencia = $monto_banco - $item->CAN_TOTAL_DEBE;
                        @endphp
                        <tr class="fila_asiento {{ $item->CANT_CUENTA_10 > 1 ? 'danger repetido' : 'normal' }} {{ $item->TIENE_CUENTA_BANCO != 1 ? 'warning_diferente' : '' }} {{ $item->CANT_10_16 > 1 ? 'repetido_10_16' : '' }}" 
                            data-id="{{ $item->COD_ASIENTO }}"
                            data-cuenta-banco="{{ $cuenta_banco }}"
                            style="cursor: pointer;">
                            <td>{{ $index + 1 }}</td>
                            <td>{{ $item->COD_ASIENTO }}</td>
                            <td class="text-center"><b>{{ $item->TIENE_CUENTA_BANCO }}</b></td>
                            <td class="text-center">
                                @if($item->TIENE_CUENTA_BANCO > 0)
                                    <div style="font-size: 0.9em; font-weight: bold;">
                                        @if($item->DEBE_BANCO > 0)
                                            <span style="color: #27ae60;">D: {{ number_format($item->DEBE_BANCO, 2) }}</span><br>
                                        @endif
                                        @if($item->HABER_BANCO > 0)
                                            <span style="color: #e74c3c;">H: {{ number_format($item->HABER_BANCO, 2) }}</span>
                                        @endif
                                    </div>
                                @else
                                    <span class="label label-danger"><i class="mdi mdi-close"></i> Sin cuenta</span>
                                @endif
                            </td>
                            <td class="text-center">
                                @if($item->TIENE_CUENTA_BANCO > 0)
                                    @if($posicion_ok)
                                        <i class="mdi mdi-check-circle" style="color: #27ae60; font-size: 1.5em;" title="Posición Correcta"></i>
                                    @else
                                        <i class="mdi mdi-alert-circle" style="color: #e67e22; font-size: 1.5em;" title="{{ $msg_posicion }}"></i>
                                    @endif
                                @else
                                    -
                                @endif
                            </td>
                            <td class="text-right">
                                <b style="{{ abs($diferencia) > 0.01 ? 'color: #e74c3c;' : 'color: #a5a5a5;' }}">
                                    {{ number_format($diferencia, 2) }}
                                </b>
                            </td>
                            <td>{{ $item->TXT_EMPR_CLI }}</td>
                            <td>{{ $item->TXT_CATEGORIA_TIPO_DOCUMENTO }}</td>
                            <td>{{ number_format($item->CAN_TOTAL_DEBE, 2) }}</td>
                            <td>{{ number_format($item->CAN_TOTAL_HABER, 2) }}</td>
                            <td>{{ $item->TXT_CATEGORIA_MONEDA }}</td>
                            <td>{{ $item->TXT_REFERENCIA }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

<script type="text/javascript">
  $(document).ready(function(){
    $('#table_cuadre').DataTable({
        "language": {
            "url": "//cdn.datatables.net/plug-ins/1.10.16/i18n/Spanish.json"
        },
        "paging": false,
        "info": false,
        "dom": 'Bfrtip',
        "buttons": [
            {
                extend: 'excelHtml5',
                text: '<i class="mdi mdi-file-excel"></i> Exportar a Excel',
                title: 'Cuadre_Caja_Banco',
                className: 'btn btn-success btn-xs',
                exportOptions: {
                    columns: [0, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12]
                }
            }
        ],
        "order": [[ 0, "asc" ]]
    });

    $(".btn_ver_diferentes_uno").on('click', function(e) {
        let ver = $(this).attr('data-ver');
        if(ver == "0") {
            $(".fila_asiento").not(".warning_diferente").hide();
            $(this).attr('data-ver', "1");
            $(this).text("Ver Todos");
            $(this).removeClass("btn-warning").addClass("btn-default");
        } else {
            $(".fila_asiento").show();
            $(this).attr('data-ver', "0");
            $(this).text("Ver Solo Diferentes a 1");
            $(this).removeClass("btn-default").addClass("btn-warning");
        }
    });

    $(".btn_ver_repetidos").on('click', function(e) {
        let ver = $(this).attr('data-ver');
        if(ver == "0") {
            $(".fila_asiento.normal").hide();
            $(this).attr('data-ver', "1");
            $(this).text("Ver Todos");
            $(this).removeClass("btn-danger").addClass("btn-default");
        } else {
            $(".fila_asiento.normal").show();
            $(this).attr('data-ver', "0");
            $(this).text("Ver Solo Repetidos");
            $(this).removeClass("btn-default").addClass("btn-danger");
        }
    });

    $(".btn_ver_10_16").on('click', function(e) {
        let ver = $(this).attr('data-ver');
        if(ver == "0") {
            $(".fila_asiento").not(".repetido_10_16").hide();
            $(this).attr('data-ver', "1");
            $(this).text("Ver Todos");
            $(this).css('background-color', '#9e9e9e').css('border-color', '#9e9e9e');
        } else {
            $(".fila_asiento").show();
            $(this).attr('data-ver', "0");
            $(this).text("Ver 10 y 16");
            $(this).css('background-color', '#673ab7').css('border-color', '#512da8');
        }
    });

  });
</script>
