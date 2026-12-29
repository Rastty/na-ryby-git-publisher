#!/usr/bin/env python3
"""Read-only FTPS look at what replaced a released plugin directory.

Logs are public, so only our own names, versions and times are printed.
Everything else in a listing is reported as a count. No FTP write command is used.
"""
import os
from pathlib import Path
import re
import ssl
import sys
import time
from urllib.error import HTTPError
from urllib.request import Request, urlopen

sys.path.insert(0, str(Path(__file__).resolve().parent))
from deploy_via_wedos_ftps import (  # noqa: E402
    PLUGIN, VAULT, SessionReuseFTP_TLS, ftps_stage, remote_path, resolve_wp_content)

OURS = re.compile(r"\.?(?:na-ryby|nry)[a-z0-9._-]*", re.I)
WRITTEN_BY_WORDPRESS = ("uploads", f"uploads/{time.strftime('%Y/%m')}", "cache", "languages")
MODULES = ("na-ryby-git-publisher.php", "gear-in-stock-picks-v1.php", "fish-weight-table-56398-v1.php")


ROW = re.compile(r"([d-])\S+\s+\d+\s+\S+\s+\S+\s+\d+\s+(\w{3}\s+\d+\s+[\d:]+)\s(.+)")


def modified(ftp, path):
    try:
        return ftp.sendcmd("MDTM " + path).split()[-1]
    except Exception as error:
        return type(error).__name__


def public_status(name):
    url = f"https://na-ryby.eu/wp-content/plugins/{PLUGIN}/{name}?inspect={int(time.time())}"
    try:
        with urlopen(Request(url, headers={"User-Agent": "NaRybyReleaseFiles/1.0"}), timeout=20) as response:
            return response.status
    except HTTPError as error:
        return error.code
    except OSError as error:
        return type(error).__name__


def listing(ftp, path):
    """WEDOS has no MLSD. LIST -a also shows the hidden backup directories."""
    lines = []
    try:
        ftp.cwd(path)
        ftp.retrlines("LIST -a", lines.append)
    except Exception as error:
        print("LIST_UNAVAILABLE", type(error).__name__)
        return []
    found = [match for match in map(ROW.fullmatch, lines) if match]
    return [(m[3], " ".join(m[2].split()), "dir" if m[1] == "d" else "file")
            for m in found if m[3] not in (".", "..")]


def version(ftp, directory):
    data = bytearray()
    try:
        ftp.retrbinary("RETR " + remote_path(directory, PLUGIN + ".php"), data.extend)
    except Exception as error:
        return type(error).__name__
    found = re.search(rb"^ \* Version: ([0-9.]{1,20})\s*$", data, re.M)
    return found[1].decode() if found else "unknown"


def report(ftp, wp_content):
    for label, child in (("plugins", "plugins"), ("vault", VAULT),
                         ("upgrade", "upgrade"), ("upgrade-backup", "upgrade-temp-backup/plugins"),
                         ("mu-plugins", "mu-plugins")):
        path = remote_path(wp_content, child)
        rows = listing(ftp, path)
        print(f"DIR {label} entries={len(rows)}")
        # Backups pile up with every release; the last lines are enough elsewhere.
        for name, changed, kind in rows if label != "vault" else []:
            if OURS.fullmatch(name):
                extra = " version=" + version(ftp, remote_path(path, name)) if kind == "dir" else ""
                print(f"  {name} type={kind} changed={changed}{extra}")
    # Files that WordPress itself writes show if the web server uses this storage.
    for label in WRITTEN_BY_WORDPRESS:
        path = remote_path(wp_content, label)
        rows = listing(ftp, path)
        times = [modified(ftp, remote_path(path, name)) for name, _, kind in rows[-40:] if kind == "file"]
        print(f"WRITTEN {label} entries={len(rows)} newest={max([t for t in times if t.isdigit()], default='none')}",
              "changed=" + ", ".join(sorted({row[1] for row in rows})[-6:]))
    plugin = remote_path(wp_content, "plugins/" + PLUGIN)
    print("ACTIVE files", len(listing(ftp, plugin)))
    for name in MODULES:
        print("ACTIVE", name, modified(ftp, remote_path(plugin, name)), "public", public_status(name))


def main():
    host = os.environ["NRY_FTPS_HOST"].strip()
    if not re.fullmatch(r"[a-zA-Z0-9-]+(?:\.[a-zA-Z0-9-]+)*\.wedos\.net", host):
        raise ValueError("unexpected host")
    context = ssl.create_default_context()
    context.minimum_version = ssl.TLSVersion.TLSv1_2
    with SessionReuseFTP_TLS(context=context, timeout=30) as ftp:
        ftps_stage("connect", lambda: ftp.connect(host, 21, timeout=30))
        ftps_stage("login", lambda: ftp.login(os.environ["NRY_FTPS_USER"], os.environ["NRY_FTPS_PASSWORD"]))
        ftps_stage("data_tls", ftp.prot_p)
        report(ftp, ftps_stage("plugin_path", lambda: resolve_wp_content(
            ftp, os.environ.get("NRY_FTPS_WP_CONTENT", ""))))


if __name__ == "__main__":
    try:
        main()
    except Exception as error:
        # Never print server addresses, credentials or FTP replies.
        sys.exit("INSPECT_FAILED " + type(error).__name__)
