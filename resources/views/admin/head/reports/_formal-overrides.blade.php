/* Shared formal treatment for Head Admin reports. */
.report-document-panel {
    background: #fff;
    border: 1px solid var(--card-border);
    border-top: 4px solid var(--primary-green);
    box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
}

.dashboard-container > .filter-container,
.dashboard-container > .table-card,
.dashboard-container > .content-card {
    box-shadow: 0 2px 8px rgba(15, 23, 42, 0.035);
}

.filter-container {
    border-left: 4px solid var(--primary-green) !important;
    background: #fff !important;
}

.filter-container form::before {
    content: 'Report Filters';
    display: block;
    grid-column: 1 / -1;
    color: var(--primary-green);
    font-size: 0.7rem;
    font-weight: 700;
    letter-spacing: 0.8px;
    text-transform: uppercase;
    margin-bottom: -4px;
}

.table-card,
.content-card {
    border-top: 3px solid #dbe4dc;
}

.custom-table th,
.print-table th {
    letter-spacing: 0.35px;
}

.custom-table tbody tr:hover {
    background: #f1f7f2;
}

.report-summary-note {
    border-left: 3px solid var(--primary-green);
    background: #f7faf7;
    padding: 10px 12px;
    color: var(--text-muted);
    font-size: 0.8rem;
}

@media print {
    .sidebar-panel,
    .workspace-banner,
    .filter-container,
    .btn,
    .no-print,
    #sidebarToggle {
        display: none !important;
    }
    .main-workspace { margin-left: 0 !important; min-height: 0 !important; }
    .dashboard-container { padding: 0 !important; }
    .table-card, .content-card {
        border: none !important;
        box-shadow: none !important;
        padding: 0 !important;
    }
    .custom-table th,
    .custom-table td {
        border-color: #555 !important;
        color: #000 !important;
    }
    .custom-table thead { display: table-header-group; }
    .custom-table tr { break-inside: avoid; }
    .metric-card, .summary-badge, .badge-id {
        border-radius: 0 !important;
        box-shadow: none !important;
        background: #fff !important;
        color: #000 !important;
    }
}

@include('reports.partials.print-styles')
