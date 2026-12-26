@props(['title' => null, 'description' => null, 'flush' => false])

<section {{ $attributes->class('painel') }}>
    @if ($title || isset($actions))
        <header class="flex flex-wrap items-start justify-between gap-3 border-b border-gray-100 px-5 py-4 sm:px-6">
            <div class="min-w-0">
                @if ($title)
                    <h2 class="text-[15px] font-semibold tracking-[0.03em] text-tinta">{{ $title }}</h2>
                @endif
                @if ($description)
                    <p class="mt-0.5 text-[13px] text-gray-500">{{ $description }}</p>
                @endif
            </div>
            @isset($actions)
                <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
            @endisset
        </header>
    @endif

    <div @class(['p-5 sm:p-6', '!p-0' => $flush])>
        {{ $slot }}
    </div>
</section>
