<div class="mb-9 text-center">
    <{{ $tag ?? 'h2' }} class="section-title {{ $class ?? 'text-ink' }}">{{ $title }}</{{ $tag ?? 'h2' }}>
    @if (! empty($subtitle))
        <p class="mx-auto mt-3 max-w-2xl text-sm leading-6 {{ $class ?? 'text-slate-500' }}">{{ $subtitle }}</p>
    @endif
</div>
