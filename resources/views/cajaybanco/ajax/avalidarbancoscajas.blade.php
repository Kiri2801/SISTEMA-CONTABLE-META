<div class="report-container">
    <div class="report-header">
        <div class="row">
            <div class="col-xs-5 text-left">
                <span class="header-title">ESTRUCTURA DE CAPITAL Y ACTIVOS</span>
            </div>
            <div class="col-xs-2 text-right">
                <span class="header-title">SALDO CONTABLE</span>
            </div>
            <div class="col-xs-2 text-right">
                <span class="header-title">SALDO GESTIÓN</span>
            </div>
            <div class="col-xs-3 text-right">
                <span class="header-title">DIFERENCIA</span>
            </div>
        </div>
    </div>

    <div class="report-body">
        @foreach($agrupado as $nivel1 => $n1)
            <!-- NIVEL 1 -->
            <div class="row-nivel row-nivel-1" data-toggle="collapse" data-target="#n1-{{ str_slug($nivel1) }}">
                <div class="col-xs-5 flex-center">
                    <i class="mdi mdi-chevron-down mr-10"></i>
                    <span class="text-nivel">{{ $nivel1 }}</span>
                    <span class="label-consolidado ml-10">Resumen Consolidado</span>
                </div>
                <div class="col-xs-2 text-right">
                    <span class="monto-nivel">{{ number_format($n1['total'], 4) }}</span>
                </div>
                <div class="col-xs-2 text-right">
                    <span class="monto-nivel" style="color: #fbbf24; opacity: 0.8;">{{ number_format($n1['saldo_sp'], 4) }}</span>
                </div>
                <div class="col-xs-3 text-right">
                    @php $diff1 = $n1['total'] - $n1['saldo_sp']; @endphp
                    <span class="monto-nivel {{ abs($diff1) > 0.1 ? 'text-danger' : 'text-success' }}">{{ number_format($diff1, 4) }}</span>
                </div>
            </div>

            <div id="n1-{{ str_slug($nivel1) }}" class="collapse in">
                @foreach($n1['grupos'] as $nivel2 => $n2)
                    <!-- NIVEL 2 -->
                    <div class="row-nivel row-nivel-2" data-toggle="collapse" data-target="#n2-{{ str_slug($nivel1.$nivel2) }}">
                        <div class="col-xs-5 flex-center">
                            <i class="mdi mdi-chevron-down mr-10 ml-20"></i>
                            <span class="text-nivel">{{ $nivel2 }}</span>
                        </div>
                        <div class="col-xs-2 text-right">
                            <span class="monto-nivel" style="color: #475569;">{{ number_format($n2['total'], 4) }}</span>
                        </div>
                        <div class="col-xs-2 text-right">
                            <span class="monto-nivel" style="color: #94a3b8;">{{ number_format($n2['saldo_sp'], 4) }}</span>
                        </div>
                        <div class="col-xs-3 text-right">
                            @php $diff2 = $n2['total'] - $n2['saldo_sp']; @endphp
                            <span class="monto-nivel {{ abs($diff2) > 0.1 ? 'text-danger' : 'text-success' }}">{{ number_format($diff2, 4) }}</span>
                        </div>
                    </div>

                    <div id="n2-{{ str_slug($nivel1.$nivel2) }}" class="collapse in">
                        @foreach($n2['subgrupos'] as $nivel3 => $n3)
                            @php 
                                $diff = $n3['total'] - $n3['saldo_sp']; 
                                $color_diff = abs($diff) > 0.01 ? 'text-danger' : 'text-success';
                            @endphp
                            <!-- NIVEL 3 -->
                            <div class="row-nivel row-nivel-3" data-toggle="collapse" data-target="#n3-{{ str_slug($nivel1.$nivel2.$nivel3) }}">
                                <div class="col-xs-5 flex-center">
                                    <i class="mdi mdi-chevron-down mr-10 ml-40"></i>
                                    <span class="text-nivel">{{ $nivel3 }}</span>
                                </div>
                                <div class="col-xs-2 text-right">
                                    <span class="monto-nivel">{{ number_format($n3['total'], 4) }}</span>
                                </div>
                                <div class="col-xs-2 text-right">
                                    <span class="monto-nivel" style="color: #fff; opacity: 0.9;">{{ number_format($n3['saldo_sp'], 4) }}</span>
                                </div>
                                <div class="col-xs-3 text-right">
                                    <span class="monto-nivel {{ $color_diff }}">{{ number_format($diff, 4) }}</span>
                                </div>
                            </div>

                            <div id="n3-{{ str_slug($nivel1.$nivel2.$nivel3) }}" class="collapse in">
                                @foreach($n3['empresas'] as $empresa => $data_emp)
                                    @php 
                                        $diff_emp = $data_emp['saldo'] - $data_emp['saldo_gestion']; 
                                        $color_diff_emp = abs($diff_emp) > 0.01 ? 'text-danger' : 'text-success';
                                    @endphp
                                    <!-- NIVEL 4 (Empresa) -->
                                    <div class="row-nivel row-nivel-4 double-click-asientos"
                                         data-n1="{{ $nivel1 }}"
                                         data-n2="{{ $nivel2 }}"
                                         data-n3="{{ $nivel3 }}"
                                         data-empr="{{ $empresa }}"
                                         data-codcuenta="{{ $data_emp['cod_cuenta'] }}"
                                         data-contable="{{ $data_emp['saldo'] }}"
                                         data-gestion="{{ $data_emp['saldo_gestion'] }}">
                                        <div class="col-xs-5">
                                            <span class="text-empresa ml-80">
                                                <small class="text-muted">[{{ $data_emp['cod_cuenta'] }}]</small> 
                                                {{ $empresa }}
                                            </span>
                                        </div>
                                        <div class="col-xs-2 text-right">
                                            <span class="monto-empresa">{{ number_format($data_emp['saldo'], 4) }}</span>
                                        </div>
                                        <div class="col-xs-2 text-right">
                                            <span class="monto-empresa" style="color: #94a3b8;">{{ number_format($data_emp['saldo_gestion'], 4) }}</span>
                                        </div>
                                        <div class="col-xs-3 text-right">
                                            <span class="monto-empresa {{ $color_diff_emp }}">{{ number_format($diff_emp, 4) }}</span>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                @endforeach
            </div>
        @endforeach
    </div>
</div>

<style>
    .report-container {
        font-family: 'Inter', system-ui, -apple-system, sans-serif;
        background: #fff;
        border-radius: 8px;
        overflow: hidden;
        box-shadow: 0 4px 6px -1px rgb(0 0 0 / 0.1);
        margin-top: 20px;
    }

    .report-header {
        background: #fff;
        padding: 15px 25px;
        border-bottom: 1px solid #e2e8f0;
    }

    .header-title {
        color: #64748b;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
    }

    .flex-center {
        display: flex;
        align-items: center;
    }

    .mr-10 { margin-right: 10px; }
    .ml-10 { margin-left: 10px; }
    .ml-20 { margin-left: 20px; }
    .ml-40 { margin-left: 40px; }
    .ml-80 { margin-left: 80px; }

    .row-nivel {
        padding: 12px 25px;
        display: flex;
        align-items: center;
        border-bottom: 1px solid #f1f5f9;
        transition: all 0.2s ease;
        cursor: pointer;
    }

    .row-nivel:hover {
        filter: brightness(0.95);
    }

    /* NIVEL 1: Dark Header */
    .row-nivel-1 {
        background: #0f172a;
        color: #fff;
        font-weight: 600;
        border-bottom: none;
    }
    .row-nivel-1 .label-consolidado {
        background: #fff;
        color: #0f172a;
        padding: 2px 8px;
        border-radius: 12px;
        font-size: 10px;
        font-weight: 600;
    }
    .row-nivel-1 .monto-nivel {
        color: #fbbf24; /* Color similar al de la imagen */
        font-size: 16px;
    }

    /* NIVEL 2: Gray Header */
    .row-nivel-2 {
        background: #f8fafc;
        color: #334155;
        font-weight: 600;
        font-size: 13px;
    }

    /* NIVEL 3: Blue Header */
    .row-nivel-3 {
        background: #3b82f6;
        color: #fff;
        font-weight: 600;
    }
    .row-nivel-3 .monto-nivel {
        color: #fff;
    }

    /* NIVEL 4: Empresa */
    .row-nivel-4 {
        background: #fff;
        color: #475569;
        font-size: 13px;
        border-bottom: 1px solid #f1f5f9;
        cursor: pointer;
    }
    .row-nivel-4:hover {
        background: #f1f5f9;
        filter: none;
    }
    .label-consolidado {
        cursor: pointer;
    }
    .monto-empresa {
        color: #334155;
        font-variant-numeric: tabular-nums;
    }

    .text-danger {
        color: #fca5a5 !important; /* Soft red for dark bg */
    }
    .row-nivel-3 .text-danger {
        color: #fee2e2 !important; /* Very soft red for blue bg */
    }
    .text-success {
        color: #86efac !important;
    }
    .row-nivel-3 .text-success {
        color: #dcfce7 !important;
    }

    .monto-nivel {
        font-variant-numeric: tabular-nums;
    }

    .mdi-chevron-down {
        font-size: 18px;
        transition: transform 0.2s ease;
    }

    .collapsed .mdi-chevron-down {
        transform: rotate(-90deg);
    }
</style>
