$(document).ready(function () {

    var carpeta = $("#carpeta").val();

    // Actualizar combo de período al cambiar Año o Empresa
    $(".migracion").on('change', '#anio, #empresa_id', function () {
        var anio = $('#anio').val();
        var empresa_id = $('#empresa_id').val();
        var _token = $('#token').val();

        data = {
            _token: _token,
            anio: anio,
            empresa_id: empresa_id
        };

        ajax_normal_combo(data, "/ajax-combo-periodo-xanio-xempresa", "ajax_anio");
    });

    // Acción para buscar / filtrar historial
    $(".migracion").on('click', '.buscar-historial-migrar-opcaja', function (e) {
        e.preventDefault();
        filtrarHistorialOperacionCaja();
    });

    // Auto-filtrar al cambiar de periodo o empresa
    $(".migracion").on('change', '#periodo_id', function () {
        filtrarHistorialOperacionCaja();
    });

    // Acción para exportar a Excel
    $(".migracion").on('click', '#btn_exportar_excel', function (e) {
        e.preventDefault();
        $('#excel_empresa_id').val($('#empresa_id').val());
        $('#excel_anio').val($('#anio').val());
        $('#excel_periodo_id').val($('#periodo_id').val());
        $('#formexportarexcel').submit();
    });

    // Abrir Modal de Detalle al hacer clic en la fila o en el botón de ver detalle
    $(".migracion").on('click', '.btn-detalle-opcaja, .dobleclick-historial-opcaja', function (e) {
        e.preventDefault();
        var cod_referencia = $(this).attr('data-id');
        var _token = $('#token').val();

        if (!cod_referencia) return;

        var data = {
            _token: _token,
            cod_referencia: cod_referencia
        };

        ajax_modal(
            data,
            "/ajax-modal-detalle-historial-migrar-operacion-caja",
            "modal-detalle-operacion-caja",
            "modal-detalle-operacion-caja-container"
        );
    });

});

function filtrarHistorialOperacionCaja() {
    var anio = $('#anio').val();
    var periodo_id = $('#periodo_id').val();
    var empresa_id = $('#empresa_id').val();
    var idopcion = $('#idopcion').val();
    var _token = $('#token').val();

    data = {
        _token: _token,
        anio: anio,
        periodo_id: periodo_id,
        empresa_id: empresa_id,
        idopcion: idopcion
    };

    ajax_normal(data, "/ajax-listar-historial-migrar-operacion-caja");
}
