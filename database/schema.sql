-- Controle de parcelamentos dos clientes do escritório.
CREATE TABLE IF NOT EXISTS clientes (
    id     INTEGER PRIMARY KEY,
    codigo TEXT NOT NULL,          -- ex.: 10002
    nome   TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS parcelamentos (
    id                    INTEGER PRIMARY KEY,
    cliente_id            INTEGER NOT NULL REFERENCES clientes (id),
    tipo                  TEXT    NOT NULL,          -- FGTS, PGFN - SIMPLES, RECEITA - INSS...
    numero                TEXT,                      -- número do parcelamento no órgão
    total_parcelas        INTEGER NOT NULL CHECK (total_parcelas > 0),
    valor_parcela_centavos INTEGER NOT NULL CHECK (valor_parcela_centavos > 0),
    dia_vencimento        INTEGER NOT NULL CHECK (dia_vencimento BETWEEN 1 AND 28),
    primeira_competencia  TEXT    NOT NULL,          -- AAAA-MM da 1ª parcela
    limite_atrasos        INTEGER NOT NULL DEFAULT 3,-- regra de perda (muda por tipo)
    responsavel           TEXT    NOT NULL           -- executor do operacional
);

-- Uma linha por parcela, criada junto com o parcelamento.
-- As duas etapas que a gestora acompanha: guia enviada e pagamento confirmado.
CREATE TABLE IF NOT EXISTS parcelas (
    id              INTEGER PRIMARY KEY,
    parcelamento_id INTEGER NOT NULL REFERENCES parcelamentos (id),
    numero          INTEGER NOT NULL,                -- 1..total_parcelas
    vencimento      TEXT    NOT NULL,                -- AAAA-MM-DD
    guia_enviada_em TEXT,                            -- preenchido pelo operacional
    pago_em         TEXT,                            -- preenchido ao conferir o comprovante
    UNIQUE (parcelamento_id, numero)
);
