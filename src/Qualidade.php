<?php
declare(strict_types=1);

/**
 * Diz o que uma medição sustenta, a partir do bloco medicao.qualidade da receita.
 *
 * O limite de 75 pm e a detecção de 99% vêm das simulações deste projeto, feitas com a rede do
 * alumínio e rede conhecida. Os demais limites são convenções do sistema. Mude-os aqui se precisar.
 */
final class Qualidade
{
    public const LATERAL_MAXIMO_PM = 75.0;
    public const DETECCAO_MINIMA = 0.99;
    public const CAMADA_ERRADA_MAXIMA = 0.01;
    public const REDE_VISIVEL_MINIMA = 0.9;
    public const DERIVA_BOA = 0.01;
    public const DERIVA_LIMITE = 0.05;

    public const TIPOS = [
        'nao_se_aplica' => 'Não se aplica', 'nao_medido' => 'Não medido', 'medido' => 'Valor medido',
        'faixa' => 'Faixa', 'acima_de' => 'Acima de', 'abaixo_de' => 'Abaixo de',
    ];
    public const SITUACOES = [
        'sim' => 'Sustenta', 'parcial' => 'Em parte', 'nao' => 'Não sustenta', 'indefinido' => 'Não dá para saber',
    ];

    /** @return array{0:?float, 1:?float} menor e maior valor possíveis, em pm; null quando desconhecido */
    public static function limites(stdClass $e): array
    {
        return match ($e->tipo) {
            'medido'    => [(float) $e->valor_pm, (float) $e->valor_pm],
            'faixa'     => [(float) $e->valor_pm, (float) $e->maximo_pm],
            'acima_de'  => [(float) $e->valor_pm, null],
            'abaixo_de' => [0.0, (float) $e->valor_pm],
            default     => [null, null],
        };
    }

    /** Fração de átomos que cairia na camada vizinha, para um erro relativo ao espaçamento. */
    public static function camadaErrada(float $relativo): float
    {
        if ($relativo <= 0) {
            return 0.0;
        }
        // erfc(x) pela aproximação 7.1.26 de Abramowitz e Stegun (erro menor que 1,5e-7)
        $x = 0.5 / ($relativo * M_SQRT2);
        $t = 1 / (1 + 0.3275911 * $x);
        return $t * (0.254829592 + $t * (-0.284496736 + $t * (1.421413741 + $t * (-1.453152027 + $t * 1.061405429)))) * exp(-$x * $x);
    }

    /** @return list<array{uso:string, situacao:string, motivo:string}> */
    public static function avaliar(stdClass $q): array
    {
        if ($q->erro_lateral->tipo === 'nao_se_aplica' && $q->erro_profundidade->tipo === 'nao_se_aplica') {
            return [['uso' => 'Posição dos átomos', 'situacao' => 'nao', 'motivo' => 'A técnica usada não localiza átomos. A receita descreve só médias do material.']];
        }
        return [self::copiaExata($q), self::camadas($q), self::rede($q), self::distancias($q)];
    }

    private static function copiaExata(stdClass $q): array
    {
        [$min, $max] = self::limites($q->erro_lateral);
        $det = $q->eficiencia_deteccao ?? null;
        $r = fn(string $s, string $m): array => ['uso' => 'Copiar átomo por átomo', 'situacao' => $s, 'motivo' => $m];
        if ($min !== null && $min > self::LATERAL_MAXIMO_PM) {
            return $r('nao', 'O erro lateral passa de ' . numero(self::LATERAL_MAXIMO_PM) . ' pm.');
        }
        if ($det !== null && $det < self::DETECCAO_MINIMA) {
            return $r('nao', 'A detecção foi de ' . numero(round(100 * $det, 1)) . '%; os átomos perdidos não entram no mapa.');
        }
        if ($max !== null && $max <= self::LATERAL_MAXIMO_PM && $det !== null) {
            return $r('sim', 'O erro lateral e a detecção estão dentro do limite.');
        }
        return $r('indefinido', $max === null ? 'O erro lateral máximo não é conhecido.' : ($det === null
            ? 'A eficiência de detecção não foi informada.' : 'A faixa do erro lateral cruza o limite de ' . numero(self::LATERAL_MAXIMO_PM) . ' pm.'));
    }

    private static function camadas(stdClass $q): array
    {
        $r = fn(string $s, string $m): array => ['uso' => 'Separar as camadas de átomos', 'situacao' => $s, 'motivo' => $m];
        $rel = $q->erro_profundidade_relativo ?? null;
        if ($rel === null) {
            return $r('indefinido', 'Falta o erro em profundidade em relação ao espaçamento entre planos.');
        }
        $p = self::camadaErrada((float) $rel);
        $texto = 'Cerca de ' . numero(round(100 * $p, 1)) . '% dos átomos cairiam na camada errada.';
        return $r($p <= self::CAMADA_ERRADA_MAXIMA ? 'sim' : ($rel <= 0.5 ? 'parcial' : 'nao'), $texto);
    }

    private static function rede(stdClass $q): array
    {
        $r = fn(string $s, string $m): array => ['uso' => 'Usar a rede do cristal como régua', 'situacao' => $s, 'motivo' => $m];
        $f = $q->fracao_rede_visivel ?? null;
        if ($f === null) {
            return $r('indefinido', 'Não se informou em que parte da amostra a rede aparece.');
        }
        return $r($f >= self::REDE_VISIVEL_MINIMA ? 'sim' : ($f > 0 ? 'parcial' : 'nao'),
            'Os planos atômicos aparecem em ' . numero(round(100 * $f, 1)) . '% da amostra.');
    }

    private static function distancias(stdClass $q): array
    {
        $r = fn(string $s, string $m): array => ['uso' => 'Medir distâncias na amostra', 'situacao' => $s, 'motivo' => $m];
        $d = $q->deriva_escala ?? null;
        if ($d === null) {
            return $r('indefinido', 'A deriva de escala não foi informada.');
        }
        return $r($d <= self::DERIVA_BOA ? 'sim' : ($d <= self::DERIVA_LIMITE ? 'parcial' : 'nao'),
            'A escala varia ' . numero(round(100 * $d, 1)) . '% ao longo da amostra.');
    }

    public static function texto(stdClass $e): string
    {
        return match ($e->tipo) {
            'medido'    => numero($e->valor_pm) . ' pm',
            'faixa'     => numero($e->valor_pm) . ' a ' . numero($e->maximo_pm) . ' pm',
            'acima_de'  => 'acima de ' . numero($e->valor_pm) . ' pm',
            'abaixo_de' => 'abaixo de ' . numero($e->valor_pm) . ' pm',
            default     => mb_strtolower(self::TIPOS[$e->tipo]),
        };
    }

    public static function porcento(int|float|null $v): string
    {
        return $v === null ? 'sem informação' : numero(round(100 * $v, 1)) . '%';
    }
}
