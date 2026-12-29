CREATE TABLE IF NOT EXISTS receitas (
    id        INTEGER PRIMARY KEY AUTOINCREMENT,
    nome      TEXT NOT NULL,
    conteudo  TEXT NOT NULL,
    versao_de INTEGER NULL REFERENCES receitas(id) ON DELETE SET NULL,
    criado_em TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS comparacoes (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    receita_id INTEGER NOT NULL REFERENCES receitas(id),
    nome       TEXT NOT NULL,
    resultado  TEXT NOT NULL,
    itens      TEXT NOT NULL,
    criado_em  TEXT NOT NULL
);
