<?php
declare(strict_types=1);

/**
 * Compara uma cópia com os critérios da receita, levando em conta a incerteza da medição.
 *
 * passou:        o valor e toda a sua margem de incerteza ficam dentro da tolerância
 * reprovou:      o valor e toda a sua margem ficam fora da tolerância
 * inconclusivo:  a margem cruza o limite, então é preciso medir melhor
 * nao_medido:    não há valor para a cópia
 */
final class Comparacao
{
    public const RESULTADOS = [
        'passou' => 'Passou', 'reprovou' => 'Reprovou', 'inconclusivo' => 'Inconclusivo', 'nao_medido' => 'Não medido',
    ];

    public static function item(float $alvo, float $tolerancia, ?float $valor, ?float $incerteza): string
    {
        if ($valor === null) {
            return 'nao_medido';
        }
        $folga = 1e-9 * max(1.0, abs($alvo));   // evita reprovar por arredondamento de ponto flutuante
        $min = $alvo - $tolerancia - $folga;
        $max = $alvo + $tolerancia + $folga;
        $i = $incerteza ?? 0.0;
        if ($valor - $i >= $min && $valor + $i <= $max) {
            return 'passou';
        }
        if ($valor + $i < $min || $valor - $i > $max) {
            return 'reprovou';
        }
        return 'inconclusivo';
    }

    /**
     * @param array<string, array{valor:?float, incerteza:?float}> $medidas
     * @return array{resultado:string, itens:list<array>}
     */
    public static function comparar(stdClass $receita, array $medidas): array
    {
        $itens = [];
        foreach ($receita->criterios_de_aceitacao as $c) {
            $m = $medidas[$c->propriedade] ?? ['valor' => null, 'incerteza' => null];
            $itens[] = [
                'propriedade' => $c->propriedade, 'alvo' => $c->alvo, 'tolerancia' => $c->tolerancia,
                'valor' => $m['valor'], 'incerteza' => $m['incerteza'],
                'resultado' => self::item((float) $c->alvo, (float) $c->tolerancia, $m['valor'], $m['incerteza']),
            ];
        }
        $todos = array_column($itens, 'resultado');
        $resultado = match (true) {
            in_array('reprovou', $todos, true)          => 'reprovou',
            array_unique($todos) === ['passou']         => 'passou',
            default                                     => 'inconclusivo',
        };
        return ['resultado' => $resultado, 'itens' => $itens];
    }
}
