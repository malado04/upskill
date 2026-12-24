<?php

namespace App\Models;

use App\Support\WhatsApp;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * Demande de soutien scolaire (collège) : répétitions, aide aux devoirs ou remise à niveau.
 * Le centre fait une évaluation, attribue un maître, puis suit l'élève.
 */
class TutoringRequest extends Model
{
    public const CLASSES = ['6e', '5e', '4e', '3e'];

    public const SUBJECTS = ['Mathématiques', 'Français', 'Anglais', 'Sciences physiques', 'SVT', 'Histoire-géographie', 'Espagnol', 'Arabe'];

    public const OFFERS = [
        'repetition' => 'Répétitions régulières',
        'devoirs' => 'Aide aux devoirs',
        'remise' => 'Remise à niveau',
    ];

    public const FORMATS = [
        'en_ligne' => 'En ligne (visio et classe sur la plateforme)',
        'centre' => 'Au centre multimédia de la mairie',
        'domicile' => 'À domicile',
    ];

    public const STATUSES = [
        'nouvelle' => 'Nouvelle demande',
        'evaluation' => 'Évaluation en cours',
        'en_cours' => 'Suivi en cours',
        'terminee' => 'Terminée',
        'annulee' => 'Annulée',
    ];

    protected $fillable = ['user_id', 'tutor_id', 'contact_name', 'phone', 'email', 'child_name', 'school_class', 'school', 'subjects',
        'offer', 'format', 'availability', 'message', 'status', 'notes'];

    protected function casts(): array
    {
        return ['subjects' => 'array'];
    }

    protected static function booted(): void
    {
        static::creating(function (TutoringRequest $r) {
            do {
                $r->reference = 'SS-'.Str::upper(Str::random(6));
            } while (self::where('reference', $r->reference)->exists());
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function tutor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tutor_id');
    }

    /** Vue pour le parent : sans les notes internes. */
    public function toPublic(): array
    {
        return [
            'reference' => $this->reference,
            'child_name' => $this->child_name,
            'school_class' => $this->school_class,
            'subjects' => $this->subjects,
            'offer' => self::OFFERS[$this->offer] ?? $this->offer,
            'format' => self::FORMATS[$this->format] ?? $this->format,
            'status' => $this->status,
            'status_label' => self::STATUSES[$this->status] ?? $this->status,
            'tutor' => $this->tutor?->name,
            'date' => $this->created_at->locale('fr')->translatedFormat('j F Y'),
        ];
    }

    /** Vue pour l'équipe : avec les coordonnées et un lien WhatsApp vers le parent. */
    public function toStaff(): array
    {
        return [
            ...$this->toPublic(),
            'id' => $this->id,
            'contact_name' => $this->contact_name,
            'phone' => $this->phone,
            'email' => $this->email,
            'school' => $this->school,
            'availability' => $this->availability,
            'message' => $this->message,
            'notes' => $this->notes,
            'tutor_id' => $this->tutor_id,
            'offer_key' => $this->offer,
            'whatsapp' => ($wa = WhatsApp::normalize($this->phone))
                ? WhatsApp::link($wa, "Bonjour {$this->contact_name}, ici le soutien scolaire de la Mairie de Pikine Nord, au sujet de votre demande {$this->reference} pour {$this->child_name}.")
                : null,
            'has_account' => (bool) $this->user_id,
        ];
    }
}
