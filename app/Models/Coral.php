<?php

namespace App\Models;

use App\Models\Concerns\Auditavel;
use App\Support\Acesso\PerfisPadrao;
use App\Support\CoralAtual;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

/** Um coral: tudo o que o sistema guarda (coralistas, agenda, repertório…) pertence a um coral. */
class Coral extends Model
{
    use Auditavel;

    protected $table = 'corais';

    protected $fillable = ['nome', 'slug', 'igreja', 'cidade', 'ativo'];

    /** Naipes e ocasiões com que todo coral começa (podem ser ajustados depois). */
    public const NAIPES = [
        ['nome' => 'Soprano', 'sigla' => 'S'],
        ['nome' => 'Contralto', 'sigla' => 'C'],
        ['nome' => 'Tenor', 'sigla' => 'T'],
        ['nome' => 'Baixo', 'sigla' => 'B'],
    ];

    public const OCASIOES = ['Advento', 'Natal', 'Quaresma', 'Semana Santa', 'Páscoa', 'Pentecostes', 'Tempo Comum', 'Mariana', 'Casamento', 'Exéquias'];

    protected function casts(): array
    {
        return ['ativo' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::creating(function (Coral $coral) {
            $coral->slug = $coral->slug ?: self::gerarSlug($coral->nome);
        });
    }

    /** "Coral Adventus" → "coral-adventus" (com sufixo, se já existir). */
    public static function gerarSlug(string $nome): string
    {
        $base = Str::limit(Str::slug($nome), 50, '') ?: 'coral';
        $slug = $base;

        for ($i = 2; self::slugReservado($slug) || self::where('slug', $slug)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }

    /** Palavras que já são endereços do sistema (login, dashboard…) não servem de endereço de coral. */
    public static function slugReservado(string $slug): bool
    {
        return in_array($slug, ['build', 'storage', 'index', 'imagem'], true)
            || collect(Route::getRoutes()->getRoutes())
                ->reject(fn ($rota) => str_starts_with((string) $rota->getName(), 'inscricao.'))
                ->contains(fn ($rota) => explode('/', $rota->uri())[0] === $slug);
    }

    /** Link público de inscrição (no domínio de inscrição, quando INSCRICAO_DOMINIO está definido). */
    public function urlInscricao(): string
    {
        return route('inscricao.show', ['slug' => $this->slug]);
    }

    public function perfis(): HasMany
    {
        return $this->hasMany(PerfilAcesso::class)->orderByDesc('administrador')->orderBy('nome');
    }

    public function vinculos(): HasMany
    {
        return $this->hasMany(Vinculo::class);
    }

    /** Cria o coral com os naipes (e subnaipes 1 e 2), as ocasiões e os perfis padrão. */
    public static function criarComPadroes(array $dados): self
    {
        return DB::transaction(function () use ($dados) {
            $coral = self::create($dados);
            $coral->criarNaipesPadrao();
            $coral->criarOcasioesPadrao();
            $coral->criarPerfisPadrao();

            return $coral;
        });
    }

    public function criarNaipesPadrao(): void
    {
        foreach (self::NAIPES as $ordem => $n) {
            $naipe = new Naipe([...$n, 'ordem' => $ordem + 1]);
            $naipe->coral_id = $this->id;
            $naipe->save();

            foreach ([1, 2] as $i) {
                $naipe->subnaipes()->create(['nome' => $n['sigla'].$i, 'ordem' => $i]);
            }
        }

        CoralAtual::em($this, fn () => Naipe::aDefinir());
    }

    public function criarOcasioesPadrao(): void
    {
        foreach (self::OCASIOES as $ordem => $nome) {
            $ocasiao = new Ocasiao(['nome' => $nome, 'ordem' => $ordem + 1]);
            $ocasiao->coral_id = $this->id;
            $ocasiao->save();
        }
    }

    public function criarPerfisPadrao(): void
    {
        foreach (PerfisPadrao::definicoes() as $p) {
            $perfil = new PerfilAcesso([
                'nome' => $p['nome'],
                'descricao' => $p['descricao'],
                'permissoes' => $p['permissoes'],
                'so_proprio_naipe' => $p['so_proprio_naipe'],
            ]);
            $perfil->coral_id = $this->id;
            $perfil->administrador = $p['administrador'];
            $perfil->save();
        }
    }

    public function perfilAdministrador(): PerfilAcesso
    {
        return $this->perfis()->where('administrador', true)->firstOrFail();
    }

    public function perfilPorNome(string $nome): ?PerfilAcesso
    {
        return $this->perfis()->where('nome', $nome)->first();
    }
}
