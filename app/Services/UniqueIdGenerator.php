<?php

namespace App\Services;

use App\Models\Workspace;
use Illuminate\Support\Str;

class UniqueIdGenerator
{
    public function generate(Workspace $workspace): ?string
    {
        return match ($workspace->identifier_type) {
            'manual' => null,

            'sequential' => $this->sequential($workspace),

            'prefix_sequential' => 'ID-' . $this->sequential($workspace),

            'date_sequential' => now()->format('Ymd') . '-' . $this->dailySequence($workspace),

            'prefix_date_sequential' => 'ID-' . now()->format('Ymd') . '-' . $this->dailySequence($workspace),

            'random' => Str::upper(Str::random(8)),

            'uuid' => (string) Str::uuid(),

            'prefix_random' => 'ID-' . Str::upper(Str::random(8)),

            default => throw new \InvalidArgumentException('Unsupported identifier type.'),
        };
    }

    private function sequential(Workspace $workspace): string
    {
        $count = $workspace->records()->count() + 1;

        return str_pad((string) $count, 6, '0', STR_PAD_LEFT);
    }

    private function dailySequence(Workspace $workspace): string
    {
        $datePrefix = now()->format('Ymd');

        $count = $workspace->records()
            ->where('created_at', '>=', now()->startOfDay())
            ->count() + 1;

        return str_pad((string) $count, 4, '0', STR_PAD_LEFT);
    }
}
