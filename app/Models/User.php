<?php

namespace App\Models;

use App\Enums\Perfil;
// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Models\Concerns\Auditavel;
use Database\Factories\UserFactory;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use Auditavel, HasFactory, Notifiable, TwoFactorAuthenticatable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'perfil',
        'ativo',
        'coralista_id',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
            'perfil' => Perfil::class,
            'ativo' => 'boolean',
            'master' => 'boolean',
        ];
    }

    /**
     * Trava de segurança do administrador master: ninguém (nem ele mesmo) pode rebaixá-lo,
     * desativá-lo, tirar a marca de master ou excluí-lo. As telas já escondem essas ações;
     * isto garante a regra em qualquer caminho do código.
     */
    protected static function booted(): void
    {
        static::updating(function (User $user) {
            if (! $user->getOriginal('master')) {
                return;
            }

            if ($user->isDirty('master') && ! $user->master) {
                throw new AuthorizationException('Não é possível remover a marca de administrador master.');
            }

            if ($user->isDirty('perfil') && $user->perfil !== Perfil::Admin) {
                throw new AuthorizationException('O administrador master não pode mudar de perfil.');
            }

            if ($user->isDirty('ativo') && ! $user->ativo) {
                throw new AuthorizationException('O administrador master não pode ser desativado.');
            }
        });

        static::deleting(function (User $user) {
            if ($user->master) {
                throw new AuthorizationException('O administrador master não pode ser excluído.');
            }
        });
    }

    public function coralista(): BelongsTo
    {
        return $this->belongsTo(Coralista::class);
    }

    /**
     * Naipe que o chefe de naipe enxerga: o que o coralista ligado a ele lidera.
     * Null para os outros perfis, ou se ele deixou de ser líder.
     */
    public function naipeLideradoId(): ?int
    {
        if (! $this->isChefeNaipe() || ! $this->coralista_id) {
            return null;
        }

        return Naipe::where('lider_coralista_id', $this->coralista_id)->value('id');
    }

    /** Chefe de naipe só tem acesso enquanto o coralista dele lidera um naipe. */
    public function lideraNaipe(): bool
    {
        return $this->naipeLideradoId() !== null;
    }

    public function isMaster(): bool
    {
        return (bool) $this->master;
    }

    public function isRegente(): bool
    {
        return $this->perfil === Perfil::Regente;
    }

    public function isSecretaria(): bool
    {
        return $this->perfil === Perfil::Secretaria;
    }

    /**
     * Regente e secretária administram o dia a dia do coral: coralistas, agenda, chamada e ausências de todos os naipes.
     * A estrutura dos naipes (subnaipes, líder) continua só com o regente.
     */
    public function gerenciaCoral(): bool
    {
        return $this->isRegente() || $this->isSecretaria();
    }

    public function isChefeNaipe(): bool
    {
        return $this->perfil === Perfil::ChefeNaipe;
    }

    public function isAdmin(): bool
    {
        return $this->perfil === Perfil::Admin;
    }

    public function descricaoAuditoria(): string
    {
        return "{$this->name} ({$this->email})";
    }
}
