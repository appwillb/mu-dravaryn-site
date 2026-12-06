<?php
/**
 * MU Dravaryn - Voluntary Donations & 100% Free-to-Play Transparency Page
 */

if (!defined('DRAVARYN_PORTAL')) {
    header("Location: site.php?p=apoiar");
    exit();
}

require_once("inclu/dravaryn_f2p.php");

$settings   = dravaryn_get_settings();
$supporters = dravaryn_get_supporters(36);
$pix_key    = $settings['pix_key'];
$pix_holder = $settings['pix_holder'];
$discord    = $settings['discord_url'];
$qr_url     = 'https://api.qrserver.com/v1/create-qr-code/?size=180x180&data=' . urlencode($pix_key);
?>

<!-- BLOCO 1: MANIFESTO ZERO PAY-TO-WIN -->
<div class="subpage-glass-box" style="margin-bottom: 24px; border: 1px solid rgba(82,229,145,0.4); background: linear-gradient(135deg, rgba(12,24,42,0.92) 0%, rgba(16,35,34,0.9) 100%);">
    <div style="display:flex; align-items:center; gap:16px; flex-wrap:wrap; margin-bottom:14px;">
        <div style="width:54px; height:54px; border-radius:12px; background:rgba(82,229,145,0.14); border:1px solid #52e591; display:flex; align-items:center; justify-content:center; font-size:24px; color:#52e591; flex-shrink:0;">
            <i class="fa fa-handshake-o"></i>
        </div>
        <div>
            <h2 class="font-cinzel" style="margin:0; font-size:24px; font-weight:800; color:#52e591;">
                MANIFESTO OFICIAL: 100% FREE-TO-PLAY • ZERO PAY-TO-WIN
            </h2>
            <p style="margin:4px 0 0; color:#cbd5e1; font-size:13.5px;">
                No MU Dravaryn ninguém compra poder, sets ou WCoins com dinheiro real — aqui vence quem joga!
            </p>
        </div>
    </div>

    <p style="color:#cbd5e1; font-size:14px; line-height:1.7; margin-bottom:16px;">
        Todas as moedas da loja (<strong>WCoins</strong> e <strong>Goblin Points</strong>), VIP, asas, pets e equipamentos do <a href="site.php?p=loja" style="color:#52e591; font-weight:700;">WebShop</a> são conquistados <strong>100% gratuitamente</strong> jogando dentro do servidor e progredindo no <a href="site.php?p=painel#recompensas" style="color:#ffd700; font-weight:700;">Painel do Jogador</a>:
    </p>

    <div class="row" style="margin-top:10px;">
        <div class="col-md-3 col-sm-6" style="margin-bottom:12px;">
            <div style="background:rgba(0,0,0,0.35); border:1px solid rgba(82,229,145,0.28); border-radius:8px; padding:12px; text-align:center;">
                <div style="font-size:18px; font-weight:800; color:#52e591;">+25 WC / +10 GP</div>
                <div style="font-size:12px; color:#cbd5e1; margin-top:3px;">A cada Reset no Painel</div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6" style="margin-bottom:12px;">
            <div style="background:rgba(0,0,0,0.35); border:1px solid rgba(212,175,55,0.35); border-radius:8px; padding:12px; text-align:center;">
                <div style="font-size:18px; font-weight:800; color:#ffd700;">+500 WC / +150 GP</div>
                <div style="font-size:12px; color:#cbd5e1; margin-top:3px;">Por Master Reset</div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6" style="margin-bottom:12px;">
            <div style="background:rgba(0,0,0,0.35); border:1px solid rgba(56,189,248,0.35); border-radius:8px; padding:12px; text-align:center;">
                <div style="font-size:18px; font-weight:800; color:#38bdf8;">+30 a +60 WC</div>
                <div style="font-size:12px; color:#cbd5e1; margin-top:3px;">Check-in Diário (+15 GP)</div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6" style="margin-bottom:12px;">
            <div style="background:rgba(0,0,0,0.35); border:1px solid rgba(244,63,94,0.35); border-radius:8px; padding:12px; text-align:center;">
                <div style="font-size:18px; font-weight:800; color:#fb7185;">+10.650 WC</div>
                <div style="font-size:12px; color:#cbd5e1; margin-top:3px;">Em Conquistas da Conta</div>
            </div>
        </div>
    </div>
</div>

<!-- BLOCO 2: TRANSPARÊNCIA & BARRA DE META MENSAL CONTÍNUA -->
<?php dravaryn_render_goal_widget(false); ?>

<div class="subpage-glass-box" style="margin-bottom: 24px;">
    <h3 class="font-cinzel text-gold" style="margin:0 0 14px; font-size:18px; font-weight:800;">
        <i class="fa fa-server"></i> PARA ONDE VAI CADA REAL DAS DOAÇÕES?
    </h3>
    <div class="row">
        <div class="col-md-3 col-sm-6" style="margin-bottom:12px;">
            <div style="background:rgba(15,23,42,0.75); border:1px solid rgba(255,255,255,0.1); border-radius:8px; padding:14px; height:100%;">
                <i class="fa fa-hdd-o text-gold" style="font-size:20px; margin-bottom:8px;"></i>
                <h5 style="color:#fff; font-weight:700; margin:0 0 6px;">VPS Dedicada Linux</h5>
                <p style="color:#94a3b8; font-size:12.5px; margin:0;">Servidor online 24 horas por dia com baixa latência para jogadores do Brasil inteiro.</p>
            </div>
        </div>
        <div class="col-md-3 col-sm-6" style="margin-bottom:12px;">
            <div style="background:rgba(15,23,42,0.75); border:1px solid rgba(255,255,255,0.1); border-radius:8px; padding:14px; height:100%;">
                <i class="fa fa-database" style="font-size:20px; color:#38bdf8; margin-bottom:8px;"></i>
                <h5 style="color:#fff; font-weight:700; margin:0 0 6px;">Banco PostgreSQL OpenMU</h5>
                <p style="color:#94a3b8; font-size:12.5px; margin:0;">Armazenamento seguro de personagens, itens, rankings em tempo real e backups automáticos.</p>
            </div>
        </div>
        <div class="col-md-3 col-sm-6" style="margin-bottom:12px;">
            <div style="background:rgba(15,23,42,0.75); border:1px solid rgba(255,255,255,0.1); border-radius:8px; padding:14px; height:100%;">
                <i class="fa fa-shield" style="font-size:20px; color:#52e591; margin-bottom:8px;"></i>
                <h5 style="color:#fff; font-weight:700; margin:0 0 6px;">Rede & Anti-DDoS</h5>
                <p style="color:#94a3b8; font-size:12.5px; margin:0;">Mitigação contra ataques e proteção para eventos e Castle Siege rodarem sem lag.</p>
            </div>
        </div>
        <div class="col-md-3 col-sm-6" style="margin-bottom:12px;">
            <div style="background:rgba(15,23,42,0.75); border:1px solid rgba(255,255,255,0.1); border-radius:8px; padding:14px; height:100%;">
                <i class="fa fa-rocket" style="font-size:20px; color:#fb7185; margin-bottom:8px;"></i>
                <h5 style="color:#fff; font-weight:700; margin:0 0 6px;">Expansão & Atualizações</h5>
                <p style="color:#94a3b8; font-size:12.5px; margin:0;">Melhorias contínuas no cliente HD, novos spots, eventos semanais e upgrades de capacidade.</p>
            </div>
        </div>
    </div>
</div>

<!-- BLOCO 3: DOAÇÃO VOLUNTÁRIA VIA PIX & RECONHECIMENTO ÉTICO -->
<div class="row" style="margin-bottom: 24px;">
    <div class="col-md-6 col-sm-12" style="margin-bottom:20px;">
        <div class="subpage-glass-box" style="height:100%; border:1px solid rgba(212,175,55,0.45);">
            <h3 class="font-cinzel text-gold" style="margin:0 0 12px; font-size:18px; font-weight:800;">
                <i class="fa fa-qrcode"></i> CONTRIBUIÇÃO VOLUNTÁRIA VIA PIX
            </h3>
            <p style="color:#cbd5e1; font-size:13px; line-height:1.6;">
                Quer ajudar a manter o servidor vivo e evoluindo sem anúncios ou Pay-to-Win? Doe qualquer valor de coração via PIX:
            </p>

            <div style="display:flex; gap:18px; align-items:center; flex-wrap:wrap; background:rgba(0,0,0,0.42); border:1px dashed rgba(212,175,55,0.5); border-radius:10px; padding:16px; margin-bottom:16px;">
                <div style="background:#fff; padding:8px; border-radius:8px; flex-shrink:0;">
                    <img src="<?=$qr_url;?>" alt="QR Code PIX MU Dravaryn" style="width:140px; height:140px; display:block;" onerror="this.parentElement.style.display='none';">
                </div>
                <div style="flex:1 1 200px;">
                    <div style="font-size:11px; color:#94a3b8; text-transform:uppercase; letter-spacing:0.8px;">Chave PIX Oficial</div>
                    <code id="dravarynPixKey" style="display:block; margin:6px 0 8px; padding:8px 10px; font-size:14px; font-weight:700; color:#ffd700; background:rgba(15,23,42,0.95); border:1px solid rgba(212,175,55,0.35); border-radius:6px; word-break:break-all;"><?=htmlspecialchars($pix_key, ENT_QUOTES, 'UTF-8');?></code>
                    <div style="font-size:12px; color:#cbd5e1; margin-bottom:10px;">
                        Recebedor: <strong style="color:#fff;"><?=htmlspecialchars($pix_holder, ENT_QUOTES, 'UTF-8');?></strong>
                    </div>
                    <button type="button" id="btnCopyPixKey" onclick="copyDravarynPix()" class="btn btn-cta-gold btn-sm" style="border:none; padding:8px 16px; font-weight:800; cursor:pointer;">
                        <i class="fa fa-copy"></i> COPIAR CHAVE PIX
                    </button>
                </div>
            </div>

            <div style="font-size:12px; color:#94a3b8; line-height:1.5;">
                <i class="fa fa-info-circle text-gold"></i> Após contribuir, envie seu comprovante no nosso Discord/Suporte informando o nome do seu personagem ou nick para entrar no <strong>Hall dos Apoiadores</strong> e atualizar o painel de transparência!
            </div>
        </div>
    </div>

    <div class="col-md-6 col-sm-12" style="margin-bottom:20px;">
        <div class="subpage-glass-box" style="height:100%; border:1px solid rgba(244,63,94,0.38);">
            <h3 class="font-cinzel" style="margin:0 0 12px; font-size:18px; font-weight:800; color:#fb7185;">
                <i class="fa fa-heart"></i> RECOMPENSAS ÉTICAS DE RECONHECIMENTO
            </h3>
            <p style="color:#cbd5e1; font-size:13px; line-height:1.6;">
                Para preservar 100% da competitividade justa entre todos os jogadores, quem apoia o MU Dravaryn recebe exclusivamente benefícios de prestígio e comunidade — <strong>nenhuma vantagem em PvP ou atributos</strong>:
            </p>
            <ul style="list-style:none; padding:0; margin:14px 0 18px;">
                <li style="padding:8px 0; border-bottom:1px solid rgba(255,255,255,0.08); color:#e2e8f0; font-size:13.5px;">
                    <i class="fa fa-trophy text-gold" style="margin-right:8px;"></i>
                    <strong>Nome + Insígnia no Hall dos Apoiadores</strong> oficial aqui no portal
                </li>
                <li style="padding:8px 0; border-bottom:1px solid rgba(255,255,255,0.08); color:#e2e8f0; font-size:13.5px;">
                    <i class="fa fa-comments" style="color:#38bdf8; margin-right:8px;"></i>
                    <strong>Cargo & cor exclusiva no Discord</strong> da comunidade Dravaryn
                </li>
                <li style="padding:8px 0; border-bottom:1px solid rgba(255,255,255,0.08); color:#e2e8f0; font-size:13.5px;">
                    <i class="fa fa-bullhorn" style="color:#52e591; margin-right:8px;"></i>
                    <strong>Mensagens de agradecimento</strong> gravadas junto ao seu nome no site
                </li>
                <li style="padding:8px 0; color:#e2e8f0; font-size:13.5px;">
                    <i class="fa fa-balance-scale" style="color:#fb7185; margin-right:8px;"></i>
                    <strong>Compromisso imutável:</strong> zero venda de itens Full, dano ou status extras
                </li>
            </ul>

            <a href="<?=htmlspecialchars($discord, ENT_QUOTES, 'UTF-8');?>" target="_blank" rel="noopener" class="btn btn-nav-login btn-block" style="padding:10px; font-weight:700;">
                <i class="fa fa-external-link"></i> ENTRAR NO DISCORD OFICIAL & ENVIAR COMPROVANTE
            </a>
        </div>
    </div>
</div>

<!-- BLOCO 4: HALL DOS APOIADORES DA COMUNIDADE -->
<div class="subpage-glass-box">
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; border-bottom:1px solid rgba(212,175,55,0.25); padding-bottom:12px; margin-bottom:18px;">
        <div>
            <h3 class="font-cinzel text-gold" style="margin:0; font-size:20px; font-weight:800;">
                <i class="fa fa-star"></i> HALL DOS APOIADORES DA COMUNIDADE
            </h3>
            <p style="margin:4px 0 0; color:#94a3b8; font-size:12.5px;">
                Guerreiros que contribuem voluntariamente para manter o MU Dravaryn gratuito para todos
            </p>
        </div>
        <span class="badge" style="background:rgba(212,175,55,0.18); border:1px solid rgba(212,175,55,0.45); color:#ffd700; padding:6px 12px;">
            <?=count($supporters);?> Apoiador(es) Registrado(s)
        </span>
    </div>

    <?php if (empty($supporters)): ?>
        <div style="text-align:center; padding:32px 15px; background:rgba(0,0,0,0.28); border:1px dashed rgba(212,175,55,0.28); border-radius:8px;">
            <i class="fa fa-heart-o" style="font-size:34px; color:#fb7185; margin-bottom:10px;"></i>
            <h4 style="color:#e2e8f0; margin:0 0 6px;">Seja o primeiro nome gravado no Hall dos Apoiadores!</h4>
            <p style="color:#94a3b8; font-size:13px; max-width:540px; margin:0 auto;">
                Qualquer contribuição ajuda a cobrir os custos da VPS e manter o servidor 100% Free-to-Play para toda a comunidade.
            </p>
        </div>
    <?php else: ?>
        <div class="row">
            <?php foreach ($supporters as $sup): ?>
                <div class="col-md-4 col-sm-6" style="margin-bottom:14px;">
                    <div style="background:rgba(15,23,42,0.85); border:1px solid rgba(212,175,55,0.32); border-radius:8px; padding:14px; height:100%;">
                        <div style="display:flex; align-items:center; justify-content:space-between; gap:8px; margin-bottom:6px;">
                            <strong style="color:#ffd700; font-size:15px;">
                                <i class="fa fa-certificate text-gold"></i> <?=htmlspecialchars($sup['player_name'], ENT_QUOTES, 'UTF-8');?>
                            </strong>
                            <span style="font-size:10.5px; background:rgba(82,229,145,0.16); color:#52e591; border:1px solid rgba(82,229,145,0.4); padding:2px 8px; border-radius:12px; font-weight:700;">
                                <?=htmlspecialchars($sup['tier_badge'], ENT_QUOTES, 'UTF-8');?>
                            </span>
                        </div>
                        <?php if (!empty($sup['message'])): ?>
                            <p style="color:#cbd5e1; font-size:12.5px; margin:4px 0 6px; font-style:italic;">
                                "<?=htmlspecialchars($sup['message'], ENT_QUOTES, 'UTF-8');?>"
                            </p>
                        <?php endif; ?>
                        <div style="font-size:11px; color:#64748b;">
                            <i class="fa fa-calendar-o"></i> <?= !empty($sup['created_at']) ? date('d/m/Y', strtotime($sup['created_at'])) : date('d/m/Y'); ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<script>
function copyDravarynPix() {
    var el = document.getElementById('dravarynPixKey');
    var btn = document.getElementById('btnCopyPixKey');
    if (!el) return;
    var text = el.innerText.trim();
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(text).then(function() {
            if (btn) {
                btn.innerHTML = '<i class="fa fa-check"></i> CHAVE PIX COPIADA!';
                setTimeout(function() { btn.innerHTML = '<i class="fa fa-copy"></i> COPIAR CHAVE PIX'; }, 2500);
            }
        });
    } else {
        var ta = document.createElement('textarea');
        ta.value = text;
        document.body.appendChild(ta);
        ta.select();
        document.execCommand('copy');
        document.body.removeChild(ta);
        if (btn) {
            btn.innerHTML = '<i class="fa fa-check"></i> CHAVE PIX COPIADA!';
            setTimeout(function() { btn.innerHTML = '<i class="fa fa-copy"></i> COPIAR CHAVE PIX'; }, 2500);
        }
    }
}
</script>
