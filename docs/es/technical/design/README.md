---
id: DES
status: draft
origin: code
sourceOfTruth: code
---

# Diseño

## Arquitectura

Delegate Account es un plugin local de Moodle con tres capas:

- **Puntos de entrada**: funciones de servicio web (`classes/external/`), páginas (`pages/`), tres hooks (`after_config`, `extend_user_menu` y `before_top_of_body`) y un observador de los cambios de roles y de las cuentas eliminadas.
- **Servicios**: clases estáticas en `classes/`. `manager` guarda las reglas de las delegaciones, `session_capabilities` guarda y aplica las excepciones, `notification_manager` envía mensajes `permission` asigna a cada acción su capacidad, `listing` lee las listas página a página y `environment` indica si las tablas del plugin están listas, para que el sitio siga cargando mientras hay una actualización pendiente.
- **Persistencia**: tres tablas: `local_delegateaccount` (las delegaciones), `local_delegateaccount_caps` (las excepciones) y `local_delegateaccount_sess` (las sesiones abiertas, para que una revocación las cierre al instante).

Dos decisiones dan forma al diseño. La primera: el acceso se **reevalúa en cada petición** mediante un hook, de modo que una delegación revocada cierra sus sesiones sin ninguna tarea en segundo plano. La segunda: los permisos de sesión se **aplican a los datos de acceso de la sesión**, no se guardan en roles, así que se pueden cambiar con sesiones abiertas y nunca dejan un rol olvidado.

## Clases de diseño

![Clases de diseño](./class-diagram.svg)

## Componentes

![Componentes](./components/components.svg)

El plugin se apoya en cinco partes de Moodle: el acceso como otro usuario, el sistema de capacidades, el registro de eventos, la mensajería y la base de datos. No añade ninguna tabla a ellas ni cambia el núcleo.

## Listas

Cada lista (los usuarios autorizados, las delegaciones, las cuentas de una persona y la actividad de una delegación) se dibuja igual, como pide el sistema de diseño de Didactika:

| Qué | Cómo | Código |
| --- | --- | --- |
| Altura | El recuadro de cada tabla ocupa lo que le deja la ventana desde donde empieza, menos su paginador, y nunca menos de 18 rem, sea cual sea su contenido; las filas se desplazan dentro, bajo un encabezado siempre a la vista. En un teléfono, el recuadro es tan alto como sus filas y se desplaza la página. | `scss/_tables.scss`, `js/esm/src/hooks/useFitHeight.ts` |
| Líneas | El recuadro conserva siempre el espacio de su barra de desplazamiento, así las columnas no se mueven cuando las filas lo superan, y la última fila conserva su línea. | `scss/_tables.scss` |
| Columnas | Cada columna indica qué contiene (un nombre, un estado, una fecha, las acciones) y toma el ancho de ese tipo, desde el primer momento y mientras cargan las filas. | `scss/_tables.scss` |
| Paginador | Filas por página ofrece los tamaños menores que la lista y el primero que la muestra entera. | `js/esm/src/components/Pager.tsx` |
| Desplazamiento lateral | Cuando las columnas no caben, la casilla y la primera columna siguen a la vista mientras las demás se desplazan. | `scss/_tables.scss` |
| Acciones de fila | Todas las filas dibujan los mismos botones. Los que no se pueden usar, por el estado de la delegación o por los permisos de la persona, están desactivados, en gris y sin tooltip. | `js/esm/src/components/DelegationsTable.tsx` |
| Tooltips | Un solo listener muestra los títulos de la página en el tooltip del tema. Un texto que se lee entero no lo tiene. | `js/esm/src/common/tips.ts` |

## Modelo de datos

![Modelo de datos](./data-model/data-model.svg)

## Realizaciones de los casos de uso

| ID | Caso de uso | Secuencia |
| --- | --- | --- |
| UC-001 | [Crear delegaciones](./use-cases/createDelegations/README.md) | [secuencia](./use-cases/createDelegations/sequence.svg) |
| UC-002 | [Abrir una cuenta delegada](./use-cases/openDelegatedAccount/README.md) | [secuencia](./use-cases/openDelegatedAccount/sequence.svg) |
| UC-003 | [Editar los permisos de sesión](./use-cases/editSessionPermissions/README.md) | [secuencia](./use-cases/editSessionPermissions/sequence.svg) |
| UC-004 | [Revocar delegaciones](./use-cases/revokeDelegations/README.md) | [secuencia](./use-cases/revokeDelegations/sequence.svg) |
| UC-005 | [Revisar la actividad delegada](./use-cases/reviewActivity/README.md) | [secuencia](./use-cases/reviewActivity/sequence.svg) |
