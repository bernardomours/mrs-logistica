{{-- Menu "Mais ações" de uma linha de lista. Fica em posição fixa para não ser cortado pela rolagem da tabela. Itens: botões ou links com a classe "menu-opcao". --}}
@props(['rotulo' => 'Mais ações'])

<div class="relative inline-block text-left" x-data="{
        aberto: false,
        pos: '',
        abrir() {
            const caixa = this.$refs.botao.getBoundingClientRect();
            const embaixo = window.innerHeight - caixa.bottom > 220;
            this.pos = `right: ${Math.max(8, window.innerWidth - caixa.right)}px; ` + (embaixo ? `top: ${caixa.bottom + 4}px;` : `bottom: ${window.innerHeight - caixa.top + 4}px;`);
            this.aberto = true;
            this.$nextTick(() => this.$refs.lista.querySelector('button, a')?.focus());
        },
     }"
     x-on:keydown.escape.window="aberto = false" x-on:scroll.window="aberto = false" x-on:resize.window="aberto = false">
    <button type="button" x-ref="botao" x-on:click="aberto ? aberto = false : abrir()" :aria-expanded="aberto.toString()" aria-haspopup="menu"
            class="btn btn-secundario btn-icone" aria-label="{{ $rotulo }}" title="{{ $rotulo }}">
        <x-ui.icon name="dots" class="size-5" />
    </button>

    <div x-cloak x-show="aberto" x-ref="lista" x-on:click.outside="if (! $refs.botao.contains($event.target)) aberto = false" x-on:click="aberto = false"
         x-transition:enter="transition duration-100 ease-out" x-transition:enter-start="scale-95 opacity-0"
         class="fixed z-50 min-w-52 origin-top-right overflow-hidden rounded-lg border border-borda bg-white py-1 shadow-lg" :style="pos" role="menu">
        {{ $slot }}
    </div>
</div>
