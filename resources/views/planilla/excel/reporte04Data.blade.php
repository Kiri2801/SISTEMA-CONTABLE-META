<html>
  <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
  {!! Html::style('public/css/excel/excelplame.css?v='.$version) !!}
    <!-- titulo -->
    <table>
        <tr><td colspan="63">&nbsp;</td></tr>
        <tr><td colspan="8">&nbsp;</td><td colspan="24">INGRESOS DE PERSONAL ACTIVO, DECLARADOS BAJO PLAME ( S/ )</td><td colspan="6">INGRESOS DE PERSONAL LIQUIDADO,DECLARADO BAJO PLAME ( S/ )</td><td>&nbsp;</td><td colspan="18">DESCUENTOS DECLARADOS BAJO  PLAME (-  S/ )</td><td>&nbsp;</td><td>&nbsp;</td><td colspan="5">&nbsp;</td></tr>
        <tr>
          <td class="borderTable">PERIODO</td>
          <td class="borderTable">APELLIDOS Y NOMBRES</td>
          <td class="borderTable">DNI</td>
          <td class="borderTable">FECHA INGRESO</td>
          <td class="borderTable">FECHA CESE</td>   
          <td class="borderTable">CARGO</td>
          <td class="borderTable">DIAS VACACIONES</td>
          <td class="borderTable">REMUNERACIÓN BÁSICA</td>  
          <td class="borderTable">REMUNERACIÓN PLAME</td>        
          <td class="borderTable">ASIGNACIÓN FAMILIAR</td>

          <td class="borderTable">25%</td>
          <td class="borderTable">35%</td>
          <td class="borderTable">HORARIO NOCTURNO</td>
          <td class="borderTable">REINTEGRO</td>
          <td class="borderTable">LICENCIA CON GOCE</td>
          <td class="borderTable">FERIADO</td>
          <td class="borderTable">SUBSIDIO MATERINIDAD</td>
          <td class="borderTable">SUBSIDIO INCAPACIDAD</td>
          <td class="borderTable">VACACIONES</td>
          <td class="borderTable">MOVILIDAD / COND.TRAB</td>

          <td class="borderTable">REFRIGERIO</td>
          <td class="borderTable">BONIF INAFECTA</td>
          <td class="borderTable">OBSEQUIO</td>
          <td class="borderTable">BONIF REGULAR</td>
          <td class="borderTable">BONIF AFECTA</td>
          <td class="borderTable">COMISIONES</td>
          <td class="borderTable">PRÉSTAMOS</td>
          <td class="borderTable">GRATIFICACIONES</td>
          <td class="borderTable">BONIF GRATIFICACIÓN</td>
          <td class="borderTable">CTS</td>

          <td class="borderTable">UTILIDADES</td>
          <td class="borderTable">CANT GRACIOSA</td>
          <td class="borderTable">REMUNERACIÓN</td>
          <td class="borderTable">VACACIONES TRUNCAS</td>
          <td class="borderTable">VACACIONES</td>
          <td class="borderTable">CTS TRUNCAS</td>
          <td class="borderTable">GRATIFICACIONES TRUNCAS</td>
          <td class="borderTable">BONIFICACIONES TRUNCAS</td>
          <td class="borderTable">TOTAL REM. PERIODO</td>
          <td class="borderTable">ONP</td>

          <td class="borderTable">AFP</td>
          <td class="borderTable">AFP A.O.</td>
          <td class="borderTable">AFP C.V.</td>
          <td class="borderTable">AFP P.S.</td>
          <td class="borderTable">RENTA 5TA</td>
          <td class="borderTable">RETENCIÓN JUDICIAL</td>
          <td class="borderTable">BAN BIF</td>
          <td class="borderTable">ESSALUD VIDA</td>
          <td class="borderTable">EPS</td>
          <td class="borderTable">ONCOSALUD</td>

          <td class="borderTable">OTROS DSCTOS</td>
          <td class="borderTable">CONVENIO COMEDOR</td>
          <td class="borderTable">SEGURO RIMAC</td>
          <td class="borderTable">PRÉSTAMOS</td>
          <td class="borderTable">CANASTA</td>
          <td class="borderTable">ADELANTOS</td>
          <td class="borderTable">INASISTENCIAS</td>
          <td class="borderTable">TOTAL DEDUCCIÓN</td>
          <td class="borderTable">NETO</td>
          <td class="borderTable">ESSALUD 9%</td>
          
          <td class="borderTable">SENATI 0.75%</td>
          <td class="borderTable">SALUD</td>
          <td class="borderTable">PENSIONES</td>
          <td class="borderTable">VIDA LEY</td>


        </tr>

      <tbody>
        <?php
            $totales_planilla = [0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0];
            $totales_liquidacion = [0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0];
        ?>
        @foreach($datosplanilla as $index => $item) 
            <tr>
                <?php 
                    $totales_planilla[0]+= $item->I;
                    $totales_planilla[1]+= $item->J;
                    $totales_planilla[2]+= $item->K;
                    $totales_planilla[3]+= $item->L;
                    $totales_planilla[4]+= $item->M;
                    $totales_planilla[5]+= $item->N;
                    $totales_planilla[6]+= $item->O;
                    $totales_planilla[7]+= $item->P;
                    $totales_planilla[8]+= $item->Q;
                    $totales_planilla[9]+= $item->R;
                    $totales_planilla[10]+= $item->S;
                    $totales_planilla[11]+= $item->T;
                    $totales_planilla[12]+= $item->U;
                    $totales_planilla[13]+= $item->V;
                    $totales_planilla[14]+= $item->W;
                    $totales_planilla[15]+= $item->X;
                    $totales_planilla[16]+= $item->Y;
                    $totales_planilla[17]+= $item->Z;


                    $totales_planilla[18]+= $item->AA;
                    $totales_planilla[19]+= $item->AB;
                    $totales_planilla[20]+= $item->AC;
                    $totales_planilla[21]+= $item->AD;
                    $totales_planilla[22]+= $item->AD2;
                    $totales_planilla[23]+= $item->AE;
                    $totales_planilla[24]+= $item->AF;
                    $totales_planilla[25]+= $item->AG;
                    $totales_planilla[26]+= $item->AH;
                    $totales_planilla[27]+= $item->AJ;
                    $totales_planilla[28]+= $item->AI;
                    $totales_planilla[29]+= $item->AK;
                    $totales_planilla[30]+= $item->AL;
                    $totales_planilla[31]+= $item->AM;
                    $totales_planilla[32]+= $item->AO;
                    $totales_planilla[33]+= $item->AP;
                    $totales_planilla[34]+= $item->AQ;
                    $totales_planilla[35]+= $item->AR;
                    $totales_planilla[36]+= $item->AS;
                    $totales_planilla[37]+= $item->AT;
                    $totales_planilla[38]+= $item->AU;
                    $totales_planilla[39]+= $item->AV;
                    $totales_planilla[40]+= $item->AW;
                    $totales_planilla[41]+= $item->AX;
                    $totales_planilla[42]+= $item->AY;
                    $totales_planilla[43]+= $item->AY2;
                    $totales_planilla[44]+= $item->AZ;
                    $totales_planilla[45]+= $item->BA;
                    $totales_planilla[46]+= $item->BB;
                    $totales_planilla[47]+= $item->BC;
                    $totales_planilla[48]+= $item->BD;
                    $totales_planilla[49]+= $item->BE;
                    $totales_planilla[50]+= $item->BF;
                    $totales_planilla[51]+= $item->BG;
                    $totales_planilla[52]+= $item->BH;
                    $totales_planilla[53]+= $item->BI;
                    $totales_planilla[54]+= $item->BJ;
                ?>
                <td class="borderTable">{{$item->A}}</td>
                <td class="borderTable">{{$item->B}}</td>
                <td class="borderTable">{{$item->C}}</td>
                <td class="borderTable">{{$item->D}}</td>
                <td class="borderTable">{{$item->E}}</td>
                <td class="borderTable">{{$item->F}}</td>
                <td class="borderTable">{{$item->G}}</td>
                <td class="borderTable">{{$item->H}}</td>
                <td class="borderTable">{{$item->I}}</td>
                <td class="borderTable">{{$item->J}}</td>

                <td class="borderTable">{{$item->K}}</td>
                <td class="borderTable">{{$item->L}}</td>
                <td class="borderTable">{{$item->M}}</td>
                <td class="borderTable">{{$item->N}}</td>
                <td class="borderTable">{{$item->O}}</td>
                <td class="borderTable">{{$item->P}}</td>
                <td class="borderTable">{{$item->Q}}</td>
                <td class="borderTable">{{$item->R}}</td>
                <td class="borderTable">{{$item->S}}</td>
                <td class="borderTable">{{$item->T}}</td>

                <td class="borderTable">{{$item->U}}</td>
                <td class="borderTable">{{$item->V}}</td>
                <td class="borderTable">{{$item->W}}</td>
                <td class="borderTable">{{$item->X}}</td>
                <td class="borderTable">{{$item->Y}}</td>
                <td class="borderTable">{{$item->Z}}</td>
                <td class="borderTable">{{$item->AA}}</td>
                <td class="borderTable">{{$item->AB}}</td>
                <td class="borderTable">{{$item->AC}}</td>
                <td class="borderTable">{{$item->AD}}</td>


                <td class="borderTable">{{$item->AD2}}</td>
                <td class="borderTable">{{$item->AE}}</td>
                <td class="borderTable">{{$item->AF}}</td>
                <td class="borderTable">{{$item->AG}}</td>
                <td class="borderTable">{{$item->AH}}</td>
                <td class="borderTable">{{$item->AI}}</td>
                <td class="borderTable">{{$item->AJ}}</td>
                <td class="borderTable">{{$item->AK}}</td>
                <td class="borderTable">{{$item->AL}}</td>
                <td class="borderTable">{{$item->AM}}</td>


                <td class="borderTable">{{$item->AN}}</td>
                <td class="borderTable">{{$item->AO}}</td>
                <td class="borderTable">{{$item->AP}}</td>
                <td class="borderTable">{{$item->AQ}}</td>
                <td class="borderTable">{{$item->AR}}</td>
                <td class="borderTable">{{$item->AS}}</td>
                <td class="borderTable">{{$item->AT}}</td>
                <td class="borderTable">{{$item->AU}}</td>
                <td class="borderTable">{{$item->AV}}</td>
                <td class="borderTable">{{$item->AW}}</td>

                <td class="borderTable">{{$item->AX}}</td>
                <td class="borderTable">{{$item->AY}}</td>
                <td class="borderTable">{{$item->AY2}}</td>
                <td class="borderTable">{{$item->AZ}}</td>
                <td class="borderTable">{{$item->BA}}</td>
                <td class="borderTable">{{$item->BB}}</td>
                <td class="borderTable">{{$item->BC}}</td>
                <td class="borderTable">{{$item->BD}}</td>
                <td class="borderTable">{{$item->BE}}</td>
                <td class="borderTable">{{$item->BF}}</td>

                <td class="borderTable">{{$item->BG}}</td>
                <td class="borderTable">{{$item->BH}}</td>
                <td class="borderTable">{{$item->BI}}</td>
                <td class="borderTable">{{$item->BJ}}</td>

            </tr> 
        @endforeach
      </tbody>

        <tr><td colspan="63">&nbsp;</td>
            
        </tr>
        <tr><td colspan="8">TOTALES PLANILLA</td>
            @for($i = 0 ; $i < count($totales_planilla) ; $i++)
                <td>{{ $totales_planilla[$i]}}</td>
                @if($i==31)
                    <td>&nbsp;</td>
                @endif
            @endfor
        </tr>
        <tr><td colspan="63">LIQUIDACIONES</td>
        <tbody>
        @foreach($datosliquidaciones as $index => $item) 
        <?php 
                    $totales_liquidacion[0]+= $item->I;
                    $totales_liquidacion[1]+= $item->J;
                    $totales_liquidacion[2]+= $item->K;
                    $totales_liquidacion[3]+= $item->L;
                    $totales_liquidacion[4]+= $item->M;
                    $totales_liquidacion[5]+= $item->N;
                    $totales_liquidacion[6]+= $item->O;
                    $totales_liquidacion[7]+= $item->P;
                    $totales_liquidacion[8]+= $item->Q;
                    $totales_liquidacion[9]+= $item->R;
                    $totales_liquidacion[10]+= $item->S;
                    $totales_liquidacion[11]+= $item->T;
                    $totales_liquidacion[12]+= $item->U;
                    $totales_liquidacion[13]+= $item->V;
                    $totales_liquidacion[14]+= $item->W;
                    $totales_liquidacion[15]+= $item->X;
                    $totales_liquidacion[16]+= $item->Y;
                    $totales_liquidacion[17]+= $item->Z;
                    $totales_liquidacion[18]+= $item->AA;
                    $totales_liquidacion[19]+= $item->AB;
                    $totales_liquidacion[20]+= $item->AC;
                    $totales_liquidacion[21]+= $item->AD;
                    $totales_liquidacion[22]+= $item->AD2;
                    $totales_liquidacion[23]+= $item->AE;
                    $totales_liquidacion[24]+= 0;
                    $totales_liquidacion[25]+= $item->AG;
                    $totales_liquidacion[26]+= $item->AH;
                    $totales_liquidacion[27]+= $item->AI;
                    $totales_liquidacion[28]+= $item->AJ;
                    $totales_liquidacion[29]+= $item->AK;
                    $totales_liquidacion[30]+= $item->AL;
                    $totales_liquidacion[31]+= $item->AM;
                    $totales_liquidacion[32]+= $item->AO;
                    $totales_liquidacion[33]+= $item->AP;
                    $totales_liquidacion[34]+= $item->AQ;
                    $totales_liquidacion[35]+= $item->AR;
                    $totales_liquidacion[36]+= $item->AS;
                    $totales_liquidacion[37]+= $item->AT;
                    $totales_liquidacion[38]+= $item->AU;
                    $totales_liquidacion[39]+= $item->AV;
                    $totales_liquidacion[40]+= $item->AW;
                    $totales_liquidacion[41]+= $item->AX;
                    $totales_liquidacion[42]+= $item->AY;
                    $totales_liquidacion[43]+= $item->AY2;
                    $totales_liquidacion[44]+= $item->AZ;
                    $totales_liquidacion[45]+= $item->BA;
                    $totales_liquidacion[46]+= $item->BB;
                    $totales_liquidacion[47]+= $item->BC;
                    $totales_liquidacion[48]+= $item->BD;
                    $totales_liquidacion[49]+= $item->BE;
                    $totales_liquidacion[50]+= $item->BF;
                    $totales_liquidacion[51]+= $item->BG;
                    $totales_liquidacion[52]+= $item->BH;
                    $totales_liquidacion[53]+= $item->BI;
                    $totales_liquidacion[54]+= $item->BJ;
                ?>
            <tr>
                <td class="borderTable">{{$item->A}}</td>
                <td class="borderTable">{{$item->B}}</td>
                <td class="borderTable">{{$item->C}}</td>
                <td class="borderTable">{{$item->D}}</td>
                <td class="borderTable">{{$item->E}}</td>
                <td class="borderTable">{{$item->F}}</td>
                <td class="borderTable">{{$item->G}}</td>
                <td class="borderTable">{{$item->H}}</td>
                <td class="borderTable">{{$item->I}}</td>
                <td class="borderTable">{{$item->J}}</td>
                <td class="borderTable">{{$item->K}}</td>
                <td class="borderTable">{{$item->L}}</td>
                <td class="borderTable">{{$item->M}}</td>
                <td class="borderTable">{{$item->N}}</td>
                <td class="borderTable">{{$item->O}}</td>
                <td class="borderTable">{{$item->P}}</td>
                <td class="borderTable">{{$item->Q}}</td>
                <td class="borderTable">{{$item->R}}</td>
                <td class="borderTable">{{$item->S}}</td>
                <td class="borderTable">{{$item->T}}</td>
                <td class="borderTable">{{$item->U}}</td>
                <td class="borderTable">{{$item->V}}</td>
                <td class="borderTable">{{$item->W}}</td>
                <td class="borderTable">{{$item->X}}</td>
                <td class="borderTable">{{$item->Y}}</td>
                <td class="borderTable">{{$item->Z}}</td>
                <td class="borderTable">{{$item->AA}}</td>
                <td class="borderTable">{{$item->AB}}</td>
                <td class="borderTable">{{$item->AC}}</td>
                <td class="borderTable">{{$item->AD}}</td>
                <td class="borderTable">{{$item->AD2}}</td>
                <td class="borderTable">{{$item->AE}}</td>

                <td class="borderTable">0.0</td>
                <td class="borderTable">{{$item->AG}}</td>
                <td class="borderTable">{{$item->AH}}</td>
                <td class="borderTable">{{$item->AI}}</td>
                <td class="borderTable">{{$item->AJ}}</td>
                <td class="borderTable">{{$item->AK}}</td>
                <td class="borderTable">{{$item->AL}}</td>
                <td class="borderTable">{{$item->AM}}</td>
                <td class="borderTable">{{$item->AN}}</td>
                <td class="borderTable">{{$item->AO}}</td>
                <td class="borderTable">{{$item->AP}}</td>
                <td class="borderTable">{{$item->AQ}}</td>
                <td class="borderTable">{{$item->AR}}</td>
                <td class="borderTable">{{$item->AS}}</td>
                <td class="borderTable">{{$item->AT}}</td>
                <td class="borderTable">{{$item->AU}}</td>
                <td class="borderTable">{{$item->AV}}</td>
                <td class="borderTable">{{$item->AW}}</td>
                <td class="borderTable">{{$item->AX}}</td>
                <td class="borderTable">{{$item->AY}}</td>
                <td class="borderTable">{{$item->AY2}}</td>
                <td class="borderTable">{{$item->AZ}}</td>

                <td class="borderTable">{{$item->BA}}</td>
                <td class="borderTable">{{$item->BB}}</td>
                <td class="borderTable">{{$item->BC}}</td>
                <td class="borderTable">{{$item->BD}}</td>
                <td class="borderTable">{{$item->BE}}</td>
                <td class="borderTable">{{$item->BF}}</td>
                <td class="borderTable">{{$item->BG}}</td>
                <td class="borderTable">{{$item->BH}}</td>
                <td class="borderTable">{{$item->BI}}</td>
                <td class="borderTable">{{$item->BJ}}</td>
            </tr> 
        @endforeach
            <tr><td colspan="8">TOTALES</td>
                @for($i = 0 ; $i < count($totales_planilla) ; $i++)
                    <td>{{ $totales_liquidacion[$i]}}</td>
                    @if($i==31)
                        <td>&nbsp;</td>
                    @endif
                @endfor
            </tr>
      </tbody>
    </table>

</html>