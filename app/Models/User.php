<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Models\Concerns\Auditavel;
use App\Support\CoralAtual;
use Database\Factories\UserFactory;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use Auditavel, HasFactory, Notifiable, TwoFactorAuthenticatable;

    /** @var array<int, Vinculo|null> */
    private array $vinculoPorCoral = [];

    /** @var array<int, int|null> */
    private array $naipeRestritoPorCoral = [];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'ativo',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'perfil',
        'coralista_id',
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
            'ativo' => 'boolean',
            'master' => 'boolean',
        ];
    }

    /**
     * Trava de segurança do administrador master (administrador geral): ninguém (nem ele mesmo) pode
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

    /** Participações nos corais (um vínculo por coral). */
    public function vinculos(): HasMany
    {
        return $this->hasMany(Vinculo::class);
    }

    /** Vínculos que dão entrada: ativos, em coral ativo. */
    public function vinculosAtivos(): HasMany
    {
        return $this->vinculos()->ativos();
    }

    public function isMaster(): bool
    {
        return (bool) $this->master;
    }

    /** O administrador geral (master) cria corais e entra em qualquer um com acesso total. */
    public function isAdministradorGeral(): bool
    {
        return $this->isMaster();
    }

    /** Vínculo com o coral atual (cacheado por coral, durante a requisição). */
    public function vinculoAtual(): ?Vinculo
    {
        $coralId = CoralAtual::id();

        if ($coralId === null) {
            return null;
        }

        if (! array_key_exists($coralId, $this->vinculoPorCoral)) {
            $vinculo = CoralAtual::vinculo();

            $this->vinculoPorCoral[$coralId] = $vinculo && $vinculo->user_id === $this->id
                ? $vinculo
                : $this->vinculos()->with('perfil')->where('coral_id', $coralId)->first();
        }

        return $this->vinculoPorCoral[$coralId];
    }

    /** Esquece o vínculo cacheado (depois de mudar perfil ou trocar de coral). */
    public function esquecerVinculo(): void
    {
        $this->vinculoPorCoral = [];
        $this->naipeRestritoPorCoral = [];
    }

    /** Acesso total no coral atual: administrador geral ou perfil administrador. */
    public function administraCoral(): bool
    {
        if (CoralAtual::id() === null) {
            return false;
        }

        if ($this->isAdministradorGeral()) {
            return true;
        }

        $vinculo = $this->vinculoAtual();

        return $vinculo !== null && $vinculo->ativo && $vinculo->perfil->administrador;
    }

    /** Tem a permissão no coral atual (chave do catálogo App\Support\Acesso\Permissoes). */
    public function pode(string $permissao): bool
    {
        if ($this->administraCoral()) {
            return true;
        }

        $vinculo = $this->vinculoAtual();

        if ($vinculo === null || ! $vinculo->ativo) {
            return false;
        }

        // Perfil de um naipe só: sem naipe liderado, não enxerga nada.
        if ($vinculo->perfil->so_proprio_naipe && $this->naipeRestrito() === null) {
            return false;
        }

        return $vinculo->perfil->permite($permissao);
    }

    /** O perfil vale só para o naipe que o coralista ligado lidera (antigo chefe de naipe). */
    public function restritoAoNaipe(): bool
    {
        if ($this->administraCoral()) {
            return false;
        }

        return (bool) $this->vinculoAtual()?->perfil->so_proprio_naipe;
    }

    /**
     * Naipe que um perfil restrito enxerga: o que o coralista ligado ao vínculo lidera.
     * Null para quem não é restrito, ou se o coralista deixou de liderar.
     */
    public function naipeRestrito(): ?int
    {
        $coralId = CoralAtual::id();

        if ($coralId === null || ! $this->restritoAoNaipe()) {
            return null;
        }

        if (! array_key_exists($coralId, $this->naipeRestritoPorCoral)) {
            $coralistaId = $this->vinculoAtual()?->coralista_id;

            $this->naipeRestritoPorCoral[$coralId] = $coralistaId
                ? Naipe::where('lider_coralista_id', $coralistaId)->value('id')
                : null;
        }

        return $this->naipeRestritoPorCoral[$coralId];
    }

    /** Pode agir sobre algo deste naipe: quem não é restrito, ou o restrito no próprio naipe. */
    public function alcancaNaipe(?int $naipeId): bool
    {
        return ! $this->restritoAoNaipe() || ($naipeId !== null && $this->naipeRestrito() === $naipeId);
    }

    public function descricaoAuditoria(): string
    {
        return "{$this->name} ({$this->email})";
    }
}
