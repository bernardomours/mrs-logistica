@php use App\Support\Numero; @endphp

<div class="space-y-4">
    <x-portal.seletor :rotulo="'Semana '.$resumo->semana->semana.'/'.$resumo->semana->ano"
        :detalhe="$resumo->semana->inicio->format('d/m/Y').' a '.$resumo->semana->fim->format('d/m/Y')"
        :anterior="'irParaSemana(\''.$anterior.'\')'" :proximo="$ehAtual ? null : 'irParaSemana(\''.$proxima.'\')'"
        :atual="$ehAtual ? null : 'irParaSemana(\''.$semanaAtualChave.'\')'" atual-rotulo="Ir para a semana atual" />

    @can('portal.registrar_viagens')
        <a href="{{ route('portal.viagens.registrar') }}" wire:navigate class="btn btn-primario min-h-11 w-full sm:w-auto">
            <x-ui.icon name="plus" class="size-4" /> Registrar viagem
        </a>
    @endcan

    <div class="grid grid-cols-2 gap-3">
        <div class="rounded-2xl border border-borda bg-white p-4 shadow-cartao">
            <p class="text-xs font-medium text-gray-500">Viagens conferidas</p>
            <p class="mt-1 text-xl font-semibold text-tinta">{{ $resumo->qtdViagens }}</p>
        </div>
        <div class="rounded-2xl border border-borda bg-white p-4 shadow-cartao">
            <p class="text-xs font-medium text-gray-500">Comissão da semana</p>
            <p class="mt-1 text-xl font-semibold text-roxo-700">R$ {{ Numero::formatar($resumo->comissao) }}</p>
        </div>
    </div>

    <p class="text-xs text-gray-500">Viagens que você registra ficam <strong>aguardando conferência</strong> e só entram na comissão depois que o escritório confirmar.</p>

    @include('livewire.portal._viagens', ['viagens' => $resumo->viagens, 'prefixo' => $resumo->semana->chave(), 'vazio' => 'Nenhuma viagem nesta semana.'])
</div>
