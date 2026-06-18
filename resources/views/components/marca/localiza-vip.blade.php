@props([
    'variant' => 'login',
    'href' => null,
])

@if ($variant === 'sidebar')
    <a {{ $attributes->merge(['class' => 'logo localiza-vip-sidebar-brand', 'href' => $href ?? route('home')]) }}>
        <span class="localiza-vip-sidebar-brand__inner">
            <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none"
                stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                class="feather feather-search localiza-vip-sidebar-brand__icon" aria-hidden="true">
                <circle cx="11" cy="11" r="8"></circle>
                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
            </svg>
            <span class="localiza-vip-sidebar-brand__text">LOCALIZA <span class="localiza-vip-sidebar-brand__vip">VIP</span></span>
        </span>
    </a>
@else
    <div {{ $attributes->merge(['class' => 'localiza-vip-login-brand']) }}>
        <img src="{{ \App\Support\LogoLocalizaVip::urlCompleta() }}" alt="Localiza VIP"
            class="localiza-vip-login-brand__avatar-img logo-login logo-auth" loading="eager"
            decoding="async">
    </div>
@endif
