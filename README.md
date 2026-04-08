# Sistema LMS - Prefeitura de Juazeiro

Plataforma de estudos para alunos e professores, com trilhas por modulo, aulas em video/PDF, biblioteca digital, avaliacao final e painel administrativo.

## Principais funcionalidades

- Autenticacao de alunos e administradores
- Dashboard com progresso por modulo
- Aulas com video (YouTube/upload) e material PDF
- Quiz final por modulo com nota minima configuravel
- Biblioteca digital por categorias
- Quadro de avisos
- Perfil do aluno com alteracao de senha/avatar
- Relatorios de desempenho do quiz para administracao

## Estrutura do projeto

- `index.php`: entrada principal (redireciona para login/painel)
- `login.php`, `logout.php`: autenticacao
- `dashboard.php`, `aula.php`, `library.php`, `quiz.php`, `quiz_result.php`, `perfil.php`: area do aluno
- `admin/`: painel administrativo (conteudo, alunos, quiz, biblioteca, avisos)
- `config/db.php`: conexao com banco e sessao
- `includes/`: protecao de rotas e header admin
- `assets/`: CSS, imagens e uploads
- `scripts/`: utilitarios CLI de manutencao (reset de usuarios)

## Requisitos

- PHP 8.0+
- MySQL/MariaDB
- Extensao PDO MySQL habilitada

## Configuracao

1. Crie o banco e as tabelas do sistema executando:

```bash
mysql -u root -p < database/schema.sql
```
2. Configure as variaveis de ambiente (opcional, recomendado para producao):

- `LMS_DB_HOST`
- `LMS_DB_NAME`
- `LMS_DB_USER`
- `LMS_DB_PASS`
- `LMS_REMEMBER_SECRET`

Se nao definir, o sistema usa valores locais padrao em `config/db.php`.

## Execucao local

No diretorio do projeto:

```bash
php -S localhost:8000
```

Acesse no navegador:

- `http://localhost:8000`

## Scripts de manutencao (CLI)

Resetar admin:

```bash
php scripts/reset_admin.php admin@lms.com 123456
```

Resetar aluno:

```bash
php scripts/reset_student.php aluno@exemplo.com 123456
```

## Deploy

- Checklist operacional: `DEPLOY_CHECKLIST.md`
- Estrutura de banco: `database/schema.sql`

## Melhorias de limpeza aplicadas

- Remocao de arquivos vazios e de teste da aplicacao web
- Migracao dos scripts de reset para pasta tecnica (`scripts/`) com bloqueio fora de CLI
- Endurecimento de sessao/cookies e token de "lembrar acesso"
- Ajustes de seguranca em consultas e redirecionamentos
- Validacoes basicas adicionais de upload

## Publicacao no GitHub

1. Inicialize o repositorio:

```bash
git init
```

2. Adicione os arquivos:

```bash
git add .
```

3. Commit inicial:

```bash
git commit -m "chore: limpeza, organizacao e documentacao inicial"
```

4. Conecte ao repositorio remoto e envie:

```bash
git remote add origin <URL_DO_REPOSITORIO>
git branch -M main
git push -u origin main
```
