"""Find broken links and missing pictures in the Markdown files.

Run:  python tools/check_docs.py          files, pictures and headings in this repository
      python tools/check_docs.py --web    also asks every website whether the page exists
"""
import os
import re
import subprocess
import sys
import urllib.error
import urllib.request

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
LINK = re.compile(r'!?\[(?:[^\[\]]|\[[^\]]*\]\([^)]*\))*\]\(\s*<?([^)\s>]+)>?[^)]*\)|(?:src|href)="([^"]+)"')


def read(path):
    text = open(os.path.join(ROOT, path), encoding='utf-8').read()
    text = re.sub(r'^(```|~~~).*?^\1', '', text, flags=re.S | re.M)  # Links in code examples are not links.
    return re.sub(r'`[^`\n]*`', lambda m: m.group(0).replace('](', '] ('), text)


def anchors(path):
    """The names GitHub gives to the headings of a file."""
    out, seen = set(), {}
    for title in re.findall(r'^#{1,6}\s+(.+?)\s*#*$', read(path), re.M):
        title = re.sub(r'\[([^\]]*)\]\([^)]*\)', r'\1', title)
        name = re.sub(r'[^\w\- ]', '', title.lower()).replace(' ', '-')
        n = seen.get(name, 0)
        seen[name] = n + 1
        out.add(name if not n else '%s-%d' % (name, n))
    return out


def links(path):
    text = read(path)
    found = []
    for m in LINK.finditer(text):
        found.append(m.group(1) or m.group(2))
        found += re.findall(r'\]\(([^)\s]+)\)', m.group(0)[:-1])  # A picture inside a link.
    return found


def answers(url):
    """None when the page exists, else what went wrong. A site that refuses robots is not a broken link."""
    try:
        request = urllib.request.Request(url, headers={'User-Agent': 'Mozilla/5.0 (link check)'})
        urllib.request.urlopen(request, timeout=20).close()
    except urllib.error.HTTPError as e:
        return 'HTTP %d' % e.code if e.code in (404, 410) else None
    except (urllib.error.URLError, OSError) as e:
        return str(e)
    return None


def main():
    files = subprocess.run(['git', 'ls-files', '--cached', '--others', '--exclude-standard', '*.md'], cwd=ROOT,
                           capture_output=True, text=True, check=True).stdout.split('\n')
    bad, count, web = [], 0, {}
    for path in filter(None, files):
        for link in links(path):
            count += 1
            if re.match(r'https?://', link):
                web.setdefault(link.split('#')[0], path)
                continue
            if re.match(r'\w+:', link):
                continue
            target, _, name = link.partition('#')
            full = os.path.normpath(os.path.join(os.path.dirname(path), target)) if target else path
            if not os.path.exists(os.path.join(ROOT, full)):
                bad.append('%s: %s does not exist' % (path, link))
            elif name and full.endswith('.md') and name not in anchors(full):
                bad.append('%s: %s has no such heading' % (path, link))
    if '--web' in sys.argv[1:]:
        for url, path in web.items():
            problem = answers(url)
            if problem:
                bad.append('%s: %s (%s)' % (path, url, problem))
    print('\n'.join(bad))
    print('%d links, %d broken' % (count, len(bad)))
    return 1 if bad else 0


if __name__ == '__main__':
    sys.exit(main())
