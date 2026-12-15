/* Premium UI shell. The project workspace model and deploy engine are unchanged. */
(function(root){
  "use strict";
  const ROUTES={
    overview:["ภาพรวม","OVERVIEW","Developer workspace","พื้นที่จัดการโครงการ พัฒนาเว็บไซต์ และติดตามการส่งมอบโค้ด"],
    projects:["โครงการเว็บไซต์","PROJECTS","Project portfolio","สร้าง จัดหมวดหมู่ และติดตามโครงการทั้งหมด"],
    tasks:["รายการงาน / AI","TASKS & AI","AI development workspace","วางแผนงาน ติดตามความคืบหน้า และสร้างคำสั่งสำหรับ AI"],
    activity:["GitHub Actions","CI / CD","Deployment activity","อ่านสถานะ Workflow จาก GitHub และเปิด Logs ของโครงการ"],
    releases:["เวอร์ชัน / Rollback","VERSION CONTROL","Release center","ตรวจสอบ Changelog ประวัติการเปิดใช้งาน และเตรียม Rollback"],
    backup:["สำรองข้อมูล","WORKSPACE BACKUP","Workspace backup","จัดเก็บและย้ายรายการโครงการในรูปแบบ JSON"],
    security:["ความปลอดภัย","SECURITY","Security center","จัดการ PIN และเซสชัน"]
  };
  function route(hash){const name=String(hash||"").replace(/^#/,"");return Object.prototype.hasOwnProperty.call(ROUTES,name)?name:"overview";}
  if(typeof module==="object"&&module.exports){module.exports={ROUTES,route};return;}
  const $=id=>document.getElementById(id),html=document.documentElement;
  function get(key,fallback){try{return localStorage.getItem(key)||fallback;}catch(_){return fallback;}}
  function set(key,value){try{localStorage.setItem(key,value);}catch(_){}}
  let theme=get("autoweb.ui.theme","dark")==="light"?"light":"dark";
  function paintTheme(){html.dataset.theme=theme;const next=theme==="dark"?"สลับเป็นธีมสว่าง":"สลับเป็นธีมมืด";$("theme-toggle").setAttribute("aria-label",next);$("theme-toggle").title=next;}
  $("theme-toggle").addEventListener("click",()=>{theme=theme==="dark"?"light":"dark";set("autoweb.ui.theme",theme);paintTheme();});paintTheme();
  function menu(open){$("sidebar").classList.toggle("menu-open",open);$("mobile-menu").setAttribute("aria-expanded",String(open));$("mobile-menu").setAttribute("aria-label",open?"ปิดเมนู":"เปิดเมนู");}
  $("mobile-menu").addEventListener("click",()=>menu($("mobile-menu").getAttribute("aria-expanded")!=="true"));
  let view=get("autoweb.ui.projects","grid")==="list"?"list":"grid";
  function paintView(){$("project-list").classList.toggle("list-view",view==="list");$("view-grid").setAttribute("aria-pressed",String(view==="grid"));$("view-list").setAttribute("aria-pressed",String(view==="list"));}
  for(const name of ["grid","list"])$("view-"+name).addEventListener("click",()=>{view=name;set("autoweb.ui.projects",view);paintView();});paintView();
  function paintRoute(scroll){
    const name=route(location.hash),details=ROUTES[name];
    document.querySelectorAll(".route-panel").forEach(panel=>{panel.hidden=panel.id!==name;});
    document.querySelectorAll("[data-route]").forEach(a=>{const active=a.dataset.route===name;a.classList.toggle("nav-active",active);if(active)a.setAttribute("aria-current","page");else a.removeAttribute("aria-current");});
    $("route-title").textContent=details[0];$("route-kicker").textContent="DEVELOPER WORKSPACE / "+details[1];$("page-title").replaceChildren(document.createTextNode(details[2]),Object.assign(document.createElement("span"),{className:"dot",textContent:"."}));$("page-description").textContent=details[3];document.title="Auto_Web | "+details[2];menu(false);
    if(scroll)window.scrollTo({top:0,behavior:"instant"});
  }
  document.querySelectorAll("[data-route]").forEach(a=>a.addEventListener("click",()=>{if(a.hash===location.hash)menu(false);}));
  window.addEventListener("hashchange",()=>paintRoute(true));paintRoute(false);
  html.classList.add("ui-ready");
})(typeof globalThis!=="undefined"?globalThis:this);
