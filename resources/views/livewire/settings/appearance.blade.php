<?php

use Livewire\Volt\Component;

new class extends Component {
    //
}; ?>

<section class="w-full">
    @include('partials.settings-heading')

    <x-settings.layout current="appearance" :heading="__('Aparência')" :subheading=" __('Escolha um tema ou acompanhe a aparência do dispositivo.')">
        <x-palette-picker />
        @if (\App\Support\Frontend::emperor())
            <p class="palette-info">Imperador usa fundo preto. Ao voltar para Cinema, sua preferência de luminosidade será restaurada.</p>
        @else
        <flux:radio.group x-data variant="segmented" x-model="$flux.appearance" aria-label="Tema" class="cm-theme-grid">
            @foreach (['light' => 'Claro', 'dark' => 'Escuro', 'system' => 'Sistema'] as $key => $label)
                <flux:radio :value="$key">
                    <svg viewBox="0 0 160 103" width="160" height="103" aria-hidden="true" focusable="false">
                        @foreach (($key === 'system' ? ['light','dark'] : [$key]) as $theme)
                            <svg x="{{ $key === 'system' && $theme === 'dark' ? 80 : 0 }}"
                                 width="{{ $key === 'system' ? 80 : 160 }}" height="103"
                                 viewBox="{{ $key === 'system' && $theme === 'dark' ? 80 : 0 }} 0 {{ $key === 'system' ? 80 : 160 }} 103" overflow="hidden">
                                <rect width="160" height="103" fill="{{ $theme === 'light' ? '#faf6f1' : '#110f16' }}"/>
                                <circle cx="15" cy="14" r="5" fill="#ff754f"/>
                                <g fill="{{ $theme === 'light' ? '#261e29' : '#fff6ea' }}">
                                    <rect x="25" y="12" width="32" height="4" rx="2"/>
                                    <path d="M85 13h15m7 0h15m7 0h15" stroke="{{ $theme === 'light' ? '#645c67' : '#b6adbd' }}" stroke-width="3" stroke-linecap="round"/>
                                    <rect x="11" y="30" width="52" height="5" rx="2"/>
                                    <rect x="11" y="39" width="100" height="3" rx="1.5" opacity=".4"/>
                                </g>
                                @foreach (['#e58d67','#935472','#597981','#cf954c','#703e5d'] as $idx => $tone)
                                    <rect x="{{ 11 + 28*$idx }}" y="52" width="24" height="38" rx="3" fill="{{ $tone }}"/>
                                @endforeach
                            </svg>
                        @endforeach
                    </svg>
                    {{ $label }}
                </flux:radio>
            @endforeach
        </flux:radio.group>
        @endif
        <button type="button" class="cut-preference" onclick="document.getElementById('cinema-cuts').showModal()">Trocar versão do Cinemanso <span aria-hidden="true">↗</span></button>
    </x-settings.layout>
</section>
