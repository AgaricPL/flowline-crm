<?php

namespace App\Models;

use App\Enums\Direction;
use App\Enums\InteractionType;
use App\Flow\Block;
use App\Flow\BlockEdge;
use App\Flow\BlockVariant;
use Carbon\CarbonInterface;
use Database\Factories\InteractionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable(['customer_id', 'type', 'direction', 'occurred_at', 'channel', 'external_id', 'reply_to_id', 'meta'])]
class Interaction extends Model implements Block
{
    /** @use HasFactory<InteractionFactory> */
    use HasFactory;

    protected $attributes = [
        'meta' => '[]',
    ];

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * @return BelongsTo<self, $this>
     */
    public function replyTo(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reply_to_id');
    }

    /**
     * @return HasMany<self, $this>
     */
    public function replies(): HasMany
    {
        return $this->hasMany(self::class, 'reply_to_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => InteractionType::class,
            'direction' => Direction::class,
            'occurred_at' => 'immutable_datetime',
            'meta' => 'array',
        ];
    }

    public function blockId(): string
    {
        return 'interaction-'.$this->id;
    }

    public function blockTitle(): string
    {
        $inbound = $this->direction === Direction::Inbound;

        return match ($this->type) {
            InteractionType::Email => $inbound ? 'Email received' : 'Email sent',
            InteractionType::Phone => $inbound ? 'Call received' : 'Call made',
            InteractionType::Sms => $inbound ? 'SMS received' : 'SMS sent',
            InteractionType::Meeting => 'Meeting',
        };
    }

    public function blockSubtitle(): ?string
    {
        $text = match ($this->type) {
            InteractionType::Email => $this->meta['subject'] ?? null,
            InteractionType::Phone => $this->meta['summary'] ?? $this->phoneDuration(),
            InteractionType::Sms => $this->meta['body'] ?? null,
            InteractionType::Meeting => $this->meta['location'] ?? null,
        };

        if (! is_string($text) || $text === '') {
            return null;
        }

        return Str::limit($text, 60);
    }

    public function blockIcon(): string
    {
        return $this->type->value;
    }

    public function blockDate(): ?CarbonInterface
    {
        return $this->occurred_at;
    }

    public function blockVariant(): BlockVariant
    {
        return $this->direction === Direction::Inbound ? BlockVariant::Light : BlockVariant::Dark;
    }

    public function blockEdges(): array
    {
        if ($this->reply_to_id === null) {
            return [];
        }

        return [
            new BlockEdge('interaction-'.$this->reply_to_id, $this->blockId(), 'reply'),
        ];
    }

    private function phoneDuration(): ?string
    {
        $seconds = $this->meta['duration_seconds'] ?? null;

        if (! is_numeric($seconds)) {
            return null;
        }

        return ((int) round((int) $seconds / 60)).' min';
    }
}
