# Instalação incremental — Windows / XAMPP / MySQL Server 8

## Proteção do que já existe

**NÃO** apagar o banco `fpim`, executar `DROP DATABASE`, sobrescrever o MySQL nem importar
o `fpim_completo.sql` sobre uma instalação que já contém dados.

O computador do usuário já possui **MySQL Server 8.0** no serviço `MySQL80`, na porta **3306**.
No XAMPP ligue **somente Apache**. Não tente ligar o MySQL do XAMPP na mesma porta.

1. Faça um backup do banco `fpim` no MySQL Workbench (Data Export) ou via `mysqldump`.
2. Faça uma cópia de segurança da pasta do site anterior antes de substituí-la pela versão em desenvolvimento.
3. Copie o conteúdo atualizado para `C:\xampp\htdocs\fpim`, conferindo que existe `public\index.php`.
4. Crie `app\config\config.local.php` copiando `config.local.example.php` e informe a senha local,
   **sem publicá-la nem enviá-la por chat**. O arquivo não é fornecido no pacote.
5. Abra o terminal com acesso ao MySQL8:
   ```powershell
   & "C:\Program Files\MySQL\MySQL Server 8.0\bin\mysql.exe" -u root -p fpim
   ```
6. Dentro do prompt `mysql>` execute **nesta ordem**, uma vez após o backup:
   ```sql
   SOURCE C:/xampp/htdocs/fpim/database/migrations/003_campus_multiverso.sql;
   SOURCE C:/xampp/htdocs/fpim/database/migrations/004_quadro_institucional.sql;
   SOURCE C:/xampp/htdocs/fpim/database/seeds/004_cursos_iniciais.sql;
   SOURCE C:/xampp/htdocs/fpim/database/seeds/005_disciplinas_iniciais.sql;
   ```
7. Confirme tabelas, cursos e integridade:
   ```sql
   SELECT VERSION();
   SHOW TABLES;
   SELECT COUNT(*) AS escolas FROM escolas;
   SELECT COUNT(*) AS cursos FROM cursos;
   SELECT COUNT(*) AS disciplinas FROM disciplinas;
   SELECT perfil, situacao, COUNT(*) FROM usuarios GROUP BY perfil, situacao;
   ```
8. Para carregar 41 contas de demonstração (10 cadetes e 31 colaboradores), siga `docs/multiverso/CARGA_DEMONSTRACAO.md`; nunca use senhas no arquivo SQL.
9. Execute os testes de lógica:
   ```powershell
   & "C:\xampp\php\php.exe" tests\TesteNovosModulosSemBanco.php
   ```
10. Acesse `http://localhost/fpim/public/index.php?r=orientacao` e
   `http://localhost/fpim/public/index.php?r=registro`.
11. Com sua conta admin, valide `r=equipe`, `r=cadetes`, `r=cursos`, `r=academico`, `r=agenda`, `r=projetos`.

### Observações

- Versão exigida: PHP 8.0+ com `pdo_mysql` e `mbstring` habilitados. A versão 8.5 do XAMPP informada anteriormente suporta recursos necessários.
- `codigo` de curso é UNIQUE. Os 16 cursos iniciais são propostas fictícias, editáveis.
- O arquivo SQL original `fpim_completo.sql` permanece intacto; a migração é separada.
- A `003` usa `ALTER TABLE` e deve ser aplicada com backup. **Não execute pelo site público.**
- Se uma consulta falhar por tabela inexistente, suspenda os testes até confirmar a aplicação da migration.
- Nunca execute scripts para alterar a tabela `usuarios` sem verificar perfis e registros do banco já existente.

**Complemento de quadro funcional:** a migration 004 acrescenta o perfil `funcionario`, `vinculos_funcionais` e `registros_demo`. O cadastro da Direção Geral só será criado ao executar o carregador CLI com senha fornecida privadamente no terminal.
