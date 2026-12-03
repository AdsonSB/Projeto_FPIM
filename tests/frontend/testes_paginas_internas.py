"""
FPIM — testes de navegador das páginas PHP (login, dashboard, CRUDs) com Playwright + axe-core.
Uso: FPIM_URL=http://127.0.0.1:8080/index.php FPIM_DEMO_SENHA=... AXE_JS=/caminho/axe.min.js python3 testes_paginas_internas.py
"""
import os, sys, asyncio
from playwright.async_api import async_playwright

URL = os.environ.get('FPIM_URL', 'http://127.0.0.1:8080/index.php')
SENHA = os.environ['FPIM_DEMO_SENHA']
AXE = os.environ.get('AXE_JS')
CHROME = os.environ.get('CHROME', '/usr/bin/google-chrome')
R = []

def ok(n, c, d=''):
    R.append(('PASS' if c else 'FAIL', n)); print(('PASS ' if c else 'FAIL ') + n + (f'  [{str(d)[:200]}]' if d and not c else ''))

async def axe(pg, nome):
    if not AXE: return
    await pg.evaluate(open(AXE, encoding="utf-8").read())  # via CDP: não exige relaxar a CSP da página
    v = await pg.evaluate("""async()=>{const r=await axe.run(document,{runOnly:['wcag2a','wcag2aa']});
      return r.violations.filter(x=>['serious','critical'].includes(x.impact)).map(x=>x.id+':'+x.nodes.length)}""")
    ok(f'axe WCAG A/AA sem violações graves — {nome}', not v, v)

async def entrar(ctx, usuario, tipo):
    pg = await ctx.new_page(); err = []
    pg.on('pageerror', lambda e: err.append(str(e)))
    pg.on('console', lambda m: err.append(m.text) if m.type == 'error' else None)
    await pg.goto(URL + '?r=login')
    card = '.login-card-cadete' if tipo == 'cadete' else '.login-card-institucional'
    await pg.fill(f'{card} input[name=login]', usuario); await pg.fill(f'{card} input[name=senha]', SENHA)
    await pg.click(f'{card} button[type=submit]'); await pg.wait_for_load_state('load')
    return pg, err

async def main():
    async with async_playwright() as p:
        b = await p.chromium.launch(executable_path=CHROME, args=['--use-gl=swiftshader', '--enable-unsafe-swiftshader'])
        # ---- Login: só o tecido anima; nada global se move
        for w, h in [(1672, 941), (390, 844)]:
            ctx = await b.new_context(viewport={'width': w, 'height': h}); pg = await ctx.new_page(); err = []
            pg.on('pageerror', lambda e: err.append(str(e)))
            await pg.goto(URL + '?r=login'); await pg.wait_for_timeout(800)
            box = lambda: pg.evaluate("""()=>[...document.querySelectorAll('.login-card,.login-card input,.login-card button,.login-portal h1')].map(e=>{const r=e.getBoundingClientRect();return [r.x,r.y,r.width,r.height].map(Math.round).join(',')})""")
            a = await box(); await pg.wait_for_timeout(2500); bb = await box()
            ok(f'Login {w}px: cards, campos, botões e títulos não se movem', a == bb)
            n = await pg.evaluate("document.querySelectorAll('svg.bandeira animate, svg.bandeira animateTransform').length")
            ok(f'Login {w}px: dobras do tecido animadas via SMIL ({n} animações)', n >= 6)
            anim = await pg.evaluate("""()=>[...document.querySelectorAll('.login-card *, .login-card')].filter(e=>{const s=getComputedStyle(e);return s.animationName!=='none'&&!e.closest('svg')}).map(e=>e.className.baseVal??e.className)""")
            ok(f'Login {w}px: nenhuma animação CSS em cards/campos', not anim, anim)
            sw = await pg.evaluate('document.documentElement.scrollWidth'); ok(f'Login {w}px: sem rolagem horizontal', sw <= w, sw)
            ok(f'Login {w}px: sem erros de JS', not err, err)
            await pg.click('#loginMovBtn')
            ok(f'Login {w}px: botão pausa o tecido', await pg.evaluate("[...document.querySelectorAll('svg.bandeira')].every(s=>s.animationsPaused())"))
            if w > 1000: await axe(pg, 'login')
            await ctx.close()
        ctx = await b.new_context(viewport={'width': 1280, 'height': 800}, reduced_motion='reduce'); pg = await ctx.new_page()
        await pg.goto(URL + '?r=login'); await pg.wait_for_timeout(300)
        ok('Login: prefers-reduced-motion pausa o tecido', await pg.evaluate("[...document.querySelectorAll('svg.bandeira')].every(s=>s.animationsPaused())"))
        await ctx.close()
        # ---- Páginas internas
        for usuario, tipo, rotas in [('vice.diretoria', 'inst', ['painel', 'dashboard', 'cadetes', 'cursos', 'equipe', 'academico']),
                                     ('docente.demo01', 'inst', ['painel', 'academico']), ('cadete.demo001', 'cadete', ['painel', 'perfil'])]:
            for w, h in [(1440, 900), (390, 844)]:
                ctx = await b.new_context(viewport={'width': w, 'height': h}); pg, err = await entrar(ctx, usuario, tipo)
                ok(f'{usuario} entra pelo card correto', '?r=painel' in pg.url or 'r=painel' in pg.url, pg.url)
                for r in rotas:
                    resp = await pg.goto(URL + '?r=' + r); await pg.wait_for_timeout(150)
                    sw = await pg.evaluate('document.documentElement.scrollWidth')
                    ok(f'{usuario} {w}px ?r={r}: 200 e sem rolagem horizontal', resp.status == 200 and sw <= w, (resp.status, sw))
                    if w == 1440: await axe(pg, f'{r} ({usuario})')
                ok(f'{usuario} {w}px: sem erros de JS/CSP no console', not err, err)
                await ctx.close()
        # ---- Navegação por teclado no dashboard
        ctx = await b.new_context(viewport={'width': 1440, 'height': 900}); pg, _ = await entrar(ctx, 'vice.diretoria', 'inst')
        await pg.goto(URL + '?r=dashboard')
        ok('Aba "Dashboard" marcada como página atual (aria-current)', await pg.locator('.menu-dash[aria-current="page"]').count() == 1)
        await pg.select_option('select[name=escola]', index=1); await pg.click('.dash-filtros button[type=submit], form.dash-filtros [type=submit]')
        await pg.wait_for_load_state('load'); ok('Filtro do dashboard aplica via formulário (GET)', 'escola=' in pg.url, pg.url)
        await b.close()
    f = [r for r in R if r[0] == 'FAIL']
    print(f'\nTotal: {len(R)} | PASS: {len(R)-len(f)} | FAIL: {len(f)}')
    with open(os.path.join(os.path.dirname(__file__), 'resultado_paginas_internas.md'), 'w', encoding='utf-8') as fh:
        fh.write(f'# Resultado — páginas internas (navegador)\n\nTotal: **{len(R)}** · PASS: **{len(R)-len(f)}** · FAIL: **{len(f)}**\n\n| Resultado | Verificação |\n|---|---|\n')
        for r in R: fh.write(f'| {r[0]} | {r[1].replace("|","/")} |\n')
    sys.exit(1 if f else 0)

asyncio.run(main())
