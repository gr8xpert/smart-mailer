@extends('layouts.app')

@section('content')
<!-- Admin Sidebar -->
<aside class="sidebar" style="background: #0F172A;">
    <div class="brand">
        <h5><i class="bi bi-shield-check text-danger me-2"></i>SmartMailer Admin</h5>
        <small class="text-white-50">Super Admin Panel</small>
    </div>

    <nav class="mt-2 pb-4">
        <p class="nav-section">Overview</p>
        <a href="{{ route('admin.dashboard') }}" class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
            <i class="bi bi-speedometer2"></i> Dashboard
        </a>

        <p class="nav-section">Management</p>
        <a href="{{ route('admin.clients.index') }}" class="nav-link {{ request()->routeIs('admin.clients.*') ? 'active' : '' }}">
            <i class="bi bi-buildings"></i> Clients
        </a>
        <a href="{{ route('admin.plans.index') }}" class="nav-link {{ request()->routeIs('admin.plans.*') ? 'active' : '' }}">
            <i class="bi bi-tags"></i> Plans
        </a>
        <a href="{{ route('admin.suppressions.index') }}" class="nav-link {{ request()->routeIs('admin.suppressions.*') ? 'active' : '' }}">
            <i class="bi bi-slash-circle"></i> Suppressions
        </a>
    </nav>
</aside>

<!-- Main Content -->
<div class="main-content">
    <header class="topbar d-flex align-items-center justify-content-between">
        <h6 class="mb-0 fw-semibold">@yield('page-title', 'Admin')</h6>
        <div class="dropdown">
            <button class="btn btn-sm btn-light dropdown-toggle" data-bs-toggle="dropdown">
                <i class="bi bi-person-circle me-1"></i> {{ auth()->user()->name }}
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="dropdown-item text-danger">Logout</button>
                    </form>
                </li>
            </ul>
        </div>
    </header>

    <main class="p-4">
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show">
                <i class="bi bi-check-circle me-2"></i>{{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="bi bi-exclamation-circle me-2"></i>{{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @yield('page-content')
    </main>
</div>
@endsection
