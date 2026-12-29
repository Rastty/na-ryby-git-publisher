import contextlib
import io
from pathlib import Path
import sys
import unittest

sys.path.insert(0, str(Path(__file__).resolve().parents[1] / "scripts"))
import inspect_server_plugin as probe


class ReadOnlyFtp:
    """Any FTP call other than MLSD and RETR raises AttributeError."""

    def mlsd(self, path, facts):
        if path.endswith("/plugins"):
            return [(".", {}), (probe.PLUGIN, {"type": "dir", "modify": "1"}),
                    ("private-vendor", {"type": "dir", "modify": "2"})]
        if path.endswith(probe.PLUGIN):
            return [("na-ryby-git-publisher.php", {"type": "file", "modify": "5"})]
        raise OSError("550 secret-path")

    def retrbinary(self, command, callback):
        assert command.startswith("RETR ")
        callback(b"<?php\n/**\n * Version: 0.16.44\n */")


class InspectTests(unittest.TestCase):
    def test_reports_only_our_names(self):
        out = io.StringIO()
        with contextlib.redirect_stdout(out):
            probe.report(ReadOnlyFtp(), "/www/wp-content")
        text = out.getvalue()
        self.assertIn("version=0.16.44", text)
        self.assertIn("ACTIVE fish-weight-table-56398-v1.php missing", text)
        self.assertIn("DIR plugins entries=2", text)
        for hidden in ("private-vendor", "secret-path", "/www"):
            self.assertNotIn(hidden, text)


if __name__ == "__main__":
    unittest.main()
