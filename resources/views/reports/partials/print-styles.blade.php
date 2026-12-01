@page {
    size: {{ $printPageSize ?? 'A4 portrait' }};
    margin: 14mm 13mm 20mm;
    @bottom-right {
        content: "Page " counter(page);
        font-family: Arial, Helvetica, sans-serif;
        font-size: 8pt;
        color: #000;
    }
}

.print-document-header,
.print-document-footer {
    display: none;
}

@media print {
    html,
    body {
        background: #fff !important;
        color: #000 !important;
        font-family: Arial, Helvetica, sans-serif !important;
        font-size: 10pt !important;
        overflow: visible !important;
        -webkit-print-color-adjust: economy !important;
        print-color-adjust: economy !important;
    }

    .print-document-header {
        display: block !important;
        margin: 0 0 12mm;
        padding: 0 0 4mm;
        border-bottom: 1px solid #000;
        text-align: center;
        color: #000 !important;
        break-after: avoid-page;
    }

    .print-document-header p {
        margin: 0 0 1mm;
        font-size: 9pt;
    }

    .print-document-header .print-document-office {
        margin-top: 2mm;
        font-weight: 700;
        text-transform: uppercase;
    }

    .print-document-header h1 {
        margin: 4mm 0 1mm;
        font-size: 14pt;
        font-weight: 700;
        text-transform: uppercase;
    }

    .print-document-header .print-document-period,
    .print-document-header .print-document-generated {
        font-size: 9pt;
    }

    .print-document-footer {
        display: flex !important;
        justify-content: space-between;
        gap: 20mm;
        margin-top: 18mm;
        break-inside: avoid;
        color: #000 !important;
    }

    .print-signature {
        width: 42%;
        min-height: 18mm;
        margin-top: 12mm;
        padding-top: 2mm;
        border-top: 1px solid #000;
        text-align: center;
        font-size: 9pt;
    }

    .print-page-content,
    .official-document,
    .document {
        max-width: none !important;
        margin: 0 !important;
        padding: 0 !important;
        border: 0 !important;
        box-shadow: none !important;
    }

    .alert,
    .metric-card,
    .summary-card,
    .summary-box,
    .summary-section,
    .stat-mini,
    .report-card,
    .report-table-card,
    .table-card,
    .content-card {
        border: 0 !important;
        border-radius: 0 !important;
        box-shadow: none !important;
        background: #fff !important;
        color: #000 !important;
    }

    .metric-card,
    .summary-card,
    .stat-mini {
        padding: 2mm !important;
    }

    .table-responsive,
    .table-responsive-md,
    .overflow-auto {
        overflow: visible !important;
    }

    table {
        width: 100%;
        border-collapse: collapse;
    }

    .custom-table,
    .report-table {
        table-layout: auto !important;
        font-size: 8pt !important;
    }

    .custom-table th,
    .custom-table td,
    .report-table th,
    .report-table td {
        padding: 4px !important;
        font-size: 8pt !important;
        white-space: normal !important;
        overflow-wrap: anywhere;
    }

    thead {
        display: table-header-group;
    }

    tfoot {
        display: table-footer-group;
    }

    tr,
    img,
    figure {
        break-inside: avoid;
    }

    h1,
    h2,
    h3,
    h4,
    h5,
    h6 {
        break-after: avoid-page;
        color: #000 !important;
    }

    th,
    td {
        color: #000 !important;
        background: #fff !important;
        border-color: #555 !important;
        overflow-wrap: anywhere;
    }

    .badge,
    .summary-badge,
    .badge-id {
        padding: 0 !important;
        border: 0 !important;
        border-radius: 0 !important;
        background: transparent !important;
        color: #000 !important;
        font: inherit !important;
        white-space: normal !important;
    }

    .status-claimed,
    .status-pending {
        color: #000 !important;
        font-weight: 400 !important;
    }

    .legend-row .dot {
        display: none !important;
    }

    .no-print,
    .d-print-none,
    .sidebar-panel,
    .sidebar-toggle-btn,
    .sidebar-backdrop,
    .workspace-banner,
    .filter-container,
    .filter-bar,
    .filter-box,
    .print-actions,
    .btn,
    button,
    .filter-container form,
    .filter-bar form,
    .filter-box form,
    .admin-floating-chat,
    [id*="floatingChat"] {
        display: none !important;
    }
}
