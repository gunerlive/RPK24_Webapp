(() => {
  const status = document.getElementById("health-status");
  const detail = document.getElementById("health-detail");
  const button = document.getElementById("health-button");
  async function check() {
    status.textContent = "กำลังตรวจสอบ";
    status.className = "";
    button.disabled = true;
    try {
      const started = performance.now();
      const url = new URL(window.location.href);
      url.search = "?health=1&nonce=" + Date.now();
      const response = await fetch(url, { cache: "no-store", signal: AbortSignal.timeout(7000) });
      const result = await response.json();
      if (!response.ok || result.status !== "ok" || !/^[a-f0-9]{40}$/.test(result.sha)) throw new Error("unhealthy");
      status.textContent = "Online";
      status.className = "healthy";
      detail.textContent = "HTTPS ตอบสนอง " + Math.round(performance.now() - started) + " ms · " + result.sha.slice(0, 12);
    } catch (_) {
      status.textContent = "ตรวจสอบไม่สำเร็จ";
      status.className = "failed";
      detail.textContent = "ตรวจสอบ GitHub Actions หรือ Hosting";
    } finally { button.disabled = false; }
  }
  button.addEventListener("click", check);
  check();
})();
