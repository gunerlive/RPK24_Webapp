(() => {
  "use strict";
  const C=window.AWCore,$=id=>document.getElementById(id),KEY="autoweb.workspace.v2";
  const seed={schema:1,projects:[
    {id:"auto-web",name:"Auto_Web",repo:"gunerlive/RPK24_Webapp",url:"https://gpt.kruguner.com/Auto_Web/",status:"testing",description:"เว็บไซต์ทดสอบ AI-assisted development และ release-based deployment",tasks:[]},
    {id:"project-rpk24",name:"ProjectRPK24",repo:"gunerlive/ProjectRPK24",url:"",status:"planned",description:"โครงการแอปพลิเคชัน RPK24",tasks:[]}
  ]};
  let state={schema:1,projects:[]},storageOK=false,selected="",runEpoch=0,revision=0,busy=false,loaded=false,legacy=null;
  try {const initial=JSON.parse(document.getElementById("workspace-initial").content.textContent);if(initial){state=C.validate(initial.workspace);revision=initial.revision;loaded=true;storageOK=true;}}catch(_){}
  const csrf=document.querySelector('meta[name="aw-csrf"]').content;
  function message(text){$("notice").hidden=false;$("notice").textContent=text;}
  try{const raw=localStorage.getItem(KEY);if(raw!==null)legacy=C.validate(JSON.parse(raw));}catch(_){message("อ่านข้อมูลเดิมไม่ได้ ยังไม่ได้แก้ไขหรือลบข้อมูลเดิม");}
  function migration(){
    $("migration-panel").hidden=!legacy;
    if(!legacy)return;
    $("migration-detail").textContent=revision===0?"พบ "+legacy.projects.length+" โครงการเดิม":"Hosting มีข้อมูลแล้ว สำรองข้อมูลเดิมหรือนำเข้าผ่าน Backup หลังยืนยัน";
    $("migrate-old").disabled=!loaded||revision!==0||busy;
    $("merge-old").hidden=revision===0;
    $("merge-old").disabled=!loaded||busy;
    $("clear-old").hidden=!loaded||revision===0;
  }
  function sync(text){$("sync-state").textContent=text;}
  async function request(method,data){
    const options={method,credentials:"same-origin",cache:"no-store",headers:{Accept:"application/json"},...(typeof AbortSignal!=="undefined"&&typeof AbortSignal.timeout==="function"?{signal:AbortSignal.timeout(25000)}:{})};
    if(method==="POST"){options.headers["Content-Type"]="application/json";options.headers["X-AW-CSRF"]=csrf;options.body=JSON.stringify(data);}
    const r=await fetch("/Auto_Web/?api=workspace",options);const j=await r.json();
    if(!r.ok)throw Error(j.error||"HTTP "+r.status);
    if(!Number.isSafeInteger(j.revision)||j.revision<0)throw Error("Invalid revision");
    return {revision:j.revision,workspace:C.validate(j.workspace)};
  }
  async function load(){
    if(busy)return;
    busy=true;sync("กำลังอ่าน JSON...");render();
    try{const r=await request("GET");revision=r.revision;state=r.workspace;loaded=true;storageOK=true;sync("Encrypted JSON · Revision "+revision);}
    catch(e){loaded=false;storageOK=false;sync("ยังไม่เชื่อมต่อฐานข้อมูล");message(e.message+" · โหลดข้อมูลล่าสุดหรือเข้าสู่ระบบใหม่");}
    finally{busy=false;render();}
  }
  const uid=()=>window.crypto.randomUUID?crypto.randomUUID():"id-"+Date.now()+"-"+Math.random().toString(36).slice(2);
  const current=()=>state.projects.find(p=>p.id===selected);
  async function persist(next){
    if(!loaded||busy){message("รอโหลดหรือบันทึกข้อมูลให้เสร็จก่อน");render();return false;}
    busy=true;sync("กำลังบันทึก JSON...");render();
    try{const r=await request("POST",{revision,workspace:C.validate(next)});state=r.workspace;revision=r.revision;storageOK=true;sync("Encrypted JSON · Revision "+revision);return true;}
    catch(e){loaded=false;storageOK=false;sync("ต้องโหลดข้อมูลล่าสุด");message("บันทึกไม่สำเร็จ: "+e.message);return false;}
    finally{busy=false;render();}
  }
  function changeProject(id,fn){return persist({...state,projects:state.projects.map(p=>p.id===id?fn(p):p)});}
  function download(value,name){const a=document.createElement("a"),u=URL.createObjectURL(new Blob([JSON.stringify(value,null,2)],{type:"application/json"}));a.href=u;a.download=name;a.click();setTimeout(()=>URL.revokeObjectURL(u),1000);}
  $("sync-reload").addEventListener("click",load);
  $("migrate-old").addEventListener("click",async()=>{if(legacy&&loaded&&!busy&&revision===0&&confirm("นำเข้าข้อมูลเดิมสู่ Hosting? สำเนาเดิมจะยังอยู่")){if(await persist(legacy))message("นำเข้าข้อมูลเดิมสำเร็จ");}});
  $("merge-old").addEventListener("click",async()=>{if(!legacy||!loaded||busy)return;const ids=new Set(state.projects.map(p=>p.id));const extra=legacy.projects.filter(p=>!ids.has(p.id));if(!extra.length){message("ไม่มีโครงการใหม่ที่ต้องรวม รายการ ID ซ้ำจะไม่ถูกเขียนทับ กรุณาสำรองข้อมูลเดิมเพื่อเปรียบเทียบ");return;}if(state.projects.length+extra.length>100){message("จำนวนโครงการเกิน 100");return;}if(confirm("เพิ่ม "+extra.length+" โครงการที่ยังไม่มี โดยไม่แก้ไขรายการเดิม?")){if(await persist({...state,projects:[...state.projects,...extra]}))message("รวมโครงการสำเร็จ");}});
  $("export-old").addEventListener("click",()=>{if(legacy)download(legacy,"Auto_Web_legacy.json");});
  $("clear-old").addEventListener("click",()=>{if(legacy&&loaded&&revision>0&&confirm("ล้างสำเนาเดิมในเบราว์เซอร์นี้? ตรวจสอบและสำรองข้อมูลก่อน")){try{localStorage.removeItem(KEY);legacy=null;migration();}catch(_){message("ล้างสำเนาเดิมไม่สำเร็จ");}}});
  function el(tag,text,cls){const e=document.createElement(tag);if(text!==undefined)e.textContent=text;if(cls)e.className=cls;return e;}
  function button(text,fn,cls="btn small"){const b=el("button",text,cls);b.type="button";b.addEventListener("click",fn);return b;}
  function link(text,url){const a=el("a",text,"btn small");a.href=url;a.target="_blank";a.rel="noopener noreferrer";return a;}
  function empty(target,text){target.append(el("p",text,"muted empty"));}
  function select(id,scroll=false){selected=id;runEpoch++;$("runs-list").replaceChildren();$("runs-info").textContent="กดดึงสถานะเพื่ออ่าน Workflow ของโครงการที่เลือก";$("refresh-runs").disabled=false;render();if(scroll){if(location.hash!=="#tasks")location.hash="tasks";else $("tasks").scrollIntoView({block:"start"});}}
  function render(){
    if(!current())selected=state.projects[0]?.id||"";
    const m=C.metrics(state.projects);
    $("total").textContent=loaded?m.total:"—";$("ongoing").textContent=loaded?m.ongoing:"—";$("progress").textContent=loaded?m.percent+"%":"—";$("progress-detail").textContent=loaded?m.done+" / "+m.tasks+" งาน":"ยังไม่ได้อ่านข้อมูล";
    renderPortfolio();renderProjects();renderTasks();
    $("add-project").disabled=!loaded||busy;
    $("sync-reload").disabled=busy;$("import").disabled=!loaded||busy;$("export").disabled=!loaded;
    $("project-form").querySelector('button[type="submit"]').disabled=!loaded||busy;
    migration();
  }
  function renderPortfolio(){
    $("nav-project-count").textContent=loaded?state.projects.length:"—";
    const m=C.metrics(state.projects);$("overview-meter").value=m.percent;
    const out=$("portfolio-bars");out.replaceChildren();
    for(const [key,label] of Object.entries(C.STATES)){
      const n=state.projects.filter(p=>p.status===key).length;
      const row=el("div",undefined,"portfolio-row"),head=el("div",undefined,"portfolio-label");
      head.append(el("span",label),el("strong",String(n)));const bar=el("progress");bar.max=Math.max(1,state.projects.length);bar.value=n;bar.className="portfolio-"+key;bar.setAttribute("aria-label",label+" "+n+" โครงการ");row.append(head,bar);out.append(row);
    }
  }
  function renderProjects(){
    const out=$("project-list");out.replaceChildren();
    const projects=C.filtered(state.projects,$("search").value,$("filter").value);
    $("project-count").textContent=projects.length+" / "+state.projects.length+" โครงการ";
    if(!projects.length)empty(out,loaded?"ไม่พบโครงการ กด + สร้างโครงการ เพื่อเริ่มต้น":"ยังไม่ได้อ่านข้อมูล กรุณาโหลดข้อมูลล่าสุด");
    for(const p of projects){
      const card=el("article",undefined,"project"+(selected===p.id?" selected":""));
      const head=el("div",undefined,"project-head"),identity=el("div",undefined,"project-identity"),avatar=el("span",Array.from(p.name).slice(0,2).join("").toLocaleUpperCase(),"project-avatar");
      identity.append(avatar,el("strong",p.name));head.append(identity,el("span",C.STATES[p.status],"badge "+p.status));card.append(head);
      card.append(el("p",p.repo||"ยังไม่ได้ระบุ Repository","mono muted small"),el("p",p.description||"ไม่มีรายละเอียด","description"));
      const stats=C.metrics([p]);const meter=el("progress");meter.max=100;meter.value=stats.percent;meter.setAttribute("aria-label","ความคืบหน้า "+p.name);card.append(meter,el("p",stats.done+" / "+stats.tasks+" งาน · "+stats.percent+"%","muted small"));
      const links=el("div",undefined,"actions");if(p.repo)links.append(link("Repo ↗","https://github.com/"+p.repo),link("Actions ↗","https://github.com/"+p.repo+"/actions"));if(p.url)links.append(link("เว็บไซต์ ↗",p.url));card.append(links);
      const controls=el("div",undefined,"actions card-actions");controls.append(button("จัดการงาน",()=>select(p.id,true),"btn primary small"),button("แก้ไข",()=>edit(p)),button("ลบ",()=>{if(confirm("ลบโครงการและรายการงาน "+p.name+" จากฐานข้อมูล JSON? (ไม่ลบ Repo หรือเว็บไซต์)")){runEpoch++;$("runs-list").replaceChildren();$("runs-info").textContent="เลือกโครงการและดึงสถานะใหม่";persist({...state,projects:state.projects.filter(x=>x.id!==p.id)});}},"btn danger small"));card.append(controls);out.append(card);
    }
  }
  function renderTasks(){
    const p=current(),picker=$("task-project"),out=$("task-list");picker.replaceChildren();
    for(const x of state.projects){const opt=el("option",x.name);opt.value=x.id;picker.append(opt);}
    picker.value=selected;picker.disabled=!p;
    const activityPicker=$("activity-project");activityPicker.replaceChildren(...Array.from(picker.options).map(o=>o.cloneNode(true)));activityPicker.value=selected;activityPicker.disabled=!p;$("activity-repo").textContent=p?.repo||"ยังไม่ได้ระบุ Repository";
    for(const id of ["task-input","generate","copy-prompt","ai-request","refresh-runs"])$(id).disabled=!p||id==="refresh-runs"&&!p.repo;
    $("task-form").querySelector("button").disabled=!p||!loaded||busy;
    $("task-input").disabled=!p||!loaded||busy;
    $("task-title").textContent=p?p.name:"รายการงานของโครงการ";$("task-subtitle").textContent=p?(p.repo||"โครงการบน Hosting"):"ยังไม่มีโครงการ";out.replaceChildren();
    if(!p){$("task-meter").value=0;$("task-progress").setAttribute("aria-valuenow","0");$("task-count").textContent="0 งาน";empty(out,"เพิ่มโครงการเพื่อจัดการงาน");return;}
    const m=C.metrics([p]);$("task-meter").value=m.percent;$("task-progress").setAttribute("aria-valuenow",String(m.percent));$("task-count").textContent=m.done+" / "+m.tasks+" งานเสร็จแล้ว ("+m.percent+"%)";
    if(!p.tasks.length)empty(out,"ยังไม่มีรายการงาน เพิ่มงานที่ต้องการพัฒนาได้เลย");
    for(const t of p.tasks){const row=el("div",undefined,"task-row");const lab=el("label",undefined,"task-label");const cb=el("input");cb.type="checkbox";cb.checked=t.done;cb.disabled=!loaded||busy;cb.addEventListener("change",()=>changeProject(p.id,x=>({...x,tasks:x.tasks.map(a=>a.id===t.id?{...a,done:cb.checked}:a)})));lab.append(cb,el("span",t.text,t.done?"done":""));row.append(lab,button("แก้ไข",()=>{const val=prompt("แก้ไขรายการงาน",t.text);if(val!==null&&val.trim())changeProject(p.id,x=>({...x,tasks:x.tasks.map(a=>a.id===t.id?{...a,text:val}:a)}));}),button("ลบ",()=>changeProject(p.id,x=>({...x,tasks:x.tasks.filter(a=>a.id!==t.id)})),"btn danger small"));out.append(row);}
  }
  function edit(p){$("dialog-title").textContent=p?"แก้ไขโครงการ":"สร้างโครงการ";$("project-id").value=p?.id||"";$("project-name").value=p?.name||"";$("project-repo").value=p?.repo||"";$("project-url").value=p?.url||"";$("project-status").value=p?.status||"planned";$("project-description").value=p?.description||"";$("project-dialog").showModal();$("project-name").focus();}
  $("add-project").addEventListener("click",()=>edit());for(const id of ["close-dialog","cancel-dialog"])$(id).addEventListener("click",()=>$("project-dialog").close());
  $("project-form").addEventListener("submit",async e=>{e.preventDefault();if(!loaded||busy)return;try{const id=$("project-id").value||uid(),old=state.projects.find(p=>p.id===id);const p=C.normalize({id,name:$("project-name").value,repo:$("project-repo").value,url:$("project-url").value,status:$("project-status").value,description:$("project-description").value,tasks:old?.tasks||[]});if(!old&&state.projects.length>=100)throw Error("สูงสุด 100 โครงการ");selected=id;runEpoch++;$("runs-list").replaceChildren();$("runs-info").textContent="กดดึงสถานะเพื่ออ่าน Workflow ของโครงการที่เลือก";if(await persist({...state,projects:old?state.projects.map(x=>x.id===id?p:x):[...state.projects,p]})){$("project-dialog").close();message("บันทึกโครงการแล้ว");}}catch(err){alert(err.message);}});
  $("search").addEventListener("input",renderProjects);$("filter").addEventListener("change",renderProjects);$("task-project").addEventListener("change",e=>select(e.target.value));$("activity-project").addEventListener("change",e=>select(e.target.value));
  $("task-form").addEventListener("submit",async e=>{e.preventDefault();if(!loaded||busy)return;const p=current(),text=$("task-input").value.trim();if(!p||!text)return;if(p.tasks.length>=150){message("สูงสุด 150 งานต่อโครงการ");return;}if(await changeProject(p.id,x=>({...x,tasks:[...x.tasks,{id:uid(),text,done:false}]}))){$("task-input").value="";$("task-input").focus();}});
  $("generate").addEventListener("click",()=>{const p=current();if(p)$("ai-output").value=C.prompt(p,$("ai-request").value);});
  async function copy(text){if(!text){message("ยังไม่มีข้อความให้คัดลอก");return;}try{await navigator.clipboard.writeText(text);message("คัดลอกแล้ว");}catch(_){window.prompt("คัดลอกข้อความด้วยตนเอง",text);}}
  $("copy-prompt").addEventListener("click",()=>copy($("ai-output").value));document.querySelectorAll(".copy-sha").forEach(b=>b.addEventListener("click",()=>copy(b.dataset.sha)));
  $("export").addEventListener("click",()=>{const a=document.createElement("a");const u=URL.createObjectURL(new Blob([JSON.stringify(state,null,2)],{type:"application/json"}));a.href=u;a.download="Auto_Web_workspace_"+new Date().toISOString().slice(0,10)+".json";a.click();setTimeout(()=>URL.revokeObjectURL(u),1000);});
  $("import").addEventListener("click",()=>$("import-file").click());$("import-file").addEventListener("change",async e=>{const file=e.target.files[0];e.target.value="";if(!file)return;try{if(file.size>8*1024*1024)throw Error("ไฟล์เกิน 8 MB");const next=C.validate(JSON.parse(await file.text()));if(!confirm("แทนที่ Workspace ปัจจุบันด้วย "+next.projects.length+" โครงการ? ควรส่งออกข้อมูลเดิมก่อน"))return;selected=next.projects[0]?.id||"";runEpoch++;$("runs-list").replaceChildren();$("runs-info").textContent="เลือกโครงการและดึงสถานะใหม่";if(await persist(next))message("นำเข้า Workspace สำเร็จ");}catch(err){message("นำเข้าไม่สำเร็จ: "+err.message);}});
  async function health(){const s=$("health-status"),detail=$("health-detail");$("health-button").disabled=true;s.className="";s.textContent="Checking";try{const time=performance.now(),u=new URL(location.href);u.search="?health=1&nonce="+Date.now();const r=await fetch(u,{cache:"no-store",...(typeof AbortSignal!=="undefined"&&typeof AbortSignal.timeout==="function"?{signal:AbortSignal.timeout(7000)}:{})});const j=await r.json();if(!r.ok||j.status!=="ok"||!/^[a-f0-9]{40}$/.test(j.sha))throw Error();s.textContent="Online";s.className="healthy";detail.textContent=Math.round(performance.now()-time)+" ms · "+j.sha.slice(0,12);}catch(_){s.textContent="Offline?";s.className="failed";detail.textContent="ตรวจสอบไม่สำเร็จ";}finally{$("health-button").disabled=false;}}
  $("health-button").addEventListener("click",health);
  $("refresh-runs").addEventListener("click",async()=>{const p=current();if(!p?.repo)return;const epoch=++runEpoch;const info=$("runs-info"),out=$("runs-list");out.replaceChildren();info.textContent="กำลังอ่าน GitHub "+p.repo+"…";$("refresh-runs").disabled=true;
    try{const r=await fetch("https://api.github.com/repos/"+p.repo+"/actions/runs?per_page=8",{credentials:"omit",referrerPolicy:"no-referrer",headers:{Accept:"application/vnd.github+json"},...(typeof AbortSignal!=="undefined"&&typeof AbortSignal.timeout==="function"?{signal:AbortSignal.timeout(10000)}:{})});if(epoch!==runEpoch)return;if(!r.ok)throw Error(r.status===403||r.status===429?"GitHub API จำกัดการเรียกใช้งาน":r.status===404?"ไม่พบ Public Repository หรือ Workflow":"GitHub HTTP "+r.status);
      const j=await r.json();if(epoch!==runEpoch)return;const runs=Array.isArray(j.workflow_runs)?j.workflow_runs.slice(0,8):[];info.textContent=p.repo+" · อ่านเมื่อ "+new Date().toLocaleString("th-TH");
      if(!runs.length)empty(out,"ยังไม่มี Workflow Run");
      for(const r of runs){const line=el("div",undefined,"release-row"),left=el("div"),status=String(r.conclusion||r.status||"unknown");left.append(el("strong",String(r.name||"Workflow")),el("small",String(r.head_branch||"")+" · "+String(r.created_at||"").replace("T"," ").replace("Z"," UTC"),"muted"));const right=el("div",undefined,"actions");right.append(el("span",status,"badge "+(status==="success"?"live":status==="failure"?"error":"")));if(Number.isSafeInteger(r.id)&&r.id>0)right.append(link("Logs ↗","https://github.com/"+p.repo+"/actions/runs/"+r.id));line.append(left,right);out.append(line);}
    }catch(err){if(epoch===runEpoch)info.textContent="อ่านข้อมูลไม่ได้: "+err.message+" · เปิด Actions จากการ์ดโครงการได้โดยตรง";}finally{if(epoch===runEpoch)$("refresh-runs").disabled=!current()?.repo;}
  });
  render();load();health();
})();
