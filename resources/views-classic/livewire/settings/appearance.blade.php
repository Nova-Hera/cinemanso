<section class="w-full">
    @include('partials.settings-heading')

    <x-settings.layout :heading="__('Aparência')" :subheading=" __('Atualizai as configurações de aparência do vosso perfil abaixo')">
        <flux:radio.group x-data variant="segmented" x-model="$flux.appearance">
            <flux:radio value="light" icon="sun">{{ __('Claro') }}</flux:radio>
            <flux:radio value="dark" icon="moon">{{ __('Escuro') }}</flux:radio>
            <flux:radio value="system" icon="computer-desktop">{{ __('Sistema') }}</flux:radio>
        </flux:radio.group>
        <button type="button" class="cut-preference" onclick="document.getElementById('cinema-cuts').showModal()">Trocar versão do Cinemanso <span aria-hidden="true">↗</span></button>
    </x-settings.layout>
</section>
