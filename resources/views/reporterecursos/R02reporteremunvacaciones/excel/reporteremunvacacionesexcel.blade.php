<html>
  <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
  {!! Html::style('public/css/excel/excelv.css') !!}

  <table>
    <thead>
     <tr>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td colspan="6" style="text-align: center;"> {{$descripcion_empresa}} - PERIODO: {{$periodo_codigo}}</td>
        <td colspan="1"></td>
        <td colspan="7"></td>
        <td colspan="7"></td>
        <td colspan="7"></td>
        <td colspan="7"></td>
        <td colspan="7"></td>
        <td colspan="4"></td>
      </tr>


      <tr>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td colspan="6" style="text-align: center;">Reporte de remuneraciones computables para vacaciones</td>
        <td colspan="1"></td>
        <td colspan="7"></td>
        <td colspan="7"></td>
        <td colspan="7"></td>
        <td colspan="7"></td>
        <td colspan="7"></td>
        <td colspan="4"></td>
      </tr>

      <tr>
        <td colspan="51"></td>
      </tr>

      <tr>
        <td colspan="5"></td>
        <td colspan="7" class="borderTable"  style="text-align: center;">HORAS EXTRAS</td>
        <td colspan="7" class="borderTable"  style="text-align: center;">BONOS</td>
        <td colspan="7" class="borderTable"  style="text-align: center;">COMISIONES</td>
        <td colspan="7" class="borderTable"  style="text-align: center;">FERIADOS</td>
        <td colspan="7" class="borderTable"  style="text-align: center;">HORAS NOCTURNAS</td>
        <td colspan="7" class="borderTable"  style="text-align: center;">BONIFICACIÓN AFECTA</td>        
      </tr>


      <tr>
        <td class="borderTable" style="text-align: center;">N°</td>
        <td class="borderTable" style="text-align: center;">Trabajador</td>
        <td class="borderTable" style="text-align: center;">Dni</td>
        <td class="borderTable" style="text-align: center;">F.Ingreso</td>
        <td class="borderTable" style="text-align: center;">Básico</td>

        <!-- horas extras -->
        <td class="borderTable" style="text-align: center;">{{$funcion->funciones->ordenmesanioreporte($periodo['fechainicio'],6)}}</td>
        <td class="borderTable" style="text-align: center;">{{$funcion->funciones->ordenmesanioreporte($periodo['fechainicio'],5)}}</td>
        <td class="borderTable" style="text-align: center;">{{$funcion->funciones->ordenmesanioreporte($periodo['fechainicio'],4)}}</td>
        <td class="borderTable" style="text-align: center;">{{$funcion->funciones->ordenmesanioreporte($periodo['fechainicio'],3)}}</td>
        <td class="borderTable" style="text-align: center;">{{$funcion->funciones->ordenmesanioreporte($periodo['fechainicio'],2)}}</td>
        <td class="borderTable" style="text-align: center;">{{$funcion->funciones->ordenmesanioreporte($periodo['fechainicio'],1)}}</td>
        <td class="borderTable" style="text-align: center;">Prom.HoraE</td>

        <!-- produccion -->
        <td class="borderTable" style="text-align: center;">{{$funcion->funciones->ordenmesanioreporte($periodo['fechainicio'],6)}}</td>
        <td class="borderTable" style="text-align: center;">{{$funcion->funciones->ordenmesanioreporte($periodo['fechainicio'],5)}}</td>
        <td class="borderTable" style="text-align: center;">{{$funcion->funciones->ordenmesanioreporte($periodo['fechainicio'],4)}}</td>
        <td class="borderTable" style="text-align: center;">{{$funcion->funciones->ordenmesanioreporte($periodo['fechainicio'],3)}}</td>
        <td class="borderTable" style="text-align: center;">{{$funcion->funciones->ordenmesanioreporte($periodo['fechainicio'],2)}}</td>
        <td class="borderTable" style="text-align: center;">{{$funcion->funciones->ordenmesanioreporte($periodo['fechainicio'],1)}}</td>
        <td class="borderTable" style="text-align: center;">Prom.Prod.</td>

        <!-- comisiones -->
        <td class="borderTable" style="text-align: center;">{{$funcion->funciones->ordenmesanioreporte($periodo['fechainicio'],6)}}</td>
        <td class="borderTable" style="text-align: center;">{{$funcion->funciones->ordenmesanioreporte($periodo['fechainicio'],5)}}</td>
        <td class="borderTable" style="text-align: center;">{{$funcion->funciones->ordenmesanioreporte($periodo['fechainicio'],4)}}</td>
        <td class="borderTable" style="text-align: center;">{{$funcion->funciones->ordenmesanioreporte($periodo['fechainicio'],3)}}</td>
        <td class="borderTable" style="text-align: center;">{{$funcion->funciones->ordenmesanioreporte($periodo['fechainicio'],2)}}</td>
        <td class="borderTable" style="text-align: center;">{{$funcion->funciones->ordenmesanioreporte($periodo['fechainicio'],1)}}</td>
        <td class="borderTable" style="text-align: center;">Prom. Comisión</td>

        <!-- FERIADOS -->
        <td class="borderTable" style="text-align: center;">{{$funcion->funciones->ordenmesanioreporte($periodo['fechainicio'],6)}}</td>
        <td class="borderTable" style="text-align: center;">{{$funcion->funciones->ordenmesanioreporte($periodo['fechainicio'],5)}}</td>
        <td class="borderTable" style="text-align: center;">{{$funcion->funciones->ordenmesanioreporte($periodo['fechainicio'],4)}}</td>
        <td class="borderTable" style="text-align: center;">{{$funcion->funciones->ordenmesanioreporte($periodo['fechainicio'],3)}}</td>
        <td class="borderTable" style="text-align: center;">{{$funcion->funciones->ordenmesanioreporte($periodo['fechainicio'],2)}}</td>
        <td class="borderTable" style="text-align: center;">{{$funcion->funciones->ordenmesanioreporte($periodo['fechainicio'],1)}}</td>
        <td class="borderTable" style="text-align: center;">Prom.FE</td>

        <!-- HOTAS NOCTURNAS -->
        <td class="borderTable" style="text-align: center;">{{$funcion->funciones->ordenmesanioreporte($periodo['fechainicio'],6)}}</td>
        <td class="borderTable" style="text-align: center;">{{$funcion->funciones->ordenmesanioreporte($periodo['fechainicio'],5)}}</td>
        <td class="borderTable" style="text-align: center;">{{$funcion->funciones->ordenmesanioreporte($periodo['fechainicio'],4)}}</td>
        <td class="borderTable" style="text-align: center;">{{$funcion->funciones->ordenmesanioreporte($periodo['fechainicio'],3)}}</td>
        <td class="borderTable" style="text-align: center;">{{$funcion->funciones->ordenmesanioreporte($periodo['fechainicio'],2)}}</td>
        <td class="borderTable" style="text-align: center;">{{$funcion->funciones->ordenmesanioreporte($periodo['fechainicio'],1)}}</td>
        <td class="borderTable" style="text-align: center;">Prom.HNOCT</td>

        <!-- BONIFICACION AFECTA 1009 -->
        <td class="borderTable" style="text-align: center;">{{$funcion->funciones->ordenmesanioreporte($periodo['fechainicio'],6)}}</td>
        <td class="borderTable" style="text-align: center;">{{$funcion->funciones->ordenmesanioreporte($periodo['fechainicio'],5)}}</td>
        <td class="borderTable" style="text-align: center;">{{$funcion->funciones->ordenmesanioreporte($periodo['fechainicio'],4)}}</td>
        <td class="borderTable" style="text-align: center;">{{$funcion->funciones->ordenmesanioreporte($periodo['fechainicio'],3)}}</td>
        <td class="borderTable" style="text-align: center;">{{$funcion->funciones->ordenmesanioreporte($periodo['fechainicio'],2)}}</td>
        <td class="borderTable" style="text-align: center;">{{$funcion->funciones->ordenmesanioreporte($periodo['fechainicio'],1)}}</td>
        <td class="borderTable" style="text-align: center;">Prom.BF.AF</td>

        <td class="borderTable" style="text-align: center;">Remun. Computable</td>
        <td class="borderTable" style="text-align: center;">Días Vacaciones</td>
        <td class="borderTable" style="text-align: center;">Total PLLA Vacaciones</td>
        <td class="borderTable" style="text-align: center;">PERIODO GOZADO</td>

      </tr>

    </thead>



    <!-- =========================  DETALLE INICIO ================== -->
    <tbody>

      @php $sum_horaextra1    =   0.00; @endphp
      @php $sum_horaextra2    =   0.00; @endphp
      @php $sum_horaextra3    =   0.00; @endphp
      @php $sum_horaextra4    =   0.00; @endphp
      @php $sum_horaextra5    =   0.00; @endphp
      @php $sum_horaextra6    =   0.00; @endphp
      @php $sum_prom_he       =   0.00; @endphp

      @php $sum_produccion1   =   0.00; @endphp
      @php $sum_produccion2   =   0.00; @endphp
      @php $sum_produccion3   =   0.00; @endphp
      @php $sum_produccion4   =   0.00; @endphp
      @php $sum_produccion5   =   0.00; @endphp
      @php $sum_produccion6   =   0.00; @endphp
      @php $sum_prom_bono     =   0.00; @endphp

      @php $sum_comision1     =   0.00; @endphp
      @php $sum_comision2     =   0.00; @endphp
      @php $sum_comision3     =   0.00; @endphp
      @php $sum_comision4     =   0.00; @endphp
      @php $sum_comision5     =   0.00; @endphp
      @php $sum_comision6     =   0.00; @endphp
      @php $sum_prom_comi     =   0.00; @endphp


      @php $sum_feriado1      =   0.00; @endphp
      @php $sum_feriado2      =   0.00; @endphp
      @php $sum_feriado3      =   0.00; @endphp
      @php $sum_feriado4      =   0.00; @endphp
      @php $sum_feriado5      =   0.00; @endphp
      @php $sum_feriado6      =   0.00; @endphp
      @php $sum_prom_fe       =   0.00; @endphp
      

      @php $sum_horanocturno1   =   0.00; @endphp
      @php $sum_horanocturno2   =   0.00; @endphp
      @php $sum_horanocturno3   =   0.00; @endphp
      @php $sum_horanocturno4   =   0.00; @endphp
      @php $sum_horanocturno5   =   0.00; @endphp
      @php $sum_horanocturno6   =   0.00; @endphp
      @php $sum_prom_hnoct      =   0.00; @endphp
      
      @php $sum_bonifafecta1    =   0.00; @endphp
      @php $sum_bonifafecta2    =   0.00; @endphp
      @php $sum_bonifafecta3    =   0.00; @endphp
      @php $sum_bonifafecta4    =   0.00; @endphp
      @php $sum_bonifafecta5    =   0.00; @endphp
      @php $sum_bonifafecta6    =   0.00; @endphp
      @php $sum_prom_bonifafecta=   0.00; @endphp


      @php $sum_remuncomputable  =   0.00; @endphp
      @php $sum_jlab_dias_vac    =   0.00; @endphp
      @php $sum_varimporte118    =   0.00; @endphp



      @foreach($datos_trabajadores as $index => $item)
        <tr>
          <td class="borderTable" style="text-align: center;">{{$index + 1}}</td>
          <td class="borderTable" >{{$item['nombretrabajador']}}</td>
          <td class="borderTable" style="text-align: center;">{{$item['dni_trab']}}</td>
          <td class="borderTable" style="text-align: center;">{{$item['fechaingreso']}}</td>
          <td class="borderTable">{{$item['sueldo_remun']}}</td>


          <td class="borderTable">{{number_format($item['parm_horaextra1'], 2, '.', '')}}</td>
          <td class="borderTable">{{number_format($item['parm_horaextra2'], 2, '.', '')}}</td>
          <td class="borderTable">{{number_format($item['parm_horaextra3'], 2, '.', '')}}</td>
          <td class="borderTable">{{number_format($item['parm_horaextra4'], 2, '.', '')}}</td>
          <td class="borderTable">{{number_format($item['parm_horaextra5'], 2, '.', '')}}</td>
          <td class="borderTable">{{number_format($item['parm_horaextra6'], 2, '.', '')}}</td>
          <td class="borderTable" style="background-color: #FDDDFF;" >{{number_format($item['parm_prom_he'], 2, '.', '')}}</td>

          <td class="borderTable">{{number_format($item['parm_produccion1'], 2, '.', '')}}</td>
          <td class="borderTable">{{number_format($item['parm_produccion2'], 2, '.', '')}}</td>
          <td class="borderTable">{{number_format($item['parm_produccion3'], 2, '.', '')}}</td>
          <td class="borderTable">{{number_format($item['parm_produccion4'], 2, '.', '')}}</td>
          <td class="borderTable">{{number_format($item['parm_produccion5'], 2, '.', '')}}</td>
          <td class="borderTable">{{number_format($item['parm_produccion6'], 2, '.', '')}}</td>
          <td class="borderTable" style="background-color: #FFD8AD;">{{number_format($item['parm_prom_bono'], 2, '.', '')}}</td>

          <td class="borderTable">{{number_format($item['parm_comision1'], 2, '.', '')}}</td>
          <td class="borderTable">{{number_format($item['parm_comision2'], 2, '.', '')}}</td>
          <td class="borderTable">{{number_format($item['parm_comision3'], 2, '.', '')}}</td>
          <td class="borderTable">{{number_format($item['parm_comision4'], 2, '.', '')}}</td>
          <td class="borderTable">{{number_format($item['parm_comision5'], 2, '.', '')}}</td>
          <td class="borderTable">{{number_format($item['parm_comision6'], 2, '.', '')}}</td>
          <td class="borderTable" style="background-color: #D7FFCD;" >{{number_format($item['parm_prom_comi'], 2, '.', '')}}</td>


          <td class="borderTable">{{number_format($item['parm_feriado1'], 2, '.', '')}}</td>
          <td class="borderTable">{{number_format($item['parm_feriado2'], 2, '.', '')}}</td>
          <td class="borderTable">{{number_format($item['parm_feriado3'], 2, '.', '')}}</td>
          <td class="borderTable">{{number_format($item['parm_feriado4'], 2, '.', '')}}</td>
          <td class="borderTable">{{number_format($item['parm_feriado5'], 2, '.', '')}}</td>
          <td class="borderTable">{{number_format($item['parm_feriado6'], 2, '.', '')}}</td>
          <td class="borderTable"  style="background-color: #A7CCFF;" >{{number_format($item['parm_prom_fe'], 2, '.', '')}}</td>


          <td class="borderTable">{{number_format($item['parm_horanocturno1'], 2, '.', '')}}</td>
          <td class="borderTable">{{number_format($item['parm_horanocturno2'], 2, '.', '')}}</td>
          <td class="borderTable">{{number_format($item['parm_horanocturno3'], 2, '.', '')}}</td>
          <td class="borderTable">{{number_format($item['parm_horanocturno4'], 2, '.', '')}}</td>
          <td class="borderTable">{{number_format($item['parm_horanocturno5'], 2, '.', '')}}</td>
          <td class="borderTable">{{number_format($item['parm_horanocturno6'], 2, '.', '')}}</td>
          <td class="borderTable"  style="background-color: #FFF59D;" >{{number_format($item['parm_prom_hnoct'], 2, '.', '')}}</td>
          
          <td class="borderTable">{{number_format($item['parm_bonifafecta1'], 2, '.', '')}}</td>
          <td class="borderTable">{{number_format($item['parm_bonifafecta2'], 2, '.', '')}}</td>
          <td class="borderTable">{{number_format($item['parm_bonifafecta3'], 2, '.', '')}}</td>
          <td class="borderTable">{{number_format($item['parm_bonifafecta4'], 2, '.', '')}}</td>
          <td class="borderTable">{{number_format($item['parm_bonifafecta5'], 2, '.', '')}}</td>
          <td class="borderTable">{{number_format($item['parm_bonifafecta6'], 2, '.', '')}}</td>
          <td class="borderTable"  style="background-color: #CEF6CE;" >{{number_format($item['parm_prom_bonifafecta'], 2, '.', '')}}</td>


          <td class="borderTable">{{number_format($item['remuncomputable'], 2, '.', '')}}</td>
          <td class="borderTable">{{$item['jlab_dias_vac']}}</td>
          <td class="borderTable">{{$item['varimporte118']}}</td>
          <td class="borderTable">{{$item['boleta_periodo']}}</td>


          @php $sum_horaextra1    =  $sum_horaextra1 + number_format($item['parm_horaextra1'], 2, '.', '');   @endphp
          @php $sum_horaextra2    =  $sum_horaextra2 + number_format($item['parm_horaextra2'], 2, '.', '');   @endphp
          @php $sum_horaextra3    =  $sum_horaextra3 + number_format($item['parm_horaextra3'], 2, '.', '');   @endphp
          @php $sum_horaextra4    =  $sum_horaextra4 + number_format($item['parm_horaextra4'], 2, '.', '');   @endphp
          @php $sum_horaextra5    =  $sum_horaextra5 + number_format($item['parm_horaextra5'], 2, '.', '');   @endphp
          @php $sum_horaextra6    =  $sum_horaextra6 + number_format($item['parm_horaextra6'], 2, '.', '');   @endphp
          @php $sum_prom_he       =  $sum_prom_he    + number_format($item['parm_prom_he'], 2, '.', '');      @endphp


          @php $sum_produccion1   =  $sum_produccion1 + number_format($item['parm_produccion1'], 2, '.', '');   @endphp
          @php $sum_produccion2   =  $sum_produccion2 + number_format($item['parm_produccion2'], 2, '.', '');   @endphp
          @php $sum_produccion3   =  $sum_produccion3 + number_format($item['parm_produccion3'], 2, '.', '');   @endphp
          @php $sum_produccion4   =  $sum_produccion4 + number_format($item['parm_produccion4'], 2, '.', '');   @endphp
          @php $sum_produccion5   =  $sum_produccion5 + number_format($item['parm_produccion5'], 2, '.', '');   @endphp
          @php $sum_produccion6   =  $sum_produccion6 + number_format($item['parm_produccion6'], 2, '.', '');   @endphp
          @php $sum_prom_bono     =  $sum_prom_bono   + number_format($item['parm_prom_bono'], 2, '.', '');     @endphp


          @php $sum_comision1     =  $sum_comision1 + number_format($item['parm_comision1'], 2, '.', ''); @endphp
          @php $sum_comision2     =  $sum_comision2 + number_format($item['parm_comision2'], 2, '.', ''); @endphp
          @php $sum_comision3     =  $sum_comision3 + number_format($item['parm_comision3'], 2, '.', ''); @endphp
          @php $sum_comision4     =  $sum_comision4 + number_format($item['parm_comision4'], 2, '.', ''); @endphp
          @php $sum_comision5     =  $sum_comision5 + number_format($item['parm_comision5'], 2, '.', ''); @endphp
          @php $sum_comision6     =  $sum_comision6 + number_format($item['parm_comision6'], 2, '.', ''); @endphp
          @php $sum_prom_comi     =  $sum_prom_comi + number_format($item['parm_prom_comi'], 2, '.', ''); @endphp


          @php $sum_feriado1      =  $sum_feriado1  + number_format($item['parm_feriado1'], 2, '.', '');  @endphp
          @php $sum_feriado2      =  $sum_feriado2  + number_format($item['parm_feriado2'], 2, '.', '');  @endphp
          @php $sum_feriado3      =  $sum_feriado3  + number_format($item['parm_feriado3'], 2, '.', '');  @endphp
          @php $sum_feriado4      =  $sum_feriado4  + number_format($item['parm_feriado4'], 2, '.', '');  @endphp
          @php $sum_feriado5      =  $sum_feriado5  + number_format($item['parm_feriado5'], 2, '.', '');  @endphp
          @php $sum_feriado6      =  $sum_feriado6  + number_format($item['parm_feriado6'], 2, '.', '');  @endphp
          @php $sum_prom_fe       =  $sum_prom_fe   + number_format($item['parm_prom_fe'], 2, '.', '');   @endphp


          @php $sum_horanocturno1   =  $sum_horanocturno1 + number_format($item['parm_horanocturno1'], 2, '.', '');   @endphp
          @php $sum_horanocturno2   =  $sum_horanocturno2 + number_format($item['parm_horanocturno2'], 2, '.', '');   @endphp
          @php $sum_horanocturno3   =  $sum_horanocturno3 + number_format($item['parm_horanocturno3'], 2, '.', '');   @endphp
          @php $sum_horanocturno4   =  $sum_horanocturno4 + number_format($item['parm_horanocturno4'], 2, '.', '');   @endphp
          @php $sum_horanocturno5   =  $sum_horanocturno5 + number_format($item['parm_horanocturno5'], 2, '.', '');   @endphp
          @php $sum_horanocturno6   =  $sum_horanocturno6 + number_format($item['parm_horanocturno6'], 2, '.', '');   @endphp
          @php $sum_prom_hnoct      =  $sum_prom_hnoct    + number_format($item['parm_prom_hnoct'], 2, '.', '');     @endphp

          @php $sum_bonifafecta1   =  $sum_bonifafecta1 + number_format($item['parm_bonifafecta1'], 2, '.', '');   @endphp
          @php $sum_bonifafecta2   =  $sum_bonifafecta2 + number_format($item['parm_bonifafecta2'], 2, '.', '');   @endphp
          @php $sum_bonifafecta3   =  $sum_bonifafecta3 + number_format($item['parm_bonifafecta3'], 2, '.', '');   @endphp
          @php $sum_bonifafecta4   =  $sum_bonifafecta4 + number_format($item['parm_bonifafecta4'], 2, '.', '');   @endphp
          @php $sum_bonifafecta5   =  $sum_bonifafecta5 + number_format($item['parm_bonifafecta5'], 2, '.', '');   @endphp
          @php $sum_bonifafecta6   =  $sum_bonifafecta6 + number_format($item['parm_bonifafecta6'], 2, '.', '');   @endphp
          @php $sum_prom_bonifafecta=  $sum_prom_bonifafecta    + number_format($item['parm_prom_bonifafecta'], 2, '.', '');   @endphp


          @php $sum_remuncomputable   =  $sum_remuncomputable + number_format($item['remuncomputable'], 2, '.', ''); @endphp
          @php $sum_jlab_dias_vac     =  $sum_jlab_dias_vac + $item['jlab_dias_vac']; @endphp
          @php $sum_varimporte118     =  $sum_varimporte118 + $item['varimporte118']; @endphp          


        </tr>
      @endforeach
    </tbody>

    <!-- ========================= TOTALES DETALLE INICIO ================== -->
    <tfoot align="center">
      <tr>
        <td colspan = "5" class="borderTable" style="font-weight: bold;text-align: center; background-color: #F9AA38;"></td>
        <td class="borderTable" style="font-weight: bold;text-align: center; background-color: #F9AA38;">{{number_format($sum_horaextra1, 2, '.', '')}}</td>
        <td class="borderTable" style="font-weight: bold;text-align: center; background-color: #F9AA38;">{{number_format($sum_horaextra2, 2, '.', '')}}</td>
        <td class="borderTable" style="font-weight: bold;text-align: center; background-color: #F9AA38;">{{number_format($sum_horaextra3, 2, '.', '')}}</td>
        <td class="borderTable" style="font-weight: bold;text-align: center; background-color: #F9AA38;">{{number_format($sum_horaextra4, 2, '.', '')}}</td>
        <td class="borderTable" style="font-weight: bold;text-align: center; background-color: #F9AA38;">{{number_format($sum_horaextra5, 2, '.', '')}}</td>
        <td class="borderTable" style="font-weight: bold;text-align: center; background-color: #F9AA38;">{{number_format($sum_horaextra6, 2, '.', '')}}</td>
        <td class="borderTable" style="font-weight: bold;text-align: center; background-color: #F9AA38;">{{number_format($sum_prom_he, 2, '.', '')}}</td>


        <td class="borderTable" style="font-weight: bold;text-align: center; background-color: #F9AA38;">{{number_format($sum_produccion1, 2, '.', '')}}</td>
        <td class="borderTable" style="font-weight: bold;text-align: center; background-color: #F9AA38;">{{number_format($sum_produccion2, 2, '.', '')}}</td>
        <td class="borderTable" style="font-weight: bold;text-align: center; background-color: #F9AA38;">{{number_format($sum_produccion3, 2, '.', '')}}</td>
        <td class="borderTable" style="font-weight: bold;text-align: center; background-color: #F9AA38;">{{number_format($sum_produccion4, 2, '.', '')}}</td>
        <td class="borderTable" style="font-weight: bold;text-align: center; background-color: #F9AA38;">{{number_format($sum_produccion5, 2, '.', '')}}</td>
        <td class="borderTable" style="font-weight: bold;text-align: center; background-color: #F9AA38;">{{number_format($sum_produccion6, 2, '.', '')}}</td>
        <td class="borderTable" style="font-weight: bold;text-align: center; background-color: #F9AA38;">{{number_format($sum_prom_bono, 2, '.', '')}}</td>


        <td class="borderTable" style="font-weight: bold;text-align: center; background-color: #F9AA38;">{{number_format($sum_comision1, 2, '.', '')}}</td>
        <td class="borderTable" style="font-weight: bold;text-align: center; background-color: #F9AA38;">{{number_format($sum_comision2, 2, '.', '')}}</td>
        <td class="borderTable" style="font-weight: bold;text-align: center; background-color: #F9AA38;">{{number_format($sum_comision3, 2, '.', '')}}</td>
        <td class="borderTable" style="font-weight: bold;text-align: center; background-color: #F9AA38;">{{number_format($sum_comision4, 2, '.', '')}}</td>
        <td class="borderTable" style="font-weight: bold;text-align: center; background-color: #F9AA38;">{{number_format($sum_comision5, 2, '.', '')}}</td>
        <td class="borderTable" style="font-weight: bold;text-align: center; background-color: #F9AA38;">{{number_format($sum_comision6, 2, '.', '')}}</td>
        <td class="borderTable" style="font-weight: bold;text-align: center; background-color: #F9AA38;">{{number_format($sum_prom_comi, 2, '.', '')}}</td>


        <td class="borderTable" style="font-weight: bold;text-align: center; background-color: #F9AA38;">{{number_format($sum_feriado1, 2, '.', '')}}</td>
        <td class="borderTable" style="font-weight: bold;text-align: center; background-color: #F9AA38;">{{number_format($sum_feriado2, 2, '.', '')}}</td>
        <td class="borderTable" style="font-weight: bold;text-align: center; background-color: #F9AA38;">{{number_format($sum_feriado3, 2, '.', '')}}</td>
        <td class="borderTable" style="font-weight: bold;text-align: center; background-color: #F9AA38;">{{number_format($sum_feriado4, 2, '.', '')}}</td>
        <td class="borderTable" style="font-weight: bold;text-align: center; background-color: #F9AA38;">{{number_format($sum_feriado5, 2, '.', '')}}</td>
        <td class="borderTable" style="font-weight: bold;text-align: center; background-color: #F9AA38;">{{number_format($sum_feriado6, 2, '.', '')}}</td>
        <td class="borderTable" style="font-weight: bold;text-align: center; background-color: #F9AA38;">{{number_format($sum_prom_fe, 2, '.', '')}}</td>


        <td class="borderTable" style="font-weight: bold;text-align: center; background-color: #F9AA38;">{{number_format($sum_horanocturno1, 2, '.', '')}}</td>
        <td class="borderTable" style="font-weight: bold;text-align: center; background-color: #F9AA38;">{{number_format($sum_horanocturno2, 2, '.', '')}}</td>
        <td class="borderTable" style="font-weight: bold;text-align: center; background-color: #F9AA38;">{{number_format($sum_horanocturno3, 2, '.', '')}}</td>
        <td class="borderTable" style="font-weight: bold;text-align: center; background-color: #F9AA38;">{{number_format($sum_horanocturno4, 2, '.', '')}}</td>
        <td class="borderTable" style="font-weight: bold;text-align: center; background-color: #F9AA38;">{{number_format($sum_horanocturno5, 2, '.', '')}}</td>
        <td class="borderTable" style="font-weight: bold;text-align: center; background-color: #F9AA38;">{{number_format($sum_horanocturno6, 2, '.', '')}}</td>
        <td class="borderTable" style="font-weight: bold;text-align: center; background-color: #F9AA38;">{{number_format($sum_prom_hnoct, 2, '.', '')}}</td>


        <td class="borderTable" style="font-weight: bold;text-align: center; background-color: #F9AA38;">{{number_format($sum_bonifafecta1, 2, '.', '')}}</td>
        <td class="borderTable" style="font-weight: bold;text-align: center; background-color: #F9AA38;">{{number_format($sum_bonifafecta2, 2, '.', '')}}</td>
        <td class="borderTable" style="font-weight: bold;text-align: center; background-color: #F9AA38;">{{number_format($sum_bonifafecta3, 2, '.', '')}}</td>
        <td class="borderTable" style="font-weight: bold;text-align: center; background-color: #F9AA38;">{{number_format($sum_bonifafecta4, 2, '.', '')}}</td>
        <td class="borderTable" style="font-weight: bold;text-align: center; background-color: #F9AA38;">{{number_format($sum_bonifafecta5, 2, '.', '')}}</td>
        <td class="borderTable" style="font-weight: bold;text-align: center; background-color: #F9AA38;">{{number_format($sum_bonifafecta6, 2, '.', '')}}</td>
        <td class="borderTable" style="font-weight: bold;text-align: center; background-color: #F9AA38;">{{number_format($sum_prom_bonifafecta, 2, '.', '')}}</td>


        <td class="borderTable" style="font-weight: bold;text-align: center; background-color: #F9AA38;">{{number_format($sum_remuncomputable, 2, '.', '')}}</td>
        <td class="borderTable" style="font-weight: bold;text-align: center; background-color: #F9AA38;">{{number_format($sum_jlab_dias_vac, 2, '.', '')}}</td>
        <td class="borderTable" style="font-weight: bold;text-align: center; background-color: #F9AA38;">{{number_format($sum_varimporte118, 2, '.', '')}}</td>
        <td class="borderTable" style="font-weight: bold;text-align: center; background-color: #F9AA38;"></td>
      </tr>
    </tfoot>
  </table>

</html>