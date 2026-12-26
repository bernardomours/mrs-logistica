{{-- Título da página. `eyebrow` é aceito por compatibilidade, mas não aparece: o caminho já está na barra superior. --}}
@props(['eyebrow' => null, 'title', 'subtitle' => null])

<div {{ $attributes->class('mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between') }}>
    <div class="min-w-0">
        <h1 class="text-[26px] leading-[1.1] font-semibold tracking-[0.01em] break-words text-tinta sm:text-[30px]">{{ $title }}</h1>
        @if ($subtitle)
            <p class="mt-1.5 max-w-3xl text-[13px] leading-relaxed text-gray-500">{{ $subtitle }}</p>
        @endif
    </div>

    @isset($actions)
        <div class="flex shrink-0 flex-wrap items-center gap-2 [&>*]:max-sm:flex-1">{{ $actions }}</div>
    @endisset
</div>
