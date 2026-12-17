<div class="flex flex-col gap-6">
    <x-auth-header :title="__('Crie uma conta')" :description="__('Insira seus dados abaixo para criar sua conta')" />

    <!-- Session Status -->
    <x-auth-session-status class="text-center" :status="session('status')" />

    <form wire:submit="register" class="flex flex-col gap-6">
        <!-- Name -->
        <flux:input
            wire:model="name"
            :label="'Nome'"
            type="text"
            required
            autofocus
            autocomplete="name"
            :placeholder="'Nome de usuário'"
        />

        <!-- Email Address -->
        <flux:input
            wire:model="email"
            :label="'Endereço de e-mail'"
            type="email"
            required
            autocomplete="email"
            placeholder="email@exemplo.com"
        />

        <!-- Password -->
        <flux:input
            wire:model="password"
            :label="'Senha'"
            type="password"
            required
            autocomplete="new-password"
            :placeholder="'Senha'"
            viewable
        />

        <!-- Confirm Password -->
        <flux:input
            wire:model="password_confirmation"
            :label="'Confirmar senha'"
            type="password"
            required
            autocomplete="new-password"
            :placeholder="'Senha'"
            viewable
        />

        <div class="flex items-center justify-end">
            <flux:button type="submit" variant="primary" class="w-full">
                Criar conta
            </flux:button>
        </div>
    </form>

    <div class="space-x-1 rtl:space-x-reverse text-center text-sm text-zinc-600 dark:text-zinc-400">
        <span>Já tem uma conta?</span>
        <flux:link :href="route('login')" wire:navigate>Logar</flux:link>
    </div>
</div>
