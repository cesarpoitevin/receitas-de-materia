# Receitas de matéria

Sistema para cadastrar receitas de materiais, validá-las e testar se uma cópia cumpre os critérios.
A ideia, os testes e as conclusões estão em [docs/RESUMO.md](docs/RESUMO.md).

PHP 8.1 ou mais novo, sem Composer e sem dependências externas.

## Rodar agora (SQLite)

Precisa das extensões `pdo_sqlite` e `mbstring`.

    php -S 127.0.0.1:8080 -t public public/index.php

Abra http://127.0.0.1:8080 e escolha um dos exemplos. O banco é criado em `dados/receitas.sqlite`.

No XAMPP, use `C:\xampp\php\php.exe` no lugar de `php`.

## Usar MariaDB

1. Crie um banco `utf8mb4` e um usuário com acesso a ele.
2. Crie `config.local.php` na raiz do projeto (já está no `.gitignore`):

       <?php
       return [
           'dsn'     => 'mysql:host=127.0.0.1;dbname=receitas;charset=utf8mb4',
           'usuario' => 'SEU_USUARIO',
           'senha'   => 'SUA_SENHA',
       ];

As tabelas são criadas no primeiro acesso, por `sql/mariadb.sql`.

## Publicar em um servidor

Não há login: quem abrir o endereço pode cadastrar e apagar. Coloque autenticação antes de publicar em rede.
O servidor deve apontar só para a pasta `public/`; as outras não podem ficar acessíveis.

## Como o resultado é decidido

| Resultado | Quando |
|---|---|
| Passou | O valor e toda a sua margem ficam dentro da tolerância |
| Reprovou | O valor e toda a sua margem ficam fora |
| Inconclusivo | A margem cruza o limite: é preciso medir melhor |
| Não medido | Falta o valor da cópia |

A cópia só passa se todos os critérios passarem. Um critério reprovado reprova a cópia.

## Qualidade da medição (formato 0.2)

O bloco `medicao.qualidade` diz o quanto a medição merece confiança. A tela da receita traduz isso em usos:

| Uso | Sustenta quando |
|---|---|
| Copiar átomo por átomo | Erro lateral até 75 pm e detecção de 99% ou mais |
| Separar as camadas | Até 1% dos átomos cairia na camada errada |
| Usar a rede como régua | Planos visíveis em 90% da amostra ou mais |
| Medir distâncias | Escala varia até 1% |

O limite de 75 pm e a detecção quase total vêm de simulações com a rede do alumínio; para outro material podem mudar.
Os outros limites são convenções. Todos ficam no começo de `src/Qualidade.php`.
Se a técnica não localiza átomos, use `nao_se_aplica`.
Receitas no formato 0.1 continuam valendo e aparecem com um aviso.

## Onde está cada coisa

| Caminho | O que faz |
|---|---|
| `esquema/formato_receita.schema.json` | Regras do formato |
| `src/ValidadorSchema.php` | Aplica essas regras |
| `src/Receita.php` | Coerência (soma das frações, densidade) e formulário |
| `src/Comparacao.php` | Critérios de aprovação |
| `src/Qualidade.php` | O que a medição sustenta |
| `src/Banco.php`, `sql/` | Banco de dados |
| `public/index.php` | Rotas |
| `testes/testar.php` | Testes: `php testes/testar.php` |

Se usar no esquema uma palavra-chave que o validador não conhece, ele para com erro em vez de ignorá-la.

## Licença

Código e textos deste projeto: licença MIT, em [LICENSE](LICENSE).
Os dados de alumínio usados na análise não estão aqui. São de Mehrpad Monajem, no [Zenodo](https://doi.org/10.5281/zenodo.10131887), com licença CC BY 4.0.
