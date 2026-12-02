<style>
/* Scoped customer and public home density; do not affect checkout or admin. */
.iw-launch-layout{display:grid;grid-template-columns:minmax(0,1fr) minmax(245px,310px);gap:20px;align-items:start}
.iw-launch-main{min-width:0}
.iw-launch-side{box-sizing:border-box;min-width:0;display:flex;flex-direction:column;gap:12px;padding:22px;border:1px solid #f0d7c6;border-radius:12px;background:linear-gradient(155deg,#fff3e9,#fffdf9);color:#29231f;text-align:left}
.iw-launch-side .iw-launch-badge{display:flex;align-items:center;gap:9px;color:#8f3c10;font-size:10px;font-weight:750;letter-spacing:.08em}
.iw-launch-symbol{display:grid;place-items:center;width:37px;height:37px;background:#ffe5d0;border-radius:9px;color:#ad4610;font-size:20px}
.iw-launch-side h2{font-size:clamp(20px,2vw,25px)!important;line-height:1.2!important;letter-spacing:-.025em;margin:0!important;color:#29231f}
.iw-launch-side p{font-size:13px!important;line-height:1.55!important;color:#66574e;margin:0!important}
.iw-launch-side ul{list-style:none;padding:0;margin:3px 0;display:grid;gap:9px}
.iw-launch-side li{display:flex;align-items:baseline;gap:8px;font-size:13px;line-height:1.4}
.iw-launch-side li i{color:#a74412;flex:none}
.iw-launch-price{display:grid;gap:2px;margin-top:3px}
.iw-launch-price small{font-size:11px;color:#66574e}
.iw-launch-price strong{font-size:24px;line-height:1.2;letter-spacing:-.025em}
.iw-launch-price strong span{font-size:16px;font-weight:600}
.iw-launch-cta{display:flex;align-items:center;justify-content:center;gap:8px;min-height:44px;background:#b94a0b;color:#fff!important;padding:10px 12px;border-radius:7px;font-size:13px;font-weight:700;text-decoration:none!important;text-align:center}
.iw-launch-cta:hover{background:#983b08}
.iw-launch-cta:focus-visible,.iw-launch-layout a:focus-visible,.iw-welcome button:focus-visible{outline:3px solid #a74412;outline-offset:3px}
.iw-clean-home .iw-clean-services{padding-block:30px!important}
.iw-clean-home .iw-launch-main .iw-clean-service-grid{display:grid!important;grid-template-columns:1fr!important;gap:9px!important}
.iw-clean-home .iw-launch-main .iw-clean-service{min-height:0!important;padding:12px!important;gap:3px 12px!important;display:grid!important;grid-template-columns:34px minmax(0,1fr);align-content:center!important;align-items:center!important;text-align:left!important}
.iw-clean-home .iw-launch-main .iw-clean-service-icon{grid-row:1/4;grid-column:1;align-self:start;width:34px!important;height:34px!important;min-height:34px!important;font-size:17px!important;margin:0!important}
.iw-clean-home .iw-launch-main .iw-clean-service h3{grid-column:2;font-size:16px!important;margin:0!important;line-height:1.3}
.iw-clean-home .iw-launch-main .iw-clean-service p{grid-column:2;font-size:12px!important;margin:0!important;line-height:1.45}
.iw-clean-home .iw-launch-main .iw-clean-service>span:last-child{grid-column:2;font-size:12px!important;margin-top:auto!important}
.iw-client-launch .iw-client-catalog-tools{margin:0 0 12px!important;display:flex;gap:8px;flex-wrap:wrap}
.iw-client-launch .iw-client-catalog-search{flex:1 1 160px;min-width:0}
.iw-client-launch .iw-client-catalog-filter{flex:0 1 170px;min-width:0}
.iw-client-launch .iw-client-catalog-filter select,.iw-client-launch .iw-client-catalog-search input{max-width:100%;min-width:0}
.iw-client-launch .iw-client-catalog{display:grid!important;grid-template-columns:repeat(2,minmax(0,1fr))!important;gap:9px!important}
.iw-client-launch .iw-client-catalog-item{display:grid!important;grid-template-columns:30px minmax(0,1fr);align-content:start;column-gap:8px!important;row-gap:5px!important;padding:11px!important;min-width:0;min-height:0!important;height:auto!important;box-sizing:border-box}
.iw-client-launch .iw-client-catalog-item[hidden],.iw-client-launch #clientServiceEmpty[hidden]{display:none!important}
.iw-client-launch .iw-client-service-icon{grid-row:1/3;grid-column:1;width:30px!important;height:30px!important;font-size:16px!important;margin:0!important;display:grid;place-items:center}
.iw-client-launch .iw-client-service-category{grid-column:2;font-size:10px!important;line-height:1.2;margin:0!important}
.iw-client-launch .iw-client-catalog-item h3{grid-column:2;font-size:14px!important;line-height:1.3;margin:0!important;overflow-wrap:anywhere}
.iw-client-launch .iw-client-catalog-item p{grid-column:1/-1;font-size:12px!important;line-height:1.4;margin:0!important;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.iw-client-launch .iw-client-service-bottom{grid-column:1/-1;display:flex!important;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:4px!important;margin:0!important;padding-top:5px!important}
.iw-client-launch .iw-client-catalog-price{font-size:12px!important;overflow-wrap:anywhere}
.iw-client-launch .iw-client-catalog-actions{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.iw-client-launch .iw-client-catalog-actions a{font-size:12px!important;min-height:44px;display:inline-flex;align-items:center;padding:4px 6px!important}
.iw-client-launch .iw-client-recent{margin-top:20px!important}
.iw-welcome{display:flex;align-items:center;gap:12px;padding:14px 16px;margin:0 0 16px;background:#fff8f1;border:1px solid #f0d7c6;border-radius:10px;color:#29231f}
.iw-welcome>i{font-size:24px;color:#a74412;flex:none}
.iw-welcome strong{display:block;font-size:16px}
.iw-welcome p{font-size:13px;margin:4px 0 0}
.iw-welcome button{margin-left:auto;background:transparent;border:0;color:#66574e;min-width:44px;min-height:44px}
.iw-confetti{position:fixed;inset:0;z-index:2000;pointer-events:none;overflow:hidden}
.iw-confetti i{position:absolute;top:-24px;left:var(--x);width:var(--w);height:var(--h);background:var(--c);border-radius:1px;animation:iw-launch-fall var(--t) var(--d) ease-in forwards}
@keyframes iw-launch-fall{0%{transform:translate3d(0,-25px,0) rotate(0deg);opacity:1}85%{opacity:1}100%{transform:translate3d(var(--dx),105vh,0) rotate(var(--r));opacity:0}}
@media(prefers-reduced-motion:reduce){.iw-confetti{display:none!important}.iw-confetti i{animation:none!important}}
@media(max-width:1100px){.iw-launch-layout{grid-template-columns:minmax(0,1fr) minmax(225px,270px);gap:14px}.iw-launch-side{padding:16px}}
@media(max-width:900px){.iw-launch-layout{grid-template-columns:minmax(0,1fr)}.iw-launch-side{gap:8px;padding:14px}.iw-launch-side ul{grid-template-columns:repeat(2,minmax(0,1fr));gap:7px}.iw-launch-side li{font-size:12px}.iw-launch-price strong{font-size:20px}.iw-client-launch .iw-launch-side{grid-row:1}.iw-client-launch .iw-launch-side ul{display:none}.iw-client-launch .iw-launch-side p{max-width:65ch}.iw-client-launch .iw-launch-side .iw-launch-badge{display:none}}
@media(max-width:480px){.iw-clean-home .iw-launch-main .iw-clean-service-grid{grid-template-columns:1fr!important}.iw-client-launch .iw-client-catalog{grid-template-columns:1fr!important}.iw-client-launch .iw-client-catalog-item{padding:10px!important}.iw-client-launch .iw-client-catalog-item p{-webkit-line-clamp:1}.iw-client-launch .iw-client-service-bottom{justify-content:space-between}.iw-client-launch .iw-client-catalog-tools{gap:6px}.iw-client-launch .iw-client-catalog-filter{flex:1 1 130px}.iw-client-launch .iw-client-catalog-actions a{min-height:44px}}
</style>
