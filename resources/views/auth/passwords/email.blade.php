@extends('layouts.public', ['title' => 'Reset your password — '.setting('brand.name')])

@section('content')
<div class="container-site flex min-h-[70vh] items-center justify-center py-16">
    <div class="w-full max-w-md card-dark p-8">
        <h1 class="text-2xl font-bold">Forgot your password?</h1>
        <p class="mt-1 text-sm text-white/50">
            Enter the email address you use for your account. We will send you a link to choose a new password.
        </p>

        @if(session('status'))
            <div class="mt-4 rounded-lg border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-300">{{ session('status') }}</div>
        @endif
        @if($errors->any())
            <div class="mt-4 rounded-lg border border-red-500/30 bg-red-500/10 px-4 py-3 text-sm text-red-300">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('password.email') }}" class="mt-6 space-y-4">@csrf
            <div>
                <label class="mb-1 block text-xs text-white/50">Email</label>
                <input name="email" type="email" value="{{ old('email') }}" class="field" required autofocus>
            </div>
            <button class="btn-gold w-full">Send the reset link</button>
        </form>

        <p class="mt-5 text-center text-sm text-white/50">
            Remembered it? <a href="{{ route('login') }}" class="font-semibold text-[var(--color-gold)]">Back to log in</a>
        </p>
    </div>
</div>
@endsection
