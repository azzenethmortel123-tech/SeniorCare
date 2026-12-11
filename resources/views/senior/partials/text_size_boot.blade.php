{{-- The senior's chosen text size (A / A+ / A++), set before the page paints. --}}
@once
<script>try { const t = localStorage.getItem('sc_text'); if (t === 'lg' || t === 'xl') document.documentElement.dataset.scText = t; } catch (e) {}</script>
@endonce
