> **NOTA DE COMPATIBILIDADE SUPABASE:** este documento descreve a versão histórica MySQL. Para a migração PostgreSQL, consulte `../README_SUPABASE.md` e `STATUS_MIGRACAO_SUPABASE.md`. Não execute SQL/MySQL desta documentação em Supabase.

# Criação do administrador, acesso da Diretoria e diagnóstico de login

Guia do operador local (quem tem acesso ao PC/servidor). **Nenhuma senha aparece neste documento, no código, no Git ou nos logs**: todas são digitadas por você, ocultas, e gravadas apenas como `password_hash`.

## 1. Por que o administrador não é criado pelo site

O site nunca permite que alguém se cadastre como administrador, diretoria, docente ou funcionário: o pré-cadastro público cria **somente** cadete `pendente`, mesmo que o HTML seja alterado (testado). A origem de confiança dos papéis é o banco. Logo, a **primeira** conta mestre nasce no terminal de quem já controla o servidor; depois dela, as demais contas institucionais são criadas pelo site, no CRUD de **Equipe**.

| | Administrador técnico | Diretoria |
|---|---|---|
| Perfil no banco | `admin` | `diretoria` (cargo: Diretora-Geral, Vice-Diretora…) |
| Como é criado | `bin/criar_admin.php` (terminal) | Pelo admin, em Campus Digital → Equipe — ou pela carga DEMO |
| Pode criar contas `admin`/`diretoria` | Sim | Não |
| Vê o Dashboard Acadêmico | Sim | Sim |

## 2. Por que as senhas eram recusadas (diagnóstico reproduzido)

O script antigo foi executado em um banco isolado com cada caso. Causas reais encontradas (`docs/AUDITORIA_INICIAL.md` tem as saídas):

1. senha com menos de 10 caracteres;
2. senha só com letras (falta número) ou só com números;
3. confirmação diferente — fácil de errar porque, **no Windows, a senha aparecia na tela** (não havia leitura oculta);
4. **senha com acento** (ç, ã, é…): o console do Windows entrega os caracteres em outra codificação (CP850) e o script respondia "a senha deve combinar letras e números" mesmo havendo letras e números;
5. **e-mail já usado**: a carga DEMO já grava `adson.din@gmail.com` na conta `direcao.geral` (perfil diretoria); criar o admin com o mesmo e-mail era recusado ("E-mail já cadastrado");
6. nome de usuário com espaço/acento (ex.: "Adson Din");
7. a variável `FPIM_ADMIN_SENHA`, se esquecida no terminal, era usada **em silêncio** como senha.

Em todos os casos o script terminava na primeira falha, obrigando a digitar tudo de novo.

## 3. O assistente novo (`bin/criar_admin.php`)

- verifica antes o ambiente: versão do PHP, `pdo_mysql`, `mbstring`, `config.local.php`, conexão com o MySQL (com a causa provável em português) e se o banco tem estrutura;
- se já existir um administrador, **não cria outro**: mostra quais existem e indica `bin/redefinir_senha.php` e `bin/diagnostico_acesso.php` (criar mais um exige `--adicional`);
- pergunta **campo a campo** e repete só o campo inválido (até 5 tentativas), com o motivo exato: "falta pelo menos um número", "foram 9 caracteres", "Este e-mail já pertence à conta direcao.geral (perfil diretoria)…";
- sugere o nome de usuário a partir do nome (Enter aceita);
- senha e confirmação **ocultas**: Linux/macOS com `stty`; **Windows com o prompt seguro do PowerShell** (`Read-Host -AsSecureString`), sem a senha passar pela linha de comando ou histórico, e devolvida em UTF-8 (acentos funcionam e o login web aceita exatamente a mesma senha);
- nada é aparado: espaços fazem parte da senha (frases-senha são bem-vindas);
- mostra um resumo e pede confirmação; grava em transação, com auditoria sem segredos;
- `:sair`, Ctrl+C ou Ctrl+Z/Ctrl+D cancelam sem gravar.

Política central (`App\Services\PoliticaSenha`): **admin/diretoria** exigem no mínimo **8 caracteres, uma letra maiúscula e um número** (máximo técnico de 128). **Cadetes, docentes e funcionários** mantêm mínimo de 10 caracteres, letra e número e restrição ao nome de usuário. Essa exceção institucional foi criada apenas para a demonstração e exige endurecimento antes da publicação.

## 4. Passo a passo no Windows (XAMPP + MySQL80)

Pré-requisitos: serviço **MySQL80** em execução (Serviços do Windows), `app\config\config.local.php` com usuário/senha do seu MySQL, banco `fpim` com as migrações aplicadas. **Não é preciso abrir o painel do XAMPP** para o terminal: basta o PHP do XAMPP.

```powershell
# PowerShell ou Prompt de Comando (não use o Git Bash/mintty: ele não permite ocultar a senha)
C:\xampp\php\php.exe C:\xampp\htdocs\fpim\bin\diagnostico_acesso.php     # 1) como está o banco? (somente leitura)
C:\xampp\php\php.exe C:\xampp\htdocs\fpim\bin\criar_admin.php            # 2) cria o administrador
```

O que você deve ver (exemplo, sem segredos):

```text
FPIM · Criação do administrador técnico
────────────────────────────────────────────────────
  [ok] PHP 8.1 ou superior           em uso: 8.2.x (C:\xampp\php\php.exe)
  [ok] extensão pdo_mysql            carregada
  [ok] extensão mbstring             carregada
  [ok] app/config/config.local.php   encontrado
  [ok] conexão com o MySQL           127.0.0.1:3306, banco "fpim", usuário "..."
  [ok] tabela usuarios               existe

Responda às perguntas (digite :sair para cancelar).
Nome completo: Ana Lívia Souza
  Usuário: 3 a 30 caracteres, minúsculas sem acento, números, ponto, hífen ou sublinhado.
Nome de usuário [ana.souza]:
E-mail: ana.souza@exemplo.com

Requisitos da senha:
  • pelo menos 8 caracteres (no máximo 128)
  • pelo menos 1 letra MAIÚSCULA e 1 número
  • não são exigidos símbolos nem letras minúsculas
  • regra simplificada apenas para testes da administração e diretoria
Senha:                (o PowerShell mostra o próprio prompt; nada aparece enquanto você digita)
Confirme a senha:
Confira: ...
Criar esta conta? (s/N): s
✓ Administrador "ana.souza" criado (id 112).
```

Depois: `http://localhost/fpim/` → **Portal do Cadete** → card **Acesso Institucional** (à direita) → usuário ou e-mail + senha.

**Se aparecer "Não foi possível ocultar a digitação neste terminal"**: o PowerShell não respondeu (ex.: terminal sem console, como o Git Bash). Responda `n`, abra o **PowerShell** ou o **Prompt de Comando** e rode de novo. Só responda `s` se aceitar a senha visível na tela.

### Códigos de saída

`0` criado · `1` dados inválidos (modo `--nao-interativo`) · `2` tentativas esgotadas · `3` já existe administrador · `4` ambiente/banco com problema · `130` cancelado.

## 5. Ordem recomendada na primeira instalação

1. Configuração do banco (`config.local.php`) e serviço MySQL80 ativo.
2. **Backup** (`mysqldump -u root -p fpim > backup_fpim_AAAA-MM-DD.sql`) e migrações (`php bin/migrar.php --status`, depois `--aplicar --confirmo-backup`).
3. `php bin/criar_admin.php` → conta admin.
4. Login no card **Acesso Institucional** com essa conta.
5. Campus Digital → **Equipe** → **Cadastrar integrante**: perfil `diretoria`, cargo "Diretora-Geral", setor, e-mail, senha inicial (a pessoa troca depois em **Meus dados**).
6. Login de teste com a conta da diretoria → aba **Dashboard** aparece no topo.

Este fluxo exato (terminal → site → Equipe → diretoria → login → Dashboard) é executado em `tests/cli/test_assistentes_cli.py`.

**Caminho alternativo — base de demonstração** (apresentação em sala): após backup, `php bin/popular_demo.php --verificar` e `php bin/popular_demo.php --executar --confirmo-backup`. Ela cria 41 contas fictícias, incluindo `direcao.geral` (e-mail da proprietária) e `vice.diretoria`; as duas senhas são pedidas de forma oculta. **Não misture** os caminhos: se a carga DEMO já criou `direcao.geral` com o seu e-mail, use **outro e-mail** para o administrador técnico.

> Exceção legada documentada: a senha da Direção Geral na carga DEMO aceita 9 caracteres (definida antes da regra de 10), **somente** em `ambiente=desenvolvimento` e com aviso para trocá-la antes de publicar. O mínimo global continua 10.

## 6. "Usuário/e-mail ou senha inválidos" — como descobrir o motivo

O site mostra sempre a mesma mensagem genérica (de propósito: não revela quais contas existem). O motivo real aparece no terminal:

```powershell
C:\xampp\php\php.exe C:\xampp\htdocs\fpim\bin\diagnostico_acesso.php --login=direcao.geral
```

Mostra (sem senha nem hash): banco em uso e contas por perfil; se o usuário/e-mail existe; perfil; situação (só `ativo` entra); **card correto**; se o hash é válido; falhas recentes e **bloqueio temporário** (5 tentativas em 15 min); último login. Opcionalmente testa uma senha digitada (oculta): "a senha CONFERE" ou "NÃO confere". `--liberar-bloqueio` remove o bloqueio daquela conta.

Exemplo real da captura enviada: o login foi tentado com `diretor@gmail.com`, que **não existe** na base (a direção da carga DEMO é `direcao.geral` / `adson.din@gmail.com`). A mensagem genérica estava correta. Verificado no banco de teste: `direcao.geral` entra pelo usuário ou pelo e-mail, com qualquer combinação de maiúsculas, e é recusada no card do cadete com orientação.

Esqueceu a senha? `C:\xampp\php\php.exe C:\xampp\htdocs\fpim\bin\redefinir_senha.php` (oculta, mesma política, auditoria, libera o bloqueio; não altera perfil nem situação).

## 7. Limitações

- A leitura oculta no Windows (PowerShell) foi escrita e verificada estaticamente (o script exato é decodificado e conferido em `tests/TesteAssistentesSemBanco.php`), mas **não foi executada em um Windows real** nesta entrega. Teste de 2 minutos: rodar `criar_admin.php` e conferir que nada aparece ao digitar a senha.
- Não há envio de e-mail (convite, recuperação de senha) nem troca obrigatória no primeiro acesso: a senha inicial definida pelo admin deve ser trocada pela pessoa em **Meus dados**.
