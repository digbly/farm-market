<div class="space-y-8">
    @if (! empty($sidebarMenu))
        <nav aria-label="{{ __('frontend.categories') }}">
            <h2 class="text-sm font-bold uppercase text-ink">{{ __('frontend.categories') }}</h2>
            <ul class="mt-2 divide-y divide-dashed divide-slate-300">
                @foreach ($sidebarMenu as $item)
                    <li>@include('frontend.components.nav-link', ['item' => $item, 'class' => 'block py-3 text-sm hover:text-clay'])</li>
                @endforeach
            </ul>
        </nav>
    @endif
    @foreach ($sidebarWidgets ?? [] as $widget)
        @include('frontend.components.widget-renderer', ['widget' => $widget])
    @endforeach
</div>
