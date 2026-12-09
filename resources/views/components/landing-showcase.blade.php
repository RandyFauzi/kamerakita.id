@php
    $showcase = app(\App\Services\LandingMediaService::class)->getPublicShowcaseData();
    $setting = $showcase['setting'];
    $photos = $showcase['photos'];
    $videos = $showcase['videos'];
@endphp

@if($setting->is_enabled && ($photos->isNotEmpty() || $videos->isNotEmpty()))
<section class="kk-showcase-section" id="showcase">
    <div class="kk-showcase-shell">
        <div class="kk-showcase-grid">
            <!-- Left Column: Editorial Info + Photo Carousel -->
            <div class="kk-showcase-left">
                <div class="kk-showcase-copy">
                    <span class="kk-showcase-eyebrow">{{ $setting->eyebrow }}</span>
                    <h2 class="kk-showcase-title">{{ $setting->title }}</h2>
                    @if($setting->subtitle)
                        <p class="kk-showcase-subtitle">{{ $setting->subtitle }}</p>
                    @endif
                    @if($setting->cta_label && $setting->cta_url)
                        <a href="{{ $setting->cta_url }}" class="kk-showcase-cta">
                            <span>{{ $setting->cta_label }}</span>
                            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                            </svg>
                        </a>
                    @endif
                </div>

                @if($photos->isNotEmpty())
                    <div class="kk-photo-carousel" id="kk-photo-carousel" aria-label="Galeri Foto Kontributor">
                        <div class="kk-photo-track">
                            @foreach($photos as $idx => $photo)
                                <figure class="kk-photo-slide {{ $idx === 0 ? 'is-active' : '' }}" data-slide-index="{{ $idx }}">
                                    <img
                                        src="{{ route('landing-media.show', [$photo, 'file']) }}"
                                        alt="{{ $photo->title ?: 'Dokumentasi KameraKita' }}"
                                        loading="lazy"
                                    >
                                    @if($photo->title || $photo->caption)
                                        <figcaption class="kk-photo-caption">
                                            @if($photo->title)
                                                <strong>{{ $photo->title }}</strong>
                                            @endif
                                            @if($photo->caption)
                                                <span>{{ $photo->caption }}</span>
                                            @endif
                                        </figcaption>
                                    @endif
                                </figure>
                            @endforeach
                        </div>

                        @if($photos->count() > 1)
                            <button type="button" class="kk-carousel-btn kk-carousel-btn--prev" aria-label="Foto sebelumnya" data-carousel-prev>
                                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M15 19l-7-7 7-7"/></svg>
                            </button>
                            <button type="button" class="kk-carousel-btn kk-carousel-btn--next" aria-label="Foto berikutnya" data-carousel-next>
                                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/></svg>
                            </button>
                            <div class="kk-carousel-dots" role="tablist">
                                @foreach($photos as $idx => $photo)
                                    <button type="button" class="kk-carousel-dot {{ $idx === 0 ? 'is-active' : '' }}" aria-label="Slide {{ $idx + 1 }}" data-carousel-dot="{{ $idx }}"></button>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endif
            </div>

            <!-- Right Column: Highlighted Videos (Pinterest Editorial Tall Cards) -->
            @if($videos->isNotEmpty())
                <div class="kk-showcase-videos {{ $videos->count() === 1 ? 'is-single' : '' }}">
                    @foreach($videos->take(4) as $vIdx => $video)
                        @php
                            $embedUrl = $video->youtubeEmbedUrl();
                            $posterUrl = $video->thumbnail_path
                                ? route('landing-media.show', [$video, 'thumbnail'])
                                : $video->youtubeThumbnailUrl();
                            $videoSrc = $video->file_path
                                ? route('landing-media.show', [$video, 'file'])
                                : $video->external_url;
                        @endphp
                        <article
                            class="kk-video-card {{ ($video->is_featured || $vIdx === 0) ? 'is-featured' : '' }}"
                            data-video-trigger
                            data-video-title="{{ $video->title ?: 'Video Highlight KameraKita' }}"
                            data-video-author="{{ $video->author_name ?: '' }}"
                            data-video-kind="{{ $embedUrl ? 'embed' : 'native' }}"
                            data-video-src="{{ $embedUrl ?: $videoSrc }}"
                        >
                            @if($posterUrl)
                                <img src="{{ $posterUrl }}" alt="{{ $video->title ?: 'Video Highlight' }}" class="kk-video-poster" loading="lazy">
                            @elseif(! $embedUrl && $videoSrc)
                                <video src="{{ $videoSrc }}#t=0.5" class="kk-video-poster" muted playsinline preload="metadata"></video>
                            @else
                                <div class="kk-video-fallback"></div>
                            @endif

                            <div class="kk-video-overlay">
                                <div class="kk-video-top">
                                    @if($video->is_featured || $vIdx === 0)
                                        <span class="kk-video-badge">VIDEO HIGHLIGHT</span>
                                    @else
                                        <span class="kk-video-badge is-subtle">VIDEO</span>
                                    @endif
                                </div>

                                <button type="button" class="kk-video-play" aria-label="Putar {{ $video->title ?: 'video' }}">
                                    <svg width="24" height="24" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                                </button>

                                <div class="kk-video-meta">
                                    @if($video->author_name)
                                        <span class="kk-video-author">{{ $video->author_name }}</span>
                                    @endif
                                    @if($video->title)
                                        <h3 class="kk-video-title">{{ $video->title }}</h3>
                                    @endif
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <!-- Theater Video Modal -->
    <div class="kk-video-modal" id="kk-video-modal" hidden aria-modal="true" role="dialog">
        <div class="kk-video-modal__backdrop" data-video-close></div>
        <div class="kk-video-modal__dialog">
            <div class="kk-video-modal__head">
                <div>
                    <h3 id="kk-video-modal-title">Video Highlight</h3>
                    <p id="kk-video-modal-author"></p>
                </div>
                <button type="button" class="kk-video-modal__close" aria-label="Tutup video" data-video-close>&times;</button>
            </div>
            <div class="kk-video-modal__body" id="kk-video-modal-body"></div>
        </div>
    </div>
</section>

<script>
(function () {
    const carousel = document.getElementById('kk-photo-carousel');
    if (carousel) {
        const slides = Array.from(carousel.querySelectorAll('[data-slide-index]'));
        const dots = Array.from(carousel.querySelectorAll('[data-carousel-dot]'));
        let active = 0;
        let timer = null;

        const show = (idx) => {
            active = (idx + slides.length) % slides.length;
            slides.forEach((s, i) => s.classList.toggle('is-active', i === active));
            dots.forEach((d, i) => d.classList.toggle('is-active', i === active));
        };

        const startAuto = () => {
            if (slides.length <= 1) return;
            stopAuto();
            timer = setInterval(() => show(active + 1), 4500);
        };
        const stopAuto = () => {
            if (timer) clearInterval(timer);
        };

        carousel.querySelector('[data-carousel-prev]')?.addEventListener('click', () => { show(active - 1); startAuto(); });
        carousel.querySelector('[data-carousel-next]')?.addEventListener('click', () => { show(active + 1); startAuto(); });
        dots.forEach((dot) => dot.addEventListener('click', () => { show(Number(dot.dataset.carouselDot)); startAuto(); }));
        carousel.addEventListener('mouseenter', stopAuto);
        carousel.addEventListener('mouseleave', startAuto);
        startAuto();
    }

    const modal = document.getElementById('kk-video-modal');
    const modalBody = document.getElementById('kk-video-modal-body');
    const modalTitle = document.getElementById('kk-video-modal-title');
    const modalAuthor = document.getElementById('kk-video-modal-author');

    const closeModal = () => {
        if (!modal) return;
        modal.hidden = true;
        if (modalBody) modalBody.innerHTML = '';
        document.body.style.overflow = '';
    };

    document.querySelectorAll('[data-video-trigger]').forEach((card) => {
        card.addEventListener('click', () => {
            if (!modal || !modalBody) return;
            const kind = card.dataset.videoKind;
            const src = card.dataset.videoSrc;
            modalTitle.textContent = card.dataset.videoTitle || 'Video Highlight';
            modalAuthor.textContent = card.dataset.videoAuthor || '';

            if (kind === 'embed') {
                modalBody.innerHTML = `<iframe src="${src}" allow="autoplay; encrypted-media; picture-in-picture" allowfullscreen></iframe>`;
            } else {
                modalBody.innerHTML = `<video src="${src}" controls autoplay playsinline></video>`;
            }

            modal.hidden = false;
            document.body.style.overflow = 'hidden';
        });
    });

    modal?.querySelectorAll('[data-video-close]').forEach((el) => el.addEventListener('click', closeModal));
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && modal && !modal.hidden) closeModal();
    });
})();
</script>
@endif
