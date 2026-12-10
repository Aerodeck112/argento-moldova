<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CallLog extends Model
{
    protected $guarded = [];

    protected $casts = ['initiated_at' => 'datetime', 'promise_on' => 'date', 'callback_on' => 'date'];

    public function task()
    {
        return $this->belongsTo(AgentTask::class, 'agent_task_id');
    }

    public function agent()
    {
        return $this->belongsTo(User::class, 'agent_id');
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }
}
