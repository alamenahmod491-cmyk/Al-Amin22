<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany, HasOne, BelongsToMany};

class ClientDocument extends Model
{
    protected $guarded = [];
    protected function casts(): array
    {
        return ['expires_on' => 'date'];
    }
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }
    public function type(): BelongsTo
    {
        return $this->belongsTo(DocumentType::class, 'document_type_id');
    }
    public function versions(): HasMany
    {
        return $this->hasMany(DocumentVersion::class);
    }
    public function currentVersion(): BelongsTo
    {
        return $this->belongsTo(DocumentVersion::class, 'current_version_id');
    }
}
