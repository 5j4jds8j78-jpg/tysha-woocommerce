"""Extract gettext strings from PHP sources (simple regex extractor, no wp-cli needed)."""
import re, sys, pathlib

PAT = re.compile(r"""\b(__|_e|esc_html__|esc_html_e|esc_attr__|esc_attr_e|_x|_n)\(\s*'((?:[^'\\]|\\.)*)'\s*,\s*(?:'((?:[^'\\]|\\.)*)'\s*,\s*)?(?:[^,()]*,\s*)?'([a-z\-]+)'\s*\)""", re.S)

def extract(root, domain):
    out = {}
    for f in sorted(pathlib.Path(root).rglob('*.php')):
        src = f.read_text(encoding='utf-8')
        for m in PAT.finditer(src):
            fn, s1, s2, dom = m.groups()
            if dom != domain:
                continue
            s1 = s1.replace("\\'", "'")
            plural = s2.replace("\\'", "'") if fn == '_n' and s2 else None
            out.setdefault(s1, plural)
    return out

if __name__ == '__main__':
    for k, v in extract(sys.argv[1], sys.argv[2]).items():
        print(repr(k), '| PLURAL:' + repr(v) if v else '')
