$(document).ready(function () {
    var modifiedRows = {};

    inicializarTablaPorcentaje();

    function inicializarTablaPorcentaje() {
        if ($.fn.DataTable.isDataTable('#tbl_porcentaje_depreciacion')) {
            $('#tbl_porcentaje_depreciacion').DataTable().destroy();
        }

        var table = $('#tbl_porcentaje_depreciacion').DataTable({
            dom: 'Bfrtip',
            buttons: [
                {
                    text: '<i class="mdi mdi-file-excel"></i> Excel',
                    className: 'btn btn-space btn-success btn-xs',
                    titleAttr: 'Descargar Excel con formato y diseño corporativo',
                    action: function (e, dt, node, config) {
                        var idopcion = $('#idopcion').val();
                        window.location.href = carpeta + "/descargar-excel-porcentaje-depreciacion/" + idopcion;
                    }
                },
                {
                    extend: 'pdfHtml5',
                    text: '<i class="mdi mdi-file-pdf"></i> PDF',
                    className: 'btn btn-space btn-danger btn-xs',
                    orientation: 'landscape',
                    pageSize: 'A4',
                    title: 'Porcentajes_Depreciacion_Activo_Fijo',
                    exportOptions: {
                        columns: [0, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10]
                    },
                    customize: function (doc) {
                        doc.defaultStyle.fontSize = 8;
                        doc.styles.tableHeader.fontSize = 9;
                        doc.styles.tableHeader.fillColor = '#1d3a6d';
                        doc.styles.tableHeader.color = '#ffffff';
                        doc.styles.tableHeader.alignment = 'center';
                        doc.content[1].table.widths = [
                            '3%', '12%', '18%', '16%', '8%', '9%', '8%', '8%', '8%', '4%', '6%'
                        ];
                        var body = doc.content[1].table.body;
                        for (var i = 1; i < body.length; i++) {
                            body[i][0].alignment = 'center';
                            body[i][1].alignment = 'center';
                            body[i][4].alignment = 'center';
                            body[i][5].alignment = 'center';
                            body[i][6].alignment = 'center';
                            body[i][7].alignment = 'center';
                            body[i][8].alignment = 'center';
                            body[i][9].alignment = 'center';
                            body[i][10].alignment = 'right';
                        }
                    }
                }
            ],
            paging: false,
            scrollX: false,
            scrollCollapse: true,
            ordering: true,
            order: [[0, 'asc']],
            columnDefs: [
                { targets: [10], orderable: false }
            ],
            language: {
                search: "Filtrar categoría:",
                zeroRecords: "No se encontraron categorías",
                info: "Mostrando _TOTAL_ categorías",
                infoEmpty: "Mostrando 0 categorías",
                infoFiltered: "(filtrado de _MAX_ categorías totales)"
            }
        });

        // Aplicar máscara numérica a los inputs de tasa de depreciación
        if ($.fn.inputmask) {
            $('.tasa_depreciacion_edit').inputmask({
                alias: 'numeric',
                groupSeparator: ',',
                autoGroup: true,
                digits: 2,
                digitsOptional: false,
                min: 0,
                max: 100,
                prefix: '',
                placeholder: '0'
            });
        }
    }

    // Exponer función de inicialización globalmente para recargas AJAX
    window.inicializarTablaPorcentaje = inicializarTablaPorcentaje;

    function actualizarContadorModificados() {
        var count = Object.keys(modifiedRows).length;
        var badge = $('.badge-modificados');
        if (count > 0) {
            badge.text(count).show();
            $('#btnGuardarCambios').removeClass('btn-success').addClass('btn-primary');
        } else {
            badge.text('0').hide();
            $('#btnGuardarCambios').removeClass('btn-primary').addClass('btn-success');
        }
    }

    function evaluarFilaModificada(row) {
        var id = row.attr('data_id');
        var tasaInput = row.find('.tasa_depreciacion_edit');
        var originalTasa = parseFloat(tasaInput.attr('data_original')) || 0;
        var currentTasa = parseFloat((tasaInput.val() || '0').replace(/,/g, '')) || 0;
        var badgeEdit = row.find('.badge-modificado');
        var spanExport = row.find('.tasa-texto-valor');

        var changed = (originalTasa !== currentTasa);
        if (originalTasa !== currentTasa) {
            tasaInput.addClass('input-modificado');
            spanExport.text(currentTasa.toFixed(2) + ' %');
        } else {
            tasaInput.removeClass('input-modificado');
            spanExport.text(originalTasa.toFixed(2) + ' %');
        }

        var cuentas = {};
        row.find('.cuenta_edit').each(function () {
            var cInput = $(this);
            var campo = cInput.attr('data_campo');
            var orig = $.trim(cInput.attr('data_original') || '');
            var curr = $.trim(cInput.val() || '');
            cuentas[campo] = curr;
            if (orig !== curr) {
                changed = true;
                cInput.addClass('input-modificado');
            } else {
                cInput.removeClass('input-modificado');
            }
        });

        if (changed) {
            row.addClass('fila-modificada');
            badgeEdit.show();
            modifiedRows[id] = {
                id: id,
                tasa_depreciacion: currentTasa.toFixed(2),
                cuenta_activo: cuentas.cuenta_activo || '',
                cuenta_haber: cuentas.cuenta_haber || '',
                cuenta_debe_admi: cuentas.cuenta_debe_admi || '',
                cuenta_debe_vtas: cuentas.cuenta_debe_vtas || '',
                cuenta_debe_prod: cuentas.cuenta_debe_prod || ''
            };
        } else {
            row.removeClass('fila-modificada');
            badgeEdit.hide();
            delete modifiedRows[id];
        }

        actualizarContadorModificados();
    }

    // Detección de cambios en la tasa editable y cuentas contables
    $('.categoriaactivofijo').on('input keyup change', '.tasa_depreciacion_edit, .cuenta_edit', function () {
        evaluarFilaModificada($(this).closest('tr'));
    });

    // Abrir modal para editar cuentas con combo
    $('.categoriaactivofijo').on('click', '.btn-editar-cuentas', function () {
        var btn = $(this);
        var row = btn.closest('tr');
        var id = btn.attr('data_id');
        var nombre = btn.attr('data_nombre');

        $('#modal_cat_id').val(id);
        $('#modal_cat_nombre').text(nombre);

        if ($.fn.select2) {
            $('#modalEditarCuentasCategoria .select2').select2({
                dropdownParent: $('#modalEditarCuentasCategoria'),
                width: '100%'
            });
        }

        row.find('.cuenta_edit').each(function () {
            var campo = $(this).attr('data_campo');
            var val = $.trim($(this).val() || '');
            $('#modal_' + campo).val(val).trigger('change');
        });
        $('#modal_tasa_depreciacion').val(row.find('.tasa_depreciacion_edit').val());

        $('#modalEditarCuentasCategoria').modal('show');
    });

    // Aplicar cuentas seleccionadas en el modal a la fila
    $('#btnAplicarCuentasModal').on('click', function () {
        var id = $('#modal_cat_id').val();
        var row = $('#fila_' + id);

        row.find('.cuenta_edit').each(function () {
            var campo = $(this).attr('data_campo');
            var val = $('#modal_' + campo).val() || '';
            $(this).val(val);
            row.find('.cuenta_badge_' + campo).text(val !== '' ? val : '-');
        });
        var nuevaTasa = parseFloat(($('#modal_tasa_depreciacion').val() || '0').replace(/,/g, '')) || 0;
        row.find('.tasa_depreciacion_edit').val(nuevaTasa.toFixed(2));
        row.find('.tasa-texto-valor').text(nuevaTasa.toFixed(2) + ' %');

        evaluarFilaModificada(row);
        $('#modalEditarCuentasCategoria').modal('hide');
        guardarCambiosPorcentaje();
    });

    // Guardar con Enter en el input
    $('.categoriaactivofijo').on('keypress', '.tasa_depreciacion_edit', function (e) {
        if (e.which === 13) {
            e.preventDefault();
            $('#btnGuardarCambios').trigger('click');
        }
    });

    // Guardar cambios
    function guardarCambiosPorcentaje() {
        var cambios = Object.values(modifiedRows);

        if (cambios.length === 0) {
            if (typeof alerterrorajax === 'function') {
                alerterrorajax("No se ha detectado ninguna modificación en las tasas de depreciación.");
            } else if (typeof $.alert === 'function') {
                $.alert({
                    title: 'Atención',
                    icon: 'mdi mdi-info-outline',
                    content: 'No se ha detectado ninguna modificación en las tasas de depreciación.',
                    type: 'orange',
                    theme: 'modern'
                });
            }
            return false;
        }

        // Validación de rango
        for (var i = 0; i < cambios.length; i++) {
            var tasa = parseFloat(cambios[i].tasa_depreciacion);
            if (isNaN(tasa) || tasa < 0 || tasa > 100) {
                if (typeof alerterrorajax === 'function') {
                    alerterrorajax("La tasa de depreciación debe estar entre 0% y 100%.");
                } else if (typeof $.alert === 'function') {
                    $.alert({
                        title: 'Error de Validación',
                        icon: 'mdi mdi-alert-circle',
                        content: 'La tasa de depreciación debe estar entre 0% y 100%.',
                        type: 'red',
                        theme: 'modern'
                    });
                }
                return false;
            }
        }

        if (typeof abrircargando === 'function') {
            abrircargando("Guardando porcentajes de depreciación...");
        }

        var _token = $('#token').val();
        var idopcion = $('#idopcion').val();

        $.ajax({
            type: "POST",
            url: carpeta + "/ajax-guardar-porcentaje-depreciacion",
            data: {
                _token: _token,
                idopcion: idopcion,
                data_depreciacion: cambios
            },
            success: function (response) {
                if (typeof cerrarcargando === 'function') {
                    cerrarcargando();
                }
                modifiedRows = {};
                $(".listajax").html(response);
                actualizarContadorModificados();
                inicializarTablaPorcentaje();

                if (typeof alertajax === 'function') {
                    alertajax("Se actualizaron los porcentajes de depreciación con éxito.");
                }
            },
            error: function (xhr) {
                if (typeof cerrarcargando === 'function') {
                    cerrarcargando();
                }
                var msg = "Ocurrió un error al guardar los porcentajes de depreciación.";
                if (xhr.responseJSON && xhr.responseJSON.mensaje) {
                    msg = xhr.responseJSON.mensaje;
                }
                if (typeof alerterrorajax === 'function') {
                    alerterrorajax(msg);
                } else if (typeof $.alert === 'function') {
                    $.alert({
                        title: 'Error',
                        icon: 'mdi mdi-close-circle',
                        content: msg,
                        type: 'red',
                        theme: 'modern'
                    });
                }
            }
        });
    }

    $('.categoriaactivofijo').on('click', '.guardarcambios', function (e) {
        e.preventDefault();
        guardarCambiosPorcentaje();
    });

    // Función auxiliar para ejecutar la recarga vía AJAX
    function ejecutarRecarga(seDescartaronCambios) {
        if (typeof abrircargando === 'function') {
            abrircargando("Restableciendo datos desde la base de datos...");
        }

        var _token = $('#token').val();
        var idopcion = $('#idopcion').val();

        $.ajax({
            type: "POST",
            url: carpeta + "/ajax-listar-porcentaje-depreciacion",
            data: {
                _token: _token,
                idopcion: idopcion
            },
            success: function (response) {
                if (typeof cerrarcargando === 'function') {
                    cerrarcargando();
                }
                modifiedRows = {};
                $(".listajax").html(response);
                actualizarContadorModificados();
                inicializarTablaPorcentaje();

                if (typeof alertajax === 'function') {
                    if (seDescartaronCambios) {
                        alertajax("Se descartaron los cambios y se restablecieron los valores originales.");
                    } else {
                        alertajax("Los datos están sincronizados con la base de datos.");
                    }
                }
            },
            error: function () {
                if (typeof cerrarcargando === 'function') {
                    cerrarcargando();
                }
                if (typeof alerterrorajax === 'function') {
                    alerterrorajax("No se pudo recargar la tabla.");
                }
            }
        });
    }

    // Descartar cambios y recargar datos originales de la BD
    $('.categoriaactivofijo').on('click', '.btnrecargar', function (e) {
        e.preventDefault();

        var count = Object.keys(modifiedRows).length;

        if (count > 0) {
            if (typeof $.confirm === 'function') {
                $.confirm({
                    title: '¿Descartar Cambios?',
                    icon: 'mdi mdi-alert-circle-o',
                    type: 'orange',
                    typeAnimated: true,
                    theme: 'modern',
                    columnClass: 'col-md-6 col-md-offset-3 col-sm-8 col-sm-offset-2',
                    content: '<div style="font-size: 14px; color: #444; line-height: 1.6;">' +
                             'Tiene <strong style="color: #d9534f; font-size: 15px;">' + count + ' cambio(s)</strong> pendiente(s) de guardar.<br>' +
                             '¿Está seguro de que desea <strong>descartarlos</strong> y restablecer los valores originales de la base de datos?' +
                             '</div>',
                    buttons: {
                        confirmar: {
                            text: '<i class="mdi mdi-refresh"></i> Sí, Descartar Cambios',
                            btnClass: 'btn-danger',
                            action: function () {
                                ejecutarRecarga(true);
                            }
                        },
                        cancelar: {
                            text: 'Cancelar',
                            btnClass: 'btn-default',
                            action: function () {
                                // Cancela sin hacer nada
                            }
                        }
                    }
                });
            } else {
                ejecutarRecarga(true);
            }
        } else {
            // Si no hay cambios pendientes, sincroniza directamente
            ejecutarRecarga(false);
        }
    });
});
