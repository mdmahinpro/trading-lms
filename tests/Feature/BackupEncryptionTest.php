<?php

namespace Tests\Feature;

use App\Services\BackupService;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * Covers the encryption and destination handling of the backup system.
 *
 * The database dump itself needs a live mysqldump binary, so the tests here
 * exercise the parts that can be checked without one: the encryption round
 * trip, the wrong-key behaviour, the destination parsing and the retention
 * pruning.
 */
class BackupEncryptionTest extends TestCase
{
    private string $workDir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->workDir = storage_path('app/backups/testing-'.getmypid());
        File::ensureDirectoryExists($this->workDir);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->workDir);

        parent::tearDown();
    }

    public function test_a_file_encrypted_with_a_key_is_decrypted_with_the_same_key(): void
    {
        $service = app(BackupService::class);
        $key = 'a-test-encryption-key';

        $plain = $this->workDir.'/payload.txt';
        file_put_contents($plain, 'sensitive student data');

        $encrypted = $service->encrypt($plain, $key);

        $this->assertFileExists($encrypted);
        $this->assertNotSame('sensitive student data', file_get_contents($encrypted));

        $decrypted = $this->workDir.'/decrypted.txt';
        $service->decrypt($encrypted, $key, $decrypted);

        $this->assertSame('sensitive student data', file_get_contents($decrypted));
    }

    public function test_a_wrong_key_is_rejected(): void
    {
        $service = app(BackupService::class);

        $plain = $this->workDir.'/payload.txt';
        file_put_contents($plain, 'sensitive student data');

        $encrypted = $service->encrypt($plain, 'the-right-key');

        $this->expectException(\RuntimeException::class);

        $service->decrypt($encrypted, 'the-wrong-key', $this->workDir.'/decrypted.txt');
    }

    public function test_a_file_that_is_not_a_backup_is_rejected(): void
    {
        $service = app(BackupService::class);

        $notABackup = $this->workDir.'/random.bin';
        file_put_contents($notABackup, 'not a backup at all');

        $this->expectException(\RuntimeException::class);

        $service->decrypt($notABackup, 'any-key', $this->workDir.'/decrypted.txt');
    }

    public function test_destinations_are_parsed_from_the_environment_format(): void
    {
        $this->assertSame([], BackupService::parseDestinations(null));
        $this->assertSame([], BackupService::parseDestinations(''));
        $this->assertSame([], BackupService::parseDestinations('   '));

        $this->assertSame(
            ['/var/backups/tii'],
            BackupService::parseDestinations('/var/backups/tii')
        );

        // Labelled entries use the part after the "=".
        $this->assertSame(
            ['/var/backups/tii', '/mnt/offsite'],
            BackupService::parseDestinations('local=/var/backups/tii, offsite=/mnt/offsite')
        );

        // Empty chunks between commas are ignored.
        $this->assertSame(
            ['/a', '/b'],
            BackupService::parseDestinations('/a, , /b,')
        );
    }

    public function test_backups_older_than_the_retention_window_are_pruned(): void
    {
        $service = app(BackupService::class);

        $destination = $this->workDir.'/dest';
        File::ensureDirectoryExists($destination);

        // One old backup and two recent ones.
        $old = $destination.'/backup-2020-01-01_000000.tar.gz.enc';
        $recent = $destination.'/backup-'.now()->subDay()->format('Y-m-d_His').'.tar.gz.enc';
        $newest = $destination.'/backup-'.now()->format('Y-m-d_His').'.tar.gz.enc';

        foreach ([$old, $recent, $newest] as $file) {
            file_put_contents($file, 'x');
        }

        touch($old, now()->subDays(30)->getTimestamp());

        // A file that is not a backup must never be deleted.
        $unrelated = $destination.'/notes.txt';
        file_put_contents($unrelated, 'keep me');

        $service->prune($destination, 14);

        $this->assertFileDoesNotExist($old);
        $this->assertFileExists($recent);
        $this->assertFileExists($newest);
        $this->assertFileExists($unrelated);
    }
}
