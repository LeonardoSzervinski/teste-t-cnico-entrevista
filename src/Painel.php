<?php

declare(strict_types=1);

namespace App;

use DateTimeImmutable;

/**
 * Monta os dados das duas telas a partir das parcelas e da data de hoje.
 */
final class Painel
{
    public function __construct(
        private ParcelamentoRepository $repositorio,
        private DateTimeImmutable $hoje,
    ) {
    }

    /** Grade parcelamento x mês, totais por risco e pendências por responsável. */
    public function cronograma(int $ano, ?int $clienteId, ?string $responsavel): array
    {
        $linhas = [];
        $totais = array_fill_keys(array_column(RiscoParcelamento::cases(), 'value'), 0);
        $pendencias = [];

        foreach ($this->repositorio->parcelamentos($clienteId, $responsavel) as $p) {
            $meses = [];
            $vencidas = 0;
            $pendencias[$p['responsavel']] ??= ['guias' => 0, 'pagamentos' => 0];

            foreach ($this->repositorio->parcelas((int) $p['id']) as $parcela) {
                $status = StatusParcela::de($parcela, $this->hoje);

                if ($status === StatusParcela::Vencida) {
                    $vencidas++;
                    $pendencias[$p['responsavel']]['pagamentos']++;
                }
                if ($status === StatusParcela::GuiaPendente) {
                    $pendencias[$p['responsavel']]['guias']++;
                }
                if ((int) substr($parcela['vencimento'], 0, 4) === $ano) {
                    $meses[(int) substr($parcela['vencimento'], 5, 2)] = $parcela + ['status' => $status];
                }
            }

            $risco = RiscoParcelamento::de($vencidas, (int) $p['limite_atrasos']);
            $totais[$risco->value]++;
            $linhas[] = $p + ['meses' => $meses, 'vencidas' => $vencidas, 'risco' => $risco];
        }

        return ['linhas' => $linhas, 'totais' => $totais, 'pendencias' => $pendencias];
    }

    /** Entregas de cada responsável no mês (AAAA-MM) e o que ainda falta. */
    public function entregasDoMes(string $mes): array
    {
        $equipe = [];
        $pendentes = [];

        foreach ($this->repositorio->parcelamentos() as $p) {
            $nome = $p['responsavel'];
            $equipe[$nome] ??= ['total' => 0, 'guias' => 0, 'pagas' => 0, 'risco' => 0];
            $vencidas = 0;

            foreach ($this->repositorio->parcelas((int) $p['id']) as $parcela) {
                $status = StatusParcela::de($parcela, $this->hoje);
                $vencidas += $status === StatusParcela::Vencida ? 1 : 0;

                if (!str_starts_with($parcela['vencimento'], $mes)) {
                    continue;
                }

                $equipe[$nome]['total']++;
                $equipe[$nome]['guias'] += $parcela['guia_enviada_em'] !== null ? 1 : 0;
                $equipe[$nome]['pagas'] += $parcela['pago_em'] !== null ? 1 : 0;

                if ($parcela['pago_em'] === null) {
                    $pendentes[] = [
                        'responsavel' => $nome,
                        'cliente' => $p['codigo'] . ' ' . $p['cliente'],
                        'tipo' => $p['tipo'],
                        'parcela' => $parcela['numero'] . '/' . $p['total_parcelas'],
                        'vencimento' => $parcela['vencimento'],
                        'falta' => $parcela['guia_enviada_em'] === null ? 'Enviar guia' : 'Confirmar pagamento',
                        'vencida' => $status === StatusParcela::Vencida,
                    ];
                }
            }

            $risco = RiscoParcelamento::de($vencidas, (int) $p['limite_atrasos']);
            if ($risco === RiscoParcelamento::Risco || $risco === RiscoParcelamento::Perdido) {
                $equipe[$nome]['risco']++;
            }
        }

        return ['equipe' => $equipe, 'pendentes' => $pendentes];
    }
}
