ArkhamDB
========

The deckbuilder and card database for Arkham Horror: The Card Game.
Symfony 7.4, PHP 8.4, MySQL 8, Doctrine ORM 3, AssetMapper (no Node build).

## Requirements

- PHP 8.4 with these extensions: `pdo_mysql`, `intl`, `apcu` (caches the card API),
  `zip`, `curl`, `mbstring`, `xml`, `zlib`, and `opcache` for production
- MySQL 8.0
- [Composer](https://getcomposer.org/download/)
- For local development: the [Symfony CLI](https://symfony.com/download) (web server)

## Local install

```sh
git clone https://github.com/Kamalisk/arkhamdb.git
cd arkhamdb
composer install
```

Create `.env.local` (not in git) with your database. Every setting and its
default is listed in `.env`.

```sh
DATABASE_URL="mysql://user:password@127.0.0.1:3306/arkhamdb?serverVersion=8.0.46&charset=utf8"
```

Create the database and its tables:

```sh
php bin/console doctrine:database:create
php bin/console doctrine:schema:create
php bin/console doctrine:migrations:version --add --all -n   # schema:create already made what the migrations add
```

Load the card data from a checkout of
[arkhamdb-json-data](https://github.com/Kamalisk/arkhamdb-json-data):

```sh
git clone https://github.com/Kamalisk/arkhamdb-json-data.git ../arkhamdb-json-data
./import.sh ../arkhamdb-json-data      # cards, packs, cycles, ... (English)
./trans.sh ../arkhamdb-json-data       # translations (optional)
./data.sh                              # builds public/cards-*.json, which the site needs
```

You can set `JSON_DATA=/path/to/arkhamdb-json-data` in your shell profile, and then
run `./import.sh` and `./trans.sh` without the argument.

Start the web server:

```sh
symfony server:start
```

Card images are not in this repo. If you have a folder of them, link it to
`public/bundles/cards`, for example `ln -s /path/to/card-images public/bundles/cards`.

### Languages

Each language has its own subdomain: `es.arkhamdb.com`, `de.arkhamdb.com`, ...
The site reads the language from the first part of the host name. Locally,
`es.localhost:8000` works in most browsers. The languages are listed in
`supported_locales` in `config/services.yaml`.

### Accounts, email and the captcha

Registration needs a reCAPTCHA v3 key pair and a confirmation email.

- Captcha: create v3 keys for `localhost` at https://www.google.com/recaptcha/admin
  and set `CAPTCHA_SITE_KEY` and `CAPTCHA_SECRET` in `.env.local`.
- Email: the default `MAILER_DSN=null://null` discards everything. To see the
  confirmation link, use a local mail catcher, for example
  [Mailpit](https://mailpit.axllent.org/) with `MAILER_DSN=smtp://127.0.0.1:1025`.
- `MAILER_REDIRECT_TO=you@example.com` sends every email to that address
  instead (for staging copies of a real database). With `MAILER_REQUIRE_REDIRECT=1`
  and no redirect address set, email is dropped instead of sent.

Make a user an admin:

```sh
php bin/console app:user:promote <username>
```

### Tests

```sh
./test.sh
```

## OAuth API

Apps use OAuth2 (league/oauth2-server-bundle) for the `/api/oauth2/` deck
endpoints. The authorization code and refresh token grants are on; tokens are
JWTs. Access tokens last 1 hour, refresh tokens 14 days. The server needs a key
pair and an encryption key.

```sh
php bin/console league:oauth2-server:generate-keypair   # config/jwt/private.pem + public.pem (not in git)
php -r 'echo base64_encode(random_bytes(32)), "\n";'    # -> OAUTH_ENCRYPTION_KEY in .env.local
```

If you protect the private key with a passphrase, set `OAUTH_PASSPHRASE`.
Clients are created with `league:oauth2-server:create-client`, for example:

```sh
php bin/console league:oauth2-server:create-client "My app" \
    --redirect-uri=https://example.com/callback \
    --grant-type=authorization_code --grant-type=refresh_token --scope=decks
```

Expired tokens stay in the database until they are cleared, so run this daily (cron):

```sh
php bin/console league:oauth2-server:clear-expired-tokens
```

## Production

In `.env.local`, as well as `DATABASE_URL`:

```sh
APP_ENV=prod
APP_SECRET=<random string>
MAILER_DSN=smtp://127.0.0.1:25
CAPTCHA_SECRET=...
OAUTH_ENCRYPTION_KEY=...
```

The web server's document root is `public/`. `public/.htaccess` handles Apache
(needs `mod_rewrite`); with nginx, send every request for a file that doesn't exist to
`public/index.php`. The web server user needs to be able to write to `var/`
and to `public/cards-*.json`.

After each update (`git pull`):

```sh
composer install --no-dev --optimize-autoloader   # also clears the cache
php bin/console asset-map:compile                 # public/assets/
php bin/console doctrine:migrations:status        # run doctrine:migrations:migrate if any are new
```

`./install_assets.sh [path to card images]` runs `asset-map:compile` and makes
the card image link.

After each card data import, rebuild the card files with `./data.sh`. In dev,
AssetMapper serves `assets/` directly; if `public/assets/` exists there,
delete it, or dev serves the stale compiled files.

### Upgrading a database from the Symfony 3.4 site

The tables are the same apart from OAuth and password resets:

```sh
php bin/console doctrine:migrations:migrate          # adds league_oauth2_* and reset_password_request
php bin/console app:oauth:import-fos-clients --force # copies the old OAuth clients (without --force: just shows them)
```

Old OAuth tokens don't carry over: apps have to log in again. Old password hashes
keep working; set `UPGRADE_PASSWORD_HASHES=1` to rehash them as users log in.
After that the 3.4 site can no longer check those passwords, so wait until you
won't need to switch back.

## Scripts

Each one runs `php`, or `PHP=...` if that is set, or `./php.sh` if that exists. `php.sh` is
a local wrapper, for example for running PHP in a container, and git ignores it.

| Script | What it does |
|---|---|
| `import.sh <json-data>` | Imports cards, packs, cycles etc. (`app:import:std`) |
| `trans.sh <json-data>` | Imports the card translations for every language |
| `data.sh [locale]` | Rebuilds `public/cards-*.json` (`app:static`) |
| `cgdb.sh <file>` | Downloads a pack's card data from CardGameDB as JSON for arkhamdb-json-data |
| `install_assets.sh [images]` | Compiles the assets, links the card images |
| `test.sh` | Runs PHPUnit |
