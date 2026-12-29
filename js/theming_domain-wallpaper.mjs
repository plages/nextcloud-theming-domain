import{l as h}from"./index-bh4mk1zM.chunk.mjs";const{imageUrl:p,validFor:w,stateUrl:y}=h("theming_domain","wallpaper"),i=[0,1].map(e=>{const t=document.createElement("div");return t.className="theming-domain-wallpaper",t.style.opacity=e===0?"1":"0",document.body.prepend(t),t}),m=document.createElement("style");m.textContent=`.theming-domain-wallpaper {
	position: fixed;
	inset: 0;
	z-index: -1;
	pointer-events: none;
	background: var(--color-background-plain) center / cover no-repeat;
	transition: opacity 1s ease-in-out;
}`,document.head.append(m);const c=window.matchMedia("(prefers-reduced-motion: reduce)");c.addEventListener("change",()=>a());let o=0,l=p,n=r(w),u;i[0].style.backgroundImage=`url("${p}")`;function r(e){return e>0?Date.now()+e*1e3+500+Math.random()*1500:0}function f(e){if(e===l)return;const t=()=>{const s=i[1-o];s.style.backgroundImage=e===null?"var(--image-background)":`url("${e}")`,s.style.opacity="1",i[o].style.opacity="0",o=1-o,l=e};if(e===null){t();return}const d=new Image;d.onload=t,d.src=e}async function g(){try{const e=await fetch(y,{headers:{Accept:"application/json"}});if(!e.ok)throw new Error(e.statusText);const t=await e.json();f(t.imageUrl),n=r(t.validFor)}catch{n=r(60)}a()}function a(){window.clearTimeout(u),!(n===0||document.hidden||c.matches)&&(u=window.setTimeout(g,Math.max(1e3,n-Date.now())))}document.addEventListener("visibilitychange",()=>{!document.hidden&&!c.matches&&n!==0&&n<=Date.now()?g():a()}),document.body.style.setProperty("background-image","none","important"),a();
//# sourceMappingURL=theming_domain-wallpaper.mjs.map
