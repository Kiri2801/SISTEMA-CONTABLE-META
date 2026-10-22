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
                asientos
            </label>
        </div>
        <div class="col-xs-12 col-sm-6 text-right">
            <label style="font-weight: normal; margin-bottom: 0;">
                Buscar: 
                <input type="search" class="form-control input-sm buscador-custom" style="display: inline-block; width: 220px; height: 30px;" placeholder="Filtrar asientos...">
            </label>
        </div>
    </div>

    <div class="table-responsive" style="max-height: 540px; overflow-y: auto;">
        <table class="table table-striped table-hover table-bordered tabla-conciliacion-contable-custom" id="{{ $id_tabla }}" style="margin-bottom: 0; font-size: 11.5px;">
            <thead>
                <tr style="background-color: #512e5f; color: white;">
                    <th class="text-center" style="width: 35px;">#</th>
                    <th class="text-center" style="width: 65px;">Moneda</th>
                    <th class="text-center">Cód. Asiento</th>
                    <th class="text-center" style="width: 75px;">Fec. Asiento</th>
                    <th class="text-center">Tipo Asiento</th>
                    <th class="text-center">Cuenta 10</th>
                    <th>Caja / Banco</th>
                    <th>Glosa del Asiento</th>
                    <th class="text-right" style="color: #a3e4d7; min-width: 85px;">Debe Ast</th>
                    <th class="text-right" style="color: #f9e79f; min-width: 85px;">Haber Ast</th>
                    <th class="text-center">Ref. Operación</th>
                    <th class="text-center" style="width: 75px;">Fec. Op</th>
                    <th class="text-right" style="color: #a3e4d7; min-width: 85px;">Debe Op</th>
                    <th class="text-right" style="color: #f9e79f; min-width: 85px;">Haber Op</th>
                    <th class="text-center" style="width: 45px;" title="Cantidad de asientos vinculados a esta operación">Cant</th>
                    <th class="text-center" style="min-width: 110px;">Estado</th>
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
            mode: 'contable',
            filterType: '{{ $filter_type ?? "todos" }}',
            pageSize: 100
        });
    });
</script>
