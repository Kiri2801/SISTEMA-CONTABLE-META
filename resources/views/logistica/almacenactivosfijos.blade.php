@extends('template_lateral')
@section('style')
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datatables/css/dataTables.bootstrap.min.css') }} "/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/css/activos-fijos.css?v='.time()) }} "/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datetimepicker/css/bootstrap-datetimepicker.min.css') }} "/>
    <style>
      /* === PREMIUM BLUE OVERRIDES === */

      /* Tabs activos */
      .nav-tabs-success > li.active > a, 
      .nav-tabs-success > li.active > a:focus, 
      .nav-tabs-success > li.active > a:hover {
          background-color: #3498db !important;
          color: #fff !important;
          border-color: #2980b9 !important;
      }
      .nav-tabs-success > li > a { color: #3498db !important; }

      /* Paginación - botón activo con texto blanco */
      .pagination > .active > a,
      .pagination > .active > span,
      .pagination > .active > a:hover,
      .pagination > .active > span:hover,
      .pagination > .active > a:focus,
      .pagination > .active > span:focus {
          background-color: #3498db !important;
          border-color: #2980b9 !important;
          color: #ffffff !important;
      }
      /* Paginación - botones inactivos */
      .paginate_button a,
      .pagination > li > a {
          color: #3498db !important;
      }
      .paginate_button.disabled a,
      .pagination > .disabled > a {
          color: #a0c4e8 !important;
      }

      /* El botón CSV se moverá con JS al título principal */
      .dt-buttons {
          display: inline-block;
      }
      /* Botones CSV/Excel/PDF */
      .dt-button {
          background: linear-gradient(135deg, #3498db, #2980b9) !important;
          color: white !important;
          border: none !important;
          border-radius: 5px !important;
          font-weight: 600 !important;
          letter-spacing: 0.5px !important;
          padding: 6px 15px !important;
          box-shadow: 0 2px 5px rgba(52,152,219,0.3) !important;
      }
      .dt-button:hover {
          background: linear-gradient(135deg, #2980b9, #1f6fa3) !important;
          box-shadow: 0 4px 12px rgba(52,152,219,0.5) !important;
      }

      /* Un solo contenedor maneja ambos scrolls */
      .tabla-scroll-container {
          max-height: 500px;
          overflow-x: auto;
          overflow-y: auto;
          border-radius: 6px;
          box-shadow: 0 2px 12px rgba(52,152,219,0.08);
          border: 1px solid #d0e8f7;
          margin-top: 15px;
      }
      .listatabla {
          margin-bottom: 0 !important;
      }
      /* Encabezados: fijos arriba y se mueven con scroll horizontal */
      .listatabla thead th {
          position: sticky !important;
          top: 0 !important;
          z-index: 50 !important;
          white-space: nowrap;
          vertical-align: middle !important;
          background-color: #1a3a5c !important;
          color: #ffffff !important;
          font-weight: 700 !important;
          border-bottom: 2px solid #3498db !important;
          border-top: none !important;
          padding: 10px 14px !important;
      }
      /* Ocultar la fila extra que DataTables agrega debajo del encabezado */
      .listatabla thead tr:not(:first-child) {
          display: none !important;
      }
      .listatabla tbody td {
          vertical-align: middle !important;
          white-space: nowrap;
          padding: 8px 14px !important;
      }
      .listatabla tbody tr:hover td {
          background-color: #ebf5fb !important;
      }
      /* Paginación: info a la izquierda, botones a la derecha */
      .paginacion-externa {
          margin-top: 10px;
          display: flex;
          justify-content: space-between;
          align-items: center;
      }
    </style>
@stop

@section('section')

<div class="be-content precioproducto">
    <div class="main-content container-fluid">
      <div class="row">
        <div class="col-sm-12">
          <!--Dropdowns-->
          <div class="panel panel-default">
            <div class="panel-heading panel-heading-divider">Entrega de Activos Fijos <span class="panel-subtitle">Listado de productos pendientes de registrar en el módulo.</span></div>

            {{-- {!! Session::get('empresas')->COD_EMPR !!}
            {!! Session::get('centros')->COD_CENTRO !!} --}}

            <!--Tabs-->
            <div class="row">
              <!--Success Tabs-->
              <div class="col-sm-12">
                <div class="panel panel-default">
                  <div class="panel-heading">Lista de Productos del Almacén de Activos Fijos</div>
                  <style>
                      .dataTables_filter { display: none !important; }
                      .premium-filter-bar { margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; background: #ffffff; padding: 15px 20px; border-radius: 8px; box-shadow: 0 2px 15px rgba(0,0,0,0.04); border: 1px solid #edf2f9; flex-wrap: wrap; gap: 15px; }
                      .date-filter-group { display: flex; align-items: center; gap: 15px; flex-wrap: wrap; }
                      .date-filter-title { font-weight: 600; color: #2c3e50; display: flex; align-items: center; gap: 6px; font-size: 14px; }
                      .date-picker-wrapper { display: flex; align-items: center; background: #f8f9fa; border-radius: 6px; padding: 6px 12px; border: 1px solid #e2e7ec; transition: all 0.2s; }
                      .date-picker-wrapper:focus-within { border-color: #3498db; box-shadow: 0 0 0 2px rgba(52, 152, 219, 0.1); }
                      .date-picker-wrapper span { color: #7f8c8d; font-size: 13px; margin-right: 8px; font-weight: 500; }
                      .date-picker-wrapper input { border: none; background: transparent; padding: 0; height: auto; outline: none; box-shadow: none; width: 125px; color: #2c3e50; font-weight: 500; font-size: 13px; }
                      .premium-search { position: relative; }
                      .premium-search i { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: #95a5a6; font-size: 18px; }
                      .premium-search input { padding-left: 40px; padding-right: 15px; height: 38px; border-radius: 20px; border: 1px solid #dce4ec; width: 280px; transition: all 0.3s ease; box-shadow: inset 0 1px 3px rgba(0,0,0,0.03); font-size: 13px; }
                      .premium-search input:focus { width: 320px; border-color: #3498db; box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.15); outline: none; }
                  </style>
                  <div class="panel-body" style="padding: 15px 20px 0px 20px; background: transparent;">
                    <div class="premium-filter-bar">
                        <div class="date-filter-group">
                            <div class="date-filter-title">
                                <i class="mdi mdi-calendar-clock" style="font-size: 20px; color: #3498db;"></i> Filtrar Fechas:
                            </div>
                            <div class="date-picker-wrapper">
                                <span>Desde</span>
                                <input type="text" id="filtro_fecha_inicio" class="filtro-fecha-rango" placeholder="dd/mm/yyyy" data-mask="date">
                                <i class="mdi mdi-calendar" style="color: #3498db; font-size: 16px; cursor: pointer;" onclick="$('#filtro_fecha_inicio').datetimepicker('show');"></i>
                            </div>
                            <div class="date-picker-wrapper">
                                <span>Hasta</span>
                                <input type="text" id="filtro_fecha_fin" class="filtro-fecha-rango" placeholder="dd/mm/yyyy" data-mask="date">
                                <i class="mdi mdi-calendar" style="color: #3498db; font-size: 16px; cursor: pointer;" onclick="$('#filtro_fecha_fin').datetimepicker('show');"></i>
                            </div>
                        </div>
                        <div class="premium-search">
                            <i class="mdi mdi-magnify"></i>
                            <input type="text" id="custom_search_box" placeholder="Buscar en cualquier columna...">
                        </div>
                    </div>
                  </div>
                  <div id="activos-fijos" class="tab-container">
                    <ul class="nav nav-tabs nav-tabs-success">
                      <li class="active"><a href="#activos" data-toggle="tab">Activos Fijos por Transferir</a></li>
                      <li><a href="{{ url('/registrar-obra-activo-fijo/'.$idopcion)}}"><b>Crear Obra</b></a></li>
                    </ul>
                    <div class="tab-content">
                      <div class="tab-pane active cont">

                        @if (session()->has('mensaje')) 
                          <div class="alert alert-success">                          
                            {{ session('mensaje') }}
                          </div>
                        @endif
                        {!! session()->forget('mensaje') !!}

                        <div class="tabla-scroll-container">
                        <table id="tableactivo" class="tablaprecio table table-striped table-hover nowrap listatabla" style='width: 100%;'>

                          <thead>
                            <tr>
                              <th>PRODUCTO</th>
                              {{-- <th>STOCK</th> --}}
                              {{-- <th>DISPONIBLE</th> --}}
                              <th style="min-width: 140px; text-align: center;"><i class="mdi mdi-share" style="color: #3498db;"></i> CANT. A TRANSFERIR</th>
                              <th>FEC. DOCUMENTO</th>
                              <th>DOCUMENTO</th>
                              <th>PROVEEDOR</th>
                              <th class='columna-success-titulo'>COSTO</th>
                              <th class='' style="text-align: center;">ACCI&Oacute;N</th>
                            </tr>
                          </thead>
                          <tbody>

                            @foreach($productos as $index => $item)
                              <tr data-id ="{{Hashids::encode(substr($item->COD_PRODUCTO, -13))}}"
                                  data-pref ="{{substr($item->COD_PRODUCTO,0,3)}}">
                                <td class="cell-detail">
                                  <span>
                                    <b>Nombre :</b>{{strlen($item->NOM_PRODUCTO)>50 ? substr($item->NOM_PRODUCTO,0,50).'...' : $item->NOM_PRODUCTO}} 
                                  </span>
                                  <span>
                                    <b>Stock :</b>{{number_format($item->STOCK,0)}}
                                  </span>
                                  <span>
                                    <b>Disponible :</b>{{number_format($item->CAN_PRODUCTO,0)}}
                                  </span>
                                </td>
                                {{-- <td>{{number_format($item->STOCK,0)}}</td> --}}
                                {{-- <td>{{number_format($item->CAN_PRODUCTO,0)}}</td> --}}
                                {{-- <td><input type="number" name='can_producto' id='can_producto{{ $index }}'  class="numentero input form-control input-xs" max="{{$item->CAN_PRODUCTO}}" min=1 value="{{ number_format($item->CAN_PRODUCTO,0)}}" step="1"> </td> --}}
                                <td style="text-align: center; vertical-align: middle;">
                                    <div style="display: inline-block; width: 130px;">
                                        <div class="input-group input-group-xs" style="margin: 0 auto; width: 100%;">
                                            <input type="number"
                                                name="can_producto"
                                                id="can_producto{{ $index }}"
                                                class="numentero input form-control input-xs text-center"
                                                style="font-weight: 700; color: #1a3a5c; border: 2px solid #3498db; background-color: #f4faff; border-radius: 4px; height: 32px; font-size: 14px; box-shadow: inset 0 1px 3px rgba(0,0,0,0.06);"
                                                max="{{ $item->CAN_PRODUCTO }}"
                                                min="1"
                                                value="{{ intval($item->CAN_PRODUCTO) }}"
                                                placeholder="Cant. a Transferir"
                                                title="Ingresa la cantidad a transferir (Máximo disponible: {{ intval($item->CAN_PRODUCTO) }})"
                                                step="1">
                                        </div>
                                    </div>
                                </td>

                                <td>{{ date("d/m/Y",strtotime($item->FEC_EMISION))}}</td>
                                <td>{{$item->NRO_SERIE}} - {{$item->NRO_DOC}}</td>
                                <td title="{{ $item->NOM_EMPR }}">{{strlen($item->NOM_EMPR)>30 ? substr($item->NOM_EMPR, 0, 30).'...' : $item->NOM_EMPR}}</td>
                                <td class='columna-precio @if(is_null($item->CAN_PRECIO_UNIT)) columna-default @else columna-success @endif'>
                                    @if(is_null($item->CAN_PRECIO_UNIT))
                                        0.00
                                    @else 
                                        <i class="mdi mdi-check-circle"></i>
                                        {{$item->CAN_PRECIO_UNIT}}
                                    @endif
                                </td>                                
                                <td style="text-align: center;">
                                  <a class="action-row arefregistraractivo" 
                                      data_producto='{{strlen($item->NOM_PRODUCTO)>60 ? substr($item->NOM_PRODUCTO,0,60).'...' : $item->NOM_PRODUCTO}}'
                                      href="{{ url('/registrar-activo-fijo/'.$idopcion.'/'.$item->COD_PRODUCTO.'/'.$item->COD_DOCUMENTO_CTBLE) }}"
                                      attr_href = "{{ url('/registrar-activo-fijo/'.$idopcion.'/'.$item->COD_PRODUCTO.'/'.$item->COD_DOCUMENTO_CTBLE) }}"
                                      >
                                    Transferir
                                  </a>
                                </td>
                              </tr>                    
                            @endforeach

                          </tbody>
                        </table>
                        </div>


                      </div>
                      
                      <!-- -->

                    </div>
                  </div>
                </div>
              </div>
            </div>




          </div>
        </div>
      </div>
    </div>
  </div>

@stop

@section('script')

<script src="{{ asset('public/js/general/inputmask/inputmask.js') }}" type="text/javascript"></script> 
    <script src="{{ asset('public/js/general/inputmask/inputmask.extensions.js') }}" type="text/javascript"></script> 
    <script src="{{ asset('public/js/general/inputmask/inputmask.numeric.extensions.js') }}" type="text/javascript"></script> 
    <script src="{{ asset('public/js/general/inputmask/inputmask.date.extensions.js') }}" type="text/javascript"></script> 
    <script src="{{ asset('public/js/general/inputmask/jquery.inputmask.js') }}" type="text/javascript"></script>

    <script src="{{ asset('public/lib/datatables/js/jquery.dataTables.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/js/dataTables.bootstrap.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/dataTables.buttons.js') }}" type="text/javascript"></script>

    <script>
      $(document).ready(function() {
        // Preparar contenedor en el título principal
        $('.panel-heading-divider').first().css('position', 'relative').append('<div id="export-buttons-container" style="position: absolute; right: 20px; top: 10px; z-index: 100;"></div>');

        // Esperar a que DataTables genere los botones y la paginación
        var checkExist = setInterval(function() {
          if ($('.dt-buttons').length) {
            // Mover botones CSV al título
            $('.dt-buttons').appendTo('#export-buttons-container');

            // Mover paginación e info FUERA del scroll container
            $('.tabla-scroll-container').each(function() {
              var $cont = $(this);
              var $pagina = $cont.find('.dataTables_paginate, .dataTables_info');
              if ($pagina.length) {
                var $extDiv = $('<div class="paginacion-externa"></div>');
                $cont.after($extDiv);
                $pagina.appendTo($extDiv);
              }
            });

            // Eliminar filas extra que DataTables agrega al thead
            $('.listatabla thead tr:not(:first-child)').remove();

            clearInterval(checkExist);
          }
        }, 200);
      });
    </script>

    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/buttons.html5.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/buttons.flash.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/buttons.print.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/buttons.colVis.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/buttons.bootstrap.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/js/app-tables-datatables.js?v='.$version) }}" type="text/javascript"></script>



    <script type="text/javascript">
      $(document).ready(function(){
        //initialize the javascript
        App.init();
        App.dataTables();
        $('[data-toggle="tooltip"]').tooltip(); 

        $('.dinero').inputmask({ 'alias': 'numeric', 
        'groupSeparator': ',', 'autoGroup': true, 'digits': 2, 
        'digitsOptional': false, 
        'prefix': '', 
        'placeholder': '0'});

      });
    </script>


		<script src="{{ asset('public/lib/datetimepicker/js/bootstrap-datetimepicker.min.js') }}" type="text/javascript"></script>
		<script src="{{ asset('public/js/logistica/activofijo.js?v='.time()) }}" type="text/javascript"></script> 
		<script src="{{ asset('public/js/catalogo/producto.js?v='.$version) }}" type="text/javascript"></script> 
    
@stop