import ftplib
import io
import json
import os
from pathlib import Path
import shutil
import socket
import subprocess
import sys
import tempfile
import time
import unittest
import urllib.request
from unittest.mock import patch

sys.path.insert(0, str(Path(__file__).resolve().parents[1] / "scripts"))
import deploy as d
SHA = "a" * 40
OLD = "b" * 40

class FakeFTP:
    def __init__(self, refuse_rename=False):
        self.files = {"current.txt": (OLD + "\n").encode()}
        self.refuse_rename = refuse_rename
    def storbinary(self, cmd, data):
        self.files[cmd.split(" ", 1)[1]] = data.read()
    def retrbinary(self, cmd, callback):
        name = cmd.split(" ", 1)[1]
        if name not in self.files:
            raise ftplib.error_perm("550 missing")
        callback(self.files[name])
    def rename(self, src, dst):
        if self.refuse_rename:
            raise ftplib.error_perm("550 no replace")
        self.files[dst] = self.files.pop(src)
    def nlst(self):
        return list(self.files)

class DeployTests(unittest.TestCase):
    def test_manifest(self):
        files, raw = d.build_release(SHA)
        meta = json.loads(raw)
        self.assertEqual(meta["sha"], SHA)
        self.assertEqual(meta["files"], {n:d.digest(data) for n,data in files.items()})
        self.assertEqual(d.build_release(SHA)[1], raw)
    def test_version_metadata(self):
        files, manifest = d.build_release(SHA)
        info = json.loads(files["release.json"])
        self.assertEqual(info["version"], d.version_info()["version"])
        self.assertEqual(info["sha"], SHA)
        self.assertEqual(info["schema"], 2)
        self.assertTrue(info["changes"])
        self.assertEqual(json.loads(manifest)["files"]["release.json"], d.digest(files["release.json"]))

    def test_activation_history(self):
        ftp = FakeFTP()
        with patch.dict(os.environ, {"GITHUB_RUN_ID": "123", "GITHUB_RUN_ATTEMPT": "1"}):
            d.record_activation(ftp, "deploy", OLD, SHA, "activated")
            d.record_activation(ftp, "rollback", SHA, OLD, "activated")
        rows = [json.loads(data) for name, data in ftp.files.items() if name.startswith("history/")]
        self.assertEqual(len(rows), 2)
        self.assertEqual({row["mode"] for row in rows}, {"deploy", "rollback"})
        self.assertTrue(all(row["run_id"] == "123" for row in rows))
        self.assertEqual(d.read_pointer(ftp), OLD)

    def test_reject_invalid_history(self):
        ftp = FakeFTP()
        with patch.dict(os.environ, {"GITHUB_RUN_ID": "../bad", "GITHUB_RUN_ATTEMPT": "1"}):
            with self.assertRaises(ValueError):
                d.record_activation(ftp, "deploy", OLD, SHA, "activated")
        self.assertEqual(len(ftp.files), 1)

    def test_unsafe_paths(self):
        for name in ["../index.php", ".env", "uploads/a.jpg", "data/a.json", "/index.php", "x/manifest.json", "foo\\bar.php", "a.key", "release.json"]:
            with self.subTest(name=name), self.assertRaises(ValueError):
                d.safe_path(name)
    def test_symlink(self):
        with tempfile.TemporaryDirectory() as tmp:
            root = Path(tmp)
            (root/"index.php").write_text("sample")
            (root/"link.php").symlink_to(root/"index.php")
            with self.assertRaises(ValueError):
                d.build_release(SHA, root)
    def test_sha(self):
        for value in ["../x", "abc", "A"*40, "a"*41]:
            with self.assertRaises(ValueError):
                d.sha_ok(value)
    def test_atomic_pointer(self):
        ftp = FakeFTP()
        d.put_atomic(ftp, d.POINTER, (SHA+"\n").encode())
        self.assertEqual(d.read_pointer(ftp), SHA)
    def test_rename_denial_preserves_old(self):
        ftp = FakeFTP(True)
        with self.assertRaises(ftplib.error_perm):
            d.put_atomic(ftp, d.POINTER, (SHA+"\n").encode())
        self.assertEqual(d.read_pointer(ftp), OLD)
    def test_restore_if_health_fails(self):
        ftp = FakeFTP()
        def health(sha, active=False):
            if sha == SHA and active:
                raise RuntimeError("Health failed")
        with patch.object(d, "health", side_effect=health), patch.object(d, "verify_release"):
            with self.assertRaises(RuntimeError):
                d.activate(ftp, SHA)
        self.assertEqual(d.read_pointer(ftp), OLD)
    def test_private_configuration(self):
        c=json.loads(d.make_private_config("082639"))
        self.assertEqual(c["rounds"],600000)
        self.assertNotIn("082639",json.dumps(c))
        d.validate_private_config(json.dumps(c).encode())
        with self.assertRaises(ValueError):
            d.make_private_config("123456")

    def test_php_http_smoke(self):
        import urllib.error
        import urllib.parse
        import re
        with tempfile.TemporaryDirectory() as tmp:
            doc=Path(tmp)/"public_html"
            root=doc/"Auto_Web"
            release=root/"releases"/SHA
            release.mkdir(parents=True)
            private=Path(tmp)/"autoweb_private"
            private.mkdir(mode=0o700)
            config=private/"config.json"
            config.write_bytes(d.make_private_config("082639"))
            config.chmod(0o600)
            files,_=d.build_release(SHA)
            for name,content in files.items():
                target=release/name
                target.parent.mkdir(parents=True,exist_ok=True)
                target.write_bytes(content)
            shutil.copy(d.PROJECT/"bootstrap"/"index.php",root/"index.php")
            (root/"current.txt").write_text(SHA+"\n")
            with socket.socket() as s:
                s.bind(("127.0.0.1",0));port=s.getsockname()[1]
            proc=subprocess.Popen(["php","-S",f"127.0.0.1:{port}","-t",str(doc)],env={**os.environ,"AUTO_WEB_TEST_MODE":"1"},stdout=subprocess.DEVNULL,stderr=subprocess.DEVNULL)
            class NoRedirect(urllib.request.HTTPRedirectHandler):
                def redirect_request(self,*args,**kwargs):return None
            opener=urllib.request.build_opener(NoRedirect())
            base=f"http://127.0.0.1:{port}/Auto_Web/"
            cookie=""
            def req(path="",data=None,headers=None,expected=200):
                nonlocal cookie
                h=dict(headers or {})
                if cookie:h["Cookie"]=cookie
                try:r=opener.open(urllib.request.Request(base+path,data=data,headers=h),timeout=5)
                except urllib.error.HTTPError as e:r=e
                with r:
                    body=r.read()
                    self.assertEqual(r.code,expected,body[:200])
                    for value in r.headers.get_all("Set-Cookie",[]):
                        if value.startswith("AWADMIN="):cookie=value.split(";",1)[0]
                    return body
            def form(action,csrf,**fields):
                return urllib.parse.urlencode({"action":action,"csrf":csrf,**fields}).encode()
            try:
                for _ in range(30):
                    try:
                        with urllib.request.urlopen(base+"?health=1",timeout=1) as r:self.assertEqual(json.load(r)["sha"],SHA)
                        break
                    except OSError:time.sleep(.1)
                else:self.fail("PHP local server did not start")
                page=req()
                self.assertIn(b'id="pin-login"',page)
                self.assertNotIn(b'id="project-list"',page)
                self.assertIn(b'data-pin-value',page)
                self.assertNotIn(b'autofocus',page)
                self.assertIn(b'og:image',page)
                csrf=re.search(rb'name="csrf" value="([a-f0-9]{64})"',page).group(1).decode()
                req("?api=workspace",expected=401)
                req("",form("login",csrf,pin="082639"),expected=303)
                page=req()
                self.assertIn(b'id="project-list"',page)
                self.assertIn(b'ACTIVATION TIMELINE',page)
                csrf=re.search(rb'name="aw-csrf" content="([a-f0-9]{64})"',page).group(1).decode()
                initial=json.loads(req("?api=workspace"))
                self.assertEqual(initial["revision"],0)
                self.assertEqual(len(initial["workspace"]["projects"]),2)
                self.assertIn(b'id="total">2</strong>',page)
                value={"revision":0,"workspace":{"schema":1,"projects":[{"id":"test","name":"Private test project","repo":"","url":"","status":"planned","description":"","tasks":[]}]}}
                raw=json.dumps(value).encode()
                headers={"Content-Type":"application/json","X-AW-CSRF":csrf}
                req("?api=workspace",raw,{"Content-Type":"application/json"},403)
                result=json.loads(req("?api=workspace",raw,headers))
                self.assertEqual(result["revision"],1)
                self.assertNotIn(b"Private test project",(private/"workspace.json").read_bytes())
                self.assertEqual(json.loads(req("?api=workspace"))["workspace"],value["workspace"])
                req("?api=workspace",raw,headers,409)
                req("",form("logout",csrf),expected=303)
                req("?api=workspace",expected=401)
                page=req()
                csrf=re.search(rb'name="csrf" value="([a-f0-9]{64})"',page).group(1).decode()
                for i in range(5):req("",form("login",csrf,pin="999999"),expected=429 if i==4 else 401)
                req("",form("login",csrf,pin="082639"),expected=429)
                self.assertEqual(req("releases/"+SHA+"/assets/liquid.css"),files["assets/liquid.css"])
            finally:
                proc.terminate();proc.wait(timeout=5)

if __name__ == "__main__":
    unittest.main()
