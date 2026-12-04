# Política de seguridad · Security policy

**Español** · [English](#english)

## Cómo avisar de un fallo de seguridad

Si encuentras una vulnerabilidad, **no abras una incidencia pública** ni la comentes en un *pull request*.

Avísanos de forma privada desde la pestaña **Security** de este repositorio → **Report a vulnerability** ("Informar de una vulnerabilidad"). Solo los mantenedores verán el informe.

Incluye, si puedes:

- Qué parte de la aplicación está afectada.
- Pasos para reproducirlo.
- Qué impacto puede tener (acceso a datos de otros usuarios, saltarse el doble factor, etc.).

Intentaremos responder en un plazo de **7 días**, te mantendremos informado mientras se corrige y, si quieres, te mencionaremos en la nota de la versión que lo arregle.

## Versiones con soporte

Solo se corrigen fallos en la última versión de la rama `main`. Mantén tu instalación actualizada (`docker/actualizar.sh`).

## Buenas prácticas al instalarla

- Usa siempre https (Caddy lo configura solo cuando hay dominio).
- Activa el doble factor para los administradores.
- No expongas la base de datos ni los puertos internos: con el `docker-compose.yml` incluido solo Caddy publica puertos.
- Haz copias de seguridad periódicas (`docker/copia.sh`) y guárdalas fuera del servidor.

---

<a id="english"></a>

## English

### Reporting a vulnerability

If you find a vulnerability, **please don't open a public issue** or mention it in a pull request.

Report it privately from this repository's **Security** tab → **Report a vulnerability**. Only the maintainers will see it.

Please include, if you can:

- Which part of the app is affected.
- Steps to reproduce.
- Potential impact (access to other users' data, bypassing 2FA, etc.).

We aim to reply within **7 days**, will keep you updated while it's being fixed and, if you wish, will credit you in the release notes.

### Supported versions

Only the latest version on the `main` branch receives fixes. Keep your installation up to date (`docker/actualizar.sh`).

### Hardening tips

- Always use https (Caddy sets it up automatically once you have a domain).
- Enable two-factor authentication for administrators.
- Don't expose the database or internal ports: with the bundled `docker-compose.yml` only Caddy publishes ports.
- Back up regularly (`docker/copia.sh`) and store backups off the server.
