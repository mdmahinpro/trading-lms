<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\VipMember;
use Illuminate\Http\Request;

class VipController extends Controller
{
    public function index(Request $request)
    {
        $q = VipMember::query()->latest();

        if ($search = $request->query('q')) {
            $q->where(fn ($w) => $w->where('account_id', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"));
        }
        if ($broker = $request->query('broker')) {
            $q->where('broker', $broker);
        }

        return view('admin.vip.index', [
            'members' => $q->paginate(25)->withQueryString(),
            'brokers' => VipMember::query()->distinct()->pluck('broker'),
            'activeBroker' => $request->query('broker'),
            'search' => $search,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'broker' => ['required', 'in:exness,quotex,binance,pocket_option,other'],
            'account_id' => ['required', 'string', 'max:60'],
            'email' => ['required', 'email', 'max:190'],
            'member_label' => ['nullable', 'string', 'max:60'],
            'status' => ['required', 'in:active,inactive'],
        ]);

        $data['broker'] = strtolower($data['broker']);

        VipMember::updateOrCreate(
            ['broker' => $data['broker'], 'account_id' => $data['account_id'], 'email' => strtolower($data['email'])],
            $data
        );

        return back()->with('status', 'VIP member saved.');
    }

    public function update(Request $request, VipMember $vipMember)
    {
        $data = $request->validate([
            'member_label' => ['nullable', 'string', 'max:60'],
            'status' => ['required', 'in:active,inactive'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $vipMember->update($data);

        return back()->with('status', 'VIP member updated.');
    }

    public function destroy(VipMember $vipMember)
    {
        $vipMember->delete();

        return back()->with('status', 'VIP member removed.');
    }

    /** CSV import: columns broker, account_id, email, [status], [member_label] */
    public function import(Request $request)
    {
        $request->validate(['file' => ['required', 'file', 'mimes:csv,txt', 'max:4096']]);

        $handle = fopen($request->file('file')->getRealPath(), 'r');
        if (! $handle) {
            return back()->withErrors(['file' => 'Could not read the file.']);
        }

        $header = array_map(fn ($h) => strtolower(trim((string) $h)), fgetcsv($handle) ?: []);
        $map = array_flip($header);
        if (! isset($map['account_id'], $map['email'])) {
            fclose($handle);

            return back()->withErrors(['file' => 'CSV needs at least "broker, account_id, email" columns.']);
        }

        $imported = 0;
        $skipped = 0;
        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) < 2) {
                continue;
            }
            $account = trim((string) ($row[$map['account_id']] ?? ''));
            $email = strtolower(trim((string) ($row[$map['email']] ?? '')));
            $broker = strtolower(trim((string) ($row[$map['broker'] ?? -1] ?? 'exness'))) ?: 'exness';

            if ($account === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $skipped++;
                continue;
            }

            VipMember::updateOrCreate(
                ['broker' => $broker, 'account_id' => $account, 'email' => $email],
                [
                    'status' => strtolower(trim((string) ($row[$map['status'] ?? -1] ?? 'active'))) ?: 'active',
                    'member_label' => trim((string) ($row[$map['member_label'] ?? -1] ?? '')) ?: null,
                ]
            );
            $imported++;
        }
        fclose($handle);

        return back()->with('status', "Imported {$imported} VIP members".($skipped ? ", skipped {$skipped} invalid rows" : '').'.');
    }
}
