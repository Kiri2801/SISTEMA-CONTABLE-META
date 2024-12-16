<table id="sincompras" class="table table-striped table-borderless table-hover td-color-borde td-padding-7 listatabla">
    <thead>
    <tr>
        <th class='background-th-celeste'>
            <div class="text-center be-checkbox be-checkbox-sm has-primary">
                <input type="checkbox"
                       class="todo_asignar input_asignar"
                       id="todo_asignar"
                >
                <label for="todo_asignar"
                       data-atr="todas_asignar"
                       class="checkbox_asignar"
                       name="todo_asignar"
                ></label>
            </div>
        </th>
        <th class='center background-th-celeste' style="visibility:collapse; display:none;">CÓDIGO SERVICIO META -
            OSIRIS
        </th>

        <th class='center background-th-celeste' style="visibility:collapse; display:none;">CÓDIGO MATERIAL</th>
        <th class='center background-th-celeste'>MATERIAL / SERVICIO</th>
        <th class='center background-th-celeste' style="visibility:collapse; display:none;">CÓDIGO FAMILIA O CATEGORÍA
            OSIRIS
        </th>
        <th class='center background-th-celeste'>FAMILIA O CATEGORÍA OSIRIS</th>
        <th class='center background-th-celeste' style="visibility:collapse; display:none;">CÓDIGO SUB FAMILIA O
            SERVICIO OSIRIS
        </th>
        <th class='center background-th-celeste'>SUB FAMILIA O SERVICIO OSIRIS</th>
        <th class='center background-th-celeste' style="visibility:collapse; display:none;">CÓDIGO FAMILIA O CATEGORÍA
            CONTABILIDAD
        </th>
        <th class='center background-th-celeste'>FAMILIA O CATEGORÍA CONTABILIDAD</th>
        <th class='center background-th-celeste' style="visibility:collapse; display:none;">CÓDIGO SUB FAMILIA O
            SERVICIO CONTABILIDAD
        </th>
        <th class='center background-th-celeste'>SUB FAMILIA O SERVICIO CONTABILIDAD</th>
        <th class='center background-th-celeste' style="visibility:collapse; display:none;">CÓDIGO EMPRESA</th>
        <th class='center background-th-celeste'>ACCIONES</th>
        <th class='center background-th-celeste'>COMENTARIO</th>

        <th class='center background-th-verde' style="visibility:collapse; display:none;">COD. CC. VENTA TERCERO</th>
        <th class='center background-th-verde'>CC. VENTA TERCERO</th>
        <th class='center background-th-verde' style="visibility:collapse; display:none;">COD. CC. VENTA TERCERO NO
            EMITIDA
        </th>
        <th class='center background-th-verde'>CC. VENTA TERCERO NO EMITIDA</th>

        <th class='center background-th-verde' style="visibility:collapse; display:none;">COD. CC. VENTA RELACIONADO
        </th>
        <th class='center background-th-verde'>CC. VENTA RELACIONADO</th>
        <th class='center background-th-verde' style="visibility:collapse; display:none;">COD. CC. VENTA RELACIONADO NO
            EMITIDA
        </th>
        <th class='center background-th-verde'>CC. VENTA RELACIONADO NO EMITIDA</th>

        <th class='center background-th-verde' style="visibility:collapse; display:none;">COD. CC. COMPRA</th>
        <th class='center background-th-verde'>CC. COMPRA</th>

        <th class='center background-th-verde' style="visibility:collapse; display:none;">COD. CC. GASTO</th>
        <th class='center background-th-verde'>CC. GASTO</th>
        <th class='center background-th-verde' style="visibility:collapse; display:none;">COD. CC. GASTO NO EMITIDA</th>
        <th class='center background-th-verde'>CC. GASTO NO EMITIDA</th>

        <th class='center background-th-verde' style="visibility:collapse; display:none;">COD. CC. COSTO</th>
        <th class='center background-th-verde'>CC. COSTO</th>
        <th class='center background-th-verde' style="visibility:collapse; display:none;">COD. CC. COSTO NO EMITIDA</th>
        <th class='center background-th-verde'>CC. COSTO NO EMITIDA</th>

        <th class='center background-th-verde' style="visibility:collapse; display:none;">COD. CC. EXISTENCIA</th>
        <th class='center background-th-verde'>CC. EXISTENCIA</th>
        <th class='center background-th-verde' style="visibility:collapse; display:none;">COD. CC. EXISTENCIA NO
            EMITIDA
        </th>
        <th class='center background-th-verde'>CC. EXISTENCIA NO EMITIDA</th>

        <th class='center background-th-verde' style="visibility:collapse; display:none;">COD. CC. COSTO VENTA</th>
        <th class='center background-th-verde'>CC. COSTO VENTA</th>
        <th class='center background-th-verde' style="visibility:collapse; display:none;">COD. CC. COSTO VENTA NO
            EMITIDA
        </th>
        <th class='center background-th-verde'>CC. COSTO VENTA NO EMITIDA</th>

        <th class='center background-th-verde' style="visibility:collapse; display:none;">COD. CC. CONSUMO</th>
        <th class='center background-th-verde'>CC. CONSUMO</th>

        <th class='center background-th-celeste' style="visibility:collapse; display:none;">>CÓDIGO USUARIO CREACIÓN</th>
        <th class='center background-th-celeste' style="visibility:collapse; display:none;">FECHA CREACIÓN</th>
        <th class='center background-th-celeste' style="visibility:collapse; display:none;">>CÓDIGO USUARIO MODIFICACIÓN</th>
        <th class='center background-th-celeste' style="visibility:collapse; display:none;">FECHA MODIFICACIÓN</th>
        <th class='center background-th-celeste' style="visibility:collapse; display:none;">CÓDIGO ESTADO</th>
    </thead>
    <tbody>
    @foreach($listaservicio as $index => $item)
        <!--tr data_servicio_meta_osiris_id="{{$item->COD_SERV_CONT_SERV_OSIRIS}}" data_estado_id="{{$item->COD_ESTADO}}"
            class="dobleclickpc seleccionar"
            style="cursor: pointer; background: @--if($item->COD_ESTADO == 0) #ce8483 @--else white @--endif"
        -->
        <tr data_servicio_meta_osiris_id="{{$item->COD_SERV_CONT_SERV_OSIRIS}}" data_estado_id="{{$item->COD_ESTADO}}"
            style="background: @if($item->COD_ESTADO == 0) #ce8483 @else white @endif"
        >
            <td>

                <div class="text-center be-checkbox be-checkbox-sm has-primary">
                    <input type="checkbox"
                           class="{{$item->producto_id}}{{$index}} input_asignar"
                           id="{{$item->producto_id}}{{$index}}">

                    <label for="{{$item->producto_id}}{{$index}}"
                           data-atr="ver"
                           class="checkbox checkbox_asignar"
                           name="{{$item->producto_id}}{{$index}}"
                    ></label>
                </div>

            </td>

            <td style="visibility:collapse; display:none;">{{$item->COD_SERV_CONT_SERV_OSIRIS}}</td>
            <td style="visibility:collapse; display:none;">{{$item->COD_TIPO_PRODUCTO}}</td>
            <td>{{$item->TXT_TIPO_PRODUCTO}}</td>
            <td style="visibility:collapse; display:none;">{{$item->COD_CATEGORIA_PRODUCTO}}</td>
            <td>{{$item->TXT_CATEGORIA_PRODUCTO}}</td>
            <td style="visibility:collapse; display:none;">{{$item->COD_PRODUCTO}}</td>
            <td>{{$item->TXT_PRODUCTO}}</td>
            <td style="visibility:collapse; display:none;">{{$item->COD_CAT_SERV_CONT}}</td>
            <td>{{$item->TXT_CAT_SERV_CONT}}</td>
            <td style="visibility:collapse; display:none;">{{$item->COD_SERV_CONT}}</td>
            <td>{{$item->TXT_SERV_CONT}}</td>
            <td style="visibility:collapse; display:none;">{{$item->COD_EMPR}}</td>
            <!--td>{{--$item->EJERCICIO--}}</td-->
            <td class="rigth">
                <div class="btn-group btn-hspace">
                    <button type="button" data-toggle="dropdown" class="btn btn-default dropdown-toggle">
                        Acción <span class="icon-dropdown mdi mdi-chevron-down"></span>
                    </button>
                    <ul role="menu" class="dropdown-menu pull-right">
                        <li>
                            <a href="#" class="dobleclickpc" data_servicio_meta_osiris_id="{{$item->COD_SERV_CONT_SERV_OSIRIS}}" data_estado_id="{{$item->COD_ESTADO}}">
                                CONFIGURAR CUENTA
                            </a>
                        </li>
                        @if($item->GLOSA <> '')
                            <li>
                                <a href="#" class="clickdocasociados" data_servicio_meta_osiris_id="{{$item->COD_SERV_CONT_SERV_OSIRIS}}" data_estado_id="{{$item->COD_ESTADO}}" data_servicio_osiris_id="{{$item->COD_PRODUCTO}}">
                                    VER DOCUMENTOS ASOCIADOS
                                </a>
                            </li>
                        @endif
                    </ul>
                </div>
            </td>
            <td>{{$item->GLOSA}}</td>

            <td style="visibility:collapse; display:none;">{{$item->COD_CUENTA_VENTA_TERCERO}}</td>
            <td>{{$item->NRO_CUENTA_VENTA_TERCERO}}</td>
            <td style="visibility:collapse; display:none;">{{$item->COD_CUENTA_VENTA_TERCERO_NO_EMITIDA}}</td>
            <td>{{$item->NRO_CUENTA_VENTA_TERCERO_NO_EMITIDA}}</td>

            <td style="visibility:collapse; display:none;">{{$item->COD_CUENTA_VENTA_RELACIONADO}}</td>
            <td>{{$item->NRO_CUENTA_VENTA_RELACIONADO}}</td>
            <td style="visibility:collapse; display:none;">{{$item->COD_CUENTA_VENTA_RELACIONADO_NO_EMITIDA}}</td>
            <td>{{$item->NRO_CUENTA_VENTA_RELACIONADO_NO_EMITIDA}}</td>

            <td style="visibility:collapse; display:none;">{{$item->COD_CUENTA_COMPRA}}</td>
            <td>{{$item->NRO_CUENTA_COMPRA}}</td>

            <td style="visibility:collapse; display:none;">{{$item->COD_CUENTA_GASTO}}</td>
            <td>{{$item->NRO_CUENTA_GASTO}}</td>
            <td style="visibility:collapse; display:none;">{{$item->COD_CUENTA_GASTO_NO_EMITIDA}}</td>
            <td>{{$item->NRO_CUENTA_GASTO_NO_EMITIDA}}</td>

            <td style="visibility:collapse; display:none;">{{$item->COD_CUENTA_COSTO}}</td>
            <td>{{$item->NRO_CUENTA_COSTO}}</td>
            <td style="visibility:collapse; display:none;">{{$item->COD_CUENTA_COSTO_NO_EMITIDA}}</td>
            <td>{{$item->NRO_CUENTA_COSTO_NO_EMITIDA}}</td>

            <td style="visibility:collapse; display:none;">{{$item->COD_CUENTA_EXISTENCIA}}</td>
            <td>{{$item->NRO_CUENTA_EXISTENCIA}}</td>
            <td style="visibility:collapse; display:none;">{{$item->COD_CUENTA_EXISTENCIA_NO_EMITIDA}}</td>
            <td>{{$item->NRO_CUENTA_EXISTENCIA_NO_EMITIDA}}</td>

            <td style="visibility:collapse; display:none;">{{$item->COD_CUENTA_COSTO_VENTA}}</td>
            <td>{{$item->NRO_CUENTA_COSTO_VENTA}}</td>
            <td style="visibility:collapse; display:none;">{{$item->COD_CUENTA_COSTO_VENTA_NO_EMITIDA}}</td>
            <td>{{$item->NRO_CUENTA_COSTO_VENTA_NO_EMITIDA}}</td>

            <td style="visibility:collapse; display:none;">{{$item->COD_CUENTA_CONSUMO}}</td>
            <td>{{$item->NRO_CUENTA_CONSUMO}}</td>

            <td style="visibility:collapse; display:none;">{{$item->COD_USUARIO_CREA_AUD}}</td>
            <td style="visibility:collapse; display:none;">{{$item->FEC_USUARIO_CREA_AUD}}</td>
            <td style="visibility:collapse; display:none;">{{$item->COD_USUARIO_MODIF_AUD}}</td>
            <td style="visibility:collapse; display:none;">{{$item->FEC_USUARIO_MODIF_AUD}}</td>
            <td style="visibility:collapse; display:none;">{{$item->COD_ESTADO}}</td>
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
