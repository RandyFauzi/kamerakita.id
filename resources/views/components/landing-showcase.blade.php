@php
    $showcase = app(\App\Services\LandingMediaService::class)->getPublicShowcaseData();
    $setting = $showcase['setting'];
    $photos = $showcase['photos'];
    $spotlightPhoto = $showcase['spotlightPhoto'];
    $video = $showcase['video'];
    $rightCardCount = ($video ? 1 : 0) + ($spotlightPhoto ? 1 : 0);
@endphp

@if($setting->is_enabled && ($photos->isNotEmpty() || $video || $spotlightPhoto))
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

            <!-- Right Column: 1 Highlighted Video + 1 Static Spotlight Photo -->
            @if($rightCardCount > 0)
                <div class="kk-showcase-videos {{ $rightCardCount === 1 ? 'is-single' : '' }}">
                    @if($video)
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
                            class="kk-video-card is-featured"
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
                                    <span class="kk-video-badge">VIDEO HIGHLIGHT</span>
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
                    @endif

                    @if($spotlightPhoto)
                        <article class="kk-video-card kk-spotlight-photo" data-photo-zoom data-photo-src="{{ route('landing-media.show', [$spotlightPhoto, 'file']) }}" data-photo-title="{{ $spotlightPhoto->title ?: 'Dokumentasi KameraKita' }}" data-photo-caption="{{ $spotlightPhoto->caption ?: '' }}">
                            <img src="{{ route('landing-media.show', [$spotlightPhoto, 'file']) }}" alt="{{ $spotlightPhoto->title ?: 'Dokumentasi KameraKita' }}" class="kk-video-poster" loading="lazy">
                            <div class="kk-video-overlay">
                                <div class="kk-video-top">
                                    <span class="kk-video-badge is-subtle">DOKUMENTASI</span>
                                </div>
                                <span></span>
                                <div class="kk-video-meta">
                                    @if($spotlightPhoto->author_name)
                                        <span class="kk-video-author">{{ $spotlightPhoto->author_name }}</span>
                                    @endif
                                    @if($spotlightPhoto->title)
                                        <h3 class="kk-video-title">{{ $spotlightPhoto->title }}</h3>
                                    @endif
                                    @if($spotlightPhoto->caption)
                                        <p style="margin:2px 0 0;font-size:12px;color:#cbd5e1;line-height:1.45;">{{ $spotlightPhoto->caption }}</p>
                                    @endif
                                </div>
                            </div>
                        </article>
                    @endif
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

<script src="{{ asset('js/anime.min.js') }}"></script>
<script>
(function () {
    const animateEl = (targets, props) => {
        if (window.anime && typeof window.anime.animate === 'function') {
            return window.anime.animate(targets, props);
        }
        return null;
    };

    // Smooth staggered reveal on scroll via Anime.js
    const section = document.getElementById('showcase');
    if (section && 'IntersectionObserver' in window) {
        const revealTargets = section.querySelectorAll('.kk-showcase-copy, .kk-photo-carousel, .kk-video-card');
        revealTargets.forEach((el) => {
            el.style.opacity = '0';
            el.style.transform = 'translateY(26px)';
        });

        const io = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) return;
                io.disconnect();
                animateEl(revealTargets, {
                    opacity: [0, 1],
                    translateY: [26, 0],
                    duration: 750,
                    delay: window.anime?.stagger ? window.anime.stagger(110) : 0,
                    ease: 'outExpo'
                });
            });
        }, { threshold: 0.15 });

        io.observe(section);
    }

    const carousel = document.getElementById('kk-photo-carousel');
    if (carousel) {
        const slides = Array.from(carousel.querySelectorAll('[data-slide-index]'));
        const dots = Array.from(carousel.querySelectorAll('[data-carousel-dot]'));
        let active = 0;
        let timer = null;

        const show = (idx) => {
            const nextIdx = (idx + slides.length) % slides.length;
            if (nextIdx === active && slides[active]?.classList.contains('is-active')) return;
            active = nextIdx;
            slides.forEach((s, i) => {
                const isCurrent = i === active;
                s.classList.toggle('is-active', isCurrent);
                if (isCurrent) {
                    animateEl(s, {
                        scale: [1.04, 1],
                        duration: 600,
                        ease: 'outCubic'
                    });
                } else {
                    s.style.opacity = '';
                    s.style.transform = '';
                }
            });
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
    const modalDialog = modal?.querySelector('.kk-video-modal__dialog');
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
            if (modalDialog) {
                animateEl(modalDialog, {
                    opacity: [0, 1],
                    scale: [0.94, 1],
                    duration: 320,
                    ease: 'outCubic'
                });
            }
        });
    });

    document.querySelectorAll('[data-photo-zoom]').forEach((card) => {
        card.addEventListener('click', () => {
            if (!modal || !modalBody) return;
            modalTitle.textContent = card.dataset.photoTitle || 'Dokumentasi KameraKita';
            modalAuthor.textContent = card.dataset.photoCaption || '';
            modalBody.innerHTML = `<img src="${card.dataset.photoSrc}" alt="${card.dataset.photoTitle || ''}" style="width:100%;height:100%;object-fit:contain;background:#020617;">`;

            modal.hidden = false;
            document.body.style.overflow = 'hidden';
            if (modalDialog) {
                animateEl(modalDialog, {
                    opacity: [0, 1],
                    scale: [0.94, 1],
                    duration: 320,
                    ease: 'outCubic'
                });
            }
        });
    });

    modal?.querySelectorAll('[data-video-close]').forEach((el) => el.addEventListener('click', closeModal));
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && modal && !modal.hidden) closeModal();
    });
})();
</script>
@endif
