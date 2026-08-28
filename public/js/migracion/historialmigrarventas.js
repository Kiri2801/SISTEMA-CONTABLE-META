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
    $(".migracion").on('click', '.buscar-historial-migrar-ventas', function (e) {
        e.preventDefault();
        filtrarHistorialVentas();
    });

    // Auto-filtrar al cambiar de periodo o empresa
    $(".migracion").on('change', '#periodo_id', function () {
        filtrarHistorialVentas();
    });

    // Acción para exportar a Excel
    $(".migracion").on('click', '#btn_exportar_excel_ventas', function (e) {
        e.preventDefault();
        $('#excel_empresa_id').val($('#empresa_id').val());
        $('#excel_anio').val($('#anio').val());
        $('#excel_periodo_id').val($('#periodo_id').val());
        $('#formexportarexcel').submit();
    });

    // Abrir Modal de Detalle al hacer clic en el botón de ver detalle
    $(".migracion").on('click', '.btn-detalles-historial-ventas', function (e) {
        e.preventDefault();
        var cod_referencia = $(this).attr('data-id');
        var _token = $('#token').val();

        if (!cod_referencia) return;

        var data = {
            _token: _token,
            cod_referencia: cod_referencia
        };

        ajax_modal_generic(
            data,
            "/ajax-modal-detalle-historial-migrar-ventas",
            "modal-detalle-venta-container"
        );
    });

});

function filtrarHistorialVentas() {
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

    ajax_normal(data, "/ajax-listar-historial-migrar-ventas");
}

function ajax_modal_generic(data, url, container_id) {
    var _token = $('#token').val();
    data._token = _token;
    var carpeta = $("#carpeta").val();

    $.ajax({
        type: "POST",
        url: carpeta + url,
        data: data,
        success: function (data) {
            $('#' + container_id).html(data);
            $('#modal-detalle-venta').modal('show');
        },
        error: function (data) {
            if (typeof alerterrorajax === 'function') {
                alerterrorajax("Error al cargar el detalle del registro.");
            }
        }
    });
}
