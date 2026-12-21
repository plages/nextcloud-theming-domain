import{l as p}from"./index-bh4mk1zM.chunk.mjs";const{imageUrl:s,validUntil:g,stateUrl:y}=p("theming_domain","wallpaper"),o=[0,1].map(e=>{const n=document.createElement("div");return n.className="theming-domain-wallpaper",n.style.opacity=e===0?"1":"0",document.body.prepend(n),n}),d=document.createElement("style");d.textContent=`.theming-domain-wallpaper {
	position: fixed;
	inset: 0;
	z-index: -1;
	pointer-events: none;
	background: var(--color-background-plain) center / cover no-repeat;
	transition: opacity 1s ease-in-out;
}
@media (prefers-reduced-motion: reduce) {
	.theming-domain-wallpaper { transition: none; }
}`,document.head.append(d);let a=0,l=s,t=g,m;o[0].style.backgroundImage=`url("${s}")`;function w(e){if(e===l)return;const n=()=>{const c=o[1-a];c.style.backgroundImage=e===null?"var(--image-background)":`url("${e}")`,c.style.opacity="1",o[a].style.opacity="0",a=1-a,l=e};if(e===null){n();return}const r=new Image;r.onload=n,r.src=e}async function u(){try{const e=await(await fetch(y,{headers:{Accept:"application/json"}})).json();w(e.imageUrl),t=e.validUntil}catch{t=Date.now()/1e3+60}i()}function i(){window.clearTimeout(m),!(t===0||document.hidden)&&(m=window.setTimeout(u,Math.max(1e3,t*1e3-Date.now()+500)))}document.addEventListener("visibilitychange",()=>{!document.hidden&&t!==0&&t*1e3<=Date.now()?u():i()}),document.body.style.setProperty("background-image","none","important"),i();
//# sourceMappingURL=theming_domain-wallpaper.mjs.map
