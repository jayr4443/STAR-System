<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $__env->yieldContent('title', 'STAR'); ?> — Co Ban Kiat Hardware</title>
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
    
    <link rel="dns-prefetch" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.googleapis.com" crossorigin>
    <link rel="preload" as="style"
          href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
          onload="this.onload=null;this.rel='stylesheet'">
    <noscript>
        <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    </noscript>
    <?php echo \Livewire\Livewire::styles(); ?>

    <style>
        :root {
            --primary:   #1B3A6B;
            --primary-h: #152d54;
            --accent:    #C8102E;
            --accent-h:  #a50d26;
            --blue:      #2563EB;
            --blue-h:    #1d4ed8;
            --white:     #FFFFFF;
            --gray-50:   #F8FAFC;
            --gray-100:  #F1F5F9;
            --gray-200:  #E2E8F0;
            --gray-300:  #CBD5E1;
            --gray-400:  #94A3B8;
            --gray-500:  #64748B;
            --gray-600:  #475569;
            --gray-700:  #334155;
            --gray-800:  #1E293B;
            --sidebar-w: 248px;
            --topbar-h:  58px;
            --content-pad: 28px;
        }
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        html { scroll-behavior: smooth; -webkit-text-size-adjust: 100%; }
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: var(--gray-50); color: var(--gray-800); min-height: 100vh; display: flex; overflow-x: hidden; }

        /* ── Top accent bar ── */
        body::before {
            content: '';
            position: fixed;
            top: 0; left: 0; right: 0;
            height: 3px;
            background: linear-gradient(90deg, var(--primary) 0%, var(--accent) 50%, var(--blue) 100%);
            z-index: 9999;
        }

        /* ── Sidebar ── */
        .sidebar {
            width: var(--sidebar-w);
            background: var(--primary);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            position: fixed;
            top: 0; left: 0; bottom: 0;
            z-index: 300;
            transition: transform .25s cubic-bezier(.4,0,.2,1);
            will-change: transform;
        }
        .sidebar-brand {
            padding: 20px 20px 16px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .sidebar-brand-icon {
            width: 38px; height: 38px;
            background: var(--accent);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .sidebar-brand-text { line-height: 1.2; min-width: 0; }
        .sidebar-brand-name { font-size: 16px; font-weight: 800; color: #fff; letter-spacing: -.3px; }
        .sidebar-brand-sub  { font-size: 10px; color: rgba(255,255,255,.5); font-weight: 500; }

        .sidebar-nav { flex: 1; padding: 12px 0; overflow-y: auto; overflow-x: hidden; scrollbar-width: thin; scrollbar-color: rgba(255,255,255,.35) rgba(255,255,255,.08); }
        .sidebar-nav::-webkit-scrollbar { width: 8px; }
        .sidebar-nav::-webkit-scrollbar-track { background: rgba(255,255,255,.06); border-radius: 999px; margin: 8px 0; }
        .sidebar-nav::-webkit-scrollbar-thumb { background: rgba(255,255,255,.28); border-radius: 999px; border: 2px solid var(--primary); }
        .sidebar-nav::-webkit-scrollbar-thumb:hover { background: rgba(255,255,255,.45); }
        .nav-group-label {
            padding: 12px 16px 4px;
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: rgba(255,255,255,.35);
        }
        .nav-link {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 9px 16px;
            font-size: 13px;
            font-weight: 500;
            color: rgba(255,255,255,.65);
            text-decoration: none;
            transition: background .12s, color .12s;
            border-left: 3px solid transparent;
            margin: 1px 0;
            white-space: nowrap;
        }
        .nav-link:hover  { background: rgba(255,255,255,.08); color: #fff; }
        .nav-link.active { background: rgba(255,255,255,.12); color: #fff; border-left-color: var(--accent); font-weight: 600; }
        .nav-link svg    { width: 16px; height: 16px; flex-shrink: 0; opacity: .8; }
        .nav-link.active svg { opacity: 1; }

        .sidebar-footer {
            padding: 14px 16px;
            border-top: 1px solid rgba(255,255,255,.1);
            flex-shrink: 0;
        }
        .user-card {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 10px;
        }
        .user-avatar {
            width: 34px; height: 34px;
            border-radius: 50%;
            background: var(--accent);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: 800;
            color: #fff;
            flex-shrink: 0;
        }
        .user-info { min-width: 0; }
        .user-name  { font-size: 13px; font-weight: 600; color: #fff; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
        .user-role  { font-size: 11px; color: rgba(255,255,255,.45); }
        .btn-signout {
            width: 100%;
            padding: 7px;
            background: rgba(200,16,46,.15);
            border: 1px solid rgba(200,16,46,.3);
            color: #fca5a5;
            border-radius: 7px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            font-family: inherit;
            transition: background .15s;
        }
        .btn-signout:hover { background: rgba(200,16,46,.25); }

        /* ── Sidebar Overlay ── */
        .sidebar-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,.5);
            z-index: 299;
            backdrop-filter: blur(2px);
            -webkit-backdrop-filter: blur(2px);
        }
        .sidebar-overlay.show { display: block; }

        /* ── Main ── */
        .main {
            margin-left: var(--sidebar-w);
            flex: 1;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            min-width: 0;
            transition: margin-left .25s cubic-bezier(.4,0,.2,1);
        }

        /* ── Topbar ── */
        .topbar {
            height: var(--topbar-h);
            background: var(--white);
            border-bottom: 1px solid var(--gray-200);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 var(--content-pad);
            position: sticky;
            top: 0;
            z-index: 50;
            gap: 12px;
        }
        .topbar-left { display: flex; align-items: center; gap: 10px; min-width: 0; flex: 1; }
        .topbar-title {
            font-size: 15px;
            font-weight: 700;
            color: var(--gray-800);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .topbar-right { display: flex; align-items: center; gap: 8px; flex-shrink: 0; }
        .topbar-breadcrumb {
            font-size: 12px;
            color: var(--gray-400);
            font-weight: 500;
            white-space: nowrap;
        }

        /* ── Hamburger toggle (hidden on desktop) ── */
        .sidebar-toggle {
            display: none;
            align-items: center;
            justify-content: center;
            width: 36px; height: 36px;
            background: none;
            border: 1.5px solid var(--gray-200);
            border-radius: 8px;
            cursor: pointer;
            color: var(--gray-600);
            flex-shrink: 0;
            transition: background .15s, border-color .15s;
        }
        .sidebar-toggle:hover { background: var(--gray-50); border-color: var(--gray-300); }

        /* ── Content ── */
        .content { flex: 1; padding: var(--content-pad); width: 100%; max-width: 100%; }

        /* ── Alerts ── */
        .alert { padding: 11px 16px; border-radius: 8px; margin-bottom: 18px; font-size: 13.5px; font-weight: 500; display: flex; align-items: center; gap: 9px; }
        .alert-success { background: #F0FDF4; border: 1px solid #BBF7D0; color: #166534; }
        .alert-error   { background: #FEF2F2; border: 1px solid #FECACA; color: #B91C1C; }
        .alert-warn    { background: #FFFBEB; border: 1px solid #FDE68A; color: #92400E; }
        .alert-info    { background: #EFF6FF; border: 1px solid #BFDBFE; color: #1E40AF; }

        /* ── Buttons ── */
        .btn {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 8px 16px; border-radius: 7px;
            font-size: 13px; font-weight: 600;
            cursor: pointer; border: none;
            font-family: inherit;
            transition: all .15s;
            text-decoration: none;
            white-space: nowrap;
            touch-action: manipulation;
            -webkit-tap-highlight-color: transparent;
        }
        .btn svg { width: 14px; height: 14px; flex-shrink: 0; }
        .btn-primary   { background: var(--primary); color: #fff; }
        .btn-primary:hover   { background: var(--primary-h); }
        .btn-danger    { background: var(--accent); color: #fff; }
        .btn-danger:hover    { background: var(--accent-h); }
        .btn-blue      { background: var(--blue); color: #fff; }
        .btn-blue:hover      { background: var(--blue-h); }
        .btn-success   { background: #16A34A; color: #fff; }
        .btn-success:hover { background: #15803D; }
        .btn-outline   { background: #fff; color: var(--gray-700); border: 1.5px solid var(--gray-200); }
        .btn-outline:hover   { background: var(--gray-50); border-color: var(--gray-300); }
        .btn-sm { padding: 5px 12px; font-size: 12px; }
        .btn-xs { padding: 4px 9px; font-size: 11px; }
        .btn:disabled { opacity: .5; cursor: not-allowed; pointer-events: none; }

        /* ── Card ── */
        .card {
            background: var(--white);
            border: 1px solid var(--gray-200);
            border-radius: 12px;
            padding: 22px;
        }
        .card-header {
            display: flex; align-items: center; justify-content: space-between;
            flex-wrap: wrap; gap: 10px;
            margin-bottom: 18px;
            padding-bottom: 14px;
            border-bottom: 1px solid var(--gray-100);
        }
        .card-title { font-size: 15px; font-weight: 700; color: var(--gray-800); }

        /* ── Table ── */
        .table-wrap {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            border-radius: 0 0 10px 10px;
        }
        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        thead tr { background: var(--gray-50); border-bottom: 1px solid var(--gray-200); }
        thead th {
            padding: 10px 14px;
            text-align: left;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .6px;
            color: var(--gray-500);
            white-space: nowrap;
        }
        tbody tr { border-bottom: 1px solid var(--gray-100); transition: background .1s; }
        tbody tr:last-child { border-bottom: none; }
        tbody tr:hover { background: var(--gray-50); }
        tbody td { padding: 11px 14px; color: var(--gray-700); vertical-align: middle; }

        /* ── Card-row table (mobile stacking) ── */
        /* Applied via .table-cards class on table wrapper */
        .table-cards table { min-width: 0; }

        /* ── Badges ── */
        .badge { display: inline-flex; align-items: center; padding: 3px 9px; border-radius: 999px; font-size: 11px; font-weight: 600; white-space: nowrap; }
        .badge-primary  { background: #EFF6FF; color: #1E40AF; }
        .badge-success  { background: #F0FDF4; color: #166534; }
        .badge-warning  { background: #FFFBEB; color: #92400E; }
        .badge-danger   { background: #FEF2F2; color: #B91C1C; }
        .badge-gray     { background: var(--gray-100); color: var(--gray-600); }
        .badge-purple   { background: #F5F3FF; color: #6D28D9; }
        .badge-pending    { background: #FFFBEB; color: #92400E; }
        .badge-validated  { background: #EFF6FF; color: #1E40AF; }
        .badge-rejected   { background: #FEF2F2; color: #B91C1C; }
        .badge-booked     { background: #F0FDF4; color: #166534; }
        .badge-in_queue   { background: #F5F3FF; color: #6D28D9; }
        .badge-picklisted { background: #FFF7ED; color: #9A3412; }
        .badge-completed  { background: #F0FDF4; color: #166534; }
        .badge-cancelled  { background: var(--gray-100); color: var(--gray-600); }
        .badge-draft      { background: var(--gray-100); color: var(--gray-600); }
        .badge-printed    { background: #EFF6FF; color: #1E40AF; }
        .badge-generated  { background: #FFFBEB; color: #92400E; }
        .badge-exported   { background: #F5F3FF; color: #6D28D9; }

        /* ── Form elements ── */
        .form-group { margin-bottom: 16px; }
        .form-label { display: block; font-size: 12px; font-weight: 600; color: var(--gray-600); margin-bottom: 5px; text-transform: uppercase; letter-spacing: .4px; }
        .form-control {
            width: 100%;
            padding: 9px 13px;
            border: 1.5px solid var(--gray-200);
            border-radius: 7px;
            font-size: 14px;
            font-family: inherit;
            color: var(--gray-800);
            background: #fff;
            outline: none;
            transition: border .15s, box-shadow .15s;
            -webkit-appearance: none;
            appearance: none;
        }
        select.form-control { background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3E%3Cpath stroke='%2394A3B8' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='m6 8 4 4 4-4'/%3E%3C/svg%3E"); background-repeat: no-repeat; background-position: right 10px center; background-size: 16px; padding-right: 36px; }
        .form-control:focus { border-color: var(--blue); box-shadow: 0 0 0 3px rgba(37,99,235,.1); }
        .form-control::placeholder { color: var(--gray-400); }
        .form-error { color: var(--accent); font-size: 12px; margin-top: 4px; }

        /* ── Stat card ── */
        .stat-card {
            background: #fff;
            border: 1px solid var(--gray-200);
            border-radius: 12px;
            padding: 20px;
        }
        .stat-value { font-size: 28px; font-weight: 800; color: var(--primary); line-height: 1; }
        .stat-label { font-size: 12px; color: var(--gray-500); margin-top: 4px; font-weight: 500; }

        /* ── Modal ── */
        .modal-backdrop { position: fixed; inset: 0; background: rgba(15,23,42,.45); backdrop-filter: blur(3px); -webkit-backdrop-filter: blur(3px); z-index: 400; display: flex; align-items: center; justify-content: center; padding: 16px; }
        .modal-box { background: #fff; border-radius: 14px; padding: 24px; width: 100%; max-width: 520px; box-shadow: 0 20px 60px rgba(15,23,42,.2); max-height: 90vh; overflow-y: auto; }
        .modal-title { font-size: 17px; font-weight: 700; color: var(--gray-800); margin-bottom: 6px; }
        .modal-subtitle { font-size: 13px; color: var(--gray-500); margin-bottom: 20px; }

        /* ── Page header ── */
        .page-header { margin-bottom: 22px; }
        .page-title { font-size: 20px; font-weight: 800; color: var(--gray-800); }
        .page-subtitle { font-size: 13px; color: var(--gray-500); margin-top: 3px; }

        /* ── Grid helpers ── */
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
        .grid-3 { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 14px; }
        .grid-4 { display: grid; grid-template-columns: repeat(4,1fr); gap: 16px; }
        .col-span-2 { grid-column: span 2; }
        .col-span-3 { grid-column: span 3; }
        .flex-between { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px; }
        .flex-center  { display: flex; align-items: center; gap: 10px; }
        .mt-4 { margin-top: 16px; }
        .mb-4 { margin-bottom: 16px; }
        .gap-2 { gap: 8px; }

        /* ── Removed: Pagination CSS ── */

        /* ── Wire loading ── */
        [wire\:loading] { opacity: .6; pointer-events: none; }
        .wire-loading-spinner { display: inline-block; width: 14px; height: 14px; border: 2px solid rgba(255,255,255,.3); border-top-color: #fff; border-radius: 50%; animation: spin .6s linear infinite; }
        @keyframes spin { to { transform: rotate(360deg); } }
        .animate-spin { animation: spin 1s linear infinite; }

        /* ── Global loading bar (top of page, Livewire requests) ── */
        #livewire-loading-bar {
            position: fixed; top: 3px; left: 0; height: 3px; width: 0%;
            background: linear-gradient(90deg, #2563EB, #C8102E);
            z-index: 99999; transition: width .3s ease, opacity .3s ease;
            border-radius: 0 2px 2px 0; opacity: 0;
        }
        #livewire-loading-bar.loading { opacity: 1; }

        /* ── Responsive breakpoints ── */

        /* Tablet: 1024px */
        @media (max-width: 1024px) {
            :root { --sidebar-w: 220px; --content-pad: 20px; }
            .grid-4 { grid-template-columns: repeat(2, 1fr); }
        }

        /* Mobile: 768px */
        @media (max-width: 768px) {
            :root { --content-pad: 14px; }

            /* Sidebar slides off-screen */
            .sidebar { transform: translateX(-100%); }
            .sidebar.open { transform: translateX(0); box-shadow: 4px 0 24px rgba(0,0,0,.25); }

            /* Toggle visible */
            .sidebar-toggle { display: flex; }

            /* Main fills full width */
            .main { margin-left: 0; }

            .topbar { padding: 0 14px; }
            .topbar-breadcrumb { display: none; }

            .content { padding: var(--content-pad); padding-top: 16px; }

            /* Grids collapse */
            .grid-2, .grid-3 { grid-template-columns: 1fr; }
            .grid-4 { grid-template-columns: 1fr 1fr; }
            .col-span-2, .col-span-3 { grid-column: span 1; }

            /* Cards tighter */
            .card { padding: 14px; border-radius: 10px; }

            /* Page header */
            .page-header { margin-bottom: 14px; }
            .page-title { font-size: 17px; }

            /* Stat card */
            .stat-value { font-size: 22px; }

            /* Table */
            thead th { padding: 8px 10px; font-size: 10.5px; }
            tbody td { padding: 9px 10px; font-size: 12px; }

            /* Modal full-width on mobile */
            .modal-box { padding: 18px; border-radius: 12px; max-height: 95vh; margin: 8px; }

            /* Buttons smaller on mobile */
            .btn { padding: 7px 13px; font-size: 12.5px; }
            .btn-sm { padding: 5px 10px; font-size: 11.5px; }
        }

        /* Small mobile: 480px */
        @media (max-width: 480px) {
            .grid-4 { grid-template-columns: 1fr; }
            .stat-value { font-size: 20px; }

            /* Stack action buttons in table header */
            .page-actions { flex-wrap: wrap; gap: 6px; }
            .page-actions .btn { flex: 1; min-width: 0; justify-content: center; }

            /* Full-width filter controls */
            .filter-row { flex-direction: column; }
            .filter-row .form-control { max-width: 100% !important; }

            /* Table: hide lower-priority columns */
            .hide-xs { display: none !important; }

            /* Tighter table cells */
            thead th { padding: 7px 8px; }
            tbody td { padding: 8px 8px; }
        }

        /* ── Responsive Table: card-mode for very narrow ── */
        @media (max-width: 560px) {
            .table-cards table { display: block; }
            .table-cards thead { display: none; }
            .table-cards tbody { display: block; }
            .table-cards tbody tr {
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: 0;
                border: 1px solid var(--gray-200);
                border-radius: 10px;
                margin-bottom: 10px;
                padding: 12px;
                background: #fff;
                box-shadow: 0 1px 4px rgba(0,0,0,.04);
            }
            .table-cards tbody tr:hover { background: var(--gray-50); }
            .table-cards tbody td {
                display: flex;
                flex-direction: column;
                padding: 5px 6px;
                border: none;
                font-size: 12px;
            }
            .table-cards tbody td::before {
                content: attr(data-label);
                font-size: 10px;
                font-weight: 700;
                text-transform: uppercase;
                letter-spacing: .5px;
                color: var(--gray-400);
                margin-bottom: 2px;
            }
            .table-cards tbody td:first-child { grid-column: span 2; border-bottom: 1px solid var(--gray-100); padding-bottom: 8px; margin-bottom: 2px; }
            .table-cards tbody td:last-child { grid-column: span 2; padding-top: 8px; margin-top: 2px; border-top: 1px solid var(--gray-100); }
        }

        /* ── Print ── */
        @media print {
            .sidebar, .topbar, .no-print { display: none !important; }
            .main { margin-left: 0; }
            body { background: #fff; }
            body::before { display: none; }
        }

        /* ── Upload progress ── */
        .upload-progress-bar {
            height: 6px; background: var(--gray-200); border-radius: 999px; overflow: hidden; margin: 8px 0;
        }
        .upload-progress-fill {
            height: 100%; background: linear-gradient(90deg, var(--primary), var(--blue));
            border-radius: 999px; transition: width .2s ease;
        }

        /* ── Page actions responsive ── */
        .page-actions {
            display: flex; gap: 8px; flex-wrap: wrap; align-items: center;
        }

        /* ── Filter row ── */
        .filter-row {
            display: flex; gap: 12px; flex-wrap: wrap; align-items: center;
        }
        .filter-row .form-control { flex: 1; min-width: 140px; max-width: 280px; }

        /* ── Responsive table horizontal scroll hint ── */
        .table-scroll-hint {
            display: none;
            font-size: 11px; color: var(--gray-400);
            text-align: right; padding: 4px 8px;
        }

        /* ── Required field marker ── */
        .required { color: var(--accent); }

        /* ── Additional mobile ── */
        @media (max-width: 768px) {
            /* Page header stacks */
            .flex-between.page-header {
                flex-direction: column;
                align-items: flex-start;
            }
            .page-actions { width: 100%; }
            .page-actions .btn { flex: 1; justify-content: center; min-width: 0; }

            /* Filter row full width */
            .filter-row .form-control { max-width: 100%; min-width: 0; }

            /* Show scroll hint */
            .table-scroll-hint { display: block; }

            /* Modal footer buttons stack */
            .modal-actions { flex-direction: column; }
            .modal-actions .btn { width: 100%; justify-content: center; }

            /* Conditions panel in create form */
            .conditions-grid { grid-template-columns: 1fr !important; }

            /* Step indicators on small screens */
            .step-indicator-text { display: none; }

            /* Booking/picklist show grid */
            .info-grid { grid-template-columns: 1fr 1fr !important; }
        }

        @media (max-width: 480px) {
            .info-grid { grid-template-columns: 1fr !important; }
            .page-actions .btn { font-size: 12px; padding: 7px 10px; }
        }

    </style>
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
        <a href="<?php echo e(route('dashboard')); ?>" class="nav-link <?php echo e(request()->routeIs('dashboard') ? 'active' : ''); ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l9-9 9 9M5 10v10h5v-6h4v6h5V10"/></svg>
            Dashboard
        </a>

        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('create-bookings')): ?>
        <div class="nav-group-label">Booking</div>
        <a href="<?php echo e(route('bookings.upload')); ?>" class="nav-link <?php echo e(request()->routeIs('bookings.upload') ? 'active' : ''); ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
            Upload Bookings
        </a>
        <a href="<?php echo e(route('bookings.sales-document')); ?>" class="nav-link <?php echo e(request()->routeIs('bookings.sales-document') ? 'active' : ''); ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            Create Sales Document
        </a>

        <a href="<?php echo e(route('bookings.index')); ?>" class="nav-link <?php echo e(request()->routeIs('bookings.index') ? 'active' : ''); ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
            All Bookings
        </a>
        <?php endif; ?>

        <!-- <?php if(auth()->user()?->isWarehouse()): ?>
        <div class="nav-group-label">Warehouse</div>
        <?php endif; ?> -->

        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('create-picklists')): ?>
        <div class="nav-group-label">DPC / Picklist</div>
        <a href="<?php echo e(route('picklists.create')); ?>" class="nav-link <?php echo e(request()->routeIs('picklists.create') ? 'active' : ''); ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 13h6m-3-3v6m5 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            Create Picklist
        </a>
        <a href="<?php echo e(route('picklists.index')); ?>" class="nav-link <?php echo e(request()->routeIs('picklists.index') ? 'active' : ''); ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"/></svg>
            All Picklists
        </a>
        <?php endif; ?>

        <?php if(auth()->user()->isCmcu()): ?>
        <div class="nav-group-label">CMCU</div>
        <a href="<?php echo e(route('aging.index')); ?>" class="nav-link <?php echo e(request()->routeIs('aging.*') ? 'active' : ''); ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M9 7h6m-6 4h6m-6 4h4M5 3h14a2 2 0 012 2v14a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2z"/>
            </svg>
            Aging (AR)
        </a>
        <?php endif; ?>

        <div class="nav-group-label">History</div>
        <a href="<?php echo e(route('history.index')); ?>" class="nav-link <?php echo e(request()->routeIs('history.*') ? 'active' : ''); ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            History
        </a>

        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('generate-documents')): ?>
        <div class="nav-group-label">Documents</div>
        <a href="<?php echo e(route('documents.index')); ?>" class="nav-link <?php echo e(request()->routeIs('documents.*') ? 'active' : ''); ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            Document Generation
        </a>
        <?php endif; ?>

        <?php if(auth()->user()->isAdmin()): ?>

            <div class="nav-group-label">Maintenance</div>

            <a href="<?php echo e(route('maintenance.customers')); ?>" class="nav-link <?php echo e(request()->routeIs('maintenance.customers') ? 'active' : ''); ?>">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0"/></svg>
                Customers
            </a>

            <a href="<?php echo e(route('maintenance.discounts')); ?>" class="nav-link <?php echo e(request()->routeIs('maintenance.discounts') ? 'active' : ''); ?>">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M17 17h.01M7 17L17 7M3 12a9 9 0 1118 0 9 9 0 01-18 0z"/></svg>
                Discounts
            </a>

            <a href="<?php echo e(route('maintenance.products')); ?>" class="nav-link <?php echo e(request()->routeIs('maintenance.products') ? 'active' : ''); ?>">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                Products
            </a>

            <a href="<?php echo e(route('maintenance.prices')); ?>" class="nav-link <?php echo e(request()->routeIs('maintenance.prices') ? 'active' : ''); ?>">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                List Prices
            </a>

            <a href="<?php echo e(route('maintenance.pillars')); ?>" class="nav-link <?php echo e(request()->routeIs('maintenance.pillars') ? 'active' : ''); ?>">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                Pillars
            </a>

        <?php endif; ?>

        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('manage-users')): ?>
        <div class="nav-group-label">Administration</div>
        <a href="<?php echo e(route('admin.users')); ?>" class="nav-link <?php echo e(request()->routeIs('admin.users') ? 'active' : ''); ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
            User Management
        </a>
        <?php endif; ?>
    </nav>

    <div class="sidebar-footer">
        <div class="user-card">
            <div class="user-avatar"><?php echo e(strtoupper(substr(auth()->user()->name ?? 'U', 0, 2))); ?></div>
            <div class="user-info">
                <div class="user-name"><?php echo e(auth()->user()->name); ?></div>
                <div class="user-role"><?php echo e(auth()->user()->role?->name ?? 'User'); ?></div>
            </div>
        </div>
        <form method="POST" action="<?php echo e(route('logout')); ?>">
            <?php echo csrf_field(); ?>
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
            <span class="topbar-title"><?php echo $__env->yieldContent('title', 'STAR System'); ?></span>
        </div>
        <div class="topbar-right">
            <?php
if (! isset($_instance)) {
    $html = \Livewire\Livewire::mount('notification.notification-bell')->html();
} elseif ($_instance->childHasBeenRendered('mW5Vc9Y')) {
    $componentId = $_instance->getRenderedChildComponentId('mW5Vc9Y');
    $componentTag = $_instance->getRenderedChildComponentTagName('mW5Vc9Y');
    $html = \Livewire\Livewire::dummyMount($componentId, $componentTag);
    $_instance->preserveRenderedChild('mW5Vc9Y');
} else {
    $response = \Livewire\Livewire::mount('notification.notification-bell');
    $html = $response->html();
    $_instance->logRenderedChild('mW5Vc9Y', $response->id(), \Livewire\Livewire::getRootElementTagName($html));
}
echo $html;
?>
            <span class="topbar-breadcrumb">Co Ban Kiat Hardware, Inc.</span>
        </div>
    </header>

    <main class="content">
        <?php if(session('success')): ?>
        <div class="alert alert-success">
            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
            <?php echo e(session('success')); ?>

        </div>
        <?php endif; ?>
        <?php if(session('error')): ?>
        <div class="alert alert-error">
            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
            <?php echo e(session('error')); ?>

        </div>
        <?php endif; ?>

        <?php echo e($slot ?? ''); ?>

        <?php echo $__env->yieldContent('content'); ?>
    </main>
</div>

<?php
if (! isset($_instance)) {
    $html = \Livewire\Livewire::mount('a-i.ai-assistant')->html();
} elseif ($_instance->childHasBeenRendered('pwNkQVF')) {
    $componentId = $_instance->getRenderedChildComponentId('pwNkQVF');
    $componentTag = $_instance->getRenderedChildComponentTagName('pwNkQVF');
    $html = \Livewire\Livewire::dummyMount($componentId, $componentTag);
    $_instance->preserveRenderedChild('pwNkQVF');
} else {
    $response = \Livewire\Livewire::mount('a-i.ai-assistant');
    $html = $response->html();
    $_instance->logRenderedChild('pwNkQVF', $response->id(), \Livewire\Livewire::getRootElementTagName($html));
}
echo $html;
?>
<?php echo \Livewire\Livewire::scripts(); ?>


<script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
<style>[x-cloak]{display:none!important}</style>
<div id="livewire-loading-bar"></div>
<script>
// ── Livewire global loading bar ──────────────────────────────────────────
(function() {
    const bar = document.getElementById('livewire-loading-bar');
    let timer, progress = 0;

    function startBar() {
        clearInterval(timer);
        progress = 0;
        bar.style.width = '0%';
        bar.classList.add('loading');
        timer = setInterval(function() {
            progress = Math.min(progress + Math.random() * 12, 85);
            bar.style.width = progress + '%';
        }, 200);
    }
    function finishBar() {
        clearInterval(timer);
        bar.style.width = '100%';
        setTimeout(function() { bar.classList.remove('loading'); bar.style.width = '0%'; }, 350);
    }

    // Ignore STAR AI assistant requests so the page does not look like it is refreshing
    // when the floating chat sends a message or renders a response.
    function isAiAssistantRequest(event) {
        try {
            const detail = event.detail || {};
            const component = detail.component || detail;
            const name = (component.name || component.fingerprint?.name || '').toString();
            return name === 'a-i.ai-assistant' || name.includes('ai-assistant');
        } catch (e) {
            return false;
        }
    }

    document.addEventListener('livewire:request', function(event) {
        if (isAiAssistantRequest(event)) return;
        startBar();
    });
    document.addEventListener('livewire:response', function(event) {
        if (isAiAssistantRequest(event)) return;
        finishBar();
    });
    document.addEventListener('livewire:error', function(event) {
        if (isAiAssistantRequest(event)) return;
        finishBar();
    });
}());

function openSidebar() {
    document.getElementById('sidebar').classList.add('open');
    document.getElementById('sidebarOverlay').classList.add('show');
    document.body.style.overflow = 'hidden';
}
function closeSidebar() {
    document.getElementById('sidebar').classList.remove('open');
    document.getElementById('sidebarOverlay').classList.remove('show');
    document.body.style.overflow = '';
}
// Close sidebar on nav click (mobile)
document.querySelectorAll('.nav-link').forEach(function(link) {
    link.addEventListener('click', function() {
        if (window.innerWidth <= 768) closeSidebar();
    });
});
// Close on Escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closeSidebar();
});
window.addEventListener('print-picklist',  e => window.open('/picklists/'+e.detail.id+'/print','_blank'));
window.addEventListener('print-document', e => window.open('/documents/'+e.detail.id+'/print','_blank'));
</script>
</body>
</html><?php /**PATH C:\Users\joshua.rolloque\Downloads\STAR_SYSTEM_updated_delivery\resources\views/layouts/app.blade.php ENDPATH**/ ?>