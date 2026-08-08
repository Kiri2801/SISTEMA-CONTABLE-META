@php
    $tot_can_ingreso = 0;
    $tot_can_egreso = 0;
    $tot_ingreso = 0;
    $tot_egreso = 0;
    $tot_saldo_i = 0;
    $tot_saldo_e = 0;

    foreach($rows as $item) {
        $tot_can_ingreso += (float)$item->CAN_INGRESO;
        $tot_can_egreso += (float)$item->CAN_EGRESO;
        $tot_ingreso += (float)$item->ingreso;
        $tot_egreso += (float)$item->egreso;
        $tot_saldo_i += (float)$item->saldo_i;
        $tot_saldo_e += (float)$item->saldo_e;
    }
@endphp

<div class="panel-tabla-custom" id="wrapper_{{ $id_tabla }}">
    <div class="row" style="margin-bottom: 10px;">
        <div class="col-xs-12 col-sm-6">
            <label style="font-weight: normal; margin-bottom: 0;">
                Mostrar 
                <select class="form-control input-sm selector-paginacion-custom" style="display: inline-block; width: auto; height: 30px; padding: 2px 10px;">
                    <option value="10">10</option>
                    <option value="25">25</option>
                    <option value="50">50</option>
                    <option value="100" selected>100</option>
                    <option value="500">500</option>
                    <option value="-1">Todos</option>
                </select>
                registros
            </label>
        </div>
        <div class="col-xs-12 col-sm-6 text-right">
            <label style="font-weight: normal; margin-bottom: 0;">
                Buscar: 
                <input type="search" class="form-control input-sm buscador-custom" style="display: inline-block; width: 220px; height: 30px;" placeholder="Filtrar en la tabla...">
            </label>
        </div>
    </div>

    <div class="contenedor-tabla-scroll" style="max-height: 450px; overflow: auto; border: 1px solid #e6e6e6; position: relative;">
        <table id="{{ $id_tabla }}" class="table table-striped table-hover tabla-conciliacion-custom" style="width:100%; margin-bottom: 0; white-space: nowrap;">
            <thead>
                <tr style="background-color: #1f4e78; color: #ffffff;">
                    <th class="text-center" style="position: sticky; top: 0; background: #1f4e78; color: #ffffff; z-index: 10; border-bottom: 2px solid #0f2e48;">#</th>
                    <th class="text-center" style="position: sticky; top: 0; background: #1f4e78; color: #ffffff; z-index: 10; border-bottom: 2px solid #0f2e48;">Moneda</th>
                    <th class="text-center" style="position: sticky; top: 0; background: #1f4e78; color: #ffffff; z-index: 10; border-bottom: 2px solid #0f2e48;">Caja/Banco ID</th>
                    <th class="text-center" style="position: sticky; top: 0; background: #1f4e78; color: #ffffff; z-index: 10; border-bottom: 2px solid #0f2e48;">Banco</th>
                    <th class="text-center" style="position: sticky; top: 0; background: #1f4e78; color: #ffffff; z-index: 10; border-bottom: 2px solid #0f2e48;">Referencia</th>
                    <th class="text-center" style="position: sticky; top: 0; background: #1f4e78; color: #ffffff; z-index: 10; border-bottom: 2px solid #0f2e48;">Concepto / Cuenta</th>
                    <th class="text-center" style="position: sticky; top: 0; background: #1f4e78; color: #ffffff; z-index: 10; border-bottom: 2px solid #0f2e48;">Cod. Operación</th>
                    <th class="text-right" style="position: sticky; top: 0; background: #1f4e78; color: #ffffff; z-index: 10; border-bottom: 2px solid #0f2e48;">Ingreso (Op)</th>
                    <th class="text-right" style="position: sticky; top: 0; background: #1f4e78; color: #ffffff; z-index: 10; border-bottom: 2px solid #0f2e48;">Egreso (Op)</th>
                    <th class="text-right" style="position: sticky; top: 0; background: #1f4e78; color: #ffffff; z-index: 10; border-bottom: 2px solid #0f2e48;">Ingreso (Asiento)</th>
                    <th class="text-right" style="position: sticky; top: 0; background: #1f4e78; color: #ffffff; z-index: 10; border-bottom: 2px solid #0f2e48;">Egreso (Asiento)</th>
                    <th class="text-right" style="position: sticky; top: 0; background: #1f4e78; color: #ffffff; z-index: 10; border-bottom: 2px solid #0f2e48;">Saldo Ingreso</th>
                    <th class="text-right" style="position: sticky; top: 0; background: #1f4e78; color: #ffffff; z-index: 10; border-bottom: 2px solid #0f2e48;">Saldo Egreso</th>
                </tr>
            </thead>
            <tbody>
            </tbody>
            <tfoot>
                <tr class="negrita" style="background-color: #f5f5f5;">
                    <td colspan="7" class="text-right" style="position: sticky; bottom: 0; background: #f5f5f5; z-index: 10; border-top: 2px solid #d9d9d9;">TOTALES:</td>
                    <td class="text-right" style="position: sticky; bottom: 0; background: #f5f5f5; z-index: 10; border-top: 2px solid #d9d9d9;">{{ number_format($tot_can_ingreso, 4, '.', ',') }}</td>
                    <td class="text-right" style="position: sticky; bottom: 0; background: #f5f5f5; z-index: 10; border-top: 2px solid #d9d9d9;">{{ number_format($tot_can_egreso, 4, '.', ',') }}</td>
                    <td class="text-right" style="position: sticky; bottom: 0; background: #f5f5f5; z-index: 10; border-top: 2px solid #d9d9d9;">{{ number_format($tot_ingreso, 4, '.', ',') }}</td>
                    <td class="text-right" style="position: sticky; bottom: 0; background: #f5f5f5; z-index: 10; border-top: 2px solid #d9d9d9;">{{ number_format($tot_egreso, 4, '.', ',') }}</td>
                    <td class="text-right" style="position: sticky; bottom: 0; background: #f5f5f5; z-index: 10; border-top: 2px solid #d9d9d9;">{{ number_format($tot_saldo_i, 4, '.', ',') }}</td>
                    <td class="text-right" style="position: sticky; bottom: 0; background: #f5f5f5; z-index: 10; border-top: 2px solid #d9d9d9;">{{ number_format($tot_saldo_e, 4, '.', ',') }}</td>
                </tr>
            </tfoot>
        </table>
    </div>

    <div class="row" style="margin-top: 10px;">
        <div class="col-xs-12 col-sm-6">
            <span class="info-paginacion-custom" style="line-height: 30px; font-size: 13px; color: #666;"></span>
        </div>
        <div class="col-xs-12 col-sm-6 text-right">
            <ul class="pagination pagination-custom pagination-sm" style="margin: 0;"></ul>
        </div>
    </div>
</div>

<script type="text/javascript">
    $(document).ready(function () {
        var data_{{ $id_tabla }} = {!! json_encode($rows) !!};
        new FastTable({
            wrapperId: 'wrapper_{{ $id_tabla }}',
            tableId: '{{ $id_tabla }}',
            data: data_{{ $id_tabla }},
            pageSize: 100
        });
    });
</script>
