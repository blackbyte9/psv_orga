<?php

namespace App\Models;

use Database\Factories\ContactFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'user_id', 'first_name', 'last_name', 'gender', 'birth_date', 'email', 'phone', 'phone_2',
    'street', 'postal_code', 'city', 'weight_kg', 'height_cm', 'riding_experience', 'notes',
])]
class Contact extends Model
{
    /** @use HasFactory<ContactFactory> */
    use HasFactory, SoftDeletes;

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Eltern bzw. Erziehungsberechtigte dieses Kontakts. */
    public function guardians(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'contact_guardian', 'contact_id', 'guardian_id')
            ->withPivot(['relationship', 'is_legal_guardian'])
            ->withTimestamps();
    }

    /** Kinder, für die dieser Kontakt Erziehungsberechtigter ist. */
    public function dependants(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'contact_guardian', 'guardian_id', 'contact_id')
            ->withPivot(['relationship', 'is_legal_guardian'])
            ->withTimestamps();
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(Member::class);
    }

    public function heldContracts(): HasMany
    {
        return $this->hasMany(MembershipContract::class, 'holder_id');
    }

    public function fullName(): Attribute
    {
        return Attribute::get(fn (): string => $this->first_name.' '.$this->last_name);
    }

    public function isMinorOn(\DateTimeInterface $date): bool
    {
        return $this->birth_date !== null && $this->birth_date->diffInYears($date) < 18;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
        ];
    }
}
