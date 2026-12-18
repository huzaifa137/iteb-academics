@php
    $sidebarUserId = Session('LoggedStudent') ?? Session('LoggedAdmin');
    $roleModules = \App\Helpers\PermissionHelper::accessibleSystemModules($sidebarUserId);
    $schoolReviewMode = Session('LoggedSchool')
        && \App\Services\SchoolPortalSettings::isReviewOnly();
    $sidebarHome = Session('LoggedSchool')
        ? ($schoolReviewMode ? route('school.submitted.students') : url('/school/dashboard'))
        : (\App\Helpers\PermissionHelper::landingPath($sidebarUserId) ?? route('users.login'));
@endphp

<div class="app-sidebar app-sidebar2">
    <div class="app-sidebar__logo">
        <a class="header-brand" href="{{ $sidebarHome }}">
            <img src="{{ URL::asset('assets/images/brand/uplogolight.png') }}" alt="Covido logo"
                style="width: 100%; height: auto; max-width: 170px;">
        </a>
    </div>
</div>

<aside class="app-sidebar app-sidebar3">
    <ul class="side-menu" style="margin-top:100px !important;">

        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

        @if (!Session('LoggedSchool'))
            @if (in_array('dashboard', $roleModules, true))
            <li class="slide">
                <a class="side-menu__item" href="{{ $sidebarHome }}">
                    <i class="fa fa-home fa-2x mr-3"></i>
                    {{ config('role_rights.modules.dashboard') }}
                </a>
            </li>
            @endif

            @if (in_array('schools', $roleModules, true))
            <li class="slide">
                <a class="side-menu__item" href="{{ route('school.allSchools') }}">
                    <i class="fa fa-school fa-2x mr-3"></i>
                    {{ config('role_rights.modules.schools') }}
                </a>
            </li>
            @endif

            @if (in_array('students', $roleModules, true))
            <li class="slide">
                <a class="side-menu__item" href="{{ route('students.individual.search') }}">
                    <i class="fa fa-user-graduate fa-2x mr-3"></i>
                    {{ config('role_rights.modules.students') }}
                </a>
            </li>
            @endif

            @if (in_array('timetable', $roleModules, true))
            <li class="slide">
                <a class="side-menu__item" href="{{ route('students.timetable') }}">
                    <i class="fas fa-calendar-alt fa-2x mr-3"></i>
                    {{ config('role_rights.modules.timetable') }}
                </a>
            </li>
            @endif

            @if (in_array('academic_years', $roleModules, true))
            <li class="slide">
                <a class="side-menu__item" href="{{ route('academic.years') }}">
                    <i class="fas fa-clock fa-2x mr-3"></i> {{ config('role_rights.modules.academic_years') }}
                </a>
            </li>
            @endif

            @if (Session('LoggedStudent') && in_array('users_roles', $roleModules, true))
                @php
                    $userManagementActive = request()->routeIs(
                        'all.users.roles',
                        'assign.users.permissions',
                        'add-users'
                    );
                @endphp
                <li class="slide has-sub {{ $userManagementActive ? 'active' : '' }}">
                    <a class="side-menu__item" href="#" id="userManagementToggle"
                        aria-expanded="{{ $userManagementActive ? 'true' : 'false' }}">
                        <i class="fas fa-users-gear fa-2x mr-3"></i>
                        {{ config('role_rights.modules.users_roles') }}
                        <i class="fas fa-chevron-down ml-auto"></i>
                    </a>
                    <ul class="sub-menu" style="{{ $userManagementActive ? 'display:block' : '' }}">
                        <li><a class="side-menu__item" href="{{ route('all.users.roles') }}">Create & Manage Roles</a></li>
                        <li><a class="side-menu__item" href="{{ route('assign.users.permissions') }}">Assign Role Rights</a></li>
                        <li><a class="side-menu__item" href="{{ route('add-users') }}">Create Users & Assign Roles</a></li>
                    </ul>
                </li>
            @endif

            <!-- <li class="slide">
                <a class="side-menu__item" href="{{ url('/enter-marks') }}">
                    <i class="fas fa-balance-scale-right fa-2x mr-3"></i>
                    Grading & Marks
                </a>
            </li> -->

            @if (in_array('marks_entry', $roleModules, true))
                <li class="slide">
                    <a class="side-menu__item" href="{{ route('marks.entry') }}">
                        <i class="fas fa-pen-to-square fa-2x mr-3"></i>
                        {{ config('role_rights.modules.marks_entry') }}
                    </a>
                </li>
            @endif

            @if (in_array('marking_center', $roleModules, true))
                <li class="slide">
                    <a class="side-menu__item" href="{{ route('marking.tracking') }}">
                        <i class="fas fa-gauge-high fa-2x mr-3"></i>
                        {{ config('role_rights.modules.marking_center') }}
                    </a>
                </li>
            @endif

            @if (in_array('school_passwords', $roleModules, true))
            <li class="slide">
                <a class="side-menu__item" href="{{ route('school.passwords.setup') }}">
                    <i class="fas fa-key fa-2x mr-3"></i>
                    {{ config('role_rights.modules.school_passwords') }}
                </a>
            </li>
            @endif

            @if (in_array('passlips_certificates', $roleModules, true))
            <li class="slide">
                <a class="side-menu__item" href="{{ route('passlip.generate') }}">
                    <i class="fas fa-scroll fa-2x mr-3"></i>
                    {{ config('role_rights.modules.passlips_certificates') }}
                </a>
            </li>
            @endif

            @if (in_array('recognition_certificates', $roleModules, true))
            <li class="slide">
                <a class="side-menu__item" href="{{ route('school.recognition.index') }}">
                    <i class="fas fa-certificate fa-2x mr-3"></i>
                    {{ config('role_rights.modules.recognition_certificates') }}
                </a>
            </li>
            @endif

            @if (in_array('student_approvals', $roleModules, true))
            <li class="slide">
                <a class="side-menu__item" href="{{ route('admin.student.approvals') }}">
                    <i class="fas fa-user-check fa-2x mr-3"></i>
                    {{ config('role_rights.modules.student_approvals') }}
                    @php
                        $pendingApprovalCount = \App\Models\StudentRegistration::where('status', 'Pending Admin Approval')->count();
                    @endphp
                    @if($pendingApprovalCount > 0)
                        <span class="badge badge-danger ml-2" style="border-radius:12px; font-size:11px; padding:3px 8px;">
                            {{ $pendingApprovalCount }}
                        </span>
                    @endif
                </a>
            </li>
            @endif
        @endif

        @if (!Session('LoggedStudent'))
            @if ($schoolReviewMode)
                <li class="slide">
                    <a class="side-menu__item" href="{{ route('school.submitted.students') }}">
                        <i class="fas fa-file-circle-check fa-2x mr-3"></i>
                        Review & Confirm Students
                    </a>
                </li>
            @else
                <li class="slide">
                    <a class="side-menu__item" href="{{ url('/school/dashboard') }}">
                        <i class="fa fa-home fa-2x mr-3"></i>
                        {{ config('role_rights.modules.dashboard') }}
                    </a>
                </li>

                <li class="slide">
                    <a class="side-menu__item" href="{{ route('school.register.student') }}">
                        <i class="fas fa-user-plus fa-2x mr-3"></i>
                        Register Student
                    </a>
                </li>

                <li class="slide">
                    <a class="side-menu__item" href="{{ route('school.submitted.students') }}">
                        <i class="fas fa-file-alt fa-2x mr-3"></i>
                        Submitted Students
                    </a>
                </li>

                <li class="slide">
                    <a class="side-menu__item" href="{{ route('school.album') }}">
                        <i class="fas fa-images fa-2x mr-3"></i>
                        School Album
                    </a>
                </li>

                <li class="slide">
                    <a class="side-menu__item" href="{{ route('school.recognition.view') }}">
                        <i class="fas fa-certificate fa-2x mr-3"></i>
                        Recognition Certificate
                    </a>
                </li>
            @endif
        @endif

        <li class="slide">
            <a class="side-menu__item" href="#" id="logoutMenu">
                <i class="fa fa-sign-out fa-2x mr-3"></i>
                Logout
            </a>
        </li>

    </ul>
</aside>

<style>
    .sub-menu {
        display: none;
        padding-left: 40px;
    }

    .slide.active>.sub-menu {
        display: block;
    }

    .has-sub>a {
        cursor: pointer;
    }
</style>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<script>
    $(document).ready(function () {
        // The saved "collapsed" preference belongs to the desktop layout only.
        // On phones/tablets the menu is a slide-in drawer and must start closed
        // on every page, otherwise a desktop preference (or a previous tap on the
        // menu button) makes the drawer cover the page as soon as it loads.
        const desktopQuery = window.matchMedia('(min-width: 992px)');

        function applySidebarState() {
            if (desktopQuery.matches) {
                if (localStorage.getItem('sidebar-state') === 'closed') {
                    $('body').addClass('sidenav-toggled');
                } else {
                    $('body').removeClass('sidenav-toggled');
                }
            } else {
                $('body').removeClass('sidenav-toggled');
            }
        }

        applySidebarState();

        if (desktopQuery.addEventListener) {
            desktopQuery.addEventListener('change', applySidebarState);
        } else if (desktopQuery.addListener) {
            desktopQuery.addListener(applySidebarState);
        }

        $(document).on('click', '[data-toggle="sidebar"]', function () {
            if (!desktopQuery.matches) {
                return; // only remember the collapsed state on desktop
            }
            setTimeout(function () {
                if ($('body').hasClass('sidenav-toggled')) {
                    localStorage.setItem('sidebar-state', 'closed');
                } else {
                    localStorage.setItem('sidebar-state', 'open');
                }
            }, 100);
        });

        $('#helpSupportToggle').on('click', function (e) {
            e.preventDefault();
            $(this).parent('.slide').toggleClass('active');
        });

        $('#userManagementToggle').on('click', function (e) {
            e.preventDefault();
            const $item = $(this).closest('.slide');
            const isOpen = $item.toggleClass('active').hasClass('active');
            $(this).attr('aria-expanded', isOpen ? 'true' : 'false');
        });
    });

    document.getElementById('logoutMenu').addEventListener('click', function (event) {
        event.preventDefault();

        Swal.fire({
            title: "Are you sure?",
            text: "Do you really want to Logout ?",
            icon: "warning",
            showCancelButton: true,
            confirmButtonText: "Yes, Logout",
            cancelButtonText: "Cancel",
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = '{{ route('student-logout') }}';
            }
        });
    });
</script>

<!--aside closed-->