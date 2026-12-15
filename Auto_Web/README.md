# Auto_Web — AI Web Development & Auto Deployment

ระบบพัฒนาเว็บไซต์ทดลองด้วย ChatGPT + GitHub + DirectAdmin ผ่าน Explicit FTPS ที่ผ่านการทดสอบแล้ว
URL เป้าหมาย: https://gpt.kruguner.com/Auto_Web/ เท่านั้น

## เริ่มใช้งาน

- ใช้ Environment `staging` และ Secrets/Variables ชุดเดิม ไม่ต้องใส่รหัสผ่านลงโค้ด
- บัญชี FTPS ต้องจำกัดอยู่เฉพาะโดเมนทดสอบ และ STAGING_FTPS_DIRECTORY=public_html ตามที่ตรวจสอบไว้
- เปิด Actions > Auto_Web CI and Staging Release > Run workflow > main > check. โหมด check อ่านอย่างเดียว
- หาก validate และ release ผ่าน ให้ run mode=deploy. จะสร้าง Auto_Web เฉพาะเมื่อไม่เคยมี หรือพบ ownership marker ที่ถูกต้องเท่านั้น
- เปิด https://gpt.kruguner.com/Auto_Web/ และตรวจ SHA ในหน้าเว็บเทียบกับ GitHub Actions
- เมื่อทดสอบ deploy และ rollback เรียบร้อย ให้เพิ่ม **Repository variable** `AUTO_WEB_AUTO_DEPLOY=true` ใน Settings > Secrets and variables > Actions > Variables. หากไม่ได้ตั้งค่า หรือเป็น false จะไม่ auto deploy โครงการนี้. แยกจาก STAGING_AUTO_DEPLOY ของ probe เดิม.

## โครงสร้างและการพัฒนา

```
Auto_Web/
  public/             # เว็บไซต์ที่อนุญาตให้เผยแพร่เท่านั้น
    index.php
    assets/app.css
    assets/app.js
    assets/core.js
  bootstrap/index.php # entrypoint คงที่
  scripts/deploy.py  # release orchestration
  tests/test_deploy.py
  tests/test_workspace.cjs
  README.md
.github/workflows/auto-web.yml
```

ChatGPT ทำหน้าที่พัฒนาโค้ดผ่าน GitHub connector; หน้าเว็บเป็น dashboard จัดการโครงการและงานแบบ localStorage และอ่านสถานะ GitHub/Release ไม่ใช่ AI agent ที่มี API key ใน browser หรือ shell บน Hosting. สามารถเพิ่มหน้าและ assets ใน public/ โดยรักษา health contract (`?health=1` ส่ง JSON status=ok และ sha จาก release.json), ใช้ path assets ที่อ้าง release SHA, ไม่ใส่ข้อมูลจริงหรือ secret ใน public/. ควร review diff และใช้ Pull Request สำหรับงานที่มีความเสี่ยง. Workflow ตรวจ PHP/Python/JS และทดสอบ local HTTP ก่อนส่งไฟล์; PR จะไม่รับ secrets หรือ deploy.

## การจัดเก็บเวอร์ชัน

บน Hosting เท่านั้น:
```
public_html/Auto_Web/
  _auto_web_owner.txt
  index.php
  current.txt
  releases/<commit-sha>/
    index.php
    assets/
    release.json
    manifest.json
```

- ไฟล์ release แยกตาม commit SHA, ตรวจ byte และ SHA256 ก่อน activate; release เดิมไม่ถูกเขียนทับ
- bootstrap อ่าน current.txt และโหลด release ที่เลือก; pointer เปลี่ยนด้วย FTP rename หลัง preflight HTTPS สำเร็จ
- ถ้า health check หลัง activation ไม่ผ่าน จะพยายาม restore pointer เดิมที่ตรวจสอบไว้; หาก connection ขาด/rename ทับไม่รองรับ ต้องตรวจด้วยตนเอง ไม่รับประกัน atomicity บนทุก FTP server
- โหมด rollback: เลือก main, mode=rollback, กรอก SHA เต็ม 40 ตัวของ release ที่เคย deploy จาก Logs. ตรวจ manifest และ HTTPS ก่อนสลับ pointer. ไม่มีการย้อนฐานข้อมูล
- ไม่มีการลบไฟล์อัตโนมัติ ไม่ sync ทั้ง repo ไม่แตะ index ของ public_html หรือเว็บไซต์อื่น. หาก upload ไม่สำเร็จอาจมี release ไม่สมบูรณ์หรือไฟล์ aw-tmp-* ค้าง; สร้าง commit ใหม่เพื่อ deploy ใหม่ หรือให้ผู้ดูแลลบเฉพาะไฟล์ที่ตรวจสอบแล้วด้วยตนเอง
- Release ที่เก็บไว้ใช้พื้นที่ Hosting เพิ่มขึ้น ให้ตรวจ quota และจัดการ release เก่าที่ไม่ active ด้วยตนเอง.
- ใช้ client FTPS เดิมที่รองรับ EPSV, TLS session reuse และตรวจ certificate. ตรวจ marker ทั้ง HTTPS และ FTPS ก่อนเขียน. ไม่รองรับ FTP ไม่เข้ารหัส
- Bootstrap เปลี่ยนไม่ได้อัตโนมัติ: หากต้องเปลี่ยนต้องทำ migration ที่ได้รับอนุมัติ.
- Repo ยังเป็น Public: ห้ามเก็บ secrets, private key, ข้อมูลนักเรียน, ฐานข้อมูลจริง. public/ เป็นไฟล์สาธารณะทั้งหมด; ไม่มีระบบจัดการข้อมูลจริงหรือ AI API ในเวอร์ชันนี้. การสำรอง/ย้อนฐานข้อมูลและ production ต้องออกแบบแยกต่างหาก.
- สำหรับ deployment ขนาดใหญ่ควรใช้ SSH หรือระบบ artifact/release ที่รองรับ atomic activation และ quota retention; รุ่นนี้จำกัด 200 ไฟล์/30 MiB เพื่อเริ่มทดสอบ.

## ทดสอบในเครื่อง

จาก root repo: `python3 -m unittest discover -s Auto_Web/tests -v` (ต้องมี PHP CLI) และ `php -l Auto_Web/public/index.php`.

## การรักษาความปลอดภัย

ตั้ง Environment branch restriction เป็น main, เก็บ secrets ใน staging เท่านั้น, ไม่เปิด auto deploy ก่อน check/deploy/rollback ผ่าน. ไม่ส่งรหัสผ่านผ่านแชต; หากเคยเปิดเผยให้เปลี่ยนใหม่ รวมถึงออกใบรับรองและ private key ใหม่และเพิกถอนใบรับรองที่ key เคยเปิดเผย.

## Dashboard V2.0

- เพิ่ม/แก้ไข/ลบโครงการ จัดสถานะ ค้นหา งานย่อย และความคืบหน้าในเบราว์เซอร์ (ไม่ลบ Repo หรือ Hosting).
- สร้าง Prompt จากโครงการและงานค้าง คัดลอกไป ChatGPT. ไม่มี AI API หรือ server-side command endpoint.
- ดึง workflow runs จาก GitHub Public API เมื่อกดเท่านั้น ไม่ใช้ token; private repo ต้องเปิดใน GitHub โดยตรง และมี rate limit.
- แสดง release metadata บน Hosting (ไม่ใช่ประวัติการ activate ที่ยืนยันแล้ว) พร้อม SHA เพื่อใช้ rollback ผ่าน Actions.
- Export/import JSON ในเครื่อง; import แทนที่รายการเดิมหลังยืนยัน. ไม่ sync ข้ามอุปกรณ์ ไม่ใช่ฐานข้อมูลหรือระบบ Login. localStorage อาจถูกอ่านโดย script อื่นบน origin เดียวกัน จึงห้ามใส่ข้อมูลลับหรือข้อมูลนักเรียน.
- ทดสอบ model: `node --test Auto_Web/tests/test_workspace.cjs`. Bootstrap และ FTPS deployment engine เดิมไม่เปลี่ยน.

## Version Center V2.1.0

- แก้ `Auto_Web/version.json` ทุกครั้งที่ออกเวอร์ชันใหม่: version (SemVer), title, date, changes (type/text). deploy สร้าง release.json schema 2 พร้อม SHA และ Changelog และตรวจด้วย manifest SHA256. Commit ใหม่อาจใช้ version label เดิมได้ แต่ SHA ต้องต่างกันและเป็นตัวระบุ release จริง.
- Dashboard แยก Active (current.txt), Stored (พบ metadata ไม่ได้ยืนยัน integrity จนกว่าจะ deploy/rollback), แสดงหมายเลขเวอร์ชัน Changelog ค้นหา/กรองและลิงก์ GitHub compare.
- บันทึกเหตุการณ์ที่ผ่าน active HTTPS health check ไว้ใน `public_html/Auto_Web/history/*.json` แยกตาม run/attempt และ UUID ไม่แก้ release เก่า. มี mode, outcome, previous/target SHA, UTC timestamp, run_id และ attempt เท่านั้น ไม่มี credentials. check ไม่เขียนประวัติ. การรันซ้ำ SHA เดิมบันทึก already_active ไม่อ้างว่าเกิดการเปลี่ยนเวอร์ชัน.
- หากบันทึก history ไม่สำเร็จหลัง activation ผ่าน ระบบรายงาน failure พร้อม ACTIVE RELEASE VERIFIED ใน Logs และไม่ย้อน release ที่ healthy เพียงเพราะ audit write ผิดพลาด. ตรวจ current.txt และ Logs; รัน deploy ซ้ำเพื่อบันทึก already_active ได้. History ไม่ใช่ tamper-proof audit log.
- ย้อนหลัง V1.0.0 และ V2.0.0 อ้างอิง Logs ที่ตรวจสอบแล้ว (runs 49486258576 และ 49487292712); แสดงว่าเป็นข้อมูลย้อนหลัง ไม่สร้าง event ใหม่ปลอมบน Hosting. ประวัติหน้าจอสูงสุด 200 เหตุการณ์และ 100 releases; เก็บไฟล์เก่าไว้ ไม่ลบอัตโนมัติ.
- เตรียม Rollback จากหน้าจอ: คัดลอก SHA ไป Run workflow > rollback > rollback_sha. การเปลี่ยนเวอร์ชันจริงยังต้องทำผ่าน GitHub ที่ได้รับอนุญาต. หากย้อนกลับไป V1/V2 หน้าจอจะกลับเป็นเวอร์ชันเก่า แต่ history อยู่บน Hosting และจะแสดงเมื่อกลับมาที่ V2.1+.
- ใช้ localStorage key เดิม autoweb.workspace.v2 ไม่เปลี่ยนข้อมูลโครงการ/รายการงาน. Bootstrap, FTPS client, ขอบเขต staging, secrets และตัวแปร auto-deploy เดิมไม่เปลี่ยน. ไม่มีการเพิ่มสิทธิ์หรือ Production deploy.

## Premium Developer Dashboard V2.2.0

- หน้าเมนูแยกตาม URL hash (overview, projects, tasks, activity, releases, backup) รองรับลิงก์ตรงและปุ่ม Back/Forward. เมื่อ JavaScript ไม่ทำงานยังแสดงทุกส่วนและลิงก์เดิมได้.
- UI Dark/Light บันทึกที่ `autoweb.ui.theme`, มุมมองโครงการ Grid/List ที่ `autoweb.ui.projects`. ไม่เปลี่ยน `autoweb.workspace.v2` หรือ schema ข้อมูลเดิม.
- Overview แสดงข้อมูลจริงจาก Workspace, Hosting release pointer และประวัติเหตุการณ์ที่ยืนยันได้; ไม่สร้างสถิติ CI/CD จำลอง. GitHub activity เลือกโครงการจากหน้านั้นได้.
- ไม่เปลี่ยน FTPS engine, bootstrap, deployment target, history record, credentials หรือสิทธิ์ deploy. ไม่มี remote font หรือ JavaScript จาก CDN.
- CI เพิ่ม Node tests สำหรับเส้นทางเมนูและ PHP smoke checks ของ UI; ยังต้องทดสอบหน้าจอจริงบน Hosting หลัง Deploy.

## Secure Liquid Dashboard V2.3.0

- ตั้ง Environment Secret AUTO_WEB_ADMIN_PIN เป็น PIN 6 หลักที่ไม่เดาง่ายก่อน Deploy ครั้งแรก. ไม่มี PIN ค่าเริ่มต้น. ครั้งต่อไปใช้ config เดิมและไม่ reset PIN จาก Secret.
- ระบบสร้าง autoweb_private/ นอก public_html ผ่านบัญชี FTPS ของโดเมนทดสอบ, directory 0700 และ config.json 0600. หาก PHP open_basedir, ownership, HTTPS หรือ OpenSSL ไม่รองรับ จะไม่ผ่าน health check และไม่ activate release ใหม่.
- PIN ใช้ PBKDF2-SHA256 600000 รอบ พร้อม salt/pepper. ล็อกทั่วระบบ 15 นาทีหลังผิด 5 ครั้ง (อาจเกิดการล็อกโดยบุคคลภายนอก). Session cookie Secure/HttpOnly/SameSite Strict, idle 30 นาที, อายุสูงสุด 8 ชั่วโมง. เปลี่ยน PIN จาก Security Center.
- Workspace JSON เข้ารหัส AES-256-GCM, กุญแจสุ่มใน config.json แยกจาก PIN. สำรอง config.json และ workspace.json อย่างปลอดภัยนอกเว็บ; การเข้าถึง Hosting ทั้งบัญชีอาจทำให้ถอดรหัสได้. ไม่ลบ config เพื่อ reset PIN เพราะจะสูญเสียกุญแจเดิม.
- นำเข้าข้อมูล LocalStorage เดิมจากเครื่องเดิมโดยยืนยันเมื่อ revision=0; หากมีข้อมูลแล้วให้สำรอง/นำเข้าผ่าน Backup ด้วยตนเอง. ไม่ลบข้อมูลเดิมโดยอัตโนมัติ. Export JSON เป็น plaintext.
- บันทึกด้วย revision check และ atomic rename พร้อม backup ก่อนเขียน. หาก conflict หรือ network fail ให้ reload ก่อนบันทึกใหม่.
- Rollback ไป release ก่อน PIN ถูกบล็อกโดย workflow ใหม่; release เก่าที่เผยแพร่แล้วและ metadata/history ยังเป็นสาธารณะ ไม่เก็บข้อมูลลับไว้ใน release. การป้องกันนี้ครอบคลุม Workspace API และ Dashboard รุ่นใหม่ ไม่ใช่ access control ทั้งโดเมน.
- Liquid UI และ Lucide 0.468.0 แบบ local, license ใน assets/lucide-LICENSE.txt.
