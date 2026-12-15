"""Deploy only the staging probe; no recursive sync or deletion."""
import ftplib
import hashlib
import io
import os
import re
import ssl
import socket
import sys
import urllib.request
import urllib.parse
import uuid

MARKER = b"RPK24_WEBAPP_STAGING_ONLY"
MARKER_FILE = "rpk24-staging-target.txt"
TARGET = "rpk24-deploy-probe.php"
SIGNATURE = b"RPK24_WEBAPP_STAGING_PROBE"
CONTEXT = ssl.create_default_context()

class StagingFTP_TLS(ftplib.FTP_TLS):
    """Keep passive data traffic on the authenticated server with TLS."""
    trust_server_pasv_ipv4_address = False

    def makepasv(self):
        peer = self.sock.getpeername()
        print("Negotiating EPSV passive data endpoint.", flush=True)
        try:
            response = self.sendcmd("EPSV")
        except ftplib.error_perm as exc:
            if self.af != socket.AF_INET or str(exc)[:3] not in ("500", "501", "502", "504", "522"):
                raise
            print("EPSV unsupported; using PASV on control peer address.", flush=True)
            _, port = ftplib.parse227(self.sendcmd("PASV"))
            return peer[0], port
        return ftplib.parse229(response, peer)

    def ntransfercmd(self, cmd, rest=None):
        if not self.passiveserver or not self._prot_p:
            raise RuntimeError("Only protected passive transfers are allowed")
        operation = cmd.split(" ", 1)[0]
        print("Opening passive data connection for " + operation + ".", flush=True)
        try:
            conn, size = ftplib.FTP.ntransfercmd(self, cmd, rest)
        except ftplib.all_errors:
            print("Data endpoint or transfer command failed before data TLS.", flush=True)
            raise
        print("Data TCP connection and transfer command accepted; negotiating data TLS.", flush=True)
        try:
            secured = self.context.wrap_socket(conn, server_hostname=self.host, session=self.sock.session)
        except BaseException:
            conn.close()
            print("Protected data TLS handshake failed.", flush=True)
            raise
        print("Data TLS established; session reused: " + str(secured.session_reused), flush=True)
        return secured, size

class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, req, fp, code, msg, headers, newurl):
        raise RuntimeError("Unexpected HTTP redirect")

def get_https(base, name):
    url = base + "/" + name
    opener = urllib.request.build_opener(NoRedirect(), urllib.request.HTTPSHandler(context=CONTEXT))
    with opener.open(url, timeout=20) as response:
        return response.read(65536)

def read_ftp(ftp, name):
    out = io.BytesIO()
    ftp.retrbinary("RETR " + name, out.write)
    return out.getvalue()

def main():
    mode = sys.argv[1]
    if mode not in ("check", "deploy"):
        raise ValueError("Invalid mode")
    base = os.environ["STAGING_URL"].rstrip("/")
    parsed = urllib.parse.urlsplit(base)
    if parsed.scheme != "https" or not parsed.hostname or parsed.username or parsed.password or parsed.path or parsed.query or parsed.fragment:
        raise ValueError("STAGING_URL must be an HTTPS origin")
    sha = os.environ["GITHUB_SHA"]
    if not re.fullmatch(r"[0-9a-f]{40}", sha):
        raise ValueError("Invalid commit SHA")
    if get_https(base, MARKER_FILE).strip() != MARKER:
        raise RuntimeError("HTTPS staging marker mismatch")
    port_text = os.environ.get("STAGING_FTPS_PORT", "")
    if not port_text.isascii() or not port_text.isdecimal() or not 1 <= int(port_text) <= 65535:
        raise ValueError("Set STAGING_FTPS_PORT to the confirmed explicit FTPS port")
    directory = os.environ.get("STAGING_FTPS_DIRECTORY", "").strip() or "."
    if directory not in (".", "public_html"):
        raise ValueError("STAGING_FTPS_DIRECTORY must be . or public_html")
    print("HTTPS staging marker verified; connecting via explicit FTPS.", flush=True)
    with StagingFTP_TLS(context=CONTEXT, timeout=30) as ftp:
        ftp.connect(os.environ["STAGING_FTPS_HOST"], int(port_text))
        print("FTP control connection established; negotiating TLS.", flush=True)
        ftp.auth()
        print("TLS established (" + str(ftp.sock.version()) + "); authenticating.", flush=True)
        ftp.login(os.environ["STAGING_FTPS_USERNAME"], os.environ["STAGING_FTPS_PASSWORD"])
        ftp.prot_p()
        ftp.set_pasv(True)
        print("FTPS authenticated; checking staging marker.", flush=True)
        if directory == "public_html":
            print("Using explicitly selected public_html directory.", flush=True)
            ftp.cwd("public_html")
        else:
            print("Using FTP account login directory.", flush=True)
        if mode == "check":
            try:
                ftp.voidcmd("TYPE I")
                if ftp.size(MARKER_FILE) is not None:
                    print("Marker visible through control-channel SIZE.", flush=True)
            except (ftplib.error_perm, ftplib.error_temp, ftplib.error_reply):
                print("Marker SIZE unavailable (missing, denied, or unsupported).", flush=True)
        try:
            marker = read_ftp(ftp, MARKER_FILE).strip()
        except (ftplib.error_perm, ftplib.error_temp) as exc:
            print("FTPS marker RETR failed; no upload attempted.", file=sys.stderr, flush=True)
            if mode == "check" and str(exc).startswith("550") and "reuse" not in str(exc).lower() and "resum" not in str(exc).lower():
                try:
                    ftp.voidcmd("TYPE I")
                    size = ftp.size(MARKER_FILE)
                    if size is not None:
                        print("Marker is visible to SIZE; check read permission or protected data transfer.", flush=True)
                except (ftplib.error_perm, ftplib.error_temp, ftplib.error_reply):
                    print("Marker SIZE unavailable in selected directory (missing, denied, or unsupported).", flush=True)
                if directory == ".":
                    try:
                        ftp.cwd("public_html")
                        candidate = read_ftp(ftp, MARKER_FILE).strip()
                        if candidate == MARKER:
                            print("Read-only diagnostic: marker found in public_html.", flush=True)
                            print("Verify this is the staging document root. Set STAGING_FTPS_DIRECTORY=public_html or restrict the FTP account directly to that root, then run check again.", flush=True)
                        else:
                            print("Marker in public_html does not match; no deployment.", flush=True)
                    except (ftplib.error_perm, ftplib.error_temp, ftplib.error_reply):
                        print("Read-only diagnostic: public_html marker not accessible.", flush=True)
            raise
        if marker != MARKER:
            raise RuntimeError("FTPS staging marker mismatch")
        if mode == "check":
            print("Staging marker verified via HTTPS and FTPS; no writes.")
            return
        names = {name.rsplit("/", 1)[-1] for name in ftp.nlst()}
        if TARGET in names and SIGNATURE not in read_ftp(ftp, TARGET):
            raise RuntimeError("Existing target is not an owned probe")
        payload = open("public/" + TARGET, "rb").read().replace(b"__COMMIT_SHA__", sha.encode())
        if SIGNATURE not in payload:
            raise RuntimeError("Invalid probe source")
        temporary = "rpk24-deploy-" + uuid.uuid4().hex + ".tmp"
        ftp.storbinary("STOR " + temporary, io.BytesIO(payload))
        if hashlib.sha256(read_ftp(ftp, temporary)).digest() != hashlib.sha256(payload).digest():
            raise RuntimeError("Uploaded file checksum mismatch")
        ftp.rename(temporary, TARGET)
    response = get_https(base, TARGET + "?commit=" + sha)
    if SIGNATURE not in response or sha.encode() not in response or b"<?php" in response:
        raise RuntimeError("HTTPS probe verification failed")
    print("Staging deployment verified: " + sha)

if __name__ == "__main__":
    try:
        main()
    except ssl.SSLCertVerificationError as exc:
        code = exc.verify_code
        reasons = {
            9: "Certificate is not yet valid.",
            10: "Certificate has expired.",
            18: "Self-signed certificate.",
            19: "Self-signed certificate in chain.",
            20: "Unable to get local issuer certificate.",
            21: "Unable to verify the first certificate.",
            62: "Hostname mismatch: use the verified FTP server hostname.",
            64: "IP address mismatch: use the verified FTP server hostname.",
        }
        print("TLS certificate verification failed (code " + str(code) + ").", file=sys.stderr)
        print(reasons.get(code, "Certificate validation failed; contact the hosting provider."), file=sys.stderr)
        print("No credentials are sent on a control connection with failed TLS verification. TLS verification remains enabled.", file=sys.stderr)
        sys.exit(1)
    except (ftplib.error_perm, ftplib.error_temp) as exc:
        reply = str(exc)
        match = re.match(r"^([45][0-9]{2})(?:[ -]|$)", reply)
        code = match.group(1) if match else "unknown"
        print("FTP server reply code: " + code, file=sys.stderr)
        if "reuse" in reply.lower() or "resum" in reply.lower():
            print("Server requires TLS session reuse/resumption on the protected data channel.", file=sys.stderr)
        elif code == "550":
            print("File unavailable or access denied. Check the dedicated FTP account root and marker read permissions.", file=sys.stderr)
        elif code in ("425", "426", "522", "534"):
            print("Protected data transfer failed. Check passive FTPS and server data-channel requirements.", file=sys.stderr)
        elif code == "530":
            print("FTP authentication or account access rejected.", file=sys.stderr)
        else:
            print("Contact the hosting provider with this FTP reply code.", file=sys.stderr)
        sys.exit(1)
    except Exception as exc:
        print("Deployment stopped: " + type(exc).__name__, file=sys.stderr)
        sys.exit(1)
