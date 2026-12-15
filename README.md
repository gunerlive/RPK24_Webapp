# RPK24 Webapp — Staging deployment

โครงการทดลองสำหรับ GitHub Actions + DirectAdmin + Explicit FTPS เท่านั้น (ไม่มี Production)

## เริ่มต้น

1. สร้างโดเมนใหม่สำหรับทดสอบใน DirectAdmin ตั้ง DNS ตามข้อมูลผู้ให้บริการ และเปิด HTTPS ด้วย SSL ที่เชื่อถือได้
2. ตรวจสอบ Document Root ของ HTTPS ให้ตรงกับโฟลเดอร์ FTP โดยเฉพาะกรณี private_html แยกจาก public_html
3. สร้าง FTP account เฉพาะงาน Deploy แบบ Custom จำกัดไว้ที่ Document Root ของโดเมนทดสอบเท่านั้น ไม่ใช้บัญชี DirectAdmin หลัก
4. ใน Document Root ที่ยืนยันแล้ว สร้างไฟล์ `rpk24-staging-target.txt` มีข้อความบรรทัดเดียว: `RPK24_WEBAPP_STAGING_ONLY` (ไม่ใช่รหัสผ่าน) ตรวจว่าดูผ่าน HTTPS ได้
5. ใน GitHub Settings > Environments สร้าง environment ชื่อ `staging` จำกัด deployment branches ให้เฉพาะ main ถ้าทำได้ ตั้งค่า Environment secrets: `STAGING_FTPS_HOST` (hostname ที่ตรงกับใบรับรอง FTP, ไม่ใส่ protocol), `STAGING_FTPS_USERNAME` (ชื่อเต็ม), `STAGING_FTPS_PASSWORD`.
6. เพิ่ม Environment variables `STAGING_URL` เช่น https://staging.example.com (เปลี่ยนเป็นโดเมนทดสอบจริง, ห้ามใช้โดเมนเว็บไซต์จริง; ไม่ใส่ path) และ `STAGING_FTPS_PORT` เช่น 2002 ตามพอร์ต Explicit FTPS ที่ผู้ให้บริการยืนยัน (ไม่ใช่พอร์ต Control Panel หรือ SFTP).
   เพิ่ม Environment variable `STAGING_FTPS_DIRECTORY` เฉพาะเมื่อจำเป็น: `.` (ค่าเริ่มต้น บัญชี FTP ชี้ตรง Document Root) หรือ `public_html` (เมื่อบัญชีถูกจำกัดเฉพาะโดเมนทดสอบและเริ่มต้นอยู่ที่โฟลเดอร์แม่ของ public_html). ต้องยืนยันตำแหน่งจริงใน DirectAdmin ก่อนเลือก ห้ามใช้บัญชีที่เข้าถึงโดเมนอื่น. หาก check พบ 550 ระบบจะลองอ่าน marker จาก public_html เท่านั้นเพื่อวินิจฉัย ไม่เปลี่ยนปลายทางอัตโนมัติ และต้อง run check ใหม่หลังตั้งค่า.
7. Settings > Secrets and variables > Actions > Variables: สร้าง Repository variable `STAGING_AUTO_DEPLOY` ค่า `false`. อย่าเพิ่ม secrets ของ Production
8. Actions > RPK24 Staging FTPS > Run workflow, เลือก main, เลือก mode=check ก่อน (อ่าน marker อย่างเดียว). เมื่อผ่านแล้วค่อยเลือก mode=deploy.
9. ตรวจ URL https://<test-domain>/rpk24-deploy-probe.php และตรวจ SHA ในหน้าเว็บเทียบกับ commit. หากต้องการให้ push main แล้ว Deploy อัตโนมัติ ให้เปลี่ยน STAGING_AUTO_DEPLOY เป็น true.

## ขอบเขตและข้อจำกัด

- ใช้ Explicit FTPS พอร์ตที่กำหนดผ่าน STAGING_FTPS_PORT (จำเป็นต้องตั้งค่า), TLS ทั้ง control/data, ตรวจใบรับรองและ hostname, passive mode; ไม่ fallback เป็น FTP.
- ไม่มีการส่งไฟล์นอก FTP root, ไม่มีการลบไฟล์, ไม่ sync ทั้ง repo, ไม่แตะ index.php/index.html, ข้อมูล JSON, uploads, .env หรือ DB.
- ส่งได้เฉพาะ rpk24-deploy-probe.php; ตรวจ marker ผ่าน HTTPS และ FTPS ก่อนเขียน; ถ้ามีชื่อไฟล์นี้อยู่แล้วต้องมี signature ของโครงการก่อนจึงอัปเดต.
- Upload ไฟล์ชั่วคราวชื่อไม่ซ้ำ แล้ว rename ไปยังชื่อปลายทาง. หาก server ไม่อนุญาต rename ทับ ให้หยุด (ไม่ลบปลายทาง); อาจมีไฟล์ชั่วคราวค้าง. ลบเฉพาะไฟล์ชั่วคราวที่ตรวจแล้วผ่าน File Manager ด้วยตนเอง.
- ไม่มี automatic rollback/backup ในชุดทดสอบนี้; หากตรวจหลัง Deploy ไม่ผ่าน ให้ตรวจ Logs และแก้ไขหรือ revert โค้ดที่ผ่านการตรวจสอบก่อน deploy ใหม่
- หาก FTPS server ต้องใช้ implicit port 990 หรือ TLS session reuse ที่ Python client ไม่รองรับ ให้หยุดและปรับตาม hosting; ไม่ปิด TLS verification.
- Repository ยังเป็น Public: ห้ามใส่ข้อมูลนักเรียน รหัสผ่าน DB หรือข้อมูลจริง. ก่อนขึ้นระบบจริงแนะนำ Private และตรวจว่า GitHub plan รองรับ environment secrets; GitHub Free แบบ Private อาจต้องปรับการตั้งค่าหรืออัปเกรด.
- ทดสอบ syntax/logic ใน Actions แยกจากการเชื่อมต่อจริง; การ Deploy สำเร็จต้องผ่าน HTTPS health check.

เอกสาร: [DirectAdmin FTP](https://docs.directadmin.com/other-hosting-services/ftp/) | [SSL](https://docs.directadmin.com/webservices/ssl/ssl-and-letsencrypt-for-domains.html) | [GitHub Environments](https://docs.github.com/en/actions/how-tos/deploy/configure-and-manage-deployments/manage-environments)
