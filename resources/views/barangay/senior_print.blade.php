<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Senior Registration Form - {{ $senior->last_name }}, {{ $senior->first_name }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/css/osca-theme.css') }}?v=20261216a">
    <style>
        body {
            background: #f3f5f2;
            color: #1e2b22;
            font-family: Arial, Helvetica, sans-serif;
        }

        .print-page {
            max-width: 1000px;
            margin: 24px auto;
            padding: 24px;
        }

        .print-toolbar {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 18px;
        }

        .print-header {
            margin-bottom: 20px;
            padding: 20px;
            border: 1px solid #d8cba9;
            border-radius: 12px;
            background: #fffdf7;
        }

        .print-header h1 {
            margin: 0 0 6px;
            color: #183324;
            font-size: 1.55rem;
        }

        .print-header p {
            margin: 0;
            color: #55604f;
        }

        .print-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 8px 24px;
            margin-top: 12px;
            font-size: .9rem;
        }

        .print-footer {
            margin-top: 18px;
            color: #55604f;
            font-size: .75rem;
            text-align: center;
        }

        @media print {
            @page {
                size: A4;
                margin: 12mm;
            }

            body {
                background: #fff;
                print-color-adjust: exact;
                -webkit-print-color-adjust: exact;
            }

            .print-page {
                max-width: none;
                margin: 0;
                padding: 0;
            }

            .print-toolbar {
                display: none !important;
            }

            .print-header,
            .osca-reg-section {
                box-shadow: none !important;
            }

            .osca-reg-section {
                break-inside: avoid;
            }

            .osca-reg-section--documents {
                break-inside: auto;
            }

            a {
                color: #1e2b22 !important;
                text-decoration: none !important;
            }

            .print-footer {
                margin-top: 10mm;
            }
        }
    </style>
</head>
<body>
<main class="print-page">
    <nav class="print-toolbar" aria-label="Print controls">
        <a href="{{ route('barangay.seniors.show', $senior->id) }}" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Back to profile
        </a>
        <button type="button" class="btn btn-sm btn-success" onclick="window.print()">
            <i class="bi bi-printer me-1"></i> Print / Save as PDF
        </button>
    </nav>

    <header class="print-header">
        <h1>OSCA Senior Registration Form</h1>
        <p>Completed registration information · Barangay {{ $barangayName }}</p>
        <div class="print-meta">
            <span><strong>Name:</strong> {{ $senior->last_name }}, {{ $senior->first_name }} {{ $senior->middle_name }}</span>
            <span><strong>OSCA ID:</strong> {{ $senior->osca_id_no ?: 'Not assigned' }}</span>
            <span><strong>Status:</strong> {{ $senior->status ?: 'Pending' }}</span>
            <span><strong>Printed:</strong> {{ now()->format('F d, Y h:i A') }}</span>
        </div>
    </header>

    @include('partials.senior_registration_details', ['senior' => $senior])

    <footer class="print-footer">
        CONFIDENTIAL — For authorized OSCA and Barangay use only.
    </footer>
</main>
</body>
</html>
