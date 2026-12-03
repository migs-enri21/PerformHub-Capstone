<a href="{{ route('organizer.profile.show') }}" class="sidebar-profile-block d-block text-center text-decoration-none mb-4" data-turbo-frame="organizer-page-content" data-turbo-action="advance" data-organizer-navigation="/organizer/profile">
    <img
        src="{{ auth()->user()->avatarUrl(96) }}"
        alt="{{ auth()->user()->name }}"
        class="sidebar-profile-avatar rounded-circle mb-2"
        width="72"
        height="72">
        
    <div class="sidebar-profile-name"> Hello, <br>{{ auth()->user()->name }}!</div>
    <div class="sidebar-profile-role text-muted small">
        Organizer
        @if(auth()->user()->is_verified)
            <i class="fas fa-circle-check text-success ms-1" title="Verified"></i>
        @endif
    </div>
</a>

<nav class="nav flex-column">
    <a class="nav-link @if(request()->routeIs('organizer.dashboard')) active @endif" href="{{ route('organizer.dashboard') }}" data-turbo-frame="organizer-page-content" data-turbo-action="advance" data-organizer-navigation="/organizer/dashboard"><i class="fas fa-home me-2"></i> Dashboard</a>
    <a class="nav-link @if(request()->routeIs('organizer.events.*')) active @endif" href="{{ route('organizer.events.index') }}" data-turbo-frame="organizer-page-content" data-turbo-action="advance" data-organizer-navigation="/organizer/events"><i class="fas fa-plus me-2"></i> Events</a>
    <a class="nav-link @if(request()->routeIs('organizer.calendar.*')) active @endif" href="{{ route('organizer.calendar.index') }}" data-turbo-frame="organizer-page-content" data-turbo-action="advance" data-organizer-navigation="/organizer/calendar"><i class="fas fa-calendar-alt me-2"></i> Calendar</a>
    <a class="nav-link @if(request()->routeIs('organizer.performers.*')) active @endif" href="{{ route('organizer.performers.index') }}" data-turbo-frame="organizer-page-content" data-turbo-action="advance" data-organizer-navigation="/organizer/performers"><i class="fas fa-search me-2"></i> Find Performers</a>
</nav>

<form action="{{ route('logout') }}" method="POST" class="mt-auto">
    @csrf
    <button type="submit" class="nav-link sidebar-logout-btn w-100 text-start border-0 bg-transparent">
        <i class="fas fa-sign-out-alt me-2"></i> Logout
    </button>
</form>
