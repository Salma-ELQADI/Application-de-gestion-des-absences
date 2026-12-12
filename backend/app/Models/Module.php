<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Module extends Model
{
    use HasFactory;

    protected $table = 'modules';

    protected $fillable = [
        'nom',
        'code',
        'semestre',
        'filiere_id',
    ];

    /**
     * Un module appartient à une filière.
     */
    public function filiere(): BelongsTo
    {
        return $this->belongsTo(Filiere::class, 'filiere_id');
    }

    /**
     * Un module contient plusieurs éléments de module.
     */
    public function elements(): HasMany
    {
        return $this->hasMany(ElementModule::class, 'module_id');
    }
}
