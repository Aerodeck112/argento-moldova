<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MailCampaignRecipient extends Model
{
    protected $guarded = [];

    public $timestamps = false;

    protected $casts = ['sent_at' => 'datetime'];

    public function contact()
    {
        return $this->belongsTo(MailContact::class, 'mail_contact_id');
    }

    public function campaign()
    {
        return $this->belongsTo(MailCampaign::class, 'mail_campaign_id');
    }
}
