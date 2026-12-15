# CRUD de Pessoas — entrega do trabalho de Desenvolvimento de Software

Projeto didático com frontend (HTML/CSS/JS puros) e backend (API REST em PHP 8.3,
sem frameworks), agora com **MySQL 8.4** no lugar do SQLite.

## O que foi feito (critérios de avaliação)

| Critério | O que foi entregue |
| --- | --- |
| **5,0–6,0** — `erros.README` | [`erros.README`](erros.README): 18 erros encontrados no código original, com arquivo e linha, como reproduzir e a correção. 13 foram corrigidos, e os mais importantes ganharam testes. |
| **7,0** — novos campos | Pessoa ganhou **e-mail** (obrigatório), **telefone** (opcional, com máscara) e **data de nascimento** (não pode ser futura nem anterior a 1900). Estão no banco, na API, na validação (backend e frontend com as mesmas mensagens), no formulário e na tabela. |
| **8,0** — trocar o banco | **SQLite → MySQL 8.4**: novo serviço `db` no `docker-compose.yml`, extensão `pdo_mysql` na imagem, esquema reescrito (InnoDB, utf8mb4, chave estrangeira), configuração por variáveis de ambiente (`DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASSWORD`) e um banco separado para os testes. |
| **10,0** — mais um formulário | Novo cadastro de **Endereços** (`enderecos.html`): CRUD completo, com cada endereço ligado a uma pessoa (chave estrangeira com `ON DELETE CASCADE`). Os campos são pessoa (select), CEP com máscara, logradouro, número, complemento, bairro, cidade e UF. Uma navegação no topo liga as duas páginas. |

## Como rodar

Pré-requisito: Docker Desktop (ou Docker Engine com o plugin compose).

```powershell
docker compose up -d --build
```

| Serviço | Endereço |
| --- | --- |
| Frontend — Pessoas | http://localhost:8080 |
| Frontend — Endereços | http://localhost:8080/enderecos.html |
| API | http://localhost:8081 (ex.: `/pessoas`, `/enderecos`, `/health`) |
| MySQL | `localhost:3307` (usuário `crud`, senha `crud_senha`, banco `crud_pessoas`) |

Na primeira subida, o MySQL leva alguns segundos para iniciar. O backend espera o
banco ficar pronto e cria as tabelas sozinho (`backend/bin/init-db.php`).

> As senhas do `docker-compose.yml` servem só para desenvolvimento.

Para apagar os dados e começar do zero:

```powershell
docker compose down -v
```

## Testes

```powershell
docker compose --profile testes run --rm unidade
```

```powershell
docker compose --profile testes run --rm testes
```

```powershell
docker compose --profile testes run --rm frontend-testes
```

- **unidade**: validação, serviços, rotas, tratamento de erros e o contrato do
  repositório, rodado contra o MySQL de testes (`crud_pessoas_teste`, recriado a
  cada execução) e contra um dublê em memória. São 156 casos.
- **testes**: a API vista de fora, por HTTP, com o banco real. São 69 casos.
- **frontend-testes**: validação, máscaras e o cliente HTTP, em Node puro. São 84 casos.

## API

| Método | Rota | Descrição |
| --- | --- | --- |
| GET | `/pessoas` | lista (ordenada por nome, ignorando acentos) |
| POST | `/pessoas` | cria |
| GET/PUT/DELETE | `/pessoas/{id}` | busca / atualiza / remove (remove também os endereços) |
| GET | `/enderecos` | lista com o nome da pessoa (`pessoa_nome`) |
| POST | `/enderecos` | cria |
| GET/PUT/DELETE | `/enderecos/{id}` | busca / atualiza / remove |

Exemplo de pessoa:

```json
{
  "nome": "Maria da Silva",
  "cpf": "111.444.777-35",
  "rg": "MG-1234",
  "nome_genitora": "Ana Lima",
  "email": "maria@exemplo.com",
  "telefone": "(11) 98765-4321",
  "data_nascimento": "1990-05-20"
}
```

Exemplo de endereço:

```json
{
  "pessoa_id": 1,
  "cep": "01310-100",
  "logradouro": "Avenida Paulista",
  "numero": "1578",
  "complemento": "Andar 5",
  "bairro": "Bela Vista",
  "cidade": "São Paulo",
  "uf": "SP"
}
```

## Principais arquivos alterados ou criados

- `docker-compose.yml`: serviço `db` (MySQL), variáveis de banco e testes usando a imagem com `pdo_mysql`
- `backend/Dockerfile` e `backend/docker/entrypoint.sh`: `pdo_mysql`, e o CMD passa a ser respeitado
- `backend/docker/mysql-init/01-banco-de-testes.sql`: banco separado para os testes
- `backend/database/schema.sql`: tabelas `pessoas` e `enderecos` em MySQL
- `backend/src/Config/Config.php`, `Database/Connection.php` e `Database/Schema.php`: conexão MySQL
- `backend/src/Domain/Pessoa.php` e `PessoaValidator.php`: campos novos
- `backend/src/Domain/Endereco*.php`, `Repository/*Endereco*.php`, `Service/EnderecoService.php`, `Controller/EnderecoController.php` e `Http/EnderecoPresenter.php`: o segundo cadastro
- `frontend/public/enderecos.html`, `js/enderecos.js`, `js/ui/enderecos.js` e `js/validadorEndereco.js`: o segundo formulário
- `frontend/public/js/formatos.js`: máscaras de telefone e CEP, e datas no formato dd/mm/aaaa
