<?php

namespace App\Models;

use App\Processes\ProcessFormat;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'original_format', 'current_version_id', 'working_revision_id', 'layout'])]
class Process extends Model
{
    /**
     * @return HasMany<ProcessVersion, $this>
     */
    public function versions(): HasMany
    {
        return $this->hasMany(ProcessVersion::class);
    }

    /**
     * @return HasMany<ProcessRevision, $this>
     */
    public function revisions(): HasMany
    {
        return $this->hasMany(ProcessRevision::class);
    }

    /**
     * @return BelongsTo<ProcessVersion, $this>
     */
    public function currentVersion(): BelongsTo
    {
        return $this->belongsTo(ProcessVersion::class, 'current_version_id');
    }

    /**
     * @return BelongsTo<ProcessRevision, $this>
     */
    public function workingRevision(): BelongsTo
    {
        return $this->belongsTo(ProcessRevision::class, 'working_revision_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'original_format' => ProcessFormat::class,
            'layout' => 'array',
        ];
    }
}
