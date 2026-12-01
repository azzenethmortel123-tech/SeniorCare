<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Senior Citizen Registration Document - OSCA</title>
    <style>
        @page {
            margin: 20mm 18mm 24mm;
        }

        body {
            font-family: 'DejaVu Sans', sans-serif;
            color: #000;
            font-size: 11pt;
            line-height: 1.5;
            margin: 0;
            padding: 0;
        }

        /* Official Header Layout */
        .header-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
            border-bottom: 2px solid #000;
            padding-bottom: 10px;
        }

        .header-table td {
            vertical-align: middle;
        }

        .header-logo {
            width: 80px;
            text-align: center;
        }

        .header-text {
            text-align: center;
        }

        .header-text p {
            margin: 2px 0;
            font-size: 9pt;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .header-text h2 {
            margin: 4px 0;
            font-size: 13pt;
            font-weight: bold;
            color: #000;
        }

        .header-text h1 {
            margin: 2px 0;
            font-size: 11pt;
            font-weight: bold;
            color: #000;
        }

        /* Document Title */
        .doc-title {
            text-align: center;
            margin: 25px 0 20px 0;
        }

        .doc-title h3 {
            margin: 0;
            font-size: 14pt;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #000;
        }

        .doc-title span {
            font-size: 9pt;
            color: #000;
            font-style: italic;
        }

        /* Data Section & Grid */
        .section-header {
            background-color: #fff;
            border-bottom: 1px solid #000;
            padding: 6px 10px;
            font-weight: bold;
            font-size: 10pt;
            text-transform: uppercase;
            margin-bottom: 15px;
            color: #000;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 25px;
        }

        .data-table td {
            padding: 8px 10px;
            vertical-align: top;
            border-bottom: 1px solid #777;
        }

        .label {
            width: 30%;
            font-weight: bold;
            color: #000;
            font-size: 9.5pt;
            text-transform: uppercase;
        }

        .value {
            width: 70%;
            color: #000;
            font-size: 10.5pt;
        }

        /* Footer & Signatures */
        .signature-container {
            margin-top: 50px;
            width: 100%;
        }

        .signature-table {
            width: 100%;
            border-collapse: collapse;
        }

        .signature-table td {
            width: 50%;
            text-align: center;
            vertical-align: bottom;
            padding: 0 20px;
        }

        .signature-line {
            border-bottom: 1px solid #000;
            margin-bottom: 5px;
            height: 40px;
        }

        .signatory-name {
            font-weight: bold;
            font-size: 10pt;
            text-transform: uppercase;
        }

        .signatory-title {
            font-size: 8.5pt;
            color: #000;
        }

        .doc-footer {
            margin-top: 40px;
            padding-top: 10px;
            border-top: 1px solid #777;
            text-align: space-between;
            font-size: 8pt;
            color: #000;
        }
    </style>
</head>
<body>

    <!-- Official Header -->
    <table class="header-table">
        <tr>
            <td class="header-logo">
                <!-- Replace src with local path or base64 image if using DomPDF -->
                <img src="{{ public_path('images/osca-logo.png') }}" alt="OSCA Logo" style="width: 70px; height: auto;" onerror="this.style.display='none'">
            </td>
            <td class="header-text">
                <p>Republic of the Philippines</p>
                <p>Province of Oriental Mindoro</p>
                <h2>MUNICIPALITY OF BANSUD</h2>
                <h1>OFFICE FOR SENIOR CITIZENS AFFAIRS (OSCA)</h1>
            </td>
            <td class="header-logo">
                <img src="{{ public_path('images/bansud-logo.png') }}" alt="Municipality Logo" style="width: 70px; height: auto;" onerror="this.style.display='none'">
            </td>
        </tr>
    </table>

    <!-- Title -->
    <div class="doc-title">
        <h3>Senior Citizen Registration Profile</h3>
        <span>Official Government Information Sheet</span>
    </div>

    <!-- Personal Details Section -->
    <div class="section-header">I. Personal Information</div>

    <table class="data-table">
        <tr>
            <td class="label">OSCA ID Number</td>
            <td class="value"><strong>{{ $senior->osca_id_no ?? 'N/A' }}</strong></td>
        </tr>
        <tr>
            <td class="label">Full Name</td>
            <td class="value"><strong>{{ $senior->last_name }}</strong>, {{ $senior->first_name }} {{ $senior->middle_name }}</td>
        </tr>
        <tr>
            <td class="label">Date of Birth</td>
            <td class="value">{{ \Carbon\Carbon::parse($senior->birthdate)->format('F d, Y') }}</td>
        </tr>
        <tr>
            <td class="label">Age</td>
            <td class="value">{{ $senior->age }} years old</td>
        </tr>
        <tr>
            <td class="label">Place of Birth</td>
            <td class="value">{{ $senior->birthplace ?? 'N/A' }}</td>
        </tr>
        <tr>
            <td class="label">Sex / Gender</td>
            <td class="value">{{ ucfirst($senior->gender) }}</td>
        </tr>
        <tr>
            <td class="label">Civil Status</td>
            <td class="value">{{ ucfirst($senior->civil_status) }}</td>
        </tr>
        <tr>
            <td class="label">Barangay Residence</td>
            <td class="value">{{ $senior->barangay ?? 'N/A' }}, Bansud, Oriental Mindoro</td>
        </tr>
    </table>

    <!-- Certification / Signatures -->
    <div class="signature-container">
        <table class="signature-table">
            <tr>
                <td>
                    <div class="signature-line"></div>
                    <div class="signatory-name">{{ $senior->first_name }} {{ $senior->last_name }}</div>
                    <div class="signatory-title">Signature / Thumbmark of Senior Citizen</div>
                </td>
                <td>
                    <div class="signature-line"></div>
                    <div class="signatory-name">OSCA Officer / Authorized Representative</div>
                    <div class="signatory-title">Attesting Officer</div>
                </td>
            </tr>
        </table>
    </div>

    <!-- Document Footer / Metadata -->
    <table style="width: 100%; margin-top: 40px; border-top: 1px solid #777; padding-top: 8px; font-size: 8pt; color: #000;">
        <tr>
            <td style="text-align: left;">
                System Generated via <strong>OSCA SeniorCare System</strong>
            </td>
            <td style="text-align: right;">
                Date Generated: {{ now()->format('F d, Y h:i A') }}
            </td>
        </tr>
    </table>

</body>
</html>
