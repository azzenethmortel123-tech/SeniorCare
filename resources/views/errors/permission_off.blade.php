<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Turned off · SeniorCare</title>
<style>
    body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 20px; font-family: Arial, Helvetica, sans-serif; background: #f6f3ea; color: #1f2a24; }
    .box { max-width: 460px; text-align: center; background: #fff; border: 1px solid #e3ddcc; border-top: 4px solid #c9a227; border-radius: 12px; padding: 28px 24px; box-shadow: 0 8px 24px rgba(29, 74, 54, .08); }
    .icon { width: 56px; height: 56px; margin: 0 auto 12px; border-radius: 50%; display: grid; place-items: center; background: #fff8e1; color: #8a6d12; font-size: 28px; font-weight: 700; }
    h1 { margin: 0 0 8px; font-size: 1.25rem; color: #1d4a36; }
    p { margin: 0 0 18px; color: #4a5650; line-height: 1.5; }
    a { display: inline-block; padding: 10px 18px; border-radius: 8px; background: #1d4a36; color: #fff; text-decoration: none; font-weight: 600; }
</style>
</head>
<body>
    <div class="box" role="alert">
        <div class="icon" aria-hidden="true">!</div>
        <h1>This action is turned off</h1>
        <p>{{ $message }} Ask the System Admin if you need it.</p>
        <a href="{{ url()->previous() !== url()->current() ? url()->previous() : url('/') }}" target="_top">Go back</a>
    </div>
</body>
</html>
