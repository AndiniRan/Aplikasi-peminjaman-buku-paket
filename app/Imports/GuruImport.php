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

class GuruImport implements ToCollection, WithHeadingRow, SkipsEmptyRows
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
                    'File Excel tidak memiliki data guru.'
            ]);
        }

        $headers = [
            'name' => [
                'name',
                'nama',
                'nama_guru',
                'nama_lengkap'
            ],
            'email' => [
                'email',
                'email_guru',
                'alamat_email'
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
                'name' => $this->ambil(
                    $row,
                    $headers['name']
                ),
                'email' => mb_strtolower(
                    $this->ambil(
                        $row,
                        $headers['email']
                    )
                ),
                'password' => $this->ambil(
                    $row,
                    $headers['password']
                ),
            ];

            if (
                $data['name'] === '' &&
                $data['email'] === '' &&
                $data['password'] === ''
            ) {
                continue;
            }

            $validator = Validator::make(
                $data,
                [
                    'name' =>
                        'required|string|max:255',
                    'email' =>
                        'required|email|max:255',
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

            $emailSudahAda = User::where(
                'email',
                $data['email']
            )->exists();

            if ($emailSudahAda) {
                $this->dilewati++;
                continue;
            }

            User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'nis' => null,
                'kelas' => null,
                'password' => Hash::make(
                    $data['password']
                ),
                'role' => 'guru',
                'status' => 'aktif',
                'foto' => null,
            ]);

            $this->berhasil++;
        }

        if ($this->berhasil === 0 && $this->dilewati === 0) {
            throw ValidationException::withMessages([
                'file_excel' =>
                    'Tidak ada data guru yang dapat diimport.'
            ]);
        }
    }
}
