<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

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

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
public function columns(): HasMany
{
    return $this->hasMany(WorkspaceColumn::class)->orderBy('sort_order');
}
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
public function dashboardWidgets(): HasMany
{
    return $this->hasMany(WorkspaceDashboardWidget::class)
        ->orderBy('sort_order');
}
public function recordGroups(): HasMany
{
    return $this->hasMany(RecordGroup::class);
}
}
