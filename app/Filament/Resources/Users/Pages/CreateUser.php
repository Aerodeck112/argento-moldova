<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use Filament\Resources\Pages\CreateRecord;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    protected function handleRecordCreation(array $data): \Illuminate\Database\Eloquent\Model
    {
        $user = new \App\Models\User(\Illuminate\Support\Arr::only($data, ['name', 'email', 'phone', 'password']));
        $user->role = $data['role'];
        $user->company_id = in_array($data['role'], ['b2b_buyer', 'b2b_admin'], true) ? ($data['company_id'] ?? null) : null;
        $user->is_active = (bool) ($data['is_active'] ?? true);
        $user->car_plate = $data['role'] === 'agent' ? (trim((string) ($data['car_plate'] ?? '')) ?: null) : null;
        $user->save();
        \App\Models\AuditLog::record('user.created', $user, null, ['role' => $user->role, 'email' => $user->email]);

        return $user;
    }
}
