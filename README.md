Sistema de Cadastro com QR Code

Sistema em PHP puro com Apache, MySQL e PHPMailer. Cadastro de alunos, geracao de QR Code, controle de presencas, login administrativo e recuperacao de senha por e-mail.
Como executar
Pre-requisitos

    Git
    Docker com o plugin Docker Compose v2, em execucao

1. Clonar e entrar na pasta

git clone https://github.com/heltonmachado/cadastro_qrcode_alunos.git
cd cadastro_qrcode_alunos

2. Criar o .env

cp .env.example .env

Edite o .env e configure pelo menos:

APP_PORT=8081
APP_BASE_URL=http://localhost:8081
MYSQL_ROOT_PASSWORD=root

SMTP_HOST=
SMTP_PORT=587
SMTP_ENCRYPTION=tls
SMTP_USERNAME=
SMTP_PASSWORD=
SMTP_FROM_EMAIL=
SMTP_FROM_NAME=Sistema de Cadastro

    Sem SMTP preenchido o sistema sobe, mas o e-mail de recuperacao de senha nao vai ser enviado.

3. Subir os containers

docker compose up --build -d

Verificar se subiu:

docker compose ps
docker compose logs -f

4. Acessar

Quando os containers estiverem prontos, acesse:

http://localhost:8081/login.php

    Atencao: nao use /public/login.php. O Apache ja aponta para a pasta public como raiz. O certo e /login.php direto.

Ou use o script:

./start.sh

Ele abre o navegador na porta certa, lendo o APP_PORT do seu .env.
5. Aplicar as migracoes do banco

O Compose ja cria o banco sistema_cadastro_qrcode. Aplique as migracoes uma vez, depois de subir os servicos:

docker compose exec -T mysql sh -c 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD" sistema_cadastro_qrcode' \
  < database/migrations/001_add_admin_email_and_password_reset.sql

docker compose exec -T mysql sh -c 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD" sistema_cadastro_qrcode' \
  < database/migrations/002_add_qr_student_fields.sql

As migracoes adicionam o campo de e-mail a usuario_admin, criam a tabela de tokens e adicionam endereco/estabelecimento a usuarios. Execute cada migracao somente uma vez.

Cadastros administrativos existentes precisam receber um e-mail valido antes de poderem solicitar redefinicao pelo formulario:

UPDATE usuario_admin SET email = 'pessoa@exemplo.com' WHERE id = 1;

O cadastro de novas contas passa a exigir e-mail.

    Nota: o repositorio nao contem a criacao das demais tabelas da aplicacao; importe ou crie tambem as tabelas necessarias para as funcoes principais (usuario_admin, usuarios e presencas).

Escolher outra porta

O arquivo .env ja seleciona a porta 8081 por padrao.

Se a porta ja estiver em uso, o Docker mostra Bind for 0.0.0.0:<porta> failed: port is already allocated. Nesse caso, mude em 2 lugares no .env:

APP_PORT=8082
APP_BASE_URL=http://localhost:8082

E suba de novo:

docker compose up --build -d

Acesse entao http://localhost:8082/login.php.

Tambem e possivel subir sem editar o .env, so para aquela execucao:

APP_PORT=8082 docker compose up --build -d

Banco de dados

    Host dentro do Docker: mysql
    Banco: sistema_cadastro_qrcode
    Usuario: root
    Senha: valor de MYSQL_ROOT_PASSWORD no .env (padrao root, somente para desenvolvimento)

Os dados do MySQL ficam no volume mysql-data e sao preservados por docker compose down. Nao use docker compose down -v se quiser manter os dados, porque o -v apaga o volume.
Configurar envio de e-mail

Edite o .env (nao compartilhe nem versione esse arquivo) e informe as configuracoes do seu provedor SMTP. Por exemplo, para um provedor que aceite STARTTLS, use a porta 587, SMTP_ENCRYPTION=tls, o usuario SMTP, a senha ou senha de aplicativo e o endereco remetente. Ajuste APP_BASE_URL para o endereco publico do sistema. O link de redefinicao expira em 60 minutos.
Comandos uteis

# Ver status
docker compose ps

# Ver logs
docker compose logs -f

# Parar sem apagar o banco
docker compose down

# Parar e apagar TUDO, incluindo o banco - cuidado
docker compose down -v

# Reconstruir do zero se der erro de mysqli ou PHPMailer
docker compose up --build -d

Solucao de problemas

Class "mysqli" not found ou projeto nao encontra a biblioteca de e-mail
Reconstrua a imagem:

docker compose up --build -d

port is already allocated
Troque o APP_PORT no .env e o APP_BASE_URL para a mesma porta, como no exemplo da secao Escolher outra porta.

Pagina em branco ou 404 em /public/login.php
O certo e http://localhost:8081/login.php, sem /public. O Dockerfile ja aponta o Apache para /var/www/html/public.

DB connection refused
Dentro do Docker o host do banco e mysql, nao localhost. No docker-compose.yml ja esta DB_HOST=mysql.
Estrutura

.
├── app/                  # Codigo PHP da aplicacao
├── config/               # Configuracoes
├── database/migrations/  # Migracoes SQL
├── public/               # Raiz publica - login.php, etc.
├── Dockerfile            # PHP 8.4 + Apache
├── docker-compose.yml    # App + MySQL 8.0
├── start.sh              # Abre o navegador na porta certa
└── .env.example          # Modelo de variaveis

