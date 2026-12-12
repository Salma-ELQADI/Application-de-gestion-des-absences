<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Affectation extends Model
{
    protected $fillable = ['enseignant_id', 'element_module_id'];

    public function enseignant(): BelongsTo
    {
        return $this->belongsTo(Enseignant::class);
    }

    public function elementModule(): BelongsTo
    {
        return $this->belongsTo(ElementModule::class);
    }
}
