<?php

namespace Database\Seeders;

use App\Models\Choice;
use App\Models\Poll;
use App\Models\User;
use App\Models\Vote;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $usersData = [
            [
                'username' => 'superadmin',
                'name' => 'Super Administrator',
                'password' => 'superadmin123',
                'role' => 'super_admin',
                'is_default_password' => false,
            ],
            [
                'username' => 'admin',
                'name' => 'Administrator Sistem',
                'password' => 'admin123',
                'role' => 'admin',
                'is_default_password' => false,
            ],
            [
                'username' => 'user_baru',
                'name' => 'Pengguna Baru',
                'password' => '123456',
                'role' => 'user',
                'is_default_password' => true,
            ],
            [
                'username' => 'pemilih_1',
                'name' => 'Raka Pratama',
                'password' => 'password123',
                'role' => 'user',
                'is_default_password' => false,
            ],
            [
                'username' => 'pemilih_2',
                'name' => 'Nadia Kusuma',
                'password' => 'password123',
                'role' => 'user',
                'is_default_password' => false,
            ],
            [
                'username' => 'pemilih_3',
                'name' => 'Bima Saputra',
                'password' => 'password123',
                'role' => 'user',
                'is_default_password' => false,
            ],
            [
                'username' => 'pemilih_4',
                'name' => 'Siti Rahmawati',
                'password' => 'password123',
                'role' => 'user',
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
                    'division_id' => null,
                    'is_default_password' => $data['is_default_password'],
                ]
            );
        }

        // Sample Poll 1: Sedang Berjalan (Ongoing)
        $ongoingPoll = Poll::firstOrCreate(
            ['title' => 'Pemilihan Jadwal Pelaksanaan LKS Internal 2026'],
            [
                'description' => 'Tentukan jadwal paling sesuai untuk pelaksanaan LKS Internal SMK Bina Mandiri Multimedia 2026. Setiap pemilih memiliki 1 hak suara anonim.',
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
                'user_id' => $users['pemilih_1']->id,
                'poll_id' => $ongoingPoll->id,
            ],
            [
                'choice_id' => $createdOngoingChoices[0]->id,
                'division_id' => null,
                'created_at' => now('Asia/Jakarta')->subHours(2),
            ]
        );

        // Sample Poll 2: Sudah Selesai
        $endedPoll = Poll::firstOrCreate(
            ['title' => 'Tema Desain Kartu Identitas Panitia LKS 2026'],
            [
                'description' => 'Jajak pendapat resmi penentuan konsep visual kartu identitas panitia LKS Internal 2026.',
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

        // 2 votes for Choice 0, 1 vote for Choice 1, 0 votes for Choice 2
        Vote::firstOrCreate(
            [
                'user_id' => $users['pemilih_1']->id,
                'poll_id' => $endedPoll->id,
            ],
            [
                'choice_id' => $createdEndedChoices[0]->id,
                'division_id' => null,
                'created_at' => now('Asia/Jakarta')->subDays(3),
            ]
        );

        Vote::firstOrCreate(
            [
                'user_id' => $users['pemilih_2']->id,
                'poll_id' => $endedPoll->id,
            ],
            [
                'choice_id' => $createdEndedChoices[0]->id,
                'division_id' => null,
                'created_at' => now('Asia/Jakarta')->subDays(3)->addMinutes(15),
            ]
        );

        Vote::firstOrCreate(
            [
                'user_id' => $users['pemilih_3']->id,
                'poll_id' => $endedPoll->id,
            ],
            [
                'choice_id' => $createdEndedChoices[1]->id,
                'division_id' => null,
                'created_at' => now('Asia/Jakarta')->subDays(3)->addHour(),
            ]
        );
    }
}
