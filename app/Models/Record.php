<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * @property array<string, mixed> $data
 */
class Record extends Model
{
    protected $fillable = [
        'workspace_id',
        'data',
    ];

    protected function casts(): array
    {
        return [
            'data' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Record $record) {
            $record->qr_token ??= (string) Str::uuid();
        });
    }

    /** @return BelongsTo<Workspace, $this> */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /** @return BelongsTo<RecordGroup, $this> */
    public function group(): BelongsTo
    {
        return $this->belongsTo(RecordGroup::class, 'group_id');
    }

    /** @return HasMany<RecordFile, $this> */
    public function files(): HasMany
    {
        return $this->hasMany(RecordFile::class);
    }

    /** @return HasMany<RecordVersion, $this> */
    public function versions(): HasMany
    {
        return $this->hasMany(RecordVersion::class)
            ->orderBy('version_number', 'desc');
    }
}
