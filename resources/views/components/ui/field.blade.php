{{-- Rótulo + controle + erro. Uso: <x-ui.field label="Nome" name="form.nome" required> <input class="campo" wire:model="form.nome"> </x-ui.field> --}}
@props(['label', 'name', 'required' => false, 'hint' => null])

<div {{ $attributes->class('min-w-0') }}>
    <label class="rotulo" @if ($for ?? false) for="{{ $for }}" @endif>
        {{ $label }}@if ($required)<span class="text-laranja-600" aria-hidden="true"> *</span><span class="sr-only"> (obrigatório)</span>@endif
    </label>

    {{ $slot }}

    @error($name)
        <p class="mt-1.5 flex items-start gap-1.5 text-xs font-semibold text-red-700" role="alert">
            <x-ui.icon name="alert" class="mt-px size-3.5 shrink-0" /> <span>{{ $message }}</span>
        </p>
    @else
        @if ($hint)
            <p class="mt-1.5 text-xs text-gray-500">{{ $hint }}</p>
        @endif
    @enderror
</div>
