<table class="table table-striped table-borderless" >

    <thead class="background-th-azul">
    <tr>
        <th>Tipo de asiento</th>
        <th>Observación</th>
        <th>Cantidad</th>
        {{--<th>Migrar</th>--}}
    </tr>
    </thead>

    <tbody class="no-border-x">

    <tr>

        <td>Ventas</td>
        <td>Ventas sin asientos</td>
        <td class="actions">
            <a href="{{ url('/gestion-observacion-documentos/3/'.$anio) }}">
                {{--<span class="badge badge-primary">{{count($lista_ventas)}}</span>--}}
                <span class="badge badge-primary">0</span>
            </a>
        </td>
        {{--
                <td class="actions">
                    <a href="{{ url('/migrar-ventas-empresas') }}" class='cargando'>
                        <span class="badge badge-primary">Migrar</span>
                    </a>
                </td>--}}

    </tr>

    <tr>

        <td>Ventas</td>
        <td>Productos sin configurar</td>
        <td class="actions">
            <a href="{{ url('/gestion-servicio-contabilidad-osiris-ventas/'.Hashids::encode('132').'/'.$anio) }}">
                {{--<span class="badge badge-primary">{{count($lista_productos_sc)}}</span>--}}
                <span class="badge badge-primary">0</span>
            </a>
        </td>
        {{--
        <td class="actions">
        </td>--}}

    </tr>

    <tr>

        <td>Compras</td>
        <td>Compras sin asientos</td>
        <td class="actions">
            <a href="{{ url('/gestion-observacion-documentos/4/'.$anio) }}">
                {{--<span class="badge badge-success">{{count($lista_compras)}}</span>--}}
                <span class="badge badge-success">0</span>
            </a>
        </td>

        {{--
        <td class="actions">
            <a href="{{ url('/migrar-compras') }}" class='cargando'>
                <span class="badge badge-primary">Migrar</span>
            </a>
        </td>--}}

    </tr>

    <tr>

        <td>Compras</td>
        <td>Productos sin configurar</td>
        <td class="actions">
            <a href="{{ url('/gestion-servicio-contabilidad-osiris-compras/'.Hashids::encode('131').'/'.$anio) }}">
                <span class="badge badge-success">{{count($lista_productos_sc_comp)}}</span>
            </a>
        </td>
        {{--
        <td class="actions">
        </td>--}}

    </tr>

    </tbody>

</table>
