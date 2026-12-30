"""One verified SFTP session to the hosting that serves na-ryby.eu since 28 December 2026.

It offers the few file calls that the guarded release uses, under their ftplib
names. The server key is pinned, so a password never goes to another server.
"""
from contextlib import contextmanager
from ftplib import error_perm
from pathlib import Path
import stat

HOST = "sftp.vedos.hosting"
KNOWN_HOSTS = Path(__file__).with_name("wedos_known_hosts")


@contextmanager
def replies():
    """Raise a fixed FTP reply code; never pass on server text or paths."""
    try:
        yield
    except FileNotFoundError:
        raise error_perm("550 missing") from None
    except PermissionError:
        raise error_perm("553 denied") from None


class Sftp:
    def __init__(self, client):
        self.client = client
        # Paths in the release start at the account root, wherever that is.
        self.root = client.normalize(".").rstrip("/")
        self.here = "/"

    def path(self, value):
        return self.root + value

    def pwd(self):
        return self.here

    def cwd(self, path):
        with replies():
            if path != "/" and not stat.S_ISDIR(self.client.stat(self.path(path)).st_mode):
                raise FileNotFoundError
        self.here = path

    def mkd(self, path):
        with replies():
            self.client.mkdir(self.path(path))

    def delete(self, path):
        with replies():
            self.client.remove(self.path(path))

    def rename(self, before, after):
        # Plain SFTP rename refuses an existing target.
        with replies():
            self.client.rename(self.path(before), self.path(after))

    def storbinary(self, command, handle):
        with replies():
            self.client.putfo(handle, self.path(command.removeprefix("STOR ")))

    def retrbinary(self, command, callback):
        with replies(), self.client.open(self.path(command.removeprefix("RETR ")), "rb") as file:
            file.prefetch()
            while data := file.read(65536):
                callback(data)

    def entries(self, path):
        with replies():
            return self.client.listdir_attr(self.path(path))

    def modified(self, path):
        with replies():
            return int(self.client.stat(self.path(path)).st_mtime)


class SftpHandshakeClosed(Exception):
    """The server dropped the connection before the login."""


class SftpSessionRefused(Exception):
    """The login passed, but the server closed the file session. Carries only its exit status."""


def open_files(ssh):
    import paramiko
    channel = ssh.get_transport().open_session(timeout=30)
    channel.settimeout(60)
    try:
        channel.invoke_subsystem("sftp")
        return paramiko.SFTPClient(channel)
    except Exception as error:
        status = channel.recv_exit_status() if channel.status_event.wait(5) else "none"
        raise SftpSessionRefused(f"{type(error).__name__} exit={status}") from None


@contextmanager
def connect(user, password):
    import paramiko
    if not user or not password or any(c in user for c in "\r\n\0"):
        raise ValueError("SFTP credential fields are missing or invalid")
    with paramiko.SSHClient() as ssh:
        ssh.load_host_keys(str(KNOWN_HOSTS))
        ssh.set_missing_host_key_policy(paramiko.RejectPolicy())
        try:
            ssh.connect(HOST, 22, username=user, password=password, timeout=30, banner_timeout=30,
                        auth_timeout=30, allow_agent=False, look_for_keys=False)
        except paramiko.AuthenticationException:
            raise error_perm("530 login") from None
        except EOFError:
            raise SftpHandshakeClosed from None
        with open_files(ssh) as client:
            yield Sftp(client)
