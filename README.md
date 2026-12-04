# API Barbearia (Laravel + Sanctum)

API REST desenvolvida em **PHP 8.2+** com **Laravel 12** e **Laravel Sanctum** para o Trabalho 3, dando continuidade ao projeto de Gestão de Barbearia dos Trabalhos 1 e 2.

A aplicação expõe apenas endpoints de API em `routes/api.php` (sem rotas web ou views HTML), retorna respostas padronizadas em **JSON**, utiliza **Migrations**, **Seeders**, **Eloquent ORM** com relacionamentos, validação com **Form Requests**, proteção de senha (`$hidden`), **Login Throttling** e políticas de autorização (**Policies**) por perfil.

---

## 1. Relatório do Projeto

- **Autor:** Juan Estevan
- **O que foi desenvolvido:**
  - Configuração do projeto Laravel 12 exclusivo para API (`routes/api.php`), middleware `ForceJsonResponse` e tratamento global de erros JSON em `bootstrap/app.php`.
  - Trait `ApiResponse` para padronizar as respostas de sucesso (`status`, `message`, `data`) e erro (`status`, `message`, `errors`).
  - Migrations, Seeders (`DatabaseSeeder`) e Models Eloquent (`User`, `Barbeiro`, `Servico`, `Agendamento`) com relacionamentos (`hasMany` / `belongsTo`) e proteção de campos sensíveis (`$hidden`).
  - Autenticação via **Laravel Sanctum** (`AuthController`) com tokens Bearer, além de **Login Throttling** no login.
  - Controle de acesso por perfil com **Policies** (`BarbeiroPolicy` e `ServicoPolicy`): consultas e agendamentos liberados para todos os usuários autenticados; cadastro, edição e remoção de barbeiros/serviços restritos a `ADMINISTRADOR`.
  - CRUD completo (`GET`, `POST`, `PUT`, `DELETE`) para barbeiros, serviços e agendamentos, com validação via Form Requests e bloqueio de conflito de horário por barbeiro (`409 Conflict`).
  - Testes automatizados (`BarbeariaApiTest`) e coleção exportada do **Postman** (`postman/`).

### Particularidades e Regras de Negócio
- **Apenas API:** O carregamento de rotas web foi removido em `bootstrap/app.php`, garantindo respostas sempre em JSON mesmo em erros `401`, `403`, `404`, `405`, `422` e `429`.
- **Proteção contra força bruta:** Após 5 tentativas de login com senha incorreta para o mesmo `email + IP`, o endpoint `/api/auth/login` bloqueia novas tentativas por 60 segundos (`429 Too Many Requests`). Logins corretos não são contabilizados.
- **Conflito de agenda:** Ao criar ou atualizar um agendamento, a API valida se o barbeiro e o serviço estão ativos (`422`) e se já existe outro agendamento para o mesmo barbeiro no mesmo `data_hora` (`409`), ignorando o próprio ID durante atualizações (`PUT`).
- **Banco separado:** Configurado para usar o banco `barbearia_api` no MySQL, separado do banco `barbearia` dos trabalhos anteriores.
- **Perfil padrão no registro:** Quando `/api/auth/register` é chamado sem informar `perfil`, o usuário é criado como `RECEPCIONISTA`.

---

## 2. Requisitos

- **PHP 8.2+** (extensões `pdo_mysql`, `pdo_sqlite`, `mbstring`, `openssl`, `fileinfo`, `curl`)
- **Composer 2.x**
- **MySQL 8.0+** ou **MariaDB 10.4+** (XAMPP / Laragon / WampServer)
- **Postman** (para importar e rodar a coleção de testes)

---

## 3. Instalação e Configuração

### 3.1 Clonar o repositório e instalar dependências
```bash
git clone https://github.com/JBEstevan/api-barbearia.git
cd api-barbearia
composer install
```

### 3.2 Configurar o `.env`
Copie o arquivo de exemplo e gere a `APP_KEY`:
```bash
cp .env.example .env
php artisan key:generate
```

Confira as variáveis de banco no `.env`:
```env
APP_NAME="API Barbearia"
APP_LOCALE=pt_BR

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=barbearia_api
DB_USERNAME=root
DB_PASSWORD=
```

### 3.3 Criar o banco e rodar Migrations + Seeders
Com o MySQL rodando (ex.: XAMPP), crie o banco `barbearia_api`:
```sql
CREATE DATABASE IF NOT EXISTS barbearia_api CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Em seguida, execute:
```bash
php artisan migrate --seed
```
> No Windows com XAMPP, caso `php` não esteja no PATH, use `C:\xampp\php\php.exe artisan migrate --seed`.

### 3.4 Iniciar o servidor local
```bash
php artisan serve
```
URL base da API: **`http://localhost:8000/api`**

---

## 4. Usuários do Seeder e Padrão JSON

### Usuários criados pelo `DatabaseSeeder`
- **Administrador (`ADMINISTRADOR`):** `admin@barbearia.com` / senha `password`
- **Recepcionista (`RECEPCIONISTA`):** `recepcionista@barbearia.com` / senha `password`

### Formato padrão das respostas

**Sucesso (`200` / `201`):**
```json
{
  "status": "success",
  "message": "Agendamento criado com sucesso.",
  "data": { ... }
}
```

**Erro (`401` / `403` / `404` / `409` / `422` / `429`):**
```json
{
  "status": "error",
  "message": "Erro de validação nos dados enviados.",
  "errors": {
    "preco": ["O preço deve ser maior que zero (mínimo 0.01)."]
  }
}
```

---

## 5. Rotas da API e Dados de Teste

> Todas as rotas, exceto `/api/auth/login` e `/api/auth/register`, exigem o cabeçalho `Authorization: Bearer SEU_TOKEN_AQUI` e `Accept: application/json`.

### Autenticação (`/api/auth`)
| Método | Rota | Descrição | Payload de Exemplo (JSON) |
| :--- | :--- | :--- | :--- |
| `POST` | `/api/auth/login` | Autentica e retorna token Bearer (5 erros -> `429`) | `{"email":"admin@barbearia.com","password":"password"}` |
| `POST` | `/api/auth/register` | Cadastra usuário e retorna token | `{"name":"Parceiro","email":"parceiro@empresa.com","password":"SenhaForte123","password_confirmation":"SenhaForte123","perfil":"ADMINISTRADOR"}` |
| `GET` | `/api/auth/me` | Retorna dados do usuário autenticado | — |
| `PUT` | `/api/auth/password` | Altera a senha do usuário autenticado | `{"current_password":"password","password":"NovaSenha123","password_confirmation":"NovaSenha123"}` |
| `POST` | `/api/auth/logout` | Revoga o token Bearer atual | — |

### Barbeiros (`/api/barbeiros`)
| Método | Rota | Descrição | Payload de Exemplo (JSON) |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/barbeiros` | Lista barbeiros (`?ativo=1` opcional) | — |
| `POST` | `/api/barbeiros` | Cadastra barbeiro *(apenas `ADMINISTRADOR`)* | `{"nome":"Rafael Mendes","telefone":"(42) 99876-5432","email":"rafael@barbearia.com","especialidade":"Navalhado","ativo":true}` |
| `GET` | `/api/barbeiros/{id}` | Detalhes do barbeiro e agenda | — |
| `PUT` | `/api/barbeiros/{id}` | Atualiza barbeiro *(apenas `ADMINISTRADOR`)* | `{"nome":"Carlos Silva","telefone":"(42) 98888-1111","email":"carlos@barbearia.com","especialidade":"Barboterapia","ativo":true}` |
| `DELETE` | `/api/barbeiros/{id}` | Remove um barbeiro *(apenas `ADMINISTRADOR`)* | — |

### Serviços (`/api/servicos`)
| Método | Rota | Descrição | Payload de Exemplo (JSON) |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/servicos` | Lista serviços (`?status=1` opcional) | — |
| `POST` | `/api/servicos` | Cadastra serviço *(apenas `ADMINISTRADOR`)* | `{"nome":"Sobrancelha na Navalha","preco":20.00,"duracao":15,"status":true}` |
| `GET` | `/api/servicos/{id}` | Detalhes de um serviço | — |
| `PUT` | `/api/servicos/{id}` | Atualiza serviço *(apenas `ADMINISTRADOR`)* | `{"nome":"Corte Premium","preco":45.00,"duracao":35,"status":true}` |
| `DELETE` | `/api/servicos/{id}` | Remove um serviço *(apenas `ADMINISTRADOR`)* | — |

### Agendamentos (`/api/agendamentos`)
| Método | Rota | Descrição | Payload de Exemplo (JSON) |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/agendamentos` | Lista agendamentos (`?barbeiro_id=` e `?data=YYYY-MM-DD`) | — |
| `POST` | `/api/agendamentos` | Cria agendamento (valida conflito `409`) | `{"cliente_nome":"Lucas Andrade","cliente_telefone":"(42) 99555-4321","barbeiro_id":1,"servico_id":1,"data_hora":"2026-12-20 16:00:00","observacoes":"Máquina 1"}` |
| `GET` | `/api/agendamentos/{id}` | Detalhes do agendamento | — |
| `PUT` | `/api/agendamentos/{id}` | Atualiza agendamento | `{"cliente_nome":"Marcos Pereira","cliente_telefone":"(42) 99123-4567","barbeiro_id":1,"servico_id":3,"data_hora":"2026-12-20 17:00:00"}` |
| `DELETE` | `/api/agendamentos/{id}` | Remove um agendamento | — |

---

## 6. Como Testar

### Postman (Cliente HTTP)
Os arquivos exportados estão na pasta `postman/`:
- [`postman/API_Barbearia.postman_collection.json`](postman/API_Barbearia.postman_collection.json)
- [`postman/API_Barbearia.postman_environment.json`](postman/API_Barbearia.postman_environment.json)

**Passo a passo para importar e testar:**
1. Abra o **Postman**, clique em **Import** e selecione os dois arquivos da pasta `postman/`.
2. No canto superior direito, selecione o environment **`API Barbearia - Local`**.
3. Inicie a API com `php artisan serve`.
4. Execute **`1. Autenticação (Sanctum) > Login (Gera Token Bearer)`** — o script de teste da requisição salva `data.token` automaticamente na variável `{{token}}` para todas as outras pastas.
5. Teste os CRUDs nas pastas **2, 3 e 4** e os cenários de erro na pasta **`5. Testes de Validação e Segurança`** (`401` sem token, `422` de validação, `409` de conflito de horário, `403` com `{{token_recepcionista}}` e `429` após 5 erros de login).

### Testes Automatizados (PHPUnit)
Para executar a suíte em `tests/Feature/BarbeariaApiTest.php`:
```bash
php artisan test
```
