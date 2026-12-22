{{-- Título da página. `eyebrow` é aceito por compatibilidade, mas não aparece: o caminho já está na barra superior. --}}
@props(['eyebrow' => null, 'title', 'subtitle' => null])

<div {{ $attributes->class('mb-6 flex flex-col gap-4 border-b border-borda pb-5 sm:flex-row sm:items-end sm:justify-between') }}>
    <div class="min-w-0">
        <h1 class="text-2xl leading-tight font-semibold text-tinta sm:text-[28px]">{{ $title }}</h1>
        @if ($subtitle)
            <p class="mt-1 max-w-3xl text-sm text-gray-500">{{ $subtitle }}</p>
        @endif
    </div>

    @isset($actions)
        <div class="flex shrink-0 flex-wrap items-center gap-2">{{ $actions }}</div>
    @endisset
</div>
