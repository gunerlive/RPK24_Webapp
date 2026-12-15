import ftplib
import io
import json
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
    def test_php_http_smoke(self):
        with tempfile.TemporaryDirectory() as tmp:
            root = Path(tmp)/"Auto_Web"
            release = root/"releases"/SHA
            release.mkdir(parents=True)
            files, _ = d.build_release(SHA)
            for name, content in files.items():
                target = release/name
                target.parent.mkdir(parents=True, exist_ok=True)
                target.write_bytes(content)
            shutil.copy(d.PROJECT/"bootstrap"/"index.php", root/"index.php")
            (root/"current.txt").write_text(SHA+"\n")
            with socket.socket() as s:
                s.bind(("127.0.0.1",0))
                port = s.getsockname()[1]
            proc = subprocess.Popen(["php","-S",f"127.0.0.1:{port}","-t",tmp], stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
            try:
                base = f"http://127.0.0.1:{port}/Auto_Web/"
                for _ in range(30):
                    try:
                        with urllib.request.urlopen(base+"?health=1",timeout=1) as response:
                            self.assertEqual(json.load(response)["sha"], SHA)
                        break
                    except OSError:
                        time.sleep(.1)
                else:
                    self.fail("PHP local server did not start")
                with urllib.request.urlopen(base,timeout=3) as response:
                    self.assertIn(b"Auto_Web",response.read())
                with urllib.request.urlopen(base+"releases/"+SHA+"/assets/app.css",timeout=3) as response:
                    self.assertEqual(response.read(),files["assets/app.css"])
                with urllib.request.urlopen(base+"releases/"+SHA+"/index.php?health=1",timeout=3) as response:
                    self.assertEqual(json.load(response)["sha"],SHA)
            finally:
                proc.terminate()
                proc.wait(timeout=5)

if __name__ == "__main__":
    unittest.main()
