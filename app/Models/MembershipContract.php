<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use Database\Factories\MembershipContractFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'contract_number', 'holder_id', 'membership_type_id', 'is_family', 'starts_at', 'ends_at', 'account_holder',
    'iban', 'bic', 'mandate_reference', 'mandate_signed_at', 'notes', 'payment_method',
])]
class MembershipContract extends Model
{
    /** @use HasFactory<MembershipContractFactory> */
    use HasFactory, SoftDeletes;

    public function holder(): BelongsTo
    {
        return $this->belongsTo(Contact::class, 'holder_id');
    }

    public function membershipType(): BelongsTo
    {
        return $this->belongsTo(MembershipType::class);
    }

    public function members(): HasMany
    {
        return $this->hasMany(Member::class);
    }

    public function mandates(): HasMany
    {
        return $this->hasMany(MembershipMandate::class);
    }

    public function isDirectDebitAuthorized(): bool
    {
        return ! $this->trashed() && $this->payment_method === PaymentMethod::DirectDebit
            && $this->mandates->contains(fn (MembershipMandate $mandate): bool => $mandate->isAuthorizedFor($this));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_family' => 'boolean',
            'starts_at' => 'date',
            'ends_at' => 'date',
            'mandate_signed_at' => 'date',
            'payment_method' => PaymentMethod::class,
        ];
    }
}
