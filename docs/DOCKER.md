# Docker, explained with this project

This guide assumes you have never used Docker. It uses this repository's
`Dockerfile` and `docker-compose.yml` as the examples, line by line.

## 1. Why Docker?

To run this API you need PHP 8.4 with certain extensions, Composer, MySQL 8.4
and a scheduler that runs every minute. Installing all that by hand on every
teammate's laptop, with the same versions, is slow and error-prone ("it works
on my machine"). With Docker, the setup is written down in two text files,
and every computer runs exactly the same thing with one command.

Your XAMPP and Herd keep working: Docker's MySQL is a separate program in its
own box, published on a different port.

## 2. Images and containers

- An **image** is a read-only template: a tiny Linux system with programs
  already installed (for example "PHP 8.4 + Composer + the MySQL driver").
  Think of it as a class, or an installer.
- A **container** is a running copy of an image, with its own processes,
  files and network address. Think of it as an object made from the class.
  You can start many containers from one image; here the `app` and
  `scheduler` containers both come from the image `library-api:dev`.
- Images come from a **registry**. `mysql:8.4` and `phpmyadmin:5` are
  downloaded from Docker Hub as they are. Our own image is **built** from the
  `Dockerfile`.

```mermaid
flowchart LR
    DF[Dockerfile] -- docker build --> IMG[(image library-api:dev)]
    HUB[(Docker Hub: mysql:8.4, phpmyadmin:5)] -- docker pull --> IMG2[(downloaded images)]
    IMG -- run --> C1[container library-app]
    IMG -- run --> C2[container library-scheduler]
    IMG2 -- run --> C3[container library-mysql]
    IMG2 -- run --> C4[container library-phpmyadmin]
```

## 3. The Dockerfile, line by line

The `Dockerfile` is the recipe for our image.

```dockerfile
FROM php:8.4-cli
```
Start from the official PHP 8.4 image (Debian Linux + the PHP command line).
Every image starts from another image.

```dockerfile
RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip curl libzip-dev libicu-dev \
    && docker-php-ext-install pdo_mysql zip intl bcmath pcntl \
    && rm -rf /var/lib/apt/lists/*
```
`RUN` executes a command while building the image; the result is saved in
the image.
- `apt-get` is Debian's package manager. We install `git` and `unzip`
  (Composer uses them to download packages), `curl` (used by the health check)
  and two libraries needed to compile PHP extensions.
- `docker-php-ext-install` is a helper from the PHP image that compiles PHP
  extensions: `pdo_mysql` (talk to MySQL), `zip`, `intl`, `bcmath` and `pcntl`
  (used by Laravel features such as the scheduler).
- The last line deletes apt's download cache to keep the image small.
- They are chained with `&&` in one `RUN` so they become one image layer.

```dockerfile
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
```
Copy the `composer` program out of the official Composer image into ours.
Quicker and safer than downloading an installer script.

```dockerfile
WORKDIR /var/www/html
```
The working folder inside the container. Later commands, and
`docker compose exec app ...`, run here. Our project folder is mounted here
(see volumes below).

```dockerfile
COPY docker/entrypoint.sh /usr/local/bin/entrypoint
RUN sed -i 's/\r$//' /usr/local/bin/entrypoint && chmod +x /usr/local/bin/entrypoint
```
Copy our start-up script into the image and make it executable. On Windows,
Git may save files with Windows line endings (CRLF), which make Linux shell
scripts fail with confusing errors; `sed` removes them, and `.gitattributes`
also tells Git to keep `.sh` files with Linux endings.

```dockerfile
EXPOSE 8000
```
Documents that the app listens on port 8000 inside the container. It doesn't
open anything on your computer; `ports:` in docker-compose.yml does that.

```dockerfile
ENTRYPOINT ["entrypoint"]
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000"]
```
When a container starts, Docker runs `ENTRYPOINT` with `CMD` as its arguments:
`entrypoint php artisan serve --host=0.0.0.0 --port=8000`.
Our `docker/entrypoint.sh` does the first-time setup and then runs the command
it was given (`exec "$@"`). `--host=0.0.0.0` makes the server accept
connections from outside the container (the default, 127.0.0.1, would only
accept connections from inside it).

`php artisan serve` is Laravel's simple built-in web server. It is fine for
development and the course; a real production server would use Nginx and
PHP-FPM instead.

### What `docker/entrypoint.sh` does

Only when `RUN_SETUP=true` (the `app` service), each step only if needed:

1. copy `.env.example` to `.env` if `.env` doesn't exist;
2. `composer install` if `vendor/` is missing;
3. `php artisan key:generate` if `APP_KEY` is empty;
4. `php artisan migrate --force` and `php artisan db:seed --force`
   (both are safe to repeat).

Then it starts the real command.

## 4. docker-compose.yml, line by line

A real app needs several containers that work together. Docker Compose
describes them all in one file and starts them with one command.

```yaml
services:
```
Each entry under `services` is one container: `app`, `scheduler`, `mysql`,
`phpmyadmin`.

### The `app` service

```yaml
  app:
    build: .
    image: library-api:dev
    container_name: library-app
```
- `build: .` builds the image from the `Dockerfile` in this folder (`.`).
- `image:` is the name given to that built image, so `scheduler` can reuse it.
- `container_name:` a fixed, readable name (otherwise Docker makes one up).

```yaml
    environment:
      RUN_SETUP: "true"
      DB_CONNECTION: mysql
      DB_HOST: mysql
      DB_PORT: 3306
```
Environment variables set inside the container. Laravel reads environment
variables before `.env`, so these always win. `RUN_SETUP` switches on the
setup steps of the entrypoint. `DB_HOST: mysql` is explained in
[section 7](#7-the-network-why-db_host-is-mysql-and-not-localhost).

```yaml
    ports:
      - "8080:8000"
```
**Port publishing**, written `"computer:container"`. Requests to port 8080 on
your computer are forwarded to port 8000 in the container. That is why the
API is at http://localhost:8080. We chose 8080 because Herd uses port 80.

```yaml
    volumes:
      - ./:/var/www/html
```
A **bind mount**: the project folder on your computer (`./`) appears inside
the container at `/var/www/html`. Edit a file in VS Code and the container
sees the change immediately, no rebuild needed. Files the container creates
(`vendor/`, `.env`, logs) appear in your folder too.

```yaml
    depends_on:
      mysql:
        condition: service_healthy
```
Start `app` only after `mysql` reports "healthy" (see its healthcheck), so the
migrations don't fail because MySQL is still starting.

```yaml
    healthcheck:
      test: ["CMD", "curl", "-fs", "http://localhost:8000/up"]
      interval: 10s
      timeout: 5s
      retries: 5
      start_period: 600s
```
How Docker knows the app really works: every 10 seconds it calls Laravel's
built-in `/up` page. `start_period` gives the first start (which runs
`composer install`) up to 10 minutes before failures count.
`docker compose ps` shows the result as `(healthy)`.

```yaml
    restart: unless-stopped
```
If the container crashes, or Docker Desktop restarts, start it again,
unless you stopped it yourself.

### The `scheduler` service

```yaml
  scheduler:
    image: library-api:dev
    container_name: library-scheduler
    command: ["php", "artisan", "schedule:work"]
```
The same image as `app`, but a different command: `schedule:work` checks
`routes/console.php` every minute and runs what is due, here the daily return
reminders at 09:00. Running it in its own small container means the web server
and the scheduler don't depend on each other. It has the same environment and
volume as `app`, but no `RUN_SETUP` and no `ports` (nobody needs to reach it).

```yaml
    depends_on:
      app:
        condition: service_healthy
```
Wait until `app` is healthy, which means `vendor/` is installed and the tables
exist.

### The `mysql` service

```yaml
  mysql:
    image: mysql:8.4
    environment:
      MYSQL_DATABASE: ${DB_DATABASE:-library}
      MYSQL_USER: ${DB_USERNAME:-library}
      MYSQL_PASSWORD: ${DB_PASSWORD:-secret}
      MYSQL_ROOT_PASSWORD: ${DB_ROOT_PASSWORD:-rootsecret}
      TZ: Asia/Damascus
```
- `image:` no `build`, it is downloaded from Docker Hub.
- The official MySQL image reads these variables **on its very first start**
  to create the database, a user and the root password.
- `${DB_DATABASE:-library}` is Compose **variable substitution**: Compose reads
  the `.env` file next to `docker-compose.yml`; if `DB_DATABASE` is there, its
  value is used, otherwise `library`. So MySQL and Laravel share one source for
  the database name and password.

```yaml
    ports:
      - "3307:3306"
```
MySQL listens on 3306 inside its container; on your computer it is published
on 3307 because XAMPP's MySQL already uses 3306. Laravel (inside Docker) still
uses 3306; only programs on your computer use 3307.

```yaml
    volumes:
      - mysql-data:/var/lib/mysql
```
A **named volume** (see section 6): MySQL's data files live in storage that
Docker manages, so they survive `docker compose down`.

```yaml
    healthcheck:
      test: ["CMD", "mysqladmin", "ping", "-h", "127.0.0.1", "-u", "root", "-p..."]
      interval: 5s
      retries: 30
```
"Healthy" means MySQL answers a ping over TCP. On its first start MySQL runs a
temporary server without networking while it sets itself up, so asking over
TCP (`127.0.0.1`) only succeeds once it is truly ready.

### The `phpmyadmin` service

```yaml
  phpmyadmin:
    image: phpmyadmin:5
    environment:
      PMA_HOST: mysql
      PMA_PORT: 3306
    ports:
      - "8081:80"
```
A web interface for the database at http://localhost:8081. `PMA_HOST: mysql`
tells it which server to connect to: the `mysql` service, by name.

### Volumes

```yaml
volumes:
  mysql-data:
```
Declares the named volume used by `mysql`.

## 5. Ports in one picture

```mermaid
flowchart LR
    subgraph PC[Your Windows computer]
        B[Browser / Postman / Flutter emulator]
        X[XAMPP MySQL :3306]
        H[Herd :80]
    end
    subgraph D[Docker network mock-library-app_default]
        A[app :8000]
        S[scheduler]
        M[mysql :3306]
        P[phpmyadmin :80]
    end
    B -- localhost:8080 --> A
    B -- localhost:8081 --> P
    B -- 127.0.0.1:3307 --> M
    A -- mysql:3306 --> M
    S -- mysql:3306 --> M
    P -- mysql:3306 --> M
```

From an Android emulator, your computer is `10.0.2.2`, so the Flutter app uses
`http://10.0.2.2:8080/api`. From a real phone on the same Wi-Fi, use your
computer's IP address (`ipconfig`), e.g. `http://192.168.1.20:8080/api`, and
allow port 8080 in Windows Firewall.

## 6. Volumes: where data lives

A container's own files disappear when the container is removed. Two kinds of
volumes keep data outside it:

| Kind | In this project | Lives in | Survives `down` | Removed by |
|---|---|---|---|---|
| Bind mount | `./:/var/www/html` | your project folder | yes | deleting the folder |
| Named volume | `mysql-data:/var/lib/mysql` | Docker's storage | yes | `docker compose down -v` |

So `docker compose down` then `up` keeps the database. `down -v` deletes the
named volume: the next start creates an empty database and seeds it again.
`docker volume ls` lists volumes.

## 7. The network: why DB_HOST is "mysql" and not "localhost"

Compose puts all the services of this file on a private network, and gives
each container a hostname equal to its **service name**. Inside the `app`
container:

- `localhost` means **the app container itself**. There is no MySQL in it, so
  `DB_HOST=localhost` would fail with "Connection refused".
- `mysql` is resolved by Docker's built-in DNS to the MySQL container's address.

That is why `.env.example` and `docker-compose.yml` say `DB_HOST=mysql` and
`DB_PORT=3306` (the container's own port, not the published 3307), and why
phpMyAdmin uses `PMA_HOST: mysql`.

## 8. Environment variables and .env

Three places, in the order they win:

1. `environment:` in `docker-compose.yml` (real environment variables in the
   container, e.g. `DB_HOST=mysql`).
2. The `.env` file in the project folder, read by Laravel (and by Compose for
   `${...}` substitution). Created from `.env.example` on the first start. Never
   committed: it contains the app key and can contain passwords.
3. Defaults in the `config/*.php` files (`env('APP_TIMEZONE', 'Asia/Damascus')`).

After changing `.env`, restart so PHP reads it again:
`docker compose restart app scheduler`.

## 9. Everyday commands

| Command | What it does |
|---|---|
| `docker compose up -d --build` | Builds the image if needed, creates and starts all containers. `-d` (detached) gives you the terminal back. Use `--build` after changing the `Dockerfile`. |
| `docker compose up -d` | Starts everything (creates containers that don't exist). |
| `docker compose ps` | Lists the containers, their state, health and ports. |
| `docker compose logs -f app` | Shows the app's output and keeps following it (`-f`). Ctrl+C stops watching, not the app. Works for `scheduler`, `mysql`, `phpmyadmin`. |
| `docker compose exec app php artisan migrate` | Runs a command **inside** the running `app` container. Any artisan or composer command works this way. |
| `docker compose exec app bash` | Opens a shell inside the container (type `exit` to leave). |
| `docker compose restart app scheduler` | Restarts those containers (e.g. after editing `.env`). |
| `docker compose stop` | Stops the containers but keeps them. |
| `docker compose down` | Stops and removes the containers and the network. The database volume stays. |
| `docker compose down -v` | Same, and also deletes the database volume. Everything starts from zero next time. |
| `docker compose build --no-cache` | Rebuilds the image from scratch, ignoring cached layers. |
| `docker images` / `docker ps` | List all images / all running containers on your computer. |

Laravel commands for this project:

```powershell
docker compose exec app php artisan migrate               # create new tables
docker compose exec app php artisan db:seed               # owner, categories, demo data
docker compose exec app php artisan migrate:fresh --seed  # drop everything, start over
docker compose exec app php artisan test                  # run the tests (in-memory SQLite)
docker compose exec app php artisan tinker                # play with the models
docker compose exec app php artisan route:list --path=api # list the endpoints
docker compose exec app php artisan library:send-return-reminders
docker compose exec app composer require some/package    # add a package
```

In Tinker, for example:

```php
App\Models\Book::count();
App\Models\User::where('role', 'owner')->first();
App\Models\Order::with('orderBooks.book')->latest()->first();
```

## 10. Troubleshooting on Windows

**"docker: command not found" / "error during connect ... pipe/docker_engine"**
Docker Desktop isn't running. Start it and wait until it says "Engine running".

**"Ports are not available: ... 0.0.0.0:8080 ... bind: address already in use"**
Another program uses that port. Find it with
`netstat -ano | findstr :8080` (the last number is the process id), or change
the left number in `docker-compose.yml`, e.g. `"8090:8000"`, and use
http://localhost:8090.

**The app container keeps restarting, or `docker compose ps` says "unhealthy"**
Read the logs: `docker compose logs app`. Common causes:
- `composer install` failed because of the network: run
  `docker compose exec app composer install` and read the error.
- `/usr/local/bin/entrypoint: not found` or `^M` / `\r` errors: the script got
  Windows line endings. Rebuild with `docker compose build --no-cache app`.

**"SQLSTATE[HY000] [2002] Connection refused"**
`DB_HOST` is `localhost` or `127.0.0.1` somewhere. Inside Docker it must be
`mysql` (section 7). Check `.env`.

**"Access denied for user 'library'"**
The MySQL user is created only on the volume's first start. If you changed
`DB_USERNAME`/`DB_PASSWORD` later, either change them back, or reset the
database with `docker compose down -v` (this deletes its data) and
`docker compose up -d`.

**Everything is slow (first start, every request)**
Docker Desktop on Windows is much faster when the project folder is inside
WSL 2 (`\\wsl$\Ubuntu\home\you\mock-library-app`) instead of `C:\Users\...`.
Clone it from a WSL terminal and open it with VS Code's "WSL" extension.

**"Permission denied" writing `storage/logs/laravel.log`**
`docker compose exec app chmod -R 777 storage bootstrap/cache`.

**Docker Desktop uses a lot of disk**
`docker system prune` removes stopped containers and unused images (it asks
first; your named volume is kept unless you add `--volumes`).

**Start completely fresh**
```powershell
docker compose down -v
docker compose up -d --build
```
