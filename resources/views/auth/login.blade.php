@extends('layouts.auth')
@section('title', __('lang_v1.login'))

@section('content')

<style>
    body.register-page { background:#0f172a; }
    .auth-wrap{position:fixed;top:0;right:0;bottom:0;left:0;z-index:1000;overflow-y:auto;display:flex;align-items:center;justify-content:center;padding:24px;
        background:radial-gradient(circle at 15% 20%,#3b82f6 0,transparent 40%),radial-gradient(circle at 85% 80%,#8b5cf6 0,transparent 40%),#0f172a;
        font-family:'Segoe UI',Roboto,Helvetica,Arial,sans-serif}
    .auth-card{width:100%;max-width:340px;margin:0 auto;background:#fff;border-radius:12px;padding:22px 24px;box-shadow:0 25px 60px rgba(0,0,0,.35)}
    .auth-logo{width:42px;height:42px;margin:0 auto 8px;border-radius:10px;background:linear-gradient(135deg,#3b82f6,#8b5cf6);color:#fff;font-size:19px;display:flex;align-items:center;justify-content:center}
    .auth-card h2{margin:0 0 2px;text-align:center;font-weight:700;color:#0f172a;font-size:18px}
    .auth-card .sub{text-align:center;color:#64748b;margin-bottom:14px;font-size:12px}
    .auth-card .form-group{margin-bottom:10px}
    .auth-card label{font-weight:600;color:#334155;font-size:12px;margin-bottom:3px}
    .auth-input{position:relative}
    .auth-input i{position:absolute;left:11px;top:50%;transform:translateY(-50%);color:#94a3b8}
    .auth-input .form-control{height:36px;padding-left:34px;font-size:13px;border-radius:8px;border:1px solid #e2e8f0;box-shadow:none;background:#f8fafc;transition:.2s}
    .auth-input .form-control:focus{border-color:#3b82f6;background:#fff;box-shadow:0 0 0 3px rgba(59,130,246,.18)}
    .auth-card .has-error .form-control{border-color:#ef4444}
    .auth-row{display:flex;justify-content:space-between;align-items:center;margin:2px 0 12px;font-size:12px}
    .auth-row .checkbox{margin:0}
    .auth-row label{font-weight:500;margin:0}
    .auth-btn{width:100%;height:38px;border:0;border-radius:8px;color:#fff;font-weight:600;font-size:13px;background:linear-gradient(135deg,#3b82f6,#6366f1);box-shadow:0 8px 20px rgba(99,102,241,.4);transition:.2s}
    .auth-btn:hover{transform:translateY(-1px);box-shadow:0 12px 24px rgba(99,102,241,.5)}
    .auth-demo{max-width:720px;margin:24px auto 0}
</style>
<div class="auth-wrap">
  <div style="width:100%">
    <div class="auth-card">
        <div class="auth-logo"><i class="fa fa-shopping-cart"></i></div>
        <h2>{{ config('app.name', 'POS') }}</h2>
        <div class="sub">Sign in to continue to your dashboard</div>
        <form method="POST" action="{{ route('login') }}">
            {{ csrf_field() }}
            @php
                $username = old('username');
                $password = null;
                if(config('app.env') == 'demo'){
                    $username = 'admin';
                    $password = '123456';

                    $demo_types = array(
                        'all_in_one' => 'admin',
                        'super_market' => 'admin',
                        'pharmacy' => 'admin-pharmacy',
                        'electronics' => 'admin-electronics',
                        'services' => 'admin-services',
                        'restaurant' => 'admin-restaurant',
                        'superadmin' => 'superadmin',
                        'woocommerce' => 'woocommerce_user'
                    );
                    if( !empty($_GET['demo_type']) && array_key_exists($_GET['demo_type'], $demo_types) ){
                        $username = $demo_types[$_GET['demo_type']];
                    }
                }
            @endphp
            <div class="form-group{{ $errors->has('username') ? ' has-error' : '' }}">
                <label for="username">@lang('lang_v1.username')</label>
                <div class="auth-input">
                    <i class="fa fa-user"></i>
                    <input id="username" type="text" class="form-control" name="username" value="{{ $username }}" required autofocus>
                </div>
                @if ($errors->has('username'))
                    <span class="help-block"><strong>{{ $errors->first('username') }}</strong></span>
                @endif
            </div>

            <div class="form-group{{ $errors->has('password') ? ' has-error' : '' }}">
                <label for="password">@lang('lang_v1.password')</label>
                <div class="auth-input">
                    <i class="fa fa-lock"></i>
                    <input id="password" type="password" class="form-control" name="password" value="{{ $password }}" required>
                </div>
                @if ($errors->has('password'))
                    <span class="help-block"><strong>{{ $errors->first('password') }}</strong></span>
                @endif
            </div>

            <div class="auth-row">
                <div class="checkbox">
                    <label><input type="checkbox" name="remember" {{ old('remember') ? 'checked' : '' }}> @lang('lang_v1.remember_me')</label>
                </div>
                @if(config('app.env') != 'demo')
                    <a href="{{ route('password.request') }}">@lang('lang_v1.forgot_your_password')</a>
                @endif
            </div>

            <button type="submit" class="auth-btn">@lang('lang_v1.login')</button>
        </form>
    </div>
    @if(config('app.env') == 'demo' && true)
    <div class="row auth-demo">
        <div class="col-md-12">
            <div class="panel panel-default">
                <div class="panel-heading"><h4>Demo Shops <small><i> Demos are for example purpose only, this application <u>can be used in many other similar businesses.</u></i></small></h4></div>
                <div class="panel-body">
                    <div class="col-md-12 text-center">
                                <a href="?demo_type=all_in_one" class="btn btn-app bg-olive" data-toggle="tooltip" title="Showcases all feature available in the application." >
                                    <i class="fa fa-star"></i>
                                All In One</a>
                                <a href="?demo_type=pharmacy" class="btn bg-maroon btn-app" data-toggle="tooltip" title="Shops with products having expiry dates." >
                                <i class="fa fa-medkit"></i>
                                Pharmacy</a>
                                <a href="?demo_type=services" class="btn bg-orange btn-app" data-toggle="tooltip" title="For all service providers like Web Development, Restaurants, Repairing, Plumber, Salons, Beauty Parlors etc.">
                                <i class="fa fa-wrench"></i>
                                Multi-Service Center</a>
                                <a href="?demo_type=electronics" class="btn bg-purple btn-app" data-toggle="tooltip" title="Products having IMEI or Serial number code." >
                                <i class="fa fa-laptop"></i>
                                Electronics & Mobile Shop</a>
                                <a href="?demo_type=super_market" class="btn bg-navy btn-app" data-toggle="tooltip" title="Super market & Similar kind of shops." >
                                <i class="fa fa-shopping-cart"></i>
                                Super Market</a>
                                <a href="?demo_type=restaurant" class="btn bg-red btn-app" data-toggle="tooltip" title="Restaurants, Salons and other similar kind of shops." >
                                <i class="fa fa-cutlery"></i>
                                Restaurant</a>
                    </div>

                    <div class="col-md-12">
                        <hr>
                    </div>
                    <div class="col-md-12">
                        <div class="alert alert-success alert-dismissible">
                            <i class="icon fa fa-plug"></i> Premium optional modules:
                        </div>
                    </div>
                    <div class="clearfix"></div>
                    <div class="col-md-12">
                        <a href="?demo_type=superadmin" class="btn bg-red-active btn-app" data-toggle="tooltip" title="SaaS & Superadmin extension Demo">
                            <i class="fa fa-university"></i>
                            SaaS / Superadmin</a>

                        <a href="?demo_type=woocommerce" class="btn bg-woocommerce btn-app" data-toggle="tooltip" title="WooCommerce demo user - Open web shop in minutes!!" style="color:white !important">
                            <i class="fa fa-wordpress"></i>
                            WooCommerce</a>
                    </div>
                </div>
            </div>
         </div>
    </div>           
    @endif
  </div>
</div>
@stop
@section('javascript')
<script type="text/javascript">
    $(document).ready(function(){
        $('#change_lang').change( function(){
            window.location = "{{ route('login') }}?lang=" + $(this).val();
        });
    })
</script>
@endsection
