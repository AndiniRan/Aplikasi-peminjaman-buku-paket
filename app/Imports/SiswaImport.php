<?php

namespace App\Imports;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class SiswaImport implements ToCollection, WithHeadingRow, SkipsEmptyRows
{
    public int $berhasil = 0;
    public int $dilewati = 0;

    public function headingRow(): int
    {
        return 1;
    }

    private function ambil($row, array $keys): string
    {
        foreach ($keys as $key) {
            $value = $row[$key] ?? null;

            if ($value !== null && trim((string) $value) !== '') {
                return trim((string) $value);
            }
        }

        return '';
    }

    private function adaHeader(Collection $rows, array $aliases): bool
    {
        $first = $rows->first();

        if (!$first) {
            return false;
        }

        foreach ($aliases as $alias) {
            if (array_key_exists($alias, $first->toArray())) {
                return true;
            }
        }

        return false;
    }

    public function collection(Collection $rows): void
    {
        if ($rows->isEmpty()) {
            throw ValidationException::withMessages([
                'file_excel' =>
                    'File Excel tidak memiliki data siswa.'
            ]);
        }

        $headers = [
            'nis' => [
                'nis',
                'nomor_induk_siswa',
                'no_induk',
                'nomor_induk'
            ],
            'name' => [
                'name',
                'nama',
                'nama_siswa',
                'nama_lengkap'
            ],
            'kelas' => [
                'kelas',
                'nama_kelas',
                'class'
            ],
            'password' => [
                'password',
                'kata_sandi',
                'sandi'
            ],
        ];

        foreach ($headers as $nama => $aliases) {
            if (!$this->adaHeader($rows, $aliases)) {
                throw ValidationException::withMessages([
                    'file_excel' =>
                        'Kolom "' . $nama .
                        '" tidak ditemukan. Periksa baris pertama Excel.'
                ]);
            }
        }

        foreach ($rows as $index => $row) {
            $baris = $index + 2;

            $data = [
                'nis' => $this->ambil(
                    $row,
                    $headers['nis']
                ),
                'name' => $this->ambil(
                    $row,
                    $headers['name']
                ),
                'kelas' => $this->ambil(
                    $row,
                    $headers['kelas']
                ),
                'password' => $this->ambil(
                    $row,
                    $headers['password']
                ),
            ];

            if (
                $data['nis'] === '' &&
                $data['name'] === '' &&
                $data['kelas'] === '' &&
                $data['password'] === ''
            ) {
                continue;
            }

            $validator = Validator::make(
                $data,
                [
                    'nis' =>
                        'required|string|max:50',
                    'name' =>
                        'required|string|max:255',
                    'kelas' =>
                        'required|string|max:50',
                    'password' =>
                        'required|string|min:6',
                ]
            );

            if ($validator->fails()) {
                throw ValidationException::withMessages([
                    'file_excel' =>
                        'Baris ' . $baris . ': ' .
                        $validator->errors()->first()
                ]);
            }

            $nisSudahAda = User::where(
                'nis',
                $data['nis']
            )->exists();

            if ($nisSudahAda) {
                $this->dilewati++;
                continue;
            }

            User::create([
                'nis' => $data['nis'],
                'name' => $data['name'],
                'kelas' => $data['kelas'],
                'email' => null,
                'password' => Hash::make(
                    $data['password']
                ),
                'role' => 'siswa',
                'status' => 'aktif',
                'foto' => null,
            ]);

            $this->berhasil++;
        }

        if ($this->berhasil === 0 && $this->dilewati === 0) {
            throw ValidationException::withMessages([
                'file_excel' =>
                    'Tidak ada data siswa yang dapat diimport.'
            ]);
        }
    }
}
