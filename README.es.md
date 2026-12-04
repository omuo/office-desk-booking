# Reserva de puestos

[English](README.md) · **Español**

Aplicación web para reservar puestos de trabajo (escritorios) en una oficina: cada persona ve el plano, elige un puesto libre y lo reserva por horas. Pensada para oficinas con puestos compartidos ("hot desking") y puestos fijos asignados a perfiles concretos.

Hecha con **Laravel 13**, **PHP 8.4**, **Tailwind CSS 4** y **MariaDB**, y lista para desplegar con **Docker**. La interfaz está en **español** e **inglés**, con un selector de idioma (se aceptan más idiomas).

> 🤖 **Hecha con inteligencia artificial.** El código, las pruebas y la documentación de esta aplicación se han escrito con ayuda de [Claude](https://claude.ai), de Anthropic, bajo la dirección y revisión de su autor. Revisa el código como harías con cualquier proyecto antes de usarlo en tu organización.

> **Estado:** en uso real en una oficina. Se aceptan sugerencias, informes de errores y contribuciones: lee [CONTRIBUTING.md](CONTRIBUTING.md).

---

## Índice

- [Capturas](#capturas)
- [Idiomas](#idiomas)
- [Qué hace](#qué-hace)
- [Cómo funciona](#cómo-funciona)
- [Probarla en tu ordenador](#probarla-en-tu-ordenador)
- [Instalarla en un servidor (Docker)](#instalarla-en-un-servidor-docker)
- [Poner el plano de tu oficina](#poner-el-plano-de-tu-oficina)
- [Configuración](#configuración)
- [Tareas programadas](#tareas-programadas)
- [Pruebas](#pruebas)
- [Estructura del proyecto](#estructura-del-proyecto)
- [Hecha con IA](#hecha-con-ia)
- [Contribuir](#contribuir)
- [Seguridad](#seguridad)
- [Licencia](#licencia)

## Capturas

> Todas las capturas usan datos de ejemplo y un plano de demostración.

**Plano: elige día, franja horaria y un puesto libre**

![Plano con puestos libres, ocupados y fijos](docs/screenshots/es/1-plan.png)

<table>
<tr>
<td width="50%"><b>En el móvil: vista de lista</b><br><img src="docs/screenshots/es/2-mobile-list.png" alt="Lista de puestos en el móvil"></td>
<td width="50%"><b>En el móvil: mis reservas</b><br><img src="docs/screenshots/es/3-mobile-bookings.png" alt="Mis reservas en el móvil"></td>
</tr>
</table>

**Administración: plano y puestos**

![Editor del plano](docs/screenshots/es/4-admin-plan.png)

**Administración: perfiles y sus puestos fijos**

![Editor de perfiles](docs/screenshots/es/5-admin-profile.png)

## Idiomas

La interfaz se traduce con los ficheros JSON de Laravel. El texto en español del código es la clave, y cada idioma tiene su fichero:

- `lang/en.json`: textos de las vistas, los controladores y los correos.
- `lang/js/en.json`: los pocos textos que usa el JavaScript.

Cada persona puede cambiar de idioma con el selector **ES / EN** (se guarda en su cuenta y los correos le llegan en ese idioma). Si no ha elegido, se usa el idioma del navegador. Para añadir un idioma, copia los dos ficheros (por ejemplo a `lang/fr.json` y `lang/js/fr.json`), traduce los valores y añade el código a `SetLocale::SUPPORTED` en `app/Http/Middleware/SetLocale.php` y al selector en `resources/views/partials/lang.blade.php`.

## Qué hace

**Para quien reserva**

- Plano interactivo de la oficina (SVG) con el estado de cada puesto: libre, ocupado, en proceso, tuyo o no disponible.
- Reserva por franjas horarias dentro del horario de la oficina, con una antelación máxima configurable.
- Pre-reserva de unos minutos mientras se confirma, para que dos personas no cojan el mismo puesto a la vez.
- Reservas recurrentes (por ejemplo, todos los martes y jueves).
- "Mis reservas": ver y cancelar las propias reservas. Los correos llevan un fichero `.ics` para añadirlas al calendario.
- **Check-in con código QR**: cada mesa tiene una etiqueta con un QR. Si no se hace check-in dentro del margen, la reserva se libera sola.
- Se puede instalar en el móvil como aplicación (PWA). En móvil vertical el plano se gira para verse mejor.

**Para quien administra**

- Usuarios, departamentos y perfiles. El correo del usuario es opcional: si no tiene, no se le envían correos.
- **Dos tipos de puesto**:
  - *Pradera*: puestos de libre elección para cualquiera.
  - *Fijos*: solo los reserva el personal de un perfil. Si la víspera, a la hora configurada (22:00 por defecto), nadie del perfil lo ha reservado, se libera y lo puede coger cualquiera cuando la pradera esté llena.
- Editor del plano: subir el fondo en SVG, colocar los puestos arrastrándolos o importarlos desde un CSV.
- Etiquetas imprimibles con el QR de cada mesa.
- Calendario de días cerrados (festivos, cierres).
- Parámetros de negocio desde el panel, sin tocar código: horario, antelación, margen de check-in, hora de liberación de los fijos, retención de datos…
- **Auditoría** encadenada (cada registro depende del anterior, así que una manipulación se detecta), con exportación diaria en CSV y verificación automática.

**Seguridad**

- Doble factor por aplicación (TOTP: Google Authenticator, Microsoft Authenticator, etc.) con códigos de recuperación.
- Aviso por correo cuando se entra desde un navegador nuevo.
- Bloqueo tras varios intentos fallidos y cambio obligatorio de la contraseña provisional.
- Los ficheros SVG subidos se limpian antes de guardarse.

## Cómo funciona

```
Navegador ──► Caddy (https) ──► nginx ──► PHP-FPM (Laravel)
                                          ├─ cola (envío de correos)
                                          ├─ programador (tareas cada minuto)
                                          └─ MariaDB
```

Las sesiones, la caché y la cola se guardan en la base de datos, así que se pueden levantar varias copias de la aplicación sin cambiar nada.

## Probarla en tu ordenador

Necesitas **PHP 8.4**, **Composer**, **Node.js 22** y **MariaDB** o MySQL. Si no quieres instalar nada, usa Docker (siguiente apartado).

```bash
git clone https://github.com/omuo/office-desk-booking.git reservas
cd reservas
composer install
cp .env.example .env
php artisan key:generate
```

Edita `.env` con los datos de tu base de datos (`DB_CONNECTION=mariadb`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`) y pon `APP_LOCALE=es`. Después:

```bash
php artisan migrate --seed      # crea las tablas, datos de ejemplo y el plano de ejemplo
npm install
npm run build
php artisan serve
```

Abre <http://localhost:8000>. El paso `--seed` muestra en pantalla la contraseña del usuario `admin`. Los datos de ejemplo (departamentos, perfiles y usuarios) son inventados y solo sirven para probar.

Para trabajar en el diseño con recarga automática, usa `npm run dev` en otra terminal.

## Instalarla en un servidor (Docker)

La guía completa, paso a paso, está en [docker/README.md](docker/README.md). En resumen, en un servidor Debian con Docker:

```bash
git clone https://github.com/omuo/office-desk-booking.git /opt/reservas
cd /opt/reservas
docker/instalar.sh reservas.midominio.es     # o la IP pública si aún no hay dominio
docker compose exec app php artisan reservas:admin admin --email=admin@example.com
```

`instalar.sh` crea el `.env` con contraseñas aleatorias, construye las imágenes, arranca todo y carga el plano de ejemplo. Caddy obtiene y renueva solo el certificado de Let's Encrypt.

| Tarea | Comando |
|---|---|
| Actualizar a la última versión | `docker/actualizar.sh` |
| Copia de seguridad | `docker/copia.sh` |
| Ver registros | `docker compose logs -f app queue scheduler caddy` |

## Poner el plano de tu oficina

La aplicación trae un **plano de ejemplo** (24 puestos) en `database/data/plano/`. Para usar el tuyo tienes dos caminos:

1. **Desde el panel**: Administración → Plano. Sube el fondo en SVG y coloca los puestos arrastrándolos, o importa un CSV.
2. **Desde la consola**:

   ```bash
   php artisan plan:import --svg=ruta/plano.svg --csv=ruta/puestos.csv
   ```

**Formato del CSV** (separado por `;` o `,`). Las coordenadas están en las mismas unidades que el `viewBox` del SVG. `x` e `y` son la esquina superior izquierda de la mesa y `w` y `h` su ancho y alto:

```csv
codigo;x;y;w;h;tipo;perfil
1A;150;123;30;38;pradera;
1B;150;166.5;30;38;fijo;PRO-BBDD
```

Las columnas `codigo`, `x`, `y`, `w` y `h` son obligatorias. `tipo` (`pradera` o `fijo`) y `perfil` (código de departamento y perfil, por ejemplo `PRO-BBDD`) son opcionales.

**El fondo SVG** es un dibujo normal de la sala (paredes, puertas, rótulos). No hace falta dibujar las mesas: las pinta la aplicación encima. Los rótulos de entradas y salidas se pueden marcar con `<g class="badge-g" ...>` para que se recoloquen al girar el plano en móvil. Mira el SVG de ejemplo para ver cómo.

## Configuración

Casi todo se ajusta desde **Administración → Parámetros**. Los valores por defecto están en [`config/reservas.php`](config/reservas.php):

| Parámetro | Por defecto | Qué es |
|---|---|---|
| `horario_inicio` / `horario_fin` | 7 / 15 | Horas reservables |
| `antelacion_meses` | 3 | Antelación máxima de reserva |
| `prereserva_minutos` | 3 | Bloqueo temporal mientras se confirma |
| `checkin_minutos` | 60 | Margen para hacer check-in |
| `liberacion_fijos_hora` | 22:00 | Hora de la víspera en la que se liberan los fijos sin reservar |
| `correo_admin` | reservas@example.com | Correo que recibe copia de los avisos |
| `retencion_reservas_meses` | 6 | Cuánto se guardan las reservas antiguas |
| `retencion_auditoria_meses` | 12 | Cuánto se guarda la auditoría |
| `dias_laborables` | lunes a viernes | Días en los que se puede reservar |

El resto de la configuración (base de datos, correo, dominio) va en el fichero `.env`. **Nunca subas el `.env` al repositorio.**

## Tareas programadas

Con Docker ya funcionan solas. En una instalación sin Docker añade al cron del servidor:

```
* * * * * cd /ruta/a/reservas && php artisan schedule:run >> /dev/null 2>&1
```

Cada minuto se liberan las reservas sin check-in y las pre-reservas caducadas. Cada cinco minutos se revisan los puestos fijos. Cada noche se exporta, verifica y purga la auditoría.

## Pruebas

```bash
php artisan test
```

Las pruebas usan una base de datos MariaDB o MySQL (la que tengas en `.env`). Hay pruebas para reservas, check-in, pradera y fijos, recurrencias, acceso y doble factor, administración, plano y auditoría. Si cambias algo, añade o ajusta la prueba correspondiente.

## Estructura del proyecto

| Carpeta | Contenido |
|---|---|
| `app/Services` | Lógica de negocio: reservas, disponibilidad, check-in, doble factor, plano, auditoría |
| `app/Http/Controllers` | Controladores de la web y del panel de administración |
| `app/Console/Commands` | Comandos `artisan` (`plan:import`, `reservas:admin`, `audit:*`, `desks:release-fixed`) |
| `resources/views` | Vistas Blade |
| `resources/js` | Plano interactivo, editor del plano, escáner QR |
| `database/migrations` | Estructura de la base de datos |
| `database/data/plano` | Plano de ejemplo (SVG y CSV) |
| `docker/` | Despliegue con Docker: scripts, nginx, PHP y Caddy |
| `tests/Feature` | Pruebas |

## Hecha con IA

Este proyecto se ha desarrollado con [Claude](https://claude.ai), un asistente de inteligencia artificial de Anthropic. El autor ha decidido qué hacer, ha probado cada función y ha validado el resultado; la IA ha escrito la mayor parte del código, las pruebas y la documentación. Las contribuciones hechas con ayuda de IA son bienvenidas, siempre que quien las envía las haya revisado y entienda lo que propone.

## Contribuir

¡Toda ayuda es bienvenida! Informar de un error, proponer una mejora, traducir la interfaz, mejorar la documentación o enviar código. Lee [CONTRIBUTING.md](CONTRIBUTING.md) para saber cómo, y respeta el [código de conducta](CODE_OF_CONDUCT.md).

Algunas ideas en las que se puede ayudar:

- Traducir la interfaz a más idiomas (mira [Idiomas](#idiomas)).
- Mejorar el diseño en móvil y la accesibilidad.
- Soporte para varias plantas u oficinas.
- Inicio de sesión con el directorio de la empresa (LDAP, Entra ID, Google).

## Seguridad

Si encuentras un fallo de seguridad, **no abras una incidencia pública**. Sigue las instrucciones de [SECURITY.md](SECURITY.md).

## Licencia

[Apache 2.0 con la condición *Commons Clause*](LICENSE).

En la práctica:

- ✅ Puedes usarla gratis, también en tu empresa, para reservar los puestos de tu propia oficina.
- ✅ Puedes modificarla, adaptarla y compartir tus cambios, manteniendo el aviso de licencia.
- ❌ No puedes venderla, ni cobrar por instalarla, alojarla, mantenerla u ofrecerla como servicio a terceros.

Por esa última condición no es una licencia "de código abierto" en sentido estricto (según la definición de la OSI), aunque el código es público y se puede modificar. Este resumen es orientativo; lo que vale es el texto del fichero [LICENSE](LICENSE).
