<style>
    .fila-descuadrada {
        background-color: #ffd0d0 !important; /* Rojo suave para descuadres */
        color: #721c24;
    }
    .fila-cuadrada {
        background-color: #d4edda !important; /* Verde suave para cuadrados */
        color: #155724;
    }
    .cursor-pointer {
        cursor: pointer;
    }
</style>

<div class="alert alert-warning alert-icon alert-dismissible" role="alert" style="padding: 10px; margin-bottom: 15px;">
    <div class="icon"><span class="mdi mdi-alert-circle-outline"></span></div>
    <div class="message">
        <strong>Resumen de Validación:</strong> Se muestran todos los modelos encontrados en el periodo. Las filas en <b>rojo</b> indican que el modelo está descuadrado (Diferencia != 0).
    </div>
</div>

<table id="tablevalidacuadre" class="table table-bordered table-hover td-color-borde td-padding-7 display nowrap" cellspacing="0" width="100%">
    <thead class="background-th-azul">
        <tr>
            <th>ID MODELO</th>
            <th>NOMBRE ASIENTO MODELO</th>
            <th>TOTAL DEBE</th>
            <th>TOTAL HABER</th>
            <th>DIFERENCIA</th>
            <th>ESTADO</th>
        </tr>
    </thead>
    <tbody>
        @foreach($listadatos as $item)
            <tr class="doubleclickvalida cursor-pointer @if(abs($item->DIFERENCIA) > 0.0001) fila-descuadrada @else fila-cuadrada @endif" 
                data-id-modelo="{{ $item->ASIENTO_MODELO_ID }}">
                <td>{{ $item->ASIENTO_MODELO_ID }}</td>
                <td>{{ $item->ASIENTO_MODELO_NOMBRE }}</td>
                <td class="text-right">{{ number_format($item->TOTAL_DEBE, 4, '.', ',') }}</td>
                <td class="text-right">{{ number_format($item->TOTAL_HABER, 4, '.', ',') }}</td>
                <td class="text-right"><strong>{{ number_format($item->DIFERENCIA, 4, '.', ',') }}</strong></td>
                <td class="text-center">
                    @if(abs($item->DIFERENCIA) > 0.0001)
                        <span class="label label-danger">DESCUADRADO</span>
                    @else
                        <span class="label label-success">CUADRADO</span>
                    @endif
                </td>
            </tr>
        @endforeach
    </tbody>
</table>

<script type="text/javascript">
    $(document).ready(function() {
        $('#tablevalidacuadre').DataTable({
            "order": [[ 4, "desc" ]], // Ordenar por diferencia por defecto
            "pageLength": 25,
            "language": {
                "url": "//cdn.datatables.net/plug-ins/1.10.16/i18n/Spanish.json"
            }
        });

        // Al hacer doble click en una fila de validación, cargar ese modelo en el combo y buscarlo
        $('.doubleclickvalida').on('dblclick', function(){
            let id_modelo = $(this).attr('data-id-modelo');
            $('#asiento_modelo_id').val(id_modelo).trigger('change');
            $('.buscarcuadrmodelo').trigger('click');
        });
    });
</script>
