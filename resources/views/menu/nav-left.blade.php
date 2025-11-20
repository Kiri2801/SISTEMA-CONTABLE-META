<div class="be-left-sidebar {{--Session::get('color_meta')--}}">
    <div class="left-sidebar-wrapper"><a href="#" class="left-sidebar-toggle">Inicio</a>
        <div class="left-sidebar-spacer">
            <div class="left-sidebar-scroll">
                <div class="left-sidebar-content">
                    <ul class="sidebar-elements">
                        <li class="divider">Menú</li>
                        <li class="{{ (url('/bienvenido') === url()->current()) ? 'active' : '' }}"><a href="{{ url('/bienvenido') }}"><i class="icon mdi mdi-home"></i><span>Inicio</span></a>
                        </li>
                        @foreach(Session::get('listamenu_meta') as $grupo)

                            @if($grupo->orden == 100)
                                <li class="divider">Reportes</li>
                            @endif

                            <li class="parent" @click="menu='4'">
                                <a href="#">
                                    <i class="icon mdi {{$grupo->icono}}"></i>
                                    <span>{{$grupo->nombre}}</span>
                                </a>
                                <ul class="sub-mensu">
                                    @foreach($grupo->opcion as $opcion)
                                        @if(in_array($opcion->id, Session::get('listaopciones_meta')))
                                            @if($opcion->id === '1CIX00000080')
                                                <li class="divider">Activos Fijos</li>
                                            @elseif($opcion->id === '1CIX00000085')
                                                <li class="divider">IGV</li>
                                            @elseif($opcion->id === '1CIX00000119')
                                                <li class="divider">Laboral</li>
                                            @endif
                                            <li class="{{ (url('/'.$opcion->pagina.'/'.Hashids::encode(substr($opcion->id, -8))) === url()->current()) ? 'active' : '' }}">
                                                <a href="{{ url('/'.$opcion->pagina.'/'.Hashids::encode(substr($opcion->id, -8))) }}">{{$opcion->nombre}}</a>
                                            </li>
                                        @endif
                                    @endforeach
                                </ul>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
        <div class="progress-widget {{Session::get('color_meta')}}" style="text-align: center; font-style: oblique;">
            <b>{{Session::get('empresas_meta')->NOM_EMPR}}</b>
            <!--img src="{{ asset('public/img/indulogo.png') }}" style="height: 40px"-->
        </div>
    </div>
</div>

