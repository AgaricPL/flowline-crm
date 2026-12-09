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

#[Fillable([
    'type', 'name', 'first_name', 'last_name', 'tax_id', 'website',
    'address_line', 'postal_code', 'city', 'country', 'notes',
])]
class Customer extends Model implements Block
{
    /** @use HasFactory<CustomerFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::saving(function (Customer $customer): void {
            // The form hides the other type's fields and does not save them, so
            // clear them when the type changes instead of keeping values nobody
            // can edit. Only on create or a type change: individuals saved through
            // the old form may legitimately have a tax ID, which an unrelated edit
            // must keep.
            $typeChanged = ! $customer->exists || $customer->isDirty('type');

            if ($customer->type === CustomerType::Business) {
                if ($typeChanged) {
                    $customer->first_name = null;
                    $customer->last_name = null;
                }

                return;
            }

            if ($customer->type !== CustomerType::Individual) {
                return;
            }

            if ($typeChanged) {
                $customer->tax_id = null;
                $customer->website = null;
            }

            $fullName = trim(($customer->first_name ?? '').' '.($customer->last_name ?? ''));

            if ($fullName !== '') {
                $customer->name = $fullName;
            }
        });
    }

    /**
     * One line such as "Main St 1, 00-001 Warsaw, Poland", or null when nothing is filled in.
     */
    public function addressSummary(): ?string
    {
        $cityLine = trim(($this->postal_code ?? '').' '.($this->city ?? ''));
        $parts = array_filter([$this->address_line, $cityLine, $this->country], fn (?string $part): bool => filled($part));

        return $parts === [] ? null : implode(', ', $parts);
    }

    /**
     * The website without the scheme and trailing slash, for display.
     */
    public function websiteHost(): ?string
    {
        if (blank($this->website)) {
            return null;
        }

        return rtrim(preg_replace('#^(https?://)?(www\.)?#i', '', $this->website), '/');
    }

    /**
     * Link target for the website; adds https:// when the scheme is missing.
     */
    public function websiteUrl(): ?string
    {
        if (blank($this->website)) {
            return null;
        }

        return preg_match('#^https?://#i', $this->website) ? $this->website : 'https://'.$this->website;
    }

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

        return implode(' · ', array_filter([$this->type->label(), $this->city, $email], fn (?string $part): bool => filled($part)));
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
