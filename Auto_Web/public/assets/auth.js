(() => {
"use strict";
const widgets=[...document.querySelectorAll("[data-pin-widget]")];
function mount(w){
 const value=w.querySelector("[data-pin-value]"),display=w.querySelector("[data-pin-display]"),dots=w.querySelector("[data-pin-dots]"),count=w.querySelector("[data-pin-count]"),controls=w.querySelector("[data-pin-controls]"),reveal=w.querySelector("[data-pin-reveal]"),error=w.querySelector("[data-pin-error]");
 let visible=false;
 function paint(){dots.textContent=Array.from({length:6},(_,i)=>i<value.value.length?(visible?value.value[i]:"●"):"○").join(" ");count.textContent=value.value.length+" / 6";display.setAttribute("aria-label","PIN "+value.value.length+" จาก 6 หลัก");if(value.value.length===6)error.hidden=true;}
 function open(){controls.hidden=false;display.setAttribute("aria-expanded","true");}
 function type(d){value.value=d==="clear"?"":d==="delete"?value.value.slice(0,-1):/^[0-9]$/.test(d)?(value.value+d).slice(0,6):value.value;paint();}
 display.addEventListener("click",()=>{if(controls.hidden)open();else if(widgets.length>1){controls.hidden=true;display.setAttribute("aria-expanded","false");}});
 w.querySelectorAll("[data-digit]").forEach(b=>b.addEventListener("click",()=>type(b.dataset.digit)));
 reveal.addEventListener("click",()=>{visible=!visible;reveal.setAttribute("aria-pressed",String(visible));reveal.querySelector("span").textContent=visible?"ซ่อน PIN":"แสดง PIN";paint();});
 w.addEventListener("keydown",e=>{if(/^[0-9]$/.test(e.key)||e.key==="Backspace"||e.key==="Delete"){e.preventDefault();open();type(e.key==="Backspace"||e.key==="Delete"?"delete":e.key);}});
 w.closest("form").addEventListener("submit",e=>{if(!/^[0-9]{6}$/.test(value.value)){e.preventDefault();error.hidden=false;open();display.focus();}});
 window.addEventListener("pagehide",()=>{value.value="";visible=false;paint();});
 paint();
}
widgets.forEach(mount);
if(widgets.length===1&&document.getElementById("pin-login"))document.addEventListener("keydown",e=>{if(widgets[0].contains(e.target)||e.ctrlKey||e.metaKey||e.altKey)return;if(/^[0-9]$/.test(e.key)||e.key==="Backspace"||e.key==="Delete"){e.preventDefault();widgets[0].querySelector('[data-digit="'+(e.key==="Backspace"||e.key==="Delete"?"delete":e.key)+'"]').click();}});
})();
