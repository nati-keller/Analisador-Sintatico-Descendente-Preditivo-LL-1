<?php

// Reconhece a sentença usando a pilha e a tabela M, guardando cada passo
function parse_sentence(array $grammar, array $table, string $sentence): array
{
    $productions = $grammar['productions'];
    $tokens = preg_split('/\s+/', trim($sentence), -1, PREG_SPLIT_NO_EMPTY);
    if (end($tokens) !== '$') {
        $tokens[] = '$';
    }

    $stack = ['$', $grammar['start']];
    $position = 0;
    $steps = [];
    $accepted = false;
    $message = '';

    while (count($steps) < 1000) {
        $top = end($stack);
        $current = $tokens[$position];
        $step = [
            'stack' => implode(' ', $stack),
            'input' => implode(' ', array_slice($tokens, $position)),
        ];

        if ($top === '$' && $current === '$') {
            $step['action'] = 'Aceitar';
            $steps[] = $step;
            $accepted = true;
            $message = 'A pilha e a entrada chegaram ao fim ($) juntas.';
            break;
        }

        if (!isset($productions[$top])) {
            if ($top === $current) {
                $step['action'] = "Casar terminal $current";
                array_pop($stack);
                $position++;
                $steps[] = $step;
                continue;
            }

            $message = "Esperado '$top', mas foi encontrado '$current'.";
            $step['action'] = "Erro: $message";
            $steps[] = $step;
            break;
        }

        $cell = $table[$top][$current] ?? [];
        if (count($cell) === 0) {
            $message = "A célula M[$top, $current] está vazia: nenhuma produção de $top começa com '$current'.";
            $step['action'] = "Erro: $message";
            $steps[] = $step;
            break;
        }

        $symbols = $cell[0];
        $step['action'] = 'Expandir ' . format_production($top, $symbols);
        array_pop($stack);
        foreach (array_reverse($symbols) as $symbol) {
            if ($symbol !== '&') {
                $stack[] = $symbol;
            }
        }
        $steps[] = $step;
    }

    if (!$accepted && $message === '') {
        $message = 'Limite de passos atingido.';
    }

    return ['steps' => $steps, 'accepted' => $accepted, 'message' => $message];
}
