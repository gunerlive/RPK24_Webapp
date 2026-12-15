/* Data-only workspace model. No network or credentials. */
(function(root){
  "use strict";
  const STATES={planned:"วางแผน",developing:"กำลังพัฒนา",testing:"ทดสอบ",live:"ใช้งานแล้ว",paused:"พักโครงการ"};
  const str=(v,max)=>typeof v==="string"?v.trim().slice(0,max):"";
  function repo(v){v=str(v,150); if(!v)return ""; if(!/^[A-Za-z0-9][A-Za-z0-9-]{0,38}\/[A-Za-z0-9_.-]{1,100}$/.test(v)||/\/\.{1,2}$/.test(v))throw Error("Repository ต้องเป็น owner/name");return v;}
  function url(v){v=str(v,300);if(!v)return "";let u;try{u=new URL(v);}catch(_){throw Error("URL ไม่ถูกต้อง");}if(u.protocol!=="https:"||u.username||u.password||u.search||u.hash)throw Error("ใช้ HTTPS โดยไม่มี credentials, query หรือ fragment");return u.href;}
  function id(v){if(typeof v!=="string"||!/^[A-Za-z0-9_-]{1,80}$/.test(v))throw Error("รหัสรายการไม่ถูกต้อง");return v;}
  function normalize(p){
    if(!p||typeof p!=="object")throw Error("ข้อมูลโครงการไม่ถูกต้อง");
    const name=str(p.name,100);if(!name)throw Error("กรุณาระบุชื่อโครงการ");
    if(!Object.prototype.hasOwnProperty.call(STATES,p.status))throw Error("สถานะไม่ถูกต้อง");
    if(!Array.isArray(p.tasks)||p.tasks.length>150)throw Error("รายการงานเกินกำหนดหรือไม่ถูกต้อง");
    const tasks=p.tasks.map(t=>{if(!t||typeof t!=="object"||!str(t.text,240))throw Error("รายการงานไม่ถูกต้อง");return {id:id(t.id),text:str(t.text,240),done:t.done===true};});
    if(new Set(tasks.map(t=>t.id)).size!==tasks.length)throw Error("รายการงานซ้ำ");
    return {id:id(p.id),name,repo:repo(p.repo),url:url(p.url),status:p.status,description:str(p.description,500),tasks};
  }
  function validate(data){
    if(!data||data.schema!==1||!Array.isArray(data.projects)||data.projects.length>100)throw Error("ไฟล์ Workspace ไม่ถูกต้องหรือเกิน 100 โครงการ");
    const projects=data.projects.map(normalize);
    if(new Set(projects.map(p=>p.id)).size!==projects.length)throw Error("รหัสโครงการซ้ำ");
    return {schema:1,projects};
  }
  function metrics(projects){
    const tasks=projects.flatMap(p=>p.tasks),done=tasks.filter(t=>t.done).length;
    return {total:projects.length,ongoing:projects.filter(p=>["developing","testing"].includes(p.status)).length,tasks:tasks.length,done,percent:tasks.length?Math.round(done/tasks.length*100):0};
  }
  function filtered(projects,query,status){const q=str(query,200).toLocaleLowerCase();return projects.filter(p=>(status==="all"||p.status===status)&&[p.name,p.repo,p.description].join(" ").toLocaleLowerCase().includes(q));}
  function prompt(p,request){
    return ["ช่วยพัฒนาโครงการ "+p.name,p.repo?"GitHub Repository: "+p.repo:"Repository: ยังไม่ได้กำหนด",p.url?"เว็บไซต์ทดสอบ: "+p.url:"เว็บไซต์ทดสอบ: ยังไม่ได้กำหนด",p.description?"รายละเอียด: "+p.description:"",str(request,1500)?"สิ่งที่ต้องการ: "+str(request,1500):"", "รายการงานที่ยังไม่เสร็จ:",...p.tasks.filter(t=>!t.done).map(t=>"- "+t.text),"ตรวจโค้ดปัจจุบันก่อนแก้ไข ทำงานเฉพาะโครงการนี้ ทดสอบและสรุปไฟล์ที่เปลี่ยน ห้ามใส่ secrets หรือกระทบข้อมูลเดิม และไม่ Deploy Production โดยพลการ"].filter(Boolean).join("\n");
  }
  const api={STATES,normalize,validate,metrics,filtered,prompt,repo,url};
  if(typeof module==="object"&&module.exports)module.exports=api;else root.AWCore=api;
})(typeof globalThis!=="undefined"?globalThis:this);
