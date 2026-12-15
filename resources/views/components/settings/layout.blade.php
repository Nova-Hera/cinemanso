<div class="cm-settings">
    <nav aria-label="Configurações da conta">
        @foreach (['profile' => 'Perfil', 'password' => 'Senha', 'appearance' => 'Aparência'] as $section => $label)
            <a href="{{ route('settings.'.$section) }}"
                @if($current === $section) aria-current="page" @endif wire:navigate>
                {{ $label }}
            </a>
        @endforeach
    </nav>
    <div class="cm-settings__panel">
        <header class="cm-form-title">
            <h2>{{ $heading ?? '' }}</h2>
            <p>{{ $subheading ?? '' }}</p>
        </header>
        @if ($current !== 'appearance' && \App\Support\Studio::active() && auth()->id() === 1)
            <p class="cm-notice" role="note">A conta de demonstração não tem senha de acesso. Para testar a troca de senha ou a exclusão, saia e crie uma conta local.</p>
        @endif
        {{ $slot }}
    </div>
</div>
