<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RecordFile extends Model
{
    protected $fillable = [
        'record_id',
        'workspace_column_id',
        'original_name',
        'stored_name',
        'mime_type',
        'size',
        'path',
    ];

    /** @return BelongsTo<Record, $this> */
    public function record(): BelongsTo
    {
        return $this->belongsTo(Record::class);
    }

    /** @return BelongsTo<WorkspaceColumn, $this> */
    public function column(): BelongsTo
    {
        return $this->belongsTo(
            WorkspaceColumn::class,
            'workspace_column_id'
        );
    }
}
