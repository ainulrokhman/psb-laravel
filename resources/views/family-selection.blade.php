<!DOCTYPE html>
<html lang="id">
<head>
    <base href="../../" />
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <title>Pilih Akun - PSB Istiqomah Sambas</title>
    <link rel="shortcut icon" href="/assets/media/favicon.ico" />
    
    <!--begin::Fonts-->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Inter:300,400,500,600,700" />
    <!--end::Fonts-->
    
    <!--begin::Global Stylesheets Bundle-->
    <link href="assets/plugins/global/plugins.bundle.css" rel="stylesheet" type="text/css" />
    <link href="assets/css/style.bundle.css" rel="stylesheet" type="text/css" />
    <!--end::Global Stylesheets Bundle-->
    <style>
        body.login-bg {
            background-image: url('/assets/media/images/bg.jpg');
            background-size: cover;
            background-position: center center;
            background-repeat: no-repeat;
            background-attachment: fixed;
        }
        
        .login-wrapper {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .login-card {
            background: rgba(255, 255, 255, 0.9);
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.3);
        }
        
        .login-header {
            text-align: center;
            margin-bottom: 1.5rem;
        }
        
        .login-title {
            font-size: 2rem;
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 0.5rem;
        }
        
        .login-subtitle {
            color: #6c757d;
            font-size: 1rem;
        }
        
        .user-card {
            border: 1px solid #e9ecef;
            border-radius: 10px;
            transition: all 0.3s ease;
            cursor: pointer;
            background: #fff;
            margin-bottom: 1rem;
        }
        
        .user-card:hover {
            border-color: #007bff;
            box-shadow: 0 5px 15px rgba(0, 123, 255, 0.1);
            transform: translateY(-2px);
        }
        
        .btn-login {
            background: #007bff;
            border: none;
            border-radius: 8px;
            padding: 10px 20px;
            font-weight: 600;
            color: white;
            transition: all 0.3s ease;
        }
        
        .btn-login:hover {
            background: #0056b3;
            transform: translateY(-1px);
            box-shadow: 0 5px 15px rgba(0, 123, 255, 0.3);
        }
        
        .btn-back {
            border: 1px solid #6c757d;
            color: #6c757d;
            border-radius: 8px;
            padding: 10px 20px;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .btn-back:hover {
            background: #6c757d;
            color: white;
        }
        
        .phone-display {
            background: #f8f9fa;
            border: 1px solid #e9ecef;
            border-radius: 8px;
            padding: 8px 15px;
            display: inline-block;
            font-weight: 600;
            color: #495057;
        }
        
        .user-info {
            color: #6c757d;
        }
        
        .user-name {
            color: #2c3e50;
            font-weight: 600;
        }
    </style>
</head>
<body class="login-bg">
    <div class="login-wrapper">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-xl-6 col-lg-8 col-md-10">
                    <div class="login-card p-5">
                        <!-- Login Header -->
                        <div class="login-header">
                            <h1 class="login-title">Pilih Akun yang Akan Login</h1>
                            <p class="login-subtitle">
                                <i class="ki-duotone ki-phone fs-4 me-2">
                                    <span class="path1"></span>
                                    <span class="path2"></span>
                                </i>
                                Nomor HP: <span class="phone-display">{{ $phone }}</span>
                            </p>
                        </div>
                        @foreach($users as $user)
                            <div class="user-card p-3">
                                <div class="row align-items-center">
                                    <div class="col-md-8">
                                        <h5 class="mb-2 user-name">
                                            <i class="ki-duotone ki-user-circle fs-3 me-2 text-primary">
                                                <span class="path1"></span>
                                                <span class="path2"></span>
                                            </i>
                                            {{ $user->full_name }}
                                        </h5>
                                        <p class="user-info mb-1">
                                            <i class="ki-duotone ki-tag fs-5 me-2">
                                                <span class="path1"></span>
                                                <span class="path2"></span>
                                            </i> 
                                            <strong>{{ $user->role->name }}</strong>
                                        </p>
                                        <p class="user-info mb-0">
                                            <i class="ki-duotone ki-graduation fs-5 me-2">
                                                <span class="path1"></span>
                                                <span class="path2"></span>
                                            </i> 
                                            {{ $user->jenjang->jenjang ?? 'N/A' }}
                                        </p>
                                    </div>
                                    <div class="col-md-4 text-end">
                                        <form method="POST" action="{{ route('select-user') }}" class="d-inline">
                                            @csrf
                                            <input type="hidden" name="user_id" value="{{ $user->id }}">
                                            <button type="submit" class="btn btn-login">
                                                <i class="ki-duotone ki-arrow-right fs-4 me-2">
                                                    <span class="path1"></span>
                                                    <span class="path2"></span>
                                                </i> 
                                                Login
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                        
                        <div class="text-center mt-4">
                            <a href="{{ route('login') }}" class="btn btn-back">
                                <i class="ki-duotone ki-arrow-left fs-4 me-2">
                                    <span class="path1"></span>
                                    <span class="path2"></span>
                                </i> 
                                Kembali ke Login
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!--begin::Global Javascript Bundle-->
    <script src="assets/plugins/global/plugins.bundle.js"></script>
    <script src="assets/js/scripts.bundle.js"></script>
    <!--end::Global Javascript Bundle-->
</body>
</html>
