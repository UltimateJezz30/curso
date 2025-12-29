## Objetivo
Ajustar la barra de navegación dentro de `div.nav-wrapper` en `dashboard/recovery.php` para que los `<li>` y sus `<a>` se muestren en una sola fila horizontal, replicando el comportamiento de `EAC.php`.

## Cambios Propuestos (CSS en recovery.php)
1. Forzar orientación horizontal del contenedor:
   - Editar `.nav-links` para usar `display:flex` y `flex-direction:row`.
   - Ubicación: `dashboard/recovery.php` estilo interno (`<style>`), cerca de `*.nav-links*`.

2. Alinear la lista `<ul>` en horizontal y evitar wrapping:
   - En `nav[aria-label="Main Navigation"] ul` establecer:
     - `display:flex`, `flex-direction:row`, `flex-wrap:nowrap`, `align-items:center`, `gap:0.75rem`.
   - Ubicación: reglas `nav[aria-label="Main Navigation"] ul` en `dashboard/recovery.php`.

3. Asegurar cada `<li>` se mantenga como ítem horizontal:
   - En `nav[aria-label="Main Navigation"] ul li` usar `display:inline-flex`, `align-items:center`.
   - Quitar cualquier regla que los haga ocupar ancho completo.

4. Mantener el dropdown en columna, sólo dentro del menú de usuario:
   - Conservar `flex-direction:column` exclusivamente en `.dropdown` (no en `.nav-links` ni en el `<ul>`).
   - Verificar reglas de `.dropdown` para posicionamiento y visibilidad (ya iguales a `EAC.php`).

5. Opcional para estabilidad visual:
   - Añadir `justify-content:flex-start` a `nav[aria-label="Main Navigation"] ul`.
   - Mantener `overflow:visible` en `.nav-bar`.

## Verificación
- Abrir `recovery.php` y pasar el cursor sobre `nav-wrapper`:
  - El logo, el trigger y los links deben quedar en una sola fila.
  - El dropdown del usuario debe seguir desplegándose correctamente.

## Impacto
- Sólo se tocan estilos de `recovery.php`; no se modifican HTML ni lógica.
- Comportamiento igual al de `EAC.php` y consistente con el resto del sitio.

¿Confirmas que aplique estos cambios para arreglar la navegación horizontal en `recovery.php`?