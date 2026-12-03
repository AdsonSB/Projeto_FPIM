# FPIM — Senha institucional simplificada para testes

## Decisão aplicada
Somente `admin` e `diretoria`: mínimo **8 caracteres**, **uma letra maiúscula** e **um número**. Sem exigência de símbolo nem letra minúscula; limite técnico máximo de 128 caracteres. Exemplo de formato (não é uma senha padrão): `A1234567`.

Cadetes, professores e funcionários mantêm a política existente (mínimo 10, letra+número e não conter o usuário). O cadastro institucional continua restrito: **não foi habilitado registro público de administradores ou diretoria**.

## Alterações
- `app/Services/PoliticaSenha.php`: regra por perfil, com documentação e mensagens coerentes.
- `app/Core/Validator.php`, `app/Services/CadastroUsuario.php`: formulários passam o perfil real ao validador.
- `app/Services/ContaAdministrativa.php`: primeira conta admin validada com a regra institucional; na redefinição o perfil é lido no banco.
- `bin/criar_admin.php`, `bin/redefinir_senha.php`: instruções e validação alinhadas.
- `bin/popular_demo.php`: diretoria segue regra institucional sem exceção legada; senha compartilhada da carga demo continua no mínimo 12.
- `app/Views/equipe/form.php`, `app/Views/auth/_campos_conta.php`: dicas específicas aos perfis.
- `tests/TesteAssistentesSemBanco.php`: novos casos positivos e negativos.

## Como testar no VS Code
```powershell
cd C:\xampp\htdocs\fpim
& "C:\xampp\php\php.exe" tests\TesteAssistentesSemBanco.php
& "C:\xampp\php\php.exe" bin\criar_admin.php
```
O script de criação só prossegue após conexão PDO PostgreSQL funcionar. A senha é digitada sem aparecer no terminal, se o PowerShell oferecer console seguro.

## Segurança
Regra reduzida adequada somente a demonstrações e laboratório. Para instalação pública, fortalecer a política, proteger sessões, manter `password_hash()` / `password_verify()` e não compartilhar credenciais. Nenhuma migração SQL é necessária; não alteramos nenhuma senha existente ou o Supabase.
