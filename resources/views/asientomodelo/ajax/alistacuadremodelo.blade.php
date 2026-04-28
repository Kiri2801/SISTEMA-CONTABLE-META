<style>
    .fila-destino {
        background-color: #fff9db !important; /* Amarillo suave para destinos */
        color: #856404;
    }
    .fila-destino:hover {
        background-color: #fff3bf !important;
    }
    .cursor-pointer {
        cursor: pointer;
    }
</style>

<div class="alert alert-info alert-icon alert-dismissible" role="alert" style="padding: 10px; margin-bottom: 10px;">
    <div class="icon"><span class="mdi mdi-info-outline"></span></div>
    <div class="message">
        <strong>Tip:</strong> Haz <b>doble click</b> en una fila para exportar el detalle del asiento de esa cuenta. Las filas amarillas indican <b>Destinos</b> (IND_PRODUCTO = 2).
    </div>
</div>

<table id="tablecuadremodelo" class="table table-bordered table-hover td-color-borde td-padding-7 display nowrap" cellspacing="0" width="100%">
    <thead class="background-th-azul">
        <tr>
            <th>NRO CUENTA</th>
            <th>NOMBRE</th>
            <th>TOTAL DEBE</th>
            <th>TOTAL HABER</th>
            <th>IND PRODUCTO</th>
        </tr>
    </thead>
    <tbody>
        @foreach($listadatos as $item)
            <tr class="doubleclickdetalle cursor-pointer @if($item->MAX_IND_PRODUCTO == 2) fila-destino @endif" 
                data-nro-cuenta="{{ $item->nro_cuenta }}">
                <td>{{ $item->nro_cuenta }}</td>
                <td>{{ $item->nombre }}</td>
                <td class="text-right">{{ number_format($item->TOTAL_DEBE, 4, '.', ',') }}</td>
                <td class="text-right">{{ number_format($item->TOTAL_HABER, 4, '.', ',') }}</td>
                <td class="text-center">{{ $item->MAX_IND_PRODUCTO }}</td>
            </tr>
        @endforeach
    </tbody>
    <tfoot class="background-th-azul">
        <tr>
            <th colspan="2" class="text-right">TOTALES:</th>
            <th class="text-right">{{ number_format(collect($listadatos)->sum('TOTAL_DEBE'), 4, '.', ',') }}</th>
            <th class="text-right">{{ number_format(collect($listadatos)->sum('TOTAL_HABER'), 4, '.', ',') }}</th>
            <th></th>
        </tr>
    </tfoot>
</table>

@if(isset($ajax))
    <script type="text/javascript">
        $(document).ready(function(){
            $('#tablecuadremodelo').DataTable({
                "pageLength": 100,
                "order": [[ 0, "asc" ]]
            });
        });
    </script>
@endif
