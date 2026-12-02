<?php

namespace App\Models;

use App\Enums\ContactKind;
use App\Enums\CustomerType;
use App\Flow\Block;
use App\Flow\BlockVariant;
use Carbon\CarbonInterface;
use Database\Factories\CustomerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['type', 'name', 'tax_id', 'notes'])]
class Customer extends Model implements Block
{
    /** @use HasFactory<CustomerFactory> */
    use HasFactory;

    /**
     * @return HasMany<CustomerContact, $this>
     */
    public function contacts(): HasMany
    {
        return $this->hasMany(CustomerContact::class);
    }

    /**
     * @return HasMany<Interaction, $this>
     */
    public function interactions(): HasMany
    {
        return $this->hasMany(Interaction::class)->orderBy('occurred_at')->orderBy('id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => CustomerType::class,
        ];
    }

    public function blockId(): string
    {
        return 'customer-'.$this->id;
    }

    public function blockTitle(): string
    {
        return $this->name;
    }

    public function blockSubtitle(): ?string
    {
        $email = $this->relationLoaded('contacts')
            ? $this->contacts->first(fn ($contact) => $contact->kind === ContactKind::Email)?->value
            : $this->contacts()->where('kind', ContactKind::Email)->orderBy('id')->value('value');

        return $this->type->label().' · '.($email ?? '');
    }

    public function blockIcon(): string
    {
        return 'customer';
    }

    public function blockDate(): ?CarbonInterface
    {
        return null;
    }

    public function blockVariant(): BlockVariant
    {
        return BlockVariant::Dark;
    }

    public function blockEdges(): array
    {
        return [];
    }
}
