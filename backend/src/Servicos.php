<?php

declare(strict_types=1);

namespace App;

use App\Domain\AdesaoValidator;
use App\Domain\PessoaValidator;
use App\Domain\PlanoValidator;
use App\Repository\AdesaoRepository;
use App\Repository\MensalidadeRepository;
use App\Repository\PdoAdesaoRepository;
use App\Repository\PdoMensalidadeRepository;
use App\Repository\PdoPessoaRepository;
use App\Repository\PdoPlanoRepository;
use App\Repository\PessoaRepository;
use App\Repository\PlanoRepository;
use App\Service\AdesaoService;
use App\Service\BalancoService;
use App\Service\CobrancaService;
use App\Service\PessoaService;
use App\Service\PlanoService;
use App\Service\QuadroService;
use App\Tempo\Calendario;
use App\Tempo\CalendarioDoSistema;
use PDO;

/**
 * Monta os serviços a partir dos repositórios e do calendário.
 *
 * É o único lugar que sabe quem depende de quem. Recebe as interfaces, não o
 * PDO: a API entra por comBanco(); os testes entregam os dublês em memória e
 * um calendário parado, e exercitam exatamente os mesmos serviços.
 */
final class Servicos
{
    public function __construct(
        private readonly PessoaRepository $pessoas,
        private readonly PlanoRepository $planos,
        private readonly AdesaoRepository $adesoes,
        private readonly MensalidadeRepository $mensalidades,
        private readonly Calendario $calendario,
    ) {
    }

    public static function comBanco(PDO $pdo): self
    {
        return new self(
            new PdoPessoaRepository($pdo),
            new PdoPlanoRepository($pdo),
            new PdoAdesaoRepository($pdo),
            new PdoMensalidadeRepository($pdo),
            new CalendarioDoSistema(),
        );
    }

    /** O cadastro de pessoas do livro. */
    public function cadastro(): PessoaService
    {
        return new PessoaService($this->pessoas, new PessoaValidator());
    }

    public function catalogo(): PlanoService
    {
        return new PlanoService($this->planos, new PlanoValidator(), $this->adesoes);
    }

    public function adesao(): AdesaoService
    {
        return new AdesaoService($this->pessoas, $this->planos, $this->adesoes, new AdesaoValidator(), $this->calendario);
    }

    public function quadro(): QuadroService
    {
        return new QuadroService($this->pessoas, $this->adesoes, $this->planos, $this->mensalidades, $this->calendario);
    }

    public function balanco(): BalancoService
    {
        return new BalancoService($this->quadro(), $this->mensalidades, $this->planos, $this->calendario);
    }

    public function calendario(): Calendario
    {
        return $this->calendario;
    }

    public function cobranca(): CobrancaService
    {
        return new CobrancaService($this->mensalidades, $this->adesoes, $this->planos, $this->pessoas, $this->calendario);
    }
}
