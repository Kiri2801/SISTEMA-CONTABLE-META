@php
    $collection = collect($listacuentacontable);
    $grouped1 = $collection->groupBy('nivel1');
@endphp

<style>
    .header-nivel1 {
        background-color: #4b6cb7 !important;
        color: #ffffff !important;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 1px;
        font-size: 14px;
        vertical-align: middle;
    }
    .header-nivel2 {
        background-color: #b3cde0 !important;
        color: #2c3e50 !important;
        font-weight: 700;
        font-size: 13px;
        padding-left: 20px !important;
    }
    .header-nivel3 {
        background-color: #00d2ff !important;
        background: -webkit-linear-gradient(to right, #3a7bd5, #00d2ff) !important;
        background: linear-gradient(to right, #3a7bd5, #00d2ff) !important;
        color: #ffffff !important;
        font-weight: 600;
        font-size: 13px;
        padding-left: 35px !important;
    }
    .cuenta-row {
        background-color: #fdfdfd;
        color: #555;
        font-size: 12px;
        transition: background 0.3s;
    }
    .cuenta-row:hover {
        background-color: #f1f4f9;
        color: #000;
    }
    .cuenta-row td {
        padding-left: 50px !important;
        border-bottom: 1px solid #eee !important;
    }
    .monto-column {
        text-align: right;
        font-family: 'Courier New', Courier, monospace;
        font-weight: 600;
    }
</style>

<div class="table-responsive">
    <table id="estadosituacionnuevo" class="table table-hover td-color-borde display nowrap" cellspacing="0" width="100%">
        <thead>
            <tr class="background-th-azul">
                <th style="width: 75%; border-radius: 5px 0 0 0;">DESCRIPCIÓN</th>
                <th style="width: 25%; text-align: right; border-radius: 0 5px 0 0;">SALDO (MN)</th>
            </tr>
        </thead>
        <tbody>
            @foreach($grouped1 as $nivel1 => $items1)
                {{-- NIVEL 1 --}}
                <tr class="header-nivel1">
                    <td>{{ $nivel1 }}</td>
                    <td class="monto-column">
                        @if($items1->isNotEmpty())
                            ({{ $listaperiodo->first()->TXT_NOMBRE . ' / ' . $listaperiodo->first()->COD_ANIO }})
                        @endif
                    </td>
                </tr>

                @foreach($items1->groupBy('nivel2') as $nivel2 => $items2)
                    {{-- NIVEL 2 --}}
                    <tr class="header-nivel2">
                        <td>{{ $nivel2 }}</td>
                        <td class="monto-column"></td>
                    </tr>

                    @foreach($items2->groupBy('nivel3') as $nivel3 => $items3)
                        {{-- NIVEL 3 --}}
                        <tr class="header-nivel3">
                            <td>{{ $nivel3 }}</td>
                            <td class="monto-column">
                                @php
                                    $total_n3 = $items3->sum('SALDO_MN');
                                @endphp
                                {{ number_format($total_n3, 4, '.', ',') }}
                            </td>
                        </tr>

                        @foreach($items3 as $item)
                            {{-- Rows: Account Rows --}}
                            <tr class="cuenta-row">
                                <td>{{ $item->nombre_cuenta }}</td>
                                <td class="monto-column">
                                    {{ number_format($item->SALDO_MN, 4, '.', ',') }}
                                </td>
                            </tr>
                        @endforeach
                    @endforeach
                @endforeach
            @endforeach
        </tbody>
    </table>
</div>

@if(isset($ajax))
    <script type="text/javascript">
        $(document).ready(function () {
            // Optional: Any specific initialization for the new table
            // App.dataTables();
        });
    </script>
@endif
