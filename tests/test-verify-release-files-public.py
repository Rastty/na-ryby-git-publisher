import importlib.util
from pathlib import Path
import unittest
import urllib.error

ROOT = Path(__file__).resolve().parents[1]
spec = importlib.util.spec_from_file_location('release_files', ROOT / 'scripts/verify-release-files-public.py')
release = importlib.util.module_from_spec(spec)
spec.loader.exec_module(release)


class Answer:
    status = 200

    def __enter__(self):
        return self

    def __exit__(self, *args):
        return False


def server(gone=(), code=404):
    def opener(request, timeout):
        if any(name in request.full_url for name in gone):
            raise urllib.error.HTTPError(request.full_url, code, 'x', {}, None)
        return Answer()
    return opener


class ReleaseFiles(unittest.TestCase):
    def test_reads_every_module_of_the_loader(self):
        names = release.modules((ROOT / 'na-ryby-git-publisher.php').read_text(encoding='utf-8'))
        self.assertGreater(len(names), 50)
        self.assertIn('fish-weight-table-56398-v1.php', names)
        self.assertTrue(all((ROOT / name).is_file() for name in names))

    def test_names_only_a_missing_file(self):
        self.assertEqual(release.missing(['a.php', 'b.php'], server()), [])
        self.assertEqual(release.missing(['a.php', 'b.php'], server(['b.php'])), ['b.php'])

    def test_a_refused_read_is_not_a_missing_file(self):
        with self.assertRaises(urllib.error.HTTPError):
            release.missing(['a.php'], server(['a.php'], 403))


if __name__ == '__main__':
    unittest.main()
