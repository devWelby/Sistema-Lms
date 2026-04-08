# Checklist de Producao - LMS

## 1. Infraestrutura e acesso

- [ ] Servidor com PHP 8.0+ e MySQL/MariaDB atualizado.
- [ ] HTTPS ativo com certificado valido.
- [ ] Firewall liberando apenas portas necessarias (80/443/22).
- [ ] Acesso SSH restrito por chave, sem senha fraca.
- [ ] Usuario de deploy sem privilegios de administrador global.

## 2. Configuracao da aplicacao

- [ ] Definir variaveis de ambiente: `LMS_DB_HOST`, `LMS_DB_NAME`, `LMS_DB_USER`, `LMS_DB_PASS`.
- [ ] Definir `LMS_REMEMBER_SECRET` com chave forte e unica.
- [ ] Garantir que `display_errors` esteja desativado em producao.
- [ ] Configurar timezone e locale no servidor.
- [ ] Remover credenciais padrao e contas de teste.

## 3. Banco de dados

- [ ] Executar [database/schema.sql](database/schema.sql) em banco novo.
- [ ] Criar usuario do banco com privilegios minimos (sem SUPER/GRANT ALL).
- [ ] Validar backup automatico diario com politica de retencao.
- [ ] Testar restauracao de backup (nao apenas geracao do arquivo).
- [ ] Confirmar indices e chaves estrangeiras ativas.

## 4. Arquivos e permissoes

- [ ] Pasta `assets/uploads` com permissao de escrita apenas para o necessario.
- [ ] Bloquear execucao de scripts dentro de pasta de upload (regra do servidor web).
- [ ] Validar ownership correto de arquivos e pastas do projeto.
- [ ] Confirmar que `.env` nao esta publicado.
- [ ] Confirmar que logs nao expõem dados sensiveis.

## 5. Seguranca da aplicacao

- [ ] Trocar senha inicial do administrador apos primeiro acesso.
- [ ] Validar fluxo de login/logout e sessao.
- [ ] Confirmar que rotas administrativas exigem perfil `admin`.
- [ ] Testar uploads com arquivos invalidos e extensoes proibidas.
- [ ] Revisar periodicamente dependencias e versoes do PHP.

## 6. Observabilidade e suporte

- [ ] Ativar logs de acesso e erro do servidor web.
- [ ] Definir monitoramento basico (CPU, memoria, disco, uptime).
- [ ] Criar rotina de verificacao de disponibilidade (health check).
- [ ] Definir contato tecnico e procedimento de incidente.
- [ ] Manter changelog de versoes publicadas.

## 7. Teste de liberacao (go-live)

- [ ] Login de aluno e admin funcionando.
- [ ] Cadastro/edicao de modulos e aulas funcionando.
- [ ] Quiz, resultado e analytics funcionando.
- [ ] Biblioteca e avisos funcionando.
- [ ] Upload de avatar/video/pdf funcionando.
- [ ] Fluxo completo de uma turma testado ponta a ponta.
