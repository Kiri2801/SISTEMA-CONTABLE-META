<html>
  <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
  {!! Html::style('public/css/excel/excelplame.css?v='.$version) !!}
    <!-- titulo -->
    <table>
        <tr><td colspan="7">CONSOLIDADO DE PENSIONES</td></tr>
        <tr>
          <td class="borderTable">CONCEPTOS</td>
          <td class="borderTable">HABITAT</td>
          <td class="borderTable">INTEGRA</td>
          <td class="borderTable">PRIMA</td>
          <td class="borderTable">PROFUTURO</td>   
          <td class="borderTable">SNP</td>
          <td class="borderTable">BASE DE CÁLCULO</td>


        </tr>
        <?php
            $totales = [0,0,0,0,0,0];
        ?>
      <tbody>
            <tr>
                <td class="borderTable">PLANILLA PROCESADA  {{ $fecha }}</td>
                <td class="borderTable">{{$pensiones[0]}}</td>
                <td class="borderTable">{{$pensiones[1]}}</td>
                <td class="borderTable">{{$pensiones[2]}}</td>
                <td class="borderTable">{{$pensiones[3]}}</td>
                <td class="borderTable">{{$pensiones[4]}}</td>
                <td class="borderTable">0.00</td>
            </tr> 
            <tr>                
                    <td class="borderTable">REINTEGRO AFP</td>
                @if($reintegros == null)
                    <td class="borderTable">0.00</td>
                    <td class="borderTable">0.00</td>
                    <td class="borderTable">0.00</td>
                    <td class="borderTable">0.00</td>
                    <td class="borderTable">0.00</td>  
                @else
                    <td class="borderTable">{{$reintegros->monto1}}</td>
                    <td class="borderTable">{{$reintegros->monto2}}</td>
                    <td class="borderTable">{{$reintegros->monto3}}</td>
                    <td class="borderTable">{{$reintegros->monto4}}</td>
                    <td class="borderTable">{{$reintegros->monto5}}</td>                  
                @endif
                    <td class="borderTable">0.00</td>
            </tr>
            <tr>
                <td class="borderTable">AJUSTE AFP - PLANILLA ERRADA</td>
                @if($ajustes == null)
                    <td class="borderTable">0.00</td>
                    <td class="borderTable">0.00</td>
                    <td class="borderTable">0.00</td>
                    <td class="borderTable">0.00</td>
                    <td class="borderTable">0.00</td>
                @else
                    <td class="borderTable">{{$ajustes->monto1}}</td>
                    <td class="borderTable">{{$ajustes->monto2}}</td>
                    <td class="borderTable">{{$ajustes->monto3}}</td>
                    <td class="borderTable">{{$ajustes->monto4}}</td>
                    <td class="borderTable">{{$ajustes->monto5}}</td>
                @endif
                <td class="borderTable">0.00</td>
            </tr>
            <tr>
                <td class="borderTable">EXCESO DE DESCUENTOS DE APORTES</td>
                @if($excesos == null)
                <td class="borderTable">0.00</td>
                <td class="borderTable">0.00</td>
                <td class="borderTable">0.00</td>
                <td class="borderTable">0.00</td>
                <td class="borderTable">0.00</td>
                @else
                    <td class="borderTable">{{$excesos->monto1}}</td>
                    <td class="borderTable">{{$excesos->monto2}}</td>
                    <td class="borderTable">{{$excesos->monto3}}</td>
                    <td class="borderTable">{{$excesos->monto4}}</td>
                    <td class="borderTable">{{$excesos->monto5}}</td>
                @endif
                <td class="borderTable">0.00</td>
            </tr> 
            <?php
                $totales[0] += $pensiones[0];
                $totales[1] += $pensiones[1];
                $totales[2] += $pensiones[2];
                $totales[3] += $pensiones[3];
                $totales[4] += $pensiones[4];
                $totales[5] += 0.0;

                if($reintegros!=null){
                    $totales[0] += $reintegros->monto1;
                    $totales[1] += $reintegros->monto2;
                    $totales[2] += $reintegros->monto3;
                    $totales[3] += $reintegros->monto4;
                    $totales[4] += $reintegros->monto5;
                }

                if($ajustes!=null){
                    $totales[0] += $ajustes->monto1;
                    $totales[1] += $ajustes->monto2;
                    $totales[2] += $ajustes->monto3;
                    $totales[3] += $ajustes->monto4;
                    $totales[4] += $ajustes->monto5;
                }

                if($excesos!=null){
                    $totales[0] += $excesos->monto1;
                    $totales[1] += $excesos->monto2;
                    $totales[2] += $excesos->monto3;
                    $totales[3] += $excesos->monto4;
                    $totales[4] += $excesos->monto5;
                }
            ?>
      </tbody>
        </tr>
        <tr><td colspan="7">LIQUIDACIONES BBSS</td></tr>

        <tbody>
        @foreach($datosliquidaciones as $index => $item) 
        
            <tr>
                <td class="borderTable">{{$item->B}}</td>                
                <td class="borderTable">{{ $item->AN == 'SPP HABITAT' ? $item->AO + $item->AP + $item->AQ : 0}}</td>
                <td class="borderTable">{{ $item->AN == 'SPP INTEGRA' ? $item->AO + $item->AP + $item->AQ : 0}}</td>
                <td class="borderTable">{{ $item->AN == 'SPP PRIMA' ? $item->AO + $item->AP + $item->AQ : 0}}</td>
                <td class="borderTable">{{ $item->AN == 'SPP PROFUTURO' ? $item->AO + $item->AP + $item->AQ : 0}}</td>
                <td class="borderTable">{{ $item->AN == 'DL 19990 - SIST NAC DE PENS - ONP' ? $item->AM : 0}}</td>
                <td class="borderTable">{{$item->AF}}</td>                
            </tr> 
            <?php
                $totales[0] += $item->AN == 'SPP HABITAT' ? $item->AO + $item->AP + $item->AQ : 0;
                $totales[1] += $item->AN == 'SPP INTEGRA' ? $item->AO + $item->AP + $item->AQ : 0;
                $totales[2] += $item->AN == 'SPP PRIMA' ? $item->AO + $item->AP + $item->AQ : 0;
                $totales[3] += $item->AN == 'SPP PROFUTURO' ? $item->AO + $item->AP + $item->AQ : 0;
                $totales[4] += $item->AN == 'DL 19990 - SIST NAC DE PENS - ONP' ? $item->AM : 0;
                $totales[5] += $item->AF;
            ?>
        @endforeach
            
            <tr>
                <td class="borderTable">TOTALES</td>                
                @for($i = 0 ; $i < count($totales) ; $i++)
                    <td>{{ $totales[$i] }}</td>
                @endfor               
            </tr> 
            <tr>
                <td colspan="7">&nbsp;</td>
            </tr>
            <tr>
                <td colspan="7">&nbsp;</td>
            </tr>
      </tbody>
    </table>

    <table>
        <tr><td colspan="8">CONSOLIDADO DE TRIBUTOS PLAME</td></tr>
        <tr>
          <td class="borderTable">CONCEPTOS</td>
          <td class="borderTable">SNP</td>
          <td class="borderTable">ESSALUD</td>
          <td class="borderTable">VIDA</td>
          <td class="borderTable">RENTA 5TA</td>   
          <td class="borderTable">RENTA 4TA</td>
          <td class="borderTable">SENATI</td>
          <td class="borderTable">BASE DE LBS</td>


        </tr>
        <?php
            $totales = [0,0,0,0,0,0,0];
        ?>
      <tbody>
            <tr>
                <td class="borderTable">PLANILLA PROCESADA {{ $fecha }}</td>
                <td class="borderTable">{{$tributos[0]}}</td>
                <td class="borderTable">{{$tributos[1]}}</td>
                <td class="borderTable">{{$tributos[2]}}</td>
                <td class="borderTable">{{$tributos[3]}}</td>
                <td class="borderTable">{{$tributos[4] +($rentacuarta == null ? 0 : $rentacuarta->monto5)}}</td>
                <td class="borderTable">{{$tributos[5]}}</td>
                <td class="borderTable">0.00</td>
            </tr> 
            <tr>
                <td class="borderTable">CRÉDITO EPS</td>
                @if($epss == null)
                    <td class="borderTable">0.00</td>
                    <td class="borderTable">0.00</td>
                    <td class="borderTable">0.00</td>
                    <td class="borderTable">0.00</td>
                    <td class="borderTable">0.00</td>
                    <td class="borderTable">0.00</td>
                @else
                    <td class="borderTable">{{$epss->monto1}}</td>
                    <td class="borderTable">{{$epss->monto2}}</td>
                    <td class="borderTable">{{$epss->monto3}}</td>
                    <td class="borderTable">{{$epss->monto4}}</td>
                    <td class="borderTable">{{$epss->monto5}}</td>   
                    <td class="borderTable">{{$epss->monto6}}</td>  
                @endif
                <td class="borderTable">0.00</td>
            </tr>
            <tr>
                <td class="borderTable">AJUSTE BONO INAFECTO</td>
                @if($inafectos == null)
                    <td class="borderTable">0.00</td>
                    <td class="borderTable">0.00</td>
                    <td class="borderTable">0.00</td>
                    <td class="borderTable">0.00</td>
                    <td class="borderTable">0.00</td>
                    <td class="borderTable">0.00</td>
                @else
                    <td class="borderTable">{{$inafectos->monto1}}</td>
                    <td class="borderTable">{{$inafectos->monto2}}</td>
                    <td class="borderTable">{{$inafectos->monto3}}</td>
                    <td class="borderTable">{{$inafectos->monto4}}</td>
                    <td class="borderTable">{{$inafectos->monto5}}</td>   
                    <td class="borderTable">{{$inafectos->monto6}}</td>  
                @endif
                <td class="borderTable">0.00</td>
            </tr>
            
            <?php
                $totales[0] += $tributos[0];
                $totales[1] += $tributos[1];
                $totales[2] += $tributos[2];
                $totales[3] += $tributos[3];
                $totales[4] += ($tributos[4] +($rentacuarta == null ? 0 : $rentacuarta->monto5));
                $totales[5] += $tributos[5];
                $totales[6] += 0.0;
                if($epss!=null){
                    $totales[0] += $epss->monto1;
                    $totales[1] += $epss->monto2;
                    $totales[2] += $epss->monto3;
                    $totales[3] += $epss->monto4;
                    $totales[4] += $epss->monto5;
                    $totales[5] += $epss->monto5;
                }

                if($inafectos!=null){
                    $totales[0] += $inafectos->monto1;
                    $totales[1] += $inafectos->monto2;
                    $totales[2] += $inafectos->monto3;
                    $totales[3] += $inafectos->monto4;
                    $totales[4] += $inafectos->monto5;
                    $totales[5] += $inafectos->monto5;
                }
            ?>
      </tbody>
        </tr>
        <tr><td colspan="8">LIQUIDACIONES BBSS</td></tr>

        <tbody>
        @foreach($datosliquidaciones as $index => $item) 
        
            <tr>
                <td class="borderTable">{{$item->B}}</td>                
                <td class="borderTable">{{ $item->AN == 'DL 19990 - SIST NAC DE PENS - ONP' ? $item->AM : 0}}</td>
                <td class="borderTable">{{ $item->BF }}</td>              
                <td class="borderTable">{{ $item->AU }}</td>
                <td class="borderTable">{{ $item->AR }}</td>
                <td class="borderTable">0.0</td>
                <td class="borderTable">{{ $item->BG }}</td>
                <td class="borderTable">{{ $item->AF }}</td>
            </tr> 
            <?php
                $totales[0] += $item->AN == 'DL 19990 - SIST NAC DE PENS - ONP' ? $item->AM : 0;
                $totales[1] += $item->BF;
                $totales[2] += $item->AU;
                $totales[3] += $item->AR;
                $totales[4] += 0;
                $totales[5] += $item->BG;
                $totales[6] += $item->AF;
            ?>
        @endforeach
            
            <tr>
                <td class="borderTable">TOTAL PROVISIONADO</td>                
                @for($i = 0 ; $i < count($totales) ; $i++)
                    <td>{{ $totales[$i] }}</td>
                @endfor               
            </tr> 
            <tr>
                <td colspan="8">&nbsp;</td>
            </tr>
            <tr>
                <td colspan="8">&nbsp;</td>
            </tr>
      </tbody>
    </table>

</html>