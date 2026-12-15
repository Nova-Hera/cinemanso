<?php

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Volt\Component;
use Livewire\WithFileUploads;

new class extends Component {
    use WithFileUploads;

    public string $name = '';
    public string $email = '';
    public string $profile_picture = '';
    public $photo = null;
    public ?string $banner_path = null;
    public $banner = null;

    /**
     * The default avatar filename — never deleted when replaced.
     */
    private const DEFAULT_PICTURE = 'default-profile.png';

    /**
     * Mount the component.
     */
    public function mount(): void
    {
        $this->name = Auth::user()->name;
        $this->email = Auth::user()->email;
        $this->profile_picture = Auth::user()->profile_picture ?: self::DEFAULT_PICTURE;
        $this->banner_path = Auth::user()->banner;
    }

    /**
     * Update the profile information for the currently authenticated user.
     */
    public function updateProfileInformation(): void
    {
        $user = Auth::user();

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],

            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($user->id)
            ],

            'photo' => ['nullable', 'image', 'max:2048'],
            'banner' => ['nullable', 'image', 'max:2048'],
        ]);

        $values = ['name' => $validated['name'], 'email' => $validated['email']];
        if (!$this->saveProfile($values, ['photo' => $this->photo, 'banner' => $this->banner])) {
            return;
        }

        $this->profile_picture = $user->profile_picture ?: self::DEFAULT_PICTURE;
        $this->banner_path = $user->banner;
        $this->banner = $this->photo = null;
        $this->dispatch('profile-updated', name: $user->name);
    }

    public function removeBanner(): void
    {
        if ($this->saveProfile(['banner' => null], [])) {
            $this->resetErrorBag('banner');
            $this->banner_path = $this->banner = null;
        }
    }

    private function saveProfile(array $values, array $uploads): bool
    {
        $this->resetErrorBag('profile');
        $pending = [];
        $field = 'profile';
        try {
            foreach (array_filter($uploads) as $field => $file) {
                $column = $field === 'photo' ? 'profile_picture' : 'banner';
                $folder = $field === 'photo' ? 'profile-pictures' : 'banners';
                $path = $folder.'/'.$file->hashName();
                $pending[] = $path;
                // Livewire's storeAs returns a path even when the disk rejects the write.
                $stream = $file->readStream();
                try {
                    if (!is_resource($stream) || !Storage::disk('public')->put($path, $stream)) {
                        throw new \RuntimeException('Could not store profile media.');
                    }
                } finally {
                    if (is_resource($stream)) {
                        fclose($stream);
                    }
                }
                $values[$column] = $path;
            }

            $field = 'profile';
            $saved = DB::transaction(function () use ($values) {
                $user = User::lockForUpdate()->findOrFail(Auth::id());
                $previous = [$user->profile_picture, $user->banner];
                $user->fill($values);
                if ($user->isDirty('email')) {
                    $user->email_verified_at = null;
                }
                if (!$user->save()) {
                    throw new \RuntimeException('Profile save was cancelled.');
                }

                $obsolete = array_diff($previous, [$user->profile_picture, $user->banner]);
                DB::afterCommit(fn () => $this->discardMedia($obsolete));

                return $user;
            });
        } catch (\Throwable $error) {
            $this->discardMedia($pending);
            report($error);
            $this->addError($field, $field === 'profile'
                ? 'Não foi possível salvar o perfil. Tente novamente.'
                : 'Não foi possível salvar a imagem. Tente novamente.');

            return false;
        }

        Auth::user()->setRawAttributes($saved->getAttributes(), true);

        return true;
    }

    private function discardMedia(array $paths): void
    {
        foreach (array_filter($paths) as $path) {
            if ($path === self::DEFAULT_PICTURE) {
                continue;
            }
            try {
                if (!Storage::disk('public')->delete($path)) {
                    throw new \RuntimeException('Could not remove unused profile media.');
                }
            } catch (\Throwable $error) {
                // Cleanup must not undo a successful save or delete its replacement.
                report($error);
            }
        }
    }

    /**
     * Send an email verification notification to the current user.
     */
    public function resendVerificationNotification(): void
    {
        $user = Auth::user();

        if ($user->hasVerifiedEmail()) {
            $this->redirectIntended(default: route('home', absolute: false));

            return;
        }

        $user->sendEmailVerificationNotification();

        Session::flash('status', 'verification-link-sent');
    }
}; ?>

<section class="w-full">
    @include('partials.settings-heading')

    <x-settings.layout current="profile" :heading="__('Perfil')" :subheading="__('Escolha como você aparece para o grupo e atualize seu e-mail.')">
        <form wire:submit="updateProfileInformation" class="my-6 w-full space-y-6">
            <div class="space-y-4">
                <flux:label>{{ __('Imagens do perfil') }}</flux:label>

                <div>
                    <div class="cm-banner">
                        @php $bannerPreview = $banner?->isPreviewable() ? $banner->temporaryUrl() : ($banner_path ? \App\Support\Studio::asset($banner_path) : null); @endphp
                        @if ($bannerPreview)
                            <img src="{{ $bannerPreview }}" alt="">
                        @else
                            <x-auth-panorama />
                        @endif
                    </div>
                    @if ($photo?->isPreviewable())
                        <img class="cm-avatar-preview object-cover" src="{{ $photo->temporaryUrl() }}" alt="Prévia da foto de perfil">
                    @else
                        <x-cm-avatar :user="auth()->user()" class="cm-avatar-preview" />
                    @endif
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
                <flux:input wire:model="email" :label="__('E-mail')" type="email" required autocomplete="email" />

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
