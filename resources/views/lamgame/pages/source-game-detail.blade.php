@extends('layouts.master')

@section('page_title', $page_title)
@section('page_description', $page_description)
@section('og_image', $sourceGame['image'] ?? asset('assets/logos/png/logo-square-512.png'))
@section('twitter_card', 'summary_large_image')
@section('canonical_url', url()->current())

@push('og_extra')
<meta property="og:type" content="product">
<meta property="product:price:amount" content="{{ $sourceGame['price'] ?? 0 }}">
<meta property="product:price:currency" content="USD">
@endpush

@push('meta')
{{-- SoftwareSourceCode Schema --}}
<script type="application/ld+json">
{
    "@context": "https://schema.org",
    "@type": "SoftwareSourceCode",
    "name": "{{ $sourceGame['title'] }}",
    "description": "{{ addslashes(Str::limit(strip_tags($sourceGame['short_description'] ?? $sourceGame['description'] ?? ''), 300, '')) }}",
    "url": "{{ url()->current() }}",
    @if($sourceGame['image'] ?? null)"image": "{{ $sourceGame['image'] }}",@endif
    "codeRepository": "{{ $sourceGame['github_url'] ?? '' }}",
    "programmingLanguage": "{{ $sourceGame['language'] ?? 'C#' }}",
    "runtimePlatform": "{{ $sourceGame['engine'] ?? 'Multi-platform' }}",
    "applicationCategory": "GameApplication",
    "offers": {"@type": "Offer","price": "{{ $sourceGame['price'] ?? 0 }}","priceCurrency": "USD","availability": "{{ !empty($sourceGame['is_available']) ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock' }}"}
    @if(($sourceGame['rating'] ?? 0) > 0 && ($sourceGame['review_count'] ?? 0) > 0)
    ,"aggregateRating": {"@type": "AggregateRating","ratingValue": "{{ $sourceGame['rating'] }}","reviewCount": "{{ $sourceGame['review_count'] }}","bestRating": "5","worstRating": "1"}
    @endif
}
</script>

{{-- BreadcrumbList Schema --}}
<script type="application/ld+json">
{
    "@context": "https://schema.org",
    "@type": "BreadcrumbList",
    "itemListElement": [
        {"@type": "ListItem", "position": 1, "name": "Trang chủ", "item": "{{ url('/') }}"},
        {"@type": "ListItem", "position": 2, "name": "Source Game", "item": "{{ route('lamgame.source-game') }}"},
        {"@type": "ListItem", "position": 3, "name": "{{ Str::limit($sourceGame['title'], 50) }}", "item": "{{ url()->current() }}"}
    ]
}
</script>

{{-- FAQPage Schema (if has FAQ) --}}
@if(!empty($sourceGame['faq']))
<script type="application/ld+json">
{
    "@context": "https://schema.org",
    "@type": "FAQPage",
    "mainEntity": [
        @foreach($sourceGame['faq'] as $i => $qa)
        {"@type": "Question", "name": "{{ addslashes($qa['q']) }}", "acceptedAnswer": {"@type": "Answer", "text": "{{ addslashes($qa['a']) }}"}}@if(!$loop->last),@endif
        @endforeach
    ]
}
</script>
@endif
@endpush

@section('content')
<div class="sd-page">

{{-- BREADCRUMB --}}
<nav class="sd-breadcrumb" aria-label="Breadcrumb">
    <div class="sd-container">
        <a href="/">Trang chủ</a> <span>›</span>
        <a href="{{ route('lamgame.source-game') }}">Source Game</a> <span>›</span>
        <span class="sd-breadcrumb__current">{{ Str::limit($sourceGame['title'], 50) }}</span>
    </div>
</nav>

{{-- HERO PRODUCT --}}
<section class="sd-hero">
    <div class="sd-hero__bg"></div>
    <div class="sd-container sd-hero__inner">
        <div class="sd-breadcrumb">
            <a href="{{ url('/') }}">Trang chủ</a><span>/</span>
            <a href="{{ route('lamgame.source-game') }}">Source Game</a><span>/</span>
            <span>{{ Str::limit($sourceGame['title'], 40) }}</span>
        </div>
        <div class="sd-hero__grid">
            {{-- Gameplay Preview (video) --}}
            <div class="sd-gallery">
                @php
                    $videoUrl = $sourceGame['video_demo_url'] ?? null;
                    $videoMp4 = $sourceGame['video_preview_mp4'] ?? null;
                    $ytId = null;
                    $vimeoId = null;
                    if ($videoUrl) {
                        if (preg_match('~(?:youtube\.com/(?:watch\?v=|embed/|shorts/)|youtu\.be/)([A-Za-z0-9_-]{11})~', $videoUrl, $m)) {
                            $ytId = $m[1];
                        } elseif (preg_match('~vimeo\.com/(?:video/)?(\d+)~', $videoUrl, $m)) {
                            $vimeoId = $m[1];
                        }
                    }
                    $isMp4 = $videoMp4 || ($videoUrl && \Illuminate\Support\Str::endsWith(strtok($videoUrl, '?'), ['.mp4', '.webm']));
                @endphp
                @if($ytId)
                <div class="sd-gallery__video">
                    <iframe width="100%" height="100%" style="aspect-ratio:16/9;border:0;border-radius:12px"
                        src="https://www.youtube.com/embed/{{ $ytId }}?rel=0"
                        title="Gameplay preview" loading="lazy"
                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                        allowfullscreen></iframe>
                </div>
                @elseif($vimeoId)
                <div class="sd-gallery__video">
                    <iframe width="100%" height="100%" style="aspect-ratio:16/9;border:0;border-radius:12px"
                        src="https://player.vimeo.com/video/{{ $vimeoId }}"
                        title="Gameplay preview" loading="lazy"
                        allow="autoplay; fullscreen; picture-in-picture" allowfullscreen></iframe>
                </div>
                @elseif($isMp4)
                <div class="sd-gallery__video">
                    <video autoplay muted loop playsinline poster="{{ $sourceGame['images'][0]['url'] ?? '' }}">
                        <source src="{{ $videoMp4 ?: $videoUrl }}" type="video/mp4">
                    </video>
                    <div class="sd-gallery__video-badge">▶ Gameplay Preview</div>
                </div>
                @endif
                @if(count($sourceGame['images']) > 0)
                <div class="sd-gallery__main">
                    <button type="button" class="sd-gallery__zoom" onclick="openSourceLightbox(document.getElementById('main-image').src)" aria-label="Phóng to ảnh sản phẩm">
                        <img id="main-image" src="{{ $sourceGame['images'][0]['url'] }}" alt="Ảnh gameplay {{ $sourceGame['title'] }}" fetchpriority="high" decoding="async">{{-- T-111: LCP image --}}
                    </button>
                </div>
                @if(count($sourceGame['images']) > 1)
                <div class="sd-gallery__thumbs">
                    @foreach($sourceGame['images'] as $i => $img)
                    <button type="button" class="sd-thumb {{ $i == 0 ? 'active' : '' }}" onclick="changeMainImage('{{ $img['url'] }}', this)" aria-label="Xem ảnh {{ $i + 1 }} của {{ $sourceGame['title'] }}">
                        <img src="{{ $img['url'] }}" alt="Ảnh {{ $i + 1 }} của {{ $sourceGame['title'] }}">
                    </button>
                    @endforeach
                </div>
                @endif
                @endif
            </div>

            {{-- Product Info --}}
            <div class="sd-info">
                <div class="sd-info__badges">
                    @if(!empty($sourceGame['engine']))<span class="sd-badge">{{ $sourceGame['engine'] }}</span>@endif
                    @if(!empty($sourceGame['is_revenue_featured']))<span class="sd-badge sd-badge--prod">{{ __('lamgame.detail.featured') }}</span>@endif
                    @if(empty($sourceGame['is_available']))<span class="sd-badge">{{ __('lamgame.detail.in_progress') }}</span>
                    @elseif($sourceGame['is_free'])<span class="sd-badge sd-badge--free">Miễn phí</span>@endif
                </div>
                <h1 class="sd-info__title">{{ $sourceGame['title'] }}</h1>
                <p class="sd-info__desc">{{ $sourceGame['description'] }}</p>

                {{-- Trust signals --}}
                <div class="sd-trust">
                    @if(($sourceGame['rating'] ?? 0) > 0 && ($sourceGame['review_count'] ?? 0) > 0)
                    <span class="sd-trust__item">⭐ {{ number_format($sourceGame['rating'], 1) }}/5 · {{ $sourceGame['review_count'] }} {{ __('lamgame.detail.reviews_count') }}</span>
                    @endif
                    @if(($sourceGame['downloads_count'] ?? 0) > 0)
                    <span class="sd-trust__item">↓ {{ number_format($sourceGame['downloads_count']) }} lượt mua</span>
                    @endif
                    <span class="sd-trust__item">🔄 {{ $sourceGame['last_updated'] }}</span>
                </div>

                {{-- CTA Priority: #1 Demo > #2 Buy > #3 Save --}}
                <div class="sd-price-box">
                    @if(!empty($sourceGame['demo_url']))
                    <a href="{{ $sourceGame['demo_url'] }}" target="_blank" rel="noopener" class="sd-btn sd-btn--demo sd-btn--pulse" data-source-demo>{{ __('lamgame.detail.try_demo') }}</a>
                    @endif

                    <div class="sd-price">
                        @if(empty($sourceGame['is_available']))
                            <span class="sd-price__value">{{ __('lamgame.detail.not_for_sale') }}</span>
                            @if(($sourceGame['price'] ?? 0) > 0)
                            <small>Giá dự kiến: {{ format_price($sourceGame['price']) }}</small>
                            @endif
                        @elseif($sourceGame['is_free'])
                            <span class="sd-price__value sd-price__value--free">Miễn phí</span>
                        @else
                            <span class="sd-price__value">{{ format_price($sourceGame['price']) }}</span>
                            {{-- T-103: VND is display-only; checkout and PayPal charge USD --}}
                            @if($charged = format_price_charged($sourceGame['price']))
                            <small class="sd-price__charged">{{ __('lamgame.pricing.charged_note', ['amount' => $charged]) }}</small>
                            @endif
                        @endif
                    </div>

                    @php
                        $availableLinks = collect($sourceGame['downloadable_links'] ?? []);
                        $downloadableLinkIds = $availableLinks->pluck('id')->filter()->values()->all();
                        $canDownload = !empty($sourceGame['is_available'])
                            && !empty($sourceGame['has_downloadable_file'])
                            && !empty($downloadableLinkIds);
                    @endphp
                    @if(!$sourceGame['is_free'] && isset($sourceGame['id']) && $canDownload)
                    <form id="add-to-cart-form">
                        <input type="hidden" name="product_id" value="{{ $sourceGame['id'] }}">
                        <input type="hidden" name="quantity" value="1">
                        @foreach($downloadableLinkIds as $linkId)
                        <input type="hidden" name="links[]" value="{{ $linkId }}">
                        @endforeach
                        <button type="button" id="btn-add-cart" class="sd-btn sd-btn--primary">📦 Mua Source Code</button>
                        <button type="button" id="btn-buy-now" class="sd-btn sd-btn--secondary">Mua ngay</button>
                    </form>
                    @elseif($sourceGame['is_free'] && $canDownload)
                    @php
                        $directLink = $availableLinks->first(fn ($link) => ($link['type'] ?? null) === 'url');
                        $directUrl = $directLink['url'] ?? null;
                    @endphp
                    @if($directUrl)
                    <a href="{{ $directUrl }}" target="_blank" rel="noopener" id="btn-add-cart" class="sd-btn sd-btn--primary">{{ __('lamgame.detail.download_free') }}</a>
                    @else
                    <form id="add-to-cart-form">
                        <input type="hidden" name="product_id" value="{{ $sourceGame['id'] }}">
                        <input type="hidden" name="quantity" value="1">
                        @foreach($downloadableLinkIds as $linkId)
                        <input type="hidden" name="links[]" value="{{ $linkId }}">
                        @endforeach
                        <button type="button" id="btn-add-cart" class="sd-btn sd-btn--primary">{{ __('lamgame.detail.download_free_2') }}</button>
                    </form>
                    @endif
                    @else
                    <div class="sd-message sd-message--error" style="display:block" role="status">
                        Gói tải chưa đạt đủ điều kiện giao hàng. Sản phẩm chưa mở bán để tránh cung cấp file không đầy đủ.
                    </div>
                    @endif
                    <button class="sd-btn sd-btn--save" onclick="addToFavorites()">{{ __('lamgame.detail.save_source') }}</button>
                    <div id="cart-message" class="sd-message"></div>
                </div>

                {{-- Author --}}
                <div class="sd-author">
                    @if(!empty($sourceGame['author_logo']))
                    <img src="{{ $sourceGame['author_logo'] }}" alt="{{ $sourceGame['author_name'] ?? '' }}" class="sd-author__avatar">
                    @else
                    <div class="sd-author__avatar sd-author__avatar--placeholder">{{ mb_strtoupper(mb_substr($sourceGame['author_name'] ?? 'U', 0, 1)) }}</div>
                    @endif
                    <div>
                        <span class="sd-author__name">{{ $sourceGame['author_name'] ?? 'Unknown' }} @if(!empty($sourceGame['author_verified']))✓@endif</span>
                        @if(!empty($sourceGame['author_slug']))
                        <a href="{{ url('seller/' . $sourceGame['author_slug']) }}" class="sd-author__link">Xem portfolio →</a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- KEY FEATURES --}}
@if(count($sourceGame['features']) > 0)
<section class="sd-sec sd-fadein">
    <div class="sd-container">
        <h2 class="sd-sec__title">{{ __('lamgame.detail.features') }}</h2>
        <div class="sd-features">
            @foreach($sourceGame['features'] as $feature)
            <div class="sd-feature"><span class="sd-feature__check">✓</span>{{ $feature }}</div>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- TRUST PANEL --}}
<section class="sd-sec sd-sec--trust sd-fadein">
    <div class="sd-container">
        <h2 class="sd-sec__title">{{ __('lamgame.detail.quality_commit') }}</h2>
        <div class="sd-trust-panel">
            @foreach($sourceGame['buyer_benefits'] ?? [] as $benefit)
            <div class="sd-trust-item"><span class="sd-trust-item__icon">✓</span><span>{{ $benefit }}</span></div>
            @endforeach
        </div>
    </div>
</section>

{{-- VIDEO DEMO --}}
@if(!empty($sourceGame['video_demo_url']))
<section class="sd-sec sd-sec--alt">
    <div class="sd-container">
        <h2 class="sd-sec__title">🎬 Gameplay Preview</h2>
        <div class="sd-video">
            <iframe src="{{ $sourceGame['video_demo_url'] }}" allowfullscreen loading="lazy"></iframe>
        </div>
    </div>
</section>
@endif

{{-- TECHNICAL SPECS --}}
<section class="sd-sec">
    <div class="sd-container">
        <h2 class="sd-sec__title">{{ __('lamgame.detail.specs') }}</h2>
        <div class="sd-specs">
            <div class="sd-spec"><span class="sd-spec__label">Game Engine</span><span class="sd-spec__value">{{ $sourceGame['engine'] }}</span></div>
            <div class="sd-spec"><span class="sd-spec__label">Ngôn ngữ</span><span class="sd-spec__value">{{ $sourceGame['language'] }}</span></div>
            <div class="sd-spec"><span class="sd-spec__label">{{ __('lamgame.detail.file_size') }}</span><span class="sd-spec__value">{{ $sourceGame['file_size'] }}</span></div>
            <div class="sd-spec"><span class="sd-spec__label">{{ __('lamgame.detail.version') }}</span><span class="sd-spec__value">{{ $sourceGame['version'] }}</span></div>
            <div class="sd-spec"><span class="sd-spec__label">Cập nhật</span><span class="sd-spec__value">{{ $sourceGame['last_updated'] }}</span></div>
            @if($sourceGame['requirements'])
            <div class="sd-spec"><span class="sd-spec__label">Yêu cầu</span><span class="sd-spec__value">{{ $sourceGame['requirements'] }}</span></div>
            @endif
        </div>
    </div>
</section>

{{-- FULL DESCRIPTION --}}
@if($sourceGame['full_description'])
<section class="sd-sec sd-sec--alt">
    <div class="sd-container">
        <h2 class="sd-sec__title">{{ __('lamgame.detail.description') }}</h2>
        <div class="sd-content">{!! strip_tags($sourceGame['full_description'], '<p><br><strong><b><em><i><ul><ol><li><a><h1><h2><h3><h4><h5><h6><img><table><tr><td><th><thead><tbody><blockquote><pre><code><span><div><hr>') !!}</div>
    </div>
</section>
@endif

{{-- REVIEWS --}}
<section class="sd-sec" id="reviews">
    <div class="sd-container">
        <h2 class="sd-sec__title">⭐ Đánh giá ({{ $sourceGame['review_count'] ?? 0 }})</h2>
        <div id="review-stats"></div>
        <div id="review-list"></div>
        @include('lamgame.partials.source-game-reviews', ['productId' => $sourceGame['id']])
    </div>
</section>

{{-- RELATED SOURCES --}}
@if(count($relatedSources) > 0)
<section class="sd-sec sd-sec--alt">
    <div class="sd-container">
        <h2 class="sd-sec__title">{{ __('lamgame.detail.related') }}</h2>
        <div class="sd-related">
            @foreach($relatedSources as $source)
            <a href="{{ $source['url'] }}" class="sd-related__card">
                <div class="sd-related__img"><img src="{{ $source['image'] }}" alt="{{ $source['title'] }}" loading="lazy"></div>
                <div class="sd-related__body">
                    <h3>{{ Str::limit($source['title'], 40) }}</h3>
                    <span class="sd-related__price">{{ ($source['price'] ?? 0) > 0 ? format_price($source['price']) : 'Miễn phí' }}</span>
                </div>
            </a>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- FAQ SECTION --}}
@if(!empty($sourceGame['faq']))
<section class="sd-sec">
    <div class="sd-container">
        <h2 class="sd-sec__title">{{ __('lamgame.detail.faq') }}</h2>
        <div class="sd-faq">
            @foreach($sourceGame['faq'] as $qa)
            <details class="sd-faq__item">
                <summary class="sd-faq__q">{{ $qa['q'] }}</summary>
                <p class="sd-faq__a">{{ $qa['a'] }}</p>
            </details>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- FINAL CTA --}}
<section class="sd-cta">
    <div class="sd-container" style="text-align:center">
        <h2>{{ __('lamgame.detail.cta_title') }}</h2>
        <p>{{ __('lamgame.detail.cta_sub') }}</p>
        <div class="sd-cta__btns">
            @if($canDownload && $sourceGame['is_free'])
            <button onclick="document.getElementById('btn-add-cart')?.click()" class="sd-btn sd-btn--primary sd-btn--lg">Tải về miễn phí →</button>
            @elseif($canDownload)
            <button onclick="document.getElementById('btn-buy-now')?.click()" class="sd-btn sd-btn--primary sd-btn--lg">Mua ngay — {{ format_price($sourceGame['price']) }}</button>
            @else
            <button type="button" class="sd-btn sd-btn--primary sd-btn--lg" disabled>{{ __('lamgame.detail.paused') }}</button>
            @endif
            <a href="{{ route('lamgame.source-game') }}" class="sd-btn sd-btn--ghost">{{ __('lamgame.detail.back_more') }}</a>
        </div>
    </div>
</section>

</div>

<div class="sd-lightbox" id="source-lightbox" hidden role="dialog" aria-modal="true" aria-label="Ảnh sản phẩm">
    <button type="button" class="sd-lightbox__close" onclick="closeSourceLightbox()" aria-label="Đóng ảnh">×</button>
    <img id="source-lightbox-image" src="" alt="Ảnh sản phẩm phóng to">
</div>

{{-- STICKY MOBILE CTA --}}
<div class="sd-sticky-cta">
    <span class="sd-sticky-cta__price">{{ empty($sourceGame['is_available']) ? 'Chưa mở bán' : ($sourceGame['is_free'] ? 'Miễn phí' : format_price($sourceGame['price'])) }}</span>
    @if($canDownload)
    <button onclick="document.getElementById('{{ $sourceGame['is_free'] ? 'btn-add-cart' : 'btn-buy-now' }}')?.click()" class="sd-btn sd-btn--primary sd-btn--sm">{{ $sourceGame['is_free'] ? 'Tải về' : 'Mua ngay' }}</button>
    @else
    <button type="button" class="sd-btn sd-btn--primary sd-btn--sm" disabled>{{ __('lamgame.detail.not_ready') }}</button>
    @endif
</div>
@endsection

@push('styles')
<link rel="preload" href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@600;700;800&display=swap" as="style" onload="this.onload=null;this.rel='stylesheet'">
<noscript><link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@600;700;800&display=swap" rel="stylesheet"></noscript>
<link rel="stylesheet" href="{{ asset('css/source-detail.css') }}">
<style>
.sd-breadcrumb{padding:12px 0;font-size:.82rem;color:#5A6577}
.sd-breadcrumb a{color:#7A8599;text-decoration:none}
.sd-breadcrumb a:hover{color:#7C5CFF}
.sd-breadcrumb span{margin:0 4px}
.sd-breadcrumb__current{color:#B7C0D1}
.sd-faq{display:flex;flex-direction:column;gap:8px}
.sd-faq__item{background:rgba(17,24,39,.6);border:1px solid rgba(124,92,255,.08);border-radius:10px;overflow:hidden}
.sd-faq__item[open]{border-color:rgba(124,92,255,.2)}
.sd-faq__q{padding:14px 18px;cursor:pointer;font-weight:500;color:#F5F7FA;font-size:.92rem;list-style:none}
.sd-faq__q::-webkit-details-marker{display:none}
.sd-faq__q::before{content:'▸ ';color:#7C5CFF}
.sd-faq__item[open] .sd-faq__q::before{content:'▾ '}
.sd-faq__a{padding:0 18px 14px;color:#9CA3AF;font-size:.88rem;line-height:1.6}
.sd-gallery__zoom{display:block;width:100%;padding:0;border:0;background:transparent;cursor:zoom-in}
.sd-gallery__zoom img{display:block;width:100%}
.sd-lightbox[hidden]{display:none}.sd-lightbox{position:fixed;inset:0;z-index:10000;background:rgba(0,0,0,.92);display:flex;align-items:center;justify-content:center;padding:32px}.sd-lightbox img{max-width:95vw;max-height:90vh;object-fit:contain}.sd-lightbox__close{position:absolute;right:20px;top:12px;border:0;background:transparent;color:#fff;font-size:42px;cursor:pointer}
</style>
@endpush

@push('scripts')
<script>
// Chuỗi dịch cho JS review (theo locale hiện tại)
const LG_I18N = {
    no_review_first: @json(__('lamgame.detail.no_review_first')),
    no_review:       @json(__('lamgame.detail.no_review')),
    load_more_review:@json(__('lamgame.detail.load_more_review')),
    reviews_count:   @json(__('lamgame.detail.reviews_count')),
    no_reviews_yet:  @json(__('lamgame.detail.no_reviews_yet')),
    verified_buy:    @json(__('lamgame.detail.verified_buy')),
    review_thanks:   @json(__('lamgame.detail.review_thanks')),
    review_failed:   @json(__('lamgame.detail.review_failed')),
    error_retry:     @json(__('lamgame.detail.error_retry')),
    anonymous:       @json(__('lamgame.detail.anonymous')),
    submit_review:   @json(__('lamgame.detail.submit_review')),
};
function changeMainImage(url, el) {
    document.getElementById('main-image').src = url;
    document.querySelectorAll('.sd-thumb').forEach(t => t.classList.remove('active'));
    el.classList.add('active');
    window.trackRevenueEvent?.('view_item_image', {item_id: '{{ $sourceGame['id'] }}'});
}

function openSourceLightbox(url) {
    const lightbox = document.getElementById('source-lightbox');
    document.getElementById('source-lightbox-image').src = url;
    lightbox.hidden = false;
    document.body.style.overflow = 'hidden';
}

function closeSourceLightbox() {
    document.getElementById('source-lightbox').hidden = true;
    document.body.style.overflow = '';
}

document.addEventListener('DOMContentLoaded', function() {
    const item = {
        currency: 'USD',
        value: {{ (float) ($sourceGame['price'] ?? 0) }},
        items: [{item_id: '{{ $sourceGame['id'] }}', item_name: @json($sourceGame['title']), price: {{ (float) ($sourceGame['price'] ?? 0) }}, quantity: 1}]
    };
    window.trackRevenueEvent?.('view_item', item, 'source-view-{{ $sourceGame['id'] }}');

    document.querySelector('[data-source-demo]')?.addEventListener('click', function () {
        window.trackRevenueEvent?.('select_content', {content_type: 'source_demo', item_id: '{{ $sourceGame['id'] }}'});
    });

    const addCartBtn = document.getElementById('btn-add-cart');
    const buyNowBtn = document.getElementById('btn-buy-now');
    const messageDiv = document.getElementById('cart-message');

    function showMessage(text, isError) {
        if (!messageDiv) return;
        messageDiv.style.display = 'block';
        messageDiv.className = 'sd-message ' + (isError ? 'sd-message--error' : 'sd-message--success');
        messageDiv.innerHTML = text;
    }

    function addToCart(buyNow, btn) {
        const form = document.getElementById('add-to-cart-form');
        if (!form) return;
        const productId = form.querySelector('[name="product_id"]').value;
        const quantity = form.querySelector('[name="quantity"]').value;
        const links = Array.from(form.querySelectorAll('[name="links[]"]')).map(i => i.value);
        const orig = btn.innerHTML;
        window.trackRevenueEvent?.(buyNow ? 'begin_checkout' : 'add_to_cart', item);
        btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Đang xử lý...';
        btn.disabled = true;

        fetch('{{ route("shop.api.checkout.cart.store") }}', {
            method: 'POST',
            headers: {'Content-Type':'application/json','X-CSRF-TOKEN':'{{ csrf_token() }}','Accept':'application/json'},
            body: JSON.stringify({product_id: productId, quantity: quantity, is_buy_now: buyNow ? 1 : 0, links: links})
        }).then(r => r.json()).then(data => {
            btn.innerHTML = orig; btn.disabled = false;
            if (data.redirect) window.location.href = data.redirect;
            else if (data.message) { showMessage(data.message, false); if (!buyNow) setTimeout(() => window.location.href = '{{ route("shop.checkout.cart.index") }}', 1000); }
            else if (data.data?.message) showMessage(data.data.message, true);
        }).catch(() => { btn.innerHTML = orig; btn.disabled = false; showMessage(LG_I18N.error_retry, true); });
    }

    if (addCartBtn) addCartBtn.addEventListener('click', () => addToCart(false, addCartBtn));
    if (buyNowBtn) buyNowBtn.addEventListener('click', () => addToCart(true, buyNowBtn));

    // Load reviews
    fetch('/api/v1/source-game/{{ $sourceGame["id"] }}/review-stats').then(r=>r.json()).then(d=>{
        if(d.data && d.data.total > 0) renderStats(d.data);
        else document.getElementById('review-stats').innerHTML='<p style="color:#7A8599;font-size:.9rem">'+LG_I18N.no_review_first+'</p>';
    }).catch(()=>{document.getElementById('review-stats').innerHTML='<p style="color:#7A8599;font-size:.9rem">'+LG_I18N.no_review+'</p>';});
    loadReviews(1);
});

// Phân trang review: tải trang 1, có nút "Xem thêm" cho các trang tiếp theo (FEAT-05)
let reviewAppendMode = false;
function loadReviews(page){
    fetch('/api/v1/source-game/{{ $sourceGame["id"] }}/reviews?per_page=10&page='+page)
        .then(r=>r.json())
        .then(d=>{
            const pg = d.data || {};
            if(pg.data) renderReviews(pg.data, reviewAppendMode);
            renderReviewLoadMore(pg.current_page || page, pg.last_page || 1);
            reviewAppendMode = true;
        }).catch(()=>{});
}
function renderReviewLoadMore(current, last){
    let el = document.getElementById('review-loadmore');
    if(!el){
        el = document.createElement('div');
        el.id = 'review-loadmore';
        el.style.textAlign = 'center';
        el.style.marginTop = '1rem';
        const list = document.getElementById('review-list');
        if(list && list.parentNode) list.parentNode.insertBefore(el, list.nextSibling);
    }
    if(current < last){
        el.innerHTML = '<button type="button" class="sd-btn sd-btn--outline" onclick="loadReviews('+(current+1)+')" style="padding:8px 20px;border:1px solid #d1d5db;border-radius:8px;background:#fff;cursor:pointer">'+LG_I18N.load_more_review+'</button>';
    } else {
        el.innerHTML = '';
    }
}

function escapeHtml(str){if(str==null)return '';return String(str).replace(/[&<>"']/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];});}

function renderStats(s){const el=document.getElementById('review-stats');if(!el)return;let bars='';for(let i=5;i>=1;i--){const p=s.total>0?Math.round((s.distribution[i]||0)/s.total*100):0;bars+='<div class="sd-rbar"><span>'+i+'★</span><div class="sd-rbar__track"><div class="sd-rbar__fill" style="width:'+p+'%"></div></div><span>'+(s.distribution[i]||0)+'</span></div>';}el.innerHTML='<div class="sd-rating-summary"><div class="sd-rating-big">'+escapeHtml(s.avg_rating)+'<small>/5</small></div><div class="sd-rating-count">'+escapeHtml(s.total)+' '+LG_I18N.reviews_count+'</div></div><div class="sd-rating-bars">'+bars+'</div>';}

function renderReviews(reviews, append){const el=document.getElementById('review-list');if(!el)return;if(!reviews.length && !append){el.innerHTML='<p style="color:#7A8599">'+LG_I18N.no_reviews_yet+'</p>';return;}const html=reviews.map(r=>{const rating=Math.max(0,Math.min(5,parseInt(r.rating)||0));return '<div class="sd-review"><div class="sd-review__head"><strong>'+escapeHtml(r.customer?.first_name||LG_I18N.anonymous)+'</strong>'+(r.is_verified_purchase?' <span class="sd-verified">'+LG_I18N.verified_buy+'</span>':'')+'<span class="sd-review__date">'+escapeHtml(new Date(r.created_at).toLocaleDateString('vi-VN'))+'</span></div><div class="sd-review__stars">'+'★'.repeat(rating)+'☆'.repeat(5-rating)+'</div>'+(r.title?'<div class="sd-review__title">'+escapeHtml(r.title)+'</div>':'')+'<p>'+escapeHtml(r.content)+'</p></div>';}).join('');if(append){el.insertAdjacentHTML('beforeend', html);}else{el.innerHTML=html;}}

// Gửi đánh giá (form trong partial source-game-reviews)
function submitReview(productId){
    const form=document.getElementById('review-form');
    const msg=document.getElementById('review-message');
    if(!form)return;
    const btn=form.querySelector('button[type="submit"]');
    const payload={
        rating:form.rating.value,
        title:form.title.value,
        content:form.content.value,
        pros:form.pros.value,
        cons:form.cons.value,
    };
    const token=document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    if(btn){btn.disabled=true;btn.textContent='Đang gửi...';}
    fetch('/source-game/'+productId+'/reviews',{
        method:'POST',
        headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':token||'','X-Requested-With':'XMLHttpRequest'},
        body:JSON.stringify(payload),
    }).then(async r=>{const d=await r.json().catch(()=>({}));return {ok:r.ok,d};}).then(({ok,d})=>{
        if(btn){btn.disabled=false;btn.textContent=LG_I18N.submit_review;}
        if(ok){
            if(msg)msg.innerHTML='<p style="color:#16a34a">'+LG_I18N.review_thanks+'</p>';
            form.reset();
        }else{
            if(msg)msg.innerHTML='<p style="color:#dc2626">'+escapeHtml(d.message||LG_I18N.review_failed)+'</p>';
        }
    }).catch(()=>{
        if(btn){btn.disabled=false;btn.textContent=LG_I18N.submit_review;}
        if(msg)msg.innerHTML='<p style="color:#dc2626">'+LG_I18N.error_retry+'</p>';
    });
}

// Fade-in sections on scroll
const observer = new IntersectionObserver((entries) => {
    entries.forEach(e => { if (e.isIntersecting) { e.target.classList.add('visible'); observer.unobserve(e.target); } });
}, { threshold: 0.1 });
document.querySelectorAll('.sd-fadein').forEach(el => observer.observe(el));

function addToFavorites() {
    window.trackRevenueEvent?.('add_to_wishlist', {item_id: '{{ $sourceGame['id'] }}', item_name: @json($sourceGame['title'])});
    alert('Đã lưu vào danh sách yêu thích!');
}
</script>
@endpush
