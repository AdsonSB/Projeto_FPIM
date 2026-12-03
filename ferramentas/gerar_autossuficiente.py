"""Gera um único HTML com CSS, JS, fontes e imagens embutidos (abre com duplo clique, sem pastas).
Uso: python3 gerar_autossuficiente.py ../site/index.html ../FPIM_homepage_autossuficiente.html"""
import sys, os, re, base64, mimetypes
src, dst = sys.argv[1], sys.argv[2]
base = os.path.dirname(os.path.abspath(src))
MIME = {'.woff2': 'font/woff2', '.webp': 'image/webp', '.png': 'image/png', '.jpg': 'image/jpeg', '.svg': 'image/svg+xml'}
def data_uri(path):
    ext = os.path.splitext(path)[1].lower()
    return f"data:{MIME.get(ext) or mimetypes.guess_type(path)[0]};base64," + base64.b64encode(open(path, 'rb').read()).decode()
html = open(src, encoding='utf-8').read()
def css_inline(m):
    href = m.group(1); p = os.path.join(base, href); d = os.path.dirname(p)
    css = open(p, encoding='utf-8').read()
    css = re.sub(r'url\(([^)"\']+)\)', lambda u: 'url(' + data_uri(os.path.normpath(os.path.join(d, u.group(1)))) + ')', css)
    return '<style>\n' + css + '\n</style>'
html = re.sub(r'<link rel="stylesheet" href="([^"]+)">', css_inline, html)
html = re.sub(r'<link rel="preload"[^>]+>\n?', '', html)
html = re.sub(r'<script src="([^"]+)"></script>', lambda m: '<script>\n' + open(os.path.join(base, m.group(1)), encoding='utf-8').read().replace('</script', '<\\/script') + '\n</script>', html)
html = re.sub(r'href="(assets/img/[^"]+)"', lambda m: 'href="' + data_uri(os.path.join(base, m.group(1))) + '"', html)
html = re.sub(r'src="(assets/[^"]+)"', lambda m: 'src="' + data_uri(os.path.join(base, m.group(1))) + '"', html)
open(dst, 'w', encoding='utf-8').write(html)
print(dst, round(os.path.getsize(dst) / 1e6, 2), 'MB')
