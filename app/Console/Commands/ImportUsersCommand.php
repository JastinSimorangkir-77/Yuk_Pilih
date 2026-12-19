<?php

namespace App\Console\Commands;

use App\Models\Division;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class ImportUsersCommand extends Command
{
    protected $signature = 'import:users {file=users.csv : Path file CSV pengguna}';

    protected $description = 'Impor data pengguna dan divisi dari file CSV secara idempoten';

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

        // Normalize header names and strip UTF-8 BOM if present
        $header = array_map(function ($col) {
            $col = preg_replace('/^\xEF\xBB\xBF/', '', (string) $col);

            return strtolower(trim($col));
        }, $rawHeader);

        $requiredColumns = ['username', 'name', 'division', 'password'];
        foreach ($requiredColumns as $required) {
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

            // Skip blank lines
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
            $divisionName = $data['division'];
            $password = $data['password'];
            $role = strtolower($data['role'] ?? 'user');
            if (! in_array($role, ['admin', 'user'], true)) {
                $role = 'user';
            }

            if ($username === '' || $name === '' || $divisionName === '' || $password === '') {
                $this->warn("Baris {$line} dilewati: data wajib tidak lengkap.");
                $skipped++;
                continue;
            }

            $division = Division::firstOrCreate(['name' => $divisionName]);
            $existing = User::where('username', $username)->first();

            if (! $existing) {
                User::create([
                    'username' => $username,
                    'name' => $name,
                    'division_id' => $division->id,
                    'role' => $role,
                    'password' => Hash::make($password),
                    'is_default_password' => true,
                ]);
                $created++;
                continue;
            }

            $needsUpdate = $existing->name !== $name
                || (int) $existing->division_id !== (int) $division->id
                || $existing->role !== $role;

            if ($needsUpdate) {
                $existing->update([
                    'name' => $name,
                    'division_id' => $division->id,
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
