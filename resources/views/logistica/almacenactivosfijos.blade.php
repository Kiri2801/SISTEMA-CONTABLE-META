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
                      <li class="active"><a href="#activos" data-toggle="tab"><i class="mdi mdi-cube-outline"></i> 1. Activos Individuales</a></li>
                      <li><a href="#compuestos" data-toggle="tab"><i class="mdi mdi-layers"></i> 2. Activos Compuestos (Por Factura/OC)</a></li>
                      <li><a href="#obras" data-toggle="tab"><i class="mdi mdi-city"></i> 3. Obras y Proyectos</a></li>
                    </ul>
                    <div class="tab-content">
                      <!-- PESTAÑA 1: ACTIVOS INDIVIDUALES -->
                      <div class="tab-pane active cont" id="activos">
                        <div class="alert alert-info" style="margin-top: 10px; margin-bottom: 15px; border-left: 4px solid #3498db; background-color: #ebf5fb; color: #2c3e50;">
                          <i class="mdi mdi-information-outline" style="font-size: 18px; color: #3498db; vertical-align: middle; margin-right: 6px;"></i>
                          <b>Activos Fijos Individuales:</b> Transfiere productos ítem por ítem. Los productos con costo menor a 1/4 UIT están señalizados.
                        </div>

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
                              <th style="min-width: 140px; text-align: center;"><i class="mdi mdi-share" style="color: #3498db;"></i> CANT. A TRANSFERIR</th>
                              <th>FEC. DOCUMENTO</th>
                              <th>DOCUMENTO</th>
                              <th>PROVEEDOR</th>
                              <th class='columna-success-titulo'>COSTO UNIT.</th>
                              <th style="text-align: center;">ESTADO 1/4 UIT</th>
                              <th class='' style="text-align: center;">ACCI&Oacute;N</th>
                            </tr>
                          </thead>
                          <tbody>

                            @foreach($productos as $index => $item)
                              @php
                                $anio_item = date('Y', strtotime($item->FEC_EMISION));
                                $cuarto_uit_item = isset($uit_anuales[$anio_item]) ? (float)$uit_anuales[$anio_item] : 1337.50;
                                $es_menor_uit = (float)$item->CAN_PRECIO_UNIT < $cuarto_uit_item;
                              @endphp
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
                                  @if($es_menor_uit)
                                    <span class="label label-warning" style="font-size: 11px; padding: 3px 8px; border-radius: 3px;" title="Costo menor a 1/4 UIT (S/ {{ number_format($cuarto_uit_item, 2) }}). Debe ser gasto salvo que sea parte de un compuesto.">
                                      <i class="mdi mdi-alert"></i> Menor 1/4 UIT
                                    </span>
                                  @else
                                    <span class="label label-success" style="font-size: 11px; padding: 3px 8px; border-radius: 3px;" title="Supera 1/4 UIT (S/ {{ number_format($cuarto_uit_item, 2) }}). Califica como Activo Fijo.">
                                      <i class="mdi mdi-check"></i> Supera 1/4 UIT
                                    </span>
                                  @endif
                                </td>                                
                                <td style="text-align: center;">
                                  <a class="action-row arefregistraractivo btn btn-xs btn-primary" 
                                      style="color: #ffffff !important; font-weight: 600; padding: 5px 12px; border-radius: 4px;"
                                      data_producto='{{strlen($item->NOM_PRODUCTO)>60 ? substr($item->NOM_PRODUCTO,0,60).'...' : $item->NOM_PRODUCTO}}'
                                      href="{{ url('/registrar-activo-fijo/'.$idopcion.'/'.$item->COD_PRODUCTO.'/'.$item->COD_DOCUMENTO_CTBLE) }}"
                                      attr_href = "{{ url('/registrar-activo-fijo/'.$idopcion.'/'.$item->COD_PRODUCTO.'/'.$item->COD_DOCUMENTO_CTBLE) }}"
                                      >
                                    <i class="mdi mdi-arrow-right-bold"></i> Transferir
                                  </a>
                                </td>
                              </tr>                    
                            @endforeach

                          </tbody>
                        </table>
                        </div>
                      </div>
                      
                      <!-- PESTAÑA 2: ACTIVOS COMPUESTOS POR FACTURA -->
                      <div class="tab-pane cont" id="compuestos">
                        <div class="alert alert-info" style="margin-top: 10px; margin-bottom: 15px; border-left: 4px solid #3498db; background-color: #ebf5fb; color: #2c3e50;">
                          <i class="mdi mdi-information-outline" style="font-size: 18px; color: #3498db; vertical-align: middle; margin-right: 6px;"></i>
                          <b>Activos Compuestos:</b> Agrupa compras con múltiples ítems (repuestos, materiales de construcción, componentes) para consolidarlos en un solo Activo Fijo unificado o sumarlos a una Obra.
                        </div>

                        <div class="tabla-scroll-container">
                        <table id="tablecompuestos" class="tablaprecio table table-striped table-hover nowrap listatabla" style='width: 100%;'>
                          <thead>
                            <tr>
                              <th>DOCUMENTO</th>
                              <th>PROVEEDOR</th>
                              <th>FEC. EMISIÓN</th>
                              <th style="text-align: center;">TOTAL ÍTEMS</th>
                              <th class='columna-success-titulo'>TOTAL FACTURA</th>
                              <th style="text-align: center;">ESTADO 1/4 UIT</th>
                              <th style="text-align: center;">ACCI&Oacute;N</th>
                            </tr>
                          </thead>
                          <tbody>
                            @foreach($documentos_compuestos as $doc)
                              @php
                                $anio_doc = date('Y', strtotime($doc->FEC_EMISION));
                                $cuarto_uit_doc = isset($uit_anuales[$anio_doc]) ? (float)$uit_anuales[$anio_doc] : 1337.50;
                                $supera_uit = (float)$doc->total_monto >= $cuarto_uit_doc;
                              @endphp
                              <tr>
                                <td>
                                  <b>{{ $doc->NRO_SERIE }} - {{ $doc->NRO_DOC }}</b>
                                  <br><small style="color: #7f8c8d;">Ref: {{ $doc->COD_DOCUMENTO_CTBLE }}</small>
                                </td>
                                <td>
                                  <b>{{ strlen($doc->NOM_EMPR) > 35 ? substr($doc->NOM_EMPR, 0, 35).'...' : $doc->NOM_EMPR }}</b>
                                  @if(!empty($doc->NRO_DOCUMENTO))
                                    <br><small style="color: #7f8c8d;">RUC: {{ $doc->NRO_DOCUMENTO }}</small>
                                  @endif
                                </td>
                                <td>{{ date("d/m/Y", strtotime($doc->FEC_EMISION)) }}</td>
                                <td style="text-align: center;">
                                  <span class="badge badge-primary" style="background-color: #3498db; font-size: 13px; font-weight: 600; padding: 4px 10px;">
                                    {{ $doc->total_items }} {{ $doc->total_items == 1 ? 'ítem' : 'ítems' }}
                                  </span>
                                </td>
                                <td class='columna-precio columna-success' style="font-size: 14px; font-weight: 700;">
                                  <i class="mdi mdi-cash-multiple"></i> S/ {{ number_format($doc->total_monto, 2) }}
                                </td>
                                <td style="text-align: center;">
                                  @if($supera_uit)
                                    <span class="label label-success" style="font-size: 11px; padding: 3px 8px; border-radius: 3px;" title="Supera 1/4 UIT (S/ {{ number_format($cuarto_uit_doc, 2) }}). Califica como Activo Fijo.">
                                      <i class="mdi mdi-check"></i> Supera 1/4 UIT
                                    </span>
                                  @else
                                    <span class="label label-warning" style="font-size: 11px; padding: 3px 8px; border-radius: 3px;" title="Menor a 1/4 UIT (S/ {{ number_format($cuarto_uit_doc, 2) }}). Evaluar si es componente de un bien mayor.">
                                      <i class="mdi mdi-alert"></i> Menor 1/4 UIT
                                    </span>
                                  @endif
                                </td>
                                <td style="text-align: center;">
                                  <a class="btn btn-sm btn-primary" 
                                     href="{{ url('/registrar-activo-compuesto/'.$idopcion.'/'.$doc->COD_DOCUMENTO_CTBLE) }}"
                                     style="color: #ffffff !important; font-weight: 600; padding: 5px 12px; border-radius: 4px; box-shadow: 0 2px 5px rgba(52,152,219,0.3);">
                                    <i class="mdi mdi-layers"></i> Transferir Compuesto
                                  </a>
                                </td>
                              </tr>
                            @endforeach
                          </tbody>
                        </table>
                        </div>
                      </div>

                      <!-- PESTAÑA 3: OBRAS Y PROYECTOS -->
                      <div class="tab-pane cont" id="obras">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 10px; margin-bottom: 15px; flex-wrap: wrap; gap: 10px;">
                          <div class="alert alert-info" style="margin: 0; border-left: 4px solid #3498db; background-color: #ebf5fb; color: #2c3e50; flex: 1;">
                            <i class="mdi mdi-information-outline" style="font-size: 18px; color: #3498db; vertical-align: middle; margin-right: 6px;"></i>
                            <b>Obras y Proyectos:</b> Son los activos contenedores creados para acumular costos de construcción, remodelación o montaje.
                          </div>
                          <div>
                            <a href="{{ url('/registrar-obra-activo-fijo/'.$idopcion)}}" class="btn btn-success" style="font-weight: 700; padding: 8px 16px; border-radius: 4px;">
                              <i class="mdi mdi-plus-circle"></i> Crear Nueva Obra
                            </a>
                          </div>
                        </div>

                        <div class="tabla-scroll-container">
                        <table id="tableobrasalmacen" class="tablaprecio table table-striped table-hover nowrap listatabla" style='width: 100%;'>
                          <thead>
                            <tr>
                              <th>ITEM PLE</th>
                              <th>NOMBRE DE LA OBRA / PROYECTO</th>
                              <th>RESPONSABLE</th>
                              <th>FECHA REGISTRO</th>
                              <th>ESTADO</th>
                              <th class='columna-success-titulo'>COSTO ACUMULADO</th>
                              <th style="text-align: center;">ACCI&Oacute;N</th>
                            </tr>
                          </thead>
                          <tbody>
                            @foreach($obras as $item)
                              <tr>
                                <td><b>{{ $item->item_ple }}</b></td>
                                <td><b>{{ strlen($item->nombre) > 60 ? substr($item->nombre, 0, 60).'...' : $item->nombre }}</b></td>
                                <td>{{ strlen($item->CAD_RECIBE) > 40 ? substr($item->CAD_RECIBE, 0, 40).'...' : $item->CAD_RECIBE }}</td>
                                <td>{{ date("d/m/Y", strtotime($item->fecha_registro)) }}</td>
                                <td>
                                  <span class="label {{ $item->estado == 'OPERATIVO' ? 'label-success' : 'label-default' }}">
                                    {{ $item->estado }}
                                  </span>
                                </td>
                                <td class='columna-precio columna-success' style="font-weight: 700;">
                                  <i class="mdi mdi-check-circle"></i> S/ {{ number_format((float)$item->base_de_calculo, 2) }}
                                </td>
                                <td style="text-align: center; white-space: nowrap;">
                                  @if(trim($item->estado_depreciacion) == 'SIN DEPRECIAR')
                                    <button type="button" class="btn btn-xs btn-success btn-iniciar-deprec-obra" 
                                            data-id="{{ $item->id }}" 
                                            data-ple="{{ $item->item_ple }}" 
                                            data-nombre="{{ $item->nombre }}" 
                                            data-costo="{{ number_format((float)$item->base_de_calculo, 2) }}"
                                            data-categoria="{{ $item->categoria_activo_fijo_id }}"
                                            style="color: #ffffff !important; font-weight: 600; padding: 4px 10px; border-radius: 4px; margin-right: 4px;">
                                      <i class="mdi mdi-play-circle"></i> Iniciar Depreciaci&oacute;n
                                    </button>
                                    <a class="btn btn-xs btn-primary" href="{{ url('/modificar-obra/'.$idopcion.'/'.$item->id) }}" style="color: #ffffff !important; font-weight: 600; padding: 4px 10px; border-radius: 4px;">
                                      <i class="mdi mdi-edit"></i> Editar
                                    </a>
                                  @else
                                    <span class="label label-success" style="margin-right: 5px; font-size: 11px; padding: 3px 6px;">
                                      <i class="mdi mdi-check"></i> DEPRECIANDO
                                    </span>
                                    <a class="btn btn-xs btn-info" href="{{ url('/modificar-obra/'.$idopcion.'/'.$item->id) }}" style="color: #ffffff !important; font-weight: 600; padding: 4px 10px; border-radius: 4px;">
                                      <i class="mdi mdi-eye"></i> Ver
                                    </a>
                                  @endif
                                </td>
                              </tr>
                            @endforeach
                          </tbody>
                        </table>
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
        </div>
      </div>
    </div>
  </div>

  <!-- Modal Iniciar Depreciación de Obra -->
  <div id="modal-iniciar-depreciacion" class="modal fade" role="dialog" tabindex="-1">
    <div class="modal-dialog">
      <div class="modal-content" style="border-radius: 6px; overflow: hidden; box-shadow: 0 5px 25px rgba(0,0,0,0.3);">
        <div class="modal-header" style="background: linear-gradient(135deg, #1f4e78 0%, #2980b9 100%); color: #ffffff; padding: 15px 20px;">
          <button type="button" class="close" data-dismiss="modal" style="color: #ffffff; opacity: 0.8; font-size: 24px;">&times;</button>
          <h4 class="modal-title" style="font-weight: 700; display: flex; align-items: center; gap: 8px;">
            <i class="mdi mdi-play-circle" style="font-size: 22px;"></i> Culminar Obra e Iniciar Depreciaci&oacute;n
          </h4>
        </div>
        <form method="POST" action="{{ url('/iniciar-depreciacion-obra/'.$idopcion) }}" id="form-iniciar-deprec-obra">
          {{ csrf_field() }}
          <input type="hidden" name="obra_id" id="modal_obra_id" value="">
          <div class="modal-body" style="padding: 20px 25px;">
            <div class="alert alert-info" style="margin-bottom: 20px; font-size: 13px; line-height: 1.5; border-left: 4px solid #1f4e78; background-color: #f0f7fd; color: #1b4965;">
              <i class="mdi mdi-information-outline" style="font-size: 18px; vertical-align: middle;"></i>
              Al iniciar la depreciaci&oacute;n, la obra se dar&aacute; por <b>culminada</b>. Se consolidar&aacute; el costo acumulado total de todas las compras y documentos vinculados y empezar&aacute; a depreciarse a partir de la fecha indicada.
            </div>

            <div class="form-group">
              <label style="font-weight: 700; color: #2c3e50;">Obra / Proyecto:</label>
              <input type="text" id="modal_obra_nombre" class="form-control" readonly style="background-color: #f8f9fa; font-weight: 600; color: #1f4e78;">
            </div>

            <div class="row">
              <div class="col-xs-12 col-sm-6">
                <div class="form-group">
                  <label style="font-weight: 700; color: #2c3e50;">C&oacute;digo PLE:</label>
                  <input type="text" id="modal_obra_ple" class="form-control" readonly style="background-color: #f8f9fa; font-weight: 600;">
                </div>
              </div>
              <div class="col-xs-12 col-sm-6">
                <div class="form-group">
                  <label style="font-weight: 700; color: #2c3e50;">Costo Acumulado Registrado:</label>
                  <input type="text" id="modal_obra_costo" class="form-control" readonly style="background-color: #f8f9fa; font-weight: 700; color: #27ae60;">
                </div>
              </div>
            </div>

            <div class="form-group">
              <label style="font-weight: 700; color: #2c3e50;">Fecha Puesta en Marcha / Inicio Depreciaci&oacute;n: <span class="text-danger">*</span></label>
              <div class="input-group">
                <input type="text" name="fecha_inicio_depreciacion" id="modal_fecha_inicio_deprec" class="form-control filtro-fecha-rango" placeholder="dd/mm/yyyy" required value="{{ date('d/m/Y') }}" autocomplete="off">
                <span class="input-group-addon" style="cursor: pointer;" onclick="$('#modal_fecha_inicio_deprec').datetimepicker('show');">
                  <i class="mdi mdi-calendar" style="color: #1f4e78;"></i>
                </span>
              </div>
              <small class="text-muted">Fecha contable a partir de la cual se generar&aacute;n las cuotas mensuales de depreciaci&oacute;n.</small>
            </div>

            <div class="form-group">
              <label style="font-weight: 700; color: #2c3e50;">Clasificaci&oacute;n / Categor&iacute;a de Destino (Opcional):</label>
              <select name="categoria_id" id="modal_categoria_id" class="form-control">
                <option value="">-- Mantener categor&iacute;a actual de la obra --</option>
                @if(isset($combo_categoria_activo_fijo))
                  @foreach($combo_categoria_activo_fijo as $cat_id => $cat_nom)
                    @if(!empty($cat_id))
                      <option value="{{ $cat_id }}">{{ $cat_nom }}</option>
                    @endif
                  @endforeach
                @endif
              </select>
              <small class="text-muted">Si la obra se convierte en Maquinaria, Edificaciones u otra categor&iacute;a operativa, selecci&oacute;nala aqu&iacute;.</small>
            </div>
          </div>
          <div class="modal-footer" style="background-color: #f8f9fa; padding: 12px 20px;">
            <button type="button" class="btn btn-default" data-dismiss="modal" style="font-weight: 600;">Cancelar</button>
            <button type="submit" class="btn btn-success" style="font-weight: 700; background-color: #27ae60; border-color: #27ae60; color: #ffffff !important;">
              <i class="mdi mdi-check"></i> Confirmar e Iniciar Depreciaci&oacute;n
            </button>
          </div>
        </form>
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
          if ($('#activos .dt-buttons').length && $('#compuestos .dt-buttons').length && $('#obras .dt-buttons').length) {
            // Mover botones CSV al título envueltos en sus respectivos contenedores
            $('#activos .dt-buttons').wrap('<div id="btns-activos"></div>').parent().appendTo('#export-buttons-container');
            $('#compuestos .dt-buttons').wrap('<div id="btns-compuestos" style="display:none;"></div>').parent().appendTo('#export-buttons-container');
            $('#obras .dt-buttons').wrap('<div id="btns-obras" style="display:none;"></div>').parent().appendTo('#export-buttons-container');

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

        // Alternar visibilidad de botones de exportación al cambiar de pestaña
        $('a[data-toggle="tab"]').on('shown.bs.tab', function (e) {
          var target = $(e.target).attr("href");
          if(target == '#activos') {
            $('#btns-activos').show();
            $('#btns-compuestos').hide();
            $('#btns-obras').hide();
          } else if(target == '#compuestos') {
            $('#btns-activos').hide();
            $('#btns-compuestos').show();
            $('#btns-obras').hide();
          } else if(target == '#obras') {
            $('#btns-activos').hide();
            $('#btns-compuestos').hide();
            $('#btns-obras').show();
          }
        });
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

        // Abrir modal de Iniciar Depreciación de Obra
        $(document).on('click', '.btn-iniciar-deprec-obra', function(e) {
          e.preventDefault();
          var id = $(this).data('id');
          var ple = $(this).data('ple');
          var nombre = $(this).data('nombre');
          var costo = $(this).data('costo');
          var categoria = $(this).data('categoria');

          $('#modal_obra_id').val(id);
          $('#modal_obra_ple').val(ple);
          $('#modal_obra_nombre').val(nombre);
          $('#modal_obra_costo').val('S/ ' + costo);
          if (categoria) {
            $('#modal_categoria_id').val(categoria);
          } else {
            $('#modal_categoria_id').val('');
          }

          $('#modal-iniciar-depreciacion').modal('show');
        });

      });
    </script>


		<script src="{{ asset('public/lib/datetimepicker/js/bootstrap-datetimepicker.min.js') }}" type="text/javascript"></script>
		<script src="{{ asset('public/js/logistica/activofijo.js?v='.time()) }}" type="text/javascript"></script> 
		<script src="{{ asset('public/js/catalogo/producto.js?v='.$version) }}" type="text/javascript"></script> 
    
@stop