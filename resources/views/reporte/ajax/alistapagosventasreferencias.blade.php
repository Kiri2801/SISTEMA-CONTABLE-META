<div class="table-responsive" style="overflow-x: auto; width: 100%;">
    <table id="table-pagosventasreferencias" class="table table-striped table-hover table-fw-widget">
        <thead>
            <tr>
                @if(count($listapagos) > 0)
                    @foreach((array)$listapagos[0] as $columna => $valor)
                        <th class="center" style="white-space: nowrap;">
                            {{ ucwords(strtolower(str_replace('_', ' ', $columna))) }}
                        </th>
                    @endforeach
                @else
                    <th class="center">Sin datos</th>
                @endif
            </tr>
        </thead>
        <tbody>
            @foreach($listapagos as $item)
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
        $('#table-pagosventasreferencias').DataTable({
            "language": {
                "url": "//cdn.datatables.net/plug-ins/1.10.16/i18n/Spanish.json"
            },
            "scrollX": true,
            responsive: false,
            dom: 'lBfrtip',
            buttons: [
                'copy', 'csv', 'excel', 'pdf', 'print'
            ]
        });
    });
</script>
