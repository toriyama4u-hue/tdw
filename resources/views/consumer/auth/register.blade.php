<x-guest-layout>
    <div class="mb-6">
        <h1 class="text-2xl font-semibold text-gray-900">Create a Consumer Account</h1>
        <p class="text-sm text-gray-600">Register to access your consumer dashboard, bills, usage, and notifications.</p>
    </div>

    <form method="POST" action="{{ route('consumer.register.store') }}" class="space-y-4">
        @csrf

        <!-- Name -->
        <div>
            <x-input-label for="name" :value="__('Full Name')" />
            <x-text-input id="name" name="name" type="text" class="block mt-1 w-full"
                :value="old('name')" required autofocus autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <!-- Phone -->
        <div>
            <x-input-label for="phone" :value="__('Phone (11 digits)')" />
            <x-text-input id="phone" name="phone" type="text" class="block mt-1 w-full"
                :value="old('phone')" required autocomplete="tel" placeholder="09XXXXXXXXX"
                inputmode="numeric" pattern="\d{11}" maxlength="11" />
            <p class="mt-1 text-xs text-gray-500">Use your 11-digit mobile number (e.g., 09123456789).</p>
            <x-input-error :messages="$errors->get('phone')" class="mt-2" />
        </div>

        <!-- Email (optional) -->
        <div>
            <x-input-label for="email" :value="__('Email (optional)')" />
            <x-text-input id="email" name="email" type="email" class="block mt-1 w-full"
                :value="old('email')" autocomplete="email" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Address -->
        <div>
            <x-input-label for="address" :value="__('Address')" />
            <textarea id="address" name="address" rows="2" required
                class="mt-1 block w-full rounded-md border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">{{ old('address') }}</textarea>
            <x-input-error :messages="$errors->get('address')" class="mt-2" />
        </div>

        <!-- Barangay -->
        <div>
            <x-input-label for="barangay_id" :value="__('Barangay')" />
            <select id="barangay_id" name="barangay_id" required
                    class="mt-1 block w-full rounded-md border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                <option value="">{{ __('Select a barangay') }}</option>
                @foreach(($barangays ?? []) as $b)
                    <option value="{{ $b->id }}" @selected(old('barangay_id') == $b->id)>{{ $b->name }}</option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('barangay_id')" class="mt-2" />
        </div>

        <!-- Sitio -->
        <div>
            <x-input-label for="sitio" :value="__('Sitio')" />
            <x-text-input id="sitio" name="sitio" type="text" class="block mt-1 w-full"
                :value="old('sitio')" required />
            <x-input-error :messages="$errors->get('sitio')" class="mt-2" />
        </div>

        <!-- Username -->
        <div>
            <x-input-label for="username" :value="__('Username')" />
            <x-text-input id="username" name="username" type="text" class="block mt-1 w-full"
                :value="old('username')" required autocomplete="username" maxlength="50" />
            <p class="mt-1 text-xs text-gray-500">Maximum 50 characters. You will use this to sign in.</p>
            <x-input-error :messages="$errors->get('username')" class="mt-2" />
        </div>

        <!-- Password -->
        <div>
            <x-input-label for="password" :value="__('Password')" />
            <x-text-input id="password" name="password" type="password" class="block mt-1 w-full"
                required autocomplete="new-password" minlength="8" />
            <p class="mt-1 text-xs text-gray-500">Minimum 8 characters.</p>
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Confirm Password -->
        <div>
            <x-input-label for="password_confirmation" :value="__('Confirm Password')" />
            <x-text-input id="password_confirmation" name="password_confirmation" type="password" class="block mt-1 w-full"
                required autocomplete="new-password" />
        </div>

        <div class="flex items-center justify-between pt-2">
            <a href="{{ route('consumer.login') }}"
               class="underline text-sm text-indigo-600 hover:text-indigo-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                {{ __('Already registered? Sign in') }}
            </a>

            <x-primary-button class="ms-3">
                {{ __('Create account') }}
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
