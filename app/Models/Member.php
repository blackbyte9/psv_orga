<?php

namespace App\Models;

use Database\Factories\MemberFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

#[Fillable([
    'membership_contract_id', 'contact_id', 'membership_type_id', 'member_number',
    'joined_at', 'left_at', 'wlsb_id', 'notes',
])]
class Member extends Model
{
    /** @use HasFactory<MemberFactory> */
    use HasFactory, SoftDeletes;

    protected static function booted(): void
    {
        static::saving(function (self $member): void {
            if ($member->exists && blank($member->member_number)) {
                $member->member_number = $member->getOriginal('member_number');
            }

            if ($member->left_at !== null && ($member->joined_at === null || $member->left_at->isBefore($member->joined_at))) {
                throw ValidationException::withMessages(['left_at' => 'Der Austritt darf nicht vor dem Eintritt liegen.']);
            }
        });
    }

    /**
     * The unique index is the atomic arbiter, including manual and archived numbers.
     *
     * @param  array<string, mixed>  $attributes
     */
    protected function insertAndSetId(Builder $query, $attributes): void
    {
        if (filled($this->member_number)) {
            parent::insertAndSetId($query, $attributes);

            return;
        }

        for ($attempt = 0; $attempt < 10; $attempt++) {
            $this->member_number = 'M-'.Str::ulid();
            $attributes['member_number'] = $this->member_number;

            try {
                $this->getConnection()->transaction(fn () => parent::insertAndSetId($query, $attributes));

                return;
            } catch (UniqueConstraintViolationException $exception) {
                if (! self::withTrashed()->where('member_number', $this->member_number)->exists()) {
                    throw $exception;
                }
            }
        }

        throw ValidationException::withMessages(['member_number' => 'Keine eindeutige Mitgliedsnummer verfügbar. Bitte die Anlage erneut versuchen.']);
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(MembershipContract::class, 'membership_contract_id');
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    public function membershipType(): BelongsTo
    {
        return $this->belongsTo(MembershipType::class);
    }

    public function isActiveOn(\DateTimeInterface $date): bool
    {
        $day = Carbon::instance($date)->startOfDay();

        return $this->joined_at <= $day
            && ($this->left_at === null || $this->left_at >= $day);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'joined_at' => 'date',
            'left_at' => 'date',
        ];
    }
}
