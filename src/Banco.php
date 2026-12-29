<?php
declare(strict_types=1);

/** Acesso ao banco. O mesmo código atende SQLite e MariaDB. */
final class Banco
{
    private PDO $pdo;

    public function __construct(array $config)
    {
        if (str_starts_with($config['dsn'], 'sqlite:')) {
            $pasta = dirname(substr($config['dsn'], 7));
            if (!is_dir($pasta)) {
                mkdir($pasta, 0770, true);
            }
        }
        $this->pdo = new PDO($config['dsn'], $config['usuario'], $config['senha'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
        $this->criarTabelas();
    }

    private function criarTabelas(): void
    {
        $sqlite = $this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite';
        if ($sqlite) {
            $this->pdo->exec('PRAGMA foreign_keys = ON');
        }
        $arquivo = __DIR__ . '/../sql/' . ($sqlite ? 'sqlite' : 'mariadb') . '.sql';
        foreach (array_filter(array_map('trim', explode(';', file_get_contents($arquivo)))) as $comando) {
            $this->pdo->exec($comando);
        }
    }

    private function consultar(string $sql, array $valores = []): PDOStatement
    {
        $st = $this->pdo->prepare($sql);
        $st->execute($valores);
        return $st;
    }

    public function listarReceitas(): array
    {
        return $this->consultar(
            'SELECT r.id, r.nome, r.conteudo, r.criado_em, r.versao_de,
                    (SELECT COUNT(*) FROM comparacoes c WHERE c.receita_id = r.id) AS comparacoes
               FROM receitas r ORDER BY r.id DESC'
        )->fetchAll();
    }

    public function receita(int $id): ?array
    {
        return $this->consultar('SELECT * FROM receitas WHERE id = ?', [$id])->fetch() ?: null;
    }

    public function salvarReceita(string $nome, string $conteudo, ?int $versaoDe): int
    {
        $this->consultar(
            'INSERT INTO receitas (nome, conteudo, versao_de, criado_em) VALUES (?, ?, ?, ?)',
            [$nome, $conteudo, $versaoDe, date('Y-m-d H:i:s')]
        );
        return (int) $this->pdo->lastInsertId();
    }

    /** Só apaga receita sem comparações, para não perder o histórico de testes. */
    public function apagarReceita(int $id): bool
    {
        return $this->consultar(
            'DELETE FROM receitas WHERE id = ? AND NOT EXISTS (SELECT 1 FROM comparacoes c WHERE c.receita_id = ?)',
            [$id, $id]
        )->rowCount() > 0;
    }

    public function comparacoes(int $receitaId): array
    {
        return $this->consultar(
            'SELECT * FROM comparacoes WHERE receita_id = ? ORDER BY id DESC', [$receitaId]
        )->fetchAll();
    }

    public function comparacao(int $id): ?array
    {
        return $this->consultar('SELECT * FROM comparacoes WHERE id = ?', [$id])->fetch() ?: null;
    }

    public function salvarComparacao(int $receitaId, string $nome, string $resultado, array $itens): int
    {
        $this->consultar(
            'INSERT INTO comparacoes (receita_id, nome, resultado, itens, criado_em) VALUES (?, ?, ?, ?, ?)',
            [$receitaId, $nome, $resultado, json_encode($itens, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), date('Y-m-d H:i:s')]
        );
        return (int) $this->pdo->lastInsertId();
    }

    public function apagarComparacao(int $id): void
    {
        $this->consultar('DELETE FROM comparacoes WHERE id = ?', [$id]);
    }
}
