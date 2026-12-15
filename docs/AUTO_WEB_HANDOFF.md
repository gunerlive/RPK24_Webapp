# Auto_Web — Project Handoff & Development Context

> เอกสารส่งต่องานสำหรับเริ่มแชทใหม่กับ AI | RPK24_Webapp
> วันที่จัดทำ: 15 ธันวาคม 2569 (2026-12-15)
> เวอร์ชันเว็บไซต์ที่ยืนยันล่าสุด: **V2.3.1 — Mobile & Dashboard Fix**
> สถานะ: Source Code + CI + Staging Deployment สำเร็จจาก GitHub Actions Logs

## 0. วิธีใช้เอกสารนี้

ไฟล์นี้รวบรวมสาระสำคัญของการสนทนาและการพัฒนาระบบตั้งแต่เริ่มเชื่อม GitHub กับ Hosting จนถึง Auto_Web V2.3.1 เพื่อส่งต่อให้แชทใหม่ทำงานต่อได้ ไม่ใช่ transcript ทุกข้อความแบบคำต่อคำ และไม่รวมค่าความลับหรือข้อมูลส่วนบุคคลที่ไม่จำเป็น เอกสารนี้จัดทำให้สามารถเก็บใน Git repository สาธารณะได้

เมื่อเริ่มแชทใหม่ ให้อัปโหลด Markdown นี้หรือส่งลิงก์ไฟล์บน GitHub แล้วใช้ข้อความต่อไปนี้:

> อ่านไฟล์ Project Handoff ทั้งหมดก่อนเริ่มงาน ศึกษา repository gunerlive/RPK24_Webapp และโค้ดล่าสุดใน main ตรวจสอบ GitHub Actions และ Active Release จริงก่อนแก้ไข พัฒนาต่อเฉพาะ Auto_Web ตามคำสั่งของฉัน รักษาข้อมูล JSON, PIN, encryption key, ประวัติเวอร์ชัน และข้อมูลเดิมทั้งหมด ห้าม Deploy Production หรือกระทบเว็บไซต์อื่น ทดสอบและอัปเดต version.json พร้อม Changelog ทุกครั้ง จากนั้นรายงาน commit, CI, deployment และข้อจำกัดตามผลจริง ไม่ต้องขอค่ารหัสผ่านหรือ PIN ในแชท

**หลักอ้างอิง:** โค้ดจริงใน main และ Logs ล่าสุดมีความสำคัญกว่าเอกสารนี้หรือ README เก่าหากเกิดข้อขัดแย้ง อย่าถือว่าแชทใหม่มี GitHub Connector หรือสิทธิ์เดียวกับแชทเดิมโดยอัตโนมัติ ให้ตรวจสอบการเชื่อมต่อก่อน หากไม่มีสิทธิ์ให้แจ้งตรงไปตรงมา

## 1. เป้าหมายและความต้องการของผู้ใช้

สร้างระบบ **AI Web Development & Auto Deployment** สำหรับพัฒนาเว็บไซต์ด้วย ChatGPT + GitHub + DirectAdmin Hostinglotus โดยสามารถสั่ง AI พัฒนา source code ภาษาไทย จากนั้น Commit เข้า GitHub และใช้ GitHub Actions ตรวจสอบและเผยแพร่ผ่าน Explicit FTPS สู่เว็บไซต์ทดลอง

ความต้องการที่สะสมจากการสนทนา:
- แยกโครงการเป็นโฟลเดอร์ Auto_Web และแยกจากเว็บไซต์ Production
- Dashboard จัดการหลายโครงการ เว็บไซต์ GitHub Repository สถานะและรายการงาน
- AI Workspace สร้าง Prompt เพื่อสั่ง ChatGPT พัฒนาโค้ด
- ระบบจัดการเวอร์ชัน, Changelog, Release history, Rollback และตรวจสอบ Workflow
- Premium Developer Dashboard แบบ Liquid Glass Card, Lucide Icons, Dark/Light และ Responsive
- เข้าสู่ระบบผู้ดูแลด้วย PIN ตัวเลข 6 หลัก รองรับเลข 0 นำหน้า
- ใช้ JSON ฝั่ง Hosting เป็นฐานข้อมูลโครงการและงาน ไม่ต้องใช้ MySQL และเข้ารหัสข้อมูล
- รักษาข้อมูลเดิม ไม่รีเซ็ตข้อมูลหรือ PIN เมื่อมีการ Deploy ใหม่
- แก้จำนวนโครงการและสถิติที่หายไปหลังเปลี่ยนจาก LocalStorage เป็น JSON
- รองรับมือถือและ iPad; ใช้แป้น PIN บนเว็บไซต์โดยไม่เรียกคีย์บอร์ดมือถือ
- มีโลโก้, favicon, Apple Touch Icon, ภาพแชร์ลิงก์ LINE/Facebook และ Open Graph

## 2. โครงการและสถานะล่าสุดที่ตรวจสอบแล้ว

| รายการ | ค่า |
|---|---|
| GitHub repository | [gunerlive/RPK24_Webapp](https://github.com/gunerlive/RPK24_Webapp) |
| Branch หลัก | main |
| ขอบเขต | Staging เท่านั้น |
| Website | https://gpt.kruguner.com/Auto_Web/ |
| GitHub Environment | staging |
| Auto_Web version | 2.3.1 |
| Active release SHA ที่ยืนยัน | 40398310d9d42e6d0ca325f5bce1a4b5461bb911 |
| Previous active SHA | 244711465e3c39fcb8533fe2f38ee3c03239b03a |
| CI / Deploy run ล่าสุดที่ยืนยัน | [49499471871](https://github.com/gunerlive/RPK24_Webapp/actions/runs/49499471871) |
| Validate job | 152385959914 — success |
| Release job | 152386120065 — success |
| Active release time ตาม Logs | 2026-12-15 08:44:02 UTC (15:44:02 ICT) |
| Activation history | บันทึกสำเร็จ |
| Private configuration | Existing private configuration preserved |
| Repository visibility | Public ตามบริบทโครงการ; ตรวจสอบสถานะล่าสุดก่อนเก็บข้อมูล |

หลักฐานจาก release job: MODE: deploy, Release uploaded and verified, ACTIVE RELEASE, PREVIOUS RELEASE และ Activation history recorded: deploy / activated. V2.3.1 ผ่าน CI และ Deploy จริง ไม่ใช่เพียง Commit แล้ว อย่างไรก็ตาม ยังไม่ได้ทดสอบการใช้งานจริงหลัง Login ด้วย PIN ของผู้ใช้บนมือถือ/iPad หรือยืนยันว่าข้อมูลส่วนตัวทั้งหมดกลับมาครบ

ลิงก์สำคัญ:
- [Source code Auto_Web](https://github.com/gunerlive/RPK24_Webapp/tree/main/Auto_Web)
- [Commit V2.3.1](https://github.com/gunerlive/RPK24_Webapp/commit/40398310d9d42e6d0ca325f5bce1a4b5461bb911)
- [Auto_Web Workflow](https://github.com/gunerlive/RPK24_Webapp/actions/workflows/auto-web.yml)
- [Staging probe Workflow](https://github.com/gunerlive/RPK24_Webapp/actions/workflows/staging-ftps.yml)
- [Certificate diagnostic Workflow](https://github.com/gunerlive/RPK24_Webapp/actions/workflows/ftps-certificate-diagnostic.yml)
- [Environment staging](https://github.com/gunerlive/RPK24_Webapp/settings/environments/staging)
- [Repository Variables](https://github.com/gunerlive/RPK24_Webapp/settings/variables/actions)

## 3. ประวัติการเชื่อมต่อ GitHub / DirectAdmin

เริ่มจากสร้างพื้นที่ทดสอบเฉพาะบน DirectAdmin ใช้บัญชี FTP แยกที่จำกัดไว้ในโดเมน staging ไม่ใช้บัญชี Hosting หลัก สร้างไฟล์ rpk24-staging-target.txt ใน Document Root โดยมีข้อความ RPK24_WEBAPP_STAGING_ONLY ซึ่งเป็น marker ไม่ใช่รหัสลับ จากนั้นตรวจสอบไฟล์ทั้ง HTTPS และ FTPS ก่อนอนุญาตให้เขียนไฟล์

ลำดับปัญหาที่พบและวิธีแก้:
1. TLS certificate verification error 20/21 (unable to get local issuer certificate): FTP server ส่ง chain ไม่ครบ จึงสร้าง Workflow ตรวจ SSL chain โดยไม่ใช้ credentials ผู้ให้บริการแก้ fullchain แล้วผล diagnostic run [49481663251](https://github.com/gunerlive/RPK24_Webapp/actions/runs/49481663251) ยืนยัน Verify return code: 0 (ok) และ hostname ผ่าน ห้ามแก้ด้วยการปิด verification
2. FTP Error 550 ตอน RETR marker: Login ผ่านแต่ FTP root อยู่ที่โฟลเดอร์โดเมน ไม่ใช่ public_html จึงเพิ่ม STAGING_FTPS_DIRECTORY=public_html และเพิ่มการวินิจฉัย SIZE/CWD แบบอ่านอย่างเดียว
3. FTP Error 425: Control Channel และ Login ผ่าน แต่ Protected Data Channel ไม่สำเร็จ แก้ Python FTPS client ให้เลือก EPSV ก่อน, fallback PASV เฉพาะกรณีไม่รองรับ, ใช้ control peer address และ TLS session reuse บน data connection พร้อมคง PROT P และ certificate verification
4. [Commit แก้ 425](https://github.com/gunerlive/RPK24_Webapp/commit/659bff12c71747f9810c9e2de6874759fb25372e) แล้วทดสอบ check สำเร็จใน [run 49483423131](https://github.com/gunerlive/RPK24_Webapp/actions/runs/49483423131) และ deploy probe สำเร็จใน [run 49483686480](https://github.com/gunerlive/RPK24_Webapp/actions/runs/49483686480)
5. เมื่อ probe ผ่าน จึงเริ่มสร้าง Auto_Web แบบ release-based แยกจากระบบเดิม

ตัวเชื่อมต่อใช้ Explicit FTPS พอร์ต 2002 ตามการตั้งค่าที่ตกลงกันไว้, passive transfer, TLS control/data และ HTTPS verification. หากเจอ 425 อีก ให้ตรวจ EPSV/PASV, TLS reuse, Passive Port Range, Firewall และ PROT P ฝั่ง Hosting ไม่ให้ fallback เป็น FTP แบบไม่เข้ารหัส

## 4. การตั้งค่า GitHub Actions (ไม่เปิดเผยค่าความลับ)

Environment: staging

| ชื่อ | ประเภท | การใช้งาน |
|---|---|---|
| STAGING_FTPS_HOST | Environment secret | Hostname FTPS ที่ตรงกับ SSL certificate |
| STAGING_FTPS_USERNAME | Environment secret | บัญชี FTP เฉพาะโดเมนทดสอบ |
| STAGING_FTPS_PASSWORD | Environment secret | รหัสผ่าน FTPS |
| AUTO_WEB_ADMIN_PIN | Environment secret | PIN 6 หลัก สำหรับติดตั้ง config ครั้งแรก |
| STAGING_FTPS_PORT | Environment variable | 2002 |
| STAGING_URL | Environment variable | https://gpt.kruguner.com |
| STAGING_FTPS_DIRECTORY | Environment variable | public_html |
| AUTO_WEB_AUTO_DEPLOY | Repository variable | true เพื่อ Auto_Web deploy จาก push main |
| STAGING_AUTO_DEPLOY | Repository variable | ควบคุม probe เดิม แยกจาก Auto_Web |

ผู้ใช้แจ้งว่าเพิ่ม AUTO_WEB_ADMIN_PIN สำเร็จแล้ว และ run V2.3.0 ยืนยันการสร้าง private storage จริง ค่า Secret ไม่ต้องอ่านหรือแสดง และไม่ต้องขอผู้ใช้กรอกซ้ำในแชท การ Deploy ใหม่ใช้ config เดิม PIN ไม่ถูกรีเซ็ตด้วย Secret เดิม

จากผล push ที่ deploy สำเร็จ ยืนยันได้ว่า Auto_Web auto deploy ทำงานในรอบล่าสุด แต่ไม่ควรสันนิษฐานว่าการตั้งค่า Variables จะไม่เปลี่ยนในอนาคต

## 5. ประวัติเวอร์ชันและคำขอที่ดำเนินการ

| Version | หัวข้อ / สิ่งที่เพิ่ม | Commit SHA | Run |
|---|---|---|---|
| V1.0.0 | AI Development Studio, release-based deployment, health check, rollback | 4e43a4dced9e7f3ead9d6629dc0469a673cc2b76 | [49486258576](https://github.com/gunerlive/RPK24_Webapp/actions/runs/49486258576) |
| V2.0.0 | Project Management Dashboard, CRUD โครงการ, tasks, Prompt, GitHub Activity, JSON export/import ผ่าน LocalStorage | 313f7f2aa6dbca3a1f1a25a3008cae9bc372e1c6 | [49487292712](https://github.com/gunerlive/RPK24_Webapp/actions/runs/49487292712) |
| V2.1.0 | Version & Update History, version.json, changelog, activation timeline, compare, rollback preparation | 441747061bc2e66eb283aeced44593c6ad43e1a3 | [49488929325](https://github.com/gunerlive/RPK24_Webapp/actions/runs/49488929325) |
| V2.2.0 | Premium Developer Dashboard, Sidebar, Topbar, Hero, KPI, Dark/Light, Grid/List, hash routing | e28f31fbbd355e3c2b12f3e6be447ebd0f828896 | [49490064389](https://github.com/gunerlive/RPK24_Webapp/actions/runs/49490064389) |
| V2.3.0 | Secure Liquid Dashboard, PIN, encrypted JSON, migration, Lucide, Security Center | 244711465e3c39fcb8533fe2f38ee3c03239b03a | [49497153086](https://github.com/gunerlive/RPK24_Webapp/actions/runs/49497153086) |
| V2.3.1 | Mobile & Dashboard Fix, server-rendered metrics, seed restore, merge legacy, custom PIN keypad, branding | 40398310d9d42e6d0ca325f5bce1a4b5461bb911 | [49499471871](https://github.com/gunerlive/RPK24_Webapp/actions/runs/49499471871) |

V2.3.0 ใช้การเตรียม backend ใน Git tree และ commit ชั่วคราวก่อนรวมเป็น commit ที่สมบูรณ์ เนื่องจากข้อจำกัดจำนวน tool calls ใน GitHub Connector เคยทำให้ส่งงานไม่ครบในรอบเดียว ข้อมูลนี้เก็บไว้เพื่อหลีกเลี่ยงการเข้าใจผิดว่า commit ชั่วคราวเป็น release ที่ใช้งานจริง

## 6. สถาปัตยกรรมและโครงสร้างไฟล์

เทคโนโลยี: PHP, HTML/CSS/Vanilla JavaScript, Python 3, JSON, GitHub Actions, Explicit FTPS, HTTPS, Lucide SVG 0.468.0 แบบ local ไม่ต้องพึ่ง CDN หรือ remote font

Source code (main):
```text
RPK24_Webapp/
  .github/workflows/
    staging-ftps.yml
    ftps-certificate-diagnostic.yml
    auto-web.yml
  scripts/deploy_staging.py
  public/rpk24-deploy-probe.php
  README.md
  Auto_Web/
    README.md
    version.json
    bootstrap/index.php
    scripts/deploy.py
    tests/test_deploy.py
    tests/test_ui.cjs
    tests/test_workspace.cjs
    public/
      index.php
      security.php
      auth-view.php
      brand.php
      icons-main.php
      icons.php
      version-history.php
      assets/
        app.css
        app.js
        core.js
        ui.js
        history.js
        auth.js
        liquid.css
        mobile.css
        brand.svg
        favicon.png
        apple-touch-icon.png
        share-card.png
        lucide-LICENSE.txt
```

Hosting (เฉพาะ staging domain):
```text
domain-root/
  autoweb_private/             # นอก Document Root
    config.json
    workspace.json
    workspace.previous.json
    attempts.json
    auth.lock
    workspace.lock
    sessions/
  public_html/
    rpk24-staging-target.txt
    rpk24-deploy-probe.php
    Auto_Web/
      _auto_web_owner.txt
      index.php                # bootstrap คงที่
      current.txt              # SHA ของ active release
      history/*.json
      releases/<40-char-commit-sha>/
        index.php
        release.json
        manifest.json
        ...
        assets/
```

ไฟล์ private บางรายการเกิดเมื่อมีการใช้งานหรือบันทึกครั้งแรก ไม่ได้หมายความว่าทุกไฟล์ถูกสร้างแล้วในเวลาที่ Deploy สำเร็จ

หน้าที่ไฟล์หลัก:
- bootstrap/index.php อ่าน current.txt ตรวจ SHA แล้ว require release ที่ active
- scripts/deploy_staging.py เป็น FTPS client/marker/probe เดิม
- Auto_Web/scripts/deploy.py สร้าง manifest, provision private config, publish release, ตรวจ health, activate/rollback, record history
- public/index.php ตรวจ auth, อ่าน snapshot JSON หลัง Login และแสดง Dashboard
- security.php ตรวจ PIN, rate limit, session, CSRF, validation, encryption, file locking, revision และ API
- auth-view.php แสดง Login, PIN widget, login/logout/change PIN
- core.js ตรวจ schema และคำนวณ metrics, app.js จัดการข้อมูลและ UI, ui.js แยกเมนูและธีม, history.js จัดการ release search/rollback preparation, auth.js จัดการแป้น PIN
- brand.php สร้าง metadata ของ favicon, Apple Touch Icon, Open Graph และ Twitter Card
- version.json เป็นแหล่งกำหนด version/title/date/changes ของ release ใหม่

## 7. ฟังก์ชัน Dashboard ปัจจุบัน

7 เมนูหลักและ URL hash:
- Overview (#overview): ตัวเลขโครงการ, กำลังพัฒนา/ทดสอบ, ความคืบหน้างาน, health, กราฟสถานะ, กิจกรรม Deploy, Quick Actions
- Projects (#projects): เพิ่ม/แก้ไข/ลบ/ค้นหา/กรอง, Grid/List, ชื่อโครงการ, Repo, URL, สถานะ, รายละเอียด
- Tasks & AI (#tasks): จัดการงานย่อย, ทำเครื่องหมายเสร็จ, คำนวณ progress, สร้าง Prompt และคัดลอกไป ChatGPT
- CI/CD (#activity): เลือกโครงการและอ่าน Workflow ล่าสุดผ่าน GitHub Public API, เปิด Logs; ไม่ใช้ token ใน browser; private repo ต้องเปิด GitHub โดยตรง
- Releases (#releases): Active/Stored, version, SHA, changelog, compare, timeline, copy SHA และเตรียม rollback
- Backup (#backup): export/import JSON; import แบบแทนที่ต้องยืนยัน
- Security (#security): เปลี่ยน PIN, Logout, ข้อมูล session และ encrypted storage

URL หลัก: https://gpt.kruguner.com/Auto_Web/
การเปลี่ยน hash รองรับ Back/Forward และ link ตรง ไม่ใช่ separate server route
UI preferences: autoweb.ui.theme และ autoweb.ui.projects ใน LocalStorage

**ยังไม่ได้เป็น AI agent ที่รันคำสั่งหรือเขียนโค้ดบน Hosting ด้วยตัวเอง** การพัฒนาโค้ดทำผ่าน ChatGPT/GitHub Connector หรือเครื่องมือที่ได้รับอนุญาต ส่วน Dashboard สร้าง Prompt และเปิดลิงก์ GitHub การเพิ่มโครงการใน Dashboard ไม่สร้าง Repo หรือ deploy เว็บไซต์อื่นโดยอัตโนมัติ

## 8. JSON schema, migration และการแก้ตัวเลขหาย

Workspace schema 1 มี projects ซึ่งแต่ละโครงการมี id, name, repo, url, status, description, tasks. งานมี id, text, done (boolean). สถานะ planned, developing, testing, live, paused. จำกัด 100 โครงการและ 150 งานต่อโครงการ; validation ฝั่ง JS และ PHP. URL ใช้ HTTPS โดยไม่ฝัง credentials/query/fragment; repo ใช้ owner/name

API ที่ต้องผ่าน Login:
- GET /Auto_Web/?api=workspace อ่าน revision และ workspace
- POST /Auto_Web/?api=workspace ส่ง JSON {revision, workspace} และ X-AW-CSRF พร้อม cookie ที่ถูกต้อง
- revision ไม่ตรง: 409 และต้องโหลดข้อมูลล่าสุด ไม่เขียนทับเงียบ ๆ
- JSON ถูกเข้ารหัส AES-256-GCM ก่อนเก็บไฟล์ และมี workspace.previous.json เป็นสำเนาก่อนบันทึก
- export JSON เป็น plaintext ต้องเก็บในพื้นที่ส่วนตัว

V2.0–V2.2 เก็บข้อมูลใน LocalStorage key autoweb.workspace.v2. V2.3.0 เปลี่ยนเป็น server JSON; ผู้ใช้รายงานจำนวนโครงการหาย V2.3.1 แก้ดังนี้:
- ถ้ายังไม่เคยมี workspace.json (revision 0) ให้แสดง seed 2 โครงการ Auto_Web และ ProjectRPK24; seed ไม่ใช่การกู้ข้อมูลจริงอื่น ๆ และจะถูกบันทึกเมื่อมีการ save
- PHP อ่าน snapshot หลัง Login และคำนวณ metrics ตั้งแต่ render หน้า; JS ใช้ snapshot ก่อน fetch ซ้ำ
- แสดงสถานะยังไม่อ่านข้อมูลเมื่อโหลดล้มเหลว ไม่ตีความเป็นจำนวน 0
- ตรวจ LocalStorage เดิมบนเบราว์เซอร์เดิม; เมื่อ revision 0 มีปุ่มกู้คืน/นำเข้าโดยยืนยัน
- ถ้ามีข้อมูลเซิร์ฟเวอร์แล้ว ให้ merge เฉพาะ project ID ที่ยังไม่มี โดยไม่ overwrite ID ซ้ำ หรือ export/import แบบยืนยัน
- ไม่ลบ LocalStorage เดิมอัตโนมัติ; ล้างเฉพาะเมื่อผู้ใช้สั่งหลังตรวจสอบ/สำรอง
- รองรับ browser ที่ไม่มี AbortSignal.timeout โดยไม่เรียก method ที่ไม่มี

ต้องไม่เติม seed ซ้ำเมื่อมี workspace.json ที่บันทึกไว้แล้ว แม้ผู้ใช้ตั้งใจลบทุกโครงการจนเป็นศูนย์ ข้อมูลที่อยู่คนละ browser/อุปกรณ์ในระบบเก่าไม่สามารถกู้จาก Hosting โดยอัตโนมัติ

## 9. PIN และความปลอดภัย

- PIN ตัวเลข 6 หลัก ตรวจ server-side, ห้าม PIN เดาง่าย เช่น เลขซ้ำทั้งหมดหรือเลขเรียงที่กำหนด
- PBKDF2-SHA256 600000 รอบ พร้อม salt และ pepper; ไม่เก็บ PIN plaintext
- AES-256-GCM ใช้ data key สุ่มแยกจาก PIN; กุญแจและ config อยู่นอก public_html
- Private directory permission 0700 และ config/private files 0600, ตรวจ realpath และ Document Root; PHP ต้องอ่าน/เขียนได้
- ผิด 5 ครั้ง ล็อกทั่วระบบ 15 นาที; มีความเสี่ยง denial-of-service จากการลองผิดโดยบุคคลอื่น
- Session cookie AWADMIN: Secure, HttpOnly, SameSite Strict, path /Auto_Web/; idle 30 นาที, อายุรวม 8 ชั่วโมง
- เปลี่ยน PIN สร้าง salt/epoch ใหม่และยกเลิก session อื่น ไม่เปลี่ยน data key
- CSRF ตรวจใน form และ API, revision check, flock และ atomic rename ช่วยป้องกันการเขียนทับพร้อมกัน
- API ปฏิเสธผู้ไม่ Login; health endpoint แสดงเฉพาะ status/sha/app
- V2.3.1 ใช้ hidden input + ปุ่มตัวเลข ไม่ focus ช่องข้อความ จึงไม่เรียก native mobile keyboard จาก PIN widget; ใช้คีย์บอร์ดจริงบน desktop ได้
- release เก่าก่อนมี PIN ยังเป็นไฟล์สาธารณะ; workflow ใหม่บล็อก rollback ไปยัง release ที่ไม่มี auth=pin-v1 แต่ไม่ใช่การป้องกันทุก URL ในโดเมน
- การเข้าถึงบัญชี Hosting รวมถึง key และ config อาจทำให้ถอดรหัสได้; PIN 6 หลักไม่เทียบเท่ารหัสผ่านความยาวสูง/MFA
- ไม่ลบ config.json เพื่อ reset PIN เพราะจะทำให้สูญเสีย data key; ต้องสำรอง config และ encrypted workspace คู่กันอย่างปลอดภัย
- เคยมีการเปิดเผย credential/กุญแจส่วนตัวในช่วงตั้งค่าการเชื่อมต่อ จึงเคยแนะนำให้เปลี่ยน FTP password และออก certificate/key ใหม่พร้อม revoke ตัวเดิม ไม่ยืนยันว่าดำเนินการแล้ว ห้ามคัดลอกค่าดังกล่าวลง Git หรือเอกสารส่งต่อ

## 10. Mobile UI และ Branding ล่าสุด

V2.3.1 เพิ่ม mobile.css, ปรับ layout ตั้งแต่หน้าจอเล็กถึง iPad, sidebar พับได้, card wrap, ขนาดปุ่มสัมผัส, safe area, form input ขนาด 16px ลดการ zoom บน iOS. ใช้ CSS breakpoints 1024, 820, 480 และ 340px ร่วมกับ CSS เดิม ต้องทดสอบบนอุปกรณ์จริงเพิ่มเติม

PIN widget ใช้ในหน้า login และ change PIN ทุกช่อง; มีปุ่ม 0–9, clear, delete, show/hide. ไม่ใช้ autofocus บน text input. ต้องตรวจว่า keyboard navigation และปุ่ม submit ยังใช้งานได้

Brand assets:
- brand.svg โลโก้สัญลักษณ์ code สี teal
- favicon.png 32×32
- apple-touch-icon.png 180×180
- share-card.png 1200×630
- brand.php สร้าง meta og:title/description/url/image และ Twitter Card, URL ภาพ absolute HTTPS และ path ตาม release SHA
- metadata แสดงได้ก่อน Login โดยไม่เผยข้อมูลโครงการส่วนตัว
- LINE/Facebook อาจ cache preview เก่า; ยังไม่ได้ยืนยันผลแชร์จริงทุกแพลตฟอร์ม

## 11. CI/CD และการจัดการ Release

.github/workflows/auto-web.yml ชื่อ Auto_Web CI and Staging Release:
- Trigger: push main เฉพาะ Auto_Web/**, scripts/deploy_staging.py, workflow นี้; PR ที่เกี่ยวข้องตรวจ validate; workflow_dispatch สำหรับ check/deploy/rollback
- permissions contents: read; checkout pin SHA และ persist-credentials false
- validate: Python compile, PHP lint, Node syntax, Node tests และ Python unittest รวม local PHP HTTP smoke test
- release: ต้องผ่าน validate, main เท่านั้น, Environment staging, manual หรือ AUTO_WEB_AUTO_DEPLOY=true บน push
- concurrency group rpk24-staging-ftps ร่วมกับ probe เพื่อหลีกเลี่ยง deploy ซ้อน
- จำกัด 200 public files, 30 MiB total, 5 MiB/file; ปฏิเสธ symlink, unsafe path, private/runtime directories และ extensions ที่ไม่อนุญาต
- ตรวจ staging marker ผ่าน HTTPS/FTPS; ตรวจ ownership marker ของ Auto_Web ก่อนเขียน
- Publish release ตาม SHA; ตรวจ temporary upload, rename, อ่านกลับ/ตรวจ hash และ manifest; release เดิม immutable
- preflight health ก่อนสลับ current.txt; active health หลังสลับ; หากล้มเหลวพยายาม restore previous pointer หากทำได้
- record history JSON หลัง activation health สำเร็จ; already_active เป็นเหตุการณ์แยก; ถ้า history write fail ให้ตรวจ ACTIVE RELEASE VERIFIED ใน Logs ไม่อ้างว่า rollback สำเร็จหรือ activation ล้มเหลวเสมอไป
- ไม่ลบ release อัตโนมัติ; อาจมีไฟล์ temp หรือ partial release ค้างเมื่อ upload fail; ตรวจ quota ก่อนลบเฉพาะรายการที่ยืนยันแล้ว
- history UI ล่าสุด 200 events / 100 releases; ไม่ใช่ tamper-proof audit log
- Bootstrap คงที่ การเปลี่ยน bootstrap ต้องเป็น migration ที่ตรวจสอบแยก
- rollback เฉพาะ release ที่ผ่าน auth=pin-v1 และ verify manifest/health; ไม่ย้อนฐานข้อมูลหรือ PIN; ยังไม่ได้ยืนยัน rollback V2.3.x บน Hosting จริง

การใช้งาน manual: Actions > Auto_Web CI and Staging Release > Run workflow > main > mode=check (อ่านอย่างเดียว), deploy, หรือ rollback + rollback_sha เต็ม 40 ตัว ตรวจสถานะ jobs และ active SHA ใน Logs ก่อนรายงานผล

Probe workflow staging-ftps.yml แยกจาก Auto_Web; trigger ทุก push main แม้เป็น docs-only และอาจอัปโหลด probe ถ้า STAGING_AUTO_DEPLOY=true. จึงเก็บเอกสารส่งต่องานนี้ไว้บน branch เอกสารแยก ไม่เปลี่ยน main หรือกระตุ้น deploy จากการบันทึกเอกสาร

## 12. ขั้นตอนทำงานสำหรับแชทใหม่

1. อ่านเอกสารนี้และตรวจ repository main head, tree, version.json, README, ไฟล์จริงที่เกี่ยวข้อง และ Actions ล่าสุด
2. ระบุขอบเขตที่ผู้ใช้ขอ แก้เฉพาะ Auto_Web และ workflow/tests ที่จำเป็น ห้ามแตะ Production/เว็บไซต์อื่น
3. รักษา JSON schema, config, key, PIN, session strategy, LocalStorage migration, release history และ feature เดิม เว้นแต่ผู้ใช้ขอเปลี่ยนพร้อมแผน migration
4. แก้โค้ดตามจริง ไม่ใช้ภาพจำลองแทนการพัฒนา; ถ้า UI ใช้ Liquid Glass และ Lucide local ให้คง design language เดิม
5. เพิ่ม regression tests ให้ตรงกับปัญหาและทดสอบ syntax/logic; ตรวจ branch head ก่อน commit เพื่อไม่ overwrite งานใหม่
6. อัปเดต Auto_Web/version.json ให้ตรง version/title/date/changes; ใช้ patch สำหรับ bug, minor สำหรับ feature และ major สำหรับการเปลี่ยนใหญ่ตามความเหมาะสม
7. Commit แบบ atomic ที่ครบชุด; งานขนาดใหญ่แบ่ง tree commits ได้แต่ไม่เปิด main จนพร้อม. ใช้ PR สำหรับความเสี่ยงสูง
8. ตรวจ CI/Deploy จริงและระบุสถานะ validate, release, active SHA, history record พร้อมลิงก์ run. ถ้ายัง queued/pending ให้บอกตามจริง ไม่กล่าวว่าสำเร็จล่วงหน้า
9. ถ้ามีข้อผิดพลาด ให้แก้สาเหตุโดยอ่าน logs แบบไม่เปิดเผย secrets; ไม่ปิด SSL, ไม่ลบ config และไม่สั่ง rollback ข้ามระบบ PIN
10. สรุปให้ผู้ใช้เป็นภาษาไทยว่าปรับอะไร ไฟล์อะไร ข้อมูลเดิมยังอยู่หรือไม่ สิ่งที่ทดสอบแล้วและยังไม่ทดสอบ พร้อมลิงก์เว็บไซต์และ GitHub

คำสั่งทดสอบจาก root repo:
```sh
python3 -m py_compile Auto_Web/scripts/deploy.py scripts/deploy_staging.py
find Auto_Web/public Auto_Web/bootstrap -type f -name '*.php' -print0 | xargs -0 -r -n1 php -l
node --check Auto_Web/public/assets/app.js
node --check Auto_Web/public/assets/auth.js
node --test Auto_Web/tests/test_workspace.cjs Auto_Web/tests/test_ui.cjs
python3 -m unittest discover -s Auto_Web/tests -v
```

GitHub Connector ที่เคยใช้: fetch_file, fetch, create_tree, create_commit, update_ref แบบ force=false และ expected_sha, fetch_workflow_run_jobs, fetch_workflow_job_logs. ตรวจ schema จากเครื่องมือในแชทใหม่ก่อนใช้; ไม่มีการถือสิทธิ์หรือ token ข้ามแชทโดยอัตโนมัติ

## 13. งานตรวจสอบต่อจาก V2.3.1

| ประเด็น | สถานะ |
|---|---|
| CI validate และ deployment V2.3.1 | ยืนยัน success จาก GitHub Logs |
| Private config เดิม | Logs ยืนยัน preserved |
| Active release และ history | Logs ยืนยัน V2.3.1 และ activation record |
| จำนวนโครงการส่วนตัวจริงหลัง Login | ยังต้องให้ผู้ใช้ตรวจสอบ; ไม่มีสิทธิ์อ่านข้อมูลหลัง Login โดยตรง |
| กู้ LocalStorage เดิม | ทดสอบกับ browser ที่เคยใช้งานจริง; ห้ามลบสำเนาก่อนตรวจและ backup |
| iPhone/iPad/mobile | CSS และ keypad ถูกแก้แล้ว; ยังไม่ยืนยันกับอุปกรณ์จริง |
| Share preview LINE/Facebook | เพิ่ม metadata/assets แล้ว; ยังต้องทดสอบและคำนึงถึง cache |
| Rollback V2.3.x จริง | ยังไม่ได้ยืนยันบน Hosting; ต้องใช้ release ที่มี PIN และไม่ย้อนข้อมูล |
| Backup/restore config + encrypted JSON | ยังต้องจัดทำกระบวนการและทดสอบกู้คืนโดยไม่กระทบระบบจริง |
| ความปลอดภัย | CI smoke tests ไม่ใช่ penetration test; ควร review rate limit, session, public old releases และสิทธิ์ Hosting |
| README | บางส่วนเป็นคำอธิบายเวอร์ชันเก่า ให้ยึดโค้ดล่าสุดและส่วน V2.3.x |

ข้อเสนอการทดสอบหลัง Login: ตรวจจำนวนก่อน/หลัง refresh, สร้างโครงการทดสอบหนึ่งรายการ, เปิดจากอุปกรณ์อื่น, ตรวจ progress, ทดสอบ PIN keypad และ change PIN โดยเจ้าของระบบ, ตรวจ JSON backup และลบเฉพาะโครงการทดสอบหลังยืนยัน. อย่าทดสอบด้วยข้อมูลนักเรียนจริงหรือข้อมูลลับใน public repository

## 14. ข้อห้ามสำคัญสำหรับ AI ที่รับช่วง

- ห้ามเปิดเผยหรือ commit PIN, FTP password, private key, data encryption key, session cookies, config.json จริง, workspace JSON จริง หรือข้อมูลนักเรียน
- ห้ามใช้ FTP account หลักหรือเปลี่ยน target ไป Production โดยไม่ได้รับอนุญาต
- ห้ามปิด certificate verification, ใช้ unencrypted FTP หรือเพิ่ม secrets ใน browser
- ห้ามลบ/reinitialize private storage, overwrite runtime data, reset PIN หรือ sync ทั้ง repo เข้า public_html
- ห้าม claim ผลการทดสอบหรือ deployment ที่ยังไม่มีหลักฐาน
- ห้ามถือว่าสถิติ seed หรือภาพจำลอง UI เป็นข้อมูลจริงของผู้ใช้
- ไม่ควรนำ transcript ดิบที่มีข้อมูลอ่อนไหวไปเก็บใน public Git; ใช้เอกสารนี้เป็น handoff และตรวจสอบ source ล่าสุดแทน

---
บันทึกนี้เป็น snapshot ของการพัฒนาที่ตรวจสอบได้ถึง V2.3.1 วันที่ 2026-12-15 โปรดอัปเดต handoff เมื่อมี release ใหม่หรือเปลี่ยน architecture โดยเก็บเฉพาะข้อมูลที่ปลอดภัยสำหรับ repository สาธารณะ
