$(document).ready(function() {
    $('#btn-buscar').on('click', function() {
        buscarMatAuxiliares();
    });

    // Permitir buscar al presionar Enter en el campo de año
    $('#anio').on('keypress', function(e) {
        if (e.which == 13) {
            buscarMatAuxiliares();
            return false;
        }
    });
});

function buscarMatAuxiliares() {
    var anio = $('#anio').val();
    var cod_empr = $('#cod_empr').val();
    var _token = $('input[name="_token"]').val();

    if (anio == '') {
        alert('Ingrese el año');
        return false;
    }

    // Mostrar loading con estilo
    $('#div-ajax-lista').html('<div class="text-center" style="padding: 50px;"><i class="fa fa-spinner fa-spin fa-3x" style="color: #00B050;"></i><p style="margin-top: 10px;">Cargando Kardex de Materiales Auxiliares...</p></div>');

    $.ajax({
        type: "POST",
        url: "/ajax-listar-kardex-materiales-auxiliares",
        data: {
            anio: anio,
            cod_empr: cod_empr,
            _token: _token
        },
        success: function(data) {
            $('#div-ajax-lista').html(data);
            
            // Inicializar scroll horizontal si es necesario o aplicar estilos extra
            // Podríamos inicializar algún plugin de tabla aquí si se requiriera
        },
        error: function(xhr) {
            console.error(xhr.responseText);
            $('#div-ajax-lista').html('<div class="alert alert-danger" style="margin: 20px;">Error al cargar los datos: ' + xhr.statusText + '</div>');
        }
    });
}
