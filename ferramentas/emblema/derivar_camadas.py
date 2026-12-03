"""
FPIM · Derivação das camadas animáveis do brasão a partir dos PIXELS ORIGINAIS.

Não redesenha nada: lê public/assets/img/brasao.png e lockup.png (somente leitura), separa por
máscaras de cor + geometria o anel azul, a estrela central e os dois ramos dourados, e grava em
public/assets/anim/:
  <fonte>-base.png            original com os ramos removidos e o fundo sob eles reconstruído
                              (inpainting) — só é visto enquanto os ramos oscilam ±1,5°
  <fonte>-folhas-esq.png      pixels ORIGINAIS do ramo esquerdo (resto transparente)
  <fonte>-folhas-dir.png      pixels ORIGINAIS do ramo direito
  <fonte>-anel-mascara.png    máscara (alfa) dos pixels do anel azul — recebe o brilho que percorre a órbita
  <fonte>-estrela-mascara.png máscara (alfa) da estrela — recebe o pulso de luz, sem mudar o contorno
e public/assets/css/fpim-emblema-geometria.css com centro, elipse do anel e pivôs dos ramos (em %).

Quando a animação está pausada ou o sistema pede menos movimento, o site mostra o PNG original
inteiro; as camadas só aparecem durante a animação. Uso: python3 ferramentas/emblema/derivar_camadas.py
Requer: Pillow, numpy, scipy, opencv-python-headless.
"""
import json, os, sys, hashlib
import numpy as np, cv2
from PIL import Image
from scipy import ndimage

RAIZ = os.path.abspath(os.path.join(os.path.dirname(__file__), '..', '..'))
IMG = os.path.join(RAIZ, 'public', 'assets', 'img')
OUT = os.path.join(RAIZ, 'public', 'assets', 'anim')
os.makedirs(OUT, exist_ok=True)

def sha(p): return hashlib.sha256(open(p, 'rb').read()).hexdigest()

def mascaras(A, regiao=None, centro=(113.5, 94.5), escala=1.0, calor_min=0.27):
    """A: HxWx4. regiao: onde fica o emblema (padrão: os 223 px à esquerda; o lockup tem texto à direita).
    centro: cruzamento dos braços da estrela. escala: tamanho do emblema relativo ao brasao.png."""
    r, g, b, a = (A[..., i].astype(int) for i in range(4))
    mx = np.maximum(np.maximum(r, g), b)
    H, W = a.shape
    if regiao is None:
        regiao = np.zeros_like(a, bool); regiao[:, :223] = True
    # Anel: azul/ciano luminoso (o halo azul escuro fica de fora para não "acender" o fundo).
    anel = regiao & (b > r + 35) & (b >= g - 10) & (mx > 140) & (a > 60)
    anel = ndimage.binary_opening(anel, iterations=1)
    lab, n = ndimage.label(anel); tam = ndimage.sum(anel, lab, range(1, n + 1))
    anel = np.isin(lab, [i + 1 for i, t in enumerate(tam) if t >= 25 * escala ** 2])
    # Estrela: tons quentes/claros dentro da cruz de 4 pontas centrada no cruzamento dos braços.
    cx, cy = centro
    yy, xx = np.mgrid[0:H, 0:W]
    dx, dy = np.abs(xx - cx) / escala, np.abs(yy - cy) / escala
    cruz = ((dy <= 11) & (dx <= 50)) | ((dx <= 14) & (dy <= 80)) | (dx / 50 + dy / 80 <= 0.42)
    quente = (r > b + 15) & (r > 95) & (a > 60)
    clara = (mx > 200) & (a > 120)
    estrela = regiao & cruz & (quente | clara) & ~anel
    estrela = ndimage.binary_closing(estrela, iterations=1) & regiao
    # Ramos: dourado fora da estrela e abaixo da moldura superior.
    dourado = (r > b + 18) & (g > b) & (r > 100) & (a > 50) & ((r - b) > calor_min * mx)   # dourado ≠ prata da moldura (no PNG); na placa os realces são creme
    raio = np.hypot(xx - cx, yy - cy) / escala                      # os ramos ficam DENTRO da moldura circular
    folhas = regiao & dourado & ~ndimage.binary_dilation(estrela, iterations=2) & (yy > cy - 42.5 * escala) & (raio < 79)
    # Agrupa folíolos do mesmo ramo; descarta grupos pequenos e os arcos finos da moldura dourada,
    # que ficam no alto (os ramos nascem embaixo, perto do pé da estrela, e sobem).
    lab, n = ndimage.label(ndimage.binary_dilation(folhas, iterations=4))
    manter = []
    for i, sl in enumerate(ndimage.find_objects(lab), 1):
        comp = folhas & (lab == i)
        if comp.sum() >= 30 * escala ** 2 and sl[0].stop > cy + 28 * escala:
            manter.append(i)
    folhas = folhas & np.isin(lab, manter)
    esq = folhas & (xx < cx); dir_ = folhas & (xx >= cx)
    anel = filtrar_orbita(anel)
    return anel, estrela, esq, dir_, (cx, cy)

def filtrar_orbita(anel):
    """Mantém só os pixels do anel que estão NA órbita (perto da elipse ajustada) e reajusta.
    Remove brilhos azuis soltos (ex.: halo sobre a borda da Terra na placa do hero)."""
    for _ in range(2):
        ys, xs = np.nonzero(anel)
        (ex, ey), (d1, d2), ang = cv2.fitEllipse(np.stack([xs, ys], 1).astype(np.float32))
        t = np.deg2rad(ang); c, s_ = np.cos(t), np.sin(t)
        u = ((xs - ex) * c + (ys - ey) * s_) / (d1 / 2); v = (-(xs - ex) * s_ + (ys - ey) * c) / (d2 / 2)
        rho = np.sqrt(u * u + v * v)
        fora = np.abs(rho - 1) > 0.22
        anel = anel.copy(); anel[ys[fora], xs[fora]] = False
    return anel

def suave(m, raio=1.2):
    return np.clip(cv2.GaussianBlur(m.astype(np.float32), (0, 0), raio) * 1.6, 0, 1)

def derivar(nome):
    src = os.path.join(IMG, f'{nome}.png'); h0 = sha(src)
    A = np.array(Image.open(src).convert('RGBA'))
    H, W = A.shape[:2]
    anel, estrela, esq, dir_, (cx, cy) = mascaras(A)
    # Ramos: pixels originais dentro da máscara dilatada (inclui o contorno anti-serrilhado).
    geo = {}
    for lado, m in (('esq', esq), ('dir', dir_)):
        md = ndimage.binary_dilation(m, iterations=2) & ~ndimage.binary_dilation(anel, iterations=1) & ~ndimage.binary_dilation(estrela, iterations=1)
        L = np.zeros_like(A); L[md] = A[md]
        Image.fromarray(L).save(os.path.join(OUT, f'{nome}-folhas-{lado}.png'), optimize=True)
        ys, xs = np.nonzero(m)
        # Pivô na base do ramo (ponto mais baixo e mais próximo do eixo central): ele "brota" dali.
        base = np.argsort(ys)[-max(1, len(ys) // 25):]
        px, py = xs[base].mean(), ys[base].mean()
        geo[f'folhas_{lado}'] = {'px': round(100 * px / W, 3), 'py': round(100 * py / H, 3)}
        geo.setdefault('_mascara_folhas', np.zeros((H, W), bool))
        geo['_mascara_folhas'] |= md
    # Base: original com os ramos reconstruídos por inpainting (RGB e alfa separadamente).
    mf = geo.pop('_mascara_folhas')
    m8 = (mf * 255).astype(np.uint8)   # exatamente os pixels que a camada dos ramos cobre
    rgb = cv2.inpaint(cv2.cvtColor(A[..., :3], cv2.COLOR_RGB2BGR), m8, 4, cv2.INPAINT_TELEA)
    alfa = cv2.inpaint(A[..., 3], m8, 4, cv2.INPAINT_TELEA)
    B = A.copy(); B[..., :3] = cv2.cvtColor(rgb, cv2.COLOR_BGR2RGB); B[..., 3] = alfa
    Image.fromarray(B).save(os.path.join(OUT, f'{nome}-base.png'), optimize=True)
    # Máscaras de luz (somente alfa) do anel e da estrela.
    for parte, m in (('anel', anel), ('estrela', estrela)):
        M = np.zeros((H, W, 4), np.uint8); M[..., :3] = 255; M[..., 3] = (suave(m) * 255).astype(np.uint8)
        Image.fromarray(M).save(os.path.join(OUT, f'{nome}-{parte}-mascara.png'), optimize=True)
    # Elipse do anel (órbita inclinada) por mínimos quadrados sobre os pixels do anel.
    ys, xs = np.nonzero(anel)
    (ex, ey), (d1, d2), ang = cv2.fitEllipse(np.stack([xs, ys], 1).astype(np.float32))
    if d1 < d2: d1, d2, ang = d2, d1, ang + 90
    geo['anel'] = {'cx': round(100 * ex / W, 3), 'cy': round(100 * ey / H, 3), 'largura': round(100 * d1 / W, 3),
                   'achatamento': round(d2 / d1, 4), 'inclinacao': round(((ang + 90) % 180) - 90, 2)}
    geo['estrela'] = {'cx': round(100 * cx / W, 3), 'cy': round(100 * cy / H, 3)}
    geo['proporcao'] = f'{W} / {H}'
    geo['pixels'] = {'anel': int(anel.sum()), 'estrela': int(estrela.sum()), 'folhas_esq': int(esq.sum()), 'folhas_dir': int(dir_.sum())}
    assert sha(src) == h0, 'o arquivo original não pode mudar'
    return geo, h0

def texturas_da_cena():
    """As duas placas que a cena WebGL usa (public/assets/js/cena-texturas.js): com e sem a marca."""
    import re, base64, io
    js = open(os.path.join(RAIZ, 'public', 'assets', 'js', 'cena-texturas.js')).read()
    out = {}
    for k in ('plate', 'plateNoBrand'):
        m = re.search(r'"%s":\s*"data:image/[a-z]+;base64,([A-Za-z0-9+/=]+)"' % k, js)
        out[k] = np.array(Image.open(io.BytesIO(base64.b64decode(m.group(1)))).convert('RGB'))
    return out['plate'], out['plateNoBrand']

def derivar_hero():
    """Brasão pintado na placa do hero (desktop). Base = a MESMA placa sem a marca (plateNoBrand),
    ou seja, o fundo verdadeiro sob o emblema: nenhuma reconstrução é necessária."""
    P, N = texturas_da_cena()
    dif = np.abs(P.astype(int) - N.astype(int)).max(2)
    marca = (dif > 18); marca[:60] = False; marca[:, 330:] = False       # emblema (sem a palavra FPIM)
    ys, xs = np.nonzero(marca & (dif > 40))
    x0, x1, y0, y1 = xs.min() - 10, xs.max() + 10, ys.min() - 10, ys.max() + 10
    Pc, Nc, Mc = P[y0:y1, x0:x1], N[y0:y1, x0:x1], ndimage.binary_dilation(marca[y0:y1, x0:x1], iterations=1)
    H, W = Mc.shape
    A = np.dstack([Pc, np.full((H, W), 255, np.uint8)])
    escala = (xs.max() - xs.min()) / 190.0                               # largura do emblema no brasao.png ≈ 190 px
    quente = (Pc[..., 0].astype(int) > Pc[..., 2] + 15) & (Pc.max(2) > 200) & Mc
    yq, xq = np.nonzero(quente)
    centro = (float(np.median(xq)), float(np.median(yq)))
    anel, estrela, esq, dir_, (cx, cy) = mascaras(A, regiao=Mc, centro=centro, escala=escala, calor_min=0.0)
    geo = {'recorte_placa': {'x': int(x0), 'y': int(y0), 'w': int(W), 'h': int(H)}}
    base = Pc.copy(); todas = np.zeros((H, W), bool)
    for lado, m in (('esq', esq), ('dir', dir_)):
        md = ndimage.binary_dilation(m, iterations=2) & Mc & ~ndimage.binary_dilation(anel, iterations=1) & ~ndimage.binary_dilation(estrela, iterations=1)
        L = np.zeros((H, W, 4), np.uint8); L[..., :3] = Pc; L[..., 3] = md * 255
        Image.fromarray(L).save(os.path.join(OUT, f'hero-folhas-{lado}.png'), optimize=True)
        ys_, xs_ = np.nonzero(m); sel = np.argsort(ys_)[-max(1, len(ys_) // 25):]
        geo[f'folhas_{lado}'] = {'px': round(100 * xs_[sel].mean() / W, 3), 'py': round(100 * ys_[sel].mean() / H, 3)}
        todas |= md
    base[todas] = Nc[todas]                                              # sob os ramos: o fundo real da placa
    Image.fromarray(base).save(os.path.join(OUT, 'hero-base.png'), optimize=True)
    for parte, m in (('anel', anel), ('estrela', estrela)):
        Mk = np.zeros((H, W, 4), np.uint8); Mk[..., :3] = 255; Mk[..., 3] = (suave(m, 1.0) * 255).astype(np.uint8)
        Image.fromarray(Mk).save(os.path.join(OUT, f'hero-{parte}-mascara.png'), optimize=True)
    ys_, xs_ = np.nonzero(anel)
    (ex, ey), (d1, d2), ang = cv2.fitEllipse(np.stack([xs_, ys_], 1).astype(np.float32))
    if d1 < d2: d1, d2, ang = d2, d1, ang + 90
    geo['anel'] = {'cx': round(100 * ex / W, 3), 'cy': round(100 * ey / H, 3), 'largura': round(100 * d1 / W, 3),
                   'achatamento': round(d2 / d1, 4), 'inclinacao': round(((ang + 90) % 180) - 90, 2)}
    geo['estrela'] = {'cx': round(100 * cx / W, 3), 'cy': round(100 * cy / H, 3)}
    geo['proporcao'] = f'{W} / {H}'
    geo['pixels'] = {'anel': int(anel.sum()), 'estrela': int(estrela.sum()), 'folhas_esq': int(esq.sum()), 'folhas_dir': int(dir_.sum())}
    geo['escala'] = round(float(escala), 3)
    return geo

if __name__ == '__main__':
    tudo = {}
    for nome in ('brasao', 'lockup'):
        tudo[nome], h = derivar(nome); tudo[nome]['sha256_original'] = h
    tudo['hero'] = derivar_hero()
    css = ['/* GERADO por ferramentas/emblema/derivar_camadas.py — não editar à mão. Geometria em % da imagem original. */']
    for nome, g in tudo.items():
        a = g['anel']; fe = g['folhas_esq']; fd = g['folhas_dir']
        W_, H_ = (int(x) for x in g['proporcao'].split(' / '))
        css.append(f".fpim-emblema--{nome}{{--em-proporcao:{g['proporcao']};--em-razao:{W_ / H_:.5f};--em-anel-cx:{a['cx']}%;--em-anel-cy:{a['cy']}%;"
                   f"--em-anel-l:{a['largura']}%;--em-anel-achat:{a['achatamento']};--em-anel-incl:{a['inclinacao']}deg;"
                   f"--em-estrela-cx:{g['estrela']['cx']}%;--em-estrela-cy:{g['estrela']['cy']}%;"
                   f"--em-fe-x:{fe['px']}%;--em-fe-y:{fe['py']}%;--em-fd-x:{fd['px']}%;--em-fd-y:{fd['py']}%}}")
    rc = tudo['hero']['recorte_placa']
    css.append(f".fpim-emblema--hero{{--em-placa-x:{rc['x']};--em-placa-y:{rc['y']};--em-placa-w:{rc['w']};--em-placa-h:{rc['h']}}}")
    open(os.path.join(RAIZ, 'public', 'assets', 'css', 'fpim-emblema-geometria.css'), 'w').write('\n'.join(css) + '\n')
    json.dump(tudo, open(os.path.join(OUT, 'geometria.json'), 'w'), indent=2, ensure_ascii=False)
    print(json.dumps(tudo, indent=1, ensure_ascii=False))
