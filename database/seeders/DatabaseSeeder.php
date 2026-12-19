<?php

namespace Database\Seeders;

use App\Models\Choice;
use App\Models\Division;
use App\Models\Poll;
use App\Models\User;
use App\Models\Vote;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $divisionTI = Division::firstOrCreate(['name' => 'TI']);
        $divisionPembayaran = Division::firstOrCreate(['name' => 'Pembayaran']);
        $divisionPengadaan = Division::firstOrCreate(['name' => 'Pengadaan']);

        $usersData = [
            [
                'username' => 'admin',
                'name' => 'Administrator Sistem',
                'password' => 'admin123',
                'role' => 'admin',
                'division_id' => $divisionTI->id,
                'is_default_password' => false,
            ],
            [
                'username' => 'user_baru',
                'name' => 'Pengguna Baru',
                'password' => '123456',
                'role' => 'user',
                'division_id' => $divisionPembayaran->id,
                'is_default_password' => true,
            ],
            [
                'username' => 'user_pembayaran1',
                'name' => 'Staf Pembayaran 1',
                'password' => 'password123',
                'role' => 'user',
                'division_id' => $divisionPembayaran->id,
                'is_default_password' => false,
            ],
            [
                'username' => 'user_pengadaan1',
                'name' => 'Staf Pengadaan 1',
                'password' => 'password123',
                'role' => 'user',
                'division_id' => $divisionPengadaan->id,
                'is_default_password' => false,
            ],
            [
                'username' => 'user_ti1',
                'name' => 'Staf TI 1',
                'password' => 'password123',
                'role' => 'user',
                'division_id' => $divisionTI->id,
                'is_default_password' => false,
            ],
            [
                'username' => 'user_ti2',
                'name' => 'Staf TI 2',
                'password' => 'password123',
                'role' => 'user',
                'division_id' => $divisionTI->id,
                'is_default_password' => false,
            ],
        ];

        $users = [];
        foreach ($usersData as $data) {
            $users[$data['username']] = User::updateOrCreate(
                ['username' => $data['username']],
                [
                    'name' => $data['name'],
                    'password' => Hash::make($data['password']),
                    'role' => $data['role'],
                    'division_id' => $data['division_id'],
                    'is_default_password' => $data['is_default_password'],
                ]
            );
        }

        // Sample Poll 1: Sedang Berjalan (Ongoing)
        $ongoingPoll = Poll::firstOrCreate(
            ['title' => 'Pemilihan Jadwal Pelaksanaan LKS Internal 2026'],
            [
                'description' => 'Tentukan jadwal paling sesuai untuk pelaksanaan LKS Internal SMK Bina Mandiri Multimedia 2026. Setiap divisi memiliki bobot maksimal 1 poin.',
                'deadline' => now('Asia/Jakarta')->addDays(3)->setTime(17, 0, 0),
                'created_by' => $users['admin']->id,
            ]
        );

        $ongoingChoices = [
            'Gelombang 1 — Senin & Selasa (Pagi)',
            'Gelombang 2 — Rabu & Kamis (Pagi)',
            'Gelombang 3 — Jumat & Sabtu (Fleksibel)',
        ];

        $createdOngoingChoices = [];
        foreach ($ongoingChoices as $label) {
            $createdOngoingChoices[] = Choice::firstOrCreate([
                'poll_id' => $ongoingPoll->id,
                'label' => $label,
            ]);
        }

        Vote::firstOrCreate(
            [
                'user_id' => $users['user_ti1']->id,
                'poll_id' => $ongoingPoll->id,
            ],
            [
                'choice_id' => $createdOngoingChoices[0]->id,
                'division_id' => $users['user_ti1']->division_id,
                'created_at' => now('Asia/Jakarta')->subHours(2),
            ]
        );

        // Sample Poll 2: Sudah Selesai (Menang, Seri, Belum Ada Suara)
        $endedPoll = Poll::firstOrCreate(
            ['title' => 'Tema Desain Kartu Identitas Panitia LKS 2026'],
            [
                'description' => 'Jajak pendapat resmi penentuan konsep visual kartu identitas panitia. Hasil ini memperlihatkan contoh kasus Seri (TI), Menang (Pembayaran), dan Belum Ada Suara (Pengadaan).',
                'deadline' => now('Asia/Jakarta')->subDays(2)->setTime(17, 0, 0),
                'created_by' => $users['admin']->id,
            ]
        );

        $endedChoices = [
            'Minimalis Monokrom + Aksen Zamrud',
            'Editorial Tipografi Modern',
            'Geometris Arsip Klasik',
        ];

        $createdEndedChoices = [];
        foreach ($endedChoices as $label) {
            $createdEndedChoices[] = Choice::firstOrCreate([
                'poll_id' => $endedPoll->id,
                'label' => $label,
            ]);
        }

        // TI: Seri (user_ti1 -> pilihan 1, user_ti2 -> pilihan 2 => masing-masing 0.5 poin)
        Vote::firstOrCreate(
            [
                'user_id' => $users['user_ti1']->id,
                'poll_id' => $endedPoll->id,
            ],
            [
                'choice_id' => $createdEndedChoices[0]->id,
                'division_id' => $users['user_ti1']->division_id,
                'created_at' => now('Asia/Jakarta')->subDays(3),
            ]
        );

        Vote::firstOrCreate(
            [
                'user_id' => $users['user_ti2']->id,
                'poll_id' => $endedPoll->id,
            ],
            [
                'choice_id' => $createdEndedChoices[1]->id,
                'division_id' => $users['user_ti2']->division_id,
                'created_at' => now('Asia/Jakarta')->subDays(3)->addMinutes(15),
            ]
        );

        // Pembayaran: Menang (user_pembayaran1 -> pilihan 1 => 1 poin)
        Vote::firstOrCreate(
            [
                'user_id' => $users['user_pembayaran1']->id,
                'poll_id' => $endedPoll->id,
            ],
            [
                'choice_id' => $createdEndedChoices[0]->id,
                'division_id' => $users['user_pembayaran1']->division_id,
                'created_at' => now('Asia/Jakarta')->subDays(3)->addHour(),
            ]
        );

        // Pengadaan: sengaja tidak ada suara => status "Belum Ada Suara" (0 poin)
    }
}
