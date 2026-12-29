CREATE TABLE IF NOT EXISTS receitas (
    id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome      VARCHAR(200) NOT NULL,
    conteudo  LONGTEXT NOT NULL,
    versao_de INT UNSIGNED NULL,
    criado_em DATETIME NOT NULL,
    CONSTRAINT fk_receitas_versao FOREIGN KEY (versao_de) REFERENCES receitas(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS comparacoes (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    receita_id INT UNSIGNED NOT NULL,
    nome       VARCHAR(200) NOT NULL,
    resultado  VARCHAR(20) NOT NULL,
    itens      LONGTEXT NOT NULL,
    criado_em  DATETIME NOT NULL,
    CONSTRAINT fk_comparacoes_receita FOREIGN KEY (receita_id) REFERENCES receitas(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
