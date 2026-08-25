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

    <div class="table-responsive" style="max-height: 520px; overflow-y: auto;">
        <table class="table table-striped table-hover table-bordered tabla-conciliacion-custom" id="{{ $id_tabla }}" style="margin-bottom: 0; font-size: 12px;">
            <thead>
                <tr style="background-color: #1f4e78; color: white;">
                    <th class="text-center" style="width: 40px;">#</th>
                    <th class="text-center">Moneda</th>
                    <th class="text-center">Cód. Banco</th>
                    <th>Nombre Banco / Caja</th>
                    <th class="text-center">Cuenta / Ref.</th>
                    <th>Glosa / Concepto</th>
                    <th class="text-center">Cod. Operación</th>
                    <th class="text-right" style="color: #a3e4d7;">Ingreso Op (S/.$)</th>
                    <th class="text-right" style="color: #f9e79f;">Egreso Op (S/.$)</th>
                    <th class="text-right" style="color: #a3e4d7;">Ingreso Ast (S/.$)</th>
                    <th class="text-right" style="color: #f9e79f;">Egreso Ast (S/.$)</th>
                    <th class="text-right" style="color: #f5b7b1;">Saldo Ingreso</th>
                    <th class="text-right" style="color: #f5b7b1;">Saldo Egreso</th>
                </tr>
            </thead>
            <tbody>
            </tbody>
            <tfoot>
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
        new FastTable({
            wrapperId: 'wrapper_{{ $id_tabla }}',
            tableId: '{{ $id_tabla }}',
            filterType: '{{ $filter_type ?? "todos" }}',
            pageSize: 100
        });
    });
</script>
