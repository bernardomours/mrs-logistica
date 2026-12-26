@php use App\Support\Numero; @endphp

<div class="space-y-4">
    <x-portal.seletor :rotulo="'Semana '.$resumo->semana->semana.'/'.$resumo->semana->ano"
        :detalhe="$resumo->semana->inicio->format('d/m/Y').' a '.$resumo->semana->fim->format('d/m/Y')"
        :anterior="'irParaSemana(\''.$anterior.'\')'" :proximo="$ehAtual ? null : 'irParaSemana(\''.$proxima.'\')'"
        :atual="$ehAtual ? null : 'irParaSemana(\''.$semanaAtualChave.'\')'" atual-rotulo="Ir para a semana atual" />

    <a href="{{ route('portal.viagens.registrar') }}" wire:navigate class="btn btn-primario min-h-11 w-full sm:w-auto">
        <x-ui.icon name="plus" class="size-4" /> Registrar viagem
    </a>

    <div class="faixa grid-cols-2 ">
        <div>
            <p class="legenda">Viagens conferidas</p>
            <p class="numero mt-1 text-[22px] whitespace-nowrap sm:text-[26px] leading-none font-semibold text-tinta">{{ $resumo->qtdViagens }}</p>
        </div>
        <div>
            <p class="legenda">Faturamento da semana</p>
            <p class="numero mt-1 text-[22px] whitespace-nowrap sm:text-[26px] leading-none font-semibold text-aco-700">R$ {{ Numero::formatar($resumo->comissao) }}</p>
        </div>
    </div>

    <p class="text-xs text-gray-500">Viagens registradas ou alteradas ficam <strong>aguardando conferência</strong> e só entram no faturamento após confirmação.</p>

    @include('livewire.portal._viagens', ['viagens' => $resumo->viagens, 'prefixo' => $resumo->semana->chave(), 'vazio' => 'Nenhuma viagem nesta semana.'])
</div>
