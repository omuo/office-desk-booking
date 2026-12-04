# Cómo contribuir · How to contribute

**Español** · [English](#english)

¡Gracias por querer ayudar! Cualquier aportación cuenta: avisar de un error, proponer una idea, mejorar la documentación, traducir o programar.

## Antes de empezar

- Lee el [código de conducta](CODE_OF_CONDUCT.md). Esperamos un trato respetuoso de todos.
- Busca en las [incidencias](../../issues) por si alguien ya ha informado de lo mismo.
- Para cambios grandes, **abre primero una incidencia** y comenta la idea. Así evitamos que trabajes en algo que no encaje.
- Los fallos de seguridad no se cuentan en público: mira [SECURITY.md](SECURITY.md).

## Informar de un error

Abre una incidencia con la plantilla **"Informar de un error"** e incluye:

- Qué hiciste, qué esperabas y qué pasó.
- Navegador y dispositivo (sobre todo si es en el móvil).
- Capturas de pantalla si ayudan. **Borra datos personales** (nombres, correos) antes de subirlas.

## Proponer una mejora

Usa la plantilla **"Proponer una mejora"**. Cuenta qué problema resuelve y para quién, más que cómo implementarlo.

## Enviar código (pull request)

1. Haz un *fork* del repositorio y crea una rama desde `main` con un nombre descriptivo, por ejemplo `arregla-checkin-movil`.
2. Prepara el entorno siguiendo [README.es.md](README.es.md#probarla-en-tu-ordenador).
3. Haz el cambio. Procura que sea **pequeño y centrado en una sola cosa**.
4. Añade o ajusta las pruebas en `tests/Feature` y comprueba que todo pasa:

   ```bash
   php artisan test
   ```

5. Si tocas CSS o JavaScript, ejecuta `npm run build` e incluye los ficheros generados en `public/build` (el despliegue no compila el front).
6. Abre el *pull request* rellenando la plantilla. Explica el porqué del cambio y, si cambia algo visible, añade capturas.

### Normas de estilo

- PHP: sigue el estilo de Laravel (PSR-12). Puedes usar `vendor/bin/pint` para formatear.
- Los textos para el usuario se escriben **en español** dentro de `__('...')` (o `t('...')` en JavaScript), con un tono claro y cercano. Añade su traducción al inglés en `lang/en.json` (o `lang/js/en.json`). Una prueba comprueba que los marcadores como `:name` coinciden.
- Los comentarios del código pueden ir en español o en inglés.
- Mensajes de *commit* breves, en imperativo: "Corrige el check-in en Safari", "Add English translation".
- **Nunca** subas ficheros `.env`, contraseñas, claves ni datos reales de personas u oficinas. El plano incluido debe seguir siendo de ejemplo.

### Revisión

Un mantenedor revisará el *pull request*. Puede pedirte cambios: es normal y forma parte del proceso. Cuando esté aprobado y las pruebas pasen, se fusionará.

Al contribuir aceptas que tu aportación se publique bajo la [licencia del proyecto](LICENSE) y concedes además al mantenedor ([@omuo](https://github.com/omuo)) permiso para usarla, modificarla y redistribuirla en otras versiones del proyecto, incluidas versiones privadas.

---

<a id="english"></a>

## English

Thanks for wanting to help! Every contribution counts: reporting bugs, suggesting ideas, improving docs, translating or writing code.

### Before you start

- Read the [Code of Conduct](CODE_OF_CONDUCT.md). We expect everyone to be respectful.
- Search the [issues](../../issues) in case someone already reported the same thing.
- For larger changes, **open an issue first** to discuss the idea, so you don't spend time on something that may not fit.
- Security problems must not be reported publicly: see [SECURITY.md](SECURITY.md).

### Reporting a bug

Open an issue using the **"Bug report"** template and include:

- What you did, what you expected and what happened.
- Browser and device (especially on mobile).
- Screenshots if they help. **Remove personal data** (names, emails) first.

### Suggesting a feature

Use the **"Feature request"** template. Focus on the problem it solves and for whom, rather than how to implement it.

### Submitting code (pull requests)

1. Fork the repository and create a branch from `main` with a descriptive name, e.g. `fix-mobile-checkin`.
2. Set up your environment following the [README](README.md#run-it-locally).
3. Make your change. Keep it **small and focused on one thing**.
4. Add or update tests in `tests/Feature` and make sure everything passes:

   ```bash
   php artisan test
   ```

5. If you change CSS or JavaScript, run `npm run build` and commit the generated files in `public/build` (deployments don't build the front end).
6. Open the pull request and fill in the template. Explain why the change is needed and add screenshots if anything visible changes.

### Style

- PHP: follow Laravel's style (PSR-12). You can run `vendor/bin/pint` to format.
- User-facing text is written **in Spanish** inside `__('...')` (or `t('...')` in JavaScript), in a clear, friendly tone. Add the English translation to `lang/en.json` (or `lang/js/en.json`). A test checks that placeholders such as `:name` match.
- Code comments may be in Spanish or English.
- Short, imperative commit messages: "Fix check-in on Safari", "Añade traducción al inglés".
- **Never** commit `.env` files, passwords, keys or real data about people or offices. The bundled floor plan must stay a sample.

### Review

A maintainer will review your pull request and may ask for changes; that's a normal part of the process. Once it's approved and tests pass, it will be merged.

By contributing, you agree that your contribution is released under the [project's license](LICENSE), and you also grant the maintainer ([@omuo](https://github.com/omuo)) permission to use, modify and redistribute it in other versions of the project, including private ones.
