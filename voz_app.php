<?php
/**
 * MU Dravaryn - Chat de Voz Oficial (WebRTC P2P Integrado ao OpenMU)
 * Pode rodar em janela compacta pelo Launcher (voz_app.php) ou dentro do portal (site.php?p=voz).
 */
$is_embedded = defined('DRAVARYN_PORTAL');
if (!$is_embedded) {
    require_once("inclu/config_index.php");
}
?>
<?php if (!$is_embedded): ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>MU Dravaryn • Chat de Voz</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
  <style>
    * { box-sizing: border-box; }
    body { margin: 0; background: #090b12; color: #e2e8f0; font-family: 'Segoe UI', system-ui, sans-serif; }
  </style>
</head>
<body>
<?php endif; ?>

<style>
  .voz-wrap { max-width: 920px; margin: <?= $is_embedded ? '0 auto' : '12px auto'; ?>; padding: 16px; }
  .voz-card { background: linear-gradient(145deg, #101524 0%, #0b0e18 100%); border: 1px solid rgba(212,175,55,0.35); border-radius: 14px; padding: 20px; box-shadow: 0 12px 32px rgba(0,0,0,0.55); }
  .voz-head { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; border-bottom: 1px solid rgba(212,175,55,0.2); padding-bottom: 14px; margin-bottom: 16px; }
  .voz-title { margin: 0; font-size: 20px; font-weight: 800; color: #ffd700; display: flex; align-items: center; gap: 10px; }
  .voz-pill { display: inline-flex; align-items: center; gap: 6px; padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 700; background: rgba(82,229,145,0.14); color: #52e591; border: 1px solid rgba(82,229,145,0.4); }
  .voz-grid { display: grid; grid-template-columns: 280px 1fr; gap: 16px; }
  @media (max-width: 720px) { .voz-grid { grid-template-columns: 1fr; } }
  .voz-panel { background: rgba(0,0,0,0.34); border: 1px solid rgba(255,255,255,0.08); border-radius: 10px; padding: 14px; }
  .voz-sec-label { font-size: 11px; text-transform: uppercase; letter-spacing: 1px; color: #94a3b8; font-weight: 700; margin-bottom: 8px; }
  .voz-room-btn { width: 100%; display: flex; justify-content: space-between; align-items: center; background: #141a2c; color: #e2e8f0; border: 1px solid rgba(255,255,255,0.1); border-radius: 8px; padding: 10px 12px; margin-bottom: 8px; cursor: pointer; font-size: 13.5px; font-weight: 600; transition: .15s; text-align: left; }
  .voz-room-btn:hover { border-color: rgba(212,175,55,0.6); background: #1a2238; }
  .voz-room-btn.active { border-color: #52e591; background: rgba(82,229,145,0.14); color: #fff; }
  .voz-input { width: 100%; background: #0c101d; color: #fff; border: 1px solid rgba(212,175,55,0.35); border-radius: 7px; padding: 9px 11px; font-size: 13px; margin-bottom: 8px; }
  .voz-btn { display: inline-flex; align-items: center; justify-content: center; gap: 7px; padding: 9px 14px; border-radius: 8px; border: none; font-size: 13px; font-weight: 700; cursor: pointer; transition: .15s; }
  .voz-btn-gold { background: linear-gradient(135deg, #d4af37, #f5d061); color: #0b0e18; }
  .voz-btn-dark { background: #1b2236; color: #e2e8f0; border: 1px solid rgba(255,255,255,0.12); }
  .voz-btn-red  { background: #dc2626; color: #fff; }
  .voz-btn-green { background: #16a34a; color: #fff; }
  .voz-controls { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 14px; align-items: center; }
  .voz-peer { display: flex; align-items: center; justify-content: space-between; gap: 10px; background: #121829; border: 1px solid rgba(255,255,255,0.08); border-radius: 9px; padding: 10px 12px; margin-bottom: 8px; transition: border-color .15s, box-shadow .15s; }
  .voz-peer.speaking { border-color: #52e591; box-shadow: 0 0 12px rgba(82,229,145,0.35); }
  .voz-peer.blocked { opacity: 0.55; border-color: rgba(239,68,68,0.45); }
  .voz-avatar { width: 34px; height: 34px; border-radius: 50%; background: rgba(212,175,55,0.18); border: 1px solid #d4af37; display: flex; align-items: center; justify-content: center; font-weight: 800; color: #ffd700; flex-shrink: 0; }
  .voz-peer.speaking .voz-avatar { border-color: #52e591; background: rgba(82,229,145,0.22); color: #52e591; }
  .voz-ptt-hint { background: rgba(212,175,55,0.1); border: 1px dashed rgba(212,175,55,0.45); border-radius: 8px; padding: 10px 12px; font-size: 12.5px; color: #f8e5a0; margin-bottom: 12px; }
  .voz-err { background: rgba(239,68,68,0.18); border: 1px solid #ef4444; color: #fecaca; border-radius: 8px; padding: 10px 12px; font-size: 13px; margin-bottom: 12px; display: none; }
</style>

<div class="voz-wrap">
  <div class="voz-card">
    <div class="voz-head">
      <h2 class="voz-title"><i class="fa fa-microphone"></i> DRAVARYN VOICE <span style="font-size:12px;color:#94a3b8;font-weight:600;">• P2P SEM LAG</span></h2>
      <span id="vozStatusBadge" class="voz-pill"><i class="fa fa-circle"></i> Desconectado</span>
    </div>

    <div id="vozError" class="voz-err"></div>

    <!-- LOGIN BOX (shown only if not authenticated) -->
    <div id="vozLoginBox" style="display:none; max-width:380px; margin:16px auto; text-align:center;">
      <p style="color:#cbd5e1; font-size:13.5px; margin-bottom:14px;">Entre com sua conta do <strong>MU Dravaryn</strong> para acessar as salas de voz (Geral, Guilda e Amigos):</p>
      <input type="text" id="vozUser" class="voz-input" placeholder="Seu Login do MU">
      <input type="password" id="vozPass" class="voz-input" placeholder="Sua Senha">
      <button type="button" id="btnVozLogin" class="voz-btn voz-btn-gold" style="width:100%; padding:11px;"><i class="fa fa-sign-in"></i> ENTRAR NO CHAT DE VOZ</button>
    </div>

    <!-- MAIN VOICE INTERFACE -->
    <div id="vozAppBox" style="display:none;">
      <div class="voz-grid">
        <!-- LEFT: CHARACTER & ROOMS -->
        <div class="voz-panel">
          <div class="voz-sec-label">Seu Personagem</div>
          <select id="vozCharSelect" class="voz-input"></select>

          <div class="voz-sec-label" style="margin-top:12px;">Salas Oficiais</div>
          <button type="button" class="voz-room-btn" data-room="geral" id="btnRoomGeral">
            <span><i class="fa fa-globe" style="color:#38bdf8;"></i> ▶ Entrar na Sala Geral</span>
            <span id="cntGeral" style="font-size:11px;color:#94a3b8;">0 online</span>
          </button>

          <div id="vozGuildRooms"></div>

          <div class="voz-sec-label" style="margin-top:14px;">Sala Privada / Amigos</div>
          <div style="display:flex; gap:6px; margin-bottom:8px;">
            <input type="text" id="vozPrivCode" class="voz-input" placeholder="Código (ex: DRAV-4829)" style="margin:0; text-transform:uppercase;">
            <button type="button" id="btnJoinPriv" class="voz-btn voz-btn-gold" style="padding:8px 12px;" title="Entrar na sala privada"><i class="fa fa-arrow-right"></i></button>
          </div>
          <button type="button" id="btnCreatePriv" class="voz-btn voz-btn-dark" style="width:100%; font-size:12px;">
            <i class="fa fa-lock"></i> Criar Sala Privada para Amigos
          </button>
        </div>

        <!-- RIGHT: ACTIVE ROOM & CONTROLS -->
        <div class="voz-panel">
          <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; margin-bottom:12px;">
            <div>
              <div class="voz-sec-label" style="margin-bottom:2px;">Sala Atual</div>
              <div id="vozCurrentRoomTitle" style="font-size:16px; font-weight:800; color:#fff;">Escolha uma sala ao lado</div>
            </div>
            <div style="display:flex; gap:6px;">
              <button type="button" id="btnCopyRoom" class="voz-btn voz-btn-dark" style="display:none; font-size:12px;"><i class="fa fa-copy"></i> Copiar Código</button>
              <button type="button" id="btnLeaveRoom" class="voz-btn voz-btn-red" style="display:none; font-size:12px;"><i class="fa fa-phone"></i> Sair</button>
            </div>
          </div>

          <div class="voz-controls">
            <button type="button" id="btnToggleMic" class="voz-btn voz-btn-dark"><i class="fa fa-microphone"></i> Microfone: ON</button>
            <button type="button" id="btnToggleDeafen" class="voz-btn voz-btn-dark"><i class="fa fa-headphones"></i> Áudio: ON</button>
            <button type="button" id="btnTogglePtt" class="voz-btn voz-btn-dark"><i class="fa fa-keyboard-o"></i> Modo: Microfone Aberto</button>
          </div>

          <div id="vozPttHint" class="voz-ptt-hint" style="display:none;">
            <i class="fa fa-hand-pointer-o"></i> <strong>Push-to-Talk ativo:</strong> segure a tecla <strong>V</strong> (ou clique e segure o botão abaixo) para falar!
            <div style="margin-top:8px;">
              <button type="button" id="btnHoldToTalk" class="voz-btn voz-btn-gold" style="width:100%; padding:10px;"><i class="fa fa-microphone"></i> SEGURE PARA FALAR (V)</button>
            </div>
          </div>

          <div class="voz-sec-label">Jogadores na Sala (<span id="vozPeerCount">0</span>)</div>
          <div id="vozPeersList" style="min-height:140px;">
            <div style="text-align:center; color:#64748b; padding:36px 10px; font-size:13px;">
              <i class="fa fa-headphones" style="font-size:28px; display:block; margin-bottom:8px; color:#334155;"></i>
              Clique em <strong>Sala Geral</strong>, <strong>Sala da Guilda</strong> ou crie uma <strong>Sala Privada</strong> para conversar por voz.
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
(function() {
  const ICE_CFG = {
    iceServers: [
      { urls: 'stun:stun.l.google.com:19302' },
      { urls: 'stun:stun1.l.google.com:19302' },
      { urls: 'stun:stun.relay.metered.ca:80' },
      {
        urls: 'turn:global.relay.metered.ca:80',
        username: 'e8dd65b92aad6563274e5628',
        credential: 'e8dd65b92aad6563274e5628'
      },
      {
        urls: 'turn:global.relay.metered.ca:443?transport=tcp',
        username: 'e8dd65b92aad6563274e5628',
        credential: 'e8dd65b92aad6563274e5628'
      }
    ]
  };

  const state = {
    peerId: 'p_' + Math.random().toString(36).slice(2, 10) + '_' + Date.now().toString(36),
    roomId: '',
    selfName: '',
    localStream: null,
    micMuted: false,
    deafened: false,
    pttMode: false,
    pttDown: false,
    pollTimer: null,
    pcs: {},        // remotePeerId -> RTCPeerConnection
    pendingIce: {}, // remotePeerId -> RTCIceCandidateInit[]
    pcStates: {},   // remotePeerId -> string
    audios: {},     // remotePeerId -> HTMLAudioElement
    peersInfo: {},  // remotePeerId -> {name, guild, muted}
    blocked: JSON.parse(localStorage.getItem('dravaryn_voz_blocked') || '{}'),
    volumes: JSON.parse(localStorage.getItem('dravaryn_voz_volumes') || '{}'),
    audioCtx: null,
    analysers: {}
  };

  const $ = id => document.getElementById(id);

  function showError(msg) {
    const el = $('vozError');
    if (!msg) { el.style.display = 'none'; return; }
    el.innerHTML = '<i class="fa fa-exclamation-triangle"></i> ' + msg;
    el.style.display = 'block';
  }

  async function api(action, data = {}) {
    const fd = new FormData();
    fd.append('action', action);
    if (state.peerId) fd.append('peer_id', state.peerId);
    for (const k in data) fd.append(k, data[k]);
    const resp = await fetch('voz_api.php', { method: 'POST', body: fd, credentials: 'same-origin' });
    return await resp.json();
  }

  function updateMicTrack() {
    if (!state.localStream) return;
    const enabled = !state.micMuted && !state.deafened && (!state.pttMode || state.pttDown);
    state.localStream.getAudioTracks().forEach(t => { t.enabled = enabled; });
    const btn = $('btnToggleMic');
    if (state.micMuted) {
      btn.className = 'voz-btn voz-btn-red';
      btn.innerHTML = '<i class="fa fa-microphone-slash"></i> Microfone: MUTADO';
    } else if (state.pttMode && !state.pttDown) {
      btn.className = 'voz-btn voz-btn-dark';
      btn.innerHTML = '<i class="fa fa-microphone"></i> PTT (Aguardando V)';
    } else {
      btn.className = 'voz-btn voz-btn-green';
      btn.innerHTML = '<i class="fa fa-microphone"></i> Microfone: ATIVO';
    }
  }

  function applyRemoteAudioState(remoteId) {
    const audio = state.audios[remoteId];
    if (!audio) return;
    const info = state.peersInfo[remoteId];
    const nameKey = info ? info.name.toLowerCase() : remoteId;
    const isBlocked = !!state.blocked[nameKey];
    audio.muted = state.deafened || isBlocked;
    const vol = state.volumes[nameKey] !== undefined ? state.volumes[nameKey] : 1.0;
    audio.volume = Math.max(0, Math.min(1, vol));
  }

  function monitorSpeaking(id, stream) {
    try {
      if (!state.audioCtx) state.audioCtx = new (window.AudioContext || window.webkitAudioContext)();
      const src = state.audioCtx.createMediaStreamSource(stream);
      const analyser = state.audioCtx.createAnalyser();
      analyser.fftSize = 256;
      src.connect(analyser);
      state.analysers[id] = { analyser, data: new Uint8Array(analyser.frequencyBinCount) };
    } catch (e) {}
  }

  setInterval(() => {
    for (const id in state.analysers) {
      const item = state.analysers[id];
      item.analyser.getByteFrequencyData(item.data);
      let sum = 0;
      for (let i = 0; i < item.data.length; i++) sum += item.data[i];
      const avg = sum / item.data.length;
      const row = document.getElementById('peer_row_' + id);
      if (row) {
        const speaking = avg > 14 && (id !== state.peerId || (!state.micMuted && (!state.pttMode || state.pttDown)));
        row.classList.toggle('speaking', speaking);
      }
    }
  }, 150);

  async function ensureMicrophone() {
    if (state.localStream) return true;
    try {
      state.localStream = await navigator.mediaDevices.getUserMedia({
        audio: { echoCancellation: true, noiseSuppression: true, autoGainControl: true },
        video: false
      });
      monitorSpeaking(state.peerId, state.localStream);
      updateMicTrack();
      return true;
    } catch (err) {
      let reason = 'Permita o uso do microfone no ícone de cadeado da barra de endereço.';
      if (err && err.name === 'NotFoundError') reason = 'Nenhum microfone encontrado neste aparelho.';
      else if (err && err.name === 'NotAllowedError') reason = 'Permissão do microfone bloqueada no navegador (clique no cadeado ao lado do endereço e permita o Microfone).';
      showError(reason + ' Você ainda pode ouvir a sala normalmente.');
      return false;
    }
  }

  function closePeerConnection(remoteId) {
    if (state.pcs[remoteId]) {
      try { state.pcs[remoteId].close(); } catch (e) {}
      delete state.pcs[remoteId];
    }
    if (state.audios[remoteId]) {
      try { state.audios[remoteId].srcObject = null; state.audios[remoteId].remove(); } catch (e) {}
      delete state.audios[remoteId];
    }
    delete state.pendingIce[remoteId];
    delete state.pcStates[remoteId];
    delete state.analysers[remoteId];
  }

  async function flushPendingIce(remoteId, pc) {
    const q = state.pendingIce[remoteId];
    if (!q || !q.length) return;
    state.pendingIce[remoteId] = [];
    for (const c of q) {
      try { await pc.addIceCandidate(new RTCIceCandidate(c)); } catch (e) {}
    }
  }

  function unlockAllAudio() {
    if (state.audioCtx && state.audioCtx.state === 'suspended') {
      state.audioCtx.resume().catch(() => {});
    }
    for (const id in state.audios) {
      state.audios[id].play().catch(() => {});
    }
  }
  document.addEventListener('click', unlockAllAudio);
  document.addEventListener('touchstart', unlockAllAudio);

  async function getOrCreatePC(remoteId, shouldOffer) {
    if (state.pcs[remoteId]) return state.pcs[remoteId];
    const pc = new RTCPeerConnection(ICE_CFG);
    state.pcs[remoteId] = pc;
    state.pcStates[remoteId] = 'connecting';

    if (state.localStream) {
      state.localStream.getTracks().forEach(t => pc.addTrack(t, state.localStream));
    } else if (pc.addTransceiver) {
      try { pc.addTransceiver('audio', { direction: 'recvonly' }); } catch (e) {}
    }

    pc.onicecandidate = e => {
      if (e.candidate && state.roomId) {
        api('signal', { room_id: state.roomId, to_peer: remoteId, sig_type: 'ice', payload: JSON.stringify(e.candidate) });
      }
    };

    pc.ontrack = e => {
      let audio = state.audios[remoteId];
      if (!audio) {
        audio = document.createElement('audio');
        audio.autoplay = true;
        audio.playsInline = true;
        audio.setAttribute('playsinline', '');
        document.body.appendChild(audio);
        state.audios[remoteId] = audio;
      }
      audio.srcObject = e.streams[0];
      applyRemoteAudioState(remoteId);
      monitorSpeaking(remoteId, e.streams[0]);
      audio.play().catch(() => {
        showError('Toque na tela para liberar o áudio do navegador.');
      });
    };

    pc.onconnectionstatechange = () => {
      state.pcStates[remoteId] = pc.connectionState;
      const stEl = document.getElementById('peer_st_' + remoteId);
      if (stEl) {
        if (pc.connectionState === 'connected') stEl.innerHTML = '<span style="color:#52e591;">● Áudio conectado</span>';
        else if (pc.connectionState === 'connecting') stEl.innerHTML = '<span style="color:#fbbf24;">● Conectando áudio...</span>';
        else if (pc.connectionState === 'failed') stEl.innerHTML = '<span style="color:#f87171;">● Reconectando...</span>';
      }
      if (pc.connectionState === 'failed' || pc.connectionState === 'closed') {
        closePeerConnection(remoteId);
      }
    };

    if (shouldOffer) {
      const offer = await pc.createOffer({ offerToReceiveAudio: true });
      await pc.setLocalDescription(offer);
      await api('signal', { room_id: state.roomId, to_peer: remoteId, sig_type: 'offer', payload: JSON.stringify(offer) });
    }
    return pc;
  }

  async function handleSignal(sig) {
    const remoteId = sig.from;
    try {
      const data = JSON.parse(sig.payload);
      if (sig.type === 'offer') {
        const pc = await getOrCreatePC(remoteId, false);
        await pc.setRemoteDescription(new RTCSessionDescription(data));
        await flushPendingIce(remoteId, pc);
        const ans = await pc.createAnswer();
        await pc.setLocalDescription(ans);
        await api('signal', { room_id: state.roomId, to_peer: remoteId, sig_type: 'answer', payload: JSON.stringify(ans) });
      } else if (sig.type === 'answer') {
        const pc = state.pcs[remoteId];
        if (pc) {
          await pc.setRemoteDescription(new RTCSessionDescription(data));
          await flushPendingIce(remoteId, pc);
        }
      } else if (sig.type === 'ice') {
        const pc = state.pcs[remoteId];
        if (pc && pc.remoteDescription && pc.remoteDescription.type) {
          await pc.addIceCandidate(new RTCIceCandidate(data));
        } else {
          if (!state.pendingIce[remoteId]) state.pendingIce[remoteId] = [];
          state.pendingIce[remoteId].push(data);
        }
      }
    } catch (e) {}
  }

  function renderPeers(peers) {
    $('vozPeerCount').textContent = peers.length;
    const list = $('vozPeersList');
    if (!peers.length) {
      list.innerHTML = '<div style="text-align:center;color:#64748b;padding:24px;">Aguardando outros jogadores entrarem nesta sala...</div>';
      return;
    }

    const activeIds = new Set();
    let html = '';
    peers.forEach(p => {
      activeIds.add(p.peer_id);
      state.peersInfo[p.peer_id] = p;
      const isMe = (p.peer_id === state.peerId);
      const nameKey = p.name.toLowerCase();
      const isBlocked = !isMe && !!state.blocked[nameKey];
      const volPct = Math.round((state.volumes[nameKey] !== undefined ? state.volumes[nameKey] : 1.0) * 100);
      const guildTag = p.guild ? ' <span style="font-size:11px;color:#ffd700;background:rgba(212,175,55,0.15);padding:1px 6px;border-radius:4px;">' + p.guild + '</span>' : '';

      html += `<div id="peer_row_${p.peer_id}" class="voz-peer ${isBlocked ? 'blocked' : ''}">
        <div style="display:flex;align-items:center;gap:10px;min-width:0;">
          <div class="voz-avatar">${p.name.charAt(0).toUpperCase()}</div>
          <div style="min-width:0;">
            <div style="font-weight:700;color:#fff;font-size:13.5px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
              ${p.name}${isMe ? ' <span style="color:#52e591;font-size:11px;">(Você)</span>' : ''}${guildTag}
            </div>
            <div style="font-size:11.5px;color:#94a3b8;">
              ${p.muted ? '<i class="fa fa-microphone-slash" style="color:#f87171;"></i> Mutado' : '<i class="fa fa-microphone" style="color:#52e591;"></i> Microfone ON'}
              ${!isMe ? ` • <span id="peer_st_${p.peer_id}">${state.pcStates[p.peer_id] === 'connected' ? '<span style="color:#52e591;">● Áudio conectado</span>' : '<span style="color:#fbbf24;">● Conectando áudio...</span>'}</span>` : ''}
              ${isBlocked ? ' • <strong style="color:#f87171;">BLOQUEADO POR VOCÊ</strong>' : ''}
            </div>
          </div>
        </div>
        ${isMe ? '' : `<div style="display:flex;align-items:center;gap:8px;flex-shrink:0;">
          <input type="range" min="0" max="100" value="${volPct}" style="width:76px;accent-color:#d4af37;" title="Volume de ${p.name}" onchange="window._vozSetVol('${nameKey}','${p.peer_id}',this.value)">
          <button type="button" class="voz-btn ${isBlocked ? 'voz-btn-green' : 'voz-btn-red'}" style="padding:5px 9px;font-size:11.5px;" onclick="window._vozToggleBlock('${nameKey}','${p.peer_id}')" title="${isBlocked ? 'Desbloquear jogador' : 'Mutar/Bloquear jogador'}">
            <i class="fa ${isBlocked ? 'fa-volume-up' : 'fa-ban'}"></i> ${isBlocked ? 'Desmutar' : 'Bloquear'}
          </button>
        </div>`}
      </div>`;

      // Deterministic offer: lexicographically smaller peerId initiates WebRTC offer
      if (!isMe && !state.pcs[p.peer_id] && state.peerId < p.peer_id) {
        getOrCreatePC(p.peer_id, true);
      }
      if (!isMe) applyRemoteAudioState(p.peer_id);
    });

    list.innerHTML = html;

    // Clean up peers who left
    for (const oldId in state.pcs) {
      if (!activeIds.has(oldId)) closePeerConnection(oldId);
    }
  }

  window._vozSetVol = function(nameKey, peerId, val) {
    state.volumes[nameKey] = Math.max(0, Math.min(1, parseInt(val, 10) / 100));
    localStorage.setItem('dravaryn_voz_volumes', JSON.stringify(state.volumes));
    applyRemoteAudioState(peerId);
  };

  window._vozToggleBlock = function(nameKey, peerId) {
    if (state.blocked[nameKey]) delete state.blocked[nameKey];
    else state.blocked[nameKey] = true;
    localStorage.setItem('dravaryn_voz_blocked', JSON.stringify(state.blocked));
    applyRemoteAudioState(peerId);
    if (state.roomId) pollNow();
  };

  async function pollNow() {
    if (!state.roomId) return;
    try {
      const isMuted = (state.micMuted || state.deafened || (state.pttMode && !state.pttDown)) ? '1' : '0';
      const res = await api('poll', { room_id: state.roomId, is_muted: isMuted });
      if (res.ok) {
        renderPeers(res.peers || []);
        for (const sig of (res.signals || [])) {
          await handleSignal(sig);
        }
      }
    } catch (e) {}
  }

  async function joinRoom(roomId, label) {
    showError('');
    await leaveRoom(false);
    await ensureMicrophone();
    const charName = $('vozCharSelect').value || '';
    const res = await api('join', { room_id: roomId, char_name: charName });
    if (!res.ok) {
      showError(res.error || 'Não foi possível entrar na sala.');
      return;
    }
    state.roomId = res.room_id;
    state.selfName = res.self_name;
    $('vozCurrentRoomTitle').textContent = label || res.room_id;
    $('vozStatusBadge').innerHTML = '<i class="fa fa-circle"></i> Conectado • ' + (label || res.room_id);
    $('btnLeaveRoom').style.display = 'inline-flex';
    $('btnCopyRoom').style.display = res.room_id.startsWith('priv:') ? 'inline-flex' : 'none';
    document.querySelectorAll('.voz-room-btn').forEach(b => b.classList.toggle('active', b.dataset.room === res.room_id));
    renderPeers(res.peers || []);
    state.pollTimer = setInterval(pollNow, 1500);
  }

  async function leaveRoom(updateUi = true) {
    if (state.pollTimer) { clearInterval(state.pollTimer); state.pollTimer = null; }
    for (const id in state.pcs) closePeerConnection(id);
    if (state.roomId) {
      try { await api('leave', { room_id: state.roomId }); } catch (e) {}
    }
    state.roomId = '';
    if (updateUi) {
      $('vozCurrentRoomTitle').textContent = 'Escolha uma sala ao lado';
      $('vozStatusBadge').innerHTML = '<i class="fa fa-circle"></i> Desconectado';
      $('btnLeaveRoom').style.display = 'none';
      $('btnCopyRoom').style.display = 'none';
      $('vozPeerCount').textContent = '0';
      $('vozPeersList').innerHTML = '<div style="text-align:center;color:#64748b;padding:36px 10px;font-size:13px;">Você saiu da sala de voz. Escolha outra sala ao lado para conectar.</div>';
      document.querySelectorAll('.voz-room-btn').forEach(b => b.classList.remove('active'));
    }
  }

  async function boot() {
    const res = await api('me');
    if (!res.ok || !res.auth) {
      $('vozLoginBox').style.display = 'block';
      $('vozAppBox').style.display = 'none';
      return;
    }
    $('vozLoginBox').style.display = 'none';
    $('vozAppBox').style.display = 'block';

    const sel = $('vozCharSelect');
    sel.innerHTML = '';
    if (res.chars && res.chars.length) {
      res.chars.forEach(c => {
        const opt = document.createElement('option');
        opt.value = c.name;
        opt.textContent = c.name + (c.guild ? ' [' + c.guild + ']' : '') + ' • Lv.' + c.level;
        sel.appendChild(opt);
      });
    } else {
      const opt = document.createElement('option');
      opt.value = res.account;
      opt.textContent = res.account;
      sel.appendChild(opt);
    }

    $('cntGeral').textContent = ((res.counts && res.counts.geral) || 0) + ' online';

    const gWrap = $('vozGuildRooms');
    gWrap.innerHTML = '';
    if (res.guilds && res.guilds.length) {
      res.guilds.forEach(g => {
        const rKey = 'guild:' + g;
        const cnt = (res.counts && res.counts[rKey]) || 0;
        const b = document.createElement('button');
        b.type = 'button';
        b.className = 'voz-room-btn';
        b.dataset.room = rKey;
        b.innerHTML = '<span><i class="fa fa-shield" style="color:#ffd700;"></i> Guilda: ' + g + '</span><span style="font-size:11px;color:#94a3b8;">' + cnt + ' online</span>';
        b.onclick = () => joinRoom(rKey, 'Guilda: ' + g);
        gWrap.appendChild(b);
      });
    } else {
      gWrap.innerHTML = '<div style="font-size:11.5px;color:#64748b;padding:4px 2px 8px;"><i class="fa fa-info-circle"></i> Entre em uma Guilda no jogo para liberar a Sala exclusiva da Guilda.</div>';
    }

    // Auto-join Sala Geral automatically so the player is already connected without extra clicks!
    if (!state.roomId) {
      joinRoom('geral', 'Sala Geral');
    }
  }

  $('btnVozLogin').onclick = async () => {
    showError('');
    const res = await api('login', { usuario: $('vozUser').value, senha: $('vozPass').value });
    if (!res.ok) { showError(res.error || 'Falha no login.'); return; }
    boot();
  };

  $('btnRoomGeral').onclick = () => joinRoom('geral', 'Sala Geral');
  $('btnLeaveRoom').onclick = () => leaveRoom(true);

  $('btnCreatePriv').onclick = () => {
    const code = 'DRAV-' + Math.floor(1000 + Math.random() * 9000);
    $('vozPrivCode').value = code;
    joinRoom('priv:' + code, 'Sala Privada • ' + code);
  };

  $('btnJoinPriv').onclick = () => {
    const code = $('vozPrivCode').value.trim().toUpperCase();
    if (code.length < 3) { showError('Digite um código de sala privada (mínimo 3 caracteres).'); return; }
    joinRoom('priv:' + code, 'Sala Privada • ' + code);
  };

  $('btnCopyRoom').onclick = () => {
    const code = state.roomId.replace('priv:', '');
    navigator.clipboard && navigator.clipboard.writeText(code);
    $('btnCopyRoom').innerHTML = '<i class="fa fa-check"></i> Copiado: ' + code;
    setTimeout(() => { $('btnCopyRoom').innerHTML = '<i class="fa fa-copy"></i> Copiar Código'; }, 2200);
  };

  $('btnToggleMic').onclick = () => { state.micMuted = !state.micMuted; updateMicTrack(); };
  $('btnToggleDeafen').onclick = () => {
    state.deafened = !state.deafened;
    $('btnToggleDeafen').className = state.deafened ? 'voz-btn voz-btn-red' : 'voz-btn voz-btn-dark';
    $('btnToggleDeafen').innerHTML = state.deafened ? '<i class="fa fa-volume-off"></i> Áudio: MUDO' : '<i class="fa fa-headphones"></i> Áudio: ON';
    for (const id in state.audios) applyRemoteAudioState(id);
    updateMicTrack();
  };
  $('btnTogglePtt').onclick = () => {
    state.pttMode = !state.pttMode;
    $('vozPttHint').style.display = state.pttMode ? 'block' : 'none';
    $('btnTogglePtt').innerHTML = state.pttMode ? '<i class="fa fa-keyboard-o"></i> Modo: Push-to-Talk (V)' : '<i class="fa fa-keyboard-o"></i> Modo: Microfone Aberto';
    updateMicTrack();
  };

  window.addEventListener('keydown', e => {
    if (state.pttMode && (e.key === 'v' || e.key === 'V') && !['INPUT','TEXTAREA'].includes(document.activeElement.tagName)) {
      if (!state.pttDown) { state.pttDown = true; updateMicTrack(); }
    }
  });
  window.addEventListener('keyup', e => {
    if (state.pttMode && (e.key === 'v' || e.key === 'V')) {
      state.pttDown = false; updateMicTrack();
    }
  });
  $('btnHoldToTalk').onmousedown = () => { state.pttDown = true; updateMicTrack(); };
  $('btnHoldToTalk').onmouseup = $('btnHoldToTalk').onmouseleave = () => { state.pttDown = false; updateMicTrack(); };

  window.addEventListener('beforeunload', () => {
    if (state.roomId && navigator.sendBeacon) {
      const fd = new FormData();
      fd.append('action', 'leave');
      fd.append('peer_id', state.peerId);
      navigator.sendBeacon('voz_api.php', fd);
    }
  });

  boot();
})();
</script>

<?php if (!$is_embedded): ?>
</body>
</html>
<?php endif; ?>
