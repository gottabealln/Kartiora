<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>Kartiora – Build Your Own Online Store</title>
<meta name="description" content="Landing page for Kartiora, a SaaS ecommerce website builder that lets businesses launch their own branded online store with their own domain.">
<link rel="icon" type="image/x-icon" href="/favicon.ico">
<link rel="icon" type="image/png" href="/favicon.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Outfit:wght@600;700;800&display=swap" rel="stylesheet">
<style>
:root{--navy:#133984;--teal:#F97B27;--bg:#fff;--grey:#F5F7F9;--text:#27324a;--head:#133984;--card:#fff;--line:#e3e8ee;--sect-dark:#133984;box-sizing:border-box;padding-top:env(safe-area-inset-top,0px);padding-bottom:env(safe-area-inset-bottom,0px)}
html{scroll-behavior:smooth;scroll-padding-top:calc(72px + env(safe-area-inset-top,0px))}
*{box-sizing:border-box}
body{margin:0;font-family:'DM Sans',system-ui,Arial,sans-serif;background:var(--bg);color:var(--text);line-height:1.6;-webkit-font-smoothing:antialiased}
h1,h2,h3,h4{font-family:'Outfit',system-ui,sans-serif;color:var(--head);line-height:1.15;margin:0 0 .5em;letter-spacing:-.02em}
a{color:inherit;text-decoration:none}
.w{max-width:1160px;margin:0 auto;padding:0 20px}
section{padding:80px 0}
.alt{background:var(--grey)}
.eyebrow{display:inline-block;color:#C4560C;background:rgba(249,123,39,.12);padding:5px 14px;border-radius:20px;margin-bottom:14px;font-weight:700;font-size:.78rem;letter-spacing:.12em;text-transform:uppercase}
h2{font-size:clamp(1.6rem,3.4vw,2.4rem);text-transform:uppercase;letter-spacing:-.01em;font-weight:800}
.lead{max-width:680px;margin:0 0 40px}
.c{text-align:center}.c .lead{margin-left:auto;margin-right:auto}
.btn{display:inline-block;position:relative;overflow:hidden;padding:14px 26px;border-radius:40px;letter-spacing:.02em;font-weight:700;font-size:.9rem;border:2px solid var(--teal);background:linear-gradient(135deg,#ff9142,#e0600c);color:#fff;cursor:pointer;font-family:inherit;box-shadow:0 6px 16px rgba(249,123,39,.3);transition:transform .2s,box-shadow .2s}
.btn:after{content:"";position:absolute;top:0;left:-70%;width:45%;height:100%;background:linear-gradient(100deg,transparent,rgba(255,255,255,.5),transparent);transform:skewX(-20deg);transition:left .6s}
.btn:hover:after{left:130%}
.btn:hover{transform:translateY(-2px);box-shadow:0 8px 20px rgba(249,123,39,.38)}
.btn:active{transform:scale(.97)}
.btn.o{background:transparent;color:var(--teal);box-shadow:none}
.btn.o:hover{background:rgba(249,123,39,.08)}

header{position:sticky;top:0;z-index:40;background:transparent;border:0;margin-bottom:-84px;padding-top:calc(12px + env(safe-area-inset-top,0px))}
.nav{display:flex;align-items:center;justify-content:space-between;background:rgba(255,255,255,.94);backdrop-filter:blur(10px);-webkit-backdrop-filter:blur(10px);border-radius:50px;padding:0 10px 0 18px;height:64px;box-shadow:0 10px 28px rgba(10,32,86,.22);color:#133984}
.logo{font-weight:800;font-size:1.4rem;color:var(--head);display:flex;align-items:center;gap:8px}
.logo img{height:34px;width:auto;display:block}
.menu{display:flex;gap:26px;font-weight:500;font-size:.92rem}
.menu a:hover{color:var(--teal)}
.acts{display:flex;gap:14px;align-items:center;font-weight:600;font-size:.92rem}
.acts .btn{padding:10px 22px;color:#fff;border-color:transparent}
.burger{display:none;background:none;border:0;font-size:1.6rem;color:#133984;cursor:pointer}
@media(max-width:900px){.menu,.acts .lg{display:none}.burger{display:block}.menu.open{display:flex;flex-direction:column;position:absolute;top:100%;left:20px;right:20px;background:#fff;padding:16px 20px;border-radius:20px;margin-top:8px;box-shadow:0 10px 28px rgba(10,32,86,.2)}}

/* Hero with Live Login Page Isometric Cubes Canvas */
.hero{position:relative;overflow:hidden;background:radial-gradient(circle at 18% 35%,rgba(0,59,149,.42) 0%,transparent 52%),radial-gradient(circle at 86% 28%,rgba(249,123,39,.26) 0%,transparent 48%),linear-gradient(180deg,#050B1C 0%,#0A1636 100%);padding:148px 0 96px;color:#cdd8e6}
#isoCubesCanvas{position:absolute;inset:0;width:100%;height:100%;display:block;z-index:0;opacity:.92}
.hero .w{position:relative;z-index:2}
.hg{display:grid;grid-template-columns:1.05fr 1fr;gap:40px;align-items:center}
@media(max-width:900px){.hg{grid-template-columns:1fr}}
.hero-copy-panel{background:rgba(7,20,48,.42);backdrop-filter:blur(8px);-webkit-backdrop-filter:blur(8px);border:1px solid rgba(255,255,255,.12);border-radius:24px;padding:28px 30px}
.hero h1{color:#fff;font-size:clamp(2.1rem,4.6vw,3.3rem);font-weight:800;text-transform:uppercase;letter-spacing:-.02em}
.hero h1 span{color:#F97B27}
.hero h3{font-size:1.12rem;color:#ffab6e;font-weight:600}
.hero p{color:#e8eef9;font-size:1.04rem}
.hero .btn.o{background:#fff;color:#133984;border-color:#fff}
.hero .btn.o:hover{background:#eef2fb}
.cta{display:flex;gap:12px;flex-wrap:wrap;margin:26px 0}
.chips{display:flex;flex-wrap:wrap;gap:10px 22px;font-weight:600;font-size:.88rem;color:#fff}
.chips span:before{content:"✓ ";color:#F97B27}

.mock{position:relative;padding:0 0 96px}
.desk{background:var(--card);border:1px solid var(--line);border-radius:16px;box-shadow:0 30px 60px rgba(0,0,0,.4);overflow:hidden}
.bar{display:flex;gap:6px;padding:10px 14px;background:var(--grey);align-items:center}
.bar b{width:9px;height:9px;border-radius:50%;background:#c5ced8}
.bar em{margin-left:10px;font-size:.7rem;background:var(--card);padding:2px 12px;border-radius:10px;font-style:normal;flex:1}
.sf{padding:14px}
.sfn{display:flex;justify-content:space-between;font-size:.8rem;font-weight:700;color:var(--head);margin-bottom:12px}
.ban{display:flex;align-items:center;justify-content:space-between;gap:10px;background:linear-gradient(135deg,#133984,#1a4aa8);color:#fff;border-radius:8px;padding:20px 18px;font-size:1rem;font-weight:700;margin-bottom:12px}
.ban small{display:block;font-weight:400;opacity:.85;font-size:.7rem}
.bn{background:#F97B27;color:#fff;border-radius:20px;padding:6px 14px;font-size:.72rem;font-weight:700;white-space:nowrap;box-shadow:0 6px 14px rgba(249,123,39,.4)}
.pg{display:grid;grid-template-columns:repeat(4,1fr);gap:8px}
.pg div{padding:7px;border-radius:10px;background:var(--grey);font-size:.7rem}
.pi{display:grid;place-items:center;height:58px;border-radius:8px;margin-bottom:6px;color:#C4560C;background:linear-gradient(135deg,#ffe6d4,#f9d2b4)}
.pi svg{width:26px;height:26px;stroke-width:1.8}
.pg div:nth-child(even) .pi{color:#133984;background:linear-gradient(135deg,#dbe5fb,#bccdf3)}
.pg b{color:var(--head)}
.pg em{font-style:normal;color:#E0600C;font-weight:800}
.ph,.tab{position:absolute;background:var(--card);border:1px solid var(--line);box-shadow:0 14px 30px rgba(19,57,132,.2);font-size:.72rem;padding:12px}
.tab{left:-8px;bottom:0;width:205px;border-radius:18px;animation:fl 6s ease-in-out infinite .8s}
.ph{right:-4px;bottom:0;width:136px;border-radius:24px;animation:fl 5s ease-in-out infinite}
.ph:before{content:"";display:block;width:34px;height:4px;border-radius:3px;background:var(--line);margin:0 auto 8px}
.ph p,.tab p{margin:0 0 6px;font-weight:700;color:var(--head);display:flex;align-items:center;gap:5px}
.tab p svg{width:14px;height:14px;color:var(--teal);flex:none}
.ci{display:flex;align-items:center;gap:8px;margin-bottom:8px}
.ci span{width:28px;height:28px;border-radius:8px;color:#133984;background:linear-gradient(135deg,#ffe6d4,#dbe5fb);display:grid;place-items:center;flex:none}
.ci span svg{width:15px;height:15px;stroke-width:1.9}
.ci i{flex:1;height:8px;border-radius:4px;background:var(--line);display:block}
.ci em,.ph em{font-style:normal;font-weight:800;color:#E0600C}
.phi{height:80px;border-radius:14px;margin-bottom:8px;display:grid;place-items:center;color:#133984;background:linear-gradient(135deg,#dbe5fb,#ffe6d4)}
.phi svg{width:34px;height:34px;stroke-width:1.6}
.ph em{display:block;margin-bottom:8px}
.tab u,.ph u{display:block;text-align:center;color:#fff;text-decoration:none;font-weight:700;padding:8px;border-radius:20px;background:linear-gradient(135deg,#ff9142,#e0600c);box-shadow:0 6px 14px rgba(249,123,39,.4)}
.chip{position:absolute;z-index:3;background:#fff;color:#133984;font-weight:700;font-size:.72rem;padding:7px 13px;border-radius:20px;box-shadow:0 10px 24px rgba(0,0,0,.3);white-space:nowrap;animation:fl 5s ease-in-out infinite;display:inline-flex;align-items:center;gap:6px}
.chip svg{width:14px;height:14px;color:var(--teal);stroke-width:2.2;flex:none}
.c1{top:-16px;right:14px}.c2{top:40%;left:-14px;animation-delay:.9s}.c3{bottom:150px;right:-6px;animation-delay:1.8s}
@keyframes fl{50%{transform:translateY(-8px)}}

.g3{display:grid;grid-template-columns:repeat(3,1fr);gap:20px}
.g4{display:grid;grid-template-columns:repeat(4,1fr);gap:16px}
.g2{display:grid;grid-template-columns:1fr 1fr;gap:20px}
@media(max-width:900px){.g3,.g2{grid-template-columns:1fr}.g4{grid-template-columns:1fr 1fr}}
@media(max-width:480px){.g4{grid-template-columns:1fr}}
.card{background:var(--card);border:1px solid var(--line);border-radius:12px;padding:24px;box-shadow:0 2px 10px rgba(19,57,132,.05);transition:transform .25s,box-shadow .25s,border-color .25s}
.card:hover{transform:translateY(-4px);box-shadow:0 14px 30px rgba(19,57,132,.1);border-color:var(--teal)}
.card h3{font-size:1.1rem}.card p{margin:0}
.ic{width:48px;height:48px;border-radius:14px;background:linear-gradient(135deg,#ff9142,#d9580a);color:#fff;display:grid;place-items:center;font-size:1.3rem;margin-bottom:16px;box-shadow:0 8px 16px rgba(249,123,39,.25)}
.ic svg{width:24px;height:24px;stroke-width:1.9;display:block}

.pl3{position:relative;overflow:hidden;padding:32px 26px 28px;border-radius:24px}
.pl3 .ic{width:68px;height:68px;border-radius:20px;margin-bottom:20px;color:#E0600C;background:linear-gradient(145deg,#fff,#ffe6d4);box-shadow:inset 0 0 0 1px rgba(249,123,39,.2),0 10px 22px rgba(249,123,39,.25)}
.pl3 .ic svg{width:30px;height:30px;stroke-width:1.8}
.pl3:nth-child(2) .ic{color:#133984;background:linear-gradient(145deg,#fff,#e0e8fa);box-shadow:inset 0 0 0 1px rgba(19,57,132,.15),0 10px 22px rgba(19,57,132,.2)}
.pl3 h3{font-size:1.25rem}.pl3 p{font-size:.98rem}
.pl3:after{content:"01";position:absolute;right:22px;top:14px;font-size:3.6rem;font-weight:800;line-height:1;color:rgba(19,57,132,.07)}.pl3:nth-child(2):after{content:"02"}.pl3:nth-child(3):after{content:"03"}
.pl3:before{content:"";position:absolute;left:0;right:0;bottom:0;height:4px;background:linear-gradient(90deg,#133984,#F97B27);transform:scaleX(0);transform-origin:left;transition:transform .35s}.pl3:hover:before{transform:scaleX(1)}

.cmp ul{list-style:none;padding:0;margin:0}.cmp li{position:relative;padding-left:30px;margin-bottom:10px}
.cmp li:before{position:absolute;left:0;top:1px;width:20px;height:20px;border-radius:50%;display:grid;place-items:center;font-size:.7rem;font-weight:800}
.cmp .bad{background:var(--grey);border:2px dashed #c3ccd8;opacity:.95}.cmp .bad li:before{content:"✕";background:rgba(200,60,60,.14);color:#c0392b}
.cmp .good{background:linear-gradient(150deg,#133984,#1a4aa8);border:0;color:#e3ebfb;box-shadow:0 18px 36px rgba(19,57,132,.3)}.cmp .good h3{color:#fff}.cmp .good li:before{content:"✓";background:#F97B27;color:#fff}
.cmp .card{padding:26px}
.note{font-size:.78rem;text-align:center;margin-top:12px;opacity:.75}

#fg .card{position:relative;overflow:hidden;display:grid;grid-template-columns:60px 1fr;column-gap:16px;align-items:center;padding:24px;border-radius:22px}
#fg .card:before{content:"";position:absolute;left:0;right:0;top:0;height:4px;background:linear-gradient(90deg,#133984,#F97B27);transform:scaleX(0);transform-origin:left;transition:transform .35s}#fg .card:hover:before{transform:scaleX(1)}
#fg .ic{width:60px;height:60px;border-radius:18px;margin:0;color:#E0600C;background:linear-gradient(145deg,#fff,#ffe6d4);box-shadow:inset 0 0 0 1px rgba(249,123,39,.2),0 8px 18px rgba(249,123,39,.22)}
#fg .ic svg{width:26px;height:26px;stroke-width:1.85}
#fg .card:nth-child(even) .ic{color:#133984;background:linear-gradient(145deg,#fff,#e0e8fa);box-shadow:inset 0 0 0 1px rgba(19,57,132,.15),0 8px 18px rgba(19,57,132,.16)}
#fg h3{margin:0;font-size:1.15rem}
#fg ul{grid-column:1/-1;margin-top:18px;padding:16px 0 0;border-top:1px solid var(--line);list-style:none}
#fg li{position:relative;padding:5px 0 5px 28px;font-size:.9rem}
#fg li:before{content:"✓";position:absolute;left:0;top:7px;width:18px;height:18px;border-radius:50%;background:rgba(249,123,39,.15);color:#E0600C;font-size:.68rem;font-weight:800;display:grid;place-items:center}

.dash{background:var(--card);border:1px solid var(--line);border-radius:24px;box-shadow:0 30px 60px rgba(19,57,132,.2);display:grid;grid-template-columns:150px 1fr;overflow:hidden}
.side{background:var(--navy);color:#cdd8e6;padding:18px 14px;font-size:.78rem}
.side b{color:#fff;display:block;margin-bottom:14px}
.side div{padding:7px 8px;border-radius:6px}
.side .on{background:var(--teal);color:#fff}
.main{padding:18px;background:var(--grey)}
.kp{display:grid;grid-template-columns:repeat(4,1fr);gap:10px;margin-bottom:14px}
.kp div,.pan{background:var(--card);border-radius:16px;box-shadow:0 4px 14px rgba(19,57,132,.07);border:1px solid var(--line);padding:14px;font-size:.78rem}
.kp div{font-weight:600}.kp b{font-size:1.3rem;margin-top:2px;color:var(--head);display:block}
.kp .ki{display:grid;place-items:center;width:36px;height:36px;border-radius:11px;margin-bottom:10px;color:#C4560C;background:linear-gradient(135deg,#ffe3cf,#ffc9a3)}
.kp .ki svg{width:18px;height:18px;stroke-width:2}
.kp div:nth-child(2) .ki{color:#133984;background:linear-gradient(135deg,#dbe5fb,#b9ccf5)}
.kp div:nth-child(3) .ki{color:#1e8e4e;background:linear-gradient(135deg,#dcf5e6,#b6e8cb)}
.kp div:nth-child(4) .ki{color:#C4560C;background:linear-gradient(135deg,#ffe3cf,#ffc9a3)}
.dg{display:grid;grid-template-columns:1.5fr 1fr;gap:12px}
.pan>b{font-size:.9rem;margin-bottom:12px;color:var(--head);display:block}
.bars{display:flex;align-items:flex-end;height:130px;margin-bottom:26px;gap:9px}
.bars i{flex:1;position:relative;background:linear-gradient(180deg,#ff9a52,#F97B27);border-radius:8px 8px 3px 3px;transition:filter .2s}.bars i:hover{filter:brightness(1.1)}.bars i:nth-child(even){background:linear-gradient(180deg,#3a63c4,#133984)}
.bars i:after{position:absolute;top:100%;left:50%;transform:translateX(-50%);margin-top:6px;font-size:.65rem;font-style:normal;color:var(--text);opacity:.7}
.bars i:nth-child(1):after{content:"Mon"}.bars i:nth-child(2):after{content:"Tue"}.bars i:nth-child(3):after{content:"Wed"}.bars i:nth-child(4):after{content:"Thu"}.bars i:nth-child(5):after{content:"Fri"}.bars i:nth-child(6):after{content:"Sat"}.bars i:nth-child(7):after{content:"Sun"}
.row{display:flex;justify-content:space-between;align-items:center;padding:9px 0;border-bottom:1px solid var(--line)}.row:last-child{border-bottom:0}
.tag{border-radius:8px;padding:2px 10px;font-weight:600;font-size:.75rem}
.dg .pan:nth-child(2) .row:nth-of-type(1) .tag{background:rgba(30,142,78,.14);color:#1e8e4e}.dg .pan:nth-child(2) .row:nth-of-type(2) .tag{background:rgba(245,166,35,.2);color:#b7791f}.dg .pan:nth-child(2) .row:nth-of-type(3) .tag{background:rgba(19,57,132,.12);color:#2a56b8}
.main>.pan .row span:first-child:before{content:"";display:inline-block;width:24px;height:24px;border-radius:50%;background:linear-gradient(135deg,#133984,#F97B27);vertical-align:middle;margin-right:10px}
.main>.pan .row span:last-child{padding:3px 12px;border-radius:12px;font-weight:600;font-size:.72rem}
.main>.pan .row:nth-of-type(1) span:last-child{background:rgba(245,166,35,.2);color:#b7791f}.main>.pan .row:nth-of-type(2) span:last-child{background:rgba(19,57,132,.12);color:#2a56b8}.main>.pan .row:nth-of-type(3) span:last-child{background:rgba(30,142,78,.14);color:#1e8e4e}
@media(max-width:700px){.dash{grid-template-columns:1fr}.side{display:none}.dg{grid-template-columns:1fr}.kp{grid-template-columns:1fr 1fr}.main:before{content:"Kartiora Dashboard";display:block;margin:-18px -18px 16px;padding:14px 18px;background:linear-gradient(135deg,#133984,#1a4aa8);color:#fff;font-weight:700;font-size:.9rem}}

.why{display:grid;grid-template-columns:1fr 1fr;gap:14px 20px;max-width:980px;margin:0 auto}
@media(max-width:700px){.why{grid-template-columns:1fr}}
.why div{display:flex;align-items:center;gap:16px;padding:16px 18px;border:1px solid var(--line);border-radius:18px;background:var(--card);box-shadow:0 4px 14px rgba(19,57,132,.07);font-weight:600;color:var(--head);line-height:1.3;transition:transform .25s,box-shadow .25s,border-color .25s}
.why div:hover{transform:translateY(-3px);border-color:var(--teal);box-shadow:0 12px 26px rgba(249,123,39,.18)}
.why div .wi{flex:none;width:46px;height:46px;border-radius:14px;color:#E0600C;display:grid;place-items:center;background:linear-gradient(145deg,#fff,#ffe6d4);box-shadow:inset 0 0 0 1px rgba(249,123,39,.2),0 6px 14px rgba(249,123,39,.18)}
.why div .wi svg{width:22px;height:22px;stroke-width:1.9}
.why div:nth-child(even) .wi{color:#133984;background:linear-gradient(145deg,#fff,#e0e8fa);box-shadow:inset 0 0 0 1px rgba(19,57,132,.15),0 6px 14px rgba(19,57,132,.14)}

.dl{background:radial-gradient(600px 300px at 90% 0%,rgba(249,123,39,.3),transparent 60%),linear-gradient(160deg,#0a2056,#133984);color:#d5e0f5}.dl h2{color:#fff}.dl .eyebrow{background:rgba(255,255,255,.12);color:#ffab6e}
.dsteps{display:grid;grid-template-columns:repeat(4,1fr);gap:22px;margin:42px 0 30px}
@media(min-width:901px){.dsteps.s5{grid-template-columns:repeat(3,1fr);gap:34px 26px}.dsteps.s5 .ds:nth-child(3):after{display:none}}
.ds{position:relative;background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.16);border-radius:22px;padding:26px 18px 22px;text-align:center}
.ds h3{color:#fff;font-size:1rem;margin-bottom:6px}.ds p{margin:0;font-size:.88rem}
.ds b{position:absolute;top:-14px;left:50%;transform:translateX(-50%);width:30px;height:30px;border-radius:50%;background:#F97B27;color:#fff;display:grid;place-items:center;font-size:.85rem}
.di{display:grid;place-items:center;width:64px;height:64px;margin:6px auto 14px;border-radius:20px;background:#fff;font-size:1.75rem;color:#F97B27;font-weight:800;box-shadow:0 10px 22px rgba(0,0,0,.25)}
.di svg{width:28px;height:28px;stroke-width:1.9;display:block}
@media(min-width:901px){.ds:not(:last-child):after{content:"➜";position:absolute;right:-19px;top:50%;transform:translateY(-50%);color:#F97B27;font-size:1.2rem}}
@media(max-width:900px){.dsteps{grid-template-columns:1fr 1fr;gap:28px 16px}}@media(max-width:480px){.dsteps{grid-template-columns:1fr}}
.d2{display:grid;grid-template-columns:1fr 1fr;gap:20px}@media(max-width:800px){.d2{grid-template-columns:1fr}}
.dcard{background:var(--card);color:var(--text);border-radius:22px;padding:24px;box-shadow:0 20px 40px rgba(0,0,0,.15)}.dcard h4{margin:0 0 16px;color:var(--head);font-size:1rem}
.zn{display:flex;align-items:center;gap:18px;flex-wrap:wrap}.zn svg{width:150px;flex:none;margin:0 auto}.zr{flex:1;min-width:190px}
.zr div{display:flex;justify-content:space-between;align-items:center;padding:9px 0;border-bottom:1px solid var(--line);font-size:.85rem}.zr div:last-child{border:0}.zr b{color:var(--head)}.zr span{background:rgba(249,123,39,.15);color:#C4560C;border-radius:10px;padding:2px 10px;font-weight:700;font-size:.75rem}
.trk{list-style:none;margin:0;padding:0}.trk li{position:relative;padding:4px 0 20px 44px;font-size:.92rem;font-weight:600;color:var(--head)}
.trk li:before{content:"";position:absolute;left:0;top:0;width:28px;height:28px;border-radius:50%;background:var(--grey);border:2px solid var(--line);box-sizing:border-box}
.trk li:after{content:"";position:absolute;left:13px;top:28px;bottom:0;width:2px;background:var(--line)}.trk li:last-child{padding-bottom:4px}.trk li:last-child:after{display:none}
.trk li.dn:before{content:"✓";background:#F97B27;border-color:#F97B27;color:#fff;display:grid;place-items:center;font-size:.75rem}.trk li.dn:after{background:#F97B27}.trk li.cur:before{border-color:#F97B27;box-shadow:0 0 0 5px rgba(249,123,39,.22)}
.wab{background:#dcf8c6;color:#173b22;border-radius:14px 14px 14px 4px;padding:10px 14px;font-size:.84rem;margin-top:14px;max-width:290px;font-weight:600;display:flex;align-items:center;gap:8px}
.wab svg{width:16px;height:16px;color:#176b35;flex:none}
.pay .ds{background:var(--card);border:1px solid var(--line);box-shadow:0 8px 22px rgba(19,57,132,.09)}.pay .ds h3{color:var(--head)}.pay .ds p{color:var(--text)}.pay .di{color:#E0600C;background:linear-gradient(145deg,#fff,#ffe6d4);box-shadow:inset 0 0 0 1px rgba(249,123,39,.2),0 10px 22px rgba(249,123,39,.22)}
.fl{display:flex;align-items:center;justify-content:center;gap:12px;flex-wrap:wrap;margin:0 0 22px}
.fn{flex:1;min-width:130px;max-width:200px;background:var(--card);border:1px solid var(--line);border-radius:20px;padding:18px 10px;text-align:center;font-weight:700;color:var(--head);font-size:.88rem;box-shadow:0 8px 22px rgba(19,57,132,.09)}.fn i{display:grid;place-items:center;width:44px;height:44px;margin:0 auto 10px;border-radius:14px;background:rgba(249,123,39,.12);color:#E0600C;font-style:normal}.fn i svg{width:22px;height:22px;stroke-width:1.9}
.fa{color:#F97B27;font-weight:800;font-size:1.4rem}
@media(max-width:700px){.fl{flex-direction:column}.fa{transform:rotate(90deg)}.fn{max-width:none;width:100%}}
.zb{display:inline-block;background:linear-gradient(135deg,#ff9142,#e0600c);color:#fff;font-weight:700;font-size:.85rem;padding:8px 18px;border-radius:30px;box-shadow:0 8px 18px rgba(249,123,39,.35)}
.mt{display:flex;align-items:center;gap:12px;padding:13px 14px;border:1px solid var(--line);border-radius:14px;margin-bottom:10px;font-size:.92rem;font-weight:700;color:var(--head)}
.mt:before{content:"";width:18px;height:18px;border-radius:50%;border:2px solid #F97B27;flex:none;box-sizing:border-box}.mt.on{border-color:#F97B27;background:rgba(249,123,39,.06)}.mt.on:before{background:radial-gradient(#F97B27 45%,transparent 50%)}
.mt small{display:block;font-weight:400;color:var(--text);font-size:.78rem}
.zr .pt{border-radius:10px;padding:2px 12px;font-weight:700;font-size:.75rem}.zr .pt.g{background:rgba(30,142,78,.14);color:#1e8e4e}.zr .pt.a{background:rgba(245,166,35,.2);color:#b7791f}.zr .pt.b{background:rgba(19,57,132,.12);color:#2a56b8}

.fk{font-size:.72rem;font-weight:700;color:var(--head);margin:12px 0 4px}.ff{background:var(--grey);border:1px solid var(--line);border-radius:10px;padding:9px 12px;font-size:.82rem;opacity:.95}
.fr2{display:grid;grid-template-columns:1fr 1fr;gap:10px}
.ims{display:flex;gap:8px}.ims i{width:56px;height:56px;border-radius:12px;color:#133984;background:linear-gradient(135deg,#ffe6d4,#e0e8fa);display:grid;place-items:center;font-style:normal}.ims i svg{width:22px;height:22px;stroke-width:1.8}.ims i.add{background:transparent;border:2px dashed #F97B27;color:#F97B27;font-weight:800;font-size:1.4rem}
.cp2{display:inline-block;padding:3px 13px;border-radius:14px;background:rgba(19,57,132,.1);color:var(--head);font-size:.76rem;font-weight:600;margin-right:6px}
.pb{margin-top:16px;text-align:center;background:linear-gradient(135deg,#ff9142,#e0600c);color:#fff;font-weight:700;font-size:.88rem;padding:11px;border-radius:30px;box-shadow:0 8px 18px rgba(249,123,39,.35)}
.pv{max-width:270px;margin:0 auto;border:1px solid var(--line);border-radius:20px;overflow:hidden;background:var(--card);box-shadow:0 14px 30px rgba(19,57,132,.15)}.pvi{height:160px;color:#133984;background:linear-gradient(135deg,#ffe6d4,#cfdcf7);display:grid;place-items:center}.pvi svg{width:46px;height:46px;stroke-width:1.6}.pvb{padding:16px}.pvb b{color:var(--head)}.pr2{font-weight:800;color:#E0600C;font-size:1.2rem;margin:2px 0 8px}
.dots i{display:inline-block;width:16px;height:16px;border-radius:50%;margin-right:6px;border:2px solid #fff;box-shadow:0 0 0 1px var(--line)}.stk{display:inline-block;margin-top:10px;background:rgba(30,142,78,.14);color:#1e8e4e;font-weight:700;font-size:.75rem;padding:2px 12px;border-radius:10px}
.lm{display:grid;grid-template-columns:80px 1fr 90px;gap:12px;align-items:center;margin:12px 0;font-size:.86rem}.lm b{color:var(--head)}.lm span{font-weight:700;color:#C4560C;text-align:right}.bt{height:14px;border-radius:8px;background:var(--grey);overflow:hidden}.bt i{display:block;height:100%;border-radius:8px;background:linear-gradient(90deg,#133984,#F97B27)}

#bz{grid-template-columns:repeat(4,1fr);gap:18px}@media(max-width:900px){#bz{grid-template-columns:repeat(3,1fr)}}@media(max-width:640px){#bz{grid-template-columns:1fr 1fr;gap:12px}}
#bz .biz{position:relative;overflow:hidden;padding:26px 10px 22px;border-radius:22px;font-size:.95rem;line-height:1.3;text-align:center;font-weight:700;color:var(--head);background:linear-gradient(170deg,var(--card) 55%,rgba(249,123,39,.09));box-shadow:0 6px 18px rgba(19,57,132,.07)}
#bz .biz:nth-child(even){background:linear-gradient(170deg,var(--card) 55%,rgba(19,57,132,.08))}
#bz .biz:after{content:"";position:absolute;left:0;right:0;bottom:0;height:4px;background:linear-gradient(90deg,#133984,#F97B27);transform:scaleX(0);transform-origin:left;transition:transform .35s}
#bz .biz:hover:after{transform:scaleX(1)}
#bz .biz .ic{width:72px;height:72px;border-radius:22px;margin:0 auto 14px;color:#E0600C;background:linear-gradient(145deg,#fff,#ffe9d9);box-shadow:0 8px 18px rgba(249,123,39,.22),inset 0 0 0 1px rgba(249,123,39,.15);transition:transform .35s}
#bz .biz .ic svg{width:30px;height:30px;stroke-width:1.8}
#bz .biz:nth-child(even) .ic{color:#133984;background:linear-gradient(145deg,#fff,#e0e8fa);box-shadow:0 8px 18px rgba(19,57,132,.18),inset 0 0 0 1px rgba(19,57,132,.12)}
#bz .biz:hover .ic{transform:scale(1.12) rotate(-4deg)}
@media(max-width:640px){#bz .biz{padding:20px 8px 18px;font-size:.85rem}#bz .biz .ic{width:60px;height:60px}#bz .biz .ic svg{width:26px;height:26px}}

.steps{display:grid;grid-template-columns:repeat(4,1fr);gap:20px}
@media(max-width:800px){.steps{grid-template-columns:1fr}}
.st{text-align:center;position:relative;background:var(--card);border:1px solid var(--line);border-radius:22px;padding:28px 18px 26px;box-shadow:0 8px 22px rgba(19,57,132,.09);overflow:hidden;transition:transform .3s,box-shadow .3s}
.st:hover{transform:translateY(-5px);box-shadow:0 16px 34px rgba(249,123,39,.2)}
.st:before{content:"";position:absolute;left:0;right:0;top:0;height:5px;background:linear-gradient(90deg,#133984,#F97B27)}
.st b{width:64px;height:64px;border-radius:50%;background:linear-gradient(135deg,#1a4aa8,#133984);color:#fff;display:grid;place-items:center;margin:0 auto 16px;font-size:1.2rem;border:4px solid var(--teal);box-shadow:0 10px 22px rgba(19,57,132,.3),0 0 0 6px rgba(249,123,39,.15)}
.st .si{width:46px;height:46px;border-radius:14px;background:rgba(249,123,39,.12);color:#E0600C;display:grid;place-items:center;margin:0 auto 12px}
.st .si svg{width:23px;height:23px;stroke-width:1.9}
.st h3{font-size:1.02rem;line-height:1.35;margin:0}

.pr{position:relative;border-radius:28px;padding:30px 28px}
.pr.p1{--ac:#133f93;border:1px solid var(--line)}.pr.p2{--ac:#3f9a50;border:3px solid var(--ac);box-shadow:0 20px 40px rgba(63,154,80,.18);transform:translateY(-8px)}.pr.p3{--ac:#6d3bdc;border:2px solid var(--ac)}
@media(max-width:900px){.pr.p2{transform:none}}
.pr h3{color:var(--ac);font-size:1.05rem;letter-spacing:.02em}.pr .tg{color:var(--text);opacity:.8;margin:0 0 10px;font-size:.9rem}
.pr .price{color:var(--ac);font-size:2.85rem;letter-spacing:-.03em;font-weight:800}.pr .price small{font-size:1rem;font-weight:500;color:var(--text);letter-spacing:0}
.pr .yr{font-size:.85rem;margin:0 0 4px}
.pr .bdg{position:absolute;top:24px;right:22px;background:color-mix(in srgb,var(--ac) 12%,#fff);color:var(--ac);font-size:.76rem;padding:5px 12px;border-radius:20px;font-weight:700}.pr .bdg.hot{background:var(--ac);color:#fff}
.pl{list-style:none;padding:0;margin:18px 0 0;font-size:.88rem}.pl li{padding:5px 0 5px 28px;position:relative;font-weight:500;color:var(--head)}.pl li:before{content:"✓";position:absolute;left:0;top:6px;width:18px;height:18px;border-radius:50%;background:#3a7d4f;color:#fff;font-size:.65rem;display:grid;place-items:center}.pl li.no{opacity:.5}.pl li.no:before{content:"–";background:#6b7280}.pl li:last-child:before{content:"★";background:var(--ac);font-size:.6rem}
.pr .btn{display:block;text-align:center;border-radius:40px;padding:16px;font-size:1.02rem;font-weight:800;margin-top:22px}
.pr.p1 .btn{background:transparent;color:var(--ac);border:2px solid var(--ac);box-shadow:none}.pr.p1 .btn:hover{background:var(--ac);color:#fff}
.pr.p2 .btn{background:linear-gradient(135deg,#59bb6b,#2f8a41);border-color:transparent;box-shadow:0 12px 26px rgba(63,154,80,.4)}
.pr.p3 .btn{background:linear-gradient(135deg,#8f62f5,#5a2bc4);border-color:transparent;box-shadow:0 12px 26px rgba(109,59,220,.4)}
.pn{display:flex;gap:30px;justify-content:center;flex-wrap:wrap;margin-top:28px;font-weight:600;color:var(--head)}.pn span:before{content:"● ";color:var(--teal)}

.faq{max-width:800px;margin:0 auto}
.faq details{background:var(--card);border:1px solid var(--line);border-radius:10px;margin-bottom:10px;padding:16px 20px}
.faq summary{cursor:pointer;font-weight:700;color:var(--head);list-style:none;display:flex;justify-content:space-between;gap:12px}
.faq summary:after{content:"+";color:var(--teal);font-size:1.3rem;line-height:1}
.faq details[open] summary:after{content:"–"}
.faq p{margin:10px 0 0}

.fin{background:radial-gradient(600px 300px at 50% 0%,rgba(249,123,39,.5),transparent 70%),linear-gradient(160deg,#0a2056,#133984);color:#fff;text-align:center;padding:96px 0}
.fin h2{color:#fff;max-width:820px;margin:0 auto .6em}
.fin p{max-width:620px;margin:0 auto 26px;color:#cdd8e6}
.ct{display:grid;grid-template-columns:1fr 1fr;gap:40px;align-items:start}
@media(max-width:800px){.ct{grid-template-columns:1fr}}
form{display:grid;gap:12px}
input,textarea{width:100%;padding:13px 14px;border-radius:8px;border:1px solid var(--line);background:var(--card);color:var(--text);font:inherit}
input:focus,textarea:focus{outline:2px solid var(--teal)}
footer{background:#0a1d4d;color:#b8c5d4;padding:56px 0 28px;font-size:.9rem}
footer .logo img{background:#fff;padding:4px 10px;border-radius:8px;height:38px}
.fg{display:grid;grid-template-columns:1.6fr 1fr 1fr 1.2fr;gap:30px}
@media(max-width:800px){.fg{grid-template-columns:1fr 1fr}}
footer h4{color:#fff;margin:0 0 12px}
footer a{display:block;margin-bottom:8px}footer a:hover{color:#fff}
.soc{display:flex;gap:10px;margin-top:14px}
.soc a{width:34px;height:34px;border-radius:50%;background:#1c3a80;display:grid;place-items:center;margin:0;font-weight:700;font-size:.8rem}
.cp{border-top:1px solid #1c3a80;margin-top:32px;padding-top:20px;text-align:center;font-size:.8rem}
.wa{position:fixed;right:18px;bottom:calc(18px + env(safe-area-inset-bottom,0px));z-index:30;background:#25D366;color:#fff;border-radius:30px;padding:12px 18px;font-weight:700;font-size:.85rem;box-shadow:0 8px 20px rgba(0,0,0,.25)}
.rv{opacity:0;transform:translateY(20px);transition:opacity .6s,transform .6s}.rv.in{opacity:1;transform:none}
@media(prefers-reduced-motion:reduce){.rv{opacity:1;transform:none;transition:none}.ph,.tab,.chip{animation:none}}
</style>
    <link href="/assets/css/mobile-responsive.css?v=1" rel="stylesheet">
</head>
<body>
<header>
    <div class="w nav">
        <a href="#home" class="logo">
            <img src="/assets/images/kartiora-logo.png" alt="Kartiora – Make your brand happen">
        </a>
        <nav class="menu" id="menu" aria-label="Main">
            <a href="#home">Home</a>
            <a href="#features">Features</a>
            <a href="#solutions">Solutions</a>
            <a href="#how">How It Works</a>
            <a href="#pricing">Pricing</a>
            <a href="#contact">Contact</a>
        </nav>
        <div class="acts">
            <a href="/login" class="lg">Login</a>
            <a href="/login?mode=signup" class="btn">Sign Up</a>
            <button class="burger" id="bg" aria-label="Open menu" aria-expanded="false">☰</button>
        </div>
    </div>
</header>

<main id="home">
<section class="hero" id="heroSection">
    <canvas id="isoCubesCanvas" aria-hidden="true"></canvas>
    <div class="w hg">
        <div class="hero-copy-panel">
            <h1>Your business deserves its own <span>online store.</span></h1>
            <h3>Build Your Own Online Store Without Coding or Technical Knowledge.</h3>
            <p>Take your business online with Kartiora. Create your own branded eCommerce website, showcase your products, manage orders and connect with customers — all from one powerful platform.</p>
            <div class="cta">
                <a href="/login?mode=signup" class="btn">Create Your Online Store</a>
                <a href="#features" class="btn o">Explore Features</a>
                <a href="#pricing" class="btn o">View Pricing</a>
            </div>
            <div class="chips">
                <span>No Coding Required</span>
                <span>Your Own Brand &amp; Domain</span>
                <span>Zero Sales Commission</span>
                <span>Unlimited Monthly Orders</span>
            </div>
        </div>
        <div class="mock" aria-label="Storefront preview on desktop, tablet and phone">
            <div class="desk">
                <div class="bar"><b></b><b></b><b></b><em>yourbrand.com</em></div>
                <div class="sf">
                    <div class="sfn"><span>YOUR BRAND</span><span>Shop · Categories · Cart (2)</span></div>
                    <div class="ban"><div>Your Collection<small>Your logo, colours and identity</small></div><span class="bn">Shop now</span></div>
                    <div class="pg">
                        <div><span class="pi"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/></svg></span><b>Product</b><br><em>₹ —</em></div>
                        <div><span class="pi"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M20.38 3.46 16 2a4 4 0 0 1-8 0L3.62 3.46a2 2 0 0 0-1.34 2.23l.58 3.47a1 1 0 0 0 .99.84H6v10c0 1.1.9 2 2 2h8a2 2 0 0 0 2-2V10h2.15a1 1 0 0 0 .99-.84l.58-3.47a2 2 0 0 0-1.34-2.23z"/></svg></span><b>Product</b><br><em>₹ —</em></div>
                        <div><span class="pi"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="6"/><polyline points="12 10 12 12 13 13"/><path d="m16.13 7.66-.81-4.05a2 2 0 0 0-2-1.61h-2.68a2 2 0 0 0-2 1.61l-.78 4.05"/><path d="m7.88 16.36.8 4a2 2 0 0 0 2 1.61h2.72a2 2 0 0 0 2-1.61l.81-4.05"/></svg></span><b>Product</b><br><em>₹ —</em></div>
                        <div><span class="pi"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/></svg></span><b>Product</b><br><em>₹ —</em></div>
                    </div>
                </div>
            </div>
            <div class="tab"><p><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/></svg>Your cart (2)</p><div class="ci"><span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/></svg></span><i></i><em>₹ —</em></div><div class="ci"><span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M20.38 3.46 16 2a4 4 0 0 1-8 0L3.62 3.46a2 2 0 0 0-1.34 2.23l.58 3.47a1 1 0 0 0 .99.84H6v10c0 1.1.9 2 2 2h8a2 2 0 0 0 2-2V10h2.15a1 1 0 0 0 .99-.84l.58-3.47a2 2 0 0 0-1.34-2.23z"/></svg></span><i></i><em>₹ —</em></div><u>Checkout</u></div>
            <div class="ph"><div class="phi"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/></svg></div><p>Your product</p><em>₹ —</em><u>Add to cart</u></div>
            <span class="chip c1"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M2 12h20"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>Your own domain</span>
            <span class="chip c2"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M19 5 5 19"/><circle cx="6.5" cy="6.5" r="2.5"/><circle cx="17.5" cy="17.5" r="2.5"/></svg>0% commission</span>
            <span class="chip c3"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><rect width="14" height="20" x="5" y="2" rx="2" ry="2"/><path d="M12 18h.01"/></svg>Mobile-friendly</span>
        </div>
    </div>
</section>

<section><div class="w">
    <div class="c"><div class="eyebrow">The platform</div><h2>Not just an online store. Your own digital business.</h2>
    <p class="lead">Kartiora gives every business the freedom to establish its own online identity without depending on shared marketplaces.</p></div>
    <div class="g3">
        <div class="card rv pl3"><div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><circle cx="13.5" cy="6.5" r=".5" fill="currentColor"/><circle cx="17.5" cy="10.5" r=".5" fill="currentColor"/><circle cx="8.5" cy="7.5" r=".5" fill="currentColor"/><circle cx="6.5" cy="12.5" r=".5" fill="currentColor"/><path d="M12 2C6.5 2 2 6.5 2 12s4.5 10 10 10c.926 0 1.648-.746 1.648-1.688 0-.437-.18-.835-.437-1.125-.29-.289-.438-.652-.438-1.125a1.64 1.64 0 0 1 1.668-1.668h1.996c3.051 0 5.555-2.503 5.555-5.554C21.965 6.012 17.461 2 12 2z"/></svg></div><h3>Your Own Brand</h3><p>Build an online store with your business logo, colours and identity.</p></div>
        <div class="card rv pl3"><div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M2 12h20"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg></div><h3>Your Own Domain</h3><p>Connect your own domain and establish a professional online presence.</p></div>
        <div class="card rv pl3"><div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg></div><h3>Your Own Customers</h3><p>Build direct customer relationships and encourage repeat purchases.</p></div>
    </div>
    <div class="g2 cmp" style="margin-top:28px">
        <div class="card bad"><h3>Shared marketplace listing</h3><ul><li>Your products sit beside competitors</li><li>Marketplace branding, not yours</li><li>Customers belong to the marketplace</li></ul></div>
        <div class="card good"><h3>Independent branded store (Kartiora)</h3><ul><li>Your brand, your domain</li><li>Your own storefront and catalogue</li><li>Direct relationship with your customers</li></ul></div>
    </div>
    <p class="note" style="font-size:.9rem;opacity:1"><b>Kartiora is a website-building platform, not a shopping marketplace.</b></p>
</div></section>

<section class="alt" id="features"><div class="w">
    <div class="c"><div class="eyebrow">Features</div><h2>Everything your online business needs.</h2></div>
    <div class="g3" id="fg" style="margin-top:36px"></div>
</div></section>

<section><div class="w">
    <div class="c"><div class="eyebrow">Dashboard</div><h2>Your entire online business. One dashboard.</h2><p class="lead">Track orders, products, customers, inventory and payments from a single admin view.</p></div>
    <div class="dash" aria-label="Sample dashboard illustration">
        <div class="side"><b>Kartiora</b><div class="on">Dashboard</div><div>Orders</div><div>Products</div><div>Customers</div><div>Inventory</div><div>Payments</div><div>Reports</div></div>
        <div class="main">
            <div class="kp">
                <div><span class="ki"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"/><path d="M16 8h-6a2 2 0 1 0 0 4h4a2 2 0 1 1 0 4H8"/><path d="M12 17.5v-11"/></svg></span>Total Orders<b>—</b></div>
                <div><span class="ki"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/></svg></span>Products<b>—</b></div>
                <div><span class="ki"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg></span>Customers<b>—</b></div>
                <div><span class="ki"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/></svg></span>Inventory<b>—</b></div>
            </div>
            <div class="dg">
                <div class="pan"><b>Sales Overview</b><div class="bars"><i style="height:35%"></i><i style="height:55%"></i><i style="height:45%"></i><i style="height:70%"></i><i style="height:60%"></i><i style="height:85%"></i><i style="height:75%"></i></div></div>
                <div class="pan"><b>Payment Status</b><div class="row"><span>Paid</span><span class="tag">Paid</span></div><div class="row"><span>Pending</span><span class="tag">Pending</span></div><div class="row"><span>COD</span><span class="tag">COD</span></div></div>
            </div>
            <div class="pan" style="margin-top:12px"><b>Recent Orders</b><div class="row"><span>Order #0001</span><span>Processing</span></div><div class="row"><span>Order #0002</span><span>Dispatched</span></div><div class="row"><span>Order #0003</span><span>Delivered</span></div></div>
        </div>
    </div>
    <p class="note">Illustrative interface. Sample layout only; no real business figures shown.</p>
</div></section>

<section class="alt"><div class="w">
    <div class="c"><div class="eyebrow">Why Kartiora</div><h2>Why build your store with Kartiora?</h2></div>
    <div class="why" id="whyGrid" style="margin-top:30px"></div>
</div></section>

<section class="pay" id="listing"><div class="w">
    <div class="c"><div class="eyebrow">Products</div><h2>Product listing process, step by step.</h2><p class="lead">Add products with images, categories, variations and pricing, connect payments and delivery, then go live on your own storefront.</p></div>
    <div class="dsteps s5">
        <div class="ds"><b>1</b><span class="di" data-icon="tag"></span><h3>Add product details</h3><p>Enter the name and description.</p></div>
        <div class="ds"><b>2</b><span class="di" data-icon="image"></span><h3>Upload images</h3><p>Show your product from every angle.</p></div>
        <div class="ds"><b>3</b><span class="di" data-icon="layers"></span><h3>Choose categories</h3><p>Organise with categories and subcategories.</p></div>
        <div class="ds"><b>4</b><span class="di" data-icon="palette"></span><h3>Set variations, price &amp; stock</h3><p>Size and colour options, SKU, pricing, discounts and stock availability.</p></div>
        <div class="ds"><b>5</b><span class="di" data-icon="creditCard"></span><h3>Payment gateway integration</h3><p>Connect your payment gateway or UPI so customers can pay online.</p></div>
        <div class="ds"><b>6</b><span class="di" data-icon="truck"></span><h3>Delivery partner integration</h3><p>Connect your delivery partner, then go live on your store.</p></div>
    </div>
    <div class="d2">
        <div class="dcard"><h4>Add a product</h4>
            <div class="fk">Product name</div><div class="ff">Your product name</div>
            <div class="fk">Description</div><div class="ff" style="min-height:46px">Describe your product…</div>
            <div class="fk">Images</div><div class="ims"><i data-icon="image"></i><i data-icon="image"></i><i data-icon="image"></i><i class="add">+</i></div>
            <div class="fr2"><div><div class="fk">Category</div><div class="ff">Category ▾</div></div><div><div class="fk">Subcategory</div><div class="ff">Subcategory ▾</div></div></div>
            <div class="fk">Variations</div><div><span class="cp2">Size</span><span class="cp2">Colour</span></div>
            <div class="fr2"><div><div class="fk">SKU</div><div class="ff">SKU</div></div><div><div class="fk">Price</div><div class="ff">₹ —</div></div></div>
            <div class="pb">Publish product</div>
        </div>
        <div class="dcard"><h4>How it looks on your storefront</h4>
            <div class="pv"><div class="pvi" data-icon="bag"></div><div class="pvb"><b>Your product name</b><div class="pr2">₹ —</div><div class="dots"><i style="background:#133984"></i><i style="background:#F97B27"></i><i style="background:#3a7d4f"></i></div><span class="stk">In stock</span><div class="pb" style="margin-top:12px">Add to cart</div></div></div>
        </div>
    </div>
    <div class="dcard" style="margin-top:20px"><h4>Product listing limit by plan</h4>
        <div class="lm"><b>Explorer</b><div class="bt"><i style="width:25%"></i></div><span>25 products</span></div>
        <div class="lm"><b>Essential</b><div class="bt"><i style="width:50%"></i></div><span>50 products</span></div>
        <div class="lm"><b>Ultimate</b><div class="bt"><i style="width:100%"></i></div><span>Unlimited</span></div>
    </div>
    <p class="note">Illustrative interface.</p>
</div></section>

<section class="dl" id="delivery"><div class="w">
    <div class="c"><div class="eyebrow">Shipping &amp; Delivery</div><h2>Delivery partner setup, made simple.</h2><p class="lead">Connect your delivery partner, define zones and charges, and keep customers updated from dispatch to doorstep.</p></div>
    <div class="dsteps">
        <div class="ds"><b>1</b><span class="di" data-icon="handshake"></span><h3>Add your delivery partner</h3><p>Choose and configure the partner that ships your orders.</p></div>
        <div class="ds"><b>2</b><span class="di" data-icon="map"></span><h3>Define delivery zones</h3><p>Create zones for the areas you deliver to.</p></div>
        <div class="ds"><b>3</b><span class="di" data-icon="rupee"></span><h3>Set delivery charges</h3><p>Set the delivery charge for each zone.</p></div>
        <div class="ds"><b>4</b><span class="di" data-icon="truck"></span><h3>Dispatch &amp; track</h3><p>Dispatch orders and update delivery status in one place.</p></div>
    </div>
    <div class="d2">
        <div class="dcard"><h4>Delivery zones &amp; charges</h4>
            <div class="zn"><svg viewBox="0 0 200 200" role="img" aria-label="Delivery zones around your store"><circle cx="100" cy="100" r="96" fill="rgba(249,123,39,.16)"/><circle cx="100" cy="100" r="64" fill="rgba(249,123,39,.3)"/><circle cx="100" cy="100" r="32" fill="rgba(249,123,39,.55)"/><circle cx="100" cy="100" r="9" fill="#133984" stroke="#fff" stroke-width="3"/><text x="100" y="150" font-size="11" text-anchor="middle" fill="#133984" font-weight="700">Zone 2</text><text x="100" y="185" font-size="11" text-anchor="middle" fill="#133984" font-weight="700">Zone 3</text><text x="100" y="122" font-size="10" text-anchor="middle" fill="#fff" font-weight="700">Zone 1</text></svg>
            <div class="zr"><div><b>Zone 1</b><span>₹ —</span></div><div><b>Zone 2</b><span>₹ —</span></div><div><b>Zone 3</b><span>₹ —</span></div><div><b>Delivery partner</b><span>Your partner</span></div></div></div>
        </div>
        <div class="dcard"><h4>Delivery status updates</h4>
            <ol class="trk"><li class="dn">Order placed</li><li class="dn">Packed</li><li class="dn">Dispatched</li><li class="cur">Out for delivery</li><li>Delivered</li></ol>
            <div class="wab"><span data-icon="truck"></span>Your order has been dispatched!</div>
        </div>
    </div>
    <p class="note" style="color:#b9c8e8">Illustrative interface. Available delivery options and automations may vary by delivery partner and plan.</p>
</div></section>

<section class="alt pay" id="payments"><div class="w">
    <div class="c"><div class="eyebrow">Payments</div><h2>Payment gateway setup, made simple.</h2><p class="lead">Connect a payment gateway or your own direct UPI ID, choose the payment methods you offer, and track every transaction from your dashboard.</p></div>
    <div class="dsteps">
        <div class="ds"><b>1</b><span class="di" data-icon="shield"></span><h3>Choose your gateway / UPI</h3><p>Pick the payment provider or UPI ID you want to use.</p></div>
        <div class="ds"><b>2</b><span class="di" data-icon="link"></span><h3>Connect it to your store</h3><p>Link your account to your Kartiora store.</p></div>
        <div class="ds"><b>3</b><span class="di" data-icon="creditCard"></span><h3>Enable payment methods</h3><p>Offer online payments, UPI, and Cash on Delivery where supported.</p></div>
        <div class="ds"><b>4</b><span class="di" data-icon="trending"></span><h3>Track every payment</h3><p>Follow payment status and manage transactions.</p></div>
    </div>
    <div class="fl"><div class="fn"><i data-icon="cart"></i>Customer pays</div><span class="fa">➜</span><div class="fn"><i data-icon="store"></i>Your branded store</div><span class="fa">➜</span><div class="fn"><i data-icon="shield"></i>UPI / Gateway</div><span class="fa">➜</span><div class="fn"><i data-icon="landmark"></i>Your account</div></div>
    <p class="c" style="margin:0 0 30px"><span class="zb">0% sales commission on your sales</span></p>
    <div class="d2">
        <div class="dcard"><h4>Payment methods at checkout</h4>
            <div class="mt on"><span>Direct UPI / GPay / PhonePe<small>Receive payments directly in your UPI account</small></span></div>
            <div class="mt"><span>Online payment gateway<small>Where supported</small></span></div>
            <div class="mt"><span>Cash on Delivery<small>Where supported</small></span></div>
        </div>
        <div class="dcard"><h4>Payment status &amp; transactions</h4>
            <div class="zr"><div><b>Order #0001</b><span class="pt g">Paid</span></div><div><b>Order #0002</b><span class="pt a">Pending</span></div><div><b>Order #0003</b><span class="pt b">COD</span></div></div>
        </div>
    </div>
    <p class="note">Illustrative interface. Available payment methods depend on your payment gateway; the gateway sets its own terms and fees.</p>
</div></section>

<section id="solutions"><div class="w">
    <div class="c"><div class="eyebrow">Solutions</div><h2>One platform. Multiple business opportunities.</h2></div>
    <div class="g4" id="bz" style="margin-top:36px"></div>
</div></section>

<section class="alt" id="how"><div class="w">
    <div class="c"><div class="eyebrow">How it works</div><h2>Your online store in four simple steps.</h2></div>
    <div class="steps" style="margin-top:40px">
        <div class="st"><b>01</b><span class="si" data-icon="creditCard"></span><h3>Choose Your Subscription</h3></div>
        <div class="st"><b>02</b><span class="si" data-icon="store"></span><h3>Create Your Online Store</h3></div>
        <div class="st"><b>03</b><span class="si" data-icon="box"></span><h3>Add Products and Configure Your Store</h3></div>
        <div class="st"><b>04</b><span class="si" data-icon="rocket"></span><h3>Launch Your Website and Start Receiving Orders</h3></div>
    </div>
</div></section>

<section id="pricing"><div class="w">
    <div class="c"><div class="eyebrow">Pricing</div><h2>Choose the right plan for your business.</h2></div>
    @php
        $__lpPlans = \App\Services\PlanCatalogService::getPlanCatalog();
        $__p1 = $__lpPlans['starter'];
        $__p2 = $__lpPlans['growth'];
        $__p3 = $__lpPlans['pro'];
    @endphp
    <div class="g3" style="margin-top:36px">
        <div class="card pr {{ !empty($__p1['is_popular']) ? 'f ' : '' }}p1"><span class="bdg {{ !empty($__p1['is_popular']) ? 'hot' : '' }}">{{ !empty($__p1['is_popular']) ? '★ Most Popular' : '2 Months Free Yearly' }}</span><h3>{{ strtoupper($__p1['label']) }}</h3><p class="tg">{{ $__p1['subtitle'] }}</p><div class="price">₹{{ number_format($__p1['monthly_price'], 0) }} <small>/ month + GST</small></div><p class="yr">Or ₹{{ number_format($__p1['yearly_total'], 0) }}/year · 2 Months Free</p><ul class="pl"><li>Own branded store</li><li>Custom domain connection</li><li>Product listing: 25</li><li>Monthly order limit: Unlimited</li><li>Sales commission: 0%</li><li>Product, Inventory &amp; Order management</li><li>Payment &amp; Shipping integration</li><li class="no">Loyalty Points: —</li><li class="no">Marketing tools &amp; CRM integration: —</li><li>Staff accounts: 1</li><li>Support: Standard</li></ul><a href="/login?mode=signup&plan=starter" class="btn o">Get Started →</a></div>
        <div class="card pr {{ !empty($__p2['is_popular']) ? 'f ' : '' }}p2"><span class="bdg {{ !empty($__p2['is_popular']) ? 'hot' : '' }}">{{ !empty($__p2['is_popular']) ? '★ Most Popular' : '2 Months Free Yearly' }}</span><h3>{{ strtoupper($__p2['label']) }}</h3><p class="tg">{{ $__p2['subtitle'] }}</p><div class="price">₹{{ number_format($__p2['monthly_price'], 0) }} <small>/ month + GST</small></div><p class="yr">Or ₹{{ number_format($__p2['yearly_total'], 0) }}/year · 2 Months Free</p><ul class="pl"><li>Own branded store</li><li>Custom domain connection</li><li>Product listing: 50</li><li>Monthly order limit: Unlimited</li><li>Sales commission: 0%</li><li>Product, Inventory &amp; Order management</li><li>Payment &amp; Shipping integration</li><li class="no">Loyalty Points: —</li><li class="no">Marketing tools &amp; CRM integration: —</li><li>Staff accounts: 3</li><li>Support: Advanced</li></ul><a href="/login?mode=signup&plan=growth" class="btn">Get Started →</a></div>
        <div class="card pr {{ !empty($__p3['is_popular']) ? 'f ' : '' }}p3"><span class="bdg {{ !empty($__p3['is_popular']) ? 'hot' : '' }}">{{ !empty($__p3['is_popular']) ? '★ Most Popular' : 'Full Suite' }}</span><h3>{{ strtoupper($__p3['label']) }}</h3><p class="tg">{{ $__p3['subtitle'] }}</p><div class="price">₹{{ number_format($__p3['monthly_price'], 0) }} <small>/ month + GST</small></div><p class="yr">Or ₹{{ number_format($__p3['yearly_total'], 0) }}/year · 2 Months Free</p><ul class="pl"><li>Own branded store</li><li>Custom domain connection</li><li>Product listing: Unlimited</li><li>Monthly order limit: Unlimited</li><li>Sales commission: 0%</li><li>Product, Inventory &amp; Order management</li><li>Payment &amp; Shipping integration</li><li>Loyalty Points: Included</li><li>Marketing tools &amp; CRM integration: Included</li><li>Staff accounts: 10</li><li>Support: Priority</li></ul><a href="/login?mode=signup&plan=pro" class="btn">Get Started →</a></div>
    </div>
    <div class="pn"><span>0% sales commission on every plan</span><span>Annual subscription: pay for 10 months, get 12 months of service</span></div>
</div></section>

<section class="alt"><div class="w">
    <div class="c"><div class="eyebrow">FAQ</div><h2>Frequently asked questions</h2></div>
    <div class="faq" id="fq" style="margin-top:30px"></div>
</div></section>

<section class="fin"><div class="w">
    <h2>Stop depending on marketplaces. Start building your own digital brand.</h2>
    <p>Your business deserves more than just an online listing. Build your own branded online store with Kartiora.</p>
    <a href="/login?mode=signup" class="btn">START YOUR ONLINE STORE TODAY</a>
    <p style="margin-top:18px;font-weight:600">www.kartiora.com</p>
</div></section>

<section id="contact"><div class="w ct">
    <div><div class="eyebrow">Contact</div><h2>Talk to us</h2><p>Questions about plans or setting up your store? Send a message, or reach us on WhatsApp.</p><a class="btn o" href="https://wa.me/919847055123?text=Hi%20Kartiora%2C%20I%20would%20like%20to%20build%20my%20own%20online%20store." target="_blank" rel="noopener">Chat on WhatsApp</a></div>
    <form id="cf"><input name="name" placeholder="Your name" required aria-label="Your name"><input name="email" type="email" placeholder="Email" required aria-label="Email"><input name="phone" placeholder="Phone / WhatsApp" aria-label="Phone"><textarea name="msg" rows="4" placeholder="How can we help?" aria-label="Message"></textarea><button class="btn" type="submit">SEND MESSAGE</button><p id="ok" role="status" style="margin:0;color:var(--teal);font-weight:600"></p></form>
</div></section>
</main>

<footer><div class="w">
    <div class="fg">
        <div>
            <a href="#home" class="logo"><img src="/assets/images/kartiora-logo.png" alt="Kartiora"></a>
            <p>Your Business. Your Brand. Your Online Store.</p>
            <div class="soc"><a href="#contact" aria-label="Facebook">f</a><a href="#contact" aria-label="Instagram">in</a><a href="#contact" aria-label="LinkedIn">li</a><a href="#contact" aria-label="YouTube">▶</a></div>
        </div>
        <div><h4>Quick Links</h4><a href="#home">Home</a><a href="#features">Features</a><a href="#solutions">Solutions</a><a href="#pricing">Pricing</a><a href="#how">About Us</a><a href="#contact">Contact Us</a></div>
        <div><h4>Support</h4><a href="#contact">Help Centre</a><a href="/faq">FAQs</a><a href="/terms">Terms &amp; Conditions</a><a href="/privacy">Privacy Policy</a></div>
        <div><h4>Company</h4><p>Kartiora is a brand operated by Medowa Global Ventures Pvt Ltd.</p><p>www.kartiora.com</p></div>
    </div>
    <div class="cp">© {{ date('Y') }} Kartiora — Medowa Global Ventures Pvt Ltd. All rights reserved.</div>
</div></footer>
<a class="wa" href="https://wa.me/919847055123?text=Hi%20Kartiora%2C%20I%20want%20to%20start%20my%20online%20store." target="_blank" rel="noopener" aria-label="Contact on WhatsApp">WhatsApp</a>

<script src="/assets/js/iso-cubes.js" defer></script>
<script>
var ICONS={
  monitor:'<rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/>',
  bag:'<path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/>',
  receipt:'<path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"/><path d="M16 8h-6a2 2 0 1 0 0 4h4a2 2 0 1 1 0 4H8"/><path d="M12 17.5v-11"/>',
  creditCard:'<rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/>',
  truck:'<path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2"/><path d="M15 18H9"/><path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.624l-3.48-4.35A1 1 0 0 0 17.52 8H14"/><circle cx="17" cy="18" r="2"/><circle cx="7" cy="18" r="2"/>',
  message:'<path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/>',
  megaphone:'<path d="m3 11 18-5v12L3 14v-3z"/><path d="M11.6 16.8a3 3 0 1 1-5.8-1.6"/>',
  users:'<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
  barChart:'<line x1="12" x2="12" y1="20" y2="10"/><line x1="18" x2="18" y1="20" y2="4"/><line x1="6" x2="6" y1="20" y2="16"/>',
  tag:'<path d="M12.586 2.586A2 2 0 0 0 11.172 2H4a2 2 0 0 0-2 2v7.172a2 2 0 0 0 .586 1.414l8.704 8.704a2.426 2.426 0 0 0 3.42 0l6.58-6.58a2.426 2.426 0 0 0 0-3.42z"/><circle cx="7.5" cy="7.5" r=".5" fill="currentColor"/>',
  globe:'<circle cx="12" cy="12" r="10"/><path d="M2 12h20"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/>',
  puzzle:'<path d="M19.439 7.85c-.049.322.059.648.289.878l1.568 1.568c.47.47.706 1.087.706 1.704s-.235 1.233-.706 1.704l-1.611 1.611a.98.98 0 0 1-.837.276c-.47-.07-.802-.48-.968-.925a2.501 2.501 0 1 0-3.214 3.214c.446.166.855.497.925.968a.979.979 0 0 1-.276.837l-1.61 1.61a2.404 2.404 0 0 1-1.705.707 2.402 2.402 0 0 1-1.704-.706l-1.568-1.568a1.026 1.026 0 0 0-.877-.29c-.493.074-.84.504-1.02.968a2.5 2.5 0 1 1-3.237-3.237c.464-.18.894-.527.967-1.02a1.026 1.026 0 0 0-.289-.877l-1.568-1.568A2.402 2.402 0 0 1 1.998 12c0-.617.236-1.234.706-1.704L4.23 8.77c.24-.24.581-.353.917-.303.515.077.877.528 1.073 1.01a2.5 2.5 0 1 0 3.259-3.259c-.482-.196-.933-.558-1.01-1.073-.05-.336.062-.676.303-.917l1.525-1.525A2.402 2.402 0 0 1 12 1.998c.617 0 1.234.236 1.704.706l1.568 1.568c.23.23.556.338.877.29.493-.074.84-.504 1.02-.968a2.5 2.5 0 1 1 3.237 3.237c-.464.18-.894.527-.967 1.02Z"/>',
  percent:'<path d="M19 5 5 19"/><circle cx="6.5" cy="6.5" r="2.5"/><circle cx="17.5" cy="17.5" r="2.5"/>',
  infinity:'<path d="M12 12c-2-2.67-4-4-6-4a4 4 0 1 0 0 8c2 0 4-1.33 6-4Zm0 0c2 2.67 4 4 6 4a4 4 0 0 0 0-8c-2 0-4 1.33-6 4Z"/>',
  smartphone:'<rect width="14" height="20" x="5" y="2" rx="2" ry="2"/><path d="M12 18h.01"/>',
  image:'<rect width="18" height="18" x="3" y="3" rx="2" ry="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"/>',
  layers:'<path d="m12.83 2.18a2 2 0 0 0-1.66 0L2.6 6.08a1 1 0 0 0 0 1.83l8.58 3.91a2 2 0 0 0 1.66 0l8.58-3.9a1 1 0 0 0 0-1.83Z"/><path d="m22 17.65-9.17 4.16a2 2 0 0 1-1.66 0L2 17.65"/><path d="m22 12.65-9.17 4.16a2 2 0 0 1-1.66 0L2 12.65"/>',
  palette:'<circle cx="13.5" cy="6.5" r=".5" fill="currentColor"/><circle cx="17.5" cy="10.5" r=".5" fill="currentColor"/><circle cx="8.5" cy="7.5" r=".5" fill="currentColor"/><circle cx="6.5" cy="12.5" r=".5" fill="currentColor"/><path d="M12 2C6.5 2 2 6.5 2 12s4.5 10 10 10c.926 0 1.648-.746 1.648-1.688 0-.437-.18-.835-.437-1.125-.29-.289-.438-.652-.438-1.125a1.64 1.64 0 0 1 1.668-1.668h1.996c3.051 0 5.555-2.503 5.555-5.554C21.965 6.012 17.461 2 12 2z"/>',
  handshake:'<path d="m11 17 2 2a1 1 0 1 0 3-3"/><path d="m14 14 2.5 2.5a1 1 0 1 0 3-3l-3.88-3.88a3 3 0 0 0-4.24 0l-.88.88a1 1 0 1 1-3-3l2.81-2.81a5.79 5.79 0 0 1 7.06-.87l.47.28a2 2 0 0 0 1.42.25L21 4"/><path d="m21 3 1 11h-2"/><path d="M3 3 2 14l6.5 6.5a1 1 0 1 0 3-3"/><path d="M3 4h8"/>',
  map:'<polygon points="3 6 9 3 15 6 21 3 21 18 15 21 9 18 3 21"/><line x1="9" x2="9" y1="3" y2="18"/><line x1="15" x2="15" y1="6" y2="21"/>',
  rupee:'<path d="M6 3h12"/><path d="M6 8h12"/><path d="m6 13 8.5 8"/><path d="M6 13h3"/><path d="M9 13c6.667 0 6.667-10 0-10"/>',
  shield:'<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/>',
  link:'<path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/>',
  trending:'<polyline points="22 7 13.5 15.5 8.5 10.5 2 17"/><polyline points="16 7 22 7 22 13"/>',
  cart:'<circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/>',
  store:'<path d="m2 7 4.41-4.41A2 2 0 0 1 7.83 2h8.34a2 2 0 0 1 1.42.59L22 7"/><path d="M4 12v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8"/><path d="M15 22v-4a2 2 0 0 0-2-2h-2a2 2 0 0 0-2 2v4"/><path d="M2 7h20"/><path d="M22 7v3a2 2 0 0 1-2 2v0a2.7 2.7 0 0 1-1.59-.63.7.7 0 0 0-.82 0A2.7 2.7 0 0 1 16 12a2.7 2.7 0 0 1-1.59-.63.7.7 0 0 0-.82 0A2.7 2.7 0 0 1 12 12a2.7 2.7 0 0 1-1.59-.63.7.7 0 0 0-.82 0A2.7 2.7 0 0 1 8 12a2.7 2.7 0 0 1-1.59-.63.7.7 0 0 0-.82 0A2.7 2.7 0 0 1 4 12v0a2 2 0 0 1-2-2V7"/>',
  landmark:'<line x1="3" x2="21" y1="22" y2="22"/><line x1="6" x2="6" y1="18" y2="11"/><line x1="10" x2="10" y1="18" y2="11"/><line x1="14" x2="14" y1="18" y2="11"/><line x1="18" x2="18" y1="18" y2="11"/><polygon points="12 2 20 7 4 7"/>',
  shirt:'<path d="M20.38 3.46 16 2a4 4 0 0 1-8 0L3.62 3.46a2 2 0 0 0-1.34 2.23l.58 3.47a1 1 0 0 0 .99.84H6v10c0 1.1.9 2 2 2h8a2 2 0 0 0 2-2V10h2.15a1 1 0 0 0 .99-.84l.58-3.47a2 2 0 0 0-1.34-2.23z"/>',
  footprints:'<path d="M4 16v-2.38C4 11.5 2.97 10.5 3 8c.03-2.72 1.49-6 4.5-6C9.37 2 10 3.8 10 5.5c0 3.11-2 5.66-2 8.68V16a2 2 0 1 1-4 0Z"/><path d="M20 20v-2.38c0-2.12 1.03-3.12 1-5.62-.03-2.72-1.49-6-4.5-6C14.63 6 14 7.8 14 9.5c0 3.11 2 5.66 2 8.68V20a2 2 0 1 0 4 0Z"/><path d="M16 17h4"/><path d="M4 13h4"/>',
  gem:'<path d="M6 3h12l4 6-10 13L2 9Z"/><path d="M11 3 8 9l4 13 4-13-3-6"/><path d="M2 9h20"/>',
  sofa:'<path d="M20 9V6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v3"/><path d="M2 11v5a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-5a2 2 0 0 0-4 0v2H6v-2a2 2 0 0 0-4 0Z"/><path d="M4 18v2"/><path d="M20 18v2"/><path d="M12 4v9"/>',
  factory:'<path d="M2 20a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V8l-7 5V8l-7 5V4a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2Z"/><path d="M17 18h1"/><path d="M12 18h1"/><path d="M7 18h1"/>',
  box:'<path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/>',
  sparkles:'<path d="M9.937 15.5A2 2 0 0 0 8.5 14.063l-6.135-1.582a.5.5 0 0 1 0-.962L8.5 9.936A2 2 0 0 0 9.937 8.5l1.582-6.135a.5.5 0 0 1 .963 0L14.063 8.5A2 2 0 0 0 15.5 9.937l6.135 1.581a.5.5 0 0 1 0 .964L15.5 14.063a2 2 0 0 0-1.437 1.437l-1.582 6.135a.5.5 0 0 1-.963 0z"/><path d="M20 3v4"/><path d="M22 5h-4"/>',
  home:'<path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>',
  rocket:'<path d="M4.5 16.5c-1.5 1.26-2 5-2 5s3.74-.5 5-2c.71-.84.7-2.13-.09-2.91a2.18 2.18 0 0 0-2.91-.09z"/><path d="m12 15-3-3a22 22 0 0 1 2-3.95A12.88 12.88 0 0 1 22 2c0 2.72-.78 7.5-6 11a22.35 22.35 0 0 1-4 2z"/><path d="M9 12H4s.55-3.03 2-4c1.62-1.08 5 0 5 0"/><path d="M12 15v5s3.03-.55 4-2c1.08-1.62 0-5 0-5"/>'
};
function svgIcon(n){return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'+(ICONS[n]||'')+'</svg>'}
document.querySelectorAll("[data-icon]").forEach(function(el){el.innerHTML=svgIcon(el.getAttribute("data-icon"))});
var F=[["monitor","Website Builder",["Easy store setup","Customised website design","Own business branding","Custom domain integration","Mobile-responsive website","Easy website management"]],
["bag","Product Management",["Catalogue management","Images and descriptions","Categories and subcategories","Size and colour variations","SKU and inventory management","Pricing and discounts"]],
["receipt","Order Management",["Centralised order dashboard","New order notifications","Order processing and status tracking","Order history","Invoice and order details"]],
["creditCard","Payment Management",["Payment gateway integration","Direct seller UPI account","Cash on Delivery where supported","Payment status tracking","Transaction management"]],
["truck","Shipping & Delivery",["Shipping configuration","Delivery zones","Delivery charge management","Order dispatch management","Delivery status updates"]],
["message","WhatsApp Integration & Automation",["WhatsApp integration","Customer communication","Automated order notifications and status updates","WhatsApp API where supported","Messaging automation"]],
["megaphone","Marketing & Sales",["Discount coupons","Promotional offers","Product promotions","Customer database","Social sharing and SEO-friendly features","Digital marketing support"]],
["users","Customer Management",["Customer registration","Customer profiles","Order history","Customer information","Repeat customer engagement"]],
["barChart","Business Analytics",["Sales and revenue reports","Order reports","Product performance","Customer insights","Business statistics"]]];
document.getElementById("fg").innerHTML=F.map(function(f){return '<div class="card rv"><div class="ic">'+svgIcon(f[0])+'</div><h3>'+f[1]+'</h3><ul>'+f[2].map(function(i){return "<li>"+i+"</li>"}).join("")+'</ul></div>'}).join("");
var W=[["tag","Your Own Branded Online Store"],["globe","Your Own Custom Domain"],["puzzle","No Coding or Technical Knowledge Required"],["percent","Zero Sales Commission"],["infinity","Unlimited Monthly Orders"],["smartphone","Mobile-Friendly Storefront"],["bag","Easy Product Management"],["receipt","Centralised Order Management"],["handshake","Customer Relationship Management"],["barChart","Business Analytics and Reports"]];
document.getElementById("whyGrid").innerHTML=W.map(function(w){return '<div><span class="wi">'+svgIcon(w[0])+'</span>'+w[1]+'</div>'}).join("");
var B=[["Retail Shops","store"],["Textile & Garment Stores","shirt"],["Supermarkets","cart"],["Electronics & Mobile Shops","smartphone"],["Footwear Businesses","footprints"],["Jewellery Businesses","gem"],["Furniture Businesses","sofa"],["Manufacturers","factory"],["Wholesalers","box"],["D2C Brands","sparkles"],["Home-Based Businesses","home"],["Entrepreneurs","rocket"]];
document.getElementById("bz").innerHTML=B.map(function(b){return '<div class="card biz rv"><div class="ic">'+svgIcon(b[1])+'</div>'+b[0]+'</div>'}).join("");
var Q=[["What is Kartiora?","Kartiora is a SaaS platform that lets businesses build and run their own branded eCommerce website without coding."],
["Is Kartiora an online shopping marketplace?","No. Kartiora is a website-building platform. Each business gets its own independent store, not a listing on a shared marketplace."],
["Do I need coding knowledge?","No. You can set up and manage your store without coding or technical knowledge."],
["Can I use my own domain?","Yes. You can connect your own domain to your store."],
["Can I use my own brand name and logo?","Yes. Your store carries your own logo, colours and brand identity."],
["Can I manage products and orders myself?","Yes. You manage your catalogue, inventory and orders from your own dashboard."],
["Does Kartiora support online payments?","Yes, through direct seller UPI accounts, payment gateway integration, and Cash on Delivery where supported."],
["Can I integrate WhatsApp?","Yes. WhatsApp integration and automated order notifications are available, with WhatsApp API integration where supported."],
["Is Kartiora suitable for small businesses?","Yes. It is designed for retailers, home-based businesses, entrepreneurs and D2C brands as well as larger businesses."],
["Can I manage my store through mobile devices?","Yes. Both your storefront and Store Studio dashboard are mobile-responsive."]];
document.getElementById("fq").innerHTML=Q.map(function(q){return "<details><summary>"+q[0]+"</summary><p>"+q[1]+"</p></details>"}).join("");
var m=document.getElementById("menu"),b=document.getElementById("bg");
b.onclick=function(){var o=m.classList.toggle("open");b.setAttribute("aria-expanded",o)};
m.onclick=function(e){if(e.target.tagName==="A"){m.classList.remove("open");b.setAttribute("aria-expanded","false")}};
document.getElementById("cf").onsubmit=function(e){e.preventDefault();document.getElementById("ok").textContent="Thanks! We’ll get back to you soon.";this.reset()};
var io=new IntersectionObserver(function(x){x.forEach(function(i){if(i.isIntersecting){i.target.classList.add("in");io.unobserve(i.target)}})},{threshold:.1});
document.querySelectorAll(".rv").forEach(function(n){io.observe(n)});
</script>
</body>
</html>
