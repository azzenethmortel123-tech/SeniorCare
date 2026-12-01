</main>

<footer class="text-white py-4 mt-auto border-top border-dark-subtle" style="background: linear-gradient(135deg, #123015 0%, #1e4d23 100%);">
    <div class="container text-center">

        {{-- Brand Tag --}}
        <div class="d-flex justify-content-center align-items-center gap-2 mb-3">
            <span class="d-inline-flex align-items-center justify-content-center rounded-circle"
                  style="width:32px; height:32px; background:rgba(217,119,6,0.18); border:1px solid rgba(217,119,6,0.4);">
                <i class="bi bi-shield-check" style="color:#f59e0b; font-size:0.95rem;"></i>
            </span>
            <span class="fw-bold tracking-wide" style="font-size:0.9rem; color: #f8fafc;">SeniorCare E‑Services</span>
        </div>

        {{-- Privacy Statement --}}
        <p class="mx-auto mb-3 px-3" style="max-width: 720px; font-size: 0.78rem; line-height: 1.6; color: rgba(255,255,255,0.65);">
            <strong style="color: #f59e0b;">DATA PRIVACY NOTICE (RA 10173):</strong>
            In compliance with the Data Privacy Act of 2012, SeniorCare E‑Services System ensures that all
            personal and sensitive information gathered during registrations are treated with utmost
            confidentiality and used solely for senior citizen programs.
        </p>

        {{-- Divider --}}
        <div style="height:1px; background:rgba(255,255,255,0.12); max-width:480px; margin:0 auto 16px;"></div>

        {{-- Copyright --}}
        <small style="color: rgba(255,255,255,0.5); font-size: 0.8rem;">
            &copy; 2026 SeniorCare E‑Services System · Ensuring dignified service for our elders
        </small>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@include('partials.help_widget', ['helpSource' => 'landing'])
</body>
</html>
