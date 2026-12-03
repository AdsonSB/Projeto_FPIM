"""
FPIM — testes de navegador da revisão de 29/11/2026: cometa, cintilação, brasão animado,
controle de movimento e navegação até o Dashboard Acadêmico.

Uso: FPIM_URL=http://127.0.0.1:8080/index.php FPIM_DEMO_SENHA=... python3 testes_animacoes_navegacao.py [pasta_capturas]
"""
import os, sys, asyncio, hashlib
from playwright.async_api import async_playwright
import numpy as np
from PIL import Image

URL = os.environ.get('FPIM_URL', 'http://127.0.0.1:8080/index.php')
SENHA = os.environ['FPIM_DEMO_SENHA']
CHROME = os.environ.get('CHROME', '/usr/bin/google-chrome')
RAIZ = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
OUT = sys.argv[1] if len(sys.argv) > 1 else '/tmp/fpim_anim'
os.makedirs(OUT, exist_ok=True)
LARGURAS = [360, 390, 768, 1024, 1366, 1672, 1920]
R = []

def ok(n, c, d=''):
    R.append(('PASS' if c else 'FAIL', n)); print(('PASS ' if c else 'FAIL ') + n + (f'  [{str(d)[:220]}]' if d and not c else ''))

CONGELAR_COMETA = """t => { const tr = document.querySelector('.fpim-cometa-trilho');
  tr.getAnimations().forEach(a => { a.pause(); a.currentTime = t; });
  const n = document.querySelector('.fpim-cometa-nucleo').getBoundingClientRect(), c = document.querySelector('.fpim-cometa-cauda').getBoundingClientRect(),
        ceu = document.querySelector('.fpim-ceu').getBoundingClientRect();
  return {nx: n.x + n.width / 2 - ceu.x, ny: n.y + n.height / 2 - ceu.y, caudaDir: c.right - ceu.x, w: ceu.width}; }"""

async def entrar(ctx, usuario, card='institucional'):
    pg = await ctx.new_page(); erros = []
    pg.on('pageerror', lambda e: erros.append(str(e)))
    pg.on('console', lambda m: erros.append(m.text) if m.type == 'error' else None)
    await pg.goto(URL + '?r=login')
    sel = '.login-card-institucional' if card == 'institucional' else '.login-card-cadete'
    await pg.fill(f'{sel} input[name=login]', usuario); await pg.fill(f'{sel} input[name=senha]', SENHA)
    await pg.click(f'{sel} button[type=submit]'); await pg.wait_for_load_state('load')
    return pg, erros

async def main():
    estrelas = np.array(Image.open(os.path.join(RAIZ, 'public/assets/img/estrelas.png')).convert('RGBA')).astype(float)
    lum = (estrelas[..., 0] * .3 + estrelas[..., 1] * .59 + estrelas[..., 2] * .11) * estrelas[..., 3] / 255
    async with async_playwright() as p:
        b = await p.chromium.launch(executable_path=CHROME, args=['--use-gl=angle', '--use-angle=swiftshader', '--enable-unsafe-swiftshader'])

        # ---------------- Cometa e estrelas: login e pré-cadastro ----------------
        for rota in ['login', 'registro']:
            for w, h in [(1672, 941), (390, 844)]:
                ctx = await b.new_context(viewport={'width': w, 'height': h}); pg = await ctx.new_page(); erros = []
                pg.on('pageerror', lambda e: erros.append(str(e)))
                await pg.goto(f'{URL}?r={rota}'); await pg.wait_for_timeout(900)
                tag = f'{rota} {w}px'
                an = await pg.evaluate("""() => { const a = document.querySelector('.fpim-cometa-trilho').getAnimations()[0]; const t = a.effect.getTiming();
                    return {dur: t.duration, it: t.iterations, ease: t.easing, props: a.effect.getKeyframes().map(k => Object.keys(k).filter(x => !['offset','computedOffset','easing','composite'].includes(x)))} }""")
                ok(f'{tag}: cometa com ciclo de 10 s, infinito e linear', an['dur'] == 10000 and an['it'] == float('inf') and an['ease'] == 'linear', an)
                ok(f'{tag}: cometa anima só transform (sem left/top)', all(set(k) == {'transform'} for k in an['props']), an['props'])
                q = {t: await pg.evaluate(CONGELAR_COMETA, t * 1000) for t in [0, 2.5, 5, 7.5, 9.999, 12]}
                for t in [0, 2.5, 5, 7.5, 9.999]:
                    await pg.evaluate(CONGELAR_COMETA, t * 1000)
                    if w == 1672 or t == 5: await pg.screenshot(path=f'{OUT}/cometa_{rota}_{w}_t{t}.png')
                ok(f'{tag}: começa totalmente fora da borda direita', q[0]['nx'] > q[0]['w'], q[0])
                xs = [q[t]['nx'] for t in [0, 2.5, 5, 7.5, 9.999]]
                ok(f'{tag}: desloca da direita para a esquerda', all(a > c for a, c in zip(xs, xs[1:])), xs)
                passos = [xs[i] - xs[i + 1] for i in range(4)]
                ok(f'{tag}: velocidade constante (passos iguais a cada 2,5 s)', max(passos) - min(passos) < 2, passos)
                ok(f'{tag}: termina com núcleo e cauda fora da borda esquerda', q[9.999]['caudaDir'] < 0, q[9.999])
                q2 = await pg.evaluate(CONGELAR_COMETA, 2000)
                ok(f'{tag}: novo ciclo sem salto (12 s = 2 s)', abs(q[12]['nx'] - q2['nx']) < 1, (q[12], q2))
                cam = await pg.evaluate("""() => { const c = document.querySelector('.fpim-ceu'); const s = getComputedStyle(c);
                    return {aria: c.getAttribute('aria-hidden'), pe: s.pointerEvents, dentroCosmos: !!c.closest('.login-cosmos'), main: getComputedStyle(document.querySelector('main')).zIndex, ceuZ: s.zIndex} }""")
                atras = cam['dentroCosmos'] if rota == 'login' else (cam['main'] == '1' and cam['ceuZ'] == '0')
                ok(f'{tag}: camada decorativa (aria-hidden, sem ponteiro) atrás do conteúdo', cam['aria'] == 'true' and cam['pe'] == 'none' and atras, cam)
                # estrelas: cada brilho sobre uma estrela real do ladrilho e sem deslocamento
                pos = await pg.evaluate("""() => { const c = document.querySelector('.fpim-ceu').getBoundingClientRect();
                    return [...document.querySelectorAll('.fpim-cintila')].slice(0, 40).map(e => { const r = e.getBoundingClientRect(); return [r.x + r.width / 2 - c.x, r.y + r.height / 2 - c.y]; }) }""")
                sobre = sum(1 for x, y in pos if lum[int(round(y)) % 600, int(round(x)) % 600] > 150)
                ok(f'{tag}: cada cintilação fica sobre uma estrela real de estrelas.png', sobre == len(pos) and len(pos) > 0, f'{sobre}/{len(pos)}')
                await pg.wait_for_timeout(1500)
                pos2 = await pg.evaluate("""() => { const c = document.querySelector('.fpim-ceu').getBoundingClientRect();
                    return [...document.querySelectorAll('.fpim-cintila')].slice(0, 40).map(e => { const r = e.getBoundingClientRect(); return [r.x + r.width / 2 - c.x, r.y + r.height / 2 - c.y]; }) }""")
                ok(f'{tag}: estrelas não se deslocam (só brilho)', pos == pos2)
                props = await pg.evaluate("() => document.querySelector('.fpim-cintila').getAnimations()[0].effect.getKeyframes().flatMap(k => Object.keys(k)).filter(x => !['offset','computedOffset','easing','composite'].includes(x))")
                ok(f'{tag}: cintilação anima só opacidade', set(props) == {'opacity'}, props)
                durs = await pg.evaluate("() => [...new Set([...document.querySelectorAll('.fpim-cintila')].map(e => getComputedStyle(e).animationDuration))]")
                ok(f'{tag}: durações variadas entre 3,5 e 7 s (não piscam juntas)', len(durs) >= 4 and all(3.5 <= float(d[:-1]) <= 7 for d in durs), durs)
                ok(f'{tag}: sem erros de JavaScript', not erros, erros)
                await ctx.close()

        # ---------------- Controle de movimento: pausa, memória, aba oculta, sistema ----------------
        ctx = await b.new_context(viewport={'width': 1366, 'height': 900}); pg = await ctx.new_page()
        await pg.goto(URL + '?r=login'); await pg.wait_for_timeout(1500)
        cards0 = await pg.evaluate("() => [...document.querySelectorAll('.login-card')].map(c => { const r = c.getBoundingClientRect(); return [r.x, r.y, r.width, r.height]; })")
        await pg.click('#loginMovBtn'); await pg.wait_for_timeout(200)
        st = await pg.evaluate("""() => ({cls: document.documentElement.classList.contains('fpim-mov-pausado'), txt: document.querySelector('#loginMovBtn').textContent,
            pressed: document.querySelector('#loginMovBtn').getAttribute('aria-pressed'),
            css: document.querySelectorAll('.fpim-ceu *, .fpim-emblema *').length && [...document.querySelectorAll('.fpim-cometa-trilho, .fpim-cintila')].every(e => getComputedStyle(e).animationPlayState === 'paused'),
            smil: [...document.querySelectorAll('svg[data-fpim-smil]')].every(s => s.animationsPaused()),
            cena: !!(window.FPIM_CENA && window.FPIM_CENA.pausado),
            emblemaOriginal: getComputedStyle(document.querySelector('.login-identidade-brasao .fpim-em-original')).visibility,
            emblemaAnim: getComputedStyle(document.querySelector('.login-identidade-brasao .fpim-em-anim')).visibility})""")
        ok('Pausar (login): cometa e estrelas param', st['css'], st)
        ok('Pausar (login): tecido SMIL das bandeiras para', st['smil'])
        ok('Pausar (login): cena WebGL (Terra/estação) para', st['cena'])
        ok('Pausar (login): brasão volta ao PNG original (camadas ocultas)', st['emblemaOriginal'] == 'visible' and st['emblemaAnim'] == 'hidden', st)
        ok('Pausar (login): botão informa o estado (Retomar animações, aria-pressed=true)', st['txt'] == 'Retomar animações' and st['pressed'] == 'true', st)
        await pg.wait_for_timeout(1200)
        cards1 = await pg.evaluate("() => [...document.querySelectorAll('.login-card')].map(c => { const r = c.getBoundingClientRect(); return [r.x, r.y, r.width, r.height]; })")
        ok('Cards do login nunca se movem', cards0 == cards1)
        await pg.goto(URL + '?r=registro'); await pg.wait_for_timeout(500)
        st2 = await pg.evaluate("() => ({cls: document.documentElement.classList.contains('fpim-mov-pausado'), txt: document.querySelector('.fpim-mov-rodape').textContent})")
        ok('Pausa vale também no pré-cadastro (mesma sessão) e o botão mostra "Retomar"', st2['cls'] and st2['txt'] == 'Retomar animações', st2)
        await pg.click('.fpim-mov-rodape'); await pg.wait_for_timeout(200)
        ok('Retomar no pré-cadastro reativa o cometa', await pg.evaluate("() => getComputedStyle(document.querySelector('.fpim-cometa-trilho')).animationPlayState === 'running'"))
        await pg.evaluate("() => { Object.defineProperty(document, 'hidden', {configurable: true, get: () => true}); document.dispatchEvent(new Event('visibilitychange')); }")
        ok('Aba em segundo plano congela os efeitos (sem mudar a escolha)', await pg.evaluate("() => document.documentElement.classList.contains('fpim-aba-oculta') && getComputedStyle(document.querySelector('.fpim-cometa-trilho')).animationPlayState === 'paused' && !document.documentElement.classList.contains('fpim-mov-pausado')"))
        await ctx.close()
        ctx = await b.new_context(viewport={'width': 1366, 'height': 900}, reduced_motion='reduce'); pg = await ctx.new_page()
        for rota in ['login', 'registro']:
            await pg.goto(f'{URL}?r={rota}'); await pg.wait_for_timeout(400)
            r = await pg.evaluate("""() => ({cometa: getComputedStyle(document.querySelector('.fpim-cometa-trilho')).display,
                btn: [...document.querySelectorAll('[data-fpim-movimento]')].map(b => [b.disabled, b.textContent]),
                original: getComputedStyle(document.querySelector('.marca-brasao .fpim-em-original')).visibility})""")
            ok(f'Reduzir movimento ({rota}): cometa oculto, brasão original, botão desativado com aviso', r['cometa'] == 'none' and r['original'] == 'visible' and all(d and t == 'Animações reduzidas (sistema)' for d, t in r['btn']), r)
        await ctx.close()

        # ---------------- Brasão ----------------
        ctx = await b.new_context(viewport={'width': 1672, 'height': 941}); pg = await ctx.new_page()
        await pg.goto(URL); await pg.wait_for_timeout(2500)
        srcs = await pg.evaluate("() => [...document.querySelectorAll('.fpim-em-original')].map(i => i.getAttribute('src'))")
        ok('Brasão usa o arquivo ORIGINAL (assets/img/brasao.png e lockup.png)', set(srcs) <= {'assets/img/brasao.png', 'assets/img/lockup.png'} and srcs, srcs)
        info = await pg.evaluate("""() => { const e = document.querySelector('.marca-brasao'); const g = s => e.querySelector(s).getAnimations()[0];
            const kf = a => a.effect.getKeyframes().map(k => k.transform || k.opacity);
            return {anel: [g('.fpim-em-giro').effect.getTiming().duration, g('.fpim-em-giro').effect.getTiming().easing, kf(g('.fpim-em-giro'))],
                    estrela: [g('.fpim-em-estrela').effect.getTiming().duration, kf(g('.fpim-em-estrela'))],
                    fe: [g('.fpim-em-folhas-esq').effect.getTiming().duration, kf(g('.fpim-em-folhas-esq'))],
                    fd: [g('.fpim-em-folhas-dir').effect.getTiming().duration, kf(g('.fpim-em-folhas-dir'))],
                    conjunto: e.getAnimations().length + getComputedStyle(e).animationName}; }""")
        ok('Anel: giro contínuo de 18 s, linear', info['anel'][0] == 18000 and info['anel'][1] == 'linear', info['anel'])
        ok('Estrela: pulso de luz entre 4 e 7 s (opacidade ≤ 0,3: sem estourar o branco)', 4000 <= info['estrela'][0] <= 7000 and max(float(x) for x in info['estrela'][1]) <= 0.3, info['estrela'])
        amp = [abs(float(t.split('(')[1].split('deg')[0])) for t in info['fe'][1] + info['fd'][1] if 'deg' in t]
        ok('Folhas: ondulação de até 1,5° com fases diferentes', max(amp) <= 1.5 and info['fe'][0] != info['fd'][0], info)
        ok('O conjunto do brasão não gira nem balança (só as partes internas)', info['conjunto'] == '0none', info['conjunto'])
        r0 = await pg.evaluate("() => [...document.querySelectorAll('.fpim-emblema')].map(e => { const r = e.getBoundingClientRect(); return [r.x, r.y, r.width, r.height]; })")
        await pg.wait_for_timeout(1500)
        r1 = await pg.evaluate("() => [...document.querySelectorAll('.fpim-emblema')].map(e => { const r = e.getBoundingClientRect(); return [r.x, r.y, r.width, r.height]; })")
        ok('Caixas do brasão (navbar e hero) não mudam de posição/tamanho', r0 == r1)
        hero = await pg.evaluate("""() => { const h = document.querySelector('.cena-full').getBoundingClientRect(), e = document.querySelector('.fpim-emblema--hero').getBoundingClientRect();
            const k = h.width / 1672; return [(e.x - h.x) / k, (e.y - h.y) / k, e.width / k, e.height / k]; }""")
        ok('Brasão do hero sobreposto exatamente ao da placa (x 118, y 61, 211×193 na placa)', all(abs(a - b) < 1.5 for a, b in zip(hero, [118, 61, 211, 193])), hero)
        ok('Regressão: o lockup do celular continua oculto no desktop (≥1280 px)', await pg.evaluate("() => getComputedStyle(document.querySelector('.hero-lockup')).display === 'none'"))
        await pg.screenshot(path=f'{OUT}/home_1672.png')
        await ctx.close()

        # ---------------- Navegação até o Dashboard por perfil ----------------
        for usuario, card, deve in [('vice.diretoria', 'institucional', True), ('admin.demo', 'institucional', True),
                                    ('docente.demo01', 'institucional', False), ('func.demo01', 'institucional', False), ('cadete.demo001', 'cadete', False)]:
            ctx = await b.new_context(viewport={'width': 1672, 'height': 941}); pg, erros = await entrar(ctx, usuario, card)
            await pg.goto(URL); await pg.wait_for_timeout(600)
            atalho = await pg.locator('.fpim-atalho-dash').count()
            await pg.goto(URL + '?r=painel'); await pg.wait_for_timeout(300)
            topo = await pg.locator('#menu .menu-dash').count(); campus = await pg.locator('.painel-nav a[href*="r=dashboard"]').count()
            ok(f'{usuario}: Dashboard na home ({atalho}), na barra ({topo}) e no Campus ({campus}) ' + ('visível' if deve else 'ausente'),
               (atalho == 1 and topo == 1 and campus == 1) if deve else (atalho == topo == campus == 0))
            if deve:
                await pg.goto(URL); await pg.wait_for_timeout(500)
                await pg.click('.fpim-atalho-dash'); await pg.wait_for_load_state('load')
                ok(f'{usuario}: atalho da home abre o Dashboard Acadêmico real', 'r=dashboard' in pg.url and await pg.locator('h1', has_text='Dashboard Acadêmico').count() == 1, pg.url)
                ok(f'{usuario}: item ativo marcado com aria-current', await pg.locator('.painel-nav a[aria-current="page"]', has_text='Dashboard Acadêmico').count() == 1)
            ok(f'{usuario}: sem erros de JavaScript/CSP na navegação', not erros, erros)
            if not deve:
                resp = await pg.goto(URL + '?r=dashboard')   # o 403 é intencional (e o navegador o registra no console)
                ok(f'{usuario}: URL direta do dashboard → 403', resp.status == 403, resp.status)
            await ctx.close()
        # celular: menu hambúrguer da home
        ctx = await b.new_context(viewport={'width': 390, 'height': 844}, is_mobile=True, has_touch=True); pg, _ = await entrar(ctx, 'vice.diretoria')
        await pg.goto(URL); await pg.wait_for_timeout(500)
        await pg.click('#menuBtn'); await pg.wait_for_timeout(400)
        vis = await pg.locator('#menu .menu-dash').is_visible()
        ok('Celular: "Dashboard Acadêmico" aparece no menu hambúrguer da home', vis)
        await pg.screenshot(path=f'{OUT}/home_390_menu_diretoria.png')
        await ctx.close()
        # teclado: o atalho da home é alcançável por Tab e abre com Enter
        ctx = await b.new_context(viewport={'width': 1672, 'height': 941}); pg, _ = await entrar(ctx, 'vice.diretoria')
        await pg.goto(URL); await pg.wait_for_timeout(500)
        alcancou = False
        for _ in range(40):
            await pg.keyboard.press('Tab')
            if await pg.evaluate("() => document.activeElement && document.activeElement.classList.contains('fpim-atalho-dash')"):
                alcancou = True; break
        ok('Teclado: Tab alcança o atalho Dashboard na home', alcancou)
        if alcancou:
            async with pg.expect_navigation():
                await pg.keyboard.press('Enter')
            ok('Teclado: Enter abre o Dashboard Acadêmico', 'r=dashboard' in pg.url, pg.url)
        await ctx.close()
        # visitante
        ctx = await b.new_context(viewport={'width': 1672, 'height': 941}); pg = await ctx.new_page()
        await pg.goto(URL); await pg.wait_for_timeout(400)
        ok('Visitante: nenhum link de Dashboard e "Portal do Cadete" mantido', await pg.locator('.menu-dash, .fpim-atalho-dash').count() == 0 and await pg.locator('.btn-portal', has_text='Portal do Cadete').count() == 1)
        resp = await pg.goto(URL + '?r=dashboard')
        ok('Visitante: URL direta do dashboard leva ao login', 'r=login' in pg.url, pg.url)
        await ctx.close()

        # ---------------- Sem rolagem horizontal nas larguras pedidas ----------------
        ctx = await b.new_context(viewport={'width': 1366, 'height': 900}); pg, _ = await entrar(ctx, 'vice.diretoria')
        for w in LARGURAS:
            await pg.set_viewport_size({'width': w, 'height': 900})
            for rota in ['', '?r=dashboard', '?r=painel']:
                await pg.goto(URL + rota); await pg.wait_for_timeout(250)
                sw = await pg.evaluate('document.documentElement.scrollWidth')
                ok(f'Diretoria {w}px {rota or "home"}: sem rolagem horizontal', sw <= w, sw)
        await ctx.close()
        ctx = await b.new_context(viewport={'width': 1366, 'height': 900}); pg = await ctx.new_page()
        for w in LARGURAS:
            await pg.set_viewport_size({'width': w, 'height': 900})
            for rota in ['?r=login', '?r=registro']:
                await pg.goto(URL + rota); await pg.wait_for_timeout(250)
                sw = await pg.evaluate('document.documentElement.scrollWidth')
                ok(f'Visitante {w}px {rota}: sem rolagem horizontal', sw <= w, sw)
        await ctx.close()
        await b.close()

    # Arquivos-mestre intactos
    esperado = {'hero-cena.jpg': '22c7b2ffde1d56b7e8cd096680500781d6feb91f42c54609cb7703d4f42f2f86', 'hero-cena-mobile.jpg': '36c45a8ac88a0bbc0b2cd94fab8c73a4ee579a27b2c869def712aa086e610bc9',
                'brasao.png': '8e4c2722f94e16215e7c8cb1ca4354575c98a6dd6af64a4655537322ddae596c', 'lockup.png': 'e0a586966cdebbe9d3f6d194b88e292372ef24ade350e53e82c158b1001f3f98',
                'fpim-wordmark.png': '7c00502d30d70a8160260cd3914dd5d6582dc402d723449b30347d57f39400bc', 'estrelas.png': 'c6d9eae2d87ef7e94446efe2dbdc98fccb96d15eac8b89b7410b5b57e32984a0'}
    for nome, h in esperado.items():
        real = hashlib.sha256(open(os.path.join(RAIZ, 'public/assets/img', nome), 'rb').read()).hexdigest()
        ok(f'SHA-256 inalterado: {nome}', real == h, real)

    f = [r for r in R if r[0] == 'FAIL']
    print(f'\nTotal: {len(R)} | PASS: {len(R) - len(f)} | FAIL: {len(f)}')
    with open(os.path.join(os.path.dirname(__file__), 'resultado_animacoes_navegacao.md'), 'w', encoding='utf-8') as fh:
        fh.write(f'# Resultado — animações e navegação (Chrome/Playwright)\n\nTotal: **{len(R)}** · PASS: **{len(R)-len(f)}** · FAIL: **{len(f)}**\n\n| Resultado | Verificação |\n|---|---|\n')
        for r in R: fh.write(f'| {r[0]} | {r[1].replace("|", "/")} |\n')
    sys.exit(1 if f else 0)

asyncio.run(main())
