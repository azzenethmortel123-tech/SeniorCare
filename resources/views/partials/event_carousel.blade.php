{{--
    Carousel of past event photos: small "Events" heading, then each photo with the event title,
    a short description and the date. Needs $events (from App\Services\EventGallery::recent()).
    Slides by itself every few seconds; arrows, dots and swiping also work. No library needed.
--}}
@if(isset($events) && $events->isNotEmpty())
    @php $carouselId = 'eventCarousel' . substr(md5(uniqid('', true)), 0, 6); @endphp
    <section class="osca-ev" id="{{ $carouselId }}" aria-roledescription="carousel" aria-label="Events">
        <div class="osca-ev-head">
            <span class="osca-ev-label"><i class="bi bi-images me-1"></i>Events</span>
            @if($events->count() > 1)
                <div class="osca-ev-nav">
                    <button type="button" class="osca-ev-arrow" data-ev-prev aria-label="Previous photo"><i class="bi bi-chevron-left"></i></button>
                    <button type="button" class="osca-ev-arrow" data-ev-next aria-label="Next photo"><i class="bi bi-chevron-right"></i></button>
                </div>
            @endif
        </div>
        <div class="osca-ev-track" data-ev-track tabindex="0">
            @foreach($events as $event)
                <figure class="osca-ev-slide" aria-roledescription="slide" aria-label="{{ $loop->iteration }} of {{ $events->count() }}">
                    <img src="{{ asset('storage/' . $event->photo_path) }}" alt="{{ $event->title }}" loading="{{ $loop->first ? 'eager' : 'lazy' }}">
                    <figcaption>
                        <strong>{{ $event->title }}</strong>
                        @if(!empty($event->description))<span class="osca-ev-desc">{{ \Illuminate\Support\Str::limit(strip_tags($event->description), 140) }}</span>@endif
                        <span class="osca-ev-date"><i class="bi bi-calendar3 me-1"></i>{{ \Carbon\Carbon::parse($event->date)->format('F d, Y') }}</span>
                    </figcaption>
                </figure>
            @endforeach
        </div>
        @if($events->count() > 1)
            <div class="osca-ev-dots" role="tablist" aria-label="Choose a photo">
                @foreach($events as $event)
                    <button type="button" class="osca-ev-dot {{ $loop->first ? 'active' : '' }}" data-ev-dot="{{ $loop->index }}" aria-label="Photo {{ $loop->iteration }}"></button>
                @endforeach
            </div>
        @endif
    </section>

    @once
        <style>
            .osca-ev { margin: 0 auto; max-width: 1100px; }
            .osca-ev-head { display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 8px; }
            .osca-ev-label { color: var(--os-forest-2, #225026); font-size: .8rem; font-weight: 800; letter-spacing: .08em; text-transform: uppercase; }
            .osca-ev-nav { display: flex; gap: 6px; }
            .osca-ev-arrow { display: grid; width: 36px; height: 36px; place-items: center; border: 1px solid #cfe4d2; border-radius: 50%; background: #fff; color: var(--os-forest-2, #225026); cursor: pointer; }
            .osca-ev-arrow:hover { background: #edf7ef; }
            .osca-ev-track { display: flex; overflow-x: auto; scroll-snap-type: x mandatory; scroll-behavior: smooth; border-radius: 14px; scrollbar-width: none; }
            .osca-ev-track::-webkit-scrollbar { display: none; }
            .osca-ev-slide { position: relative; flex: 0 0 100%; margin: 0; scroll-snap-align: start; aspect-ratio: 16 / 7; background: var(--os-forest, #17381a); overflow: hidden; }
            .osca-ev-slide img { width: 100%; height: 100%; object-fit: cover; display: block; }
            .osca-ev-slide figcaption { position: absolute; inset: auto 0 0 0; display: flex; flex-direction: column; gap: 3px; padding: 40px 20px 16px; background: linear-gradient(to top, rgba(10, 28, 12, .9), rgba(10, 28, 12, 0)); color: #fff; }
            .osca-ev-slide figcaption strong { font-size: 1.15rem; line-height: 1.25; }
            .osca-ev-desc { color: #e5efe6; font-size: .9rem; line-height: 1.4; }
            .osca-ev-date { color: var(--os-amber, #f4d03f); font-size: .85rem; font-weight: 600; }
            .osca-ev-dots { display: flex; justify-content: center; gap: 6px; margin-top: 10px; }
            .osca-ev-dot { width: 9px; height: 9px; padding: 0; border: 0; border-radius: 999px; background: var(--os-border-strong, #c9d8cb); cursor: pointer; transition: width .2s; }
            .osca-ev-dot.active { width: 24px; background: var(--os-forest-2, #225026); }
            @media (max-width: 575px) {
                .osca-ev-slide { aspect-ratio: 4 / 3; }
                .osca-ev-slide figcaption { padding: 30px 14px 12px; }
                .osca-ev-slide figcaption strong { font-size: 1rem; }
                .osca-ev-desc { display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
            }
        </style>
        <script>
            (function () {
                function setup(root) {
                    var track = root.querySelector('[data-ev-track]');
                    var slides = track.children;
                    var dots = root.querySelectorAll('[data-ev-dot]');
                    if (slides.length < 2) return;
                    var index = 0, timer = null;
                    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                    function go(i) {
                        index = (i + slides.length) % slides.length;
                        track.scrollTo({ left: slides[index].offsetLeft, behavior: reduce ? 'auto' : 'smooth' });
                        dots.forEach(function (d, n) { d.classList.toggle('active', n === index); });
                    }
                    function play() { stop(); if (!reduce) timer = setInterval(function () { go(index + 1); }, 5000); }
                    function stop() { if (timer) clearInterval(timer); timer = null; }
                    root.querySelector('[data-ev-prev]').addEventListener('click', function () { go(index - 1); play(); });
                    root.querySelector('[data-ev-next]').addEventListener('click', function () { go(index + 1); play(); });
                    dots.forEach(function (d) { d.addEventListener('click', function () { go(+d.getAttribute('data-ev-dot')); play(); }); });
                    // Swiping: keep the dots in step with where the track stopped.
                    var settle;
                    track.addEventListener('scroll', function () {
                        clearTimeout(settle);
                        settle = setTimeout(function () {
                            var i = Math.round(track.scrollLeft / track.clientWidth);
                            if (i !== index) { index = i; dots.forEach(function (d, n) { d.classList.toggle('active', n === index); }); }
                        }, 120);
                    });
                    root.addEventListener('mouseenter', stop);
                    root.addEventListener('mouseleave', play);
                    root.addEventListener('focusin', stop);
                    track.addEventListener('keydown', function (e) {
                        if (e.key === 'ArrowRight') { go(index + 1); }
                        if (e.key === 'ArrowLeft') { go(index - 1); }
                    });
                    play();
                }
                function init() { document.querySelectorAll('.osca-ev').forEach(setup); }
                if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
            })();
        </script>
    @endonce
@endif
