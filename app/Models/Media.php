<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Media extends Model
{
    protected $guarded = [];

    protected $table = 'media';

    protected $casts = ['renditions' => 'array'];

    public function url(): ?string
    {
        return $this->path ? asset('media/'.$this->path) : null;
    }
}
