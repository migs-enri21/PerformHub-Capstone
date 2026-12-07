<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Dashboard') - PerformHub</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    @include('partials.stylesheets')
    @stack('styles')
</head>
<body>
    @php
        $unreadNotificationCount = $stats['unread_notifications']
            ?? auth()->user()->notifications()->where('is_read', false)->count();
    @endphp
    <nav class="navbar navbar-expand-lg navbar-dark navbar-ph sticky-top">
        <div class="container-fluid px-4">
            <a class="navbar-brand fw-bold d-flex align-items-center" href="{{ route('home') }}">
                <img src="{{ asset('images/logo.png') }}" alt="PerformHub" height="32" width="32" class="me-2 rounded-circle" style="object-fit: cover;">PerformHub
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMain">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navMain">
                <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2">
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('notifications.index') }}">
                        <i class="fas fa-bell fs-4"></i>
                            @if($unreadNotificationCount)
                                <span class="badge bg-danger rounded-pill">{{ $unreadNotificationCount }}</span>
                            @endif
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container-fluid">
        <div class="row">
        <aside class="col-lg-2 d-none d-lg-flex flex-column sidebar-ph p-3">
                @yield('sidebar')
            </aside>
            @if(request()->routeIs('organizer.*'))
                <turbo-frame id="organizer-page-content" class="col-lg-10 p-4 d-block" data-turbo-action="advance">
            @elseif(request()->routeIs('admin.*'))
                <turbo-frame id="admin-page-content" class="col-lg-10 p-4 d-block" data-turbo-action="advance">
            @else
                <main class="col-lg-10 p-4">
            @endif
                @if(session('success'))
                    <div class="alert alert-success alert-dismissible fade show ph-autodismiss-alert" role="alert">
                        {{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif
                @if(session('warning'))
                    <div class="alert alert-warning alert-dismissible fade show ph-autodismiss-alert" role="alert">
                        {{ session('warning') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif
                @if(session('error'))
                    <div class="alert alert-danger alert-dismissible fade show ph-autodismiss-alert" role="alert">
                        {{ session('error') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif
                @if($errors->any())
                    <div class="alert alert-danger">
                        Please correct the highlighted field(s) below.
                    </div>
                @endif
                @yield('content')
            @if(request()->routeIs('organizer.*'))
                </turbo-frame>
            @elseif(request()->routeIs('admin.*'))
                @stack('scripts')
                </turbo-frame>
            @else
                </main>
            @endif
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@hotwired/turbo@8.0.20/dist/turbo.es2017-umd.js"></script>
    <script>
        if (typeof Turbo !== 'undefined') {
            Turbo.session.drive = false;
        }

        let organizerLoaderTimer;
        let organizerLoadingText = 'Loading page...';

        function showOrganizerPageLoader(frame) {
            if (frame.querySelector('.organizer-page-loader')) {
                return;
            }

            frame.classList.add('organizer-page-is-loading');
            frame.insertAdjacentHTML('beforeend', `
                <div class="organizer-page-loader" role="status">
                    <i class="fas fa-circle-notch fa-spin"></i>
                    <span>${organizerLoadingText}</span>
                </div>
            `);
        }

        function removeOrganizerPageLoader(frame) {
            clearTimeout(organizerLoaderTimer);
            frame.classList.remove('organizer-page-is-loading');

            const loader = frame.querySelector('.organizer-page-loader');

            if (loader) {
                loader.remove();
            }
        }

        document.addEventListener('click', function (event) {
            const link = event.target.closest('[data-organizer-navigation]');

            if (!link) {
                return;
            }

            organizerLoadingText = 'Loading '+link.textContent.trim()+'...';
        });

        document.addEventListener('turbo:before-fetch-request', function (event) {
            if (event.target.id !== 'organizer-page-content') {
                return;
            }

            clearTimeout(organizerLoaderTimer);
            organizerLoaderTimer = setTimeout(function () {
                showOrganizerPageLoader(event.target);
            }, 180);
        });

        document.addEventListener('turbo:frame-load', function (event) {
            if (event.target.id !== 'organizer-page-content') {
                return;
            }

            removeOrganizerPageLoader(event.target);

            document.querySelectorAll('[data-organizer-navigation]').forEach(function (link) {
                link.classList.remove('active');

                if (window.location.pathname.startsWith(link.dataset.organizerNavigation)) {
                    link.classList.add('active');
                }
            });
        });

        function prepareOrganizerForms(root) {
            root.querySelectorAll('form').forEach(function (form) {
                form.setAttribute('data-turbo', 'false');
            });
        }

        function notifyOrganizerPageReady(root) {
            setTimeout(function () {
                document.dispatchEvent(new CustomEvent('organizer:page-ready', {
                    detail: { root: root }
                }));
            }, 0);
        }

        document.addEventListener('DOMContentLoaded', function () {
            const organizerPage = document.getElementById('organizer-page-content');

            if (organizerPage) {
                prepareOrganizerForms(organizerPage);
                notifyOrganizerPageReady(organizerPage);
            }
        });

        document.addEventListener('turbo:frame-load', function (event) {
            if (event.target.id === 'organizer-page-content') {
                prepareOrganizerForms(event.target);
                notifyOrganizerPageReady(event.target);
            }
        });

        function updateAdminNavigation() {
            document.querySelectorAll('[data-admin-navigation]').forEach(function (link) {
                const paths = link.dataset.adminNavigation.split(',');
                link.classList.toggle('active', paths.some(function (path) {
                    return window.location.pathname.startsWith(path);
                }));
            });
        }

        if (document.getElementById('admin-page-content')) {
            updateAdminNavigation();
        }

        document.addEventListener('turbo:frame-load', function (event) {
            if (event.target.id === 'admin-page-content') {
                updateAdminNavigation();
                scheduleAlertDismissal(event.target);
            }
        });

        document.addEventListener('turbo:frame-missing', function (event) {
            if (event.target.id !== 'admin-page-content') {
                return;
            }

            event.preventDefault();
            window.location.assign(event.detail.response.url);
        });
    </script>
    <script src="{{ asset('js/portfolio-autoplay.js') }}"></script>
    <script src="{{ asset('js/ph-select.js') }}?v={{ filemtime(public_path('js/ph-select.js')) }}"></script>
    <script>
        function scheduleAlertDismissal(root) {
            root.querySelectorAll('.ph-autodismiss-alert').forEach(function (alertEl) {
                setTimeout(function () {
                    var alert = bootstrap.Alert.getOrCreateInstance(alertEl);
                    alert.close();
                }, 5000);
            });
        }

        scheduleAlertDismissal(document);
    </script>
    @unless(request()->routeIs('admin.*'))
        @stack('scripts')
    @endunless
</body>
</html>
