# Pukka API

REST API built with Laravel 13 on top of an **existing SQL Server database**. It uses Laravel Sanctum bearer tokens for authentication and Swagger UI (l5-swagger) for docs, and it runs in Docker for development.

## Stack

| Service          | What it is                                           | Port              |
|------------------|------------------------------------------------------|-------------------|
| `app`            | PHP 8.4-FPM + `pdo_sqlsrv` + ODBC Driver 18          | –                 |
| `nginx`          | Web server, document root `public/`                  | `localhost:8080`  |
| `sqlserver-test` | SQL Server 2022, **used only by the test suite**     | `127.0.0.1:14333` |

The app itself connects to the existing SQL Server on the network configured in `.env`.

## Setup

```bash
cp .env.example .env              # then fill in the DB_* values (see below)
docker compose up -d --build
docker compose exec app composer install
docker compose exec app php artisan key:generate
docker compose exec app php artisan db:show          # check the connection to the existing DB
docker compose exec app php artisan migrate --database=sqlsrv_migrate
```

Open the Swagger UI at http://localhost:8080/api/documentation.

### Database settings (`.env`)

| Variable | Meaning |
|---|---|
| `DB_HOST`, `DB_PORT`, `DB_DATABASE` | The existing SQL Server. If the hostname does not resolve inside Docker, use the IP. |
| `DB_USERNAME`, `DB_PASSWORD` | App account with **least privilege** (`SELECT/INSERT/UPDATE/DELETE`). Never `sa`. |
| `DB_MIGRATE_USERNAME`, `DB_MIGRATE_PASSWORD` | Account with DDL rights, used only for migrations (`--database=sqlsrv_migrate`). Empty means the app account is used. |
| `DB_APP_SCHEMA` | Schema that holds every table this API creates (default `dbo`). |
| `DB_ENCRYPT` | Always `true`. |
| `DB_TRUST_SERVER_CERTIFICATE` | Set it to `true` only for a self-signed certificate in dev. |

### How the existing database is protected

- Migrations create **only new tables**, all inside the `dbo` schema and prefixed with `api_`: `dbo.api_users`, `dbo.api_personal_access_tokens`, `dbo.api_cache`, `dbo.api_jobs`, `dbo.api_migrations`, and so on. If `DB_APP_SCHEMA` names another schema, it is created automatically on the first migration. Existing tables are never created or altered.
- `db:wipe`, `migrate:fresh`, `migrate:refresh` and `migrate:reset` are **disabled** outside the `testing` environment, because on SQL Server `db:wipe` drops *every* table in the database. See `app/Providers/AppServiceProvider.php`.
- Tests refuse to run unless they target `sqlserver-test/api_test`. See `tests/RefreshTestDatabase.php`.

## Using an existing table

Models for tables that already exist do **not** use the `UsesAppSchema` trait. Point them at the real table instead:

```php
class Customer extends Model
{
    protected $table = 'dbo.Customers';
    protected $primaryKey = 'CustomerID';
    public $timestamps = false;            // unless the table has created_at/updated_at
    protected $fillable = ['Name', 'Email'];
}
```

Then add a Form Request, an API Resource and a controller, plus `#[OA\...]` attributes for Swagger.

## API

All endpoints are under `/api/v1`. Everything except `login` requires `Authorization: Bearer <token>`.

| Method | Path | Description |
|---|---|---|
| POST | `/auth/login` | Get a token with `name` + `password` (5/min per name + IP) |
| GET | `/auth/me` | Current user |
| POST | `/auth/logout` | Revoke the current token |
| GET | `/categories?per_page=15&page=1` | Active categories with their active subcategories (paginated, `per_page` ≤ 100) |
| GET | `/products?per_page=15&page=1` | Active products with their stock, EAN codes and all their prices (paginated, `per_page` ≤ 500) |
| GET | `/products/{idprod}` | One active product with its stock, EAN codes and all its prices (404 if it is inactive or does not exist) |
| GET | `/products/stock/{idprod}` | Only the stock of one active product: `{"data": {"stoc": "12.000"}}` (404 if it is inactive or does not exist) |
| POST | `/orders` | Register the client (or update the existing one), invoice the order and take the products out of stock |
| GET | `/orders/{nrfact}` | One order, with the same fields as the answer of `POST /orders` (404 if it does not exist or was not placed through the API) |
| GET | `/orders/{nrcmd}/invoice` | The invoice of an order as a PDF file, by the order number of the shop, e.g. `/orders/WEB-1001/invoice` (404 as above) |

`/products` accepts these optional filters, combined with AND: `idclasa` and `idgrupa` (ids from `/categories`), `clasa` and `grupa` (exact names, case-insensitive), `stoc` (`1` = only products whose `stoc` is greater than 1, `0` = all products, same as leaving it out). An unknown class or group returns an empty list; an invalid or empty one returns 422.

`stoc` is the available stock (`dbo.detprod.disponibil`) in the shop warehouse only, set by `ERP_STOCK_GEST` (default 1), minus the receipt lines the ERP has not taken out of the stock yet (`dbo.trzdetcf` with `inchidzi = 0`, from any day). It can be negative. Damaged and expired goods are kept in other warehouses and are not included.

`upc` lists every code of the product in `dbo.upc` that has 8, 12, 13 or 14 digits, with those marked internal (`codint`) last. Shorter shop codes are left out; a product without an EAN has `[]`.

Two things can be slightly out of date: the `/products` total (`meta.total`, `meta.last_page`) is cached for 60 seconds, and `/categories` for up to 10 minutes. Products, stock and prices are always read live. `php artisan cache:clear` drops both, and also resets the rate limits.

### Orders

`POST /orders` **writes to the ERP**: every new order, except `on_shop` ones, is a real invoice (`dbo.trzfact`, series `FA`), numbered from `dbo.gest.nrf`. No cash receipt is made. Everything is written in one transaction, so a rejected order changes nothing and uses no invoice number.

```json
{
  "nrcmd": "WEB-1001",
  "payment_method": "card",
  "client": {
    "pj": false, "den": "Popescu", "prenume": "Ana", "email": "ana@example.com",
    "adresa1": "Str. Exemplu 1", "oras": "Bucuresti", "idjudet": 2
  },
  "produse": [{ "idprod": 92964, "cant": 2, "pret": 18.00 }]
}
```

- `nrcmd` is the order number in the shop. Sending it again returns the first invoice with 200 instead of 201 and changes nothing, so a failed request can be retried safely.
- `payment_method` is required: `card`, `payment_on_delivery` or `on_shop`. It is not saved in the ERP.
- With `on_shop` **nothing is written to the ERP**: no client, invoice or stock change. Products and stock are still checked, and the two emails are sent without an invoice. The answer is 201 with `nrfact` and `nrfactspec` `null`, and the order cannot be read later. As nothing is saved, sending the same `nrcmd` again sends the emails again.
- Companies (`pj: true`) are found by `cnpcui`, with or without `RO`; people by `email`. An existing client is updated with the details from the order; those left out or empty stay as they are in the ERP, and so does the tax number of a company. Sending the same `nrcmd` again does not update the client.
- `pret` is the final unit price in RON, VAT included. It is **not** compared with the ERP prices.
- Too little stock in the `ERP_STOCK_GEST` warehouse (the same `stoc` as in `/products`), or an unknown or inactive product, returns 422.
- The invoice is unpaid; payments are recorded in the ERP. `ERP_ORDER_COMPID` and `ERP_INVOICE_PERSON` set the station and the issuing person written on it.

Any API user can create orders, and can read every order placed through the API. Invoices made in the ERP cannot be read.

#### Order emails

A new order sends two emails, both in Romanian and, except for `on_shop`, with the invoice attached as a PDF built from the ERP data (the seller comes from `dbo.company`, the issuing person from `dbo.personal`), laid out like the invoice the ERP prints:

- to the client: what was ordered. It goes to `client.email` from the order, or else to the email in the ERP. Without a valid address the client gets nothing.
- to all addresses in `ORDER_ADMIN_EMAILS` (comma separated).

Sending the same `nrcmd` again sends no emails (except for `on_shop`). The emails are saved in the queue (`dbo.api_jobs`) in the same transaction as the invoice, and the scheduler sends them within about a minute, with up to 5 attempts. Keep `QUEUE_CONNECTION=database`: with `sync`, a mail server error would reject the order. `MAIL_MAILER=log` only writes the emails to the log.

The PDF does not replace reporting the invoice to e-Factura (ANAF).

**Creating users:** there is no registration endpoint. Accounts are created only from the command line. The command asks for the name (unique, used to log in), e-mail and password, and suggests a generated password (press Enter to use it):

```bash
docker compose exec app php artisan user:create
```

**Trying it in Swagger:** call `POST /auth/login`, copy `access_token`, click **Authorize** and paste the token.

## Security summary

- Sanctum personal access tokens only (no cookies/sessions). Tokens expire after `SANCTUM_TOKEN_EXPIRATION` minutes (default 480). Expired tokens are pruned daily by the scheduler.
- Passwords: at least 12 characters with letters and numbers, checked against HaveIBeenPwned (outside tests). Hashed with bcrypt.
- No public registration: users are created only with `php artisan user:create`.
- Login gives the same error and the same timing whether or not the name exists.
- Rate limits: API 60/min per user, login 5/min.
- Form Requests on every input, explicit `$fillable`, API Resources on every response (no password hashes leak), SQL only through bindings.
- JSON errors only on `api/*`. Security headers (`nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy`, HSTS over HTTPS).
- CORS: exact origins from `CORS_ALLOWED_ORIGINS`, never `*`.
- Swagger UI is served only when `API_DOCS_ENABLED=true`. **Keep it `false` in production.**

## Tests

```bash
docker compose exec sqlserver-test bash -c 'bash /usr/local/bin/init-test-db.sh'   # once: creates api_test
docker compose exec app php artisan test
```

## Common commands

A `Makefile` wraps these if you have `make` installed (`make up`, `make test`, `make swagger`, ...).

```bash
docker compose exec app bash                                   # shell
docker compose exec app php artisan l5-swagger:generate        # regenerate OpenAPI JSON
docker compose exec app ./vendor/bin/pint                      # format code
docker compose exec app php artisan route:list --path=api
```

## Production checklist

Production is not covered by the Docker dev setup. Before going live, check the following:

- `APP_ENV=production`, `APP_DEBUG=false`, a production `APP_KEY`, `LOG_LEVEL=warning`
- `API_DOCS_ENABLED=false`, `L5_SWAGGER_GENERATE_ALWAYS=false` (generate docs at deploy if needed)
- `DB_TRUST_SERVER_CERTIFICATE=false` with a valid certificate on SQL Server
- Least-privilege `DB_USERNAME`; migrations run with the separate DDL account
- `TRUSTED_PROXIES` set if the app runs behind a load balancer, and HTTPS enforced
- `composer install --no-dev --optimize-autoloader`, then `php artisan config:cache route:cache`
- Scheduler running (`php artisan schedule:run` every minute) to send the order emails and prune expired tokens
