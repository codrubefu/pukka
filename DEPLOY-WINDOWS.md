# Instalare Pukka API pe Windows 10 (Caddy + PHP + SQL Server 2014)

Ghid pentru mutarea API-ului pe o mașină Windows 10, fără IIS, XAMPP sau Docker.

| Componentă | Versiune | Rol |
|---|---|---|
| Caddy | 2.11.9 | Server web, HTTPS automat |
| PHP | 8.4.29 NTS x64 | Rulează aplicația prin `php-cgi` pe `127.0.0.1:9000` |
| Drivere PHP `sqlsrv` / `pdo_sqlsrv` | 5.13.3 | Conexiunea PHP la SQL Server |
| Microsoft ODBC Driver | 18 | Necesar driverelor PHP |
| WinSW | 2.15.0 | Rulează Caddy, PHP și scheduler-ul ca servicii Windows |

Structura finală:

```text
C:\Pukka
├── app          codul aplicației (site-ul servește doar app\public)
├── caddy        caddy.exe și Caddyfile
├── caddy-data   certificatele HTTPS
├── php          PHP, php.ini, composer.phar
├── services     serviciile Windows (WinSW)
├── logs         loguri Caddy, PHP și servicii
└── download     kituri de instalare (se poate șterge la final)
```

**De știut:**

- PHP trebuie să fie minimum 8.4.1, din cauza pachetelor din `composer.lock`.
- Ghidul presupune că API-ul stă pe aceeași mașină cu SQL Server. Dacă nu, schimbă `DB_HOST` și `DB_PORT` și citește nota despre certificat de la pasul 4.
- Tabelele `api_*` există deja în `MasterERP` și migrările sunt rulate. Nu se mută date.
- Microsoft nu certifică driverele 5.13 pentru SQL Server 2014 sau Windows 10. Aceeași combinație (`sqlsrv` 5.13.3 și ODBC 18) funcționează din Docker cu serverul actual.
- Pașii nu au fost rulați pe o mașină Windows. Sintaxa Caddyfile-ului a fost validată cu Caddy 2.11.9.

## Înainte de lansare

- [ ] **Backup** complet la `MasterERP`, înainte de orice alt pas.
- [ ] **Portul SQL închis din internet.** SQL Server este acum accesibil la un IP public. După mutare, șterge redirecționarea portului din router sau permite accesul doar prin VPN. Verifică întâi dacă o folosește altcineva.
- [ ] **Contul `sa` scos din aplicație** (pasul 3) și parola lui schimbată. Verifică întâi ce alte programe o folosesc.
- [ ] **Licența SQL Server.** Serverul actual este Developer Edition, care nu e licențiată pentru producție. Variante: Express (gratuit, maximum 10 GB pe bază), Standard sau altă ediție licențiată.
- [ ] **Plan de upgrade.** Windows 10 și SQL Server 2014 nu mai primesc suport standard.

## 0. Pe mașina de dezvoltare: urcă codul

Toate modificările locale trebuie să fie în Git înainte de instalare:

```bash
git status        # verifică lista
git add -A
git commit -m "Pregatire productie"
git push
```

Fișierul `.env` nu se urcă. Pe Windows se creează unul nou.

## 1. Instalează programele

1. Instalează [Git pentru Windows](https://git-scm.com/download/win).
2. După instalarea Git, deschide **PowerShell ca Administrator**.
3. Folosește aceeași fereastră pentru toți pașii. Dacă o închizi, rulează din nou primele două linii de mai jos și, dacă ești la pasul 6, redefinește și funcția `Add-Svc`.

```powershell
$ErrorActionPreference = 'Stop'; $ProgressPreference = 'SilentlyContinue'
$r = 'C:\Pukka'; $d = "$r\download"

'php','caddy','caddy-data','services','logs','download' | % { New-Item -ItemType Directory -Force "$r\$_" | Out-Null }

iwr https://aka.ms/vs/17/release/vc_redist.x64.exe -OutFile $d\vc.exe
iwr "https://go.microsoft.com/fwlink/?linkid=2378279" -OutFile $d\odbc18.msi
iwr https://downloads.php.net/~windows/releases/archives/php-8.4.29-nts-Win32-vs17-x64.zip -OutFile $d\php.zip
iwr https://github.com/microsoft/msphpsql/releases/download/v5.13.3/Windows_5.13.3RTW.zip -OutFile $d\sqlsrv.zip
iwr https://github.com/caddyserver/caddy/releases/download/v2.11.9/caddy_2.11.9_windows_amd64.zip -OutFile $d\caddy.zip
iwr https://github.com/winsw/winsw/releases/download/v2.15.0/WinSW-x64.exe -OutFile $d\winsw.exe
iwr https://getcomposer.org/download/latest-stable/composer.phar -OutFile $r\php\composer.phar
iwr https://curl.se/ca/cacert.pem -OutFile $r\php\cacert.pem

Start-Process $d\vc.exe '/install /quiet /norestart' -Wait
Start-Process msiexec "/i $d\odbc18.msi /qn IACCEPTMSODBCSQLLICENSETERMS=YES" -Wait

Expand-Archive $d\php.zip $r\php -Force
Expand-Archive $d\caddy.zip $r\caddy -Force
Expand-Archive $d\sqlsrv.zip $d\sqlsrv -Force
copy $d\sqlsrv\Windows\php_sqlsrv_84_nts_x64.dll $r\php\ext\php_sqlsrv.dll
copy $d\sqlsrv\Windows\php_pdo_sqlsrv_84_nts_x64.dll $r\php\ext\php_pdo_sqlsrv.dll
```

Verificare:

```powershell
Get-OdbcDriver -Name 'ODBC Driver 18*'     # trebuie să apară driverul
```

Dacă nu apare, instalează [ODBC Driver 17](https://go.microsoft.com/fwlink/?linkid=2388792).

## 2. Configurează PHP

```powershell
copy $r\php\php.ini-production $r\php\php.ini
@'

extension_dir = "C:\Pukka\php\ext"
extension=curl
extension=fileinfo
extension=intl
extension=mbstring
extension=openssl
extension=zip
extension=sqlsrv
extension=pdo_sqlsrv
zend_extension=opcache
opcache.enable=1
opcache.validate_timestamps=0
expose_php=Off
memory_limit=256M
max_execution_time=60
date.timezone=Europe/Bucharest
curl.cainfo="C:\Pukka\php\cacert.pem"
openssl.cafile="C:\Pukka\php\cacert.pem"
log_errors=On
error_log="C:\Pukka\logs\php-error.log"
'@ | Add-Content $r\php\php.ini -Encoding ascii
```

Verificare:

```powershell
& $r\php\php.exe -m | Select-String sqlsrv     # sqlsrv și pdo_sqlsrv
```

## 3. Creează contul SQL al aplicației

Rulează în SSMS, cu o parolă lungă și unică. Contul poate citi doar tabelele ERP folosite de API și poate scrie doar în tabelele `api_*` și în cele necesare pentru comenzi.

```sql
USE master;
CREATE LOGIN pukka_app WITH PASSWORD = 'PAROLA_LUNGA', DEFAULT_DATABASE = MasterERP;
USE MasterERP;
CREATE USER pukka_app FOR LOGIN pukka_app;

GRANT SELECT ON dbo.genprod  TO pukka_app;
GRANT SELECT ON dbo.pret     TO pukka_app;
GRANT SELECT ON dbo.detprod  TO pukka_app;
GRANT SELECT ON dbo.trzdetcf TO pukka_app;
GRANT SELECT ON dbo.clsprod  TO pukka_app;
GRANT SELECT ON dbo.clsgrp   TO pukka_app;
GRANT SELECT ON dbo.grpprod  TO pukka_app;
GRANT SELECT ON dbo.judet    TO pukka_app;

-- Comenzi (POST /orders): client, factură, stoc și numărul facturii
GRANT SELECT, INSERT          ON dbo.client     TO pukka_app;
GRANT UPDATE (soldcurent)     ON dbo.client     TO pukka_app;
GRANT SELECT, INSERT          ON dbo.trzfact    TO pukka_app;
GRANT SELECT, INSERT          ON dbo.trzdetfact TO pukka_app;
GRANT UPDATE (stoc)           ON dbo.detprod    TO pukka_app;
GRANT SELECT                  ON dbo.stoccost   TO pukka_app;
GRANT UPDATE (cantout, [data]) ON dbo.stoccost TO pukka_app;
GRANT SELECT                  ON dbo.gest       TO pukka_app;
GRANT UPDATE (nrf)            ON dbo.gest       TO pukka_app;
-- Vânzătorul de pe factura PDF. Doar aceste coloane: tabela conține și parole.
GRANT SELECT (idfirma, den, cnpcui, nrc, capitalsoc, adresa1, adresa2, oras, judet, tel, fax, email, banca1, iban1, banca2, iban2, serie, endfact1, tvainc)
  ON dbo.company TO pukka_app;
-- Persoana care emite factura.
GRANT SELECT (idpersonal, nume, prenume, cnp) ON dbo.personal TO pukka_app;

GRANT SELECT, INSERT, UPDATE, DELETE ON dbo.api_users                  TO pukka_app;
GRANT SELECT, INSERT, UPDATE, DELETE ON dbo.api_personal_access_tokens TO pukka_app;
GRANT SELECT, INSERT, UPDATE, DELETE ON dbo.api_cache                  TO pukka_app;
GRANT SELECT, INSERT, UPDATE, DELETE ON dbo.api_cache_locks            TO pukka_app;
GRANT SELECT, INSERT, UPDATE, DELETE ON dbo.api_jobs                   TO pukka_app;
GRANT SELECT, INSERT, UPDATE, DELETE ON dbo.api_job_batches            TO pukka_app;
GRANT SELECT, INSERT, UPDATE, DELETE ON dbo.api_failed_jobs            TO pukka_app;

-- Triggerul de audit de pe dbo.client scrie în MasterERP_Log cu drepturile contului
USE MasterERP_Log;
CREATE USER pukka_app FOR LOGIN pukka_app;
GRANT INSERT ON dbo.client_audit TO pukka_app;
```

Află portul local al SQL Server. Poate fi diferit de portul public din router:

```powershell
Get-NetTCPConnection -State Listen -OwningProcess (Get-Process sqlservr).Id | select LocalAddress,LocalPort
```

Dacă nu apare niciun port, activează TCP/IP în *SQL Server Configuration Manager* și repornește serviciul SQL.

## 4. Instalează aplicația

```powershell
git clone https://github.com/codrubefu/pukka.git $r\app
cd $r\app
& $r\php\php.exe $r\php\composer.phar install --no-dev --optimize-autoloader --no-interaction
copy .env.example .env
notepad .env
```

Modifică în `.env` valorile de mai jos și lasă restul neschimbat:

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://api.domeniul-tau.ro
LOG_STACK=daily
LOG_LEVEL=warning

DB_HOST=127.0.0.1
DB_PORT=1433
DB_DATABASE=MasterERP
DB_USERNAME=pukka_app
DB_PASSWORD="PAROLA_LUNGA"
DB_ENCRYPT=true
DB_TRUST_SERVER_CERTIFICATE=true

API_DOCS_ENABLED=false
L5_SWAGGER_GENERATE_ALWAYS=false
CORS_ALLOWED_ORIGINS=

ORDER_ADMIN_EMAILS=admin1@domeniul-tau.ro,admin2@domeniul-tau.ro
MAIL_MAILER=smtp
MAIL_SCHEME=
MAIL_HOST=mail.domeniul-tau.ro
MAIL_PORT=587
MAIL_USERNAME=comenzi@domeniul-tau.ro
MAIL_PASSWORD="PAROLA_EMAIL"
MAIL_FROM_ADDRESS=comenzi@domeniul-tau.ro
MAIL_FROM_NAME="Numele magazinului"
```

- `DB_PORT`: portul găsit la pasul 3.
- `DB_TRUST_SERVER_CERTIFICATE=true`: acceptabil doar când SQL Server e pe aceeași mașină. Altfel, pune `false` și instalează un certificat valid pe SQL Server.
- `CORS_ALLOWED_ORIGINS`: originea exactă a frontend-ului, dacă există unul în browser (de exemplu `https://app.domeniul-tau.ro`).
- `ORDER_ADMIN_EMAILS`: adresele care primesc factura fiecărei comenzi noi, separate prin virgulă.
- `MAIL_SCHEME`: gol pentru portul 587, `smtps` pentru portul 465.

Generează cheia, testează conexiunea și creează cache-urile:

```powershell
& $r\php\php.exe artisan key:generate --force
& $r\php\php.exe artisan tinker --execute 'echo DB::table("dbo.genprod")->count();'   # afișează numărul de produse
& $r\php\php.exe artisan config:cache
& $r\php\php.exe artisan route:cache
```

După orice modificare în `.env`, rulează `artisan config:cache` și `Restart-Service pukka-php, pukka-scheduler`.

## 5. Configurează Caddy

### Varianta A: domeniu public

DNS-ul domeniului trebuie să ducă la IP-ul public al mașinii, iar routerul să trimită porturile 80 și 443 către ea. Caddy obține și reînnoiește singur certificatul.

```powershell
@'
{
	admin localhost:2019
	skip_install_trust
}

api.domeniul-tau.ro {
	root * C:/Pukka/app/public
	request_body {
		max_size 1MB
	}
	php_fastcgi 127.0.0.1:9000
	file_server
	header -Server
	log {
		output file C:/Pukka/logs/access.log {
			roll_size 20MiB
			roll_keep 10
		}
	}
}
'@ | Set-Content $r\caddy\Caddyfile -Encoding ascii
& $r\caddy\caddy.exe validate --config $r\caddy\Caddyfile
```

`root` trebuie să fie folderul `public`, nu folderul proiectului. Altfel pot fi expuse fișiere precum `.env`.

### Varianta B: doar în rețeaua locală

Folosește aceeași configurație, dar înlocuiește linia `api.domeniul-tau.ro {` cu:

```text
https://192.168.x.x {
	tls internal
```

Pune aceeași adresă în `APP_URL`. După prima pornire, instalează pe clienți, la *Trusted Root Certification Authorities*, certificatul `C:\Pukka\caddy-data\caddy\pki\authorities\local\root.crt`.

## 6. Creează serviciile Windows

Fiecare serviciu rulează sub propriul cont virtual, fără drepturi de administrator.

```powershell
function Add-Svc($id, $exe, $svcArgs, $extra) {
  copy $d\winsw.exe "$r\services\$id.exe" -Force
  @"
<service>
  <id>$id</id>
  <name>$id</name>
  <description>Pukka API - $id</description>
  <executable>$exe</executable>
  <arguments>$svcArgs</arguments>
  <logpath>$r\logs</logpath>
  <log mode="roll-by-size"><sizeThreshold>10240</sizeThreshold><keepFiles>5</keepFiles></log>
  <onfailure action="restart" delay="5 sec"/>
  $extra
</service>
"@ | Set-Content "$r\services\$id.xml" -Encoding ascii
  & "$r\services\$id.exe" install
  sc.exe config $id obj= "NT SERVICE\$id"
}

Add-Svc 'pukka-php' "$r\php\php-cgi.exe" '-b 127.0.0.1:9000' '<env name="PHP_FCGI_CHILDREN" value="6"/><env name="PHP_FCGI_MAX_REQUESTS" value="1000"/>'
Add-Svc 'pukka-scheduler' "$r\php\php.exe" 'artisan schedule:work' "<workingdirectory>$r\app</workingdirectory>"
Add-Svc 'pukka-caddy' "$r\caddy\caddy.exe" "run --config $r\caddy\Caddyfile" "<env name=`"XDG_DATA_HOME`" value=`"$r\caddy-data`"/><env name=`"XDG_CONFIG_HOME`" value=`"$r\caddy-data`"/>"
```

| Serviciu | Rol |
|---|---|
| `pukka-php` | Execută aplicația |
| `pukka-scheduler` | Trimite în fiecare minut emailurile comenzilor și șterge zilnic tokenurile expirate |
| `pukka-caddy` | Primește cererile HTTP/HTTPS |

Nu este nevoie de un serviciu separat pentru queue worker: îl pornește `pukka-scheduler`. Dacă acesta este oprit, emailurile așteaptă în `dbo.api_jobs`.

Trimiterea unui email se încearcă de cel mult 5 ori, la câte 5 minute. Apoi ajunge în `dbo.api_failed_jobs`:

```powershell
& $r\php\php.exe artisan queue:failed      # emailurile netrimise și eroarea
& $r\php\php.exe artisan queue:retry all   # le trimite din nou
```

## 7. Permisiuni, firewall și pornire

PHP poate scrie doar în `storage`, `bootstrap\cache` și `logs`. Caddy nu are acces la `.env`.

```powershell
icacls $r /inheritance:r /grant:r "*S-1-5-32-544:(OI)(CI)F" "*S-1-5-18:(OI)(CI)F" "NT SERVICE\pukka-php:(OI)(CI)RX" "NT SERVICE\pukka-scheduler:(OI)(CI)RX"

foreach ($s in 'pukka-php','pukka-scheduler') {
  foreach ($p in 'app\storage','app\bootstrap\cache','logs') { icacls "$r\$p" /grant "NT SERVICE\${s}:(OI)(CI)M" }
}
foreach ($p in 'caddy','services','app\public') { icacls "$r\$p" /grant "NT SERVICE\pukka-caddy:(OI)(CI)RX" }
foreach ($p in 'caddy-data','logs') { icacls "$r\$p" /grant "NT SERVICE\pukka-caddy:(OI)(CI)M" }

New-NetFirewallRule -DisplayName 'Pukka HTTP/HTTPS' -Direction Inbound -Protocol TCP -LocalPort 80,443 -Action Allow

# mașina nu trebuie să intre în sleep
powercfg /change standby-timeout-ac 0
powercfg /change hibernate-timeout-ac 0

Start-Service pukka-php, pukka-scheduler, pukka-caddy
Get-Service pukka-*
```

Nu deschide portul 9000 în firewall. Este folosit doar local, între Caddy și PHP.

## 8. Verificare

```powershell
curl.exe -i https://api.domeniul-tau.ro/up                      # 200
curl.exe -i https://api.domeniul-tau.ro/api/v1/products         # 401 (fără token)
curl.exe -i https://api.domeniul-tau.ro/api/documentation       # 404 (Swagger oprit)
```

Pentru varianta B, folosește adresa IP și adaugă `-k`.

- [ ] Login real la `POST /api/v1/auth/login`, apoi `GET /api/v1/products` cu tokenul primit.
- [ ] Windows repornit, serviciile pornite singure și testele repetate.

Conturile API existente rămân valabile. Pentru un cont nou:

```powershell
cd $r\app
& $r\php\php.exe artisan user:create
```

## Actualizarea aplicației

În PowerShell ca Administrator:

```powershell
$r = 'C:\Pukka'; cd $r\app
git pull
& $r\php\php.exe $r\php\composer.phar install --no-dev --optimize-autoloader --no-interaction
& $r\php\php.exe artisan config:cache
& $r\php\php.exe artisan route:cache
Restart-Service pukka-php, pukka-scheduler
```

Repornirea este obligatorie. Fără ea, PHP rulează în continuare codul vechi din OPcache.

**Dacă există migrări noi:**

1. Fă backup la baza de date.
2. Pune în `.env`, la `DB_MIGRATE_USERNAME` și `DB_MIGRATE_PASSWORD`, un cont SQL cu drepturi DDL.
3. Rulează `config:cache`, apoi migrările:

   ```powershell
   & $r\php\php.exe artisan config:cache
   & $r\php\php.exe artisan migrate --force --database=sqlsrv_migrate
   ```

4. Dacă apar tabele noi, dă-i drepturi pe ele contului `pukka_app`, ca la pasul 3.
5. Golește `DB_MIGRATE_*`, rulează din nou `config:cache` și repornește serviciile.

**Dacă modifici Caddyfile-ul:**

```powershell
& $r\caddy\caddy.exe validate --config $r\caddy\Caddyfile
Restart-Service pukka-caddy
```

## Probleme frecvente

| Simptom | Ce verifici |
|---|---|
| `502` de la Caddy | Serviciul `pukka-php` rulează? `Test-NetConnection 127.0.0.1 -Port 9000` |
| `500` de la aplicație | `C:\Pukka\app\storage\logs` și `C:\Pukka\logs\php-error.log` |
| `could not find driver` | `php.exe -m` afișează `pdo_sqlsrv`? DLL-urile sunt `84_nts_x64`? |
| Eroare de certificat SQL | `DB_TRUST_SERVER_CERTIFICATE`, apoi `config:cache` și restart |
| `Login failed for user` | Parola din `.env` și modul *SQL Server and Windows Authentication* |
| `permission denied` pe un tabel | Drepturile contului `pukka_app` (pasul 3) |
| Certificatul HTTPS nu se emite | DNS-ul, porturile 80 și 443 din router, logurile `pukka-caddy` din `C:\Pukka\logs` |
| Serviciul nu pornește | Logurile din `C:\Pukka\logs`, permisiunile de la pasul 7, Event Viewer |

## Surse

- [Suport drivere PHP pentru SQL Server](https://learn.microsoft.com/en-us/sql/connect/php/microsoft-php-drivers-for-sql-server-support-matrix?view=sql-server-ver17)
- [Cerințe ODBC Driver](https://learn.microsoft.com/en-us/sql/connect/odbc/windows/system-requirements-installation-and-driver-files?view=sql-server-ver17)
- [Descărcare ODBC Driver](https://learn.microsoft.com/en-us/sql/connect/odbc/download-odbc-driver-for-sql-server?view=sql-server-ver17)
- [Caddy ca serviciu Windows](https://caddyserver.com/docs/running)
- [Versiuni msphpsql](https://github.com/microsoft/msphpsql/releases)
