<?php

// CLI: php test.php
if (PHP_SAPI !== 'cli') {
    exit;
}
require __DIR__ . '/inc/xp.php';

function check($got, $want)
{
    if ($got !== $want) {
        fwrite(STDERR, 'FALHOU: ' . json_encode($got) . ' != ' . json_encode($want) . "\n");
        exit(1);
    }
}

check(vxp_ticket_xp('2026-12-14 08:00:00', '2026-12-14 08:08:00', null), 25);
check(vxp_ticket_xp('2026-12-14 08:00:00', '2026-12-14 09:00:00', null), 15);
check(vxp_ticket_xp('2026-12-14 08:00:00', '2026-12-15 08:00:00', '2026-12-14 12:00:00'), 10);
check(vxp_progress(49), ['level' => 1, 'xp' => 49, 'goal' => 50]);
check(vxp_progress(50), ['level' => 2, 'xp' => 0, 'goal' => 150]);
check(vxp_progress(200), ['level' => 3, 'xp' => 0, 'goal' => 250]);
$t = strtotime('2026-12-14 10:00:00');
$seq = fn(int $n, int $gap) => array_map(fn($i) => $t + $i * $gap, range(0, $n - 1));
check(vxp_combo([]), 0);
check(vxp_combo([$t]), 1);                    // first blood
check(vxp_combo([$t, $t + 3600]), 0);         // 2º do dia, sem combo
check(vxp_combo($seq(2, 60)), 2);             // double
check(vxp_combo($seq(3, 100)), 3);            // triple (5 min)
check(vxp_combo($seq(5, 70)), 5);             // rampage
check(vxp_combo($seq(3, 30)), 6);             // killing spree (2 min)
check(vxp_combo($seq(6, 10)), 9);             // unstoppable
check(vxp_combo($seq(12, 5)), 13);            // holy shit
$medals = vxp_medals(['total' => 320, 'tickets' => 31, 'fast' => 5, 'sla' => 0, 'docs' => 25, 'sharp' => 5]);
check(array_column($medals, 'tier'), [1, 1, 0, 2, 1, 1]);
check($medals['tickets']['next'], 50);
check(vxp_medals(['total' => 0, 'tickets' => 500, 'fast' => 0, 'sla' => 0, 'docs' => 0, 'sharp' => 0])['tickets']['next'], null);
check(str_contains(vxp_medal_svg('fast', 4), '</svg>'), true);
// divisão: 70/30, por igual se quem solucionou não está atribuído
check(vxp_split(25, [7], null), [7 => 25]);
check(vxp_split(20, [7, 8], 8), [7 => 6, 8 => 14]);
check(vxp_split(25, [7, 8, 9], 7), [7 => 17, 8 => 4, 9 => 4]);
check(vxp_split(20, [7, 8], 99), [7 => 10, 8 => 10]);

$row = fn($id, $uid) => ['id' => $id, 'users_id' => $uid, 'date' => '2026-12-16 08:00:00', 'solvedate' => '2026-12-16 09:00:00', 'time_to_resolve' => null];
$sol = fn($id, $uid, $refused = false) => ['items_id' => $id, 'users_id' => $uid, 'refused' => $refused];
// 1: de primeira, com ajudante | 2: recusado e refeito | 3: resolvido duas vezes
$got = vxp_tally(
    [$row(1, 7), $row(1, 8), $row(2, 7), $row(3, 7)],
    [$sol(1, 7), $sol(2, 7, true), $sol(2, 7), $sol(3, 7), $sol(3, 7)]
);
check($got[7]['total'], 10 + 8 + 8);
check($got[8]['total'], 5);
check([$got[7]['sharp'], $got[8]['sharp']], [1, 0]);
check($got[7]['tickets'], 3);
echo "OK\n";
