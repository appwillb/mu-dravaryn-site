<?php
/**
 * MU Dravaryn - Guia Oficial & Banco de Dados do Servidor
 * Valores 100% sincronizados com a configuração real do OpenMU.
 */

if (!defined('DRAVARYN_PORTAL')) {
    header("Location: site.php?p=guia");
    exit();
}
?>

<section class="subpage-container" style="padding: 20px 0 60px;">
  <div class="subpage-glass-box">
    <div class="section-vanguard-header">
      <h3><i class="fa fa-book text-gold"></i> GUIA &amp; <span>BANCO DE DADOS OFICIAL</span></h3>
      <p>Informações reais da configuração do servidor MU Dravaryn — magias, NPCs, drops, quests, spots e regras de reset</p>
    </div>

    <!-- Destaques de Qualidade de Vida -->
    <div class="row" style="margin: 22px 0 18px;">
      <div class="col-md-3 col-sm-6" style="margin-bottom:12px;">
        <div style="background:rgba(82,229,145,0.1);border:1px solid rgba(82,229,145,0.45);border-radius:10px;padding:14px;text-align:center;height:100%;">
          <i class="fa fa-magic fa-lg" style="color:#52e591;"></i>
          <div style="font-size:15px;font-weight:800;color:#fff;margin-top:6px;">Buff da Elfa até Lv 400</div>
          <div style="font-size:12px;color:#94a3b8;margin-top:3px;">Shadow Phantom (60 min) acompanha você até o 1º Reset!</div>
        </div>
      </div>
      <div class="col-md-3 col-sm-6" style="margin-bottom:12px;">
        <div style="background:rgba(212,175,55,0.1);border:1px solid rgba(212,175,55,0.45);border-radius:10px;padding:14px;text-align:center;height:100%;">
          <i class="fa fa-flask fa-lg text-gold"></i>
          <div style="font-size:15px;font-weight:800;color:#fff;margin-top:6px;">Poções Stack 255</div>
          <div style="font-size:12px;color:#94a3b8;margin-top:3px;">HP, MP, Antidote, SD e Complex até 255 por espaço!</div>
        </div>
      </div>
      <div class="col-md-3 col-sm-6" style="margin-bottom:12px;">
        <div style="background:rgba(56,189,248,0.1);border:1px solid rgba(56,189,248,0.45);border-radius:10px;padding:14px;text-align:center;height:100%;">
          <i class="fa fa-diamond fa-lg" style="color:#38bdf8;"></i>
          <div style="font-size:15px;font-weight:800;color:#fff;margin-top:6px;">Drops Rebalanceados</div>
          <div style="font-size:12px;color:#94a3b8;margin-top:3px;">Jóias 0,5% · Exc 0,1% · Quest 2,5% · Magias 1,5%!</div>
        </div>
      </div>
      <div class="col-md-3 col-sm-6" style="margin-bottom:12px;">
        <div style="background:rgba(244,63,94,0.1);border:1px solid rgba(244,63,94,0.45);border-radius:10px;padding:14px;text-align:center;height:100%;">
          <i class="fa fa-refresh fa-lg" style="color:#fb7185;"></i>
          <div style="font-size:15px;font-weight:800;color:#fff;margin-top:6px;">Reset no Nível 400</div>
          <div style="font-size:12px;color:#94a3b8;margin-top:3px;">+1.500 pts/reset (× resets) · Magias mantidas!</div>
        </div>
      </div>
    </div>

    <!-- Navegação por Abas -->
    <ul class="nav nav-pills" style="margin:15px 0 22px;display:flex;flex-wrap:wrap;gap:8px;">
      <li class="active"><a data-toggle="pill" href="#guia-magias" style="background:rgba(212,175,55,0.15);border:1px solid rgba(212,175,55,0.4);color:#ffd700;font-weight:700;"><i class="fa fa-book"></i> Magias &amp; NPCs</a></li>
      <li><a data-toggle="pill" href="#guia-drops" style="background:rgba(15,23,42,0.8);border:1px solid rgba(255,255,255,0.15);color:#cbd5e1;font-weight:700;"><i class="fa fa-diamond"></i> Drops &amp; Taxas</a></li>
      <li><a data-toggle="pill" href="#guia-quests" style="background:rgba(15,23,42,0.8);border:1px solid rgba(255,255,255,0.15);color:#cbd5e1;font-weight:700;"><i class="fa fa-trophy"></i> Itens de Quest</a></li>
      <li><a data-toggle="pill" href="#guia-spots" style="background:rgba(15,23,42,0.8);border:1px solid rgba(255,255,255,0.15);color:#cbd5e1;font-weight:700;"><i class="fa fa-map-marker"></i> Mapas &amp; Spots</a></li>
      <li><a data-toggle="pill" href="#guia-reset" style="background:rgba(15,23,42,0.8);border:1px solid rgba(255,255,255,0.15);color:#cbd5e1;font-weight:700;"><i class="fa fa-refresh"></i> Regras de Reset</a></li>
    </ul>

    <div class="tab-content">
      <!-- ABA 1: MAGIAS E ONDE COMPRAR / DROPAR -->
      <div id="guia-magias" class="tab-pane fade in active">
        <div class="table-responsive">
          <table class="vanguard-table">
            <thead>
              <tr>
                <th>MAGIA / ORB / SCROLL</th>
                <th>CLASSE</th>
                <th>COMPRAR NO NPC (ZEN)</th>
                <th>TAMBÉM DROPA EM</th>
                <th style="text-align:center;">CHANCE</th>
              </tr>
            </thead>
            <tbody>
              <tr>
                <td><strong style="color:#ffd700;">Scroll of Evil Spirit</strong></td>
                <td><span class="class-badge">DW / SM / MG</span></td>
                <td>Pasi The Mage (Lorencia) • Izabel (Devias)</td>
                <td>Lost Tower 1–7, Atlans (Mobs Lv 45–85)</td>
                <td style="text-align:center;color:#52e591;font-weight:800;">1,5%</td>
              </tr>
              <tr>
                <td><strong style="color:#fff;">Scroll of Hellfire</strong></td>
                <td><span class="class-badge">DW / SM / MG</span></td>
                <td>Pasi The Mage (Lorencia) • Izabel (Devias)</td>
                <td>Lost Tower 3–7, Atlans (Mobs Lv 45–85)</td>
                <td style="text-align:center;color:#52e591;font-weight:800;">1,5%</td>
              </tr>
              <tr>
                <td><strong style="color:#fff;">Scroll of Aqua Beam</strong></td>
                <td><span class="class-badge">DW / SM / MG</span></td>
                <td>Pasi The Mage (Lorencia) • Izabel (Devias)</td>
                <td>Lost Tower 7, Atlans 2–3 (Mobs Lv 45–85)</td>
                <td style="text-align:center;color:#52e591;font-weight:800;">1,5%</td>
              </tr>
              <tr>
                <td><strong style="color:#fff;">Scroll of Cometfall / Inferno</strong></td>
                <td><span class="class-badge">DW / SM / MG</span></td>
                <td>Izabel The Wizard (Devias)</td>
                <td>Tarkan / Icarus (pool geral 40%)</td>
                <td style="text-align:center;color:#38bdf8;font-weight:700;">Pool 40%</td>
              </tr>
              <tr>
                <td><strong style="color:#ffd700;">Orb of Twisting Slash</strong></td>
                <td><span class="class-badge">DK / BK / MG</span></td>
                <td>Hanzo The Blacksmith (Lorencia)</td>
                <td>Lost Tower 1–7, Atlans (Mobs Lv 45–85)</td>
                <td style="text-align:center;color:#52e591;font-weight:800;">1,5%</td>
              </tr>
              <tr>
                <td><strong style="color:#fff;">Orb of Death Stab</strong></td>
                <td><span class="class-badge">DK / BK</span></td>
                <td>Hanzo The Blacksmith (Lorencia)</td>
                <td>Lost Tower 5–7, Atlans, Tarkan (Lv 45–85)</td>
                <td style="text-align:center;color:#52e591;font-weight:800;">1,5%</td>
              </tr>
              <tr>
                <td><strong style="color:#fff;">Orb of Rageful Blow</strong></td>
                <td><span class="class-badge">BK</span></td>
                <td>Hanzo The Blacksmith (Lorencia)</td>
                <td>Tarkan / Icarus (pool geral 40%)</td>
                <td style="text-align:center;color:#38bdf8;font-weight:700;">Pool 40%</td>
              </tr>
              <tr>
                <td><strong style="color:#ffd700;">Orb of Penetration</strong></td>
                <td><span class="class-badge">Fairy Elf / ME</span></td>
                <td>Elf Lala (Noria)</td>
                <td>Lost Tower 4–7, Atlans (Mobs Lv 45–85)</td>
                <td style="text-align:center;color:#52e591;font-weight:800;">1,5%</td>
              </tr>
              <tr>
                <td><strong style="color:#fff;">Orb of Ice Arrow</strong></td>
                <td><span class="class-badge">Muse Elf / HE</span></td>
                <td>Elf Lala (Noria)</td>
                <td>Tarkan / Aida / Icarus (pool geral 40%)</td>
                <td style="text-align:center;color:#38bdf8;font-weight:700;">Pool 40%</td>
              </tr>
              <tr>
                <td><strong style="color:#fff;">Crystal of Multi-Shot</strong></td>
                <td><span class="class-badge">Fairy Elf / ME</span></td>
                <td>Elf Lala (Noria)</td>
                <td>Icarus / Kanturu (pool geral 40%)</td>
                <td style="text-align:center;color:#38bdf8;font-weight:700;">Pool 40%</td>
              </tr>
              <tr>
                <td><strong style="color:#ffd700;">Orb of Fire Slash (MG)</strong></td>
                <td><span class="class-badge">MG / DM</span></td>
                <td>Marce (Elbeland 37, 218)</td>
                <td>Lost Tower / Atlans / Tarkan (Mobs Lv 45–85)</td>
                <td style="text-align:center;color:#52e591;font-weight:800;">1,5%</td>
              </tr>
              <tr>
                <td><strong style="color:#ffd700;">Scroll of FireBurst (DL)</strong></td>
                <td><span class="class-badge">DL / LE</span></td>
                <td>Pasi (Lorencia 118, 113) • Marce (Elbeland 37, 218)</td>
                <td>Lost Tower / Atlans / Tarkan (Mobs Lv 45–85)</td>
                <td style="text-align:center;color:#52e591;font-weight:800;">1,5%</td>
              </tr>
              <tr>
                <td><strong style="color:#fff;">Scroll of Critical Damage (DL)</strong></td>
                <td><span class="class-badge">DL / LE</span></td>
                <td>Marce (Elbeland 37, 218)</td>
                <td>Lost Tower / Atlans / Tarkan (Mobs Lv 45–85)</td>
                <td style="text-align:center;color:#52e591;font-weight:800;">1,5%</td>
              </tr>
              <tr>
                <td><strong style="color:#fff;">Scroll of Electric Spark (DL)</strong></td>
                <td><span class="class-badge">DL / LE</span></td>
                <td>Marce (Elbeland 37, 218)</td>
                <td>Tarkan / Icarus (pool geral 40%)</td>
                <td style="text-align:center;color:#38bdf8;font-weight:700;">Pool 40%</td>
              </tr>
              <tr>
                <td><strong style="color:#ffd700;">Drain Life / Sleep / Chain Lightning / Damage Reflection (SUM)</strong></td>
                <td><span class="class-badge">SUM / BS</span></td>
                <td>Marce (Elbeland 37, 218)</td>
                <td>Lost Tower / Atlans / Tarkan (Mobs Lv 45–85)</td>
                <td style="text-align:center;color:#52e591;font-weight:800;">1,5%</td>
              </tr>
              <tr>
                <td><strong style="color:#fff;">Book of Sahamutt / Book of Neil (SUM)</strong></td>
                <td><span class="class-badge">SUM / BS</span></td>
                <td>Marce (Elbeland 37, 218)</td>
                <td>Lost Tower / Atlans / Tarkan (Mobs Lv 45–85)</td>
                <td style="text-align:center;color:#52e591;font-weight:800;">1,5%</td>
              </tr>
              <tr>
                <td><strong style="color:#fff;">Lightning Shock (Red Storm) / Berserker (SUM)</strong></td>
                <td><span class="class-badge">SUM / BS</span></td>
                <td>Marce (Elbeland 37, 218)</td>
                <td>Tarkan / Icarus (pool geral 40%)</td>
                <td style="text-align:center;color:#38bdf8;font-weight:700;">Pool 40%</td>
              </tr>
              <tr>
                <td><strong style="color:#ffd700;">Chain Drive / Increase Block (RF)</strong></td>
                <td><span class="class-badge">RF / FM</span></td>
                <td>Marce (Elbeland 37, 218)</td>
                <td>Lost Tower / Atlans / Tarkan (Mobs Lv 45–85)</td>
                <td style="text-align:center;color:#52e591;font-weight:800;">1,5%</td>
              </tr>
              <tr>
                <td><strong style="color:#fff;">Dragon Roar / Increase Health (RF)</strong></td>
                <td><span class="class-badge">RF / FM</span></td>
                <td>Marce (Elbeland 37, 218)</td>
                <td>Tarkan / Icarus (pool geral 40%)</td>
                <td style="text-align:center;color:#38bdf8;font-weight:700;">Pool 40%</td>
              </tr>
              <tr>
                <td><strong style="color:#fff;">Magias Básicas (Fire Ball, Poison, Healing, etc.)</strong></td>
                <td><span class="class-badge">Todas</span></td>
                <td>Pasi (Lorencia) · Elf Lala (Noria) · Marce (Elbeland)</td>
                <td>Lorencia / Noria / Devias / Dungeon</td>
                <td style="text-align:center;color:#52e591;font-weight:700;">NPC</td>
              </tr>
              <tr>
                <td><strong style="color:#94a3b8;">Magias Avançadas (Nova, Fire Scream, Chaotic Diseier, Gigantic Storm, Flame Strike, Dark Side, Dragon Slasher, Ignore Defense, Weakness, Innovation)</strong></td>
                <td><span class="class-badge">Avançadas</span></td>
                <td>Exclusivo de farm (Drop!)</td>
                <td>Icarus, Kanturu, Karutan, Swamp (Lv 93+)</td>
                <td style="text-align:center;color:#fbbf24;font-weight:700;">Farm</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- ABA 2: DROPS & TAXAS REAIS -->
      <div id="guia-drops" class="tab-pane fade">
        <div class="table-responsive">
          <table class="vanguard-table">
            <thead>
              <tr>
                <th>CATEGORIA DE DROP</th>
                <th>ITENS INCLUÍDOS</th>
                <th>ONDE DROPA</th>
                <th style="text-align:center;">TAXA REAL</th>
              </tr>
            </thead>
            <tbody>
              <tr>
                <td><strong style="color:#ffd700;">Equipamentos Intermediários (+4 Zen — Todas as 7 Classes)</strong></td>
                <td><strong>DK:</strong> Plate +4, Tower/Dragon Shield +4, Crystal Morning Star +4 · <strong>DW:</strong> Legendary +4, Legendary Staff +4, Legendary/Elemental Shield +4 · <strong>Elf:</strong> Guardian +4 · <strong>MG:</strong> Storm Crow +4, Rune/Thunder Blade +4 · <strong>DL:</strong> Light Plate +4, Battle/Master Scepter +4 · <strong>SUM:</strong> Red Wing +4, Red Wing Stick +4 · <strong>RF:</strong> Sacred +4, Sacred Glove +4</td>
                <td><strong>Alex</strong> (Lorencia 62,130) · <strong>Zienna</strong> (Devias) · <strong>Eo</strong> (Noria 195,124) · <strong>Marce</strong> (Elbeland 37,218) · <strong>Silvia</strong> (Elbeland 44,229) · <strong>Rhea</strong> (Elbeland 29,237)</td>
                <td style="text-align:center;color:#52e591;font-weight:800;">NPC (Zen)</td>
              </tr>
              <tr>
                <td><strong style="color:#fff;">Zen</strong></td>
                <td>Moedas de Zen</td>
                <td>Todos os mapas</td>
                <td style="text-align:center;color:#52e591;font-weight:800;">50%</td>
              </tr>
              <tr>
                <td><strong style="color:#fff;">Itens Comuns &amp; Equipamentos</strong></td>
                <td>Sets, armas, escudos, scrolls e orbs da faixa do monstro</td>
                <td>Todos os mapas (conforme nível do mob)</td>
                <td style="text-align:center;color:#52e591;font-weight:800;">40%</td>
              </tr>
              <tr>
                <td><strong style="color:#ffd700;">Jóias Básicas</strong></td>
                <td>Jewel of Bless, Soul, Chaos, Life e Creation</td>
                <td>Qualquer mapa (mais eficiente em spots densos!)</td>
                <td style="text-align:center;color:#ffd700;font-weight:800;">0,5%</td>
              </tr>
              <tr>
                <td><strong style="color:#38bdf8;">Itens Excelentes</strong></td>
                <td>Armas e armaduras Excelentes aleatórias</td>
                <td>Todos os mapas + Box of Kundun +1 a +5</td>
                <td style="text-align:center;color:#38bdf8;font-weight:800;">0,1%</td>
              </tr>
              <tr>
                <td><strong style="color:#52e591;">Magias Essenciais (17 skills — 7 classes)</strong></td>
                <td>Evil Spirit, Hellfire, Aqua Beam, Twisting Slash, Penetration, Death Stab, Fire Slash, FireBurst, Critical Damage, Drain Life, Sleep, Chain Lightning, Damage Reflection, Sahamutt, Neil, Chain Drive, Increase Block</td>
                <td>Mobs Lv 45–85 (Lost Tower 1–7, Atlans, Tarkan)</td>
                <td style="text-align:center;color:#52e591;font-weight:800;">1,5%</td>
              </tr>
              <tr>
                <td><strong style="color:#fbbf24;">Symbol of Kundun (+1 a +7)</strong></td>
                <td>Junte 5 símbolos para abrir portal de Kalima</td>
                <td>Mobs Lv 25–255</td>
                <td style="text-align:center;color:#fbbf24;font-weight:800;">0,3%</td>
              </tr>
              <tr>
                <td><strong style="color:#fb7185;">Loch's Feather / Crest of Monarch</strong></td>
                <td>Materiais para Asas Level 2</td>
                <td>Icarus / Mobs Lv 82+</td>
                <td style="text-align:center;color:#fb7185;font-weight:800;">0,1%</td>
              </tr>
              <tr>
                <td><strong style="color:#a78bfa;">Dark Raven / Dark Horse Spirit</strong></td>
                <td>Espíritos de montaria e corvo do Dark Lord</td>
                <td>Mobs Lv 96+ / Lv 102+</td>
                <td style="text-align:center;color:#a78bfa;font-weight:800;">0,1%</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- ABA 3: ITENS DE QUEST -->
      <div id="guia-quests" class="tab-pane fade">
        <div class="table-responsive">
          <table class="vanguard-table">
            <thead>
              <tr>
                <th>ITEM DE QUEST</th>
                <th>CLASSE / EVOLUÇÃO</th>
                <th>FAIXA DE MOB (LV)</th>
                <th>MAPAS RECOMENDADOS</th>
                <th style="text-align:center;">TAXA REAL</th>
              </tr>
            </thead>
            <tbody>
              <tr>
                <td><strong style="color:#ffd700;">Scroll of Emperor</strong></td>
                <td>DW / DK / Elf / Sum (2ª classe - Parte 1)</td>
                <td>Lv 45 – 60</td>
                <td>Lost Tower 1–4, Dungeon 3</td>
                <td style="text-align:center;color:#52e591;font-weight:800;">2,5%</td>
              </tr>
              <tr>
                <td><strong style="color:#fff;">Broken Sword</strong></td>
                <td>Dark Knight → Blade Knight</td>
                <td>Lv 62 – 76</td>
                <td>Lost Tower 5–7, Atlans 2</td>
                <td style="text-align:center;color:#52e591;font-weight:800;">2,5%</td>
              </tr>
              <tr>
                <td><strong style="color:#fff;">Tear of Elf</strong></td>
                <td>Fairy Elf → Muse Elf</td>
                <td>Lv 62 – 76</td>
                <td>Lost Tower 5–7, Atlans 2</td>
                <td style="text-align:center;color:#52e591;font-weight:800;">2,5%</td>
              </tr>
              <tr>
                <td><strong style="color:#fff;">Soul Shard of Wizard</strong></td>
                <td>Dark Wizard → Soul Master</td>
                <td>Lv 62 – 76</td>
                <td>Lost Tower 5–7, Atlans 2</td>
                <td style="text-align:center;color:#52e591;font-weight:800;">2,5%</td>
              </tr>
              <tr>
                <td><strong style="color:#fff;">Eye of Abyssal</strong></td>
                <td>Summoner → Bloody Summoner</td>
                <td>Lv 62 – 76</td>
                <td>Lost Tower 5–7, Atlans 2</td>
                <td style="text-align:center;color:#52e591;font-weight:800;">2,5%</td>
              </tr>
              <tr>
                <td><strong style="color:#ffd700;">Ring of Honor / Dark Stone</strong></td>
                <td>Quest Marlon (Combo &amp; Pontos Extras)</td>
                <td>Lv 72 – 108</td>
                <td>Tarkan 1–2, Aida 1–2, Icarus</td>
                <td style="text-align:center;color:#52e591;font-weight:800;">2,5%</td>
              </tr>
              <tr>
                <td><strong style="color:#fb7185;">Flame of Death Beam Knight</strong></td>
                <td>3ª Classe (Barracks)</td>
                <td>Tarkan 2 (Death Beam Knight)</td>
                <td>Tarkan 2</td>
                <td style="text-align:center;color:#38bdf8;font-weight:800;">3,0%</td>
              </tr>
              <tr>
                <td><strong style="color:#fb7185;">Horn of Hell Maine</strong></td>
                <td>3ª Classe (Barracks)</td>
                <td>Aida 2 (Hell Maine)</td>
                <td>Aida 2</td>
                <td style="text-align:center;color:#38bdf8;font-weight:800;">4,0%</td>
              </tr>
              <tr>
                <td><strong style="color:#fb7185;">Feather of Dark Phoenix</strong></td>
                <td>3ª Classe (Barracks)</td>
                <td>Icarus (Dark Phoenix)</td>
                <td>Icarus</td>
                <td style="text-align:center;color:#38bdf8;font-weight:800;">5,0%</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- ABA 4: MAPAS & SPOTS RECOMENDADOS -->
      <div id="guia-spots" class="tab-pane fade">
        <div class="alert alert-info" style="background:rgba(82,229,145,0.1);border:1px solid rgba(82,229,145,0.35);color:#e2e8f0;margin-bottom:18px;">
          <i class="fa fa-info-circle" style="color:#52e591;"></i>
          <strong>Dica de ouro:</strong> Pegue o <strong>Buff da Elf Soldier</strong> na saída de Lorencia, Noria ou Devias — ele dura <strong>60 minutos</strong> e agora funciona até o <strong>Nível 400</strong>! Além disso, os spots de <strong>Lost Tower, Atlans, Aida e Tarkan</strong> foram densificados com respawn de até 10s.
        </div>
        <div class="table-responsive">
          <table class="vanguard-table">
            <thead>
              <tr>
                <th>FAIXA DE LEVEL</th>
                <th>MAPAS RECOMENDADOS</th>
                <th>MONSTROS / FOCO</th>
                <th>OBSERVAÇÃO</th>
              </tr>
            </thead>
            <tbody>
              <tr>
                <td><strong style="color:#ffd700;">1 – 50</strong></td>
                <td>Lorencia / Noria / Elbeland</td>
                <td>Spider, Budge Dragon, Goblin</td>
                <td>Compre poções (stack 255) e pegue Buff da Elfa!</td>
              </tr>
              <tr>
                <td><strong style="color:#ffd700;">50 – 120</strong></td>
                <td>Devias 1–3 / Dungeon 1–3</td>
                <td>Yeti, Elite Yeti, Cyclops, Skeleton</td>
                <td>Ao chegar no Lv 100 resgate seu 1º Marco no Painel!</td>
              </tr>
              <tr>
                <td><strong style="color:#ffd700;">120 – 200</strong></td>
                <td>Lost Tower 1–4</td>
                <td>Shadow (Lv 47), Poison Shadow (Lv 50), Death Cow (Lv 57)</td>
                <td>Drops de Scroll of Emperor (2,5%) e Evil Spirit (1,5%)!</td>
              </tr>
              <tr>
                <td><strong style="color:#ffd700;">200 – 260</strong></td>
                <td>Lost Tower 5–7 / Atlans 1–2</td>
                <td>Devil (Lv 60), Death Knight (Lv 62), Death Gorgon (Lv 64)</td>
                <td>Spots densificados + respawn até 10s • Itens da 2ª classe!</td>
              </tr>
              <tr>
                <td><strong style="color:#ffd700;">260 – 330</strong></td>
                <td>Tarkan 1–2 / Aida 1–2</td>
                <td>Mutant, Bloody Wolf, Iron Wheel, Death Tree</td>
                <td>Excelente para Jóias (0,5%), Zen e Quest do Marlon (2,5%)!</td>
              </tr>
              <tr>
                <td><strong style="color:#ffd700;">330 – 400</strong></td>
                <td>Icarus / Kanturu / Karutan / Arena</td>
                <td>Phoenix, Persona, Twin Tail, Spots de Arena</td>
                <td>Itens de 3ª classe, Loch's Feather e prepara para Reset!</td>
              </tr>
            </tbody>
          </table>
        </div>
        <div style="margin-top:16px;text-align:right;">
          <a href="site.php?p=eventos" class="btn btn-cta-gold" style="padding:9px 18px;font-size:13px;">
            <i class="fa fa-clock-o"></i> VER HORÁRIOS DOS EVENTOS
          </a>
        </div>
      </div>

      <!-- ABA 5: REGRAS COMPLETAS DE RESET -->
      <div id="guia-reset" class="tab-pane fade">
        <div class="table-responsive">
          <table class="vanguard-table">
            <thead>
              <tr>
                <th style="width:320px;">PERGUNTA</th>
                <th>RESPOSTA OFICIAL (OPENMU)</th>
              </tr>
            </thead>
            <tbody>
              <tr>
                <td><strong style="color:#ffd700;">Qual é o level necessário para resetar?</strong></td>
                <td><strong>Nível 400</strong> (tanto in-game pelo NPC/comando <code>/reset</code> quanto no Painel do Jogador). Após resetar, o personagem retorna ao <strong>Nível 10</strong> em Lorencia.</td>
              </tr>
              <tr>
                <td><strong style="color:#ffd700;">Os pontos são cumulativos ou pontuativos?</strong></td>
                <td><strong>Pontuativo por fórmula fixa:</strong> ao resetar, você recebe <strong>1.500 × número de resets</strong> pontos livres (substituindo os pontos anteriores). Exemplo: 1º reset = 1.500 pts · 2º reset = 3.000 pts · 10º reset = 15.000 pts!</td>
              </tr>
              <tr>
                <td><strong style="color:#ffd700;">Os atributos (STR/AGI/VIT/ENE) são zerados?</strong></td>
                <td><strong>Sim</strong> — ao resetar no OpenMU, os atributos retornam à base da classe para você redistribuir livremente todos os pontos do reset na sua build.</td>
              </tr>
              <tr>
                <td><strong style="color:#ffd700;">Existe diferenciação entre as classes?</strong></td>
                <td>As 7 classes seguem a mesma regra de <strong>1.500 pts × resets</strong> e Nível 400. A diferença está nos pontos ganhos por level (DK/DW/ELF/SUM = 5 pts/lv · MG/DL/RF = 7 pts/lv) e na base inicial de atributos.</td>
              </tr>
              <tr>
                <td><strong style="color:#ffd700;">O level ou o custo em Zen aumentam?</strong></td>
                <td>O level é <strong>sempre 400</strong>. O custo de Zen no comando in-game é progressivo simbólico (multiplica pelo número de resets).</td>
              </tr>
              <tr>
                <td><strong style="color:#ffd700;">Existe limite de resets ou Master Reset?</strong></td>
                <td><strong>Sem limite de resets</strong> atualmente. O <strong>Master Reset</strong> do motor OpenMU ainda está em planejamento/não ativado no servidor de jogo.</td>
              </tr>
              <tr>
                <td><strong style="color:#ffd700;">Magias e habilidades são mantidas após o reset?</strong></td>
                <td><strong>Sim!</strong> Todas as magias, orbs e habilidades aprendidas pelo personagem são mantidas após resetar (basta readquirir os atributos necessários caso a skill peça energia/força).</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</section>
