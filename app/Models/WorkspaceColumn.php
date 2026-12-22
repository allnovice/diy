<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property array<string, mixed>|null $settings
 */
class WorkspaceColumn extends Model
{
    protected $fillable = [
        'workspace_id',
        'label',
        'key',
        'type',
        'is_unique',
        'is_required',
        'is_visible',
        'sort_order',
        'is_system',
        'settings',
    ];

    protected function casts(): array
    {
        return [
            'is_unique' => 'boolean',
            'is_required' => 'boolean',
            'is_visible' => 'boolean',
            'is_system' => 'boolean',
            'settings' => 'array',
        ];
    }

    /** @return BelongsTo<Workspace, $this> */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /** @return HasMany<RecordFile, $this> */
    public function files(): HasMany
    {
        return $this->hasMany(RecordFile::class);
    }
}
