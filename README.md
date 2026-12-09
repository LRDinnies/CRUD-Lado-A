# Lado A — Vinyl Collection CRUD

> *Side A is where the hits live.*

**Lado A** ("Side A" in Portuguese) is a full CRUD web application for managing a vinyl record collection. It was built as a university assignment for the Computer Science program at **PUCPR** (Pontifícia Universidade Católica do Paraná), with one goal: implement Create, Read, Update and Delete using the right HTTP verb for each operation, a PHP backend and a MySQL database, without any frameworks or libraries.

![Lado A screenshot](docs/screenshot.png)

---

## Table of contents

- [Features](#features)
- [Tech stack](#tech-stack)
- [Project structure](#project-structure)
- [How it works](#how-it-works)
- [API reference](#api-reference)
- [Database](#database)
- [Getting started](#getting-started)
- [Testing the CRUD](#testing-the-crud)
- [Security](#security)
- [Troubleshooting](#troubleshooting)
- [Author](#author)

---

## Features

- **List** all active records in a table, each row with its cover art, album, artist and year
- **Add** a new record through a form at the top of the page
- **Edit** a record: clicking *Atualizar* loads its data into the same form, which switches to edit mode
- **Delete** a record with a confirmation prompt, using **soft delete** (the row stays in the database, marked as inactive)
- The table **refreshes automatically** after every create, update or delete
- Responsive layout with an animated vinyl record in the header
- Fallback cover image for records saved without one

## Tech stack

| Layer    | Technology                                      |
| -------- | ----------------------------------------------- |
| Frontend | HTML5, CSS3, vanilla JavaScript (`fetch` API)   |
| Backend  | PHP 8 with PDO                                  |
| Database | MySQL 8 / MariaDB                               |
| Servers  | PHP built-in server (`php -S`) + VS Code Live Server |

No frameworks, no libraries, no build step.

## Project structure

```
lado-a-crud/
├── backend/
│   ├── get-discos.php        # READ   → GET
│   ├── inserir-disco.php     # CREATE → POST
│   ├── atualizar-disco.php   # UPDATE → PUT
│   └── excluir-disco.php     # DELETE → DELETE (soft delete)
├── database/
│   └── lado_a.sql            # Creates the database, the table, sample data and a project user
├── docs/
│   └── screenshot.png
├── frontend/
│   ├── index.html
│   ├── index.css
│   ├── index.js
│   └── img/                  # Album covers + sem-capa.png (fallback)
└── README.md
```

> File names, variables and code comments are in Portuguese, the language of the course.

## How it works

The frontend and backend run on **different ports**, so they talk to each other over HTTP, exchanging JSON:

```
Browser (Live Server :5500)  ──fetch + JSON──►  PHP (:8000)  ──PDO──►  MySQL (:3306)
         ▲                                          │
         └──────────────── JSON response ◄──────────┘
```

1. When the page loads, `getData()` sends a **GET** request and `populate()` builds the table rows with `Array.map()`. Each row carries the record's `id` (in a `data-id` attribute and in the buttons).
2. The form button calls `postDisco()` (**POST**) when no record is being edited, or `putDisco()` (**PUT**) when `idEditando` holds an id.
3. The *Excluir* button calls `deleteDisco(id)` (**DELETE**).
4. After every POST, PUT and DELETE, the `.then()` callback calls `getData()` again, so the table always reflects the database.

### Update flow

Clicking *Atualizar* runs `preencherFormulario(id)`, which finds the record in the last GET result, fills the inputs, stores the id in `idEditando` and changes the button to *Salvar alteração*. A *Cancelar* button resets the form back to create mode.

## API reference

Base URL: `http://localhost:8000`

All endpoints return JSON and answer the CORS preflight (`OPTIONS`) with `200`.

| Method   | Endpoint               | Request body (JSON)                                         | Success response                       |
| -------- | ---------------------- | ----------------------------------------------------------- | -------------------------------------- |
| `GET`    | `/get-discos.php`      | —                                                           | Array of active records                |
| `POST`   | `/inserir-disco.php`   | `{ "album", "artista", "ano", "capa" }`                     | `{ "sucesso": "Disco cadastrado!" }`   |
| `PUT`    | `/atualizar-disco.php` | `{ "id", "album", "artista", "ano", "capa" }`               | `{ "sucesso": "Disco atualizado!" }`   |
| `DELETE` | `/excluir-disco.php`   | `{ "id" }`                                                  | `{ "sucesso": "Disco excluído!" }`     |

`album`, `artista` and `ano` are required; `capa` (cover path or URL) is optional.

**Error responses**

| Status | When                               | Body example                                      |
| ------ | ---------------------------------- | ------------------------------------------------- |
| `400`  | Required fields are missing        | `{ "erro": "Preencha álbum, artista e ano." }`    |
| `500`  | Database error (details are hidden)| `{ "erro": "Erro ao cadastrar o disco." }`        |

**Example: GET response**

```json
[
  { "id": 1, "album": "By the Way", "artista": "Red Hot Chili Peppers", "ano": 2002, "capa": "img/by-the-way.png" },
  { "id": 4, "album": "Ten", "artista": "Pearl Jam", "ano": 1991, "capa": "img/ten.png" }
]
```

## Database

Database `lado_a`, table `discos`:

| Column    | Type           | Notes                                         |
| --------- | -------------- | --------------------------------------------- |
| `id`      | `INT`          | Primary key, `AUTO_INCREMENT`                 |
| `album`   | `VARCHAR(150)` | Album title, required                         |
| `artista` | `VARCHAR(150)` | Artist or band, required                      |
| `ano`     | `INT`          | Release year, required                        |
| `capa`    | `VARCHAR(255)` | Cover image path (`img/...`) or URL, optional |
| `ativo`   | `TINYINT(1)`   | Soft delete flag: `1` = active, `0` = deleted |

### Soft delete

Deleting a record runs `UPDATE discos SET ativo = 0 WHERE id = ?` instead of `DELETE FROM`. The record disappears from the site, because the GET only selects `ativo = 1`, but it stays in the database. To restore it:

```sql
UPDATE lado_a.discos SET ativo = 1 WHERE id = 7;
```

The `lado_a.sql` script can be run as many times as needed: it drops and recreates the table, inserts 6 sample records and creates a dedicated MySQL user (`lado_a` / `vinil123`) with access to this database only.

## Getting started

### Prerequisites

- **PHP 8+** with the `pdo_mysql` extension (included in [XAMPP](https://www.apachefriends.org/))
- **MySQL 8** or **MariaDB** (XAMPP's or a standalone install with MySQL Workbench)
- **VS Code** with the [Live Server](https://marketplace.visualstudio.com/items?itemName=ritwickdey.LiveServer) extension

### 1. Clone the repository

```bash
git clone https://github.com/LRDinnies/lado-a-crud.git
cd lado-a-crud
```

### 2. Create the database

Run `database/lado_a.sql` once, using any of these:

- **MySQL Workbench:** *File → Open SQL Script* → run it with the ⚡ button
- **phpMyAdmin:** *Import* tab → choose the file → *Import*
- **Terminal:**
  ```bash
  mysql -u root -p < database/lado_a.sql
  ```

### 3. Start the backend

From the `backend` folder:

```bash
cd backend
php -S localhost:8000
```

On Windows with XAMPP, if `php` is not in your PATH:

```bash
C:\xampp\php\php.exe -S localhost:8000
```

Keep this terminal open. Check that it works by opening <http://localhost:8000/get-discos.php>: you should see the records as JSON.

### 4. Start the frontend

Open `frontend/index.html` in VS Code and click **Go Live**. The site opens at `http://127.0.0.1:5500`.

## Testing the CRUD

Keep the site and a SQL client side by side and run `SELECT * FROM lado_a.discos;` after each step:

| Step | Action on the site                                  | Expected in the database                      |
| ---- | --------------------------------------------------- | --------------------------------------------- |
| 1    | Fill in album, artist and year → *Adicionar disco*  | New row with the next `id`                    |
| 2    | *Atualizar* on that row → change a field → *Salvar alteração* | Same `id`, new values               |
| 3    | *Excluir* on that row → confirm                     | Row still there, with `ativo = 0`             |

Open the browser DevTools (**F12 → Network**) to see each verb in action: every POST, PUT and DELETE is preceded by an `OPTIONS` preflight and followed by a new GET.

## Security

- **Prepared statements** (`prepare` + `execute`) in every query, so user input never becomes part of the SQL (prevents SQL injection)
- **Input validation** on both sides: required fields in JavaScript and `400` responses in PHP
- **Error handling** with `try/catch`: database errors return a generic JSON message, never the internal error
- **Least privilege:** the app connects with a dedicated user that can only access the `lado_a` database, not `root`
- **CORS** headers and preflight handling in every endpoint

> The credentials in the PHP files are for a local development user only. For any real deployment, move them to environment variables and use a strong password.

## Troubleshooting

| Problem | Likely cause | Fix |
| ------- | ------------ | --- |
| Table is empty, console shows `Failed to fetch` | The PHP server is not running | Run `php -S localhost:8000` inside `backend` |
| `{"erro": "Erro ao buscar os discos."}` | PHP cannot connect to MySQL | Make sure MySQL is running and `lado_a.sql` was executed |
| `Access denied for user ...` | Wrong user or password | Run `lado_a.sql` again to recreate the `lado_a` user |
| XAMPP's MySQL stops right after starting | Port 3306 is used by another MySQL | Use the other MySQL, or stop its Windows service (`MySQL80`) |
| `could not find driver` | `pdo_mysql` is disabled | Enable `extension=pdo_mysql` in `php.ini` and restart the server |
| Duplicate records after running the script | Old version of the script | Use the current `lado_a.sql`, which drops the table first |

> To see the real database error while debugging, temporarily replace the message in the `catch` block with `$e->getMessage()`. Revert it afterwards.

## Author

**Lucas Rodrigues Dinnies Santos** — Computer Science student at PUCPR

- GitHub: [@LRDinnies](https://github.com/LRDinnies)

Developed for the *CRUD with HTTP, PHP and MySQL* assignment, based on the reference project provided by the course instructor.

---

<sub>Album cover art belongs to the respective artists and labels and is used here for educational purposes only.</sub>
