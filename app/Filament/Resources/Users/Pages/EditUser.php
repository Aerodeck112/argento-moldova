<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [\App\Filament\Resources\Users\Tables\UsersTable::resetMfa()->record($this->getRecord())];
    }

    protected function handleRecordUpdate(\Illuminate\Database\Eloquent\Model $record, array $data): \Illuminate\Database\Eloquent\Model
    {
        $before = ['role' => $record->role, 'is_active' => $record->is_active, 'company_id' => $record->company_id];
        $record->fill(\Illuminate\Support\Arr::only($data, ['name', 'email', 'phone']));
        if (filled($data['password'] ?? null)) {
            $record->password = $data['password'];
        }
        $record->role = $data['role'];
        $record->company_id = in_array($data['role'], ['b2b_buyer', 'b2b_admin'], true) ? ($data['company_id'] ?? null) : null;
        $record->is_active = (bool) ($data['is_active'] ?? true);
        $record->car_plate = $data['role'] === 'agent' ? (trim((string) ($data['car_plate'] ?? '')) ?: null) : null;
        $record->save();
        \App\Models\AuditLog::record('user.updated', $record, $before, ['role' => $record->role, 'is_active' => $record->is_active, 'company_id' => $record->company_id]);

        return $record;
    }
}
