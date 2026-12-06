# Portfolio Manager â€” PHP + MySQL CRUD app

A working full-stack CRUD application for the *Full stack CRUD app* assignment
(CIT/CM SEM1_2025 â€” Deployment and DevOps). It stores the three projects from the
personal-website assignment in MySQL and turns the old contact form into a real
inbox, so the front-end work from the previous module is now backed by a database.

## Requirements

| Component | Version used for testing |
| --- | --- |
| PHP | 8.2.12 (XAMPP 8.2.12-0) |
| Database | MariaDB 10.4.32 (bundled with XAMPP) |
| Extensions | `pdo_mysql`, `mbstring`, `session` (all enabled by default in XAMPP) |
| Composer | not required, no third-party packages |

## Install on XAMPP

1. Copy this folder to `C:\xampp\htdocs\portfolio-crud`.
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Open <http://localhost/portfolio-crud/install.php> once.
   It creates the `portfolio_crud` database, both tables and three starter projects.
4. Open <http://localhost/portfolio-crud/public/index.php>.

Command-line alternative for step 3:

```
cd C:\xampp\htdocs\portfolio-crud
C:\xampp\php\php.exe install.php
```

If you prefer phpMyAdmin: create a database named `portfolio_crud`, then import
`db/schema.sql`.

## Run with Docker

The app also ships as a container so the deployment step does not depend on XAMPP.

```
docker compose up -d --build
```

Open <http://localhost:8080/public/index.php>.

What the compose file does:

- `app` builds `php:8.2-apache` with `pdo_mysql`, serves only `public/` as the document root, and reads the database settings from environment variables.
- `db` runs MySQL 8 with `utf8mb4`, and imports `docker/init/01-schema.sql` the first time the volume is created â€” tables plus the three starter projects, so the app is usable without running `install.php`.
- Passwords in `docker-compose.yml` are placeholders. Move them to a `.env` file before exposing anything.

A single container against an existing database:

```
docker build -t portfolio-crud .
docker run --rm -p 8080:80 \
  -e CRUD_DB_HOST=your-db-host -e CRUD_DB_PORT=3306 \
  -e CRUD_DB_NAME=portfolio_crud -e CRUD_DB_USER=app -e CRUD_DB_PASS=secret \
  portfolio-crud
```

**Verification status:** the compose file parses as valid YAML, the init SQL was executed
against MariaDB 10.4 and produced both tables plus three rows, and the app was confirmed to
connect with a restricted `app` user supplied only through environment variables. The
`docker build` itself was **not** run â€” Docker is not installed on the machine this was
developed on â€” so the image build is the one unverified step.

## Deploy to Render (free tier)

`render.yaml` is a Render blueprint for a Docker web service.

1. Push this repository to GitHub (done).
2. Open <https://dashboard.render.com/blueprints> â†’ **New Blueprint Instance** â†’ choose this repo.
3. Render reads `render.yaml` and asks for the five database values. Paste them from the Aiven
   console (**Overview â†’ Connection information**): host, port, database (`defaultdb`), user, password.
4. Click **Apply**. The first build takes a few minutes.
5. The app is served at the root of the service URL, `https://<service-name>.onrender.com/`, because the container's document root is `public/`. `https://<service-name>.onrender.com/health.php` reports the database state.

`certs/aiven-ca.pem` is committed because it is a public certificate, not a secret. The database
password is not in the repository â€” it exists only in Render's environment variables and in the
git-ignored `config.local.php` used for local development.

If the database is new, import the schema once: `sql/portfolio_crud.sql` contains both tables and
the current rows.

## Database export

`sql/portfolio_crud.sql` is a portable dump (structure plus data, backtick-quoted, no `CREATE
DATABASE`) generated from the live database:

```
php tools/export_database.php
```

Re-run it whenever the data changes, then commit the new file.


## Configuration

`config.php` reads environment variables, with XAMPP defaults as fallback:

| Variable | Default |
| --- | --- |
| `CRUD_DB_HOST` | `127.0.0.1` |
| `CRUD_DB_PORT` | `3306` |
| `CRUD_DB_NAME` | `portfolio_crud` |
| `CRUD_DB_USER` | `root` |
| `CRUD_DB_PASS` | *(empty)* |

Nothing is hard-coded per machine, so the same files run locally and on a host.

## Using a hosted MySQL (Aiven)

The deployment half of the assignment expects a managed database, not just localhost. This app
supports one without changing any code.

1. In the Aiven console, open the MySQL service â†’ **Overview** â†’ **Connection information**.
   Note the host, port, user, password and database name (usually `defaultdb`).
2. Download the **CA certificate** and save it as `certs/ca.pem`.
3. Copy `config.example.php` to `config.local.php` and fill in those values. Keep
   `ssl_ca` pointing at the certificate; `ssl_verify` stays `true`.
4. Import `db/schema.sql` with Aiven's query editor or MySQL Workbench. The file creates tables
   only â€” it never runs `CREATE DATABASE` â€” so it works on a managed instance.
5. Open the app. The rows you see are now coming from the hosted database.

`config.local.php` and `certs/*.pem` are git-ignored by design: the password and the certificate
belong to the machine, not to the repository. The connection uses TLS (TLSv1.3 against Aiven).

## What each operation does

| Operation | URL | SQL |
| --- | --- | --- |
| **C**reate project | `public/project_form.php` (POST) | `INSERT INTO projects` |
| **R**ead projects | `public/index.php`, `?q=` search | `SELECT ... WHERE title LIKE ? OR summary LIKE ?` |
| **U**pdate project | `public/project_form.php?id=N` (POST) | `UPDATE projects SET ... WHERE id = ?` |
| **D**elete project | `public/project_delete.php?id=N` (POST after confirmation) | `DELETE FROM projects WHERE id = ?` |
| **C**reate message | `public/contact.php` (public form) | `INSERT INTO messages` |
| **R**ead / flag message | `public/messages.php` | `SELECT`, `UPDATE messages SET is_read` |
| **D**elete message | `public/messages.php` (POST) | `DELETE FROM messages WHERE id = ?` |

## Design decisions

- **PDO with real prepared statements** (`ATTR_EMULATE_PREPARES => false`) for every query. No string concatenation of input into SQL. Note that a named placeholder cannot be reused twice in native mode, which is why the search binds `:title_term` and `:summary_term` separately.
- **CSRF token** on every POST form, compared with `hash_equals()`. A missing or stale token returns HTTP 403 (Apache rewrites the non-standard 419 to 500, so 403 is used deliberately).
- **POST-only mutations.** Deletion shows a confirmation page first, so a link cannot destroy a record.
- **Output escaping** with `htmlspecialchars(..., ENT_QUOTES)` on every value rendered back.
- **URL normalisation**: only `http`/`https` links are stored, so a record cannot place `javascript:` in an `href`.
- **Server-side validation** for required fields, lengths and email format. The browser `required` attributes are a convenience, not the check.
- **UTF-8 everywhere**: `utf8mb4` tables and PDO charset, so accented names and emoji survive the round trip.
- **Failures are visible**: if MySQL is down, the page returns HTTP 500 with a readable message naming the host, port, user and database, and the XAMPP control panel step â€” no silent blank table.

## Verified behaviour

Checked against a disposable MariaDB instance plus `php -S` (24 assertions), then again under real Apache 2.4 + MariaDB 10.4 at `http://localhost/portfolio-crud/` (23 assertions):

- list, create, edit, delete a project; row counts go 3 â†’ 4 â†’ 3
- search returns 1 row for `JavaScript`, 0 for an unknown term
- public form inserts a message; inbox shows it; mark read; delete
- invalid CSRF token â†’ 403; unknown project id â†’ redirect with flash
- empty title/summary â†’ validation errors instead of a database write
- `<script>` in a title is escaped, not emitted
- database stopped â†’ HTTP 500 with the connection hint, no credentials leaked

Not covered: authentication (see Limitations), and the app was not run behind Apache or on a remote host.

## Deploying (the DevOps half)

1. **Export the schema** from phpMyAdmin (`portfolio_crud` â†’ Export â†’ SQL) and commit it. `db/schema.sql` is the same file.
2. **Pick a PHP/MySQL host** (InfinityFree, Railway, a campus server, or a small VPS with Apache + PHP-FPM + MariaDB).
3. **Set the environment variables** above to the host's credentials; never commit a real password.
4. **Upload** the folder (FTP or `git pull` on the server) with the document root pointing at `public/`.
5. **Import** `db/schema.sql` through the host's phpMyAdmin, then open the site once to confirm the list renders.
6. **Record evidence** for the submission: the URL, a screenshot of the list page, one of the create form, and the phpMyAdmin table view.

Git flow that matches the previous assignments:

```
git checkout -b feature/crud-app
git add portfolio-crud
git commit -m "feat: add PHP and MySQL CRUD app for projects and messages"
git push -u origin feature/crud-app
```

Then open the Pull Request as before.

## Limitations

- **No login.** Anyone who reaches `public/index.php` can edit or delete records. That is fine for a local assignment demo; before hosting it publicly, add a session-based login and protect the admin pages. This is the first thing to fix if the site goes on the open internet.
- **No pagination.** Fine at assignment scale; add `LIMIT/OFFSET` if the table grows.
- **No automated tests committed.** The checks above were run ad hoc; there is no PHPUnit suite.
- **Session path.** PHP writes sessions to `session.save_path` (`C:\xampp\tmp` by default). If that folder is not writable you get a 419 on every POST; point `session.save_path` at a writable directory.

## Structure

```
portfolio-crud/
â”œâ”€â”€ config.php                  connection settings from environment
â”œâ”€â”€ install.php                 creates database, tables, seed rows
â”œâ”€â”€ db/schema.sql               the same schema for phpMyAdmin import
â”œâ”€â”€ lib/
â”‚   â”œâ”€â”€ bootstrap.php           session + includes
â”‚   â”œâ”€â”€ db.php                  shared PDO connection
â”‚   â”œâ”€â”€ helpers.php             escaping, CSRF, flash, layout
â”‚   â”œâ”€â”€ ProjectRepository.php   project CRUD + validation
â”‚   â””â”€â”€ MessageRepository.php   message CRUD + validation
â””â”€â”€ public/
    â”œâ”€â”€ index.php               list + search
    â”œâ”€â”€ project_form.php        create / edit
    â”œâ”€â”€ project_delete.php      confirm + delete
    â”œâ”€â”€ messages.php            inbox, mark read, delete
    â”œâ”€â”€ contact.php             public create form
    â””â”€â”€ assets/style.css
```

