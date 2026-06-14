<?php

if (!function_exists('safe_query')) {
    die('Access denied');
}

global $plugin;

PluginInstallerHelper::install([

    'modulname'  => 'teamspeak',
    'name'       => 'TeamSpeak',
    'version'    => (string)($plugin['version'] ?? '0.0.0'),
    'author'     => 'T-Seven',
    'website'    => 'https://www.nexpell.de',
    'path'       => 'includes/plugins/teamspeak/',

    'admin_file' => 'admin_teamspeak',
    'index_link' => 'teamspeak',
    'sidebar'    => 'deactivated',

    'languages' => [
        'plugin_info_teamspeak' => [
            'de' => 'Zeigt einen TeamSpeak-Server mit Channels und Usern an.',
            'en' => 'Displays a TeamSpeak server with channels and users.',
            'it' => 'Mostra un server TeamSpeak con canali e utenti.'
        ]
    ],

    'permissions' => [
        'teamspeak'
    ],

    'widgets' => [
        [
            'widget_key'    => 'widget_teamspeak',
            'title'         => 'Teamspeak Sidebar Widget',
            'description'   => 'TeamSpeak sidebar widget.',
            'allowed_zones' => 'left,right'
        ],
        [
            'widget_key'    => 'widget_teamspeak_small',
            'title'         => 'Teamspeak Sidebar Small Widget',
            'description'   => 'Small TeamSpeak sidebar widget.',
            'allowed_zones' => 'left,right'
        ]
    ],

    'admin_navigation' => [
        [
            'url'   => 'admincenter.php?site=admin_teamspeak',
            'catID' => 11,
            'sort'  => 1,
            'labels' => [
                'de' => 'TeamSpeak',
                'en' => 'TeamSpeak',
                'it' => 'TeamSpeak'
            ]
        ]
    ],

    'website_navigation' => [
        [
            'url'        => 'index.php?site=teamspeak',
            'mnavID'     => 6,
            'sort'       => 1,
            'indropdown' => 1,
            'labels' => [
                'de' => 'TeamSpeak',
                'en' => 'TeamSpeak',
                'it' => 'TeamSpeak'
            ]
        ]
    ]

]);

safe_query("CREATE TABLE IF NOT EXISTS plugins_teamspeak (
  id int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  title varchar(100) NOT NULL,
  host varchar(255) NOT NULL,
  query_port smallint(5) UNSIGNED NOT NULL DEFAULT 10011,
  server_port smallint(5) UNSIGNED NOT NULL DEFAULT 9987,
  query_user varchar(100) NOT NULL,
  query_pass varchar(255) NOT NULL,
  cache_time int(10) UNSIGNED NOT NULL DEFAULT 60,
  show_icons tinyint(1) NOT NULL DEFAULT 1,
  enabled tinyint(1) NOT NULL DEFAULT 1,
  sort_order int(11) NOT NULL DEFAULT 0,
  server_country char(2) DEFAULT NULL,
  updated_at timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");
