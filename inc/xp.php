<?php

require_once __DIR__ . '/config.php';

// Conquistas: [nome, o que conta, metas de bronze/prata/ouro/diamante, cor da fita, desenho]
const VXP_ACHIEVEMENTS = [
    'tickets' => ['Resolvedor', 'chamados solucionados', [10, 50, 200, 500], '#2f6fed',
        '<path d="M22 51l7 7 14-15" fill="none" stroke="currentColor" stroke-width="5.5" stroke-linecap="round" stroke-linejoin="round"/>'],
    'fast'    => ['Velocista', 'solucionados em até 10 min', [5, 25, 100, 300], '#f26b1d',
        '<path d="M36 35L22 53h8l-3 13 15-19h-8z" fill="currentColor"/>'],
    'sla'     => ['Guardião do SLA', 'solucionados no prazo', [10, 50, 200, 500], '#1fa971',
        '<path d="M32 36l13 5v9c0 8-6 13-13 16-7-3-13-8-13-16v-9z" fill="currentColor"/><path d="M26 50l4 4 8-8" fill="none" stroke="#fff" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"/>'],
    'docs'    => ['O Escriba', 'soluções documentadas', [5, 25, 100, 300], '#d6336c',
        '<path d="M42 37c-11 1-17 9-18 20l-2 7 4-5c11-1 16-8 16-22z" fill="currentColor"/><path d="M26 59l11-15" fill="none" stroke="#fff" stroke-width="1.8" stroke-linecap="round"/><path d="M31 63h12" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round"/>'],
    'sharp'   => ['Tiro Certeiro', 'resolvidos de primeira', [5, 25, 100, 300], '#0f9d9a',
        '<g fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round"><circle cx="32" cy="50" r="10"/><path d="M32 35v8M32 57v8M17 50h8M39 50h8"/></g><circle cx="32" cy="50" r="3.5" fill="currentColor"/>'],
    'level'   => ['Veterano', 'level alcançado', [3, 6, 10, 15], '#8b4fe0',
        '<path d="M32 36l4.2 9.2 10 1.1-7.5 6.7 2.1 9.9L32 57.8l-8.8 5.1 2.1-9.9-7.5-6.7 10-1.1z" fill="currentColor"/>'],
];
const VXP_TIERS = ['Bloqueada', 'Bronze', 'Prata', 'Ouro', 'Diamante'];

function vxp_ticket_xp(string $open, string $solved, ?string $due): int
{
    $o = strtotime($open);
    $s = strtotime($solved);
    $limit = $due ? strtotime($due) : $o + VXP_DEFAULT_SLA_H * 3600;

    return VXP_BASE
        + ($s <= $limit ? VXP_SLA : 0)
        + ($s - $o <= VXP_FAST_MIN * 60 ? VXP_FAST : 0);
}

function vxp_blank(): array
{
    return ['total' => 0, 'tickets' => 0, 'fast' => 0, 'sla' => 0, 'docs' => 0, 'sharp' => 0, 'solved' => []];
}

/**
 * Divide o XP de um chamado entre os técnicos atribuídos.
 * Sem saber quem solucionou (ou se não estava atribuído), divide por igual.
 *
 * @param int[] $assigned
 * @return array<int, int> users_id => XP
 */
function vxp_split(int $xp, array $assigned, ?int $solver): array
{
    $n = count($assigned);
    if ($n === 1 || !in_array($solver, $assigned, true)) {
        return array_fill_keys($assigned, (int) round($xp / $n));
    }
    $share = (int) round($xp * (100 - VXP_SOLVER_PCT) / 100 / ($n - 1));
    $out = array_fill_keys($assigned, $share);
    $out[$solver] = $xp - $share * ($n - 1);

    return $out;
}

/**
 * @param iterable $rows      um por (chamado, técnico atribuído)
 * @param iterable $solutions [items_id, users_id, refused] em ordem de criação
 */
function vxp_tally(iterable $rows, iterable $solutions): array
{
    $count = $refused = $solver = [];
    foreach ($solutions as $s) {
        $id = $s['items_id'];
        $count[$id] = ($count[$id] ?? 0) + 1;
        if ($s['refused']) {
            $refused[$id] = true;
        } else {
            $solver[$id] = (int) $s['users_id'];
        }
    }

    $tickets = [];
    foreach ($rows as $r) {
        if ((int) $r['users_id'] > 0) {
            $tickets[$r['id']] ??= $r + ['assigned' => []];
            $tickets[$r['id']]['assigned'][] = (int) $r['users_id'];
        }
    }

    $scores = [];
    foreach ($tickets as $id => $t) {
        // reaberto = solução recusada ou mais de uma solução no mesmo chamado
        $reopened = isset($refused[$id]) || ($count[$id] ?? 0) > 1;
        $xp = vxp_ticket_xp($t['date'], $t['solvedate'], $t['time_to_resolve']);
        if ($reopened) {
            $xp = (int) round($xp * VXP_REOPEN_PCT / 100);
        }
        $o     = strtotime($t['date']);
        $s     = strtotime($t['solvedate']);
        $limit = $t['time_to_resolve'] ? strtotime($t['time_to_resolve']) : $o + VXP_DEFAULT_SLA_H * 3600;
        $who   = $solver[$id] ?? null;

        foreach (vxp_split($xp, $t['assigned'], $who) as $uid => $part) {
            $scores[$uid] ??= vxp_blank();
            $scores[$uid]['total'] += $part;
            $scores[$uid]['tickets']++;
            $scores[$uid]['fast'] += (int) ($s - $o <= VXP_FAST_MIN * 60);
            $scores[$uid]['sla']  += (int) ($s <= $limit);
            $scores[$uid]['sharp'] += (int) (!$reopened && $uid === $who);
            $scores[$uid]['solved'][] = $s;
        }
    }

    return $scores;
}

function vxp_progress(int $total): array
{
    $level = 1;
    $need  = VXP_LEVEL1;
    while ($total >= $need) {
        $total -= $need;
        $level++;
        $need += VXP_STEP;
    }

    return ['level' => $level, 'xp' => $total, 'goal' => $need];
}

/**
 * Frase do anunciador para o chamado mais recente (0 = nenhuma).
 * 1 First blood (1º do dia); 2-5 Double..Rampage (janela de 5 min);
 * 6-13 Killing spree..Holy shit (3 a 10+ em 2 min).
 *
 * @param int[] $times timestamps de solução
 */
function vxp_combo(array $times): int
{
    if (!$times) {
        return 0;
    }
    $last = max($times);
    $within = fn(int $sec) => count(array_filter($times, fn($t) => $last - $t < $sec));

    $fast = $within(120);
    if ($fast >= 3) {
        return min($fast, 10) + 3;
    }
    $multi = $within(300);
    if ($multi >= 2) {
        return min($multi, 5);
    }
    $today = array_filter($times, fn($t) => date('Y-m-d', $t) === date('Y-m-d', $last));

    return count($today) === 1 ? 1 : 0;
}

/** @return array<string, array{name:string, label:string, value:int, tier:int, next:?int}> */
function vxp_medals(array $score): array
{
    $score['level'] = vxp_progress($score['total'])['level'];
    $out = [];
    foreach (VXP_ACHIEVEMENTS as $key => [$name, $label, $goals]) {
        $value = $score[$key];
        $tier  = count(array_filter($goals, fn($g) => $value >= $g));
        $out[$key] = ['name' => $name, 'label' => $label, 'value' => $value, 'tier' => $tier, 'next' => $goals[$tier] ?? null];
    }

    return $out;
}

/** Medalha em SVG: fita na cor da conquista, disco no metal do nível. */
function vxp_medal_svg(string $key, int $tier, int $size = 64): string
{
    static $n = 0;
    [$name, , , $ribbon, $icon] = VXP_ACHIEVEMENTS[$key];
    [$light, $mid, $dark] = [
        ['#eceef1', '#aab2bd', '#6b7280'],
        ['#ffd2a6', '#c07438', '#5c2e12'],
        ['#ffffff', '#a9b6c6', '#3d4857'],
        ['#fff4ad', '#e0a100', '#6b4a00'],
        ['#eefdff', '#3cc4ee', '#0b4a66'],
    ][$tier];
    // o nível faz parte do id: ids repetidos só acontecem entre gradientes iguais
    $id = 'vm' . $tier . '-' . (++$n);

    $rim = [];
    for ($i = 0; $i < 48; $i++) {
        $r = $i % 2 ? 23.6 : 26;
        $rim[] = round(32 + $r * cos($i * M_PI / 24), 2) . ',' . round(50 + $r * sin($i * M_PI / 24), 2);
    }
    $spark = fn($x, $y, $s) => "<path d=\"M$x " . ($y - $s) . "q0 $s $s {$s}q-$s 0 -$s {$s}q0 -$s -$s -{$s}q$s 0 $s -{$s}z\" fill=\"#fff\" stroke=\"$mid\" stroke-width=\".6\"/>";
    $ribbon = $tier ? $ribbon : '#b8bec7';

    return '<svg class="vxp-medal t' . $tier . '" viewBox="0 0 64 78" width="' . $size . '" height="' . round($size * 78 / 64) . '" role="img" aria-label="' . $name . ': ' . VXP_TIERS[$tier] . '">'
        . '<title>' . $name . ': ' . VXP_TIERS[$tier] . '</title>'
        . "<defs><linearGradient id=\"$id\" x1=\"0\" y1=\"0\" x2=\"1\" y2=\"1\"><stop offset=\"0\" stop-color=\"$light\"/><stop offset=\"1\" stop-color=\"$mid\"/></linearGradient>"
        . "<linearGradient id=\"{$id}i\" x1=\"1\" y1=\"1\" x2=\"0\" y2=\"0\"><stop offset=\"0\" stop-color=\"$light\"/><stop offset=\"1\" stop-color=\"$mid\"/></linearGradient></defs>"
        . "<path d=\"M10 1h16l12 30-15 7z\" fill=\"$ribbon\"/><path d=\"M54 1H38L26 31l15 7z\" fill=\"$ribbon\"/><path d=\"M54 1H38L26 31l15 7z\" fill=\"#000\" opacity=\".18\"/>"
        . '<path d="M16 1h4l13 32-4 1zM48 1h-4L31 33l4 1z" fill="#fff" opacity=".55"/>'
        . '<polygon points="' . implode(' ', $rim) . "\" fill=\"url(#$id)\" stroke=\"$dark\" stroke-width=\"1\"/>"
        . "<circle cx=\"32\" cy=\"50\" r=\"19.5\" fill=\"url(#{$id}i)\" stroke=\"$dark\" stroke-opacity=\".45\" stroke-width=\"1.4\"/>"
        . "<g style=\"color:$dark\">$icon</g>"
        . '<path d="M17 46a16 16 0 0 1 20-11" fill="none" stroke="#fff" stroke-width="2.2" stroke-linecap="round" opacity=".8"/>'
        . ($tier >= 3 ? $spark(53, 33, 6) : '')
        . ($tier === 4 ? $spark(10, 60, 5) . $spark(52, 68, 4) : '')
        . '</svg>';
}

/** @return array<int, array{total:int, tickets:int, fast:int, sla:int, docs:int, sharp:int, solved:int[]}> indexado por users_id do técnico */
function vxp_scores(?int $users_id = null): array
{
    global $DB;

    $where = [
        'glpi_tickets.is_deleted' => 0,
        'glpi_tickets.status'     => [Ticket::SOLVED, Ticket::CLOSED],
        'glpi_tickets.solvedate'  => ['>=', VXP_SINCE],
        'glpi_tickets_users.type' => CommonITILActor::ASSIGN,
    ];
    if ($users_id !== null) {
        // os chamados dele, mas com todos os atribuídos, para a divisão
        $mine = [];
        $his  = ['users_id' => $users_id, 'type' => CommonITILActor::ASSIGN];
        foreach ($DB->request(['SELECT' => ['tickets_id'], 'FROM' => 'glpi_tickets_users', 'WHERE' => $his]) as $r) {
            $mine[] = (int) $r['tickets_id'];
        }
        $where['glpi_tickets.id'] = $mine ?: [0];
    }

    $rows = iterator_to_array($DB->request([
        'SELECT'     => [
            'glpi_tickets.id',
            'glpi_tickets.date',
            'glpi_tickets.solvedate',
            'glpi_tickets.time_to_resolve',
            'glpi_tickets_users.users_id',
        ],
        'FROM'       => 'glpi_tickets',
        'INNER JOIN' => [
            'glpi_tickets_users' => ['ON' => ['glpi_tickets_users' => 'tickets_id', 'glpi_tickets' => 'id']],
        ],
        'WHERE'      => $where,
    ]), false);

    $solutions = [];
    if ($rows) {
        $query = [
            'SELECT' => ['items_id', 'users_id', 'status'],
            'FROM'   => 'glpi_itilsolutions',
            'WHERE'  => ['itemtype' => 'Ticket', 'items_id' => array_column($rows, 'id')],
            'ORDER'  => 'id',
        ];
        foreach ($DB->request($query) as $r) {
            $r['refused'] = (int) $r['status'] === CommonITILValidation::REFUSED;
            $solutions[] = $r;
        }
    }
    $scores = vxp_tally($rows, $solutions);
    if ($users_id !== null) {
        $scores = array_intersect_key($scores, [$users_id => true]);
    }

    // documentação: cada artigo criado vale XP para o autor
    $where = ['date_creation' => ['>=', VXP_SINCE]];
    if ($users_id !== null) {
        $where['users_id'] = $users_id;
    }
    foreach ($DB->request(['SELECT' => ['users_id'], 'FROM' => 'glpi_knowbaseitems', 'WHERE' => $where]) as $r) {
        $uid = (int) $r['users_id'];
        if ($uid <= 0) {
            continue;
        }
        $scores[$uid] ??= vxp_blank();
        $scores[$uid]['docs']++;
        $scores[$uid]['total'] += VXP_DOC;
    }

    return $scores;
}
