<?php
declare(strict_types=1);

/** Regras da receita: validação do formato, coerência física e montagem pelo formulário. */
final class Receita
{
    public const ORIGENS = [
        'medido' => 'Medido', 'estimado' => 'Estimado', 'calculado' => 'Calculado',
        'literatura' => 'Literatura', 'suposto' => 'Suposto',
    ];

    /** Átomos por célula de cada rede cúbica. */
    public const REDES = [
        'cúbica de face centrada'  => 4,
        'cúbica de corpo centrado' => 2,
        'cúbica simples'           => 1,
        'diamante'                 => 8,
    ];

    /** Massas atômicas padrão, em g/mol. */
    private const MASSAS = [
        'H' => 1.008, 'Li' => 6.94, 'Be' => 9.0122, 'B' => 10.81, 'C' => 12.011, 'N' => 14.007, 'O' => 15.999,
        'Na' => 22.990, 'Mg' => 24.305, 'Al' => 26.982, 'Si' => 28.085, 'P' => 30.974, 'S' => 32.06, 'K' => 39.098,
        'Ca' => 40.078, 'Sc' => 44.956, 'Ti' => 47.867, 'V' => 50.942, 'Cr' => 51.996, 'Mn' => 54.938, 'Fe' => 55.845,
        'Co' => 58.933, 'Ni' => 58.693, 'Cu' => 63.546, 'Zn' => 65.38, 'Ga' => 69.723, 'Ge' => 72.630, 'Zr' => 91.224,
        'Nb' => 92.906, 'Mo' => 95.95, 'Pd' => 106.42, 'Ag' => 107.87, 'Sn' => 118.71, 'Ta' => 180.95, 'W' => 183.84,
        'Pt' => 195.08, 'Au' => 196.97, 'Pb' => 207.2,
    ];

    private const AVOGADRO = 6.02214076e23;

    /**
     * @return array{dado:?stdClass, erros:list<array>, avisos:list<string>}
     */
    public static function analisar(string $json): array
    {
        try {
            $dado = json_decode($json, false, 64, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            return ['dado' => null, 'avisos' => [], 'erros' => [['caminho' => 'arquivo', 'mensagem' => 'não é um JSON válido (' . $e->getMessage() . ')']]];
        }
        $schema = json_decode(file_get_contents(__DIR__ . '/../esquema/formato_receita.schema.json'), false, 64, JSON_THROW_ON_ERROR);
        $erros = (new ValidadorSchema($schema))->validar($dado);
        $avisos = [];
        if ($erros === []) {
            $erros = self::errosDeCoerencia($dado);
            $avisos = $erros === [] ? self::avisos($dado) : [];
        }
        return ['dado' => $dado, 'erros' => $erros, 'avisos' => $avisos];
    }

    private static function errosDeCoerencia(stdClass $r): array
    {
        $erros = [];
        $soma = 0.0;
        $vistos = [];
        foreach ($r->composicao->elementos as $i => $e) {
            $onde = 'composicao.elementos[' . ($i + 1) . ']';
            $f = $e->fracao->valor;
            $soma += $f;
            if ($f < 0 || $f > 1) {
                $erros[] = ['caminho' => "$onde.fracao.valor", 'mensagem' => 'a fração precisa ficar entre 0 e 1'];
            }
            if (isset($vistos[$e->simbolo])) {
                $erros[] = ['caminho' => "$onde.simbolo", 'mensagem' => "o elemento {$e->simbolo} aparece duas vezes"];
            }
            $vistos[$e->simbolo] = true;
        }
        if (abs($soma - 1) > 0.005) {
            $erros[] = ['caminho' => 'composicao.elementos', 'mensagem' => 'as frações somam ' . numero($soma) . ', mas deveriam somar 1'];
        }
        if ($r->estrutura->parametro_a->valor <= 0) {
            $erros[] = ['caminho' => 'estrutura.parametro_a.valor', 'mensagem' => 'precisa ser maior que 0'];
        }
        foreach (['erro_lateral', 'erro_profundidade'] as $campo) {
            $e = $r->medicao->qualidade->{$campo} ?? null;
            if ($e !== null && $e->tipo === 'faixa' && $e->maximo_pm < $e->valor_pm) {
                $erros[] = ['caminho' => "medicao.qualidade.$campo", 'mensagem' => 'o máximo da faixa é menor que o mínimo'];
            }
        }
        $props = array_map(fn($c) => $c->propriedade, $r->criterios_de_aceitacao);
        foreach (array_unique(array_diff_assoc($props, array_unique($props))) as $p) {
            $erros[] = ['caminho' => 'criterios_de_aceitacao', 'mensagem' => 'há dois critérios para ' . rotulo((string) $p)];
        }
        foreach (self::valores($r) as $campo => $v) {
            if (is_array($v['bruta']) && ($v['bruta'][0] > $v['valor'] || $v['bruta'][1] < $v['valor'])) {
                $erros[] = ['caminho' => $campo, 'mensagem' => 'o valor está fora do próprio intervalo de incerteza'];
            }
        }
        return $erros;
    }

    /** Pontos que não impedem o cadastro, mas que quem usa a receita precisa saber. */
    private static function avisos(stdClass $r): array
    {
        $avisos = [];
        $declarada = $r->estrutura->densidade->valor ?? null;
        $calculada = self::densidade($r);
        if ($declarada !== null && $calculada !== null && abs($declarada - $calculada) / $calculada > 0.01) {
            $avisos[] = 'A densidade declarada (' . numero($declarada) . ' g/cm³) difere em mais de 1% da calculada pela estrutura ('
                . numero(round($calculada, 2)) . ' g/cm³). Pode haver porosidade, lacunas ou um valor errado.';
        }
        $naoMedidos = array_map(fn($d) => $d->tipo, array_filter($r->defeitos, fn($d) => $d->estado === 'nao_medido'));
        if ($naoMedidos) {
            $avisos[] = 'Defeitos não medidos: ' . implode(', ', $naoMedidos) . '.';
        }
        $q = $r->medicao->qualidade ?? null;
        if ($q === null) {
            $avisos[] = 'A receita não informa a qualidade da medição (formato 0.1). Crie uma nova versão para incluí-la.';
        } elseif (isset($r->mapa_atomico) && Qualidade::avaliar($q)[0]['situacao'] !== 'sim') {
            $avisos[] = 'A receita traz um mapa atômico, mas a medição não garante uma cópia átomo por átomo. Use o mapa só como referência.';
        }
        if ($r->fabricacao->estado === 'a_definir') {
            $avisos[] = 'O processo de fabricação ainda não foi definido.';
        }
        if ($r->identificacao->exemplo_simulado) {
            $avisos[] = 'Os dados são simulados e não descrevem uma peça real.';
        }
        return $avisos;
    }

    /** Densidade em g/cm³ a partir da composição e da rede; null quando não dá para calcular. */
    public static function densidade(stdClass $r): ?float
    {
        $n = self::REDES[$r->estrutura->rede] ?? null;
        if ($n === null || $r->estrutura->parametro_a->unidade !== 'nm') {
            return null;
        }
        $massa = 0.0;
        foreach ($r->composicao->elementos as $e) {
            if (!isset(self::MASSAS[$e->simbolo])) {
                return null;
            }
            $massa += $e->fracao->valor * self::MASSAS[$e->simbolo];
        }
        return $n * $massa / self::AVOGADRO / ($r->estrutura->parametro_a->valor * 1e-7) ** 3;
    }

    /**
     * Valores da receita pelo nome usado nos critérios. Serve para preencher uma comparação.
     * @return array<string, array{valor:float|int, incerteza:?float, bruta:mixed}>
     */
    public static function valores(stdClass $r): array
    {
        $achados = [];
        foreach ($r->composicao->elementos as $e) {
            $achados['fracao_' . $e->simbolo] = $e->fracao;
        }
        $achados['parametro_a_nm'] = $r->estrutura->parametro_a;
        $achados['densidade_g_cm3'] = $r->estrutura->densidade ?? null;
        $achados['alfa_primeiros_vizinhos'] = $r->ordem_quimica->alfa_primeiros_vizinhos ?? null;
        $saida = [];
        foreach (array_filter($achados) as $nome => $v) {
            $inc = $v->incerteza_95 ?? null;
            $meia = is_array($inc) ? max(abs($v->valor - $inc[0]), abs($inc[1] - $v->valor)) : $inc;
            $saida[$nome] = ['valor' => $v->valor, 'incerteza' => $meia === null ? null : (float) $meia, 'bruta' => $inc];
        }
        return $saida;
    }

    private static function qualidadeDoFormulario(array $f, callable $num): array
    {
        $q = [];
        foreach (['erro_lateral' => ['lat', 'Erro lateral'], 'erro_profundidade' => ['prof', 'Erro em profundidade']] as $campo => [$c, $nome]) {
            $tipo = is_string($f["{$c}_tipo"] ?? null) ? $f["{$c}_tipo"] : 'nao_se_aplica';
            $q[$campo] = ['tipo' => $tipo];
            if (in_array($tipo, ['medido', 'faixa', 'acima_de', 'abaixo_de'], true)) {
                $q[$campo]['valor_pm'] = $num($f["{$c}_valor"] ?? '', $nome);
            }
            if ($tipo === 'faixa') {
                $q[$campo]['maximo_pm'] = $num($f["{$c}_max"] ?? '', "$nome (máximo)");
            }
        }
        foreach (['eficiencia_deteccao' => ['deteccao', 'Átomos detectados'], 'fracao_rede_visivel' => ['visivel', 'Amostra com rede visível'],
                  'deriva_escala' => ['deriva', 'Deriva de escala'], 'erro_profundidade_relativo' => ['prof_rel', 'Erro em profundidade relativo']] as $campo => [$c, $nome]) {
            $v = $num($f[$c] ?? '', $nome, false);
            if ($v !== null) {
                $q[$campo] = round($v / 100, 10);
            }
        }
        return $q;
    }

    /**
     * Monta o JSON da receita com o que veio do formulário.
     * @return array{json:?string, erros:list<array>}
     */
    public static function doFormulario(array $f): array
    {
        $erros = [];
        $num = function (mixed $texto, string $campo, bool $obrigatorio = true) use (&$erros): ?float {
            $texto = is_string($texto) ? trim($texto) : '';
            if ($texto === '' && !$obrigatorio) {
                return null;
            }
            $v = lerNumero($texto);
            if ($v === null) {
                $erros[] = ['caminho' => $campo, 'mensagem' => $texto === '' ? 'preencha este campo' : "\"$texto\" não é um número"];
            }
            return $v;
        };
        $txt = fn(string $c) => is_string($f[$c] ?? null) ? trim($f[$c]) : '';
        $valor = function (?float $v, string $u, ?float $inc, string $origem): array {
            return ['valor' => $v, 'unidade' => $u, 'incerteza_95' => $inc, 'origem' => $origem];
        };

        $exigir = function (?float $inc, mixed $origem, string $campo) use (&$erros): void {
            if ($inc === null && in_array($origem, ['medido', 'estimado'], true)) {
                $erros[] = ['caminho' => $campo, 'mensagem' => 'informe a incerteza ou troque a origem; valor medido ou estimado precisa dela'];
            }
        };
        if ($txt('nome') === '') {
            $erros[] = ['caminho' => 'Nome', 'mensagem' => 'preencha este campo'];
        }
        $elementos = [];
        $criterios = [];
        foreach (is_array($f['el'] ?? null) ? $f['el'] : [] as $l) {
            if (!is_array($l)) {
                continue;
            }
            $s = is_string($l['simbolo'] ?? null) ? ucfirst(strtolower(trim($l['simbolo']))) : '';
            if ($s === '' && trim((string) ($l['fracao'] ?? '')) === '') {
                continue;
            }
            $fr = $num($l['fracao'] ?? '', "Fração de $s");
            $inc = $num($l['incerteza'] ?? '', "Incerteza de $s", false);
            $exigir($inc, $l['origem'] ?? '', $s === '' ? 'Elemento sem símbolo' : "Fração de $s");
            $elementos[] = ['simbolo' => $s, 'fracao' => $valor($fr === null ? null : round($fr / 100, 10), '1', $inc === null ? null : round($inc / 100, 10), (string) ($l['origem'] ?? ''))];
            $tol = $num($l['tolerancia'] ?? '', "Tolerância de $s", false);
            if ($tol !== null && $fr !== null) {
                $criterios[] = ['propriedade' => "fracao_$s", 'alvo' => round($fr / 100, 10), 'tolerancia' => round($tol / 100, 10)];
            }
        }
        $exigir(lerNumero($txt('a_inc')), $txt('a_origem'), 'Parâmetro de rede');
        $receita = [
            'formato' => 'receita-de-materia', 'versao' => '0.2',
            'identificacao' => ['nome' => $txt('nome'), 'exemplo_simulado' => isset($f['simulado']), 'criado_em' => date('Y-m-d')],
            'objeto' => [
                'geometria' => ['descricao' => $txt('geometria')],
                'representatividade' => ['hipotese' => $txt('hipotese') ?: 'O objeto inteiro é igual à amostra medida', 'origem' => 'suposto'],
            ],
            'composicao' => ['base' => 'fração atômica', 'elementos' => $elementos],
            'estrutura' => ['rede' => $txt('rede'), 'parametro_a' => $valor($num($f['a'] ?? '', 'Parâmetro de rede'), 'nm', $num($f['a_inc'] ?? '', 'Incerteza do parâmetro de rede', false), $txt('a_origem'))],
            'ordem_quimica' => ['modelo' => 'não informado'],
            'defeitos' => array_map(fn($t) => ['tipo' => $t, 'estado' => 'nao_medido'], ['lacunas', 'contornos de grão', 'impurezas']),
            'fabricacao' => ['rota' => $txt('rota') ?: 'a definir', 'estado' => $txt('rota') === '' ? 'a_definir' : 'proposto'],
            'criterios_de_aceitacao' => $criterios,
            'medicao' => ['tecnica' => $txt('tecnica') ?: 'não informada', 'hipoteses' => [], 'qualidade' => self::qualidadeDoFormulario($f, $num)],
        ];
        $alfa = $num($f['alfa'] ?? '', 'Tendência entre vizinhos', false);
        if ($alfa !== null) {
            $exigir(lerNumero($txt('alfa_inc')), $txt('alfa_origem'), 'Tendência entre vizinhos');
            $receita['ordem_quimica'] = ['modelo' => 'informado sem modelo',
                'alfa_primeiros_vizinhos' => $valor($alfa, '1', $num($f['alfa_inc'] ?? '', 'Incerteza da tendência entre vizinhos', false), $txt('alfa_origem'))];
            $tol = $num($f['alfa_tol'] ?? '', 'Tolerância da tendência entre vizinhos', false);
            if ($tol !== null) {
                $receita['criterios_de_aceitacao'][] = ['propriedade' => 'alfa_primeiros_vizinhos', 'alvo' => $alfa, 'tolerancia' => $tol];
            }
        }
        if ($erros === [] && $receita['estrutura']['parametro_a']['valor'] > 0) {
            $d = self::densidade(json_decode(json_encode($receita)));
            $tol = $num($f['dens_tol'] ?? '', 'Tolerância da densidade', false);
            if ($d !== null) {
                $receita['estrutura']['densidade'] = $valor(round($d, 3), 'g/cm3', null, 'calculado');
                if ($tol !== null) {
                    $receita['criterios_de_aceitacao'][] = ['propriedade' => 'densidade_g_cm3', 'alvo' => round($d, 3), 'tolerancia' => $tol];
                }
            } elseif ($tol !== null) {
                $erros[] = ['caminho' => 'Densidade', 'mensagem' => 'não foi possível calculá-la: um dos elementos não está na tabela de massas'];
            }
        }
        if ($erros === [] && $receita['criterios_de_aceitacao'] === []) {
            $erros[] = ['caminho' => 'Tolerâncias', 'mensagem' => 'preencha pelo menos uma; sem isso não há como testar uma cópia'];
        }
        return ['json' => $erros ? null : json_encode($receita, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR), 'erros' => $erros];
    }
}
