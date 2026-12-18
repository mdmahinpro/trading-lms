@if(setting('chat.enabled', '1') === '1')
<div x-data="chatWidget()" x-init="init()" class="fixed bottom-5 right-5 z-[60]">
    {{-- Panel --}}
    <div x-show="open" x-cloak x-transition.origin.bottom.right
         class="mb-4 flex h-[520px] w-[min(360px,calc(100vw-2.5rem))] flex-col overflow-hidden rounded-2xl border border-white/10 bg-[var(--color-ink-card)] shadow-2xl">
        {{-- Header --}}
        <div class="flex items-center justify-between border-b border-white/10 px-4 py-3">
            <div>
                <p class="text-sm font-semibold">{{ setting('brand.name') }}</p>
                <p class="text-[11px] text-white/50">We usually reply within 24 hours</p>
            </div>
            <button @click="open = false" class="rounded-md p-1 text-white/50 hover:text-white" aria-label="Close chat">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
        </div>

        {{-- Tabs --}}
        <div class="grid grid-cols-2 border-b border-white/10 text-xs font-semibold">
            <button @click="tab = 'support'" class="py-2.5" :class="tab === 'support' ? 'border-b-2 border-[var(--color-gold)] text-white' : 'text-white/50'">Support</button>
            <button @click="tab = 'ai'" class="py-2.5" :class="tab === 'ai' ? 'border-b-2 border-[var(--color-gold)] text-white' : 'text-white/50'">AI Assistant</button>
        </div>

        {{-- Support tab --}}
        <div x-show="tab === 'support'" class="flex flex-1 flex-col overflow-y-auto p-4 text-sm">
            <p class="mb-4 text-white/60">Hi, how can I help? Send us a message and our team will get back to you.</p>
            <form @submit.prevent="sendTicket()" class="mt-auto space-y-2">
                <input x-model="ticket.name" class="field !py-2" placeholder="Your name" required>
                <input x-model="ticket.email" type="email" class="field !py-2" placeholder="Your email" required>
                <textarea x-model="ticket.message" class="field !py-2" rows="4" placeholder="Describe your issue" required></textarea>
                <button class="btn-gold w-full !py-2.5" :disabled="ticket.sending">
                    <span x-text="ticket.sending ? 'Sending…' : 'Send message'"></span>
                </button>
                <p x-show="ticket.done" class="text-center text-xs text-emerald-400">Message sent — we'll reply by email.</p>
                <p x-show="ticket.error" class="text-center text-xs text-red-400" x-text="ticket.error"></p>
            </form>
        </div>

        {{-- AI tab --}}
        <div x-show="tab === 'ai'" class="flex flex-1 flex-col overflow-hidden">
            <div x-ref="aiBody" class="flex-1 space-y-3 overflow-y-auto p-4 text-sm">
                <template x-for="(m, i) in ai.messages" :key="i">
                    <div :class="m.role === 'user' ? 'text-right' : ''">
                        <div class="inline-block max-w-[85%] rounded-xl px-3 py-2"
                             :class="m.role === 'user' ? 'bg-[var(--color-gold)] text-[#121212]' : 'bg-white/8 text-white/90'"
                             x-text="m.body"></div>
                    </div>
                </template>
                <p x-show="ai.loading" class="text-xs text-white/40">Typing…</p>
            </div>
            <form @submit.prevent="askAi()" class="border-t border-white/10 p-3">
                <div class="flex gap-2">
                    <input x-model="ai.input" class="field !py-2" placeholder="Ask about our courses…">
                    <button class="btn-gold !px-4 !py-2" aria-label="Send">➔</button>
                </div>
            </form>
        </div>
    </div>

    {{-- FAB --}}
    <button @click="open = !open"
            class="flex h-16 w-16 items-center justify-center rounded-full text-[#121212] shadow-[0_0_20px_rgba(255,162,31,0.4)] transition-all duration-300 hover:shadow-[0_0_30px_rgba(255,162,31,0.6)] hover:scale-105"
            style="background-image:linear-gradient(135deg,var(--color-gold),var(--color-gold-deep))"
            aria-label="Open chat">
        <svg x-show="!open" class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 10h8M8 14h5m-1 6a9 9 0 10-3.5-.7L3 21l1.7-4.5A9 9 0 0012 20z"/></svg>
        <svg x-show="open" x-cloak class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/></svg>
    </button>
</div>

<script>
function chatWidget() {
    return {
        open: false,
        tab: 'support',
        ticket: { name: '', email: '', message: '', sending: false, done: false, error: '' },
        ai: { messages: [], input: '', loading: false },
        init() {
            this.ai.messages.push({ role: 'assistant', body: 'Hi! Ask me anything about our courses and services.' });
        },
        token() {
            let t = localStorage.getItem('chat_token');
            if (!t) { t = crypto.randomUUID(); localStorage.setItem('chat_token', t); }
            return t;
        },
        async sendTicket() {
            this.ticket.sending = true; this.ticket.done = false; this.ticket.error = '';
            try {
                const res = await fetch('{{ route('chat.ticket') }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
                    body: JSON.stringify(this.ticket),
                });
                const data = await res.json();
                if (!res.ok) throw new Error(data.message || 'Could not send.');
                this.ticket.done = true;
                this.ticket.name = this.ticket.email = this.ticket.message = '';
            } catch (e) { this.ticket.error = e.message; }
            this.ticket.sending = false;
        },
        async askAi() {
            const q = this.ai.input.trim();
            if (!q || this.ai.loading) return;
            this.ai.messages.push({ role: 'user', body: q });
            this.ai.input = ''; this.ai.loading = true;
            this.scrollAi();
            try {
                const res = await fetch('{{ route('chat.ai') }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
                    body: JSON.stringify({ message: q, token: this.token() }),
                });
                const data = await res.json();
                this.ai.messages.push({ role: 'assistant', body: data.answer || 'Sorry, something went wrong.' });
            } catch (e) {
                this.ai.messages.push({ role: 'assistant', body: 'Connection error. Please try again or contact support.' });
            }
            this.ai.loading = false;
            this.scrollAi();
        },
        scrollAi() {
            this.$nextTick(() => { const b = this.$refs.aiBody; if (b) b.scrollTop = b.scrollHeight; });
        },
    };
}
</script>
@endif
