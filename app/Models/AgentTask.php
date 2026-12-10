<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AgentTask extends Model
{
    protected $guarded = [];

    protected $casts = ['due_on' => 'date', 'closed_at' => 'datetime'];

    public function agent()
    {
        return $this->belongsTo(User::class, 'agent_id');
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function prospect()
    {
        return $this->belongsTo(Prospect::class);
    }

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }

    public function calls()
    {
        return $this->hasMany(CallLog::class);
    }

    public const TYPES = ['due_call' => 'Apel de scadență', 'visit' => 'Vizită', 'admin' => 'Sarcină de la administrator', 'car_photo' => 'Poze mașină'];

    public const RESULTS = ['answered' => 'A răspuns', 'no_answer' => 'Fără răspuns', 'promise' => 'Promisiune de plată', 'callback' => 'Revenire', 'paid' => 'Achitat (din 1C)', 'reversed' => 'Stornat (din 1C)', 'done' => 'Făcut'];
}
