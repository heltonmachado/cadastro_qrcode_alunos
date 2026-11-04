ALTER TABLE usuarios
    ADD COLUMN endereco VARCHAR(255) NULL AFTER cpf,
    ADD COLUMN estabelecimento VARCHAR(150) NULL AFTER curso;
