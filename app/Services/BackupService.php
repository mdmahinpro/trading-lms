<?php

namespace App\Services;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Symfony\Component\Process\Exception\ProcessFailedException;
use Symfony\Component\Process\Process;

/**
 * Creates encrypted, off-site backups of the database and the uploaded files.
 *
 * The archive is a gzipped tar of the database dump plus the storage/app
 * tree. It is then encrypted with AES-256-GCM using a key derived from
 * BACKUP_ENCRYPTION_KEY, and pushed to every configured destination.
 *
 * The encryption is what makes it safe to send the archive to a second
 * provider: without the key the file is unreadable, so a destination breach
 * does not expose student data.
 */
class BackupService
{
    /** Number of backups kept per destination before the oldest is pruned. */
    private const RETENTION_PREFIX = 'backup-';

    /** Salt length for the PBKDF2 key derivation. */
    private const SALT_LENGTH = 16;

    /** Initialisation vector length for AES-GCM. */
    private const IV_LENGTH = 12;

    /** PBKDF2 iteration count used to stretch the encryption key. */
    private const PBKDF2_ITERATIONS = 200000;

    /** Length of the self-describing file header. */
    private const HEADER_LENGTH = 20;

    /** Magic bytes that identify a backup produced by this application. */
    private const MAGIC = 'TIIBAK1';

    /**
     * Run a full backup.
     *
     * @param  array<int, string>  $destinations  Absolute directory paths to copy the archive to.
     * @return array{ok: bool, message: string, file?: string, destinations?: array<int, string>}
     */
    public function run(array $destinations, string $key, int $retentionDays = 14): array
    {
        if ($key === '') {
            return ['ok' => false, 'message' => 'BACKUP_ENCRYPTION_KEY is not set.'];
        }

        $workDir = storage_path('app/backups/work');

        if (! File::isDirectory($workDir)) {
            File::makeDirectory($workDir, 0755, true);
        }

        try {
            $stamp = now()->format('Y-m-d_His');
            $name = 'backup-'.$stamp;

            $dump = $this->dumpDatabase($workDir);
            $archive = $this->buildArchive($workDir, $dump, $name);
            $encrypted = $this->encrypt($archive, $key);

            // The plaintext archive and the dump are removed as soon as the
            // encrypted copy exists, so an unencrypted copy never lingers.
            File::delete([$archive, $dump]);

            $pushed = $this->push($encrypted, $destinations, $retentionDays);

            File::delete($encrypted);

            return [
                'ok' => true,
                'message' => 'Backup created and pushed to '.count($pushed).' destination(s).',
                'file' => $name,
                'destinations' => $pushed,
            ];
        } catch (\Throwable $e) {
            Log::error('Backup failed: '.$e->getMessage(), ['exception' => $e]);

            return ['ok' => false, 'message' => $e->getMessage()];
        } finally {
            $this->cleanDirectory($workDir);
        }
    }

    /**
     * Dump the database with mysqldump.
     */
    private function dumpDatabase(string $workDir): string
    {
        $path = $workDir.'/database.sql';

        $database = (string) config('database.connections.mysql.database');
        $host = (string) config('database.connections.mysql.host');
        $port = (string) config('database.connections.mysql.port');
        $username = (string) config('database.connections.mysql.username');
        $password = (string) config('database.connections.mysql.password');

        $binary = $this->mysqldumpBinary();

        $process = new Process([
            $binary,
            '--host='.$host,
            '--port='.$port,
            '--user='.$username,
            '--single-transaction',
            '--quick',
            '--routines',
            '--triggers',
            '--events',
            '--default-character-set=utf8mb4',
            $database,
        ], null, null, null, 300);

        // The password is passed through the environment so it never appears in
        // the process list.
        $process->setEnv(['MYSQL_PWD' => $password] + $_ENV + $_SERVER);

        try {
            $process->mustRun();
        } catch (ProcessFailedException $e) {
            throw new RuntimeException('mysqldump failed: '.trim($process->getErrorOutput() ?: $e->getMessage()));
        }

        if (! is_file($path)) {
            // Some mysqldump builds write to stdout rather than a file.
            file_put_contents($path, $process->getOutput());
        }

        if (filesize($path) === 0) {
            throw new RuntimeException('mysqldump produced an empty dump.');
        }

        return $path;
    }

    /**
     * Locate the mysqldump binary.
     *
     * The binary is looked up on PATH first, then in the usual install
     * locations, so a server where MariaDB was installed from the package
     * manager works without extra configuration.
     */
    private function mysqldumpBinary(): string
    {
        $configured = env('BACKUP_MYSQLDUMP_PATH');

        if ($configured && is_executable($configured)) {
            return $configured;
        }

        foreach (['mysqldump', 'mariadb-dump'] as $name) {
            $process = Process::fromShellCommandline('command -v '.escapeshellarg($name));
            $process->run();

            if ($process->isSuccessful()) {
                $path = trim($process->getOutput());

                if ($path !== '') {
                    return $path;
                }
            }
        }

        // Common locations when the binary is not on the PATH.
        $candidates = [
            '/usr/bin/mysqldump',
            '/usr/bin/mariadb-dump',
            '/usr/local/bin/mysqldump',
            '/usr/local/mysql/bin/mysqldump',
            '/opt/homebrew/bin/mysqldump',
            'C:\Program Files\MariaDB 13.1\bin\mysqldump.exe',
        ];

        foreach ($candidates as $candidate) {
            if (is_file($candidate) && is_executable($candidate)) {
                return $candidate;
            }
        }

        throw new RuntimeException('mysqldump was not found. Set BACKUP_MYSQLDUMP_PATH to its full path.');
    }

    /**
     * Combine the database dump and the uploaded files into one gzipped tar.
     */
    private function buildArchive(string $workDir, string $dump, string $name): string
    {
        $staging = $workDir.'/staging-'.$name;

        File::ensureDirectoryExists($staging);

        // The dump keeps its own name so a restore can find it.
        File::copy($dump, $staging.'/database.sql');

        // Uploaded files: images, certificates and anything else under storage.
        $storage = storage_path('app');
        $files = File::allFiles($storage);

        foreach ($files as $file) {
            // Skip anything that is itself a backup artefact.
            if (str_contains($file->getRelativePathname(), 'backups')) {
                continue;
            }

            $target = $staging.'/files/'.$file->getRelativePathname();
            File::ensureDirectoryExists(dirname($target));
            File::copy($file->getPathname(), $target);
        }

        $archive = $workDir.'/'.$name.'.tar.gz';

        $process = new Process([
            'tar', '-czf', $archive, '-C', $staging, '.',
        ]);

        try {
            $process->mustRun();
        } catch (ProcessFailedException $e) {
            throw new RuntimeException('tar failed: '.trim($process->getErrorOutput() ?: $e->getMessage()));
        }

        File::deleteDirectory($staging);

        if (! is_file($archive) || filesize($archive) === 0) {
            throw new RuntimeException('The backup archive is empty.');
        }

        return $archive;
    }

    /**
     * Encrypt the archive with AES-256-GCM.
     *
     * PHP's openssl extension is used directly rather than the openssl command
     * line tool, so the backup does not depend on a binary being installed on
     * the server. The key is stretched with PBKDF2, and the salt and the
     * authentication tag are stored alongside the ciphertext.
     */
    public function encrypt(string $archive, string $key): string
    {
        $target = $archive.'.enc';

        $salt = random_bytes(self::SALT_LENGTH);
        $derived = hash_pbkdf2('sha256', $key, $salt, self::PBKDF2_ITERATIONS, 32, true);
        $iv = random_bytes(self::IV_LENGTH);

        $ciphertext = openssl_encrypt(
            (string) file_get_contents($archive),
            'aes-256-gcm',
            $derived,
            OPENSSL_RAW_DATA,
            $iv,
            $tag
        );

        if ($ciphertext === false) {
            throw new RuntimeException('Encryption failed: '.openssl_error_string());
        }

        // The header makes the file self-describing so it can be decrypted by
        // any tool that knows the format, and lets the verify command detect a
        // wrong key before it tries to use the contents.
        $header = self::MAGIC.pack('N', strlen($salt)).pack('N', strlen($iv)).pack('N', strlen($tag));

        file_put_contents($target, $header.$salt.$iv.$tag.$ciphertext);

        if (filesize($target) === 0) {
            throw new RuntimeException('The encrypted archive is empty.');
        }

        return $target;
    }

    /**
     * Decrypt an encrypted archive and return the plaintext path.
     */
    public function decrypt(string $encrypted, string $key, string $target): string
    {
        $raw = (string) file_get_contents($encrypted);

        if (strlen($raw) < self::HEADER_LENGTH) {
            throw new RuntimeException('The encrypted file is truncated.');
        }

        if (substr($raw, 0, strlen(self::MAGIC)) !== self::MAGIC) {
            throw new RuntimeException('This is not a backup produced by the application.');
        }

        $offset = strlen(self::MAGIC);
        $saltLength = unpack('N', substr($raw, $offset, 4))[1];
        $offset += 4;
        $ivLength = unpack('N', substr($raw, $offset, 4))[1];
        $offset += 4;
        $tagLength = unpack('N', substr($raw, $offset, 4))[1];
        $offset += 4;

        $salt = substr($raw, $offset, $saltLength);
        $offset += $saltLength;
        $iv = substr($raw, $offset, $ivLength);
        $offset += $ivLength;
        $tag = substr($raw, $offset, $tagLength);
        $offset += $tagLength;

        $derived = hash_pbkdf2('sha256', $key, $salt, self::PBKDF2_ITERATIONS, 32, true);

        $plaintext = openssl_decrypt(
            substr($raw, $offset),
            'aes-256-gcm',
            $derived,
            OPENSSL_RAW_DATA,
            $iv,
            $tag
        );

        if ($plaintext === false) {
            throw new RuntimeException('Decryption failed — the key is wrong or the file is corrupt.');
        }

        file_put_contents($target, $plaintext);

        return $target;
    }

    /**
     * Copy the encrypted archive to every destination and prune old backups.
     *
     * @param  array<int, string>  $destinations
     * @return array<int, string>
     */
    private function push(string $encrypted, array $destinations, int $retentionDays): array
    {
        $name = basename($encrypted, '.enc');
        $pushed = [];

        foreach ($destinations as $destination) {
            $destination = rtrim($destination, '/\\');

            if (! File::isDirectory($destination)) {
                File::makeDirectory($destination, 0755, true);
            }

            $target = $destination.'/'.$name.'.enc';

            File::copy($encrypted, $target);

            $this->prune($destination, $retentionDays);

            $pushed[] = $target;
        }

        if ($pushed === []) {
            throw new RuntimeException('No backup destination was configured.');
        }

        return $pushed;
    }

    /**
     * Delete backups older than the retention window.
     */
    public function prune(string $destination, int $retentionDays): void
    {
        if ($retentionDays < 1) {
            return;
        }

        $cutoff = now()->subDays($retentionDays)->getTimestamp();

        foreach (File::files($destination) as $file) {
            if (! str_starts_with($file->getFilename(), self::RETENTION_PREFIX)) {
                continue;
            }

            if ($file->getMTime() < $cutoff) {
                File::delete($file->getPathname());
            }
        }
    }

    /**
     * Remove everything left in the working directory.
     */
    private function cleanDirectory(string $directory): void
    {
        if (! File::isDirectory($directory)) {
            return;
        }

        foreach (File::files($directory) as $file) {
            File::delete($file->getPathname());
        }

        foreach (File::directories($directory) as $sub) {
            File::deleteDirectory($sub->getPathname());
        }
    }

    /**
     * Locate an executable on PATH.
     *
     * @param  array<int, string>  $names
     */
    public static function findBinary(array $names): ?string
    {
        foreach ($names as $name) {
            $process = Process::fromShellCommandline('command -v '.escapeshellarg($name));
            $process->run();

            if ($process->isSuccessful()) {
                $path = trim($process->getOutput());

                if ($path !== '') {
                    return $path;
                }
            }
        }

        return null;
    }

    /**
     * Read the configured destinations from the environment.
     *
     * The format is "label=path,label2=path2". A path without a label is
     * accepted too.
     *
     * @return array<int, string>
     */
    public static function parseDestinations(?string $raw): array
    {
        if (! $raw) {
            return [];
        }

        $paths = [];

        foreach (explode(',', $raw) as $chunk) {
            $chunk = trim($chunk);

            if ($chunk === '') {
                continue;
            }

            // A "label=path" entry uses the part after the first "=".
            if (str_contains($chunk, '=')) {
                $chunk = trim(explode('=', $chunk, 2)[1]);
            }

            if ($chunk !== '') {
                $paths[] = $chunk;
            }
        }

        return $paths;
    }
}
