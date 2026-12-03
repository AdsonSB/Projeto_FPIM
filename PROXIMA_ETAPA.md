# Próxima etapa

## Validação no PC do usuário (≈15 min) — antes de qualquer nova funcionalidade
Roteiro em `docs/TESTE_DE_HOMOLOGACAO_ATUAL.md` (seção final):
1. Backup do MySQL80; copiar a pasta para `C:\xampp\htdocs\fpim` mantendo `config.local.php`.
2. `php bin/migrar.php --status`; `php bin/diagnostico_acesso.php --login=direcao.geral`.
3. `php bin/criar_admin.php` no PowerShell: confirmar que a senha NÃO aparece e que acentos são aceitos.
4. Login institucional → aba Dashboard; homepage → botão Dashboard; cometa e pausa no login/pré-cadastro.
5. Repetir no Firefox/Edge.
6. Preencher integrantes no README, criar o repositório e fazer o push (sem `config.local.php`).

## Depois
- Troca obrigatória de senha no primeiro acesso para contas criadas pelo admin; convite/recuperação por e-mail.
- Avaliações teórica/prática separadas; frequência por encontro.
- Arena FPIM (multiplayer) — fora do escopo atual.
