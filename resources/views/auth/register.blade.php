@extends('layouts.public', ['title' => 'Create account — '.setting('brand.name')])

@section('content')
<div class="container-site flex min-h-[70vh] items-center justify-center py-16">
    <div class="w-full max-w-md card-dark p-8">
        <h1 class="text-2xl font-bold">Create your account</h1>
        <p class="mt-1 text-sm text-white/50">Register now — our team will approve your account shortly.</p>

        @if($errors->any())
            <div class="mt-4 rounded-lg border border-red-500/30 bg-red-500/10 px-4 py-3 text-sm text-red-300">
                <ul class="list-inside list-disc">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
        @endif

        <form method="POST" action="{{ route('register.store') }}" class="mt-6 space-y-4">@csrf
            <div>
                <label class="mb-1 block text-xs text-white/50">Full name</label>
                <input name="name" value="{{ old('name') }}" class="field" required autofocus>
            </div>
            <div>
                <label class="mb-1 block text-xs text-white/50">Email</label>
                <input name="email" type="email" value="{{ old('email') }}" class="field" required>
            </div>
            <div>
                <label class="mb-1 block text-xs text-white/50">Phone (with country code)</label>
                <input name="phone" value="{{ old('phone') }}" class="field" placeholder="+8801XXXXXXXXX" required>
            </div>
            <div>
                <label class="mb-1 block text-xs text-white/50">Password</label>
                <input name="password" type="password" class="field" required>
            </div>
            <div>
                <label class="mb-1 block text-xs text-white/50">Confirm password</label>
                <input name="password_confirmation" type="password" class="field" required>
            </div>
            <button class="btn-gold w-full">Create account</button>
        </form>

        <p class="mt-5 text-center text-sm text-white/50">
            Already registered? <a href="{{ route('login') }}" class="font-semibold text-[var(--color-gold)]">Log in</a>
        </p>
    </div>
</div>
@endsection
