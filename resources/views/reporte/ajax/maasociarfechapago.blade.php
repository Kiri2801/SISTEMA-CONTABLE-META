<div class="modal-header">
    <button type="button" data-dismiss="modal" aria-hidden="true" class="close modal-close"><span
                class="mdi mdi-close"></span></button>
    <h3 class="modal-title">
        <span>({{{$nroPagare}}})</span></h3>
</div>
<div class="modal-body">
    <div class="tab-container">
        <ul class="nav nav-tabs">
            <li class="active"><a href="#configuracion" data-toggle="tab">Configuración</a></li>
        </ul>
        <div class="tab-content">
            <div id="configuracion" class="tab-pane active cont">

                <form method="POST" action="{{ url('/guardar-asociacion-banco-caja/'.$idopcion) }}">
                    {{ csrf_field() }}
                    <div class="row regla-modal">
                        <input type="hidden" name="caja_banco_id" value="{{$cajabanco->COD_CAJA_BANCO}}">
                        <div class="col-md-12">
                            <p class="titulo-contenedor-modal">Asociar fecha pago :</p>
                            <div class="col-xs-12 col-sm-12 col-md-12 col-lg-12">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">Fecha Pago :</label>
                                    <div class="col-sm-12 abajocaja">

                                        <input required id="fechapago" name="fechapago"
                                               class="form-control control input-xs" type="date"
                                               value="{{$fecha_pago}}">


                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
					<div class="row">
						<div class="col-md-12 mt-10" style="padding: 15px; text-align: right;">
							<button type="submit" data-dismiss="modal" class="btn btn-lg btn-success modal-close">Guardar
							</button>
						</div>
					</div>
                </form>

            </div>
        </div>
    </div>
</div>

<script type="text/javascript">
	$(document).ready(function () {
		//App.formElements();
		$(".select3").select2({
		});
	});
</script>





