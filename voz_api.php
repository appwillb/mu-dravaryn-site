<?php
/**
 * MU Dravaryn - WebRTC Voice Chat Signaling & OpenMU Room Auth API
 * - Uses OpenMU PostgreSQL ONLY for account/character/guild verification.
 * - Uses ultra-fast local /tmp/dravaryn_voice JSON storage (with flock) for WebRTC signaling
 *   (zero DB load, zero SQL/URL length limits on SDP offers/answers).
 */
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

require_once("inclu/config_index.php");
require_once("inclu/dravaryn_f2p.php");

define('VOZ_STATE_FILE', sys_get_temp_dir() . '/dravaryn_voice_state.json');

function voz_json($data, $code = 200) {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit();
}

function voz_with_state($callback) {
    $fp = @fopen(VOZ_STATE_FILE, 'c+');
    if (!$fp) {
        voz_json(['ok' => false, 'error' => 'Erro ao acessar estado de voz.'], 500);
    }
    flock($fp, LOCK_EX);
    $raw = stream_get_contents($fp);
    $state = $raw ? json_decode($raw, true) : null;
    if (!is_array($state)) {
        $state = ['peers' => [], 'signals' => []];
    }
    if (!isset($state['peers']) || !is_array($state['peers'])) $state['peers'] = [];
    if (!isset($state['signals']) || !is_array($state['signals'])) $state['signals'] = [];

    // Prune stale peers (>20s) and old signals (>45s)
    $now = time();
    foreach ($state['peers'] as $pid => $p) {
        if (!isset($p['last_seen']) || ($now - (int)$p['last_seen']) > 20) {
            unset($state['peers'][$pid]);
        }
    }
    $clean_sigs = [];
    foreach ($state['signals'] as $s) {
        if (isset($s['ts']) && ($now - (int)$s['ts']) <= 45) {
            $clean_sigs[] = $s;
        }
    }
    $state['signals'] = $clean_sigs;

    $result = $callback($state, $now);

    ftruncate($fp, 0);
    rewind($fp);
    fwrite($fp, json_encode($state, JSON_UNESCAPED_UNICODE));
    fflush($fp);
    flock($fp, LOCK_UN);
    fclose($fp);

    return $result;
}

function voz_get_logged_account() {
    if (!empty($_COOKIE['usuario']) && !empty($_COOKIE['senha'])) {
        return trim($_COOKIE['usuario']);
    }
    return '';
}

function voz_get_user_chars_and_guilds($account) {
    $acc_esc = dravaryn_sql_esc($account);
    $chars = [];
    $guilds = [];

    $res = @mssql_query("SELECT \"Name\", \"cLevel\", \"ResetCount\" FROM public.character WHERE LOWER(\"AccountID\") = LOWER('$acc_esc') ORDER BY \"ResetCount\" DESC, \"cLevel\" DESC LIMIT 10");
    if ($res) {
        while ($row = @mssql_fetch_assoc($res)) {
            $cname = trim($row['Name']);
            $gname = '';
            $cn_esc = dravaryn_sql_esc($cname);
            $g_queries = [
                "SELECT g.\"Name\" AS gname FROM guild.\"GuildMember\" gm INNER JOIN guild.\"Guild\" g ON g.\"Id\" = gm.\"GuildId\" INNER JOIN data.\"Character\" c ON c.\"Id\" = gm.\"Id\" WHERE LOWER(c.\"Name\") = LOWER('$cn_esc') LIMIT 1",
                "SELECT g.\"G_Name\" AS gname FROM data.\"GuildMember\" gm INNER JOIN data.\"Guild\" g ON g.\"Id\" = gm.\"GuildId\" WHERE LOWER(gm.\"Name\") = LOWER('$cn_esc') LIMIT 1",
                "SELECT \"G_Name\" AS gname FROM public.guildmember WHERE LOWER(\"Name\") = LOWER('$cn_esc') LIMIT 1"
            ];
            foreach ($g_queries as $gq) {
                $gr = @mssql_query($gq);
                if ($gr) {
                    $grow = @mssql_fetch_assoc($gr);
                    if ($grow && !empty($grow['gname'])) {
                        $gname = trim($grow['gname']);
                        break;
                    }
                }
            }
            $chars[] = [
                'name'   => $cname,
                'level'  => (int)$row['cLevel'],
                'resets' => (int)$row['ResetCount'],
                'guild'  => $gname,
            ];
            if ($gname !== '' && !in_array($gname, $guilds)) {
                $guilds[] = $gname;
            }
        }
    }

    return ['chars' => $chars, 'guilds' => $guilds];
}

function voz_sanitize_room($room) {
    $room = trim((string)$room);
    if ($room === 'geral') return 'geral';
    if (strpos($room, 'guild:') === 0) {
        $g = preg_replace('/[^a-zA-Z0-9_\-\. ]/', '', substr($room, 6));
        return $g !== '' ? ('guild:' . substr($g, 0, 48)) : '';
    }
    if (strpos($room, 'priv:') === 0) {
        $code = strtoupper(preg_replace('/[^a-zA-Z0-9\-]/', '', substr($room, 5)));
        return strlen($code) >= 3 ? ('priv:' . substr($code, 0, 24)) : '';
    }
    return '';
}

function voz_room_peers($state, $room) {
    $list = [];
    foreach ($state['peers'] as $pid => $p) {
        if ($p['room_id'] === $room) {
            $list[] = [
                'peer_id' => $pid,
                'name'    => $p['char_name'],
                'guild'   => $p['guild_name'],
                'muted'   => !empty($p['is_muted']),
            ];
        }
    }
    usort($list, function($a, $b) { return strcasecmp($a['name'], $b['name']); });
    return $list;
}

$action = isset($_REQUEST['action']) ? strtolower(trim($_REQUEST['action'])) : 'me';

if ($action === 'login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim(isset($_POST['usuario']) ? $_POST['usuario'] : '');
    $pass  = trim(isset($_POST['senha']) ? $_POST['senha'] : '');
    if ($login === '' || $pass === '') {
        voz_json(['ok' => false, 'error' => 'Informe login e senha da sua conta MU Dravaryn.'], 400);
    }
    $el = dravaryn_sql_esc($login);
    $res = @mssql_query("SELECT memb___id, memb__pwd FROM MEMB_INFO WHERE LOWER(memb___id) = LOWER('$el') LIMIT 1");
    $row = $res ? @mssql_fetch_assoc($res) : false;
    $valid = false;
    if ($row && !empty($row['memb__pwd'])) {
        $stored = $row['memb__pwd'];
        if ($pass === $stored || md5($pass) === $stored || (strpos($stored, '$2') === 0 && password_verify($pass, $stored))) {
            $valid = true;
        }
    }
    if (!$valid) {
        voz_json(['ok' => false, 'error' => 'Login ou senha inválidos.'], 401);
    }
    $real_user = $row['memb___id'];
    $token = md5($row['memb__pwd']);
    setcookie("usuario", $real_user, time() + (86400 * 14), "/");
    setcookie("senha", $token, time() + (86400 * 14), "/");
    $_COOKIE['usuario'] = $real_user;
    $_COOKIE['senha']   = $token;
    $info = voz_get_user_chars_and_guilds($real_user);
    voz_json(['ok' => true, 'account' => $real_user, 'chars' => $info['chars'], 'guilds' => $info['guilds']]);
}

$account = voz_get_logged_account();
if ($account === '') {
    voz_json(['ok' => false, 'auth' => false, 'error' => 'Faça login com sua conta do MU Dravaryn para usar o Chat de Voz.'], 401);
}

if ($action === 'me') {
    $info = voz_get_user_chars_and_guilds($account);
    $counts = voz_with_state(function(&$state) {
        $c = ['geral' => 0];
        foreach ($state['peers'] as $p) {
            $r = $p['room_id'];
            if (!isset($c[$r])) $c[$r] = 0;
            $c[$r]++;
        }
        return $c;
    });
    voz_json([
        'ok'      => true,
        'auth'    => true,
        'account' => $account,
        'chars'   => $info['chars'],
        'guilds'  => $info['guilds'],
        'counts'  => $counts
    ]);
}

$peer_id = preg_replace('/[^a-zA-Z0-9_\-]/', '', isset($_POST['peer_id']) ? $_POST['peer_id'] : '');
if (strlen($peer_id) < 6) {
    voz_json(['ok' => false, 'error' => 'peer_id inválido.'], 400);
}

if ($action === 'join') {
    $room = voz_sanitize_room(isset($_POST['room_id']) ? $_POST['room_id'] : '');
    if ($room === '') {
        voz_json(['ok' => false, 'error' => 'Sala inválida.'], 400);
    }

    $info = voz_get_user_chars_and_guilds($account);
    $char_name = trim(isset($_POST['char_name']) ? $_POST['char_name'] : '');
    $valid_char = $account;
    $char_guild = '';
    foreach ($info['chars'] as $c) {
        if (strcasecmp($c['name'], $char_name) === 0) {
            $valid_char = $c['name'];
            $char_guild = $c['guild'];
            break;
        }
    }
    if ($valid_char === $account && !empty($info['chars'])) {
        $valid_char = $info['chars'][0]['name'];
        $char_guild = $info['chars'][0]['guild'];
    }

    if (strpos($room, 'guild:') === 0) {
        $req_guild = substr($room, 6);
        $allowed = false;
        foreach ($info['guilds'] as $g) {
            if (strcasecmp($g, $req_guild) === 0) {
                $allowed = true;
                $room = 'guild:' . $g;
                break;
            }
        }
        if (!$allowed) {
            voz_json(['ok' => false, 'error' => 'Acesso negado: você precisa pertencer à guilda "' . $req_guild . '" no jogo.'], 403);
        }
    }

    $peers = voz_with_state(function(&$state, $now) use ($peer_id, $account, $valid_char, $char_guild, $room) {
        $state['peers'][$peer_id] = [
            'account_id' => $account,
            'char_name'  => $valid_char,
            'guild_name' => $char_guild,
            'room_id'    => $room,
            'is_muted'   => false,
            'last_seen'  => $now,
        ];
        // Clear any leftover signals for this peer_id
        $kept = [];
        foreach ($state['signals'] as $s) {
            if ($s['from'] !== $peer_id && $s['to'] !== $peer_id) $kept[] = $s;
        }
        $state['signals'] = $kept;
        return voz_room_peers($state, $room);
    });

    voz_json(['ok' => true, 'room_id' => $room, 'self_name' => $valid_char, 'peers' => $peers]);
}

if ($action === 'leave') {
    voz_with_state(function(&$state) use ($peer_id) {
        unset($state['peers'][$peer_id]);
        $kept = [];
        foreach ($state['signals'] as $s) {
            if ($s['from'] !== $peer_id && $s['to'] !== $peer_id) $kept[] = $s;
        }
        $state['signals'] = $kept;
        return true;
    });
    voz_json(['ok' => true]);
}

if ($action === 'poll') {
    $room = voz_sanitize_room(isset($_POST['room_id']) ? $_POST['room_id'] : '');
    $muted = (!empty($_POST['is_muted']) && $_POST['is_muted'] === '1');

    $res = voz_with_state(function(&$state, $now) use ($peer_id, $room, $muted) {
        if (isset($state['peers'][$peer_id])) {
            $state['peers'][$peer_id]['last_seen'] = $now;
            $state['peers'][$peer_id]['is_muted'] = $muted;
        }
        $mine = [];
        $kept = [];
        foreach ($state['signals'] as $s) {
            if ($s['to'] === $peer_id && $s['room'] === $room) {
                $mine[] = ['from' => $s['from'], 'type' => $s['type'], 'payload' => $s['payload']];
            } else {
                $kept[] = $s;
            }
        }
        $state['signals'] = $kept;
        return ['peers' => voz_room_peers($state, $room), 'signals' => $mine];
    });

    voz_json(['ok' => true, 'peers' => $res['peers'], 'signals' => $res['signals']]);
}

if ($action === 'signal') {
    $room = voz_sanitize_room(isset($_POST['room_id']) ? $_POST['room_id'] : '');
    $to_peer = preg_replace('/[^a-zA-Z0-9_\-]/', '', isset($_POST['to_peer']) ? $_POST['to_peer'] : '');
    $sig_type = preg_replace('/[^a-z]/', '', isset($_POST['sig_type']) ? $_POST['sig_type'] : '');
    $payload = isset($_POST['payload']) ? $_POST['payload'] : '';

    if ($room === '' || $to_peer === '' || !in_array($sig_type, ['offer', 'answer', 'ice']) || strlen($payload) > 65536) {
        voz_json(['ok' => false, 'error' => 'Sinal inválido.'], 400);
    }

    voz_with_state(function(&$state, $now) use ($room, $peer_id, $to_peer, $sig_type, $payload) {
        $state['signals'][] = [
            'room'    => $room,
            'from'    => $peer_id,
            'to'      => $to_peer,
            'type'    => $sig_type,
            'payload' => $payload,
            'ts'      => $now,
        ];
        return true;
    });
    voz_json(['ok' => true]);
}

voz_json(['ok' => false, 'error' => 'Ação desconhecida.'], 400);
