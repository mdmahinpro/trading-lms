@extends('layouts.public', ['title' => 'Contact Us — '.setting('brand.name'), 'metaDescription' => 'Get in touch with our support team by email, ticket or Telegram.'])

@section('content')
<section class="border-b border-white/10 bg-gradient-to-b from-[#0a0a0a] to-black py-16">
    <div class="container-site text-center">
        <p class="eyebrow">Support</p>
        <h1 class="mt-3 text-4xl font-extrabold">Contact <span class="text-gold-gradient">Us</span></h1>
        <p class="mx-auto mt-3 max-w-lg text-sm text-white/55">{{ setting('contact.response_time') }} · {{ setting('contact.availability') }}</p>
    </div>
</section>

<section class="py-16">
    <div class="container-site grid gap-8 lg:grid-cols-[1fr_1.2fr]">
        <div class="space-y-3">
            <a href="mailto:{{ setting('contact.email') }}" class="card-dark block p-5">
                <p class="text-sm font-semibold">✉ Email</p>
                <p class="mt-1 text-xs text-white/50">{{ setting('contact.email') }}</p>
            </a>
            <a href="{{ route('support.index') }}" class="card-dark block p-5">
                <p class="text-sm font-semibold">☏ Support Ticket</p>
                <p class="mt-1 text-xs text-white/50">Log in to open and track a ticket</p>
            </a>
            <a href="{{ setting('social.telegram_main', '#') }}" target="_blank" rel="noopener" class="card-dark block p-5">
                <p class="text-sm font-semibold">➤ Telegram</p>
                <p class="mt-1 text-xs text-white/50">{{ setting('social.telegram_public_id') }}</p>
            </a>
        </div>

        <div class="card-dark p-6">
            <h2 class="mb-4 text-lg font-semibold">Send us a message</h2>

            @if(session('status'))
                <div class="mb-4 rounded-lg border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-300">{{ session('status') }}</div>
            @endif
            @if($errors->any())
                <div class="mb-4 rounded-lg border border-red-500/30 bg-red-500/10 px-4 py-3 text-sm text-red-300">
                    <ul class="list-inside list-disc">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                </div>
            @endif

            <form method="POST" action="{{ route('contact.store') }}" class="space-y-3">@csrf
                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-xs text-white/50">Name</label>
                        <input name="name" value="{{ old('name') }}" class="field" required>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs text-white/50">Email</label>
                        <input name="email" type="email" value="{{ old('email') }}" class="field" required>
                    </div>
                </div>
                <div>
                    <label class="mb-1 block text-xs text-white/50">Subject</label>
                    <input name="subject" value="{{ old('subject') }}" class="field">
                </div>
                <div>
                    <label class="mb-1 block text-xs text-white/50">Message</label>
                    <textarea name="message" rows="6" class="field" required>{{ old('message') }}</textarea>
                </div>
                <button class="btn-gold">Send message</button>
            </form>
        </div>
    </div>
</section>
@endsection
