<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany, HasOne, BelongsToMany};

class DocumentVersion extends Model
{
    protected $guarded = [];
    protected function casts(): array
    {
        return ['ai_extracted' => 'array'];
    }
    public function document(): BelongsTo
    {
        return $this->belongsTo(ClientDocument::class, 'client_document_id');
    }
}
