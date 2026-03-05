<!DOCTYPE html>
<html lang="es">

<head>
  <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
  <link rel="icon" type="image/x-icon" href="{{ asset('public/favicon.ico') }}"> 
</head>
<body>
    <section>
        <article>
            <table id="tablereporte" class="table table-striped table-hover table-fw-widget">         
                <tbody>  

                    <tr>
                        <th ></th> 
                        <th></th> 
                        @foreach($columnas as $col)    
                            <th style="text-align: center; background-color: #8eaadb;">{{ $col['fecha'] }}</th> 
                        @endforeach    
                        <th style="text-align: center; background-color: #8eaadb; font-weight: bold;">TOTAL</th>
                    </tr> 

                    <tr>
                        <th></th>
                        <th style="background-color: #8eaadb; font-weight: bold;">Detalle</th> 
                        @foreach($columnas as $col)    
                            <th style="text-align: center; background-color: #8eaadb;">{{ $col['nro_produccion'] }}</th> 
                        @endforeach    
                        <th style="text-align: center; background-color: #8eaadb;"></th>
                    </tr> 

                    @php
                        $grupos = [
                            'MPR' => ['MPR'],
                            'MNO' => ['MNO', 'MANO_OBRA'],
                            'OTROS' => ['ENE', 'EST']
                        ];
                        
                        $tiposProcesados = ['MPR', 'MNO', 'MANO_OBRA', 'ENE', 'EST'];
                        foreach($filas as $t => $detalles) {
                            if(!in_array($t, $tiposProcesados)) {
                                $grupos['OTROS'][] = $t;
                            }
                        }

                        $totales_columnas = [];
                        $total_general = 0;
                        foreach($columnas as $col_key => $col) {
                            $totales_columnas[$col_key] = 0;
                        }
                    @endphp

                    @foreach($grupos as $nombreGrupo => $tiposDelGrupo)
                        @php
                            $mostrarSubtotal = false;
                            $subtotales_columna = [];
                            $subtotal_fila_general = 0;
                            foreach($columnas as $col_key => $col) {
                                $subtotales_columna[$col_key] = 0;
                            }
                        @endphp

                        @foreach($tiposDelGrupo as $tipoFila)
                            @if(isset($filas[$tipoFila]))
                                @php $mostrarSubtotal = true; @endphp
                                @foreach($filas[$tipoFila] as $detalle => $valores)
                                    @php
                                        $total_fila = 0;
                                    @endphp
                                    <tr>
                                        <td></td>
                                        <td>{{ $detalle }}</td>
                                        @foreach($columnas as $col_key => $col)    
                                            @php
                                                $val = isset($valores[$col_key]) ? floatval($valores[$col_key]) : 0;
                                                $total_fila += $val;
                                                $subtotales_columna[$col_key] += $val;
                                                $subtotal_fila_general += $val;
                                                $totales_columnas[$col_key] += $val;
                                                $total_general += $val;
                                            @endphp
                                            <td style="text-align: right; mso-number-format:'\S\/ \#\,\#\#0\.00';">
                                                {{ number_format($val, 2, '.', '') }}
                                            </td>
                                        @endforeach   
                                        <td style="text-align: right; font-weight: bold; background-color: #e2efda; mso-number-format:'\S\/ \#\,\#\#0\.00';">
                                            {{ number_format($total_fila, 2, '.', '') }}
                                        </td>
                                    </tr>
                                @endforeach
                            @endif
                        @endforeach

                        @if($mostrarSubtotal)
                            <tr>
                                <td></td>
                                <td style="text-align: right; font-weight: bold; background-color: #fff2cc;">SUB TOTAL</td>
                                @foreach($columnas as $col_key => $col)
                                    <td style="text-align: right; font-weight: bold; background-color: #fff2cc; mso-number-format:'\S\/ \#\,\#\#0\.00';">
                                        {{ number_format($subtotales_columna[$col_key], 2, '.', '') }}
                                    </td>
                                @endforeach
                                <td style="text-align: right; font-weight: bold; background-color: #fff2cc; mso-number-format:'\S\/ \#\,\#\#0\.00';">
                                    {{ number_format($subtotal_fila_general, 2, '.', '') }}
                                </td>
                            </tr>
                        @endif
                    @endforeach

                    <tr>
                        <td></td>
                        <td style="text-align: right; font-weight: bold; background-color: #e2efda;">TOTALES</td>
                        @foreach($columnas as $col_key => $col)
                            <td style="text-align: right; font-weight: bold; background-color: #e2efda; mso-number-format:'\S\/ \#\,\#\#0\.00';">
                                {{ number_format($totales_columnas[$col_key], 2, '.', '') }}
                            </td>
                        @endforeach
                        <td style="text-align: right; font-weight: bold; background-color: #e2efda; mso-number-format:'\S\/ \#\,\#\#0\.00';">
                            {{ number_format($total_general, 2, '.', '') }}
                        </td>
                    </tr>
                </tbody>
            </table>          

        </article>
    </section>
</body>
</html>