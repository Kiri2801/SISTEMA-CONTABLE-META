
<nav class="navbar navbar-default navbar-fixed-top be-top-header background-th-azul {{--Session::get('color_meta')--}}">
  <div class="container-fluid">
    <div class="navbar-header">
      <div><b>SISTEMA INTEGRAL CONTABLE (SIC)</b></div>
<!--       <div><b>Data : {{--str_replace("pOSCH2019","INDU",env('DB_DATABASE'))--}}</b></div> -->
    </div>

    <div class="be-right-navbar {{Session::get('color_meta')}}">
      <ul class="nav navbar-nav navbar-right be-user-nav">
        <li><div class="page-title"><b>{{Session::get('usuario_meta')->nombre}}</b></div></li>

        <li class="dropdown">
          <a href="#" data-toggle="dropdown" role="button" aria-expanded="false" class="dropdown-toggle"><img src="{{ asset('public/img/indulogo_menu.png') }}" alt="Avatar"><span class="user-name">{{Session::get('usuario_meta')->nombre}}</span></a>
          <ul role="menu" class="dropdown-menu">
            <li>
              <div class="user-info">
                <div class="user-name">{{Session::get('usuario_meta')->nombre}}</div>
                <div class="user-position online">DISPONIBLE</div>
              </div>
            </li>
            @if(Session::get('database')!=='')
              <li>
                  <a href="#">
                    <span class="icon mdi mdi-cloud"></span> 
                    {{ Session::get('database') }}
                  </a>
              </li>
            @endif
            <li><a href="{{ url('/cambiarperfil/') }}"><span class="icon mdi mdi-settings"></span> Cambiar de perfil</a></li>
            <li><a href="{{ url('/cerrarsession') }}"><span class="icon mdi mdi-power"></span> Cerrar sesión</a></li>
          </ul>
        </li>

      </ul>

    </div>

  </div>
</nav>
