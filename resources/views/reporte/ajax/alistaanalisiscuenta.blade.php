<table id="analisiscuentadata"
       class="table table-striped table-bordered table-hover td-color-borde td-padding-7 display nowrap"
       cellspacing="0" width="100%">
    <thead class="background-th-azul">
    <tr>
        <th>FECHA</th>
        <th>NRO. LIBRO</th>
        <th>NUMERO ASIENTO</th>
        <th>TIPO DOC. PAGO</th>
        <th>NRO. DOC. PAGO</th>
        <th>COD. SUNAT DOCUMENTO</th>
        <th>SERIE Y NUMERO</th>
        <th>CUENTA CONTABLE</th>
        <th>NOMBRE EMPRESA</th>
        <th>NRO. DOCUMENTO</th>
        <th>TIPO CAMBIO</th>
        <th>MONEDA</th>
        <th>DEBE SOLES</th>
        <th>HABER SOLES</th>
        <th>DEBE DÓLARES</th>
        <th>HABER DÓLARES</th>
        <th>CENTRO COSTO</th>
        <th>GLOSA</th>
        <th>CC. DESCRIPCIÓN</th>
        <th>COD. POS</th>
        <th>NOMBRE EMPRESA</th>
        <th>RUC</th>
        <th>ORIGEN ORI.</th>
        <th>COMPRO ORI.</th>
        <th>MES ORIGEN</th>
        <th>FECHA MOVIMIENTO</th>
        <th>FECHA EMISIÓN</th>
        <th>FECHA VENCIMIENTO</th>
        <th>FECHA DOC.</th>
        <th>SALDO</th>
        <th>SALDO US</th>
        <th>TIPO CAMBIO FINAL</th>
    </tr>
    </thead>
    <tbody>
    </tbody>
</table>

@if(isset($ajax))
    <script type="text/javascript">
        $(document).ready(function () {
            let id_opcion = $('#idopcion').val();
            let _token = $('#token').val();
            let tipo_empresa = $('#empresa_id').val();
            let cod_empresa_ini = $('#cliente_id_inicio').val();
            let cod_empresa_fin = $('#cliente_id_inicio').val();
            //let cod_empresa_fin = $('#cliente_id_fin').val();
            let ind_al_del = ''
            if ($("#almes").attr("checked") !== undefined) {
                ind_al_del = $('#almes').val();
            } else {
                ind_al_del = $('#delmes').val();
            }
            let mes = $('#mes').val();
            let cuentas = $('#cuenta_id').val();
            let cod_moneda = $('#moneda_id').val();
            let cod_orden = $('#orden_id').val();
            let cod_analisis = $('#analisis_id').val();

            if (mes < 1 || mes > 12) {
                alerterrorajax("El mes no puede ser menor a cero o mayor a doce");
                return false;
            }
            if (cuentas.length <= 0) {
                alerterrorajax("Debe seleccionar al menos una cuenta");
                return false;
            }
            if (cod_moneda === 'Seleccione moneda') {
                alerterrorajax("Debe seleccionar moneda o seleccionar TODO");
                return false;
            }

            data = {
                _token: _token,
                idopcion: id_opcion,
                tipo_empresa: tipo_empresa,
                cod_empresa_ini: cod_empresa_ini,
                cod_empresa_fin: cod_empresa_fin,
                ind_al_del: ind_al_del,
                mes: mes,
                cuentas: cuentas,
                cod_moneda: cod_moneda,
                cod_orden: cod_orden,
                cod_analisis: cod_analisis
            };

            let table = $("#analisiscuentadata").DataTable({
                responsive: true,
                autoWidth: true,
                lengthMenu: [[5000, 8000, 10000], [5000, 8000, 10000]],
                scrollX: true,
                scrollY: "300px",
                ordering: false,
                ajax: {
                    type: "POST",
                    data: data,
                    url: carpeta + '/ajax-listado-analisis-cuenta'
                },
                dataType: 'json',
                columns: [
                    {data: 'FECHA', name: 'FECHA'},
                    {data: 'NRO_LIBRO', name: 'NRO_LIBRO'},
                    {data: 'NUMERO_ASIENTO', name: 'NUMERO_ASIENTO'},
                    {data: 'TIPO_DOC_PAGO', name: 'TIPO_DOC_PAGO'},
                    {data: 'NRO_DOC_PAGO', name: 'NRO_DOC_PAGO'},
                    {data: 'COD_SUNAT_DOCUMENTO', name: 'COD_SUNAT_DOCUMENTO'},
                    {data: 'SERIE_NUMERO', name: 'SERIE_NUMERO'},
                    {data: 'CUENTA_CONTABLE', name: 'CUENTA_CONTABLE'},
                    {data: 'NOMBRE_EMPRESA', name: 'NOMBRE_EMPRESA'},
                    {data: 'NUMERO_DOCUMENTO', name: 'NUMERO_DOCUMENTO'},
                    {data: 'TIPO_CAMBIO', name: 'TIPO_CAMBIO'},
                    {data: 'MONEDA', name: 'MONEDA'},
                    {data: 'DEBE_SOLES', name: 'DEBE_SOLES'},
                    {data: 'HABER_SOLES', name: 'HABER_SOLES'},
                    {data: 'DEBE_DOLARES', name: 'DEBE_DOLARES'},
                    {data: 'HABER_DOLARES', name: 'HABER_DOLARES'},
                    {data: 'CENTRO_COSTO', name: 'CENTRO_COSTO'},
                    {data: 'GLOSA', name: 'GLOSA'},
                    {data: 'CENTRO_COSTO_DESCRIPCION', name: 'CENTRO_COSTO_DESCRIPCION'},
                    {data: 'COD_POS', name: 'COD_POS'},
                    {data: 'NOMBRE_EMPR', name: 'NOMBRE_EMPR'},
                    {data: 'RUC', name: 'RUC'},
                    {data: 'ORIGEN_ORI', name: 'ORIGEN_ORI'},
                    {data: 'COMPRO_ORI', name: 'COMPRO_ORI'},
                    {data: 'MES_ORI', name: 'MES_ORI'},
                    {data: 'FECHA_MOV', name: 'FECHA_MOV'},
                    {data: 'FECHA_EMISION', name: 'FECHA_EMISION'},
                    {data: 'FECHA_VENCIMIENTO', name: 'FECHA_VENCIMIENTO'},
                    {data: 'FECHA_DOC', name: 'FECHA_DOC'},
                    {data: 'SALDO', name: 'SALDO'},
                    {data: 'SALDO_US', name: 'SALDO_US'},
                    {data: 'TIPO_CAMBIO_FINAL', name: 'TIPO_CAMBIO_FINAL'}
                ]
            });
        });
    </script>
@endif
