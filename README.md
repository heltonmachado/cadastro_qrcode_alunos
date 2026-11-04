# Sistema de cadastro com QR Code

## Iniciar após clonar

Pré-requisitos: Git e Docker com o plugin Docker Compose instalados e em execução.

```bash
git clone https://github.com/heltonmachado/cadastro_qrcode_alunos.git
cd cadastro_qrcode_alunos/sistema_cadastro_mvc
cp .env.example .env
# Edite .env e configure SMTP_HOST, SMTP_USERNAME, SMTP_PASSWORD e SMTP_FROM_EMAIL.
docker compose up --build -d
```

O arquivo `.env` já seleciona a porta `8081`. Quando os containers estiverem prontos, acesse:

**http://localhost:8081/public/login.php**

Para executar em segundo plano, use `docker compose up --build -d`. Consulte os
logs com `docker compose logs -f`; pare e remova os containers com
`docker compose down`. Os dados do MySQL ficam em um volume e são preservados
por esse comando. Não use `docker compose down -v` se quiser manter os dados.

Se já tinha iniciado o projeto antes desta alteração e aparecer
`Class "mysqli" not found` ou se o projeto não encontrar a biblioteca de e-mail,
reconstrua a imagem:

```bash
APP_PORT=8081 docker compose up --build
```

### Escolher outra porta

Se a porta escolhida já estiver em uso, o Docker mostra
`Bind for 0.0.0.0:<porta> failed: port is already allocated`. Inicie o projeto
em outra porta, por exemplo:

```bash
APP_PORT=8082 docker compose up --build
```

Nesse caso, acesse **http://localhost:8082/public/login.php**. Também é possível
liberar a porta encerrando o serviço ou container que já a está usando.

### Banco de dados

O Compose inicia o MySQL e cria o banco `sistema_cadastro_qrcode`. Para ativar a
recuperação de senha e o cadastro do gerador QR, aplique as migrações uma vez
depois de iniciar os serviços:

```bash
docker compose exec -T mysql sh -c 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD" sistema_cadastro_qrcode' \
  < database/migrations/001_add_admin_email_and_password_reset.sql

docker compose exec -T mysql sh -c 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD" sistema_cadastro_qrcode' \
  < database/migrations/002_add_qr_student_fields.sql
```

As migrações adicionam o campo de e-mail a `usuario_admin`, criam a tabela de
tokens e adicionam endereço/estabelecimento à tabela `usuarios`. Execute cada
migração somente uma vez. Cadastros administrativos existentes
precisam receber um e-mail válido antes de poderem solicitar redefinição pelo
formulário. Após aplicar a migração, atualize cada conta existente no banco, por exemplo:

```sql
UPDATE usuario_admin SET email = 'pessoa@exemplo.com' WHERE id = 1;
```

O cadastro de novas contas passa a exigir e-mail.

O repositório não contém a criação das demais tabelas da aplicação; importe ou
crie também as tabelas necessárias para as funções principais (`usuario_admin`,
`usuarios` e `presencas`).

### Configurar envio de e-mail

Edite o `.env` (não compartilhe nem versione esse arquivo) e informe as
configurações do seu provedor SMTP. Por exemplo, para um provedor que aceite
STARTTLS, use a porta `587`, `SMTP_ENCRYPTION=tls`, o usuário SMTP, a senha ou
senha de aplicativo e o endereço remetente. Ajuste `APP_BASE_URL` para o
endereço público do sistema. O link de redefinição expira em 60 minutos.

Para outra porta local, altere `APP_PORT` e ajuste `APP_BASE_URL` para usar a
mesma porta. O Compose usa `root` como senha padrão do MySQL somente para
desenvolvimento; defina uma senha segura em `MYSQL_ROOT_PASSWORD` no `.env`.
