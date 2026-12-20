<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Cerere rapidă de ofertă sau de mostre, trimisă din butonul de contact rapid. */
class OfferRequest extends Model
{
    protected $guarded = [];

    protected $casts = ['consent_at' => 'datetime'];

    public const TYPES = ['oferta' => 'Ofertă de preț', 'mostre' => 'Mostre pentru firmă'];

    public const STATUSES = ['new' => 'Nouă', 'in_work' => 'În lucru', 'done' => 'Rezolvată', 'spam' => 'Spam'];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function assignee()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }
}
