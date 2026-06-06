<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

use nexpell\LanguageService;
global $_database, $languageService, $tpl;

$languageService->readPluginModule('teamspeak');

// =========================
// HEADER
// =========================
$config = mysqli_fetch_array(safe_query("SELECT selected_style FROM settings_headstyle_config WHERE id=1"));
$class = htmlspecialchars($config['selected_style']);

$data_array = [
    'class' => $class,
    'title' => $languageService->get('title'),
    'subtitle' => 'Teamspeak'
];

echo $tpl->loadTemplate("teamspeak", "head", $data_array, "plugin");

// =========================
// ONLINE CHECK FUNCTION
// =========================
function isTsServerOnline($host, $port = 9987, $timeout = 1) {
    $errno = 0;
    $errstr = '';

    $socket = @fsockopen("udp://{$host}", $port, $errno, $errstr, $timeout);

    if (!$socket) {
        return false;
    }

    fclose($socket);
    return true;
}

// =========================
// SYSTEM FILES
// =========================
require_once __DIR__ . '/system/TeamSpeakService.php';
require_once __DIR__ . '/system/TeamSpeakTreeBuilder.php';
require_once __DIR__ . '/system/TeamSpeakHtmlRenderer.php';
require_once __DIR__ . '/system/ServerGeoIp.php';

// =========================
// SERVER LADEN
// =========================
$res = safe_query("
    SELECT *
    FROM plugins_teamspeak
    WHERE enabled = 1
    ORDER BY sort_order ASC, id ASC
");

$serversHtml = '';

while ($srv = mysqli_fetch_assoc($res)) {

    // =========================
    // ONLINE STATUS
    // =========================
    $port = isset($srv['port']) && (int)$srv['port'] > 0
    ? (int)$srv['port']
    : 9987;

    $isOnline = isTsServerOnline($srv['host'], $port);

    $statusBadge = $isOnline
        ? '<span class="text-success">● LIVE</span>'
        : '<span class="text-danger">● INAKTIVE</span>';

    // =========================
    // SERVICE
    // =========================
    $service = new TeamSpeakService($srv);
    $data    = $service->getServerData();

    // =========================
    // GEOIP
    // =========================
    $serverID = $srv['host'] ?? '';

    if (empty($srv['server_country']) && $serverID !== '') {
        $country = ServerGeoIp::getCountry($serverID);

        if ($country !== '') {
            safe_query("
                UPDATE plugins_teamspeak
                SET server_country = '" . escape(strtoupper($country)) . "'
                WHERE id = " . (int)$srv['id']
            );

            $srv['server_country'] = strtoupper($country);
        }
    }

    // =========================
    // SERVER NAME
    // =========================
    $serverName = !empty($data['server']['name'])
        ? $data['server']['name']
        : $srv['title'];

    // =========================
    // TREE BUILD
    // =========================
    $tree = TeamSpeakTreeBuilder::build(
        $data['channels'] ?? [],
        $data['clients']  ?? []
    );

    $renderer = new TeamSpeakHtmlRenderer($srv);

    // =========================
    // FALLBACK / LIVE
    // =========================
    if (!empty($data['clients']) || !empty($data['channels'])) {

        $treeHtml = $renderer->render($tree);

        if (trim($treeHtml) === '') {
            $treeHtml = '<div class="text-center py-4 small text-secondary">Keine Daten verfügbar</div>';
        }

    } else {

        $treeHtml = '
            <div class="text-center py-4 small text-secondary">
                <div class="fw-semibold mb-1">Server erreichbar</div>
                <div class="mb-2">Live Viewer wird vom Server nicht unterstützt</div>
                <div>
                    Voice-Port: 9987<br>
                    Host: ' . htmlspecialchars($srv['host']) . '
                </div>
            </div>
        ';
    }

    // =========================
    // USER COUNT
    // =========================
    $userCount = 0;

    foreach ($data['clients'] ?? [] as $cl) {
        if ((int)($cl['client_type'] ?? 1) === 0) {
            $userCount++;
        }
    }

    // =========================
    // SERVER MAX
    // =========================
    $serverMax = !empty($data['server']['max'])
        ? (int)$data['server']['max']
        : 0;

    // =========================
    // FLAG
    // =========================
    $serverCountry = strtoupper($srv['server_country'] ?? '');
    $flagHtml = '';

    if ($serverCountry !== '') {

        $resFlag = safe_query("
            SELECT flag
            FROM settings_languages
            WHERE iso_639_1 = '" . escape($serverCountry) . "'
            LIMIT 1
        ");

        if ($resFlag && mysqli_num_rows($resFlag) === 1) {
            $rowFlag = mysqli_fetch_assoc($resFlag);
            $flagPath = $rowFlag['flag'] ?? '';

            if ($flagPath !== '') {
                $flagHtml = '<img src="' . htmlspecialchars($flagPath) . '" 
                    alt="' . strtoupper($serverCountry) . '" 
                    class="ts-server-flag">';
            }
        }
    }

    // =========================
    // TEMPLATE
    // =========================
    $serversHtml .= $tpl->loadTemplate(
        'teamspeak',
        'server_item',
        [
            'serverID'      => (int)$srv['id'],
            'server_name'   => $serverName . ($flagHtml ? ' ' . $flagHtml : ''),
            'server_status' => $statusBadge, // 🔥 NEU
            'cache_time'    => max(5, (int)$srv['cache_time']),
            'server_used'   => $userCount,
            'server_max'    => $serverMax,
            'tree_html'     => $treeHtml
        ],
        'plugin'
    );
}

// =========================
// MAIN TEMPLATE
// =========================
echo $tpl->loadTemplate(
    'teamspeak',
    'main',
    ['servers' => $serversHtml],
    'plugin'
);
?>
