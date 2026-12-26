{{-- Avisos rápidos. Recebe o evento Livewire "toast" e o flash de sessão "toast". --}}
@php($flash = session('toast'))

<div
    x-data="{
        itens: [],
        adicionar(mensagem, tipo = 'sucesso') {
            const id = Date.now() + Math.random();
            this.itens.push({ id, mensagem, tipo });
            setTimeout(() => this.remover(id), tipo === 'erro' ? 8000 : 5000);
        },
        remover(id) { this.itens = this.itens.filter((i) => i.id !== id); },
    }"
    x-init="@if ($flash) adicionar(@js($flash['mensagem'] ?? ''), @js($flash['tipo'] ?? 'sucesso')) @endif"
    x-on:toast.window="adicionar($event.detail.mensagem, $event.detail.tipo)"
    class="pointer-events-none fixed inset-x-0 bottom-0 z-50 flex flex-col items-center gap-2 p-3 sm:top-16 sm:bottom-auto sm:items-end sm:p-5 lg:top-[4.5rem] print:hidden"
    aria-live="polite"
>
    <template x-for="item in itens" :key="item.id">
        <div
            x-transition:enter="transition duration-150 ease-out"
            x-transition:enter-start="translate-y-2 opacity-0 sm:translate-x-3 sm:translate-y-0"
            x-transition:leave="transition duration-100 ease-in"
            x-transition:leave-end="opacity-0"
            class="pointer-events-auto flex w-full max-w-sm items-start gap-3 overflow-hidden rounded-lg border border-l-4 bg-white py-3 pr-3 pl-3.5 text-[13px] shadow-lg"
            :class="{
                'border-emerald-200 border-l-emerald-500': item.tipo === 'sucesso',
                'border-red-200 border-l-red-500': item.tipo === 'erro',
                'border-amber-200 border-l-amber-500': item.tipo === 'aviso',
                'border-aco-200 border-l-aco-500': item.tipo === 'info',
            }"
            :role="item.tipo === 'erro' ? 'alert' : 'status'"
        >
            <span class="mt-px shrink-0"
                :class="{
                    'text-emerald-600': item.tipo === 'sucesso',
                    'text-red-600': item.tipo === 'erro',
                    'text-amber-600': item.tipo === 'aviso',
                    'text-aco-600': item.tipo === 'info',
                }">
                <template x-if="item.tipo === 'sucesso'"><x-ui.icon name="check-circle" class="size-[18px]" /></template>
                <template x-if="item.tipo === 'erro'"><x-ui.icon name="x-circle" class="size-[18px]" /></template>
                <template x-if="item.tipo === 'aviso'"><x-ui.icon name="alert" class="size-[18px]" /></template>
                <template x-if="item.tipo === 'info'"><x-ui.icon name="info" class="size-[18px]" /></template>
            </span>
            <p class="flex-1 pt-px font-medium text-tinta" x-text="item.mensagem"></p>
            <button type="button" class="-my-1 grid size-8 shrink-0 place-items-center rounded-sm text-gray-400 hover:bg-gray-100 hover:text-gray-600" x-on:click="remover(item.id)" aria-label="Fechar aviso">
                <x-ui.icon name="x" class="size-4" />
            </button>
        </div>
    </template>
</div>
