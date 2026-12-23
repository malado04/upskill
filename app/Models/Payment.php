<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Paiement d'un cours payant. Tant qu'il est « en attente », le cours reste fermé.
 */
class Payment extends Model
{
    public const METHODS = [
        'especes' => 'Espèces, au centre multimédia',
        'wave' => 'Wave',
        'orange_money' => 'Orange Money',
        'virement' => 'Virement ou chèque',
        'gratuit' => 'Accès offert',
    ];

    public const STATUSES = ['pending' => 'En attente', 'paid' => 'Payé', 'cancelled' => 'Annulé'];

    protected $fillable = ['user_id', 'course_id', 'amount', 'reference', 'status', 'method', 'provider_reference', 'note', 'confirmed_by', 'paid_at'];

    protected function casts(): array
    {
        return ['amount' => 'integer', 'paid_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::creating(function (Payment $payment) {
            $payment->reference ??= self::newReference();
        });
    }

    /** Référence courte à donner au guichet : PN-7K3QX9 (sans 0, O, 1, I, L). */
    public static function newReference(): string
    {
        do {
            $ref = 'PN-'.collect(range(1, 6))->map(fn () => '23456789ABCDEFGHJKMNPQRSTUVWXYZ'[random_int(0, 30)])->join('');
        } while (self::where('reference', $ref)->exists());

        return $ref;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    public function amountLabel(): string
    {
        return number_format($this->amount, 0, ',', ' ').' FCFA';
    }

    /**
     * Confirme le paiement et ouvre le cours : inscription, invitation acceptée, alerte à l'élève.
     */
    public function markPaid(User $by, string $method, ?string $note = null, ?string $providerReference = null): void
    {
        $this->update([
            'status' => 'paid', 'method' => $method, 'note' => $note, 'provider_reference' => $providerReference,
            'confirmed_by' => $by->id, 'paid_at' => now(),
        ]);

        Enrollment::firstOrCreate(['user_id' => $this->user_id, 'course_id' => $this->course_id]);
        $this->course->invitations()->pendingFor($this->user)->update(['status' => 'accepted', 'user_id' => $this->user_id, 'responded_at' => now()]);

        $this->user->notify(new \App\Notifications\LmsAlert('paiement', "Paiement confirmé : {$this->course->title}",
            "Votre paiement de {$this->amountLabel()} (référence {$this->reference}) est confirmé. Le cours « {$this->course->title} » est ouvert.",
            route('learn', $this->course)));
    }
}
