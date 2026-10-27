@extends('template_lateral')
@section('style')

    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datetimepicker/css/bootstrap-datetimepicker.min.css') }} "/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/select2/css/select2.min.css') }} "/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/bootstrap-slider/css/bootstrap-slider.css') }} "/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/css/bootsnipp.css') }} "/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/css/activos-fijos.css?v='.$version) }} "/>


@stop
@section('section')


<div class="be-content crearcupon #activos-fijos">
  <div class="main-content container-fluid">

    <!--Basic forms-->
    <div class="row">
      <div class="col-md-12">
        <div class="panel panel-default panel-border-color panel-border-color-default">
          <div class="panel-heading panel-heading-divider" >
            @if (isset($producto))
              Transferencia de Activo
              <span class="panel-subtitle">Registro de Activo Fijo transferido desde Almacén de Activos</span></div>
            @else
              Registro de Activo Fijo
              <span class="panel-subtitle">Registro de Obra</span></div>
            @endif
          <div  id="activos-fijos" class="panel-body">
              @if (isset($producto))
                <form method="POST" id='registraractivofijo' name='registraractivofijo' action="{{ url('/registrar-activo-fijo/'.$idopcion.'/'.$producto->COD_PRODUCTO.'/'.$producto->COD_DOCUMENTO_CTBLE.'/'.$cantidad_productos) }}" style="border-radius: 0px;" class="registraractivofijo form-horizontal group-border-dashed">
              @else
                <form method="POST"  id='registrarobraactivo' name='registrarobraactivo' action="{{ url('/registrar-obra-activo-fijo/'.$idopcion) }}" style="border-radius: 0px;" class="registrarobraactivo form-horizontal group-border-dashed">
              @endif

                    {{ csrf_field() }}

                    @include('logistica.form.registro')

                </form>
          </div>
        </div>
      </div>
    </div>

  </div>
</div> 

@stop

@section('script')

    <script src="{{ asset('public/js/general/inputmask/inputmask.js') }}" type="text/javascript"></script> 
    <script src="{{ asset('public/js/general/inputmask/inputmask.extensions.js') }}" type="text/javascript"></script> 
    <script src="{{ asset('public/js/general/inputmask/inputmask.numeric.extensions.js') }}" type="text/javascript"></script> 
    <script src="{{ asset('public/js/general/inputmask/inputmask.date.extensions.js') }}" type="text/javascript"></script> 
    <script src="{{ asset('public/js/general/inputmask/jquery.inputmask.js') }}" type="text/javascript"></script>

    <script src="{{ asset('public/lib/jquery-ui/jquery-ui.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/jquery.nestable/jquery.nestable.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/moment.js/min/moment.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datetimepicker/js/bootstrap-datetimepicker.min.js') }}" type="text/javascript"></script>        
    <script src="{{ asset('public/lib/select2/js/select2.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/bootstrap-slider/js/bootstrap-slider.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/js/app-form-elements.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/parsley/parsley.js') }}" type="text/javascript"></script>
   
    <script src="{{ asset('public/js/logistica/activofijo.js?v='.time()) }}" type="text/javascript"></script>

    <script type="text/javascript">
      $(document).ready(function(){
        //initialize the javascript
        App.init();
        App.formElements();


        $('.importe').inputmask({ 'alias': 'numeric', 
          'groupSeparator': ',', 'autoGroup': true, 'digits': 4, 
          'digitsOptional': false, 
          'prefix': '', 
          'placeholder': '0'});

        $('.numentero').inputmask({ 
            'alias': 'numeric',  
            'groupSeparator': '.', 
            'autoGroup': true, 
            'digits': 0, // Cambia a 0 para no permitir decimales
            'digitsOptional': false, 
            'prefix': '', 
            'placeholder': '0'
        });

        {{-- debugger; --}}
        var selectedValue = $('#categoria').val();
        ValidarCategoriaProdAF(selectedValue);

      });
    </script> 


@stop