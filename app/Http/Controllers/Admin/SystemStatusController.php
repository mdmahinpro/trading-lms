<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\SystemTestMail;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;

/**
 * A single screen that tells a non-technical site owner whether everything is
 * working, and gives them safe buttons to fix the things they can fix.
 *
 * The whole point is that the owner never has to open a terminal to answer
 * "is the site okay?". Every check states what it means in plain language and
 * what to do about it when it fails.
 */
class SystemStatusController extends Controller
{
    public function index()
    {
        $checks = $this->runChecks();

        return view('admin.system.index', [
            'checks' => $checks,
            'failures' => collect($checks)->where('state', 'fail')->count(),
            'warnings' => collect($checks)->where('state', 'warn')->count(),
            'recentBackups' => $this->recentBackups(),
            'certStats' => $this->certificateStats(),
            'maintenanceOn' => (bool) Setting::get('site.maintenance'),
            'appUrl' => config('app.url'),
        ]);
    }

    /**
     * Put the site into (or take it out of) maintenance mode.
     *
     * Admins are never locked out — otherwise turning maintenance on by
     * accident would need a server operator to undo it.
     */
    public function toggleMaintenance(Request $request)
    {
        $request->validate([
            'enabled' => ['required', 'boolean'],
        ]);

        Setting::set('site.maintenance', $request->boolean('enabled') ? '1' : '0', 'boolean', 'system');

        return back()->with('status', $request->boolean('enabled')
            ? 'Maintenance mode is ON. Visitors see a holding message; admins can still sign in.'
            : 'Maintenance mode is OFF. The site is public again.');
    }

    /** Run a backup right now and report the result in plain language. */
    public function runBackup(Request $request)
    {
        $request->validate([
            'destinations' => ['nullable', 'string', 'max:500'],
        ]);

        $destinations = $request->input('destinations');
        $arguments = ['--no-interaction'];

        if ($destinations) {
            $arguments[] = '--destinations='.$destinations;
        }

        $exit = Artisan::call('backup:run', $arguments);
        $output = trim(Artisan::output());

        if ($exit !== 0) {
            return back()->with('error', 'The backup did not finish. Details: '.($output ?: 'unknown error'));
        }

        return back()->with('status', 'Backup completed. '.$output);
    }

    /** Verify the most recent backup can actually be decrypted. */
    public function verifyBackup(Request $request)
    {
        $request->validate([
            'file' => ['nullable', 'string', 'max:500'],
        ]);

        $file = $request->input('file') ?: $this->latestBackupPath();

        if (! $file) {
            return back()->with('error', 'There is no backup file yet. Run a backup first.');
        }

        $arguments = ['file' => $file];
        if ($request->filled('key')) {
            $arguments['--key'] = $request->input('key');
        }

        $exit = Artisan::call('backup:verify', $arguments);
        $output = trim(Artisan::output());

        if ($exit !== 0) {
            return back()->with('error', 'That backup could not be verified. Details: '.($output ?: 'unknown error'));
        }

        return back()->with('status', 'Backup verified. '.$output);
    }

    /**
     * Rebuild the PDF files for certificates that are missing their file.
     *
     * Certificates are issued in the database, but each one also has a PDF on
     * disk. If the disk copy is lost, the student sees an empty download.
     */
    public function regenerateCertificates(Request $request)
    {
        $request->validate([
            'user' => ['nullable', 'string', 'max:190'],
        ]);

        $arguments = [];
        if ($request->filled('user')) {
            $arguments['--user'] = $request->input('user');
        }

        $exit = Artisan::call('certificates:issue', $arguments);
        $output = trim(Artisan::output());

        if ($exit !== 0) {
            return back()->with('error', 'Certificate generation did not finish. Details: '.($output ?: 'unknown error'));
        }

        return back()->with('status', 'Certificate PDFs regenerated. '.$output);
    }

    /** Send a test email so the owner can confirm mail works. */
    public function sendTestEmail(Request $request)
    {
        $request->validate([
            'to' => ['nullable', 'email', 'max:190'],
        ]);

        $to = $request->input('to') ?: (setting('contact.email') ?: config('mail.from.address'));

        try {
            Mail::to($to)->send(new SystemTestMail);
        } catch (\Throwable $e) {
            return back()->with('error', 'The test email could not be sent: '.$e->getMessage());
        }

        return back()->with('status', 'Test email sent to '.$to.'. Check that inbox (and the spam folder).');
    }

    /**
     * The health checks, each with a plain-language explanation.
     *
     * @return array<int, array<string, mixed>>
     */
    private function runChecks(): array
    {
        $checks = [];

        $checks[] = $this->check('Database', 'Students, courses and orders are stored here.', function () {
            DB::connection()->getPdo();
            $count = DB::table('users')->count();

            return [
                'state' => 'ok',
                'detail' => 'Connected. '.$count.' user accounts.',
                'fix' => null,
            ];
        });

        $checks[] = $this->check('Application URL', 'Links in emails and certificates use this address.', function () {
            $url = rtrim((string) config('app.url'), '/');
            $host = parse_url($url, PHP_URL_HOST) ?: '';

            if ($url === '' || $host === '') {
                return [
                    'state' => 'fail',
                    'detail' => 'APP_URL is not set, so generated links will point at the wrong place.',
                    'fix' => 'Ask your developer to set APP_URL in the .env file to https://'.($host ?: 'yourdomain.com'),
                ];
            }

            // A localhost URL is the classic sign the .env was never updated
            // for production. Links in emails would not work for students.
            if (str_contains($host, '127.0.0.1') || str_contains($host, 'localhost')) {
                return [
                    'state' => 'fail',
                    'detail' => 'APP_URL still points at a local computer ('.$url.'). Students clicking links in emails will not reach the site.',
                    'fix' => 'Ask your developer to set APP_URL in the .env file to the real domain.',
                ];
            }

            if (! str_starts_with($url, 'https://')) {
                return [
                    'state' => 'warn',
                    'detail' => 'APP_URL uses http://. It should use https:// so browsers do not flag the site as insecure.',
                    'fix' => 'Ask your developer to set APP_URL to https://'.$host,
                ];
            }

            return [
                'state' => 'ok',
                'detail' => 'Set to '.$url,
                'fix' => null,
            ];
        });

        $checks[] = $this->check('Debug mode', 'When off, errors are hidden from visitors.', function () {
            if (config('app.debug')) {
                return [
                    'state' => 'fail',
                    'detail' => 'Debug mode is ON. Visitors can see error pages that may expose private information.',
                    'fix' => 'Ask your developer to set APP_DEBUG=false in the .env file.',
                ];
            }

            return ['state' => 'ok', 'detail' => 'Off — errors stay private.', 'fix' => null];
        });

        $checks[] = $this->check('Website maintenance', 'Turn this on while you make changes.', function () {
            $on = (bool) Setting::get('site.maintenance');

            return [
                'state' => $on ? 'warn' : 'ok',
                'detail' => $on ? 'ON — visitors see a holding message.' : 'Off — the site is open to the public.',
                'fix' => null,
            ];
        });

        $checks[] = $this->check('Disk space', 'Uploads, certificates and backups all live on the server disk.', function () {
            $path = storage_path();
            $free = @disk_free_space($path);

            if ($free === false) {
                return ['state' => 'warn', 'detail' => 'Could not read the free space.', 'fix' => null];
            }

            $freeGb = $free / 1024 / 1024 / 1024;

            if ($freeGb < 1) {
                return [
                    'state' => 'fail',
                    'detail' => sprintf('Only %.1f GB free. Uploads and certificates will start failing.', $freeGb),
                    'fix' => 'Ask your developer to free up space on the server.',
                ];
            }

            if ($freeGb < 5) {
                return [
                    'state' => 'warn',
                    'detail' => sprintf('%.1f GB free. That is getting low.', $freeGb),
                    'fix' => 'Ask your developer to clear old backups.',
                ];
            }

            return ['state' => 'ok', 'detail' => sprintf('%.1f GB free.', $freeGb), 'fix' => null];
        });

        $checks[] = $this->check('Uploaded files and certificates', 'Student uploads and certificate PDFs are stored here.', function () {
            $target = public_path('storage');

            if (! is_link($target) && ! is_dir($target)) {
                return [
                    'state' => 'fail',
                    'detail' => 'The storage link is missing, so certificates and uploads cannot be downloaded.',
                    'fix' => 'Ask your developer to run "php artisan storage:link" on the server.',
                ];
            }

            $pdfs = File::glob(storage_path('app/public/certificates/*.pdf'));
            $count = count($pdfs);

            return [
                'state' => 'ok',
                'detail' => $count.' certificate PDF(s) on disk.',
                'fix' => null,
            ];
        });

        $checks[] = $this->check('Backup encryption key', 'Backups are encrypted with this key. Without it they cannot be restored.', function () {
            $key = config('services.backup.encryption_key') ?: env('BACKUP_ENCRYPTION_KEY');

            if (! $key) {
                return [
                    'state' => 'fail',
                    'detail' => 'No backup encryption key is set. Backups would be unreadable.',
                    'fix' => 'Ask your developer to set BACKUP_ENCRYPTION_KEY in the .env file.',
                ];
            }

            return ['state' => 'ok', 'detail' => 'A key is set.', 'fix' => null];
        });

        $checks[] = $this->check('Outgoing email', 'Enrollments and receipts are sent to students.', function () {
            $mailer = config('mail.default');

            if ($mailer === 'log' || $mailer === 'array') {
                return [
                    'state' => 'fail',
                    'detail' => 'Email is not actually being sent — it is only written to a log file.',
                    'fix' => 'Ask your developer to configure MAIL_MAILER=smtp and the Hostinger mail credentials.',
                ];
            }

            return [
                'state' => 'ok',
                'detail' => 'Using the "'.str_replace('_', ' ', (string) $mailer).'" mailer.',
                'fix' => null,
            ];
        });

        $checks[] = $this->check('Cache and queues', 'Background jobs (emails, certificates) run through these.', function () {
            $cache = config('cache.default');
            $queue = config('queue.default');

            return [
                'state' => 'ok',
                'detail' => 'Cache: '.$cache.'. Queue: '.$queue.'.',
                'fix' => null,
            ];
        });

        return $checks;
    }

    /**
     * Run one check and turn any error into a readable failure.
     *
     * @return array<string, mixed>
     */
    private function check(string $name, string $explanation, callable $callback): array
    {
        try {
            $result = $callback();
        } catch (\Throwable $e) {
            return [
                'name' => $name,
                'explanation' => $explanation,
                'state' => 'fail',
                'detail' => 'The check could not run: '.$e->getMessage(),
                'fix' => 'Ask your developer to look at the application log.',
            ];
        }

        return array_merge([
            'name' => $name,
            'explanation' => $explanation,
        ], $result);
    }

    /** The newest backup files, newest first. */
    private function recentBackups(): array
    {
        $dir = storage_path('app/backups');

        if (! is_dir($dir)) {
            return [];
        }

        $files = File::files($dir);
        usort($files, fn ($a, $b) => $b->getMTime() <=> $a->getMTime());

        return array_map(fn ($file) => [
            'name' => $file->getFilename(),
            'path' => $file->getPathname(),
            'size' => $this->humanSize($file->getSize()),
            'age' => $this->humanAge($file->getMTime()),
        ], array_slice($files, 0, 8));
    }

    private function latestBackupPath(): ?string
    {
        $backups = $this->recentBackups();

        return $backups[0]['path'] ?? null;
    }

    /** @return array<string, int> */
    private function certificateStats(): array
    {
        return [
            'issued' => Certificate::count(),
            'with_pdf' => count(File::glob(storage_path('app/public/certificates/*.pdf'))),
            'courses' => Course::count(),
        ];
    }

    private function humanSize(int $bytes): string
    {
        foreach (['B', 'KB', 'MB', 'GB'] as $unit) {
            if ($bytes < 1024) {
                return round($bytes, 1).' '.$unit;
            }
            $bytes /= 1024;
        }

        return round($bytes, 1).' TB';
    }

    private function humanAge(int $timestamp): string
    {
        $seconds = max(0, time() - $timestamp);

        if ($seconds < 60) {
            return 'just now';
        }
        if ($seconds < 3600) {
            return floor($seconds / 60).' minute(s) ago';
        }
        if ($seconds < 86400) {
            return floor($seconds / 3600).' hour(s) ago';
        }

        return floor($seconds / 86400).' day(s) ago';
    }
}
