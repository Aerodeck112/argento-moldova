<?php

namespace App\Services;

use App\Models\FieldFile;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Fișiere private de teren: se păstrează în storage/app/private/field și se servesc numai prin ruta cu verificare de drepturi. */
class FieldFiles
{
    public const RULES = ['file', 'max:12288', 'mimetypes:image/jpeg,image/png,image/webp,image/heic,image/heif,application/pdf'];

    /** @param  UploadedFile[]  $files */
    public function store(string $ownerType, int $ownerId, array $files, User $by): int
    {
        $page = (int) FieldFile::query()->where('owner_type', $ownerType)->where('owner_id', $ownerId)->max('page');
        $n = 0;
        foreach ($files as $f) {
            $hash = hash_file('sha256', $f->getRealPath());
            if (FieldFile::query()->where('owner_type', $ownerType)->where('owner_id', $ownerId)->where('sha256', $hash)->exists()) {
                continue; // aceeași poză retrimisă
            }
            $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/heic' => 'heic', 'image/heif' => 'heif', 'application/pdf' => 'pdf'][$f->getMimeType()] ?? 'bin';
            $path = $f->storeAs('field/'.$ownerType.'/'.date('Y/m'), Str::uuid().'.'.$ext, 'local');
            FieldFile::query()->create(['owner_type' => $ownerType, 'owner_id' => $ownerId, 'uploaded_by' => $by->id, 'path' => $path,
                'mime' => $f->getMimeType(), 'size' => $f->getSize(), 'sha256' => $hash, 'page' => ++$page]);
            $n++;
        }

        return $n;
    }

    public function canView(FieldFile $file, User $u): bool
    {
        if (in_array($u->role, ['admin'], true)) {
            return true;
        }
        if ($u->role === 'accountant') {
            return $file->owner_type === 'contract';
        }
        if ($u->role !== 'agent') {
            return false;
        }
        if ($file->uploaded_by === $u->id) {
            return true;
        }

        // agentul vede și documentele firmelor care îi sunt alocate (contracte, standuri), nu și pe ale altor agenți
        $companyId = match ($file->owner_type) {
            'contract' => \App\Models\Contract::query()->find($file->owner_id)?->company_id,
            'stand_event' => \App\Models\StandEvent::query()->with('stand')->find($file->owner_id)?->stand?->company_id,
            default => null,
        };

        return $companyId !== null && \App\Models\Company::query()->where('id', $companyId)->where('agent_id', $u->id)->exists();
    }

    public function response(FieldFile $file)
    {
        abort_unless(Storage::disk('local')->exists($file->path), 404);

        return response()->file(Storage::disk('local')->path($file->path), ['Content-Type' => $file->mime, 'Cache-Control' => 'private, no-store', 'X-Robots-Tag' => 'noindex']);
    }
}
