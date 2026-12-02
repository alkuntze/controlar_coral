<?php

namespace App\Jobs;

use App\Mail\AvisoMail;
use App\Models\Aviso;
use App\Models\Coralista;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Manda o aviso para cada destinatário. Roda depois da resposta (dispatchAfterResponse),
 * para a tela não esperar o envio e sem depender de um worker de fila.
 */
class EnviarAvisoPorEmail
{
    use Dispatchable;

    public function __construct(public Aviso $aviso) {}

    public function handle(): void
    {
        $this->aviso->load('naipes');

        $this->aviso->destinatariosEmail()->each(function (Coralista $coralista) {
            try {
                Mail::to($coralista->email, $coralista->nome)->send(new AvisoMail($this->aviso, $coralista->nome));
            } catch (Throwable $e) {
                // Um endereço com problema não impede os outros.
                Log::warning("Aviso {$this->aviso->id}: falha ao enviar para o coralista {$coralista->id}", ['erro' => $e->getMessage()]);
            }
        });
    }
}
