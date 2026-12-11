<?php

declare(strict_types=1);

require __DIR__ . '/../bootstrap.php';

use App\Database;
use App\ParcelamentoRepository;

// Recria o banco com dados de exemplo para a demonstração.
@mkdir(dirname(Database::ARQUIVO), 0775, true);
@unlink(Database::ARQUIVO);

$pdo = Database::conectar();
$pdo->exec(file_get_contents(__DIR__ . '/../database/schema.sql'));
$repo = new ParcelamentoRepository($pdo);

$acron = $repo->criarCliente('10002', 'ACRON DF');
$beta = $repo->criarCliente('10015', 'BETA COMÉRCIO LTDA');

$p1 = $repo->criarParcelamento(['cliente_id' => $acron, 'tipo' => 'PGFN - SIMPLES NACIONAL', 'total_parcelas' => 60, 'valor_parcela_centavos' => 45000, 'dia_vencimento' => 20, 'primeira_competencia' => '2026-01', 'limite_atrasos' => 3, 'responsavel' => 'Ana']);
$p2 = $repo->criarParcelamento(['cliente_id' => $acron, 'tipo' => 'FGTS', 'total_parcelas' => 24, 'valor_parcela_centavos' => 120000, 'dia_vencimento' => 7, 'primeira_competencia' => '2026-03', 'limite_atrasos' => 3, 'responsavel' => 'Bruno']);
$p3 = $repo->criarParcelamento(['cliente_id' => $beta, 'tipo' => 'RECEITA FEDERAL - INSS', 'total_parcelas' => 12, 'valor_parcela_centavos' => 80000, 'dia_vencimento' => 15, 'primeira_competencia' => '2026-02', 'limite_atrasos' => 3, 'responsavel' => 'Ana']);

// Histórico: guia enviada e parcela paga até novembro, menos as parcelas listadas.
$historico = function (int $parcelamentoId, array $semPagamento = []) use ($pdo): void {
    $pdo->prepare("UPDATE parcelas SET guia_enviada_em = date(vencimento, '-7 days'), pago_em = date(vencimento, '-1 day')
                    WHERE parcelamento_id = ? AND vencimento <= '2026-11-30'")->execute([$parcelamentoId]);

    foreach ($semPagamento as $numero) {
        $pdo->prepare('UPDATE parcelas SET pago_em = NULL WHERE parcelamento_id = ? AND numero = ?')->execute([$parcelamentoId, $numero]);
    }
};
$historico($p1);
$historico($p2, [9]);
$historico($p3, [9, 10]);

echo 'Banco criado em storage/parcelamentos.sqlite' . PHP_EOL;
