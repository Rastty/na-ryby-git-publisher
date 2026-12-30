#!/usr/bin/env python3
"""Read-only SFTP look at the released plugin and what the web serves.

Logs are public, so only our own names, versions and times are printed.
"""
import os
from pathlib import Path
import re
import sys
import time
import traceback
from urllib.error import HTTPError
from urllib.request import Request, urlopen

sys.path.insert(0, str(Path(__file__).resolve().parent))
from deploy_via_wedos_ftps import PLUGIN, VAULT, remote_path, resolve_wp_content  # noqa: E402
from wedos_sftp import SftpSessionRefused, connect  # noqa: E402

OURS = re.compile(r"\.?(?:na-ryby|nry)[a-z0-9._-]*", re.I)
MODULES = ("na-ryby-git-publisher.php", "gear-in-stock-picks-v1.php", "fish-weight-table-56398-v1.php")


def stamp(seconds):
    return time.strftime("%Y-%m-%dT%H:%MZ", time.gmtime(seconds))


def public_status(name):
    url = f"https://na-ryby.eu/wp-content/plugins/{PLUGIN}/{name}?inspect={int(time.time())}"
    try:
        with urlopen(Request(url, headers={"User-Agent": "NaRybyReleaseFiles/1.0"}), timeout=20) as response:
            return response.status
    except HTTPError as error:
        return error.code
    except OSError as error:
        return type(error).__name__


def attempt(operation):
    try:
        return operation()
    except Exception as error:
        return type(error).__name__


def version(remote, directory):
    data = bytearray()
    remote.retrbinary("RETR " + remote_path(directory, PLUGIN + ".php"), data.extend)
    found = re.search(rb"^ \* Version: ([0-9.]{1,20})\s*$", data, re.M)
    return found[1].decode() if found else "unknown"


def layout(remote):
    """Which step of finding the site works: only fixed folder names and counts."""
    print("ROOT depth", remote.root.count("/"))
    for path in ("/", "/www", "/www/domains", "/www/domains/na-ryby.eu", "/domains", "/domains/na-ryby.eu", "/wp-content"):
        rows = attempt(lambda: remote.entries(path))
        print("LAYOUT", path, rows if isinstance(rows, str) else f"entries={len(rows)}")


def report(remote, wp_content):
    plugin = remote_path(wp_content, "plugins/" + PLUGIN)
    print("ACTIVE version", attempt(lambda: version(remote, plugin)))
    for name in MODULES:
        print("ACTIVE", name, attempt(lambda: stamp(remote.modified(remote_path(plugin, name)))),
              "public", public_status(name))
    for label, child in (("plugins", "plugins"), ("vault", VAULT)):
        rows = attempt(lambda: remote.entries(remote_path(wp_content, child)))
        if isinstance(rows, str):
            print("DIR", label, rows)
            continue
        print(f"DIR {label} entries={len(rows)}")
        ours = sorted((row for row in rows if OURS.fullmatch(row.filename)), key=lambda row: row.st_mtime)
        # Backups pile up with every release; the last ones are enough.
        for row in ours[-5:]:
            print(f"  {row.filename} changed={stamp(row.st_mtime)}")


if __name__ == "__main__":
    try:
        with connect(os.environ.get("NRY_SFTP_USER", ""), os.environ.get("NRY_SFTP_PASSWORD", "")) as session:
            layout(session)
            report(session, resolve_wp_content(session, ""))
    except Exception as error:
        # Never print credentials or server replies.
        if isinstance(error, SftpSessionRefused):
            sys.exit("INSPECT_FAILED SftpSessionRefused " + str(error))
        steps = [f"{Path(f.filename).name}:{f.lineno}" for f in traceback.extract_tb(error.__traceback__)]
        sys.exit(f"INSPECT_FAILED {type(error).__name__} at {' '.join(steps)}")
