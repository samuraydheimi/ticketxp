(function () {
  'use strict';
  if (window.GLPIXP || window.top !== window) return;

  const base = () => ((window.CFG_GLPI && CFG_GLPI.root_doc) || '') + '/plugins/ticketxp';
  let hud, toast, canvas, timer, raf, peekTimer;

  function build() {
    hud = document.createElement('div');
    hud.id = 'xp-hud';
    // começa minimizado; abre no clique ou por alguns segundos ao ganhar XP
    hud.innerHTML = '<button type="button" class="t" aria-expanded="false" title="Mostrar ou esconder o XP"><span>⚡</span><b class="nm"></b><span class="lv"></span></button><div class="body"><div class="bar"><div class="fill"></div></div><div class="s"><span class="xt"></span><span class="ct"></span></div></div>';
    hud.querySelector('.t').addEventListener('click', () => {
      clearTimeout(peekTimer);
      peekTimer = null;
      open(!hud.classList.contains('open'));
    });
    toast = document.createElement('div');
    toast.id = 'xp-toast';
    toast.setAttribute('role', 'status');
    canvas = document.createElement('canvas');
    canvas.id = 'xp-confetti';
    document.body.append(hud, toast, canvas);
  }

  function open(on) {
    hud.classList.toggle('open', on);
    hud.querySelector('.t').setAttribute('aria-expanded', on);
  }

  // abre sozinho e volta a fechar; não mexe se você já tinha aberto no clique
  function peek() {
    if (hud.classList.contains('open') && !peekTimer) return;
    clearTimeout(peekTimer);
    open(true);
    peekTimer = setTimeout(() => { peekTimer = null; open(false); }, 8000);
  }

  function render(d) {
    if (!hud) build();
    hud.querySelector('.nm').textContent = d.name;
    hud.querySelector('.lv').textContent = 'Lv ' + d.level;
    hud.querySelector('.fill').style.width = Math.min(100, (d.xp / d.goal) * 100) + '%';
    hud.querySelector('.xt').textContent = d.xp + ' / ' + d.goal + ' XP';
    const ct = hud.querySelector('.ct');
    ct.textContent = d.tickets + ' chamados';
    if (d.ranking) {
      const a = document.createElement('a');
      a.href = base() + '/front/ranking.php';
      a.textContent = 'ranking';
      ct.append(' · ', a);
    }
  }

  function confetti(n) {
    if (matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    const ctx = canvas.getContext('2d');
    canvas.width = innerWidth;
    canvas.height = innerHeight;
    const colors = ['#27d17f', '#f5b301', '#4da3ff', '#ff5d73', '#fff'];
    const ps = Array.from({ length: n }, () => ({ x: innerWidth / 2, y: innerHeight * 0.3, vx: (Math.random() - 0.5) * 16, vy: Math.random() * -12 - 3, s: 5 + Math.random() * 6, c: colors[(Math.random() * colors.length) | 0] }));
    let frame = 0;
    cancelAnimationFrame(raf); // XP e anunciador disparam juntos: só um laço desenha
    (function step() {
      ctx.clearRect(0, 0, canvas.width, canvas.height);
      if (++frame > 130) return;
      for (const p of ps) {
        p.vy += 0.35;
        p.x += p.vx;
        p.y += p.vy;
        ctx.fillStyle = p.c;
        ctx.fillRect(p.x, p.y, p.s, p.s * 0.6);
      }
      raf = requestAnimationFrame(step);
    })();
  }

  function celebrate(gain, level, levelUp) {
    toast.textContent = levelUp ? `🎉 LEVEL UP! Level ${level} (+${gain} XP)` : `+${gain} XP`;
    toast.className = 'show' + (levelUp ? ' lvl' : '');
    peek();
    confetti(levelUp ? 240 : 90);
    clearTimeout(timer);
    timer = setTimeout(() => toast.classList.remove('show'), 4200);
  }

  async function tick() {
    let d;
    try {
      const r = await fetch(base() + '/ajax/xp.php', { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
      if (!r.ok) return;
      d = await r.json();
    } catch (e) {
      return;
    }
    if (!d) return;
    render(d);
    // o navegador só lembra o último valor visto, para saber quando animar
    const key = 'vxp:' + d.uid;
    let seen = null;
    try { seen = JSON.parse(localStorage.getItem(key)); } catch (e) { /* ignora valor corrompido */ }
    const medals = {};
    for (const [k, m] of Object.entries(d.medals || {})) medals[k] = m.tier;
    if (seen && d.total > seen.total) {
      celebrate(d.total - seen.total, d.level, d.level > seen.level);
      if (!(d.tickets <= seen.tickets)) announce(d.combo); // XP de artigo não repete a frase
    }
    // sem registro anterior de medalhas (primeira carga) não anima
    if (seen && seen.medals) {
      const won = Object.entries(d.medals || {}).filter(([k, m]) => m.tier > (seen.medals[k] || 0)).map(([, m]) => m);
      // espera a frase do anunciador sair para não sobrepor
      if (won.length) setTimeout(award, d.combo && !(seen && d.tickets <= seen.tickets) ? 4800 : 600, won);
    }
    localStorage.setItem(key, JSON.stringify({ total: d.total, level: d.level, tickets: d.tickets, medals }));
  }

  // índice = tier devolvido por vxp_combo() no servidor
  const CALLS = [null,
    ['First blood!', 'First Blood'], ['Double kill!', 'Double Kill'], ['Triple kill!', 'Triple Kill'],
    ['Ultra kill!', 'Ultra Kill'], ['Rampage!', 'Rampage'], ['Killing spree!', 'Killing Spree'],
    ['Dominating!', 'Dominating'], ['Mega kill!', 'Mega Kill'], ['Unstoppable!', 'Unstoppable'],
    ['Wicked sick!', 'Wicked Sick'], ['M-m-m-m-monster kill!', 'Monster Kill'], ['Godlike!', 'Godlike'],
    ['Holy shit!', 'Beyond Godlike'],
  ];
  let kill, killTimer;

  function announce(tier) {
    if (!hud || !CALLS[tier]) return;
    if (kill) kill.remove(); // recriar o elemento reinicia a animação
    clearTimeout(killTimer);
    kill = document.createElement('div');
    kill.id = 'xp-kill';
    kill.setAttribute('role', 'status');
    kill.innerHTML = `<div class="in t${tier}"><div class="sh"><span></span><small></small></div></div>`;
    kill.querySelector('span').textContent = CALLS[tier][0];
    kill.querySelector('small').textContent = CALLS[tier][1];
    document.body.append(kill);
    confetti(60 + tier * 30);
    killTimer = setTimeout(() => kill.remove(), 2800 + tier * 150);
  }

  function award(won) {
    const box = document.createElement('div');
    box.id = 'xp-award';
    box.setAttribute('role', 'status');
    box.innerHTML = '<p>Conquista desbloqueada!</p><div></div>';
    for (const m of won) {
      const item = document.createElement('figure');
      item.innerHTML = m.svg; // SVG gerado pelo próprio plugin
      const cap = document.createElement('figcaption');
      cap.textContent = m.name + ' · ' + m.tierName;
      item.append(cap);
      box.lastChild.append(item);
    }
    document.body.append(box);
    confetti(200);
    setTimeout(() => box.remove(), 6000);
  }

  window.GLPIXP = {
    award,
    simulate(levelUp) { if (hud) celebrate(25, 2, !!levelUp); },
    combo: announce,
    demo() { for (let t = 1; t < CALLS.length; t++) setTimeout(announce, (t - 1) * 3000, t); },
  };

  const start = () => {
    tick();
    setInterval(() => { if (!document.hidden) tick(); }, 60000);
  };
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
  else start();
})();
