<?php

// Calcula o FOLLOW de cada não-terminal, guardando o estado de cada iteração
function compute_follow(array $grammar, array $first): array
{
    $productions = $grammar['productions'];
    $follow = array_fill_keys($grammar['nonTerminals'], []);
    $follow[$grammar['start']][] = '$';
    $iterations = [];

    do {
        $changed = false;

        foreach ($productions as $left => $alternatives) {
            foreach ($alternatives as $symbols) {
                foreach ($symbols as $position => $symbol) {
                    if (!isset($productions[$symbol])) {
                        continue;
                    }

                    $rest = array_slice($symbols, $position + 1);
                    $firstOfRest = first_of_sequence($rest, $first, $productions);

                    foreach ($firstOfRest as $value) {
                        if ($value !== '&' && add_to_set($follow[$symbol], $value)) {
                            $changed = true;
                        }
                    }

                    if (in_array('&', $firstOfRest, true)) {
                        foreach ($follow[$left] as $value) {
                            if (add_to_set($follow[$symbol], $value)) {
                                $changed = true;
                            }
                        }
                    }
                }
            }
        }

        $iterations[] = ['sets' => $follow, 'changed' => $changed];
    } while ($changed);

    return ['iterations' => $iterations, 'result' => $follow];
}
