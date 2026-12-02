<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

#[Fillable(['process_id', 'version', 'source', 'original_filename', 'content', 'checksum', 'change_note'])]
class ProcessVersion extends Model
{
    public const UPDATED_AT = null;

    protected static function booted(): void
    {
        $reject = function (): void {
            throw new LogicException('Process versions are never changed.');
        };

        static::updating($reject);
        static::deleting($reject);
    }

    /**
     * @return BelongsTo<Process, $this>
     */
    public function process(): BelongsTo
    {
        return $this->belongsTo(Process::class);
    }
}
