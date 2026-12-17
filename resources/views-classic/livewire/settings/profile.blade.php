<section class="w-full">
    @include('partials.settings-heading')

    <x-settings.layout :heading="__('Perfil')" :subheading="__('Atualiza tuas informações de perfil abaixo')">
        <form wire:submit="updateProfileInformation" class="my-6 w-full space-y-6">
            <div class="space-y-4">
                <flux:label>{{ __('Imagens do perfil') }}</flux:label>

                <div>
                    <div class="relative w-full overflow-hidden border border-zinc-200 dark:border-zinc-700 bg-gradient-to-br from-green-100 to-zinc-100 dark:from-green-950 dark:to-zinc-900" style="aspect-ratio: 4.8 / 1">
                        @php $bannerPreview = $banner?->isPreviewable() ? $banner->temporaryUrl() : ($banner_path ? \App\Support\Studio::asset($banner_path) : null); @endphp
                        @if ($bannerPreview)
                            <img
                                src="{{ $bannerPreview }}"
                                alt=""
                                class="absolute inset-0 h-full w-full object-cover"
                            />
                        @endif
                    </div>
                    <div class="-mt-7 flex px-3">
                        <span class="relative flex h-16 w-16 shrink-0 overflow-hidden rounded-full border-[3px] border-white dark:border-zinc-800">
                            @if ($photo?->isPreviewable())
                                <img src="{{ $photo->temporaryUrl() }}" alt="{{ $name }}" class="h-full w-full object-cover" />
                            @else
                                <x-cm-avatar :user="auth()->user()" class="h-full w-full" />
                            @endif
                        </span>
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="flex min-w-0 flex-col gap-1">
                        <flux:label>{{ __('Foto de perfil') }}</flux:label>
                        <x-image-picker-button property="photo">{{ __('Escolher foto') }}</x-image-picker-button>
                        <div wire:loading wire:target="photo" class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('Enviando…') }}</div>
                        @error('photo')
                            <span class="text-xs text-red-500">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="flex min-w-0 flex-col gap-1">
                        <flux:label>{{ __('Banner') }}</flux:label>
                        <x-image-picker-button property="banner">{{ __('Escolher banner') }}</x-image-picker-button>
                        <span class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('Proporção 4,8:1 (1920×400), até 2 MB. O centro da imagem é o que sempre aparece.') }}</span>
                        <div wire:loading wire:target="banner" class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('Enviando…') }}</div>
                        @error('banner')
                            <span class="text-xs text-red-500">{{ $message }}</span>
                        @enderror
                        @if ($banner_path && ! $banner)
                            <button type="button" wire:click="removeBanner" wire:confirm="Remover o banner atual do perfil?" class="self-start cursor-pointer text-xs text-zinc-500 underline hover:text-red-500 dark:text-zinc-400">
                                {{ __('Remover banner') }}
                            </button>
                        @endif
                    </div>
                </div>

                @if ($photo || $banner)
                    <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('Imagem nova escolhida. Clique em Salvar para aplicar.') }}</p>
                @endif
            </div>

            <flux:input wire:model="name" :label="__('Nome')" type="text" required autofocus autocomplete="name" />

            <div>
                <flux:input wire:model="email" :label="__('Email')" type="email" required autocomplete="email" />

                @if (auth()->user() instanceof \Illuminate\Contracts\Auth\MustVerifyEmail &&! auth()->user()->hasVerifiedEmail())
                    <div>
                        <flux:text class="mt-4">
                            {{ __('Seu endereço de email não está verificado.') }}

                            <flux:link class="text-sm cursor-pointer" wire:click.prevent="resendVerificationNotification">
                                {{ __('Clique aqui para reenviar o email de verificação.') }}
                            </flux:link>
                        </flux:text>

                        @if (session('status') === 'verification-link-sent')
                            <flux:text class="mt-2 font-medium !dark:text-green-400 !text-green-600">
                                {{ __('Um novo link de verificação foi enviado para o seu endereço de email.') }}
                            </flux:text>
                        @endif
                    </div>
                @endif
            </div>

            @error('profile')
                <p role="alert" class="text-sm text-red-500">{{ $message }}</p>
            @enderror

            <div class="flex items-center gap-4">
                <div class="flex items-center justify-end">
                    <flux:button variant="primary" type="submit" class="w-full">{{ __('Salvar') }}</flux:button>
                </div>

                <x-action-message class="me-3" on="profile-updated">
                    {{ __('Salvo.') }}
                </x-action-message>
            </div>
        </form>

        <livewire:settings.delete-user-form />
    </x-settings.layout>
</section>
