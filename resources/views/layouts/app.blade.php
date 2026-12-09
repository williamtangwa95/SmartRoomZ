<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge,chrome=1" />
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'SmartRoomZ System')</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0, shrink-to-fit=no" />
    <link rel="stylesheet" href="{{ asset('assets/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Nunito:200,200i,300,300i,400,400i,600,600i,700,700i,800,800i,900,900i">
    <link rel="stylesheet" href="{{ asset('assets/css/ready.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/demo.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/dataTables/dataTables.bootstrap.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/sweetalert2/sweetalert2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/responsive-fixes.css') }}?v={{ filemtime(public_path('assets/css/responsive-fixes.css')) }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/smartroomz-logo.svg') }}">
    <script src="{{ asset('assets/sweetalert2/sweetalert2.all.min.js') }}"></script>
    @stack('styles')
</head>
<body>
<div class="wrapper">
    <div class="main-header">
        <div class="logo-header shl-logo-header">
            <a href="{{ route($authStaff->isSuperAdmin() ? 'super-admin.dashboard' : 'dashboard') }}" class="logo shl-brand-link" title="SmartRoomZ System">
                <img src="{{ asset('images/smartroomz-logo.svg') }}" alt="SmartRoomZ System" class="shl-brand-mark">
                <span class="shl-brand-text">
                    <span class="shl-brand-main">SmartRoomZ</span>
                    <span class="shl-brand-sub">System</span>
                </span>
            </a>
            <button class="navbar-toggler sidenav-toggler ml-auto" type="button" data-toggle="collapse" data-target="collapse" aria-controls="sidebar" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <button class="topbar-toggler more" type="button" aria-label="Toggle topbar"><i class="la la-ellipsis-v"></i></button>
        </div>

        <nav class="navbar navbar-header navbar-expand-lg">
            <div class="container-fluid">
                <ul class="navbar-nav topbar-nav ml-md-auto align-items-center">
                    @if(! $authStaff->isSuperAdmin())
                    <li class="nav-item dropdown hidden-caret">
                        @php
                            $topNotifications = $sidebarCounts['notifications'] ?? [];
                            $topNotifBadge = (int) ($sidebarCounts['notificationBadgeCount'] ?? 0);
                        @endphp
                        <a class="nav-link dropdown-toggle shl-top-icon" href="#" id="notifDropdown" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" title="Notifications">
                            <i class="la la-bell"></i>
                            @if($topNotifBadge >= 1)
                                <span class="notification">{{ $topNotifBadge }}</span>
                            @endif
                        </a>
                        <ul class="dropdown-menu notif-box animated fadeIn" aria-labelledby="notifDropdown" style="min-width: 320px; max-width: 360px; padding: 0; border-radius: 12px; overflow: hidden; box-shadow: 0 14px 32px rgba(15, 23, 42, 0.16); border: 1px solid #e2e8f0;">
                            <li>
                                <div class="dropdown-title d-flex justify-content-between align-items-center px-3 py-2 border-bottom" style="background: #f8fafc; font-size: 0.85rem;">
                                    <strong class="text-dark">Notifications</strong>
                                    <span class="badge badge-pill badge-danger">{{ count($topNotifications) }}</span>
                                </div>
                            </li>
                            <li>
                                <div class="notif-center" style="max-height: 320px; overflow-y: auto;">
                                    @forelse($topNotifications as $notif)
                                        <a href="{{ $notif['url'] }}" class="d-flex align-items-start px-3 py-2 border-bottom text-decoration-none" style="gap: 0.7rem; transition: background 0.15s;">
                                            <div class="d-flex align-items-center justify-content-center flex-shrink-0" style="width: 34px; height: 34px; border-radius: 8px; background: {{ $notif['bg'] }}; color: {{ $notif['color'] }}; margin-top: 2px;">
                                                <i class="la {{ $notif['icon'] }}" style="font-size: 1.05rem;"></i>
                                            </div>
                                            <div style="min-width: 0; flex: 1;">
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <span class="font-weight-bold text-dark" style="font-size: 0.84rem;">{{ $notif['title'] }}</span>
                                                    <span class="badge badge-light border text-dark" style="font-size: 0.72rem;">{{ $notif['count'] }}</span>
                                                </div>
                                                <div class="text-muted mt-1" style="font-size: 0.76rem; line-height: 1.35; white-space: normal;">
                                                    {{ $notif['description'] }}
                                                </div>
                                            </div>
                                        </a>
                                    @empty
                                        <div class="px-3 py-4 text-center text-muted small">
                                            <i class="la la-check-circle text-success" style="font-size: 1.5rem;"></i>
                                            <div class="mt-1">All caught up — no pending notifications.</div>
                                        </div>
                                    @endforelse
                                </div>
                            </li>
                        </ul>
                    </li>
                    @endif
                    <li class="nav-item dropdown">
                        <a class="dropdown-toggle profile-pic shl-profile-trigger" data-toggle="dropdown" href="#" aria-expanded="false">
                            <img src="{{ $authStaff->avatar_url }}" alt="{{ $authStaff->full_name }}" width="36" class="img-circle">
                            <span class="shl-profile-meta">
                                <span class="shl-profile-name">{{ $authStaff->firstname }}</span>
                                <small class="shl-profile-role">{{ $authStaff->position ?: ($authStaff->role?->rolename ?? 'Staff') }}</small>
                            </span>
                        </a>
                        <ul class="dropdown-menu dropdown-user">
                            <li>
                                <div class="user-box">
                                    <div class="u-img"><img src="{{ $authStaff->avatar_url }}" alt="{{ $authStaff->full_name }}"></div>
                                    <div class="u-text">
                                        <p class="font-weight-bold text-dark mb-0">{{ $authStaff->full_name }}</p>
                                        <p class="text-muted small mb-2" style="color:#c81e2b !important;">{{ $authStaff->position }}</p>
                                        <a href="#profile" class="btn btn-rounded btn-shl-primary btn-xs" data-toggle="modal" data-backdrop="static" data-target="#profileModal">View Profile</a>
                                    </div>
                                </div>
                            </li>
                            <div class="dropdown-divider"></div>
                            <a class="dropdown-item" href="#" data-toggle="modal" data-backdrop="static" data-target="#passwordModal">
                                <i class="la la-key"></i> Change Password
                            </a>
                            <div class="dropdown-divider"></div>
                            <a class="dropdown-item text-danger" href="{{ route('logout') }}"
                               onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                                <i class="la la-power-off"></i> Logout
                            </a>
                            <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
                                @csrf
                            </form>
                        </ul>
                    </li>
                </ul>
            </div>
        </nav>
    </div>

    <div class="sidebar shl-sidebar">
        <div class="scrollbar-outer sidebar-wrapper shl-sidebar-wrapper">
            <ul class="nav shl-nav">
                @if($authStaff->isSuperAdmin())
                    <li class="shl-nav-section">Platform</li>
                    <li class="nav-item {{ request()->routeIs('super-admin.dashboard') ? 'active' : '' }}">
                        <a href="{{ route('super-admin.dashboard') }}">
                            <i class="la la-shield"></i>
                            <p>Super Admin</p>
                        </a>
                    </li>
                    <li class="nav-item {{ request()->routeIs('super-admin.properties.create') ? 'active' : '' }}">
                        <a href="{{ route('super-admin.properties.create') }}">
                            <i class="la la-plus-circle"></i>
                            <p>Register Property</p>
                        </a>
                    </li>
                @else
                <li class="shl-nav-section">Overview</li>
                <li class="nav-item {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                    <a href="{{ route('dashboard') }}">
                        <i class="la la-dashboard"></i>
                        <p>Dashboard</p>
                    </a>
                </li>
                <li class="nav-item {{ request()->routeIs('lodge.status') ? 'active' : '' }}">
                    <a href="{{ route('lodge.status') }}">
                        <i class="la la-bar-chart-o"></i>
                        <p>Vacancies</p>
                    </a>
                </li>

                <li class="shl-nav-section">Front Desk</li>
                <li class="nav-item {{ request()->routeIs('guests.*') ? 'active' : '' }}">
                    <a href="{{ route('guests.create') }}">
                        <i class="la la-user-plus"></i>
                        <p>Register Guest</p>
                    </a>
                </li>
                <li class="nav-item {{ request()->routeIs('bookings.*') ? 'active' : '' }}">
                    <a href="{{ route('bookings.index') }}">
                        <i class="la la-calendar-check-o"></i>
                        <p>Bookings</p>
                        @php $pendingCnt = (int) ($sidebarCounts['countBookingGuest'] ?? 0); @endphp
                        @if($pendingCnt > 0)
                            <span class="shl-nav-badge badge-amber">{{ $pendingCnt }}</span>
                        @endif
                    </a>
                </li>
                <li class="nav-item {{ request()->routeIs('inhouse.index', 'inhouse.show') ? 'active' : '' }}">
                    <a href="{{ route('inhouse.index') }}">
                        <i class="la la-users"></i>
                        <p>In-House</p>
                        @php $inhouseCnt = (int) ($sidebarCounts['countInhouse'] ?? 0); @endphp
                        @if($inhouseCnt > 0)
                            <span class="shl-nav-badge badge-emerald">{{ $inhouseCnt }}</span>
                        @endif
                    </a>
                </li>
                <li class="nav-item {{ request()->routeIs('inhouse.coming') ? 'active' : '' }}">
                    <a href="{{ route('inhouse.coming') }}">
                        <i class="la la-calendar"></i>
                        <p>Coming In-House</p>
                        @php $comingCnt = (int) ($sidebarCounts['countComingInhouse'] ?? 0); @endphp
                        @if($comingCnt > 0)
                            <span class="shl-nav-badge badge-amber">{{ $comingCnt }}</span>
                        @endif
                    </a>
                </li>

                <li class="shl-nav-section">Finance</li>
                <li class="nav-item {{ request()->routeIs('payments.confirm', 'payments.full.*', 'payments.advance.*') ? 'active' : '' }}">
                    <a href="{{ route('payments.confirm') }}">
                        <i class="la la-credit-card"></i>
                        <p>Confirm Pay</p>
                        @php $waitingCnt = (int) ($sidebarCounts['countWaitingPayments'] ?? 0); @endphp
                        @if($waitingCnt > 0)
                            <span class="shl-nav-badge badge-amber">{{ $waitingCnt }}</span>
                        @endif
                    </a>
                </li>
                <li class="nav-item {{ request()->routeIs('payments.index', 'payments.details') ? 'active' : '' }}">
                    <a href="{{ route('payments.index') }}">
                        <i class="la la-money"></i>
                        <p>Payments</p>
                    </a>
                </li>
                <li class="nav-item {{ request()->routeIs('handovers.*') ? 'active' : '' }}">
                    <a href="{{ route('handovers.index') }}">
                        <i class="la la-exchange"></i>
                        <p>Daily Handover</p>
                    </a>
                </li>
                <li class="nav-item {{ request()->routeIs('expenses.*') ? 'active' : '' }}">
                    <a href="{{ route('expenses.index') }}">
                        <i class="la la-calculator"></i>
                        <p>Expenses</p>
                    </a>
                </li>
                @if($authStaff->canAccessReports())
                <li class="nav-item {{ request()->routeIs('reports.index') ? 'active' : '' }}">
                    <a href="{{ route('reports.index') }}">
                        <i class="la la-file-text"></i>
                        <p>Reports</p>
                    </a>
                </li>
                @endif

                @if($authStaff->canAccessManagement())
                <li class="shl-nav-section">Management</li>
                <li class="nav-item {{ request()->routeIs('lodge.show', 'lodge.edit') ? 'active' : '' }}">
                    <a href="{{ route('lodge.show') }}">
                        <i class="la la-institution"></i>
                        <p>Lodge Profile</p>
                    </a>
                </li>
                <li class="nav-item {{ request()->routeIs('categories.*') ? 'active' : '' }}">
                    <a href="{{ route('categories.index') }}">
                        <i class="la la-tasks"></i>
                        <p>Categories</p>
                    </a>
                </li>
                <li class="nav-item {{ request()->routeIs('rooms.*') ? 'active' : '' }}">
                    <a href="{{ route('rooms.index') }}">
                        <i class="la la-bed"></i>
                        <p>Rooms</p>
                    </a>
                </li>
                <li class="nav-item {{ request()->routeIs('staff.*') ? 'active' : '' }}">
                    <a href="{{ route('staff.index') }}">
                        <i class="la la-user"></i>
                        <p>Staff</p>
                    </a>
                </li>
                @endif
                @endif
            </ul>

            <div class="shl-sidebar-footer">
                <a href="#profile" class="shl-sidebar-user" data-toggle="modal" data-backdrop="static" data-target="#profileModal" title="View Profile">
                    <img src="{{ $authStaff->avatar_url }}" alt="{{ $authStaff->full_name }}" class="shl-sidebar-avatar">
                    <div class="shl-sidebar-user-info">
                        <div class="shl-sidebar-user-name">{{ $authStaff->full_name }}</div>
                        <div class="shl-sidebar-user-role">{{ $authStaff->role?->rolename ?? $authStaff->position }}</div>
                    </div>
                </a>
                <button type="button" class="shl-sidebar-logout" title="Logout"
                        onclick="document.getElementById('logout-form').submit();">
                    <i class="la la-power-off"></i>
                </button>
            </div>
        </div>
    </div>
    <div class="shl-sidebar-backdrop" id="sidebarBackdrop"></div>

    <div class="main-panel">
        <div class="content">
            <div class="container-fluid">
                @if ($errors->any())
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <strong>Please check the form:</strong>
                        <ul class="mb-0 mt-1">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                @endif

                @yield('content')
            </div>
        </div>

        <footer class="footer">
            <div class="container-fluid">
                <div class="copyright ml-auto text-center text-md-right w-100">
                    <i class="la la-television text-primary"></i>
                    Developed by <a href="#skylink" style="text-decoration: none;">Dev. Tangwa</a> &copy; {{ date('Y') }}
                </div>
            </div>
        </footer>
    </div>
</div>

<!-- Change Password Modal -->
<div class="modal fade shl-modal" id="passwordModal" role="dialog" aria-labelledby="passwordModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <div class="shl-modal-head-info">
                    <div class="shl-modal-icon"><i class="la la-key"></i></div>
                    <div>
                        <h5 class="modal-title" id="passwordModalLabel">Change Password</h5>
                        <p class="shl-modal-sub">Keep your SmartRoomZ System account secure</p>
                    </div>
                </div>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form method="POST" action="{{ route('profile.password') }}" name="changepassword" onsubmit="return checkpass();">
                @csrf
                <div class="modal-body">
                    <div class="form-group">
                        <label for="currentpassword"><i class="la la-lock"></i> Current Password</label>
                        <div class="password-toggle-wrap">
                            <input id="currentpassword" class="form-control" type="password" name="currentpassword" required placeholder="Enter current password">
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="newpassword"><i class="la la-shield"></i> New Password</label>
                        <div class="password-toggle-wrap">
                            <input id="newpassword" class="form-control" type="password" name="newpassword" required minlength="4" placeholder="Enter new password (min 4 characters)">
                        </div>
                    </div>
                    <div class="form-group mb-1">
                        <label for="confirmpassword"><i class="la la-check-circle"></i> Confirm New Password</label>
                        <div class="password-toggle-wrap">
                            <input id="confirmpassword" class="form-control" type="password" name="confirmpassword" required minlength="4" placeholder="Re-enter new password">
                        </div>
                        <small id="passwordMatchHint" class="form-text text-muted mt-1"></small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-shl-secondary" data-dismiss="modal">Cancel</button>
                    <button type="reset" class="btn btn-shl-secondary" onclick="document.getElementById('passwordMatchHint').textContent='';">Clear</button>
                    <button type="submit" class="btn btn-shl-primary">
                        <i class="la la-check"></i> Update Password
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- User Profile Modal -->
<div class="modal fade shl-modal" id="profileModal" role="dialog" aria-labelledby="profileModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <div class="shl-modal-head-info">
                    <div class="shl-modal-icon"><i class="la la-user"></i></div>
                    <div>
                        <h5 class="modal-title" id="profileModalLabel">User Profile</h5>
                        <p class="shl-modal-sub">Manage your personal contact information &amp; avatar</p>
                    </div>
                </div>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data">
                @csrf
                <div class="modal-body">
                    <div class="profile-banner-strip">
                        <div class="profile-banner-left">
                            <img id="profileAvatarPreview" src="{{ $authStaff->avatar_url }}" alt="{{ $authStaff->full_name }}" class="profile-avatar-preview">
                            <div>
                                <div class="font-weight-bold text-dark" style="font-size: 1.02rem;">{{ $authStaff->full_name }}</div>
                                <div class="small text-muted mb-1">
                                    {{ $authStaff->position }}
                                    @if($authStaff->role)
                                        &bull; {{ $authStaff->role->rolename }}
                                    @endif
                                </div>
                                <span class="status-pill {{ $authStaff->status === 'Active' ? 'confirm' : 'cancel' }}">
                                    {{ $authStaff->status }}
                                </span>
                            </div>
                        </div>
                        <div>
                            <label for="profilePhotoInput" class="photo-upload-label">
                                <i class="la la-camera"></i> Change Photo
                            </label>
                            <input id="profilePhotoInput" type="file" name="file" accept="image/*" class="d-none">
                            <div id="profilePhotoName" class="small text-muted mt-1 text-md-right"></div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-12 col-sm-6 form-group">
                            <label>First Name</label>
                            <input type="text" class="form-control" value="{{ $authStaff->firstname }}" disabled>
                        </div>
                        <div class="col-12 col-sm-6 form-group">
                            <label>Last Name</label>
                            <input type="text" class="form-control" value="{{ $authStaff->lastname }}" disabled>
                        </div>
                        <div class="col-12 col-sm-6 form-group">
                            <label for="profileDob">Date of Birth</label>
                            <input id="profileDob" type="date" name="dob" class="form-control" required max="{{ now('Africa/Nairobi')->toDateString() }}" value="{{ $authStaff->dateofbirth }}">
                        </div>
                        <div class="col-12 col-sm-6 form-group">
                            <label for="profilePhone">Phone Number</label>
                            <input id="profilePhone" type="text" name="phonenumber" class="form-control" required value="{{ $authStaff->phonenumber }}">
                        </div>
                        <div class="col-12 col-sm-6 form-group mb-sm-0">
                            <label for="profileEmail">Email Address</label>
                            <input id="profileEmail" type="email" name="email" class="form-control" required value="{{ $authStaff->email }}">
                        </div>
                        <div class="col-12 col-sm-6 form-group mb-0">
                            <label>Position &amp; Status</label>
                            <input type="text" class="form-control" value="{{ $authStaff->position }} ({{ $authStaff->status }})" disabled>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-shl-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-shl-primary">
                        <i class="la la-save"></i> Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="{{ asset('assets/js/core/jquery.3.2.1.min.js') }}"></script>
<script src="{{ asset('assets/js/plugin/jquery-ui-1.12.1.custom/jquery-ui.min.js') }}"></script>
<script src="{{ asset('assets/js/core/popper.min.js') }}"></script>
<script src="{{ asset('assets/js/core/bootstrap.min.js') }}"></script>
<script src="{{ asset('assets/js/plugin/chartist/chartist.min.js') }}"></script>
<script src="{{ asset('assets/js/plugin/chartist/plugin/chartist-plugin-tooltip.min.js') }}"></script>
<script src="{{ asset('assets/js/plugin/bootstrap-toggle/bootstrap-toggle.min.js') }}"></script>
<script src="{{ asset('assets/js/plugin/chart-circle/circles.min.js') }}"></script>
<script src="{{ asset('assets/js/plugin/jquery-scrollbar/jquery.scrollbar.min.js') }}"></script>
<script src="{{ asset('assets/js/ready.min.js') }}"></script>
<script src="{{ asset('assets/dataTables/jquery.dataTables.js') }}"></script>
<script src="{{ asset('assets/dataTables/dataTables.bootstrap.js') }}"></script>
<script src="{{ asset('assets/js/password-toggle.js') }}?v={{ filemtime(public_path('assets/js/password-toggle.js')) }}"></script>
<script src="{{ asset('assets/js/searchable-select.js') }}?v={{ filemtime(public_path('assets/js/searchable-select.js')) }}"></script>

<script>
    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        }
    });

    function checkpass() {
        if (document.changepassword.newpassword.value !== document.changepassword.confirmpassword.value) {
            Swal.fire({
                text: "New Password and Confirm Password field does not match, Please check it and try again. Thank you",
                icon: "info"
            });
            document.changepassword.confirmpassword.focus();
            return false;
        }
        return true;
    }

    $(document).ready(function () {
        if ($('#dataTables-example').length) {
            $('#dataTables-example').dataTable();
        }

        // Close mobile sidebar when clicking dimmed backdrop
        $('#sidebarBackdrop').on('click', function () {
            $('html').removeClass('nav_open');
            $('.sidenav-toggler').removeClass('toggled');
        });

        // Live avatar preview in User Profile modal
        $('#profilePhotoInput').on('change', function () {
            var file = this.files && this.files[0];
            if (!file) return;
            $('#profilePhotoName').text(file.name);
            var reader = new FileReader();
            reader.onload = function (e) {
                $('#profileAvatarPreview').attr('src', e.target.result);
            };
            reader.readAsDataURL(file);
        });

        // Live password match hint in Change Password modal
        function updatePasswordMatchHint() {
            var np = $('#newpassword').val();
            var cp = $('#confirmpassword').val();
            var hint = $('#passwordMatchHint');
            if (!cp) {
                hint.text('').removeClass('text-success text-danger').addClass('text-muted');
                return;
            }
            if (np === cp) {
                hint.html('<i class="la la-check-circle"></i> Passwords match')
                    .removeClass('text-muted text-danger').addClass('text-success');
            } else {
                hint.html('<i class="la la-times-circle"></i> Passwords do not match')
                    .removeClass('text-muted text-success').addClass('text-danger');
            }
        }
        $('#newpassword, #confirmpassword').on('input', updatePasswordMatchHint);

        // Auto-format thousands commas on .shl-money-input fields
        function formatWithCommas(raw) {
            var cleaned = String(raw || '').replace(/,/g, '').replace(/[^0-9.]/g, '');
            if (!cleaned) return '';
            var parts = cleaned.split('.');
            var intPart = parts[0].replace(/^0+(?=\d)/, '');
            var formattedInt = intPart.replace(/\B(?=(\d{3})+(?!\d))/g, ',');
            return parts.length > 1 ? formattedInt + '.' + parts[1].slice(0, 2) : formattedInt;
        }

        $('.shl-money-input').each(function () {
            var v = $(this).val();
            if (v !== '' && v !== null) {
                $(this).val(formatWithCommas(v));
            }
        });

        $(document).on('input', '.shl-money-input', function () {
            var el = this;
            var oldVal = el.value;
            var selStart = el.selectionStart || 0;
            var digitsBefore = oldVal.slice(0, selStart).replace(/[^0-9.]/g, '').length;

            var formatted = formatWithCommas(oldVal);
            if (formatted === oldVal) return;
            el.value = formatted;

            var pos = 0, seen = 0;
            while (pos < formatted.length && seen < digitsBefore) {
                if (/[0-9.]/.test(formatted.charAt(pos))) seen++;
                pos++;
            }
            if (typeof el.setSelectionRange === 'function') {
                el.setSelectionRange(pos, pos);
            }
        });

        $(document).on('submit', 'form', function () {
            $(this).find('.shl-money-input').each(function () {
                $(this).val(String($(this).val() || '').replace(/,/g, ''));
            });
        });
    });
</script>

@if(session('swal'))
<script>
    Swal.fire(@json(session('swal')));
</script>
@endif

@if(session('toast'))
<script>
    const Toast = Swal.mixin({
        toast: true,
        position: "top-right",
        showConfirmButton: false,
        timer: 2100,
        timerProgressBar: true,
        didOpen: (toast) => {
            toast.onmouseenter = Swal.stopTimer;
            toast.onmouseleave = Swal.resumeTimer;
        }
    });
    Toast.fire(@json(session('toast')));
</script>
@endif

@stack('scripts')
</body>
</html>
