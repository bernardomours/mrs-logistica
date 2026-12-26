{{-- Moldura padrão das páginas Create/Edit. O componente Livewire precisa ter o método salvar(). --}}
@props(['voltar', 'rotulo' => 'Salvar', 'titulo' => 'Dados do cadastro', 'descricao' => 'Os campos marcados com * são obrigatórios.'])

<form wire:submit="salvar" novalidate class="max-w-5xl">
    <section class="painel">
        <div class="grid lg:grid-cols-[15rem_minmax(0,1fr)]">
            <header class="border-b border-gray-100 px-5 py-4 sm:px-6 lg:border-r lg:border-b-0 lg:py-6">
                <h2 class="text-[15px] font-semibold tracking-[0.03em] text-tinta">{{ $titulo }}</h2>
                @if ($descricao)
                    <p class="mt-1 text-[13px] leading-relaxed text-gray-500">{{ $descricao }}</p>
                @endif
            </header>
            <div class="p-5 sm:p-6">
                {{ $slot }}
            </div>
        </div>

        <footer class="flex flex-col-reverse gap-2 border-t border-gray-100 bg-gray-50/70 px-5 py-3.5 sm:flex-row sm:justify-end sm:px-6">
            <a href="{{ $voltar }}" wire:navigate class="btn btn-secundario">Cancelar</a>
            <button type="submit" class="btn btn-primario min-w-32" wire:loading.attr="disabled" wire:target="salvar">
                <span wire:loading.remove wire:target="salvar">{{ $rotulo }}</span>
                <span wire:loading wire:target="salvar">Salvando…</span>
            </button>
        </footer>
    </section>
</form>
