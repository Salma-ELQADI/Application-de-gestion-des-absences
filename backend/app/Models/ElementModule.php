<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ElementModule extends Model
{
    use HasFactory;

    protected $table = 'element_modules';

    protected $fillable = [
        'nom',
        'code',
        'volume_horaire',
        'module_id',
    ];

    /**
     * Un élément de module appartient à un module.
     */
    public function module(): BelongsTo
    {
        return $this->belongsTo(Module::class, 'module_id');
    }
}
