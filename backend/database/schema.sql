-- Esquema do banco de dados (MySQL 8 / MariaDB 10.6+).
-- Executado por bin/init-db.php na subida do container; é idempotente.
--
-- utf8mb4_unicode_ci: a comparação e a ordenação ignoram maiúsculas E acentos
-- ("álvaro" fica entre "Ana" e "Bruno"), o que o COLLATE NOCASE do SQLite não
-- fazia (só dobrava letras ASCII).

CREATE TABLE IF NOT EXISTS pessoas (
    id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nome             VARCHAR(120) NOT NULL,
    cpf              CHAR(11)     NOT NULL,
    rg               VARCHAR(20)  NOT NULL,
    nome_genitora    VARCHAR(120) NOT NULL,
    email            VARCHAR(254) NOT NULL,
    telefone         VARCHAR(11)  NULL,
    data_nascimento  DATE         NOT NULL,
    criado_em        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT uq_pessoas_cpf UNIQUE (cpf),
    INDEX idx_pessoas_nome (nome)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- Endereços: cada pessoa pode ter vários. Apagar a pessoa apaga os endereços
-- dela (ON DELETE CASCADE), então nunca sobra endereço órfão.
CREATE TABLE IF NOT EXISTS enderecos (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    pessoa_id      INT UNSIGNED NOT NULL,
    cep            CHAR(8)      NOT NULL,
    logradouro     VARCHAR(150) NOT NULL,
    numero         VARCHAR(10)  NOT NULL,
    complemento    VARCHAR(60)  NULL,
    bairro         VARCHAR(80)  NOT NULL,
    cidade         VARCHAR(80)  NOT NULL,
    uf             CHAR(2)      NOT NULL,
    criado_em      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    INDEX idx_enderecos_pessoa (pessoa_id),
    CONSTRAINT fk_enderecos_pessoa FOREIGN KEY (pessoa_id)
        REFERENCES pessoas (id) ON DELETE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;
