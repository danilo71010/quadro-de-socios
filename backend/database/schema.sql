-- Esquema do banco de dados (SQLite).
-- Executado por bin/init-db.php na subida do container; é idempotente.

CREATE TABLE IF NOT EXISTS pessoas (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    nome           TEXT NOT NULL,
    cpf            TEXT NOT NULL UNIQUE,
    rg             TEXT NOT NULL,
    nome_genitora  TEXT NOT NULL,
    criado_em      TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%SZ', 'now')),
    atualizado_em  TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%SZ', 'now'))
);

CREATE INDEX IF NOT EXISTS idx_pessoas_nome ON pessoas (nome);

-- Catálogo de planos. O valor é guardado em centavos (inteiro).
-- COLLATE NOCASE no nome: "individual" e "Individual" são o mesmo plano.
CREATE TABLE IF NOT EXISTS planos (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    nome            TEXT NOT NULL UNIQUE COLLATE NOCASE,
    valor_centavos  INTEGER NOT NULL CHECK (valor_centavos > 0),
    criado_em       TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%SZ', 'now'))
);

-- Adesão: o que faz de uma pessoa um sócio. O id é o número de matrícula;
-- AUTOINCREMENT garante que a matrícula de quem saiu não volta a ser usada.
-- pessoa_id UNIQUE: no máximo uma adesão por pessoa.
CREATE TABLE IF NOT EXISTS adesoes (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    pessoa_id       INTEGER NOT NULL UNIQUE REFERENCES pessoas (id),
    plano_id        INTEGER NOT NULL REFERENCES planos (id),
    desde           TEXT NOT NULL,
    dia_vencimento  INTEGER NOT NULL CHECK (dia_vencimento BETWEEN 1 AND 28),
    email           TEXT,
    desligada_em    TEXT
);

CREATE INDEX IF NOT EXISTS idx_adesoes_plano ON adesoes (plano_id);

-- Mensalidade: a cobrança de um mês (competência AAAA-MM) de uma adesão.
-- UNIQUE (adesao_id, competencia): lançar o mesmo mês duas vezes não duplica.
-- Valor e vencimento são copiados no lançamento e não mudam mais; paga_em e
-- forma ficam nulos até a baixa.
CREATE TABLE IF NOT EXISTS mensalidades (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    adesao_id       INTEGER NOT NULL REFERENCES adesoes (id),
    competencia     TEXT NOT NULL,
    vencimento      TEXT NOT NULL,
    valor_centavos  INTEGER NOT NULL CHECK (valor_centavos > 0),
    paga_em         TEXT,
    forma           TEXT,
    UNIQUE (adesao_id, competencia)
);

CREATE INDEX IF NOT EXISTS idx_mensalidades_competencia ON mensalidades (competencia);
