<?php

namespace App\Models;

use App\Enums\MandateStatus;
use Database\Factories\MembershipMandateFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

#[Fillable([
    'membership_contract_id', 'account_holder', 'iban', 'bic', 'mandate_reference', 'signed_at', 'evidence_reference',
])]
class MembershipMandate extends Model
{
    /** @use HasFactory<MembershipMandateFactory> */
    use HasFactory;

    protected $attributes = ['status' => 'draft'];

    protected static function booted(): void
    {
        static::saving(function (self $mandate): void {
            if ($mandate->status === MandateStatus::Active && ! $mandate->hasCompleteEvidence()) {
                throw ValidationException::withMessages(['mandate' => 'Kontoinhaber, IBAN, Mandatsreferenz, gültiges Unterzeichnungsdatum, Belegverweis und Prüfung sind für die Freigabe erforderlich.']);
            }

            if ($mandate->status === MandateStatus::Revoked
                && ($mandate->verified_at === null || $mandate->revoked_at === null || $mandate->revoked_at->isAfter(today())
                    || $mandate->revoked_at->isBefore($mandate->signed_at))) {
                throw ValidationException::withMessages(['mandate' => 'Der Widerruf braucht einen geprüften Nachweis und ein Datum zwischen Unterzeichnung und heute.']);
            }

            if ($mandate->status === MandateStatus::Draft && ($mandate->verified_at !== null || $mandate->revoked_at !== null)) {
                throw ValidationException::withMessages(['mandate' => 'Geprüfte Mandate können nur widerrufen, nicht zu Entwürfen zurückgesetzt werden.']);
            }
        });

    }

    protected function performDeleteOnModel(): void
    {
        $this->getConnection()->transaction(function (): void {
            $stored = self::query()->lockForUpdate()->findOrFail($this->id);

            if ($stored->status !== MandateStatus::Draft) {
                throw ValidationException::withMessages(['mandate' => 'Geprüfte oder widerrufene Nachweise dürfen nicht gelöscht werden.']);
            }

            parent::performDeleteOnModel();
        });
    }

    protected function performUpdate(Builder $query): bool
    {
        return $this->getConnection()->transaction(function () use ($query): bool {
            $stored = self::query()->lockForUpdate()->findOrFail($this->id);

            if ($stored->verified_at !== null
                && $this->isDirty(['membership_contract_id', 'account_holder', 'iban', 'bic', 'mandate_reference', 'signed_at', 'evidence_reference', 'verified_by', 'verified_at'])) {
                throw ValidationException::withMessages(['mandate' => 'Geprüfte Nachweise bleiben unverändert. Für Änderungen ein neues Mandat erfassen.']);
            }

            if ($stored->status === MandateStatus::Revoked && $this->isDirty(['status', 'revoked_at'])) {
                throw ValidationException::withMessages(['mandate' => 'Ein Widerruf kann nicht rückgängig gemacht werden. Bitte ein neues Mandat erfassen.']);
            }

            return parent::performUpdate($query);
        });
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(MembershipContract::class, 'membership_contract_id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    private function hasCompleteEvidence(): bool
    {
        return filled($this->account_holder) && filled($this->iban) && filled($this->mandate_reference)
            && filled($this->evidence_reference) && $this->signed_at !== null && ! $this->signed_at->isAfter(today())
            && $this->verified_by !== null && $this->verified_at !== null && $this->revoked_at === null;
    }

    public function isAuthorizedFor(MembershipContract $contract): bool
    {
        return ! $contract->trashed() && $this->membership_contract_id === $contract->id
            && $this->status === MandateStatus::Active && $this->hasCompleteEvidence();
    }

    public function activate(User $verifier): void
    {
        Gate::forUser($verifier)->authorize('update', $this->contract);

        DB::transaction(function () use ($verifier): void {
            $contract = MembershipContract::query()->lockForUpdate()->findOrFail($this->membership_contract_id);
            $this->refresh();

            if ($this->status !== MandateStatus::Draft) {
                throw ValidationException::withMessages(['mandate' => 'Nur ein nicht freigegebener Nachweis kann geprüft werden.']);
            }

            if ($contract->mandates()->where('status', MandateStatus::Active->value)->exists()) {
                throw ValidationException::withMessages(['mandate' => 'Es besteht bereits ein aktives Mandat. Vor einem Kontowechsel zuerst dessen Widerruf erfassen.']);
            }

            $this->forceFill([
                'status' => MandateStatus::Active,
                'verified_by' => $verifier->id,
                'verified_at' => now(),
            ])->save();
        });
    }

    public function revoke(User $user, \DateTimeInterface $date): void
    {
        Gate::forUser($user)->authorize('update', $this->contract);

        DB::transaction(function () use ($date): void {
            MembershipContract::query()->lockForUpdate()->findOrFail($this->membership_contract_id);
            $this->refresh();

            if ($this->status !== MandateStatus::Active) {
                throw ValidationException::withMessages(['mandate' => 'Nur ein aktives Mandat kann widerrufen werden.']);
            }

            $this->forceFill(['status' => MandateStatus::Revoked, 'revoked_at' => $date])->save();
        });
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => MandateStatus::class,
            'signed_at' => 'date',
            'verified_at' => 'datetime',
            'revoked_at' => 'date',
        ];
    }
}
