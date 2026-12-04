<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge,chrome=1" />
    <title>SmartRoomZ System</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0, shrink-to-fit=no" />
    <link rel="stylesheet" href="{{ asset('assets/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Nunito:200,300,400,600,700,800,900">
    <link rel="stylesheet" href="{{ asset('assets/css/ready.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/sweetalert2/sweetalert2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/responsive-fixes.css') }}?v={{ filemtime(public_path('assets/css/responsive-fixes.css')) }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/smartroomz-logo.svg') }}">
    <script src="{{ asset('assets/sweetalert2/sweetalert2.all.min.js') }}"></script>
</head>
<body class="login-page">
    <div class="shl-login-shell">
        <div class="shl-login-card">
            <!-- Left Executive Brand Panel (Solid #1e293b) -->
            <div class="shl-login-aside">
                <div>
                    <div class="shl-login-brand">
                        <img src="{{ asset('images/smartroomz-logo.svg') }}" alt="SmartRoomZ System Logo" class="shl-login-logo">
                        <div>
                            <div class="shl-login-brand-name">SmartRoomZ</div>
                            <div class="shl-login-brand-sub">SYSTEM</div>
                        </div>
                    </div>

                    <h2 class="shl-login-aside-title">Hospitality Operations Portal</h2>
                    <p class="shl-login-aside-desc">
                        Unified front-desk, room allocation, guest billing, and executive financial reporting in one place.
                    </p>
                </div>

                <ul class="shl-login-features">
                    <li>
                        <span class="feat-icon"><i class="la la-bed"></i></span>
                        <span>Live Room Status &amp; Fast Check-In</span>
                    </li>
                    <li>
                        <span class="feat-icon"><i class="la la-credit-card"></i></span>
                        <span>Payments, Advances &amp; Daily Handovers</span>
                    </li>
                    <li>
                        <span class="feat-icon"><i class="la la-bar-chart-o"></i></span>
                        <span>Executive PDF &amp; Excel Reporting</span>
                    </li>
                </ul>
            </div>

            <!-- Right Clean Sign-In Panel -->
            <div class="shl-login-main">
                <div class="shl-login-mobile-brand d-flex d-md-none align-items-center mb-3">
                    <img src="{{ asset('images/smartroomz-logo.svg') }}" alt="SmartRoomZ System Logo" class="shl-login-logo-sm mr-2">
                    <div>
                        <div class="font-weight-bold text-danger" style="font-size: 0.95rem; letter-spacing: 0.04em; line-height: 1.1;">SmartRoomZ</div>
                        <div class="text-muted" style="font-size: 0.65rem; font-weight: 700; letter-spacing: 0.14em;">SYSTEM</div>
                    </div>
                </div>

                <div class="shl-login-head">
                    <span class="shl-login-badge">Staff Portal</span>
                    <h1>Welcome Back</h1>
                    <p>Sign in with your phone number and password to continue.</p>
                </div>

                <form role="form" action="{{ route('login.attempt') }}" method="POST" class="shl-login-form">
                    @csrf
                    <div class="form-group">
                        <label for="phonenumber">Phone Number</label>
                        <div class="shl-input-icon-wrap">
                            <span class="shl-input-icon"><i class="la la-phone"></i></span>
                            <input id="phonenumber" class="form-control" placeholder="e.g. 0712345678"
                                   name="phonenumber" type="text" value="{{ old('phonenumber') }}" autofocus required>
                        </div>
                    </div>

                    <div class="form-group">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label for="password" class="mb-0">Password</label>
                            <a href="#forgot" class="shl-forgot-link"
                               onclick="Swal.fire({text:'Please contact your system administrator or Owner to reset your password.', icon:'info'}); return false;">
                                Forgot Password?
                            </a>
                        </div>
                        <div class="shl-input-icon-wrap password-toggle-wrap">
                            <span class="shl-input-icon"><i class="la la-lock"></i></span>
                            <input id="password" class="form-control" placeholder="Enter your password"
                                   name="password" type="password" required>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-shl-primary btn-block shl-login-submit">
                        <span>Sign In</span>
                        <i class="la la-arrow-right ml-1"></i>
                    </button>
                </form>

                <div class="shl-login-foot">
                    SmartRoomZ System &copy; {{ date('Y') }} &bull; Dev. Tangwa
                </div>
            </div>
        </div>
    </div>

    <script src="{{ asset('assets/js/core/jquery.3.2.1.min.js') }}"></script>
    <script src="{{ asset('assets/js/core/popper.min.js') }}"></script>
    <script src="{{ asset('assets/js/core/bootstrap.min.js') }}"></script>
    <script src="{{ asset('assets/js/password-toggle.js') }}?v={{ filemtime(public_path('assets/js/password-toggle.js')) }}"></script>

    @if(session('toast'))
    <script>
        const Toast = Swal.mixin({
            toast: true,
            position: "top-right",
            showConfirmButton: false,
            timer: 2300,
            timerProgressBar: true,
            didOpen: (toast) => {
                toast.onmouseenter = Swal.stopTimer;
                toast.onmouseleave = Swal.resumeTimer;
            }
        });
        Toast.fire(@json(session('toast')));
    </script>
    @endif
</body>
</html>
