<!DOCTYPE html>
<html lang="es">

<head>
  <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
  <link rel="icon" type="image/x-icon" href="{{ asset('public/favicon.ico') }}"> 
</head>
<body>
    <section>
        <article>
            @php $costoTotal = 0 @endphp

            <table id="tablereporte" class="table table-striped table-hover table-fw-widget">         
                <tbody>            
                <tr>
                    <th></th>
                    <th colspan=5 style="text-align: center;font-size: 58px;"> COSTO DE PRODUCCIÓN MAQUILA {{ $nro_prod }}</th>
                </tr>
                <tr></tr>
                <tr></tr>

                <thead>
                    <tr>
                        <th colspan=2 style="text-align: left;">Materia Prima</th>     
                        <th style="text-align:center; background-color: #A6A6A6; font-weight:bold;"> COSTO </th>    
                        <th style="text-align:center; background-color: #A6A6A6; font-weight:bold;"> CANTIDAD KG </th>   
                        <th style="text-align:center; background-color: #A6A6A6; font-weight:bold;"> TOTAL </th>  
                    </tr>               
                </thead>

                @foreach($dsData as $index => $item)    
                    @if($item['tipo_det'] == 'MPR')
                        @php 
                            $costo = 0;
                            $costo = $item['can_kg'] * $item['costo'];
                            $costoTotal += $costo;
                        @endphp
                    <tr>
                        <td></td>
                        <td style="background-color: #F2F2F2;">{{$item['NOM_PRODUCTO']}}</td>  
                        <td style="text-align:right;">{{ isset($item['costo']) ?  $item['costo'] : 0.00 }}</td> 
                        <td style="text-align:right;">{{ isset($item['can_kg']) ?  $item['can_kg'] : 0.00 }}</td>
                        <td style="text-align:right;">{{ $costo }}</td>
                    </tr>
                    @endif
                @endforeach   
   
                </tbody>
            </table>

             <br>
            <table id="tablereporte2" class="table table-striped table-hover table-fw-widget">    
                <thead>
                    <tr>
                        <th colspan=2 style="text-align: left;">Mano Obra</th>     
                    </tr>
                </thead>
            <tbody>       
                    @foreach($dsData as $index => $item)    
                        @if($item['tipo_det'] == 'MNO')
                            @php 
                                $descripcion = $item['producto_id'];
                                $can_kg = isset($item['can_kg']) ?  $item['can_kg'] : 0.00;
                                $costo = isset($item['costo']) ?  $item['costo'] : 0.00;

                                $costo = $can_kg;
                                $can_kg = "-";

                                $total = $costo;

                                $costoTotal += $total;
                            @endphp
                        <tr>
                            <td></td>
                            <td style="background-color: #F2F2F2;">{{$descripcion}}</td>  
                            <td style="text-align:right;">{{ $costo }}</td> 
                            <td style="text-align:right;">{{ $can_kg }}</td>
                            <td style="text-align:right;">{{ $total }}</td>
                        </tr>
                        @endif
                    @endforeach   
            </tbody>
        </table>

            <br>
            <table id="tablereporte2" class="table table-striped table-hover table-fw-widget">    
                <thead>
                    <tr>
                        <th colspan=2 style="text-align: left;">Costos Indirectos de Fabricación</th>     
                    </tr>
                </thead>

            <tbody>   
                    @foreach($dsData as $index => $item)    
                        @if($item['tipo'] == 'CP')
                            @if($item['tipo_det'] != 'MPR' && $item['tipo_det'] != 'MNO' && $item['tipo_det'] != 'PKG')
                                @php 
                                    $descripcion = $item['producto_id'];
                                    $total = 0;
                                    $can_kg = 0;
                                    $costo = 0;

                                    $can_kg = isset($item['can_kg']) ?  $item['can_kg'] : 0.00;
                                    $costo = isset($item['costo']) ?  $item['costo'] : 0.00;
                                    
                                    if($item['tipo_det'] == 'ENE' || $item['tipo_det'] == 'DEP' || $item['tipo_det'] == 'CSV' || $item['tipo_det'] == 'AUX' ){
                                        $costo = $can_kg;
                                        $can_kg = 1;
                                    }
                                    if($item['tipo_det'] == 'EST' || $item['tipo_det'] == 'FLE' || $item['tipo_det'] == 'FAC' ){
                                        $can_kg = 1;
                                    }

                                    

                                    $total = $can_kg * $costo;

                                    $costoTotal += $total;

                                    if($item['tipo_det'] == 'CSV'){
                                        $descripcion = $item['NOM_PRODUCTO'];
                                    }

                                    $can_kg = "-";    
                                @endphp
                            <tr>
                                <td></td>
                                <td style="background-color: #F2F2F2;">{{$descripcion}}</td>  
                                <td style="text-align:right;">{{ $costo }}</td> 
                                <td style="text-align:right;">{{ $can_kg }}</td>
                                <td style="text-align:right;">{{ $total }}</td>
                            </tr>
                            @endif
                        @endif
                    @endforeach

                <tr>
                    <th colspan=2 style="text-align: left; background-color: #A6A6A6; font-weight:bold;">TOTAL GENERAL</th>     
                    <td></td>
                    <td></td>              
                    <td style="background-color: #D9D9D9; font-weight:bold; text-align:right;">
                        {{ $costoTotal }}
                    </td>
                </tr>

            </tbody>
        </table>

        </article>
    </section>
</body>
</html>