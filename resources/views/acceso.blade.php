<!doctype html>
<html lang="{{ app()->getLocale() }}">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="description" content="Sistemas de Ventas">
    <meta name="author" content="Jorge Francelli Saldaña Reyes">
    <link rel="icon" href="{{ asset('public/img/modern_sic_favicon.png') }}">

    <title>SIC - Acceso</title>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/perfect-scrollbar/css/perfect-scrollbar.min.css') }}" />
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/material-design-icons/css/material-design-iconic-font.min.css') }} "/>

    <!--[if lt IE 9]>
    <script src="https://oss.maxcdn.com/html5shiv/3.7.2/html5shiv.min.js"></script>
    <script src="https://oss.maxcdn.com/respond/1.4.2/respond.min.js"></script>
    <![endif]-->
    <link rel="stylesheet" href="{{ asset('public/css/style.css') }}" type="text/css"/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/css/meta.css?v='.$version) }} "/>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <style>
      /* Custom premium login/access style */
      body.be-splash-screen {
        background: radial-gradient(circle at 10% 20%, rgba(99, 102, 241, 0.04) 0%, transparent 40%),
                    radial-gradient(circle at 90% 80%, rgba(59, 130, 246, 0.04) 0%, transparent 40%),
                    #f8fafc;
        font-family: 'Outfit', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif !important;
        color: #1e293b;
        min-height: 100vh;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0;
        padding: 0;
        overflow-x: hidden;
      }

      /* Background decorative blobs */
      .bg-glow-1 {
        position: absolute;
        width: 350px;
        height: 350px;
        background: radial-gradient(circle, rgba(99, 102, 241, 0.08) 0%, transparent 70%);
        top: 8%;
        left: 10%;
        filter: blur(60px);
        z-index: 0;
        pointer-events: none;
        animation: float-glow 8s ease-in-out infinite alternate;
      }

      .bg-glow-2 {
        position: absolute;
        width: 500px;
        height: 500px;
        background: radial-gradient(circle, rgba(59, 130, 246, 0.06) 0%, transparent 70%);
        bottom: 5%;
        right: 5%;
        filter: blur(80px);
        z-index: 0;
        pointer-events: none;
        animation: float-glow-reverse 10s ease-in-out infinite alternate;
      }

      @keyframes float-glow {
        0% { transform: translate(0, 0) scale(1); }
        100% { transform: translate(40px, 30px) scale(1.15); }
      }

      @keyframes float-glow-reverse {
        0% { transform: translate(0, 0) scale(1); }
        100% { transform: translate(-50px, -30px) scale(1.1); }
      }

      /* Splash container override */
      .be-wrapper.be-login {
        width: 100%;
        display: flex;
        justify-content: center;
        align-items: center;
        z-index: 10;
        padding-top: 0 !important;
      }

      .splash-acceso-container {
        max-width: 520px;
        width: 100%;
        padding: 20px;
        margin: 0 auto;
      }

      /* Glassmorphism panel override */
      .be-splash-screen .splash-acceso-container .panel {
        background: rgba(255, 255, 255, 0.85) !important;
        backdrop-filter: blur(20px) !important;
        -webkit-backdrop-filter: blur(20px) !important;
        border: 1px solid rgba(0, 0, 0, 0.06) !important;
        border-radius: 24px !important;
        box-shadow: 0 20px 50px rgba(0, 0, 0, 0.05),
                    inset 0 1px 1px rgba(255, 255, 255, 0.8) !important;
        overflow: hidden;
        transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        margin-bottom: 0 !important;
      }

      .be-splash-screen .splash-acceso-container .panel:hover {
        border-color: rgba(99, 102, 241, 0.2) !important;
        box-shadow: 0 25px 60px rgba(0, 0, 0, 0.08),
                    0 0 30px rgba(99, 102, 241, 0.05) !important;
      }

      .panel-heading {
        background: transparent !important;
        border-bottom: none !important;
        padding: 40px 30px 10px !important;
        text-align: center;
      }

      .splash-title-app {
        font-family: 'Outfit', sans-serif !important;
        font-size: 22px !important;
        font-weight: 700 !important;
        letter-spacing: 0.5px;
        background: linear-gradient(135deg, #0f172a 40%, #475569 100%);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        margin: 5px 0 5px 0;
        display: block;
        text-transform: uppercase;
      }

      .splash-description {
        font-family: 'Outfit', sans-serif !important;
        font-size: 14.5px !important;
        color: #64748b !important;
        margin-top: 6px !important;
        font-weight: 400;
        letter-spacing: 0.2px;
      }

      .panel-body {
        padding: 10px 30px 40px !important;
      }

      .listaaccesos {
        padding: 0 !important;
      }

      /* Premium Access List elements */
      .empresas-list {
        display: flex;
        flex-direction: column;
        gap: 14px;
        margin-top: 15px;
      }

      .empresa-centro {
        display: flex !important;
        align-items: center;
        justify-content: space-between;
        background: #ffffff !important;
        border: 1px solid rgba(0, 0, 0, 0.06) !important;
        border-radius: 16px !important;
        padding: 18px 22px !important;
        cursor: pointer;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1) !important;
      }

      .empresa-centro:hover {
        background: linear-gradient(135deg, rgba(79, 70, 229, 0.05) 0%, rgba(59, 130, 246, 0.03) 100%) !important;
        border-color: rgba(99, 102, 241, 0.3) !important;
        transform: translateY(-3px);
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.03),
                    0 0 15px rgba(99, 102, 241, 0.05) !important;
      }

      .empresa-centro:active {
        transform: translateY(1px);
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.02) !important;
      }

      .empresa-logo-badge {
        width: 46px;
        height: 46px;
        border-radius: 12px;
        background: rgba(99, 102, 241, 0.06);
        border: 1px solid rgba(99, 102, 241, 0.15);
        display: flex;
        align-items: center;
        justify-content: center;
        margin-right: 18px;
        transition: all 0.3s ease;
      }

      .empresa-centro:hover .empresa-logo-badge {
        background: rgba(99, 102, 241, 0.12);
        border-color: rgba(99, 102, 241, 0.3);
        transform: scale(1.05);
      }

      .empresa-logo-badge i {
        color: #4f46e5;
        font-size: 22px;
      }

      .empresa-info {
        flex-grow: 1;
        display: flex;
        flex-direction: column;
        align-items: flex-start;
      }

      .empresa-name {
        font-family: 'Outfit', sans-serif !important;
        font-size: 15.5px !important;
        font-weight: 600 !important;
        color: #0f172a;
        letter-spacing: 0.3px;
        text-align: left;
      }

      .empresa-desc {
        font-family: 'Outfit', sans-serif !important;
        font-size: 12px !important;
        color: #64748b;
        margin-top: 2px;
        font-weight: 400;
      }

      .empresa-centro:hover .empresa-desc {
        color: #475569;
      }

      .empresa-action {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        background: rgba(0, 0, 0, 0.02);
        display: flex;
        align-items: center;
        justify-content: center;
        transition: all 0.3s ease;
      }

      .empresa-centro:hover .empresa-action {
        background: rgba(99, 102, 241, 0.1);
        transform: translateX(3px);
      }

      .empresa-action i {
        color: #94a3b8;
        font-size: 18px;
        transition: color 0.3s ease;
      }

      .empresa-centro:hover .empresa-action i {
        color: #4f46e5;
      }

      @media (max-width: 480px) {
        .empresa-centro {
          padding: 14px 16px !important;
        }
        .empresa-logo-badge {
          margin-right: 12px !important;
          width: 38px !important;
          height: 38px !important;
        }
        .empresa-logo-badge i {
          font-size: 18px !important;
        }
        .empresa-name {
          font-size: 14px !important;
        }
      }
    </style>
  </head>
  <body class="be-splash-screen">

    <div class="bg-glow-1"></div>
    <div class="bg-glow-2"></div>

    <div class="be-wrapper be-login">
      <div class="be-content ajaxpersonal">
        <div class="main-content container-fluid">
          <div class="splash-acceso-container">
            <div class="panel panel-default panel-border-color panel-border-color-primary">
              <div class="panel-heading">
                <img src="{{ asset('public/img/modern_sic_logo.png') }}" alt="logo" style="max-width: 260px; width: 100%; height: auto; margin: 0 auto 15px auto;" class="logo-img">
                <span class="splash-description">Por favor seleccione un acceso.</span>
              </div>
              <div class="panel-body">

                <div class="panel-body listaaccesos">
                  <div class="empresas-list">
                    @foreach($accesos as $item)
                      <div class="empresa-centro {{$funcion->funciones->color_empresa($item->empresa_id)}}"
                           data-empresa="{{$item->empresa_id}}">
                        <div class="empresa-logo-badge">
                          <i class="mdi mdi-store"></i>
                        </div>
                        <div class="empresa-info">
                          <span class="empresa-name">{{$item->empresa->NOM_EMPR}}</span>
                          <span class="empresa-desc">Ingresar al sistema contable</span>
                        </div>
                        <div class="empresa-action">
                          <i class="mdi mdi-chevron-right"></i>
                        </div>
                      </div>
                    @endforeach
                  </div>
                </div>

              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
    <input type='hidden' id='carpeta' value="{{$capeta}}"/>

    <script src="{{ asset('public/lib/jquery/jquery.min.js') }}" type="text/javascript"></script>
    <script type="text/javascript">
      $(document).ready(function(){
        let carpeta = $("#carpeta").val();

        $(".listaaccesos").on('click','.empresa-centro', function(e) {
            let empresa_id      =   $(this).attr('data-empresa');
            window.location     =   carpeta+"/accesobienvenido/" + empresa_id;
        });
      });
    </script>

  </body>
</html>
