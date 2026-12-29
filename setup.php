<?php

function plugin_version_ticketxp()
{
    return [
        'name'         => 'Ticket XP',
        'version'      => '0.1.0',
        'author'       => 'Ticket XP contributors',
        'license'      => 'GPLv2+',
        'requirements' => ['glpi' => ['min' => '11.0']],
    ];
}

function plugin_init_ticketxp()
{
    global $PLUGIN_HOOKS;
    $PLUGIN_HOOKS['csrf_compliant']['ticketxp'] = true;
    $PLUGIN_HOOKS['add_javascript']['ticketxp'] = ['js/xp.js'];
    $PLUGIN_HOOKS['add_css']['ticketxp']        = ['css/xp.css'];
}
