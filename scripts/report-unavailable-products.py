#!/usr/bin/env python3
"""GET-only weekly list of articles that link to shop products nobody can buy now."""
import collections
from concurrent.futures import ThreadPoolExecutor
import html
import json
import os
from pathlib import Path
import re
import sys
import time
import urllib.error
import urllib.parse
import urllib.request

sys.path.insert(0, str(Path(__file__).resolve().parents[1]))
from scripts.readonly_urlopen_retry import guarded_urlopen  # noqa: E402

API = 'https://na-ryby.eu/wp-json/wp/v2/posts?search=chytapust.cz&per_page=20&orderby=id&order=asc&_fields=id,link,content&page=%d'
GONE = 'Zboží se již neprodává, nebo je dočasně nedostupné'


def get(url):
    request = urllib.request.Request(url, headers={'User-Agent': 'NaRybyProductReport/1.0'})
    # The guarded helper serves our own site only; the shop gets one plain attempt.
    opener = guarded_urlopen if url.startswith('https://na-ryby.eu/') else urllib.request.urlopen
    with opener(request, timeout=20) as response:
        return response.read(8_000_000).decode('utf-8', 'replace'), response.headers


def products(content):
    """Product pages of Chyť a pusť behind direct or CJ links; category pages end with a slash."""
    found = set()
    for href in re.findall(r'href="([^"]+)"', content):
        href = html.unescape(href)
        target = urllib.parse.parse_qs(urllib.parse.urlsplit(href).query).get('url', [href])[0]
        parts = urllib.parse.urlsplit(target)
        if parts.scheme == 'https' and parts.hostname == 'www.chytapust.cz' and re.fullmatch(r'/[^/]+/[^/]+', parts.path):
            found.add('https://www.chytapust.cz' + parts.path)
    return found


def listed():
    """Products that already carry a note in the articles."""
    source = (Path(__file__).resolve().parents[1] / 'unavailable-product-notes-v1.php').read_text(encoding='utf-8')
    rows = re.findall(r"^        '([^']+)' => '([^']+)',$", source.split('const GONE', 1)[1].split(');', 1)[0], re.M)
    return {'https://www.chytapust.cz/%s/%s' % (category, product) for category, names in rows for product in names.split()}


def state(page):
    return 'gone' if GONE in page else 'ok' if 'Přidat do košíku' in page else 'unknown'


def same_name(gone):
    """Goods the shop lists now under a new address: the same name with another number at the end."""
    source = (Path(__file__).resolve().parents[1] / 'unavailable-product-notes-v1.php').read_text(encoding='utf-8')
    moved = dict(re.findall(r"^        '([^' ]+)' => '([^' ]+-?[^' ]*)',$", source.split('const MOVED', 1)[1].split(');', 1)[0], re.M))
    stem = lambda url: re.sub(r'-\d{5,}$', '', url.rsplit('/', 1)[1])
    categories = {url.split('/')[3] for url in gone}
    categories = sorted({moved.get(name, name) for name in categories})

    def goods(path):
        try:
            return get('https://www.chytapust.cz/%s/%s' % path)[0]
        except OSError:
            print('category not read: %s%s' % path, flush=True)
            return ''

    found = collections.defaultdict(set)
    with ThreadPoolExecutor(4) as pool:
        first = list(pool.map(goods, [(name, '') for name in categories]))
        rest = [(name, '?strana=%d' % number) for name, page in zip(categories, first)
                for number in range(2, 1 + max([1] + [int(n) for n in re.findall(r'[?&;]strana=(\d+)', page)]))]
        for page in first + list(pool.map(goods, rest)):
            for path in re.findall(r'https:\\?/\\?/www\.chytapust\.cz((?:\\?/[\w.-]+){2})"', page):
                url = 'https://www.chytapust.cz' + path.replace('\\', '')
                found[stem(url)].add(url)
    return {url: sorted(found[stem(url)] - {url}) for url in gone if found[stem(url)] - {url}}


def check(url):
    """One plain attempt per product, at most four at a time."""
    try:
        found = state(get(url)[0])
    except urllib.error.HTTPError as error:
        found = 'gone' if error.code in (404, 410) else 'unknown'
    except OSError:
        found = 'unknown'
    time.sleep(0.5)
    return found


def main():
    started = time.time()
    articles, page, pages = collections.defaultdict(set), 1, 1
    while page <= pages:
        body, headers = get(API % page)
        pages = int(headers['X-WP-TotalPages'])
        for post in json.loads(body):
            for url in products(post['content']['rendered']):
                articles[url].add(post['link'])
        print('articles: page %d of %d after %d s' % (page, pages, time.time() - started), flush=True)
        page += 1
    print('%d products in articles, reading took %d s' % (len(articles), time.time() - started), flush=True)
    results = collections.defaultdict(list)
    urls = sorted(articles)
    with ThreadPoolExecutor(4) as pool:
        for url, found in zip(urls, pool.map(check, urls)):
            results[found].append(url)
    noted = listed()
    results['back in stock, remove the note'] = [url for url in results['ok'] if url in noted]
    source = (Path(__file__).resolve().parents[1] / 'unavailable-product-notes-v1.php').read_text(encoding='utf-8')
    readdressed = {'https://www.chytapust.cz/' + path for path in re.findall(r"^        '([^' /]+/[^' ]+)' => '", source, re.M)}
    results['gone without a note'] = [url for url in results['gone'] if url not in noted | readdressed]
    lines = ['# Product links in articles', '', 'Products %d, available %d, gone %d, unknown %d.' % (
        len(articles), len(results['ok']), len(results['gone']), len(results['unknown']))]
    for name in ('back in stock, remove the note', 'gone without a note', 'unknown', 'gone'):
        lines += ['', '## ' + name] + ['- %s in %s' % (url, ', '.join(sorted(articles[url]))) for url in results[name]]
    lines += ['', '## same name under a new address'] + [
        '- %s now %s' % (url, ', '.join(new)) for url, new in sorted(same_name(results['gone']).items())]
    print('\n'.join(lines))
    if os.environ.get('GITHUB_STEP_SUMMARY'):
        Path(os.environ['GITHUB_STEP_SUMMARY']).write_text('\n'.join(lines), encoding='utf-8')


if __name__ == '__main__':
    main()
