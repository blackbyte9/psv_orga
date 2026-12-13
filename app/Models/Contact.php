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
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

#[Fillable([
    'user_id', 'first_name', 'last_name', 'gender', 'birth_date', 'email', 'email_2', 'primary_email', 'phone', 'phone_2',
    'street', 'postal_code', 'city', 'notes',
])]
class Contact extends Model
{
    /** @use HasFactory<ContactFactory> */
    use HasFactory, SoftDeletes;

    protected static function booted(): void
    {
        static::created(function (self $contact): void {
            if ($contact->user_id === null) {
                $contact->createLoginAccount();
            }
        });
    }

    /** Legt automatisch ein Benutzerkonto mit Zufallspasswort an. */
    public function createLoginAccount(): User
    {
        $email = $this->email;

        if (blank($email) || User::where('email', $email)->exists()) {
            $email = 'kontakt-'.$this->id.'@psv-pferde.invalid';
        }

        $user = User::create([
            'name' => $this->full_name,
            'email' => $email,
            'password' => Str::random(40),
        ]);

        if (Role::where('name', 'Nutzer')->where('guard_name', 'web')->exists()) {
            $user->assignRole('Nutzer');
        }

        $this->forceFill(['user_id' => $user->id])->saveQuietly();

        return $user;
    }

    /**
     * Verknüpfte Eltern, der Haushalt des Kindes (is_household) zuerst.
     *
     * @return Collection<int, Contact>
     */
    protected function orderedGuardians(): Collection
    {
        return $this->guardians->sortByDesc(fn (Contact $g): int => (int) $g->pivot->is_household)->values();
    }

    /** Eigene Adresse, sonst die des Haushalts-Elternteils, sonst die des ersten Elternteils. */
    public function resolvedAddress(): ?string
    {
        foreach ([$this, ...$this->orderedGuardians()] as $contact) {
            if (filled($contact->street) || filled($contact->city)) {
                return trim($contact->street.', '.$contact->postal_code.' '.$contact->city, ', ');
            }
        }

        return null;
    }

    /** Eigene Haupt-E-Mail, sonst die Haupt-E-Mail des Haushalts-/ersten Elternteils (für Sammel-E-Mails). */
    public function resolvedEmail(): ?string
    {
        foreach ([$this, ...$this->orderedGuardians()] as $contact) {
            if ($address = $contact->ownMainEmail()) {
                return $address;
            }
        }

        return null;
    }

    public function ownMainEmail(): ?string
    {
        $main = $this->primary_email === 2 ? $this->email_2 : $this->email;

        return filled($main) ? $main : ($this->email ?: $this->email_2);
    }

    /**
     * Alle E-Mail-Adressen: eigene plus die der verknüpften Eltern.
     *
     * @return array<int, array{address: string, source: string, is_main: bool}>
     */
    public function resolvedEmails(): array
    {
        $main = $this->resolvedEmail();
        $emails = [];

        foreach ([$this, ...$this->orderedGuardians()] as $contact) {
            $source = $contact->is($this) ? 'selbst' : ($contact->pivot->relationship ?: $contact->full_name);

            foreach ([$contact->email, $contact->email_2] as $address) {
                if (filled($address) && ! in_array($address, array_column($emails, 'address'), true)) {
                    $emails[] = ['address' => $address, 'source' => $source, 'is_main' => $address === $main];
                }
            }
        }

        return $emails;
    }

    /**
     * Alle Telefonnummern: eigene plus die aller verknüpften Eltern (mehrfach möglich).
     *
     * @return array<int, array{number: string, source: string}>
     */
    public function resolvedPhones(): array
    {
        $phones = [];

        foreach ([$this, ...$this->orderedGuardians()] as $contact) {
            $source = $contact->is($this) ? 'selbst' : ($contact->pivot->relationship ?: $contact->full_name);

            foreach ([$contact->phone, $contact->phone_2] as $number) {
                if (filled($number) && ! in_array($number, array_column($phones, 'number'), true)) {
                    $phones[] = ['number' => $number, 'source' => $source];
                }
            }
        }

        return $phones;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Eltern bzw. Erziehungsberechtigte dieses Kontakts. */
    public function guardians(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'contact_guardian', 'contact_id', 'guardian_id')
            ->withPivot(['relationship', 'is_legal_guardian', 'is_household'])
            ->withTimestamps();
    }

    /** Kinder, für die dieser Kontakt Erziehungsberechtigter ist. */
    public function dependants(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'contact_guardian', 'guardian_id', 'contact_id')
            ->withPivot(['relationship', 'is_legal_guardian', 'is_household'])
            ->withTimestamps();
    }

    public function partners(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'contact_partner', 'contact_id', 'partner_id')
            ->withTimestamps();
    }

    public function linkPartner(self $partner): void
    {
        if ($this->is($partner) || ! $this->exists || ! $partner->exists || $this->trashed() || $partner->trashed()) {
            throw ValidationException::withMessages(['partner_id' => 'Bitte einen anderen bestehenden Kontakt auswählen.']);
        }

        if ($this->birth_date === null || $partner->birth_date === null || $this->isMinorOn(today()) || $partner->isMinorOn(today())) {
            throw ValidationException::withMessages(['partner_id' => 'Beide Kontakte müssen volljährig sein und ein Geburtsdatum haben.']);
        }

        DB::transaction(function () use ($partner): void {
            $first = $this->id < $partner->id ? $this : $partner;
            $second = $this->id < $partner->id ? $partner : $this;

            if ($first->partners()->whereKey($second->id)->exists()) {
                throw ValidationException::withMessages(['partner_id' => 'Diese Partnerbeziehung besteht bereits.']);
            }

            $first->partners()->attach($second);
            $second->partners()->attach($first);
        });

        $this->unsetRelation('partners');
        $partner->unsetRelation('partners');
    }

    public function unlinkPartner(self $partner): void
    {
        DB::transaction(function () use ($partner): void {
            $this->partners()->detach($partner);
            $partner->partners()->detach($this);
        });

        $this->unsetRelation('partners');
        $partner->unsetRelation('partners');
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
