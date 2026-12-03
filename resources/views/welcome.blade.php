<!doctype html>
<html lang="{{ config('app.locale') }}">
    <head>
        <meta charset="utf-8">
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ config('app.name', 'ultimatePOS') }}</title>
        <link rel="icon" type="image/svg+xml" href="{{ asset('img/favicon.svg') }}">
        <link href="https://fonts.googleapis.com/css?family=Poppins:300,400,600,700" rel="stylesheet" type="text/css">
        <style>
            *{box-sizing:border-box}
            html,body{margin:0;height:100%;font-family:'Poppins','Segoe UI',sans-serif;color:#fff}
            body{min-height:100vh;display:flex;flex-direction:column;overflow:hidden;
                background:radial-gradient(circle at 15% 20%,#3b82f6 0,transparent 42%),radial-gradient(circle at 85% 80%,#8b5cf6 0,transparent 42%),#0f172a}
            body:before,body:after{content:"";position:absolute;border-radius:50%;background:rgba(255,255,255,.06);z-index:0}
            body:before{width:420px;height:420px;top:-120px;right:-100px}
            body:after{width:300px;height:300px;bottom:-90px;left:-70px}
            nav{position:relative;z-index:1;display:flex;justify-content:space-between;align-items:center;padding:14px 28px}
            .brand{font-weight:700;font-size:16px;letter-spacing:.3px}
            .btn{display:inline-block;text-decoration:none;font-weight:600;border-radius:999px;transition:.2s}
            .btn-ghost{padding:6px 18px;font-size:13px;color:#fff;border:1.5px solid rgba(255,255,255,.55)}
            .btn-ghost:hover{background:#fff;color:#1e293b}
            main{position:relative;z-index:1;flex:1;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;padding:0 24px}
            .logo{width:60px;height:60px;border-radius:16px;background:rgba(255,255,255,.14);backdrop-filter:blur(8px);border:1px solid rgba(255,255,255,.3);
                display:flex;align-items:center;justify-content:center;margin-bottom:16px;box-shadow:0 20px 50px rgba(0,0,0,.3)}
            .logo svg{width:30px;height:30px}
            h1{margin:0 0 12px;font-size:clamp(28px,5vw,44px);font-weight:700;line-height:1.1}
            .tagline{margin:0 0 20px;font-size:clamp(13px,1.6vw,15px);font-weight:300;color:rgba(255,255,255,.8);max-width:560px}
            .btn-primary{padding:9px 28px;font-size:14px;color:#4338ca;background:#fff;box-shadow:0 14px 34px rgba(0,0,0,.3)}
            .btn-primary:hover{transform:translateY(-2px);box-shadow:0 18px 40px rgba(0,0,0,.35)}
            footer{position:relative;z-index:1;text-align:center;padding:12px;font-size:11px;color:rgba(255,255,255,.55)}
            @media(max-width:600px){nav{padding:18px 20px}}
        </style>
    </head>
    <body>
        <nav>
            <div class="brand">{{ config('app.name', 'ultimatePOS') }}</div>
            <div>
                @if (Route::has('login'))
                    @if (Auth::check())
                        <a class="btn btn-ghost" href="{{ action('HomeController@index') }}">@lang('home.home')</a>
                    @else
                        <a class="btn btn-ghost" href="{{ action('Auth\LoginController@login') }}">@lang('lang_v1.login')</a>
                    @endif
                @endif
                @if(Route::has('pricing') && config('app.env') != 'demo')
                    <a style="display:none" href="{{ action('\Modules\Superadmin\Http\Controllers\PricingController@index') }}">@lang('superadmin::lang.pricing')</a>
                @endif
            </div>
        </nav>

        <main>
            <div class="logo">
                <svg viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/><path d="M2 3h3l2.7 12.4a1 1 0 0 0 1 .8h9.6a1 1 0 0 0 1-.8L21 7H6"/></svg>
            </div>
            <h1>{{ config('app.name', 'ultimatePOS') }}</h1>
            @if(env('APP_TITLE'))
                <p class="tagline">{{ env('APP_TITLE') }}</p>
            @endif
            @if (Route::has('login'))
                @if (Auth::check())
                    <a class="btn btn-primary" href="{{ action('HomeController@index') }}">@lang('home.home')</a>
                @else
                    <a class="btn btn-primary" href="{{ action('Auth\LoginController@login') }}">@lang('lang_v1.login')</a>
                @endif
            @endif
        </main>

        <footer>&copy; {{ date('Y') }} {{ config('app.name', 'ultimatePOS') }}</footer>
    </body>
</html>
