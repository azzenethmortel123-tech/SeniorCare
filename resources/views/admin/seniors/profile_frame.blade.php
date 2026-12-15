<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $senior->last_name }}, {{ $senior->first_name }} · Senior Profile</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/css/osca-theme.css') }}?v=20261216c">
    <script>
        // Opened on its own (e.g. with the browser's Back button): show it in the masterlist pop-up instead.
        if (window.top === window.self) {
            window.location.replace(@json(\App\Services\SeniorProfileData::masterlistUrl(session('role'), (int) $senior->id)));
        }
    </script>
    <style>
        html, body { background: var(--os-ivory, #F7F3E9); }
        body { padding: 16px; font-family: var(--os-font, Arial, sans-serif); }
        @media (max-width: 576px) { body { padding: 10px; } }
    </style>
</head>
<body class="senior-profile-frame">
    {{-- Shown inside the masterlist pop-up; edit and document actions open as full pages. --}}
    @include('partials.senior_profile', ['frame' => true])

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
