<section>
    <header>
        <h2 class="text-lg font-medium text-gray-900">
            {{ __('Update Password') }}
        </h2>

        <p class="mt-1 text-sm text-gray-600">
            {{ __('Ensure your account is using a long, random password to stay secure.') }}
        </p>
    </header>

    <form method="post" action="{{ route('password.update') }}" class="mt-6 space-y-6">
        @csrf
        @method('put')

        {{-- bag="updatePassword": esta página tiene varios formularios y cada uno muestra solo sus errores --}}
        <x-form-input name="current_password" id="update_password_current_password" :label="__('Current Password')"
                      type="password" bag="updatePassword" autocomplete="current-password" />
        <x-form-input name="password" id="update_password_password" :label="__('New Password')"
                      type="password" bag="updatePassword" autocomplete="new-password" />
        <x-form-input name="password_confirmation" id="update_password_password_confirmation" :label="__('Confirm Password')"
                      type="password" bag="updatePassword" autocomplete="new-password" />

        <div class="flex items-center gap-4">
            <x-primary-button>{{ __('Save') }}</x-primary-button>

            @if (session('status') === 'password-updated')
                <p
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition
                    x-init="setTimeout(() => show = false, 2000)"
                    class="text-sm text-gray-600"
                >{{ __('Saved.') }}</p>
            @endif
        </div>
    </form>
</section>
