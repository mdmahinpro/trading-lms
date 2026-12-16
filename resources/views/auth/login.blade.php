@extends('layouts.public', ['title' => 'Log in — '.setting('brand.name')])

@section('content')
<div class="container-site flex min-h-[70vh] items-center justify-center py-16">
    <div class="w-full max-w-md card-dark p-8">
        <h1 class="text-2xl font-bold">Welcome back</h1>
        <p class="mt-1 text-sm text-white/50">Log in to access your courses and support.</p>

        @if(session('status'))
            <div class="mt-4 rounded-lg border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-300">{{ session('status') }}</div>
        @endif
        @if($errors->any())
            <div class="mt-4 rounded-lg border border-red-500/30 bg-red-500/10 px-4 py-3 text-sm text-red-300">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('login.store') }}" class="mt-6 space-y-4">@csrf
            <div>
                <label class="mb-1 block text-xs text-white/50">Email</label>
                <input name="email" type="email" value="{{ old('email') }}" class="field" required autofocus>
            </div>
            <div>
                <label class="mb-1 block text-xs text-white/50">Password</label>
                <input name="password" type="password" class="field" required>
            </div>
            <label class="flex items-center gap-2 text-sm text-white/60">
                <input type="checkbox" name="remember"> Remember me
            </label>
            <div class="text-right">
                <a href="{{ route('password.request') }}" class="text-xs text-white/50 underline hover:text-white/80">Forgot your password?</a>
            </div>
            <button class="btn-gold w-full">Log in</button>
        </form>

        <p class="mt-5 text-center text-sm text-white/50">
            New here? <a href="{{ route('register') }}" class="font-semibold text-[var(--color-gold)]">Create an account</a>
        </p>
    </div>
</div>
@endsection
