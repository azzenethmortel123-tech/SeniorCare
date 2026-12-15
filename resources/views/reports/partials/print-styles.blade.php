@page {
    /* Orientation only, so A4 or Letter can be chosen in the print window. */
    size: {{ str_replace(['A4 ', 'a4 '], '', $printPageSize ?? 'portrait') }};
    margin: 14mm 13mm 20mm;
    @bottom-right {
        content: "Page " counter(page) " of " counter(pages);
        font-family: "Times New Roman", Times, serif;
        font-size: 10pt;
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

    /* ── Formal document look: Times New Roman, plain black-ruled tables, no cards ──
       "html body" outweighs the theme's "html body .table-card" rules in osca-theme.css. */
    html body,
    html body * {
        font-family: "Times New Roman", Times, serif !important;
        letter-spacing: normal !important;
        text-shadow: none !important;
    }

    html body .content-card,
    html body .table-card,
    html body .report-table-card,
    html body .metric-card,
    html body .summary-card,
    html body .card {
        margin: 0 !important;
        padding: 0 !important;
        border: 0 !important;
        border-radius: 0 !important;
        box-shadow: none !important;
        background: #fff !important;
    }

    html body .monthly-section,
    html body .dashboard-container > section {
        margin: 0 0 7mm !important;
    }

    html body h1, html body h2, html body h3,
    html body h4, html body h5, html body h6,
    html body .monthly-heading {
        margin: 0 0 2.5mm !important;
        padding: 0 !important;
        color: #000 !important;
        font-size: 12pt !important;
        font-weight: 700 !important;
        text-transform: none !important;
    }

    html body table,
    html body table.osca-report-table {
        width: 100% !important;
        margin: 0 !important;
        border: 1px solid #000 !important;
        border-collapse: collapse !important;
        font-size: 11pt !important;
    }

    html body table th,
    html body table td,
    html body table.osca-report-table > thead > tr > th,
    html body table.osca-report-table > tbody > tr > td,
    html body table.osca-report-table > tfoot > tr > td,
    html body table.osca-report-table > tfoot > tr > th {
        padding: 1.5mm 2mm !important;
        border: 1px solid #000 !important;
        background: #fff !important;
        box-shadow: none !important;
        color: #000 !important;
        font-size: 11pt !important;
        line-height: 1.3 !important;
    }

    html body table th,
    html body table.osca-report-table > thead > tr > th {
        font-weight: 700 !important;
        text-align: center !important;
        text-transform: none !important;
        vertical-align: middle !important;
    }

    html body table td.text-center.text-muted,
    html body table td .text-muted,
    html body .text-muted,
    html body .text-secondary {
        color: #000 !important;
        font-style: italic;
    }

    html body .print-signature {
        font-size: 11pt !important;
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
