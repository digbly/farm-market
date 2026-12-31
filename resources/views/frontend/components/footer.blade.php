@php
    $messages = $messages ?? trans('frontend');
    $siteName = $siteName ?? app(\App\Support\BrandData::class)->name();
    $paymentNames = $paymentNames ?? [];
    $hotline = (string) theme_setting('hotline');
    $email = (string) theme_setting('email');
    $text = fn (string $key): string => \App\Support\StoreContent::text($key);
    $socials = array_filter([
        'Facebook' => [(string) theme_setting('social_facebook'), 'f'],
        'Instagram' => [(string) theme_setting('social_instagram'), 'ig'],
        'YouTube' => [(string) theme_setting('social_youtube'), 'yt'],
    ], fn (array $social) => $social[0] !== '');
    $columns = [
        ['key' => 'support', 'title' => $text('footer_support_title'), 'items' => $footerSupportNav ?? []],
        ['key' => 'policy', 'title' => $text('footer_policy_title'), 'items' => $footerPolicyNav ?? []],
    ];
    $heading = 'text-base font-bold uppercase text-honey';
@endphp
<footer class="bg-night text-sm text-slate-200">
    <div class="container-page grid gap-x-8 gap-y-8 py-12 sm:grid-cols-2 lg:grid-cols-4">
        <div>
            <img src="{{ ($siteLogo ?? null) ?: asset('images/farm-market/logo.svg') }}" alt="{{ $siteName }}" width="48" height="48" loading="lazy" class="h-12 w-auto">
            <address class="mt-4 space-y-3 not-italic">
                <p>{{ $text('address') }}</p>
                <p>{{ $text('opening_hours') }}</p>
                @if ($hotline !== '')
                    <p><a href="tel:{{ preg_replace('/[^0-9+]/', '', $hotline) }}" class="inline-flex min-h-6 items-center hover:text-honey">{{ $hotline }}</a></p>
                @endif
                @if ($email !== '')
                    <p><a href="mailto:{{ $email }}" class="inline-flex min-h-6 items-center hover:text-honey">{{ $email }}</a></p>
                @endif
            </address>
        </div>

        @foreach ($columns as $column)
            @php $panelId = 'footer-'.$column['key'].'-menu'; @endphp
            {{-- Collapsible on small screens. --}}
            <div x-data="{ open: false }">
                <h2 class="{{ $heading }}">
                    <button type="button" class="flex w-full items-center justify-between uppercase sm:pointer-events-none" @click="open = ! open" :aria-expanded="open.toString()" aria-controls="{{ $panelId }}">
                        <span>{{ $column['title'] }}</span>
                        <span class="sm:hidden" aria-hidden="true" x-text="open ? '−' : '+'">+</span>
                    </button>
                </h2>
                <ul id="{{ $panelId }}" class="mt-4 hidden space-y-2.5 sm:!block" :class="open && '!block'">
                    @forelse ($column['items'] as $item)
                        <li>@include('frontend.components.nav-link', ['item' => $item, 'class' => 'inline-flex min-h-6 items-center hover:text-honey'])</li>
                    @empty
                        <li class="text-slate-400">{{ $messages['no_menu_items'] }}</li>
                    @endforelse
                </ul>
            </div>
        @endforeach

        <div>
            <h2 class="{{ $heading }}">{{ $text('footer_services_title') }}</h2>
            <p class="mt-4 leading-6">{{ $text('footer_services_text') }}</p>
            @if ($paymentNames !== [])
                <ul class="mt-4 flex flex-wrap gap-2" aria-label="{{ $messages['payment_methods'] }}">
                    @foreach ($paymentNames as $name)
                        <li class="rounded-md bg-white px-2.5 py-1 text-xs font-bold text-ink">{{ $name }}</li>
                    @endforeach
                </ul>
            @endif
            @if ($socials !== [])
                <ul class="mt-5 flex gap-3" aria-label="{{ $messages['follow_us'] }}">
                    @foreach ($socials as $label => [$url, $short])
                        <li><a href="{{ $url }}" target="_blank" rel="noreferrer" aria-label="{{ $label }}" class="flex h-9 w-9 items-center justify-center rounded-full bg-honey font-bold text-ink hover:bg-white">{{ $short }}</a></li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>

    <div class="bg-honey text-ink">
        <p class="container-page py-3 text-center text-xs font-bold">&copy; {{ date('Y') }} {{ $siteName }}. {{ $text('footer_note') }}</p>
    </div>
</footer>
