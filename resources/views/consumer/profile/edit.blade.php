@extends('layouts.Consumer')

@section('title', 'Profile')

@section('content')
@php
    /** @var \App\Models\User|null $u */
    $u = auth('consumer')->user();
    $photo = $u ? (string) ($u->getAttribute('profile_photo_url') ?? '') : '';
    $display = $u ? (string) ($u->getAttribute('display_name') ?? $u->getAttribute('name') ?? 'User') : 'User';
    $initial = strtoupper(mb_substr($display, 0, 1));
@endphp

<div class="mb-8">
    <h1 class="text-2xl font-semibold text-gray-900">Profile</h1>
    <p class="text-sm text-gray-600">Manage your account profile and avatar</p>
</div>

<div class="card bg-white rounded-xl shadow-sm border border-gray-200 p-5 max-w-3xl">
    <div class="flex items-start gap-5">
        <div class="shrink-0">
            <div class="relative">
                <img id="avatarPreview" src="{{ $photo }}" alt="Avatar"
                     class="h-20 w-20 rounded-full object-cover border border-gray-200 @if(!$photo) hidden @endif">
                @if(! $photo)
                    <div id="avatarFallback" class="h-20 w-20 rounded-full bg-gradient-to-br from-indigo-500 to-blue-500 text-white flex items-center justify-center text-2xl font-semibold">
                        {{ $initial }}
                    </div>
                @else
                    <div id="avatarFallback" class="hidden"></div>
                @endif
            </div>
        </div>

        <div class="flex-1 min-w-0">
            <div class="mb-4">
                <div class="text-sm text-gray-500">Signed in as</div>
                <div class="mt-0.5 text-lg font-semibold text-gray-900">{{ $display }}</div>
                @if($u && $u->getAttribute('email'))
                    <div class="text-sm text-gray-600">{{ $u->getAttribute('email') }}</div>
                @endif
            </div>

            <form method="POST" action="{{ route('consumer.profile.update') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf

                <div>
                    <label for="avatar" class="block text-sm font-medium text-gray-700">Profile photo</label>
                    <input id="avatar" name="avatar" type="file" accept="image/png,image/jpeg,image/webp"
                           class="mt-1 block w-full text-sm text-gray-700 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-semibold
                                  file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                    <p class="mt-1 text-xs text-gray-500">Accepted types: JPG, PNG, WebP. Max size: 2 MB. Images are resized to a max of 512x512.</p>
                    @error('avatar')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex items-center gap-3">
                    <button type="submit"
                            class="btn-primary inline-flex items-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700 focus-ring">
                        Save
                    </button>
                    <a href="{{ route('consumer.dashboard') }}"
                       class="btn-secondary inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 focus-ring">
                        Cancel
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
(function(){
    const input = document.getElementById('avatar');
    const preview = document.getElementById('avatarPreview');
    const fallback = document.getElementById('avatarFallback');

    if (!input) return;

    input.addEventListener('change', (e) => {
        const [file] = input.files || [];
        if (!file) return;

        if (!file.type.match(/image\/(png|jpeg|webp)/)) {
            alert('Please choose a JPG, PNG, or WebP image.');
            input.value = '';
            return;
        }
        if (file.size > 2 * 1024 * 1024) { // 2 MB
            alert('Image exceeds 2 MB.');
            input.value = '';
            return;
        }

        const url = URL.createObjectURL(file);
        if (preview) {
            preview.src = url;
            preview.classList.remove('hidden');
        }
        if (fallback) {
            fallback.classList.add('hidden');
        }
    });
})();
</script>
@endsection