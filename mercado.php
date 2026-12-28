<?php
/**
 * MU Dravaryn - Mercado da Comunidade (Classificados Offline)
 * Permite anunciar compra, venda e troca mesmo quando o vendedor está offline!
 */

if (!defined('DRAVARYN_PORTAL')) {
    header("Location: site.php?p=mercado");
    exit();
}

require_once("inclu/dravaryn_f2p.php");
dravaryn_f2p_init_schema();

$mkt_msg = '';
$mkt_type = 'info';

$safe_login_mkt = $is_logged ? dravaryn_sql_esc($user_login) : '';
$acc_id_mkt = '';
$my_chars = [];
if ($is_logged) {
    $aq = @mssql_query("SELECT \"Id\" FROM data.\"Account\" WHERE LOWER(\"LoginName\") = LOWER('$safe_login_mkt')");
    $ar = $aq ? @mssql_fetch_assoc($aq) : null;
    if ($ar) {
        $acc_id_mkt = $ar['Id'];
        $cq = @mssql_query("SELECT \"Name\" FROM data.\"Character\" WHERE \"AccountId\" = '" . dravaryn_sql_esc($acc_id_mkt) . "' ORDER BY \"Name\" ASC");
        if ($cq) {
            while ($cr = @mssql_fetch_assoc($cq)) {
                $my_chars[] = trim($cr['Name']);
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mkt_action'])) {
    if (!$is_logged || $acc_id_mkt === '') {
        $mkt_msg = "Faça login na sua conta para publicar ou gerenciar anúncios!";
        $mkt_type = "warning";
    } elseif ($_POST['mkt_action'] === 'create') {
        $l_type = in_array($_POST['listing_type'], ['VENDA', 'COMPRA', 'TROCA']) ? $_POST['listing_type'] : 'VENDA';
        $l_cat  = in_array($_POST['category'], ['Set/Armadura', 'Arma/Escudo', 'Magia/Orb', 'Jóias', 'Asas/Capa', 'Quest/Box', 'Outro']) ? $_POST['category'] : 'Outro';
        $l_item = substr(trim(isset($_POST['item_name']) ? $_POST['item_name'] : ''), 0, 110);
        $l_price = substr(trim(isset($_POST['price_text']) ? $_POST['price_text'] : ''), 0, 75);
        $l_notes = substr(trim(isset($_POST['notes']) ? $_POST['notes'] : ''), 0, 240);
        $l_char  = substr(trim(isset($_POST['char_name']) ? $_POST['char_name'] : ''), 0, 60);
        if ($l_char === '' && !empty($my_chars)) $l_char = $my_chars[0];
        if ($l_char === '') $l_char = $user_login;

        if ($l_item === '' || $l_price === '') {
            $mkt_msg = "Informe o nome do item e o valor/proposta desejada!";
            $mkt_type = "danger";
        } else {
            @mssql_query("INSERT INTO public.dravaryn_market_listings (account_id, seller_login, char_name, listing_type, category, item_name, price_text, notes, status) VALUES ('" . dravaryn_sql_esc($acc_id_mkt) . "', '" . dravaryn_sql_esc($user_login) . "', '" . dravaryn_sql_esc($l_char) . "', '" . dravaryn_sql_esc($l_type) . "', '" . dravaryn_sql_esc($l_cat) . "', '" . dravaryn_sql_esc($l_item) . "', '" . dravaryn_sql_esc($l_price) . "', '" . dravaryn_sql_esc($l_notes) . "', 'OPEN')");
            $mkt_msg = "Anúncio publicado com sucesso no Mercado da Comunidade!";
            $mkt_type = "success";
        }
    } elseif ($_POST['mkt_action'] === 'close' && isset($_POST['listing_id'])) {
        $lid = (int)$_POST['listing_id'];
        @mssql_query("UPDATE public.dravaryn_market_listings SET status = 'CLOSED' WHERE id = $lid AND account_id = '" . dravaryn_sql_esc($acc_id_mkt) . "'");
        $mkt_msg = "Anúncio encerrado com sucesso.";
        $mkt_type = "success";
    }
}

$filter_type = isset($_GET['tipo']) ? strtoupper(trim($_GET['tipo'])) : '';
$where_mkt = "status = 'OPEN'";
if (in_array($filter_type, ['VENDA', 'COMPRA', 'TROCA'])) {
    $where_mkt .= " AND listing_type = '" . dravaryn_sql_esc($filter_type) . "'";
}

$listings = [];
$lq = @mssql_query("SELECT id, account_id, char_name, listing_type, category, item_name, price_text, notes, created_at FROM public.dravaryn_market_listings WHERE $where_mkt ORDER BY id DESC LIMIT 60");
if ($lq) {
    while ($lr = @mssql_fetch_assoc($lq)) {
        $listings[] = $lr;
    }
}
?>

<section class="subpage-container" style="padding: 20px 0 60px;">
  <div class="subpage-glass-box">
    <div class="section-vanguard-header">
      <h3><i class="fa fa-handshake-o text-gold"></i> MERCADO DA <span>COMUNIDADE (OFFLINE)</span></h3>
      <p>Anuncie compra, venda e troca de itens mesmo quando estiver offline — combine o trade em Lorencia ou no Chat de Voz!</p>
    </div>

    <?php if (!empty($mkt_msg)): ?>
      <div class="alert alert-<?=$mkt_type;?>" style="background:rgba(15,23,42,0.9);border:1px solid <?=$mkt_type==='success'?'#52e591':'#f59e0b';?>;color:#fff;margin-bottom:18px;">
        <?=htmlspecialchars($mkt_msg, ENT_QUOTES, 'UTF-8');?>
      </div>
    <?php endif; ?>

    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin:18px 0;">
      <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <a href="site.php?p=mercado" class="btn <?=$filter_type===''?'btn-cta-gold':'btn-nav-login';?>" style="padding:7px 14px;font-size:12px;">TODOS</a>
        <a href="site.php?p=mercado&tipo=VENDA" class="btn <?=$filter_type==='VENDA'?'btn-cta-gold':'btn-nav-login';?>" style="padding:7px 14px;font-size:12px;">VENDENDO</a>
        <a href="site.php?p=mercado&tipo=COMPRA" class="btn <?=$filter_type==='COMPRA'?'btn-cta-gold':'btn-nav-login';?>" style="padding:7px 14px;font-size:12px;">COMPRANDO</a>
        <a href="site.php?p=mercado&tipo=TROCA" class="btn <?=$filter_type==='TROCA'?'btn-cta-gold':'btn-nav-login';?>" style="padding:7px 14px;font-size:12px;">TROCANDO</a>
      </div>

      <?php if ($is_logged): ?>
        <button type="button" class="btn btn-cta-gold" data-toggle="modal" data-target="#newListingModal" style="padding:8px 18px;font-size:13px;">
          <i class="fa fa-plus"></i> PUBLICAR ANÚNCIO
        </button>
      <?php else: ?>
        <button type="button" class="btn btn-nav-login" data-toggle="modal" data-target="#loginModal" style="padding:8px 18px;font-size:13px;">
          <i class="fa fa-lock"></i> ENTRAR PARA ANUNCIAR
        </button>
      <?php endif; ?>
    </div>

    <div class="table-responsive">
      <table class="vanguard-table">
        <thead>
          <tr>
            <th style="width:95px;">TIPO</th>
            <th>ITEM / DESCRIÇÃO</th>
            <th>CATEGORIA</th>
            <th>PREÇO / PROPOSTA</th>
            <th>PERSONAGEM</th>
            <th style="width:110px;">DATA</th>
            <th style="width:80px;"></th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($listings)): ?>
            <tr>
              <td colspan="7" style="text-align:center;color:#94a3b8;padding:30px;">
                Nenhum anúncio aberto ainda — seja o primeiro a negociar no Mercado da Comunidade!
              </td>
            </tr>
          <?php else: foreach ($listings as $l):
            $is_owner = ($is_logged && $acc_id_mkt !== '' && $l['account_id'] === $acc_id_mkt);
            $badge_bg = $l['listing_type'] === 'VENDA' ? 'rgba(82,229,145,0.18);color:#52e591;border:1px solid rgba(82,229,145,0.45)' :
                        ($l['listing_type'] === 'COMPRA' ? 'rgba(56,189,248,0.18);color:#38bdf8;border:1px solid rgba(56,189,248,0.45)' :
                         'rgba(212,175,55,0.18);color:#ffd700;border:1px solid rgba(212,175,55,0.45)');
            $is_char_on = isset($online_lookup[strtolower(trim($l['char_name']))]);
          ?>
            <tr>
              <td><span style="display:inline-block;padding:2px 8px;border-radius:12px;font-size:10.5px;font-weight:800;<?=$badge_bg;?>"><?=htmlspecialchars($l['listing_type'], ENT_QUOTES, 'UTF-8');?></span></td>
              <td>
                <strong style="color:#fff;font-size:14px;"><?=htmlspecialchars($l['item_name'], ENT_QUOTES, 'UTF-8');?></strong>
                <?php if (!empty($l['notes'])): ?>
                  <div style="font-size:12px;color:#94a3b8;margin-top:2px;"><?=htmlspecialchars($l['notes'], ENT_QUOTES, 'UTF-8');?></div>
                <?php endif; ?>
              </td>
              <td><span class="class-badge"><?=htmlspecialchars($l['category'], ENT_QUOTES, 'UTF-8');?></span></td>
              <td style="color:#ffd700;font-weight:700;"><?=htmlspecialchars($l['price_text'], ENT_QUOTES, 'UTF-8');?></td>
              <td>
                <strong style="color:#e2e8f0;"><?=htmlspecialchars($l['char_name'], ENT_QUOTES, 'UTF-8');?></strong>
                <?php if ($is_char_on): ?>
                  <span style="display:inline-block;margin-left:5px;padding:1px 5px;font-size:9.5px;font-weight:800;border-radius:8px;background:rgba(82,229,145,0.18);color:#52e591;border:1px solid rgba(82,229,145,0.45);">ON</span>
                <?php endif; ?>
              </td>
              <td style="font-size:12px;color:#94a3b8;"><?=date('d/m H:i', strtotime($l['created_at']));?></td>
              <td>
                <?php if ($is_owner): ?>
                  <form method="post" style="margin:0;">
                    <input type="hidden" name="mkt_action" value="close">
                    <input type="hidden" name="listing_id" value="<?=(int)$l['id'];?>">
                    <button type="submit" class="btn btn-xs btn-danger" onclick="return confirm('Encerrar este anúncio?');">Fechar</button>
                  </form>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</section>

<?php if ($is_logged): ?>
<div class="modal fade" id="newListingModal" tabindex="-1" role="dialog">
  <div class="modal-dialog" role="document">
    <div class="modal-content modal-glass">
      <div class="modal-header">
        <button type="button" class="close text-gold" data-dismiss="modal">&times;</button>
        <h4 class="modal-title font-cinzel text-gold"><i class="fa fa-plus-circle"></i> NOVO ANÚNCIO NO MERCADO</h4>
      </div>
      <form method="post">
        <input type="hidden" name="mkt_action" value="create">
        <div class="modal-body">
          <div class="row">
            <div class="col-xs-6 form-group">
              <label class="text-gold" style="font-size:12px;">Tipo:</label>
              <select name="listing_type" class="form-control luxury-input">
                <option value="VENDA">Venda</option>
                <option value="COMPRA">Compra</option>
                <option value="TROCA">Troca</option>
              </select>
            </div>
            <div class="col-xs-6 form-group">
              <label class="text-gold" style="font-size:12px;">Categoria:</label>
              <select name="category" class="form-control luxury-input">
                <option>Set/Armadura</option>
                <option>Arma/Escudo</option>
                <option>Magia/Orb</option>
                <option>Jóias</option>
                <option>Asas/Capa</option>
                <option>Quest/Box</option>
                <option>Outro</option>
              </select>
            </div>
          </div>
          <div class="form-group">
            <label class="text-gold" style="font-size:12px;">Nome do Item:</label>
            <input type="text" name="item_name" class="form-control luxury-input" placeholder="Ex: Armor Dragon +9 +Luck" maxlength="110" required>
          </div>
          <div class="row">
            <div class="col-xs-6 form-group">
              <label class="text-gold" style="font-size:12px;">Preço / O que aceita:</label>
              <input type="text" name="price_text" class="form-control luxury-input" placeholder="Ex: 5 Bless ou 3kk Zen" maxlength="75" required>
            </div>
            <div class="col-xs-6 form-group">
              <label class="text-gold" style="font-size:12px;">Personagem para contato:</label>
              <?php if (!empty($my_chars)): ?>
                <select name="char_name" class="form-control luxury-input">
                  <?php foreach ($my_chars as $mc): ?>
                    <option value="<?=htmlspecialchars($mc, ENT_QUOTES, 'UTF-8');?>"><?=htmlspecialchars($mc, ENT_QUOTES, 'UTF-8');?></option>
                  <?php endforeach; ?>
                </select>
              <?php else: ?>
                <input type="text" name="char_name" class="form-control luxury-input" value="<?=htmlspecialchars($user_login, ENT_QUOTES, 'UTF-8');?>">
              <?php endif; ?>
            </div>
          </div>
          <div class="form-group">
            <label class="text-gold" style="font-size:12px;">Observações (opcional):</label>
            <input type="text" name="notes" class="form-control luxury-input" placeholder="Ex: Manda whisper ou nos vemos no bar de Lorencia" maxlength="240">
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-cta-gold">PUBLICAR ANÚNCIO</button>
        </div>
      </form>
    </div>
  </div>
</div>
<?php endif; ?>
