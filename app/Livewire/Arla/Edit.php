<?php

namespace App\Livewire\Arla;

use App\Models\CompraArla;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;

#[Layout('components.layouts.app')]
#[Title('Editar compra de ARLA')]
class Edit extends Create
{
    public function mount(?CompraArla $compraArla = null): void
    {
        Gate::authorize('update', $compraArla);

        $this->form->preencher($compraArla);
    }

    public function salvar(): void
    {
        Gate::authorize('update', $this->form->compra);

        $this->gravarComNota(fn (?string $foto) => $this->form->atualizar($foto));

        $this->toastNaProximaPagina('Compra de ARLA atualizada.');
        $this->redirectRoute('arla.index', navigate: true);
    }

    public function render(): View
    {
        return view('livewire.arla.edit', $this->opcoes());
    }
}
