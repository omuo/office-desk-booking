{{-- Selector de idioma · Language switcher --}}
<div class="{{ $class ?? '' }} inline-flex items-center gap-1 text-xs font-semibold" role="group" aria-label="{{ __('Idioma') }}">
    @foreach (['es' => 'ES', 'en' => 'EN'] as $code => $txt)
        @if (app()->getLocale() === $code)
            <span class="rounded-md bg-ink px-1.5 py-0.5 text-white" aria-current="true" lang="{{ $code }}">{{ $txt }}</span>
        @else
            <a class="rounded-md px-1.5 py-0.5 text-slate-500 hover:text-ink" href="{{ route('locale', $code) }}" lang="{{ $code }}" hreflang="{{ $code }}"
               title="{{ $code === 'es' ? 'Español' : 'English' }}">{{ $txt }}</a>
        @endif
    @endforeach
</div>
