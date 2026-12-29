<?php

Session::checkLoginUser();
require_once __DIR__ . '/../inc/xp.php';

if (Session::getCurrentInterface() !== 'central' || !VXP_SHOW_RANKING) {
    throw new \Glpi\Exception\Http\AccessDeniedHttpException();
}

$scores = vxp_scores();
uasort($scores, fn($a, $b) => $b['total'] <=> $a['total']);

Html::header('Ranking XP', $_SERVER['PHP_SELF'], 'helpdesk', 'ticket');

echo '<div class="container">';

$me = $scores[(int) Session::getLoginUserID()] ?? vxp_blank();
echo '<div class="card mb-3"><div class="card-body"><h3>Minhas conquistas</h3><div class="vxp-achs">';
foreach (vxp_medals($me) as $key => $m) {
    $pct = $m['next'] ? min(100, round($m['value'] / $m['next'] * 100)) : 100;
    printf(
        '<div class="vxp-ach">%s<b>%s</b><span>%s</span><div class="vxp-bar"><i style="width:%d%%"></i></div><small>%s %s</small></div>',
        vxp_medal_svg($key, $m['tier'], 72),
        $m['name'],
        VXP_TIERS[$m['tier']],
        $pct,
        $m['next'] ? $m['value'] . ' de ' . $m['next'] : $m['value'],
        $m['label']
    );
}
echo '</div></div></div>';

echo '<div class="card"><table class="table table-striped">';
echo '<thead><tr><th>#</th><th>Técnico</th><th>Level</th><th>XP total</th><th>Chamados</th><th>Medalhas</th></tr></thead><tbody>';
$pos = 0;
foreach ($scores as $uid => $s) {
    $name = getUserName($uid);
    foreach (VXP_HIDE_PREFIXES as $prefix) {
        if (str_starts_with($name, $prefix)) {
            continue 2;
        }
    }
    $medals = '';
    foreach (vxp_medals($s) as $key => $m) {
        $medals .= $m['tier'] ? vxp_medal_svg($key, $m['tier'], 30) : '';
    }
    printf(
        '<tr><td>%d</td><td>%s</td><td>%d</td><td>%d</td><td>%d</td><td class="vxp-row">%s</td></tr>',
        ++$pos,
        htmlspecialchars($name),
        vxp_progress($s['total'])['level'],
        $s['total'],
        $s['tickets'],
        $medals
    );
}
echo '</tbody></table></div></div>';

Html::footer();
