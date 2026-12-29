"""Build the installable zip with only the files WordPress needs.

Run:  python tools/build-zip.py   ->  ../rival-price-watch-<version>.zip
"""
import os
import re
import zipfile

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
SHIP = ['LICENSE', 'readme.txt', 'rival-price-watch.php', 'uninstall.php', 'assets', 'includes', 'languages']

main = open(os.path.join(ROOT, 'rival-price-watch.php'), encoding='utf-8').read()
version = re.search(r"define\( 'RPW_VERSION', '([^']+)' \)", main).group(1)
out = os.path.join(os.path.dirname(ROOT), 'rival-price-watch-%s.zip' % version)
n = 0
with zipfile.ZipFile(out, 'w', zipfile.ZIP_DEFLATED) as z:
    for item in SHIP:
        path = os.path.join(ROOT, item)
        files = [path] if os.path.isfile(path) else [os.path.join(d, f) for d, _, fs in os.walk(path) for f in fs]
        for f in sorted(files):
            z.write(f, 'rival-price-watch/' + os.path.relpath(f, ROOT).replace(os.sep, '/'))
            n += 1
print(out, n, 'files')
