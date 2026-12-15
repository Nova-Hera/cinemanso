<?php

use Illuminate\Support\Facades\Password;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('components.layouts.auth')] class extends Component {
    public string $email = '';

    /**
     * Send a password reset link to the provided email address.
     */
    public function sendPasswordResetLink(): void
    {
        $this->validate([
            'email' => ['required', 'string', 'email'],
        ]);

        Password::sendResetLink($this->only('email'));

        session()->flash('status', __('Um link de redefinição de senha será enviado se a conta existir.'));
    }
}; ?>

<div class="flex flex-col gap-6">
    <x-auth-header :title="__('Recuperar acesso')" :description="__('Enviaremos um link para o e-mail da sua conta.')" />

    <!-- Session Status -->
    <x-auth-session-status class="text-center" :status="session('status')" />

    <form wire:submit="sendPasswordResetLink" class="flex flex-col gap-6">
        <!-- Email Address -->
        <flux:input
            wire:model="email"
            :label="__('Endereço de e-mail')"
            type="email"
            required
            autofocus
            placeholder="email@exemplo.com"
        />

        <flux:button variant="primary" type="submit" class="w-full">{{ __('Enviar link') }}</flux:button>
    </form>

    <div class="space-x-1 rtl:space-x-reverse text-center text-sm text-zinc-400">
        <span>{{ __('Lembrou a senha?') }}</span>
        <flux:link :href="route('login')" wire:navigate>{{ __('Entrar') }}</flux:link>
    </div>
</div>
