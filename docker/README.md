# Reserva de puestos con Docker

```
Internet ──► caddy (80/443, certificados) ──► web (nginx) ──► app (PHP 8.4-FPM)
                                                               queue (correos)
                                                               scheduler (tareas)
                                                               db (MariaDB, volumen)
```

Solo Caddy publica puertos. El resto de contenedores se ven únicamente entre ellos, en la red interna de Docker.

## 1. Preparar el servidor (Debian 13)

```bash
sudo apt update && sudo apt install -y ca-certificates curl git
sudo install -m 0755 -d /etc/apt/keyrings
sudo curl -fsSL https://download.docker.com/linux/debian/gpg -o /etc/apt/keyrings/docker.asc
echo "deb [arch=$(dpkg --print-architecture) signed-by=/etc/apt/keyrings/docker.asc] https://download.docker.com/linux/debian $(. /etc/os-release && echo $VERSION_CODENAME) stable" \
  | sudo tee /etc/apt/sources.list.d/docker.list
sudo apt update && sudo apt install -y docker-ce docker-ce-cli containerd.io docker-buildx-plugin docker-compose-plugin
sudo usermod -aG docker $USER    # cerrar sesión y volver a entrar
```

En el cortafuegos del proveedor abre solo **22** (mejor limitado a tus IPs), **80** y **443** (TCP y, para HTTP/3, 443/UDP).

## 2. Instalar

```bash
sudo mkdir -p /opt/reservas && sudo chown $USER /opt/reservas
git clone https://github.com/omuo/office-desk-booking.git /opt/reservas
cd /opt/reservas
docker/instalar.sh 203.0.113.10          # IP pública ahora; el dominio cuando lo haya
docker compose exec app php artisan reservas:admin admin --email=admin@example.com
```

`instalar.sh` crea el `.env` con contraseñas aleatorias, construye las imágenes, genera la clave, arranca todo y carga el plano de ejemplo (sustitúyelo después por el tuyo desde Administración → Plano). Mientras no hay dominio, Caddy sirve **https con su propio certificado**: el navegador mostrará un aviso que se puede aceptar.

## 3. Cuando llegue el dominio

1. Crea en el DNS un registro **A** del dominio apuntando a la IP del servidor.
2. En `.env` cambia `SITE_ADDRESS=reservas.midominio.es`, `APP_URL=https://reservas.midominio.es` y pon un `ACME_EMAIL`.
3. Ejecuta `docker compose up -d`. Caddy pide el certificado a Let's Encrypt y lo renueva solo.

## 4. Correo

Hasta que haya servidor, `MAIL_MAILER=log`: los correos solo se registran (`docker compose logs queue`).
Para enviarlos de verdad, rellena `MAIL_*` en `.env` con un relé SMTP (puerto 587 y TLS) y ejecuta `docker compose up -d`. En el DNS del dominio hay que añadir **SPF, DKIM y DMARC**.

Para probar sin servidor: `docker compose --profile pruebas up -d` levanta Mailpit. Pon `MAIL_MAILER=smtp`, `MAIL_HOST=mailpit` y `MAIL_PORT=1025`, y abre `http://localhost:8025` desde el servidor (túnel SSH: `ssh -L 8025:localhost:8025 servidor`).

## 5. Día a día

| Tarea | Comando |
|---|---|
| Estado | `docker compose ps` |
| Registros | `docker compose logs -f app queue scheduler caddy` |
| Actualizar a la última versión | `docker/actualizar.sh` (hace copia antes) |
| Copia de seguridad | `docker/copia.sh` (en `./copias`, 14 días) |
| Comandos de la aplicación | `docker compose exec app php artisan …` |
| Reiniciar | `docker compose restart` |

Copia diaria con cron (`crontab -e`):

```
15 3 * * * /opt/reservas/docker/copia.sh >> /var/log/reservas-copia.log 2>&1
```

Lleva también las copias fuera del servidor.

### Restaurar una copia

```bash
set -a; . ./.env; set +a
gunzip -c copias/bd-AAAAMMDD-HHMMSS.sql.gz | docker compose exec -T db mariadb -u root -p"$DB_ROOT_PASSWORD" "$DB_DATABASE"
docker compose exec -T app tar -C /var/www/html -xzf - < copias/ficheros-AAAAMMDD-HHMMSS.tar.gz
```

## 6. Crecer

Las sesiones, la caché y la cola van en la base de datos, así que se pueden añadir copias de la aplicación (`docker compose up -d --scale app=3`) sin cambiar nada. Si un día hace falta más, el siguiente paso es Redis para la caché y la cola, y un volumen compartido para `storage`.
