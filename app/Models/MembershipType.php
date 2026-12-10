<?php

namespace App\Models;

use App\Enums\MembershipCategory;
use Database\Factories\MembershipTypeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'category', 'annual_fee_cents', 'vat_rate', 'is_active'])]
class MembershipType extends Model
{
    /** @use HasFactory<MembershipTypeFactory> */
    use HasFactory;

    public function members(): HasMany
    {
        return $this->hasMany(Member::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category' => MembershipCategory::class,
            'annual_fee_cents' => 'integer',
            'vat_rate' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }
}
