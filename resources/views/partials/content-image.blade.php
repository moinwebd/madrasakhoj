{{-- Content-image convention: every <img> carries explicit width/height
     (display size — prevents layout shift) and alt text. Below-the-fold
     images are lazy-loaded; above-the-fold images must NOT be lazy —
     pass ['lazy' => false] for those (the header logo is NOT lazy).
     Usage: @include('partials.content-image', ['src' => asset('images/x.jpg'), 'alt' => '...', 'width' => 800, 'height' => 600])
     Future photos: WebP, verified real photos only (see README). --}}
<img src="{{ $src }}" alt="{{ $alt ?? '' }}" width="{{ $width }}" height="{{ $height }}"
    @if(!empty($class)) class="{{ $class }}" @endif
    @if($lazy ?? true) loading="lazy" @endif
    @if(!empty($fetchpriority)) fetchpriority="{{ $fetchpriority }}" @endif
    decoding="async">
