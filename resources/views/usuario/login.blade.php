<!doctype html>
<html lang="{{ app()->getLocale() }}">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="description" content="Sistemas de Ventas">
    <meta name="author" content="Jorge Francelli Saldaña Reyes">
    <link rel="icon" href="{{ asset('public/img/modern_sic_favicon.png') }}">
    <link rel="stylesheet" type="text/css" href="{{ asset('public/css/meta.css?v='.$version) }} "/>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <title>Meta - Inicio Sesión</title>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/perfect-scrollbar/css/perfect-scrollbar.min.css') }}" />
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/material-design-icons/css/material-design-iconic-font.min.css') }} "/>

    <!--[if lt IE 9]>
    <script src="https://oss.maxcdn.com/html5shiv/3.7.2/html5shiv.min.js"></script>
    <script src="https://oss.maxcdn.com/respond/1.4.2/respond.min.js"></script>
    <![endif]-->
    <link rel="stylesheet" href="{{ asset('public/css/style.css') }}" type="text/css"/>

    <style>
      /* Custom premium login style */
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

      .splash-container {
        max-width: 440px;
        width: 100%;
        padding: 20px;
        margin: 0 auto;
      }

      /* Glassmorphism panel override */
      .be-splash-screen .splash-container .panel {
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

      .be-splash-screen .splash-container .panel:hover {
        border-color: rgba(99, 102, 241, 0.2) !important;
        box-shadow: 0 25px 60px rgba(0, 0, 0, 0.08),
                    0 0 30px rgba(99, 102, 241, 0.05) !important;
      }

      .panel-heading {
        background: transparent !important;
        border-bottom: none !important;
        padding: 45px 30px 20px !important;
        text-align: center;
      }

      .logo-img {
        filter: drop-shadow(0 4px 12px rgba(99, 102, 241, 0.15));
        transition: transform 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        margin-bottom: 22px;
      }

      .logo-img:hover {
        transform: scale(1.08) rotate(3deg);
      }

      .splash-title-app {
        font-family: 'Outfit', sans-serif !important;
        font-size: 24px !important;
        font-weight: 700 !important;
        letter-spacing: 0.5px;
        background: linear-gradient(135deg, #0f172a 40%, #475569 100%);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        margin: 10px 0 5px 0;
        display: block;
        text-transform: uppercase;
      }

      .splash-description {
        font-family: 'Outfit', sans-serif !important;
        font-size: 13.5px !important;
        color: #64748b !important;
        margin-top: 6px !important;
        font-weight: 400;
        letter-spacing: 0.2px;
      }

      .panel-body {
        padding: 10px 40px 45px !important;
      }

      /* Form inputs & styling */
      .form-group {
        margin-bottom: 22px !important;
        position: relative;
      }

      .input-container {
        position: relative;
        width: 100%;
      }

      .input-container .input-icon {
        position: absolute;
        left: 18px;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
        font-size: 22px;
        transition: color 0.3s ease;
        pointer-events: none;
      }

      .form-control {
        background: #ffffff !important;
        border: 1px solid #cbd5e1 !important;
        color: #0f172a !important;
        height: 54px !important;
        padding: 10px 16px 10px 52px !important;
        border-radius: 14px !important;
        font-size: 15px !important;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1) !important;
        box-shadow: none !important;
        width: 100%;
        box-sizing: border-box;
      }

      .form-control::placeholder {
        color: #94a3b8 !important;
      }

      .form-control:focus {
        border-color: #6366f1 !important;
        background: #ffffff !important;
        box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.15) !important;
      }

      .form-control:focus + .input-icon {
        color: #4f46e5;
      }

      /* Custom error message styles */
      .parsley-errors-list.filled {
        list-style: none;
        padding: 0;
        margin: 8px 0 0 4px !important;
      }

      .parsley-errors-list.filled li {
        color: #ef4444 !important;
        font-size: 13px !important;
        font-weight: 500;
        display: flex;
        align-items: center;
        font-family: 'Outfit', sans-serif !important;
      }

      .parsley-errors-list.filled li::before {
        content: "\f22f" !important; /* Warning/alert icon in zmdi */
        font-family: 'Material Icons' !important;
        margin-right: 6px;
        font-size: 16px;
        color: #ef4444;
      }

      /* Submit Button styling */
      .login-submit {
        margin-top: 32px !important;
        margin-bottom: 0 !important;
      }

      .login-submit .btn-primary {
        width: 100%;
        height: 52px;
        background: linear-gradient(135deg, #4f46e5 0%, #3b82f6 100%) !important;
        border: none !important;
        border-radius: 14px !important;
        font-size: 16px !important;
        font-weight: 600 !important;
        letter-spacing: 0.5px;
        color: #ffffff !important;
        box-shadow: 0 4px 15px rgba(79, 70, 229, 0.25) !important;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1) !important;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
      }

      .login-submit .btn-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 25px rgba(79, 70, 229, 0.35),
                    0 0 15px rgba(59, 130, 246, 0.2) !important;
        background: linear-gradient(135deg, #4338ca 0%, #2563eb 100%) !important;
      }

      .login-submit .btn-primary:active {
        transform: translateY(1px);
        box-shadow: 0 2px 8px rgba(79, 70, 229, 0.2) !important;
      }
    </style>
  </head>
  <body class="be-splash-screen">

    <div class="bg-glow-1"></div>
    <div class="bg-glow-2"></div>

    <div class="be-wrapper be-login">
      <div class="be-content ajaxpersonal">
        <div class="main-content container-fluid">
          <div class="splash-container">
            <div class="panel panel-default panel-border-color panel-border-color-primary">
              <div class="panel-heading">
                <img src="{{ asset('public/img/modern_sic_logo.png') }}" alt="logo" style="max-width: 280px; width: 100%; height: auto; margin: 0 auto 15px auto;" class="logo-img">
                <span class="splash-description">Por favor ingrese su información de usuario.</span>
              </div>
              <div class="panel-body">

                <form method="POST" action="{{ url('login') }}">
                  {{ csrf_field() }}

                  <div class="form-group">
                    <div class="input-container">
                      <input id="name" name='name' type="text" required="" value="{{ old('name') }}" placeholder="Usuario" autocomplete="off" class="form-control" data-aw="1"/>
                      <i class="input-icon mdi mdi-account"></i>
                    </div>

                    @include('error.erroresvalidate', [ 'id' => $errors->has('name') ,
                                                        'error' => $errors->first('name', ':message') ,
                                                        'data' => '1'])

                    @include('error.erroresvalidate', [ 'id' => Session::get('errorbd') ,
                                                        'error' => Session::get('errorbd') ,
                                                        'data' => '1'])
                  </div>

                  <div class="form-group">
                    <div class="input-container">
                      <input id="password" name='password' type="password" required="" placeholder="Clave" class="form-control" data-aw="2"/>
                      <i class="input-icon mdi mdi-lock"></i>
                    </div>
                    @include('error.erroresvalidate', ['id' => $errors->has('name') , 'error' => $errors->first('name', ':message'), 'data' => '2'])
                    @include('error.erroresvalidate', ['id' => Session::get('errorbd') , 'error' => Session::get('errorbd'), 'data' => '2'])
                  </div>

                  <div class="form-group login-submit">
                    <button data-dismiss="modal" type="submit" class="btn btn-primary btn-xl">Inicia sesión</button>
                  </div>

                  <input type='hidden' id='carpeta' value="{{$capeta}}"/>
                  <input type="hidden" id="token" class="ocultar" name="_token" value="{{ csrf_token() }}">

                </form>

              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
    <script src="{{ asset('public/lib/jquery/jquery.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/perfect-scrollbar/js/perfect-scrollbar.jquery.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/js/main.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/bootstrap/dist/js/bootstrap.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/parsley/parsley.js') }}" type="text/javascript"></script>


    <script type="text/javascript">
      $(document).ready(function(){
        App.init();
        $('form').parsley();
      });
    </script>

    <script src="{{ asset('public/js/user/user.js') }}" type="text/javascript"></script>

  </body>
</html>
