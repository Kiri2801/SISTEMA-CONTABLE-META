
<nav class="navbar navbar-default navbar-fixed-top be-top-header background-th-azul">
  <div class="container-fluid">
    <div class="navbar-header">
      <div class="navbar-brand-container">
        <img src="{{ asset('public/img/modern_sic_favicon.png') }}" alt="logo" class="navbar-logo">
        <span class="navbar-brand-text"><span class="hidden-xs">Sistema Integral Contable</span> <b class="navbar-brand-abbr">SIC</b></span>
      </div>
    </div>

    <div class="be-right-navbar">
      <ul class="nav navbar-nav navbar-right be-user-nav">
        <li class="dropdown">
          <a href="#" data-toggle="dropdown" role="button" aria-expanded="false" class="dropdown-toggle">
            <img src="{{ asset('public/img/modern_sic_favicon.png') }}" alt="Avatar">
            <span class="user-name">{{Session::get('usuario_meta')->nombre}}</span>
            <span class="icon mdi mdi-chevron-down" style="font-size: 15px; margin-left: 4px; color: #64748b; vertical-align: middle;"></span>
          </a>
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
