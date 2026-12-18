{{-- Sidebar for senior pages that still use their own page layout (chat, health).
     New pages extend layouts.senior instead; both share senior.partials.nav. --}}
<style>
    :root {
        --sidebar-green: var(--os-forest, #17381a);
        --sidebar-green-soft: var(--os-forest-2, #225026);
        --sidebar-green-deep: var(--os-forest-hover, #0d240f);
        --sidebar-hover: rgba(255,255,255,0.08);
        --sidebar-gold: var(--os-amber, #f4d03f);
        --sidebar-soft: var(--os-forest-soft, #edf4ee);
        --sidebar-accent: #dcecd e;
    }

    .sidebar-panel {
        background: linear-gradient(180deg, var(--sidebar-green) 0%, var(--sidebar-green-deep) 100%);
        height: 100dvh;
        min-height: 100vh;
        width: 260px;
        position: fixed;
        top: 0;
        left: 0;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        z-index: 1040;
        box-shadow: 2px 0 8px rgba(0,0,0,0.12);
        overflow: hidden;
    }

    .main-workspace,
    .page,
    .section-card,
    .section-body {
        min-width: 0;
        max-width: 100%;
    }

    .main-workspace table {
        max-width: 100%;
    }

    .sidebar-logo-area {
        padding: 18px 20px 16px;
        border-bottom: 1px solid rgba(255,255,255,0.1);
    }

    .sidebar-brand-title {
        font-size: 1.15rem;
        font-weight: 800;
        letter-spacing: 0.55px;
        color: #fff;
        margin: 0;
    }

    .sidebar-nav {
        padding: 12px 10px;
    }

    .sidebar-nav .nav-link {
        color: rgba(255,255,255,0.82);
        font-weight: 600;
        padding: 10px 14px;
        border-radius: 6px;
        margin-bottom: 4px;
        font-size: 0.88rem;
        text-decoration: none;
        display: flex;
        align-items: center;
        gap: 10px;
        transition: background 0.15s ease, color 0.15s ease, transform 0.15s ease;
        border-left: 3px solid transparent;
    }

    .sidebar-nav .nav-link:hover {
        color: #fff;
        background: var(--sidebar-hover);
        border-left-color: rgba(244, 208, 63, 0.7);
    }

    .sidebar-nav .nav-link.active {
        background: linear-gradient(90deg, rgba(255,255,255,0.10), rgba(255,255,255,0.04));
        color: #fff !important;
        font-weight: 700;
        border-left-color: var(--sidebar-gold);
        box-shadow: inset 0 0 0 1px rgba(255,255,255,0.04);
    }

    .sidebar-nav .nav-link i {
        font-size: 1rem;
        width: 16px;
        text-align: center;
        color: var(--sidebar-gold);
    }

    .sidebar-nav-scroll {
        flex: 1 1 auto;
        min-height: 0;
        overflow-y: auto;
        overflow-x: hidden;
        scrollbar-width: thin;
        scrollbar-color: rgba(255,255,255,0.35) transparent;
    }

    .sidebar-nav-scroll::-webkit-scrollbar {
        width: 6px;
    }
    .sidebar-nav-scroll::-webkit-scrollbar-thumb {
        background: rgba(255,255,255,0.18);
        border-radius: 999px;
    }

    .sidebar-footer {
        padding: 14px 16px;
        border-top: 1px solid rgba(255,255,255,0.1);
        flex: 0 0 auto;
    }

    .btn-logout {
        color: var(--os-danger-soft, #fca5a5);
        background: rgba(239,68,68,0.1);
        border: 1px solid rgba(239,68,68,0.3);
        padding: 8px 12px;
        border-radius: 4px;
        width: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        font-weight: 600;
        font-size: 0.85rem;
        text-decoration: none;
    }

    .btn-logout:hover {
        background: var(--os-danger, #ef4444);
        color: #fff;
    }

    .sidebar-toggle-btn {
        position: fixed;
        top: 12px;
        left: 14px;
        z-index: 1501;
        width: 42px;
        height: 42px;
        padding: 0;
        border: 1px solid var(--os-border-strong, #cbd5e1);
        border-radius: 8px;
        background: #fff;
        color: var(--sidebar-green-soft);
        box-shadow: 0 4px 12px rgba(15,23,42,0.12);
        align-items: center;
        justify-content: center;
    }

    .sidebar-toggle-btn:hover,
    .sidebar-toggle-btn:focus-visible {
        background: var(--sidebar-soft);
        color: var(--sidebar-green-deep);
    }

    .sidebar-backdrop {
        position: fixed;
        inset: 0;
        z-index: 1390;
        background: rgba(15, 23, 42, 0.42);
        opacity: 0;
        visibility: hidden;
        transition: opacity 0.2s ease, visibility 0.2s ease;
    }

    .sidebar-backdrop.show {
        opacity: 1;
        visibility: visible;
    }

    @media (max-width: 991.98px) {
        html,
        body {
            max-width: 100%;
            overflow-x: hidden;
        }

        .sidebar-panel {
            height: 100dvh;
            transform: translateX(-100%);
            transition: transform 0.25s ease;
            z-index: 1400;
            box-shadow: 8px 0 24px rgba(15, 23, 42, 0.2);
        }

        .sidebar-panel.show,
        .sidebar-panel.mobile-show {
            transform: translateX(0);
        }

        .sidebar-nav-scroll {
            overscroll-behavior: contain;
            -webkit-overflow-scrolling: touch;
        }

        .sidebar-nav .nav-link {
            min-height: 46px;
            padding: 12px 14px;
            font-size: 0.92rem;
        }

        .main-workspace,
        .main-content,
        .content-area,
        .page,
        .chat-wrapper,
        .chat-app-container {
            width: 100%;
            max-width: 100%;
            min-width: 0;
        }

        .main-workspace,
        .main-content {
            margin-left: 0 !important;
        }

        .topbar,
        .panel-topbar {
            min-height: 64px;
            padding: 14px 14px 14px 68px !important;
            gap: 8px;
            flex-wrap: wrap;
        }

        .topbar > *,
        .panel-topbar > * {
            min-width: 0;
        }

        .page,
        .content-area,
        .main-content {
            padding: 18px 14px 34px !important;
        }

        .main-content {
            padding-top: 4.5rem !important;
        }

        .page-heading,
        .section-heading,
        .app-card-header,
        .profile-hero,
        .status-notice {
            align-items: flex-start;
            flex-wrap: wrap;
        }

        .page-heading,
        .section-heading {
            gap: 10px;
        }

        .page-heading h1,
        .hero-welcome h1 {
            font-size: 1.35rem;
            line-height: 1.25;
        }

        .hero-welcome,
        .section-body,
        .announcement-body,
        .app-body {
            padding: 18px 14px;
        }

        .quick-grid,
        .summary-grid,
        .detail-grid,
        .education-grid,
        .people-grid {
            grid-template-columns: 1fr !important;
        }

        .quick-tile {
            min-height: 0;
        }

        .detail-row {
            grid-template-columns: minmax(105px, 0.8fr) minmax(0, 1.2fr);
            gap: 8px;
        }

        .history-table-card,
        .history-card,
        .table-responsive,
        .section-card:has(table),
        .app-card:has(table) {
            max-width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            scrollbar-width: thin;
        }

        .main-workspace table {
            min-width: 620px;
        }

        .chat-app-container {
            min-height: calc(100dvh - 142px);
            height: auto;
        }

        .chat-panel,
        .chat-card,
        .chat-body,
        .chat-footer {
            min-width: 0;
            max-width: 100%;
        }

        .bubble-group {
            max-width: 90%;
        }

        .form-control,
        .form-select,
        .form-control-custom,
        textarea {
            max-width: 100%;
        }

        .senior-assistant-widget {
            right: 12px;
            bottom: 12px;
        }

        .senior-assistant-panel {
            width: min(292px, calc(100vw - 28px));
            height: min(70dvh, 560px);
            max-height: min(70dvh, 560px);
            overflow: hidden;
        }

        .main-workspace .history-card,
        .main-workspace .table-responsive {
            max-width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }

        .main-workspace .history-table,
        .main-workspace .service-table {
            min-width: 620px;
        }
    }
</style>
<link rel="stylesheet" href="{{ asset('assets/css/osca-theme.css') }}?v=20261218a">
<link rel="stylesheet" href="{{ asset('assets/css/senior-ui.css') }}?v={{ @filemtime(public_path('assets/css/senior-ui.css')) ?: 1 }}">
@include('senior.partials.text_size_boot')
@include('senior.partials.nav')
@include('senior.partials.assistant')
@include('partials.flash_popup')
