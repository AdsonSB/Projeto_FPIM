"""
FPIM — Testes avançados de integração do backend PHP/MySQL (homologação).
Requisições HTTP reais contra o servidor + conferência direta no MySQL.

Uso (senhas só por variável de ambiente — nunca no código, log ou commit):
  FPIM_URL=http://127.0.0.1:8080/index.php \
  FPIM_DEMO_SENHA=...      (senha das contas DEMO criadas por bin/popular_demo.php) \
  FPIM_DIR_USUARIO=direcao.geral FPIM_DIR_SENHA=...   (conta da direção, opcional) \
  FPIM_DB="mysql -uroot fpim" python3 tests/backend/test_backend.py

Cria e apaga registros de teste (prefixo "tst") — use somente em banco de desenvolvimento.
Nenhuma senha é impressa: as mensagens de falha cortam o corpo da resposta.
"""
import os, re, sys, random, string, subprocess, http.cookiejar, urllib.request, urllib.parse, urllib.error, html as H

URL = os.environ.get('FPIM_URL', 'http://127.0.0.1:8080/index.php')
BASE = URL.rsplit('/', 1)[0]
DEMO = os.environ['FPIM_DEMO_SENHA']
DIR_U, DIR_S = os.environ.get('FPIM_DIR_USUARIO', ''), os.environ.get('FPIM_DIR_SENHA', '')
DB = os.environ.get('FPIM_DB', 'mysql -uroot fpim').split()
RID = ''.join(random.choices(string.ascii_lowercase, k=5))
R = []
PERIODO = '2026/2'


def ok(grupo, nome, cond, det=''):
    R.append(('PASS' if cond else 'FAIL', grupo, nome))
    print(('PASS ' if cond else 'FAIL ') + f'[{grupo}] {nome}' + (f'  -> {str(det)[:180]}' if det and not cond else ''))


def sql(q):
    return subprocess.run(DB[:1] + ['--default-character-set=utf8mb4', '-N', '-B'] + DB[1:] + ['-e', q],
                          capture_output=True, text=True, check=True).stdout.strip()


class SemRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, *a, **k): return None


class Cliente:
    def __init__(self):
        self.jar = http.cookiejar.CookieJar()
        self.op = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(self.jar), SemRedirect)

    def bruto(self, url, dados=None, metodo=None):
        body = urllib.parse.urlencode(dados, doseq=True).encode() if dados is not None else None
        r = urllib.request.Request(url, data=body, method=metodo)
        try:
            resp = self.op.open(r); return resp.status, resp.headers, resp.read().decode('utf-8', 'replace')
        except urllib.error.HTTPError as e:
            return e.code, e.headers, e.read().decode('utf-8', 'replace')

    def req(self, rota='', params=None, dados=None, seguir=True, metodo=None):
        q = ({'r': rota} if rota else {}) | (params or {})
        code, hdr, txt = self.bruto(URL + ('?' + urllib.parse.urlencode(q) if q else ''), dados, metodo)
        if seguir and code in (301, 302, 303) and hdr.get('Location'):
            qs = urllib.parse.parse_qs(urllib.parse.urlparse(hdr['Location']).query)
            return self.req(qs.get('r', [''])[0], {k: v[0] for k, v in qs.items() if k != 'r'})
        return code, hdr, txt

    def csrf(self, rota, params=None):
        _, _, t = self.req(rota, params)
        m = re.search(r'name="_csrf" value="([0-9a-f]{64})"', t)
        return m.group(1) if m else ''

    def post(self, rota, dados, params=None, form=None, form_params=None, seguir=True):
        tok = self.csrf(form or rota, form_params if form_params is not None else params)
        return self.req(rota, params, dados | {'_csrf': tok}, seguir)

    def login(self, u, s, tipo=None):
        tipo = tipo or ('cadete' if u.startswith('cadete') or 'cad' in u[-4:] else 'institucional')
        return self.post('login', {'login': u, 'senha': s, 'tipo_acesso': tipo})

    def sid(self):
        return next((c.value for c in self.jar if c.name == 'FPIMSESSID'), None)


def logado(u, s=None):
    c = Cliente(); code, _, t = c.login(u, s or DEMO)
    return c, ('Sair' in t or 'logout' in t)


def linhas(t):
    corpo = re.search(r'<tbody>(.*?)</tbody>', t, re.S)
    return len(re.findall(r'<tr\b', corpo.group(1))) if corpo else 0


def total(t):
    m = re.search(r'(\d+) (?:resultado|curso|integrante|matrícula)\(s\)', t); return int(m.group(1)) if m else -1


# ------------------------------------------------------------------ 1. público e erros HTTP
def t_publico():
    g = 'público'; c = Cliente()
    for rota in ['', 'institucional', 'cursos', 'orientacao', 'login', 'registro']:
        code, hdr, t = c.req(rota)
        ok(g, f'GET ?r={rota or "(início)"} → 200', code == 200, code)
    code, hdr, _ = c.req('')
    csp = hdr.get('Content-Security-Policy', '')
    ok(g, 'CSP com script-src \'self\' e sem unsafe-inline em script', "script-src 'self'" in csp and "script-src 'self' 'unsafe-inline'" not in csp, csp)
    ok(g, 'X-Content-Type-Options nosniff', hdr.get('X-Content-Type-Options') == 'nosniff')
    _, h2, _ = Cliente().req('login')
    ck = ' '.join(v for k, v in h2.items() if k.lower() == 'set-cookie')
    ok(g, 'Cookie de sessão HttpOnly + SameSite', 'FPIMSESSID' in ck and 'httponly' in ck.lower() and 'samesite' in ck.lower(), ck[:120])
    _, _, t = c.req('')
    ok(g, 'Homepage mostra cursos do banco (um por Escola, 8 cartões)', t.count('class="cd-card') == 8, t.count('class="cd-card'))
    _, _, t = c.req('cursos')
    ativos = int(sql("SELECT COUNT(*) FROM cursos WHERE ativo=1"))
    ok(g, 'Catálogo público lista apenas cursos ativos', total(t) == ativos, (total(t), ativos))
    _, _, t = c.req('orientacao')
    qs = set(re.findall(r'name="(q\d+)"', t))
    ok(g, 'Quiz tem exatamente 6 perguntas', len(qs) == 6, sorted(qs))
    tok = c.csrf('orientacao')
    code, _, t = c.req('orientacao.resultado', dados={f'q{i}': 'a' for i in range(1, 7)} | {'_csrf': tok})
    ok(g, 'Quiz completo → 200 com até 3 cursos', code == 200 and 'curso' in t.lower(), code)
    tok = c.csrf('orientacao')
    code, _, _ = c.req('orientacao.resultado', dados={'q1': 'a', '_csrf': tok})
    ok(g, 'Quiz incompleto → 422', code == 422, code)
    tok = c.csrf('orientacao')
    code, _, _ = c.req('orientacao.resultado', dados={f'q{i}': 'Z' for i in range(1, 7)} | {'_csrf': tok})
    ok(g, 'Quiz com letra inexistente → 422', code == 422, code)

    g = 'HTTP'
    code, _, _ = c.req('rota.que.nao.existe'); ok(g, 'Rota desconhecida → 404', code == 404, code)
    code, hdr, _ = c.req('logout'); ok(g, 'GET em rota só-POST → 405 com Allow', code == 405 and 'POST' in (hdr.get('Allow') or ''), code)
    code, _, _ = c.req('login', dados={'login': 'x', 'senha': 'y'}); ok(g, 'POST sem CSRF → 403', code == 403, code)
    code, _, _ = c.req('login', dados={'login': 'x', 'senha': 'y', '_csrf': 'f' * 64}); ok(g, 'POST com CSRF forjado → 403', code == 403, code)
    code, _, t = c.req('cursos.ver', {'id': '999999'}); ok(g, 'Registro inexistente → 404', code == 404, code)
    code, _, t = c.req('cursos', {'pagina': '99999'}); ok(g, 'Página além do total é ajustada (200)', code == 200, code)
    for p in ['../app/config/config.php', '../app/config/config.local.php', '.env', '../.env', '../bin/instalar.php',
              '../database/fpim_completo.sql', '../composer.json', '../.git/config', 'assets/../../app/Core/Database.php']:
        code, _, t = c.bruto(BASE + '/' + p)
        ok(g, f'Arquivo interno não exposto: {p}', code in (403, 404) and 'password' not in t.lower() and '<?php' not in t, code)
    code, _, t = c.req('', {'r': "x'\"><script>"}); ok(g, 'Rota com caracteres hostis → 404 sem refletir HTML', code == 404 and '<script>' not in t, code)


# ------------------------------------------------------------------ 2. autenticação
def t_auth():
    g = 'login'; c = Cliente()
    _, _, t = c.login('cadete.demo001', 'senha-errada-' + RID)
    ok(g, 'Senha errada → mensagem genérica (não revela se o usuário existe)', 'alerta-erro' in t and 'não existe' not in t.lower())
    _, _, t2 = c.login('usuario.inexistente.' + RID, 'qualquer')
    m1 = re.search(r'alerta-erro" role="alert">(.*?)<', t); m2 = re.search(r'alerta-erro" role="alert">(.*?)<', t2)
    ok(g, 'Mesma mensagem para usuário inexistente e senha errada', m1 and m2 and m1.group(1) == m2.group(1), (m1 and m1.group(1), m2 and m2.group(1)))
    c = Cliente(); c.req('login'); antes = c.sid()
    _, _, t = c.login('cadete.demo001', DEMO)
    ok(g, 'Login DEMO de cadete funciona', 'Sair' in t or 'logout' in t)
    ok(g, 'ID de sessão é regenerado no login (anti-fixação)', antes and c.sid() and antes != c.sid())
    c2 = Cliente(); code, _, _ = c2.login('cadete.demo002', DEMO, 'institucional')
    ok(g, 'Cadete pelo card institucional → 403 (card não concede perfil)', code == 403, code)
    c2 = Cliente(); code, _, _ = c2.login('docente.demo02', DEMO, 'cadete')
    ok(g, 'Docente pelo card do cadete → 403', code == 403, code)
    code, _, t = c.req('dashboard'); ok(g, 'Cadete logado não acessa dashboard (403)', code == 403, code)
    tok = c.csrf('painel'); c.req('logout', dados={'_csrf': tok})
    code, _, t = c.req('painel', seguir=False); ok(g, 'Após logout, painel redireciona ao login', code in (302, 303), code)
    if DIR_U and DIR_S:
        c, ent = logado(DIR_U, DIR_S); ok(g, 'Login da direção (segredo fornecido pelo operador) funciona', ent)
        hashv = sql(f"SELECT senha_hash FROM usuarios WHERE usuario='{DIR_U}'")
        ok(g, 'Senha da direção armazenada como hash (password_hash)', hashv.startswith('$2y$') or hashv.startswith('$argon2'), hashv[:4])
    alvo = 'func.demo11'; c3 = Cliente(); cods = []
    for i in range(8):
        code, _, _ = c3.login(alvo, 'errada-' + RID + str(i)); cods.append(code)
    ok(g, 'Rate limiting: tentativas repetidas → 429', 429 in cods, cods)
    code, _, _ = Cliente().login(alvo, DEMO)
    ok(g, 'Durante o bloqueio, nem a senha correta entra (429)', code == 429, code)
    sql(f"DELETE FROM login_tentativas WHERE chave='{alvo}'")
    code, _, t = Cliente().login(alvo, DEMO, 'institucional')
    ok(g, 'Após a janela (tentativas limpas), login volta a funcionar', 'Sair' in t or 'logout' in t, code)
    planas = sql("SELECT COUNT(*) FROM usuarios WHERE senha_hash NOT LIKE '$2y$%' AND senha_hash NOT LIKE '$argon2%'")
    ok(g, 'Nenhuma senha em texto puro no banco', planas == '0', planas)


# ------------------------------------------------------------------ 3. RBAC
MATRIZ = {  # rota: perfis que devem obter 200
    'dashboard': {'admin', 'diretoria'}, 'cadetes': {'admin', 'diretoria'}, 'equipe': {'admin', 'diretoria'},
    'cursos.form': {'admin', 'diretoria'}, 'academico': {'admin', 'diretoria', 'professor'},
    'agenda.form': {'admin', 'diretoria'}, 'projetos.form': {'admin', 'diretoria'}, 'painel': {'admin', 'diretoria', 'professor', 'cadete', 'funcionario'},
}
CONTAS = {'cadete': 'cadete.demo001', 'professor': 'docente.demo01', 'funcionario': 'func.demo01', 'diretoria': 'vice.diretoria', 'admin': 'admin.demo'}


def t_rbac():
    g = 'RBAC'; S = {}
    for perfil, u in CONTAS.items():
        c, ent = logado(u); S[perfil] = c; ok(g, f'Login DEMO {perfil}', ent)
    for rota, permitidos in MATRIZ.items():
        for perfil, c in S.items():
            code, _, t = c.req(rota)
            esp = 200 if perfil in permitidos else 403
            ok(g, f'{perfil:<11} ?r={rota:<14} → {esp}', code == esp, code)
    anon = Cliente()
    for rota in MATRIZ:
        code, _, _ = anon.req(rota, seguir=False)
        ok(g, f'visitante   ?r={rota:<14} → redireciona ao login', code in (302, 303), code)
    for perfil, c in S.items():
        _, _, t = c.req('painel')
        tem = 'class="menu-link menu-dash"' in t
        ok(g, f'Aba "Dashboard" na navbar só para diretoria/admin ({perfil})', tem == (perfil in {'admin', 'diretoria'}))
    # inativo não entra
    sql(f"UPDATE usuarios SET situacao='suspenso' WHERE usuario='func.demo12'")
    _, ent = logado('func.demo12'); ok(g, 'Conta suspensa não consegue entrar', not ent)
    sql(f"UPDATE usuarios SET situacao='ativo' WHERE usuario='func.demo12'")
    return S


# ------------------------------------------------------------------ 4. CRUD Cadetes
def t_cadetes(adm):
    g = 'CRUD cadetes'
    tot = int(sql("SELECT COUNT(*) FROM usuarios WHERE perfil='cadete'"))
    _, _, t = adm.req('cadetes', {'por': '10'})
    ok(g, 'SELECT: total = COUNT no banco', total(t) == tot, (total(t), tot))
    ok(g, 'LIMIT: 10 linhas na página 1', linhas(t) == 10, linhas(t))
    pags = -(-tot // 10)
    _, _, t = adm.req('cadetes', {'por': '10', 'pagina': str(pags)})
    ok(g, 'OFFSET: última página tem o resto', linhas(t) == tot - 10 * (pags - 1), linhas(t))
    _, _, t = adm.req('cadetes', {'por': '10', 'situacao': 'ativo', 'ordem': 'nome', 'dir': 'desc'})
    nav = re.search(r'<nav class="paginacao.*?</nav>', t, re.S)
    links = re.findall(r'href="([^"]*pagina=\d+[^"]*)"', nav.group(0)) if nav else []
    ok(g, 'Links de paginação preservam filtros e ordenação', links and all('situacao=ativo' in H.unescape(l) and 'dir=desc' in H.unescape(l) for l in links), links[:2])
    _, _, t = adm.req('cadetes', {'por': '7'}); ok(g, '?por= fora da lista volta ao padrão (10)', linhas(t) == 10, linhas(t))
    _, _, a = adm.req('cadetes', {'ordem': 'nome', 'dir': 'asc'}); _, _, d = adm.req('cadetes', {'ordem': 'nome', 'dir': 'desc'})
    n1 = sql("SELECT nome_completo FROM usuarios WHERE perfil='cadete' ORDER BY nome_completo DESC, id LIMIT 1")
    ok(g, 'ORDER BY nome DESC confere com o banco', H.escape(n1) in d.split('<tbody>')[1][:3000], n1)
    q = 'demo00'
    esp = int(sql(f"SELECT COUNT(*) FROM usuarios WHERE perfil='cadete' AND (nome_completo LIKE '%{q}%' OR usuario LIKE '%{q}%' OR email LIKE '%{q}%' OR matricula LIKE '%{q}%')"))
    _, _, t = adm.req('cadetes', {'q': q}); ok(g, 'LIKE em nome/usuário/e-mail confere com o banco', total(t) == esp, (total(t), esp))
    _, _, t = adm.req('cadetes', {'q': '%'}); ok(g, 'LIKE escapa "%" (não vira curinga)', total(t) == 0, total(t))
    _, _, t = adm.req('cadetes', {'q': '_'}); ok(g, 'LIKE escapa "_"', total(t) == 0, total(t))
    esc = sql("SELECT escola_id FROM usuarios WHERE perfil='cadete' AND escola_id IS NOT NULL LIMIT 1")
    _, _, t = adm.req('cadetes', {'escola': esc})
    ok(g, 'Filtro por escola', total(t) == int(sql(f"SELECT COUNT(*) FROM usuarios WHERE perfil='cadete' AND escola_id={esc}")), total(t))
    _, _, t = adm.req('cadetes', {'situacao': 'ativo'})
    ok(g, 'Filtro por situação', total(t) == int(sql("SELECT COUNT(*) FROM usuarios WHERE perfil='cadete' AND situacao='ativo'")), total(t))
    # SQLi
    for inj in ["' OR '1'='1", "1' UNION SELECT senha_hash FROM usuarios -- ", '"; DROP TABLE usuarios; --']:
        code, _, t = adm.req('cadetes', {'q': inj}); ok(g, f'SQLi em q tratado como texto ({inj[:14]}…)', code == 200 and total(t) == 0, (code, total(t)))
    code, _, t = adm.req('cadetes', {'ordem': 'senha', 'dir': 'asc;DROP'}); ok(g, 'ORDER BY fora da lista branca é ignorado', code == 200 and total(t) == tot)
    code, _, _ = adm.req('cadetes.ver', {'id': '1 OR 1=1'}); ok(g, 'ID não numérico → 404', code == 404, code)
    ok(g, 'Tabela usuarios intacta após tentativas', int(sql("SELECT COUNT(*) FROM usuarios WHERE perfil='cadete'")) == tot)
    # INSERT
    u = f'tst{RID}cad'; senha = 'Tst#' + RID + 'x9Q'
    code, _, t = adm.post('cadetes.novo', {'nome_completo': 'Teste <script>alert(1)</script>', 'usuario': f'tst{RID}xss', 'email': f'tst{RID}xss@exemplo.test',
        'senha': 'Tst#' + RID + 'x9Q', 'senha_confirmacao': 'Tst#' + RID + 'x9Q', 'situacao': 'ativo', 'escola_id': '1'}, form='cadetes.novo')
    ok(g, 'Validação recusa HTML no nome (422) e não grava', code == 422 and sql(f"SELECT COUNT(*) FROM usuarios WHERE usuario='tst{RID}xss'") == '0', code)
    _, _, t = adm.req('cadetes', {'q': '"><script>alert(1)</script>'})
    ok(g, 'XSS refletido: busca devolvida escapada no campo', '<script>alert(1)</script>' not in t and '&quot;&gt;&lt;script&gt;' in t)
    base = {'nome_completo': f"Teste D'Ávila-Órion {RID}", 'usuario': u, 'email': f'{u}@exemplo.test', 'senha': senha,
            'senha_confirmacao': senha, 'situacao': 'ativo', 'escola_id': esc, 'perfil': 'admin'}
    code, _, t = adm.post('cadetes.novo', base, form='cadetes.novo')
    row = sql(f"SELECT id, perfil, situacao, senha_hash FROM usuarios WHERE usuario='{u}'").split('\t')
    ok(g, 'INSERT grava o cadete', len(row) == 4, row[:3])
    if len(row) != 4: return
    cid = row[0]
    ok(g, 'Perfil forçado para "cadete" (ignora perfil=admin enviado)', row[1] == 'cadete', row[1])
    ok(g, 'Senha gravada com hash', row[3].startswith('$2y$'))
    ok(g, 'Matrícula gerada automaticamente', sql(f"SELECT matricula FROM usuarios WHERE id={cid}") not in ('', 'NULL'))
    _, _, t = adm.req('cadetes.ver', {'id': cid})
    ok(g, 'SELECT por ID mostra nome com acento/apóstrofo escapado', "D&#039;Ávila-Órion" in t or "D&apos;Ávila-Órion" in t)
    code, _, t = adm.post('cadetes.novo', base | {'usuario': u + 'b'}, form='cadetes.novo')
    ok(g, 'Validação: e-mail duplicado → 422', code == 422, code)
    code, _, t = adm.post('cadetes.novo', base | {'usuario': u + 'c', 'email': 'invalido', 'senha_confirmacao': 'x'}, form='cadetes.novo')
    ok(g, 'Validação: e-mail inválido e senhas diferentes → 422 com mensagens', code == 422 and t.count('erro-campo') + t.count('campo-erro') >= 1, code)
    code, _, _ = adm.post('cadetes.novo', base | {'usuario': u + 'd', 'email': f'{u}d@exemplo.test', 'nome_completo': ''}, form='cadetes.novo')
    ok(g, 'Validação: nome obrigatório → 422', code == 422, code)
    # UPDATE
    code, _, t = adm.post('cadetes.editar', base | {'nome_completo': f'Teste Editado {RID}', 'senha': '', 'senha_confirmacao': ''}, params={'id': cid}, form='cadetes.editar')
    ok(g, 'UPDATE altera o nome', sql(f"SELECT nome_completo FROM usuarios WHERE id={cid}") == f'Teste Editado {RID}')
    ok(g, 'UPDATE sem senha mantém o hash', sql(f"SELECT senha_hash FROM usuarios WHERE id={cid}") == row[3])
    ok(g, 'Auditoria registrou criação e edição', int(sql(f"SELECT COUNT(*) FROM auditoria WHERE alvo_tipo='usuario' AND alvo_id={cid}")) >= 2)
    ok(g, 'Auditoria não guarda senha', sql(f"SELECT COUNT(*) FROM auditoria WHERE alvo_id={cid} AND detalhes LIKE '%{senha}%'") == '0')
    # DELETE
    code, _, t = adm.post('cadetes.excluir', {'confirmacao': u}, params={'id': cid}, form='cadetes.excluir')
    ok(g, 'DELETE recusado para cadete ativo', sql(f"SELECT COUNT(*) FROM usuarios WHERE id={cid}") == '1')
    adm.post('cadetes.situacao', {'situacao': 'inativo'}, params={'id': cid}, form='cadetes.ver')
    ok(g, 'Desativar (situacao=inativo)', sql(f"SELECT situacao FROM usuarios WHERE id={cid}") == 'inativo')
    adm.post('cadetes.excluir', {'confirmacao': 'outro.nome'}, params={'id': cid}, form='cadetes.excluir')
    ok(g, 'DELETE exige digitar o usuário exato', sql(f"SELECT COUNT(*) FROM usuarios WHERE id={cid}") == '1')
    code, _, t = adm.req('cadetes.excluir', {'id': cid}, dados={'confirmacao': u})
    ok(g, 'DELETE sem token CSRF → 403', code == 403 and sql(f"SELECT COUNT(*) FROM usuarios WHERE id={cid}") == '1', code)
    adm.post('cadetes.excluir', {'confirmacao': u}, params={'id': cid}, form='cadetes.excluir')
    ok(g, 'DELETE confirmado remove o registro', sql(f"SELECT COUNT(*) FROM usuarios WHERE id={cid}") == '0')
    # FK: cadete com matrícula não pode ser apagado
    com = sql("SELECT u.id, u.usuario FROM usuarios u JOIN matriculas_disciplinas m ON m.cadete_id=u.id WHERE u.perfil='cadete' LIMIT 1").split('\t')
    sql(f"UPDATE usuarios SET situacao='inativo' WHERE id={com[0]}")
    _, _, t = adm.post('cadetes.excluir', {'confirmacao': com[1]}, params={'id': com[0]}, form='cadetes.excluir')
    ok(g, 'FK RESTRICT preserva histórico acadêmico (mensagem amigável)', sql(f"SELECT COUNT(*) FROM usuarios WHERE id={com[0]}") == '1' and 'só pode ser desativado' in t)
    sql(f"UPDATE usuarios SET situacao='ativo' WHERE id={com[0]}")
    # IDOR: CRUD de cadetes não alcança equipe
    aid = sql("SELECT id FROM usuarios WHERE perfil='admin' LIMIT 1")
    code, _, _ = adm.req('cadetes.editar', {'id': aid}); ok(g, 'IDOR: cadetes.editar com ID de admin → 404', code == 404, code)


# ------------------------------------------------------------------ 5. CRUD Cursos
def t_cursos(adm, S):
    g = 'CRUD cursos'
    esc = sql("SELECT id FROM escolas ORDER BY id LIMIT 1")
    cod = f'TS-{RID.upper()}'
    d = {'codigo': cod, 'nome': f'Curso Teste {RID}', 'descricao': 'Descrição de teste com <b>tag</b>.', 'escola_id': esc, 'semestres': '8', 'ativo': '1'}
    adm.post('cursos.salvar', d, form='cursos.form')
    cid = sql(f"SELECT id FROM cursos WHERE codigo='{cod}'")
    ok(g, 'INSERT de curso', cid != '', cid)
    if not cid: return
    code, _, _ = adm.post('cursos.salvar', d | {'nome': 'Outro'}, form='cursos.form'); ok(g, 'Código duplicado → 422', code == 422, code)
    code, _, _ = adm.post('cursos.salvar', d | {'codigo': 'inválido!'}, form='cursos.form'); ok(g, 'Código fora do padrão → 422', code == 422, code)
    code, _, _ = adm.post('cursos.salvar', d | {'codigo': cod + 'Z', 'semestres': '40'}, form='cursos.form'); ok(g, 'Semestres fora de 1–12 → 422', code == 422, code)
    code, _, _ = adm.post('cursos.salvar', d | {'codigo': cod + 'Y', 'escola_id': '9999'}, form='cursos.form'); ok(g, 'Escola inexistente → 422', code == 422, code)
    _, _, t = adm.req('cursos', {'q': RID}); ok(g, 'LIKE encontra o curso novo', total(t) == 1, total(t))
    _, _, t = Cliente().req('cursos.ver', {'id': cid}); ok(g, 'Descrição escapada na página pública', '<b>tag</b>' not in t)
    adm.post('cursos.salvar', d | {'id': cid, 'nome': f'Curso Editado {RID}', 'ativo': '0'}, form='cursos.form', form_params={'id': cid})
    ok(g, 'UPDATE de curso (nome + inativação)', sql(f"SELECT CONCAT(nome,'|',ativo) FROM cursos WHERE id={cid}") == f'Curso Editado {RID}|0')
    _, _, t = Cliente().req('cursos', {'q': RID}); ok(g, 'Curso inativo some do catálogo público', total(t) == 0, total(t))
    _, _, t = adm.req('cursos', {'q': RID}); ok(g, 'Gestor ainda vê o curso inativo', total(t) == 1, total(t))
    for ordem in ['nome', 'nome_desc', 'recentes', 'antigos', 'escola', 'codigo', 'xpto']:
        code, _, _ = adm.req('cursos', {'ordem': ordem}); ok(g, f'Ordenação "{ordem}" → 200', code == 200, code)
    code, _, _ = S['professor'].post('cursos.salvar', d | {'id': cid, 'nome': 'Hack'}, form='painel')
    ok(g, 'Professor não altera curso (403)', code == 403 and 'Hack' not in sql(f"SELECT nome FROM cursos WHERE id={cid}"), code)
    adm.post('cursos.excluir', {'id': cid, 'confirmacao': 'ERRADO'}, params={'id': cid}, form='cursos.excluir')
    ok(g, 'DELETE exige digitar o código', sql(f"SELECT COUNT(*) FROM cursos WHERE id={cid}") == '1')
    adm.post('cursos.excluir', {'id': cid, 'confirmacao': cod}, params={'id': cid}, form='cursos.excluir')
    ok(g, 'DELETE confirmado remove o curso', sql(f"SELECT COUNT(*) FROM cursos WHERE id={cid}") == '0')
    usado = sql("SELECT c.id, c.codigo FROM cursos c JOIN disciplinas d ON d.curso_id=c.id LIMIT 1").split('\t')
    _, _, t = adm.post('cursos.excluir', {'id': usado[0], 'confirmacao': usado[1]}, params={'id': usado[0]}, form='cursos.excluir')
    ok(g, 'Curso com disciplinas não é apagado (FK) e sugere inativar', sql(f"SELECT COUNT(*) FROM cursos WHERE id={usado[0]}") == '1' and 'inativ' in t.lower())


# ------------------------------------------------------------------ 6. CRUD Equipe
def t_equipe(adm, S):
    g = 'CRUD equipe'; dirc = S['diretoria']
    u = f'tst{RID}prof'; s = 'Tst#' + RID + 'Pq7'
    d = {'nome_completo': f'Docente Teste {RID}', 'usuario': u, 'email': f'{u}@exemplo.test', 'senha': s, 'senha_confirmacao': s,
         'perfil': 'professor', 'situacao': 'ativo', 'categoria': 'docente', 'cargo': 'Professor visitante', 'setor': 'Ensino', 'escola_id': ''}
    dirc.post('equipe.salvar', d, form='equipe.form')
    pid = sql(f"SELECT id FROM usuarios WHERE usuario='{u}' AND perfil='professor'")
    ok(g, 'Diretoria cadastra professor (INSERT)', pid != '')
    code, _, _ = dirc.post('equipe.salvar', d | {'usuario': u + 'a', 'email': f'{u}a@exemplo.test', 'perfil': 'admin'}, form='equipe.form')
    ok(g, 'Diretoria não cria conta admin (escalonamento bloqueado)', sql(f"SELECT COUNT(*) FROM usuarios WHERE usuario='{u}a'") == '0' or sql(f"SELECT perfil FROM usuarios WHERE usuario='{u}a'") != 'admin', code)
    code, _, _ = dirc.post('equipe.salvar', d | {'usuario': u + 'c', 'email': f'{u}c@exemplo.test', 'perfil': 'cadete'}, form='equipe.form')
    ok(g, 'Perfil "cadete" não é aceito no CRUD de equipe', sql(f"SELECT COUNT(*) FROM usuarios WHERE usuario='{u}c'") == '0', code)
    aid = sql("SELECT id FROM usuarios WHERE perfil='admin' LIMIT 1")
    code, _, _ = dirc.req('equipe.form', {'id': aid}); ok(g, 'IDOR: diretoria não abre edição do admin', code in (403, 404), code)
    did = sql(f"SELECT id FROM usuarios WHERE usuario='{DIR_U or 'direcao.geral'}'")
    code, _, _ = dirc.post('equipe.salvar', {'id': did, 'nome_completo': 'Hack', 'usuario': 'x', 'email': 'x@x.test', 'perfil': 'professor', 'situacao': 'inativo'}, form='equipe.form')
    ok(g, 'Diretoria não rebaixa/edita outra conta da direção', sql(f"SELECT CONCAT(perfil,'|',situacao) FROM usuarios WHERE id={did}") == 'diretoria|ativo', code)
    if pid:
        dirc.post('equipe.salvar', d | {'id': pid, 'cargo': 'Coordenador', 'senha': '', 'senha_confirmacao': ''}, form='equipe.form', form_params={'id': pid})
        ok(g, 'UPDATE do vínculo funcional (cargo)', 'Coordenador' in sql(f"SELECT cargo FROM vinculos_funcionais WHERE usuario_id={pid}"))
        _, _, t = dirc.req('equipe', {'q': RID}); ok(g, 'LIKE na equipe', total(t) == 1, total(t))
        for o in ['nome', 'perfil', 'cadastro', 'situacao']:
            code, _, _ = dirc.req('equipe', {'ordem': o, 'dir': 'desc'}); ok(g, f'Ordenação equipe "{o}"', code == 200)
        code, _, _ = S['funcionario'].req('equipe.form', {'id': pid}); ok(g, 'Funcionário não acessa formulário da equipe', code == 403, code)
        dirc.post('equipe.salvar', d | {'id': pid, 'situacao': 'inativo', 'senha': '', 'senha_confirmacao': ''}, form='equipe.form', form_params={'id': pid})
        dirc.post('equipe.excluir', {'id': pid, 'confirmacao': u}, params={'id': pid}, form='equipe.excluir')
        ok(g, 'DELETE de conta inativa da equipe', sql(f"SELECT COUNT(*) FROM usuarios WHERE id={pid}") == '0')
    sql(f"DELETE FROM vinculos_funcionais WHERE usuario_id IN (SELECT id FROM usuarios WHERE usuario LIKE 'tst{RID}%')")
    sql(f"DELETE FROM usuarios WHERE usuario LIKE 'tst{RID}%'")


# ------------------------------------------------------------------ 7. Acadêmico (escopo do professor)
def t_academico(adm, S):
    g = 'acadêmico'; prof = S['professor']
    pid = sql("SELECT id FROM usuarios WHERE usuario='docente.demo01'")
    esp = int(sql(f"SELECT COUNT(*) FROM matriculas_disciplinas WHERE docente_id={pid}"))
    _, _, t = prof.req('academico', {'por': '50'}); ok(g, 'Professor vê somente as próprias matrículas', total(t) == esp, (total(t), esp))
    alheia = sql(f"SELECT id FROM matriculas_disciplinas WHERE docente_id<>{pid} AND nota IS NOT NULL LIMIT 1")
    nota0 = sql(f"SELECT nota FROM matriculas_disciplinas WHERE id={alheia}")
    prof.post('academico.lancar', {'id': alheia, 'nota': '0', 'aulas_dadas': '40', 'faltas': '40'}, form='academico')
    ok(g, 'IDOR: professor não lança nota em matrícula de outro docente', sql(f"SELECT nota FROM matriculas_disciplinas WHERE id={alheia}") == nota0)
    minha = sql(f"SELECT id FROM matriculas_disciplinas WHERE docente_id={pid} LIMIT 1")
    antes = sql(f"SELECT CONCAT_WS('|',nota,aulas_dadas,faltas) FROM matriculas_disciplinas WHERE id={minha}")
    prof.post('academico.lancar', {'id': minha, 'nota': '8,5', 'aulas_dadas': '40', 'faltas': '2'}, form='academico')
    ok(g, 'Lançamento aceita vírgula decimal (8,5)', sql(f"SELECT nota FROM matriculas_disciplinas WHERE id={minha}").startswith('8.5'))
    prof.post('academico.lancar', {'id': minha, 'nota': '11', 'aulas_dadas': '40', 'faltas': '2'}, form='academico')
    ok(g, 'Nota fora de 0–10 rejeitada', sql(f"SELECT nota FROM matriculas_disciplinas WHERE id={minha}").startswith('8.5'))
    prof.post('academico.lancar', {'id': minha, 'nota': '7', 'aulas_dadas': '10', 'faltas': '12'}, form='academico')
    ok(g, 'Faltas > aulas dadas rejeitado', sql(f"SELECT nota FROM matriculas_disciplinas WHERE id={minha}").startswith('8.5'))
    n, a, f = antes.split('|') if antes.count('|') == 2 else (None, None, None)
    if n is not None:
        sql(f"UPDATE matriculas_disciplinas SET nota={n}, aulas_dadas={a}, faltas={f} WHERE id={minha}")
    try:
        sql("UPDATE matriculas_disciplinas SET periodo_letivo='2026.9' WHERE id=" + minha); viol = False
    except subprocess.CalledProcessError:
        viol = True
    ok(g, 'CHECK do banco recusa período fora do formato AAAA/S', viol)


# ------------------------------------------------------------------ 8. Dashboard
def t_dashboard(S):
    g = 'dashboard'; d = S['diretoria']
    code, _, t = d.req('dashboard', {'periodo': PERIODO}); ok(g, 'Diretoria abre o dashboard', code == 200, code)
    w = f"m.periodo_letivo='{PERIODO}'"
    B = ("FROM matriculas_disciplinas m JOIN usuarios u ON u.id=m.cadete_id AND u.perfil='cadete' JOIN disciplinas d ON d.id=m.disciplina_id "
         "JOIN cursos c ON c.id=d.curso_id WHERE " + w)
    media, freq = sql(f"SELECT ROUND(AVG(m.nota),2), ROUND(100*SUM(m.aulas_dadas-m.faltas)/SUM(m.aulas_dadas),1) {B}").split('\t')
    sit = "CASE WHEN m.nota IS NULL OR m.aulas_dadas=0 THEN 'p' WHEN 100*(m.aulas_dadas-m.faltas)/m.aulas_dadas<85 THEN 'f' WHEN m.nota<8 THEN 'm' ELSE 'a' END"
    cont = dict(l.split('\t') for l in sql(f"SELECT {sit} s, COUNT(*) {B} GROUP BY s").splitlines())
    br = lambda v, c: f'{float(v):.{c}f}'.replace('.', ',')
    ok(g, f'Média geral = AVG(nota) do MySQL ({br(media, 2)})', f'<strong>{br(media, 2)}</strong>' in t)
    ok(g, f'Frequência ponderada = SQL ({br(freq, 1)}%)', f'<strong>{br(freq, 1)}%</strong>' in t)
    for k, rot in [('a', 'Aprovadas'), ('m', 'Abaixo da média'), ('f', 'Frequência insuficiente'), ('p', 'Pendentes de lançamento')]:
        ok(g, f'Situação "{rot}" = {cont.get(k, "0")}', re.search(rf'<strong>{cont.get(k, "0")}</strong> {rot}', t) is not None)
    aval = sum(int(v) for k, v in cont.items() if k != 'p')
    taxa = br(round(100 * int(cont.get('a', 0)) / aval, 1), 1) if aval else '—'
    ok(g, f'Taxa de aprovação = aprovadas/avaliadas ({taxa}%)', f'<strong>{taxa}%</strong>' in t)
    ok(g, 'Histograma com alternativa textual (role=img + aria-label) e barras com rótulo em texto', 'role="img" aria-label=' in t and 'barras-rot' in t)
    esc = sql("SELECT id FROM escolas ORDER BY id LIMIT 1")
    code, _, t2 = d.req('dashboard', {'periodo': PERIODO, 'escola': esc}); ok(g, 'Filtro por escola → 200', code == 200)
    for p in ['2026.2', "2026/2' OR 1=1 --", '9999/9']:
        code, _, t3 = d.req('dashboard', {'periodo': p}); ok(g, f'Período inválido ignorado com segurança ({p[:12]})', code == 200)
    for o in ['media', 'frequencia', 'nome', 'pendencias', 'x;DROP']:
        code, _, _ = d.req('dashboard', {'ordem': o, 'q': "a'b"}); ok(g, f'Lista de risco ordem={o[:8]} + busca com aspas', code == 200, code)
    disc = sql(f"SELECT disciplina_id FROM matriculas_disciplinas WHERE periodo_letivo='{PERIODO}' LIMIT 1")
    code, _, t4 = d.req('dashboard.disciplina', {'id': disc, 'periodo': PERIODO}); ok(g, 'Detalhe por disciplina → 200', code == 200, code)
    n = int(sql(f"SELECT COUNT(*) FROM matriculas_disciplinas WHERE disciplina_id={disc} AND periodo_letivo='{PERIODO}'"))
    ok(g, 'Detalhe lista todas as matrículas da disciplina', linhas(t4) == n, (linhas(t4), n))
    code, _, _ = d.req('dashboard.disciplina', {'id': '999999'}); ok(g, 'Disciplina inexistente → 404', code == 404, code)
    for perfil in ['cadete', 'professor', 'funcionario']:
        code, _, _ = S[perfil].req('dashboard.disciplina', {'id': disc}); ok(g, f'{perfil} não acessa detalhe (403)', code == 403, code)
    code, _, t = S['admin'].req('dashboard'); ok(g, 'Admin abre o dashboard', code == 200)


def main():
    t_publico(); t_auth(); S = t_rbac(); adm = S['admin']
    t_cadetes(adm); t_cursos(adm, S); t_equipe(adm, S); t_academico(adm, S); t_dashboard(S)
    sql(f"DELETE FROM cursos WHERE codigo LIKE 'TS-{RID.upper()}%'")
    falhas = [r for r in R if r[0] == 'FAIL']
    print(f'\nTotal: {len(R)} | PASS: {len(R) - len(falhas)} | FAIL: {len(falhas)}')
    with open(os.path.join(os.path.dirname(__file__), 'resultado_backend.md'), 'w', encoding='utf-8') as f:
        f.write(f'# Resultado — testes de backend\n\nTotal: **{len(R)}** · PASS: **{len(R) - len(falhas)}** · FAIL: **{len(falhas)}**\n\n| Resultado | Grupo | Verificação |\n|---|---|---|\n')
        for r in R: f.write(f'| {r[0]} | {r[1]} | {r[2].replace("|", "/")} |\n')
    sys.exit(1 if falhas else 0)


if __name__ == '__main__':
    main()
