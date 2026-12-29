<?php

Session::checkLoginUser();
header('Content-Type: application/json; charset=UTF-8');

// Só técnicos (interface padrão); no self-service o widget não aparece.
if (Session::getCurrentInterface() !== 'central') {
    echo json_encode(null);
    return;
}

require_once __DIR__ . '/../inc/xp.php';

$uid   = (int) Session::getLoginUserID();
$score = vxp_scores($uid)[$uid] ?? vxp_blank();
$score['combo'] = vxp_combo($score['solved']);
unset($score['solved']);
$score['medals'] = [];
foreach (vxp_medals($score) as $key => $m) {
    $score['medals'][$key] = ['name' => $m['name'], 'tier' => $m['tier'], 'tierName' => VXP_TIERS[$m['tier']], 'svg' => vxp_medal_svg($key, $m['tier'], 120)];
}

echo json_encode($score + vxp_progress($score['total']) + [
    'uid'     => $uid,
    'name'    => $_SESSION['glpifirstname'] ?: $_SESSION['glpiname'],
    'ranking' => VXP_SHOW_RANKING,
]);
