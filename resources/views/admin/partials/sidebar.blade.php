<div class="sidebar-profile-block text-center mb-4">
    <img
        src="{{ auth()->user()->avatarUrl(96) }}"
        alt="{{ auth()->user()->name }}"
        class="sidebar-profile-avatar rounded-circle mb-2"
        width="72"
        height="72"
    >
    <div class="sidebar-profile-name">{{ auth()->user()->name }}</div>
    <div class="sidebar-profile-role text-muted small">Admin</div>
</div>

<nav class="nav flex-column">
    <a class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}" data-turbo-frame="admin-page-content" data-admin-navigation="/admin/dashboard"><i class="fas fa-home me-2"></i> Dashboard</a>
    <a class="nav-link {{ request()->routeIs('admin.activity.*') ? 'active' : '' }}" href="{{ route('admin.activity.index') }}" data-turbo-frame="admin-page-content" data-admin-navigation="/admin/activity"><i class="fas fa-clock me-2"></i> Activity Logs</a>
    <a class="nav-link {{ request()->routeIs('admin.concerns.*') ? 'active' : '' }}" href="{{ route('admin.concerns.index') }}" data-turbo-frame="admin-page-content" data-admin-navigation="/admin/concerns"><i class="fas fa-flag me-2"></i> Reports &amp; Disputes</a>
    <a class="nav-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}" href="{{ route('admin.users.index') }}" data-turbo-frame="admin-page-content" data-admin-navigation="/admin/users"><i class="fas fa-users me-2"></i> Users</a>
    <a class="nav-link {{ request()->routeIs('admin.categories.*', 'admin.event-types.*') ? 'active' : '' }}" href="{{ route('admin.categories.index') }}" data-turbo-frame="admin-page-content" data-admin-navigation="/admin/categories,/admin/event-types"><i class="fas fa-tags me-2"></i> Categories &amp; Event</a>
    <a class="nav-link {{ request()->routeIs('admin.genres.*', 'admin.specialties.*') ? 'active' : '' }}" href="{{ route('admin.genres.index') }}" data-turbo-frame="admin-page-content" data-admin-navigation="/admin/genres,/admin/specialties"><i class="fas fa-music me-2"></i> Genres & Specialties</a>
    <a class="nav-link {{ request()->routeIs('admin.monitoring.bookings') ? 'active' : '' }}" href="{{ route('admin.monitoring.bookings') }}" data-turbo-frame="admin-page-content" data-admin-navigation="/admin/monitoring/bookings"><i class="fas fa-ticket me-2"></i> Bookings</a>
    <a class="nav-link {{ request()->routeIs('admin.feature-requests.*') ? 'active' : '' }}" href="{{ route('admin.feature-requests.index') }}" data-turbo-frame="admin-page-content" data-admin-navigation="/admin/feature-requests"><i class="fas fa-lightbulb me-2"></i> Feature Requests</a>
{{--<a class="nav-link {{ request()->routeIs('admin.users.all') ? 'active' : '' }}" href="{{ route('admin.users.all') }}"><i class="fas fa-user-friends me-2"></i> All Users</a>--}}
</nav>

<form action="{{ route('logout') }}" method="POST" class="mt-auto">
    @csrf
    <button type="submit" class="nav-link sidebar-logout-btn w-100 text-start border-0 bg-transparent">
        <i class="fas fa-sign-out-alt me-2"></i> Logout
    </button>
</form>
