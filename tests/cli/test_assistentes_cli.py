"""
FPIM — testes dos assistentes de terminal (bin/criar_admin.php, bin/diagnostico_acesso.php,
bin/redefinir_senha.php) em um TERMINAL REAL (pseudo-terminal via pexpect).

Usa bancos DESCARTÁVEIS indicados por variável (nunca o banco "fpim"):
  FPIM_DB_VAZIO=fpim_cli   banco instalado SEM contas (bin/instalar.php)
  FPIM_URL=http://127.0.0.1:8081/index.php  servidor PHP apontando para o MESMO banco vazio (opcional, testa login real)
Todas as senhas abaixo são fictícias e existem só neste teste.
"""
import os, re, sys, subprocess, pexpect, urllib.parse, urllib.request, http.cookiejar

RAIZ = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
BANCO = os.environ.get('FPIM_DB_VAZIO', 'fpim_cli')
assert BANCO != 'fpim', 'use um banco descartável'
URL = os.environ.get('FPIM_URL')
R = []
SENHA_OK = 'Órbita Lunar 2026 segura'   # fictícia: 24 caracteres, acento e espaços

def ok(nome, cond, det=''):
    R.append(('PASS' if cond else 'FAIL', nome)); print(('PASS ' if cond else 'FAIL ') + nome + (f'  [{det}]' if det and not cond else ''))

def sql(q):
    return subprocess.run(['mysql', '-uroot', '-N', '-B', '--default-character-set=utf8mb4', BANCO, '-e', q], capture_output=True, text=True, check=True).stdout.strip()

def iniciar(args='', env_extra=None):
    env = dict(os.environ, FPIM_DB_NOME=BANCO, **(env_extra or {}))
    env.pop('FPIM_ADMIN_SENHA', None) if not env_extra or 'FPIM_ADMIN_SENHA' not in env_extra else None
    return pexpect.spawn('php', ['bin/criar_admin.php'] + args.split(), cwd=RAIZ, env=env, encoding='utf-8', timeout=15, dimensions=(40, 160))

def ate_senha(p, nome='Ana Lívia Souza', usuario='', email='ana.souza@exemplo.test'):
    p.expect('Nome completo:'); p.sendline(nome)
    p.expect(r'Nome de usuário.*:'); p.sendline(usuario)
    p.expect('E-mail:'); p.sendline(email)
    p.expect(r'Senha \(não aparece'); return p

# Banco descartável recriado do zero a cada execução (o usuário do app precisa de GRANT nele).
subprocess.run(['mysql', '-uroot', '-e', f'DROP DATABASE IF EXISTS {BANCO}; CREATE DATABASE {BANCO} CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'], check=True)
subprocess.run(['php', 'bin/instalar.php'], cwd=RAIZ, env=dict(os.environ, FPIM_DB_NOME=BANCO), check=True, capture_output=True)

# 1. Ambiente quebrado: banco inexistente → mensagem de causa provável, exit 4
p = pexpect.spawn('php', ['bin/criar_admin.php'], cwd=RAIZ, env=dict(os.environ, FPIM_DB_NOME='fpim_nao_existe_xyz'), encoding='utf-8', timeout=15)
p.expect(pexpect.EOF); p.close()
ok('Banco inexistente: diagnóstico "o banco não existe" e saída 4', 'o banco não existe' in p.before and p.exitstatus == 4, p.exitstatus)

# 2. PHP sem extensões (php -n): pdo_mysql ausente → exit 4 com instrução
p = pexpect.spawn('php', ['-n', 'bin/criar_admin.php'], cwd=RAIZ, env=dict(os.environ, FPIM_DB_NOME=BANCO), encoding='utf-8', timeout=15)
p.expect(pexpect.EOF); p.close()
ok('PHP sem pdo_mysql (php -n): aponta a extensão e sai com 4', 'extension=pdo_mysql' in p.before and p.exitstatus == 4, (p.exitstatus, p.before[-300:]))

# 3. Validação campo a campo, repetindo só o campo inválido
p = iniciar()
p.expect('Nome completo:'); p.sendline('Ana<script>')
p.expect('Use apenas letras'); p.expect('Nome completo:'); p.sendline('Ana Lívia Souza')
ok('Nome inválido é recusado e só o nome é perguntado de novo', True)
p.expect(r'Nome de usuário \[ana\.souza\]:')
ok('Sugere usuário a partir do nome ("ana.souza")', True)
p.sendline('Ana Souza')
p.expect('começando por letra ou número'); p.expect(r'Nome de usuário'); p.sendline('')
p.expect('E-mail:'); p.sendline('ana@semdominio')
p.expect('e-mail válido'); p.expect('E-mail:'); p.sendline('Ana.Souza@Exemplo.test')
ok('Usuário com espaço e e-mail inválido são recusados com o motivo', True)

# 4. Senha: cada regra com mensagem própria; nada ecoado
p.expect(r'Senha \(não aparece')
casos = [('curta12', 'pelo menos 10'), ('somenteletrasaqui', 'falta pelo menos um número'), ('1234567890', 'falta pelo menos uma letra')]
for s, msg in casos:
    p.sendline(s); i = p.expect([msg, pexpect.TIMEOUT], timeout=5)
    ok(f'Senha recusada com motivo específico: "{msg}"', i == 0)
    p.expect(r'Senha \(não aparece')
p.sendline(SENHA_OK); p.expect('Confirme a senha'); p.sendline(SENHA_OK + 'x')
p.expect('confirmação não confere'); p.expect(r'Senha \(não aparece')
ok('Confirmação diferente volta para a senha (sem encerrar)', True)
p.sendline(SENHA_OK); p.expect('Confirme a senha'); p.sendline(SENHA_OK)
p.expect('Criar esta conta'); tela = p.before
ok('Senha NUNCA aparece no terminal (eco desligado)', SENHA_OK not in tela and 'curta12' not in tela and 'somenteletrasaqui' not in tela)
ok('Resumo mostra usuário e e-mail normalizados', 'ana.souza' in tela and 'ana.souza@exemplo.test' in tela)
p.sendline('n'); p.expect(pexpect.EOF); p.close()
ok('Responder "n" no resumo cancela (saída 130) e não grava', p.exitstatus == 130 and sql("SELECT COUNT(*) FROM usuarios") == '0', p.exitstatus)

# 5. :sair e Ctrl+C
p = iniciar(); p.expect('Nome completo:'); p.sendline(':sair'); p.expect(pexpect.EOF); p.close()
ok(':sair cancela com saída 130', p.exitstatus == 130, p.exitstatus)
p = ate_senha(iniciar()); p.send('meio-digit'); p.sendintr(); p.expect(pexpect.EOF); p.close()
estado = subprocess.run(['stty', '-a'], capture_output=True, text=True).stdout
ok('Ctrl+C no meio da senha: encerra sem gravar', sql("SELECT COUNT(*) FROM usuarios") == '0' and p.exitstatus in (130, None), (p.exitstatus, p.signalstatus))

# 6. Variável FPIM_ADMIN_SENHA esquecida no terminal é IGNORADA no modo interativo (bug anterior)
p = iniciar(env_extra={'FPIM_ADMIN_SENHA': 'curta'}); p.expect('será IGNORADA'); p.expect('Nome completo:'); p.sendline(':sair'); p.expect(pexpect.EOF)
ok('FPIM_ADMIN_SENHA definida não é usada em silêncio no modo interativo', True)

# 7. Tentativas esgotadas
p = ate_senha(iniciar(), usuario='ana.souza')
for s_, m_ in [('curta', 'pelo menos 10')] * 3 + [('x' * 129 + '1', 'no máximo 128'), ('ana.souza2026x', 'não pode conter o nome de usuário')]:
    p.sendline(s_); p.expect(m_)
ok('Senha recusada com motivo específico: "no máximo 128"', True)
ok('Senha recusada com motivo específico: "não pode conter o nome de usuário"', True)
p.expect('máximo de tentativas'); p.expect(pexpect.EOF); p.close()
ok('5 senhas inválidas: encerra com saída 2, nada gravado', p.exitstatus == 2 and sql("SELECT COUNT(*) FROM usuarios") == '0', p.exitstatus)

# 8. Criação válida
p = ate_senha(iniciar(), usuario='ana.souza')
p.sendline(SENHA_OK); p.expect('Confirme'); p.sendline(SENHA_OK); p.expect('Criar esta conta'); p.sendline('s')
p.expect(pexpect.EOF); p.close(); saida = p.before
linha = sql("SELECT CONCAT_WS('|', perfil, situacao, LEFT(senha_hash,4), email) FROM usuarios WHERE usuario='ana.souza'")
ok('Criação válida: perfil admin, ativo, hash bcrypt, e-mail em minúsculas', linha == 'admin|ativo|$2y$|ana.souza@exemplo.test' and p.exitstatus == 0, linha)
ok('Saída de sucesso não mostra senha nem hash', SENHA_OK not in saida and '$2y$' not in saida)
ok('Auditoria registrou criou_admin_cli sem a senha', sql("SELECT COUNT(*) FROM auditoria WHERE acao='criou_admin_cli' AND detalhes NOT LIKE '%Lunar%'") == '1')
h = sql("SELECT senha_hash FROM usuarios WHERE usuario='ana.souza'")
v = subprocess.run(['php', '-r', 'echo password_verify($argv[1], $argv[2]) ? "sim" : "nao";', SENHA_OK, h], capture_output=True, text=True).stdout
ok('Hash confere com a senha exata, incluindo acento e espaços (UTF-8)', v == 'sim', v)

# 9. Reexecução: não cria duplicado
p = iniciar(); p.expect(pexpect.EOF); p.close()
ok('Reexecução com admin existente: informa, não pergunta nada e sai com 3', p.exitstatus == 3 and 'ana.souza' in p.before and 'Nome completo' not in p.before, p.exitstatus)

# 10. --adicional: duplicatas de usuário e e-mail
p = iniciar('--adicional'); p.expect('Nome completo:'); p.sendline('Bruno Teles')
p.expect('Nome de usuário'); p.sendline('ana.souza'); p.expect('já existe'); p.expect('Nome de usuário'); p.sendline('bruno.teles')
p.expect('E-mail:'); p.sendline('ana.souza@exemplo.test'); p.expect('já pertence à conta "ana.souza"'); p.expect('E-mail:'); p.sendline(':sair')
p.expect(pexpect.EOF); p.close()
ok('Usuário e e-mail duplicados recusados com explicação (modo --adicional)', p.exitstatus == 130 and sql("SELECT COUNT(*) FROM usuarios") == '1')

# 11. Modo não interativo (automação)
env = {'FPIM_ADMIN_SENHA': 'curta'}
r = subprocess.run(['php', 'bin/criar_admin.php', '--adicional', '--nao-interativo', '--nome=Carla Dias', '--usuario=carla.dias', '--email=carla@exemplo.test'], cwd=RAIZ, env=dict(os.environ, FPIM_DB_NOME=BANCO, **env), capture_output=True, text=True)
ok('Não interativo com senha fraca: exit 1 e motivo por campo', r.returncode == 1 and 'senha: A senha deve ter pelo menos' in r.stderr, (r.returncode, r.stderr[-200:]))

# 12. Login real no site com a conta criada (servidor apontando para o mesmo banco)
if URL:
    def entrar(login, senha, tipo):
        jar = http.cookiejar.CookieJar(); op = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(jar))
        t = op.open(URL + '?r=login').read().decode(); tok = re.search(r'name="_csrf" value="([0-9a-f]+)"', t).group(1)
        try:
            resp = op.open(URL + '?r=login', urllib.parse.urlencode({'login': login, 'senha': senha, 'tipo_acesso': tipo, '_csrf': tok}).encode())
            return resp.status, resp.read().decode()
        except urllib.error.HTTPError as e:
            return e.code, e.read().decode()
    sql("DELETE FROM login_tentativas")
    c, t = entrar('ana.souza', SENHA_OK, 'institucional')
    ok('Login real pelo card Institucional com o admin criado no terminal', 'Sair' in t and 'menu-dash' in t, c)
    c, t = entrar('ANA.SOUZA@EXEMPLO.TEST', SENHA_OK, 'institucional')
    ok('Login pelo e-mail (maiúsculas normalizadas)', 'Sair' in t, c)
    c, t = entrar('ana.souza', SENHA_OK, 'cadete')
    ok('Mesmo admin é recusado no card do Cadete (403)', c == 403, c)
    c, t = entrar('ana.souza', SENHA_OK.strip() + ' ', 'institucional')
    ok('Senha com espaço extra NÃO entra (nada é aparado em silêncio)', 'Sair' not in t, c)
else:
    ok('Login real via HTTP (defina FPIM_URL para executar)', False, 'PENDENTE: FPIM_URL não definido')

# 13. Diagnóstico de conta inexistente
r = subprocess.run(['php', 'bin/diagnostico_acesso.php', '--login=diretor@gmail.com'], cwd=RAIZ, env=dict(os.environ, FPIM_DB_NOME=BANCO), capture_output=True, text=True)
ok('Diagnóstico: e-mail inexistente (o do print) → explica a mensagem genérica, saída 5', r.returncode == 5 and 'Nenhuma conta' in r.stdout and 'genérica' in r.stdout, r.returncode)
ok('Diagnóstico avisa quando não há conta de diretoria', 'Nenhuma conta de diretoria' in r.stdout)

# 14. Carga DEMO: políticas de senha e exceção legada da Direção (somente desenvolvimento)
def demo(dir_s, demo_s, *args):
    return subprocess.run(['php', 'bin/popular_demo.php', '--executar', '--confirmo-backup', *args], cwd=RAIZ,
                          env=dict(os.environ, FPIM_DB_NOME=BANCO, FPIM_DIRETOR_SENHA=dir_s, FPIM_DEMO_SENHA=demo_s), capture_output=True, text=True)
r = demo('Ceu2026Azul', 'curta123')
ok('DEMO: senha comum fraca é recusada antes de gravar', r.returncode == 2 and 'Senha DEMO recusada' in r.stderr and sql("SELECT COUNT(*) FROM usuarios") == '1', (r.returncode, r.stderr[-150:]))
r = demo('abcdefghij', 'Constelacao Demo 2026')
ok('DEMO: senha da Direção sem número é recusada', r.returncode == 2 and 'falta pelo menos um número' in r.stderr, r.stderr[-150:])
DIR9, DIR_NOVA, DEMO_S = 'Ceu2026Az', 'Nebulosa Austral 2027', 'Constelacao Demo 2026'
r = demo(DIR9, DEMO_S)
ok('DEMO: senha legada de 9 caracteres da Direção aceita SÓ com aviso de troca', r.returncode == 0 and 'exceção LEGADA' in r.stderr, (r.returncode, r.stderr[-200:]))
ok('DEMO: 41 contas criadas no banco de teste (+1 admin do assistente)', sql("SELECT COUNT(*) FROM usuarios") == '42', sql("SELECT COUNT(*) FROM usuarios"))
r = demo(DIR9, DEMO_S)
ok('DEMO: reexecução idempotente (nenhuma conta nova)', r.returncode == 0 and sql("SELECT COUNT(*) FROM usuarios") == '42')

# 15. Diagnóstico de conta existente + teste de senha oculto
env = dict(os.environ, FPIM_DB_NOME=BANCO)
p = pexpect.spawn('php', ['bin/diagnostico_acesso.php', '--login=ADSON.DIN@gmail.com'], cwd=RAIZ, env=env, encoding='utf-8', timeout=15)
p.expect('testar uma senha'); tela = p.before; p.sendline('s'); p.expect('Senha'); p.sendline(DIR9); p.expect(pexpect.EOF); p.close()
ok('Diagnóstico: diretoria ativa, card Institucional, hash válido', 'diretoria' in tela and 'Acesso Institucional' in tela and 'hash válido' in tela and 'ativo' in tela)
ok('Diagnóstico: senha digitada confere e não aparece na tela', 'CONFERE' in p.before and DIR9 not in tela + p.before)

if URL:
    sql("DELETE FROM login_tentativas")
    for _ in range(6): entrar('direcao.geral', 'errada-' + DIR9, 'institucional')
    r = subprocess.run(['php', 'bin/diagnostico_acesso.php', '--login=direcao.geral'], cwd=RAIZ, env=env, capture_output=True, text=True, input='')
    ok('Diagnóstico mostra BLOQUEADA após tentativas erradas', 'BLOQUEADA' in r.stdout, r.stdout[-300:])
    c, t = entrar('direcao.geral', DIR9, 'institucional')
    ok('Durante o bloqueio, nem a senha certa entra (429)', c == 429, c)
    r = subprocess.run(['php', 'bin/diagnostico_acesso.php', '--login=direcao.geral', '--liberar-bloqueio'], cwd=RAIZ, env=env, capture_output=True, text=True, input='')
    c, t = entrar('direcao.geral', DIR9, 'institucional')
    ok('--liberar-bloqueio: login da Direção volta a funcionar e mostra a aba Dashboard', 'Sair' in t and 'menu-dash' in t, c)

# 16. Redefinir senha
p = pexpect.spawn('php', ['bin/redefinir_senha.php', '--login=direcao.geral'], cwd=RAIZ, env=env, encoding='utf-8', timeout=15)
p.expect('Nova senha'); p.sendline('curta1'); p.expect('pelo menos 10'); p.expect('Nova senha'); p.sendline(DIR_NOVA)
p.expect('Confirme'); p.sendline(DIR_NOVA); p.expect('Gravar'); p.sendline('s'); p.expect(pexpect.EOF); p.close()
ok('Redefinir senha: política aplicada, gravação confirmada, nada ecoado', p.exitstatus == 0 and DIR_NOVA not in p.before and 'redefinida' in p.before, p.exitstatus)
ok('Redefinir senha: auditoria sem a senha', sql("SELECT COUNT(*) FROM auditoria WHERE acao='senha_redefinida_cli' AND detalhes NOT LIKE '%Nebulosa%'") == '1')
if URL:
    c, t = entrar('direcao.geral', DIR_NOVA, 'institucional'); ok('Login da Direção com a nova senha', 'Sair' in t, c)
    c, t = entrar('direcao.geral', DIR9, 'institucional'); ok('Senha antiga deixa de funcionar', 'Sair' not in t, c)

# 17. Fluxo oficial da primeira instalação (prompt §9.4): admin do terminal → site → Equipe → nova diretoria → login
if URL:
    class Sessao:
        def __init__(s):
            s.op = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
        def get(s, q):
            try: r = s.op.open(URL + q); return r.status, r.read().decode()
            except urllib.error.HTTPError as e: return e.code, e.read().decode()
        def post(s, q_form, q_acao, dados):
            _, t = s.get(q_form); tok = re.search(r'name="_csrf" value="([0-9a-f]+)"', t).group(1)
            try: r = s.op.open(URL + q_acao, urllib.parse.urlencode(dict(dados, _csrf=tok)).encode()); return r.status, r.read().decode()
            except urllib.error.HTTPError as e: return e.code, e.read().decode()
    sql("DELETE FROM login_tentativas")
    adm = Sessao(); adm.post('?r=login', '?r=login', {'login': 'ana.souza', 'senha': SENHA_OK, 'tipo_acesso': 'institucional'})
    SENHA_DIR = 'Diretoria Orbital 2027'
    c, t = adm.post('?r=equipe.form', '?r=equipe.salvar', {'nome_completo': 'Marina Quasar', 'usuario': 'marina.quasar', 'email': 'marina@exemplo.test',
        'senha': SENHA_DIR, 'senha_confirmacao': SENHA_DIR, 'perfil': 'diretoria', 'situacao': 'ativo', 'categoria': 'gestao',
        'cargo': 'Diretora-Geral', 'setor': 'Direção', 'escola_id': ''})
    linha = sql("SELECT CONCAT_WS('|', u.perfil, u.situacao, v.cargo) FROM usuarios u LEFT JOIN vinculos_funcionais v ON v.usuario_id = u.id WHERE u.usuario = 'marina.quasar'")
    ok('Fluxo inicial: admin cria a diretoria pelo CRUD de Equipe (perfil, situação e cargo gravados)', linha == 'diretoria|ativo|Diretora-Geral', linha)
    dirc = Sessao(); c, t = dirc.post('?r=login', '?r=login', {'login': 'marina@exemplo.test', 'senha': SENHA_DIR, 'tipo_acesso': 'institucional'})
    ok('Fluxo inicial: a nova diretoria entra pelo card Institucional e vê o Dashboard', 'Sair' in t and 'menu-dash' in t, c)
    c, t = dirc.get('?r=dashboard'); ok('Fluxo inicial: Dashboard Acadêmico abre (200) para a nova diretoria', c == 200 and 'Dashboard Acadêmico' in t, c)
    c, t = dirc.post('?r=equipe.form', '?r=equipe.salvar', {'nome_completo': 'Outro Admin', 'usuario': 'outro.admin', 'email': 'outro@exemplo.test',
        'senha': SENHA_DIR + 'x', 'senha_confirmacao': SENHA_DIR + 'x', 'perfil': 'admin', 'situacao': 'ativo', 'categoria': 'gestao', 'cargo': 'Admin', 'setor': 'TI', 'escola_id': ''})
    ok('Fluxo inicial: diretoria NÃO consegue criar conta admin', sql("SELECT COUNT(*) FROM usuarios WHERE usuario = 'outro.admin'") == '0', c)
    pub = Sessao(); c, t = pub.post('?r=registro', '?r=registro', {'nome_completo': 'Intruso Teste', 'usuario': 'intruso.dir', 'email': 'intruso@exemplo.test',
        'senha': SENHA_DIR, 'senha_confirmacao': SENHA_DIR, 'perfil': 'diretoria', 'situacao': 'ativo', 'curso_id': sql("SELECT id FROM cursos LIMIT 1")})
    ok('Pré-cadastro público com perfil=diretoria forjado vira cadete pendente', sql("SELECT CONCAT(perfil,'|',situacao) FROM usuarios WHERE usuario = 'intruso.dir'") in ('cadete|pendente', ''), sql("SELECT CONCAT(perfil,'|',situacao) FROM usuarios WHERE usuario = 'intruso.dir'"))

f = [r for r in R if r[0] == 'FAIL']
print(f'\nTotal: {len(R)} | PASS: {len(R) - len(f)} | FAIL: {len(f)}')
with open(os.path.join(os.path.dirname(__file__), 'resultado_cli.md'), 'w', encoding='utf-8') as fh:
    fh.write(f'# Resultado — assistentes de terminal (pseudo-terminal Linux)\n\nTotal: **{len(R)}** · PASS: **{len(R)-len(f)}** · FAIL: **{len(f)}**\n\n| Resultado | Verificação |\n|---|---|\n')
    for r in R: fh.write(f'| {r[0]} | {r[1]} |\n')
sys.exit(1 if f else 0)
