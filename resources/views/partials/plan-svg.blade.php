{{-- Plano como SVG: fondo (SVG saneado incrustado o imagen PNG/JPG) y capa de puestos que pinta el JavaScript. --}}
@php($W = $plan->width ?: 1000)
@php($H = $plan->height ?: 600)
<svg class="plan-svg block h-auto w-full" viewBox="0 0 {{ $W }} {{ $H }}" data-w="{{ $W }}" data-h="{{ $H }}" role="group" aria-label="{{ __('Plano de la oficina') }}" xmlns="http://www.w3.org/2000/svg">
    <g data-wrap><g data-rot>
        <g data-bg aria-hidden="true">
            @if ($inner = $plan->svgInner())
                {!! $inner !!}
            @else
                <image href="{{ route('plan.image', $plan) }}?v={{ $plan->updated_at?->timestamp }}" x="0" y="0" width="{{ $W }}" height="{{ $H }}" preserveAspectRatio="none"/>
            @endif
        </g>
        <g data-desks></g>
    </g></g>
</svg>
