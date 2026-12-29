"""Write CHANGELOG.md from the changelog in readme.txt, so there is one text to keep up to date.

Run:  python tools/build_changelog.py
"""
import os
import re

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
text = open(os.path.join(ROOT, 'readme.txt'), encoding='utf-8').read()
log = text.split('== Changelog ==', 1)[1].split('\n== ', 1)[0].strip()
log = re.sub(r'^= (.+?) =$\n*', r'## \1\n\n', log, flags=re.M)
head = '# Changelog\n\nFiles and dates are on the [releases page](https://github.com/kiajahan/%s/releases). Made from `readme.txt` by `tools/build_changelog.py`.\n\n'
open(os.path.join(ROOT, 'CHANGELOG.md'), 'w', encoding='utf-8', newline='\n').write(head % 'rival-price-watch' + re.sub(r'^\* ', '- ', log, flags=re.M) + '\n')
