<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;

class ImportUsersCommand extends Command
{
    protected $signature = 'import:users {file=users.csv : Path file CSV pengguna}';

    protected $description = 'Impor data pengguna dari file CSV secara idempoten';

    public function handle(): int
    {
        $fileArg = (string) $this->argument('file');
        $path = $this->resolveFilePath($fileArg);

        if (! $path || ! is_file($path) || ! is_readable($path)) {
            $this->error("File CSV tidak ditemukan atau tidak dapat dibaca: {$fileArg}");

            return self::FAILURE;
        }

        $handle = fopen($path, 'r');
        if ($handle === false) {
            $this->error("Gagal membuka file CSV: {$path}");

            return self::FAILURE;
        }

        $rawHeader = fgetcsv($handle);
        if (! is_array($rawHeader) || empty($rawHeader)) {
            fclose($handle);
            $this->error('Header CSV kosong atau tidak valid.');

            return self::FAILURE;
        }

        $header = array_map(function ($col) {
            $col = preg_replace('/^\xEF\xBB\xBF/', '', (string) $col);

            return strtolower(trim($col));
        }, $rawHeader);

        foreach (['username', 'name', 'password'] as $required) {
            if (! in_array($required, $header, true)) {
                fclose($handle);
                $this->error("Kolom wajib tidak ditemukan pada CSV: {$required}");

                return self::FAILURE;
            }
        }

        $created = 0;
        $updated = 0;
        $skipped = 0;
        $line = 1;

        while (($row = fgetcsv($handle)) !== false) {
            $line++;

            if ($row === [null] || count(array_filter($row, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }

            if (count($row) !== count($header)) {
                $this->warn("Baris {$line} dilewati: jumlah kolom tidak sesuai.");
                $skipped++;
                continue;
            }

            $data = array_combine($header, array_map(fn ($v) => trim((string) $v), $row));
            $username = $data['username'];
            $name = $data['name'];
            $password = $data['password'];
            $role = strtolower($data['role'] ?? 'user');
            if (! in_array($role, ['admin', 'user'], true)) {
                $role = 'user';
            }

            if ($username === '' || $name === '' || $password === '') {
                $this->warn("Baris {$line} dilewati: data wajib tidak lengkap.");
                $skipped++;
                continue;
            }

            $existing = User::where('username', $username)->first();

            if (! $existing) {
                User::create([
                    'username' => $username,
                    'name' => $name,
                    'division_id' => null,
                    'role' => $role,
                    'password' => Hash::make($password),
                    'password_encrypted' => Crypt::encryptString($password),
                    'is_default_password' => true,
                ]);
                $created++;
                continue;
            }

            if ($existing->isSuperAdmin()) {
                $skipped++;
                continue;
            }

            $needsUpdate = $existing->name !== $name || $existing->role !== $role;

            if ($needsUpdate) {
                $existing->update([
                    'name' => $name,
                    'role' => $role,
                ]);
                $updated++;
            } else {
                $skipped++;
            }
        }

        fclose($handle);

        $this->info('Impor pengguna selesai.');
        $this->table(
            ['Status', 'Jumlah'],
            [
                ['Akun baru', $created],
                ['Diperbarui', $updated],
                ['Dilewati', $skipped],
            ]
        );

        return self::SUCCESS;
    }

    private function resolveFilePath(string $fileArg): ?string
    {
        if (is_file($fileArg)) {
            return $fileArg;
        }

        $baseCandidate = base_path($fileArg);
        if (is_file($baseCandidate)) {
            return $baseCandidate;
        }

        $storageCandidate = storage_path('app/'.$fileArg);
        if (is_file($storageCandidate)) {
            return $storageCandidate;
        }

        return null;
    }
}
