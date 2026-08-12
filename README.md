# FreePBX: campo "Context" como desplegable

Convierte el campo **Context** (pestaña *Advanced* al editar una extensión,
dispositivo o usuario) de un cuadro de texto a un `<select>` con 4 opciones
personalizadas.

Hay dos formas de hacerlo. **Se recomienda la Opción A** porque no toca
ningún archivo de FreePBX y, por tanto, sobrevive a cualquier actualización
sin hacer nada más.

---

## Opción A (recomendada): módulo `contextselect`

Es un mini-módulo que usa el sistema de hooks GUI del BMO de FreePBX
(`myGuiHooks()` / `doGuiHook()`). Sustituye el textbox `devinfo_context` por
un `gui_selectbox` en memoria, justo antes de renderizar la página. Los
módulos propios viven en `admin/modules/` y **nunca se tocan** al actualizar
otros módulos.

### Instalación

```bash
# 1. En el servidor FreePBX, clonar el repo y copiar el módulo
git clone https://github.com/TU-USUARIO/freepbx-context-select.git /usr/local/src/freepbx-context-select
cp -r /usr/local/src/freepbx-context-select/contextselect /var/www/html/admin/modules/

# 2. Permisos e instalación
fwconsole chown
fwconsole ma install contextselect
```

No hace falta "Apply Config": el cambio es solo de interfaz y se ve al
recargar la página de la extensión.

### Personalizar las 4 opciones

Edita el array `$contextOptions` al principio de
`contextselect/Contextselect.class.php`:

```php
private $contextOptions = array(
    'from-internal',
    'from-pstn',
    'mi-contexto-1',
    'mi-contexto-2',
);
```

El cambio se aplica en la siguiente carga de página (sin reload ni nada más).

### Detalles

- Funciona en `extensions`, `devices` y `users`.
- Si una extensión ya tiene un contexto que **no** está en la lista, ese valor
  se añade automáticamente como primera opción del desplegable, para que no se
  pierda al guardar.
- Es *fail-safe*: si una futura versión de FreePBX cambiara la estructura
  interna, el campo simplemente volvería a ser un textbox, sin romper nada.
- Para quitarlo: `fwconsole ma uninstall contextselect` y listo, sin restos.
- Al ser un módulo local sin firma GPG, es posible que aparezca el aviso
  amarillo de "Unsigned Module(s)" en Module Admin. Es cosmético y esperado
  en módulos propios.

---

## Opción B (alternativa): parche directo al core

Si prefieres el parche clásico, `opcion-parche/aplicar-parche.php` modifica
una sola línea del driver SIP del core
(`functions.inc/drivers/Sip.class.php`, del que heredan chan_sip y
chan_pjsip), añadiendo la clave `'select'` que el propio renderizador de
FreePBX ya soporta.

```bash
php aplicar-parche.php           # aplica (idempotente)
php aplicar-parche.php --check   # comprueba si está aplicado
php aplicar-parche.php --revert  # revierte
```

Las 4 opciones se editan en el array `$OPCIONES` del propio script.

**Importante:** al actualizar el módulo *core* (`fwconsole ma upgrade core`,
`upgradeall`, etc.) el archivo se sobrescribe y el parche desaparece. Para
conservarlo sin esfuerzo, deja el script en cron:

```cron
*/5 * * * * root php /root/freepbx-context-select/aplicar-parche.php >/dev/null 2>&1
```

Así, tras cada actualización, el parche se re-aplica solo a los pocos minutos.

---

## Verificación

1. *Applications → Extensions → editar una extensión*.
2. Pestaña **Advanced**, sección *Device Options*.
3. El campo **Context** ahora es un desplegable con tus 4 opciones.

Probado contra el código de FreePBX 17 (el mecanismo es el mismo en 14–16).
