<style>
    /* Estilo de Tabla Premium */
    .table-premium {
        border-collapse: separate;
        border-spacing: 0;
        width: 100%;
        border-radius: 8px;
        overflow: hidden;
        border: 1px solid #e5e7eb;
        box-shadow: 0 1px 3px rgba(0,0,0,0.02);
    }
    
    .table-premium thead th {
        background-color: #1e293b !important; /* Slate oscuro elegante */
        color: #ffffff !important;
        font-weight: 600;
        font-size: 12px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        padding: 12px 10px;
        border: none !important;
    }

    .table-premium tbody tr {
        transition: background-color 0.2s ease;
    }

    .table-premium tbody tr:hover {
        background-color: #f8fafc !important; /* Sutil hover slate */
    }

    .table-premium td {
        padding: 10px;
        font-size: 13px;
        vertical-align: middle !important;
        border-bottom: 1px solid #f1f5f9 !important;
        color: #334155;
    }

    /* Badges Pill Premium */
    .pill-badge {
        font-weight: 600;
        font-size: 11px;
        letter-spacing: 0.5px;
        border-radius: 20px;
        padding: 4px 12px;
        display: inline-block;
        text-align: center;
        box-shadow: 0 1px 2px rgba(0,0,0,0.03);
    }

    .pill-badge-success {
        background-color: #dcfce7;
        color: #166534;
        border: 1px solid #bbf7d0;
    }

    .pill-badge-danger {
        background-color: #fee2e2;
        color: #991b1b;
        border: 1px solid #fecaca;
    }

    .pill-badge-warning {
        background-color: #fef3c7;
        color: #92400e;
        border: 1px solid #fde68a;
    }
</style>

<table id="table1" class="table table-striped table-hover table-premium" cellspacing="0" width="100%">
    <thead>
    <tr>
        <th>#</th>
        <th>Código OSIRIS</th>
        <th>RUC Proveedor</th>
        <th>Nombre Proveedor</th>
        <th>Comprobante OSIRIS</th>
        <th>F. Emisión OSIRIS</th>
        <th>Total OSIRIS</th>
        <th>Estado OSIRIS</th>
        <th>Estado SUNAT</th>
    </tr>
    </thead>
    <tbody>
    @foreach($listareporte as $index => $item)
        <tr>
            <td>{{ $index + 1 }}</td>
            <td class="negrita" style="color: #0f172a;">{{ $item['CODIGO_SISTEMA'] }}</td>
            <td>{{ $item['RUC_PROVEEDOR'] }}</td>
            <td>{{ $item['NOM_PROVEEDOR'] }}</td>
            <td>{{ $item['NRO_DOC_SISTEMA'] }}</td>
            <td>{{ date('d/m/Y', strtotime($item['FEC_EMISION_SISTEMA'])) }}</td>
            <td class="negrita" style="text-align: right;">{{ number_format($item['TOTAL_SISTEMA'], 4, '.', ',') }}</td>
            <td class="text-center">
                <span class="pill-badge pill-badge-success">{{ $item['ESTADO_SISTEMA'] }}</span>
            </td>
            <td class="text-center">
                @if($item['ESTADO_SUNAT'] === 'REVERTIDO')
                    <span class="pill-badge pill-badge-danger">REVERTIDO</span>
                @else
                    <span class="pill-badge pill-badge-warning">{{ $item['ESTADO_SUNAT'] }}</span>
                @endif
            </td>
        </tr>
    @endforeach
    </tbody>
</table>

@if(isset($ajax) && $ajax)
    <script type="text/javascript">
        $(document).ready(function () {
            App.dataTables();
        });
    </script>
@endif
