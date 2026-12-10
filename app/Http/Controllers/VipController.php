<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\VipCheckLog;
use App\Models\VipMember;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class VipController extends Controller
{
    public function check(Request $request)
    {
        $data = $request->validate([
            'broker' => ['required', 'string', 'max:40'],
            'account_id' => ['required', 'string', 'max:60'],
            'email' => ['required', 'email', 'max:190'],
            'cf-turnstile-response' => ['nullable', 'string'],
        ]);

        // Turnstile is enforced only when admin has configured keys.
        $secret = Setting::get('vip.turnstile_secret_key');
        if ($secret) {
            $ok = $this->verifyTurnstile($request->input('cf-turnstile-response'), $secret, $request->ip());
            if (! $ok) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Verification failed. Please refresh and try again.',
                ], 422);
            }
        }

        $broker = strtolower(trim($data['broker']));
        $account = trim($data['account_id']);
        $email = strtolower(trim($data['email']));

        $member = VipMember::query()
            ->where('broker', $broker)
            ->where('account_id', $account)
            ->whereRaw('LOWER(email) = ?', [$email])
            ->where('status', 'active')
            ->first();

        VipCheckLog::create([
            'broker' => $broker,
            'account_id' => $account,
            'email' => $email,
            'found' => (bool) $member,
            'ip' => $request->ip(),
        ]);

        if ($member) {
            $member->update(['last_checked_at' => now()]);

            return response()->json([
                'status' => 'active',
                'label' => $member->member_label ?: 'VIP Member',
                'message' => 'Your VIP membership is active. Welcome back!',
                'telegram' => Setting::get('social.telegram_main'),
            ]);
        }

        // Same generic response for wrong ID or wrong email — never reveal which.
        return response()->json([
            'status' => 'not_found',
            'message' => 'No VIP membership found for those details. If you opened your account under our link, allow up to 24 hours for activation or contact support.',
        ]);
    }

    private function verifyTurnstile(?string $token, string $secret, ?string $ip): bool
    {
        if (! $token) {
            return false;
        }

        try {
            $res = Http::asForm()->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                'secret' => $secret,
                'response' => $token,
                'remoteip' => $ip,
            ]);

            return (bool) ($res->json('success') ?? false);
        } catch (\Throwable $e) {
            report($e);

            return false;
        }
    }
}
