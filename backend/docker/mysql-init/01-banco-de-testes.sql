-- Executado pelo container do MySQL apenas na primeira inicialização
-- (volume vazio). Cria um banco separado para a suíte de unidade, que apaga e
-- recria as tabelas a cada execução — assim os testes nunca tocam nos dados
-- do banco principal (crud_pessoas).
CREATE DATABASE IF NOT EXISTS crud_pessoas_teste
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

GRANT ALL PRIVILEGES ON crud_pessoas_teste.* TO 'crud'@'%';
