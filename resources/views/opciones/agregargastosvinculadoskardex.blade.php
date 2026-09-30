<div id="modal-gasto-vinculado" tabindex="-1" role="dialog" class="modal fade color-header color-header-primary">
    <div class="modal-dialog custom-width col-md-8">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" data-dismiss="modal" aria-hidden="true" class="close md-close"><span class="mdi mdi-close"></span></button>
                <h3 class="modal-title">Detalle de Comprobante de Gasto Vinculado</h3>
            </div>
            <div class="modal-body form">
                <form method="POST" id="form_agregar_gasto_vinculado">
                    {{ csrf_field() }}
                    <input type="hidden" id="gasto_id" name="gasto_id" value="">

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Empresa</label>
                                <input type="text" id="modal_cod_empr" readonly class="form-control input-sm">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Cuenta Contable</label>
                                <input type="text" id="modal_nro_cuenta" readonly class="form-control input-sm">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Comprobante</label>
                                <input type="text" id="modal_nro_doc" readonly class="form-control input-sm">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Fecha Emisión</label>
                                <input type="text" id="modal_fec_emision" readonly class="form-control input-sm">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Monto Total (S/)</label>
                                <input type="number" step="0.0001" id="modal_monto_total" class="form-control input-sm">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label>Proveedor</label>
                                <input type="text" id="modal_nom_proveedor" readonly class="form-control input-sm">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label>Servicio / Glosa</label>
                                <input type="text" id="modal_nom_producto" class="form-control input-sm">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label>Proceso Kardex de Destino :</label>
                                <select id="modal_proceso_kardex" name="proceso_kardex" class="form-control input-sm">
                                    <option value="COMERCIALIZACION">COMERCIALIZACION (Por Defecto)</option>
                                    <option value="IMPORTACION">IMPORTACION (Contiene PRD0000000016144)</option>
                                    <option value="PILADO">PILADO</option>
                                    <option value="CASCARA">CASCARA</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" data-dismiss="modal" class="btn btn-default md-close">Cancelar</button>
                <button type="button" id="btn_guardar_modal_gasto" class="btn btn-success">Guardar Cambios</button>
            </div>
        </div>
    </div>
</div>
