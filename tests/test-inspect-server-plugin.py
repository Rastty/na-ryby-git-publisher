import contextlib
import io
from pathlib import Path
import sys
from types import SimpleNamespace
import unittest
from unittest.mock import patch

sys.path.insert(0, str(Path(__file__).resolve().parents[1] / "scripts"))
import inspect_server_plugin as probe


class ReadOnlyRemote:
    """Any call that could change the server is missing and fails."""

    def entries(self, path):
        if path.endswith(probe.VAULT):
            raise OSError("secret-path")
        return [SimpleNamespace(filename=n, st_mtime=0) for n in (probe.PLUGIN, "private-vendor")]

    def modified(self, path):
        if "fish" in path:
            raise OSError("secret-path")
        return 0

    def retrbinary(self, command, callback):
        assert command.startswith("RETR ")
        callback(b"<?php\n/**\n * Version: 0.16.44\n */")


class InspectTests(unittest.TestCase):
    def test_reports_only_our_names(self):
        out = io.StringIO()
        with contextlib.redirect_stdout(out), patch.object(probe, "public_status", lambda name: 404):
            probe.report(ReadOnlyRemote(), "/www/domains/na-ryby.eu/wp-content")
        text = out.getvalue()
        self.assertIn("ACTIVE version 0.16.44", text)
        self.assertIn("ACTIVE fish-weight-table-56398-v1.php OSError public 404", text)
        self.assertIn("ACTIVE na-ryby-git-publisher.php 1970-01-01T00:00Z public 404", text)
        self.assertIn("DIR plugins entries=2", text)
        self.assertIn("DIR vault OSError", text)
        for hidden in ("private-vendor", "secret-path", "/www"):
            self.assertNotIn(hidden, text)

    def test_layout_prints_fixed_names_and_counts_only(self):
        remote = ReadOnlyRemote()
        remote.root = "/secret-home"
        out = io.StringIO()
        with contextlib.redirect_stdout(out):
            probe.layout(remote)
        self.assertIn("ROOT depth 1", out.getvalue())
        self.assertIn("LAYOUT /www/domains entries=2", out.getvalue())
        self.assertNotIn("secret-home", out.getvalue())
        self.assertNotIn("private-vendor", out.getvalue())


if __name__ == "__main__":
    unittest.main()
