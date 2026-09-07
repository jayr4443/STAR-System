<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'STAR') — Co Ban Kiat Hardware</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    {{-- Performance: DNS prefetch + preconnect --}}
    <link rel="dns-prefetch" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.googleapis.com" crossorigin>
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preload" as="style"
          href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
          onload="this.onload=null;this.rel='stylesheet'">
    <noscript>
        <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    </noscript>
    @livewireStyles
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    {{-- Per-page CSS (e.g. resources/css/pages/*.css), pushed by individual
         Livewire full-page views. Only rendered on the initial full page
         load — Livewire's AJAX-only re-renders don't re-emit <head>, so
         this never gets resent on interactions. --}}
    @stack('styles')
</head>
<body>

<div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>

<aside class="sidebar" id="sidebar">
    <div class="sidebar-brand">
        <div class="sidebar-brand-icon">
            <svg width="20" height="20" fill="none" stroke="#fff" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
        </div>
        <div class="sidebar-brand-text">
            <div class="sidebar-brand-name">STAR</div>
            <div class="sidebar-brand-sub">Co Ban Kiat Hardware</div>
        </div>
    </div>

    <nav class="sidebar-nav">
        <div class="nav-group-label">Main</div>
        <a  wire:navigate href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l9-9 9 9M5 10v10h5v-6h4v6h5V10"/></svg>
            Dashboard
        </a>

        @can('create-bookings')
        <div class="nav-group-label">SALES</div>
        <a  wire:navigate href="{{ route('bookings.upload') }}" class="nav-link {{ request()->routeIs('bookings.upload') ? 'active' : '' }}">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
            Upload Bookings
        </a>
        <a  wire:navigate href="{{ route('bookings.sales-document') }}" class="nav-link {{ request()->routeIs('bookings.sales-document') ? 'active' : '' }}">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            Create Sales Document
        </a>

        <a  wire:navigate href="{{ route('bookings.index') }}" class="nav-link {{ request()->routeIs('bookings.index') ? 'active' : '' }}">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
            All Bookings
        </a>
        @endcan

        <!-- @if(auth()->user()?->isWarehouse())
        <div class="nav-group-label">Warehouse</div>
        @endif -->

        @can('create-picklists')
        <div class="nav-group-label">FULFILLMENT</div>
        <a  wire:navigate href="{{ route('picklists.create') }}" class="nav-link {{ request()->routeIs('picklists.create') ? 'active' : '' }}">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 13h6m-3-3v6m5 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            Create Picklist
        </a>
        <a  wire:navigate href="{{ route('picklists.index') }}" class="nav-link {{ request()->routeIs('picklists.index') ? 'active' : '' }}">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"/></svg>
            All Picklists
        </a>
        @endcan

        @if(auth()->user()->can('manage-replacements') || auth()->user()->can('manage-zret'))
        <div class="nav-group-label">AFTER SALES</div>
        @endif
        @can('manage-replacements')
        <a wire:navigate href="{{ route('replacements.index') }}" class="nav-link {{ request()->routeIs('replacements.*') ? 'active' : '' }}">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h10M7 7l3-3M7 7l3 3m7 10H7m10 0l-3-3m3 3l-3 3M5 3h14a2 2 0 012 2v14a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2z"/></svg>
            Replacements
        </a>
        @endcan
        @can('manage-zret')
        <a wire:navigate href="{{ route('zret.index') }}" class="nav-link {{ request()->routeIs('zret.*') ? 'active' : '' }}">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7h11m0 0l-3-3m3 3l-3 3M20 17H9m0 0l3-3m-3 3l3 3M5 3h5a2 2 0 012 2v14a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2z"/></svg>
            Customer Returns
        </a>
        <a wire:navigate href="{{ route('credit-memos.index') }}" class="nav-link {{ request()->routeIs('credit-memos.*') ? 'active' : '' }}">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m-6 4h6m-6 4h3m5-12v4m2-2h-4M5 3h10a2 2 0 012 2v14a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2z"/></svg>
            Credit Memos
        </a>
        @endcan

        @if(auth()->user()->isCmcu())
        <div class="nav-group-label">FINANCE</div>
        <a  wire:navigate href="{{ route('aging.index') }}" class="nav-link {{ request()->routeIs('aging.*') ? 'active' : '' }}">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M9 7h6m-6 4h6m-6 4h4M5 3h14a2 2 0 012 2v14a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2z"/>
            </svg>
            Aging (AR)
        </a>
        @endif

        <div class="nav-group-label">HISTORY</div>
        <a  wire:navigate href="{{ route('history.index') }}" class="nav-link {{ request()->routeIs('history.*') ? 'active' : '' }}">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            History
        </a>

        @if(auth()->user()->can('generate-documents') || auth()->user()->can('manage-grs'))
        <div class="nav-group-label">Documents</div>
        @endif
        @can('generate-documents')
        <a  wire:navigate href="{{ route('documents.index') }}" class="nav-link {{ request()->routeIs('documents.*') ? 'active' : '' }}">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            Document Generation
        </a>
        @endcan

        @can('manage-grs')
        <a wire:navigate href="{{ route('grs.index') }}" class="nav-link {{ request()->routeIs('grs.*') ? 'active' : '' }}">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7h-9m9 0l-3-3m3 3l-3 3M4 17h9m-9 0l3-3m-3 3l3 3M5 4h6a2 2 0 012 2v12a2 2 0 01-2 2H5a2 2 0 01-2-2V6a2 2 0 012-2z"/></svg>
            Goods Return Slips
        </a>
        @endcan

        @if(auth()->user()->isAdmin())

            <div class="nav-group-label">MASTER DATA</div>

            <a  wire:navigate href="{{ route('maintenance.customers') }}" class="nav-link {{ request()->routeIs('maintenance.customers') ? 'active' : '' }}">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0"/></svg>
                Customers
            </a>

            <a  wire:navigate href="{{ route('maintenance.discounts') }}" class="nav-link {{ request()->routeIs('maintenance.discounts') ? 'active' : '' }}">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M17 17h.01M7 17L17 7M3 12a9 9 0 1118 0 9 9 0 01-18 0z"/></svg>
                Discounts
            </a>

            <a  wire:navigate href="{{ route('maintenance.products') }}" class="nav-link {{ request()->routeIs('maintenance.products') ? 'active' : '' }}">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                Products
            </a>

            <a  wire:navigate href="{{ route('maintenance.prices') }}" class="nav-link {{ request()->routeIs('maintenance.prices') ? 'active' : '' }}">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                List Prices
            </a>

            <a  wire:navigate href="{{ route('maintenance.pillars') }}" class="nav-link {{ request()->routeIs('maintenance.pillars') ? 'active' : '' }}">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                Pillars
            </a>

        @endif

        @can('manage-users')
        <div class="nav-group-label">ADMINISTRATION</div>
        <a  wire:navigate href="{{ route('admin.users') }}" class="nav-link {{ request()->routeIs('admin.users') ? 'active' : '' }}">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
            User Management
        </a>
        @endcan
    </nav>

    <div class="sidebar-footer">
        <div class="user-card">
            <div class="user-avatar">{{ strtoupper(substr(auth()->user()->name ?? 'U', 0, 2)) }}</div>
            <div class="user-info">
                <div class="user-name">{{ auth()->user()->name }}</div>
                <div class="user-role">{{ auth()->user()->role?->name ?? 'User' }}</div>
            </div>
        </div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn-signout">Sign Out</button>
        </form>
    </div>
</aside>

<div class="main" id="mainContent">
    <header class="topbar">
        <div class="topbar-left">
            <button class="sidebar-toggle" onclick="openSidebar()" aria-label="Open menu">
                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
            <span class="topbar-title">@yield('title', 'STAR System')</span>
        </div>
        <div class="topbar-right">
            @livewire('notification.notification-bell')
            <span class="topbar-breadcrumb">Co Ban Kiat Hardware, Inc.</span>
        </div>
    </header>

    <main class="content">
        @if(session('success'))
        <div class="alert alert-success">
            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
            {{ session('success') }}
        </div>
        @endif
        @if(session('error'))
        <div class="alert alert-error">
            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
            {{ session('error') }}
        </div>
        @endif

        {{ $slot ?? '' }}
        @yield('content')
    </main>
</div>
{{-- ── STAR AI Assistant (floating panel, all authenticated pages) ── --}}
@livewire('a-i.ai-assistant')
@livewireScripts
<div id="livewire-loading-bar"></div>
{{-- Sidebar toggle / loading-bar JS now lives in resources/js/app.js,
     bundled via @vite() in <head>, instead of being inlined here on
     every request. --}}
@stack('scripts')
</body>
</html>
