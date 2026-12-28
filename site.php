<?php
ob_start();
if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}
header('Content-Type: text/html; charset=utf-8');
define('DRAVARYN_PORTAL', true);
require_once("inclu/config_index.php");
require_once("inclu/dravaryn_f2p.php");
require_once("inclu/openmu_status.php");

// Helper function to resolve OpenMU class codes
function get_mu_class_name($class_id) {
    switch ((int)$class_id) {
        case 0: return 'Dark Wizard';
        case 1: case 2: return (int)$class_id === 3 ? 'Grand Master' : 'Soul Master';
        case 3: return 'Grand Master';
        case 4: case 16: return 'Dark Knight';
        case 6: case 17: return 'Blade Knight';
        case 7: case 18: return 'Blade Master';
        case 8: case 32: return 'Fairy Elf';
        case 10: case 33: return 'Muse Elf';
        case 11: case 34: return 'High Elf';
        case 12: case 48: return 'Magic Gladiator';
        case 13: case 50: return 'Duel Master';
        case 16: case 64: return 'Dark Lord';
        case 17: case 66: return 'Lord Emperor';
        case 20: case 80: return 'Summoner';
        case 22: case 81: return 'Bloody Summoner';
        case 23: case 82: return 'Dimension Master';
        case 24: case 96: return 'Rage Fighter';
        case 25: case 98: return 'Fist Master';
        default: return 'Guerreiro';
    }
}

// Fetch real OpenMU database stats & live API online players
$dados_server   = @mssql_fetch_row(mssql_query("SELECT * from public.fn_info()"));
$openmu_status  = openmu_get_status();
$server_online  = isset($openmu_status['online']) ? (bool)$openmu_status['online'] : true;
$server_on      = isset($openmu_status['players']) ? (int)$openmu_status['players'] : 0;
$online_players = isset($openmu_status['players_list']) && is_array($openmu_status['players_list']) ? $openmu_status['players_list'] : [];
$online_lookup  = openmu_online_lookup($openmu_status);
$online_details = !empty($online_players) ? openmu_fetch_online_characters_details($online_players) : [];
$acr2           = isset($dados_server[1]) ? (int)$dados_server[1] : 20;
$acr3           = isset($dados_server[2]) ? (int)$dados_server[2] : 77;

// Fetch Top 5 characters from PostgreSQL view (excluding bots and GMs)
$top_chars_res = @mssql_query("SELECT \"Name\", \"cLevel\", \"ResetCount\", \"Class\" FROM public.character WHERE \"AccountID\" NOT LIKE 'bot%' AND \"Name\" NOT IN (SELECT \"Name\" FROM data.\"Character\" WHERE \"CharacterStatus\" >= 8) ORDER BY \"ResetCount\" DESC, \"cLevel\" DESC LIMIT 5");
$top_characters = [];
if ($top_chars_res) {
    while ($tc = @mssql_fetch_assoc($top_chars_res)) {
        $top_characters[] = $tc;
    }
}

// Hall of Fame top characters per lineage (excluding bots and GMs)
$hof_top_by_lineage = [
    'sm' => 'Em disputa', 'bk' => 'Em disputa', 'elf' => 'Em disputa',
    'mg' => 'Em disputa', 'dl' => 'Em disputa', 'sum' => 'Em disputa', 'rf' => 'Em disputa'
];
$hof_chars_res = @mssql_query("SELECT \"Name\", \"Class\" FROM public.character WHERE \"AccountID\" NOT LIKE 'bot%' AND LOWER(\"AccountID\") <> 'admin' AND \"Name\" NOT IN (SELECT \"Name\" FROM data.\"Character\" WHERE \"CharacterStatus\" >= 8) ORDER BY \"ResetCount\" DESC, \"cLevel\" DESC LIMIT 200");
if ($hof_chars_res) {
    while ($hc = @mssql_fetch_assoc($hof_chars_res)) {
        $cid = (int)$hc['Class'];
        $cname = trim($hc['Name']);
        if ($cname === '') continue;
        if (in_array($cid, [0, 1, 2, 3]) && $hof_top_by_lineage['sm'] === 'Em disputa') $hof_top_by_lineage['sm'] = $cname;
        elseif (in_array($cid, [4, 5, 6, 7, 16, 17, 18]) && $hof_top_by_lineage['bk'] === 'Em disputa') $hof_top_by_lineage['bk'] = $cname;
        elseif (in_array($cid, [8, 9, 10, 11, 32, 33, 34]) && $hof_top_by_lineage['elf'] === 'Em disputa') $hof_top_by_lineage['elf'] = $cname;
        elseif (in_array($cid, [12, 13, 48, 49, 50]) && $hof_top_by_lineage['mg'] === 'Em disputa') $hof_top_by_lineage['mg'] = $cname;
        elseif (in_array($cid, [64, 65, 66]) && $hof_top_by_lineage['dl'] === 'Em disputa') $hof_top_by_lineage['dl'] = $cname;
        elseif (in_array($cid, [20, 21, 22, 23, 80, 81, 82]) && $hof_top_by_lineage['sum'] === 'Em disputa') $hof_top_by_lineage['sum'] = $cname;
        elseif (in_array($cid, [24, 25, 96, 97, 98]) && $hof_top_by_lineage['rf'] === 'Em disputa') $hof_top_by_lineage['rf'] = $cname;
    }
}
$top_guild_name = 'Em disputa';
$tg_res = @mssql_query("SELECT \"G_Name\" FROM data.\"Guild\" ORDER BY \"G_Score\" DESC LIMIT 1");
if ($tg_res && ($tg_row = @mssql_fetch_assoc($tg_res)) && !empty($tg_row['G_Name'])) {
    $top_guild_name = trim($tg_row['G_Name']);
} else {
    $tg_res2 = @mssql_query("SELECT \"Name\" FROM guild.\"Guild\" ORDER BY \"Score\" DESC LIMIT 1");
    if ($tg_res2 && ($tg_row2 = @mssql_fetch_assoc($tg_res2)) && !empty($tg_row2['Name'])) {
        $top_guild_name = trim($tg_row2['Name']);
    }
}
$hof_list = [
    ['role' => 'GRAND MASTER', 'name' => $hof_top_by_lineage['sm'],  'img' => 'img/charsm.jpg'],
    ['role' => 'BLADE MASTER', 'name' => $hof_top_by_lineage['bk'],  'img' => 'img/charbk.jpg'],
    ['role' => 'HIGH ELF',     'name' => $hof_top_by_lineage['elf'], 'img' => 'img/charelf.jpg'],
    ['role' => 'DUEL MASTER',  'name' => $hof_top_by_lineage['mg'],  'img' => 'img/charmg.jpg'],
    ['role' => 'LORD EMPEROR', 'name' => $hof_top_by_lineage['dl'],  'img' => 'img/dl.jpg'],
    ['role' => 'DIMENSION M.', 'name' => $hof_top_by_lineage['sum'], 'img' => 'img/charbk.jpg'],
    ['role' => 'FIST MASTER',  'name' => $hof_top_by_lineage['rf'],  'img' => 'img/dl.jpg'],
    ['role' => 'TOP GUILDA',   'name' => $top_guild_name,            'img' => 'img/guild.png'],
];

// Active logged user check
$is_logged = false;
$user_login = '';
$user_avatar = 'avatar/Icon-user30.png';

if (isset($_COOKIE["usuario"]) && isset($_COOKIE["senha"])) {
    $user_login = htmlspecialchars($_COOKIE["usuario"]);
    $sql_dados = @mssql_query("SELECT img from memb_info where LOWER(memb___id)=LOWER('$user_login')"); 
    $login_dados = @mssql_fetch_row($sql_dados);
    if (!empty($login_dados[0])) {
        $user_avatar = "avatar/thumb.php?imagem=" . urlencode($login_dados[0]) . "&y=30&x=30&qualidade=100";
    }
    $is_logged = true;
}

$adm_master_env = getenv('ADMIN_MASTER_PASS') ?: '';
$expected_adm_token = $adm_master_env !== '' ? hash('sha256', 'dravaryn_adm_v1|' . $adm_master_env) : '';
$is_admin_session = (isset($_SESSION['is_super_admin']) && $_SESSION['is_super_admin'] === true)
    || (isset($_COOKIE['dravaryn_adm']) && $_COOKIE['dravaryn_adm'] === $expected_adm_token)
    || ($is_logged && in_array(strtolower($user_login), ['mauricio', 'admin']));

// Subpage router (NO IFRAMES!)
$page = isset($_GET['p']) ? strtolower(trim($_GET['p'])) : 'home';
$allowed_pages = ['home', 'painel', 'loja', 'shop', 'apoiar', 'doar', 'cadastro', 'download', 'info', 'ranking', 'comandos', 'contato', 'suporte', 'dicas', 'eventos', 'guilds', 'mudar_senha', 'admin', 'voz', 'guia', 'mercado'];
if (!in_array($page, $allowed_pages)) {
    $page = 'home';
}

$subpage_meta = [
    'painel'      => ['short' => 'Painel', 'title' => 'PAINEL DO <span>JOGADOR</span>', 'desc' => 'Gerencie seus personagens, resets, recompensas Free-to-Play, distribuição de pontos e atributos da conta.'],
    'admin'       => ['short' => 'Administração', 'title' => 'PAINEL DE <span>ADMINISTRAÇÃO</span>', 'desc' => 'Central de controle mestre: contas, personagens, WCoins, meta de apoio, spots e segurança.'],
    'loja'        => ['short' => 'WebShop', 'title' => 'LOJA DE ITENS & <span>WEBSHOP</span>', 'desc' => '100% Free-to-Play: conquiste WCoins e Goblin Points jogando para trocar por Sets, Armas, Asas e Jóias.'],
    'shop'        => ['short' => 'WebShop', 'title' => 'LOJA DE ITENS & <span>WEBSHOP</span>', 'desc' => '100% Free-to-Play: conquiste WCoins e Goblin Points jogando para trocar por Sets, Armas, Asas e Jóias.'],
    'apoiar'      => ['short' => 'Apoiar', 'title' => 'APOIE O <span>MU DRAVARYN</span>', 'desc' => 'Servidor 100% Free-to-Play mantido com transparência pela comunidade'],
    'doar'        => ['short' => 'Apoiar', 'title' => 'APOIE O <span>MU DRAVARYN</span>', 'desc' => 'Servidor 100% Free-to-Play mantido com transparência pela comunidade'],
    'cadastro'    => ['short' => 'Cadastro', 'title' => 'CRIAR <span>NOVA CONTA</span>', 'desc' => 'Cadastre-se gratuitamente agora e jogue em um servidor 100% Free-to-Play (sem VIP)!'],
    'download'    => ['short' => 'Download', 'title' => 'DOWNLOAD <span>DO CLIENTE</span>', 'desc' => 'Baixe o instalador oficial completo com som HD e anti-hack integrado.'],
    'info'        => ['short' => 'Informações', 'title' => 'INFORMAÇÕES <span>DO SERVIDOR</span>', 'desc' => 'Configurações oficiais de experiência, taxas, drops, invasões e regras do jogo.'],
    'ranking'     => ['short' => 'Rankings', 'title' => 'RANKINGS <span>OFICIAIS</span>', 'desc' => 'Classificação em tempo real sincronizada diretamente com o banco de dados.'],
    'comandos'    => ['short' => 'Comandos', 'title' => 'COMANDOS <span>IN-GAME</span>', 'desc' => 'Guia completo de todos os comandos disponíveis no servidor MU Dravaryn.'],
    'contato'     => ['short' => 'Suporte', 'title' => 'SUPORTE & <span>ATENDIMENTO</span>', 'desc' => 'Canais oficiais de atendimento ao jogador: E-mail e Formulário de Suporte.'],
    'suporte'     => ['short' => 'Suporte', 'title' => 'SUPORTE & <span>ATENDIMENTO</span>', 'desc' => 'Canais oficiais de atendimento ao jogador: E-mail e Formulário de Suporte.'],
    'dicas'       => ['short' => 'Dicas', 'title' => 'DICAS PARA <span>INICIANTES</span>', 'desc' => 'Dicas essenciais de evolução rápida, melhores spots e valorização de jóias.'],
    'eventos'     => ['short' => 'Eventos', 'title' => 'HORÁRIOS DOS <span>EVENTOS</span>', 'desc' => 'Cronograma completo dos eventos automáticos, chefes lendários e Castle Siege.'],
    'guilds'      => ['short' => 'Guildas', 'title' => 'GUILDAS & <span>ALIANÇAS</span>', 'desc' => 'As guildas mais poderosas e temidas do continente de Dravaryn.'],
    'voz'         => ['short' => 'Chat de Voz', 'title' => 'CHAT DE <span>VOZ OFICIAL</span>', 'desc' => 'Converse em tempo real na Sala Geral, Sala da sua Guilda ou Salas Privadas com amigos (P2P sem lag).'],
    'guia'        => ['short' => 'Guia & Drops', 'title' => 'GUIA &amp; <span>BANCO DE DADOS</span>', 'desc' => 'Magias, NPCs, drops reais, itens de quest, mapas recomendados e regras completas de reset.'],
    'mercado'     => ['short' => 'Mercado', 'title' => 'MERCADO DA <span>COMUNIDADE</span>', 'desc' => 'Compre, venda e troque itens com outros jogadores mesmo quando estiver offline.'],
];

$page_meta = isset($subpage_meta[$page]) ? $subpage_meta[$page] : [
    'short' => strtoupper($page),
    'title' => strtoupper($page),
    'desc'  => 'Portal Oficial MU Dravaryn Season 6 Episode 3'
];

// Handle Registration POST
$reg_error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_register'])) {
    $r_login = isset($_POST['ps_loginname']) ? strtolower(trim($_POST['ps_loginname'])) : '';
    $r_name  = isset($_POST['ps_name']) ? trim($_POST['ps_name']) : '';
    $r_email = isset($_POST['ps_email']) ? strtolower(trim($_POST['ps_email'])) : '';
    $r_email2= isset($_POST['ps_email2']) ? strtolower(trim($_POST['ps_email2'])) : '';
    $r_pwd   = isset($_POST['ps_password']) ? trim($_POST['ps_password']) : '';
    $r_pwd2  = isset($_POST['ps_re_password']) ? trim($_POST['ps_re_password']) : (isset($_POST['ps_repassword']) ? trim($_POST['ps_repassword']) : '');
    $r_ip    = isset($_SERVER["REMOTE_ADDR"]) ? $_SERVER["REMOTE_ADDR"] : '127.0.0.1';

    if (empty($r_login) || empty($r_name) || empty($r_email) || empty($r_pwd)) {
        $reg_error = "Preencha todos os campos obrigatórios!";
    } elseif (strlen($r_login) < 4 || strlen($r_login) > 10) {
        $reg_error = "O login deve conter entre 4 e 10 caracteres alfanuméricos!";
    } elseif (!preg_match('/^[a-zA-Z0-9]+$/', $r_login)) {
        $reg_error = "O login não pode conter espaços ou caracteres especiais!";
    } elseif (strlen($r_pwd) < 4 || strlen($r_pwd) > 20) {
        $reg_error = "A senha deve conter entre 4 e 20 caracteres!";
    } elseif ($r_pwd !== $r_pwd2) {
        $reg_error = "A confirmação de senha não confere com a senha digitada!";
    } elseif (!empty($r_email2) && $r_email !== $r_email2) {
        $reg_error = "A confirmação de e-mail não confere com o e-mail digitado!";
    } elseif (!filter_var($r_email, FILTER_VALIDATE_EMAIL)) {
        $reg_error = "Informe um endereço de e-mail válido!";
    } else {
        $safe_login = addslashes($r_login);
        $check_login = @mssql_query("SELECT memb___id FROM MEMB_INFO WHERE LOWER(memb___id) = LOWER('$safe_login')");
        $exists = ($check_login && @mssql_num_rows($check_login) > 0);

        if (!$exists) {
            $check_openmu = @mssql_query("SELECT \"LoginName\" FROM data.\"Account\" WHERE LOWER(\"LoginName\") = LOWER('$safe_login')");
            $exists = ($check_openmu && @mssql_num_rows($check_openmu) > 0);
        }

        if ($exists) {
            $reg_error = "Este login já está cadastrado por outro jogador! Escolha outro login.";
        } else {
            $safe_email = addslashes($r_email);
            $check_mail = @mssql_query("SELECT mail_addr FROM MEMB_INFO WHERE LOWER(mail_addr) = LOWER('$safe_email')");
            if ($check_mail && @mssql_num_rows($check_mail) > 0) {
                $reg_error = "Este e-mail já foi utilizado em outra conta cadastrada!";
            } else {
                $hash = password_hash($r_pwd, PASSWORD_BCRYPT);
                if (strpos($hash, '$2y$') === 0) {
                    $hash = '$2a$' . substr($hash, 4);
                }
                $safe_hash = addslashes($hash);
                $safe_name = addslashes($r_name);

                $reg_query = @mssql_query("SELECT public.fn_register_account('$safe_login', '$safe_hash', '$safe_name', '$safe_email', '$r_ip')");
                $reg_res = ($reg_query) ? @mssql_fetch_row($reg_query) : null;

                if (!$reg_res || ($reg_res[0] !== true && $reg_res[0] !== 't' && $reg_res[0] !== 1 && $reg_res[0] !== '1')) {
                    $reg_error = "Ocorreu uma falha ao gravar a conta no banco de dados. Tente novamente!";
                } else {
                    // Auto login the newly registered user
                    $cookie_pass = md5($hash);
                    setcookie("usuario", $r_login, time() + (86400 * 30), "/");
                    setcookie("senha", $cookie_pass, time() + (86400 * 30), "/");
                    $_SESSION['usuario'] = $r_login;
                    $_SESSION['senha']   = $cookie_pass;

                    if (!headers_sent()) {
                        header("Location: site.php?p=painel&cadastro=sucesso");
                    }
                    echo "<script>window.location.href='site.php?p=painel&cadastro=sucesso';</script>";
                    exit();
                }
            }
        }
    }
}

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>MU Dravaryn - Season 6 Episode 3 • Portal Oficial</title>

  <meta name="title" content="MU Dravaryn - Season 6 Episode 3 Medium-Slow"/>
  <meta name="description" content="O maior e mais épico servidor de MU Online Season 6 do Brasil. 50x EXP, 30x Master, 40% Drop, 0,5% Jóias, Buff da Elfa até Lv 400 e Poções stack 255!"/>
  <meta name="keywords" content="mu, mu online, mu dravaryn, season 6, season 6 medium, mmorpg, brasil"/>

  <link rel="shortcut icon" href="favicon.ico" type="image/x-icon">

  <!-- Luxury Google Fonts (Cinzel, Montserrat, Rajdhani) -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700;800;900&family=Montserrat:wght@400;500;600;700;800;900&family=Rajdhani:wght@500;600;700&display=swap" rel="stylesheet">

  <!-- Bootstrap 3 & Font Awesome CDN -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@3.4.1/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
  
  <!-- Master Vanguard-Grade Stylesheet -->
  <link rel="stylesheet" href="css/site.css?v=6.1">
  <style>
    html, body { overflow-x: hidden; max-width: 100vw; }
    img { max-width: 100%; }
    .event-card-box { height: 100%; }
    .modern-navbar .container { width: 100% !important; max-width: 1360px !important; padding: 0 18px !important; }
    .modern-navbar .navbar-collapse { display: flex !important; align-items: center; justify-content: space-between; }
    .modern-navbar .nav-links-center { display: flex; align-items: center; flex-wrap: nowrap; gap: 2px; margin: 0 auto; float: none !important; }
    .modern-navbar .nav-links-center > li > a { padding: 10px 10px !important; font-size: 12.5px !important; white-space: nowrap; letter-spacing: 0.4px; }
    .modern-navbar .nav-auth-actions { display: flex; align-items: center; gap: 8px; flex-shrink: 0; margin: 0 !important; float: none !important; }
    .modern-navbar .btn-nav-login, .modern-navbar .btn-nav-register { white-space: nowrap; padding: 8px 14px !important; font-size: 12px !important; }

    @media (max-width: 1120px) {
      .modern-navbar .container { display: block !important; width: 100% !important; padding: 0 14px !important; flex-wrap: wrap !important; }
      .modern-navbar .navbar-header { float: none !important; display: flex !important; align-items: center !important; justify-content: space-between !important; width: 100% !important; min-height: 64px; }
      .modern-navbar .navbar-toggle { display: block !important; float: none !important; margin: 0 !important; border: 1px solid rgba(212,175,55,0.55) !important; background: rgba(212,175,55,0.12) !important; padding: 9px 10px !important; }
      .modern-navbar .navbar-toggle .icon-bar { background-color: #ffd700 !important; }
      .modern-navbar .navbar-collapse { margin-left: 0 !important; width: 100% !important; white-space: normal !important; flex-wrap: wrap !important; max-height: 82vh !important; overflow-y: auto !important; }
      .modern-navbar .navbar-collapse.collapse { display: none !important; }
      .modern-navbar .navbar-collapse.collapse.in,
      .modern-navbar .navbar-collapse.collapsing { display: block !important; background: rgba(8,12,22,0.98) !important; padding: 12px 6px 18px !important; border-top: 1px solid rgba(212,175,55,0.3) !important; }
      .modern-navbar .nav-links-center { display: block !important; width: 100% !important; margin: 0 0 12px 0 !important; }
      .modern-navbar .nav-links-center > li { float: none !important; display: block !important; width: 100% !important; }
      .modern-navbar .nav-links-center > li > a { padding: 11px 12px !important; font-size: 14px !important; border-bottom: 1px solid rgba(255,255,255,0.06); }
      .modern-navbar .dropdown-menu { position: static !important; float: none !important; width: 100% !important; background: rgba(15,23,42,0.95) !important; border: none !important; box-shadow: none !important; padding-left: 12px !important; }
      .modern-navbar .nav-auth-actions { display: flex !important; flex-direction: column !important; gap: 8px !important; width: 100% !important; padding: 6px 6px 2px !important; }
      .modern-navbar .nav-auth-actions .btn,
      .modern-navbar .nav-auth-actions a { width: 100% !important; text-align: center !important; justify-content: center !important; }
    }

    @media (max-width: 768px) {
      .brand-logo-img { height: 34px !important; }
      .brand-name { font-size: 16px !important; }
      .brand-sub { font-size: 9px !important; }
      .vanguard-hero { padding: 86px 12px 34px !important; min-height: auto !important; }
      .hero-season-badge { font-size: 10px !important; padding: 6px 12px !important; white-space: normal !important; line-height: 1.4 !important; max-width: 96% !important; text-align: center !important; display: inline-block !important; }
      .hero-main-logo { width: 82% !important; max-width: 290px !important; height: auto !important; }
      .hero-epic-title { font-size: 21px !important; line-height: 1.25 !important; padding: 0 4px !important; }
      .hero-epic-desc { font-size: 13.5px !important; line-height: 1.55 !important; padding: 0 6px !important; }
      .hero-cta-wrapper { flex-direction: column !important; gap: 10px !important; width: 100% !important; }
      .hero-cta-wrapper a { width: 100% !important; justify-content: center !important; }
      .tactical-hud-dock { flex-wrap: wrap !important; gap: 10px !important; padding: 12px !important; }
      .tactical-hud-dock > * { flex: 1 1 44% !important; min-width: 130px !important; }
      .subpage-glass-box, .news-card-master { padding: 16px 14px !important; }
      .news-header-top { flex-direction: column !important; align-items: flex-start !important; gap: 8px !important; }
      .table-responsive, .ranking-table-wrap { overflow-x: auto !important; -webkit-overflow-scrolling: touch; }
      .vanguard-split-grid, .split-showcase-grid { display: block !important; }
      .vanguard-split-grid > *, .split-showcase-grid > * { width: 100% !important; margin-bottom: 18px !important; }
    }
  </style>
</head>

<body>

<!-- TOP STICKY NAVBAR -->
<nav class="navbar navbar-default navbar-fixed-top modern-navbar">
  <div class="container">
    <div class="navbar-header">
      <button type="button" class="navbar-toggle collapsed" data-toggle="collapse" data-target="#dravaryn-nav" aria-expanded="false">
        <span class="sr-only">Menu</span>
        <span class="icon-bar"></span>
        <span class="icon-bar"></span>
        <span class="icon-bar"></span>
      </button>
      
      <a class="brand-wrapper" href="site.php">
        <img src="img/logo_dravaryn.png" alt="MU Dravaryn" class="brand-logo-img">
        <div class="brand-text-wrap">
          <span class="brand-name">MU <span>DRAVARYN</span></span>
          <span class="brand-sub">Season 6 Episode 3</span>
        </div>
      </a>
    </div>

    <div class="collapse navbar-collapse" id="dravaryn-nav">
      <ul class="nav navbar-nav nav-links-center">
        <li class="<?=$page=='home'?'active':'';?>"><a href="site.php">INÍCIO</a></li>
        <li class="<?=$page=='painel'?'active':'';?>">
          <a href="<?=$is_logged?'site.php?p=painel':'#';?>" <?=$is_logged?'':'data-toggle="modal" data-target="#loginModal"';?> style="color:var(--gold-light); font-weight:700;">
            <i class="fa fa-dashboard text-gold"></i> PAINEL
          </a>
        </li>
        <li class="<?=(in_array($page, ['loja', 'shop']))?'active':'';?>">
          <a href="site.php?p=loja" style="color:#52e591; font-weight:700;">
            <i class="fa fa-shopping-cart" style="color:#52e591;"></i> WEBSHOP
          </a>
        </li>

        <li class="dropdown <?=(in_array($page, ['info', 'ranking', 'comandos', 'dicas', 'eventos', 'guilds', 'contato', 'suporte', 'guia', 'mercado']))?'active':'';?>">
          <a href="#" class="dropdown-toggle" data-toggle="dropdown" role="button" aria-haspopup="true" aria-expanded="false">
            O JOGO <span class="caret"></span>
          </a>
          <ul class="dropdown-menu">
            <li><a href="site.php?p=guia"><i class="fa fa-book text-gold"></i> Guia &amp; Drops (DB)</a></li>
            <li><a href="site.php?p=mercado"><i class="fa fa-handshake-o text-gold"></i> Mercado (Offline)</a></li>
            <li><a href="site.php?p=ranking"><i class="fa fa-trophy text-gold"></i> Rankings Oficiais</a></li>
            <li><a href="site.php?p=info"><i class="fa fa-info-circle text-gold"></i> Informações do Servidor</a></li>
            <li><a href="site.php?p=comandos"><i class="fa fa-terminal text-gold"></i> Comandos In-Game</a></li>
            <li><a href="site.php?p=eventos"><i class="fa fa-clock-o text-gold"></i> Horários dos Eventos</a></li>
            <li><a href="site.php?p=guilds"><i class="fa fa-shield text-gold"></i> Guildas &amp; Alianças</a></li>
            <li><a href="site.php?p=dicas"><i class="fa fa-lightbulb-o text-gold"></i> Dicas para Iniciantes</a></li>
            <li role="separator" class="divider"></li>
            <li><a href="site.php?p=contato"><i class="fa fa-life-ring text-gold"></i> Suporte &amp; Atendimento</a></li>
          </ul>
        </li>

        <li class="<?=$page=='download'?'active':'';?>"><a href="site.php?p=download"><i class="fa fa-download text-gold"></i> DOWNLOAD</a></li>
        <li class="<?=$page=='voz'?'active':'';?>"><a href="site.php?p=voz" style="color:#52e591;font-weight:700;"><i class="fa fa-microphone"></i> VOZ</a></li>
        <li class="<?=(in_array($page, ['apoiar', 'doar']))?'active':'';?>"><a href="site.php?p=apoiar" style="color:#fda4af;font-weight:800;"><i class="fa fa-heart" style="color:#f43f5e;"></i> APOIAR</a></li>
        <?php if ($is_admin_session): ?>
          <li class="<?=$page=='admin'?'active':'';?>"><a href="site.php?p=admin" style="color:var(--gold-light); font-weight:800;"><i class="fa fa-cogs text-gold"></i> ADMIN</a></li>
        <?php endif; ?>
      </ul>

      <div class="nav navbar-nav navbar-right nav-auth-actions">
        <?php if ($is_logged): ?>
          <div class="dropdown">
            <button class="btn btn-user-pill dropdown-toggle" type="button" data-toggle="dropdown">
              <img src="<?=$user_avatar;?>" class="user-pill-avatar" alt="Avatar">
              <span class="user-pill-name"><?=$user_login;?></span>
              <span class="caret"></span>
            </button>
            <ul class="dropdown-menu dropdown-menu-right luxury-dropdown">
              <li class="dropdown-header text-gold font-cinzel"><i class="fa fa-user-circle"></i> Conta: <?=strtoupper($user_login);?></li>
              <li role="separator" class="divider"></li>
              <li><a href="site.php?p=painel"><i class="fa fa-dashboard text-gold"></i> Painel do Jogador</a></li>
              <li><a href="site.php?p=loja"><i class="fa fa-shopping-cart text-gold"></i> Loja de Itens / WebShop</a></li>
              <li><a href="site.php?p=apoiar"><i class="fa fa-heart" style="color:#f43f5e;"></i> Apoiar o Servidor</a></li>
              <?php if ($is_admin_session): ?>
                <li><a href="site.php?p=admin" style="color:var(--gold-primary); font-weight:700;"><i class="fa fa-cogs text-gold"></i> Painel de Administração</a></li>
              <?php endif; ?>
              <li role="separator" class="divider"></li>
              <li><a href="logar.php?deslogar=ok" class="text-danger"><i class="fa fa-sign-out"></i> Desconectar</a></li>
            </ul>
          </div>
        <?php else: ?>
          <button type="button" class="btn btn-nav-login" data-toggle="modal" data-target="#loginModal">
            <i class="fa fa-lock"></i> ENTRAR
          </button>
          <a href="site.php?p=cadastro" class="btn btn-nav-register">
            <i class="fa fa-user-plus"></i> JOGAR GRÁTIS
          </a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</nav>

<!-- LOGIN MODAL -->
<div class="modal fade" id="loginModal" tabindex="-1" role="dialog" aria-labelledby="loginModalLabel">
  <div class="modal-dialog modal-sm" role="document">
    <div class="modal-content modal-glass">
      <div class="modal-header">
        <button type="button" class="close text-gold" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
        <h4 class="modal-title" id="loginModalLabel"><i class="fa fa-shield text-gold"></i> ACESSO À CONTA</h4>
      </div>
      <form action="logar.php" method="post">
        <div class="modal-body">
          <?php if (isset($_GET['login_error'])): ?>
            <div class="alert alert-danger" style="background:rgba(239,85,119,0.2);border:1px solid #ef5577;color:#fff;border-radius:6px;padding:10px 14px;margin-bottom:15px;font-size:13px;">
              <i class="fa fa-exclamation-triangle"></i>
              <?php if ($_GET['login_error'] == 'blocked'): ?>
                Esta conta está bloqueada pela administração!
              <?php else: ?>
                Usuário ou senha incorretos! Verifique seus dados.
              <?php endif; ?>
            </div>
          <?php endif; ?>

          <div class="form-group">
            <label class="control-label text-gold">Login / Conta:</label>
            <input type="text" name="login" class="form-control luxury-input" placeholder="Digite seu usuário" value="<?=isset($_GET['login_user']) ? htmlspecialchars($_GET['login_user']) : '';?>" required>
          </div>
          <div class="form-group">
            <label class="control-label text-gold">Senha:</label>
            <input type="password" name="oldpwd" class="form-control luxury-input" placeholder="Digite sua senha" required>
          </div>
        </div>
        <div class="modal-footer">
          <button type="submit" class="btn btn-nav-register btn-block" style="padding:12px;font-size:14px;">ENTRAR NO PAINEL</button>
          <div style="text-align:center;margin-top:12px;">
            <a href="site.php?p=cadastro" class="text-gold-light" style="font-size:12px;">Ainda não tem conta? Cadastre-se grátis</a>
          </div>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- ONLINE PLAYERS MODAL -->
<div class="modal fade" id="onlinePlayersModal" tabindex="-1" role="dialog" aria-labelledby="onlinePlayersModalLabel">
  <div class="modal-dialog" role="document">
    <div class="modal-content modal-glass">
      <div class="modal-header">
        <button type="button" class="close text-gold" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
        <h4 class="modal-title" id="onlinePlayersModalLabel">
          <i class="fa fa-signal" style="color:#52e591;"></i>
          JOGADORES ONLINE AGORA (<span style="color:#52e591;"><?=$server_on;?></span>)
        </h4>
      </div>
      <div class="modal-body">
        <?php if (empty($online_details)): ?>
          <p style="text-align:center;color:#94a3b8;padding:18px 0;margin:0;">
            <?php if ($server_online): ?>
              Nenhum jogador conectado no momento. Seja o primeiro a entrar em Dravaryn!
            <?php else: ?>
              Servidor temporariamente offline ou em manutenção.
            <?php endif; ?>
          </p>
        <?php else: ?>
          <div class="table-responsive" style="margin:0;">
            <table class="vanguard-table" style="margin:0;">
              <thead>
                <tr>
                  <th>PERSONAGEM</th>
                  <th>CLASSE</th>
                  <th style="text-align:center;">NÍVEL</th>
                  <th style="text-align:center;">RESETS</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($online_details as $op): ?>
                  <tr>
                    <td>
                      <span style="display:inline-block;width:8px;height:8px;border-radius:50%;background:#52e591;box-shadow:0 0 6px #52e591;margin-right:8px;"></span>
                      <strong style="color:#fff;"><?=htmlspecialchars($op['Name'], ENT_QUOTES, 'UTF-8');?></strong>
                    </td>
                    <td><span class="class-badge"><?=get_mu_class_name($op['Class']);?></span></td>
                    <td style="text-align:center;font-weight:700;color:var(--gold-light);"><?=(int)$op['cLevel'];?></td>
                    <td style="text-align:center;font-weight:800;color:#52e591;"><?=(int)$op['ResetCount'];?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
      <div class="modal-footer" style="display:flex;justify-content:space-between;align-items:center;">
        <span style="font-size:12px;color:#94a3b8;"><i class="fa fa-refresh text-gold"></i> Sincronizado em tempo real com OpenMU</span>
        <button type="button" class="btn btn-nav-login" data-dismiss="modal">Fechar</button>
      </div>
    </div>
  </div>
</div>

<?php if ($page == 'home'): ?>

<!-- MONUMENTAL HERO SHOWCASE (VANGUARD ARTWORK) -->
<header class="vanguard-hero">
  <div class="vanguard-hero-overlay"></div>
  <div class="vanguard-hero-radial"></div>

  <div class="vanguard-hero-container">
    <div class="hero-season-badge" style="border-color:rgba(82,229,145,0.55);color:#52e591;">
      <span class="pulse-dot"></span> 🏆 20 ANOS ONLINE • 100% GRÁTIS • SEM VIP • CHAT DE VOZ
    </div>

    <!-- Centered Majestic Logo -->
    <img src="img/logo_dravaryn.png" alt="MU Dravaryn Season 6" class="hero-main-logo">

    <h1 class="hero-epic-title">
      MU ONLINE <span class="text-gradient-gold">100% GRÁTIS</span> — SEM VIP
    </h1>

    <p class="hero-epic-desc">
      Aqui ninguém compra força com dinheiro real! Conquiste <strong>WCoins, Goblin Points, Sets, Asas e Itens Top 100% jogando</strong>, com PvP equilibrado, <strong>Chat de Voz integrado</strong> e <strong>Castle Siege</strong> semanal!
    </p>

    <!-- CTAs -->
    <div class="hero-cta-wrapper">
      <a href="site.php?p=cadastro" class="btn-cta-gold">
        <i class="fa fa-user-plus fa-lg"></i>
        <div>
          <span>CRIAR CONTA GRÁTIS</span>
          <span class="btn-cta-sub">Registro rápido • 100% Grátis</span>
        </div>
      </a>

      <a href="site.php?p=download" class="btn-cta-blue">
        <i class="fa fa-download fa-lg"></i>
        <div>
          <span>BAIXAR CLIENTE HD</span>
          <span class="btn-cta-sub">Instalador Completo • 1.2 GB</span>
        </div>
      </a>

      <a href="<?=$is_logged?'site.php?p=painel':'#';?>" <?=$is_logged?'':'data-toggle="modal" data-target="#loginModal"';?> class="btn-cta-gold" style="background: linear-gradient(135deg, rgba(20,29,51,0.95) 0%, rgba(30,41,59,0.95) 100%); border-color: rgba(212,175,55,0.7);">
        <i class="fa fa-dashboard fa-lg text-gold"></i>
        <div>
          <span class="text-gold">PAINEL DO JOGADOR</span>
          <span class="btn-cta-sub">Resets, Pontos & Chars</span>
        </div>
      </a>

      <a href="site.php?p=loja" class="btn-cta-blue" style="background: linear-gradient(135deg, rgba(16,24,40,0.95) 0%, rgba(20,83,45,0.8) 100%); border-color: rgba(82,229,145,0.7);">
        <i class="fa fa-shopping-cart fa-lg" style="color:#52e591;"></i>
        <div>
          <span style="color:#52e591;">LOJA DE ITENS</span>
          <span class="btn-cta-sub">VIP, Asas, Armas & Jóias</span>
        </div>
      </a>
    </div>

    <!-- Docked Tactical HUD Bar -->
    <div class="tactical-hud-dock">
      <div class="hud-item">
        <span class="pulse-dot" style="<?=$server_online ? '' : 'background:#ef4444;box-shadow:0 0 8px #ef4444;animation:none;';?>"></span>
        <span>SERVIDOR: <strong class="<?=$server_online ? 'text-green' : 'text-danger';?>"><?=$server_online ? 'ONLINE' : 'OFFLINE';?></strong></span>
      </div>
      <div class="hud-item">
        <i class="fa fa-users"></i>
        <span><strong><?=$acr2;?></strong> Contas</span>
      </div>
      <div class="hud-item">
        <i class="fa fa-shield"></i>
        <span><strong><?=$acr3;?></strong> Heróis</span>
      </div>
      <div class="hud-item" style="cursor:pointer;" data-toggle="modal" data-target="#onlinePlayersModal" title="Clique para ver quem está online agora">
        <i class="fa fa-signal"></i>
        <span><strong class="text-green"><?=$server_on;?></strong> <?=$server_on === 1 ? 'Jogador Online' : 'Jogadores Online';?></span>
      </div>
      <div class="hud-item">
        <i class="fa fa-bolt"></i>
        <span><strong>50x</strong> Geral (Master 30x)</span>
      </div>
      <div class="hud-item">
        <i class="fa fa-diamond"></i>
        <span><strong>40%</strong> Drop (0,5% Jóias)</span>
      </div>
      <div class="hud-item">
        <i class="fa fa-fort-awesome"></i>
        <span><strong>Siege:</strong> Dom 20h</span>
      </div>
    </div>

  </div>
</header>

<!-- 5 SHINY CLASSIC ACTION BANNERS -->
<section class="action-banners-section">
  <div class="container">
    <div class="action-banners-grid">
      <a href="site.php?p=ranking&tipo=diario" class="action-banner-card">
        <img src="img/topdiario.png" alt="Top Diário">
      </a>
      <a href="site.php?p=ranking&tipo=semanal" class="action-banner-card">
        <img src="img/topsemanal.png" alt="Top Semanal">
      </a>
      <a href="site.php?p=ranking&tipo=mensal" class="action-banner-card">
        <img src="img/topmensal.png" alt="Top Mensal">
      </a>
      <a href="site.php?p=ranking&tipo=pvp" class="action-banner-card">
        <img src="img/reipvp.png" alt="Rei do PvP">
      </a>
      <a href="site.php?p=ranking&tipo=castle" class="action-banner-card">
        <img src="img/castlesiege.png" alt="Castle Siege">
      </a>
    </div>
  </div>
</section>

<?php else: ?>

<!-- SUBPAGE SLEEK HERO BANNER -->
<header class="subpage-hero-banner">
  <div class="container">
    <div class="subpage-breadcrumb">
      <a href="site.php"><i class="fa fa-home"></i> INÍCIO</a>
      <span class="sep">/</span>
      <span class="current"><?=$page_meta['short'];?></span>
    </div>
    <h1 class="subpage-title"><?=$page_meta['title'];?></h1>
    <p class="subpage-desc"><?=$page_meta['desc'];?></p>
  </div>
</header>

<?php endif; ?>

<!-- MAIN CONTENT AREA -->
<main class="main-body-container">
  <div class="container">

    <?php if ($page == 'home'): ?>

      <!-- DESTAQUE HOME: COMO GANHAR MOEDAS GRÁTIS (100% FREE-TO-PLAY) -->
      <section style="max-width:1280px; margin:24px auto 34px; padding:0 18px;">
        <div class="subpage-glass-box" style="border:1px solid rgba(82,229,145,0.45); background:linear-gradient(135deg, rgba(12,24,42,0.94) 0%, rgba(15,36,34,0.92) 100%); padding:26px 24px; border-radius:14px;">
          <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:14px; margin-bottom:18px;">
            <div style="display:flex; align-items:center; gap:14px;">
              <div style="width:52px; height:52px; border-radius:12px; background:rgba(82,229,145,0.16); border:1px solid #52e591; display:flex; align-items:center; justify-content:center; font-size:24px; color:#52e591; flex-shrink:0;">
                <i class="fa fa-coins fa-gift"></i>
              </div>
              <div>
                <span style="display:inline-block; background:rgba(82,229,145,0.18); color:#52e591; border:1px solid rgba(82,229,145,0.45); font-size:11px; font-weight:800; padding:3px 10px; border-radius:20px; letter-spacing:1px; margin-bottom:6px;">
                  100% FREE-TO-PLAY • SEM VIP • ZERO PAY-TO-WIN
                </span>
                <h3 class="font-cinzel" style="margin:0; font-size:22px; font-weight:800; color:#fff;">
                  COMO GANHAR <span style="color:#ffd700;">MOEDAS GRÁTIS</span> NO MU DRAVARYN
                </h3>
                <p style="margin:4px 0 0; color:#cbd5e1; font-size:13.5px;">
                  Aqui você conquista <strong>WCoins</strong> e <strong>Goblin Points</strong> 100% de graça jogando para trocar por Sets, Armas, Asas e Jóias no WebShop!
                </p>
              </div>
            </div>
            <div style="display:flex; gap:10px; flex-wrap:wrap;">
              <a href="site.php?p=painel#recompensas" class="btn btn-cta-gold" style="padding:10px 18px; font-size:13px; font-weight:800;">
                <i class="fa fa-gift"></i> RESGATAR NO PAINEL
              </a>
              <a href="site.php?p=loja" class="btn btn-nav-login" style="padding:10px 18px; font-size:13px; font-weight:700;">
                <i class="fa fa-shopping-bag"></i> VER WEBSHOP
              </a>
            </div>
          </div>

          <div class="row">
            <div class="col-md-3 col-sm-6" style="margin-bottom:12px;">
              <div style="background:rgba(0,0,0,0.4); border:1px solid rgba(82,229,145,0.35); border-radius:10px; padding:16px; text-align:center; height:100%;">
                <div style="font-size:22px; color:#52e591; margin-bottom:6px;"><i class="fa fa-refresh"></i></div>
                <div style="font-size:19px; font-weight:800; color:#52e591;">+25 WC / +10 GP</div>
                <div style="font-size:13px; font-weight:700; color:#fff; margin-top:4px;">A cada Reset</div>
                <div style="font-size:12px; color:#94a3b8; margin-top:4px;">Faça seu Reset no jogo ou Painel e receba moedas na hora.</div>
              </div>
            </div>
            <div class="col-md-3 col-sm-6" style="margin-bottom:12px;">
              <div style="background:rgba(0,0,0,0.4); border:1px solid rgba(212,175,55,0.4); border-radius:10px; padding:16px; text-align:center; height:100%;">
                <div style="font-size:22px; color:#ffd700; margin-bottom:6px;"><i class="fa fa-trophy"></i></div>
                <div style="font-size:19px; font-weight:800; color:#ffd700;">+500 WC / +150 GP</div>
                <div style="font-size:13px; font-weight:700; color:#fff; margin-top:4px;">Por Master Reset</div>
                <div style="font-size:12px; color:#94a3b8; margin-top:4px;">Evolua seu personagem ao máximo e ganhe grandes prêmios.</div>
              </div>
            </div>
            <div class="col-md-3 col-sm-6" style="margin-bottom:12px;">
              <div style="background:rgba(0,0,0,0.4); border:1px solid rgba(56,189,248,0.4); border-radius:10px; padding:16px; text-align:center; height:100%;">
                <div style="font-size:22px; color:#38bdf8; margin-bottom:6px;"><i class="fa fa-calendar-check-o"></i></div>
                <div style="font-size:19px; font-weight:800; color:#38bdf8;">+30 a +60 WC</div>
                <div style="font-size:13px; font-weight:700; color:#fff; margin-top:4px;">Check-in Diário (+15 GP)</div>
                <div style="font-size:12px; color:#94a3b8; margin-top:4px;">Entre no Painel todo dia para coletar seu bônus diário grátis.</div>
              </div>
            </div>
            <div class="col-md-3 col-sm-6" style="margin-bottom:12px;">
              <div style="background:rgba(0,0,0,0.4); border:1px solid rgba(244,63,94,0.4); border-radius:10px; padding:16px; text-align:center; height:100%;">
                <div style="font-size:22px; color:#fb7185; margin-bottom:6px;"><i class="fa fa-star"></i></div>
                <div style="font-size:19px; font-weight:800; color:#fb7185;">+11.200 WC</div>
                <div style="font-size:13px; font-weight:700; color:#fff; margin-top:4px;">Marcos &amp; Missões</div>
                <div style="font-size:12px; color:#94a3b8; margin-top:4px;">Lv 100, 150, 200, 250, 400, 1º Reset e missões diárias/semanais!</div>
              </div>
            </div>
          </div>
        </div>
      </section>

      <!-- VANGUARD SPLIT SHOWCASE (3D ARCHANGEL + LIVE OPENMU RANKINGS) -->
      <section class="vanguard-split-section">
        <div class="row" style="display:flex;align-items:center;flex-wrap:wrap;">
          
          <!-- LEFT: 3D Archangel Gladiator Render -->
          <div class="col-md-5 col-sm-12">
            <div class="char-showcase-wrapper">
              <img src="img/gladiator.png" alt="Gladiator Archangel" class="char-showcase-img">
              <div class="char-pedestal"></div>
            </div>
          </div>

          <!-- RIGHT: Live OpenMU Database Rankings -->
          <div class="col-md-7 col-sm-12">
            <div class="vanguard-panel-glass">
              <div class="section-vanguard-header">
                <h3><i class="fa fa-trophy text-gold"></i> TOP JOGADORES <span>EM TEMPO REAL</span></h3>
                <p>Classificação ao vivo sincronizada com o banco de dados oficial OpenMU</p>
              </div>

              <div class="table-responsive">
                <table class="vanguard-table">
                  <thead>
                    <tr>
                      <th style="width:40px;">#</th>
                      <th>PERSONAGEM</th>
                      <th>CLASSE</th>
                      <th style="text-align:center;">NÍVEL</th>
                      <th style="text-align:center;">RESETS</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php if (empty($top_characters)): ?>
                      <tr>
                        <td colspan="5" style="text-align:center;color:#94a3b8;padding:24px;">
                          Nenhum jogador no ranking ainda — seja o primeiro a conquistar o topo!
                        </td>
                      </tr>
                    <?php else: ?>
                    <?php 
                    $rank = 1;
                    foreach ($top_characters as $c): 
                      $badge_class = $rank == 1 ? 'rank-badge-1' : ($rank == 2 ? 'rank-badge-2' : ($rank == 3 ? 'rank-badge-3' : ''));
                      $class_name  = get_mu_class_name(isset($c['Class']) ? $c['Class'] : 0);
                    ?>
                      <tr>
                        <td>
                          <?php if ($badge_class): ?>
                            <span class="<?=$badge_class;?>"><?=$rank;?></span>
                          <?php else: ?>
                            <span style="color:#7d8c9e;font-weight:700;"><?=$rank;?></span>
                          <?php endif; ?>
                        </td>
                        <td>
                          <strong style="color:#fff;font-size:15px;"><?=htmlspecialchars($c['Name'], ENT_QUOTES, 'UTF-8');?></strong>
                          <?php if (isset($online_lookup[strtolower(trim($c['Name']))])): ?>
                            <span style="display:inline-block;margin-left:6px;padding:1px 6px;font-size:10px;font-weight:800;border-radius:10px;background:rgba(82,229,145,0.18);color:#52e591;border:1px solid rgba(82,229,145,0.45);vertical-align:middle;">ON</span>
                          <?php endif; ?>
                        </td>
                        <td>
                          <span class="class-badge"><?=$class_name;?></span>
                        </td>
                        <td style="text-align:center;font-weight:700;color:var(--gold-light);">
                          <?=$c['cLevel'];?>
                        </td>
                        <td style="text-align:center;font-weight:800;color:#52e591;">
                          <?=$c['ResetCount'];?>
                        </td>
                      </tr>
                    <?php 
                      $rank++;
                    endforeach; 
                    ?>
                    <?php endif; ?>
                  </tbody>
                </table>
              </div>

              <a href="site.php?p=ranking" class="btn-view-all-ranking">
                <i class="fa fa-list"></i> VER RANKING COMPLETO (TODAS AS CLASSES)
              </a>
            </div>
          </div>

        </div>
      </section>

      <!-- HALL OF FAME (MELHORES DO SERVIDOR - 7 CLASSES + GUILDA) -->
      <section class="hof-section">
        <div class="section-vanguard-header" style="text-align:center;">
          <h3><i class="fa fa-star text-gold"></i> HALL DA FAMA <span>DRAVARYN</span></h3>
          <p>Os maiores guerreiros consagrados de cada linhagem no continente</p>
        </div>

        <div class="hof-cards-grid">
          <?php foreach ($hof_list as $hof): ?>
            <div class="hof-card-item">
              <div class="hof-card-title"><?=$hof['role'];?></div>
              <img src="<?=$hof['img'];?>" alt="<?=$hof['role'];?>" class="hof-avatar-circle">
              <div class="hof-char-name" title="<?=$hof['name'];?>"><?=$hof['name'];?></div>
            </div>
          <?php endforeach; ?>
        </div>
      </section>

      <!-- SERVER FEATURES (VANGUARD 6 CARDS) -->
      <section class="features-section">
        <div class="section-vanguard-header" style="text-align:center;">
          <h3><i class="fa fa-shield text-gold"></i> POR QUE JOGAR NO <span>MU DRAVARYN</span>?</h3>
          <p>Construído por jogadores veteranos para entregar a melhor experiência MMORPG do Brasil</p>
        </div>

        <div class="features-grid">
          <div class="feature-card">
            <div class="feature-icon-box"><i class="fa fa-diamond"></i></div>
            <h4>Economia 100% Valorizada</h4>
            <p>Jóias (Bless, Soul, Chaos, Life) e itens raros têm valor real no mercado de trocas. Sem vendas de itens apelativos em webshop!</p>
          </div>

          <div class="feature-card">
            <div class="feature-icon-box"><i class="fa fa-crosshairs"></i></div>
            <h4>PvP Calibrado & Dinâmico</h4>
            <p>Fórmulas de dano, defesa, SD Ratio e combos ajustadas milimetricamente para garantir batalhas equilibradas entre todas as 7 classes.</p>
          </div>

          <div class="feature-card">
            <div class="feature-icon-box"><i class="fa fa-lock"></i></div>
            <h4>Anti-Hack Ativo 24/7</h4>
            <p>Sistema de segurança com proteção em tempo real no cliente e no servidor contra speedhack, dupes e modificações de memória.</p>
          </div>

          <div class="feature-card">
            <div class="feature-icon-box"><i class="fa fa-fire"></i></div>
            <h4>Invasões & Bosses Épicos</h4>
            <p>Kundun em Kalima 7, Selupan em Raklion, Medusa em Peace Swamp e Invasões de Dourados a cada 2 horas com recompensas nobres.</p>
          </div>

          <div class="feature-card">
            <div class="feature-icon-box"><i class="fa fa-fort-awesome"></i></div>
            <h4>Guerra Castle Siege Semanal</h4>
            <p>A mais disputada batalha de alianças todo domingo às 20h00 pelo controle soberano de Valley of Loren e da Land of Trials.</p>
          </div>

          <div class="feature-card">
            <div class="feature-icon-box"><i class="fa fa-comments"></i></div>
            <h4>Comunidade & Suporte Ativo</h4>
            <p>Suporte ágil diretamente pelo site e e-mail oficial, equipe dedicada e eventos especiais todos os fins de semana.</p>
          </div>
        </div>
      </section>

      <!-- OFFICIAL NEWS MODULE -->
      <section class="news-section">
        <div class="news-card-master">
          <div class="news-header-top">
            <div style="display:flex;align-items:center;gap:12px;">
              <span class="news-badge">LANÇAMENTO OFICIAL</span>
              <h4 style="margin:0;color:#fff;font-family:var(--font-heading);font-size:18px;">Grande Abertura MU Dravaryn Season 6 Ep. 3</h4>
            </div>
            <div class="news-date"><i class="fa fa-calendar text-gold"></i> <?=date('d/m/Y');?></div>
          </div>

          <div class="news-body-content">
            <p>É com imensa honra que abrimos oficialmente os portais de <strong>MU Dravaryn Season 6 Episode 3</strong>!</p>
            <p>O servidor foi desenvolvido durante meses para resgatar a autêntica essência e nostalgia do MU Online clássico, aliando estabilidade moderna, taxas equilibradas e uma economia forte:</p>
            
            <div class="row" style="margin:20px 0;">
              <div class="col-md-4 col-sm-6" style="margin-bottom:10px;">
                <i class="fa fa-check text-gold"></i> <strong>Experiência:</strong> 50x Geral (Master 30x)
              </div>
              <div class="col-md-4 col-sm-6" style="margin-bottom:10px;">
                <i class="fa fa-check text-gold"></i> <strong>Drop Rate:</strong> 20% com jóias valorizadas
              </div>
              <div class="col-md-4 col-sm-6" style="margin-bottom:10px;">
                <i class="fa fa-check text-gold"></i> <strong>Spots:</strong> 1.399 spots balanceados
              </div>
              <div class="col-md-4 col-sm-6" style="margin-bottom:10px;">
                <i class="fa fa-check text-gold"></i> <strong>Bug Bless:</strong> OFF (100% Desativado)
              </div>
              <div class="col-md-4 col-sm-6" style="margin-bottom:10px;">
                <i class="fa fa-check text-gold"></i> <strong>Castle Siege:</strong> Todo domingo às 20h00
              </div>
              <div class="col-md-4 col-sm-6" style="margin-bottom:10px;">
                <i class="fa fa-check text-gold"></i> <strong>100% Free-to-Play:</strong> Sem VIP — todos em igualdade!
              </div>
            </div>

            <p>Cadastre sua conta agora e baixe o cliente completo para iniciar sua jornada rumo ao topo de Dravaryn!</p>
          </div>

          <div style="border-top:1px solid rgba(255,255,255,0.08);padding-top:15px;margin-top:20px;display:flex;justify-content:space-between;align-items:center;font-size:13px;color:#94a3b8;">
            <span>Publicado por: <strong class="text-gold">Administração Dravaryn</strong></span>
            <span><i class="fa fa-shield text-gold"></i> Servidor 100% Seguro & Protegido</span>
          </div>
        </div>
      </section>

    <?php elseif ($page == 'cadastro'): ?>

      <!-- CADASTRO NATIVO -->
      <section class="subpage-container">
        <div class="subpage-glass-box">
          <div class="section-vanguard-header">
            <h3><i class="fa fa-user-plus text-gold"></i> CRIAR <span>NOVA CONTA</span></h3>
            <p>Cadastre-se gratuitamente e jogue 100% Free-to-Play (sem VIP)!</p>
          </div>

          <?php if (!empty($reg_error)): ?>
            <div class="alert alert-danger" style="background: rgba(239,68,68,0.25); border: 1px solid #ef4444; color: #fff; font-size: 15px; margin-bottom: 25px; padding: 15px; border-radius: 6px;">
              <i class="fa fa-exclamation-circle" style="color: #ef4444; margin-right: 8px;"></i> <?=$reg_error;?>
            </div>
          <?php endif; ?>

          <form action="site.php?p=cadastro" method="post" class="form-horizontal" style="max-width:700px;margin:30px auto 0;">
            <input type="hidden" name="action_register" value="1">
            <div class="form-group">
              <label class="col-sm-4 control-label text-gold">Login da Conta:</label>
              <div class="col-sm-8">
                <input type="text" class="form-control luxury-input" name="ps_loginname" maxlength="10" placeholder="4 a 10 letras/números" required>
              </div>
            </div>

            <div class="form-group">
              <label class="col-sm-4 control-label text-gold">Nome Completo:</label>
              <div class="col-sm-8">
                <input type="text" class="form-control luxury-input" name="ps_name" maxlength="50" placeholder="Seu nome completo" required>
              </div>
            </div>

            <div class="form-group">
              <label class="col-sm-4 control-label text-gold">E-mail Válido:</label>
              <div class="col-sm-8">
                <input type="email" class="form-control luxury-input" name="ps_email" maxlength="50" placeholder="seu-email@dominio.com" required>
              </div>
            </div>

            <div class="form-group">
              <label class="col-sm-4 control-label text-gold">Confirmar E-mail:</label>
              <div class="col-sm-8">
                <input type="email" class="form-control luxury-input" name="ps_email2" maxlength="50" placeholder="Confirme seu e-mail" required>
              </div>
            </div>

            <div class="form-group">
              <label class="col-sm-4 control-label text-gold">Senha de Acesso:</label>
              <div class="col-sm-8">
                <input type="password" class="form-control luxury-input" name="ps_password" maxlength="20" placeholder="Crie uma senha forte" required>
              </div>
            </div>

            <div class="form-group">
              <label class="col-sm-4 control-label text-gold">Confirmar Senha:</label>
              <div class="col-sm-8">
                <input type="password" class="form-control luxury-input" name="ps_re_password" maxlength="20" placeholder="Repita sua senha" required>
              </div>
            </div>

            <div class="form-group" style="margin-top:30px;">
              <div class="col-sm-offset-4 col-sm-8">
                <button type="submit" class="btn btn-cta-gold btn-block">
                  <i class="fa fa-check-circle"></i> CONCLUIR CADASTRO
                </button>
              </div>
            </div>
          </form>
        </div>
      </section>

    <?php elseif ($page == 'download'): ?>

      <!-- DOWNLOAD NATIVO -->
      <section class="subpage-container">
        <div class="subpage-glass-box">
          <div class="section-vanguard-header">
            <h3><i class="fa fa-download text-gold"></i> DOWNLOAD <span>DO CLIENTE</span></h3>
            <p>Baixe o instalador completo e entre no jogo em poucos minutos</p>
          </div>

          <div class="row" style="margin-top:30px;">
            <div class="col-md-6 col-sm-12" style="margin-bottom:25px;">
              <div style="background:rgba(10,27,48,0.7);border:1px solid var(--border-gold);border-radius:10px;padding:25px;text-align:center;">
                <i class="fa fa-file-archive-o fa-3x text-gold" style="margin-bottom:15px;"></i>
                <h4 style="font-family:var(--font-heading);color:#fff;margin:0 0 10px;">CLIENTE COMPLETO COM SOM HD</h4>
                <p style="color:#94a3b8;font-size:13px;margin-bottom:20px;">Cliente Completo Oficial • Multi-Contas + Chat de Voz + Anti-Hack</p>
                <div style="display:flex;flex-direction:column;gap:10px;">
                  <a href="https://drive.google.com/file/d/1Jz80R0sz-Qz54dRd4fJvE4q8DiDUKFo0/view?usp=sharing" target="_blank" rel="noopener" class="btn-cta-gold" style="justify-content:center;">
                    <i class="fa fa-cloud-download"></i> DOWNLOAD VIA GOOGLE DRIVE
                  </a>
                  <a href="https://mega.nz/file/AlBzWYZR#18pkqu28N8o7F8RW-YtMz_Q5ISeeVcDgeTsbduAdETU" target="_blank" rel="noopener" class="btn-cta-blue" style="justify-content:center;">
                    <i class="fa fa-cloud-download"></i> DOWNLOAD VIA MEGA.NZ
                  </a>
                  <a href="https://www.mediafire.com/file/mlwbt8y2p2o3vek/Mu-dravaryn.zip/file" target="_blank" rel="noopener" class="btn-cta-blue" style="justify-content:center;">
                    <i class="fa fa-cloud-download"></i> DOWNLOAD VIA MEDIAFIRE
                  </a>
                </div>
              </div>
            </div>

            <div class="col-md-6 col-sm-12">
              <div style="background:rgba(10,27,48,0.7);border:1px solid var(--border-gold);border-radius:10px;padding:25px;">
                <h4 style="font-family:var(--font-heading);color:#fff;margin:0 0 15px;"><i class="fa fa-desktop text-gold"></i> REQUISITOS DE SISTEMA</h4>
                <table class="table" style="color:#cbd5e1;font-size:13px;">
                  <tr><th>Sistema:</th><td>Windows 7 / 8 / 10 / 11 (64-bit)</td></tr>
                  <tr><th>Processador:</th><td>Intel Core i3 ou superior</td></tr>
                  <tr><th>Memória RAM:</th><td>4 GB de RAM</td></tr>
                  <tr><th>Placa de Vídeo:</th><td>GeForce 8600GT / Radeon HD ou superior</td></tr>
                  <tr><th>Espaço em Disco:</th><td>3 GB livres</td></tr>
                  <tr><th>DirectX:</th><td>DirectX 9.0c ou mais recente</td></tr>
                </table>
              </div>
            </div>
          </div>
        </div>
      </section>

    <?php elseif ($page == 'voz'): ?>

      <!-- CHAT DE VOZ NATIVO -->
      <section class="subpage-container" style="padding: 20px 0 60px;">
        <?php include("voz_app.php"); ?>
      </section>

    <?php elseif ($page == 'guia'): ?>

      <!-- GUIA & BANCO DE DADOS -->
      <?php include("guia.php"); ?>

    <?php elseif ($page == 'mercado'): ?>

      <!-- MERCADO DA COMUNIDADE -->
      <?php include("mercado.php"); ?>

    <?php elseif ($page == 'info'): ?>

      <!-- INFORMAÇÕES NATIVAS -->
      <section class="subpage-container">
        <div class="subpage-glass-box">
          <div class="section-vanguard-header">
            <h3><i class="fa fa-info-circle text-gold"></i> INFORMAÇÕES <span>DO SERVIDOR</span></h3>
            <p>Configurações técnicas oficiais do MU Dravaryn Season 6 Episode 3 (sincronizadas com o OpenMU)</p>
          </div>

          <div class="row" style="margin-top:25px;">
            <div class="col-md-6">
              <table class="table" style="color:#cbd5e1;font-size:14px;">
                <tr><th class="text-gold">Versão:</th><td>Season 6 Episode 3 Clássico</td></tr>
                <tr><th class="text-gold">Experiência Geral:</th><td>50x</td></tr>
                <tr><th class="text-gold">Experiência Master:</th><td>30x</td></tr>
                <tr><th class="text-gold">Drop Geral / Jóias:</th><td>40% Comum · 0,5% Jóias · 0,1% Exc</td></tr>
                <tr><th class="text-gold">Drop Quest / Magias:</th><td>2,5% Quest 2ª classe · 1,5% Magias Lv 45–85</td></tr>
                <tr><th class="text-gold">Poções (Stack):</th><td><strong>Até 255 unidades</strong> por slot (HP/MP/SD/Complex)</td></tr>
                <tr><th class="text-gold">Buff da Elfa (NPC):</th><td><strong>Até Nível 400</strong> (duração de 60 minutos)</td></tr>
                <tr><th class="text-gold">Bug Bless:</th><td><span class="text-danger">OFF (100% Desativado)</span></td></tr>
                <tr><th class="text-gold">Level Máximo:</th><td>400 + 200 Master Level</td></tr>
                <tr><th class="text-gold">Pontos por Nível:</th><td>DK/DW/ELF/SUM = 5 | MG/DL/RF = 7</td></tr>
              </table>
            </div>

            <div class="col-md-6">
              <table class="table" style="color:#cbd5e1;font-size:14px;">
                <tr><th class="text-gold">Level de Reset:</th><td><strong>Nível 400</strong> (retorna ao Nível 10 em Lorencia)</td></tr>
                <tr><th class="text-gold">Pontos por Reset:</th><td><strong>1.500 × nº de resets</strong> (substitui pontos)</td></tr>
                <tr><th class="text-gold">Atributos / Magias:</th><td>Atributos zerados · <strong>Magias mantidas!</strong></td></tr>
                <tr><th class="text-gold">Limite / Master Reset:</th><td>Sem limite de resets · Master Reset em breve</td></tr>
                <tr><th class="text-gold">Custo do Reset:</th><td>Progressivo simbólico em Zen (por nº de resets)</td></tr>
                <tr><th class="text-gold">Spots Intermediários:</th><td>Lost Tower, Atlans, Aida e Tarkan reforçados (respawn ≤ 10s)</td></tr>
                <tr><th class="text-gold">Magias nos NPCs:</th><td>Evil Spirit, Twisting Slash, Penetration, Death Stab e mais</td></tr>
                <tr><th class="text-gold">Eventos Automáticos:</th><td>BC / DS / CC / Invasões a cada 4h · Happy Hour +50% EXP</td></tr>
              </table>
            </div>
          </div>
          <div style="text-align:center;margin-top:20px;display:flex;justify-content:center;gap:12px;flex-wrap:wrap;">
            <a href="site.php?p=guia" class="btn btn-cta-gold" style="padding:10px 22px;font-size:13px;"><i class="fa fa-book"></i> ABRIR GUIA COMPLETO DE DROPS &amp; MAGIAS</a>
            <a href="site.php?p=mercado" class="btn btn-nav-login" style="padding:10px 22px;font-size:13px;"><i class="fa fa-handshake-o"></i> IR AO MERCADO DA COMUNIDADE</a>
          </div>
        </div>
      </section>

    <?php elseif ($page == 'painel'): ?>

      <!-- PAINEL DO JOGADOR NATIVO -->
      <section class="subpage-container" style="padding: 20px 0 60px;">
        <?php include("painel_jogador.php"); ?>
      </section>

    <?php elseif ($page == 'loja' || $page == 'shop'): ?>

      <!-- WEBSHOP NATIVO -->
      <section class="subpage-container" style="padding: 20px 0 60px;">
        <?php include("shop_loja.php"); ?>
      </section>

    <?php elseif ($page == 'apoiar' || $page == 'doar'): ?>

      <!-- PÁGINA DE DOAÇÕES VOLUNTÁRIAS & TRANSPARÊNCIA -->
      <section class="subpage-container" style="padding: 20px 0 60px;">
        <?php include("apoiar.php"); ?>
      </section>

    <?php elseif ($page == 'admin'): ?>

      <!-- PAINEL DE ADMINISTRAÇÃO NATIVO -->
      <section class="subpage-container" style="padding: 20px 0 60px;">
        <?php include("painel_admin.php"); ?>
      </section>

    <?php elseif ($page == 'ranking'): ?>

      <?php
        $rank_type = isset($_GET['tipo']) ? strtolower(trim($_GET['tipo'])) : 'resets';
        $rank_class = isset($_GET['classe']) ? (int)$_GET['classe'] : -1;

        $where_clauses = ['"AccountID" NOT LIKE \'bot%\'', '"Name" NOT IN (SELECT "Name" FROM data."Character" WHERE "CharacterStatus" >= 8)'];
        if ($rank_class >= 0) {
            switch ($rank_class) {
                case 0:  $where_clauses[] = '"Class" IN (0, 1, 2, 3)'; break;
                case 16: $where_clauses[] = '"Class" IN (16, 17, 18)'; break;
                case 32: $where_clauses[] = '"Class" IN (32, 33, 34)'; break;
                case 48: $where_clauses[] = '"Class" IN (48, 50)'; break;
                case 64: $where_clauses[] = '"Class" IN (64, 66)'; break;
                case 80: $where_clauses[] = '"Class" IN (80, 81, 82)'; break;
                case 96: $where_clauses[] = '"Class" IN (96, 98)'; break;
            }
        }

        $order_by = '"ResetCount" DESC, "cLevel" DESC';
        if ($rank_type === 'level') {
            $order_by = '"cLevel" DESC, "ResetCount" DESC';
        } elseif ($rank_type === 'mresets') {
            $order_by = '"ResetCount" DESC, "cLevel" DESC';
        }

        $where_sql = !empty($where_clauses) ? 'WHERE ' . implode(' AND ', $where_clauses) : '';
        $full_rank_query = "SELECT \"Name\", \"cLevel\", \"ResetCount\", \"Class\", 0 as mresets FROM public.character $where_sql ORDER BY $order_by LIMIT 50";
        $rank_exec = @mssql_query($full_rank_query);
        $rank_list = [];
        if ($rank_exec) {
            while ($row = @mssql_fetch_assoc($rank_exec)) {
                $rank_list[] = $row;
            }
        }
        if (empty($rank_list)) {
            $rank_list = $top_characters;
        }
      ?>

      <!-- RANKING NATIVO COMPLETO -->
      <section class="subpage-container" style="padding: 20px 0 60px;">
        <div class="subpage-glass-box">
          <div class="section-vanguard-header">
            <h3><i class="fa fa-trophy text-gold"></i> CLASSIFICAÇÃO <span>OFICIAL DE HERÓIS</span></h3>
            <p>Dados ao vivo sincronizados diretamente com o banco de dados oficial OpenMU</p>
          </div>

          <!-- Ranking Filter Tabs -->
          <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:15px;margin:25px 0;padding-bottom:20px;border-bottom:1px solid rgba(212,175,55,0.25);">
            <div style="display:flex;gap:8px;flex-wrap:wrap;">
              <a href="site.php?p=ranking&tipo=resets<?=$rank_class>=0?'&classe='.$rank_class:'';?>" class="btn <?=$rank_type=='resets'?'btn-cta-gold':'btn-nav-login';?>" style="padding:8px 16px;font-size:12px;">
                <i class="fa fa-star"></i> TOP RESETS
              </a>
              <a href="site.php?p=ranking&tipo=mresets<?=$rank_class>=0?'&classe='.$rank_class:'';?>" class="btn <?=$rank_type=='mresets'?'btn-cta-gold':'btn-nav-login';?>" style="padding:8px 16px;font-size:12px;">
                <i class="fa fa-bolt"></i> MASTER RESETS
              </a>
              <a href="site.php?p=ranking&tipo=level<?=$rank_class>=0?'&classe='.$rank_class:'';?>" class="btn <?=$rank_type=='level'?'btn-cta-gold':'btn-nav-login';?>" style="padding:8px 16px;font-size:12px;">
                <i class="fa fa-arrow-up"></i> TOP NÍVEL
              </a>
              <a href="site.php?p=ranking&tipo=diario" class="btn <?=$rank_type=='diario'?'btn-cta-gold':'btn-nav-login';?>" style="padding:8px 16px;font-size:12px;">
                <i class="fa fa-clock-o"></i> TOP DIÁRIO
              </a>
              <a href="site.php?p=ranking&tipo=semanal" class="btn <?=$rank_type=='semanal'?'btn-cta-gold':'btn-nav-login';?>" style="padding:8px 16px;font-size:12px;">
                <i class="fa fa-calendar"></i> TOP SEMANAL
              </a>
            </div>

            <form action="site.php" method="get" style="display:flex;align-items:center;gap:8px;">
              <input type="hidden" name="p" value="ranking">
              <input type="hidden" name="tipo" value="<?=$rank_type;?>">
              <select name="classe" class="form-control luxury-input" onchange="this.form.submit()" style="height:38px;padding:6px 12px;font-size:12px;width:180px;">
                <option value="-1">Todas as Classes</option>
                <option value="0"  <?=$rank_class===0?'selected':'';?>>Dark Wizard / GM</option>
                <option value="16" <?=$rank_class===16?'selected':'';?>>Dark Knight / BM</option>
                <option value="32" <?=$rank_class===32?'selected':'';?>>Fairy Elf / High Elf</option>
                <option value="48" <?=$rank_class===48?'selected':'';?>>Magic Gladiator / DM</option>
                <option value="64" <?=$rank_class===64?'selected':'';?>>Dark Lord / LE</option>
                <option value="80" <?=$rank_class===80?'selected':'';?>>Summoner / Dimension</option>
                <option value="96" <?=$rank_class===96?'selected':'';?>>Rage Fighter / Fist</option>
              </select>
            </form>
          </div>

          <!-- Table -->
          <div class="table-responsive">
            <table class="vanguard-table">
              <thead>
                <tr>
                  <th style="width:50px;">POS</th>
                  <th>PERSONAGEM</th>
                  <th>CLASSE</th>
                  <th style="text-align:center;">NÍVEL</th>
                  <th style="text-align:center;">RESETS</th>
                  <th style="text-align:center;">M. RESETS</th>
                </tr>
              </thead>
              <tbody>
                <?php 
                $pos = 1;
                foreach ($rank_list as $row): 
                  $badge_cls = $pos == 1 ? 'rank-badge-1' : ($pos == 2 ? 'rank-badge-2' : ($pos == 3 ? 'rank-badge-3' : ''));
                  $c_name = get_mu_class_name(isset($row['Class']) ? $row['Class'] : 0);
                  $mr = isset($row['mresets']) ? $row['mresets'] : (isset($row['MasterResets']) ? $row['MasterResets'] : 0);
                ?>
                  <tr>
                    <td>
                      <?php if ($badge_cls): ?>
                        <span class="<?=$badge_cls;?>"><?=$pos;?></span>
                      <?php else: ?>
                        <span style="color:#7d8c9e;font-weight:700;"><?=$pos;?></span>
                      <?php endif; ?>
                    </td>
                    <td>
                      <strong style="color:#fff;font-size:15px;"><?=htmlspecialchars($row['Name'], ENT_QUOTES, 'UTF-8');?></strong>
                      <?php if (isset($online_lookup[strtolower(trim($row['Name']))])): ?>
                        <span style="display:inline-block;margin-left:6px;padding:1px 6px;font-size:10px;font-weight:800;border-radius:10px;background:rgba(82,229,145,0.18);color:#52e591;border:1px solid rgba(82,229,145,0.45);vertical-align:middle;">ON</span>
                      <?php endif; ?>
                    </td>
                    <td>
                      <span class="class-badge"><?=$c_name;?></span>
                    </td>
                    <td style="text-align:center;font-weight:700;color:var(--gold-light);">
                      <?=$row['cLevel'];?>
                    </td>
                    <td style="text-align:center;font-weight:800;color:#52e591;">
                      <?=$row['ResetCount'];?>
                    </td>
                    <td style="text-align:center;font-weight:700;color:#38bdf8;">
                      <?=$mr;?>
                    </td>
                  </tr>
                <?php 
                  $pos++;
                endforeach; 
                ?>
              </tbody>
            </table>
          </div>

        </div>
      </section>

    <?php elseif ($page == 'comandos'): ?>

      <!-- COMANDOS NATIVOS -->
      <section class="subpage-container" style="padding: 20px 0 60px;">
        <div class="subpage-glass-box">
          <div class="section-vanguard-header">
            <h3><i class="fa fa-terminal text-gold"></i> COMANDOS <span>IN-GAME</span></h3>
            <p>Lista oficial de comandos disponíveis dentro do servidor MU Dravaryn</p>
          </div>

          <div class="row" style="margin-top: 25px; display: flex; flex-wrap: wrap;">
            <div class="col-md-6 col-sm-12" style="margin-bottom: 25px;">
              <div style="background: rgba(10, 20, 35, 0.75); border: 1px solid var(--border-gold); border-radius: 10px; padding: 22px;">
                <h4 style="font-family: var(--font-heading); color: #fff; margin: 0 0 15px; border-bottom: 1px solid rgba(212,175,55,0.25); padding-bottom: 10px;">
                  <i class="fa fa-bolt text-gold"></i> EVOLUÇÃO & RESETS
                </h4>
                <table class="table" style="color: #cbd5e1; font-size: 13.5px; margin: 0;">
                  <tr>
                    <td style="width: 155px;"><code style="background:rgba(212,175,55,0.15);color:var(--gold-light);font-size:13px;padding:3px 8px;border:1px solid rgba(212,175,55,0.3);border-radius:4px;">/reset</code></td>
                    <td>Reseta o personagem no Level 400 conforme as regras do servidor.</td>
                  </tr>
                  <tr>
                    <td><code style="background:rgba(212,175,55,0.15);color:var(--gold-light);font-size:13px;padding:3px 8px;border:1px solid rgba(212,175,55,0.3);border-radius:4px;">/resetinfo</code></td>
                    <td>Mostra no chat os requisitos atuais e informações para realizar o Reset.</td>
                  </tr>
                  <tr>
                    <td><code style="background:rgba(212,175,55,0.15);color:var(--gold-light);font-size:13px;padding:3px 8px;border:1px solid rgba(212,175,55,0.3);border-radius:4px;">/resetstats</code></td>
                    <td>Redistribui todos os pontos de atributos do personagem.</td>
                  </tr>
                  <tr>
                    <td><code style="background:rgba(212,175,55,0.15);color:var(--gold-light);font-size:13px;padding:3px 8px;border:1px solid rgba(212,175,55,0.3);border-radius:4px;">/offlevel</code></td>
                    <td>Ativa o up offline (continua upando mesmo após fechar o jogo).</td>
                  </tr>
                  <tr>
                    <td><code style="background:rgba(212,175,55,0.15);color:var(--gold-light);font-size:13px;padding:3px 8px;border:1px solid rgba(212,175,55,0.3);border-radius:4px;">/pkclear</code></td>
                    <td>Limpa o status de PK (Assassino) do personagem instantaneamente.</td>
                  </tr>
                </table>
              </div>
            </div>

            <div class="col-md-6 col-sm-12" style="margin-bottom: 25px;">
              <div style="background: rgba(10, 20, 35, 0.75); border: 1px solid var(--border-gold); border-radius: 10px; padding: 22px;">
                <h4 style="font-family: var(--font-heading); color: #fff; margin: 0 0 15px; border-bottom: 1px solid rgba(212,175,55,0.25); padding-bottom: 10px;">
                  <i class="fa fa-plus-circle text-gold"></i> ADICIONAR ATRIBUTOS
                </h4>
                <table class="table" style="color: #cbd5e1; font-size: 13.5px; margin: 0;">
                  <tr>
                    <td style="width: 165px;"><code style="background:rgba(82,229,145,0.15);color:#52e591;font-size:13px;padding:3px 8px;border:1px solid rgba(82,229,145,0.3);border-radius:4px;">/addstr &lt;pontos&gt;</code></td>
                    <td>Adiciona pontos em Força (Strength). Ex: <code>/addstr 500</code></td>
                  </tr>
                  <tr>
                    <td><code style="background:rgba(82,229,145,0.15);color:#52e591;font-size:13px;padding:3px 8px;border:1px solid rgba(82,229,145,0.3);border-radius:4px;">/addagi &lt;pontos&gt;</code></td>
                    <td>Adiciona pontos em Agilidade (Agility). Ex: <code>/addagi 500</code></td>
                  </tr>
                  <tr>
                    <td><code style="background:rgba(82,229,145,0.15);color:#52e591;font-size:13px;padding:3px 8px;border:1px solid rgba(82,229,145,0.3);border-radius:4px;">/addvit &lt;pontos&gt;</code></td>
                    <td>Adiciona pontos em Vitalidade (Vitality). Ex: <code>/addvit 500</code></td>
                  </tr>
                  <tr>
                    <td><code style="background:rgba(82,229,145,0.15);color:#52e591;font-size:13px;padding:3px 8px;border:1px solid rgba(82,229,145,0.3);border-radius:4px;">/addene &lt;pontos&gt;</code></td>
                    <td>Adiciona pontos em Energia (Energy). Ex: <code>/addene 500</code></td>
                  </tr>
                  <tr>
                    <td><code style="background:rgba(82,229,145,0.15);color:#52e591;font-size:13px;padding:3px 8px;border:1px solid rgba(82,229,145,0.3);border-radius:4px;">/addcmd &lt;pontos&gt;</code></td>
                    <td>Adiciona pontos em Comando (Apenas Dark Lord). Ex: <code>/addcmd 500</code></td>
                  </tr>
                </table>
              </div>
            </div>
          </div>

          <div style="background: rgba(10, 20, 35, 0.75); border: 1px solid var(--border-gold); border-radius: 10px; padding: 22px; margin-top: 10px;">
            <h4 style="font-family: var(--font-heading); color: #fff; margin: 0 0 15px; border-bottom: 1px solid rgba(212,175,55,0.25); padding-bottom: 10px;">
              <i class="fa fa-cubes text-gold"></i> UTILITÁRIOS, CHAT &amp; GUILDAS (100% GRÁTIS)
            </h4>
            <div class="row">
              <div class="col-md-4 col-sm-6" style="margin-bottom: 15px;">
                <code style="background:rgba(0,180,255,0.15);color:#38bdf8;font-size:13px;padding:3px 8px;border:1px solid rgba(0,180,255,0.3);border-radius:4px;">/post &lt;mensagem&gt;</code>
                <p style="color:#94a3b8;font-size:13px;margin-top:6px;">Envia mensagem global no chat para todos os jogadores do servidor.</p>
              </div>
              <div class="col-md-4 col-sm-6" style="margin-bottom: 15px;">
                <code style="background:rgba(0,180,255,0.15);color:#38bdf8;font-size:13px;padding:3px 8px;border:1px solid rgba(0,180,255,0.3);border-radius:4px;">/openware</code>
                <p style="color:#94a3b8;font-size:13px;margin-top:6px;">Abre o seu Baú (Warehouse) remotamente de qualquer lugar.</p>
              </div>
              <div class="col-md-4 col-sm-6" style="margin-bottom: 15px;">
                <code style="background:rgba(0,180,255,0.15);color:#38bdf8;font-size:13px;padding:3px 8px;border:1px solid rgba(0,180,255,0.3);border-radius:4px;">/npc &lt;id&gt;</code>
                <p style="color:#94a3b8;font-size:13px;margin-top:6px;">Abre a loja de um NPC remotamente para comprar poções e suprimentos.</p>
              </div>
              <div class="col-md-4 col-sm-6" style="margin-bottom: 15px;">
                <code style="background:rgba(0,180,255,0.15);color:#38bdf8;font-size:13px;padding:3px 8px;border:1px solid rgba(0,180,255,0.3);border-radius:4px;">/move &lt;mapa&gt;</code>
                <p style="color:#94a3b8;font-size:13px;margin-top:6px;">Teleporta o personagem para o mapa desejado (Ex: <code>/move Arena</code>).</p>
              </div>
              <div class="col-md-4 col-sm-6" style="margin-bottom: 15px;">
                <code style="background:rgba(0,180,255,0.15);color:#38bdf8;font-size:13px;padding:3px 8px;border:1px solid rgba(0,180,255,0.3);border-radius:4px;">/clearinv</code>
                <p style="color:#94a3b8;font-size:13px;margin-top:6px;">Limpa o inventário (pede confirmação em 10s para evitar acidentes).</p>
              </div>
              <div class="col-md-4 col-sm-6" style="margin-bottom: 15px;">
                <code style="background:rgba(0,180,255,0.15);color:#38bdf8;font-size:13px;padding:3px 8px;border:1px solid rgba(0,180,255,0.3);border-radius:4px;">/war &lt;guild&gt; · /battlesoccer &lt;guild&gt;</code>
                <p style="color:#94a3b8;font-size:13px;margin-top:6px;">Desafia uma guilda rival para Guild War ou Battle Soccer em Arena.</p>
              </div>
            </div>
          </div>

        </div>
      </section>

    <?php elseif ($page == 'eventos'): ?>

      <!-- HORÁRIOS DOS EVENTOS NATIVO -->
      <section class="subpage-container" style="padding: 20px 0 60px;">
        <div class="subpage-glass-box">
          <div class="section-vanguard-header">
            <h3><i class="fa fa-clock-o text-gold"></i> HORÁRIOS DOS <span>EVENTOS</span></h3>
            <p>Cronograma oficial e automático de todos os eventos e invasões de MU Dravaryn</p>
          </div>

          <div class="row" style="margin-top: 25px; display: flex; flex-wrap: wrap;">
            <div class="col-md-4 col-sm-6" style="margin-bottom: 20px;">
              <div class="event-card-box">
                <div class="event-card-header">
                  <span class="event-badge-time">A CADA 4 HORAS</span>
                  <h4><i class="fa fa-fort-awesome text-gold"></i> Blood Castle (1 a 8)</h4>
                </div>
                <p class="event-desc">Atravesse a ponte, destrua os portões do castelo e devolva a arma sagrada ao Arcanjo.</p>
                <div class="event-info-line"><strong>Horários (Brasília):</strong> 02:00 · 06:00 · 10:00 · 14:00 · 18:00 · 22:00</div>
                <div class="event-reward-line"><strong>Recompensas:</strong> Chaos Box + Jóias nobres + EXP</div>
              </div>
            </div>

            <div class="col-md-4 col-sm-6" style="margin-bottom: 20px;">
              <div class="event-card-box">
                <div class="event-card-header">
                  <span class="event-badge-time">A CADA 4 HORAS</span>
                  <h4><i class="fa fa-fire text-gold"></i> Devil Square (1 a 7)</h4>
                </div>
                <p class="event-desc">Sobreviva às hordas de monstros por 20 minutos com bônus de experiência acelerada e drops.</p>
                <div class="event-info-line"><strong>Horários (Brasília):</strong> 01:00 · 05:00 · 09:00 · 13:00 · 17:00 · 21:00</div>
                <div class="event-reward-line"><strong>Recompensas:</strong> EXP Acelerada + Drop de Jóias</div>
              </div>
            </div>

            <div class="col-md-4 col-sm-6" style="margin-bottom: 20px;">
              <div class="event-card-box">
                <div class="event-card-header">
                  <span class="event-badge-time">A CADA 4 HORAS</span>
                  <h4><i class="fa fa-shield text-gold"></i> Chaos Castle (1 a 7)</h4>
                </div>
                <p class="event-desc">Arena de sobrevivência total sem aliados. O último guerreiro de pé leva a premiação.</p>
                <div class="event-info-line"><strong>Horários (Brasília):</strong> 03:00 · 07:00 · 11:00 · 15:00 · 19:00 · 23:00</div>
                <div class="event-reward-line"><strong>Recompensas:</strong> Itens Ancient + Jóias</div>
              </div>
            </div>

            <div class="col-md-4 col-sm-6" style="margin-bottom: 20px;">
              <div class="event-card-box">
                <div class="event-card-header">
                  <span class="event-badge-time">A CADA 4 HORAS</span>
                  <h4><i class="fa fa-diamond text-gold"></i> Golden Invasion</h4>
                </div>
                <p class="event-desc">Invasão de monstros dourados (Golden Dragon, Titan, Lizard King, Tantalos) pelos mapas clássicos.</p>
                <div class="event-info-line"><strong>Horários (Brasília):</strong> 01:30 · 05:30 · 09:30 · 13:30 · 17:30 · 21:30</div>
                <div class="event-reward-line"><strong>Recompensas:</strong> Box of Kundun +1 a +5</div>
              </div>
            </div>

            <div class="col-md-4 col-sm-6" style="margin-bottom: 20px;">
              <div class="event-card-box">
                <div class="event-card-header">
                  <span class="event-badge-time">A CADA 4 HORAS</span>
                  <h4><i class="fa fa-fire" style="color:#f43f5e;"></i> Red Dragon Invasion</h4>
                </div>
                <p class="event-desc">5 Dragões Vermelhos invadem Lorencia, Noria e Devias durante 30 minutos com ótimo drop.</p>
                <div class="event-info-line"><strong>Horários (Brasília):</strong> 02:30 · 06:30 · 10:30 · 14:30 · 18:30 · 22:30</div>
                <div class="event-reward-line"><strong>Recompensas:</strong> Jóias &amp; Itens Excelentes</div>
              </div>
            </div>

            <div class="col-md-4 col-sm-6" style="margin-bottom: 20px;">
              <div class="event-card-box">
                <div class="event-card-header">
                  <span class="event-badge-time">A CADA 4 HORAS</span>
                  <h4><i class="fa fa-magic text-gold"></i> White Wizard</h4>
                </div>
                <p class="event-desc">O Mago Branco e seu exército de Orcs marcham sobre Lorencia, Noria ou Devias.</p>
                <div class="event-info-line"><strong>Horários (Brasília):</strong> 03:30 · 07:30 · 11:30 · 15:30 · 19:30 · 23:30</div>
                <div class="event-reward-line"><strong>Recompensas:</strong> Wizard's Ring (+10% Dano) + Bless</div>
              </div>
            </div>

            <div class="col-md-4 col-sm-6" style="margin-bottom: 20px;">
              <div class="event-card-box" style="border-color: rgba(82,229,145,0.55);">
                <div class="event-card-header">
                  <span class="event-badge-time" style="background:#52e591;color:#081018;">+50% EXP (1 HORA)</span>
                  <h4><i class="fa fa-bolt" style="color:#52e591;"></i> Happy Hour</h4>
                </div>
                <p class="event-desc">Bônus automático de 1.5x de Experiência em todo o servidor durante 60 minutos!</p>
                <div class="event-info-line"><strong>Horários (Brasília):</strong> 03:05 · 09:05 · 15:05 · 21:05</div>
                <div class="event-reward-line"><strong>Recompensa:</strong> +50% EXP em todos os mapas</div>
              </div>
            </div>

            <div class="col-md-4 col-sm-6" style="margin-bottom: 20px;">
              <div class="event-card-box">
                <div class="event-card-header">
                  <span class="event-badge-time">A CADA 8 HORAS</span>
                  <h4><i class="fa fa-cogs text-gold"></i> Kanturu / Crywolf / Raklion</h4>
                </div>
                <p class="event-desc">Refinery Tower (Maya/Nightmare) às 00:00, 08:00 e 16:00 · Crywolf às 17:30 · Selupan a cada 12h.</p>
                <div class="event-info-line"><strong>Extras:</strong> Doppelganger &amp; Imperial Guardian (2x EXP no Domingo)</div>
                <div class="event-reward-line"><strong>Recompensas:</strong> Gemstone, Itens Socket &amp; 380</div>
              </div>
            </div>

            <div class="col-md-4 col-sm-6" style="margin-bottom: 20px;">
              <div class="event-card-box" style="border-color: rgba(212,175,55,0.7); background: linear-gradient(145deg, rgba(30,20,10,0.95), rgba(15,10,5,0.95));">
                <div class="event-card-header">
                  <span class="event-badge-time" style="background:#d4af37;color:#000;">SEMANAL AUTOMÁTICO</span>
                  <h4><i class="fa fa-trophy text-gold"></i> Castle Siege</h4>
                </div>
                <p class="event-desc">A maior guerra de alianças pelo domínio da fortaleza de Valley of Loren e da Land of Trials.</p>
                <div class="event-info-line"><strong>Ciclo:</strong> Automático semanal (mínimo 5 membros na guilda)</div>
                <div class="event-reward-line"><strong>Recompensas:</strong> Land of Trials + Impostos do Servidor</div>
              </div>
            </div>
          </div>

        </div>
      </section>

    <?php elseif ($page == 'dicas'): ?>

      <!-- DICAS NATIVAS -->
      <section class="subpage-container" style="padding: 20px 0 60px;">
        <div class="subpage-glass-box">
          <div class="section-vanguard-header">
            <h3><i class="fa fa-lightbulb-o text-gold"></i> DICAS & GUIAS <span>PARA INICIANTES</span></h3>
            <p>Acelere sua evolução e domine os segredos do continente de Dravaryn</p>
          </div>

          <div class="row" style="margin-top: 25px; display: flex; flex-wrap: wrap;">
            <div class="col-md-6 col-sm-12" style="margin-bottom: 25px;">
              <div style="background: rgba(10,20,35,0.75); border: 1px solid var(--border-gold); border-radius: 10px; padding: 22px;">
                <h4 style="font-family: var(--font-heading); color: #fff; margin: 0 0 12px;"><i class="fa fa-map-marker text-gold"></i> ROTA RECOMENDADA DE SPOTS</h4>
                <p style="color: #cbd5e1; font-size: 13.5px; line-height: 1.7;">
                  Nosso servidor conta com <strong>1.399 spots balanceados</strong>. Siga este roteiro para subir de nível com máxima eficiência:
                </p>
                <ul style="color: #94a3b8; font-size: 13px; line-height: 1.8; padding-left: 20px;">
                  <li><strong class="text-gold">Nível 1 a 100:</strong> Lorencia / Noria (Aranhas e Golems) ou Elbeland.</li>
                  <li><strong class="text-gold">Nível 100 a 180:</strong> Devias 3, LostTower 1 e LostTower 7 (Shadows & Death Knights).</li>
                  <li><strong class="text-gold">Nível 180 a 250:</strong> Atlans 2/3 e Tarkan 1 (Mutants & Iron Wheel).</li>
                  <li><strong class="text-gold">Nível 250 a 330:</strong> Tarkan 2 (Zaikan), Aida 1 e Aida 2 (Hell Maine).</li>
                  <li><strong class="text-gold">Nível 330 a 400:</strong> Kanturu Relics, Karutan 1 e 2, Swamp of Peace.</li>
                </ul>
              </div>
            </div>

            <div class="col-md-6 col-sm-12" style="margin-bottom: 25px;">
              <div style="background: rgba(10,20,35,0.75); border: 1px solid var(--border-gold); border-radius: 10px; padding: 22px;">
                <h4 style="font-family: var(--font-heading); color: #fff; margin: 0 0 12px;"><i class="fa fa-diamond text-gold"></i> ECONOMIA & JOALHERIA</h4>
                <p style="color: #cbd5e1; font-size: 13.5px; line-height: 1.7;">
                  Em MU Dravaryn a economia é <strong>100% valorizada</strong>:
                </p>
                <ul style="color: #94a3b8; font-size: 13px; line-height: 1.8; padding-left: 20px;">
                  <li><strong class="text-gold">Bug Bless OFF:</strong> Jóias não são vendidas em NPC. Colete cada Bless, Soul e Chaos com sabedoria!</li>
                  <li><strong class="text-gold">Party com Bônus:</strong> Upar em grupo (Party com diferentes classes) concede bônus de EXP extra para todos.</li>
                  <li><strong class="text-gold">Chaos Machine:</strong> Use Jewel of Chaos e itens com Luck para aumentar as chances de sucesso de refino.</li>
                  <li><strong class="text-gold">Participe de Blood Castle:</strong> Excelente fonte de jóias e Chaos Boxes para negociar com outros jogadores.</li>
                </ul>
              </div>
            </div>
          </div>

        </div>
      </section>

    <?php elseif ($page == 'contato' || $page == 'suporte'): ?>

      <!-- SUPORTE & ATENDIMENTO NATIVO -->
      <section class="subpage-container" style="padding: 20px 0 60px;">
        <div class="subpage-glass-box">
          <div class="section-vanguard-header">
            <h3><i class="fa fa-life-ring text-gold"></i> CENTRAL DE <span>SUPORTE & ATENDIMENTO</span></h3>
            <p>Precisa de ajuda, dúvidas sobre doações ou suporte técnico? Estamos à disposição!</p>
          </div>

          <div class="alert alert-info" style="background: rgba(14, 28, 48, 0.85); border: 1px solid rgba(212, 175, 55, 0.35); color: #cbd5e1; border-radius: 8px; margin: 20px 0 30px; padding: 18px 22px;">
            <h5 style="color: var(--gold-light); font-weight: 700; margin: 0 0 8px 0; font-family: var(--font-heading); letter-spacing: 1px;">
              <i class="fa fa-shield"></i> DIRETRIZES DE SEGURANÇA AO JOGADOR
            </h5>
            <ul style="margin: 0; padding-left: 20px; font-size: 13px; line-height: 1.7;">
              <li>A equipe <strong>MU Dravaryn NUNCA solicita sua senha</strong> pessoal de jogo ou painel.</li>
              <li>Nunca informe seus dados para terceiros ou em links suspeitos que prometam itens gratuitos.</li>
              <li>Use exclusivamente o formulário abaixo para falar com a administração.</li>
            </ul>
          </div>

          <div style="background: rgba(10, 18, 30, 0.8); border: 1px solid rgba(255,255,255,0.08); border-radius: 10px; padding: 30px; max-width: 800px; margin: 0 auto;">
            <h4 style="font-family: var(--font-heading); color: #fff; margin: 0 0 20px; text-align: center;">
              <i class="fa fa-send text-gold"></i> ENVIE UMA MENSAGEM DIRETA À STAFF
            </h4>

            <?php
            if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['msg_enviada'])) {
                $s_nome = substr(trim(isset($_POST['nome']) ? $_POST['nome'] : ''), 0, 80);
                $s_login = substr(trim(isset($_POST['login']) ? $_POST['login'] : ''), 0, 60);
                $s_email = substr(trim(isset($_POST['email']) ? $_POST['email'] : ''), 0, 100);
                $s_assunto = substr(trim(isset($_POST['assunto']) ? $_POST['assunto'] : 'Geral'), 0, 80);
                $s_msg = substr(trim(isset($_POST['mensagem']) ? $_POST['mensagem'] : ''), 0, 2000);

                if ($s_nome !== '' && $s_email !== '' && $s_msg !== '') {
                    @mssql_query("CREATE TABLE IF NOT EXISTS public.dravaryn_support_tickets (
                        id SERIAL PRIMARY KEY,
                        player_name VARCHAR(80),
                        account_login VARCHAR(60),
                        reply_email VARCHAR(100),
                        subject VARCHAR(80),
                        message TEXT,
                        created_at TIMESTAMP DEFAULT NOW()
                    )");
                    $en = dravaryn_sql_esc($s_nome);
                    $el = dravaryn_sql_esc($s_login);
                    $ee = dravaryn_sql_esc($s_email);
                    $ea = dravaryn_sql_esc($s_assunto);
                    $em = dravaryn_sql_esc($s_msg);
                    @mssql_query("INSERT INTO public.dravaryn_support_tickets (player_name, account_login, reply_email, subject, message) VALUES ('$en', '$el', '$ee', '$ea', '$em')");

                    // Silent backend email forward (recipient email is NEVER exposed in HTML)
                    $support_to = getenv('SUPPORT_EMAIL') ?: 'appwillb@gmail.com';
                    $mail_subj = "[MU Dravaryn Suporte] " . $s_assunto . " - " . $s_nome;
                    $mail_body = "Personagem/Nome: $s_nome\nLogin: $s_login\nE-mail do Jogador: $s_email\nAssunto: $s_assunto\n\nMensagem:\n$s_msg\n";
                    $mail_hdrs = "From: MU Dravaryn <noreply@mudravaryn.com.br>\r\nReply-To: $s_email\r\nContent-Type: text/plain; charset=UTF-8\r\n";
                    @mail($support_to, $mail_subj, $mail_body, $mail_hdrs);
                }
            ?>
              <div class="alert alert-success" style="background: rgba(34,197,94,0.2); border: 1px solid #22c55e; color: #fff; font-size: 14px;">
                <i class="fa fa-check-circle"></i> Sua mensagem foi recebida com sucesso pela Administração! Responderemos no e-mail informado.
              </div>
            <?php } ?>

            <form action="site.php?p=contato" method="post">
              <input type="hidden" name="msg_enviada" value="1">
              <div class="row">
                <div class="col-md-6 form-group">
                  <label class="control-label text-gold">Seu Nome / Personagem:</label>
                  <input type="text" name="nome" class="form-control luxury-input" placeholder="Ex: GuerreiroDravaryn" required>
                </div>
                <div class="col-md-6 form-group">
                  <label class="control-label text-gold">Seu Login / Conta:</label>
                  <input type="text" name="login" class="form-control luxury-input" placeholder="Ex: login123" value="<?=$user_login;?>">
                </div>
              </div>
              <div class="row">
                <div class="col-md-6 form-group">
                  <label class="control-label text-gold">Seu E-mail para Resposta:</label>
                  <input type="email" name="email" class="form-control luxury-input" placeholder="seu-email@dominio.com" required>
                </div>
                <div class="col-md-6 form-group">
                  <label class="control-label text-gold">Assunto:</label>
                  <select name="assunto" class="form-control luxury-input" style="height:46px;">
                    <option value="Dúvida Geral">Dúvida Geral do Jogo</option>
                    <option value="Apoio / WCoins">Apoio ao Servidor / WCoins</option>
                    <option value="Problema Técnico">Problema Técnico / Conexão</option>
                    <option value="Recuperação de Conta">Recuperação de Conta</option>
                    <option value="Denúncia de Jogador">Denúncia de Jogador</option>
                    <option value="Outro">Outro Assunto</option>
                  </select>
                </div>
              </div>
              <div class="form-group">
                <label class="control-label text-gold">Mensagem detalhada:</label>
                <textarea name="mensagem" class="form-control luxury-input" rows="5" placeholder="Descreva sua solicitação com o máximo de detalhes possível..." required style="height:auto;"></textarea>
              </div>
              <div style="text-align:center;margin-top:20px;">
                <button type="submit" class="btn btn-cta-gold" style="padding: 12px 35px; font-size: 14px; border: none; cursor: pointer;">
                  <i class="fa fa-paper-plane"></i> ENVIAR MENSAGEM
                </button>
              </div>
            </form>
          </div>

        </div>
      </section>

    <?php elseif ($page == 'guilds'): ?>

      <?php
        $guilds_res = @mssql_query("SELECT g.\"G_Name\", g.\"G_Master\", g.\"G_Score\", (SELECT COUNT(*) FROM data.\"GuildMember\" gm WHERE gm.\"GuildId\" = g.\"Id\") as total_membros FROM data.\"Guild\" g ORDER BY g.\"G_Score\" DESC, total_membros DESC LIMIT 20");
        $guilds_list = [];
        if ($guilds_res) {
            while ($grow = @mssql_fetch_assoc($guilds_res)) {
                $guilds_list[] = $grow;
            }
        }
      ?>

      <!-- GUILDAS NATIVO -->
      <section class="subpage-container" style="padding: 20px 0 60px;">
        <div class="subpage-glass-box">
          <div class="section-vanguard-header">
            <h3><i class="fa fa-shield text-gold"></i> GUILDAS & <span>ALIANÇAS</span></h3>
            <p>As guildas mais respeitadas e influentes em disputa pelo continente de Dravaryn</p>
          </div>

          <div class="table-responsive" style="margin-top:25px;">
            <table class="vanguard-table">
              <thead>
                <tr>
                  <th style="width:50px;">POS</th>
                  <th>NOME DA GUILDA</th>
                  <th>GUILD MASTER</th>
                  <th style="text-align:center;">MEMBROS</th>
                  <th style="text-align:center;">PONTUAÇÃO</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($guilds_list)): ?>
                  <tr>
                    <td colspan="5" style="text-align:center;padding:30px;color:#94a3b8;">
                      Nenhuma guilda cadastrada no momento. Crie sua guilda in-game no NPC de Davias ou Lorencia!
                    </td>
                  </tr>
                <?php else: ?>
                  <?php 
                  $gpos = 1;
                  foreach ($guilds_list as $g): 
                    $gbadge = $gpos == 1 ? 'rank-badge-1' : ($gpos == 2 ? 'rank-badge-2' : ($gpos == 3 ? 'rank-badge-3' : ''));
                  ?>
                    <tr>
                      <td>
                        <?php if ($gbadge): ?>
                          <span class="<?=$gbadge;?>"><?=$gpos;?></span>
                        <?php else: ?>
                          <span style="color:#7d8c9e;font-weight:700;"><?=$gpos;?></span>
                        <?php endif; ?>
                      </td>
                      <td>
                        <strong style="color:var(--gold-light);font-size:15px;letter-spacing:1px;"><?=$g['G_Name'];?></strong>
                      </td>
                      <td>
                        <span style="color:#fff;font-weight:600;"><i class="fa fa-crown text-gold"></i> <?=$g['G_Master'];?></span>
                      </td>
                      <td style="text-align:center;font-weight:700;color:#38bdf8;">
                        <?=$g['total_membros'];?>
                      </td>
                      <td style="text-align:center;font-weight:800;color:#52e591;">
                        <?=$g['G_Score'];?>
                      </td>
                    </tr>
                  <?php 
                    $gpos++;
                  endforeach; 
                  ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </section>

    <?php else: ?>

      <!-- SUBPÁGINA GENÉRICA -->
      <section class="subpage-container" style="padding: 20px 0 60px;">
        <div class="subpage-glass-box text-center">
          <h3 style="color:#fff;font-family:var(--font-heading);"><i class="fa fa-info-circle text-gold"></i> PÁGINA NÃO ENCONTRADA</h3>
          <p style="color:#94a3b8;margin:15px auto 25px;max-width:500px;">A página solicitada não existe ou está temporariamente indisponível.</p>
          <a href="site.php" class="btn btn-cta-gold"><i class="fa fa-home"></i> VOLTAR AO INÍCIO</a>
        </div>
      </section>

    <?php endif; ?>

  </div>
</main>

<!-- VANGUARD LUXURY FOOTER -->
<footer class="vanguard-footer">
  <div class="container text-center">
    <img src="img/logo_dravaryn.png" alt="MU Dravaryn" class="footer-logo">
    <p style="margin:10px auto;max-width:650px;color:#94a3b8;">
      MU Dravaryn Season 6 Episode 3 é um servidor privado independente dedicado aos fãs clássicos de MMORPG. Todos os direitos reservados às respectivas marcas.
    </p>
    <p style="font-size:12px;color:#64748b;margin-top:15px;">
      &copy; <?=date('Y');?> MU Dravaryn • Desenvolvido com excelência AAA.
    </p>
  </div>
</footer>

<!-- Scripts -->
<script src="https://code.jquery.com/jquery-1.12.4.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@3.4.1/dist/js/bootstrap.min.js"></script>

<?php if (isset($_GET['login_error']) || isset($_GET['login'])): ?>
<script>
  $(document).ready(function() {
    $('#loginModal').modal('show');
  });
</script>
<?php endif; ?>

<?php if ($page == 'home' && !isset($_GET['login_error']) && !isset($_GET['login'])): ?>
<!-- POPUP 20 ANOS MU DRAVARYN (RESPONSIVO) -->
<style>
  #dravaryn20Overlay {
    position: fixed; inset: 0; z-index: 99999;
    background: rgba(5, 7, 14, 0.84);
    backdrop-filter: blur(6px);
    display: none; align-items: center; justify-content: center;
    padding: 16px;
    animation: drvFadeIn .25s ease-out;
  }
  #dravaryn20Overlay.open { display: flex; }
  @keyframes drvFadeIn { from { opacity: 0; } to { opacity: 1; } }
  .drv20-modal {
    position: relative; width: 100%; max-width: 720px; max-height: 92vh; overflow-y: auto;
    background: radial-gradient(circle at top center, rgba(212,175,55,0.16) 0%, #0d1220 55%, #080b14 100%);
    border: 1.5px solid rgba(212,175,55,0.6);
    border-radius: 16px;
    box-shadow: 0 24px 64px rgba(0,0,0,0.8), 0 0 36px rgba(212,175,55,0.15);
    padding: 28px 26px 24px;
    color: #e2e8f0;
  }
  .drv20-close {
    position: absolute; top: 14px; right: 14px;
    width: 34px; height: 34px; border-radius: 50%;
    background: rgba(255,255,255,0.08); border: 1px solid rgba(212,175,55,0.4);
    color: #ffd700; font-size: 18px; line-height: 1; cursor: pointer;
    display: flex; align-items: center; justify-content: center; transition: .15s;
  }
  .drv20-close:hover { background: rgba(212,175,55,0.25); color: #fff; }
  .drv20-badge {
    display: inline-flex; align-items: center; gap: 8px;
    background: rgba(212,175,55,0.16); border: 1px solid rgba(212,175,55,0.6);
    color: #ffd700; font-size: 11.5px; font-weight: 800; letter-spacing: 1.2px;
    padding: 5px 14px; border-radius: 24px; text-transform: uppercase;
  }
  .drv20-title {
    font-family: 'Cinzel', serif; font-size: 26px; font-weight: 900; color: #fff;
    margin: 14px 0 8px; line-height: 1.2;
  }
  .drv20-title span { color: #ffd700; }
  .drv20-sub { font-size: 14px; color: #cbd5e1; margin: 0 auto 20px; max-width: 560px; line-height: 1.5; }
  .drv20-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 12px; text-align: left; margin-bottom: 22px; }
  .drv20-item {
    background: rgba(15, 23, 42, 0.78); border: 1px solid rgba(255,255,255,0.09);
    border-radius: 10px; padding: 13px 14px; display: flex; gap: 12px; align-items: flex-start;
  }
  .drv20-item i { font-size: 20px; margin-top: 2px; flex-shrink: 0; }
  .drv20-item strong { display: block; color: #fff; font-size: 13.5px; margin-bottom: 3px; }
  .drv20-item span { display: block; color: #94a3b8; font-size: 12px; line-height: 1.4; }
  .drv20-actions { display: flex; flex-wrap: wrap; gap: 10px; justify-content: center; align-items: center; }
  .drv20-actions a, .drv20-actions button { min-width: 190px; justify-content: center; text-align: center; }
  @media (max-width: 640px) {
    .drv20-modal { padding: 22px 16px 18px; }
    .drv20-title { font-size: 20px; }
    .drv20-grid { grid-template-columns: 1fr; gap: 9px; }
    .drv20-actions a, .drv20-actions button { width: 100%; }
  }
</style>

<div id="dravaryn20Overlay" role="dialog" aria-modal="true" aria-labelledby="drv20Title">
  <div class="drv20-modal text-center">
    <button type="button" class="drv20-close" id="drv20CloseBtn" aria-label="Fechar">&times;</button>
    <div class="drv20-badge"><i class="fa fa-trophy"></i> 20 ANOS DE SERVIDOR ONLINE</div>
    <h2 id="drv20Title" class="drv20-title">MU <span>DRAVARYN</span> • NOVA ERA SEASON 6</h2>
    <p class="drv20-sub">
      Celebrando <strong>20 anos de tradição e estabilidade</strong> no MU Online — agora totalmente atualizado com recursos exclusivos e <strong>100% Grátis</strong>:
    </p>

    <div class="drv20-grid">
      <div class="drv20-item" style="border-color:rgba(82,229,145,0.4);">
        <i class="fa fa-microphone" style="color:#52e591;"></i>
        <div>
          <strong>Chat de Voz Integrado (Novidade!)</strong>
          <span>Converse em tempo real na Sala Geral, Sala exclusiva da Guilda ou Sala Privada com amigos — P2P sem lag!</span>
        </div>
      </div>
      <div class="drv20-item" style="border-color:rgba(212,175,55,0.4);">
        <i class="fa fa-gift" style="color:#ffd700;"></i>
        <div>
          <strong>100% Grátis • Sem VIP • Zero P2W</strong>
          <span>Ganhe WCoins e Goblin Points jogando (Resets, Master Resets, Check-in Diário e Conquistas) para usar no WebShop.</span>
        </div>
      </div>
      <div class="drv20-item">
        <i class="fa fa-desktop" style="color:#38bdf8;"></i>
        <div>
          <strong>Launcher Multi-Contas + Auto-Update</strong>
          <span>Abra várias contas em abas no mesmo Launcher, com cliente HD otimizado e Anti-Hack ativo.</span>
        </div>
      </div>
      <div class="drv20-item">
        <i class="fa fa-bolt" style="color:#fbbf24;"></i>
        <div>
          <strong>Hard Clássico (50x / 30x) &amp; Arena Aberta</strong>
          <span>Arena liberada com 27 spots, economia valorizada, PvP calibrado e sem Bug Bless.</span>
        </div>
      </div>
      <div class="drv20-item">
        <i class="fa fa-shield" style="color:#fb7185;"></i>
        <div>
          <strong>Castle Siege Semanal &amp; Eventos</strong>
          <span>Guerras épicas todo domingo às 20h00, Blood Castle, Devil Square, Chaos Castle e invasões diárias.</span>
        </div>
      </div>
      <div class="drv20-item">
        <i class="fa fa-history" style="color:#a78bfa;"></i>
        <div>
          <strong>20 Anos Online de Confiança</strong>
          <span>Infraestrutura dedicada 24h, banco protegido e equipe comprometida com diversão justa.</span>
        </div>
      </div>
    </div>

    <div class="drv20-actions">
      <a href="site.php?p=cadastro" class="btn btn-cta-gold" style="padding:11px 20px;font-weight:800;">
        <i class="fa fa-user-plus"></i> CRIAR CONTA GRÁTIS
      </a>
      <a href="site.php?p=download" class="btn btn-nav-login" style="padding:11px 20px;font-weight:700;">
        <i class="fa fa-download"></i> BAIXAR CLIENTE
      </a>
      <button type="button" id="drv20SkipBtn" class="btn" style="background:transparent;color:#94a3b8;border:1px solid rgba(255,255,255,0.14);padding:10px 18px;font-size:12.5px;">
        Entrar no Site
      </button>
    </div>
  </div>
</div>

<script>
(function() {
  var overlay = document.getElementById('dravaryn20Overlay');
  if (!overlay) return;
  function closeModal() {
    overlay.classList.remove('open');
    try { sessionStorage.setItem('dravaryn_20y_seen', '1'); } catch (e) {}
  }
  try {
    if (!sessionStorage.getItem('dravaryn_20y_seen')) {
      setTimeout(function() { overlay.classList.add('open'); }, 350);
    }
  } catch (e) {
    overlay.classList.add('open');
  }
  document.getElementById('drv20CloseBtn').addEventListener('click', closeModal);
  document.getElementById('drv20SkipBtn').addEventListener('click', closeModal);
  overlay.addEventListener('click', function(e) { if (e.target === overlay) closeModal(); });
  document.addEventListener('keydown', function(e) { if (e.key === 'Escape') closeModal(); });
})();
</script>
<?php endif; ?>

</body>
</html>
