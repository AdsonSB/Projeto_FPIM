"""
FPIM — bateria de testes automatizados da homepage e da navegação (Playwright + Chrome).
Uso:  python3 testes_fpim.py <url_do_index> [pasta_saida]
Ex.:  python3 testes_fpim.py file:///caminho/site/index.html ./saida
Requer: pip install playwright numpy pillow  (e um Chrome/Chromium instalado)
"""
import sys, os, json, asyncio, io
import numpy as np
from PIL import Image
from playwright.async_api import async_playwright

URL = sys.argv[1] if len(sys.argv) > 1 else 'file://' + os.path.abspath('../site/index.html')
OUT = sys.argv[2] if len(sys.argv) > 2 else 'saida'
AXE = os.environ.get('AXE_JS')  # caminho opcional para axe.min.js (acessibilidade)
CHROME = os.environ.get('CHROME', '/usr/bin/google-chrome')
os.makedirs(OUT, exist_ok=True)
R = []  # (status, nome, detalhe)

def ok(nome, cond, det=''):
    R.append(('PASS' if cond else 'FAIL', nome, det)); print(('PASS ' if cond else 'FAIL ') + nome + (f'  [{det}]' if det else ''))

def img(b): return np.array(Image.open(io.BytesIO(b)).convert('RGB')).astype(np.int16)

LARGURAS = [(360, 780), (375, 812), (390, 844), (430, 932), (768, 1024), (1024, 768), (1280, 800), (1440, 900), (1672, 941), (1920, 1080), (844, 390), (667, 375)]

async def nova(b, w, h, reduzido=False, csp=True):
    ctx = await b.new_context(bypass_csp=not csp, viewport={'width': w, 'height': h}, is_mobile=w < 700 or h < 450, has_touch=w < 1100,
                              reduced_motion='reduce' if reduzido else 'no-preference')
    pg = await ctx.new_page(); erros = []
    pg.on('pageerror', lambda e: erros.append('pageerror: ' + str(e)))
    pg.on('console', lambda m: erros.append('console: ' + m.text) if m.type == 'error' else None)
    pg.on('requestfailed', lambda r: erros.append('falha: ' + r.url[-60:]))
    return ctx, pg, erros

async def layouts(b):
    for w, h in LARGURAS:
        ctx, pg, erros = await nova(b, w, h)
        await pg.goto(URL, wait_until='load')
        H = await pg.evaluate('document.documentElement.scrollHeight')
        for y in range(0, H, h // 2):
            await pg.evaluate(f'scrollTo(0,{y})'); await pg.wait_for_timeout(40)
        await pg.evaluate('scrollTo(0,0)'); await pg.wait_for_timeout(1500)
        info = await pg.evaluate('''() => {
          const vis = e => { const r = e.getBoundingClientRect(); const s = getComputedStyle(e); return r.width > 0 && r.height > 0 && s.visibility !== 'hidden' && e.closest('.pagina.ativa,header'); };
          const imgs = [...document.images].filter(vis);
          const quebradas = imgs.filter(i => !i.complete || !i.naturalWidth).map(i => i.src.split('/').pop());
          // menor fonte de texto relevante visível (ignora micro-legenda decorativa do logotipo)
          let menor = 99, onde = '';
          document.querySelectorAll('.pagina.ativa *, .topo *').forEach(e => {
            if (!vis(e) || e.closest('.marca-txt') ) return;
            const t = [...e.childNodes].some(n => n.nodeType === 3 && n.textContent.trim().length > 2); if (!t) return;
            const f = parseFloat(getComputedStyle(e).fontSize); if (f < menor) { menor = f; onde = e.className || e.tagName; }
          });
          // alvos de toque (somente telas de toque)
          const pequenos = [...document.querySelectorAll('.pagina.ativa a, .pagina.ativa button, .topo-in > * a, .topo-in button')].filter(vis)
            .filter(e => !e.closest('.menu') ).map(e => { const r = e.getBoundingClientRect(); return [e.textContent.trim().slice(0,24) || e.getAttribute('aria-label'), Math.round(r.width), Math.round(r.height)]; })
            .filter(x => x[2] < 40 || x[1] < 40);
          // .multiverso-fx: camada decorativa com overflow:hidden (recortada pelo próprio contêiner, não causa rolagem)
          const fora = [...document.querySelectorAll('.pagina.ativa *')].filter(vis).filter(e => { const r = e.getBoundingClientRect(); return r.right > innerWidth + 1 && !e.closest('.atalhos') && !e.closest('.multiverso-fx'); }).map(e => e.className).slice(0, 5);
          return { sw: document.documentElement.scrollWidth, cw: document.documentElement.clientWidth, quebradas, menor, onde, pequenos, fora, cenas: window.FPIM_CENA ? FPIM_CENA.ativas : -1 };
        }''')
        await pg.screenshot(path=f'{OUT}/home_{w}x{h}.png', full_page=True)
        nome = f'{w}x{h}'
        ok(f'[{nome}] sem rolagem horizontal da página', info['sw'] <= info['cw'], f"scrollWidth {info['sw']} / {info['cw']}")
        ok(f'[{nome}] nenhum elemento além da borda direita', not info['fora'], ','.join(map(str, info['fora'])))
        ok(f'[{nome}] nenhuma imagem visível quebrada', not info['quebradas'], ','.join(info['quebradas']))
        ok(f'[{nome}] sem erros de JavaScript/recursos', not erros, '; '.join(erros)[:200])
        ok(f'[{nome}] menor texto visível ≥ 11 px', info['menor'] >= 11, f"{info['menor']}px em {info['onde']}")
        if w < 1100:
            ok(f'[{nome}] alvos de toque ≥ 40 px', not info['pequenos'], json.dumps(info['pequenos'], ensure_ascii=False)[:240])
        ok(f'[{nome}] cena WebGL ativa ({"1" if w >= 1280 else "2"} canvas)', info['cenas'] == (1 if w >= 1280 else 2), f"cenas={info['cenas']}")
        await ctx.close()

async def animacao(b):
    ctx, pg, erros = await nova(b, 1672, 941)
    await pg.goto(URL); await pg.wait_for_timeout(1800)
    async def quadro(t):
        await pg.evaluate(f'FPIM_CENA.pausar();FPIM_CENA.instante({t})'); await pg.wait_for_timeout(120)
        return img(await pg.screenshot(clip={'x': 0, 'y': 0, 'width': 1672, 'height': 470}))
    q = {t: await quadro(t) for t in [0, 6, 12, 24, 36, 48]}
    for t, a in q.items(): Image.fromarray(a.astype(np.uint8)).save(f'{OUT}/quadro_t{t:02d}.png')
    reg = {'subtítulo': (330, 165, 560, 225), 'lema': (120, 236, 530, 278), 'CTAs': (95, 286, 565, 334), 'cartão Sede': (1340, 95, 1630, 305), 'menu': (250, 4, 1290, 46)}
    for n, (x0, y0, x1, y1) in reg.items():
        d = max(np.abs(q[0][y0:y1, x0:x1] - q[t][y0:y1, x0:x1]).mean() for t in q)
        ok(f'Interface estática durante a animação: {n}', d < 0.3, f'diferença média máx. {d:.3f}')
    terra = np.abs(q[0][100:330, 0:140] - q[48][100:330, 0:140]).mean()
    ok('Terra gira (superfície muda em 48 s)', terra > 3, f'{terra:.2f}')
    # contorno fixo: a faixa de espaço logo fora do disco não muda
    yy, xx = np.mgrid[0:470, 0:300]; anel = (np.hypot(xx - 10.5, yy - 228) > 150) & (np.hypot(xx - 10.5, yy - 228) < 165) & (yy > 60)
    # 29/11/2026: o brasão da placa agora tem animação interna (pedido do usuário); o retângulo dele
    # (placa x 118–329, y 61–254) é excluído desta verificação, que trata só do deslocamento da Terra.
    anel &= ~((xx >= 118) & (xx <= 329) & (yy >= 61) & (yy <= 254))
    fora = np.abs(q[0][:, :300][anel] - q[48][:, :300][anel]).mean()
    ok('Terra não se desloca (anel externo ao disco estável)', fora < 1.0, f'{fora:.2f}')
    cid = np.abs(q[0][120:300, 680:1330] - q[12][120:300, 680:1330]).mean()
    ok('Megaestação se move (t=0 vs pico do giro)', cid > 3, f'{cid:.2f}')
    import cv2
    def desloc(a, c, y0, y1, x0, x1):
        g1 = cv2.cvtColor(a[y0:y1, x0:x1].astype(np.uint8), cv2.COLOR_RGB2GRAY).astype(np.float32)
        g2 = cv2.cvtColor(c[y0:y1, x0:x1].astype(np.uint8), cv2.COLOR_RGB2GRAY).astype(np.float32)
        (dx, dy), _ = cv2.phaseCorrelate(g1, g2); return dx, dy
    torre = desloc(q[0], q[12], 60, 200, 985, 1085)
    fundo = desloc(q[0], q[12], 135, 175, 820, 960)
    frente = desloc(q[0], q[12], 300, 360, 780, 900)
    ok('Giro em torno do eixo central: torre quase parada, fundo e frente do anel em sentidos opostos',
       abs(torre[0]) < 3 and fundo[0] * frente[0] < 0 and abs(fundo[0]) > abs(torre[0]),
       f'dx torre {torre[0]:.1f}px · fundo {fundo[0]:.1f}px · frente {frente[0]:.1f}px')
    ok('Sem deslocamento vertical da estação (não "flutua")', max(abs(torre[1]), abs(fundo[1]), abs(frente[1])) < 3, f'dy máx {max(abs(torre[1]),abs(fundo[1]),abs(frente[1])):.1f}px')
    # continuidade: quadros consecutivos (1/30 s) nunca diferem muito → sem saltos
    piores = []
    for t in [0, 11.9, 23.95, 47.95, 359.95, 719.95]:
        a = await quadro(t); c = await quadro(t + 1 / 30)
        piores.append(float(np.abs(a - c).mean()))
    ok('Sem saltos entre quadros consecutivos (inclui fim de ciclos e volta completa da Terra)', max(piores) < 1.5, ', '.join(f'{x:.2f}' for x in piores))
    loop = np.abs((await quadro(0))[120:310, 760:1190] - (await quadro(240))[120:310, 760:1190])
    ok('Giro da estação fecha o ciclo (t=0 vs t=240 s, mesma pose)', loop.mean() < 6, f'{loop.mean():.2f} (diferença residual = luzes em fase diferente)')
    # pausa real
    await pg.evaluate('FPIM_CENA.retomar()'); await pg.wait_for_timeout(300)
    await pg.click('#movBtn'); await pg.wait_for_timeout(300)
    a = img(await pg.screenshot(clip={'x': 0, 'y': 60, 'width': 1400, 'height': 300})); await pg.wait_for_timeout(1500)
    c = img(await pg.screenshot(clip={'x': 0, 'y': 60, 'width': 1400, 'height': 300}))
    ok('Botão "Pausar animações" congela a cena', np.abs(a - c).mean() < 0.05 and await pg.get_attribute('#movBtn', 'aria-pressed') == 'true')
    await pg.click('#movBtn'); await pg.wait_for_timeout(1500)
    c2 = img(await pg.screenshot(clip={'x': 0, 'y': 60, 'width': 1400, 'height': 300}))
    ok('Botão retoma a animação', np.abs(c - c2).mean() > 0.05)
    ok('Sem erros JS no teste de animação', not erros, '; '.join(erros)[:200])
    await ctx.close()
    ctx, pg, erros = await nova(b, 1440, 900, reduzido=True)
    await pg.goto(URL); await pg.wait_for_timeout(1200)
    n = await pg.evaluate('FPIM_CENA.ativas'); vis = await pg.evaluate("getComputedStyle(document.querySelector('.cena-estatica')).display!=='none'")
    ok('prefers-reduced-motion: nenhuma animação, arte estática aprovada exibida', n == 0 and vis, f'cenas={n}')
    await ctx.close()

async def navegacao(b):
    ctx, pg, erros = await nova(b, 1440, 900)
    await pg.goto(URL); await pg.wait_for_timeout(600)
    rotas = {'A FPIM': 'institucional', 'Acadêmico': 'escolas', 'Infraestrutura': 'infra', 'Vida no Campus': 'vida', 'Programas Especiais': 'programas', 'Multiverso': 'multiverso', 'Arena FPIM': 'arena', 'Início': 'inicio'}
    for rot, r in rotas.items():
        await pg.click(f'.menu-link:text-is("{rot}")'); await pg.wait_for_timeout(150)
        at = await pg.evaluate("document.querySelector('.pagina.ativa').dataset.pagina")
        ok(f'Menu "{rot}" abre a página', at == r and (await pg.evaluate('location.hash')).startswith('#' + r))
    for i, (rot, r) in enumerate([('Vida Acadêmica', 'escolas'), ('Infraestrutura', 'infra'), ('Vida no Campus', 'vida'), ('Treinamento', 'arena'), ('Saúde', 'vida'), ('Segurança', 'infra'), ('Tecnologia', 'escolas'), ('Frotas', 'programas')]):
        await pg.goto(URL + '#inicio'); await pg.wait_for_timeout(100)
        await pg.click(f'.atalhos a:nth-child({i + 1})'); await pg.wait_for_timeout(150)
        ok(f'Atalho "{rot}" leva a #{r}', await pg.evaluate("document.querySelector('.pagina.ativa').dataset.pagina") == r)
    await pg.goto(URL + '#inicio')
    if os.environ.get('FPIM_PHP'):  # versão PHP: o Portal do Cadete leva ao login real
        for sel in ['.acesso-dest', '.btn-portal']:
            await pg.goto(URL + '#inicio'); await pg.wait_for_timeout(80); await pg.click(f'.pagina.ativa {sel}' if sel != '.btn-portal' else sel)
            await pg.wait_for_load_state(); ok(f'Botão {sel} leva ao login real (PHP)', 'r=login' in pg.url)
    pares = [('.cta-pri', 'ingresso'), ('.cta-sec', 'institucional'), ('.arena-btn', 'arena')] + ([] if os.environ.get('FPIM_PHP') else [('.acesso-dest', 'campus'), ('.btn-portal', 'campus')])
    for sel, r in pares:
        await pg.goto(URL + '#inicio'); await pg.wait_for_timeout(80); await pg.click(f'.pagina.ativa {sel}' if sel != '.btn-portal' else sel); await pg.wait_for_timeout(120)
        ok(f'Botão {sel} leva a #{r}', await pg.evaluate("document.querySelector('.pagina.ativa').dataset.pagina") == r)
    # submenu por teclado
    await pg.goto(URL + '#inicio'); await pg.focus('.tem-sub:nth-child(3) .sub-btn'); await pg.keyboard.press('Enter'); await pg.wait_for_timeout(150)
    aberto = await pg.evaluate("document.querySelector('.tem-sub:nth-child(3)').classList.contains('aberto')")
    await pg.keyboard.press('Escape'); await pg.wait_for_timeout(100)
    fechado = not await pg.evaluate("document.querySelector('.tem-sub:nth-child(3)').classList.contains('aberto')")
    ok('Submenu abre com Enter e fecha com Esc', aberto and fechado)
    # foco visível
    await pg.goto(URL + '#inicio'); await pg.wait_for_timeout(150); await pg.keyboard.press('Tab'); await pg.keyboard.press('Tab'); await pg.keyboard.press('Tab')
    sombra = await pg.evaluate('getComputedStyle(document.activeElement).boxShadow')
    ok('Foco do teclado visível', sombra not in ('none', ''), sombra[:40])
    # busca
    await pg.click('#buscaForm button'); await pg.wait_for_timeout(250)
    ok('Ícone de busca expande o campo', await pg.evaluate("document.activeElement.id") == 'buscaCampo')
    await pg.fill('#buscaCampo', 'arena'); await pg.keyboard.press('Enter'); await pg.wait_for_timeout(150)
    ok('Busca "arena" + Enter navega para Arena', await pg.evaluate("document.querySelector('.pagina.ativa').dataset.pagina") == 'arena')
    await pg.click('#buscaForm button'); await pg.wait_for_timeout(250)
    await pg.fill('#buscaCampo', 'xyzxyz'); await pg.wait_for_timeout(80)
    ok('Busca sem resultado informa o usuário', 'Nenhuma' in await pg.inner_text('#buscaResultados'))
    # escolas
    await pg.goto(URL + '#escolas'); await pg.wait_for_timeout(150)
    ok('8 Escolas oficiais listadas', await pg.locator('#escolaGrade .escola-card').count() == 8)
    await pg.fill('#escolaBusca', 'economia'); await pg.wait_for_timeout(80)
    ok('Busca de escola filtra', await pg.locator('#escolaGrade .escola-card').count() == 1)
    await pg.fill('#escolaBusca', ''); await pg.click('[data-filtro="Operações"]'); await pg.wait_for_timeout(80)
    ok('Filtro "Operações" mostra 2 escolas', await pg.locator('#escolaGrade .escola-card').count() == 2)
    nomes = await pg.evaluate("[...document.querySelectorAll('.escolas-lista a')].map(a=>a.textContent.trim())")
    ok('Painel da home usa nomes oficiais de escolas (sem "Defesa, Estratégia e Segurança")', not any('Defesa' in n for n in nomes), '; '.join(nomes))
    # ingresso
    await pg.goto(URL + '#ingresso')
    for v, esp in [('85', 'Aprovado'), ('76', 'Segunda tentativa'), ('50', 'não definida'), ('150', 'entre 0 e 100')]:
        await pg.fill('#nota', v); await pg.click('#notaForm button'); await pg.wait_for_timeout(60)
        ok(f'Regra de ingresso {v}%', esp in await pg.inner_text('#notaRes'))
    # campus
    await pg.goto(URL + '#campus/docente'); await pg.wait_for_timeout(100); await pg.click('#entrarCampus')
    ok('Campus Digital (docente) abre painel demonstrativo', await pg.inner_text('#campusSaud') == 'Painel Docente')
    # arena
    await pg.goto(URL + '#arena'); await pg.wait_for_timeout(100)
    ok('Transmissão mostra 26 marcadores', await pg.locator('.marcador').count() == 26)
    await pg.click('#rankMais'); ok('Ranking expande para 26 pilotos', await pg.locator('#rankLista li').count() == 26)
    await pg.focus('#aba-publico'); await pg.keyboard.press('ArrowRight'); await pg.wait_for_timeout(60)
    ok('Abas da Arena navegáveis por seta', await pg.evaluate("document.activeElement.id") == 'aba-cockpit' and await pg.is_visible('#arena-cockpit'))
    await pg.click('#aba-entrada'); await pg.click('#registrar')
    ok('Cadastro sem nome exibe erro', 'Informe' in await pg.inner_text('#registroRes'))
    await pg.fill('#piloto', 'Orion'); await pg.click('.civ:text("Vespiryn")'); await pg.click('#registrar')
    for _ in range(6): await pg.click('#fluxoProx')
    ok('Fluxo do piloto chega à sala de espera (Estou Pronto)', 'sala de espera' in await pg.inner_text('#fluxoTxt'))
    await pg.click('#aba-controle'); await pg.click('#apIniciar'); await pg.wait_for_timeout(2200); await pg.click('#apPausar')
    ok('Painel do apresentador: relógio avança e pausa', await pg.inner_text('#apRelogio') in ('00:50', '00:55', '00:45') and 'PAUSADO' in await pg.inner_text('#apEstado'), await pg.inner_text('#apRelogio'))
    await pg.click('#apProx'); ok('Próxima missão', await pg.inner_text('#apMissao') == '02/07')
    # recursos honestos
    await pg.goto(URL + '#inicio'); await pg.click('[data-previa]'); await pg.wait_for_timeout(100)
    ok('Biblioteca Multiversal informa "em desenvolvimento"', 'desenvolvimento' in await pg.inner_text('#aviso'))
    # voltar do navegador
    await pg.goto(URL + '#inicio'); await pg.click('.menu-link:text-is("Arena FPIM")'); await pg.go_back(); await pg.wait_for_timeout(150)
    ok('Botão Voltar do navegador retorna à página anterior', await pg.evaluate("document.querySelector('.pagina.ativa').dataset.pagina") == 'inicio')
    ok('Sem erros JS na navegação desktop', not erros, '; '.join(erros)[:200])
    await ctx.close()
    # mobile
    ctx, pg, erros = await nova(b, 390, 844)
    await pg.goto(URL); await pg.wait_for_timeout(400)
    await pg.click('#menuBtn'); await pg.wait_for_timeout(300)
    vis = await pg.evaluate("(()=>{const r=document.querySelector('#menu').getBoundingClientRect();return r.height>400&&getComputedStyle(document.querySelector('#menu')).visibility==='visible'})()")
    ok('Menu mobile abre em gaveta de altura total', vis)
    await pg.click('.tem-sub:nth-child(8) .sub-btn') if await pg.locator('.tem-sub:nth-child(8)').count() else None
    await pg.click('.menu-arena'); await pg.wait_for_timeout(300)
    ok('Menu mobile → Arena FPIM e fecha a gaveta', await pg.evaluate("document.querySelector('.pagina.ativa').dataset.pagina") == 'arena' and await pg.get_attribute('#menuBtn', 'aria-expanded') == 'false')
    await pg.click('#menuBtn'); await pg.keyboard.press('Escape'); await pg.wait_for_timeout(250)
    ok('Menu mobile fecha com Esc', await pg.get_attribute('#menuBtn', 'aria-expanded') == 'false')
    await pg.goto(URL + '#inicio'); await pg.wait_for_timeout(200)
    rola = await pg.evaluate("(()=>{const a=document.querySelector('.atalhos');return a.scrollWidth>a.clientWidth})()")
    ok('Atalhos em faixa horizontal rolável no celular', rola)
    ok('Sem erros JS no mobile', not erros, '; '.join(erros)[:200])
    await ctx.close()

async def acessibilidade(b):
    if not AXE or not os.path.exists(AXE): R.append(('SKIP', 'axe-core não informado (AXE_JS)', '')); return
    src = open(AXE).read()
    for (w, h) in [(1440, 900), (390, 844)]:
        ctx, pg, erros = await nova(b, w, h, csp=False)  # só para injetar o axe-core
        for rota in ['inicio', 'arena', 'ingresso']:
            await pg.goto(URL + '#' + rota); await pg.wait_for_timeout(1200)
            await pg.add_script_tag(content=src)
            res = await pg.evaluate("axe.run(document,{runOnly:['wcag2a','wcag2aa'],resultTypes:['violations']}).then(r=>r.violations.map(v=>[v.id,v.impact,v.nodes.length,v.nodes.slice(0,3).map(n=>n.target.join(' '))]))")
            graves = [v for v in res if v[1] in ('serious', 'critical')]
            ok(f'[a11y {w}px #{rota}] sem violações WCAG A/AA graves (axe-core)', not graves, json.dumps(res, ensure_ascii=False)[:300])
        await ctx.close()

async def main():
    async with async_playwright() as p:
        b = await p.chromium.launch(executable_path=CHROME, args=['--use-gl=angle', '--use-angle=swiftshader', '--enable-unsafe-swiftshader', '--ignore-gpu-blocklist'])
        await layouts(b); await animacao(b); await navegacao(b); await acessibilidade(b)
        await b.close()
    p_ = sum(1 for r in R if r[0] == 'PASS'); f_ = sum(1 for r in R if r[0] == 'FAIL')
    with open(f'{OUT}/resultado.md', 'w') as fh:
        fh.write(f'# Resultado dos testes automatizados\n\nURL: `{URL}`\n\n**{p_} aprovados · {f_} reprovados**\n\n| Status | Verificação | Detalhe |\n|---|---|---|\n')
        for s, n, d in R: fh.write(f'| {s} | {n} | {d.replace("|", "/")} |\n')
    print(f'\n{p_} PASS / {f_} FAIL')

asyncio.run(main())
