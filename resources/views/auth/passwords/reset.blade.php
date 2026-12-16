@extends('layouts.public', ['title' => 'Choose a new password — '.setting('brand.name')])

@section('content')
<div class="container-site flex min-h-[70vh] items-center justify-center py-16">
    <div class="w-full max-w-md card-dark p-8">
        <h1 class="text-2xl font-bold">Choose a new password</h1>
        <p class="mt-1 text-sm text-white/50">
            Pick something you will remember. At least 8 characters.
        </p>

        @if($errors->any())
            <div class="mt-4 rounded-lg border border-red-500/30 bg-red-500/10 px-4 py-3 text-sm text-red-300">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('password.update') }}" class="mt-6 space-y-4">@csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <div>
                <label class="mb-1 block text-xs text-white/50">Email</label>
                <input name="email" type="email" value="{{ old('email', $email) }}" class="field" required>
            </div>
            <div>
                <label class="mb-1 block text-xs text-white/50">New password</label>
                <input name="password" type="password" class="field" required autocomplete="new-password">
            </div>
            <div>
                <label class="mb-1 block text-xs text-white/50">Type the new password again</label>
                <input name="password_confirmation" type="password" class="field" required autocomplete="new-password">
            </div>
            <button class="btn-gold w-full">Save my new password</button>
        </form>

        <p class="mt-5 text-center text-sm text-white/50">
            <a href="{{ route('login') }}" class="font-semibold text-[var(--color-gold)]">Back to log in</a>
        </p>
    </div>
</div>
@endsection
