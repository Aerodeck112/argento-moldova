<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CarReport extends Model
{
    protected $guarded = [];

    protected $casts = ['is_late' => 'boolean', 'submitted_at' => 'datetime', 'reviewed_at' => 'datetime', 'reminded_at' => 'datetime', 'late_notified_at' => 'datetime'];

    public function agent()
    {
        return $this->belongsTo(User::class, 'agent_id');
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public const STATUSES = ['missing' => 'Lipsă', 'submitted' => 'Trimis', 'resubmitted' => 'Retrimis', 'approved' => 'Aprobat', 'rejected' => 'Refuzat'];

    public function files()
    {
        return $this->hasMany(FieldFile::class, 'owner_id')->where('owner_type', 'car_report');
    }

    /** Săptămâna ISO în fusul Europe/Chisinau. */
    public static function weekOf(\DateTimeInterface $at): string
    {
        return \Illuminate\Support\Carbon::instance($at)->setTimezone('Europe/Chisinau')->format('o-\\WW');
    }
}
