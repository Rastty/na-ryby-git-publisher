import contextlib
import io
from pathlib import Path
import sys
import unittest
from unittest.mock import patch

sys.path.insert(0, str(Path(__file__).resolve().parents[1] / "scripts"))
import inspect_server_plugin as probe


class ReadOnlyFtp:
    """Any FTP call other than CWD, LIST, MDTM and RETR fails."""

    def cwd(self, path):
        if not path.endswith(("/plugins", probe.PLUGIN)):
            raise OSError("550 secret-path")
        self.path = path

    def retrlines(self, command, callback):
        assert command == "LIST -a"
        names = [".", "..", probe.PLUGIN, "private-vendor"] if self.path.endswith("/plugins") else ["a.php"]
        for name in names:
            callback(f"drwxr-xr-x    9 1000     1000         4096 Dec 28 17:58 {name}")

    def sendcmd(self, command):
        assert command.startswith("MDTM ")
        if "fish" in command:
            raise OSError("550 secret-path")
        return "213 20261228175000"

    def retrbinary(self, command, callback):
        assert command.startswith("RETR ")
        callback(b"<?php\n/**\n * Version: 0.16.44\n */")


class InspectTests(unittest.TestCase):
    def test_reports_only_our_names(self):
        out = io.StringIO()
        with contextlib.redirect_stdout(out), patch.object(probe, "public_status", lambda name: 404):
            probe.report(ReadOnlyFtp(), "/www/wp-content")
        text = out.getvalue()
        self.assertIn("version=0.16.44", text)
        self.assertIn("ACTIVE fish-weight-table-56398-v1.php OSError", text)
        self.assertIn("ACTIVE na-ryby-git-publisher.php 20261228175000 public 404", text)
        self.assertIn("changed=Dec 28 17:58", text)
        self.assertIn("DIR plugins entries=2", text)
        for hidden in ("private-vendor", "secret-path", "/www"):
            self.assertNotIn(hidden, text)


if __name__ == "__main__":
    unittest.main()
