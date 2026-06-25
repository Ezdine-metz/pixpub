<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>PIX Pub — Espace gestion (maquette)</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Press+Start+2P&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
:root{
  --night:#0B0B10; --panel:#14141C; --panel-2:#1B1B26; --line:#2A2A38; --line-2:#3a3a4a;
  --red:#FF2E4D; --magenta:#C04CFF; --cyan:#27E6FF; --gold:#FFC93C; --green:#7BE07B;
  --cream:#F2EFE6; --muted:#9B98A8;
  --px:'Press Start 2P',monospace; --body:'Space Grotesk',system-ui,sans-serif;
  --sb:232px;
}
*{box-sizing:border-box}
html,body{margin:0;padding:0}
body{background:var(--night);color:var(--cream);font-family:var(--body);font-size:16px;line-height:1.5;-webkit-font-smoothing:antialiased}
button{font-family:var(--body);cursor:pointer}
a{color:var(--cyan);text-decoration:none}
:focus-visible{outline:2px solid var(--cyan);outline-offset:2px;border-radius:6px}
input,textarea,select{font-family:var(--body);font-size:1rem}
::placeholder{color:#6d6a7c}
.px{font-family:var(--px)}

/* ---------- pastille maquette ---------- */
.demo-flag{position:fixed;z-index:2000;left:50%;top:0;transform:translateX(-50%);
  background:var(--gold);color:#1a1407;font-family:var(--px);font-size:.5rem;letter-spacing:.04em;
  padding:.4rem .8rem;border-radius:0 0 8px 8px;box-shadow:0 4px 16px rgba(0,0,0,.4)}

/* ============ LOGIN ============ */
.login{min-height:100vh;display:grid;place-items:center;padding:1.4rem;
  background:radial-gradient(1200px 600px at 50% -10%, #15131f 0%, var(--night) 60%)}
.login-card{width:100%;max-width:380px;background:var(--panel);border:1px solid var(--line);border-radius:18px;
  padding:2.2rem 1.8rem;box-shadow:0 30px 80px rgba(0,0,0,.5)}
.login-logo{font-family:var(--px);font-size:1.5rem;color:var(--cream);text-align:center;line-height:1.3;
  text-shadow:0 0 22px rgba(255,46,77,.35)}
.login-logo b{color:var(--red)}
.login-sub{text-align:center;color:var(--muted);font-size:.92rem;margin:.5rem 0 1.8rem}
.field{margin-bottom:1rem}
.field label{display:block;font-size:.78rem;color:var(--muted);text-transform:uppercase;letter-spacing:.05em;margin-bottom:.45rem}
.field input{width:100%;background:var(--night);border:1px solid var(--line);color:var(--cream);
  border-radius:10px;padding:.85rem 1rem;outline:none}
.field input:focus{border-color:var(--cyan)}
.btn{border:none;border-radius:10px;padding:.85rem 1.2rem;font-weight:700;font-size:1rem;min-height:46px;display:inline-flex;align-items:center;justify-content:center;gap:.5rem}
.btn-primary{background:var(--red);color:#fff;box-shadow:0 0 22px rgba(255,46,77,.4);width:100%}
.btn-primary:hover{filter:brightness(1.08)}
.btn-ghost{background:transparent;border:1px solid var(--line);color:var(--cream)}
.btn-ghost:hover{border-color:var(--line-2);background:var(--panel-2)}
.login-hint{margin-top:1.1rem;text-align:center;color:#6d6a7c;font-size:.8rem}

/* ============ SHELL ============ */
.app{display:none;min-height:100vh}
.app.on{display:block}
.topbar{position:sticky;top:0;z-index:60;display:flex;align-items:center;gap:1rem;
  background:rgba(11,11,16,.86);backdrop-filter:blur(10px);border-bottom:1px solid var(--line);
  padding:.7rem 1.1rem;height:60px}
.brand{font-family:var(--px);font-size:.8rem;color:var(--cream);white-space:nowrap}
.brand b{color:var(--red)}
.brand .dot{color:var(--gold)}
.topbar-spacer{flex:1}
.saved{color:var(--muted);font-size:.82rem;white-space:nowrap}
.saved b{color:var(--green)}
.iconbtn{background:var(--panel-2);border:1px solid var(--line);color:var(--cream);width:42px;height:42px;border-radius:10px;display:grid;place-items:center}
.iconbtn:hover{border-color:var(--line-2)}
.hamburger{display:none}
.topbar .btn{padding:.6rem 1rem;min-height:42px}

.layout{display:flex;align-items:stretch}
.sidebar{width:var(--sb);flex:0 0 var(--sb);border-right:1px solid var(--line);padding:1rem .7rem;
  min-height:calc(100vh - 60px);position:sticky;top:60px;align-self:flex-start}
.nav-group{color:#6d6a7c;font-size:.68rem;text-transform:uppercase;letter-spacing:.08em;padding:.4rem .7rem;margin-top:.4rem}
.navitem{display:flex;align-items:center;gap:.7rem;width:100%;text-align:left;background:transparent;border:none;color:var(--cream);
  padding:.7rem .7rem;border-radius:10px;font-size:.96rem;min-height:44px}
.navitem svg{width:18px;height:18px;stroke:var(--muted);flex:0 0 18px}
.navitem:hover{background:var(--panel-2)}
.navitem.active{background:linear-gradient(90deg, rgba(255,46,77,.16), rgba(255,46,77,0));color:#fff;box-shadow:inset 2px 0 0 var(--red)}
.navitem.active svg{stroke:var(--red)}
.navitem .badge-auto{margin-left:auto;font-size:.6rem;color:var(--gold);border:1px solid rgba(255,201,60,.4);border-radius:20px;padding:.1rem .45rem}

.main{flex:1;min-width:0;padding:1.6rem clamp(1rem,3vw,2.4rem) 4rem}
.page{display:none;animation:fade .25s ease}
.page.show{display:block}
@keyframes fade{from{opacity:0;transform:translateY(6px)}to{opacity:1;transform:none}}
.eyebrow{font-family:var(--px);font-size:.6rem;letter-spacing:.06em;color:var(--gold);margin-bottom:.7rem}
.page h1{font-size:clamp(1.4rem,3.2vw,2rem);margin:.1rem 0 .3rem;font-weight:700}
.page .sub{color:var(--muted);margin:0 0 1.6rem;max-width:60ch}
.row-head{display:flex;align-items:center;justify-content:space-between;gap:1rem;margin-bottom:1.1rem;flex-wrap:wrap}

/* cards / panels */
.panel{background:var(--panel);border:1px solid var(--line);border-radius:14px;padding:1.1rem 1.2rem;margin-bottom:1rem}
.grid-stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:1rem;margin-bottom:1.4rem}
.stat{background:var(--panel);border:1px solid var(--line);border-radius:14px;padding:1.1rem}
.stat .k{color:var(--muted);font-size:.82rem;margin-bottom:.5rem}
.stat .v{font-family:var(--px);font-size:1.05rem;color:var(--cyan)}
.stat.gold .v{color:var(--gold)} .stat.green .v{color:var(--green)} .stat.red .v{color:var(--red)}
.quicklinks{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:.8rem}
.qlink{display:flex;align-items:center;gap:.7rem;background:var(--panel-2);border:1px solid var(--line);border-radius:12px;padding:.9rem 1rem;color:var(--cream);width:100%;text-align:left;min-height:56px}
.qlink:hover{border-color:var(--line-2)}
.qlink svg{width:20px;height:20px;stroke:var(--cyan)}

/* dashboard */
.greeting{display:flex;align-items:center;gap:.6rem;flex-wrap:wrap}
.chip{display:inline-flex;align-items:center;gap:.4rem;font-size:.8rem;border:1px solid var(--line);border-radius:20px;padding:.25rem .7rem;color:var(--muted)}
.chip .led{width:8px;height:8px;border-radius:50%;background:var(--green);box-shadow:0 0 8px var(--green)}
.chip.live{color:var(--green);border-color:rgba(123,224,123,.4)}
.chip.warn{color:var(--gold);border-color:rgba(255,201,60,.45);background:rgba(255,201,60,.08)}
.statusbar{display:flex;align-items:center;gap:.8rem;flex-wrap:wrap;background:var(--panel);border:1px solid var(--line);border-radius:12px;padding:.8rem 1rem;margin:1.2rem 0}
.statusbar .sep{color:var(--line-2)}
.statusbar a{font-size:.9rem}
.statusbar .right{margin-left:auto;display:flex;gap:.6rem;align-items:center;flex-wrap:wrap}
.block-title{display:flex;align-items:center;gap:.5rem;font-size:.95rem;font-weight:700;margin:1.5rem 0 .7rem}
.block-title .count{font-size:.7rem;color:var(--gold);border:1px solid rgba(255,201,60,.4);border-radius:20px;padding:.05rem .5rem}
.alert-list{display:grid;gap:.55rem}
.alert{display:flex;align-items:center;gap:.8rem;background:var(--panel);border:1px solid var(--line);border-left-width:3px;border-radius:10px;padding:.75rem .9rem}
.alert svg{width:18px;height:18px;flex:0 0 18px;stroke:currentColor}
.alert .atxt{flex:1;font-size:.92rem}
.alert .atxt small{color:var(--muted);display:block;font-size:.8rem;margin-top:.1rem}
.alert.warn{border-left-color:var(--gold)} .alert.warn svg{stroke:var(--gold)}
.alert.info{border-left-color:var(--cyan)} .alert.info svg{stroke:var(--cyan)}
.alert.ok{border-left-color:var(--green)} .alert.ok svg{stroke:var(--green)}
.dash-cols{display:grid;grid-template-columns:1fr 1fr;gap:1rem;margin-top:.4rem}
.dash-card{background:var(--panel);border:1px solid var(--line);border-radius:14px;padding:1.1rem 1.2rem}
.dash-card .ck{color:var(--muted);font-size:.8rem;text-transform:uppercase;letter-spacing:.04em;margin-bottom:.6rem}
.dash-card .cbig{font-size:1.15rem;font-weight:700}
.dash-card .cwhen{font-family:var(--px);font-size:.62rem;color:var(--cyan);margin-top:.5rem}
.dash-card .empty{color:var(--muted)}
.support{margin-top:1.8rem;color:#6d6a7c;font-size:.84rem;border-top:1px solid var(--line);padding-top:1rem}
.support b{color:var(--muted)}
@media(max-width:680px){ .dash-cols{grid-template-columns:1fr} }

/* lists / tables */
.list{display:grid;gap:.6rem}
.item{display:grid;grid-template-columns:64px 1fr auto;gap:1rem;align-items:center;
  background:var(--panel);border:1px solid var(--line);border-radius:12px;padding:.7rem .9rem}
.thumb{width:64px;height:48px;border-radius:8px;background:var(--panel-2);overflow:hidden;display:grid;place-items:center;color:#6d6a7c;font-size:.62rem}
.thumb img{width:100%;height:100%;object-fit:cover}
.item .it-title{font-weight:600}
.item .it-meta{color:var(--muted);font-size:.85rem;margin-top:.15rem}
.item-actions{display:flex;gap:.4rem;align-items:center}
.tag{font-size:.7rem;border-radius:20px;padding:.18rem .55rem;border:1px solid var(--line);color:var(--muted)}
.tag.on{color:var(--green);border-color:rgba(123,224,123,.4);background:rgba(123,224,123,.08)}
.tag.draft{color:var(--gold);border-color:rgba(255,201,60,.4);background:rgba(255,201,60,.08)}
.mini{background:var(--panel-2);border:1px solid var(--line);color:var(--cream);border-radius:8px;padding:.45rem .6rem;min-height:38px;font-size:.85rem;display:inline-flex;align-items:center;gap:.35rem}
.mini:hover{border-color:var(--line-2)}
.mini.danger:hover{border-color:var(--red);color:var(--red)}
.mini svg{width:15px;height:15px;stroke:currentColor}

/* week program */
.week{display:grid;gap:.5rem}
.day{display:grid;grid-template-columns:120px 1fr 120px 90px;gap:.7rem;align-items:center;
  background:var(--panel);border:1px solid var(--line);border-radius:12px;padding:.6rem .9rem}
.day .dname{font-weight:700}
.day input{background:var(--night);border:1px solid var(--line);color:var(--cream);border-radius:8px;padding:.55rem .65rem;width:100%}
.day .swatch{display:flex;gap:.35rem;align-items:center}
.dot-c{width:16px;height:16px;border-radius:50%;border:2px solid #0000;cursor:pointer}
.dot-c.sel{border-color:var(--cream)}

/* carte */
.cat{margin-bottom:1.1rem}
.cat-head{display:flex;align-items:center;justify-content:space-between;gap:.6rem;margin-bottom:.5rem}
.cat-head .cname{font-family:var(--px);font-size:.7rem;color:var(--cyan)}
.menu-row{display:grid;grid-template-columns:1fr 110px 36px;gap:.6rem;align-items:center;margin-bottom:.4rem}
.menu-row input{background:var(--night);border:1px solid var(--line);color:var(--cream);border-radius:8px;padding:.55rem .65rem;width:100%}
.menu-row .price{text-align:right;color:var(--gold);font-weight:700}

/* classements */
.tabs{display:flex;gap:.5rem;flex-wrap:wrap;margin-bottom:1rem}
.tab{background:var(--panel-2);border:1px solid var(--line);color:var(--muted);border-radius:10px;padding:.55rem .9rem;font-size:.85rem;min-height:42px}
.tab.active{color:#fff;border-color:var(--red);background:rgba(255,46,77,.12)}
.lad-row{display:grid;grid-template-columns:44px 1fr 100px 100px 36px;gap:.6rem;align-items:center;margin-bottom:.4rem}
.lad-row .rk{font-family:var(--px);font-size:.66rem;color:var(--muted);text-align:center}
.lad-row.r1 .rk{color:var(--gold)} .lad-row.r2 .rk{color:#cfd3da} .lad-row.r3 .rk{color:#e0a064}
.lad-row input{background:var(--night);border:1px solid var(--line);color:var(--cream);border-radius:8px;padding:.55rem .65rem;width:100%}
.lad-row .num{text-align:center}
.info-banner{display:flex;gap:.7rem;align-items:flex-start;background:rgba(39,230,255,.06);border:1px solid rgba(39,230,255,.25);
  border-radius:12px;padding:.9rem 1rem;color:var(--cream);margin-bottom:1.2rem;font-size:.9rem}
.info-banner svg{width:20px;height:20px;stroke:var(--cyan);flex:0 0 20px;margin-top:2px}

/* gallery */
.dropzone{border:2px dashed var(--line-2);border-radius:14px;padding:2rem 1rem;text-align:center;color:var(--muted);
  background:var(--panel);margin-bottom:1.1rem;transition:border-color .15s,background .15s}
.dropzone.drag{border-color:var(--cyan);background:rgba(39,230,255,.06);color:var(--cream)}
.dropzone .big{font-family:var(--px);font-size:.7rem;color:var(--cream);margin-bottom:.6rem;display:block}
.gallery{display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:.8rem}
.gtile{position:relative;border-radius:12px;overflow:hidden;border:1px solid var(--line);aspect-ratio:4/3;background:var(--panel-2)}
.gtile img{width:100%;height:100%;object-fit:cover}
.gtile .ph{width:100%;height:100%;display:grid;place-items:center;color:#6d6a7c;font-size:.7rem}
.gtile .cap{position:absolute;left:0;right:0;bottom:0;background:linear-gradient(transparent,rgba(0,0,0,.8));
  color:#fff;font-size:.78rem;padding:.8rem .6rem .5rem}
.gtile .del{position:absolute;top:.4rem;right:.4rem;background:rgba(11,11,16,.8);border:1px solid var(--line);
  color:#fff;border-radius:8px;width:30px;height:30px;display:grid;place-items:center}
.gtile .del:hover{border-color:var(--red);color:var(--red)}

/* infos form */
.form-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:1rem}
.form-grid.full{grid-template-columns:1fr}
.f label{display:block;font-size:.78rem;color:var(--muted);text-transform:uppercase;letter-spacing:.04em;margin-bottom:.4rem}
.f input,.f textarea,.f select{width:100%;background:var(--night);border:1px solid var(--line);color:var(--cream);border-radius:10px;padding:.7rem .9rem;outline:none}
.f input:focus,.f textarea:focus{border-color:var(--cyan)}
.f textarea{resize:vertical;min-height:96px}
.hours-row{display:grid;grid-template-columns:120px 1fr;gap:.6rem;align-items:center;margin-bottom:.5rem}
.hours-row .hr-name{color:var(--cream)}
.hours-row input{background:var(--night);border:1px solid var(--line);color:var(--cream);border-radius:8px;padding:.5rem .6rem}

/* autosave + support + carte enrichie */
.autosave{display:inline-flex;align-items:center;gap:.45rem;font-size:.85rem;color:var(--green);white-space:nowrap}
.autosave .as-dot{width:8px;height:8px;border-radius:50%;background:var(--green);box-shadow:0 0 8px var(--green)}
.autosave.saving{color:var(--gold)} .autosave.saving .as-dot{background:var(--gold);box-shadow:0 0 8px var(--gold);animation:pulse 1s infinite}
@keyframes pulse{50%{opacity:.3}}
.link-btn{background:none;border:none;color:var(--cyan);font:inherit;cursor:pointer;padding:0;text-decoration:underline}
.menu-row2{display:grid;grid-template-columns:42px 1fr 92px 46px 34px;gap:.5rem;align-items:center;margin-bottom:.45rem}
.menu-row2 input{background:var(--night);border:1px solid var(--line);color:var(--cream);border-radius:8px;padding:.55rem .6rem;width:100%}
.menu-row2 .price{text-align:right;color:var(--gold);font-weight:700}
.tok-btn{height:40px;border:1px solid var(--line);background:var(--night);border-radius:8px;font-size:1.1rem;cursor:pointer}
.tok-btn:hover{border-color:var(--cyan)}
.thumb-btn{height:40px;border:1px solid var(--line);background:var(--panel-2);border-radius:8px;overflow:hidden;color:#6d6a7c;font-size:.58rem;cursor:pointer;padding:0}
.thumb-btn img{width:100%;height:100%;object-fit:cover}
.thumb-btn:hover{border-color:var(--cyan)}
@media(max-width:480px){.menu-row2{grid-template-columns:36px 1fr 68px 40px 30px}}

/* toggle */
.switch{position:relative;display:inline-flex;align-items:center;gap:.5rem;cursor:pointer;user-select:none}
.switch input{position:absolute;opacity:0;width:0;height:0}
.track{width:42px;height:24px;border-radius:20px;background:#3a3a4a;position:relative;transition:background .15s;flex:0 0 42px}
.track::after{content:"";position:absolute;top:3px;left:3px;width:18px;height:18px;border-radius:50%;background:#fff;transition:transform .15s}
.switch input:checked + .track{background:var(--green)}
.switch input:checked + .track::after{transform:translateX(18px)}
.switch .lbl{font-size:.85rem;color:var(--muted)}

/* modal */
.modal{position:fixed;inset:0;z-index:200;display:none;align-items:center;justify-content:center;
  background:rgba(5,5,7,.7);backdrop-filter:blur(4px);padding:1.2rem}
.modal.on{display:flex}
.modal-card{width:100%;max-width:560px;max-height:90vh;overflow:auto;background:var(--panel);border:1px solid var(--line);
  border-radius:16px;padding:1.5rem}
.modal-card h3{font-family:var(--px);font-size:.85rem;color:var(--cream);margin:0 0 1.2rem}
.modal-actions{display:flex;gap:.6rem;justify-content:flex-end;margin-top:1.3rem}
.img-field{display:flex;gap:.9rem;align-items:center}
.img-prev{width:96px;height:72px;border-radius:10px;background:var(--panel-2);border:1px solid var(--line);overflow:hidden;display:grid;place-items:center;color:#6d6a7c;font-size:.62rem;flex:0 0 96px}
.img-prev img{width:100%;height:100%;object-fit:cover}

/* toast */
.toast{position:fixed;z-index:300;left:50%;bottom:24px;transform:translateX(-50%) translateY(20px);
  background:var(--panel);border:1px solid var(--green);color:var(--cream);border-radius:12px;
  padding:.8rem 1.2rem;box-shadow:0 14px 40px rgba(0,0,0,.5);opacity:0;pointer-events:none;transition:.25s;font-size:.92rem}
.toast.show{opacity:1;transform:translateX(-50%) translateY(0)}
.toast b{color:var(--green)}

/* drawer overlay (mobile) */
.scrim{display:none;position:fixed;inset:0;background:rgba(0,0,0,.55);z-index:55}
.scrim.on{display:block}

@media(max-width:860px){
  .hamburger{display:grid}
  .sidebar{position:fixed;top:0;left:0;height:100vh;z-index:70;transform:translateX(-105%);transition:transform .22s;
    background:var(--panel);width:240px;flex-basis:240px;padding-top:1rem}
  .sidebar.open{transform:none}
  .saved{display:none}
  .day{grid-template-columns:90px 1fr;grid-auto-rows:auto;gap:.5rem}
  .day .timecell,.day .swatch{grid-column:2}
  .lad-row{grid-template-columns:34px 1fr 70px 36px}
  .lad-row .num.parties{display:none}
  .menu-row{grid-template-columns:1fr 84px 32px}
}
@media(max-width:480px){
  .item{grid-template-columns:52px 1fr;grid-auto-rows:auto}
  .item .item-actions{grid-column:1/-1;justify-content:flex-start}
}

/* --- ajouts back-end --- */
.day2{display:grid;grid-template-columns:64px 1fr auto;gap:.7rem;align-items:center;background:var(--panel-2,#1B1B26);border:1px solid var(--line,#2A2A38);border-radius:10px;padding:.7rem .9rem;margin-bottom:.5rem}
.dfields{display:grid;gap:.4rem;min-width:0}
.dfields input{width:100%}
.off-toggle{display:inline-flex;align-items:center;gap:.4rem;font-size:.82rem;color:var(--muted,#9B98A8);white-space:nowrap;cursor:pointer}
.autosave.error{color:var(--red,#FF2E4D)}
.autosave.error .as-dot{background:var(--red,#FF2E4D);box-shadow:0 0 8px var(--red,#FF2E4D)}
.link-btn{background:none;border:none;color:var(--cyan,#27E6FF);cursor:pointer;text-decoration:underline;padding:0;font:inherit}
</style>
</head>
<body>


<!-- ============ LOGIN ============ -->
<div class="login" id="login">
  <div class="login-card">
    <div class="login-logo"><b>PIX</b> PUB</div>
    <div class="login-sub">Espace de gestion du site</div>
    <div class="field"><label for="u">Identifiant</label><input id="u" value="pixpub" autocomplete="username"></div>
    <div class="field"><label for="p">Mot de passe</label><input id="p" type="password" placeholder="••••••••" autocomplete="current-password" onkeydown="if(event.key==='Enter')doLogin()"></div>
    <div id="loginMsg" style="color:var(--red);font-size:.85rem;min-height:1.1em;margin:.2rem 0 .6rem"></div>
    <button class="btn btn-primary" onclick="doLogin()">Se connecter</button>
    <div class="login-hint">Accès réservé à l'équipe du PIX Pub</div>
  </div>
</div>

<!-- ============ APP ============ -->
<div class="app" id="app">
  <header class="topbar">
    <button class="iconbtn hamburger" aria-label="Menu" onclick="toggleNav()">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
    </button>
    <div class="brand"><b>PIX</b> ADMIN</div>
    <div class="topbar-spacer"></div>
    <span class="autosave" id="autosave"><span class="as-dot"></span> Enregistré</span>
    <a class="btn btn-ghost" href="#" onclick="toast('Ouvre le site dans un nouvel onglet');return false;">Voir le site</a>
    <button class="iconbtn" aria-label="Contacter le support" title="Contacter le support" onclick="openSupport()">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18" height="18"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.7 21a2 2 0 0 1-3.4 0"/></svg>
    </button>
    <button class="iconbtn" aria-label="Se déconnecter" title="Se déconnecter" onclick="logout()">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18" height="18"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
    </button>
  </header>

  <div class="scrim" id="scrim" onclick="toggleNav()"></div>
  <div class="layout">
    <nav class="sidebar" id="sidebar"></nav>
    <main class="main">
      <section class="page" id="page-dash"></section>
      <section class="page" id="page-events"></section>
      <section class="page" id="page-week"></section>
      <section class="page" id="page-carte"></section>
      <section class="page" id="page-rankings"></section>
      <section class="page" id="page-gallery"></section>
      <section class="page" id="page-infos"></section>
    </main>
  </div>
</div>

<!-- modal + toast -->
<div class="modal" id="modal"><div class="modal-card" id="modalCard"></div></div>
<div class="toast" id="toast"></div>

<script>
/* ---------------- icons ---------------- */
const I = {
  dash:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg>',
  events:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>',
  week:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><polyline points="12 7 12 12 16 14"/></svg>',
  carte:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 3v18"/><path d="M4 7h6a3 3 0 0 1 0 6H4"/><path d="M18 3v18M15 3v6a3 3 0 0 0 6 0V3"/></svg>',
  rankings:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M8 21h8M12 17v4M7 4h10v5a5 5 0 0 1-10 0z"/><path d="M5 4H3v2a3 3 0 0 0 3 3M19 4h2v2a3 3 0 0 1-3 3"/></svg>',
  gallery:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-5-5L5 21"/></svg>',
  infos:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><line x1="12" y1="8" x2="12" y2="8"/><line x1="12" y1="11" x2="12" y2="16"/></svg>',
  plus:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>',
  edit:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.1 2.1 0 0 1 3 3L12 15l-4 1 1-4z"/></svg>',
  trash:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>',
  info:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12" y2="8"/></svg>'
};

/* ---------------- nav ---------------- */
const NAV = [
  {id:'dash', label:'Tableau de bord', icon:'dash'},
  {id:'events', label:'Événements', icon:'events'},
  {id:'week', label:'Programme', icon:'week'},
  {id:'carte', label:'Carte', icon:'carte'},
  {id:'rankings', label:'Classements', icon:'rankings'},
  {id:'gallery', label:'Galerie', icon:'gallery'},
  {id:'infos', label:'Infos & contenus', icon:'infos'}
];

/* ---------------- data (pré-rempli, exemple à remplacer) ---------------- */
// Contenu de secours si le serveur ne répond pas (le vrai contenu vient de content.json)
const DEFAULT = {events:[],week:[],carte:[],gallery:[],hours:[],contact:{}};
let state = JSON.parse(JSON.stringify(DEFAULT));
let CSRF = null;
const COLORS = {muted:'#9B98A8',cyan:'#27E6FF',magenta:'#C04CFF',red:'#FF2E4D',gold:'#FFC93C',green:'#7BE07B'};

/* ---------------- helpers ---------------- */
const $ = s => document.querySelector(s);
const esc = s => String(s==null?'':s).replace(/[&<>"]/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));
const fdate = d => { try{return new Date(d+'T00:00').toLocaleDateString('fr-FR',{weekday:'short',day:'numeric',month:'short'});}catch(e){return d;} };
let modalSave = null, pendingImg = null, dirty = false;

/* ---------------- auth ---------------- */
async function doLogin(){
  const u=$('#u').value.trim(), p=$('#p').value; const msg=$('#loginMsg'); if(msg) msg.textContent='';
  try{
    const r=await fetch('api.php?action=login',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({user:u,pass:p})});
    const d=await r.json();
    if(d&&d.ok){ CSRF=d.csrf; enterApp(); } else { if(msg) msg.textContent=(d&&d.msg)||'Connexion refusée.'; }
  }catch(e){ if(msg) msg.textContent='Erreur réseau, réessaie.'; }
}
function enterApp(){ $('#login').style.display='none'; $('#app').classList.add('on'); loadContent().then(()=>go('dash')); }
async function logout(){ try{ await fetch('api.php?action=logout',{method:'POST',headers:{'X-CSRF':CSRF||''}}); }catch(e){} CSRF=null; $('#app').classList.remove('on'); $('#login').style.display='grid'; }
async function loadContent(){
  try{ const r=await fetch('../content.json?_='+Date.now(),{cache:'no-store'}); if(r.ok){ const d=await r.json(); state=Object.assign(JSON.parse(JSON.stringify(DEFAULT)), d||{}); } }catch(e){}
}
function uploadImage(file){ const fd=new FormData(); fd.append('file',file);
  return fetch('api.php?action=upload',{method:'POST',headers:{'X-CSRF':CSRF||''},body:fd}).then(r=>r.json()).then(d=>{ if(d&&d.ok) return d.url; throw new Error((d&&d.msg)||'Échec image'); }); }

/* ---------------- nav / router ---------------- */
function renderNav(){
  $('#sidebar').innerHTML =
    '<div class="nav-group">Gestion du site</div>' +
    NAV.map(n=>`<button class="navitem" data-id="${n.id}" onclick="go('${n.id}')">${I[n.icon]}<span>${n.label}</span>${n.id==='rankings'?'<span class="badge-auto">+auto</span>':''}</button>`).join('');
}
function go(id){
  document.querySelectorAll('.navitem').forEach(b=>b.classList.toggle('active', b.dataset.id===id));
  document.querySelectorAll('.page').forEach(p=>p.classList.remove('show'));
  $('#page-'+id).classList.add('show');
  ({dash:renderDash,events:renderEvents,week:renderWeek,carte:renderCarte,rankings:renderRankings,gallery:renderGallery,infos:renderInfos}[id])();
  if(window.innerWidth<=860) closeNav();
  window.scrollTo(0,0);
}
function toggleNav(){ $('#sidebar').classList.toggle('open'); $('#scrim').classList.toggle('on'); }
function closeNav(){ $('#sidebar').classList.remove('open'); $('#scrim').classList.remove('on'); }

/* ---------------- save / toast ---------------- */
let saveTimer=null;
function markDirty(){ setAutosave('saving'); clearTimeout(saveTimer); saveTimer=setTimeout(commitSave,800); }
function commitSave(){
  if(!CSRF){ setAutosave('saved'); return; }
  fetch('api.php?action=save',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF':CSRF},body:JSON.stringify({content:state})})
    .then(r=>r.json()).then(d=>{ setAutosave(d&&d.ok?'saved':'error'); const ds=$('#dashSaved'); if(ds&&d&&d.ok) ds.textContent='à l\'instant'; })
    .catch(()=>setAutosave('error'));
}
function setAutosave(st){ const el=$('#autosave'); if(!el) return;
  if(st==='saving'){ el.className='autosave saving'; el.innerHTML='<span class="as-dot"></span> Enregistrement…'; }
  else if(st==='error'){ el.className='autosave error'; el.innerHTML='<span class="as-dot"></span> Échec — réessaie'; }
  else { el.className='autosave'; el.innerHTML='<span class="as-dot"></span> Enregistré'; } }
function openSupport(){ openModal('Contacter le support', `
  <p style="color:var(--cream);margin-bottom:1.1rem">Un souci avec le site, une question, ou une modif compliquée ? Contacte-nous directement — on s'en occupe pour toi.</p>
  <a class="btn btn-primary" style="width:100%;margin-bottom:.7rem;text-decoration:none" href="mailto:support@tonagence.fr?subject=Support%20site%20PIX%20Pub">Écrire un e-mail</a>
  <a class="btn btn-ghost" style="width:100%;text-decoration:none" href="tel:+33600000000">Appeler · 06 00 00 00 00</a>
  <p style="color:var(--muted);font-size:.82rem;margin-top:1.1rem">Réponse en général sous 24 h ouvrées.</p>`, false); }
let toastT;
function toast(html){ const t=$('#toast'); t.innerHTML=html; t.classList.add('show'); clearTimeout(toastT); toastT=setTimeout(()=>t.classList.remove('show'),2600); }

/* ---------------- DASHBOARD ---------------- */
function countdown(d,ymd){ try{ const a=new Date(d+'T00:00'),b=new Date(ymd+'T00:00'); const n=Math.round((a-b)/86400000);
  return n<=0?"Aujourd'hui":n===1?'Demain':'Dans '+n+' jours'; }catch(e){ return fdate(d); } }
function renderDash(){
  const today=new Date(); const ymd=today.toISOString().slice(0,10);
  const hr=today.getHours(); const hello = hr<6?'Bonne nuit':hr<18?'Bonjour':'Bonsoir';
  const days=['Dimanche','Lundi','Mardi','Mercredi','Jeudi','Vendredi','Samedi'];
  const daysShort=['DIM','LUN','MAR','MER','JEU','VEN','SAM'];
  const todayName=days[today.getDay()];
  const todayProg = (state.week||[]).find(w=>w.d===daysShort[today.getDay()]);
  const up = state.events.filter(e=>e.visible && e.date>=ymd).sort((a,b)=>a.date.localeCompare(b.date));
  const next = up[0];

  // alertes calculées
  const alerts=[];
  state.events.filter(e=>e.visible && e.date && e.date<ymd).forEach(e=>
    alerts.push({t:'warn',msg:`« ${esc(e.title)} » est passé mais toujours en ligne`,sub:'Pense à le retirer ou le passer en brouillon.',btn:'Voir',go:'events'}));
  const drafts = state.events.filter(e=>!e.visible).length;
  if(drafts) alerts.push({t:'info',msg:`${drafts} brouillon(s) non publié(s)`,sub:'Invisibles par les clients tant qu\'ils ne sont pas publiés.',btn:'Ouvrir',go:'events'});
  if(up.length===0) alerts.push({t:'warn',msg:'Aucun événement à venir',sub:'Ton agenda public est vide.',btn:'Ajouter',go:'events'});
  const noCap = state.gallery.filter(g=>!g.cap || !g.cap.trim()).length;
  if(noCap) alerts.push({t:'info',msg:`${noCap} photo(s) sans légende`,sub:'Une légende aide le référencement et l\'accessibilité.',btn:'Galerie',go:'gallery'});

  const W='<svg viewBox="0 0 24 24" fill="none" stroke-width="2"><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12" y2="17"/></svg>';
  const OK='<svg viewBox="0 0 24 24" fill="none" stroke-width="2"><path d="M20 6 9 17l-5-5"/></svg>';
  const alertHtml = alerts.length ? alerts.map(a=>`
    <div class="alert ${a.t}">${a.t==='warn'?W:I.info}
      <div class="atxt">${a.msg}<small>${a.sub}</small></div>
      <button class="mini" onclick="go('${a.go}')">${a.btn}</button></div>`).join('')
    : `<div class="alert ok">${OK}<div class="atxt">Tout est à jour<small>Rien ne requiert ton attention pour l'instant.</small></div></div>`;

  $('#page-dash').innerHTML = `
    <div class="eyebrow">Accueil</div>
    <div class="greeting"><h1 style="margin:0">${hello}, l'équipe PIX</h1></div>
    <div class="statusbar">
      <span class="chip live"><span class="led"></span> Site en ligne</span>
      <span class="sep">·</span>
      <span style="color:var(--muted);font-size:.9rem">Dernière publication : <span id="dashSaved">il y a 2 j</span></span>
      <div class="right">
        <span style="color:var(--muted);font-size:.82rem">Sauvegarde auto activée</span>
        <a href="#" onclick="toast('Ouvre la page publique dans un onglet');return false;">Voir la page publique →</a>
      </div>
    </div>

    <div class="block-title">À traiter ${alerts.length?`<span class="count">${alerts.length}</span>`:''}</div>
    <div class="alert-list">${alertHtml}</div>

    <div class="dash-cols">
      <div class="dash-card">
        <div class="ck">Prochain événement</div>
        ${next?`<div class="cbig">${esc(next.title)}</div><div class="cwhen">${countdown(next.date,ymd)} · ${esc(next.time||'')}</div>
          <button class="mini" style="margin-top:.8rem" onclick="editEvent(${next.id})">${I.edit} Modifier</button>`
          :`<div class="empty">Aucun événement à venir.</div><button class="mini" style="margin-top:.8rem" onclick="editEvent(0)">${I.plus} Ajouter</button>`}
      </div>
      <div class="dash-card">
        <div class="ck">Aujourd'hui · ${todayName}</div>
        ${todayProg && !todayProg.off
          ? `<div class="cbig">${esc(todayProg.title)}</div><div class="cwhen">${esc(todayProg.desc||'')}</div>`
          : `<div class="empty">Fermé aujourd'hui.</div>`}
      </div>
    </div>

    <div class="block-title">Accès rapides</div>
    <div class="quicklinks">
      <button class="qlink" onclick="editEvent(0)">${I.events}<span>Ajouter un événement</span></button>
      <button class="qlink" onclick="go('rankings')">${I.rankings}<span>Mettre à jour le poker</span></button>
      <button class="qlink" onclick="go('carte')">${I.carte}<span>Modifier la carte</span></button>
      <button class="qlink" onclick="go('gallery')">${I.gallery}<span>Ajouter des photos</span></button>
    </div>

    <div class="support">Besoin d'aide ? <button class="link-btn" onclick="openSupport()">Contacter le support</button> — un souci, une question, une modif compliquée : on règle ça pour toi.</div>`;
}

/* ---------------- EVENTS ---------------- */
function renderEvents(){
  const rows = state.events.map(e=>`
    <div class="item">
      <div class="thumb">${e.img?`<img src="${e.img}" alt="">`:'photo'}</div>
      <div>
        <div class="it-title">${esc(e.title)}</div>
        <div class="it-meta">${fdate(e.date)} · ${esc(e.time)} ${e.visible?'<span class="tag on">Visible</span>':'<span class="tag draft">Brouillon</span>'}</div>
      </div>
      <div class="item-actions">
        <button class="mini" onclick="editEvent(${e.id})">${I.edit} Modifier</button>
        <button class="mini danger" aria-label="Supprimer" onclick="delEvent(${e.id})">${I.trash}</button>
      </div>
    </div>`).join('');
  $('#page-events').innerHTML = `
    <div class="eyebrow">Affiché dans « Agenda » du site</div>
    <div class="row-head"><div><h1>Événements</h1><p class="sub" style="margin:0">Tournois, soirées, dates spéciales. Les brouillons ne sont pas visibles par les clients.</p></div>
      <button class="btn btn-primary" style="width:auto" onclick="editEvent(0)">${I.plus} Nouvel événement</button></div>
    <div class="list">${rows||'<div class="panel">Aucun événement. Clique sur « Nouvel événement » pour commencer.</div>'}</div>`;
}
function delEvent(id){ if(confirm('Supprimer cet événement ?')){ state.events=state.events.filter(e=>e.id!==id); renderEvents(); markDirty(); toast('Événement supprimé'); } }
function editEvent(id){
  const e = id? state.events.find(x=>x.id===id) : {id:0,title:'',date:'',time:'',desc:'',img:null,ticket:'',visible:true};
  pendingImg = e.img;
  openModal(id?'Modifier l\'événement':'Nouvel événement', `
    <div class="f" style="margin-bottom:1rem"><label>Titre</label><input id="m_title" value="${esc(e.title)}" placeholder="Ex. Tournoi Beer Pong"></div>
    <div class="form-grid" style="margin-bottom:1rem">
      <div class="f"><label>Date</label><input id="m_date" type="date" value="${esc(e.date)}"></div>
      <div class="f"><label>Heure</label><input id="m_time" type="time" value="${esc(e.time)}"></div>
    </div>
    <div class="f" style="margin-bottom:1rem"><label>Description</label><textarea id="m_desc" placeholder="Quelques mots sur l'événement…">${esc(e.desc)}</textarea></div>
    <div class="f" style="margin-bottom:1rem"><label>Lien (billetterie, Instagram…)</label><input id="m_ticket" value="${esc(e.ticket)}" placeholder="https://…"></div>
    <div class="f" style="margin-bottom:1rem"><label>Image / affiche</label>
      <div class="img-field">
        <div class="img-prev" id="m_prev">${e.img?`<img src="${e.img}" alt="">`:'aperçu'}</div>
        <div><button class="mini" onclick="document.getElementById('m_file').click()">Choisir une image</button>
        <input id="m_file" type="file" accept="image/*" hidden onchange="previewModalImg(this)"></div>
      </div></div>
    <label class="switch"><input type="checkbox" id="m_vis" ${e.visible?'checked':''}><span class="track"></span><span class="lbl">Visible sur le site</span></label>
  `);
  modalSave = ()=>{
    const t=$('#m_title').value.trim(); if(!t){ toast('Donne un titre à l\'événement'); return; }
    const data={title:t,date:$('#m_date').value,time:$('#m_time').value,desc:$('#m_desc').value,ticket:$('#m_ticket').value,img:pendingImg,visible:$('#m_vis').checked};
    if(id){ Object.assign(e,data); } else { data.id=Date.now(); state.events.push(data); }
    closeModal(); renderEvents(); markDirty(); toast('Événement enregistré');
  };
}
function previewModalImg(inp){ const f=inp.files[0]; if(!f) return; const prev=$('#m_prev'); if(prev) prev.textContent='…';
  uploadImage(f).then(url=>{ pendingImg=url; if(prev) prev.innerHTML='<img src="'+url+'" alt="">'; }).catch(err=>{ toast(err.message||'Échec image'); if(prev) prev.textContent='aperçu'; }); }

/* ---------------- WEEK ---------------- */
function renderWeek(){
  $('#page-week').innerHTML = `
    <div class="eyebrow">Affiché dans « Ta semaine au PIX »</div>
    <h1>Programme de la semaine</h1>
    <p class="sub">Le programme récurrent, jour par jour. Coche « Fermé » pour un jour de relâche.</p>
    <div class="week">${(state.week||[]).map((d,i)=>`
      <div class="day2">
        <div class="dname">${esc(d.d)}</div>
        <div class="dfields">
          <input value="${esc(d.title||'')}" placeholder="Activité du jour" oninput="state.week[${i}].title=this.value">
          <input value="${esc(d.desc||'')}" placeholder="Petite description (optionnel)" oninput="state.week[${i}].desc=this.value">
        </div>
        <label class="off-toggle"><input type="checkbox" ${d.off?'checked':''} onchange="state.week[${i}].off=this.checked;markDirty()"> Fermé</label>
      </div>`).join('')}</div>`;
}

/* ---------------- CARTE ---------------- */
function renderCarte(){
  $('#page-carte').innerHTML = `
    <div class="eyebrow">Affiché dans « La carte »</div>
    <div class="row-head"><div><h1>Carte</h1><p class="sub" style="margin:0">Boissons et snacks par catégorie. Choisis une icône (token) et une photo : elles s'affichent sur le site au survol de l'article.</p></div>
      <button class="btn btn-ghost" style="width:auto" onclick="addCat()">${I.plus} Catégorie</button></div>
    ${state.carte.map((c,ci)=>`
      <div class="panel cat">
        <div class="cat-head"><div class="cname">${esc(c.cat)}</div>
          <button class="mini danger" aria-label="Supprimer la catégorie" onclick="delCat(${ci})">${I.trash}</button></div>
        ${c.items.map((it,ii)=>`
          <div class="menu-row2">
            <button class="tok-btn" title="Cliquer pour changer l'icône" onclick="pickToken(${ci},${ii})">${it.tok||'🪙'}</button>
            <input value="${esc(it.n)}" placeholder="Nom" oninput="state.carte[${ci}].items[${ii}].n=this.value">
            <input class="price" value="${esc(it.p)}" placeholder="0,00" oninput="state.carte[${ci}].items[${ii}].p=this.value">
            <button class="thumb-btn" title="Ajouter une photo" onclick="document.getElementById('cimg_${ci}_${ii}').click()">${it.img?`<img src="${it.img}" alt="">`:'photo'}</button>
            <input id="cimg_${ci}_${ii}" type="file" accept="image/*" hidden onchange="setItemImg(${ci},${ii},this)">
            <button class="mini danger" aria-label="Retirer" onclick="delItem(${ci},${ii})">${I.trash}</button>
          </div>`).join('')}
        <button class="mini" onclick="addItem(${ci})" style="margin-top:.4rem">${I.plus} Ajouter un article</button>
      </div>`).join('')}`;
}
function addItem(ci){ state.carte[ci].items.push({n:'',p:'',tok:'🪙',img:null}); renderCarte(); markDirty(); }
function pickToken(ci,ii){ const set=['🍺','🍹','🥃','🍷','🍕','🍔','🥗','🧀','🌮','🍟','🥤','🪙','⭐','🔥']; const cur=state.carte[ci].items[ii].tok||'🪙'; state.carte[ci].items[ii].tok=set[(set.indexOf(cur)+1)%set.length]; renderCarte(); markDirty(); }
function setItemImg(ci,ii,inp){ const f=inp.files[0]; if(!f) return; uploadImage(f).then(url=>{ state.carte[ci].items[ii].img=url; renderCarte(); markDirty(); }).catch(err=>toast(err.message||'Échec image')); }
function delItem(ci,ii){ state.carte[ci].items.splice(ii,1); renderCarte(); markDirty(); }
function addCat(){ const name=prompt('Nom de la catégorie :'); if(name){ state.carte.push({cat:name,items:[]}); renderCarte(); markDirty(); } }
function delCat(ci){ if(confirm('Supprimer cette catégorie et ses articles ?')){ state.carte.splice(ci,1); renderCarte(); markDirty(); } }

/* ---------------- RANKINGS ---------------- */
function renderRankings(){
  $('#page-rankings').innerHTML = `
    <div class="eyebrow">Classements</div>
    <h1>Classements</h1>
    <p class="sub">Les classements sont <b>automatiques</b> : ils se mettent à jour tout seuls, tu n'as rien à saisir ici.</p>
    <div class="info-banner">${I.info}<div><b>Ligue Poker</b> — synchronisée depuis <b>RedCactus</b>. Le classement du site se met à jour tout seul.</div></div>
    <div class="info-banner">${I.info}<div><b>Beer Pong League</b> — synchronisée depuis <b>Tournify</b> pendant les soirées de tournoi.</div></div>
    <div class="info-banner">${I.info}<div><b>Top 5 du mini-jeu</b> — alimenté automatiquement par les scores des joueurs.</div></div>
    <p class="sub" style="margin-top:1rem">Un classement à corriger ? <button class="link-btn" onclick="openSupport()">Contacte le support</button>.</p>`;
}

/* ---------------- GALLERY ---------------- */
function renderGallery(){
  $('#page-gallery').innerHTML = `
    <div class="eyebrow">Affiché dans « Galerie »</div>
    <h1>Galerie photos</h1>
    <p class="sub">Glisse-dépose tes photos ou clique pour les choisir. Tu peux légender et supprimer chaque image.</p>
    <div class="dropzone" id="dz" onclick="document.getElementById('g_file').click()">
      <span class="big">＋ Déposer des photos</span>
      Glisse tes images ici, ou clique pour parcourir · JPG / PNG
      <input id="g_file" type="file" accept="image/*" multiple hidden onchange="addPhotos(this.files)">
    </div>
    <div class="gallery">${state.gallery.map((g,i)=>`
      <div class="gtile">
        ${g.img?`<img src="${g.img}" alt="${esc(g.cap)}">`:`<div class="ph">photo</div>`}
        <button class="del" aria-label="Supprimer" onclick="delPhoto(${i})">${I.trash}</button>
        <input class="cap" value="${esc(g.cap)}" placeholder="Légende" oninput="state.gallery[${i}].cap=this.value"
          style="border:none;outline:none" onclick="event.stopPropagation()">
      </div>`).join('')}</div>`;
  const dz=$('#dz');
  ['dragenter','dragover'].forEach(ev=>dz.addEventListener(ev,e=>{e.preventDefault();dz.classList.add('drag')}));
  ['dragleave','drop'].forEach(ev=>dz.addEventListener(ev,e=>{e.preventDefault();dz.classList.remove('drag')}));
  dz.addEventListener('drop',e=>addPhotos(e.dataTransfer.files));
}
function addPhotos(files){ const arr=[...files].filter(f=>f.type.startsWith('image/')); if(!arr.length) return; toast('Envoi de '+arr.length+' photo(s)…');
  Promise.all(arr.map(f=>uploadImage(f).then(url=>state.gallery.push({cap:'',img:url})).catch(()=>{}))).then(()=>{ renderGallery(); markDirty(); }); }
function delPhoto(i){ state.gallery.splice(i,1); renderGallery(); markDirty(); }

/* ---------------- INFOS ---------------- */
function renderInfos(){
  const c=state.contact||{};
  $('#page-infos').innerHTML = `
    <div class="eyebrow">Pied de page & coordonnées</div>
    <h1>Infos & contact</h1>
    <p class="sub">Tes horaires et coordonnées, affichés sur le site public.</p>

    <div class="panel">
      <strong style="display:block;margin-bottom:1rem">Coordonnées</strong>
      <div class="form-grid">
        <div class="f"><label>Adresse</label><input value="${esc(c.address||'')}" oninput="state.contact.address=this.value"></div>
        <div class="f"><label>Téléphone</label><input value="${esc(c.phone||'')}" oninput="state.contact.phone=this.value"></div>
        <div class="f"><label>Instagram (lien complet)</label><input value="${esc(c.instagram||'')}" oninput="state.contact.instagram=this.value"></div>
        <div class="f"><label>Facebook (lien complet)</label><input value="${esc(c.facebook||'')}" oninput="state.contact.facebook=this.value"></div>
      </div>
    </div>

    <div class="panel">
      <strong style="display:block;margin-bottom:1rem">Horaires</strong>
      ${(state.hours||[]).map((h,i)=>`<div class="hours-row"><div class="hr-name">${esc(h[0])}</div>
        <input value="${esc(h[1])}" placeholder="ex. 17h30 – 02h00 ou Fermé" oninput="state.hours[${i}][1]=this.value"></div>`).join('')}
    </div>`;
}

/* ---------------- modal mechanics ---------------- */
function openModal(title,html,showSave=true){ $('#modalCard').innerHTML=`<h3>${esc(title)}</h3>${html}
  <div class="modal-actions">${showSave
    ? '<button class="btn btn-ghost" style="width:auto" onclick="closeModal()">Annuler</button><button class="btn btn-primary" style="width:auto" onclick="modalSave&&modalSave()">Enregistrer</button>'
    : '<button class="btn btn-ghost" style="width:auto" onclick="closeModal()">Fermer</button>'}</div>`;
  $('#modal').classList.add('on'); }
function closeModal(){ $('#modal').classList.remove('on'); modalSave=null; pendingImg=null; }
$('#modal').addEventListener('click',e=>{ if(e.target.id==='modal') closeModal(); });
document.addEventListener('keydown',e=>{ if(e.key==='Escape'){ closeModal(); closeNav(); } });

/* ---------------- init ---------------- */
document.addEventListener('input',()=>{ if($('#app').classList.contains('on')) markDirty(); });
renderNav();
fetch('api.php?action=me').then(r=>r.json()).then(d=>{ if(d&&d.authed){ CSRF=d.csrf; enterApp(); } }).catch(()=>{});
</script>
</body>
</html>
