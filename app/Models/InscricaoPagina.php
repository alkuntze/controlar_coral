<?php

namespace App\Models;

use App\Models\Concerns\Auditavel;
use App\Models\Concerns\PertenceAoCoral;
use Illuminate\Database\Eloquent\Model;

/** Visual da página pública de inscrição: logo, foto, cor e textos (uma por coral). */
class InscricaoPagina extends Model
{
    use Auditavel, PertenceAoCoral;

    public const COR_PADRAO = '#1f4e5f';

    public const CHAMADA_PADRAO = 'Venha cantar com a gente';

    /** Imagem da página → coluna com o caminho. */
    public const IMAGENS = ['logo' => 'logo_path', 'fundo' => 'fundo_path'];

    protected $table = 'inscricao_paginas';

    protected $fillable = ['foco', 'cor', 'chamada', 'apoio', 'informacoes'];

    protected $attributes = ['cor' => self::COR_PADRAO, 'foco' => 'centro'];

    /** A página do coral atual; sem nada salvo, uma com os valores padrão (não gravada). */
    public static function doCoralAtual(): self
    {
        return self::first() ?? new self;
    }

    /** Muda quando a imagem muda, para o navegador não usar a antiga. Null sem imagem. */
    public function versao(string $imagem): ?string
    {
        $caminho = $this->getAttribute(self::IMAGENS[$imagem]);

        return $caminho ? substr(md5($caminho), 0, 8) : null;
    }

    /**
     * Dados para a página pública e a pré-visualização.
     *
     * @param  callable(string, string): string  $url  (imagem, versão) → endereço
     * @return array<string, string|null>
     */
    public function paraTela(callable $url): array
    {
        $imagem = fn (string $qual) => ($v = $this->versao($qual)) ? $url($qual, $v) : null;

        return [
            'logo' => $imagem('logo'),
            'fundo' => $imagem('fundo'),
            'foco' => $this->foco,
            'cor' => $this->cor,
            'chamada' => $this->chamada ?: self::CHAMADA_PADRAO,
            'apoio' => $this->apoio,
            'informacoes' => $this->informacoes,
        ];
    }

    public function descricaoAuditoria(): string
    {
        return 'Página de inscrição';
    }
}
