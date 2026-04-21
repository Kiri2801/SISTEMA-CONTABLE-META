<div class="table-responsive" style="overflow-x: auto; width: 100%;">
    <table id="table-compensaciones" class="table table-striped table-hover table-fw-widget">
        <thead>
            <tr>
                @if(count($lista_compensaciones) > 0)
                    @foreach((array)$lista_compensaciones[0] as $columna => $valor)
                        <th class="center" style="white-space: nowrap;">{{ $columna }}</th>
                    @endforeach
                @else
                    <th class="center">Sin datos</th>
                @endif
            </tr>
        </thead>
        <tbody>
            @foreach($lista_compensaciones as $item)
                <tr>
                    @foreach((array)$item as $valor)
                        <td style="white-space: nowrap;">{{ $valor }}</td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

<script type="text/javascript">
    $(document).ready(function() {
        $('#table-compensaciones').DataTable({
            "language": {
                "url": "//cdn.datatables.net/plug-ins/1.10.16/i18n/Spanish.json"
            },
            "scrollX": true,
            responsive: false, // Desactivamos responsive para forzar el scroll horizontal si es necesario
            dom: 'lBfrtip',
            buttons: [
                'copy', 'csv', 'excel', 'pdf', 'print'
            ]
        });
    });
</script>
