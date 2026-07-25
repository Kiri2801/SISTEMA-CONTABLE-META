@if(count($lista_reporte) > 0)
    <div class="table-responsive" style="overflow-x: auto;">
        <table id="table_terceros_titulares" class="table table-striped table-hover table-fw-widget nowrap" style="width:100%">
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
@else
    <div class="alert alert-warning">No se encontraron registros para las fechas seleccionadas.</div>
@endif
