<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property array<string, mixed>|null $qr_settings
 */
class Workspace extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'description',
        'identifier_type',
        'qr_enabled',
        'qr_settings',
    ];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<WorkspaceColumn, $this> */
    public function columns(): HasMany
    {
        return $this->hasMany(WorkspaceColumn::class)->orderBy('sort_order');
    }

    /** @return HasMany<Record, $this> */
    public function records(): HasMany
    {
        return $this->hasMany(Record::class);
    }

    protected function casts(): array
    {
        return [
            'qr_enabled' => 'boolean',
            'qr_settings' => 'array',
        ];
    }

    /** @return HasMany<WorkspaceDashboardWidget, $this> */
    public function dashboardWidgets(): HasMany
    {
        return $this->hasMany(WorkspaceDashboardWidget::class)
            ->orderBy('sort_order');
    }

    /** @return HasMany<RecordGroup, $this> */
    public function recordGroups(): HasMany
    {
        return $this->hasMany(RecordGroup::class);
    }
}
