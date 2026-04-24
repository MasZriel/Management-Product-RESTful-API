<?php

namespace App\Imports;

use App\Models\User;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class UsersImport implements ToCollection, WithHeadingRow
{
    private $importedCount = 0;
    private $failedCount = 0;
    private $failedRows = [];

    public function collection(Collection $rows)
    {
        foreach ($rows as $row) {
            // Jika baris kosong (sering terjadi di akhir file Excel), lewati.
            if (!isset($row['email'])) {
                continue;
            }

            // Validasi data dasar dari setiap baris
            $validator = Validator::make($row->toArray(), [
                'name' => 'required|string|max:255',
                'email' => 'required|string|email|max:255',
                'role' => 'required|in:admin,user',
            ]);

            if ($validator->fails()) {
                $this->failedCount++;
                $this->failedRows[] = ['row' => $row->toArray(), 'errors' => $validator->errors()->toArray()];
                continue;
            }

            // Siapkan data untuk dimasukkan atau diperbarui
            $userData = [
                'name' => $row['name'],
                'role' => $row['role'],
            ];

            // Cek apakah user sudah ada atau belum
            $existingUser = User::where('email', $row['email'])->first();

            // Logika untuk password
            if (isset($row['password']) && !empty($row['password'])) {
                $userData['password'] = Hash::make($row['password']);
            } else {
                // Jika ini adalah user baru dan tidak ada password di Excel, baris ini gagal.
                if (!$existingUser) {
                    $this->failedCount++;
                    $this->failedRows[] = ['row' => $row->toArray(), 'errors' => ['password' => ['Password is required for new users.']]];
                    continue;
                }
            }

            try {
                // Gunakan updateOrCreate untuk efisiensi
                User::updateOrCreate(
                    ['email' => $row['email']], // Kunci untuk mencari user
                    $userData                     // Data untuk diupdate atau dibuat
                );
                $this->importedCount++;
            } catch (\Exception $e) {
                $this->failedCount++;
                $this->failedRows[] = ['row' => $row->toArray(), 'errors' => ['database' => [$e->getMessage()]]];
            }
        }
    }

    public function getStatus(): array
    {
        return [
            'imported' => $this->importedCount,
            'failed' => $this->failedCount,
            'failed_rows' => $this->failedRows,
        ];
    }
}