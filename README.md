# NematGPT 2.0

NematGPT is a Laravel 13 chat app for Ollama, OpenRouter, OpenAI, Gemini, and Groq. Replies appear as the model writes. Each conversation remembers its provider and model. You can attach text files, search and organize conversations, and export a transcript.

**Already have a checkout?** Go to [Update after pulling](#update-after-pulling). For a packaged Windows installation, see the [desktop launcher instructions](desktop/README.txt).

## First-time setup

Install Git, **PHP 8.3–8.5**, Composer 2, Node.js and npm. The locked version of ParaTest excludes PHP 8.6. Check `php -v` and `composer --version` if you have several PHP versions installed. Enable PDO SQLite, mbstring, OpenSSL, fileinfo, and PHP's `allow_url_fopen` for streaming. Composer reports missing package requirements during installation.

### 1. Get the project

Run these commands in a terminal. The PHP commands work in Bash and PowerShell.

```sh
git clone https://github.com/enadnemat/NematGPT.git
cd NematGPT
php -r "file_exists('.env') || copy('.env.example', '.env');"
composer install
```

### 2. Configure the database and app key

The example configuration uses SQLite at `database/database.sqlite`. Leave `DB_DATABASE` unset to use that path. For MySQL, create an empty database, enable PDO MySQL, set `DB_CONNECTION=mysql`, and uncomment and fill in the database settings in `.env`. Skip the SQLite file command for MySQL.

**Generate an application key only for a new installation.** If you are restoring an existing database, restore its original `APP_KEY` with it. Changing that key can make saved personal API keys unreadable. Keep your `.env`, database, and backups private.

```sh
php -r "file_exists('database/database.sqlite') || touch('database/database.sqlite');"
php artisan key:generate
php artisan migrate
```

### 3. Build and start

```sh
npm ci
npm run build
php artisan serve
```

Open [http://127.0.0.1:8000](http://127.0.0.1:8000), select **Create account**, then start a new chat. For frontend development, run `npm run dev` in a second terminal. Keep the PHP server running.

## Choose a provider

- **Local chat** — Install [Ollama](https://ollama.com/download) on the machine running PHP. Start Ollama, run `ollama pull llama3.2`, then select **Ollama** in a new chat. NematGPT checks `127.0.0.1:11434` on the server for installed models.
- **Cloud chat** — Open **API keys** on the dashboard, save your personal key, and select **Test connection**. Choose that provider and a model in a new chat. Personal keys are encrypted in the database and take priority over the server key for that account.
- **Shared server keys** — Optionally configure the following variables in `.env`. A shared key can incur charges for other users' requests. Run `php artisan config:clear` and restart the server after editing the configuration.

| Provider | Server key | Default model setting |
| --- | --- | --- |
| Ollama | None | `OLLAMA_MODEL` |
| OpenRouter | `OPENROUTER_API_KEY` | `OPENROUTER_MODEL` |
| OpenAI | `OPENAI_API_KEY` | `OPENAI_MODEL` |
| Gemini | `GEMINI_API_KEY` | `GEMINI_MODEL` |
| Groq | `GROQ_API_KEY` | `GROQ_MODEL` |

The selected provider receives your prompt, recent chat context, and attached file contents. Uploads accept UTF-8 TXT, MD, CSV, JSON, and LOG files up to 256 KiB and 20,000 characters. File text is saved with the chat. To switch models, start a new conversation.

## Update after pulling

Use this path for an existing installation, including the upgrade from Laravel 10. Stop the local PHP and Vite servers first. Save any uncommitted work and back up your database and `.env` before applying migrations. For the default SQLite setup, run the following from the project root with the SQLite CLI and a **new** backup filename.

```sh
sqlite3 database/database.sqlite ".backup 'database/before-update.sqlite'"
```

If you already pulled the latest changes, skip this Git step.

```sh
git switch main
git pull --ff-only origin main
```

Keep your existing `.env`, `APP_KEY`, and database connection. Compare the updated `.env.example` with your local settings and add any variables you need. Then install the locked dependencies, clear cached files, run pending migrations, and rebuild the frontend.

```sh
composer install
php artisan config:clear
php artisan route:clear
php artisan view:clear
php artisan migrate
php artisan migrate:status
npm ci
npm run build
php artisan serve
```

All migrations should show **Ran**. The NematGPT 2.0 migrations add chat access, usage reporting, model selection, and personal keys. Streaming needs no extra migration or queue worker. Avoid `migrate:fresh` and `migrate:refresh` on an existing database because they can erase your data.

## Administration

Web registrations start as regular users. To grant an account access to the 30-day usage dashboard and chat access controls, verify the user's numeric ID first. For example, use the following with SQLite and replace `42` with the intended ID.

```sh
sqlite3 database/database.sqlite "SELECT id, email FROM users;"
php artisan nemat:admin 42
```

After signing in, open **Administration**. Only a fresh portable installation with `NEMAT_DESKTOP=true` automatically grants administration to the first account.

## Verify and troubleshoot

Build assets first. Run these commands in a development checkout with PDO SQLite enabled. The tests use in-memory SQLite and simulated provider responses.

```sh
php artisan config:clear
php artisan test
php tests/Smoke/chat.php
```

To check streaming manually, start a new chat and request a long answer. Text should appear progressively, the address bar should change to the saved conversation, and a refresh should show the completed answer once.

| Symptom | What to check |
| --- | --- |
| Composer rejects the PHP version | Use PHP 8.3, 8.4, or 8.5 for both Composer and Artisan. Run `composer install` to use the lockfile. |
| Missing table or column | Confirm the database settings, run `php artisan config:clear`, then `php artisan migrate`. |
| Missing Vite manifest or unstyled login | Run `npm ci` and `npm run build`. If a stopped dev server left `public/hot` behind, remove that stale file. |
| Replies appear all at once | Check streaming support on the model, enable PHP's `allow_url_fopen`, and disable proxy buffering and compression for `POST /chatgpt/ask`. A provider that returns a single JSON answer displays it all at once. |
| A stream is interrupted | Partial text is excluded from conversation history. The composer keeps your draft for retry. If the connection dropped during saving, check the conversation before sending again. |
