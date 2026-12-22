{{-- Marca da matriz de perfis. $valor: sim, se_editar ou nao. --}}
@if ($valor === 'sim')
    <span class="inline-grid size-5 place-items-center bg-roxo-600 text-white" title="Permitido"><x-ui.icon name="check" class="size-3.5" /><span class="sr-only">Permitido</span></span>
@elseif ($valor === 'se_editar')
    <span class="inline-grid size-5 place-items-center border border-roxo-600 text-roxo-700" title="Filial com Visualizar e editar"><x-ui.icon name="check" class="size-3.5" /><span class="sr-only">Se a filial permitir edição</span></span>
@else
    <span class="inline-grid size-5 place-items-center text-gray-300" title="Sem acesso">—<span class="sr-only">Sem acesso</span></span>
@endif
