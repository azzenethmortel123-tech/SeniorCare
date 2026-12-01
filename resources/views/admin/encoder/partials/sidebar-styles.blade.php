{{-- Shared Encoder Sidebar — solid dark green with clear contrast --}}
.enc-sidebar {
    --enc-green: #315f3b;
    --enc-green-hover: #3d7549;
    --enc-lime: #e8f3e8;
    --enc-bg: #416c4a;
    --enc-text: #e1eee1;
    --enc-muted: #b8d0b8;
    --enc-active-bg: #dfeee0;
    --enc-active-text: #2f5d32;
    --enc-width: 260px;

    background: var(--enc-bg);
    height: 100vh;
    width: var(--enc-width);
    position: fixed;
    top: 0;
    left: 0;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    z-index: 1040;
    box-shadow: none;
    overflow: hidden;
}
.enc-sidebar.theme-encoder {
    --enc-bg: #315f3b;
    --enc-green-hover: #3d7549;
    --enc-muted: #b8d0b8;
    --enc-active-bg: #568461;
    --enc-active-text: #fff;
}
.enc-sidebar.theme-barangay {
    --enc-bg: #285c57;
    --enc-text: #edf7f5;
    --enc-muted: #c5dfdb;
    --enc-active-bg: #397f70;
    --enc-active-text: #fff;
    --enc-green-hover: #34736a;
}
.enc-sidebar.theme-staff {
    --enc-bg: #a6c9ad;
    --enc-text: #244b30;
    --enc-muted: #54775a;
    --enc-active-bg: #315f3b;
    --enc-active-text: #fff;
    --enc-green-hover: #c4dec9;
}
.enc-sidebar .enc-logo-area {
    padding: 18px 18px 14px;
    border-bottom: 1px solid var(--enc-green-hover);
    flex-shrink: 0;
    display: flex;
    align-items: center;
    gap: 12px;
    background: var(--enc-bg);
}
.enc-sidebar .enc-brand-title {
    font-size: 1.1rem;
    font-weight: 800;
    color: var(--enc-text);
    margin: 0;
    letter-spacing: 0.5px;
    line-height: 1.1;
}
.enc-sidebar .enc-logo-copy { flex-grow: 1; }
.enc-sidebar .enc-nav {
    padding: 12px 10px;
    overflow-y: auto;
    flex: 1 1 auto;
    min-height: 0;
}
.enc-sidebar .enc-nav::-webkit-scrollbar { width: 4px; }
.enc-sidebar .enc-nav::-webkit-scrollbar-track { background: transparent; }
.enc-sidebar .enc-nav::-webkit-scrollbar-thumb {
    background: var(--enc-green);
    border-radius: 4px;
}
.enc-sidebar .enc-section-title {
    color: var(--enc-muted);
    text-transform: uppercase;
    font-size: 0.64rem;
    font-weight: 700;
    letter-spacing: 0.08em;
    padding: 12px 12px 6px;
    margin-top: 2px;
}
.enc-sidebar .enc-link {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px 12px;
    margin-bottom: 4px;
    border-radius: 6px;
    color: var(--enc-text);
    font-weight: 600;
    font-size: 0.9rem;
    text-decoration: none;
    transition: background 0.15s ease, color 0.15s ease;
}
.enc-sidebar .enc-link:hover {
    background-color: var(--enc-green-hover);
    color: var(--enc-text);
}
.enc-sidebar .enc-link.active {
    background-color: var(--enc-active-bg);
    color: var(--enc-active-text) !important;
    font-weight: 700;
    box-shadow: none;
}
.enc-sidebar .enc-footer {
    padding: 14px 16px 16px;
    border-top: 1px solid var(--enc-green-hover);
    flex-shrink: 0;
}
.enc-sidebar .enc-footer .btn-logout {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    color: #fff;
    background: #c62828;
    border: 1px solid #b71c1c;
    padding: 8px 12px;
    border-radius: 6px;
    width: 100%;
    font-weight: 700;
    font-size: 0.85rem;
    text-decoration: none;
}
.enc-sidebar .enc-footer .btn-logout:hover {
    background: #a91f1f;
    color: #fff;
}
.enc-sidebar .enc-nav-group {
    margin: 0 0 4px;
}
.enc-sidebar .enc-nav-group > summary {
    display: flex;
    align-items: center;
    gap: 10px;
    min-height: 40px;
    padding: 9px 12px;
    border-radius: 6px;
    color: var(--enc-text);
    cursor: pointer;
    font-size: .88rem;
    font-weight: 700;
    list-style: none;
}
.enc-sidebar .enc-nav-group > summary::-webkit-details-marker { display: none; }
.enc-sidebar .enc-nav-group > summary::marker { content: ""; }
.enc-sidebar .enc-nav-group > summary:hover,
.enc-sidebar .enc-nav-group[open] > summary { background: var(--enc-green-hover); }
.enc-sidebar .enc-nav-group > summary > i:first-child { width: 18px; text-align: center; }
.enc-sidebar .enc-nav-group .enc-chevron { margin-left: auto; font-size: .75rem; transition: transform .15s ease; }
.enc-sidebar .enc-nav-group[open] .enc-chevron { transform: rotate(180deg); }
.enc-sidebar .enc-nav-group-links {
    display: flex;
    flex-direction: column;
    gap: 2px;
    margin: 2px 0 7px 22px;
    padding-left: 8px;
    border-left: 1px solid rgba(255, 255, 255, .24);
}
.enc-sidebar .enc-nav-group-links .enc-link {
    min-height: 36px;
    margin: 0;
    padding: 7px 10px;
    font-size: .82rem;
}
.enc-sidebar.theme-barangay .enc-logo-area .text-white-50,
.enc-sidebar.theme-barangay .enc-brand-title,
.enc-sidebar.theme-staff .enc-logo-area .text-white-50,
.enc-sidebar.theme-staff .enc-brand-title { color: var(--enc-text) !important; }
.enc-sidebar.theme-barangay .enc-nav-group-links { border-left-color: #43877d; }
.enc-sidebar.theme-staff .enc-nav-group-links { border-left-color: rgba(36, 75, 48, .25); }

@media (max-width: 991px) {
    .enc-sidebar {
        transform: translateX(-100%) !important;
        margin-left: 0 !important;
        transition: transform 0.25s ease !important;
    }

    .enc-sidebar .enc-link {
        min-height: 44px;
    }

    .enc-sidebar.show {
        transform: translateX(0) !important;
        margin-left: 0 !important;
    }
}
