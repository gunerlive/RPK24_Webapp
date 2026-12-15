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
  bootstrap/index.php # entrypoint คงที่
  scripts/deploy.py  # release orchestration
  tests/test_deploy.py
  README.md
.github/workflows/auto-web.yml
```

ChatGPT ทำหน้าที่พัฒนาโค้ดผ่าน GitHub connector; หน้าเว็บเป็น dashboard แบบอ่านอย่างเดียว ไม่ใช่ AI agent ที่มี API key ใน browser หรือ shell บน Hosting. สามารถเพิ่มหน้าและ assets ใน public/ โดยรักษา health contract (`?health=1` ส่ง JSON status=ok และ sha จาก release.json), ใช้ path assets ที่อ้าง release SHA, ไม่ใส่ข้อมูลจริงหรือ secret ใน public/. ควร review diff และใช้ Pull Request สำหรับงานที่มีความเสี่ยง. Workflow ตรวจ PHP/Python/JS และทดสอบ local HTTP ก่อนส่งไฟล์; PR จะไม่รับ secrets หรือ deploy.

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
