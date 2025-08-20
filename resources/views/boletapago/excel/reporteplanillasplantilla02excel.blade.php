<html>
  <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
  {!! Html::style('public/css/excel/excel.css') !!}



  <table>
    <thead>
      <tr>
        <td colspan="80"></td>
      </tr>

      <tr>
        <td></td>
        <td></td>
        <td></td>
        <td colspan="6" class="borderTableCenter"> Reporte de planilla {{$periodo_codigo}} - {{$abreviatura_empresa}} </td>
        <td colspan="71"></td>
      </tr>

      <tr>
        <td colspan="80"></td>
      </tr>

      <tr>
        <td class="borderTable">N°</td>
        <td class="borderTable">APELLIDOS Y NOMBRES</td>
        <td class="borderTable">DNI</td>
        <td class="borderTable">FECHA. NACIM.</td>
        <td class="borderTable">FECHA. INGRESO</td>
        <td class="borderTable">SEDE</td>
        <td class="borderTable">GERENCIA</td>
        <td class="borderTable">AREA</td>
        <td class="borderTable">CARGO</td>
        <td class="borderTable">REM. BÁSICA</td>

        <!-- AGREGAR -->
        <td class="borderTable">BASE</td>
        <td class="borderTable">HORAS LABORADAS</td>
        <td class="borderTable">DÍAS NO LABOR</td>
        <td class="borderTable">LIC GOCE HABER </td>
        <td class="borderTable">LIC SIN GOCE HABER</td>
        <td class="borderTable">DÍAS DE VACAC.</td>
        <td class="borderTable">LICENCIA POR PATERNIDAD</td>
        <td class="borderTable">FALTAS</td>
        <td class="borderTable">DÍAS DE DESCA MEDICO</td>
        <td class="borderTable">SUBSIDIO MATERNIDAD</td>
        <td class="borderTable">SUBSIDIO INCAP</td>
        <td class="borderTable">SANCION DISCIPLINARIA</td>
        <td class="borderTable">Nº HR 25%</td>
        <td class="borderTable">Nº HR 35%</td>
        <td class="borderTable">H. NOCTURNO</td>
        <td class="borderTable">Nº DE FERIADO LAB.(HORAS)</td>
        <!-- AGREGAR -->

        <!-- INGRESOS -->
        @foreach($l_ingresos as $index => $item1)
          <td class="borderTable">{{$item1['descrpreporte']}}</td>
        @endforeach
        <td class="borderTable">TOTAL REM. PERIODO</td>

        <!-- APORTES TRABAJADOR -->
        <td class="borderTable">AFP - ONP</td>
        @foreach($l_aporte_tra as $index => $item2)
          <td class="borderTable">{{$item2['descrpreporte']}}</td>
        @endforeach

        <!-- DESCUENTOS -->
        @foreach($l_tr_descuento as $index => $item3)
          <td class="borderTable">{{$item3['descrpreporte']}}</td>
        @endforeach
        <td class="borderTable">TOTAL DEDUCCIÓN</td>

        <!-- NETO -->
        <td class="borderTable">NETO</td>

        <!-- APORTES EMPRESA -->
        @foreach($l_aporte_emp as $index => $item4)
          @php($porcent='')
          @if($item4['codigortps']==807)
            @php($porcent= $VALOR_PORC_SENT)
          @endif

          <td class="borderTable">{{$item4['descrpreporte']}} {{$porcent}} </td>
        @endforeach

        <td class="borderTable">CUSSP AFP</td>
        <td class="borderTable">CUENTA DE HABERES</td>
        <td class="borderTable">BANCO DE HABERES</td>
        <td class="borderTable">OBRERO Y/O EMPLEADO</td>

        <td class="borderTable">ESTADO DE PAGO</td>
        <td class="borderTable">REMUNERACIONES PACTADAS</td>

        <td class="borderTable">BASE PARA AFP</td>
        <td class="borderTable">INASISTENCIA</td>
        <td class="borderTable">REMUNERACION PLAME</td>
        <td class="borderTable">CENTRO COSTO</td>
        <td class="borderTable">CENTRO COSTO CONTABILIDAD</td>
        <td class="borderTable">CENTRO COSTO PLANILLA</td>
      </tr>

    </thead>

      @php $total_rembasica = 0.00; @endphp
      @php $total_diasbase = 0.00; @endphp
      @php $total_Hlab = 0.00; @endphp
      @php $total_diasNoLab = 0.00; @endphp
      @php $total_LGoceHaber = 0.00; @endphp
      @php $total_LSinGoceHaber = 0.00; @endphp
      @php $total_diasvac = 0.00; @endphp
      @php $total_Lparternidad = 0.00; @endphp
      @php $total_faltas = 0.00; @endphp
      @php $total_descmedico = 0.00; @endphp
      @php $total_submaternidad = 0.00; @endphp
      @php $total_subincapacidad = 0.00; @endphp
      @php $total_sancdisciplinaria = 0.00; @endphp
      @php $total_sumbaseafp  = 0.00; @endphp
      @php $total_suminasistencia  = 0.00; @endphp
      @php $total_sumremunplame  = 0.00; @endphp


    <tbody id="datosrubrostrabajador">
      @foreach($listatrabajadores as $index => $item)
        @php($total_neto=0)@endphp
        <tr>
          <td class="borderTable">{{$index + 1}}</td>
          <td class="borderTable">  
                {{$item['appat']}}
                {{$item['apmat']}} 
                {{$item['nomt']}}
          </td>
          <td class="borderTable">{{(string)strval(trim($item['trab_num_doc']))}}&nbsp;</td>
          <td class="borderTable">{{$item['fechanacimiento']}} </td>
          <td class="borderTable">{{$item['fechaingreso']}} </td>
          <td class="borderTable">{{$item['dlab_centro']}}</td>
          <td class="borderTable">{{$item['dlab_gerencia']}}</td>
          <td class="borderTable">{{$item['dlab_area']}} </td>
          <td class="borderTable">{{$item['dlab_nomb_cargo']}} </td>
          <td class="borderTable">{{number_format($item['remuneracion'], 2, '.', '')}}</td>


          <!-- LIC GOCE HABER  -->
          @php
            $id_buscar06  =   $item['planilla_id'].'-'.$item['trabajador_id'].'-'.'26';
            $key06        =   array_search($id_buscar06, array_column($datosListaResumTrab, 'id_buscar'));
          @endphp

          @if($key06===false)
            @php $importepla06  =   0.00; @endphp  
          @else
            @php $importepla06  = $datosListaResumTrab[$key06]['cantdias']; @endphp 
          @endif
          
          <!-- LIC SIN GOCE HABER -->
          @php
            $id_buscar07 =   $item['planilla_id'].'-'.$item['trabajador_id'].'-'.'05';
            $key07       =   array_search($id_buscar07, array_column($datosListaResumTrab, 'id_buscar'));
          @endphp

          @if($key07===false)
            @php $importepla07  =   0.00; @endphp  
          @else
            @php $importepla07  = $datosListaResumTrab[$key07]['cantdias']; @endphp 
          @endif

          <!-- DÍAS DE VACAC. -->
          @php
            $id_buscar08 =   $item['planilla_id'].'-'.$item['trabajador_id'].'-'."23";
            $key08       =   array_search($id_buscar08, array_column($datosListaResumTrab, 'id_buscar'));
          @endphp

          @if($key08===false)
            @php $importepla08  =   0.00; @endphp  
          @else
            @php $importepla08  = $datosListaResumTrab[$key08]['cantdias']; @endphp 
          @endif

          <!-- LICENCIA POR PATERNIDAD -->
          @php
            $id_buscar09 =   $item['planilla_id'].'-'.$item['trabajador_id'].'-'.'28';
            $key09       =   array_search($id_buscar09, array_column($datosListaResumTrab, 'id_buscar'));
          @endphp

          @if($key09===false)
            @php $importepla09  =   0.00; @endphp  
          @else
            @php $importepla09  = $datosListaResumTrab[$key09]['cantdias']; @endphp 
          @endif
          
          <!-- FALTAS -->
          @php
            $id_buscar10 =   $item['planilla_id'].'-'.$item['trabajador_id'].'-'.'07';
            $key10       =   array_search($id_buscar10, array_column($datosListaResumTrab, 'id_buscar'));
          @endphp

          @if($key10===false)
            @php $importepla10  =   0.00; @endphp  
          @else
            @php $importepla10  = $datosListaResumTrab[$key10]['cantdias']; @endphp 
          @endif
          
          <!-- DÍAS DE DESCA MEDICO -->
          @php
            $id_buscar11 =   $item['planilla_id'].'-'.$item['trabajador_id'].'-'.'20';
            $key11       =   array_search($id_buscar11, array_column($datosListaResumTrab, 'id_buscar'));
          @endphp

          @if($key11===false)
            @php $importepla11  =   0.00; @endphp  
          @else
            @php $importepla11  = $datosListaResumTrab[$key11]['cantdias']; @endphp 
          @endif
          
          <!-- SUBSIDIO MATERNIDAD -->
          @php
            $id_buscar12 =   $item['planilla_id'].'-'.$item['trabajador_id'].'-'.'22';
            $key12       =   array_search($id_buscar12, array_column($datosListaResumTrab, 'id_buscar'));
          @endphp

          @if($key12===false)
            @php $importepla12  =   0.00; @endphp  
          @else
            @php $importepla12  = $datosListaResumTrab[$key12]['cantdias']; @endphp 
          @endif

          <!-- SUBSIDIO INCAP -->
          @php
            $id_buscar13 =   $item['planilla_id'].'-'.$item['trabajador_id'].'-'.'21';
            $key13       =   array_search($id_buscar13, array_column($datosListaResumTrab, 'id_buscar'));
          @endphp

          @if($key13===false)
            @php $importepla13  =   0.00; @endphp  
          @else
            @php $importepla13  = $datosListaResumTrab[$key13]['cantdias']; @endphp 
          @endif
          
          <!-- SANCION DISCIPLINARIA -->
          @php
            $id_buscar14 =   $item['planilla_id'].'-'.$item['trabajador_id'].'-'.'01';
            $key14       =   array_search($id_buscar14, array_column($datosListaResumTrab, 'id_buscar'));
          @endphp

          @if($key14===false)
            @php $importepla14  =   0.00; @endphp  
          @else
            @php $importepla14  = $datosListaResumTrab[$key14]['cantdias']; @endphp 
          @endif
          
          @php $sumdiasNoLab  =   0.00; @endphp
          @php $sumdiasNoLab  =   $importepla06 + $importepla07 + $importepla08 + $importepla09 + $importepla10 + $importepla11 + $importepla12 + $importepla13 + $importepla14 ; @endphp



          <!-- BASE -->
          <td class="borderTable">{{$item['jlab_basedias']}}</td>

          <!-- HORAS LABORADAS -->
          <td class="borderTable">{{$item['jlab_horas_lab']}}</td>


          <!-- DÍAS NO LABOR -->
          <td class="borderTable">{{$sumdiasNoLab}}</td>

          <!-- LIC GOCE HABER  -->
          <td class="borderTable">{{$importepla06}}</td>
          <!-- LIC SIN GOCE HABER -->
          <td class="borderTable">{{$importepla07}}</td>
          <!-- DÍAS DE VACAC. -->
          <td class="borderTable">{{$importepla08}}</td>
          <!-- LICENCIA POR PATERNIDAD -->
          <td class="borderTable">{{$importepla09}}</td>
          <!-- FALTAS -->
          <td class="borderTable">{{$importepla10}}</td>
          <!-- DÍAS DE DESCA MEDICO -->
          <td class="borderTable">{{$importepla11}}</td>
          <!-- SUBSIDIO MATERNIDAD -->
          <td class="borderTable">{{$importepla12}}</td>
          <!-- SUBSIDIO INCAP -->
          <td class="borderTable">{{$importepla13}}</td>
          <!-- SANCION DISCIPLINARIA -->
          <td class="borderTable">{{$importepla14}}</td>


          <!-- HORAS EXTRAS -->
          @php
            $id_buscar19 =   $item['planilla_id'].'-'.$item['trabajador_id'];
            $key19       =   array_search($id_buscar19, array_column($datosListaHExtrasTrab, 'id_buscar'));
          @endphp

          @if($key19===false)
            @php $cantHE25  =   0.00; @endphp
            @php $cantHE35  =   0.00; @endphp
            @php $cantHENT  =   0.00; @endphp
            @php $cantHEFE  =   0.00; @endphp
          @else
            @php 
              $var_cantHE25 = $datosListaHExtrasTrab[$key19]['HE25']; 
              $cantHE25     = ($var_cantHE25 / 60) ;
              @endphp
            @php 
              $var_cantHE35  = $datosListaHExtrasTrab[$key19]['HE35']; 
              $cantHE35      = ($var_cantHE35 / 60) ;
              @endphp
            @php 
              $var_cantHENT  = $datosListaHExtrasTrab[$key19]['HNOCT']; 
              $cantHENT      = ($var_cantHENT / 60) ;
              @endphp
            @php 
              $var_cantHEFE  = $datosListaHExtrasTrab[$key19]['HFER']; 
              $cantHEFE      = ($var_cantHEFE / 60) ;
              @endphp
          @endif

          <!-- Nº HR 25% -->
          <td class="borderTable">{{number_format($cantHE25, 2, '.', '')}}</td>
          <!-- Nº HR 35% -->
          <td class="borderTable">{{number_format($cantHE35, 2, '.', '')}}</td>
          <!-- H. NOCTURNO -->
          <td class="borderTable">{{number_format($cantHENT, 2, '.', '')}}</td>
          <!-- Nº DE FERIADO LAB.(HORAS) -->
          <td class="borderTable">{{number_format($cantHEFE, 2, '.', '')}}</td>


          <!-- INGRESOS - INICIO -->
          @php $sumimporteingr  =   0.00; @endphp
          @php $importepla121  =   0.00; @endphp 

          @foreach($l_ingresos as $index => $item2)
            @php
              $id_buscar =   $item['planilla_id'].'-'.$item['trabajador_id'].'-'.$item2['id'];
              $key       =   array_search($id_buscar, array_column($datosListaTrabPla, 'id_buscar'));
            @endphp

            @if($key===false)
              @php $importepla  =   0.00; @endphp  
            @else
              @php  $importepla  = $datosListaTrabPla[$key]['rubmonto']; @endphp
            @endif

            <td class="borderTable">
              {{number_format($importepla, 2, '.', '')}}
            </td>

            @php $sumimporteingr  =  $sumimporteingr + $importepla; @endphp

             
            @if($item2['codigortps']==='121')
              @php  $importepla121  = $importepla121 + $importepla; @endphp
            @endif

          @endforeach

          <td class="borderTable">
            {{number_format($sumimporteingr, 2, '.', '')}}
          </td>
          <!-- INGRESOS - FIN -->

          <!-- Aportación del Trabajador - INICIO -->
          @php $sumtotalaporte  =   0.00; @endphp

          @php $regpensionarioafp = ''; @endphp
          @if($item['dlab_reg_pension_id']==='PRMAECEN000000000001') <!--ONP-->
            @php $regpensionarioafp = ''; @endphp
          @else
            @if($item['dlab_emp_seg_mixt']==1)
              @php $regpensionarioafp = 'MIXTA'; @endphp
            @else
              @php $regpensionarioafp = 'FLUJO'; @endphp
            @endif
          @endif

          <td class="borderTable">{{$item['dlab_reg_pension']}} {{$regpensionarioafp}} </td>
          @foreach($l_aporte_tra as $index => $item3)
            @php
              $id_buscar =   $item['planilla_id'].'-'.$item['trabajador_id'].'-'.$item3['id'];
              $key       =   array_search($id_buscar, array_column($datosListaTrabPla, 'id_buscar'));
            @endphp

            @if($key===false)
              @php $importepla02  =   0.00; @endphp  
            @else
              @php  $importepla02  = $datosListaTrabPla[$key]['rubmonto']; @endphp 
            @endif

            <td class="borderTable">
              {{number_format($importepla02, 2, '.', '')}}
            </td>

            @php $sumtotalaporte  =  $sumtotalaporte + $importepla02; @endphp
          @endforeach
          <!-- Aportación del Trabajador - FIN -->

          <!-- Descuento - INICIO -->
          @php $sumtotaldeduc  =   0.00; @endphp
          @foreach($l_tr_descuento as $index => $item4)
            @php
              $id_buscar =   $item['planilla_id'].'-'.$item['trabajador_id'].'-'.$item4['id'];
              $key       =   array_search($id_buscar, array_column($datosListaTrabPla, 'id_buscar'));
            @endphp

            @if($key===false)
              @php $importepla03  =   0.00; @endphp  
            @else
              @php  $importepla03  = $datosListaTrabPla[$key]['rubmonto']; @endphp 
            @endif

          <td class="borderTable">
            {{number_format($importepla03, 2, '.', '')}}
          </td>

          @php $sumtotaldeduc  =  $sumtotaldeduc + $importepla03; @endphp
          @endforeach

          @php $sumtotalAportededuc  =   $sumtotalaporte + $sumtotaldeduc; @endphp
          <td class="borderTable">
            {{number_format($sumtotalAportededuc, 2, '.', '')}}
          </td>
          <!-- Descuento - FIN -->

          <!-- NETO -->
          @php($total_neto=$sumimporteingr - $sumtotalAportededuc)
          <td class="borderTable">
            {{number_format($total_neto, 2, '.', '')}}
          </td>
          <!-- NETO -->

          <!-- Aportación del Empresa - INICIO -->    
          @foreach($l_aporte_emp as $index => $item5)
            @php
              $id_buscar =   $item['planilla_id'].'-'.$item['trabajador_id'].'-'.$item5['id'];
              $key       =   array_search($id_buscar, array_column($datosListaTrabPla, 'id_buscar'));
            @endphp

            @if($key===false)
              @php $importepla04  =   0.00; @endphp  
            @else
              @php  $importepla04  = $datosListaTrabPla[$key]['rubmonto']; @endphp 
            @endif

            <td class="borderTable">
              {{number_format($importepla04, 2, '.', '')}}
            </td>
          @endforeach
          <!-- Aportación del Empresa - FIN -->

          <td class="borderTable">{{$item['trab_cuspp']}} &nbsp;</td>          
          <td class="borderTable">{{$item['dlab_num_cuenta']}} &nbsp;</td>
          <td class="borderTable">{{$item['dlab_entidadfinanciera']}}</td>
          <td class="borderTable">{{$item['dlab_nomb_tipt']}}</td>

        <!-- ESTADO DE PAGO -->
        @if(isset($item['tipoestadopago_id']))
        <td class="borderTable"></td>
        @else
          <td class="borderTable"></td>
        @endif

        <!-- REMUNERACIONES PACTADAS -->
        <td class="borderTable">{{$item['remunpactada']}}</td>


        <!-- BASE PARA AFP INICIO-->
        @php $sumbaseafp  =   0.00; @endphp
        @foreach($l_ingrBaseAFP as $index => $item30)
          @php
            $id_buscar30 =   $item['planilla_id'].'-'.$item['trabajador_id'].'-'.$item30['id'];
            $key30       =   array_search($id_buscar30, array_column($datosListaTrabPla, 'id_buscar'));
          @endphp

          @if($key30===false)
            @php $importepla30  =   0.00; @endphp
          @else
            @php  $importepla30  = $datosListaTrabPla[$key30]['rubmonto']; @endphp 
          @endif

          @php $sumbaseafp  =  $sumbaseafp + $importepla30; @endphp
        @endforeach

        <td class="borderTable">
          {{number_format($sumbaseafp, 2, '.', '')}}
        </td>
        <!-- BASE PARA AFP - FIN -->

        <!-- INASISTENCIA INICIO-->
        @php $importinasistencia  =   0.00; @endphp
        @php $importinasistencia  =   ($item['remuneracion']/30)*($importepla07 + $importepla10 + $importepla14) ; @endphp
        
        <td class="borderTable">
          {{number_format($importinasistencia, 2, '.', '')}}
        </td>
        <!-- INASISTENCIA INICIO-->


        <!-- REMUNERACION PLAME INICIO-->
        @php $importremunplame  =   0.00; @endphp
        @php $importremunplame  =   $importepla121 +  $importinasistencia; @endphp
        
        <td class="borderTable">
          {{number_format($importremunplame, 2, '.', '')}}
        </td>
        <td class="borderTable">
          {{$item['CentroCostoPla']}}
        </td>
        <td class="borderTable">
          {{$item['CentroCostoConta']}}
        </td>
        <td class="borderTable">
          SSS
        </td>



        <!-- REMUNERACION PLAME INICIO-->


          <!-- SUMAR PARA LOS TOTOLES-->
          <!-- REM. BÁSICA   -->
          @php $total_rembasica = $total_rembasica + $item['remuneracion']; @endphp

          <!-- BASE -->
          @php $total_diasbase = $total_diasbase + $item['jlab_basedias']; @endphp

          <!-- HORAS LABORADAS   -->
          @php $total_Hlab = $total_Hlab + $item['jlab_horas_lab']; @endphp

          <!-- DÍAS NO LABOR -->
          @php $total_diasNoLab = $total_diasNoLab + $sumdiasNoLab; @endphp

          <!-- LIC GOCE HABER -->
          @php $total_LGoceHaber = $total_LGoceHaber + $importepla06; @endphp

          <!-- LIC SIN GOCE HABER -->
          @php $total_LSinGoceHaber = $total_LSinGoceHaber + $importepla07; @endphp

          <!-- DÍAS DE VACAC. -->
          @php $total_diasvac = $total_diasvac + $importepla08; @endphp

          <!-- LICENCIA POR PATERNIDAD -->
          @php $total_Lparternidad = $total_Lparternidad + $importepla09; @endphp

          <!-- FALTAS -->
          @php $total_faltas = $total_faltas + $importepla10; @endphp

          <!-- DÍAS DE DESCA MEDICO -->
          @php $total_descmedico = $total_descmedico + $importepla11; @endphp

          <!-- SUBSIDIO MATERNIDAD -->
          @php $total_submaternidad = $total_submaternidad + $importepla12; @endphp

          <!-- SUBSIDIO INCAP -->
          @php $total_subincapacidad = $total_subincapacidad + $importepla13; @endphp

          <!-- SANCION DISCIPLINARIA -->
          @php $total_sancdisciplinaria = $total_sancdisciplinaria + $importepla14; @endphp

          <!-- SUMA TOTAL BASE PARA AFP  -->
          @php $total_sumbaseafp = $total_sumbaseafp + $sumbaseafp; @endphp

          <!-- SUMA TOTAL INASISTENCIA -->
          @php $total_suminasistencia = $total_suminasistencia + $importinasistencia; @endphp

          <!-- SUMA TOTAL REMUNERACION PLAME -->
          @php $total_sumremunplame = $total_sumremunplame + $importremunplame; @endphp




        </tr>

      @endforeach
    </tbody>


    <tfoot align="center">
      <tr>
        <td colspan = "8" class="borderTable" style="font-weight: bold;text-align: center;"></td>
        <td colspan = "1" class="borderTable" style="font-weight: bold;text-align: center;">TOTAL</td>
        <!-- REM. BÁSICA   -->
        <td colspan = "1" class="borderTable" style="font-weight: bold;text-align: center;">{{number_format($total_rembasica, 2, '.', '')}}</td>
        <!-- BASE -->
        <td colspan = "1" class="borderTable" style="font-weight: bold;text-align: center;">{{number_format($total_diasbase, 2, '.', '')}}</td>
        <!-- HORAS LABORADAS -->
        <td colspan = "1" class="borderTable" style="font-weight: bold;text-align: center;">{{number_format($total_Hlab, 2, '.', '')}}</td>
        <!-- DÍAS NO LABOR -->
        <td colspan = "1" class="borderTable" style="font-weight: bold;text-align: center;">{{number_format($total_diasNoLab, 2, '.', '')}}</td>
        <!-- LIC GOCE HABER  -->
        <td colspan = "1" class="borderTable" style="font-weight: bold;text-align: center;">{{number_format($total_LGoceHaber, 2, '.', '')}}</td>
        <!-- LIC SIN GOCE HABER -->
        <td colspan = "1" class="borderTable" style="font-weight: bold;text-align: center;">{{number_format($total_LSinGoceHaber, 2, '.', '')}}</td>
        <!-- DÍAS DE VACAC. -->
        <td colspan = "1" class="borderTable" style="font-weight: bold;text-align: center;">{{number_format($total_diasvac, 2, '.', '')}}</td>
        <!-- LICENCIA POR PATERNIDAD -->
        <td colspan = "1" class="borderTable" style="font-weight: bold;text-align: center;">{{number_format($total_Lparternidad, 2, '.', '')}}</td>
        <!-- FALTAS -->
        <td colspan = "1" class="borderTable" style="font-weight: bold;text-align: center;">{{number_format($total_faltas, 2, '.', '')}}</td>
        <!-- DÍAS DE DESCA MEDICO -->
        <td colspan = "1" class="borderTable" style="font-weight: bold;text-align: center;">{{number_format($total_descmedico, 2, '.', '')}}</td>
        <!-- SUBSIDIO MATERNIDAD -->
        <td colspan = "1" class="borderTable" style="font-weight: bold;text-align: center;">{{number_format($total_submaternidad, 2, '.', '')}}</td>
         <!-- SUBSIDIO INCAP -->
        <td colspan = "1" class="borderTable" style="font-weight: bold;text-align: center;">{{number_format($total_subincapacidad, 2, '.', '')}}</td>
        <!-- SANCION DISCIPLINARIA -->
        <td colspan = "1" class="borderTable" style="font-weight: bold;text-align: center;">{{number_format($total_sancdisciplinaria, 2, '.', '')}}</td>
        
        <!-- HORAS EXTRAS -->
        @if(count($datosSumTotalHExtrasTrab)==0)
          @php $SumTotalcantHE25     = 0;@endphp
          @php $SumTotalcantHE35     = 0;@endphp
          @php $SumTotalcantHENT     = 0;@endphp
          @php $SumTotalcantHEFE     = 0;@endphp
        @else
          @php 
            $varsumtotal_cantHE25 = $datosSumTotalHExtrasTrab[0]['STHE25']; 
            $SumTotalcantHE25     = ($varsumtotal_cantHE25 / 60) ;
          @endphp
          @php 
            $varsumtotal_cantHE35  = $datosSumTotalHExtrasTrab[0]['STHE35']; 
            $SumTotalcantHE35      = ($varsumtotal_cantHE35 / 60) ;
          @endphp
          @php 
            $varsumtotal_cantHENT  = $datosSumTotalHExtrasTrab[0]['STHNOCT']; 
            $SumTotalcantHENT      = ($varsumtotal_cantHENT / 60) ;
          @endphp
          @php 
            $varsum_cantHEFE       = $datosSumTotalHExtrasTrab[0]['STHFER']; 
            $SumTotalcantHEFE      = ($varsum_cantHEFE / 60) ;
          @endphp
        @endif

        <!-- Nº HR 25% -->
        <td colspan = "1" class="borderTable" style="font-weight: bold;text-align: center;">{{number_format($SumTotalcantHE25, 2, '.', '')}}</td>
        <!-- Nº HR 35% -->
        <td colspan = "1" class="borderTable" style="font-weight: bold;text-align: center;">{{number_format($SumTotalcantHE35, 2, '.', '')}}</td>
        <!-- H. NOCTURNO -->
        <td colspan = "1" class="borderTable" style="font-weight: bold;text-align: center;">{{number_format($SumTotalcantHENT, 2, '.', '')}}</td>
        <!-- Nº DE FERIADO LAB.(HORAS) -->
        <td colspan = "1" class="borderTable" style="font-weight: bold;text-align: center;">{{number_format($SumTotalcantHEFE, 2, '.', '')}}</td>
        
        
        
        <!-- SUMA TOTAL INGRESOS - INICIO -->
        @php $Total_importeingr  =   0.00; @endphp
        @foreach($l_ingresos as $index => $item21)
          @php
            $id_buscar21 =   $item['planilla_id'].'-'.$item21['id'];
            $key21       =   array_search($id_buscar21, array_column($datosListaTrabPlaSumTotal, 'id_buscar'));
          @endphp

          @if($key21===false)
            @php $importeplaTotal  =   0.00; @endphp  
          @else
            @php  $importeplaTotal  = $datosListaTrabPlaSumTotal[$key21]['totalrubmonto']; @endphp 
          @endif

          <td colspan = "1" class="borderTable" style="font-weight: bold;text-align: center;">
            {{number_format($importeplaTotal, 2, '.', '')}}
          </td>

          @php $Total_importeingr  =  $Total_importeingr + $importeplaTotal; @endphp
        @endforeach

        <td colspan = "1" class="borderTable" style="font-weight: bold;text-align: center;">{{number_format($Total_importeingr, 2, '.', '')}}</td>
        <!-- SUMA TOTAL INGRESOS - FIN -->
        
        

        <!-- SUMA TOTAL Aportación del Trabajador - INICIO -->
        @php $Totalsumaporte  =   0.00; @endphp
        <td colspan = "1" class="borderTable" style="font-weight: bold;text-align: center;"></td>
        @foreach($l_aporte_tra as $index => $item11)
          @php
            $id_buscar11 =   $item['planilla_id'].'-'.$item11['id'];
            $key11       =   array_search($id_buscar11, array_column($datosListaTrabPlaSumTotal, 'id_buscar'));
          @endphp

          @if($key11===false)
            @php $Sumtotalaportes  =   0.00; @endphp  
          @else
            @php  $Sumtotalaportes  = $datosListaTrabPlaSumTotal[$key11]['totalrubmonto']; @endphp 
          @endif

          <td colspan = "1" class="borderTable" style="font-weight: bold;text-align: center;">{{number_format($Sumtotalaportes, 2, '.', '')}}</td>

          @php $Totalsumaporte  =  $Totalsumaporte + $Sumtotalaportes; @endphp
        @endforeach
        <!-- SUMA TOTAL Aportación del Trabajador - FIN -->
        
        

        <!-- SUMA TOTAL Descuento - INICIO -->
        @php $Totaldeduc  =   0.00; @endphp
        @foreach($l_tr_descuento as $index => $item22)
          @php
            $id_buscar22 =   $item['planilla_id'].'-'.$item22['id'];
            $key22       =   array_search($id_buscar22, array_column($datosListaTrabPlaSumTotal, 'id_buscar'));
          @endphp

          @if($key22===false)
            @php $Sumimportededuc  =   0.00; @endphp  
          @else
            @php  $Sumimportededuc  = $datosListaTrabPlaSumTotal[$key22]['totalrubmonto']; @endphp 
          @endif

        <td colspan = "1" class="borderTable" style="font-weight: bold;text-align: center;">
          {{number_format($Sumimportededuc, 2, '.', '')}}
        </td>

        @php $Totaldeduc  =  $Totaldeduc + $Sumimportededuc; @endphp
        @endforeach

        @php $TotalsumAportededuc  =   $Totalsumaporte + $Totaldeduc; @endphp
        <td colspan = "1" class="borderTable" style="font-weight: bold;text-align: center;">
          {{number_format($TotalsumAportededuc, 2, '.', '')}}
        </td>
        <!-- SUMA TOTAL Descuento - FIN -->


        <!-- NETO -->
        @php $Sum_total_neto  =   0.00; @endphp
        @php($Sum_total_neto=$Total_importeingr - $TotalsumAportededuc)
        <td colspan = "1" class="borderTable" style="font-weight: bold;text-align: center;">{{number_format($Sum_total_neto, 2, '.', '')}}</td>
        <!-- NETO -->



        <!-- Aportación del Empresa - INICIO -->    
        @foreach($l_aporte_emp as $index => $item23)
          @php
            $id_buscar23 =   $item['planilla_id'].'-'.$item23['id'];
            $key23       =   array_search($id_buscar23, array_column($datosListaTrabPlaSumTotal, 'id_buscar'));
          @endphp

          @if($key23===false)
            @php $Sumtotal_aportacion  =   0.00; @endphp  
          @else
            @php  $Sumtotal_aportacion  = $datosListaTrabPlaSumTotal[$key23]['totalrubmonto']; @endphp 
          @endif

          <td colspan = "1" class="borderTable" style="font-weight: bold;text-align: center;">{{number_format($Sumtotal_aportacion, 2, '.', '')}}</td>
        @endforeach
        <!-- Aportación del Empresa - FIN -->

        <td colspan = "1" class="borderTable" style="font-weight: bold;text-align: center;"></td>
        <td colspan = "1" class="borderTable" style="font-weight: bold;text-align: center;"></td>
        <td colspan = "1" class="borderTable" style="font-weight: bold;text-align: center;"></td>
        <td colspan = "1" class="borderTable" style="font-weight: bold;text-align: center;"></td>
        <td colspan = "1" class="borderTable" style="font-weight: bold;text-align: center;"></td>
        <td colspan = "1" class="borderTable" style="font-weight: bold;text-align: center;"></td>

        <!-- SUMA TOTAL BASE PARA AFP  -->
        <td colspan = "1" class="borderTable" style="font-weight: bold;text-align: center;">{{number_format($total_sumbaseafp, 2, '.', '')}}</td>

        <!-- SUMA TOTAL INASISTENCIA  -->
        <td colspan = "1" class="borderTable" style="font-weight: bold;text-align: center;">{{number_format($total_suminasistencia, 2, '.', '')}}</td>
        
        <!-- SUMA TOTAL REMUNERACION PLAME  -->
        <td colspan = "1" class="borderTable" style="font-weight: bold;text-align: center;">{{number_format($total_sumremunplame, 2, '.', '')}}</td>

      </tr>
    </tfoot>


  </table>

</html>