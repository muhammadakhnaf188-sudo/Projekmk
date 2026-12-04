<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

class PassGoTripExamplesSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $adminId = DB::table('pengguna')
                ->where('peran', 'admin')
                ->orderBy('id_pengguna')
                ->value('id_pengguna');
            if (!$adminId) {
                throw new RuntimeException('Tambahkan akun admin sebelum membuat contoh pengeluaran Trip Bareng.');
            }

            $participantIds = [];
            foreach ([1, 2] as $number) {
                $username = 'demo_patungan_anggota_' . $number;
                $participant = DB::table('pengguna')->where('username', $username)->first();
                if (!$participant) {
                    $participantId = DB::table('pengguna')->insertGetId([
                        'username' => $username,
                        'nama_pengguna' => 'Contoh Anggota ' . $number,
                        'kata_sandi' => Hash::make(Str::random(48)),
                        'peran' => 'pengguna',
                        'email' => null,
                        'no_telepon' => null,
                    ], 'id_pengguna');
                } else {
                    if ($participant->peran !== 'pengguna' || $participant->nama_pengguna !== 'Contoh Anggota ' . $number) {
                        throw new RuntimeException('Username demo patungan sudah digunakan oleh data yang berbeda.');
                    }
                    $participantId = (int) $participant->id_pengguna;
                }
                $participantIds[] = $participantId;
            }

            $tripName = 'Contoh Patungan PassGo';
            $tripId = DB::table('grup_perjalanan')
                ->where('id_pembuat', $adminId)
                ->where('nama_perjalanan', $tripName)
                ->value('id_perjalanan');
            if (!$tripId) {
                $tripId = DB::table('grup_perjalanan')->insertGetId([
                    'id_pembuat' => $adminId,
                    'id_paket' => null,
                    'nama_perjalanan' => $tripName,
                    'total_anggaran' => 500000,
                    'tanggal_mulai' => now()->toDateString(),
                    'tanggal_selesai' => now()->addDay()->toDateString(),
                ], 'id_perjalanan');
            }

            $memberIds = [];
            foreach ($participantIds as $participantId) {
                $memberId = DB::table('anggota_grup')
                    ->where('id_perjalanan', $tripId)
                    ->where('id_pengguna', $participantId)
                    ->value('id_anggota');
                if (!$memberId) {
                    $memberId = DB::table('anggota_grup')->insertGetId([
                        'id_perjalanan' => $tripId,
                        'id_pengguna' => $participantId,
                        'status' => 'Aktif',
                    ], 'id_anggota');
                }
                $memberIds[] = (int) $memberId;
            }

            $examples = [
                ['keterangan' => 'Contoh: Sewa kendaraan', 'nominal' => 300000, 'payer' => $participantIds[0], 'share' => 150000],
                ['keterangan' => 'Contoh: Makan bersama', 'nominal' => 200000, 'payer' => $participantIds[1], 'share' => 100000],
            ];
            foreach ($examples as $example) {
                $expenseId = DB::table('pengeluaran')
                    ->where('id_perjalanan', $tripId)
                    ->where('keterangan', $example['keterangan'])
                    ->value('id_pengeluaran');
                if (!$expenseId) {
                    $expenseId = DB::table('pengeluaran')->insertGetId([
                        'id_perjalanan' => $tripId,
                        'id_pembayar' => $example['payer'],
                        'keterangan' => $example['keterangan'],
                        'nominal' => $example['nominal'],
                        'tgl_pengeluaran' => now(),
                    ], 'id_pengeluaran');
                }

                foreach ($memberIds as $memberId) {
                    $exists = DB::table('rincian_patungan')
                        ->where('id_pengeluaran', $expenseId)
                        ->where('id_anggota', $memberId)
                        ->exists();
                    if (!$exists) {
                        DB::table('rincian_patungan')->insert([
                            'id_pengeluaran' => $expenseId,
                            'id_anggota' => $memberId,
                            'nominal_bagian' => $example['share'],
                            'status_lunas' => false,
                        ]);
                    }
                }
            }
        });
    }
}
