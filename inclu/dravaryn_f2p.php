<?php
/**
 * MU Dravaryn - Free-to-Play Economy & Continuous Transparency Goal Module
 * Guarantees:
 *  - Zero Pay-to-Win: all WebShop coins (WCoins / Goblin Points) earned in-game or via panel progression.
 *  - Continuous Goal Progress Bar: never displays "100% / Goal Met" — automatically rolls into
 *    the next infrastructure/expansion tier whenever donations reach 85% of the current tier.
 */

if (!defined('DRAVARYN_F2P_LOADED')) {
    define('DRAVARYN_F2P_LOADED', true);

    function dravaryn_sql_esc($val) {
        return str_replace("'", "''", (string)$val);
    }

    function dravaryn_f2p_init_schema() {
        static $initialized = false;
        if ($initialized) {
            return;
        }
        $initialized = true;

        if (!function_exists('mssql_query')) {
            return;
        }

        @mssql_query("CREATE TABLE IF NOT EXISTS public.dravaryn_settings (setting_key VARCHAR(64) PRIMARY KEY, setting_val TEXT NOT NULL)");
        @mssql_query("CREATE TABLE IF NOT EXISTS public.dravaryn_supporters (id SERIAL PRIMARY KEY, player_name VARCHAR(64) NOT NULL, tier_badge VARCHAR(64) DEFAULT 'Apoiador Oficial', message VARCHAR(180) DEFAULT '', created_at TIMESTAMP DEFAULT NOW())");
        @mssql_query("CREATE TABLE IF NOT EXISTS public.dravaryn_daily_rewards (account_id VARCHAR(64) PRIMARY KEY, last_claim_date DATE NOT NULL, streak INT DEFAULT 1, total_claims INT DEFAULT 1)");
        @mssql_query("CREATE TABLE IF NOT EXISTS public.dravaryn_milestone_claims (account_id VARCHAR(64) NOT NULL, milestone_key VARCHAR(64) NOT NULL, claimed_at TIMESTAMP DEFAULT NOW(), PRIMARY KEY (account_id, milestone_key))");
        @mssql_query("CREATE TABLE IF NOT EXISTS public.dravaryn_mission_claims (account_id VARCHAR(64) NOT NULL, mission_key VARCHAR(64) NOT NULL, period_key VARCHAR(20) NOT NULL, claimed_at TIMESTAMP DEFAULT NOW(), PRIMARY KEY (account_id, mission_key, period_key))");
        @mssql_query("CREATE TABLE IF NOT EXISTS public.dravaryn_market_listings (id SERIAL PRIMARY KEY, account_id VARCHAR(64) NOT NULL, seller_login VARCHAR(64) NOT NULL, char_name VARCHAR(64) NOT NULL, listing_type VARCHAR(16) NOT NULL DEFAULT 'VENDA', category VARCHAR(32) NOT NULL DEFAULT 'Itens', item_name VARCHAR(120) NOT NULL, price_text VARCHAR(80) NOT NULL, notes VARCHAR(250) DEFAULT '', status VARCHAR(16) NOT NULL DEFAULT 'OPEN', created_at TIMESTAMP DEFAULT NOW())");

        $defaults = [
            'monthly_raised'    => '90.00',
            'monthly_base_cost' => '150.00',
            'pix_key'           => 'pix@mudravaryn.com',
            'pix_holder'        => 'MU Dravaryn Oficial',
            'discord_url'       => 'https://discord.gg/dravaryn',
        ];

        foreach ($defaults as $k => $v) {
            $ek = dravaryn_sql_esc($k);
            $ev = dravaryn_sql_esc($v);
            @mssql_query("INSERT INTO public.dravaryn_settings (setting_key, setting_val) VALUES ('$ek', '$ev') ON CONFLICT (setting_key) DO NOTHING");
        }
    }

    function dravaryn_get_settings() {
        dravaryn_f2p_init_schema();

        $settings = [
            'monthly_raised'    => '90.00',
            'monthly_base_cost' => '150.00',
            'pix_key'           => 'pix@mudravaryn.com',
            'pix_holder'        => 'MU Dravaryn Oficial',
            'discord_url'       => 'https://discord.gg/dravaryn',
        ];

        $res = @mssql_query("SELECT setting_key, setting_val FROM public.dravaryn_settings");
        if ($res) {
            while ($row = @mssql_fetch_assoc($res)) {
                if (isset($row['setting_key'])) {
                    $settings[$row['setting_key']] = $row['setting_val'];
                }
            }
        }
        return $settings;
    }

    function dravaryn_set_setting($key, $val) {
        dravaryn_f2p_init_schema();
        $ek = dravaryn_sql_esc($key);
        $ev = dravaryn_sql_esc($val);
        @mssql_query("INSERT INTO public.dravaryn_settings (setting_key, setting_val) VALUES ('$ek', '$ev') ON CONFLICT (setting_key) DO UPDATE SET setting_val = EXCLUDED.setting_val");
    }

    function dravaryn_get_supporters($limit = 30) {
        dravaryn_f2p_init_schema();
        $lim = max(1, (int)$limit);
        $list = [];
        $res = @mssql_query("SELECT id, player_name, tier_badge, message, created_at FROM public.dravaryn_supporters ORDER BY id DESC LIMIT $lim");
        if ($res) {
            while ($row = @mssql_fetch_assoc($res)) {
                $list[] = $row;
            }
        }
        return $list;
    }

    /**
     * Computes progressive goal tier so the bar NEVER caps at 100% or displays "Goal Met".
     * Always advances to the next infrastructure/expansion stage when raised >= 85% of current target.
     */
    function dravaryn_compute_goal_bar($raised, $baseCost) {
        $baseCost = max(50.0, (float)$baseCost);
        $raised   = max(0.0, (float)$raised);

        $stages = [
            [
                'target' => $baseCost,
                'title'  => 'Manutenção Mensal VPS & Banco Dedicado',
                'next'   => 'Proteção Anti-DDoS Pro & Backups Diários',
            ],
            [
                'target' => max($baseCost + 80.0, round($baseCost * 1.9, -1)),
                'title'  => 'VPS + Proteção Anti-DDoS & Backups',
                'next'   => 'Expansão de Link, CDN & Eventos Especiais',
            ],
            [
                'target' => max($baseCost + 180.0, round($baseCost * 3.0, -1)),
                'title'  => 'Infraestrutura Completa + CDN & Eventos',
                'next'   => 'Fundo Contínuo de Expansão do Servidor',
            ],
        ];

        $stageIdx   = 0;
        $target     = $stages[0]['target'];
        $stageTitle = $stages[0]['title'];
        $nextTitle  = $stages[0]['next'];

        while ($stageIdx < count($stages) - 1 && $raised >= ($stages[$stageIdx]['target'] * 0.85)) {
            $stageIdx++;
            $target     = $stages[$stageIdx]['target'];
            $stageTitle = $stages[$stageIdx]['title'];
            $nextTitle  = $stages[$stageIdx]['next'];
        }

        $extraLevel = 1;
        $stepIncrement = max(120.0, round($baseCost * 0.85, -1));
        while ($raised >= ($target * 0.85)) {
            $target += $stepIncrement;
            $stageIdx++;
            $stageTitle = 'Expansão Contínua & Reserva Técnica — Nível ' . $extraLevel;
            $extraLevel++;
            $nextTitle  = 'Expansão Contínua & Novos Recursos — Nível ' . $extraLevel;
        }

        $rawPct     = ($target > 0) ? (int)round(($raised / $target) * 100) : 0;
        $displayPct = $raised > 0 ? max(6, min(84, $rawPct)) : 0;
        $remaining  = max(15.0, $target - $raised);

        return [
            'raised'      => $raised,
            'target'      => $target,
            'pct'         => $displayPct,
            'remaining'   => $remaining,
            'stage_num'   => $stageIdx + 1,
            'stage_title' => $stageTitle,
            'next_title'  => $nextTitle,
        ];
    }

    function dravaryn_format_brl($amount) {
        $val = (float)$amount;
        if (abs($val - round($val)) < 0.005) {
            return 'R$ ' . number_format($val, 0, ',', '.');
        }
        return 'R$ ' . number_format($val, 2, ',', '.');
    }

    function dravaryn_render_goal_widget($compact = false) {
        $settings = dravaryn_get_settings();
        $goal = dravaryn_compute_goal_bar($settings['monthly_raised'], $settings['monthly_base_cost']);

        $raisedTxt = dravaryn_format_brl($goal['raised']);
        $targetTxt = dravaryn_format_brl($goal['target']);
        $remTxt    = dravaryn_format_brl($goal['remaining']);
        $pct       = (int)$goal['pct'];
        $stageNum  = (int)$goal['stage_num'];
        $stageDesc = htmlspecialchars($goal['stage_title'], ENT_QUOTES, 'UTF-8');
        $nextDesc  = htmlspecialchars($goal['next_title'], ENT_QUOTES, 'UTF-8');
        ?>
        <div class="dravaryn-f2p-goal-card" style="background: linear-gradient(135deg, rgba(15,23,42,0.94) 0%, rgba(11,19,35,0.96) 100%); border: 1px solid rgba(212,175,55,0.45); border-radius: 10px; padding: <?=$compact ? '20px 24px' : '26px 28px';?>; margin-bottom: 26px; box-shadow: 0 10px 30px rgba(0,0,0,0.45); position: relative; overflow: hidden;">
            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:12px;">
                <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
                    <span style="background: rgba(82,229,145,0.16); border: 1px solid rgba(82,229,145,0.55); color: #52e591; font-size: 11px; font-weight: 800; letter-spacing: 0.8px; padding: 4px 10px; border-radius: 20px; text-transform: uppercase;">
                        <i class="fa fa-shield"></i> 100% FREE-TO-PLAY • ZERO PAY-TO-WIN
                    </span>
                    <span style="background: rgba(212,175,55,0.14); border: 1px solid rgba(212,175,55,0.4); color: #ffd700; font-size: 11px; font-weight: 700; padding: 4px 10px; border-radius: 20px;">
                        Etapa <?=$stageNum;?>: <?=$stageDesc;?>
                    </span>
                </div>
                <div style="font-size: 13px; font-weight: 800; color: #ffd700;">
                    Meta da Etapa: <span style="color:#fff;"><?=$targetTxt;?></span> &nbsp;|&nbsp; Arrecadado: <span style="color:#52e591;"><?=$raisedTxt;?> (<?=$pct;?>%)</span>
                </div>
            </div>

            <div style="color:#e2e8f0; font-size:<?=$compact ? '13.5px' : '14.5px';?>; margin-bottom:10px; line-height:1.5;">
                Custo atual da etapa (<strong><?=$stageDesc;?></strong>): <strong style="color:#ffd700;"><?=$targetTxt;?></strong> — Arrecadado este mês: <strong style="color:#52e591;"><?=$raisedTxt;?> (<?=$pct;?>%)</strong>.
                <span style="color:#94a3b8;">Nenhum item ou moeda é vendido por dinheiro real: todos os WCoins são conquistados jogando.</span>
            </div>

            <div style="background: rgba(7,11,20,0.9); border: 1px solid rgba(212,175,55,0.3); border-radius: 999px; height: 20px; padding: 2px; overflow: hidden; margin-bottom: 10px;">
                <div style="width: <?=$pct;?>%; height: 100%; border-radius: 999px; background: linear-gradient(90deg, #d4af37 0%, #52e591 100%); box-shadow: 0 0 12px rgba(82,229,145,0.55); transition: width 0.6s ease; display:flex; align-items:center; justify-content:flex-end; padding-right:8px; font-size:10.5px; font-weight:900; color:#07111e;">
                    <?=$pct >= 10 ? $pct . '%' : '';?>
                </div>
            </div>

            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
                <div style="font-size:12.5px; color:#cbd5e1;">
                    <i class="fa fa-heart" style="color:#f43f5e;"></i>
                    Faltam <strong style="color:#ffd700;"><?=$remTxt;?></strong> para completar a etapa atual
                    <span style="color:#64748b;">• Próxima melhoria: <?=$nextDesc;?></span>
                </div>

                <?php if ($compact): ?>
                <div style="display:flex; gap:10px; flex-wrap:wrap;">
                    <a href="site.php?p=apoiar" class="btn btn-sm" style="background: linear-gradient(135deg, #be123c, #e11d48); color:#fff; font-weight:800; padding:7px 15px; border-radius:6px; border:1px solid rgba(251,113,133,0.45);">
                        <i class="fa fa-heart"></i> APOIAR O SERVIDOR
                    </a>
                    <a href="site.php?p=painel#recompensas" class="btn btn-sm" style="background: rgba(82,229,145,0.16); color:#52e591; font-weight:800; padding:7px 15px; border-radius:6px; border:1px solid rgba(82,229,145,0.45);">
                        <i class="fa fa-coins"></i> GANHAR WCOINS JOGANDO
                    </a>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php
    }

    function dravaryn_get_milestones() {
        return [
            'lvl_100' => [
                'title'     => 'Iniciante de Devias (Nível 100)',
                'desc'      => 'Atinja o Nível 100 — excelente marco inicial para poções e equipamentos!',
                'type'      => 'level',
                'req'       => 100,
                'reward_wc' => 60,
                'reward_gp' => 25,
                'icon'      => 'fa-compass',
            ],
            'lvl_150' => [
                'title'     => 'Explorador de Lost Tower (Nível 150)',
                'desc'      => 'Atinja o Nível 150 e prepare-se para a 2ª classe!',
                'type'      => 'level',
                'req'       => 150,
                'reward_wc' => 90,
                'reward_gp' => 35,
                'icon'      => 'fa-shield',
            ],
            'lvl_200' => [
                'title'     => 'Desbravador (Nível 200)',
                'desc'      => 'Atinja o Nível 200 com qualquer personagem da conta.',
                'type'      => 'level',
                'req'       => 200,
                'reward_wc' => 150,
                'reward_gp' => 50,
                'icon'      => 'fa-star-half-o',
            ],
            'lvl_250' => [
                'title'     => 'Guardião de Atlans (Nível 250)',
                'desc'      => 'Atinja o Nível 250 com qualquer personagem da conta.',
                'type'      => 'level',
                'req'       => 250,
                'reward_wc' => 200,
                'reward_gp' => 65,
                'icon'      => 'fa-bolt',
            ],
            'lvl_400' => [
                'title'     => 'Lenda Máxima (Nível 400)',
                'desc'      => 'Alcance o Nível 400 com qualquer personagem da conta.',
                'type'      => 'level',
                'req'       => 400,
                'reward_wc' => 300,
                'reward_gp' => 100,
                'icon'      => 'fa-star',
            ],
            'rst_1' => [
                'title'     => 'Primeiro Reset!',
                'desc'      => 'Conclua seu 1º Reset e prove seu valor no continente de Dravaryn!',
                'type'      => 'resets',
                'req'       => 1,
                'reward_wc' => 200,
                'reward_gp' => 75,
                'icon'      => 'fa-fire',
            ],
            'rst_5' => [
                'title'     => 'Veterano I (5 Resets)',
                'desc'      => 'Some 5 Resets acumulados nos personagens da sua conta.',
                'type'      => 'resets',
                'req'       => 5,
                'reward_wc' => 400,
                'reward_gp' => 100,
                'icon'      => 'fa-refresh',
            ],
            'rst_15' => [
                'title'     => 'Veterano II (15 Resets)',
                'desc'      => 'Some 15 Resets acumulados nos personagens da sua conta.',
                'type'      => 'resets',
                'req'       => 15,
                'reward_wc' => 800,
                'reward_gp' => 200,
                'icon'      => 'fa-bolt',
            ],
            'rst_30' => [
                'title'     => 'Conquistador (30 Resets)',
                'desc'      => 'Some 30 Resets acumulados nos personagens da sua conta.',
                'type'      => 'resets',
                'req'       => 30,
                'reward_wc' => 1500,
                'reward_gp' => 350,
                'icon'      => 'fa-shield',
            ],
            'rst_50' => [
                'title'     => 'Guardião de Lorencia (50 Resets)',
                'desc'      => 'Some 50 Resets acumulados nos personagens da sua conta.',
                'type'      => 'resets',
                'req'       => 50,
                'reward_wc' => 2500,
                'reward_gp' => 500,
                'icon'      => 'fa-trophy',
            ],
            'rst_100' => [
                'title'     => 'Imortal Dravaryn (100 Resets)',
                'desc'      => 'Some 100 Resets acumulados nos personagens da sua conta.',
                'type'      => 'resets',
                'req'       => 100,
                'reward_wc' => 5000,
                'reward_gp' => 1000,
                'icon'      => 'fa-diamond',
            ],
        ];
    }

    function dravaryn_get_missions() {
        return [
            'daily_checkin' => [
                'scope'     => 'daily',
                'title'     => 'Presença Diária',
                'desc'      => 'Realize o Check-in Diário hoje (requer 1 personagem Lv 50+).',
                'reward_wc' => 15,
                'reward_gp' => 10,
                'icon'      => 'fa-calendar-check-o',
            ],
            'daily_hero_150' => [
                'scope'     => 'daily',
                'title'     => 'Treino de Guerra (Lv 150+)',
                'desc'      => 'Tenha ao menos 1 personagem no Nível 150+ ou 1+ Reset ativo na conta.',
                'reward_wc' => 20,
                'reward_gp' => 10,
                'icon'      => 'fa-crosshairs',
            ],
            'weekly_veteran' => [
                'scope'     => 'weekly',
                'title'     => 'Bônus Semanal de Evolução',
                'desc'      => 'Atinja Nível 250+ ou 1+ Reset com qualquer herói nesta semana.',
                'reward_wc' => 80,
                'reward_gp' => 30,
                'icon'      => 'fa-shield',
            ],
            'weekly_market' => [
                'scope'     => 'weekly',
                'title'     => 'Mercador da Semana',
                'desc'      => 'Publique ao menos 1 anúncio ativo no Mercado da Comunidade nesta semana.',
                'reward_wc' => 50,
                'reward_gp' => 20,
                'icon'      => 'fa-handshake-o',
            ],
        ];
    }
}
