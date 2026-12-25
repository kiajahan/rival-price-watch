"""Build languages/ files for Rival Price Watch.

Scans the plugin for translatable strings and writes:
  - rival-price-watch.pot   (template for translators)

Then, for every languages/rival-price-watch-<locale>.po (for example the Arabic
rival-price-watch-ar.po), it writes the matching .mo and .l10n.php so WordPress
can load that language. The .po files are where translations live. They are not
changed, except the Persian one: new strings of the plugin are added to it (empty)
and strings that are no longer used are removed. Its translations are kept.

Adding a language:
  1. Copy rival-price-watch.pot to languages/rival-price-watch-<locale>.po
     (for example rival-price-watch-tr_TR.po) and translate it.
  2. Set "Language" and "Plural-Forms" in its header.
  3. Run this script. Strings that are missing or untranslated are listed and
     fall back to English; "#, fuzzy" entries are skipped.

Run from anywhere:  python tools/build_translations.py
"""
import glob
import os
import re
import struct

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
DOMAIN = 'rival-price-watch'
LANG = os.path.join(ROOT, 'languages')

HEADER_STRINGS = [
    'Rival Price Watch',
    'Track competitor prices for your WooCommerce products. Add competitor product links, get daily price checks, price history and email alerts when a rival is cheaper.',
]


def scan():
    q = r"'((?:[^'\\]|\\.)*)'"
    single = re.compile(r"\b(?:__|_e|esc_html__|esc_html_e|esc_attr__|esc_attr_e)\(\s*" + q + r"\s*,\s*'" + DOMAIN + "'")
    plural = re.compile(r"\b_n\(\s*" + q + r"\s*,\s*" + q + r"\s*,")
    s, p = list(HEADER_STRINGS), []
    for f in sorted(glob.glob(os.path.join(ROOT, '**', '*.php'), recursive=True)):
        if os.sep + 'languages' + os.sep in f or os.sep + 'tests' + os.sep in f:
            continue
        text = open(f, encoding='utf-8').read()
        for m in single.finditer(text):
            v = m.group(1).replace("\\'", "'")
            if v not in s:
                s.append(v)
        for m in plural.finditer(text):
            v = (m.group(1).replace("\\'", "'"), m.group(2).replace("\\'", "'"))
            if v not in p:
                p.append(v)
    return s, p


# A real printf placeholder such as %s, %d, %1$s or %%. A bare percent sign in prose
# ("a 10% tax") is not one, and flagging it makes msgfmt --check and Poedit warn.
FORMAT_SPEC = re.compile(r"%(?:\d+\$)?[-+ 0']*\d*(?:\.\d+)?[bcdeEfFgGosuxX%]")


def po_str(v):
    return '"' + v.replace('\\', '\\\\').replace('"', '\\"').replace('\n', '\\n') + '"'


def php_str(v):
    return "'" + v.replace('\\', '\\\\').replace("'", "\\'") + "'"


def version():
    text = open(os.path.join(ROOT, DOMAIN + '.php'), encoding='utf-8').read()
    return re.search(r'^ \* Version:\s*(\S+)', text, re.M).group(1)


def write_po(path, s, p, entries, lang):
    """Write the template (lang None) or a .po file with the translations in entries (see read_po)."""
    out = ['msgid ""', 'msgstr ""',
           '"Project-Id-Version: Rival Price Watch %s\\n"' % version(),
           '"MIME-Version: 1.0\\n"',
           '"Content-Type: text/plain; charset=UTF-8\\n"',
           '"Content-Transfer-Encoding: 8bit\\n"']
    if lang:
        out += ['"Language: %s\\n"' % lang, '"Plural-Forms: nplurals=1; plural=0;\\n"']
    else:
        out += ['"Plural-Forms: nplurals=INTEGER; plural=EXPRESSION;\\n"']
    out.append('"X-Domain: %s\\n"' % DOMAIN)
    out.append('')
    for v in s:
        if FORMAT_SPEC.search(v):
            out.append('#, php-format')
        out += ['msgid ' + po_str(v), 'msgstr ' + po_str(entries.get(v, [''])[0]), '']
    for a, b in p:
        out += ['#, php-format', 'msgid ' + po_str(a), 'msgid_plural ' + po_str(b)]
        if lang:
            out.append('msgstr[0] ' + po_str(entries.get(a + '\0' + b, [''])[0]))
        else:
            out += ['msgstr[0] ""', 'msgstr[1] ""']
        out.append('')
    open(path, 'w', encoding='utf-8', newline='\n').write('\n'.join(out))


def write_mo(path, pairs):
    """pairs: list of (msgid bytes, msgstr bytes), header included with empty msgid."""
    pairs = sorted(pairs, key=lambda x: x[0])
    n = len(pairs)
    ids = b''
    strs = b''
    id_tab = []
    str_tab = []
    for k, v in pairs:
        id_tab.append((len(k), len(ids)))
        ids += k + b'\0'
        str_tab.append((len(v), len(strs)))
        strs += v + b'\0'
    start = 7 * 4
    ids_off = start + n * 16
    data_off = ids_off
    id_start = data_off
    str_start = id_start + len(ids)
    out = struct.pack('<7I', 0x950412de, 0, n, start, start + n * 8, 0, 0)
    for l, o in id_tab:
        out += struct.pack('<2I', l, id_start + o)
    for l, o in str_tab:
        out += struct.pack('<2I', l, str_start + o)
    out += ids + strs
    open(path, 'wb').write(out)


def write_compiled(lang, plural_forms, messages):
    """Write languages/<domain>-<lang>.mo and .l10n.php from msgid -> msgstr.

    A plural msgid is "singular\\0plural"; its msgstr is the forms joined by "\\0".
    """
    header = 'Content-Type: text/plain; charset=UTF-8\nLanguage: %s\nPlural-Forms: %s\n' % (lang, plural_forms)
    pairs = [(b'', header.encode())] + [(k.encode(), v.encode()) for k, v in messages.items()]
    write_mo(os.path.join(LANG, '%s-%s.mo' % (DOMAIN, lang)), pairs)

    lines = ['<?php', "return ['domain'=>'%s','plural-forms'=>%s,'language'=>'%s','messages'=>[" % (DOMAIN, php_str(plural_forms), lang)]
    for k, v in messages.items():
        lines.append('%s=>%s,' % (php_nul(k), php_nul(v)))
    lines.append(']];')
    open(os.path.join(LANG, '%s-%s.l10n.php' % (DOMAIN, lang)), 'w', encoding='utf-8', newline='\n').write('\n'.join(lines) + '\n')


def php_nul(v):
    """PHP string literal; a NUL (plural separator) is written as "\\0"."""
    return php_str(v).replace('\0', "'.\"\\0\".'") if '\0' in v else php_str(v)


def po_unquote(line):
    body = line.strip()[1:-1]
    out, i = [], 0
    while i < len(body):
        c = body[i]
        if c == '\\' and i + 1 < len(body):
            n = body[i + 1]
            out.append({'n': '\n', 't': '\t', '"': '"', '\\': '\\'}.get(n, n))
            i += 2
            continue
        out.append(c)
        i += 1
    return ''.join(out)


def read_po(path):
    """Read a .po file. Returns (header dict, {msgid: [msgstr forms]}).

    A plural entry is keyed "singular\\0plural". Fuzzy and empty entries are left out.
    """
    entries, header = {}, {}
    cur, field, fuzzy = {}, None, False

    def flush():
        if 'msgid' not in cur:
            return
        key = cur['msgid'] + ('\0' + cur['msgid_plural'] if 'msgid_plural' in cur else '')
        forms = [cur[k] for k in sorted((k for k in cur if k.startswith('msgstr')), key=lambda k: int(k[7:-1]) if '[' in k else 0)]
        if cur['msgid'] == '':
            for line in (forms[0] if forms else '').split('\n'):
                if ':' in line:
                    name, val = line.split(':', 1)
                    header[name.strip()] = val.strip()
        elif not fuzzy and forms and any(forms):
            entries[key] = forms

    for raw in open(path, encoding='utf-8').read().splitlines():
        line = raw.strip()
        if not line:
            flush()
            cur, field, fuzzy = {}, None, False
            continue
        if line.startswith('#'):
            if line.startswith('#,') and 'fuzzy' in line:
                fuzzy = True
            continue
        if line.startswith('"'):
            if field:
                cur[field] += po_unquote(line)
            continue
        m = re.match(r'(msgid_plural|msgid|msgstr\[\d+\]|msgstr|msgctxt)\s+(".*")$', line)
        if m:
            if m.group(1) == 'msgid' and 'msgid' in cur:
                flush()
                cur, fuzzy = {}, False
            field = m.group(1)
            cur[field] = po_unquote(m.group(2))
    flush()
    return header, entries


def main():
    os.makedirs(LANG, exist_ok=True)
    s, p = scan()
    write_po(os.path.join(LANG, DOMAIN + '.pot'), s, p, {}, None)
    persian = os.path.join(LANG, DOMAIN + '-fa_IR.po')
    write_po(persian, s, p, read_po(persian)[1], 'fa_IR')
    print('strings:', len(s), 'plurals:', len(p))

    for path in sorted(glob.glob(os.path.join(LANG, DOMAIN + '-*.po'))):
        lang = os.path.basename(path)[len(DOMAIN) + 1:-3]
        header, entries = read_po(path)
        plural_forms = header.get('Plural-Forms', '').strip().rstrip(';') + ';' if header.get('Plural-Forms') else 'nplurals=2; plural=(n != 1);'
        msgs, lost = {}, []
        for v in s:
            got = entries.get(v)
            if got and got[0]:
                msgs[v] = got[0]
            else:
                lost.append(v)
        for a, b in p:
            got = entries.get(a + '\0' + b)
            if got and all(got):
                msgs[a + '\0' + b] = '\0'.join(got)
            else:
                lost.append(a)
        write_compiled(lang, plural_forms, msgs)
        print('%s: translated %d of %d' % (lang, len(msgs), len(s) + len(p)))
        for m in lost:
            print('   untranslated:', m)


if __name__ == '__main__':
    main()
