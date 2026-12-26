<div>
    <x-ui.page-header eyebrow="MRS / Operação / ARLA 32" title="Nova compra de ARLA" subtitle="ARLA comprado à parte do diesel. Não entra na média km/l nem no acerto da semana do motorista." />

    <x-ui.formulario :voltar="route('arla.index')" rotulo="Lançar compra" titulo="Dados da compra">
        @include('livewire.arla._form')
    </x-ui.formulario>
</div>
