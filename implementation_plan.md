# Simplificação do Carômetro — Monolito PHP Puro

O projeto atual usa uma arquitetura MVC desnecessária (`src/Controllers`, `src/Models`, `src/Config`, PSR-4 autoload, Composer). Tudo será simplificado para um **monolito PHP puro** rodando no XAMPP, sem dependências externas além do `face-api.js` (CDN).

## User Review Required

> [!IMPORTANT]
> **Mudança de comportamento**: Alunos começam como **N/A** (não ainda) ao invés de **falta**. O professor marca falta/presença manualmente OU o facial marca presença automaticamente.

> [!WARNING]
> **O banco de dados será recriado.** Todos os dados existentes serão perdidos. Se tiver dados importantes, faça backup antes.

> [!IMPORTANT]
> **Arquivos que serão DELETADOS**: toda pasta `src/`, `config/autoload.php`, e arquivos de debug/teste da raiz (`debug_ai.php`, `api_test.php`, `count_test.php`, `quick_test.php`, etc).

---

## Estrutura Final do Projeto

```
nah/
├── config/
│   └── db.php              ← Conexão MySQLi simples (sem classes)
├── public/
│   ├── api.php             ← Toda lógica backend inline (monolito)
│   ├── login.php           ← Tela de login
│   ├── index.php           ← Painel do professor
│   ├── aluno.php           ← Tablet facial do aluno
│   └── assets/
│       ├── css/
│       │   ├── style.css   ← CSS principal
│       │   └── login.css   ← CSS do login
│       └── js/
│           ├── app.js      ← JS do painel do professor
│           ├── aluno-facial.js  ← JS do tablet facial
│           └── professor-register.js  ← JS do cadastro de aluno
├── database.sql            ← Schema limpo
└── composer.json           ← Vazio ou removido
```

---

## Proposed Changes

### Banco de Dados

#### [MODIFY] [database.sql](file:///c:/xampp/htdocs/nah/database.sql)

Reescrever o schema com:
- Tabela `professors` — com senha em `password_hash()` (não mais hardcoded em PHP)
- Tabela `students` — sem `face_descriptor` obrigatório (nullable), campo `turma` vinculado ao professor
- Tabela `class_sessions` — com campo `nome_aula` mantido
- Tabela `attendance` — status passa a ser `ENUM('N/A', 'presente', 'falta')` com default `N/A`
- Checagem de domingo feita no PHP (não no SQL)

---

### Configuração

#### [MODIFY] [db.php](file:///c:/xampp/htdocs/nah/config/db.php)

Reescrever como arquivo procedural simples:
- Conecta ao MySQL via `mysqli`
- Cria banco/tabelas automaticamente se necessário
- Retorna `$conn` (sem classes)
- Define professores iniciais se tabela estiver vazia

#### [DELETE] [autoload.php](file:///c:/xampp/htdocs/nah/config/autoload.php)

Não mais necessário — sem namespaces/classes.

---

### Backend (API)

#### [MODIFY] [api.php](file:///c:/xampp/htdocs/nah/public/api.php)

Reescrever como monolito procedural:
- `action=login` — valida professor via `password_verify()` no banco
- `action=logout` — destrói sessão
- `action=get_session` — retorna dados da sessão
- `action=list_students` — lista alunos da turma do professor
- `action=register_student` — cadastra aluno com face_descriptor
- `action=delete_student` — remove aluno
- `action=start_class` — bloqueia se for domingo, cria sessão, insere attendance com `N/A`
- `action=end_class` — encerra sessão
- `action=get_active_session` — retorna sessão ativa
- `action=get_attendance` — retorna chamada
- `action=mark_present` — marca presença (via facial)
- `action=toggle_status` — **NOVO**: professor alterna N/A → presente/falta manualmente
- Tudo sem `use`, sem `namespace`, sem classes — funções diretas com `$conn`

---

### Frontend — Páginas PHP

#### [MODIFY] [login.php](file:///c:/xampp/htdocs/nah/public/login.php)

Manter design existente, apenas ajustar chamada ao `api.php`.

#### [MODIFY] [index.php](file:///c:/xampp/htdocs/nah/public/index.php)

Simplificar:
- Manter layout com sidebar + seções (Chamada, Alunos)
- Adicionar botões de presença/falta/N/A na tabela de chamada para controle manual
- Manter modal de cadastro com câmera
- Remover referências a classes/namespaces PHP

#### [MODIFY] [aluno.php](file:///c:/xampp/htdocs/nah/public/aluno.php)

Manter idêntico — é a tela do tablet facial.

---

### Frontend — JS

#### [MODIFY] [app.js](file:///c:/xampp/htdocs/nah/public/assets/js/app.js)

Ajustar para:
- Suportar toggle de status (N/A → Presente, N/A → Falta, etc.)
- Renderizar badges com 3 estados (N/A, presente, falta)

#### [MODIFY] [aluno-facial.js](file:///c:/xampp/htdocs/nah/public/assets/js/aluno-facial.js)

Manter funcionalidade existente (o facial já funciona bem).

#### [MODIFY] [professor-register.js](file:///c:/xampp/htdocs/nah/public/assets/js/professor-register.js)

Manter — funciona corretamente.

---

### Limpeza

#### [DELETE] Pasta `src/` inteira
- `src/Controllers/AuthController.php`
- `src/Controllers/ClassSessionController.php`
- `src/Controllers/StudentController.php`
- `src/Controllers/ExportController.php`
- `src/Models/Student.php`
- `src/Config/Database.php`

#### [DELETE] Arquivos de debug/teste da raiz
- `api_test.php`, `count_test.php`, `debug_ai.php`, `debug_link.php`
- `deep_diag.php`, `diag_columns.php`, `init_db.php`, `quick_test.php`
- `schema_test.php`, `test_connection.php`, `update_db.php`
- `migration.sql`, `output.txt`, `php_output.txt`, `schema_output.txt`

---

## Regras de Negócio

| Regra | Implementação |
|-------|---------------|
| Login do professor | Via banco de dados com `password_hash`/`password_verify` |
| Iniciar aula | Bloqueia domingos (`date('w') == 0`) |
| Status inicial aluno | `N/A` (não falta) |
| Professor marca presença/falta | Toggle manual na tabela de chamada |
| Facial marca presença | Automático via face-api.js no tablet |
| Professores fixos | Inseridos via seed no `db.php` (admin/gideão) |

---

## Verification Plan

### Teste Manual via Navegador

1. **Login**: Acessar `http://localhost/nah/public/login.php`, logar com `admin@escola.com` / `admin123`
2. **Verificar redirect**: Deve ir para `index.php` com o nome do professor
3. **Cadastrar aluno**: Na seção "Alunos", clicar "+ Cadastrar Novo Aluno", preencher dados, capturar rosto
4. **Iniciar aula**: Clicar "Iniciar Aula", digitar nome. Verificar que todos alunos aparecem com status `N/A`
5. **Toggle manual**: Clicar nos botões de presença/falta em cada aluno
6. **Teste de domingo**: Se não for domingo, verificar que a API retorna erro ao tentar iniciar aula em domingo (testar via console do navegador)
7. **Reconhecimento facial**: Abrir `aluno.php` em outra aba, posicionar rosto cadastrado, verificar que marca presença
8. **Logout**: Clicar sair, verificar redirect para login
