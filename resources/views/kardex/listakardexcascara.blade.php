<!-- @DPZ1-->
@extends('template_lateral')
@section('style')
    <link rel="stylesheet" type="text/css"
          href="{{ asset('public/lib/datatables/css/dataTables.bootstrap.min.css') }} "/>
    <link rel="stylesheet" type="text/css"
          href="{{ asset('public/lib/datatables/css/responsive.dataTables.min.css') }} "/>
    <link rel="stylesheet" type="text/css"
          href="{{ asset('public/lib/datetimepicker/css/bootstrap-datetimepicker.min.css') }} "/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/select2/css/select2.min.css') }} "/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/bootstrap-slider/css/bootstrap-slider.css') }} "/>
    <link href="https://cdn.jsdelivr.net/npm/gridjs/dist/theme/mermaid.min.css" rel="stylesheet"/>
    <style>
        .mdi--file-excel {
            display: inline-block;
            width: 1.2em;
            height: 1.2em;
            color: #2e7d32; /* verde estilo Excel */
            --svg: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'%3E%3Cpath fill='%23000' d='M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8zm1.8 18H14l-2-3.4l-2 3.4H8.2l2.9-4.5L8.2 11H10l2 3.4l2-3.4h1.8l-2.9 4.5zM13 9V3.5L18.5 9z'/%3E%3C/svg%3E");
            background-color: #2e7d32;
            -webkit-mask-image: var(--svg);
            mask-image: var(--svg);
            -webkit-mask-repeat: no-repeat;
            mask-repeat: no-repeat;
            -webkit-mask-size: 100% 100%;
            mask-size: 100% 100%;
        }

        .badgex {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            border: 1px solid #2e7d32; /* borde verde Excel */
            border-radius: 4px;
            background-color: #e8f5e9; /* fondo verde claro */
            color: #2e7d32;
            font-weight: 500;
            text-decoration: none;
            cursor: pointer;
            transition: background-color 0.2s ease;
        }

        .badgex:hover {
            background-color: #c8e6c9;
        }

        .badgeblue {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            border: 1px solid #0d6efd; /* borde azul bootstrap */
            border-radius: 4px;
            background-color: #e7f1ff; /* fondo azul claro */
            color: #0d6efd;
            font-weight: 500;
            text-decoration: none;
            cursor: pointer;
            transition: background-color 0.2s ease;
        }

        .badgeblue:hover {
            background-color: #bbdefb;
        }

        .mdi--file-excel {
            display: inline-block;
            width: 1em;
            height: 1em;
            --svg: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'%3E%3Cpath fill='%23000' d='M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8zm1.8 18H14l-2-3.4l-2 3.4H8.2l2.9-4.5L8.2 11H10l2 3.4l2-3.4h1.8l-2.9 4.5zM13 9V3.5L18.5 9z'/%3E%3C/svg%3E");
            background-color: currentColor;
            -webkit-mask-image: var(--svg);
            mask-image: var(--svg);
            -webkit-mask-repeat: no-repeat;
            mask-repeat: no-repeat;
            -webkit-mask-size: 100% 100%;
            mask-size: 100% 100%;
        }
    </style>
@stop
@section('section')

    <div class="be-content reporte_cascara">
        <div class="main-content container-fluid">

            <!--Basic forms-->
            <div class="row">
                <div class="col-md-12">
                    <div class="panel panel-default panel-border-color panel-border-color-primary">
                        <div class="panel-heading panel-heading-divider">{{ $titulo }}

                            @if ($esCostoProduccion == 'CP')
                                <div class="tools tooltiptop">
                                    {{-- <a href="#" class="tooltipcss opciones generarcostoproduccion">
                                        <span class="badgex">
                                                        <span class="icon mdi mdi-search"></span>
                                                        <span>Buscar</span>
                                                    </span>
                                    </a> --}}
                                    <a href="{{ url('/descargar-kardex-cascara') }}" a
                                       target="_blank"
                                       class="tooltipcss opciones btn-listar-reporte-cascara"
                                       data-href="{{ url('/descargar-kardex-cascara') }}"
                                       m_tipo="HOC">
                                        <span class="badgex">
                                                        <span class="icon mdi mdi--file-excel"></span>
                                                        <span>Reporte Costo</span>
                                                    </span>
                                    </a>
                                    <a href="{{ url('/descargar-kardex-cascara') }}"
                                       target="_blank"
                                       data-href="{{ url('/descargar-kardex-cascara') }}"
                                       class="btn-listar-reporte-cascara btndetallesunat"
                                       m_tipo="VAL">
                                                    <span class="badgex">
                                                        <span class="icon mdi mdi--file-excel"></span>
                                                        <span>Validación</span>
                                                    </span>
                                    </a>
                                    <a href="{{ url('/descargar-kardex-cascara') }}"
                                       target="_blank"
                                       data-href="{{ url('/descargar-kardex-cascara') }}"
                                       class="btn-listar-reporte-cascara btndetallesunat"
                                       m_tipo="DET">
                                              <span class="badgex">
                                                  <span class="icon mdi mdi--file-excel"></span>
                                                  <span>Costo Detalle</span>
                                              </span>
                                    </a>
                                </div>
                            @endif

                            <span class="panel-subtitle">Descargar Reporte</span></div>

                        <div class="filtrotabla panel-body">
                            <form method="POST"
                                  id='formasiento'
                                  action="{{ url('/gestion-asiento/'.$idopcion) }}"
                                  style="border-radius: 0px;"
                                  class="form-horizontal group-border-dashed">
                                {{ csrf_field() }}


                                <div class="col-sm-4">

                                    <div class="form-group quitar-tb">
                                        <label class="col-sm-12 control-label izquierda">Fecha Inicio</label>
                                        <div class="col-sm-12">
                                            <div data-min-view="2"
                                                 data-date-format="dd-mm-yyyy"
                                                 class="input-group date datetimepicker"
                                                 style='padding: 0px 0;margin-top: -3px;'>
                                                <input size="16" type="text"
                                                       placeholder="Fecha Inicio"
                                                       id='fechainicio'
                                                       name='fechainicio'
                                                       value='01-01-2026'
                                                       class="form-control input-sm"/>
                                                <span class="input-group-addon btn btn-primary"><i
                                                            class="icon-th mdi mdi-calendar"></i></span>
                                            </div>

                                        </div>
                                    </div>

                                    <div class="form-group quitar-tb" style="display: none;">
                                        <label class="col-sm-12 control-label izquierda">Empresa :</label>
                                        <div class="col-sm-12 abajocaja">
                                            {!! Form::select( 'cod_empr', $combo_empresa, $combo_emp_sel,
                                                              [
                                                                'class'       => 'select2 form-control control input-xs' ,
                                                                'id'          => 'cod_empr',
                                                                'required'    => '',
                                                                'data-aw'     => '1',
                                                              ]) !!}
                                        </div>
                                    </div>

                                    <div class="form-group quitar-tb">
                                        <label class="col-sm-12 control-label izquierda">{{$nombre_proceso}} :</label>
                                        <div class="col-sm-12 abajocaja">
                                            {!! Form::select( 'cod_proceso', $combo_proceso, $combo_pro_sel,
                                                              [
                                                                'class'       => 'select2 form-control control input-xs' ,
                                                                'id'          => 'cod_proceso',
                                                                'required'    => '',
                                                                'data-aw'     => '1',
                                                              ]) !!}
                                        </div>
                                    </div>

                                </div>


                                <div class="col-sm-4">

                                    <div class="form-group quitar-tb">
                                        <label class="col-sm-12 control-label izquierda">Fecha Fin</label>
                                        <div class="col-sm-12">
                                            <div data-min-view="2"
                                                 data-date-format="dd-mm-yyyy"
                                                 class="input-group date datetimepicker2"
                                                 style='padding: 0px 0;margin-top: -3px;'>
                                                <input size="16" type="text"
                                                       placeholder="Fecha Fin"
                                                       id='fechafin'
                                                       name='fechafin'
                                                       class="form-control input-sm"/>
                                                <span class="input-group-addon btn btn-primary"><i
                                                            class="icon-th mdi mdi-calendar"></i></span>
                                            </div>
                                        </div>
                                    </div>


                                    <div class="form-group quitar-tb">
                                        <label class="col-sm-12 control-label izquierda">Centro :</label>
                                        <div class="col-sm-8 abajocaja">
                                            {!! Form::select( 'cod_centro', $combo_centro, $combo_cen_sel,
                                                              [
                                                                'class'       => 'select2 form-control control input-xs' ,
                                                                'id'          => 'cod_centro',
                                                                'required'    => '',
                                                                'data-aw'     => '1',
                                                              ]) !!}
                                        </div>
                                        <div class="col-sm-4" style="margin-top: -3px; padding-left: 0;">
                                            @if ($esCostoProduccion == 'CP')
                                                <a href="#" class="tooltipcss opciones generarcostoproduccion" style="display: inline-block; margin-top: 2px;">
                                                    <span class="badgeblue">
                                                        <span class="icon mdi mdi-search"></span>
                                                        <span>Buscar</span>
                                                    </span>
                                                </a>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>

                        @if ($esCostoProduccion === 'CP')
                            <div class='listajax'>

                            </div>
                        @else
                            <div class="col-md-8">
                                <div class="panel panel-default panel-table">
                                    <div class="panel-body table-responsive">
                                        <table class="table table-striped table-borderless">
                                            <thead>
                                            <tr>
                                                <th>Nombre</th>
                                                <th>Acción</th>
                                            </tr>
                                            </thead>
                                            <tbody class="no-border-x">

                                            @if ($esCostoProduccion === 'CP')
                                                <tr>
                                                    <td>Determinación de Costo Producción</td>
                                                    <td class="actions">
                                                        <a href="{{ url('/descargar-kardex-cascara') }}"
                                                           target="_blank"
                                                           data-href="{{ url('/descargar-kardex-cascara') }}"
                                                           class="btn-listar-reporte-cascara btndetallesunat"
                                                           m_tipo="HOC">
                                                    <span class="badgex">
                                                        <span class="icon mdi mdi--file-excel"></span>
                                                        <span>Descargar Reporte</span>
                                                    </span>
                                                        </a>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td>Validación Costo Producción</td>
                                                    <td class="actions">
                                                        <a href="{{ url('/descargar-kardex-cascara') }}"
                                                           target="_blank"
                                                           data-href="{{ url('/descargar-kardex-cascara') }}"
                                                           class="btn-listar-reporte-cascara btndetallesunat"
                                                           m_tipo="VAL">
                                                    <span class="badgex">
                                                        <span class="icon mdi mdi--file-excel"></span>
                                                        <span>Descargar Reporte</span>
                                                    </span>
                                                        </a>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td colspan=2></td>
                                                </tr>
                                            @elseif($esCostoProduccion === 'CU')
                                                <tr>
                                                    <td>Determinación Costo Unitario</td>
                                                    <td class="actions">
                                                        <a href="{{ url('/descargar-kardex-cascara') }}"
                                                           target="_blank"
                                                           data-href="{{ url('/descargar-kardex-cascara') }}"
                                                           class="btn-listar-reporte-cascara btndetallesunat"
                                                           m_tipo="CXU">
                                                    <span class="badgex">
                                                        <span class="icon mdi mdi--file-excel"></span>
                                                        <span>Descargar Reporte</span>
                                                    </span>
                                                        </a>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td colspan=2></td>
                                                </tr>
                                            @else
                                                <!-- <tr>
                                            <td>Reporte Kardex Cáscara</td>
                                            <td class="actions">
                                                <a href="{{ url('/descargar-kardex-cascara') }}"
                                                  target="_blank"
                                                  data-href="{{ url('/descargar-kardex-cascara') }}"
                                                  class="btn-listar-reporte-cascara btndetallesunat"
                                                  m_tipo="CAS">
                                                    <span class="badgex">
                                                        <span class="icon mdi mdi--file-excel"></span>
                                                        <span>Descargar Reporte</span>
                                                    </span>
                                                </a>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td>Reporte Kardex Cáscara Unión</td>
                                            <td class="actions">
                                                <a href="{{ url('/descargar-kardex-cascara') }}"
                                                  target="_blank"
                                                  data-href="{{ url('/descargar-kardex-cascara') }}"
                                                  class="btn-listar-reporte-cascara btndetallesunat"
                                                  m_tipo="UNI">
                                                    <span class="badgex">
                                                        <span class="icon mdi mdi--file-excel"></span>
                                                        <span>Descargar Reporte</span>
                                                    </span>
                                                </a>
                                            </td>
                                        </tr> -->
                                                <!-- <tr>
                                            <td>Reporte Kardex Envases</td>
                                            <td class="actions">
                                                <a href="{{ url('/descargar-kardex-cascara') }}"
                                                  target="_blank"
                                                  data-href="{{ url('/descargar-kardex-cascara') }}"
                                                  class="btn-listar-reporte-cascara btndetallesunat"
                                                  m_tipo="ENV">

                                                    <span class="badgex">
                                                        <span class="icon mdi mdi--file-excel"></span>
                                                        <span>Descargar Reporte</span>
                                                    </span>
                                                        </a>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td>Reporte Kardex Bobinas</td>
                                                    <td class="actions">
                                                        <a href="{{ url('/descargar-kardex-cascara') }}"
                                                           target="_blank"
                                                           data-href="{{ url('/descargar-kardex-cascara') }}"
                                                           class="btn-listar-reporte-cascara btndetallesunat"
                                                           m_tipo="BOB">
                                                    <span class="badgex">
                                                        <span class="icon mdi mdi--file-excel"></span>
                                                        <span>Descargar Reporte</span>
                                                    </span>
                                                        </a>
                                            </td>
                                        </tr> -->
                                                <tr>
                                                    <td>Reporte Kardex</td>
                                                    <td class="actions">
                                                        <a href="{{ url('/descargar-kardex-cascara') }}"
                                                           target="_blank"
                                                           data-href="{{ url('/descargar-kardex-cascara') }}"
                                                           class="btn-listar-reporte-cascara btndetallesunat"
                                                           m_tipo="PRT">
                                                    <span class="badgex">
                                                        <span class="icon mdi mdi--file-excel"></span>
                                                        <span>Descargar Reporte</span>
                                                    </span>
                                                        </a>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td colspan=2></td>
                                                </tr>
                                            @endif
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        @endif

                 <div class="col-md-8">
                  <ul >
                    <!--                              
                     <li>
                      <a  href="{{ url('/descargar-kardex-cascara') }}" target="_blank" data-href="{{ url('/descargar-kardex-cascara') }}" class="btn-listar-reporte-cascara" m_tipo = "CAS">
                        Reporte Kardex Cascara
                      </a>
                    </li>

                    <li>
                      <a  href="{{ url('/descargar-kardex-cascara') }}" target="_blank" data-href="{{ url('/descargar-kardex-cascara') }}" class="btn-listar-reporte-cascara" m_tipo = "UNI">
                        Reporte Kardex Unión Cascara
                      </a>
                    </li>

                    <li>
                      <a href="{{ url('/descargar-kardex-cascara') }}" target="_blank" data-href="{{ url('/descargar-kardex-cascara') }}"  class="btn-listar-reporte-cascara" m_tipo = "ENV">
                        Reporte Kardex Envases
                      </a>
                    </li>

                    <li>
                      <a href="{{ url('/descargar-kardex-cascara') }}" target="_blank" data-href="{{ url('/descargar-kardex-cascara') }}"  class="btn-listar-reporte-cascara" m_tipo = "BOB">
                        Reporte Kardex Bobinas
                      </a>
                    </li>

                    <li>
                      <a href="{{ url('/descargar-kardex-cascara') }}" target="_blank" data-href="{{ url('/descargar-kardex-cascara') }}"  class="btn-listar-reporte-cascara" m_tipo = "PRT">
                        Reporte Kardex Producto Terminado
                      </a>
                    </li>

                    <li>
                      <a href="{{ url('/descargar-kardex-cascara') }}" target="_blank" data-href="{{ url('/descargar-kardex-cascara') }}"  class="btn-listar-reporte-cascara" m_tipo = "HOC">
                        Reporte Hoja de Costos
                      </a>   
                    </li>  
                                              
                  <hr --> 
                   <li>
                      <a href="{{ url('/descargar-kardex-cascara') }}" target="_blank" data-href="{{ url('/descargar-kardex-cascara') }}"  class="btn-listar-reporte-cascara" m_tipo = "LIN">
                        Reporte Produccion Lineal
                      </a>
                    </li>

                    <li>
                      <a href="{{ url('/descargar-kardex-cascara') }}" target="_blank" data-href="{{ url('/descargar-kardex-cascara') }}"  class="btn-listar-reporte-cascara" m_tipo = "LIH">
                        Reporte Produccion Lineal Historico
                      </a>
                    </li>

                    <li>
                      <a href="{{ url('/descargar-kardex-cascara') }}" target="_blank" data-href="{{ url('/descargar-kardex-cascara') }}"  class="btn-listar-reporte-cascara" m_tipo = "VER">
                        Reporte Produccion Vertical
                      </a>
                    </li>

                    <li>
                      <a href="{{ url('/descargar-kardex-cascara') }}" target="_blank" data-href="{{ url('/descargar-kardex-cascara') }}"  class="btn-listar-reporte-cascara" m_tipo = "VEH">
                        Reporte Produccion Vertical Historico
                      </a>
                    </li>

                  </ul>
                </div>

                    </div>
                </div>
            </div>
        </div>
    </div>

@stop

@section('script')
    <script src="{{ asset('public/lib/datatables/js/jquery.dataTables.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/js/dataTables.bootstrap.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/dataTables.buttons.js') }}"
            type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/jszipoo.min.js') }}"
            type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/pdfmake.min.js') }}"
            type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/vfs_fonts.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/buttons.html5.js') }}"
            type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/buttons.flash.js') }}"
            type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/buttons.print.js') }}"
            type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/buttons.colVis.js') }}"
            type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/buttons.bootstrap.js') }}"
            type="text/javascript"></script>
    <script src="{{ asset('public/js/app-tables-datatables.js?v='.$version) }}" type="text/javascript"></script>

    <script src="{{ asset('public/js/general/inputmask/inputmask.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/js/general/inputmask/inputmask.extensions.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/js/general/inputmask/inputmask.numeric.extensions.js') }}"
            type="text/javascript"></script>
    <script src="{{ asset('public/js/general/inputmask/inputmask.date.extensions.js') }}"
            type="text/javascript"></script>
    <script src="{{ asset('public/js/general/inputmask/jquery.inputmask.js') }}" type="text/javascript"></script>

    <script src="{{ asset('public/lib/jquery-ui/jquery-ui.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/jquery.nestable/jquery.nestable.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/moment.js/min/moment.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datetimepicker/js/bootstrap-datetimepicker.min.js') }}"
            type="text/javascript"></script>
    <script src="{{ asset('public/lib/select2/js/select2.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/bootstrap-slider/js/bootstrap-slider.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/js/app-form-elements.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/parsley/parsley.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/jquery.niftymodals/dist/jquery.niftymodals.js') }}"
            type="text/javascript"></script>
    <script src="https://cdn.jsdelivr.net/npm/gridjs/dist/gridjs.umd.js"></script>

    <script type="text/javascript">

        $.fn.niftyModal('setDefaults', {
            overlaySelector: '.modal-overlay',
            closeSelector: '.modal-close',
            classAddAfterOpen: 'modal-show',
        });

        $(document).ready(function () {
            //initialize the javascript
            App.init();
            App.formElements();
            App.dataTables();
            $('[data-toggle="tooltip"]').tooltip();
            $('form').parsley();

            $('.dinero').inputmask({
                'alias': 'numeric',
                'groupSeparator': ',', 'autoGroup': true, 'digits': 4,
                'digitsOptional': false,
                'prefix': '',
                'placeholder': '0'
            });

            $('.datetimepicker2').datetimepicker({
                autoclose: true,
                pickerPosition: "bottom-left",
                componentIcon: '.mdi.mdi-calendar',
                navIcons: {
                    rightIcon: 'mdi mdi-chevron-right',
                    leftIcon: 'mdi mdi-chevron-left'
                },

            });


        });
    </script>

    <!-- Modal de Desglose de Cálculo Costo de Lote -->
    <div class="modal fade" id="modal-detalle-lote" tabindex="-1" role="dialog" aria-labelledby="modalDetalleLoteLabel" style="z-index: 9999;">
        <div class="modal-dialog modal-lg" role="document" style="width: 90%; max-width: 1200px; margin: 30px auto;">
            <div class="modal-content" style="border-radius: 8px; overflow: hidden; box-shadow: 0 5px 15px rgba(0,0,0,0.1); border: none;">
                <div class="modal-header" style="background-color: #1e293b; color: #ffffff; padding: 15px 20px; border-bottom: none;">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="color: #ffffff; opacity: 0.8; font-size: 22px; font-weight: 300; margin-top: -2px;"><span aria-hidden="true">&times;</span></button>
                    <h4 class="modal-title" id="modalDetalleLoteLabel" style="font-weight: 700; text-transform: uppercase; font-size: 13px; display: flex; align-items: center; gap: 8px; margin: 0; letter-spacing: 0.5px;">
                        <i class="mdi mdi-calculator" style="font-size: 18px; color: #38bdf8;"></i> Desglose del Cálculo Matemático del Costo Unitario (CU)
                    </h4>
                </div>
                <div class="modal-body" id="modal-detalle-lote-body" style="background-color: #f8fafc; padding: 20px; max-height: 75vh; overflow-y: auto;">
                    <div class="text-center" style="padding: 40px 0;">
                        <i class="mdi mdi-refresh mdi-spin" style="font-size: 32px; color: #0284c7;"></i>
                        <p style="margin-top: 15px; color: #64748b; font-weight: 600; font-size: 12px;">Cargando desglose de cálculos matemáticos...</p>
                    </div>
                </div>
                <div class="modal-footer" style="background-color: #f1f5f9; padding: 12px 20px; border-top: 1px solid #e2e8f0; margin-top: 0; text-align: right;">
                    <button type="button" class="btn btn-default" data-dismiss="modal" style="background-color: #ffffff; border-color: #cbd5e1; color: #475569; font-weight: 600; font-size: 12px; padding: 6px 15px; border-radius: 4px; box-shadow: 0 1px 2px rgba(0,0,0,0.05); transition: all 0.2s;">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

    <script src="{{ asset('public/js/asiento/asiento.js?v='.$version.'&t='.time()) }}" type="text/javascript"></script>

@stop
