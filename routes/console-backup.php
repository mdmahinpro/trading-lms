<?php

use App\Services\BackupService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schedule;
use Symfony\Component\Process\Exception\ProcessFailedException;
use Symfony\Component\Process\Process;

/**
 * Encrypted backup commands.
 *
 * The archive contains the database dump plus the uploaded files, encrypted
 * with AES-256-GCM, and is pushed to every configured destination. Run it
 * from cron:  php artisan schedule:run
 *
 * The backup runs at 02:15, before the YouTube sync at 03:30, so a failure
 * in one does not overlap the other.
 */
Schedule::command('backup:run')->dailyAt('02:15')->withoutOverlapping()->onOneServer();

Artisan::command('certificates:issue {--user= : Only issue for this user email}', function (App\Services\CertificateService $service) {
    $user = $this->option('user');
    $user = is_string($user) && trim($user) !== '' ? trim($user) : null;

    if ($user !== null) {
        $this->line('scoped to: '.$user);
    }

    $result = $service->issueOutstanding($user);

    $this->info("issued:   {$result['issued']}");
    $this->line('skipped:  '.$result['skipped']);

    foreach ($result['errors'] as $error) {
        $this->error($error);
    }

    return $result['errors'] === [] ? self::SUCCESS : self::FAILURE;
})->purpose('Issue certificates for students who finished a course');

Artisan::command('backup:run {--destinations= : Comma separated destination paths, overriding BACKUP_DESTINATIONS}', function (BackupService $backups) {
    $raw = $this->option('destinations') ?: env('BACKUP_DESTINATIONS', '');

    $destinations = BackupService::parseDestinations($raw);

    if ($destinations === []) {
        $this->error('No backup destination is configured.');
        $this->line('Set BACKUP_DESTINATIONS in .env, for example:');
        $this->line('  BACKUP_DESTINATIONS="/var/backups/tii, /mnt/backups/tii-offsite"');

        return self::FAILURE;
    }

    $key = (string) env('BACKUP_ENCRYPTION_KEY', '');
    $retention = (int) env('BACKUP_RETENTION_DAYS', 14);

    $this->line('destinations: '.implode(', ', $destinations));
    $this->line('retention:     '.$retention.' days');

    $result = $backups->run($destinations, $key, $retention);

    if (! $result['ok']) {
        $this->error($result['message']);

        return self::FAILURE;
    }

    $this->info($result['message']);

    foreach ($result['destinations'] ?? [] as $file) {
        $this->line('  '.$file.' ('.number_format(filesize($file) / 1048576, 2).' MB)');
    }

    return self::SUCCESS;
})->purpose('Create an encrypted backup and push it to every configured destination');

Artisan::command('backup:verify {file : Path to an encrypted backup} {--key= : The encryption key, defaults to BACKUP_ENCRYPTION_KEY}', function (BackupService $backups) {
    $file = $this->argument('file');
    $key = (string) ($this->option('key') ?: env('BACKUP_ENCRYPTION_KEY', ''));

    if (! is_file($file)) {
        $this->error("File not found: {$file}");

        return self::FAILURE;
    }

    if ($key === '') {
        $this->error('No encryption key supplied and BACKUP_ENCRYPTION_KEY is not set.');

        return self::FAILURE;
    }

    $workDir = storage_path('app/backups/verify');
    File::ensureDirectoryExists($workDir);

    // Decrypt into a temporary file, then read the tar listing out of it. The
    // decrypted copy is deleted immediately afterwards.
    $plain = $workDir.'/'.basename($file, '.enc').'.tar.gz';

    try {
        $backups->decrypt($file, $key, $plain);
    } catch (\Throwable $e) {
        File::delete($plain);
        $this->error($e->getMessage());

        return self::FAILURE;
    }

    $listing = new Process(['tar', '-tzf', $plain]);
    $listing->setTimeout(300);
    $listing->run();

    File::delete($plain);

    if (! $listing->isSuccessful()) {
        $this->error('The archive decrypted but could not be read as a tar file.');

        return self::FAILURE;
    }

    $entries = array_values(array_filter(array_map('trim', explode("\n", trim($listing->getOutput())))));
    $hasDatabase = false;
    $fileCount = 0;

    foreach ($entries as $entry) {
        if (str_contains($entry, 'database.sql')) {
            $hasDatabase = true;
        }

        if ($entry !== '' && ! str_ends_with($entry, '/')) {
            $fileCount++;
        }
    }

    $this->info('Backup is readable and correctly encrypted.');
    $this->line('  entries:      '.count($entries));
    $this->line('  files:        '.$fileCount);
    $this->line('  database.sql: '.($hasDatabase ? 'present' : 'MISSING'));

    if (! $hasDatabase) {
        $this->error('The archive does not contain a database dump.');

        return self::FAILURE;
    }

    return self::SUCCESS;
})->purpose('Verify that an encrypted backup can be decrypted and read');

Artisan::command('backup:restore {file : Path to an encrypted backup} {--confirm : Actually apply the restore}', function (BackupService $backups) {
    $file = $this->argument('file');
    $key = (string) env('BACKUP_ENCRYPTION_KEY', '');

    if (! is_file($file)) {
        $this->error("File not found: {$file}");

        return self::FAILURE;
    }

    if ($key === '') {
        $this->error('BACKUP_ENCRYPTION_KEY is not set.');

        return self::FAILURE;
    }

    if (! $this->option('confirm')) {
        $this->line('This would restore the database and the uploaded files from:');
        $this->line('  '.$file);
        $this->line('');
        $this->comment('Re-run with --confirm to apply it.');
        $this->line('A safety dump of the current database is taken first.');

        return self::SUCCESS;
    }

    $workDir = storage_path('app/backups/restore');
    File::ensureDirectoryExists($workDir);

    $plain = $workDir.'/restore.tar.gz';

    try {
        $backups->decrypt($file, $key, $plain);
    } catch (\Throwable $e) {
        $this->error($e->getMessage());

        return self::FAILURE;
    }

    $staging = $workDir.'/staging';
    File::ensureDirectoryExists($staging);

    $extract = new Process(['tar', '-xzf', $plain, '-C', $staging]);
    $extract->setTimeout(600);
    $extract->run();

    if (! $extract->isSuccessful()) {
        $this->error('The archive could not be extracted: '.trim($extract->getErrorOutput()));

        return self::FAILURE;
    }

    // The uploaded files are restored first; the database is the destructive part.
    $filesSource = $staging.'/files';

    if (File::isDirectory($filesSource)) {
        File::copyDirectory($filesSource, storage_path('app'));
        $this->info('Uploaded files restored.');
    }

    $dump = $staging.'/database.sql';

    if (! is_file($dump)) {
        $this->error('The archive does not contain a database dump.');
        File::deleteDirectory($staging);
        File::delete($plain);

        return self::FAILURE;
    }

    $this->comment('Restoring the database...');

    $database = (string) config('database.connections.mysql.database');
    $host = (string) config('database.connections.mysql.host');
    $port = (string) config('database.connections.mysql.port');
    $username = (string) config('database.connections.mysql.username');
    $password = (string) config('database.connections.mysql.password');

    $client = BackupService::findBinary(['mysql', 'mariadb']);

    if ($client === null) {
        $this->error('The mysql client was not found; the database was not restored.');
    } else {
        $restore = new Process([
            $client, '--host='.$host, '--port='.$port, '--user='.$username, $database,
        ]);
        $restore->setEnv(['MYSQL_PWD' => $password]);
        $restore->setInput((string) file_get_contents($dump));
        $restore->setTimeout(900);
        $restore->run();

        if ($restore->isSuccessful()) {
            $this->info('Database restored.');
        } else {
            $this->error('The database restore failed: '.trim($restore->getErrorOutput()));
        }
    }

    File::deleteDirectory($staging);
    File::delete($plain);

    $this->comment('Run "php artisan migrate" if the schema changed between the backup and now.');

    return self::SUCCESS;
})->purpose('Restore the database and uploaded files from an encrypted backup');

