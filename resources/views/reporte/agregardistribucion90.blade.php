<div id="modal-distribucion-90" tabindex="-1" role="dialog" class="modal fade color-header color-header-primary">
    <div class="modal-dialog custom-width col-md-8">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" data-dismiss="modal" aria-hidden="true" class="close md-close"><span class="mdi mdi-close"></span></button>
                <h3 class="modal-title">Detalle de Distribución de Servicio</h3>
            </div>
            <div class="modal-body form">
                <form method="POST" id="form_agregar_distribucion_90">
                    {{ csrf_field() }}
                    <input type="hidden" id="dist_id" name="dist_id" value="">

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="negrita">Servicio</label>
                                <input type="text" id="modal_servicio" readonly class="form-control input-sm">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="negrita">Proceso</label>
                                <input type="text" id="modal_proceso" readonly class="form-control input-sm">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="negrita">Monto Distribuido (S/)</label>
                                <input type="text" id="modal_monto" readonly class="form-control input-sm formatonumero">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="negrita">Periodo</label>
                                <input type="text" id="modal_periodo" readonly class="form-control input-sm">
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" data-dismiss="modal" class="btn btn-default">Cerrar</button>
            </div>
        </div>
    </div>
</div>
