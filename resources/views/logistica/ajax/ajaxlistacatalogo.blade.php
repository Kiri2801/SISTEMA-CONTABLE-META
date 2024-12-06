
                        <table id="tcatalogoaf" class="tablaprecio table table-striped table-striped dt-responsive nowrap listatabla" style='width: 100%;'>

                          <thead>
                            <tr>
                              <th>CÓDIGO</th>
                              <th>NOMBRE</th>
                              <th>FEC. INICIO DEP.</th>
                              <th>TASA</th>
                              <th>SALDO INCIAL</th>                            
                              <th>ENE</th>
                              <th>FEB</th>
                              <th>MAR</th>
                              <th>ABR</th>
                              <th>MAY</th>
                              <th>JUN</th>
                              <th>JUL</th>
                              <th>AGO</th>
                              <th>SET</th>
                              <th>OCT</th>
                              <th>NOV</th>
                              <th>DIC</th>
                            </tr>
                          </thead>
                          <tbody>

                            @foreach($catalogo as $item)
                              <tr data-id ="{{Hashids::encode(substr($item["item_ple"], -13))}}"
                                  data-pref ="{{substr($item["item_ple"],0,3)}}">
                                <td>{{$item["item_ple"]}}</td>
                                <td>{{strlen($item["nombre"])>60 ? substr($item["nombre"],0,60).'...' : $item["nombre"]}} </td>
                                {{-- <td>{{$item->cuenta}}</td>
                                <td>{{$item->base_de_calculo}}</td> --}}
                                <td>{{ date("d/m/Y",strtotime($item["fecha_inicio_depreciacion"]))}}</td>
                                <td>{{$item["tasa_depreciacion"]}}%</td>
                                <td>{{($item["monto_acumulado"] > 0) ? 'S/. ' .$item["monto_acumulado"] : ''}}</td>
                                {{-- <td>{{$item->NRO_SERIE}} - {{$item->NRO_DOC}}</td> --}}
                                <td>{{isset($item[1]) ? 'S/. ' .number_format($item[1],2) : ''}}</td>
                                <td>{{isset($item[2]) ? 'S/. ' . number_format($item[2],2) : ''}}</td>
                                <td>{{isset($item[3]) ? 'S/. ' . number_format($item[3],2) : ''}}</td>
                                <td>{{isset($item[4]) ? 'S/. ' . number_format($item[4],2) : ''}}</td>
                                <td>{{isset($item[5]) ? 'S/. ' . number_format($item[5],2) : ''}}</td>
                                <td>{{isset($item[6]) ? 'S/. ' . number_format($item[6],2) : ''}}</td>
                                <td>{{isset($item[7]) ? 'S/. ' . number_format($item[7],2) : ''}}</td>
                                <td>{{isset($item[8]) ? 'S/. ' . number_format($item[8],2) : ''}}</td>
                                <td>{{isset($item[9]) ? 'S/. ' . number_format($item[9],2) : ''}}</td>
                                <td>{{isset($item[10]) ? 'S/. ' . number_format($item[10],2) : ''}}</td>
                                <td>{{isset($item[11]) ? 'S/. ' . number_format($item[11],2) : ''}}</td>
                                <td>{{isset($item[12]) ? 'S/. ' . number_format($item[12],2) : ''}}</td>                                
                        
                                </tr>                    
                            @endforeach

                          </tbody>
                        </table>
@if(isset($ajax))
    <script type="text/javascript">
        $(document).ready(function () {
            App.dataTables();
        });
    </script>
@endif