<?php
/**
 * MU Dravaryn - OpenMU Live Status & Online Players Helper
 * Fetches live server status and connected players (including Off-level players)
 * from the OpenMU AdminPanel public API (/api/status) with short file caching.
 */

if (!function_exists('openmu_env')) {
    function openmu_env($key, $default = '') {
        $val = getenv($key);
        if ($val !== false && $val !== '') {
            return $val;
        }
        if (isset($_SERVER[$key]) && $_SERVER[$key] !== '') {
            return $_SERVER[$key];
        }
        if (isset($_ENV[$key]) && $_ENV[$key] !== '') {
            return $_ENV[$key];
        }
        return $default;
    }
}

if (!function_exists('openmu_get_status')) {
    function openmu_get_status($force_refresh = false) {
        static $request_cache = null;
        if (!$force_refresh && $request_cache !== null) {
            return $request_cache;
        }

        $ttl = 15; // seconds
        $stale_ttl = 90; // seconds fallback on transient errors
        $cache_file = rtrim(sys_get_temp_dir(), '/\\') . '/openmu_status_cache.json';

        $cached = null;
        if (is_file($cache_file)) {
            $raw = @file_get_contents($cache_file);
            if ($raw !== false) {
                $decoded = @json_decode($raw, true);
                if (is_array($decoded) && isset($decoded['fetched_at'])) {
                    $cached = $decoded;
                    if (!$force_refresh && (time() - (int)$decoded['fetched_at']) < $ttl) {
                        $request_cache = $decoded;
                        return $request_cache;
                    }
                }
            }
        }

        $api_url = rtrim(openmu_env('OPENMU_API_URL', 'http://187.127.26.213:1234'), '/');
        $api_key = trim(openmu_env('OPENMU_API_KEY', ''));

        if ($api_key === '') {
            $request_cache = [
                'fetched_at'   => time(),
                'online'       => true,
                'state'        => 'Online',
                'players'      => 0,
                'players_list' => [],
                'source'       => 'unconfigured',
            ];
            return $request_cache;
        }

        $headers = "Authorization: Bearer " . $api_key . "\r\n"
                 . "User-Agent: MuDravarynSite/1.0\r\n";

        $ctx = stream_context_create([
            'http' => [
                'method'        => 'GET',
                'timeout'       => 2.5,
                'ignore_errors' => true,
                'header'        => $headers,
            ],
        ]);

        $response = @file_get_contents($api_url . '/api/status', false, $ctx);
        $http_code = 0;
        if (isset($http_response_header) && is_array($http_response_header) && isset($http_response_header[0])) {
            if (preg_match('/HTTP\/\S+\s+(\d{3})/', $http_response_header[0], $m)) {
                $http_code = (int)$m[1];
            }
        }

        if ($response !== false && $http_code === 200) {
            $json = @json_decode($response, true);
            if (is_string($json)) {
                $json = @json_decode($json, true);
            }
            if (is_array($json) && (isset($json['state']) || isset($json['players']))) {
                $state = isset($json['state']) ? (string)$json['state'] : 'Offline';
                $players_list = [];
                if (isset($json['playersList']) && is_array($json['playersList'])) {
                    foreach ($json['playersList'] as $p) {
                        $name = trim((string)$p);
                        if ($name !== '') {
                            $players_list[] = $name;
                        }
                    }
                }
                $players_count = isset($json['players']) ? (int)$json['players'] : count($players_list);
                if ($players_count < count($players_list)) {
                    $players_count = count($players_list);
                }

                $result = [
                    'fetched_at'   => time(),
                    'online'       => (strcasecmp($state, 'Online') === 0),
                    'state'        => $state,
                    'players'      => max(0, $players_count),
                    'players_list' => $players_list,
                    'source'       => 'api',
                ];

                @file_put_contents($cache_file, json_encode($result), LOCK_EX);
                $request_cache = $result;
                return $request_cache;
            }
        }

        // Transient error: serve recent stale cache if available
        if ($cached !== null && (time() - (int)$cached['fetched_at']) < $stale_ttl) {
            $request_cache = $cached;
            return $request_cache;
        }

        $fallback = [
            'fetched_at'   => time(),
            'online'       => false,
            'state'        => 'Offline',
            'players'      => 0,
            'players_list' => [],
            'source'       => 'fallback',
        ];
        $request_cache = $fallback;
        return $request_cache;
    }
}

if (!function_exists('openmu_online_lookup')) {
    function openmu_online_lookup($status = null) {
        if ($status === null) {
            $status = openmu_get_status();
        }
        $lookup = [];
        if (isset($status['players_list']) && is_array($status['players_list'])) {
            foreach ($status['players_list'] as $name) {
                $k = strtolower(trim((string)$name));
                if ($k !== '') {
                    $lookup[$k] = true;
                }
            }
        }
        return $lookup;
    }
}

if (!function_exists('openmu_fetch_online_characters_details')) {
    function openmu_fetch_online_characters_details($players_list) {
        if (!is_array($players_list) || empty($players_list)) {
            return [];
        }

        $escaped = [];
        foreach ($players_list as $name) {
            $clean = trim((string)$name);
            if ($clean !== '') {
                $escaped[] = "'" . str_replace("'", "''", $clean) . "'";
            }
        }
        if (empty($escaped)) {
            return [];
        }

        $by_name = [];
        if (function_exists('mssql_query')) {
            $in_sql = implode(',', $escaped);
            $sql = 'SELECT "Name", "cLevel", "ResetCount", "Class" '
                 . 'FROM public.character WHERE "Name" IN (' . $in_sql . ')';
            $res = @mssql_query($sql);
            if ($res) {
                while ($row = @mssql_fetch_assoc($res)) {
                    $k = strtolower(trim((string)$row['Name']));
                    $by_name[$k] = [
                        'Name'       => trim((string)$row['Name']),
                        'cLevel'     => isset($row['cLevel']) ? (int)$row['cLevel'] : 1,
                        'ResetCount' => isset($row['ResetCount']) ? (int)$row['ResetCount'] : 0,
                        'Class'      => isset($row['Class']) ? (int)$row['Class'] : 0,
                        'mresets'    => 0,
                    ];
                }
            }
        }

        $details = [];
        foreach ($players_list as $name) {
            $clean = trim((string)$name);
            if ($clean === '') continue;
            $k = strtolower($clean);
            if (isset($by_name[$k])) {
                $details[] = $by_name[$k];
            } else {
                $details[] = [
                    'Name'       => $clean,
                    'cLevel'     => 1,
                    'ResetCount' => 0,
                    'Class'      => 0,
                    'mresets'    => 0,
                ];
            }
        }

        usort($details, function ($a, $b) {
            if ($b['ResetCount'] !== $a['ResetCount']) {
                return $b['ResetCount'] - $a['ResetCount'];
            }
            if ($b['cLevel'] !== $a['cLevel']) {
                return $b['cLevel'] - $a['cLevel'];
            }
            return strcasecmp($a['Name'], $b['Name']);
        });

        return $details;
    }
}
?>
