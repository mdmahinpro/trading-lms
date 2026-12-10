@extends('layouts.app', ['title' => 'My Account'])

@section('content')
<h1 class="mb-6 text-2xl font-bold">My Account</h1>

@if(session('status'))
    <div class="mb-4 rounded-lg border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-300">{{ session('status') }}</div>
@endif
@if($errors->any())
    <div class="mb-4 rounded-lg border border-red-500/30 bg-red-500/10 px-4 py-3 text-sm text-red-300">
        <ul class="list-inside list-disc">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    </div>
@endif

<div class="grid gap-6 lg:grid-cols-2">
    <div class="card-dark p-6">
        <h2 class="mb-4 text-sm font-semibold">Profile</h2>
        <form method="POST" action="{{ route('account.update') }}" class="space-y-3">@csrf @method('PUT')
            <div>
                <label class="mb-1 block text-xs text-white/50">Name</label>
                <input name="name" value="{{ old('name', auth()->user()->name) }}" class="field" required>
            </div>
            <div>
                <label class="mb-1 block text-xs text-white/50">Email (read-only)</label>
                <input value="{{ auth()->user()->email }}" class="field opacity-60" disabled>
            </div>
            <div>
                <label class="mb-1 block text-xs text-white/50">Phone</label>
                <input name="phone" value="{{ old('phone', auth()->user()->phone) }}" class="field" required>
            </div>
            <button class="btn-gold !px-5 !py-2.5 text-xs">Save profile</button>
        </form>
    </div>

    <div class="card-dark p-6">
        <h2 class="mb-4 text-sm font-semibold">Change password</h2>
        <form method="POST" action="{{ route('account.password') }}" class="space-y-3">@csrf @method('PUT')
            <div>
                <label class="mb-1 block text-xs text-white/50">Current password</label>
                <input name="current_password" type="password" class="field" required>
            </div>
            <div>
                <label class="mb-1 block text-xs text-white/50">New password</label>
                <input name="password" type="password" class="field" required>
            </div>
            <div>
                <label class="mb-1 block text-xs text-white/50">Confirm new password</label>
                <input name="password_confirmation" type="password" class="field" required>
            </div>
            <button class="btn-gold !px-5 !py-2.5 text-xs">Update password</button>
        </form>
    </div>
</div>
@endsection
