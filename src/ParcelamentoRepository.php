<?php

declare(strict_types=1);

namespace App;

use DateTimeImmutable;
use PDO;

final class ParcelamentoRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    public function criarCliente(string $codigo, string $nome): int
    {
        $this->pdo->prepare('INSERT INTO clientes (codigo, nome) VALUES (?, ?)')->execute([$codigo, $nome]);

        return (int) $this->pdo->lastInsertId();
    }

    /** Cria o parcelamento e gera uma parcela por mês. */
    public function criarParcelamento(array $dados): int
    {
        $this->pdo->beginTransaction();

        $this->pdo->prepare(
            'INSERT INTO parcelamentos (cliente_id, tipo, total_parcelas, valor_parcela_centavos,
                                        dia_vencimento, primeira_competencia, limite_atrasos, responsavel)
             VALUES (:cliente_id, :tipo, :total_parcelas, :valor_parcela_centavos,
                     :dia_vencimento, :primeira_competencia, :limite_atrasos, :responsavel)'
        )->execute($dados);

        $id = (int) $this->pdo->lastInsertId();
        $inserir = $this->pdo->prepare('INSERT INTO parcelas (parcelamento_id, numero, vencimento) VALUES (?, ?, ?)');
        $mes = new DateTimeImmutable($dados['primeira_competencia'] . '-01');

        for ($numero = 1; $numero <= $dados['total_parcelas']; $numero++) {
            $inserir->execute([$id, $numero, $mes->format('Y-m-') . sprintf('%02d', $dados['dia_vencimento'])]);
            $mes = $mes->modify('+1 month');
        }

        $this->pdo->commit();

        return $id;
    }

    public function marcarGuiaEnviada(int $parcelaId, DateTimeImmutable $data): void
    {
        $this->pdo->prepare('UPDATE parcelas SET guia_enviada_em = ? WHERE id = ? AND guia_enviada_em IS NULL')
            ->execute([$data->format('Y-m-d'), $parcelaId]);
    }

    public function marcarPaga(int $parcelaId, DateTimeImmutable $data): void
    {
        $this->pdo->prepare('UPDATE parcelas SET pago_em = ? WHERE id = ? AND pago_em IS NULL')
            ->execute([$data->format('Y-m-d'), $parcelaId]);
    }

    /** Para testes: volta a parcela uma etapa (paga -> aguardando -> guia não enviada). */
    public function desfazerEtapa(int $parcelaId): void
    {
        $this->pdo->prepare(
            'UPDATE parcelas
                SET pago_em = NULL,
                    guia_enviada_em = CASE WHEN pago_em IS NULL THEN NULL ELSE guia_enviada_em END
              WHERE id = ?'
        )->execute([$parcelaId]);
    }

    public function clientes(): array
    {
        return $this->pdo->query('SELECT * FROM clientes ORDER BY codigo')->fetchAll();
    }

    public function responsaveis(): array
    {
        return $this->pdo->query('SELECT DISTINCT responsavel FROM parcelamentos ORDER BY responsavel')
            ->fetchAll(PDO::FETCH_COLUMN);
    }

    public function parcelamentos(?int $clienteId = null, ?string $responsavel = null): array
    {
        $sql = 'SELECT p.*, c.codigo, c.nome AS cliente
                  FROM parcelamentos p JOIN clientes c ON c.id = p.cliente_id
                 WHERE (:cliente IS NULL OR p.cliente_id = :cliente)
                   AND (:responsavel IS NULL OR p.responsavel = :responsavel)
                 ORDER BY c.codigo, p.tipo';
        $consulta = $this->pdo->prepare($sql);
        $consulta->execute(['cliente' => $clienteId, 'responsavel' => $responsavel]);

        return $consulta->fetchAll();
    }

    public function parcelas(int $parcelamentoId): array
    {
        $consulta = $this->pdo->prepare('SELECT * FROM parcelas WHERE parcelamento_id = ? ORDER BY numero');
        $consulta->execute([$parcelamentoId]);

        return $consulta->fetchAll();
    }
}
