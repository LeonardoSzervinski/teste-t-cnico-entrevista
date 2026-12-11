<?php

declare(strict_types=1);

namespace App;

use DateTimeImmutable;

enum StatusParcela: string
{
    case Paga = 'paga';
    case Aguardando = 'aguardando';
    case GuiaPendente = 'guia-pendente';
    case Vencida = 'vencida';
    case Futura = 'futura';

    /** Dias antes do vencimento em que a guia já deve estar com o cliente. */
    public const DIAS_ANTECEDENCIA = 5;

    public static function de(array $parcela, DateTimeImmutable $hoje): self
    {
        $hoje = $hoje->setTime(0, 0);
        $vencimento = new DateTimeImmutable($parcela['vencimento']);
        $prazoDaGuia = $vencimento->modify('-' . self::DIAS_ANTECEDENCIA . ' days');

        return match (true) {
            $parcela['pago_em'] !== null => self::Paga,
            $vencimento < $hoje => self::Vencida,
            $parcela['guia_enviada_em'] !== null => self::Aguardando,
            $hoje >= $prazoDaGuia => self::GuiaPendente,
            default => self::Futura,
        };
    }

    public function descricao(): string
    {
        return match ($this) {
            self::Paga => 'Paga',
            self::Aguardando => 'Guia enviada, aguardando pagamento',
            self::GuiaPendente => 'Guia ainda não enviada',
            self::Vencida => 'Vencida sem pagamento',
            self::Futura => 'Futura',
        };
    }
}
