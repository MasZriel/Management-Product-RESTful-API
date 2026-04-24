<?php

namespace App\Exports;

use App\Models\User;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Carbon\Carbon; // Untuk memformat tanggal

class UsersExport implements FromQuery, WithHeadings, WithMapping
{
    protected $request;

    public function __construct(Request $request)
    {
        $this->request = $request;
    }

    /**
    * @return \Illuminate\Database\Eloquent\Builder
    */
    public function query()
    {
        $query = User::query();

        // Terapkan filter yang sama dengan metode index di UserController
        $query->when($this->request->filled('name'), function ($q) {
            return $q->where('name', 'like', '%' . $this->request->name . '%');
        });

        $query->when($this->request->filled('email'), function ($q) {
            return $q->where('email', 'like', '%' . $this->request->email . '%');
        });

        $query->when($this->request->filled('role'), function ($q) {
            return $q->where('role', $this->request->role);
        });

        return $query;
    }

    /**
    * @return array
    */
    public function headings(): array
    {
        return [
            'ID',
            'Name',
            'Email',
            'Role',
            'Created At',
            'Updated At',
        ];
    }

    /**
    * @param mixed $user
    * @return array
    */
    public function map($user): array
    {
        return [
            $user->id,
            $user->name,
            $user->email,
            $user->role,
            Carbon::parse($user->created_at)->format('d-m-Y H:i:s'),
            Carbon::parse($user->updated_at)->format('d-m-Y H:i:s'),
        ];
    }
}
