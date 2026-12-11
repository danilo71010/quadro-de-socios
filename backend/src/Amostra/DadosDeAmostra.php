<?php

declare(strict_types=1);

namespace App\Amostra;

/**
 * Os dados de demonstração: uma associação pequena e inventada.
 * Nomes, documentos e e-mails são fictícios (o domínio exemplo.com é
 * reservado para exemplos e não entrega mensagem a ninguém).
 */
final class DadosDeAmostra
{
    /** Quem paga tudo o que já venceu. */
    public const EM_DIA = 'em_dia';
    /** Quem deixou de pagar as últimas parcelas vencidas. */
    public const DEVENDO = 'devendo';
    /** Quem saiu da associação (devendo a última). */
    public const DESLIGADO = 'desligado';

    /** @var array<string, int> nome do plano => valor mensal em centavos */
    public const PLANOS = [
        'Individual' => 4500,
        'Familiar' => 8000,
        'Estudante' => 2500,
        'Sênior' => 3000,
    ];

    /**
     * Cada pessoa: nome, base do CPF (os dois dígitos verificadores são
     * calculados na carga), RG e nome da genitora. Quem tem "plano" é sócio:
     * dia de vencimento, há quantos meses aderiu, como paga e quantas parcelas
     * deixou de pagar.
     *
     * @var list<array<string, mixed>>
     */
    public const PESSOAS = [
        ['nome' => 'Helena Bastos Nogueira', 'cpf' => '204817365', 'rg' => 'MG-10.482.117', 'genitora' => 'Odete Bastos Nogueira',
            'plano' => 'Familiar', 'dia' => 5, 'meses' => 14, 'paga' => self::EM_DIA, 'email' => 'helena.nogueira@exemplo.com'],
        ['nome' => 'Otávio Mendes Guimarães', 'cpf' => '318560942', 'rg' => 'SP-22.905.341', 'genitora' => 'Lúcia Mendes Guimarães',
            'plano' => 'Individual', 'dia' => 10, 'meses' => 11, 'paga' => self::EM_DIA, 'email' => 'otavio.guimaraes@exemplo.com'],
        ['nome' => 'Lívia Paes Coutinho', 'cpf' => '457102836', 'rg' => 'RJ-31.774.058', 'genitora' => 'Marta Paes Coutinho',
            'plano' => 'Estudante', 'dia' => 15, 'meses' => 3, 'paga' => self::EM_DIA, 'email' => 'livia.coutinho@exemplo.com'],
        ['nome' => 'Raimundo Teles Sardinha', 'cpf' => '560239781', 'rg' => 'BA-08.316.492', 'genitora' => 'Zulmira Teles Sardinha',
            'plano' => 'Sênior', 'dia' => 5, 'meses' => 20, 'paga' => self::EM_DIA, 'email' => null],
        ['nome' => 'Jussara Antunes Rocha', 'cpf' => '672904153', 'rg' => 'PR-45.120.867', 'genitora' => 'Ivone Antunes Rocha',
            'plano' => 'Individual', 'dia' => 20, 'meses' => 8, 'paga' => self::EM_DIA, 'email' => 'jussara.rocha@exemplo.com'],
        ['nome' => 'Caetano Brito Valadares', 'cpf' => '783415029', 'rg' => 'MG-17.659.204', 'genitora' => 'Neusa Brito Valadares',
            'plano' => 'Familiar', 'dia' => 10, 'meses' => 5, 'paga' => self::DEVENDO, 'parcelas' => 1, 'email' => 'caetano.valadares@exemplo.com'],
        ['nome' => 'Noêmia Lacerda Pimentel', 'cpf' => '895126704', 'rg' => 'PE-06.843.915', 'genitora' => 'Dirce Lacerda Pimentel',
            'plano' => 'Sênior', 'dia' => 5, 'meses' => 9, 'paga' => self::DEVENDO, 'parcelas' => 3, 'email' => 'noemia.pimentel@exemplo.com'],
        ['nome' => 'Ícaro Fontes Barreto', 'cpf' => '136087495', 'rg' => 'CE-29.401.376', 'genitora' => 'Sônia Fontes Barreto',
            'plano' => 'Estudante', 'dia' => 15, 'meses' => 2, 'paga' => self::DEVENDO, 'parcelas' => 2, 'email' => 'icaro.barreto@exemplo.com'],
        ['nome' => 'Dalva Moreira Sampaio', 'cpf' => '247398510', 'rg' => 'GO-13.572.680', 'genitora' => 'Olga Moreira Sampaio',
            'plano' => 'Individual', 'dia' => 28, 'meses' => 6, 'paga' => self::EM_DIA, 'email' => 'dalva.sampaio@exemplo.com'],
        ['nome' => 'Abel Queiroz Monteiro', 'cpf' => '359640271', 'rg' => 'SC-38.216.049', 'genitora' => 'Alzira Queiroz Monteiro',
            'plano' => 'Individual', 'dia' => 10, 'meses' => 4, 'paga' => self::DEVENDO, 'parcelas' => 1, 'email' => 'abel.monteiro@exemplo.com'],
        ['nome' => 'Marlene Couto Figueira', 'cpf' => '461752938', 'rg' => 'RS-20.987.153', 'genitora' => 'Celina Couto Figueira',
            'plano' => 'Familiar', 'dia' => 20, 'meses' => 12, 'paga' => self::EM_DIA, 'email' => 'marlene.figueira@exemplo.com'],
        ['nome' => 'Tobias Rangel Assunção', 'cpf' => '572863140', 'rg' => 'ES-04.635.728', 'genitora' => 'Hilda Rangel Assunção',
            'plano' => 'Individual', 'dia' => 5, 'meses' => 7, 'paga' => self::DESLIGADO, 'parcelas' => 1, 'email' => 'tobias.assuncao@exemplo.com'],
        ['nome' => 'Yara Seixas Albuquerque', 'cpf' => '684975306', 'rg' => 'PA-33.148.592', 'genitora' => 'Elza Seixas Albuquerque',
            'plano' => 'Estudante', 'dia' => 10, 'meses' => 1, 'paga' => self::EM_DIA, 'email' => 'yara.albuquerque@exemplo.com'],
        ['nome' => 'Benedito Lopes Carvalhal', 'cpf' => '796018452', 'rg' => 'MG-09.264.871', 'genitora' => 'Adélia Lopes Carvalhal',
            'plano' => 'Sênior', 'dia' => 15, 'meses' => 16, 'paga' => self::EM_DIA, 'email' => 'benedito.carvalhal@exemplo.com'],
        ['nome' => 'Sílvia Prates Damasceno', 'cpf' => '807129564', 'rg' => 'SP-41.853.206', 'genitora' => 'Noêmia Prates Damasceno'],
        ['nome' => 'Wagner Tavares Lins', 'cpf' => '918230675', 'rg' => 'AL-12.709.438', 'genitora' => 'Iracema Tavares Lins'],
    ];
}
