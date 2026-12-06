# Deploy to Railway

This project can be deployed from the local project folder with Railway CLI or from a GitHub repository. The included `Dockerfile` builds the Laravel app with PHP 8.3 and Apache. The container listens on port `8080` and runs database migrations when it starts.

## Before you start

- Create a Railway account and install the Railway CLI if you plan to deploy from your local folder.
- Have a Gemini API key ready, but enter it only in Railway's Variables page. Never put it in source control or this repository's deployment files.
- The deployment creates a fresh database. It does not copy or connect to the local development database.
- Railway's plans and resource costs can change. Review the current [Railway pricing](https://railway.com/pricing) before starting paid services. The Free plan has limited usage and may sleep while idle; a persistent demo may need a paid plan.

## 1. Create the project and services

Create a Railway project, add a MySQL service, and add an empty app service named `web`. Creating both services before the first app deployment lets you configure the database variables before Laravel runs its startup migrations.

For a local folder deployment, install the CLI and authenticate:

```powershell
npm install --global @railway/cli
railway login
```

From the project root, link this folder to the Railway project and the `web` service:

```powershell
railway link
```

Choose the project, production environment, and `web` service in the prompts. Railway supports local source deployments through its CLI. If you use GitHub instead, push this project to a private repository first; do not include `.env` or uploaded business files. The service will build from the included `Dockerfile`.

## 2. Keep uploaded files across deployments

Add a Railway Volume to the app service and set its mount path to:

```text
/var/www/html/storage/app
```

The application stores uploaded PDFs and photos under `storage/app/private`. This volume keeps them available after a deployment or restart. The Docker build context excludes local `.env` files and local upload contents.

## 3. Set app service variables

In the app service's Variables page, set these values. Replace `MySQL` in the reference expressions if the database service has a different name.

```text
APP_NAME=AI Builds My Website
APP_ENV=production
APP_DEBUG=false
APP_KEY=<generated Laravel key>
APP_URL=https://<your-generated-domain>
LOG_CHANNEL=stderr
LOG_LEVEL=warning

DB_CONNECTION=mysql
DB_HOST=${{MySQL.MYSQLHOST}}
DB_PORT=${{MySQL.MYSQLPORT}}
DB_DATABASE=${{MySQL.MYSQLDATABASE}}
DB_USERNAME=${{MySQL.MYSQLUSER}}
DB_PASSWORD=${{MySQL.MYSQLPASSWORD}}

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
CACHE_STORE=file
QUEUE_CONNECTION=sync
FILESYSTEM_DISK=private

GEMINI_API_KEY=<enter-secret-in-Railway>
GEMINI_MODEL=gemini-2.5-flash
SEARCH_API_DRIVER=google_cse
SEARCH_API_URL=https://www.googleapis.com/customsearch/v1
SEARCH_API_KEY=<optional-secret>
SEARCH_API_ENGINE_ID=<optional-search-engine-id>
```

Generate `APP_KEY` locally without changing `.env` by running `php artisan key:generate --show`, then paste the result directly into Railway. Do not send the value in chat or commit it. Treat Gemini and search keys as secret Railway variables.

`APP_URL` can be set after Railway generates the app's public domain. Railway variables are injected at runtime, and the app reads the database credentials from Railway's private MySQL service variables.

## 4. Deploy and publish a business website

After adding the variables and volume, deploy from the project root:

```powershell
railway up
```

Wait for the app and MySQL services to become healthy. In app service settings, set the health check path to `/up`, set the target port to `8080`, and generate a Railway domain in Networking. Set `APP_URL` to that HTTPS domain and redeploy so links use the public origin.

The container startup command creates the storage symlink, runs `php artisan migrate --force`, caches Laravel configuration and views, and starts Apache. Register a demo owner account, create a sample business using non-sensitive information, and verify generation and publishing. Gemini generation requires a valid key; web search also needs a configured search provider.

Each published site is available at `https://<your-generated-domain>/sites/<business-slug>`. A website is not public until its owner publishes it; preview and editing remain behind authentication.

## Operational notes

- Do not copy your local `.env`, local database, or real business uploads to the public demo unless you intend to publish that data.
- Database sessions persist in Railway MySQL. Uploaded source files persist in the app volume.
- Laravel logs go to container stderr so they appear in Railway deployment logs.
- Stop or remove demo services when they are no longer needed; review Railway's current billing and volume limits before deploying.
