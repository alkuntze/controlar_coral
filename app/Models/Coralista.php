<?php

namespace App\Models;

use App\Enums\SituacaoCoralista;
use App\Models\Concerns\Auditavel;
use App\Models\Concerns\PertenceAoCoral;
use App\Support\Miniatura;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;

class Coralista extends Model
{
    use Auditavel, HasFactory, PertenceAoCoral;

    protected $table = 'coralistas';

    protected $fillable = [
        'nome',
        'email',
        'telefone',
        'data_nascimento',
        'data_entrada',
        'observacoes',
        'solista',
        'consentimento_em',
        'consentimento_versao',
    ];

    protected function casts(): array
    {
        return [
            'data_nascimento' => 'date',
            'data_entrada' => 'date',
            'situacao' => SituacaoCoralista::class,
            'solista' => 'boolean',
            'consentimento_em' => 'datetime',
            'anonimizado_em' => 'datetime',
        ];
    }

    public function naipe(): BelongsTo
    {
        return $this->belongsTo(Naipe::class);
    }

    public function subnaipe(): BelongsTo
    {
        return $this->belongsTo(Subnaipe::class);
    }

    public function historicoNaipes(): HasMany
    {
        return $this->hasMany(CoralistaNaipe::class)->orderByDesc('inicio')->orderByDesc('id');
    }

    public function historicoSituacoes(): HasMany
    {
        return $this->hasMany(CoralistaSituacao::class)->orderByDesc('inicio')->orderByDesc('id');
    }

    public function presencas(): HasMany
    {
        return $this->hasMany(Presenca::class);
    }

    public function ausenciasAvisadas(): HasMany
    {
        return $this->hasMany(AusenciaAvisada::class);
    }

    /** Naipe que este coralista lidera, se for líder. */
    public function naipeLiderado(): HasOne
    {
        return $this->hasOne(Naipe::class, 'lider_coralista_id');
    }

    /** Pode liderar o próprio naipe: ativo ou afastado, com dados pessoais. */
    public function podeLiderar(): bool
    {
        return ! $this->anonimizado() && $this->situacao !== SituacaoCoralista::Desligado;
    }

    /** Testes de voz, do mais novo para o mais antigo (em geral, um só). */
    public function testesVoz(): HasMany
    {
        return $this->hasMany(TesteVoz::class)->orderByDesc('id');
    }

    public function ultimoTesteVoz(): HasOne
    {
        return $this->hasOne(TesteVoz::class)->latestOfMany();
    }

    /** Inscrição que deu origem ao cadastro, se entrou pela página pública. */
    public function inscricao(): HasOne
    {
        return $this->hasOne(Inscricao::class)->latestOfMany();
    }

    /** Obras em que sola. */
    public function solos(): HasMany
    {
        return $this->hasMany(ObraSolista::class);
    }

    /** Acesso ao sistema ligado a este coralista (líder de naipe, por exemplo). */
    public function vinculo(): HasOne
    {
        return $this->hasOne(Vinculo::class);
    }

    public function scopeAtivos(Builder $query): Builder
    {
        return $query->where('situacao', SituacaoCoralista::Ativo);
    }

    public function scopeNaoAnonimizados(Builder $query): Builder
    {
        return $query->whereNull('anonimizado_em');
    }

    public function scopeAniversariantesDoMes(Builder $query, int $mes): Builder
    {
        $expressaoMes = DB::getDriverName() === 'pgsql'
            ? 'extract(month from data_nascimento)'
            : "cast(strftime('%m', data_nascimento) as integer)";
        $expressaoDia = DB::getDriverName() === 'pgsql'
            ? 'extract(day from data_nascimento)'
            : "cast(strftime('%d', data_nascimento) as integer)";

        return $query->whereNotNull('data_nascimento')
            ->whereRaw("{$expressaoMes} = ?", [$mes])
            ->orderByRaw($expressaoDia);
    }

    /**
     * Cadastra o coralista e abre o histórico de naipe e de situação na data de entrada.
     *
     * @param  array<string, mixed>  $dados  campos de $fillable
     */
    public static function cadastrar(
        array $dados,
        int $naipeId,
        ?int $subnaipeId,
        SituacaoCoralista $situacao = SituacaoCoralista::Ativo,
        ?User $por = null,
    ): self {
        return DB::transaction(function () use ($dados, $naipeId, $subnaipeId, $situacao, $por) {
            $coralista = new self($dados);
            $coralista->naipe_id = $naipeId;
            $coralista->subnaipe_id = $subnaipeId;
            $coralista->situacao = $situacao;
            $coralista->save();

            $coralista->historicoNaipes()->create([
                'naipe_id' => $naipeId,
                'subnaipe_id' => $subnaipeId,
                'inicio' => $coralista->data_entrada,
                'user_id' => $por?->id,
            ]);

            $coralista->historicoSituacoes()->create([
                'situacao' => $situacao,
                'inicio' => $coralista->data_entrada,
                'motivo' => 'Cadastro',
                'user_id' => $por?->id,
            ]);

            return $coralista;
        });
    }

    /** Troca naipe/subnaipe: fecha o registro atual do histórico e abre outro. Não faz nada se não mudou. */
    public function trocarNaipe(int $naipeId, ?int $subnaipeId, CarbonInterface $data, ?User $por = null): void
    {
        if ($this->naipe_id === $naipeId && $this->subnaipe_id === $subnaipeId) {
            return;
        }

        DB::transaction(function () use ($naipeId, $subnaipeId, $data, $por) {
            $this->historicoNaipes()->whereNull('fim')->update(['fim' => $data->toDateString()]);

            $this->historicoNaipes()->create([
                'naipe_id' => $naipeId,
                'subnaipe_id' => $subnaipeId,
                'inicio' => $data,
                'user_id' => $por?->id,
            ]);

            // Quem muda de naipe deixa de liderar o antigo.
            if ($this->naipe_id !== $naipeId) {
                Naipe::where('lider_coralista_id', $this->id)->update(['lider_coralista_id' => null]);
            }

            $this->naipe_id = $naipeId;
            $this->subnaipe_id = $subnaipeId;
            $this->save();
        });
    }

    /** Muda a situação e registra no histórico. Não faz nada se não mudou. */
    public function mudarSituacao(SituacaoCoralista $situacao, CarbonInterface $data, ?string $motivo = null, ?User $por = null): void
    {
        if ($this->situacao === $situacao) {
            return;
        }

        DB::transaction(function () use ($situacao, $data, $motivo, $por) {
            $this->historicoSituacoes()->create([
                'situacao' => $situacao,
                'inicio' => $data,
                'motivo' => $motivo,
                'user_id' => $por?->id,
            ]);

            $this->situacao = $situacao;
            $this->save();

            // Desligado não lidera naipe.
            if ($situacao === SituacaoCoralista::Desligado) {
                Naipe::where('lider_coralista_id', $this->id)->update(['lider_coralista_id' => null]);
            }
        });
    }

    /**
     * Exclusão de dados pela LGPD: apaga os dados pessoais e mantém o registro,
     * para não distorcer presença e escalas antigas.
     */
    public function anonimizar(?User $por = null): void
    {
        DB::transaction(function () use ($por) {
            if ($this->foto_path) {
                Miniatura::apagar($this->foto_path);
            }

            $this->mudarSituacao(SituacaoCoralista::Desligado, now(), 'Exclusão de dados (LGPD)', $por);

            $this->solos()->delete();
            $this->testesVoz()->update(['observacoes' => null]);
            // A inscrição repete os dados pessoais: sai junto, sem copiá-los para o log.
            Inscricao::where('coralista_id', $this->id)->get()->each(fn (Inscricao $i) => $i->apagar());

            $this->forceFill([
                'nome' => "Coralista removido #{$this->id}",
                'solista' => false,
                'email' => null,
                'telefone' => null,
                'data_nascimento' => null,
                'foto_path' => null,
                'observacoes' => null,
                'anonimizado_em' => now(),
            ])->save();

            $this->vinculo()->update(['coralista_id' => null]);
        });
    }

    /** Endereço da miniatura da foto (lista e chamada). Muda quando a foto muda, para o navegador não usar a antiga. */
    public function miniaturaUrl(): ?string
    {
        return $this->foto_path
            ? route('coralistas.miniatura', ['coralista' => $this->id, 'v' => substr(md5($this->foto_path), 0, 8)])
            : null;
    }

    /**
     * Pode receber mensagem individual no WhatsApp: tem telefone e consentimento (LGPD).
     * Mesma regra do e-mail dos avisos.
     */
    public function aceitaWhatsapp(): bool
    {
        return ! $this->anonimizado() && $this->telefone && $this->consentimento_em !== null;
    }

    /**
     * Filtros da lista de coralistas (tela, CSV e impressão). O líder de naipe só vê o próprio naipe.
     *
     * @param  array{busca?: string, naipe?: string, situacao?: string}  $filtros
     */
    public function scopeFiltrados(Builder $query, User $user, array $filtros): Builder
    {
        return $query
            ->naoAnonimizados()
            ->when($user->restritoAoNaipe(), fn ($q) => $q->where('naipe_id', $user->naipeRestrito()))
            ->when($filtros['naipe'] ?? null, fn ($q, $naipe) => $q->where('naipe_id', $naipe))
            ->when($filtros['situacao'] ?? null, fn ($q, $situacao) => $q->where('situacao', $situacao))
            ->when(($filtros['solista'] ?? '') === '1', fn ($q) => $q->where('solista', true))
            ->when($filtros['busca'] ?? null, fn ($q, $busca) => $q->whereLike('nome', "%{$busca}%"));
    }

    public function anonimizado(): bool
    {
        return $this->anonimizado_em !== null;
    }
}
