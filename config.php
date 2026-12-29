<?php
declare(strict_types=1);

/*
 * Banco de dados.
 * Sem configurar nada, usa SQLite em dados/receitas.sqlite.
 * Para MariaDB, crie config.local.php (veja o README) ou defina as variáveis de ambiente.
 */
$local = is_file(__DIR__ . '/config.local.php') ? require __DIR__ . '/config.local.php' : [];

return array_merge([
    'dsn'     => getenv('RECEITAS_DSN') ?: 'sqlite:' . __DIR__ . '/dados/receitas.sqlite',
    'usuario' => getenv('RECEITAS_USUARIO') ?: null,
    'senha'   => getenv('RECEITAS_SENHA') ?: null,
    'fuso'    => 'America/Sao_Paulo',
], $local);
