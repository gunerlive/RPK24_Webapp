(() => {
  "use strict";
  const $=id=>document.getElementById(id);
  function filter(container,selector,search,kind,attr,empty,count){
    const q=$(search).value.trim().toLocaleLowerCase(),value=$(kind).value;
    const cards=Array.from($(container).querySelectorAll(selector));let visible=0;
    for(const card of cards){const matches=(value==="all"||card.dataset[attr]===value)&&(card.dataset.version||card.dataset.search||"").toLocaleLowerCase().includes(q);card.hidden=!matches;if(matches)visible++;}
    $(empty).hidden=visible!==0||cards.length===0;
    if(count)$(count).textContent=visible+" / "+cards.length+" เวอร์ชัน";
  }
  const versions=()=>filter("version-list",".version-card","version-search","version-filter","status","version-empty","version-count");
  const events=()=>filter("history-list",".timeline-row","history-search","history-filter","mode","history-empty");
  $("version-search").addEventListener("input",versions);$("version-filter").addEventListener("change",versions);
  $("history-search").addEventListener("input",events);$("history-filter").addEventListener("change",events);
  document.querySelectorAll(".rollback-prepare").forEach(b=>b.addEventListener("click",()=>{
    const sha=b.dataset.sha;if(!/^[a-f0-9]{40}$/.test(sha))return;
    $("rollback-sha").value=sha;$("rollback-text").textContent="เป้าหมาย V"+b.dataset.versionLabel+" · "+sha.slice(0,12)+" — ยังไม่มีการเปลี่ยนเวอร์ชันจนกว่าจะสั่งผ่าน GitHub Actions";
    $("rollback-box").hidden=false;$("rollback-box").scrollIntoView({block:"nearest"});
  }));
  $("rollback-close").addEventListener("click",()=>{$("rollback-box").hidden=true;$("rollback-sha").value="";});
  $("rollback-copy").addEventListener("click",async()=>{const field=$("rollback-sha");try{await navigator.clipboard.writeText(field.value);$("rollback-text").textContent="คัดลอก SHA แล้ว เปิด Workflow เพื่อดำเนินการต่อ";}catch(_){field.focus();field.select();}});
  versions();events();
})();
