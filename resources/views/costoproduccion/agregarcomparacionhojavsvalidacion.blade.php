<!-- @DPZ1-->
@extends('template_lateral')
@section('section')

<div class="be-content">
  <div class="main-content container-fluid">
    <div class="row">
      <div class="col-md-12">
        <div class="panel panel-default panel-border-color panel-border-color-primary">
          <div class="panel-heading panel-heading-divider">Guía de Configuración de Comparación
            <span class="panel-subtitle">Instrucciones para generar el reporte comparativo</span>
          </div>
          <div class="panel-body">
            <div class="alert alert-info alert-dismissible" role="alert">
              <button type="button" data-dismiss="alert" aria-label="Close" class="close"><span aria-hidden="true" class="mdi mdi-close"></span></button>
              <strong>Información:</strong> Esta opción es de consulta dinámica y no requiere registro de datos manuales.
            </div>
            
            <h4>Pasos para generar la Comparación:</h4>
            <ol>
              <li>Seleccione la <strong>Fecha Inicio</strong> y <strong>Fecha Fin</strong> del periodo contable a auditar.</li>
              <li>Seleccione el <strong>Centro de Costo</strong> correspondiente.</li>
              <li>Haga clic en el botón superior derecho <strong>"Descargar Comparación"</strong>.</li>
              <li>Se generará un archivo Excel detallando la materia prima, mano de obra, CIF, fletes y las diferencias contra Kardex para todos los procesos.</li>
            </ol>
            
            <br/>
            <a href="{{ url('/gestion-comparacion-hoja-validacion/'.Hashids::encode(1)) }}" class="btn btn-space btn-primary">Volver al Reporte</a>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

@stop
