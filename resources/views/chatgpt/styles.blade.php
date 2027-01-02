*{box-sizing:border-box}body{--bg:#fff;--side:#f6f7fa;--line:#e4e6ed;--ink:#1b2033;--sub:#626980;--accent:#5651d9;--tint:#ecebff;margin:0;background:var(--bg);color:var(--ink);font:15px/1.5 "Segoe UI",sans-serif;display:flex;height:100dvh}
.dark{--bg:#171921;--side:#20232d;--line:#363947;--ink:#f5f5ff;--sub:#b2b6cb;--accent:#a7a3ff;--tint:#333054}
button,a,label,.brand,.account,header,.bar{display:flex;align-items:center;gap:10px}
button,a,summary{cursor:pointer;text-decoration:none;color:inherit;border:0;background:none;padding:9px;border-radius:10px;font:inherit}
button:hover,a:hover,summary:hover,.active{background:var(--tint);color:var(--accent)}
svg{width:19px;height:19px;flex:none;fill:none;stroke:currentColor;stroke-width:1.7;stroke-linecap:round;stroke-linejoin:round}
aside,main{display:flex;flex-direction:column}aside{width:266px;flex:none;background:var(--side);padding:16px;gap:14px;border-right:1px solid var(--line);font-size:14px}
.brand{font-size:19px;letter-spacing:-.6px;font-weight:700;margin-bottom:10px}
.logo,.account b{display:grid;place-items:center;width:33px;height:33px;border-radius:11px;background:#5853df;color:white}
.toggle,#theme,.account form,.bar button{margin-left:auto}
.new,.bar button{background:#5751d9;color:white;justify-content:center;font-weight:600}
.new:hover,.bar button:hover{background:#443db7;color:white}
label{padding:9px;color:var(--sub);border:1px solid var(--line);border-radius:10px;background:var(--bg)}
input,textarea{background:none;border:none;outline:none;color:inherit;font:inherit;width:100%;min-width:0}
label:focus-within,#composer:focus-within{border-color:var(--accent)}
nav,#feed{flex:1;overflow:auto}
h4,small,center,.copy,.account button{font-size:13px;color:var(--sub)}
h4{margin:20px 8px 6px}nav small{margin-left:8px}
.thread span,.account span,strong{overflow:hidden;white-space:nowrap;text-overflow:ellipsis}
.account{padding-top:15px;border-top:1px solid var(--line)}.account b{border-radius:50%;background:var(--tint);color:var(--accent);flex:none}
.account button{white-space:nowrap}
main{flex:1;min-width:0}header{padding:13px 24px;border-bottom:1px solid var(--line)}
details{position:relative}summary{list-style:none}section{position:absolute;right:0;background:var(--bg);border:1px solid var(--line);border-radius:14px;padding:6px;box-shadow:0 10px 40px #0002;width:158px;z-index:1}section button{width:100%}
.wrap{width:min(740px,92%);margin:auto}
#feed{display:flex;flex-direction:column}
.intro{text-align:center;padding:42px 0}
.mark{display:flex;justify-content:center;align-items:center;gap:5px;height:54px}
i{background:linear-gradient(#9396ff,#5841da);width:7px;height:20px;border-radius:8px}
i:nth-child(2){height:39px}i:nth-child(3){height:52px}i:nth-child(4){height:33px}
h1{font-size:clamp(27px,4vw,42px);letter-spacing:-.045em;line-height:1.15;margin:22px 0 36px}
.cards{display:grid;grid-template-columns:repeat(3,1fr);gap:14px}
.card{border:1px solid var(--line);border-radius:17px;flex-direction:column;align-items:start;text-align:left;padding:19px;gap:4px}
.card svg{color:var(--accent);margin-bottom:12px;width:23px;height:23px}
.card:nth-child(2) svg{color:#d08a24}.card:last-child svg{color:#089e87}
.card span{color:var(--sub);font-size:14px}
article{padding:18px 0;overflow-wrap:anywhere}article div{white-space:pre-wrap;margin:7px 0;line-height:1.7}
.user{background:var(--side);margin:22px 0 0 auto;padding:14px 19px;border-radius:18px;width:fit-content;max-width:88%}
article b{color:var(--accent)}.copy{padding:3px}.copy svg{width:14px}
footer.wrap{margin:0 auto;padding-top:6px}
[role=alert]{color:var(--sub);font-size:13px;text-align:center;margin-bottom:8px}
#composer{border:1px solid var(--line);box-shadow:0 4px 22px #2523540d;padding:16px;border-radius:22px}
textarea{display:block;resize:none;max-height:20dvh;font-size:16px}
.bar{margin-top:12px}.bar button{border-radius:14px}center{padding:11px;font-size:12px}
.open,.veil,.flip aside,[hidden]{display:none}.flip .open{display:flex;margin:0}
@media(max-width:760px){aside{display:none;position:fixed;inset:0 auto 0 0;z-index:4}.flip aside,.open{display:flex;margin:0}.flip .veil{display:block;position:fixed;inset:0;background:#0005;z-index:3}header{padding:8px}.cards{grid-template-columns:1fr;gap:7px}.card{display:grid;grid-template-columns:26px auto;padding:10px}.card svg{grid-row:span 2;margin:0}.intro{padding:16px 0}h1{margin:12px 0 18px}}
.bar{flex-wrap:wrap;gap:6px}.bar select,.bar input[name=model]{border:1px solid var(--line);border-radius:10px;font:inherit;font-size:13px;color:var(--ink);background:var(--side);padding:8px;max-width:100%}
.bar input[name=model]{flex:1;min-width:100px}.attach{position:relative;overflow:hidden;cursor:pointer;background:var(--side)}
.attach input{position:absolute;inset:0;opacity:0;cursor:pointer}.attach:focus-within{outline:2px solid var(--accent)}
.hint{text-align:center;font-size:12px;color:var(--sub);padding:4px;overflow-wrap:anywhere}.hint button{display:inline;color:var(--accent);padding:0}
#status{display:block;text-align:center}#composer{padding:12px}.bar small{overflow-wrap:anywhere}
nav div>small:not(:only-child),article.pending .copy{display:none}
article.pending div::after{content:"";display:inline-block;background:var(--accent);width:7px;height:1em;border-radius:2px;vertical-align:-.12em;margin-left:3px}
@media(prefers-reduced-motion:no-preference){article.pending div::after{animation:blink 1s ease-in-out infinite alternate}}
@keyframes blink{to{opacity:.25}}
article.interrupted b,#chat-error{color:#ba3540}.dark article.interrupted b,.dark #chat-error{color:#ff979e}
#composer button:disabled{opacity:.55;cursor:wait}
@media(max-width:550px){.bar input[name=model]{order:3;flex-basis:100%}.bar select{max-width:32%}.bar small{max-width:38%}textarea{max-height:12dvh}}
