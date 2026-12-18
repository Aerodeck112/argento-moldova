<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MailCampaign extends Model
{
    protected $guarded = [];

    protected $casts = ['segments' => 'array', 'started_at' => 'datetime', 'finished_at' => 'datetime'];

    public const STATUSES = ['draft' => 'Ciornă', 'sending' => 'Se trimite', 'paused' => 'În pauză', 'sent' => 'Trimisă'];

    public function recipients()
    {
        return $this->hasMany(MailCampaignRecipient::class);
    }
}
