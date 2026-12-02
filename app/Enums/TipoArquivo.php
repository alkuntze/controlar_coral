<?php

namespace App\Enums;

enum TipoArquivo: string
{
    case Partitura = 'partitura';
    case KitAudio = 'kit_audio';

    public function label(): string
    {
        return match ($this) {
            self::Partitura => 'Partitura',
            self::KitAudio => 'Kit de áudio',
        };
    }

    /** Extensões aceitas no upload (conferidas pelo conteúdo do arquivo). */
    public function extensoes(): array
    {
        return match ($this) {
            self::Partitura => ['pdf', 'jpg', 'jpeg', 'png'],
            self::KitAudio => ['mp3', 'mpga', 'm4a', 'mp4', 'aac', 'ogg', 'oga', 'opus', 'wav', 'weba', 'webm'],
        };
    }
}
