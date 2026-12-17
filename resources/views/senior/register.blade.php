<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Senior Citizen Registration - OSCA Bansud</title>
    <link rel="icon" type="image/png" href="{{ osca_logo() }}">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Atkinson+Hyperlegible:ital,wght@0,400;0,700;1,400&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/mobile-responsive.css">

<style>
:root {
  --primary-green: var(--os-forest-2, #225026);
  --dark-green: var(--os-forest, #17381a);
  --dark-green-2: #122d17;
  --accent-gold: var(--os-amber, #f4d03f);
  --light-bg: #f3f6f3;
  --soft-green: var(--os-forest-soft, #edf5ee);
  --border-color: var(--os-beige, #dfe7e3);
  --text-dark: var(--os-text, #1e293b);
  --text-muted: var(--os-text-2, #64748b);
}
body {
  background: linear-gradient(180deg, var(--os-forest-soft, #edf5ee) 0%, #f5f7f6 100%);
  font-family: 'Atkinson Hyperlegible', Arial, sans-serif;
  color: var(--text-dark);
}
.page-hero {
  max-width: 920px;
  margin: 24px auto 18px;
  padding: 18px 22px 16px;
  background: linear-gradient(135deg, var(--dark-green) 0%, var(--primary-green) 100%);
  border: 1px solid rgba(255,255,255,0.08);
  border-radius: 10px;
  box-shadow: 0 16px 30px rgba(23,56,26,0.12);
  color: #fff;
}
.page-hero-badge {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 6px 10px;
  border-radius: 6px;
  background: rgba(255,255,255,0.12);
  border: 1px solid rgba(255,255,255,0.14);
  font-size: .78rem;
  font-weight: 700;
  letter-spacing: 0.08em;
  text-transform: uppercase;
}
.page-hero h2 {
  margin: 12px 0 6px;
  font-size: clamp(1.8rem, 3vw, 2.2rem);
  font-weight: 800;
  letter-spacing: -0.03em;
}
.page-hero p {
  margin: 0;
  color: rgba(255,255,255,0.8);
  font-size: 0.95rem;
}
.form-container {
  max-width: 920px; margin: 0 auto 30px; background: #fff; padding: 35px 40px;
  border-radius: 10px; box-shadow: 0 12px 26px rgba(15,23,42,0.06); border-top: 4px solid var(--accent-gold);
  border: 1px solid var(--border-color);
}
.form-container { max-width: 900px; padding: 24px 28px; }
.form-header-title { color: var(--dark-green); font-size: 1.8rem; font-weight: 800; margin-bottom: 4px; }
.subtitle { font-size: 0.95rem; color: var(--text-muted); margin-bottom: 25px; }

/* Progress */
.progress-wrapper { margin-bottom: 20px; }
.progress-bar-bg {
  height: 8px; background: var(--os-beige, #e2e8f0); border-radius: 6px; overflow: hidden; margin-bottom: 10px;
}
.progress-bar-fill {
  height: 100%; background: linear-gradient(90deg, var(--primary-green), #2d6a32);
  border-radius: 6px; transition: width 0.35s ease;
}
.step-indicator {
  display: flex; justify-content: space-between; font-size: 0.78rem; color: var(--os-text-2, #64748b); font-weight: 600;
}
.step-indicator .current { color: var(--primary-green); }

/* Steps */
.form-step { display: none; animation: fadeIn 0.3s ease; }
.form-step.active { display: block; }
@keyframes fadeIn {
  from { opacity: 0; transform: translateY(8px); }
  to { opacity: 1; transform: translateY(0); }
}

.section-title {
  color: var(--primary-green); border-bottom: 2px solid var(--os-beige, #e2e8f0); padding-bottom: 8px;
    margin-top: 6px; margin-bottom: 12px; font-size: 1.1rem; font-weight: 700;
  display: flex; align-items: center; gap: 10px;
}
.section-title::before {
  content: ""; width: 4px; height: 18px; background: var(--accent-gold); border-radius: 2px; display: inline-block;
}
.form-group { margin-bottom: 11px; }
.form-group label { display: block; font-size: 0.88rem; font-weight: 700; margin-bottom: 6px; color: var(--os-text-soft, #334155); }
.required-mark { color: var(--os-danger, #dc2626); font-weight: 800; }
.camera-countdown { position: absolute; inset: 0; display: grid; place-items: center; color: #fff; font-size: 4.5rem; font-weight: 800; text-shadow: 0 2px 10px rgba(0, 0, 0, .7); pointer-events: none; z-index: 5; }
.field-error { color: var(--os-danger, #dc2626); font-size: 0.86rem; margin-top: 5px; }
.grid-2 { display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 12px; }
.grid-3 { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 12px; }
input[type="text"], input[type="password"], input[type="email"], input[type="number"], input[type="date"], select {
  width: 100%; padding: 10px 14px; border: 1px solid var(--border-color); border-radius: 6px;
  font-size: 0.95rem; box-sizing: border-box; background: #fff;
}
.password-input-wrap { display: flex; }
.password-input-wrap input { min-width: 0; border-top-right-radius: 0; border-bottom-right-radius: 0; }
.password-toggle {
  flex: 0 0 44px;
  border: 1px solid var(--border-color);
  border-left: 0;
  border-radius: 0 8px 8px 0;
  background: var(--os-ivory-2, #f8fafc);
  color: var(--os-text-soft, #334155);
  cursor: pointer;
}
.password-toggle:focus-visible { outline: 3px solid rgba(34,80,38,.25); outline-offset: 2px; }
.field-match { margin-top: 5px; color: #166534; font-size: .8rem; }
input:focus, select:focus {
  border-color: var(--primary-green); outline: none; box-shadow: 0 0 0 3px rgba(34,80,38,0.15);
}
input[type="radio"], input[type="checkbox"] { transform: scale(1.1); margin-right: 8px; accent-color: var(--primary-green); }
.radio-label, .checkbox-label {
  font-size: 0.92rem !important; font-weight: 500 !important; display: inline-flex; align-items: center;
  margin-right: 16px; cursor: pointer; color: var(--text-dark) !important;
}
.yesno-list { overflow: hidden; border: 1px solid var(--border-color); border-radius: 12px; background: #fff; }
.yesno-row, .yesno-sub { display: flex; flex-wrap: wrap; gap: 10px 16px; align-items: center; justify-content: space-between; padding: 14px 16px; }
.yesno-row + .yesno-row, .yesno-sub + .yesno-row { border-top: 1px solid var(--border-color); }
.yesno-sub { background: var(--soft-green); border-top: 1px dashed var(--border-color); }
.yesno-question { color: var(--text-dark); font-size: .95rem; font-weight: 600; }
.yesno-options { display: flex; flex-wrap: wrap; gap: 8px; }
.yesno-input { position: absolute; opacity: 0; pointer-events: none; }
.yesno-pill {
  display: inline-flex; gap: 6px; align-items: center; min-width: 92px; min-height: 42px; justify-content: center;
  margin: 0; padding: 8px 16px; border: 1.5px solid var(--border-color); border-radius: 999px; background: #fff;
  color: var(--text-dark); font-size: .92rem !important; font-weight: 700 !important; cursor: pointer;
  transition: background .15s ease, border-color .15s ease, color .15s ease;
}
.yesno-pill:hover { border-color: var(--primary-green); }
.yesno-input:checked + .yesno-pill { border-color: var(--primary-green); background: var(--primary-green); color: #fff !important; }
.yesno-input:focus-visible + .yesno-pill { outline: 3px solid var(--accent-gold); outline-offset: 2px; }
.yesno-input.is-invalid + .yesno-pill, .yesno-input.is-invalid ~ .yesno-pill { border-color: var(--os-danger, #dc2626); }
@media (max-width: 575.98px) { .yesno-options, .yesno-pill { width: 100%; } .yesno-pill { flex: 1 1 0; min-width: 0; } }
.disabled-row { color: var(--os-text-3, #94a3b8); background: var(--os-ivory-2, #f8fafc); }
.disabled-row input[type="radio"] { cursor: not-allowed; opacity: 0.4; }
.layout-table {
  width: 100%; border-collapse: separate; border-spacing: 0; margin: 10px 0 22px;
  border: 1px solid var(--os-beige, #e2e8f0); border-radius: 10px; overflow: hidden;
}
.layout-table th {
  color: var(--dark-green); padding: 12px 14px; font-size: 0.88rem; font-weight: 700;
  background: var(--os-ivory, #f1f5f9); border-bottom: 1px solid var(--os-beige, #e2e8f0);
}
.layout-table td { padding: 12px 14px; border-bottom: 1px solid var(--os-ivory, #f1f5f9); font-size: 0.92rem; vertical-align: middle; }
.layout-table tr:last-child td { border-bottom: none; }
.cert-box {
  background: #fefce8; border: 1px solid #fde68a; border-radius: 8px; padding: 16px 18px; margin-top: 10px;
}

/* Navigation buttons */
.step-nav {
  display: flex; justify-content: space-between; gap: 12px; margin-top: 32px; padding-top: 20px;
  border-top: 1px solid var(--os-beige, #e2e8f0);
}
.btn-nav {
  padding: 12px 24px; border-radius: 8px; font-weight: 700; font-size: 0.95rem;
  border: none; cursor: pointer; transition: all 0.2s;
}
.btn-prev {
  background: var(--os-ivory, #f1f5f9); color: var(--os-text-soft, #475569);
}
.btn-prev:hover { background: var(--os-beige, #e2e8f0); }
.btn-next, .btn-submit {
  background: linear-gradient(135deg, var(--primary-green) 0%, var(--dark-green) 100%);
  color: #fff;
  box-shadow: 0 6px 18px rgba(34, 80, 38, 0.18);
}
.btn-next:hover, .btn-submit:hover { background: linear-gradient(135deg, var(--dark-green) 0%, #0f2f14 100%); }
.btn-submit { width: 100%; padding: 14px 28px; font-size: 1.05rem; margin-top: 10px; }

/* Summary */
.summary-section {
  background: var(--os-ivory-2, #f8fafc); border: 1px solid var(--os-beige, #e2e8f0); border-radius: 8px;
  padding: 16px 18px; margin-bottom: 16px;
}
.summary-section h4 {
  color: var(--primary-green); font-size: 1rem; font-weight: 700; margin-bottom: 12px;
  display: flex; justify-content: space-between; align-items: center;
}
.summary-section h4 button {
  font-size: 0.78rem; padding: 4px 10px; border-radius: 6px;
  background: var(--os-beige, #e2e8f0); border: none; color: var(--os-text-soft, #334155); cursor: pointer; font-weight: 600;
}
.summary-section h4 button:hover { background: var(--os-border-strong, #cbd5e1); }
.summary-row {
  display: grid; grid-template-columns: 160px 1fr; gap: 8px;
  padding: 5px 0; font-size: 0.9rem; border-bottom: 1px dashed var(--os-beige, #e2e8f0);
}
.summary-row:last-child { border-bottom: none; }
.summary-label { color: var(--os-text-2, #64748b); font-weight: 600; }
.summary-value { color: var(--os-text, #1e293b); font-weight: 500; }

/* Photo / Camera */
.photo-upload-box {
  background: var(--os-ivory-2, #f8fafc); border: 1px solid var(--border-color); border-radius: 12px; padding: 18px;
}
.photo-tabs { display: flex; gap: 8px; margin-bottom: 14px; }
.photo-tab {
  flex: 1; padding: 9px 12px; border: 1px solid var(--border-color); background: #fff;
  border-radius: 8px; font-weight: 700; font-size: 0.88rem; color: var(--os-text-soft, #475569); cursor: pointer;
}
.photo-tab.active { background: var(--primary-green); color: #fff; border-color: var(--primary-green); }
.camera-frame {
  position: relative; width: 100%; max-width: 360px; aspect-ratio: 4/3; margin: 0 auto;
  background: var(--os-text, #0f172a); border-radius: 12px; overflow: hidden;
}
.camera-frame video {
  width: 100%; height: 100%; object-fit: cover; transform: scaleX(-1);
}
.face-guide-oval {
  position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%);
  width: 62%; height: 82%; border: 3px dashed var(--accent-gold); border-radius: 50% / 45%;
  pointer-events: none; box-shadow: 0 0 0 1000px rgba(0,0,0,0.35);
}
.camera-hint {
  position: absolute; bottom: 8px; left: 0; right: 0; text-align: center;
  color: #fff; font-size: 0.78rem; font-weight: 600; text-shadow: 0 1px 3px rgba(0,0,0,0.8);
}
.camera-controls { display: flex; justify-content: center; gap: 10px; margin-top: 14px; flex-wrap: wrap; }
.btn-cam {
  border: none; border-radius: 8px; padding: 9px 16px; font-weight: 700; font-size: 0.88rem; color: #fff;
}
.btn-cam-start, .btn-cam-capture { background: var(--primary-green); }
.btn-cam-start:hover, .btn-cam-capture:hover { background: var(--dark-green); }
.btn-cam-retake { background: var(--os-text-2, #64748b); }
.btn-cam-retake:hover { background: var(--os-text-soft, #475569); }
#photoPreviewImg {
  max-width: 220px; border-radius: 12px; border: 3px solid var(--accent-gold);
}

@media (max-width: 600px) {
  .form-container { padding: 24px 18px; margin: 15px; }
  .summary-row { grid-template-columns: 1fr; }
}

/* Keep the registration form aligned with the public OSCA pages. */
body {
    min-height: 100vh;
    padding: 0;
    background: linear-gradient(180deg, var(--os-ivory-2, #f7faf7) 0%, var(--os-forest-soft, #eef5ef) 100%);
    font-family: 'Atkinson Hyperlegible', Arial, sans-serif;
    color: var(--os-text, #0f172a);
}

main {
    display: block;
    width: 100%;
    max-width: none;
    margin: 0 auto;
    overflow: visible;
    background: transparent;
    border: 0;
    border-radius: 0;
    box-shadow: none;
}

.page-hero {
    position: relative;
    display: flex;
    width: min(1040px, calc(100% - 32px));
    max-width: 1040px;
    flex-direction: column;
    align-items: center;
    margin: 26px auto 18px;
    padding: 34px 24px 28px;
    border: 1px solid var(--os-beige, #dfe7e3);
    border-radius: 14px;
    background: linear-gradient(180deg, #fff 0%, var(--os-forest-soft, #f1f7f2) 100%);
    box-shadow: 0 10px 24px rgba(15, 23, 42, .04);
    color: var(--os-text, #0f172a);
    text-align: center;
}

.registration-back {
    position: absolute;
    top: 14px;
    right: 18px;
    display: inline-flex;
    align-items: center;
    gap: 5px;
    color: var(--os-text-soft, #475569);
    font-size: .8rem;
    font-weight: 600;
    text-decoration: none;
}

.registration-back:hover { color: var(--os-forest-2, #225026); }

.page-hero-badge {
    width: fit-content;
    padding: .5rem .8rem;
    border: 1px solid rgba(34, 80, 38, .18);
    border-radius: 999px;
    background: var(--os-forest-soft, #eaf5ec);
    color: var(--os-forest, #17381a);
    font-size: .75rem;
    font-weight: 700;
}

.page-hero h2 {
    margin: .7rem 0 .35rem;
    color: var(--os-text, #0f172a);
    font-size: clamp(1.7rem, 3.5vw, 2.3rem);
    font-weight: 800;
    letter-spacing: -.03em;
}

.page-hero p {
    max-width: 560px;
    color: var(--os-text-soft, #475569);
    font-size: .95rem;
    line-height: 1.6;
}

.form-container {
    width: min(1040px, calc(100% - 32px));
    max-width: 1040px;
    margin: 0 auto 36px;
    padding: 28px 32px 32px;
    border: 1px solid var(--os-beige, #dfe7e3);
    border-top: 4px solid var(--os-amber, #f4d03f);
    border-radius: 16px;
    background: #fff;
    box-shadow: 0 10px 24px rgba(15, 23, 42, .05);
}

.form-header-title {
    margin-bottom: 4px;
    color: var(--os-forest, #17381a);
    font-size: 1.45rem;
    font-weight: 800;
    letter-spacing: -.02em;
}

.subtitle {
    margin-bottom: 20px;
    color: var(--os-text-soft, #475569);
    font-size: .9rem;
}

.progress-wrapper {
    margin: 18px 0 26px;
    padding: 14px 16px 12px;
    border: 1px solid var(--os-beige, #dfe7e3);
    border-radius: 10px;
    background: var(--os-ivory-2, #f8faf9);
}

.progress-bar-bg {
    display: block;
    height: 6px;
    margin-bottom: 11px;
    border-radius: 999px;
    background: #e5ebe6;
}

.progress-bar-fill {
    border-radius: 999px;
    background: linear-gradient(90deg, var(--os-forest-2, #225026), #2d6a32);
}

.step-status {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    color: var(--os-text-soft, #475569);
    font-size: .8rem;
    font-weight: 600;
}

.step-status #stepText,
.step-status #stepName {
    color: var(--os-forest, #17381a);
    font-weight: 700;
}

.step-status #stepName { text-align: right; }

.section-title {
    margin: 6px 0 16px;
    padding-bottom: 10px;
    border-bottom: 1px solid #e3eae4;
    color: var(--os-forest, #17381a);
    font-size: 1.2rem;
    font-weight: 800;
}

.section-title::before {
    width: 4px;
    height: 20px;
    border-radius: 999px;
    background: var(--os-amber, #f4d03f);
}

.form-group label {
    color: var(--os-text-soft, #334155);
    font-weight: 650;
}

input[type="text"],
input[type="password"],
input[type="email"],
input[type="number"],
input[type="date"],
input[type="file"],
textarea,
select {
    min-height: 44px;
    border: 1px solid #d5dfd6;
    border-radius: 8px;
    background-color: #fff;
    color: var(--os-text, #1e293b);
    font-size: .92rem;
    transition: border-color .15s ease, box-shadow .15s ease;
}

input[type="file"] { padding: 8px 12px; }

input:focus,
textarea:focus,
select:focus {
    border-color: var(--os-forest-2, #225026);
    outline: none;
    box-shadow: 0 0 0 3px rgba(34, 80, 38, .12);
}

.form-control:focus,
.form-select:focus {
    border-color: var(--os-forest-2, #225026);
    box-shadow: 0 0 0 3px rgba(34, 80, 38, .12);
}

.step-nav {
    margin-top: 26px;
    padding-top: 18px;
    border-top: 1px solid #e3eae4;
}

.btn-nav {
    min-height: 44px;
    padding: 10px 20px;
    border-radius: 7px;
    font-size: .9rem;
    font-weight: 700;
}

.btn-prev {
    border: 1px solid #d5dfd6;
    background: #fff;
    color: var(--os-text-soft, #475569);
}

.btn-prev:hover {
    border-color: var(--os-forest-2, #225026);
    background: var(--os-forest-soft, #eaf5ec);
    color: var(--os-forest, #17381a);
}

.btn-next,
.btn-submit,
.photo-tab.active,
.btn-cam-start,
.btn-cam-capture {
    background: var(--os-forest-2, #225026);
    color: #fff;
}

.btn-next:hover,
.btn-submit:hover,
.btn-cam-start:hover,
.btn-cam-capture:hover {
    background: var(--os-forest, #17381a);
    color: #fff;
}

.btn-submit {
    min-height: 48px;
    border-radius: 7px;
    font-size: .95rem;
}

.summary-section,
.photo-upload-box {
    border: 1px solid var(--os-beige, #dfe7e3);
    border-radius: 12px;
    background: var(--os-ivory-2, #f8faf9);
}

.summary-section h4 { color: var(--os-forest-2, #225026); }

.summary-section h4 button {
    border: 1px solid #d5dfd6;
    background: #fff;
    color: var(--os-forest-2, #225026);
}

.summary-section h4 button:hover { background: var(--os-forest-soft, #eaf5ec); }

.summary-row { border-bottom-color: #e3eae4; }
.summary-label { color: var(--os-text-soft, #475569); }
.summary-value { color: var(--os-text, #1e293b); }

.photo-tab {
    border-color: #d5dfd6;
    border-radius: 7px;
}

.photo-tab.active { border-color: var(--os-forest-2, #225026); }

.btn-cam {
    border-radius: 7px;
    font-size: .85rem;
}

.btn-cam-retake { background: var(--os-text-2, #64748b); }
.btn-cam-retake:hover { background: var(--os-text-soft, #475569); }

.cert-box {
    border: 1px solid #f8e7b0;
    border-left: 4px solid var(--os-amber, #f4d03f);
    border-radius: 10px;
    background: #fff9eb;
}

#photoPreviewImg { border-color: var(--os-amber, #f4d03f); }

body > main > .alert,
body > main > .modal {
    width: min(1040px, calc(100% - 32px));
    margin-right: auto;
    margin-left: auto;
}

@media (max-width: 900px) {
    .page-hero,
    .form-container {
        width: min(100% - 24px, 720px);
    }

    .form-container { padding: 24px; }
}

@media (max-width: 520px) {
    .page-hero {
        width: 100%;
        margin: 0 auto 14px;
        padding: 42px 18px 22px;
        border-width: 0 0 1px;
        border-radius: 0;
        box-shadow: none;
    }

    .registration-back { top: 12px; right: 14px; }

    .form-container {
        width: calc(100% - 20px);
        margin-bottom: 22px;
        padding: 20px 16px;
        border-radius: 12px;
    }

    .form-header-title { font-size: 1.3rem; }
    .section-title { font-size: 1.08rem; }
    .step-status { font-size: .78rem; }
    .summary-row { grid-template-columns: 1fr; }
}

body {
    min-height: 100vh;
    display: flex;
    align-items: flex-start;
    justify-content: center;
    padding: 24px 16px;
    background: #dcefe0 url('{{ \App\Services\SystemSettingsService::landingHeroUrl() }}') center center / cover no-repeat fixed;
    color: var(--os-text, #1e293b);
    font-family: 'Atkinson Hyperlegible', Arial, sans-serif;
}

.auth-shell {
    display: block;
    width: min(820px, 100%);
    margin: auto;
    overflow: hidden;
    border: 1px solid var(--os-border-strong, #c9dfcd);
    border-radius: 8px;
    background: #edf7ef;
    box-shadow: 0 14px 32px rgba(28, 72, 37, 0.24);
}

.brand-panel {
    display: flex;
    flex-direction: column;
    justify-content: center;
    padding: 24px 28px 8px;
    border: 0;
    background: #dcefe0;
    color: #234d2c;
    text-align: center;
}

.brand-panel-top {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 10px;
}

.panel-badge {
    display: inline-flex;
    align-items: center;
    padding: 5px 10px;
    border: 1px solid var(--os-border-strong, #c9dfcd);
    border-radius: 999px;
    background: var(--os-ivory-2, #f7fcf8);
    color: #477b50;
    font-size: .78rem;
}

.brand-header {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
}

.brand-mark {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 52px;
    height: 52px;
    border: 1px solid #b9d6bd;
    border-radius: 50%;
    background: var(--os-ivory-2, #f7fcf8);
    color: #4d8b58;
    font-size: 1.45rem;
}

.brand-mark img {
    width: 100%;
    height: 100%;
    border-radius: inherit;
    object-fit: contain;
}

.brand-header h1 {
    color: #234d2c;
    font-size: 1.45rem;
    letter-spacing: .02em;
}

.brand-eyebrow {
    color: #5b8062;
    font-size: .78rem;
}

.login-panel {
    padding: 10px 28px 26px;
    background: #edf7ef;
}

.panel-topbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 16px;
}

.panel-tag {
    display: inline-flex;
    align-items: center;
    padding: 5px 9px;
    border: 1px solid var(--os-border-strong, #c9dfcd);
    background: var(--os-ivory-2, #f7fcf8);
    color: #477b50;
    font-size: .78rem;
}

.ghost-link,
.registration-back,
.back-home {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    color: #607a65;
    font-size: .8rem;
    font-weight: 600;
    text-decoration: none;
}

.ghost-link:hover,
.registration-back:hover,
.back-home:hover {
    color: #3f7649;
}

.login-header {
    margin-bottom: 16px;
}

.login-header h2 {
    margin: 0 0 5px;
    color: #234d2c;
    font-size: 1.45rem;
    font-weight: 800;
}

.login-header p,
.subtitle {
    color: #6b8170;
    font-size: .82rem;
}

.form-container {
    width: 100%;
    max-width: none;
    margin: 0;
    padding: 0;
    border: 0;
    border-radius: 0;
    background: transparent;
    box-shadow: none;
}

.form-header-title,
.page-hero,
.registration-back {
    display: none;
}

.subtitle {
    margin-bottom: 16px;
}

.progress-wrapper {
    margin: 16px 0 20px;
    padding: 12px 14px;
    border: 1px solid var(--os-border-strong, #c9dfcd);
    border-radius: 8px;
    background: var(--os-ivory-2, #f7fcf8);
}

.progress-bar-bg {
    height: 6px;
    background: #dce9de;
}

.progress-bar-fill {
    background: #4d8b58;
}

.step-status,
.step-status #stepText,
.step-status #stepName {
    color: #46664c;
    font-size: .76rem;
}

.section-title {
    color: #234d2c;
    font-size: 1.05rem;
}

.section-title::before {
    background: var(--os-amber, #f4d03f);
}

.form-group label {
    color: #46664c;
    font-size: .78rem;
}

input[type="text"],
input[type="password"],
input[type="email"],
input[type="number"],
input[type="date"],
input[type="file"],
textarea,
select {
    min-height: 40px;
    border-color: var(--os-border-strong, #c9dfcd);
    border-radius: 8px;
    font-size: .84rem;
}

input[type="file"] {
    padding: 7px 10px;
}

.step-nav {
    margin-top: 20px;
    padding-top: 14px;
    border-top-color: var(--os-border-strong, #c9dfcd);
}

.btn-nav {
    min-height: 40px;
    padding: 8px 16px;
    border-radius: 8px;
    font-size: .84rem;
}

.btn-next,
.btn-submit,
.photo-tab.active,
.btn-cam-start,
.btn-cam-capture {
    background: #4d8b58;
}

.btn-next:hover,
.btn-submit:hover,
.btn-cam-start:hover,
.btn-cam-capture:hover {
    background: #3f7649;
}

.summary-section,
.photo-upload-box {
    border-color: var(--os-border-strong, #c9dfcd);
    border-radius: 8px;
    background: var(--os-ivory-2, #f7fcf8);
}

.cert-box {
    border-color: #e5d994;
    border-left-color: var(--os-amber, #f4d03f);
    border-radius: 8px;
    background: #fffdf2;
}

.alert-custom {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    padding: 9px 11px;
    border: 1px solid #fecaca;
    border-radius: 8px;
    background: var(--os-danger-soft, #fef2f2);
    color: var(--os-danger, #b91c1c);
    margin-bottom: 14px;
    font-size: .8rem;
}

.is-invalid {
    border-color: var(--os-danger, #dc2626) !important;
}

.field-error {
    font-size: .8rem;
}

.form-step[hidden] {
    display: none !important;
}

.verification-loading::before {
    content: "";
    display: inline-block;
    width: 0.85rem;
    height: 0.85rem;
    margin-right: 0.4rem;
    vertical-align: -0.1rem;
    border: 2px solid currentColor;
    border-right-color: transparent;
    border-radius: 50%;
    animation: verification-spin 0.7s linear infinite;
}

@keyframes verification-spin {
    to { transform: rotate(360deg); }
}

@media (max-width: 520px) {
    body {
        padding: 12px;
    }

    .auth-shell {
        width: 100%;
    }

    .brand-panel {
        padding: 20px 22px 6px;
    }

    .login-panel {
        padding: 8px 22px 20px;
    }

    .brand-mark {
        width: 46px;
        height: 46px;
        font-size: 1.3rem;
    }

    .panel-topbar {
        gap: 10px;
    }

    .brand-header h1,
    .login-header h2 {
        font-size: 1.3rem;
    }

    .form-container {
        padding: 0;
    }

    .grid-2,
    .grid-3 {
        grid-template-columns: 1fr;
    }

    .step-status {
        align-items: flex-start;
        font-size: .78rem;
    }
}
/* ---- Layout: stepper, type bar and one card per section ---- */
.reg-stepper { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; margin: 0 0 14px; padding: 0; list-style: none; counter-reset: none; }
.reg-stepper li { display: flex; flex-direction: column; align-items: center; gap: 6px; position: relative; color: var(--text-muted); text-align: center; }
.reg-stepper li::before { content: ""; position: absolute; top: 15px; left: calc(-50% + 18px); right: calc(50% + 18px); height: 3px; border-radius: 2px; background: var(--border-color); }
.reg-stepper li:first-child::before { display: none; }
.reg-stepper li span { position: relative; z-index: 1; display: grid; width: 32px; height: 32px; place-items: center; border: 2px solid var(--border-color); border-radius: 50%; background: #fff; font-weight: 700; font-size: .9rem; }
.reg-stepper li small { font-size: .78rem; font-weight: 600; line-height: 1.2; }
.reg-stepper li.done span { border-color: var(--primary-green); background: var(--soft-green); color: var(--primary-green); }
.reg-stepper li.done::before, .reg-stepper li.current::before { background: var(--primary-green); }
.reg-stepper li.current span { border-color: var(--primary-green); background: var(--primary-green); color: #fff; }
.reg-stepper li.current small { color: var(--primary-green); }
.reg-stepper + .progress-wrapper { display: none; }
.reg-type-bar { display: flex; flex-wrap: wrap; gap: 6px 12px; align-items: center; justify-content: space-between; margin-bottom: 14px; padding: 10px 14px; border: 1px solid var(--border-color); border-left: 4px solid var(--primary-green); border-radius: 8px; background: var(--soft-green); font-size: .92rem; }
.reg-type-bar a { color: var(--primary-green); font-weight: 600; text-decoration: none; }
.reg-type-bar a:hover { text-decoration: underline; }
.reg-checklist { margin: 0 0 6px; padding: 0; list-style: none; }
.reg-checklist li { display: flex; gap: 10px; align-items: flex-start; padding: 8px 0; border-bottom: 1px dashed var(--border-color); font-size: .93rem; }
.reg-checklist li:last-child { border-bottom: 0; }
.reg-checklist i { color: var(--primary-green); }
#seniorRegisterForm > .form-step.active { margin-bottom: 14px; padding: 18px 20px 10px; border: 1px solid var(--border-color); border-radius: 10px; background: #fff; box-shadow: 0 1px 2px rgba(15, 23, 42, .04); }
#seniorRegisterForm > .form-step.active .section-title { margin-top: 0; }
#seniorRegisterForm .step-nav { position: sticky; bottom: 0; z-index: 5; margin-top: 4px; padding: 12px 0 4px; background: transparent; }
@media (max-width: 575.98px) {
    .reg-stepper li small { font-size: .78rem; }
    #seniorRegisterForm > .form-step.active { padding: 14px 14px 6px; }
}
/* ===== SeniorCare look (2026-12): header, left stepper, cream cards ===== */
:root { --primary-green: var(--os-forest-2, #1f4d33); --dark-green: var(--os-forest, #183324); --dark-green-2: var(--os-forest-hover, #12271b); --accent-gold: var(--os-amber, #c9a24a); --light-bg: var(--os-ivory, #f7f1e3); --soft-green: #efe6d0; --border-color: var(--os-beige, #e8dec4); --text-dark: var(--os-text, #1e2b22); --text-muted: var(--os-text-2, #55604f); }
html body { display: block !important; min-height: 100vh; margin: 0 !important; padding: 0 !important; background: var(--os-ivory, #f7f1e3) !important; color: var(--os-text, #1e2b22); font-family: 'Atkinson Hyperlegible', Arial, sans-serif !important; }
.rg-top { display: flex; gap: 16px; align-items: center; justify-content: space-between; padding: 18px max(16px, calc((100vw - 1240px) / 2)); background: var(--os-forest, #183324); }
.rg-brand { display: flex; gap: 14px; align-items: center; color: var(--os-ivory, #f7f1e3); text-decoration: none; }
.rg-mark { display: grid; width: 48px; height: 48px; place-items: center; overflow: hidden; border: 2px solid var(--os-amber, #c9a24a); border-radius: 50%; background: #fff; }
.rg-mark img { width: 100%; height: 100%; object-fit: contain; }
.rg-brand strong { display: block; font-family: 'Atkinson Hyperlegible', Arial, sans-serif; font-size: 1.7rem; font-weight: 600; line-height: 1; }
.rg-brand small { color: var(--os-amber, #c9a24a); font-size: .78rem; letter-spacing: .2em; }
.rg-back { color: var(--os-ivory, #f7f1e3); font-size: 1rem; font-weight: 500; text-decoration: none; }
.rg-back:hover { color: var(--os-amber, #c9a24a); }
html body .auth-shell.rg-wrap { display: block !important; width: 100% !important; max-width: 1240px !important; min-height: 0 !important; margin: 0 auto; padding: 48px 16px 64px !important; border: 0 !important; background: transparent !important; box-shadow: none !important; }
.rg-kicker { display: block; color: var(--os-gold, #7a5c1c); font-size: .8rem; font-weight: 600; letter-spacing: .25em; text-transform: uppercase; }
.rg-intro { margin-bottom: 28px; }
.rg-intro h1 { margin: 10px 0 10px; color: var(--os-forest, #183324); font-family: 'Atkinson Hyperlegible', Arial, sans-serif; font-size: clamp(2.2rem, 1.5rem + 2.6vw, 3.6rem); font-weight: 600; line-height: 1.05; }
.rg-intro p { max-width: 720px; margin: 0; color: #4a5547; font-size: 1.05rem; line-height: 1.6; }
.rg-layout { display: grid; grid-template-columns: minmax(260px, 340px) minmax(0, 1fr); gap: 24px; align-items: start; }
.rg-side { position: sticky; top: 16px; padding: 28px 24px; border-radius: 24px; background: var(--os-forest, #183324); color: var(--os-ivory, #f7f1e3); }
html body .rg-side .reg-stepper { display: flex; flex-direction: column; gap: 22px; margin: 0; padding: 0; }
html body .rg-side .reg-stepper li { display: grid; grid-template-columns: 40px 1fr; grid-template-rows: auto auto; column-gap: 14px; align-items: center; color: var(--os-ivory, #f7f1e3); text-align: left; }
html body .rg-side .reg-stepper li::before { display: none; }
html body .rg-side .reg-stepper li span { grid-row: 1 / 3; width: 40px; height: 40px; border: 1px solid rgba(247, 241, 227, .35); background: transparent; color: var(--os-ivory, #f7f1e3); font-size: 1rem; font-weight: 600; }
html body .rg-side .reg-stepper li small { color: var(--os-ivory, #f7f1e3); font-size: 1.02rem; font-weight: 600; }
html body .rg-side .reg-stepper li em { color: #c8c0a8; font-size: .85rem; font-style: normal; }
html body .rg-side .reg-stepper li.current span { border-color: var(--os-amber, #c9a24a); background: var(--os-amber, #c9a24a); color: var(--os-forest, #183324); }
html body .rg-side .reg-stepper li.done span { border-color: var(--os-amber, #c9a24a); background: transparent; color: var(--os-amber, #c9a24a); }
html body .rg-side .reg-stepper li.current small { color: #fff; }
.rg-help { margin-top: 26px; padding-top: 22px; border-top: 1px solid rgba(201, 162, 74, .35); }
.rg-help .rg-kicker { color: var(--os-amber, #c9a24a); font-size: .78rem; }
.rg-help p { margin: 10px 0 8px; color: #e9e1cc; font-size: .95rem; line-height: 1.55; }
.rg-help a { color: var(--os-amber, #c9a24a); font-weight: 600; }
html body main.rg-main { display: block !important; min-width: 0; max-width: none !important; padding: 0 !important; border: 0 !important; background: transparent !important; box-shadow: none !important; }
.rg-step-label { display: block; margin-bottom: 10px; color: var(--os-gold, #7a5c1c); font-size: .95rem; font-weight: 500; }
html body .rg-main .form-container { max-width: none !important; margin: 0 !important; padding: 0 !important; }
html body .rg-main .progress-wrapper { display: none !important; }
html body #seniorRegisterForm > .form-step.active { margin-bottom: 18px; padding: 30px 32px 18px; border: 1px solid var(--os-beige, #e8dec4); border-radius: 26px; background: #fff; box-shadow: none; }
html body #seniorRegisterForm .section-title { margin-bottom: 18px; padding: 0; border: 0; color: var(--os-forest, #183324); font-family: 'Atkinson Hyperlegible', Arial, sans-serif; font-size: clamp(1.6rem, 1.3rem + 1vw, 2.2rem); font-weight: 600; }
html body #seniorRegisterForm .section-title::before { display: none; }
html body #seniorRegisterForm .form-label { color: var(--os-text, #1e2b22); font-weight: 500; }
html body #seniorRegisterForm :is(.form-control, .form-select) { min-height: 50px; border-color: var(--os-border-strong, #d8cba9); border-radius: 14px; background-color: #fff; font-size: 1rem; }
html body #seniorRegisterForm :is(.form-control, .form-select):focus { border-color: var(--os-amber, #c9a24a); box-shadow: 0 0 0 3px rgba(201, 162, 74, .25); }
html body #seniorRegisterForm .step-nav { margin-top: 0; padding: 18px 0 6px; border-top: 1px solid var(--os-beige, #e8dec4); background: var(--os-ivory, #f7f1e3); }
html body #seniorRegisterForm :is(.btn-next, .btn-submit) { padding: 14px 32px; border: 0; border-radius: 999px; background: var(--os-forest, #183324) !important; color: var(--os-ivory, #f7f1e3); font-weight: 600; }
html body #seniorRegisterForm :is(.btn-next, .btn-submit):hover { background: var(--os-forest-hover, #12271b) !important; }
html body #seniorRegisterForm .btn-prev { padding: 14px 26px; border: 1px solid var(--os-forest, #183324); border-radius: 999px; background: transparent; color: var(--os-forest, #183324); font-weight: 600; }
html body .reg-type-bar { border-color: #e2d6b8; border-left-color: var(--os-amber, #c9a24a); border-radius: 14px; background: #efe6d0; }
html body :is(.reg-type-bar a, .reg-checklist i) { color: var(--os-forest-2, #1f4d33); }
html body .alert-custom { border-radius: 16px; }
@media (max-width: 991.98px) {
    .rg-layout { grid-template-columns: 1fr; }
    .rg-side { position: static; padding: 20px; }
    html body .rg-side .reg-stepper { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; }
    html body .rg-side .reg-stepper li { display: flex; flex-direction: column; gap: 6px; align-items: center; text-align: center; }
    html body .rg-side .reg-stepper li em { display: none; }
    html body .rg-side .reg-stepper li small { font-size: .78rem; }
    .rg-help { display: none; }
}
@media (max-width: 575.98px) {
    .rg-brand strong { font-size: 1.35rem; }
    .rg-mark { width: 40px; height: 40px; }
    html body .auth-shell.rg-wrap { padding-top: 28px !important; }
    html body #seniorRegisterForm > .form-step.active { padding: 20px 18px 10px; border-radius: 20px; }
}
</style>

<body>
<header class="rg-top">
    <a href="{{ parse_url(url('/'), PHP_URL_PATH) ?: '/' }}" class="rg-brand">
        <span class="rg-mark"><img src="{{ osca_logo() }}" alt="OSCA SeniorCare logo"></span>
        <span><strong>SeniorCare</strong><small>OSCA · BANSUD</small></span>
    </a>
    <a href="{{ parse_url(url('/'), PHP_URL_PATH) ?: '/' }}" class="rg-back">← Back to home</a>
</header>
<div class="auth-shell rg-wrap">
    <div class="rg-intro">
        <span class="rg-kicker">Senior Citizen Registration</span>
        <h1>Magparehistro sa SeniorCare</h1>
        <p>For residents of Bansud aged 60 and above. A family member may fill this out on the senior's behalf. Fields marked <span class="required-mark">*</span> are required.</p>
    </div>
    <div class="rg-layout">
    <aside class="rg-side">
    {{-- Steps --}}
    <ol class="reg-stepper" aria-label="Mga hakbang">
        <li data-stepper="1"><span>1</span><small>{{ !empty($carriedOscaId) ? 'OSCA ID' : ['new' => 'Start', 'transfer' => 'OSCA ID', 'existing' => 'OSCA ID'][$registrationType] }}</small><em>{{ !empty($carriedOscaId) ? 'OSCA ID number' : ['new' => 'Bago magsimula', 'transfer' => 'OSCA ID mula sa dating bayan', 'existing' => 'OSCA ID o reference'][$registrationType] }}</em></li>
        <li data-stepper="2"><span>2</span><small>Personal &amp; Address</small><em>Pangalan, kaarawan at tirahan</em></li>
        <li data-stepper="3"><span>3</span><small>ID &amp; Selfie</small><em>Valid ID at face aliveness check</em></li>
        <li data-stepper="4"><span>4</span><small>Account</small><em>Gumawa ng username at password</em></li>
        <li data-stepper="5"><span>5</span><small>Review</small><em>Suriin at ipadala</em></li>
    </ol>
        <div class="rg-help">
            <span class="rg-kicker">Kailangan ng tulong?</span>
            <p>Visit the OSCA office at the Municipal Hall{{ \App\Services\SystemSettingsService::get('office_phone') ? ' or call ' . \App\Services\SystemSettingsService::get('office_phone') : '' }}.</p>
            <a href="{{ route('senior.login.form', [], false) }}">May account na? Mag-sign in</a>
        </div>
    </aside>

    <main class="login-panel rg-main">
        <span class="rg-step-label" id="rgStepLabel">Step 1 of 4</span>

        @if (session('error'))
            <div class="alert-custom alert-danger" role="alert">
                <i class="bi bi-exclamation-triangle-fill mt-1"></i>
                <div>{{ session('error') }}</div>
            </div>
        @endif

        @if ($errors->any())
            <div class="alert-custom alert-danger" role="alert">
                <i class="bi bi-exclamation-triangle-fill mt-1"></i>
                <div>
                    <strong>Please check the form errors:</strong>
                    <ul class="mb-0 mt-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        @if (session('status'))
            <div class="modal fade" id="successModal" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content border-0 shadow">
                        <div class="modal-header bg-success text-white">
                            <h5 class="modal-title fw-bold"><i class="bi bi-check-circle-fill me-2"></i>Tagumpay!</h5>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body p-4 fs-6 text-dark">{{ session('status') }}</div>
                    </div>
                </div>
            </div>
        @endif

        <div class="form-container">


    <!-- Progress Bar -->
    <div class="progress-wrapper">
        <div class="progress-bar-bg">
            <div class="progress-bar-fill" id="progressFill" style="width: 25%;"></div>
        </div>
        <div class="step-status">
            <span id="stepText">1/5</span>
            <span id="stepName">Uri ng registration</span>
        </div>
    </div>

    <form action="{{ route('senior.register.submit', [], false) }}" method="POST" id="seniorRegisterForm" enctype="multipart/form-data" novalidate>
        @csrf
        <input type="hidden" name="registered_by_type" value="senior">

        <!-- ==================== STEP 1: OSCA ==================== -->
        @php
            $typeLabels = ['new' => 'New OSCA member', 'transfer' => 'Transfer from another town', 'existing' => 'Existing OSCA record'];
            // OSCA ID searched on "May record na ako sa OSCA" but not in the list: still an OSCA member, same form.
            if (!empty($carriedOscaId)) {
                $typeLabels['new'] = 'Existing OSCA record';
            }
        @endphp
        <input type="hidden" name="registration_type" value="{{ $registrationType }}">

        <div class="form-step active" data-step="1">
            <div class="reg-type-bar">
                <span><i class="bi bi-person-badge me-1"></i> Uri ng registration: <strong>{{ $typeLabels[$registrationType] }}</strong></span>
                <a href="{{ !empty($carriedOscaId) ? route('senior.register.record', [], false) : route('senior.register', [], false) }}"><i class="bi bi-arrow-repeat me-1"></i>Palitan</a>
            </div>

            {{-- has_osca_id follows the chosen type; the form's own JS still reads it. --}}
            <select name="has_osca_id" id="has_osca_id" onchange="toggleOscaInput()" class="d-none" aria-hidden="true" tabindex="-1">
                @if($registrationType === 'existing')
                    <option value="1" selected>Meron</option>
                @else
                    <option value="0" selected>{{ $registrationType === 'transfer' ? 'Meron (transfer)' : 'Wala pa' }}</option>
                @endif
            </select>

            @if($registrationType === 'new' && !empty($carriedOscaId))
                <h3 class="section-title">OSCA ID</h3>
                <input type="hidden" name="record_member" value="1">
                <p class="text-muted mb-3">Hindi pa nakalista sa system ang iyong record. Ilagay ang iyong impormasyon para maitala ito. Sa Step 3, kukunan mo ang iyong <strong>OSCA ID card (harap at likod)</strong>; doon babasahin ang iyong OSCA ID number at ise-save ang card sa iyong folder. Ihanda ang mga ito:</p>
                <ul class="reg-checklist">
                    <li><i class="bi bi-camera"></i> 1x1 ID picture o selfie (puwedeng kunan gamit ang camera)</li>
                    <li><i class="bi bi-person-vcard"></i> Ang iyong OSCA ID card (harap at likod)</li>
                    <li><i class="bi bi-envelope"></i> Email at numero ng telepono</li>
                </ul>
            @elseif($registrationType === 'new')
                <h3 class="section-title">Before You Start</h3>
                <p class="text-muted mb-3">Para ito sa mga 60 taong gulang pataas na wala pang OSCA ID. Ihanda ang mga ito:</p>
                <ul class="reg-checklist">
                    <li><i class="bi bi-camera"></i> 1x1 ID picture o selfie (puwedeng kunan gamit ang camera)</li>
                    <li><i class="bi bi-person-vcard"></i> Kopya ng valid ID na may petsa ng kapanganakan</li>
                    <li><i class="bi bi-envelope"></i> Email at numero ng telepono</li>
                </ul>
            @elseif($registrationType === 'transfer')
                <h3 class="section-title">Transfer Details</h3>
                <p class="text-muted mb-3">Bilang bagong miyembro sa Bansud, bibigyan ka ng <strong>bagong OSCA ID</strong> pagka-approve. Kung hawak mo pa ang dati mong OSCA ID, ilagay ang number at dalhin ito sa OSCA; kukunin ito kapag ibinigay na ang bago.</p>
                <div class="grid-2">
                    <div class="form-group">
                        <label for="transfer_osca_id_no">Dating OSCA ID No. (kung mayroon)</label>
                        <input type="text" id="transfer_osca_id_no" name="transfer_osca_id_no" value="{{ old('transfer_osca_id_no') }}" maxlength="80" placeholder="I-type ang dating OSCA ID number">
                    </div>
                    <div class="form-group">
                        <label for="transferred_from">Galing sa (bayan o lungsod, probinsya) <span class="required-mark">*</span></label>
                        <input type="text" id="transferred_from" name="transferred_from" value="{{ old('transferred_from') }}" maxlength="255" required placeholder="Hal. Pinamalayan, Oriental Mindoro">
                    </div>
                </div>
                @if(\App\Http\Controllers\FormsLibraryController::formsFor('transfer_in')->isNotEmpty())
                    <div class="alert alert-light border small mb-3">
                        <div class="fw-semibold mb-2"><i class="bi bi-printer me-1"></i> I-print at sagutan din ang transfer form, at dalhin sa Barangay o OSCA:</div>
                        @include('partials.category_forms', ['category' => 'transfer_in', 'tl' => true, 'compact' => true])
                    </div>
                @endif
                <ul class="reg-checklist">
                    <li><i class="bi bi-person-vcard"></i> Dalhin ang valid ID, at ang lumang OSCA ID kung hawak mo pa</li>
                    <li><i class="bi bi-camera"></i> Ihanda ang 1x1 ID picture o selfie</li>
                </ul>
            @else
                <h3 class="section-title">OSCA ID Information</h3>
                <p class="text-muted mb-3">Ilagay ang iyong OSCA ID para mahanap ang record mo at makagawa ng online account.</p>
            @endif

            {{-- OSCA ID lookup for a record already in OSCA (kept on every page because the form's JS uses it). --}}
            <div class="form-group" id="osca_id_group" style="display:none;">
                <label>OSCA ID No. <span class="required-mark">*</span></label>
                <input type="text" name="osca_id_no" placeholder="I-type ang OSCA ID number" value="{{ old('osca_id_no') }}">
                <div id="oscaIdLiveStatus" class="mt-2" role="status" aria-live="polite"></div>
                <small id="oscaIdManualReviewNote" class="d-block mt-2 text-muted" hidden></small>
                <div id="existingAccountPrompt" class="alert alert-info mt-2" hidden>
                    <div>Account already exist, proceed to login?</div>
                    <div class="d-flex gap-2 mt-2">
                        <button type="button" id="existingAccountLogin" class="btn btn-success btn-sm">Yes, proceed to login</button>
                        <button type="button" id="existingAccountStay" class="btn btn-outline-secondary btn-sm">No</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- ==================== STEP 2: Personal ==================== -->
        <div class="form-step" data-step="2">
            <h3 class="section-title">Personal Information</h3>
            <div class="grid-3">
                <div class="form-group"><label>Apelyido <span class="required-mark">*</span></label><input type="text" name="last_name" value="{{ old('last_name') }}" required></div>
                <div class="form-group"><label>Pangalan <span class="required-mark">*</span></label><input type="text" name="first_name" value="{{ old('first_name') }}" required></div>
                <div class="form-group"><label>Gitnang Pangalan</label><input type="text" name="middle_name" value="{{ old('middle_name') }}"></div>
            </div>
            <div id="identityDuplicateError" class="field-error" role="alert" style="display:none;"></div>
            <div class="grid-2">
                <div class="form-group">
                    <label>Araw ng Kapanganakan <span class="required-mark">*</span></label>
                    <input type="date" name="birthdate" id="birthdate" value="{{ old('birthdate') }}" required onchange="computeAge()">
                    <div id="ageWarning" class="field-error" role="alert" style="display:none;">Applicant must be 60 years old or above</div>
                </div>
                <div class="form-group" data-no-id-only><label>Edad (auto)</label><input type="number" id="age" name="age" readonly style="background:var(--os-ivory, #f1f5f9);"></div>
            </div>
            <div class="grid-2" data-no-id-only>
                <div class="form-group"><label>Timbang (kg) <span class="required-mark">*</span></label><input type="number" name="weight_kg" step="0.1" min="1" value="{{ old('weight_kg') }}" required></div>
                <div class="form-group"><label>Taas (in) <span class="required-mark">*</span></label><input type="number" name="height_in" step="0.1" min="1" value="{{ old('height_in') }}" required></div>
            </div>
            <div class="grid-2" data-no-id-only>
                <div class="form-group"><label>Lugar ng Kapanganakan <span class="required-mark">*</span></label><input type="text" name="birthplace" value="{{ old('birthplace') }}" required></div>
                <div class="form-group"><label>Kasarian <span class="required-mark">*</span></label>
                    <select name="gender" required>
                        <option value="">-- Piliin --</option>
                        <option value="Male" @selected(old('gender') === 'Male')>Lalaki / Male</option>
                        <option value="Female" @selected(old('gender') === 'Female')>Babae / Female</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="checkbox-label mt-2">
                        <input type="checkbox" name="is_pwd" value="1" {{ old('is_pwd') ? 'checked' : '' }}>
                        Person with Disability (PWD)
                    </label>
                </div>
            </div>
            <div class="grid-2" data-no-id-only>
                <div class="form-group"><label>Katayuang Sibil <span class="required-mark">*</span></label>
                    <select name="civil_status" id="civil_status" required onchange="toggleSpouseInput()">
                        <option value="">-- Piliin --</option>
                        <option value="Single" @selected(old('civil_status') === 'Single')>Single / Walang Asawa</option>
                        <option value="Married" @selected(old('civil_status') === 'Married')>Married / May Asawa</option>
                        <option value="Widowed" @selected(old('civil_status') === 'Widowed')>Widowed / Balo</option>
                        <option value="Separated" @selected(old('civil_status') === 'Separated')>Separated / Hiwalay</option>
                    </select>
                </div>
                <div class="form-group" id="spouse_name_group" style="display:none;">
                    <label>Pangalan ng Asawa <span class="required-mark">*</span></label>
                    <input type="text" name="spouse_name" id="spouse_name" value="{{ old('spouse_name') }}">
                </div>
            </div>
        </div>

        <!-- ==================== STEP 3: Tirahan ==================== -->
        <div class="form-step" data-step="2">
            <h3 class="section-title">Address</h3>
            <div class="grid-2">
                <div class="form-group">
                    <label>Barangay <span class="required-mark">*</span></label>
                    <select name="barangay_id" id="barangay" required>
                        <option value="">-- Piliin ang Barangay --</option>
                        @foreach($barangays as $barangay)
                            <option value="{{ $barangay->id }}" @selected(old('barangay_id') == $barangay->id)>{{ $barangay->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label>Sitio / Zone <span class="required-mark">*</span></label>
                    <select name="sitio_zone_id" id="sitio_zone" required>
                        <option value="">-- Piliin ang Sitio/Zone --</option>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label for="address_line">Street / Purok / House No. <span class="required-mark">*</span></label>
                <input type="text" id="address_line" name="address_line" value="{{ old('address_line') }}" maxlength="255" autocomplete="street-address" required
                       placeholder="{{ $registrationType === 'existing' ? 'Ang address na nakatala sa OSCA' : 'Hal. 12 Rizal St., Purok 3' }}">
            </div>
            <div class="form-group" data-osca-only hidden>
                <button type="submit" class="btn-nav btn-next" name="otp_action" value="send" formnovalidate
                    formaction="{{ route('senior.register.verify-reference', [], false) }}">
                    <i class="bi bi-envelope me-1"></i> I-verify ang OSCA record at ipadala ang code
                </button>
                <small class="text-muted d-block mt-2">Ipinapadala ang code sa email na nakatala sa OSCA record, hindi sa email na inilagay sa form. Tingnan din ang Spam folder.</small>
                <div id="referenceVerificationStatus" class="mt-2" role="status" aria-live="polite"></div>
            </div>
            <div class="form-group" id="claimOtpGroup" data-otp-requested="{{ session('claim_otp_sent') ? '1' : '0' }}" @if(!session('claim_otp_sent')) hidden @endif>
                <label for="claim_otp">Verification code (OTP) <span class="required-mark">*</span></label>
                <input type="text" id="claim_otp" name="claim_otp" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6"
                    @if(!session('claim_otp_sent')) disabled @else required @endif>
                <small class="text-muted">Ilagay dito ang natanggap na 6-digit code. May bisa ito nang 10 minuto. Hindi kailangang bumalik sa naunang hakbang.</small>
            </div>
        </div>

        <!-- ==================== STEP 4: Sosyo-Ekonomiko ==================== -->
        <div class="form-step" data-step="2" data-no-id-only>
            <h3 class="section-title">Socio-Economic Status</h3>
            <div class="grid-2">
                <div class="form-group"><label>Taunang Kita <span class="required-mark">*</span></label>
                    <select name="annual_income" required>
                        <option value="">-- Piliin --</option>
                        <option value="60,000 pababa" @selected(old('annual_income') === '60,000 pababa')>₱60,000 pababa</option>
                        <option value="60,000 pataas" @selected(old('annual_income') === '60,000 pataas')>₱60,000 pataas</option>
                    </select>
                </div>
                <div class="form-group"><label>Educational Attainment <span class="required-mark">*</span></label>
                    <select name="education_level" id="education_level" required onchange="toggleEducationFields()">
                        <option value="">-- Select --</option>
                        <option value="Elementary" @selected(old('education_level') === 'Elementary')>Elementary</option>
                        <option value="Junior High School" @selected(old('education_level') === 'Junior High School')>Junior High School</option>
                        <option value="Senior High School" @selected(old('education_level') === 'Senior High School')>Senior High School</option>
                        <option value="College" @selected(old('education_level') === 'College')>College</option>
                        <option value="Vocational/Technical" @selected(old('education_level') === 'Vocational/Technical')>Vocational/Technical</option>
                        <option value="Master's" @selected(old('education_level') === "Master's")>Master’s</option>
                        <option value="Doctorate" @selected(old('education_level') === 'Doctorate')>Doctorate</option>
                    </select>
                </div>
            </div>
            <div class="form-group" id="education_completion_group" style="display:none;">
                <label>Natapos ang napiling antas? <span class="required-mark">*</span></label>
                <select name="education_completed" id="education_completed" onchange="toggleEducationFields()">
                    <option value="">-- Piliin --</option>
                    <option value="1" @selected(old('education_completed') === '1')>Yes, completed</option>
                    <option value="0" @selected(old('education_completed') === '0')>No, not completed</option>
                </select>
            </div>
            <div class="form-group" id="education_detail_group" style="display:none;">
                <label><span id="education_detail_label"></span> <span id="education_detail_required_mark" class="required-mark">*</span></label>
                <input type="text" name="course_taken" id="course_taken" value="{{ old('course_taken') }}">
            </div>
            <div class="form-group" id="vocational_group" style="display:none;">
                <label>Vocational / Technical Course <span class="required-mark">*</span></label>
                <input type="text" name="vocational" id="vocational" value="{{ old('vocational') }}">
            </div>
            <div class="grid-2">
                <div class="form-group"><label>Salitang Ginagamit</label><input type="text" name="language_used" value="{{ old('language_used') }}"></div>
            </div>
            <div class="form-group"><label>Kasanayan / Skills</label><input type="text" name="skills" value="{{ old('skills') }}"></div>
            <div class="form-group" data-no-id-only>
                <label for="mobility_status">Kalagayan sa paglalakad <span class="required-mark">*</span></label>
                <select name="mobility_status" id="mobility_status" required>
                    <option value="">-- Piliin --</option>
                    @foreach(\App\Models\Senior::MOBILITY as $value => $label)
                        <option value="{{ $value }}" @selected(old('mobility_status') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <small class="text-muted">Para malaman kung kailangan ng serbisyo o payout sa bahay.</small>
            </div>
        </div>

        <!-- ==================== STEP 5: Pension ==================== -->
        <div class="form-step" data-step="2" data-no-id-only>
            <h3 class="section-title">Pension</h3>
            <p class="text-muted small mb-3">Piliin ang <strong>Oo</strong> o <strong>Hindi</strong> sa bawat tanong. <span class="required-mark">*</span></p>
            <div class="yesno-list">
                @foreach([
                    'receives_pension' => ['Tumatanggap ng pension?', 'Oo', 'Hindi'],
                    'ip_status' => ['Kabilang sa Indigenous Peoples (IP)?', 'Yes', 'No'],
                    'social_pensioner' => ['Tumatanggap ng Social Pension (DSWD)?', 'Yes', 'No'],
                    'sss_gsis_pvao' => ['May pension mula sa SSS / GSIS / PVAO?', 'Yes', 'No'],
                    'has_philhealth' => ['May PhilHealth?', 'Yes', 'No'],
                ] as $yesNoField => [$yesNoLabel, $yesValue, $noValue])
                    <div class="yesno-row" role="radiogroup" aria-labelledby="{{ $yesNoField }}_label">
                        <span class="yesno-question" id="{{ $yesNoField }}_label">{{ $yesNoLabel }}</span>
                        <div class="yesno-options">
                            <input type="radio" class="yesno-input" name="{{ $yesNoField }}" id="{{ $yesNoField }}_yes" value="{{ $yesValue }}" @checked(old($yesNoField) === $yesValue) required>
                            <label class="yesno-pill" for="{{ $yesNoField }}_yes"><i class="bi bi-check-lg"></i> Oo</label>
                            <input type="radio" class="yesno-input" name="{{ $yesNoField }}" id="{{ $yesNoField }}_no" value="{{ $noValue }}" @checked(old($yesNoField) === $noValue)>
                            <label class="yesno-pill" for="{{ $yesNoField }}_no"><i class="bi bi-x-lg"></i> Hindi</label>
                        </div>
                    </div>
                    @if($yesNoField === 'has_philhealth')
                        <div class="yesno-sub" data-philhealth-no @if(old('has_philhealth') !== 'Yes') style="display:none;" @endif>
                            <label class="yesno-question" for="philhealth_no">PhilHealth number <span class="text-muted fw-normal">(kung alam, 12 digits)</span></label>
                            <input type="text" id="philhealth_no" name="philhealth_no" value="{{ old('philhealth_no') }}" class="form-control" inputmode="numeric" maxlength="20" placeholder="12-345678901-2" style="max-width: 240px">
                        </div>
                        <script>
                            (() => {
                                const box = document.currentScript.previousElementSibling;
                                const sync = () => { const yes = document.querySelector('input[name="has_philhealth"]:checked')?.value === 'Yes'; box.style.display = yes ? '' : 'none'; if (!yes) box.querySelector('input').value = ''; };
                                document.querySelectorAll('input[name="has_philhealth"]').forEach((input) => input.addEventListener('change', sync));
                            })();
                        </script>
                    @endif
                    @if($yesNoField === 'receives_pension')
                        <div class="yesno-sub" id="pension_source_group" style="display:none;">
                            <span class="yesno-question">Kung Oo, mula sa: <span class="required-mark">*</span></span>
                            <div class="yesno-options">
                                @foreach(['Government', 'Private', 'Relatives'] as $source)
                                    <input type="radio" class="yesno-input" name="pension_source" id="pension_source_{{ $source }}" value="{{ $source }}" @checked(old('pension_source') === $source)>
                                    <label class="yesno-pill" for="pension_source_{{ $source }}">{{ $source }}</label>
                                @endforeach
                            </div>
                        </div>
                    @endif
                @endforeach
            </div>
        </div>

        <!-- ==================== STEP 6: Account + Contact ==================== -->
        <div class="form-step" data-step="4">
            <h3 class="section-title">Account and Contact</h3>
            <div id="manualReviewOnlyNotice" class="alert alert-info" hidden>
                Ipapadala ang request sa iyong Barangay para itugma sa OSCA record mo. Gawin na ang username at password dito; magagamit mo ito kapag na-verify na ng Barangay. Aabisuhan ka sa email.
            </div>
            <div id="accountSetupFields">
            <div class="grid-3">
                <div class="form-group"><label>Username <span class="required-mark">*</span></label><input type="text" name="username" value="{{ old('username') }}" required></div>
                <div class="form-group">
                    <label for="password">Password <span class="required-mark">*</span></label>
                    <div class="password-input-wrap">
                        <input type="password" name="password" id="password" autocomplete="new-password" required data-password-rules>
                        <button type="button" class="password-toggle" data-password-toggle="password" aria-label="Show password" aria-pressed="false">
                            <i class="bi bi-eye" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
                <div class="form-group">
                    <label for="password_confirmation">Confirm Password <span class="required-mark">*</span></label>
                    <div class="password-input-wrap">
                        <input type="password" name="password_confirmation" id="password_confirmation" autocomplete="new-password" required>
                        <button type="button" class="password-toggle" data-password-toggle="password_confirmation" aria-label="Show confirm password" aria-pressed="false">
                            <i class="bi bi-eye" aria-hidden="true"></i>
                        </button>
                    </div>
                    <div id="passwordMatchStatus" role="status" aria-live="polite" class="field-error" hidden></div>
                </div>
            </div>
            <div class="grid-2">
                <div class="form-group"><label>Email <span style="font-weight:400;color:var(--os-text-2, #6b7280);">(optional)</span></label><input type="email" name="email" value="{{ old('email') }}"></div>
                <div class="form-group" data-no-id-only><label>Phone <span class="required-mark">*</span></label><input type="text" name="phone" value="{{ old('phone') }}" required></div>
            </div>
            <div data-no-id-only>@include('partials.contact_otp_field')</div>
            <div id="credentialsError" class="field-error" role="alert" style="display:none;"></div>
            </div>
        </div>

        <!-- ==================== STEP 7: Photo + Documents ==================== -->
        <div class="form-step" data-step="3">
            <h3 class="section-title">Photo and Valid ID</h3>

            <div class="form-group">
                <label>1x1 ID Picture / Selfie <span class="required-mark">*</span></label>
                <small class="text-muted d-block mb-2">Ito ang magiging profile photo mo sa system. Humarap nang diretso sa camera.</small>
                <div class="photo-upload-box">
                    <div class="photo-tabs">
                        <div class="photo-tab active">
                            <i class="bi bi-camera-fill me-1"></i> Gamitin ang Camera
                        </div>
                    </div>

                    <div id="cameraPane">
                        <div class="camera-frame" id="cameraFrame">
                            <video id="cameraVideo" autoplay playsinline></video>
                            <div class="face-guide-oval"></div>
                            <div class="camera-hint">Ilagay ang mukha sa loob ng oval</div>
                        </div>
                        <canvas id="cameraCanvas" style="display:none;"></canvas>

                        <div class="camera-controls">
                            <button type="button" class="btn-cam btn-cam-start" id="startCameraBtn" onclick="startCamera()">
                                <i class="bi bi-camera-video-fill me-1"></i> Buksan ang Camera
                            </button>
                            <button type="button" class="btn-cam btn-cam-capture" id="captureBtn" style="display:none;" onclick="capturePhoto()">
                                <i class="bi bi-camera-fill me-1"></i> Kunan ng Larawan
                            </button>
                        </div>
                        <div class="small text-muted text-center mt-2">
                            <i class="bi bi-person-bounding-box me-1"></i>Aliveness check: pagpindot ng Kunan ng Larawan, ilingon ang ulo sa isang gilid, sa kabila, tapos humarap muli. Pagkatapos, may 3 segundong bilang bago kunan ang larawan.
                        </div>
                        <div class="camera-controls" style="margin-top:6px;">
                            <button type="button" class="btn-cam btn-cam-retake" id="retakeBtn" style="display:none;" onclick="retakePhoto()">
                                <i class="bi bi-arrow-counterclockwise me-1"></i> Kunan Ulit
                            </button>
                        </div>
                    </div>

                    <div id="photoPreviewWrap" style="display:none;" class="mt-3 text-center">
                        <img id="photoPreviewImg" alt="ID Photo Preview">
                        <div class="small text-success fw-bold mt-2"><i class="bi bi-check-circle-fill me-1"></i>Handa na ang larawan</div>
                    </div>

                    <input type="file" name="id_photo" id="id_photo" accept="image/*" style="display:none;">
                </div>
            </div>

            @if(empty($carriedOscaId))
            <div class="alert alert-info">
                <strong>Dalhin sa interview:</strong> ang orihinal ng valid ID na in-upload mo. Isang <strong>primary ID</strong> (PhilSys / National ID o UMID), o kung wala, <strong>dalawang secondary ID</strong> (hal. Passport, Driver's License, SSS/GSIS ID, PRC, Postal ID, Voter's ID, Senior Citizens ID, Marriage Certificate).
            </div>
            @endif
            @include('partials.valid_id_fields', ['field' => 'form-group', 'hint' => 'text-muted', 'camera' => true, 'oscaOnly' => !empty($carriedOscaId)])

            <div class="osca-idcheck" aria-live="polite">
                <div class="osca-idcheck-head"><i class="bi bi-shield-check" aria-hidden="true"></i> Awtomatikong pagsusuri ng ID at mukha</div>
                <div id="seniorIdentityPanel"></div>
                <small class="text-muted d-block mt-1">Tinitingnan kung tugma ang pangalan at birthday mo sa valid ID at binabasa ang birthday sa ID (dapat 60 pataas). Sa selfie, aliveness check lang: kailangang totoong tao sa harap ng camera. Ang OSCA staff pa rin ang magbe-verify ng orihinal na ID sa interview.</small>
            </div>

        </div>

        <!-- ==================== STEP 8: SUMMARY / REVIEW ==================== -->
        <div class="form-step" data-step="5">
            <h3 class="section-title">Review Your Information</h3>
            <p class="text-muted small mb-3">Pakitingnan muna ang lahat ng inilagay mo. Puwede mong i-edit kung may mali.</p>

            <div id="summaryContent">
                <!-- Will be filled by JS -->
            </div>
            <div class="cert-box">
                <label class="checkbox-label" style="align-items:flex-start;">
                    <input type="checkbox" name="info_certified" value="1" required style="margin-top:4px;">
                    <span>
                        <strong>Tinatanggap ko <span class="required-mark">*</span></strong> na ang lahat ng impormasyong aking inilagay ay totoo at wasto.
                        Nauunawaan kong maaaring makaaapekto sa aking aplikasyon ang maling datos.
                    </span>
                </label>
                <label class="checkbox-label mt-2" style="align-items:flex-start;">
                    <input type="checkbox" name="privacy_consent" value="1" required style="margin-top:4px;" @checked(old('privacy_consent'))>
                    <span>
                        <strong>Data Privacy <span class="required-mark">*</span></strong> Pumapayag ako na kolektahin, itago at gamitin ng OSCA Bansud ang aking personal at sensitibong impormasyon (kasama ang kalusugan, ID at mga dokumento) para sa pagpaparehistro, serbisyo at benepisyo ng senior citizen, at ibahagi ito sa Barangay, MSWDO, PSWDO at NCSC para lamang dito, ayon sa Data Privacy Act of 2012 (RA 10173).
                    </span>
                </label>
            </div>

            <button type="submit" class="btn-submit" id="registrationSubmitButton">
                <i class="bi bi-person-plus-fill me-1"></i> Ipagpatuloy ang registration
            </button>
            <div id="manualReviewSubmitStatus" class="mt-3" role="status" aria-live="polite"></div>
        </div>

        <!-- Navigation Buttons -->
        <div class="step-nav" id="stepNav">
            <button type="button" class="btn-nav btn-prev" id="prevBtn" style="visibility:hidden;" onclick="prevStep()">
                <i class="bi bi-arrow-left me-1"></i> Bumalik
            </button>
            <button type="button" class="btn-nav btn-next" id="nextBtn" onclick="nextStep()">
                Susunod <i class="bi bi-arrow-right ms-1"></i>
            </button>
        </div>
    </form>
</div>
</main>
</div>
</div>

@include('partials.message_popup')
<script src="/assets/js/osca-identity-check.js?v={{ @filemtime(public_path('assets/js/osca-identity-check.js')) ?: 1 }}"></script>
<script src="/assets/js/osca-password-rules.js"></script>
<script>
const totalSteps = 5;
const registrationType = {{ \Illuminate\Support\Js::from($registrationType) }};
let currentStep = 1;

const stepNames = {
    1: {{ \Illuminate\Support\Js::from(!empty($carriedOscaId) ? 'OSCA ID' : ['new' => 'Bago magsimula', 'transfer' => 'OSCA ID mula sa dating bayan', 'existing' => 'OSCA ID / Reference'][$registrationType]) }},
    2: 'Personal at Tirahan',
    3: 'ID at Face Aliveness Check',
    4: 'Account at Contact',
    5: 'Review at Pagpapadala'
};

function updateProgress() {
    document.querySelectorAll('[data-stepper]').forEach(item => {
        const number = Number(item.dataset.stepper);
        item.classList.toggle('done', number < currentStep);
        item.classList.toggle('current', number === currentStep);
    });
    const stepLabel = document.getElementById('rgStepLabel');
    if (stepLabel) stepLabel.textContent = 'Step ' + currentStep + ' of ' + totalSteps + ' · ' + stepNames[currentStep];
    const percent = (currentStep / totalSteps) * 100;
    document.getElementById('progressFill').style.width = percent + '%';
    document.getElementById('stepText').textContent = `${currentStep}/${totalSteps}`;
    document.getElementById('stepName').textContent = stepNames[currentStep];

    // Buttons
    document.getElementById('prevBtn').style.visibility = currentStep === 1 ? 'hidden' : 'visible';
    const nextBtn = document.getElementById('nextBtn');
    if (currentStep === totalSteps) {
        nextBtn.style.display = 'none';
    } else {
        nextBtn.style.display = 'inline-block';
        nextBtn.innerHTML = 'Susunod <i class="bi bi-arrow-right ms-1"></i>';
    }

    if (currentStep === totalSteps) {
        document.getElementById('stepNav').style.display = 'flex';
    }
}

function showStep(step) {
    if (step >= 4 && (!window.oscaIdentityCheck || !window.oscaIdentityCheck.identityOk())) {
        step = 3;
        oscaMessage('Kailangan munang pumasa ang valid ID at face aliveness check bago gumawa ng account.');
    }
    document.querySelectorAll('.form-step').forEach(el => {
        el.classList.toggle('active', el.dataset.step === String(step));
    });
    currentStep = step;
    updateProgress();
    window.scrollTo({ top: 0, behavior: 'smooth' });

    if (step === 5) buildSummary();
}

// Early duplicate check when leaving Personal Information (the server checks again at submit).
let identityWarnedFor = '';
let identityChecking = false;
async function checkIdentityBeforeNext() {
    const field = (name) => (document.querySelector(`#seniorRegisterForm [name="${name}"]`)?.value || '').trim();
    const payload = {
        first_name: field('first_name'),
        middle_name: field('middle_name'),
        last_name: field('last_name'),
        birthdate: field('birthdate'),
        for: 'senior'
    };
    if (!payload.first_name || !payload.last_name) return true;
    const key = JSON.stringify(payload);
    try {
        const response = await fetch(@json(route('senior.register.check-identity', [], false)), {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('#seniorRegisterForm [name="_token"]').value
            },
            body: JSON.stringify(payload)
        });
        if (!response.ok) return true; // never block on a network or rate-limit problem
        const result = await response.json();
        if (result.level === 'duplicate') {
            window.oscaMessage(result.message, 'error');
            return false;
        }
        if (result.level === 'possible' && identityWarnedFor !== key) {
            identityWarnedFor = key;
            window.oscaMessage(result.message, 'warning');
        }
    } catch (error) {
        // Offline or blocked: the submit check still runs.
    }
    return true;
}

async function nextStep() {
    if (identityChecking) return;
    if (!validateCurrentStep()) return;
    if (currentStep === 2) {
        const nextButton = document.getElementById('nextBtn');
        identityChecking = true;
        if (nextButton) nextButton.disabled = true;
        const canContinue = await checkIdentityBeforeNext();
        identityChecking = false;
        if (nextButton) nextButton.disabled = false;
        if (!canContinue) return;
    }
    if (currentStep === 1 && document.getElementById('has_osca_id').value === '1') {
        showStep(2);
        return;
    }
    if (currentStep < totalSteps) {
        showStep(currentStep + 1);
    }
}

function prevStep() {
    if (currentStep > 1) {
        showStep(currentStep - 1);
    }
}

function goToStep(step) {
    showStep(step);
}

function validateCurrentStep() {
    const stepElements = document.querySelectorAll(`.form-step[data-step="${currentStep}"]`);
    let valid = true;

    if (currentStep === 2) {
        if (document.getElementById('has_osca_id').value === '1') {
            const otp = document.getElementById('claim_otp');
            const idInput = document.querySelector('[name="osca_id_no"]');
            const manualReviewSubmitted = idInput.dataset.manualReviewSubmitted === normalizeOscaId(idInput.value);
            if ((otp.disabled || !otp.value) && !manualReviewSubmitted) {
                oscaMessage('I-verify muna ang OSCA record at ilagay ang natanggap na verification code.');
                valid = false;
            }
        }
        computeAge();
        if (!document.getElementById('age').value || Number(document.getElementById('age').value) < 60) {
            valid = false;
        }
    }

    if (currentStep === 1 && document.getElementById('has_osca_id').value === '1') {
        const idInput = document.querySelector('[name="osca_id_no"]');
        if (idInput.dataset.accountExists === '1') {
            document.getElementById('existingAccountPrompt').hidden = false;
            return;
        }
        if (idInput.dataset.manualReviewAvailable
            && idInput.dataset.manualReviewAvailable === normalizeOscaId(idInput.value)) {
            showStep(2);
            return;
        }
        if (!idInput.dataset.oscaIdVerified
            || idInput.dataset.oscaIdVerified !== normalizeOscaId(idInput.value)) {
            oscaMessage('Hintayin munang matapos ang pag-check ng OSCA ID. Kung wala pa ito sa system, pumunta muna sa OSCA office o sa iyong Barangay para maitala ang iyong record.');
            valid = false;
        }
        return valid;
    }

    stepElements.forEach(stepElement => stepElement.querySelectorAll('[required]:not(:disabled)').forEach(field => {
        const fieldValid = field.type === 'file'
            ? Boolean(field.files && field.files.length)
            : field.type === 'checkbox'
                ? field.checked
                : field.checkValidity();
        if (!fieldValid) {
            valid = false;
            field.classList.add('is-invalid');
            if (field.type !== 'file' && field.type !== 'checkbox') field.reportValidity();
        } else {
            field.classList.remove('is-invalid');
        }
    }));

    if (currentStep === 4 && !document.getElementById('accountSetupFields').hidden) {
        const pass = document.getElementById('password').value;
        const confirm = document.getElementById('password_confirmation').value;
        if (window.OscaPasswordRules && !window.OscaPasswordRules.check(pass)) {
            oscaMessage('Kulang pa ang password: dapat 8 characters pataas, may malaking letra, numero at espesyal na character.');
            document.getElementById('password').focus();
            return false;
        }
        if (pass !== confirm) {
            oscaMessage('Ang password at confirm password ay hindi magkatugma.');
            return false;
        }
    }

    if (currentStep === 3 && valid && window.oscaIdentityCheck) {
        const status = window.oscaIdentityCheck.idStatus();
        if (status.running) {
            oscaMessage('Sinusuri pa ang ID at selfie. Hintayin sandali, tapos pindutin ulit ang Susunod.');
            return false;
        }
        if (!window.oscaIdentityCheck.identityOk()) {
            oscaMessage(window.oscaIdentityCheck.identityFailMessage());
            return false;
        }
    }

    if (currentStep === 3) {
        const idPhotoInput = document.getElementById('id_photo');
        if (!idPhotoInput.files || idPhotoInput.files.length === 0) {
            oscaMessage('Kailangan muna ng selfie na pumasa sa face aliveness check gamit ang camera.');
            valid = false;
        }
    }

    if (!valid) {
        oscaMessage('Pakipunan ang lahat ng kinakailangang field (*) bago magpatuloy.');
    }
    return valid;
}

function buildSummary() {
    const form = document.getElementById('seniorRegisterForm');
    const escapeHtml = value => String(value ?? '—').replace(/[&<>"']/g, char => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
    })[char]);
    const getVal = (name) => {
        const el = form.querySelector(`[name="${name}"]`);
        if (!el || el.disabled) return '—';
        if (el.type === 'checkbox') return el.checked ? 'Oo' : 'Hindi';
        if (el.type === 'radio') {
            const checked = form.querySelector(`[name="${name}"]:checked`);
            if (!checked) return '—';
            return ({ Yes: 'Oo', No: 'Hindi' })[checked.value] || checked.value;
        }
        if (el.tagName === 'SELECT') return el.options[el.selectedIndex]?.text || el.value || '—';
        return el.value || '—';
    };

    // Helper for select text
    const getSelectText = (name) => {
        const el = form.querySelector(`[name="${name}"]`);
        if (!el || el.tagName !== 'SELECT') return getVal(name);
        return el.options[el.selectedIndex]?.text || '—';
    };

    let html = '';

    // OSCA
    html += `
    <div class="summary-section">
        <h4>OSCA Information <button type="button" onclick="goToStep(1)">I-edit</button></h4>
        <div class="summary-row"><span class="summary-label">Uri ng registration</span><span class="summary-value">${escapeHtml({{ \Illuminate\Support\Js::from($typeLabels[$registrationType]) }})}</span></div>
        ${registrationType === 'transfer' ? `
        <div class="summary-row"><span class="summary-label">Dating OSCA ID</span><span class="summary-value">${escapeHtml(getVal('transfer_osca_id_no') || '—')}</span></div>
        <div class="summary-row"><span class="summary-label">Galing sa</span><span class="summary-value">${escapeHtml(getVal('transferred_from'))}</span></div>` : ''}
        ${registrationType === 'existing' ? `<div class="summary-row"><span class="summary-label">OSCA ID No.</span><span class="summary-value">${escapeHtml(getVal('osca_id_no'))}</span></div>` : ''}
    </div>`;

    // Personal
    html += `
    <div class="summary-section">
        <h4>Personal Information <button type="button" onclick="goToStep(2)">I-edit</button></h4>
        <div class="summary-row"><span class="summary-label">Apelyido</span><span class="summary-value">${escapeHtml(getVal('last_name'))}</span></div>
        <div class="summary-row"><span class="summary-label">Pangalan</span><span class="summary-value">${escapeHtml(getVal('first_name'))}</span></div>
        <div class="summary-row"><span class="summary-label">Gitnang Pangalan</span><span class="summary-value">${escapeHtml(getVal('middle_name'))}</span></div>
        <div class="summary-row"><span class="summary-label">Kapanganakan</span><span class="summary-value">${escapeHtml(getVal('birthdate'))}</span></div>
        <div class="summary-row"><span class="summary-label">Edad</span><span class="summary-value">${escapeHtml(getVal('age'))}</span></div>
        <div class="summary-row"><span class="summary-label">Timbang / Taas</span><span class="summary-value">${escapeHtml(getVal('weight_kg'))} kg / ${escapeHtml(getVal('height_in'))} in</span></div>
        <div class="summary-row"><span class="summary-label">Lugar ng Kapanganakan</span><span class="summary-value">${escapeHtml(getVal('birthplace'))}</span></div>
        <div class="summary-row"><span class="summary-label">Kasarian</span><span class="summary-value">${escapeHtml(getSelectText('gender'))}</span></div>
        <div class="summary-row"><span class="summary-label">PWD</span><span class="summary-value">${escapeHtml(getVal('is_pwd'))}</span></div>
        <div class="summary-row"><span class="summary-label">Katayuang Sibil</span><span class="summary-value">${escapeHtml(getSelectText('civil_status'))}</span></div>
        ${document.getElementById('civil_status').value === 'Married' ? `<div class="summary-row"><span class="summary-label">Asawa</span><span class="summary-value">${escapeHtml(getVal('spouse_name'))}</span></div>` : ''}
    </div>`;

    // Tirahan
    const barangayText = document.getElementById('barangay').options[document.getElementById('barangay').selectedIndex]?.text || '—';
    const sitioText = document.getElementById('sitio_zone').options[document.getElementById('sitio_zone').selectedIndex]?.text || '—';
    html += `
    <div class="summary-section">
        <h4>Address <button type="button" onclick="goToStep(2)">I-edit</button></h4>
        <div class="summary-row"><span class="summary-label">Barangay</span><span class="summary-value">${escapeHtml(barangayText)}</span></div>
        <div class="summary-row"><span class="summary-label">Sitio / Zone</span><span class="summary-value">${escapeHtml(sitioText)}</span></div>
        <div class="summary-row"><span class="summary-label">Street / Address</span><span class="summary-value">${escapeHtml(getVal('address_line'))}</span></div>
    </div>`;

    // Sosyo
    html += `
    <div class="summary-section">
        <h4>Socio-Economic Status <button type="button" onclick="goToStep(2)">I-edit</button></h4>
        <div class="summary-row"><span class="summary-label">Taunang Kita</span><span class="summary-value">${escapeHtml(getSelectText('annual_income'))}</span></div>
        <div class="summary-row"><span class="summary-label">Educational Attainment</span><span class="summary-value">${escapeHtml(getSelectText('education_level'))}</span></div>
        <div class="summary-row"><span class="summary-label">Completion</span><span class="summary-value">${escapeHtml(getSelectText('education_completed'))}</span></div>
        ${getVal('course_taken') !== '—' ? `<div class="summary-row"><span class="summary-label">Course / Highest grade or year completed</span><span class="summary-value">${escapeHtml(getVal('course_taken'))}</span></div>` : ''}
        ${getVal('vocational') !== '—' ? `<div class="summary-row"><span class="summary-label">Vocational / Technical Course</span><span class="summary-value">${escapeHtml(getVal('vocational'))}</span></div>` : ''}
        <div class="summary-row"><span class="summary-label">Wika</span><span class="summary-value">${escapeHtml(getVal('language_used'))}</span></div>
        <div class="summary-row"><span class="summary-label">Skills</span><span class="summary-value">${escapeHtml(getVal('skills'))}</span></div>
    </div>`;

    // Pension
    html += `
    <div class="summary-section">
        <h4>Pension <button type="button" onclick="goToStep(2)">I-edit</button></h4>
        <div class="summary-row"><span class="summary-label">Tumatanggap?</span><span class="summary-value">${escapeHtml(getVal('receives_pension'))}</span></div>
        ${getVal('receives_pension') === 'Oo' ? `<div class="summary-row"><span class="summary-label">Source</span><span class="summary-value">${escapeHtml(getVal('pension_source'))}</span></div>` : ''}
        <div class="summary-row"><span class="summary-label">IP status</span><span class="summary-value">${escapeHtml(getVal('ip_status'))}</span></div>
        <div class="summary-row"><span class="summary-label">Social Pension</span><span class="summary-value">${escapeHtml(getVal('social_pensioner'))}</span></div>
        <div class="summary-row"><span class="summary-label">SSS / GSIS / PVAO pension</span><span class="summary-value">${escapeHtml(getVal('sss_gsis_pvao'))}</span></div>
        <div class="summary-row"><span class="summary-label">PhilHealth</span><span class="summary-value">${escapeHtml(getVal('has_philhealth'))}${getVal('philhealth_no') && getVal('philhealth_no') !== '—' ? ' (' + escapeHtml(getVal('philhealth_no')) + ')' : ''}</span></div>
    </div>`;

    // Identity documents
    const hasPhoto = document.getElementById('id_photo').files?.length > 0;
    const hasValidId = form.querySelector('[name="valid_id_document"]').files?.length > 0;
    html += `
    <div class="summary-section">
        <h4>Photo and Documents <button type="button" onclick="goToStep(3)">I-edit</button></h4>
        <div class="summary-row"><span class="summary-label">1x1 Photo</span><span class="summary-value">${hasPhoto ? '✓ Mayroon' : 'Wala pa'}</span></div>
        <div class="summary-row"><span class="summary-label">Valid ID</span><span class="summary-value">${hasValidId ? '✓ Mayroon' : 'Wala pa'}</span></div>
    </div>`;

    // Account
    html += `
    <div class="summary-section">
        <h4>Account and Contact <button type="button" onclick="goToStep(4)">I-edit</button></h4>
        <div class="summary-row"><span class="summary-label">Username</span><span class="summary-value">${escapeHtml(getVal('username'))}</span></div>
        <div class="summary-row"><span class="summary-label">Email</span><span class="summary-value">${escapeHtml(getVal('email'))}</span></div>
        <div class="summary-row"><span class="summary-label">Phone</span><span class="summary-value">${escapeHtml(getVal('phone'))}</span></div>
        <div class="summary-row"><span class="summary-label">Password</span><span class="summary-value">${document.getElementById('password').disabled ? 'Hindi kailangan para sa manual review' : 'Naitakda (hindi ipinapakita)'}</span></div>
    </div>`;

    document.getElementById('summaryContent').innerHTML = html;
}

function toggleOscaInput() {
    const val = document.getElementById('has_osca_id').value;
    const group = document.getElementById('osca_id_group');
    const input = group.querySelector('input');
    const visible = val === '1';
    group.style.display = visible ? 'block' : 'none';
    input.required = visible;
    input.disabled = !visible;
    if (!visible) {
        input.value = '';
        input.dataset.oscaIdVerified = '';
        input.dataset.manualReviewAvailable = '';
        input.dataset.accountExists = '';
        document.getElementById('oscaIdLiveStatus').textContent = '';
        document.getElementById('oscaIdManualReviewNote').hidden = true;
        document.getElementById('existingAccountPrompt').hidden = true;
        document.querySelector('[name="otp_action"]').textContent = 'I-verify ang OSCA record at ipadala ang code';
    }
    input.dataset.manualReviewSubmitted = '';
    setManualReviewMode(false);

    const setModeGroup = (selector, show) => document.querySelectorAll(selector).forEach(wrapper => {
        if (wrapper.parentElement.closest(selector)) return;
        wrapper.hidden = !show;
        wrapper.querySelectorAll('input, select, textarea').forEach(field => {
            if (!show) {
                if (!Object.prototype.hasOwnProperty.call(field.dataset, 'modeDisabled')) {
                    field.dataset.modeDisabled = field.disabled ? '1' : '0';
                    field.dataset.modeRequired = field.required ? '1' : '0';
                }
                field.disabled = true;
                field.required = false;
                return;
            }

            if (Object.prototype.hasOwnProperty.call(field.dataset, 'modeDisabled')) {
                field.disabled = field.dataset.modeDisabled === '1';
                field.required = field.dataset.modeRequired === '1';
                delete field.dataset.modeDisabled;
                delete field.dataset.modeRequired;
            }
        });
    });
    setModeGroup('[data-no-id-only]', !visible);
    setModeGroup('[data-osca-only]', visible);
    const otpGroup = document.getElementById('claimOtpGroup');
    const otp = document.getElementById('claim_otp');
    const otpRequested = otpGroup.dataset.otpRequested === '1';
    otpGroup.hidden = !visible || !otpRequested;
    otp.disabled = !visible || !otpRequested;
    otp.required = visible && otpRequested;

    const sitio = document.getElementById('sitio_zone');
    sitio.required = !visible;
    // Email is optional (most seniors have none).
    document.querySelector('[name="email"]').required = false;
    const password = document.getElementById('password');
    password.minLength = 8;
    updateProgress();
}

function setManualReviewMode(enabled) {
    const idInput = document.querySelector('[name="osca_id_no"]');
    const accountFields = document.getElementById('accountSetupFields');
    const notice = document.getElementById('manualReviewOnlyNotice');
    const submitButton = document.getElementById('registrationSubmitButton');
    // The username and password are kept; the Barangay opens the account after matching the record.
    accountFields.hidden = false;
    notice.hidden = !enabled;
    // The Barangay's answer is sent by email, so it is needed here.
    document.querySelector('[name="email"]').required = enabled;
    submitButton.innerHTML = enabled
        ? '<i class="bi bi-send me-1"></i> Ipadala sa Barangay para i-verify'
        : '<i class="bi bi-person-plus-fill me-1"></i> Ipagpatuloy ang registration';
    document.getElementById('manualReviewSubmitStatus').textContent = '';
    if (!enabled) idInput.dataset.manualReviewSubmitted = '';
}

const oscaIdInput = document.querySelector('[name="osca_id_no"]');
const oscaIdLiveStatus = document.getElementById('oscaIdLiveStatus');
let oscaIdLookupTimer;
let oscaIdLookupController;
let oscaIdLookupSequence = 0;

function normalizeOscaId(value) {
    return String(value || '').toUpperCase().replace(/[^A-Z0-9]/g, '');
}

oscaIdInput.addEventListener('input', function () {
    const value = this.value.trim();
    const normalizedId = normalizeOscaId(value);
    this.dataset.manualReviewSubmitted = '';
    setManualReviewMode(false);
    this.dataset.oscaIdVerified = '';
    this.dataset.manualReviewAvailable = '';
    this.dataset.accountExists = '';
    oscaIdLiveStatus.textContent = '';
    oscaIdLiveStatus.className = 'mt-2';
    const manualReviewNote = document.getElementById('oscaIdManualReviewNote');
    manualReviewNote.hidden = true;
    manualReviewNote.textContent = '';
    document.querySelector('[name="otp_action"]').textContent = 'I-verify ang OSCA record at ipadala ang code';
    document.getElementById('existingAccountPrompt').hidden = true;
    document.getElementById('claimOtpGroup').dataset.otpRequested = '0';
    document.getElementById('claimOtpGroup').hidden = true;
    document.getElementById('claim_otp').value = '';
    document.getElementById('claim_otp').disabled = true;
    document.getElementById('claim_otp').required = false;
    clearTimeout(oscaIdLookupTimer);
    if (oscaIdLookupController) oscaIdLookupController.abort();

    if (document.getElementById('has_osca_id').value !== '1' || !normalizedId) return;

    const sequence = ++oscaIdLookupSequence;
    oscaIdLiveStatus.textContent = 'Checking OSCA ID...';
    oscaIdLiveStatus.classList.add('verification-loading');
    oscaIdLookupTimer = setTimeout(async () => {
        const controller = new AbortController();
        oscaIdLookupController = controller;
        try {
            const response = await fetch(@json(route('senior.register.check-osca-id', [], false)), {
                method: 'POST',
                credentials: 'same-origin',
                signal: controller.signal,
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('#seniorRegisterForm [name="_token"]').value
                },
                body: JSON.stringify({ osca_id_no: value })
            });
            const result = await response.json();
            if (sequence !== oscaIdLookupSequence
                || normalizedId !== normalizeOscaId(oscaIdInput.value)) return;

            oscaIdLiveStatus.textContent = result.message || 'Unable to check OSCA ID.';
            oscaIdLiveStatus.classList.remove('verification-loading');
            oscaIdLiveStatus.classList.toggle('text-success', response.ok && result.exists === true);
            oscaIdLiveStatus.classList.toggle('text-warning', response.ok && result.exists !== true);
            oscaIdLiveStatus.classList.toggle('text-danger', !response.ok);
            if (response.ok && result.account_exists === true) {
                oscaIdInput.dataset.accountExists = '1';
                document.getElementById('existingAccountPrompt').hidden = false;
            } else if (response.ok && result.exists === true) {
                oscaIdInput.dataset.oscaIdVerified = normalizedId;
            } else if (response.ok && result.manual_review_available) {
                oscaIdInput.dataset.manualReviewAvailable = normalizedId;
                manualReviewNote.textContent = 'Ilagay ang personal at address details sa susunod na hakbang. Ipapadala ang request sa iyong Barangay para itugma sa OSCA record mo; aabisuhan ka kapag tapos na. Hindi ito gagawa ng bagong senior record.';
                manualReviewNote.hidden = false;
                document.querySelector('[name="otp_action"]').textContent = 'Ipadala ang request para sa manual verification';
            }
        } catch (error) {
            if (error.name === 'AbortError') return;
            console.error('Unable to check the OSCA ID.', error);
            if (sequence === oscaIdLookupSequence) {
                oscaIdLiveStatus.textContent = 'Hindi makumpleto ang pag-check ngayon. Pakisubukan muli.';
                oscaIdLiveStatus.classList.remove('verification-loading');
                oscaIdLiveStatus.classList.add('text-danger');
            }
        }
    }, 700);
});

document.getElementById('existingAccountLogin').addEventListener('click', function () {
    window.location.href = @json(route('senior.login.form', [], false));
});
document.getElementById('existingAccountStay').addEventListener('click', function () {
    document.getElementById('existingAccountPrompt').hidden = true;
});

function toggleSpouseInput() {
    const group = document.getElementById('spouse_name_group');
    const input = document.getElementById('spouse_name');
    const visible = document.getElementById('civil_status').value === 'Married';
    group.style.display = visible ? 'block' : 'none';
    input.required = visible;
    input.disabled = !visible;
    if (!visible) input.value = '';
}

function computeAge() {
    const birthdate = document.getElementById('birthdate').value;
    const ageInput = document.getElementById('age');
    const warning = document.getElementById('ageWarning');
    if (!birthdate) {
        ageInput.value = '';
        warning.style.display = 'none';
        return;
    }
    const today = new Date();
    const [year, month, day] = birthdate.split('-').map(Number);
    let age = today.getFullYear() - year;
    if (today.getMonth() < month - 1 || (today.getMonth() === month - 1 && today.getDate() < day)) age--;
    ageInput.value = age;
    warning.style.display = age < 60 ? 'block' : 'none';
}

function toggleEducationFields() {
    const level = document.getElementById('education_level').value;
    const completionGroup = document.getElementById('education_completion_group');
    const completion = document.getElementById('education_completed');
    const detailGroup = document.getElementById('education_detail_group');
    const detail = document.getElementById('course_taken');
    const detailLabel = document.getElementById('education_detail_label');
    const detailRequiredMark = document.getElementById('education_detail_required_mark');
    const vocationalGroup = document.getElementById('vocational_group');
    const vocational = document.getElementById('vocational');
    const selected = Boolean(level);
    const notCompleted = completion.value === '0';
    const showDetail = selected && (notCompleted || (level === 'College' && completion.value === '1'));
    const showVocational = selected && level === 'Vocational/Technical';

    completionGroup.style.display = selected ? 'block' : 'none';
    completion.required = selected;
    completion.disabled = !selected;
    detailGroup.style.display = showDetail ? 'block' : 'none';
    detailRequiredMark.style.display = showDetail ? 'inline' : 'none';
    detail.required = showDetail;
    detail.disabled = !showDetail;
    detailLabel.textContent = notCompleted ? 'Highest year / grade level completed' : 'Course / Program';
    vocationalGroup.style.display = showVocational ? 'block' : 'none';
    vocational.required = showVocational;
    vocational.disabled = !showVocational;
    if (!selected) {
        completion.value = '';
        detail.value = '';
        vocational.value = '';
    } else {
        if (!showDetail) detail.value = '';
        if (!showVocational) vocational.value = '';
    }
}

/* Photo / Camera */
let cameraStream = null;

function startCamera() {
    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
        oscaMessage('Hindi available ang camera sa device na ito. Magpatulong sa Barangay para makumpleto ang face aliveness check.');
        return;
    }

    // A sharper picture: ask the front camera for HD.
    navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user', width: { ideal: 1280 }, height: { ideal: 960 } }, audio: false })
        .then(function (stream) {
            cameraStream = stream;
            const video = document.getElementById('cameraVideo');
            video.srcObject = stream;
            document.getElementById('startCameraBtn').style.display = 'none';
            document.getElementById('captureBtn').style.display = 'inline-block';
            document.getElementById('photoPreviewWrap').style.display = 'none';
        })
        .catch(function () {
            oscaMessage('Hindi ma-access ang camera. Payagan ang camera access at subukan muli; kailangan ang live aliveness check bago gumawa ng account.');
        });
}

function stopCamera() {
    if (cameraStream) {
        cameraStream.getTracks().forEach(track => track.stop());
        cameraStream = null;
    }
    document.getElementById('startCameraBtn').style.display = 'inline-block';
    document.getElementById('captureBtn').style.display = 'none';
    document.getElementById('retakeBtn').style.display = 'none';
}

// The photo is taken only after the aliveness check: the senior turns their head both ways first.
async function capturePhoto() {
    const video = document.getElementById('cameraVideo');
    const captureBtn = document.getElementById('captureBtn');
    const hint = document.querySelector('#cameraFrame .camera-hint');
    let liveness = { status: 'not_checked' };
    if (window.OscaIdentity && window.OscaIdentity.runLiveness) {
        captureBtn.disabled = true;
        try {
            liveness = await window.OscaIdentity.runLiveness(video, (text) => { hint.textContent = text; });
        } catch (error) {
            console.error(error);
        }
        captureBtn.disabled = false;
        hint.textContent = 'Ilagay ang mukha sa loob ng oval';
    }
    if (liveness.status !== 'live') {
        oscaMessage(liveness.status === 'no_face'
            ? 'Walang nakitang mukha sa camera. Siguraduhing maliwanag at nasa loob ng oval ang mukha, tapos pindutin ulit ang Kunan ng Larawan.'
            : 'Hindi pumasa ang face aliveness check. Sundan ang galaw na hinihingi sa camera; kung hindi ma-access ang camera, magpatulong sa Barangay.');
        return;
    }
    if (window.oscaIdentityCheck) window.oscaIdentityCheck.setLive('live');

    // 3-second countdown after the aliveness check, so the senior can face the camera and keep still.
    captureBtn.disabled = true;
    const count = document.createElement('div');
    count.className = 'camera-countdown';
    document.getElementById('cameraFrame').appendChild(count);
    for (let n = 3; n > 0; n--) {
        count.textContent = n;
        hint.textContent = 'Humarap nang diretso at huwag gumalaw…';
        await new Promise(resolve => setTimeout(resolve, 1000));
    }
    count.remove();
    hint.textContent = 'Ilagay ang mukha sa loob ng oval';
    captureBtn.disabled = false;

    const canvas = document.getElementById('cameraCanvas');
    canvas.width = video.videoWidth;
    canvas.height = video.videoHeight;

    const ctx = canvas.getContext('2d');
    ctx.translate(canvas.width, 0);
    ctx.scale(-1, 1);
    ctx.drawImage(video, 0, 0, canvas.width, canvas.height);

    canvas.toBlob(function (blob) {
        const file = new File([blob], 'id_photo.jpg', { type: 'image/jpeg' });
        const dt = new DataTransfer();
        dt.items.add(file);
        document.getElementById('id_photo').files = dt.files;
        document.getElementById('id_photo').dispatchEvent(new Event('change'));

        const previewUrl = URL.createObjectURL(blob);
        document.getElementById('photoPreviewImg').src = previewUrl;
        document.getElementById('photoPreviewWrap').style.display = 'block';

        document.getElementById('captureBtn').style.display = 'none';
        document.getElementById('retakeBtn').style.display = 'inline-block';
    }, 'image/jpeg', 0.92);
}

function retakePhoto() {
    if (window.oscaIdentityCheck) window.oscaIdentityCheck.setLive(null);
    document.getElementById('photoPreviewWrap').style.display = 'none';
    document.getElementById('id_photo').value = '';
    document.getElementById('captureBtn').style.display = 'inline-block';
    document.getElementById('retakeBtn').style.display = 'none';
}

function loadSitios(selectedSitioId = null) {
    const barangayId = document.getElementById('barangay').value;
    const sitioSelect = document.getElementById('sitio_zone');
    sitioSelect.innerHTML = '<option value="">-- Piliin ang Sitio/Zone --</option>';
    if (!barangayId) {
        return;
    }
    const sitiosUrl = @json(route('get.sitios', ['barangay_id' => '__BARANGAY__'], false))
        .replace('__BARANGAY__', encodeURIComponent(barangayId));
    fetch(sitiosUrl)
        .then(r => r.json())
        .then(data => {
            data.forEach(sitio => {
                const opt = document.createElement('option');
                opt.value = sitio.id;
                opt.text = sitio.name;
                sitioSelect.appendChild(opt);
            });
            const noSitios = data.length === 0;
            sitioSelect.options[0].text = noSitios
                ? '-- Walang nakatalang sitio; ilagay sa Street / Purok --'
                : '-- Piliin ang Sitio/Zone --';
            sitioSelect.required = !noSitios && document.getElementById('has_osca_id').value !== '1';
            sitioSelect.disabled = noSitios;
            if (selectedSitioId) sitioSelect.value = String(selectedSitioId);
        })
        .catch(err => console.error(err));
}

document.getElementById('barangay').addEventListener('change', () => loadSitios());
const oldSitioZoneId = @json(old('sitio_zone_id'));
if (document.getElementById('barangay').value) loadSitios(oldSitioZoneId);

function togglePensionSource() {
    const sourceGroup = document.getElementById('pension_source_group');
    const receivesPension = document.querySelector('input[name="receives_pension"]:checked')?.value === 'Oo';
    sourceGroup.style.display = receivesPension ? 'flex' : 'none';
    sourceGroup.querySelectorAll('input[name="pension_source"]').forEach(input => {
        input.required = receivesPension;
        input.disabled = !receivesPension;
        if (!receivesPension) input.checked = false;
    });
}

document.querySelectorAll('input[name="receives_pension"]').forEach(el => el.addEventListener('change', togglePensionSource));

// Account uniqueness and duplicate identity checks remain server-side.
document.getElementById('seniorRegisterForm').addEventListener('submit', function (e) {
    if (e.submitter?.name === 'otp_action') {
        e.preventDefault();
        const normalizedId = normalizeOscaId(oscaIdInput.value);
        if (oscaIdInput.dataset.manualReviewAvailable === normalizedId
            && oscaIdInput.dataset.oscaIdVerified !== normalizedId) {
            oscaIdInput.dataset.manualReviewSubmitted = normalizedId;
            setManualReviewMode(true);
            document.getElementById('referenceVerificationStatus').textContent =
                'Itutugma ng iyong Barangay ang impormasyong ito sa OSCA record mo. Ituloy hanggang sa huling hakbang, gawin ang username at password, at ipadala ang request.';
            return;
        }
        requestClaimVerification(e.submitter);
        return;
    }

    if (!validateCurrentStep()) {
        e.preventDefault();
        return;
    }

    const normalizedId = normalizeOscaId(oscaIdInput.value);
    if (document.getElementById('has_osca_id').value === '1'
        && oscaIdInput.dataset.manualReviewSubmitted === normalizedId) {
        e.preventDefault();
        submitManualReview();
        return;
    }

    computeAge();
    if (!document.getElementById('age').value || Number(document.getElementById('age').value) < 60) {
        e.preventDefault();
        goToStep(2);
        document.getElementById('ageWarning').style.display = 'block';
        return;
    }

    const pass = document.getElementById('password').value;
    const confirm = document.getElementById('password_confirmation').value;
    if (pass !== confirm) {
        e.preventDefault();
        oscaMessage('Ang password at confirm password ay hindi magkatugma.');
        goToStep(4);
        return;
    }

    const idPhotoInput = document.getElementById('id_photo');
    if (!idPhotoInput.files || idPhotoInput.files.length === 0) {
        e.preventDefault();
        oscaMessage('Kailangan muna ng selfie na pumasa sa face aliveness check gamit ang camera.');
        goToStep(3);
    }
});

document.querySelectorAll('[data-password-toggle]').forEach(button => {
    button.addEventListener('click', function () {
        const input = document.getElementById(this.dataset.passwordToggle);
        const showPassword = input.type === 'password';
        input.type = showPassword ? 'text' : 'password';
        this.setAttribute('aria-pressed', showPassword ? 'true' : 'false');
        this.setAttribute('aria-label', `${showPassword ? 'Hide' : 'Show'} ${input.id === 'password' ? 'password' : 'confirm password'}`);
        this.querySelector('i').className = showPassword ? 'bi bi-eye-slash' : 'bi bi-eye';
    });
});

const passwordInput = document.getElementById('password');
const passwordConfirmationInput = document.getElementById('password_confirmation');
const passwordMatchStatus = document.getElementById('passwordMatchStatus');

function updatePasswordMatchStatus() {
    const confirmation = passwordConfirmationInput.value;
    const matches = confirmation !== '' && passwordInput.value === confirmation;
    const mismatch = confirmation !== '' && !matches;

    passwordConfirmationInput.setCustomValidity(mismatch ? 'Passwords do not match.' : '');
    passwordMatchStatus.hidden = confirmation === '';
    passwordMatchStatus.textContent = matches
        ? 'Magkatugma ang mga password.'
        : mismatch
            ? 'Hindi magkatugma ang mga password.'
            : '';
    passwordMatchStatus.classList.toggle('field-match', matches);
    passwordMatchStatus.classList.toggle('field-error', mismatch);
}

passwordInput.addEventListener('input', updatePasswordMatchStatus);
passwordConfirmationInput.addEventListener('input', updatePasswordMatchStatus);

async function requestClaimVerification(button) {
    const form = document.getElementById('seniorRegisterForm');
    const status = document.getElementById('referenceVerificationStatus');
    const otpGroup = document.getElementById('claimOtpGroup');
    const otp = document.getElementById('claim_otp');
    const message = 'Kung tumutugma ang impormasyong inilagay sa OSCA record at may rehistradong email, ipinadala na roon ang code. Kung wala kang matanggap, pakisuri ang mga detalye o makipag-ugnayan sa OSCA Bansud. Walang account na magagawa hangga’t hindi beripikado ang code.';

    button.disabled = true;
    status.textContent = 'Sinusuri ang impormasyon at ipinapadala ang request...';

    try {
        const response = await fetch(button.formAction, {
            method: 'POST',
            body: new FormData(form),
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': form.querySelector('[name="_token"]').value
            }
        });
        const result = await response.json();
        const validationMessage = Object.values(result.errors || {}).flat()[0];
        status.textContent = validationMessage || result.message || message;

        if (response.ok && result.otp_enabled) {
            otpGroup.dataset.otpRequested = '1';
            otpGroup.hidden = false;
            otp.disabled = false;
            otp.required = true;
            otp.dataset.modeDisabled = '0';
            otp.dataset.modeRequired = '1';
            otp.focus();
        } else if (response.ok && result.manual_review_required) {
            const normalizedId = normalizeOscaId(oscaIdInput.value);
            oscaIdInput.dataset.manualReviewSubmitted = normalizedId;
            setManualReviewMode(true);
            status.textContent = 'Hindi mabuksan nang awtomatiko ang account. Ituloy hanggang sa huling hakbang at ipadala sa iyong Barangay para i-verify.';
        }
    } catch (error) {
        console.error('Unable to verify the OSCA reference record.', error);
        status.textContent = 'Hindi makumpleto ang verification request ngayon. Pakisubukan muli o makipag-ugnayan sa OSCA Bansud.';
    } finally {
        button.disabled = false;
    }
}

async function submitManualReview() {
    const button = document.getElementById('registrationSubmitButton');
    const status = document.getElementById('manualReviewSubmitStatus');
    const form = document.getElementById('seniorRegisterForm');

    button.disabled = true;
    status.textContent = 'Ipinapadala sa iyong Barangay...';

    try {
        const payload = new FormData(form);
        payload.set('manual_review_only', '1');
        const response = await fetch(@json(route('senior.register.verify-reference', [], false)), {
            method: 'POST',
            body: payload,
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': form.querySelector('[name="_token"]').value
            }
        });
        const result = await response.json();
        const validationMessage = Object.values(result.errors || {}).flat()[0];
        if (!response.ok) {
            status.textContent = validationMessage || result.message || 'Hindi naipadala ang request. Pakisuri ang mga detalye at subukan muli.';
            button.disabled = false;
            return;
        }

        status.textContent = result.message || 'Naipadala sa inyong Barangay para i-verify. Aabisuhan ka kapag tapos na.';
        button.innerHTML = '<i class="bi bi-check-circle me-1"></i> Naipadala na sa Barangay';
    } catch (error) {
        console.error('Unable to submit the OSCA manual-review request.', error);
        status.textContent = 'Hindi makumpleto ang pagpapadala ngayon. Pakisubukan muli.';
        button.disabled = false;
    }
}

const now = new Date();
document.getElementById('birthdate').max = [
    now.getFullYear(),
    String(now.getMonth() + 1).padStart(2, '0'),
    String(now.getDate()).padStart(2, '0')
].join('-');
document.querySelectorAll('[name="first_name"], [name="last_name"], [name="middle_name"]').forEach(input => {
    input.addEventListener('input', () => input.classList.remove('is-invalid'));
});
document.querySelectorAll('[name="username"], [name="email"]').forEach(input => {
    input.addEventListener('input', () => {
        document.getElementById('credentialsError').style.display = 'none';
        input.classList.remove('is-invalid');
    });
});
toggleSpouseInput();
toggleEducationFields();
togglePensionSource();
computeAge();
toggleOscaInput();
if (document.getElementById('has_osca_id').value === '1' && oscaIdInput.value.trim()) {
    oscaIdInput.dispatchEvent(new Event('input'));
}
showStep(@json(session('claim_otp_sent') ? 2 : 1));

const errorStepByField = {
    has_osca_id: 1, osca_id_no: 1, transfer_osca_id_no: 1, transferred_from: 1,
    id_photo: 3, valid_id_document: 3,
    last_name: 2, first_name: 2, birthdate: 2, age: 2, weight_kg: 2, height_in: 2,
    birthplace: 2, gender: 2, civil_status: 2, spouse_name: 2,
    barangay_id: 2, sitio_zone_id: 2, address_line: 2,
    annual_income: 2, education_level: 2, education_completed: 2, course_taken: 2, vocational: 2,
    receives_pension: 2, pension_source: 2,
    username: 4, email: 4, phone: 4, password: 4, password_confirmation: 4, claim_otp: 2,
    info_certified: 5, privacy_consent: 5, mobility_status: 2
};
const identityForm = document.getElementById('seniorRegisterForm');
window.oscaIdentityCheck = window.OscaIdentity && window.OscaIdentity.attachRegistrationCheck({
    form: identityForm,
    photoInput: document.getElementById('id_photo'),
    idInput: identityForm.querySelector('[name="valid_id_document"]'),
    panel: document.getElementById('seniorIdentityPanel'),
    requirePass: true,
    person: () => ({
        firstName: identityForm.querySelector('[name="first_name"]').value,
        lastName: identityForm.querySelector('[name="last_name"]').value,
        birthdate: document.getElementById('birthdate').value,
    }),
});

const registrationErrors = @json($errors->keys());
const firstErrorStep = registrationErrors.map(field => errorStepByField[field]).find(Boolean);
if (firstErrorStep) showStep(firstErrorStep);
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
@if (session('status'))
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            new bootstrap.Modal(document.getElementById('successModal')).show();
        });
    </script>
@endif

</body>
</html>
