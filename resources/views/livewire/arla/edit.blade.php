<div>
    <x-ui.page-header eyebrow="MRS / Operação / ARLA 32" title="Editar compra de ARLA" :subtitle="$form->compra?->data_compra->format('d/m/Y')" />

    <x-ui.formulario :voltar="route('arla.index')" rotulo="Salvar alterações" titulo="Dados da compra">
        @include('livewire.arla._form')
    </x-ui.formulario>
</div>
