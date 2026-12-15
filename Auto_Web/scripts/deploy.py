"""Release-based deployment scoped to /Auto_Web on the verified staging site."""
import hashlib
from datetime import datetime, timezone
import io
import json
import os
from pathlib import Path, PurePosixPath
import re
import secrets
import sys
import uuid
import ftplib
import ssl

PROJECT = Path(__file__).resolve().parents[1]
sys.path.insert(0, str(PROJECT.parent / "scripts"))
from deploy_staging import StagingFTP_TLS, CONTEXT, MARKER, MARKER_FILE, get_https

ORIGIN = "https://gpt.kruguner.com"
ROOT = "Auto_Web"
OWNER = "_auto_web_owner.txt"
OWNER_BYTES = b"RPK24_AUTO_WEB_STAGING_V1\n"
POINTER = "current.txt"
HISTORY = "history"
PRIVATE = "autoweb_private"
MANIFEST = "manifest.json"
MAX_FILE = 5 * 1024 * 1024
MAX_TOTAL = 30 * 1024 * 1024
MAX_COUNT = 200
EXTENSIONS = {".php", ".html", ".css", ".js", ".svg", ".png", ".jpg", ".jpeg", ".webp", ".ico", ".woff2", ".txt", ".json"}
RESERVED = {MANIFEST, "release.json", OWNER, POINTER}

def log(message):
    print(message, flush=True)

def sha_ok(value):
    if not re.fullmatch(r"[0-9a-f]{40}", value):
        raise ValueError("Expected a full 40-character lowercase commit SHA")
    return value

def digest(data):
    return hashlib.sha256(data).hexdigest()

def json_bytes(value):
    return (json.dumps(value, ensure_ascii=True, sort_keys=True, separators=(",", ":")) + "\n").encode()

def safe_path(name):
    parts = name.split("/")
    if any(not re.fullmatch(r"[A-Za-z0-9][A-Za-z0-9_.-]*", part) or part.endswith(".") for part in parts):
        raise ValueError("Invalid public path")
    if any(part.lower() in {"data", "uploads", "backups", "secrets", "config", "node_modules", "vendor"} for part in parts):
        raise ValueError("Runtime data and private directories are not deployable")
    if PurePosixPath(name).suffix.lower() not in EXTENSIONS:
        raise ValueError("Unsupported public file type")
    if parts[-1].lower() in RESERVED:
        raise ValueError("Reserved release filename")
    return name

def version_info():
    value = json.loads((PROJECT / "version.json").read_text(encoding="utf-8"))
    if not isinstance(value, dict) or not re.fullmatch(r"[0-9]+\.[0-9]+\.[0-9]+", str(value.get("version", ""))):
        raise ValueError("Invalid semantic version")
    if not isinstance(value.get("title"), str) or not 1 <= len(value["title"]) <= 120:
        raise ValueError("Invalid release title")
    try:
        datetime.strptime(value["date"], "%Y-%m-%d")
    except (KeyError, TypeError, ValueError):
        raise ValueError("Invalid release date")
    changes = value.get("changes")
    if not isinstance(changes, list) or not 1 <= len(changes) <= 30:
        raise ValueError("Invalid changelog")
    for item in changes:
        if not isinstance(item, dict) or item.get("type") not in {"added", "fixed", "improved", "security", "preserved", "changed"} or not isinstance(item.get("text"), str) or not 1 <= len(item["text"]) <= 500:
            raise ValueError("Invalid changelog entry")
    return {key: value[key] for key in ("version", "title", "date", "changes")}

def build_release(sha, source=None):
    sha_ok(sha)
    source = Path(source) if source is not None else PROJECT / "public"
    files = {}
    total = 0
    for path in sorted(source.rglob("*")):
        if path.is_symlink():
            raise ValueError("Symlinks are not deployable")
        if path.is_dir():
            continue
        name = safe_path(path.relative_to(source).as_posix())
        if not path.is_file() or path.stat().st_size > MAX_FILE:
            raise ValueError("Invalid or oversized public file")
        data = path.read_bytes()
        total += len(data)
        files[name] = data
        if len(files) > MAX_COUNT or total > MAX_TOTAL:
            raise ValueError("Release exceeds size or file count limit")
    if "index.php" not in files:
        raise ValueError("public/index.php is required")
    files["release.json"] = json_bytes({"sha": sha, "schema": 2, "auth": "pin-v1", **version_info()})
    manifest = json_bytes({"sha": sha, "files": {n: digest(d) for n, d in files.items()}})
    return files, manifest

def ftp_read(ftp, name):
    out = io.BytesIO()
    def append(chunk):
        if out.tell() + len(chunk) > MAX_FILE:
            raise ValueError("Remote file too large")
        out.write(chunk)
    ftp.retrbinary("RETR " + name, append)
    return out.getvalue()

def names(ftp):
    return {n.rstrip("/").rsplit("/", 1)[-1] for n in ftp.nlst()}

def put_atomic(ftp, name, data):
    """Never delete the existing target; require server-side rename."""
    temp = "aw-tmp-" + uuid.uuid4().hex + ".tmp"
    parent = name.rpartition("/")[0]
    if parent:
        temp = parent + "/" + temp
    ftp.storbinary("STOR " + temp, io.BytesIO(data))
    if ftp_read(ftp, temp) != data:
        raise RuntimeError("Temporary upload failed byte verification")
    ftp.rename(temp, name)
    if ftp_read(ftp, name) != data:
        raise RuntimeError("Renamed file failed byte verification")

def verify_marker(ftp):
    if ftp_read(ftp, MARKER_FILE).strip() != MARKER:
        raise RuntimeError("Staging marker mismatch; no deployment")

def select_root(ftp, create):
    root_names = names(ftp)
    if ROOT not in root_names:
        if not create:
            log("Auto_Web not created yet; staging root verified, no writes.")
            return False
        ftp.mkd(ROOT)
        ftp.cwd(ROOT)
        put_atomic(ftp, OWNER, OWNER_BYTES)
        ftp.mkd("releases")
    else:
        ftp.cwd(ROOT)
        if ftp_read(ftp, OWNER) != OWNER_BYTES:
            raise RuntimeError("Existing Auto_Web is not owned by this deployment; stop")
        if "releases" not in names(ftp):
            raise RuntimeError("Incomplete Auto_Web root; review in DirectAdmin")
    return True

def read_pointer(ftp):
    if POINTER not in names(ftp):
        return None
    return sha_ok(ftp_read(ftp, POINTER).decode("ascii").strip())

def verify_loader(ftp, create=False):
    expected = (PROJECT / "bootstrap" / "index.php").read_bytes()
    if "index.php" not in names(ftp):
        if create:
            put_atomic(ftp, "index.php", expected)
        return False
    if ftp_read(ftp, "index.php") != expected:
        raise RuntimeError("Bootstrap differs; manual reviewed migration required")
    return True

def release_prefix(sha):
    return "releases/" + sha_ok(sha)

def verify_release(ftp, sha, expected=None):
    prefix = release_prefix(sha)
    raw = ftp_read(ftp, prefix + "/" + MANIFEST)
    if expected is not None and raw != expected:
        raise RuntimeError("Existing release manifest differs; immutable release protected")
    meta = json.loads(raw)
    entries = meta.get("files")
    if meta.get("sha") != sha or not isinstance(entries, dict) or not 2 <= len(entries) <= MAX_COUNT + 1:
        raise RuntimeError("Invalid release manifest")
    if "index.php" not in entries or "release.json" not in entries:
        raise RuntimeError("Incomplete release")
    total = 0
    for name, expected_hash in entries.items():
        if name != "release.json":
            safe_path(name)
        if not isinstance(expected_hash, str) or not re.fullmatch(r"[0-9a-f]{64}", expected_hash):
            raise RuntimeError("Invalid file hash")
        data = ftp_read(ftp, prefix + "/" + name)
        total += len(data)
        if total > MAX_TOTAL + 1024 or digest(data) != expected_hash:
            raise RuntimeError("Remote release integrity check failed")
        if name == "release.json" and json.loads(data).get("sha") != sha:
            raise RuntimeError("Release metadata mismatch")

def publish_release(ftp, sha, files, manifest):
    prefix = release_prefix(sha)
    try:
        ftp.mkd(prefix)
    except ftplib.error_perm as exc:
        if not str(exc).startswith("550"):
            raise
        # Existing releases are immutable, including incomplete releases.
        verify_release(ftp, sha, manifest)
        log("Existing release verified; no files overwritten.")
        return
    dirs = set()
    for name in sorted(files):
        parts = name.split("/")
        for count in range(1, len(parts)):
            folder = prefix + "/" + "/".join(parts[:count])
            if folder not in dirs:
                ftp.mkd(folder)
                dirs.add(folder)
        put_atomic(ftp, prefix + "/" + name, files[name])
    put_atomic(ftp, prefix + "/" + MANIFEST, manifest)
    verify_release(ftp, sha, manifest)
    log("Release uploaded and verified: " + sha)

def health(sha, active=False):
    path = ROOT + "/?health=1" if active else ROOT + "/" + release_prefix(sha) + "/index.php?health=1"
    response = json.loads(get_https(ORIGIN, path + "&nonce=" + uuid.uuid4().hex))
    if response.get("status") != "ok" or response.get("sha") != sha:
        raise RuntimeError("HTTPS health check failed")

def verify_assets(sha, manifest):
    entries = json.loads(manifest)["files"]
    # Verify text and binary static assets by content hash through HTTPS.
    # get_https is limited to 64 KiB, so use FTP integrity for larger assets.
    for name in sorted(entries):
        if not name.startswith("assets/") or name.endswith(".php"):
            continue
        data = get_https(ORIGIN, ROOT + "/" + release_prefix(sha) + "/" + name + "?sha=" + sha)
        if len(data) < 65536 and digest(data) != entries[name]:
            raise RuntimeError("HTTPS asset integrity check failed")

def ensure_history(ftp):
    if HISTORY not in names(ftp):
        ftp.mkd(HISTORY)

def record_activation(ftp, mode, previous, target, outcome):
    if mode not in {"deploy", "rollback"} or outcome not in {"activated", "already_active"}:
        raise ValueError("Invalid history operation")
    sha_ok(target)
    if previous is not None:
        sha_ok(previous)
    run = os.environ.get("GITHUB_RUN_ID", "")
    attempt = os.environ.get("GITHUB_RUN_ATTEMPT", "")
    if not re.fullmatch(r"[0-9]{1,20}", run) or not re.fullmatch(r"[0-9]{1,8}", attempt):
        raise ValueError("Invalid workflow run metadata")
    now = datetime.now(timezone.utc)
    event = {"schema": 1, "mode": mode, "outcome": outcome, "target": target,
             "previous": previous, "time": now.isoformat(timespec="seconds").replace("+00:00", "Z"),
             "run_id": run, "run_attempt": attempt}
    filename = now.strftime("%Y%m%dT%H%M%S") + "-" + run + "-" + attempt + "-" + uuid.uuid4().hex + ".json"
    put_atomic(ftp, HISTORY + "/" + filename, json_bytes(event))
    log("Activation history recorded: " + mode + " / " + outcome)

def activate(ftp, target):
    previous = read_pointer(ftp)
    if previous == target:
        health(target, active=True)
        log("Target already active: " + target)
        return "already_active"
    if previous:
        verify_release(ftp, previous)
        health(previous)
    try:
        put_atomic(ftp, POINTER, (target + "\n").encode())
        health(target, active=True)
    except Exception:
        log("Activation failed; attempting to restore prior verified pointer if changed.")
        if previous:
            try:
                observed = read_pointer(ftp)
                if observed == target:
                    put_atomic(ftp, POINTER, (previous + "\n").encode())
                    health(previous, active=True)
                    log("Previous release restored: " + previous)
                elif observed == previous:
                    log("Previous pointer unchanged.")
                else:
                    log("Pointer state unexpected; manual recovery required.")
            except Exception:
                log("Could not confirm restoration; manual recovery required.")
        else:
            log("No previous release exists; inspect first deployment manually.")
        raise
    log("ACTIVE RELEASE: " + target)
    if previous:
        log("PREVIOUS RELEASE: " + previous)
    return "activated"

def strong_pin(pin):
    return bool(re.fullmatch(r"[0-9]{6}", pin)) and len(set(pin)) > 1 and pin not in {
        "123456", "654321", "012345", "543210", "123123", "121212", "112233", "000123",
        "111222", "123321", "987654", "234567", "345678", "456789", "567890", "098765"
    }

def make_private_config(pin):
    if not strong_pin(pin):
        raise ValueError("Set AUTO_WEB_ADMIN_PIN to a nontrivial six-digit PIN")
    salt = secrets.token_hex(16)
    pepper = secrets.token_hex(32)
    password_hash = hashlib.pbkdf2_hmac("sha256", (pin + pepper).encode("ascii"), bytes.fromhex(salt), 600000).hex()
    return json_bytes({"owner": "RPK24_AUTO_WEB_PRIVATE_V1", "schema": 1, "rounds": 600000,
                       "salt": salt, "pepper": pepper, "pin_hash": password_hash,
                       "data_key": secrets.token_hex(32), "epoch": secrets.token_hex(16)})

def validate_private_config(raw):
    c = json.loads(raw)
    if not isinstance(c, dict) or c.get("owner") != "RPK24_AUTO_WEB_PRIVATE_V1" or c.get("schema") != 1 or c.get("rounds") != 600000:
        raise RuntimeError("Private storage is not owned by Auto_Web")
    for name, length in (("salt", 32), ("pepper", 64), ("pin_hash", 64), ("data_key", 64), ("epoch", 32)):
        if not isinstance(c.get(name), str) or not re.fullmatch("[a-f0-9]{" + str(length) + "}", c[name]):
            raise RuntimeError("Private storage configuration is invalid")

def provision_private(ftp, directory, login_dir, web_dir):
    # The confirmed dedicated FTP login root is the staging domain directory.
    # Never place the config or encrypted workspace inside public_html.
    if directory != "public_html":
        raise RuntimeError("Private storage requires the dedicated domain FTP root and public_html selection")
    ftp.cwd(login_dir)
    try:
        if "public_html" not in names(ftp):
            raise RuntimeError("Dedicated domain directory not verified")
        if PRIVATE in names(ftp):
            ftp.cwd(PRIVATE)
            if "config.json" not in names(ftp):
                raise RuntimeError("Existing private folder lacks configuration; review in DirectAdmin")
            validate_private_config(ftp_read(ftp, "config.json"))
            log("Existing private configuration preserved.")
            return
        config = make_private_config(os.environ.get("AUTO_WEB_ADMIN_PIN", ""))
        ftp.mkd(PRIVATE)
        ftp.sendcmd("SITE CHMOD 700 " + PRIVATE)
        ftp.cwd(PRIVATE)
        temporary = "aw-private-" + uuid.uuid4().hex + ".tmp"
        ftp.storbinary("STOR " + temporary, io.BytesIO(config))
        ftp.sendcmd("SITE CHMOD 600 " + temporary)
        if ftp_read(ftp, temporary) != config:
            raise RuntimeError("Private configuration upload failed")
        ftp.rename(temporary, "config.json")
        if ftp_read(ftp, "config.json") != config:
            raise RuntimeError("Private configuration verification failed")
        log("Private storage initialized outside public_html; no secret logged.")
    finally:
        ftp.cwd(web_dir)

def main():
    mode = sys.argv[1]
    if mode not in {"check", "deploy", "rollback"}:
        raise ValueError("Unknown mode")
    if os.environ.get("STAGING_URL", "").rstrip("/") != ORIGIN:
        raise RuntimeError("Target is not the approved staging origin")
    if get_https(ORIGIN, MARKER_FILE).strip() != MARKER:
        raise RuntimeError("HTTPS staging marker mismatch")
    directory = os.environ.get("STAGING_FTPS_DIRECTORY", "").strip() or "."
    if directory not in (".", "public_html"):
        raise ValueError("Unexpected staging directory")
    port = int(os.environ["STAGING_FTPS_PORT"])
    if not 1 <= port <= 65535:
        raise ValueError("Invalid FTPS port")
    sha = sha_ok(os.environ["GITHUB_SHA"])
    target = sha_ok(os.environ.get("ROLLBACK_SHA", "")) if mode == "rollback" else sha
    files, manifest = build_release(sha) if mode == "deploy" else (None, None)
    with StagingFTP_TLS(context=CONTEXT, timeout=30) as ftp:
        ftp.connect(os.environ["STAGING_FTPS_HOST"], port)
        ftp.auth()
        ftp.login(os.environ["STAGING_FTPS_USERNAME"], os.environ["STAGING_FTPS_PASSWORD"])
        ftp.prot_p()
        ftp.set_pasv(True)
        login_dir = ftp.pwd()
        if directory != ".":
            ftp.cwd(directory)
        web_dir = ftp.pwd()
        verify_marker(ftp)
        log("Verified staging over HTTPS and protected FTPS.")
        if not select_root(ftp, create=(mode == "deploy")):
            if mode == "rollback":
                raise RuntimeError("No releases to roll back to")
            return
        if mode == "check":
            exists = verify_loader(ftp)
            active = read_pointer(ftp)
            if active:
                if not exists:
                    raise RuntimeError("Active release has no bootstrap")
                verify_release(ftp, active)
                health(active, active=True)
                log("ACTIVE RELEASE: " + active)
            log("Auto_Web check complete; no writes.")
            return
        # Check ownership and bootstrap before creating or activating releases.
        loader_exists = verify_loader(ftp)
        current = read_pointer(ftp)
        if current and not loader_exists:
            raise RuntimeError("Active release has no bootstrap")
        if mode == "deploy":
            provision_private(ftp, directory, login_dir, ftp.pwd())
            publish_release(ftp, target, files, manifest)
            health(target)
            verify_assets(target, manifest)
            if not loader_exists:
                verify_loader(ftp, create=True)
        else:
            if not loader_exists or not current:
                raise RuntimeError("No active release to roll back from")
            verify_release(ftp, target)
            target_meta = json.loads(ftp_read(ftp, release_prefix(target) + "/release.json"))
            if target_meta.get("auth") != "pin-v1":
                raise RuntimeError("Rollback to a pre-authentication release is blocked")
            health(target)
        # Create the history location before changing the active pointer.
        # A check never creates directories or writes history.
        ensure_history(ftp)
        outcome = activate(ftp, target)
        try:
            record_activation(ftp, mode, current, target, outcome)
        except Exception:
            # The target passed its active health check. Do not undo healthy
            # activation solely because an audit record could not be written.
            log("ACTIVE RELEASE VERIFIED: " + target)
            log("History write failed after activation; inspect workflow logs. A repeat can record an already_active event.")
            raise

if __name__ == "__main__":
    try:
        main()
    except (ftplib.error_perm, ftplib.error_temp) as exc:
        log("FTP operation failed: " + str(exc)[:3] + "; no delete fallback.")
        sys.exit(1)
    except ssl.SSLCertVerificationError as exc:
        log("TLS verification failed: code " + str(exc.verify_code))
        sys.exit(1)
    except Exception as exc:
        log("Auto_Web stopped: " + type(exc).__name__)
        # Only print locally defined, non-secret safety errors.
        if isinstance(exc, (RuntimeError, ValueError)) and not isinstance(exc, (UnicodeError, json.JSONDecodeError)):
            msg = str(exc)
            if re.fullmatch(r"[A-Za-z0-9 .;:,_/-]{1,180}", msg) and not any(v and v in msg for v in (os.environ.get("STAGING_FTPS_PASSWORD"), os.environ.get("STAGING_FTPS_USERNAME"))):
                log(msg)
        sys.exit(1)
