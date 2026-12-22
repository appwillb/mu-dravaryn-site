<?php
/**
 * MU Dravaryn - WebRTC Voice Chat Signaling & OpenMU Room Auth API
 * Zero audio load on VPS (P2P WebRTC). Uses OpenMU PostgreSQL for account/character/guild verification.
 */
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

require_once("inclu/config_index.php");
require_once("inclu/dravaryn_f2p.php");

function voz_json($data, $code = 200) {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit();
}

function voz_init_schema() {
    static $done = false;
    if ($done) return;
    $done = true;
    @mssql_query("CREATE TABLE IF NOT EXISTS public.dravaryn_voice_peers (
        peer_id VARCHAR(64) PRIMARY KEY,
        account_id VARCHAR(64) NOT NULL,
        char_name VARCHAR(64) NOT NULL,
        guild_name VARCHAR(64) DEFAULT '',
        room_id VARCHAR(80) NOT NULL,
        is_muted BOOLEAN DEFAULT FALSE,
        last_seen TIMESTAMP DEFAULT NOW()
    )");
    @mssql_query("CREATE TABLE IF NOT EXISTS public.dravaryn_voice_signals (
        id BIGSERIAL PRIMARY KEY,
        room_id VARCHAR(80) NOT NULL,
        from_peer VARCHAR(64) NOT NULL,
        to_peer VARCHAR(64) NOT NULL,
        sig_type VARCHAR(16) NOT NULL,
        payload TEXT NOT NULL,
        created_at TIMESTAMP DEFAULT NOW()
    )");
    @mssql_query("CREATE INDEX IF NOT EXISTS idx_voz_peers_room ON public.dravaryn_voice_peers (room_id, last_seen)");
    @mssql_query("CREATE INDEX IF NOT EXISTS idx_voz_sig_to ON public.dravaryn_voice_signals (to_peer, id)");
}

function voz_cleanup() {
    @mssql_query("DELETE FROM public.dravaryn_voice_peers WHERE last_seen < NOW() - INTERVAL '18 seconds'");
    @mssql_query("DELETE FROM public.dravaryn_voice_signals WHERE created_at < NOW() - INTERVAL '60 seconds'");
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

            // Resolve guild from OpenMU PostgreSQL (try guild schema, then data schema, then public view)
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

voz_init_schema();

$action = isset($_REQUEST['action']) ? strtolower(trim($_REQUEST['action'])) : 'me';

// Direct login inside Voice App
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

voz_cleanup();

if ($action === 'me') {
    $info = voz_get_user_chars_and_guilds($account);
    $counts = ['geral' => 0];
    $cr = @mssql_query("SELECT room_id, COUNT(*) AS cnt FROM public.dravaryn_voice_peers WHERE last_seen >= NOW() - INTERVAL '18 seconds' GROUP BY room_id");
    if ($cr) {
        while ($r = @mssql_fetch_assoc($cr)) {
            $counts[$r['room_id']] = (int)$r['cnt'];
        }
    }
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

    // Enforce Guild Room membership!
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

    $ep = dravaryn_sql_esc($peer_id);
    $ea = dravaryn_sql_esc($account);
    $ec = dravaryn_sql_esc($valid_char);
    $eg = dravaryn_sql_esc($char_guild);
    $er = dravaryn_sql_esc($room);

    @mssql_query("DELETE FROM public.dravaryn_voice_signals WHERE from_peer = '$ep' OR to_peer = '$ep'");
    @mssql_query("INSERT INTO public.dravaryn_voice_peers (peer_id, account_id, char_name, guild_name, room_id, is_muted, last_seen)
        VALUES ('$ep', '$ea', '$ec', '$eg', '$er', FALSE, NOW())
        ON CONFLICT (peer_id) DO UPDATE SET char_name = EXCLUDED.char_name, guild_name = EXCLUDED.guild_name, room_id = EXCLUDED.room_id, last_seen = NOW()");

    $peers = [];
    $pr = @mssql_query("SELECT peer_id, char_name, guild_name, is_muted FROM public.dravaryn_voice_peers WHERE room_id = '$er' AND last_seen >= NOW() - INTERVAL '18 seconds' ORDER BY char_name ASC");
    if ($pr) {
        while ($row = @mssql_fetch_assoc($pr)) {
            $peers[] = [
                'peer_id' => $row['peer_id'],
                'name'    => $row['char_name'],
                'guild'   => $row['guild_name'],
                'muted'   => ($row['is_muted'] === 't' || $row['is_muted'] === true || $row['is_muted'] === '1'),
            ];
        }
    }

    voz_json(['ok' => true, 'room_id' => $room, 'self_name' => $valid_char, 'peers' => $peers]);
}

if ($action === 'leave') {
    $ep = dravaryn_sql_esc($peer_id);
    @mssql_query("DELETE FROM public.dravaryn_voice_peers WHERE peer_id = '$ep'");
    @mssql_query("DELETE FROM public.dravaryn_voice_signals WHERE from_peer = '$ep' OR to_peer = '$ep'");
    voz_json(['ok' => true]);
}

if ($action === 'poll') {
    $room = voz_sanitize_room(isset($_POST['room_id']) ? $_POST['room_id'] : '');
    $muted = (!empty($_POST['is_muted']) && $_POST['is_muted'] === '1') ? 'TRUE' : 'FALSE';
    $ep = dravaryn_sql_esc($peer_id);
    $er = dravaryn_sql_esc($room);

    @mssql_query("UPDATE public.dravaryn_voice_peers SET last_seen = NOW(), is_muted = $muted WHERE peer_id = '$ep'");

    $peers = [];
    $pr = @mssql_query("SELECT peer_id, char_name, guild_name, is_muted FROM public.dravaryn_voice_peers WHERE room_id = '$er' AND last_seen >= NOW() - INTERVAL '18 seconds' ORDER BY char_name ASC");
    if ($pr) {
        while ($row = @mssql_fetch_assoc($pr)) {
            $peers[] = [
                'peer_id' => $row['peer_id'],
                'name'    => $row['char_name'],
                'guild'   => $row['guild_name'],
                'muted'   => ($row['is_muted'] === 't' || $row['is_muted'] === true || $row['is_muted'] === '1'),
            ];
        }
    }

    $signals = [];
    $max_id = 0;
    $sr = @mssql_query("SELECT id, from_peer, sig_type, payload FROM public.dravaryn_voice_signals WHERE to_peer = '$ep' AND room_id = '$er' ORDER BY id ASC LIMIT 50");
    if ($sr) {
        while ($row = @mssql_fetch_assoc($sr)) {
            $signals[] = [
                'from'    => $row['from_peer'],
                'type'    => $row['sig_type'],
                'payload' => $row['payload'],
            ];
            if ((int)$row['id'] > $max_id) $max_id = (int)$row['id'];
        }
    }
    if ($max_id > 0) {
        @mssql_query("DELETE FROM public.dravaryn_voice_signals WHERE to_peer = '$ep' AND id <= $max_id");
    }

    voz_json(['ok' => true, 'peers' => $peers, 'signals' => $signals]);
}

if ($action === 'signal') {
    $room = voz_sanitize_room(isset($_POST['room_id']) ? $_POST['room_id'] : '');
    $to_peer = preg_replace('/[^a-zA-Z0-9_\-]/', '', isset($_POST['to_peer']) ? $_POST['to_peer'] : '');
    $sig_type = preg_replace('/[^a-z]/', '', isset($_POST['sig_type']) ? $_POST['sig_type'] : '');
    $payload = isset($_POST['payload']) ? $_POST['payload'] : '';

    if ($room === '' || $to_peer === '' || !in_array($sig_type, ['offer', 'answer', 'ice']) || strlen($payload) > 32768) {
        voz_json(['ok' => false, 'error' => 'Sinal inválido.'], 400);
    }

    $ep = dravaryn_sql_esc($peer_id);
    $et = dravaryn_sql_esc($to_peer);
    $er = dravaryn_sql_esc($room);
    $es = dravaryn_sql_esc($sig_type);
    $ey = dravaryn_sql_esc($payload);

    @mssql_query("INSERT INTO public.dravaryn_voice_signals (room_id, from_peer, to_peer, sig_type, payload) VALUES ('$er', '$ep', '$et', '$es', '$ey')");
    voz_json(['ok' => true]);
}

voz_json(['ok' => false, 'error' => 'Ação desconhecida.'], 400);
