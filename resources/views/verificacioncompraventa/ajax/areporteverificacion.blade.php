@if(count($lista_reporte) > 0)
    <div class="table-responsive" style="overflow-x: auto;">
        <table id="table_verificacion" class="table table-striped table-hover table-fw-widget nowrap" style="width:100%">
            <thead>
            <tr>
                @foreach(array_keys((array)$lista_reporte[0]) as $header)
                    <th class="negrita">{{ strtoupper($header) }}</th>
                @endforeach
            </tr>
            </thead>
            <tbody>
            @foreach ($lista_reporte as $item)
                <tr>
                    @foreach((array)$item as $key => $val)
                        <td>{{ $val }}</td>
                    @endforeach
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>

    <script type="text/javascript">
        $(document).ready(function() {
            if ($.fn.DataTable.isDataTable('#table_verificacion')) {
                $('#table_verificacion').DataTable().destroy();
            }
            $('#table_verificacion').DataTable({
                responsive: false,
                scrollX: true,
                ordering: false,
                lengthMenu: [[100, 500, -1], [100, 500, "Todos"]],
                language: {
                    "sProcessing":     "Procesando...",
                    "sLengthMenu":     "Mostrar _MENU_ registros",
                    "sZeroRecords":    "No se encontraron resultados",
                    "sEmptyTable":     "Ningún dato disponible en esta tabla",
                    "sInfo":           "Mostrando registros del _START_ al _END_ de un total de _TOTAL_ registros",
                    "sInfoEmpty":      "Mostrando registros del 0 al 0 de un total de 0 registros",
                    "sInfoFiltered":   "(filtrado de un total de _MAX_ registros)",
                    "sSearch":         "Buscar:",
                    "oPaginate": {
                        "sFirst":    "Primero",
                        "sLast":     "Último",
                        "sNext":     "Siguiente",
                        "sPrevious": "Anterior"
                    }
                }
            });
        });
    </script>
@else
    <div class="alert alert-warning">No se encontraron registros para las fechas seleccionadas.</div>
@endif
