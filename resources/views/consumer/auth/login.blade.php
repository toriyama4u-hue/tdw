<x-guest-layout>
    <div class="mb-6 text-center">
        <h1 class="text-2xl font-semibold text-gray-900">Consumer Portal Login</h1>
        <p class="text-sm text-gray-600">Use your <span class="font-medium text-gray-800">username</span> and password to sign in. (Not email)</p>
    </div>

    @if (session('status'))
        <div class="mb-4 rounded-md bg-blue-50 p-3 text-sm text-blue-800 border border-blue-200">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->has('username'))
        <div class="mb-4 rounded-md bg-red-50 p-3 text-sm text-red-700 border border-red-200">
            {{ $errors->first('username') }}
        </div>
    @endif

    <form method="POST" action="{{ route('consumer.login.store') }}" class="space-y-5">
        @csrf

        <!-- Username -->
        <div>
            <x-input-label for="username" :value="__('Username')" />
            <x-text-input id="username" name="username" type="text" class="block mt-1 w-full"
                :value="old('username')" required autofocus autocomplete="username" />
            <p class="mt-1 text-xs text-gray-500">Sign in with your assigned username (not email).</p>
            <x-input-error :messages="$errors->get('username')" class="mt-2" />
        </div>

        <!-- Password -->
        <div>
            <x-input-label for="password" :value="__('Password')" />
            <x-text-input id="password" name="password" type="password" class="block mt-1 w-full"
                required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Remember / Register -->
        <div class="flex items-center justify-between">
            <label for="remember" class="inline-flex items-center gap-2 text-sm text-gray-700">
                <input id="remember" name="remember" type="checkbox" value="1"
                       class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500"
                       @checked(old('remember')) />
                <span>{{ __('Remember me') }}</span>
            </label>

            <a href="{{ route('consumer.register') }}" class="text-sm text-indigo-600 hover:text-indigo-900">
                {{ __('Create an account') }}
            </a>
        </div>

        <x-primary-button class="w-full justify-center">
            {{ __('Sign in') }}
        </x-primary-button>

        <p class="text-xs text-gray-500 mt-2 text-center">Only consumer accounts can sign in here.</p>
    </form>
</x-guest-layout>
