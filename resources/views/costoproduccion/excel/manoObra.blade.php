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
                    <th style="text-align: center; background-color: #ccecff">PERIODO</th> 
                    <th style="text-align: center; background-color: #ccecff">MES</th> 
                    <th style="text-align: center; background-color: #ccecff">TRABAJADOR</th> 
                    <th style="text-align: center; background-color: #ccecff">AREA</th> 
                    <th style="text-align: center; background-color: #ccecff">CARGO</th> 
                    <th style="text-align: center; background-color: #ccecff">SUELDO TOTAL</th> 
                </tr>


                @php
                    $total_sueldo = 0;
                @endphp

                @foreach($datos_mo as $item)   
                        @php
                            $total_sueldo += floatval($item["IMPORTE"] ?? 0);
                        @endphp
                        <tr>
                            <td>{{ $item["PERIODO"] ?? '' }}</td>   
                            <td>{{ $item["NRO_MES"] ?? '' }}</td>
                            <td>{{ trim(($item["AP_PAT"] ?? '') . ' ' . ($item["AP_MAT"] ?? '') . ' ' . ($item["NOMBRE"] ?? '')) }}</td>
                            <td>{{ $item["PROCESO"] ?? '' }}</td>
                            <td>{{ $item["CARGO"] ?? '' }}</td>
                            <td style="text-align: right;">{{ number_format(floatval($item["IMPORTE"] ?? 0), 4, '.', '') }}</td>
                        </tr>   
                @endforeach    
                <tr>
                    <th colspan="5" style="text-align: right; font-weight: bold; background-color: #ccecff;">TOTAL</th>
                    <th style="text-align: right; font-weight: bold; background-color: #ccecff;">{{ number_format($total_sueldo, 4, '.', '') }}</th>
                </tr>
                </tbody>
            </table>          

        </article>
    </section>
</body>
</html>