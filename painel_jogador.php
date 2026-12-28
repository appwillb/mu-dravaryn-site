<?php
/**
 * MU Dravaryn - Official Modern Player Panel (Painel do Jogador)
 * Direct database integration with OpenMU PostgreSQL
 */

if (!defined('DRAVARYN_PORTAL')) {
    // If accessed directly, forward to site.php?p=painel
    header("Location: site.php?p=painel");
    exit();
}

require_once("inclu/dravaryn_f2p.php");
dravaryn_f2p_init_schema();

$feedback_msg = '';
$feedback_type = 'info';

if (!$is_logged) {
?>
    <div class="panel-auth-required text-center" style="padding: 50px 20px; background: rgba(10,14,24,0.7); border: 1px solid rgba(212,175,55,0.3); border-radius: 8px;">
        <i class="fa fa-shield" style="font-size: 50px; color: var(--gold); margin-bottom: 20px;"></i>
        <h3 class="font-cinzel text-gold" style="font-size: 24px; margin-bottom: 10px;">ACESSO RESTRITO AO PAINEL DO JOGADOR</h3>
        <p style="color: #94a3b8; max-width: 500px; margin: 0 auto 25px;">
            Você precisa estar conectado em sua conta para gerenciar seus personagens, distribuir pontos, resetar e acessar suas moedas.
        </p>
        <button type="button" class="btn btn-nav-register" style="padding: 12px 30px; font-size: 15px;" data-toggle="modal" data-target="#loginModal">
            <i class="fa fa-lock"></i> FAZER LOGIN AGORA
        </button>
        <a href="site.php?p=cadastro" class="btn btn-nav-login" style="padding: 12px 30px; font-size: 15px; margin-left: 10px;">
            <i class="fa fa-user-plus"></i> CRIAR CONTA GRÁTIS
        </a>
    </div>
<?php
    return;
}

// 1. Fetch Logged User Account Details
$safe_login = trim(addslashes($user_login));
$sql_acc = @mssql_query("SELECT a.\"Id\", a.\"LoginName\", a.\"EMail\", a.\"RegistrationDate\", COALESCE(a.\"WCoinC\", 0) as wcoinc, COALESCE(a.\"WCoinP\", 0) as wcoinp, COALESCE(a.\"GoblinPoints\", 0) as gp, m.\"AccountLevel\", m.\"AccountExpireDate\", m.\"vip\", m.\"dias_vip\" 
    FROM data.\"Account\" a 
    LEFT JOIN public.\"MEMB_INFO\" m ON LOWER(m.memb___id) = LOWER(a.\"LoginName\") 
    WHERE LOWER(a.\"LoginName\") = LOWER('$safe_login')");
$acc_data = ($sql_acc) ? @mssql_fetch_assoc($sql_acc) : null;

// Fallback: If join query fails or returns empty, query directly from data."Account"
if (!$acc_data) {
    $sql_acc2 = @mssql_query("SELECT a.\"Id\", a.\"LoginName\", a.\"EMail\", a.\"RegistrationDate\", COALESCE(a.\"WCoinC\", 0) as wcoinc, COALESCE(a.\"WCoinP\", 0) as wcoinp, COALESCE(a.\"GoblinPoints\", 0) as gp 
        FROM data.\"Account\" a 
        WHERE LOWER(a.\"LoginName\") = LOWER('$safe_login')");
    $acc_data = ($sql_acc2) ? @mssql_fetch_assoc($sql_acc2) : null;
    if ($acc_data) {
        $acc_data['AccountLevel'] = 0;
        $acc_data['AccountExpireDate'] = null;
        $acc_data['vip'] = 0;
        $acc_data['dias_vip'] = null;
    }
}

if (!$acc_data) {
    echo "<div class='alert alert-danger' style='background:rgba(239,68,68,0.2);border:1px solid #ef4444;color:#fff;padding:16px 20px;border-radius:8px;'>
        <i class='fa fa-exclamation-triangle' style='margin-right:8px;'></i> 
        Não foi possível localizar os dados da conta <strong>" . htmlspecialchars($user_login) . "</strong>. Por favor, <a href='logar.php?deslogar=ok' style='color:#ffd700;text-decoration:underline;'>clique aqui para deslogar</a> e faça login novamente.
    </div>";
    return;
}

$acc_id = $acc_data['Id'];
$wcoinc = (int)$acc_data['wcoinc'];
$wcoinp = (int)$acc_data['wcoinp'];
$gp     = (int)$acc_data['gp'];

// Check VIP status
$is_vip = false;
$vip_name = 'Conta Comum (Free)';
$vip_expire = '--';
if (!empty($acc_data['AccountExpireDate'])) {
    $exp_time = strtotime($acc_data['AccountExpireDate']);
    if ($exp_time > time()) {
        $is_vip = true;
        $lvl = (int)$acc_data['AccountLevel'];
        if ($lvl == 3) $vip_name = 'VIP Ouro 👑';
        elseif ($lvl == 2) $vip_name = 'VIP Prata 🥈';
        else $vip_name = 'VIP Bronze 🥉';
        $vip_expire = date('d/m/Y H:i', $exp_time);
    }
}

// 2. Process POST Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['panel_action'])) {
    $action    = trim($_POST['panel_action']);
    $char_name = isset($_POST['char_name']) ? trim(addslashes($_POST['char_name'])) : '';

    // Verify character ownership when needed
    $char_row = null;
    if (!empty($char_name)) {
        $char_query = @mssql_query("SELECT c.\"Id\", c.\"Name\", c.\"Experience\", c.\"LevelUpPoints\", c.\"PlayerKillCount\", c.\"State\", c.\"Resets\", c.\"MasterResets\", COALESCE(sa_lvl.\"Value\"::integer, 1) as clevel 
            FROM data.\"Character\" c 
            LEFT JOIN data.\"StatAttribute\" sa_lvl ON c.\"Id\" = sa_lvl.\"CharacterId\" AND sa_lvl.\"DefinitionId\" = '560931ad-0901-4342-b7f4-fd2e2fcc0563'
            WHERE c.\"AccountId\" = '$acc_id' AND c.\"Name\" = '$char_name'");
        $char_row = ($char_query) ? @mssql_fetch_assoc($char_query) : null;
    }

    if ($action === 'daily_checkin') {
        $safe_acc_id = dravaryn_sql_esc($acc_id);
        $elig_q = @mssql_query("SELECT COUNT(*) as total FROM data.\"Character\" c LEFT JOIN data.\"StatAttribute\" sa_lvl ON c.\"Id\" = sa_lvl.\"CharacterId\" AND sa_lvl.\"DefinitionId\" = '560931ad-0901-4342-b7f4-fd2e2fcc0563' LEFT JOIN data.\"StatAttribute\" sa_rst ON c.\"Id\" = sa_rst.\"CharacterId\" AND sa_rst.\"DefinitionId\" = '89a891a7-f9f9-4ab5-af36-12056e53a5f7' WHERE c.\"AccountId\" = '$safe_acc_id' AND (COALESCE(sa_lvl.\"Value\"::integer, 1) >= 50 OR COALESCE(sa_rst.\"Value\"::integer, c.\"Resets\", 0) >= 1)");
        $elig_r = ($elig_q) ? @mssql_fetch_assoc($elig_q) : null;
        $has_eligible_char = ($elig_r && (int)$elig_r['total'] > 0);

        if (!$has_eligible_char) {
            $feedback_msg = "Proteção Anti-Fake: para resgatar o Check-in Diário, tenha ao menos 1 personagem no <strong>Nível 50+</strong> ou com <strong>1+ Reset</strong>!";
            $feedback_type = "warning";
        } else {
            $today_str = date('Y-m-d');
            $yesterday_str = date('Y-m-d', strtotime('-1 day'));
            $dr_q = @mssql_query("SELECT last_claim_date, streak, total_claims FROM public.dravaryn_daily_rewards WHERE account_id = '$safe_acc_id'");
            $dr_row = ($dr_q) ? @mssql_fetch_assoc($dr_q) : null;

            if ($dr_row && substr((string)$dr_row['last_claim_date'], 0, 10) === $today_str) {
                $feedback_msg = "Você já resgatou o seu <strong>Check-in Diário</strong> hoje! Volte amanhã para continuar aumentando sua ofensiva.";
                $feedback_type = "warning";
            } else {
                $old_streak = $dr_row ? (int)$dr_row['streak'] : 0;
                $old_total  = $dr_row ? (int)$dr_row['total_claims'] : 0;
                $last_date  = $dr_row ? substr((string)$dr_row['last_claim_date'], 0, 10) : '';
                $new_streak = ($last_date === $yesterday_str) ? ($old_streak + 1) : 1;
                $new_total  = $old_total + 1;

                $reward_wc = 30 + min(30, ($new_streak - 1) * 5);
                $reward_gp = 15;

                @mssql_query("INSERT INTO public.dravaryn_daily_rewards (account_id, last_claim_date, streak, total_claims) VALUES ('$safe_acc_id', '$today_str', $new_streak, $new_total) ON CONFLICT (account_id) DO UPDATE SET last_claim_date = EXCLUDED.last_claim_date, streak = EXCLUDED.streak, total_claims = EXCLUDED.total_claims");
                @mssql_query("UPDATE data.\"Account\" SET \"WCoinC\" = COALESCE(\"WCoinC\", 0) + $reward_wc, \"GoblinPoints\" = COALESCE(\"GoblinPoints\", 0) + $reward_gp WHERE \"Id\" = '$safe_acc_id'");
                $wcoinc += $reward_wc;
                $gp += $reward_gp;

                $feedback_msg = "Check-in Diário (Ofensiva Dia <strong>#$new_streak</strong>) resgatado! Você ganhou <strong>+$reward_wc WCoins</strong> e <strong>+$reward_gp Goblin Points</strong>!";
                $feedback_type = "success";
            }
        }
    } elseif ($action === 'claim_milestone') {
        $m_key = isset($_POST['milestone_key']) ? trim($_POST['milestone_key']) : '';
        $milestones_map = dravaryn_get_milestones();
        if (!isset($milestones_map[$m_key])) {
            $feedback_msg = "Marco de conquista inválido.";
            $feedback_type = "danger";
        } else {
            $m_info = $milestones_map[$m_key];
            $safe_acc_id = dravaryn_sql_esc($acc_id);
            $safe_mkey   = dravaryn_sql_esc($m_key);

            $chk_q = @mssql_query("SELECT milestone_key FROM public.dravaryn_milestone_claims WHERE account_id = '$safe_acc_id' AND milestone_key = '$safe_mkey'");
            $chk_r = ($chk_q) ? @mssql_fetch_assoc($chk_q) : null;

            if ($chk_r) {
                $feedback_msg = "Este marco já foi resgatado nesta conta!";
                $feedback_type = "warning";
            } else {
                $prog_q = @mssql_query("SELECT COALESCE(MAX(COALESCE(sa_lvl.\"Value\"::integer, 1)), 0) as max_lvl, COALESCE(SUM(COALESCE(sa_rst.\"Value\"::integer, c.\"Resets\", 0) + COALESCE(c.\"MasterResets\", 0) * 100), 0) as total_rst FROM data.\"Character\" c LEFT JOIN data.\"StatAttribute\" sa_lvl ON c.\"Id\" = sa_lvl.\"CharacterId\" AND sa_lvl.\"DefinitionId\" = '560931ad-0901-4342-b7f4-fd2e2fcc0563' LEFT JOIN data.\"StatAttribute\" sa_rst ON c.\"Id\" = sa_rst.\"CharacterId\" AND sa_rst.\"DefinitionId\" = '89a891a7-f9f9-4ab5-af36-12056e53a5f7' WHERE c.\"AccountId\" = '$safe_acc_id'");
                $prog_r = ($prog_q) ? @mssql_fetch_assoc($prog_q) : null;
                $max_lvl_acc   = $prog_r ? (int)$prog_r['max_lvl'] : 0;
                $total_rst_acc = $prog_r ? (int)$prog_r['total_rst'] : 0;

                $cur_prog = ($m_info['type'] === 'level') ? $max_lvl_acc : $total_rst_acc;
                if ($cur_prog < (int)$m_info['req']) {
                    $feedback_msg = "Progresso insuficiente para <strong>{$m_info['title']}</strong> ($cur_prog / {$m_info['req']}). Continue jogando!";
                    $feedback_type = "warning";
                } else {
                    $rw_wc = (int)$m_info['reward_wc'];
                    $rw_gp = (int)$m_info['reward_gp'];
                    @mssql_query("INSERT INTO public.dravaryn_milestone_claims (account_id, milestone_key) VALUES ('$safe_acc_id', '$safe_mkey') ON CONFLICT DO NOTHING");
                    @mssql_query("UPDATE data.\"Account\" SET \"WCoinC\" = COALESCE(\"WCoinC\", 0) + $rw_wc, \"GoblinPoints\" = COALESCE(\"GoblinPoints\", 0) + $rw_gp WHERE \"Id\" = '$safe_acc_id'");
                    $wcoinc += $rw_wc;
                    $gp += $rw_gp;

                    $feedback_msg = "Conquista desbloqueada: <strong>{$m_info['title']}</strong>! Você recebeu <strong>+$rw_wc WCoins</strong> e <strong>+$rw_gp Goblin Points</strong>!";
                    $feedback_type = "success";
                }
            }
        }
    } elseif ($action === 'claim_mission') {
        $ms_key = isset($_POST['mission_key']) ? trim($_POST['mission_key']) : '';
        $missions_map = dravaryn_get_missions();
        if (!isset($missions_map[$ms_key])) {
            $feedback_msg = "Missão inválida.";
            $feedback_type = "danger";
        } else {
            $ms_item = $missions_map[$ms_key];
            $period_key = ($ms_item['scope'] === 'weekly') ? date('o-\WW') : date('Y-m-d');
            $safe_acc_id = dravaryn_sql_esc($acc_id);
            $safe_mskey  = dravaryn_sql_esc($ms_key);
            $safe_pkey   = dravaryn_sql_esc($period_key);

            $chk_m = @mssql_query("SELECT mission_key FROM public.dravaryn_mission_claims WHERE account_id = '$safe_acc_id' AND mission_key = '$safe_mskey' AND period_key = '$safe_pkey'");
            if ($chk_m && @mssql_fetch_assoc($chk_m)) {
                $feedback_msg = "Você já resgatou esta missão neste período!";
                $feedback_type = "warning";
            } else {
                $eligible = false;
                if ($ms_key === 'daily_checkin') {
                    $q = @mssql_query("SELECT last_claim_date FROM public.dravaryn_daily_rewards WHERE account_id = '$safe_acc_id'");
                    $r = $q ? @mssql_fetch_assoc($q) : null;
                    $eligible = ($r && substr((string)$r['last_claim_date'], 0, 10) === date('Y-m-d'));
                } elseif ($ms_key === 'daily_hero_150') {
                    $q = @mssql_query("SELECT COUNT(*) as total FROM data.\"Character\" c LEFT JOIN data.\"StatAttribute\" sa_lvl ON c.\"Id\" = sa_lvl.\"CharacterId\" AND sa_lvl.\"DefinitionId\" = '560931ad-0901-4342-b7f4-fd2e2fcc0563' LEFT JOIN data.\"StatAttribute\" sa_rst ON c.\"Id\" = sa_rst.\"CharacterId\" AND sa_rst.\"DefinitionId\" = '89a891a7-f9f9-4ab5-af36-12056e53a5f7' WHERE c.\"AccountId\" = '$safe_acc_id' AND (COALESCE(sa_lvl.\"Value\"::integer, 1) >= 150 OR COALESCE(sa_rst.\"Value\"::integer, c.\"Resets\", 0) >= 1)");
                    $r = $q ? @mssql_fetch_assoc($q) : null;
                    $eligible = ($r && (int)$r['total'] > 0);
                } elseif ($ms_key === 'weekly_veteran') {
                    $q = @mssql_query("SELECT COUNT(*) as total FROM data.\"Character\" c LEFT JOIN data.\"StatAttribute\" sa_lvl ON c.\"Id\" = sa_lvl.\"CharacterId\" AND sa_lvl.\"DefinitionId\" = '560931ad-0901-4342-b7f4-fd2e2fcc0563' LEFT JOIN data.\"StatAttribute\" sa_rst ON c.\"Id\" = sa_rst.\"CharacterId\" AND sa_rst.\"DefinitionId\" = '89a891a7-f9f9-4ab5-af36-12056e53a5f7' WHERE c.\"AccountId\" = '$safe_acc_id' AND (COALESCE(sa_lvl.\"Value\"::integer, 1) >= 250 OR COALESCE(sa_rst.\"Value\"::integer, c.\"Resets\", 0) >= 1)");
                    $r = $q ? @mssql_fetch_assoc($q) : null;
                    $eligible = ($r && (int)$r['total'] > 0);
                } elseif ($ms_key === 'weekly_market') {
                    $q = @mssql_query("SELECT COUNT(*) as total FROM public.dravaryn_market_listings WHERE account_id = '$safe_acc_id' AND created_at >= date_trunc('week', NOW())");
                    $r = $q ? @mssql_fetch_assoc($q) : null;
                    $eligible = ($r && (int)$r['total'] > 0);
                }

                if (!$eligible) {
                    $feedback_msg = "Complete o objetivo da missão <strong>{$ms_item['title']}</strong> antes de resgatar!";
                    $feedback_type = "warning";
                } else {
                    $rw_wc = (int)$ms_item['reward_wc'];
                    $rw_gp = (int)$ms_item['reward_gp'];
                    @mssql_query("INSERT INTO public.dravaryn_mission_claims (account_id, mission_key, period_key) VALUES ('$safe_acc_id', '$safe_mskey', '$safe_pkey') ON CONFLICT DO NOTHING");
                    @mssql_query("UPDATE data.\"Account\" SET \"WCoinC\" = COALESCE(\"WCoinC\", 0) + $rw_wc, \"GoblinPoints\" = COALESCE(\"GoblinPoints\", 0) + $rw_gp WHERE \"Id\" = '$safe_acc_id'");
                    $wcoinc += $rw_wc;
                    $gp += $rw_gp;

                    $feedback_msg = "Missão concluída: <strong>{$ms_item['title']}</strong>! Você ganhou <strong>+$rw_wc WCoins</strong> e <strong>+$rw_gp Goblin Points</strong>!";
                    $feedback_type = "success";
                }
            }
        }
    } elseif ($action === 'change_pwd') {
        $old_pwd = isset($_POST['old_pwd']) ? trim($_POST['old_pwd']) : '';
        $new_pwd = isset($_POST['new_pwd']) ? trim($_POST['new_pwd']) : '';
        $cfm_pwd = isset($_POST['cfm_pwd']) ? trim($_POST['cfm_pwd']) : '';

        // Fetch stored password hash
        $pwd_query = @mssql_query("SELECT \"PasswordHash\" FROM data.\"Account\" WHERE \"Id\" = '$acc_id'");
        $pwd_row = ($pwd_query) ? @mssql_fetch_assoc($pwd_query) : null;
        $stored_hash = $pwd_row ? $pwd_row['PasswordHash'] : '';

        if (empty($old_pwd) || empty($new_pwd) || empty($cfm_pwd)) {
            $feedback_msg = "Preencha todos os campos para alterar a senha!";
            $feedback_type = "danger";
        } elseif ($new_pwd !== $cfm_pwd) {
            $feedback_msg = "A nova senha e a confirmação não conferem!";
            $feedback_type = "danger";
        } elseif (strlen($new_pwd) < 4 || strlen($new_pwd) > 20) {
            $feedback_msg = "A nova senha deve ter entre 4 e 20 caracteres!";
            $feedback_type = "danger";
        } elseif (!password_verify($old_pwd, $stored_hash) && md5($old_pwd) !== $stored_hash && $old_pwd !== $stored_hash) {
            $feedback_msg = "Sua senha atual está incorreta!";
            $feedback_type = "danger";
        } else {
            $new_hash = password_hash($new_pwd, PASSWORD_BCRYPT);
            $safe_new_hash = addslashes($new_hash);
            @mssql_query("UPDATE data.\"Account\" SET \"PasswordHash\" = '$safe_new_hash' WHERE \"Id\" = '$acc_id'");
            @mssql_query("UPDATE public.\"MEMB_INFO\" SET memb__pwd = '$safe_new_hash' WHERE LOWER(memb___id) = LOWER('$safe_login')");
            setcookie("senha", md5($new_hash), time() + (86400 * 30), "/");
            $feedback_msg = "Senha alterada com sucesso!";
            $feedback_type = "success";
        }
    } elseif ($char_row) {
        $char_id = $char_row['Id'];
        $exp     = (float)$char_row['Experience'];
        $level   = (isset($char_row['clevel']) && (int)$char_row['clevel'] > 0) ? (int)$char_row['clevel'] : (int)(1 + min(399, floor(pow($exp / 250000.0, 0.4))));

        if ($action === 'reset_char') {
            $req_level = 400;
            $current_resets = (int)$char_row['Resets'];
            $new_resets = $current_resets + 1;
            $pts_reward = 1500 * $new_resets;

            if ($level < $req_level) {
                $feedback_msg = "Nível insuficiente! O reset oficial é realizado no <strong>Nível 400</strong> (mesma regra do NPC in-game). Nível atual: $level.";
                $feedback_type = "warning";
            } else {
                @mssql_query("UPDATE data.\"Character\" 
                    SET \"Resets\" = $new_resets,
                        \"LevelUpPoints\" = $pts_reward,
                        \"Experience\" = 0,
                        \"PositionX\" = 125,
                        \"PositionY\" = 125,
                        \"CurrentMapId\" = '00000300-0000-0000-0000-000000000000' 
                    WHERE \"Id\" = '$char_id'");
                
                // Update StatAttribute level and resets if tracked
                @mssql_query("UPDATE data.\"StatAttribute\" SET \"Value\" = $new_resets WHERE \"DefinitionId\" = '89a891a7-f9f9-4ab5-af36-12056e53a5f7' AND \"CharacterId\" = '$char_id'");
                @mssql_query("UPDATE data.\"StatAttribute\" SET \"Value\" = 10 WHERE \"DefinitionId\" = '560931ad-0901-4342-b7f4-fd2e2fcc0563' AND \"CharacterId\" = '$char_id'");

                // Free-to-Play Reward per Reset: +25 WCoins & +10 Goblin Points
                @mssql_query("UPDATE data.\"Account\" SET \"WCoinC\" = COALESCE(\"WCoinC\", 0) + 25, \"GoblinPoints\" = COALESCE(\"GoblinPoints\", 0) + 10 WHERE \"Id\" = '$acc_id'");
                $wcoinc += 25;
                $gp += 10;

                $feedback_msg = "Parabéns! O personagem <strong>$char_name</strong> foi resetado (Reset #$new_resets, volta ao Lv 10)! Pontos definidos para <strong>" . number_format($pts_reward, 0, ',', '.') . " pts</strong> (1.500 × $new_resets), <strong>+25 WCoins</strong> e <strong>+10 Goblin Points</strong>!";
                $feedback_type = "success";
            }
        } elseif ($action === 'master_reset') {
            $current_resets = (int)$char_row['Resets'];
            if ($current_resets < 100 || $level < 400) {
                $feedback_msg = "Requisitos não atingidos! O Master Reset exige 100 Resets e Nível 400. (Seus resets: $current_resets, Nível: $level)";
                $feedback_type = "warning";
            } else {
                @mssql_query("UPDATE data.\"Character\" 
                    SET \"MasterResets\" = COALESCE(\"MasterResets\", 0) + 1,
                        \"Resets\" = 0,
                        \"Experience\" = 0,
                        \"PositionX\" = 125,
                        \"PositionY\" = 125,
                        \"CurrentMapId\" = '00000300-0000-0000-0000-000000000000' 
                    WHERE \"Id\" = '$char_id'");

                // Reward 500 WCoins + 150 Goblin Points
                @mssql_query("UPDATE data.\"Account\" SET \"WCoinC\" = COALESCE(\"WCoinC\", 0) + 500, \"GoblinPoints\" = COALESCE(\"GoblinPoints\", 0) + 150 WHERE \"Id\" = '$acc_id'");
                $wcoinc += 500;
                $gp += 150;

                $feedback_msg = "Épico! Master Reset executado com sucesso no personagem <strong>$char_name</strong>! Você recebeu <strong>+500 WCoins</strong> e <strong>+150 Goblin Points</strong>!";
                $feedback_type = "success";
            }
        } elseif ($action === 'clear_pk') {
            @mssql_query("UPDATE data.\"Character\" SET \"PlayerKillCount\" = 0, \"State\" = 0, \"StateRemainingSeconds\" = 0 WHERE \"Id\" = '$char_id'");
            $feedback_msg = "Status de PK (Assassino) do personagem <strong>$char_name</strong> foi limpo com sucesso!";
            $feedback_type = "success";
        } elseif ($action === 'move_char') {
            $dest = isset($_POST['dest']) ? trim($_POST['dest']) : 'lorencia';
            $map_uuid = '00000300-0000-0000-0000-000000000000';
            $posX = 125; $posY = 125; $dest_name = 'Lorencia';

            if ($dest === 'noria') {
                $map_uuid = '00000300-0003-0000-0000-000000000000';
                $posX = 176; $posY = 110; $dest_name = 'Noria';
            } elseif ($dest === 'devias') {
                $map_uuid = '00000300-0002-0000-0000-000000000000';
                $posX = 222; $posY = 62; $dest_name = 'Devias';
            }

            @mssql_query("UPDATE data.\"Character\" SET \"CurrentMapId\" = '$map_uuid', \"PositionX\" = $posX, \"PositionY\" = $posY WHERE \"Id\" = '$char_id'");
            $feedback_msg = "Personagem <strong>$char_name</strong> teletransportado com sucesso para <strong>$dest_name</strong> ($posX, $posY)!";
            $feedback_type = "success";
        } elseif ($action === 'distribute_points') {
            $add_str = max(0, (int)$_POST['add_str']);
            $add_agi = max(0, (int)$_POST['add_agi']);
            $add_vit = max(0, (int)$_POST['add_vit']);
            $add_ene = max(0, (int)$_POST['add_ene']);
            $add_cmd = max(0, (int)$_POST['add_cmd']);

            $total_pts = $add_str + $add_agi + $add_vit + $add_ene + $add_cmd;
            $avail_pts = (int)$char_row['LevelUpPoints'];

            if ($total_pts <= 0) {
                $feedback_msg = "Informe ao menos 1 ponto para distribuir!";
                $feedback_type = "warning";
            } elseif ($total_pts > $avail_pts) {
                $feedback_msg = "Pontos insuficientes! Você tentou distribuir $total_pts pontos, mas só possui $avail_pts pontos livres.";
                $feedback_type = "danger";
            } else {
                // Deduct available points
                @mssql_query("UPDATE data.\"Character\" SET \"LevelUpPoints\" = \"LevelUpPoints\" - $total_pts WHERE \"Id\" = '$char_id'");

                // Stat Definition UUIDs
                $defs = [
                    '123282fe-fead-448e-ad2c-baece939b4b1' => $add_str, // Base Strength
                    '1ae9c014-e3cd-4703-bd05-1b65f5f94ceb' => $add_agi, // Base Agility
                    '6ca5c3a6-b109-45a5-87a7-fdcb107b4982' => $add_vit, // Base Vitality
                    '01b0ef28-f7a0-46b5-97ba-2b624a54cd75' => $add_ene, // Base Energy
                    '6af2c9df-3ae4-4721-8462-9a8ec7f56fe4' => $add_cmd  // Base Leadership
                ];

                foreach ($defs as $def_uuid => $val) {
                    if ($val > 0) {
                        @mssql_query("UPDATE data.\"StatAttribute\" SET \"Value\" = \"Value\" + $val WHERE \"DefinitionId\" = '$def_uuid' AND \"CharacterId\" = '$char_id'");
                    }
                }

                $feedback_msg = "Distribuídos <strong>$total_pts pontos</strong> com sucesso no personagem <strong>$char_name</strong>!";
                $feedback_type = "success";
            }
        }
    }
}

// 3. Query All Characters for this Account
$sql_chars = @mssql_query("SELECT c.\"Id\", c.\"Name\", c.\"Experience\", c.\"LevelUpPoints\", c.\"PlayerKillCount\", c.\"State\", c.\"PositionX\", c.\"PositionY\", COALESCE(sa_rst.\"Value\"::integer, c.\"Resets\", 0) as resets, COALESCE(c.\"MasterResets\", 0) as mresets, cc.\"Number\" as class_num, cc.\"Name\" as class_raw_name, m.\"Name\" as map_raw_name, COALESCE(sa_lvl.\"Value\"::integer, 1) as clevel 
    FROM data.\"Character\" c 
    LEFT JOIN config.\"CharacterClass\" cc ON c.\"CharacterClassId\" = cc.\"Id\" 
    LEFT JOIN config.\"GameMapDefinition\" m ON c.\"CurrentMapId\" = m.\"Id\" 
    LEFT JOIN data.\"StatAttribute\" sa_lvl ON c.\"Id\" = sa_lvl.\"CharacterId\" AND sa_lvl.\"DefinitionId\" = '560931ad-0901-4342-b7f4-fd2e2fcc0563'
    LEFT JOIN data.\"StatAttribute\" sa_rst ON c.\"Id\" = sa_rst.\"CharacterId\" AND sa_rst.\"DefinitionId\" = '89a891a7-f9f9-4ab5-af36-12056e53a5f7'
    WHERE c.\"AccountId\" = '$acc_id' 
    ORDER BY resets DESC, clevel DESC, c.\"Experience\" DESC");

$characters = [];
$max_char_level_acc = 0;
$total_resets_acc = 0;
$has_checkin_eligible = false;
if ($sql_chars) {
    while ($cr = @mssql_fetch_assoc($sql_chars)) {
        $characters[] = $cr;
        $tmp_lvl = isset($cr['clevel']) && (int)$cr['clevel'] > 0 ? (int)$cr['clevel'] : (int)(1 + min(399, floor(pow((float)$cr['Experience'] / 250000.0, 0.4))));
        $tmp_rst = (int)$cr['resets'];
        $tmp_mrst = (int)$cr['mresets'];
        if ($tmp_lvl > $max_char_level_acc) {
            $max_char_level_acc = $tmp_lvl;
        }
        $total_resets_acc += $tmp_rst + ($tmp_mrst * 100);
        if ($tmp_lvl >= 50 || $tmp_rst >= 1) {
            $has_checkin_eligible = true;
        }
    }
}

// Fetch Daily Check-in & Milestone state for this account
$safe_acc_id_view = dravaryn_sql_esc($acc_id);
$daily_q = @mssql_query("SELECT last_claim_date, streak, total_claims FROM public.dravaryn_daily_rewards WHERE account_id = '$safe_acc_id_view'");
$daily_row = ($daily_q) ? @mssql_fetch_assoc($daily_q) : null;
$today_str = date('Y-m-d');
$yesterday_str = date('Y-m-d', strtotime('-1 day'));
$daily_claimed_today = ($daily_row && substr((string)$daily_row['last_claim_date'], 0, 10) === $today_str);
$current_streak = 0;
if ($daily_row) {
    $ld = substr((string)$daily_row['last_claim_date'], 0, 10);
    if ($ld === $today_str || $ld === $yesterday_str) {
        $current_streak = (int)$daily_row['streak'];
    }
}
$next_streak = $daily_claimed_today ? max(1, $current_streak) : ($current_streak + 1);
$next_daily_wc = 30 + min(30, ($next_streak - 1) * 5);

$claimed_milestones = [];
$mc_q = @mssql_query("SELECT milestone_key FROM public.dravaryn_milestone_claims WHERE account_id = '$safe_acc_id_view'");
if ($mc_q) {
    while ($mcr = @mssql_fetch_assoc($mc_q)) {
        $claimed_milestones[$mcr['milestone_key']] = true;
    }
}
$f2p_milestones = dravaryn_get_milestones();
$total_milestones_wc = 0;
foreach ($f2p_milestones as $mi_tmp) {
    $total_milestones_wc += (int)$mi_tmp['reward_wc'];
}

$f2p_missions = dravaryn_get_missions();
$mission_today_key = date('Y-m-d');
$mission_week_key  = date('o-\WW');
$claimed_missions = [];
$msq = @mssql_query("SELECT mission_key, period_key FROM public.dravaryn_mission_claims WHERE account_id = '$safe_acc_id_view' AND period_key IN ('$mission_today_key', '$mission_week_key')");
if ($msq) {
    while ($msr = @mssql_fetch_assoc($msq)) {
        $claimed_missions[$msr['mission_key'] . '|' . $msr['period_key']] = true;
    }
}
$mkt_week_q = @mssql_query("SELECT COUNT(*) as total FROM public.dravaryn_market_listings WHERE account_id = '$safe_acc_id_view' AND created_at >= date_trunc('week', NOW())");
$mkt_week_r = $mkt_week_q ? @mssql_fetch_assoc($mkt_week_q) : null;
$has_weekly_market_post = ($mkt_week_r && (int)$mkt_week_r['total'] > 0);
?>

<!-- REGISTRATION SUCCESS ALERT -->
<?php if (isset($_GET['cadastro']) && $_GET['cadastro'] === 'sucesso'): ?>
<div class="alert alert-success" style="background: linear-gradient(135deg, rgba(16,185,129,0.2) 0%, rgba(5,150,105,0.3) 100%); border: 1px solid #10b981; color: #fff; font-size: 16px; margin-bottom: 25px; padding: 20px; border-radius: 8px; box-shadow: 0 4px 20px rgba(16,185,129,0.3);">
    <h4 class="font-cinzel" style="margin: 0 0 8px 0; color: #6ee7b7; font-weight: 800;"><i class="fa fa-check-circle"></i> CONTA CRIADA COM SUCESSO!</h4>
    <p style="margin: 0; color: #e2e8f0; font-size: 14px;">
        Parabéns, <strong><?=htmlspecialchars(strtoupper($user_login));?></strong>! Sua conta foi criada no servidor e seus <strong>3 Dias de VIP Grátis</strong> já estão ativados. Você já está conectado no seu <strong>Painel do Jogador</strong>.
    </p>
</div>
<?php endif; ?>

<!-- FEEDBACK ALERTS -->
<?php if (!empty($feedback_msg)): ?>
<div class="alert alert-<?=$feedback_type;?> alert-dismissible" role="alert" style="background: rgba(15,23,42,0.9); border-color: <?=$feedback_type=='success'?'#52e591':($feedback_type=='danger'?'#ef4444':'#f59e0b');?>; color:#fff; font-size:15px; margin-bottom:25px;">
    <button type="button" class="close" data-dismiss="alert" aria-label="Close" style="color:#fff;"><span aria-hidden="true">&times;</span></button>
    <i class="fa fa-<?=$feedback_type=='success'?'check-circle':($feedback_type=='danger'?'exclamation-circle':'info-circle');?>" style="font-size:18px; margin-right:8px; color:<?=$feedback_type=='success'?'#52e591':($feedback_type=='danger'?'#ef4444':'#f59e0b');?>;"></i>
    <?=$feedback_msg;?>
</div>
<?php endif; ?>

<!-- TOP HUD: WALLET & ACCOUNT STATUS -->
<div class="panel-account-hud" style="background: linear-gradient(135deg, rgba(16,24,40,0.85) 0%, rgba(20,29,51,0.85) 100%); border: 1px solid rgba(212,175,55,0.4); border-radius: 10px; padding: 25px; margin-bottom: 30px; box-shadow: 0 8px 32px rgba(0,0,0,0.5);">
    <div class="row" style="display:flex; flex-wrap:wrap; align-items:center;">
        <div class="col-md-5 col-sm-12" style="margin-bottom:15px;">
            <div style="display:flex; align-items:center;">
                <img src="<?=$user_avatar;?>" alt="Avatar" style="width:64px; height:64px; border-radius:50%; border:2px solid var(--gold); margin-right:15px; box-shadow:0 0 15px rgba(212,175,55,0.4);">
                <div>
                    <h3 class="font-cinzel text-gold" style="margin:0; font-size:22px; font-weight:800; letter-spacing:1px;"><?=htmlspecialchars(strtoupper($user_login));?></h3>
                    <span class="badge" style="background:rgba(212,175,55,0.2); border:1px solid rgba(212,175,55,0.5); color:#ffd700; font-size:12px; margin-top:5px; padding:4px 8px;">
                        <i class="fa fa-diamond"></i> <?=$vip_name;?>
                    </span>
                    <?php if ($is_vip): ?>
                        <span style="font-size:11px; color:#94a3b8; margin-left:6px;">Expira em: <?=$vip_expire;?></span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <div class="col-md-4 col-sm-12" style="margin-bottom:15px;">
            <div style="display:flex; gap:12px;">
                <div style="flex:1; background:rgba(0,0,0,0.4); border:1px solid rgba(82,229,145,0.3); border-radius:6px; padding:8px 12px; text-align:center;">
                    <div style="font-size:11px; color:#94a3b8; text-transform:uppercase;"><i class="fa fa-coins text-gold"></i> WCoins</div>
                    <div style="font-size:18px; font-weight:800; color:#52e591;"><?=number_format($wcoinc, 0, ',', '.');?></div>
                </div>
                <div style="flex:1; background:rgba(0,0,0,0.4); border:1px solid rgba(56,189,248,0.3); border-radius:6px; padding:8px 12px; text-align:center;">
                    <div style="font-size:11px; color:#94a3b8; text-transform:uppercase;"><i class="fa fa-shield"></i> Goblin Points</div>
                    <div style="font-size:18px; font-weight:800; color:#38bdf8;"><?=number_format($gp, 0, ',', '.');?></div>
                </div>
            </div>
        </div>

        <div class="col-md-3 col-sm-12 text-right" style="margin-bottom:15px;">
            <a href="site.php?p=loja" class="btn btn-nav-register btn-block" style="padding:10px; font-size:13px; margin-bottom:6px;">
                <i class="fa fa-shopping-cart"></i> ABRIR WEBSHOP
            </a>
            <button type="button" class="btn btn-nav-login btn-block" data-toggle="modal" data-target="#pwdModal" style="padding:8px; font-size:12px;">
                <i class="fa fa-key"></i> ALTERAR SENHA
            </button>
        </div>
    </div>
</div>

<!-- CENTRAL FREE-TO-PLAY: GANHE WCOINS & GOBLIN POINTS JOGANDO -->
<div id="recompensas" class="subpage-glass-box" style="margin-bottom: 28px; border: 1px solid rgba(82,229,145,0.4); background: linear-gradient(135deg, rgba(12,21,38,0.92) 0%, rgba(13,31,34,0.9) 100%);">
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; border-bottom:1px solid rgba(255,255,255,0.08); padding-bottom:14px; margin-bottom:18px;">
        <div>
            <h3 class="font-cinzel" style="margin:0; font-size:20px; font-weight:800; color:#52e591;">
                <i class="fa fa-coins text-gold"></i> CENTRAL FREE-TO-PLAY — GANHE WCOINS & GOBLIN POINTS JOGANDO
            </h3>
            <p style="margin:4px 0 0; color:#94a3b8; font-size:13px;">
                Aqui você não gasta dinheiro real: conquiste moedas diretamente com sua dedicação no jogo!
            </p>
        </div>
        <a href="site.php?p=apoiar" class="btn btn-xs" style="background:rgba(244,63,94,0.16); border:1px solid rgba(244,63,94,0.45); color:#fda4af; font-weight:700; padding:6px 12px; border-radius:20px;">
            <i class="fa fa-heart"></i> Quer apoiar a VPS voluntariamente?
        </a>
    </div>

    <!-- FONTES CONTÍNUAS + CHECK-IN DIÁRIO -->
    <div class="row" style="margin-bottom:20px;">
        <div class="col-md-3 col-sm-6" style="margin-bottom:12px;">
            <div style="background:rgba(0,0,0,0.35); border:1px solid rgba(82,229,145,0.3); border-radius:8px; padding:14px; height:100%;">
                <div style="font-size:11px; color:#52e591; font-weight:800; text-transform:uppercase;">Por Reset</div>
                <div style="font-size:18px; font-weight:800; color:#fff; margin:4px 0;">+25 WC <small style="color:#38bdf8;">+10 GP</small></div>
                <div style="font-size:11.5px; color:#94a3b8;">Creditado automaticamente ao clicar em RESETAR abaixo.</div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6" style="margin-bottom:12px;">
            <div style="background:rgba(0,0,0,0.35); border:1px solid rgba(212,175,55,0.35); border-radius:8px; padding:14px; height:100%;">
                <div style="font-size:11px; color:#ffd700; font-weight:800; text-transform:uppercase;">Master Reset</div>
                <div style="font-size:18px; font-weight:800; color:#fff; margin:4px 0;">+500 WC <small style="color:#38bdf8;">+150 GP</small></div>
                <div style="font-size:11.5px; color:#94a3b8;">Bônus épico a cada 100 Resets no Nível 400.</div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6" style="margin-bottom:12px;">
            <div style="background:rgba(0,0,0,0.35); border:1px solid rgba(56,189,248,0.35); border-radius:8px; padding:14px; height:100%;">
                <div style="font-size:11px; color:#38bdf8; font-weight:800; text-transform:uppercase;">Eventos & Chefes</div>
                <div style="font-size:18px; font-weight:800; color:#fff; margin:4px 0;">Drop & Caça</div>
                <div style="font-size:11.5px; color:#94a3b8;">Blood Castle, Devil Square, Chaos Castle, Kundun e Invasões.</div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6" style="margin-bottom:12px;">
            <div style="background:rgba(16,32,48,0.78); border:1px solid rgba(82,229,145,0.55); border-radius:8px; padding:14px; height:100%;">
                <div style="display:flex; justify-content:space-between; align-items:center;">
                    <span style="font-size:11px; color:#52e591; font-weight:800; text-transform:uppercase;">Check-in Diário</span>
                    <span style="font-size:10.5px; color:#ffd700; font-weight:700;">Ofensiva: <?=$current_streak;?>d</span>
                </div>
                <div style="font-size:16px; font-weight:800; color:#fff; margin:4px 0 8px;">+<?=$next_daily_wc;?> WC <small style="color:#38bdf8;">+15 GP</small></div>
                <?php if ($daily_claimed_today): ?>
                    <button type="button" disabled class="btn btn-xs btn-block" style="background:rgba(82,229,145,0.16); color:#52e591; border:1px solid rgba(82,229,145,0.4); font-weight:800; padding:6px;">
                        ✓ RESGATADO HOJE
                    </button>
                <?php elseif (!$has_checkin_eligible): ?>
                    <button type="button" disabled class="btn btn-xs btn-block" title="Requer 1 char Nível 50+ ou 1+ Reset" style="background:rgba(100,116,139,0.2); color:#94a3b8; border:1px solid rgba(148,163,184,0.3); font-weight:700; padding:6px;">
                        REQUER LV 50+ NO JOGO
                    </button>
                <?php else: ?>
                    <form method="post" style="margin:0;">
                        <input type="hidden" name="panel_action" value="daily_checkin">
                        <button type="submit" class="btn btn-success btn-xs btn-block" style="font-weight:800; padding:6px;">
                            <i class="fa fa-gift"></i> RESGATAR HOJE
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- GRADE DE MISSÕES DIÁRIAS & SEMANAIS -->
    <div style="font-size:13px; font-weight:800; color:#38bdf8; text-transform:uppercase; letter-spacing:0.6px; margin:4px 0 12px;">
        <i class="fa fa-tasks"></i> MISSÕES DIÁRIAS &amp; SEMANAIS (BÔNUS RECORRENTES EM WCOINS &amp; GP)
    </div>
    <div class="row" style="margin-bottom:20px;">
        <?php foreach ($f2p_missions as $ms_key => $ms_item):
            $pkey = ($ms_item['scope'] === 'weekly') ? $mission_week_key : $mission_today_key;
            $ms_claimed = isset($claimed_missions[$ms_key . '|' . $pkey]);
            $ms_ready = false;
            if ($ms_key === 'daily_checkin') $ms_ready = $daily_claimed_today;
            elseif ($ms_key === 'daily_hero_150') $ms_ready = ($max_char_level_acc >= 150 || $total_resets_acc >= 1);
            elseif ($ms_key === 'weekly_veteran') $ms_ready = ($max_char_level_acc >= 250 || $total_resets_acc >= 1);
            elseif ($ms_key === 'weekly_market') $ms_ready = $has_weekly_market_post;
            $scope_label = ($ms_item['scope'] === 'weekly') ? 'SEMANAL' : 'DIÁRIA';
            $scope_color = ($ms_item['scope'] === 'weekly') ? '#ffd700' : '#38bdf8';
        ?>
        <div class="col-md-3 col-sm-6" style="margin-bottom:12px;">
            <div style="background:rgba(0,0,0,0.34); border:1px solid <?=$ms_claimed ? 'rgba(82,229,145,0.45)' : ($ms_ready ? 'rgba(212,175,55,0.75)' : 'rgba(255,255,255,0.1)');?>; border-radius:8px; padding:12px; height:100%; display:flex; flex-direction:column; justify-content:space-between;">
                <div>
                    <div style="display:flex; justify-content:space-between; align-items:center; gap:6px; margin-bottom:4px;">
                        <span style="font-size:10px; font-weight:800; color:<?=$scope_color;?>; border:1px solid <?=$scope_color;?>; padding:1px 6px; border-radius:10px;"><?=$scope_label;?></span>
                        <span style="font-size:11px; font-weight:800; color:#52e591;">+<?=(int)$ms_item['reward_wc'];?> WC</span>
                    </div>
                    <strong style="color:#fff; font-size:13px; display:block; margin:4px 0;"><i class="fa <?=$ms_item['icon'];?> text-gold"></i> <?=$ms_item['title'];?></strong>
                    <div style="font-size:11.5px; color:#94a3b8; margin-bottom:10px;"><?=$ms_item['desc'];?> (+<?=(int)$ms_item['reward_gp'];?> GP)</div>
                </div>
                <div>
                    <?php if ($ms_claimed): ?>
                        <span class="btn btn-xs btn-block" style="background:rgba(82,229,145,0.14); color:#52e591; border:1px solid rgba(82,229,145,0.35); font-weight:800; cursor:default;">✓ RESGATADA</span>
                    <?php elseif ($ms_ready): ?>
                        <form method="post" style="margin:0;">
                            <input type="hidden" name="panel_action" value="claim_mission">
                            <input type="hidden" name="mission_key" value="<?=$ms_key;?>">
                            <button type="submit" class="btn btn-cta-gold btn-xs btn-block" style="border:none; font-weight:800; padding:6px;">
                                <i class="fa fa-check"></i> RESGATAR MISSÃO
                            </button>
                        </form>
                    <?php else: ?>
                        <button type="button" disabled class="btn btn-xs btn-block" style="background:rgba(255,255,255,0.05); color:#64748b; border:1px solid rgba(255,255,255,0.08); font-weight:700;">
                            PENDENTE
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- GRADE DE MARCOS / CONQUISTAS DA CONTA -->
    <div style="font-size:13px; font-weight:800; color:#ffd700; text-transform:uppercase; letter-spacing:0.6px; margin-bottom:12px;">
        <i class="fa fa-trophy"></i> MARCOS DA CONTA (ATÉ +<?=number_format($total_milestones_wc, 0, ',', '.');?> WCOINS GRÁTIS • SEU MÁX: LV <?=$max_char_level_acc;?> | <?=$total_resets_acc;?> RESETS TOTAIS)
    </div>
    <div class="row">
        <?php foreach ($f2p_milestones as $m_key => $m_item):
            $is_claimed = isset($claimed_milestones[$m_key]);
            $cur_val = ($m_item['type'] === 'level') ? $max_char_level_acc : $total_resets_acc;
            $req_val = (int)$m_item['req'];
            $pct_val = min(100, (int)round(($cur_val / max(1, $req_val)) * 100));
            $can_claim = (!$is_claimed && $cur_val >= $req_val);
        ?>
        <div class="col-md-4 col-sm-6" style="margin-bottom:12px;">
            <div style="background:rgba(0,0,0,0.34); border:1px solid <?=$is_claimed ? 'rgba(82,229,145,0.45)' : ($can_claim ? 'rgba(212,175,55,0.75)' : 'rgba(255,255,255,0.1)');?>; border-radius:8px; padding:12px; height:100%; display:flex; flex-direction:column; justify-content:space-between;">
                <div>
                    <div style="display:flex; justify-content:space-between; align-items:center; gap:6px; margin-bottom:4px;">
                        <strong style="color:#fff; font-size:13px;"><i class="fa <?=$m_item['icon'];?> text-gold"></i> <?=$m_item['title'];?></strong>
                        <span style="font-size:11px; font-weight:800; color:#52e591;">+<?=number_format($m_item['reward_wc'], 0, ',', '.');?> WC</span>
                    </div>
                    <div style="font-size:11.5px; color:#94a3b8; margin-bottom:8px;"><?=$m_item['desc'];?> (+<?=$m_item['reward_gp'];?> GP)</div>
                    <div style="background:rgba(15,23,42,0.9); border-radius:999px; height:8px; overflow:hidden; margin-bottom:6px;">
                        <div style="width:<?=$pct_val;?>%; height:100%; background:<?=$is_claimed || $can_claim ? '#52e591' : '#d4af37';?>;"></div>
                    </div>
                    <div style="font-size:11px; color:#cbd5e1; margin-bottom:8px;">Progresso: <?=min($cur_val, $req_val);?> / <?=$req_val;?></div>
                </div>
                <div>
                    <?php if ($is_claimed): ?>
                        <span class="btn btn-xs btn-block" style="background:rgba(82,229,145,0.14); color:#52e591; border:1px solid rgba(82,229,145,0.35); font-weight:800; cursor:default;">✓ RESGATADO</span>
                    <?php elseif ($can_claim): ?>
                        <form method="post" style="margin:0;">
                            <input type="hidden" name="panel_action" value="claim_milestone">
                            <input type="hidden" name="milestone_key" value="<?=$m_key;?>">
                            <button type="submit" class="btn btn-cta-gold btn-xs btn-block" style="border:none; font-weight:800; padding:6px;">
                                <i class="fa fa-check"></i> RESGATAR PRÊMIO
                            </button>
                        </form>
                    <?php else: ?>
                        <button type="button" disabled class="btn btn-xs btn-block" style="background:rgba(255,255,255,0.05); color:#64748b; border:1px solid rgba(255,255,255,0.08); font-weight:700;">
                            EM PROGRESSO (<?=$pct_val;?>%)
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- CHARACTERS LISTING -->
<div class="section-vanguard-header" style="margin-bottom:14px;">
    <h3><i class="fa fa-users text-gold"></i> MEUS PERSONAGENS (<?=count($characters);?>)</h3>
    <p style="color:#94a3b8; font-size:13px; margin:0;">Selecione uma ação rápida para resetar, distribuir pontos, limpar PK ou mover para zona segura.</p>
</div>
<div class="alert alert-info" style="background:rgba(15,23,42,0.85); border:1px solid rgba(212,175,55,0.35); color:#cbd5e1; font-size:12.5px; margin-bottom:20px;">
    <i class="fa fa-info-circle text-gold"></i>
    <strong>Regra Oficial de Reset:</strong> Nível <strong>400</strong> → volta ao Nível <strong>10</strong> em Lorencia • Atributos zerados para redistribuir • <strong>1.500 × nº de resets</strong> pontos (ex.: 1º reset = 1.500 pts) • Magias e habilidades mantidas!
    <a href="site.php?p=guia" style="color:#ffd700;font-weight:700;margin-left:6px;text-decoration:underline;">Ver Guia Completo &amp; Drops →</a>
</div>

<?php if (empty($characters)): ?>
    <div class="subpage-glass-box text-center" style="padding:40px 20px;">
        <i class="fa fa-user-times" style="font-size:40px; color:#64748b; margin-bottom:15px;"></i>
        <h4 style="color:#cbd5e1;">Nenhum personagem encontrado nesta conta!</h4>
        <p style="color:#94a3b8; font-size:13px;">Abra o client do MU Dravaryn no seu jogo, crie seu personagem e ele aparecerá aqui instantaneamente!</p>
    </div>
<?php else: ?>

<div class="row">
    <?php foreach ($characters as $c): 
        $char_id   = $c['Id'];
        $cname     = $c['Name'];
        $exp       = (float)$c['Experience'];
        $clevel    = (isset($c['clevel']) && (int)$c['clevel'] > 0) ? (int)$c['clevel'] : (int)(1 + min(399, floor(pow($exp / 250000.0, 0.4))));
        $resets    = (int)$c['resets'];
        $mresets   = (int)$c['mresets'];
        $pk_count  = (int)$c['PlayerKillCount'];
        $free_pts  = (int)$c['LevelUpPoints'];
        $class_num = isset($c['class_num']) ? (int)$c['class_num'] : 0;
        $class_fmt = get_mu_class_name($class_num);

        // Fetch character stats
        $stats_query = @mssql_query("SELECT sa.\"DefinitionId\", sa.\"Value\" FROM data.\"StatAttribute\" sa WHERE sa.\"CharacterId\" = '$char_id'");
        $st_str = 0; $st_agi = 0; $st_vit = 0; $st_ene = 0; $st_cmd = 0;
        if ($stats_query) {
            while ($sr = @mssql_fetch_assoc($stats_query)) {
                $def = $sr['DefinitionId'];
                $val = (int)$sr['Value'];
                if ($def === '123282fe-fead-448e-ad2c-baece939b4b1') $st_str = $val;
                elseif ($def === '1ae9c014-e3cd-4703-bd05-1b65f5f94ceb') $st_agi = $val;
                elseif ($def === '6ca5c3a6-b109-45a5-87a7-fdcb107b4982') $st_vit = $val;
                elseif ($def === '01b0ef28-f7a0-46b5-97ba-2b624a54cd75') $st_ene = $val;
                elseif ($def === '6af2c9df-3ae4-4721-8462-9a8ec7f56fe4') $st_cmd = $val;
            }
        }
    ?>
    <div class="col-md-6 col-sm-12" style="margin-bottom:25px;">
        <div class="character-card-vanguard" style="background: rgba(15,23,42,0.85); border: 1px solid rgba(212,175,55,0.3); border-radius: 8px; padding: 20px; transition: transform 0.2s; box-shadow: 0 4px 20px rgba(0,0,0,0.4);">
            <div style="display:flex; justify-content:space-between; align-items:flex-start; border-bottom:1px solid rgba(255,255,255,0.1); padding-bottom:12px; margin-bottom:15px;">
                <div>
                    <h4 class="font-cinzel text-gold" style="margin:0; font-size:20px; font-weight:800;"><?=$cname;?></h4>
                    <span class="class-badge" style="margin-top:4px; display:inline-block;"><?=$class_fmt;?></span>
                </div>
                <div class="text-right">
                    <span style="font-size:20px; font-weight:800; color:var(--gold-light);">Lv. <?=$clevel;?></span>
                    <div style="font-size:11px; color:#94a3b8;">Max 400</div>
                </div>
            </div>

            <!-- STATS ROW -->
            <div class="row text-center" style="margin-bottom:15px;">
                <div class="col-xs-3" style="border-right:1px solid rgba(255,255,255,0.08);">
                    <div style="font-size:10px; color:#94a3b8; text-transform:uppercase;">Resets</div>
                    <div style="font-size:16px; font-weight:800; color:#52e591;"><?=$resets;?></div>
                </div>
                <div class="col-xs-3" style="border-right:1px solid rgba(255,255,255,0.08);">
                    <div style="font-size:10px; color:#94a3b8; text-transform:uppercase;">M.Resets</div>
                    <div style="font-size:16px; font-weight:800; color:#38bdf8;"><?=$mresets;?></div>
                </div>
                <div class="col-xs-3" style="border-right:1px solid rgba(255,255,255,0.08);">
                    <div style="font-size:10px; color:#94a3b8; text-transform:uppercase;">Pontos</div>
                    <div style="font-size:16px; font-weight:800; color:#ffd700;"><?=$free_pts;?></div>
                </div>
                <div class="col-xs-3">
                    <div style="font-size:10px; color:#94a3b8; text-transform:uppercase;">Status PK</div>
                    <div style="font-size:13px; font-weight:700; color:<?=$pk_count>0?'#ef4444':'#94a3b8';?>;">
                        <?=$pk_count>0 ? "PK ($pk_count)" : 'Herói/Normal';?>
                    </div>
                </div>
            </div>

            <!-- ATTRIBUTES SUMMARY -->
            <div style="background:rgba(0,0,0,0.3); border-radius:6px; padding:10px; font-size:12px; margin-bottom:15px; color:#cbd5e1; display:flex; justify-content:space-around;">
                <span><strong>FOR:</strong> <?=$st_str;?></span>
                <span><strong>AGI:</strong> <?=$st_agi;?></span>
                <span><strong>VIT:</strong> <?=$st_vit;?></span>
                <span><strong>ENE:</strong> <?=$st_ene;?></span>
                <?php if (in_array($class_num, [16, 17])): ?>
                    <span><strong>CMD:</strong> <?=$st_cmd;?></span>
                <?php endif; ?>
            </div>

            <!-- ACTION BUTTONS -->
            <div style="display:flex; flex-wrap:wrap; gap:8px;">
                <!-- RESET BUTTON -->
                <form method="post" style="flex:1; min-width:120px;">
                    <input type="hidden" name="panel_action" value="reset_char">
                    <input type="hidden" name="char_name" value="<?=$cname;?>">
                    <button type="submit" class="btn btn-success btn-block btn-sm" style="font-weight:700;" onclick="return confirm('Confirmar reset do personagem <?=$cname;?>? Ganhe +25 WCoins e +10 GP!');">
                        <i class="fa fa-refresh"></i> RESETAR (+25 WC)
                    </button>
                </form>

                <!-- MASTER RESET -->
                <form method="post" style="flex:1; min-width:120px;">
                    <input type="hidden" name="panel_action" value="master_reset">
                    <input type="hidden" name="char_name" value="<?=$cname;?>">
                    <button type="submit" class="btn btn-warning btn-block btn-sm" style="font-weight:700;" onclick="return confirm('Confirmar MASTER RESET do personagem <?=$cname;?>? (Requer 100 Resets e Lv 400)');">
                        <i class="fa fa-trophy"></i> M. RESET
                    </button>
                </form>

                <!-- DISTRIBUTE POINTS MODAL TRIGGER -->
                <button type="button" class="btn btn-primary btn-sm" style="flex:1; min-width:140px; font-weight:700; background: linear-gradient(135deg, #1d4ed8, #2563eb); border-color: #3b82f6;" data-toggle="modal" data-target="#distModal_<?=md5($cname);?>">
                    <i class="fa fa-plus-circle"></i> DISTRIBUIR PONTOS
                </button>

                <!-- CLEAR PK -->
                <?php if ($pk_count > 0): ?>
                <form method="post" style="flex:1; min-width:120px;">
                    <input type="hidden" name="panel_action" value="clear_pk">
                    <input type="hidden" name="char_name" value="<?=$cname;?>">
                    <button type="submit" class="btn btn-danger btn-block btn-sm" style="font-weight:700;">
                        <i class="fa fa-gavel"></i> LIMPAR PK
                    </button>
                </form>
                <?php endif; ?>

                <!-- MOVE / UNSTUCK -->
                <form method="post" style="flex:1; min-width:120px;">
                    <input type="hidden" name="panel_action" value="move_char">
                    <input type="hidden" name="char_name" value="<?=$cname;?>">
                    <input type="hidden" name="dest" value="lorencia">
                    <button type="submit" class="btn btn-default btn-block btn-sm" style="background:rgba(255,255,255,0.05); color:#cbd5e1; border-color:rgba(255,255,255,0.15);">
                        <i class="fa fa-map-marker text-gold"></i> DESBUGAR
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL DISTRIBUIR PONTOS -->
    <div class="modal fade" id="distModal_<?=md5($cname);?>" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-sm" role="document">
            <div class="modal-content" style="background:#0f172a; border:1px solid rgba(212,175,55,0.5); color:#fff;">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" style="color:#fff;">&times;</button>
                    <h4 class="modal-title font-cinzel text-gold"><i class="fa fa-bolt"></i> DISTRIBUIR PONTOS: <?=$cname;?></h4>
                </div>
                <form method="post">
                    <div class="modal-body">
                        <input type="hidden" name="panel_action" value="distribute_points">
                        <input type="hidden" name="char_name" value="<?=$cname;?>">
                        <div style="background:rgba(0,0,0,0.3); border:1px solid rgba(255,255,255,0.08); border-radius:6px; padding:10px; margin-bottom:15px; font-size:12px;">
                            <div style="display:flex; justify-content:space-between; margin-bottom:4px;">
                                <span style="color:#94a3b8;">Pontos Livres Disponíveis:</span>
                                <strong style="color:#52e591; font-size:14px;"><?=number_format($free_pts, 0, ',', '.');?></strong>
                            </div>
                            <div style="font-size:11px; color:#cbd5e1; margin-top:6px; border-top:1px solid rgba(255,255,255,0.08); padding-top:6px;">
                                Digite abaixo quantos pontos deseja somar em cada atributo.
                            </div>
                        </div>
                        
                        <div class="form-group" style="margin-bottom:12px;">
                            <div style="display:flex; justify-content:space-between; font-size:12px; margin-bottom:4px;">
                                <label style="color:#ffd700; margin:0;"><i class="fa fa-shield"></i> Força (Strength):</label>
                                <span style="color:#94a3b8;">Atual: <strong style="color:#fff;"><?=$st_str;?></strong></span>
                            </div>
                            <input type="number" name="add_str" class="form-control luxury-input" min="0" max="<?=$free_pts;?>" value="0">
                        </div>
                        <div class="form-group" style="margin-bottom:12px;">
                            <div style="display:flex; justify-content:space-between; font-size:12px; margin-bottom:4px;">
                                <label style="color:#ffd700; margin:0;"><i class="fa fa-bolt"></i> Agilidade (Agility):</label>
                                <span style="color:#94a3b8;">Atual: <strong style="color:#fff;"><?=$st_agi;?></strong></span>
                            </div>
                            <input type="number" name="add_agi" class="form-control luxury-input" min="0" max="<?=$free_pts;?>" value="0">
                        </div>
                        <div class="form-group" style="margin-bottom:12px;">
                            <div style="display:flex; justify-content:space-between; font-size:12px; margin-bottom:4px;">
                                <label style="color:#ffd700; margin:0;"><i class="fa fa-heart"></i> Vitalidade (Vitality):</label>
                                <span style="color:#94a3b8;">Atual: <strong style="color:#fff;"><?=$st_vit;?></strong></span>
                            </div>
                            <input type="number" name="add_vit" class="form-control luxury-input" min="0" max="<?=$free_pts;?>" value="0">
                        </div>
                        <div class="form-group" style="margin-bottom:12px;">
                            <div style="display:flex; justify-content:space-between; font-size:12px; margin-bottom:4px;">
                                <label style="color:#ffd700; margin:0;"><i class="fa fa-magic"></i> Energia (Energy):</label>
                                <span style="color:#94a3b8;">Atual: <strong style="color:#fff;"><?=$st_ene;?></strong></span>
                            </div>
                            <input type="number" name="add_ene" class="form-control luxury-input" min="0" max="<?=$free_pts;?>" value="0">
                        </div>
                        <?php if (in_array($class_num, [16, 17])): ?>
                        <div class="form-group" style="margin-bottom:12px;">
                            <div style="display:flex; justify-content:space-between; font-size:12px; margin-bottom:4px;">
                                <label style="color:#ffd700; margin:0;"><i class="fa fa-crown"></i> Comando (Leadership):</label>
                                <span style="color:#94a3b8;">Atual: <strong style="color:#fff;"><?=$st_cmd;?></strong></span>
                            </div>
                            <input type="number" name="add_cmd" class="form-control luxury-input" min="0" max="<?=$free_pts;?>" value="0">
                        </div>
                        <?php else: ?>
                            <input type="hidden" name="add_cmd" value="0">
                        <?php endif; ?>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-nav-register" <?=$free_pts<=0?'disabled':'';?>>CONFIRMAR DISTRIBUIÇÃO</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<?php endif; ?>

<!-- MODAL ALTERAR SENHA -->
<div class="modal fade" id="pwdModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-sm" role="document">
        <div class="modal-content" style="background:#0f172a; border:1px solid rgba(212,175,55,0.5); color:#fff;">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" style="color:#fff;">&times;</button>
                <h4 class="modal-title font-cinzel text-gold"><i class="fa fa-key"></i> ALTERAR SENHA</h4>
            </div>
            <form method="post">
                <div class="modal-body">
                    <input type="hidden" name="panel_action" value="change_pwd">
                    <div class="form-group">
                        <label style="font-size:12px; color:#ffd700;">Senha Atual:</label>
                        <input type="password" name="old_pwd" class="form-control luxury-input" placeholder="Digite sua senha atual" required>
                    </div>
                    <div class="form-group">
                        <label style="font-size:12px; color:#ffd700;">Nova Senha:</label>
                        <input type="password" name="new_pwd" class="form-control luxury-input" placeholder="4 a 20 caracteres" required>
                    </div>
                    <div class="form-group">
                        <label style="font-size:12px; color:#ffd700;">Confirmar Nova Senha:</label>
                        <input type="password" name="cfm_pwd" class="form-control luxury-input" placeholder="Repita a nova senha" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-nav-register">SALVAR NOVA SENHA</button>
                </div>
            </form>
        </div>
    </div>
</div>
