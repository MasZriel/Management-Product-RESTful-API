<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use App\Helpers\ApiResponseHelper;
use App\Exports\UsersExport;
use App\Imports\UsersImport; // <-- Tambahkan ini
use Maatwebsite\Excel\Facades\Excel;
use Carbon\Carbon;
use Barryvdh\DomPDF\Facade\Pdf;

class UserController extends Controller
{
    /**
     * Menampilkan daftar semua user.
     */
    public function index(Request $request)
    {
        // Mulai dengan query dasar
        $query = User::query();

        // Terapkan filter secara kondisional
        $query->when($request->filled('name'), function ($q) use ($request) {
            return $q->where('name', 'like', '%' . $request->name . '%');
        });

        $query->when($request->filled('email'), function ($q) use ($request) {
            return $q->where('email', 'like', '%' . $request->email . '%');
        });

        $query->when($request->filled('role'), function ($q) use ($request) {
            return $q->where('role', $request->role);
        });

        // Lakukan paginasi setelah semua filter diterapkan
        $users = $query->paginate(10)->withQueryString(); // withQueryString() agar parameter filter tetap ada di link paginasi

        return ApiResponseHelper::success($users, 'Daftar user berhasil diambil.');
    }

    /**
     * Membuat user baru.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:6|confirmed',
            'role' => 'sometimes|in:admin,user', // Diubah dari 'required'
        ]);

        if ($validator->fails()) {
            return ApiResponseHelper::validationError($validator->errors());
        }

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => $request->input('role', 'user'), // Default ke 'user' jika tidak ada
        ]);

        return ApiResponseHelper::created($user, 'User berhasil dibuat.');
    }

    /**
     * Menampilkan detail satu user.
     */
    public function show(User $user)
    {
        return ApiResponseHelper::success($user, 'Detail user berhasil diambil.');
    }

    /**
     * Mengupdate data user yang sudah ada.
     */
    public function update(Request $request, User $user)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|string|max:255',
            'email' => 'sometimes|string|email|max:255|unique:users,email,' . $user->id, // Typo diperbaiki
            'password' => 'nullable|string|min:6|confirmed', // Typo diperbaiki
            'role' => 'sometimes|in:admin,user',
        ]);

        if ($validator->fails()) {
            return ApiResponseHelper::validationError($validator->errors());
        }

        $user->name = $request->input('name', $user->name);
        $user->email = $request->input('email', $user->email);
        $user->role = $request->input('role', $user->role);

        if ($request->filled('password')) {
            $user->password = Hash::make($request->password);
        }

        $user->save();

        return ApiResponseHelper::success($user, 'User berhasil diperbarui.');
    }

    /**
     * Menghapus user.
     */
    public function destroy(Request $request, User $user)
    {
        if ($request->user()->id === $user->id) {
            return ApiResponseHelper::forbidden('Anda tidak bisa menghapus akun Anda sendiri.');
        }

        $user->delete();

        return ApiResponseHelper::success([], 'User berhasil dihapus.');
    }

    public function exportExcel(Request $request)
    {
        $fileName = 'users.xlsx'; // Nama file statis
        return Excel::download(new UsersExport($request), $fileName);
    }

    public function exportPdf(Request $request)
    {
        // Ambil data dengan filter yang sama dengan method index
        $query = User::query();

        $query->when($request->filled('name'), function ($q) use ($request) {
            return $q->where('name', 'like', '%' . $request->name . '%');
        });

        $query->when($request->filled('email'), function ($q) use ($request) {
            return $q->where('email', 'like', '%' . $request->email . '%');
        });

        $query->when($request->filled('role'), function ($q) use ($request) {
            return $q->where('role', $request->role);
        });

        $users = $query->get(); // Ambil semua data tanpa paginasi untuk PDF

        $pdf = Pdf::loadView('exports.users_pdf', compact('users'));

        $fileName = 'users_' . Carbon::now()->format('Ymd_His') . '.pdf';

        return $pdf->download($fileName);
    }

    public function importExcel(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'file' => 'required|mimes:xlsx,xls,csv|max:2048', // Maksimal 2MB
        ]);

        if ($validator->fails()) {
            return ApiResponseHelper::validationError($validator->errors());
        }

        try {
            $import = new UsersImport();
            Excel::import($import, $request->file('file'));

            $status = $import->getStatus();

            return ApiResponseHelper::success($status, 'User data imported successfully.');
        } catch (\Maatwebsite\Excel\Validators\ValidationException $e) {
             $failures = $e->failures();

             return ApiResponseHelper::validationError($failures, 'Import validation errors');
        } catch (\Exception $e) {
            return ApiResponseHelper::error('Failed to import user data: ' . $e->getMessage(), 500);
        }
    }
}

