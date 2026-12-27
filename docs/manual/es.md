---
title: "Hermaily: el manual"
plugin_version: 1.0.2
language: es
translation: en.md
---

# Hermaily: el manual

WordPress envía mucho correo: restablecimientos de contraseña, avisos de usuarios nuevos, pedidos de WooCommerce, mensajes de formularios de contacto, avisos de comentarios. De serie se lo pasa todo a la función `mail()` de PHP, lo que en la mayoría de los alojamientos significa que el mensaje sale de un servidor compartido sin reputación, y buena parte acaba en la carpeta de spam o no llega nunca. El remedio habitual es un plugin SMTP, pero muchos alojamientos bloquean los puertos SMTP (587 y 465).

Este plugin va por otro camino. Recoge todos los mensajes que pasan por `wp_mail()` y los envía con la API de [Hermaily](https://hermaily.com), por HTTPS. El puerto 443, el que usa cualquier página web, no lo bloquea nadie, así que funciona en cualquier alojamiento. Hermaily es un servicio de correo alojado en la Unión Europea.

No hay mucho que configurar: pegas una clave de API y listo. El resto del manual explica para qué sirve cada ajuste, qué significan los avisos de la página de ajustes, cómo leer el registro y qué hacer cuando algo no llega.

He escrito este manual para la versión 1.0.2. Las capturas salen de una web de ejemplo, Obrador del Norte, una pequeña panadería que acepta pedidos por internet. Su dominio de correo es example.com, y ninguna de las direcciones que aparecen es real.

## Índice

1. [Instalación](#instalación)
2. [Antes de empezar: una cuenta de Hermaily y una clave de API](#antes-de-empezar-una-cuenta-de-hermaily-y-una-clave-de-api)
3. [La página de ajustes](#la-página-de-ajustes)
4. [Los ajustes, uno por uno](#los-ajustes-uno-por-uno)
5. [La clave en wp-config.php](#la-clave-en-wp-configphp)
6. [Avisos de la página de ajustes](#avisos-de-la-página-de-ajustes)
7. [Enviar un correo de prueba](#enviar-un-correo-de-prueba)
8. [Qué pasa por Hermaily](#qué-pasa-por-hermaily)
9. [Cuando un mensaje no se puede enviar](#cuando-un-mensaje-no-se-puede-enviar)
10. [El registro](#el-registro)
11. [Un mensaje en detalle](#un-mensaje-en-detalle)
12. [La pestaña Más plugins](#la-pestaña-más-plugins)
13. [Multisitio](#multisitio)
14. [Desactivar y borrar el plugin](#desactivar-y-borrar-el-plugin)
15. [Privacidad: qué se envía y qué se guarda](#privacidad-qué-se-envía-y-qué-se-guarda)
16. [Problemas y preguntas frecuentes](#problemas-y-preguntas-frecuentes)
17. [Para desarrolladores](#para-desarrolladores)

## Instalación

Necesitas WordPress 6.2 o posterior y PHP 7.4 o posterior. Nada más: ni puertos SMTP ni extensiones de PHP aparte de las que ya usa WordPress.

- **Desde WordPress.org**: en el escritorio de WordPress, ve a **Plugins → Añadir nuevo plugin**, busca «Hermaily» y pulsa **Instalar ahora** y luego **Activar**.
- **Desde GitHub**: descarga [hermaily.zip](https://github.com/davefx/hermaily-for-wordpress/releases/latest/download/hermaily.zip), que siempre es la última versión, y súbelo en **Plugins → Añadir nuevo plugin → Subir plugin**.

Una vez activo, la fila del plugin en **Plugins** tiene un enlace **Ajustes** que lleva directamente a su página.

![La fila del plugin en la lista de plugins, con su enlace Ajustes](images/es/plugins-row.png)

Activar el plugin no cambia nada por sí solo: hasta que guardes una clave de API, WordPress sigue enviando el correo como siempre.

## Antes de empezar: una cuenta de Hermaily y una clave de API

El plugin envía a través de tu propia cuenta de Hermaily, con los límites de tu plan, así que necesitas una. Los pasos en Hermaily son:

1. **Crea una cuenta** en [hermaily.com](https://hermaily.com). Puede que las cuentas nuevas tengan que aprobarse antes de poder enviar; el plugin te avisa si la tuya sigue pendiente (consulta [Avisos de la página de ajustes](#avisos-de-la-página-de-ajustes)).
2. **Añade y verifica tu dominio**, el dominio desde el que saldrá el correo de tu web (`example.com` en el ejemplo). Hermaily te da unos registros DNS que tienes que añadir en tu proveedor de dominio; cuando están en su sitio, el dominio aparece como verificado. Hasta entonces, Hermaily no envía desde él.
3. **Crea una clave de API** en la [página de claves de API de tu panel de Hermaily](https://app.hermaily.com/api-keys). Las claves empiezan por `hm_`. Elige una clave **transaccional**: las de difusión son para boletines y no sirven para el correo que envía WordPress.

Dos detalles de las claves que explican casi todos los avisos que puedas ver después:

- **Cada clave pertenece a un dominio.** Todo mensaje enviado con ella tiene que salir de una dirección de ese dominio o de uno de sus subdominios (`pedidos@example.com` o `no-responder@tienda.example.com`, pero no `alguien@gmail.com`).
- **La clave es una contraseña.** Quien la tenga puede enviar correo en tu nombre. No la pegues en foros de soporte ni en capturas de pantalla.

## La página de ajustes

Todo está en **Ajustes → Hermaily**. La página tiene tres pestañas: **Ajustes**, **Registro** y **Más plugins**.

En una instalación nueva, la pestaña Ajustes te dice qué hacer: crear una clave y pegarla en el primer campo.

![La página de ajustes antes de guardar una clave de API](images/es/settings-no-key.png)

Pega la clave, pulsa **Guardar cambios** y, desde ese momento, todo el correo que envíe WordPress sale por Hermaily. Si dejaste vacío el remitente por defecto, el plugin pregunta a Hermaily a qué dominio pertenece la clave y propone un remitente de ese dominio (`wordpress@` seguido del dominio); luego puedes cambiarlo.

Esta es la misma página ya configurada. Debajo de la clave, el plugin muestra el dominio desde el que envía la clave y si está verificado:

![La página de ajustes con la clave guardada, el dominio verificado y el remitente por defecto](images/es/settings.png)

## Los ajustes, uno por uno

| Ajuste | Para qué sirve | Valor inicial |
|---|---|---|
| Clave de API | Tu clave de Hermaily. Sin clave, el plugin no hace nada y WordPress envía el correo por su cuenta. | Vacía |
| Correo del remitente por defecto | La dirección que se usa cuando un mensaje no dice quién lo envía. | Vacío (se propone al guardar una clave) |
| Nombre del remitente por defecto | El nombre que aparece junto a esa dirección. | Vacío |
| Forzar remitente | Envía todos los mensajes desde el remitente por defecto, pida el mensaje la dirección que pida. | Desactivado |
| Conservar el registro durante | Cuántos días guarda el registro cada mensaje, de 0 a 365. Con 0 se desactiva. | 30 días |

### Clave de API

Es un campo de contraseña, y la clave guardada nunca se vuelve a escribir en la página: una vez guardada, el campo queda vacío y dice «Guardada. Pega una clave nueva para sustituirla.». Para cambiarla, pega la nueva y guarda. Si guardas con el campo vacío, se queda la clave anterior.

Para dejar de usar Hermaily sin desactivar el plugin, marca **Borrar la clave guardada** y guarda. WordPress vuelve a enviar el correo por su cuenta.

### Correo y nombre del remitente por defecto

WordPress y sus plugins no siempre dicen quién envía un mensaje. Cuando no lo dicen, WordPress usaría `wordpress@` seguido del dominio de tu web, con el nombre «WordPress». El remitente por defecto sustituye a los dos.

La dirección tiene que ser del dominio de la clave, o Hermaily rechazará los mensajes. La página te avisa si no lo es (consulta [Avisos de la página de ajustes](#avisos-de-la-página-de-ajustes)). Si dejas el nombre vacío, los mensajes salen como «WordPress», así que merece la pena poner el nombre de tu web.

Los mensajes que sí dicen quién los envía (un correo de pedido de WooCommerce, por ejemplo) conservan su remitente, salvo que actives **Forzar remitente**. Los filtros de WordPress `wp_mail_from` y `wp_mail_from_name` se siguen aplicando, igual que sin el plugin.

### Forzar remitente

Algunos plugins envían correo «desde» una dirección que no es tuya. El caso típico es el formulario de contacto que te manda el mensaje del visitante como si lo hubiera escrito él: desde `visitante@example.net`. Hermaily no lo envía, porque esa dirección no es de tu dominio.

Con **Forzar remitente** activado, todos los mensajes salen desde el remitente por defecto. La dirección que pedía el mensaje no se pierde: pasa a ser el **Reply-To** (la dirección de respuesta), así que, cuando pulsas Responder, tu respuesta le sigue llegando al visitante. Si el mensaje ya traía su propio Reply-To, se respeta ese.

Solo cambia los mensajes cuyo remitente es distinto del remitente por defecto, y solo si has rellenado el correo del remitente por defecto.

### Conservar el registro durante

El [registro](#el-registro) guarda una fila por mensaje: fecha, destinatarios, asunto y estado, nunca el contenido. Las filas con más días de los indicados se borran una vez al día. Con 0 se desactiva: no se anota nada, y lo que hubiera se borra en la limpieza diaria siguiente.

## La clave en wp-config.php

Si prefieres no guardar la clave en la base de datos (porque copias la misma base de datos a varios entornos, o porque gestionas los secretos fuera de WordPress), defínela en `wp-config.php`, encima de la línea que dice «¡Eso es todo, deja de editar!»:

```php
define( 'HERMAILY_API_KEY', 'hm_tu_clave_aqui' );
```

La constante manda sobre cualquier clave guardada en los ajustes. El campo de la página queda bloqueado y dice de dónde sale la clave:

![El campo de la clave de API cuando la clave está definida en wp-config.php](images/es/settings-constant.png)

Para volver a usar el campo, quita la línea de `wp-config.php`.

## Avisos de la página de ajustes

Cada vez que abres la página de ajustes (como mucho una vez al día; tras un error, otra vez a los diez minutos), el plugin pregunta a Hermaily a qué dominio pertenece la clave y si puede enviar. Si algo va a impedir que salga tu correo, la página lo dice arriba. Estos son los avisos que puedes ver y qué hacer con cada uno.

| Aviso | Qué significa | Qué hacer |
|---|---|---|
| El dominio aún no está verificado | Hermaily no envía desde un dominio hasta que sus registros DNS están en su sitio. | Añade en tu proveedor de dominio los registros que te dio Hermaily y espera a que los compruebe. |
| La cuenta está pendiente de aprobación | Las cuentas nuevas se revisan antes de poder enviar. | Esperar. Mientras tanto puedes dejarlo todo configurado. |
| La cuenta está en pausa, suspendida o cerrada | Hermaily ha dejado de enviar para esta cuenta. | Revisa tu panel de Hermaily o escribe a su soporte. |
| La clave solo puede enviar por el flujo de difusión | Es una clave para boletines. | Crea una clave transaccional y pégala en su lugar. |
| El remitente por defecto no es del dominio de la clave | Hermaily rechazará todos los mensajes que salgan de esa dirección. | Cambia el remitente por defecto, o activa Forzar remitente. |
| Hermaily no acepta esta clave de API | La clave está mal, incompleta o se revocó. | Cópiala otra vez del panel, o crea una nueva. |

Así se ve un dominio que aún no está verificado. La línea de debajo de la clave también dice «aún sin verificar»:

![El aviso de un dominio que aún no está verificado](images/es/warning-unverified.png)

Una cuenta que Hermaily todavía no ha aprobado:

![El aviso de una cuenta pendiente de aprobación](images/es/warning-pending.png)

Una clave de difusión, que no sirve para el correo de WordPress:

![El aviso de una clave que solo puede enviar boletines](images/es/warning-broadcast.png)

Un remitente por defecto que no es del dominio de la clave (aquí, `example.net` con una clave de `example.com`):

![El aviso de un remitente por defecto que no es del dominio de la clave](images/es/warning-sender.png)

Y una clave que Hermaily no acepta:

![El error de una clave de API que Hermaily no acepta](images/es/error-key.png)

Si no se puede contactar con Hermaily, la página muestra el error que ha recibido y vuelve a intentarlo a los diez minutos. Ninguna de estas comprobaciones te impide guardar los ajustes.

## Enviar un correo de prueba

Debajo de los ajustes está **Enviar un correo de prueba**. Viene rellenado con tu propia dirección; cámbiala si quieres y pulsa **Enviar correo de prueba**. El botón está desactivado mientras no haya clave.

Si Hermaily acepta el mensaje, la página muestra el identificador que le ha dado. Aceptado significa que Hermaily lo tiene y lo va a entregar; si de verdad ha llegado lo verás en el [registro](#el-registro) unos segundos después.

![Hermaily ha aceptado el correo de prueba](images/es/test-sent.png)

Si Hermaily lo rechaza, la página muestra la explicación de Hermaily. Aquí, el remitente no era del dominio de la clave y Forzar remitente estaba desactivado:

![Hermaily ha rechazado el correo de prueba, con su explicación](images/es/test-failed.png)

Hay una tercera respuesta posible: «El correo de prueba se ha enviado, pero no a través de Hermaily: otro plugin se está encargando de wp_mail()». Significa que otro plugin (normalmente uno de SMTP o de envío de correo) ha recogido el mensaje antes que este. Desactiva el otro plugin: dos plugins encargándose del mismo correo nunca es buena idea.

## Qué pasa por Hermaily

Todo lo que WordPress, el tema y los plugins envían con `wp_mail()`, que es casi todo: los mensajes del propio WordPress, WooCommerce, formularios de contacto, plugins de socios, avisos de copias de seguridad... El plugin lee cada mensaje igual que lo hace `wp_mail()`, así que todo esto funciona como esperas:

- destinatarios en Para, CC y CCO, y la dirección de respuesta (Reply-To);
- mensajes de texto y HTML (la cabecera `Content-Type` y el filtro `wp_mail_content_type`);
- adjuntos, con sus nombres de archivo;
- las cabeceras adicionales que añaden los plugins;
- los ganchos de WordPress `wp_mail_from`, `wp_mail_from_name`, `wp_mail_content_type`, `wp_mail_succeeded` y `wp_mail_failed`.

Hay algunas diferencias:

- **Como mucho 50 destinatarios por mensaje**, contando Para, CC y CCO juntos. Un mensaje con más no se envía, y el registro dice por qué.
- **Los mensajes que ya vienen montados como MIME multiparte** (una cabecera `Content-Type` con su propio `boundary`) se dejan a WordPress, que los envía como siempre. Muy pocos plugins hacen esto.
- **El correo que no pasa por `wp_mail()`**, el de un plugin que habla directamente con su propio servidor de correo, no sale por Hermaily. También es raro.

## Cuando un mensaje no se puede enviar

Si Hermaily rechaza un mensaje, o no se puede contactar con él, el mensaje **no** se envía: el plugin no recurre a la función `mail()` de PHP ni a ninguna otra forma de envío. En su lugar, avisa a quien pueda estar escuchando:

- `wp_mail()` devuelve `false`, igual que cuando falla un envío sin el plugin, así que el plugin que envió el mensaje puede enterarse;
- se dispara la acción `wp_mail_failed` con la explicación de Hermaily, así que los plugins de registro la anotan;
- el registro añade una fila con el estado **No enviado** y el motivo.

Solo cuando no hay ninguna clave envía WordPress por su cuenta.

## El registro

La pestaña **Registro** muestra los mensajes de los últimos días, del más reciente al más antiguo, de 20 en 20:

![El registro: fecha, destinatarios, asunto y estado de cada mensaje](images/es/log.png)

| Columna | Qué muestra |
|---|---|
| Fecha | Cuándo se envió el mensaje, en la zona horaria de tu web. Púlsala para abrir el mensaje. |
| Para | Todos los destinatarios: Para, CC y CCO. |
| Asunto | El asunto del mensaje. |
| Estado | Lo último que dijo Hermaily del mensaje, y el error si no se envió. |

Los estados no van en directo: cada uno es lo que dijo Hermaily la última vez que el plugin le preguntó. **Actualizar estados** vuelve a preguntar por los mensajes de la página cuyo estado aún puede cambiar (un mensaje entregado todavía puede acabar marcado como spam, por ejemplo; uno rebotado ya no cambia). Abrir un mensaje también pregunta por su estado actual.

Estos son los estados que puedes encontrar:

| Estado | Qué significa |
|---|---|
| En cola | Hermaily ha aceptado el mensaje y está a punto de enviarlo. |
| Enviándose | Hermaily se lo está pasando al servidor del destinatario. |
| Enviado | El servidor del destinatario lo ha recogido; la entrega aún no está confirmada. |
| Aplazado, reintentando | El servidor del destinatario ha pedido que se intente más tarde (un buzón lleno, un servidor ocupado). Hermaily sigue intentándolo. |
| Entregado | El servidor del destinatario lo ha confirmado. |
| Retenido para revisión | Hermaily lo retiene para revisarlo antes de enviarlo. |
| Suprimido | No se ha enviado porque la dirección está en tu lista de supresión (rebotó antes o se quejó). |
| Rechazado | Hermaily se ha negado a enviarlo. |
| Fallido | Hermaily no ha podido entregarlo después de intentarlo. |
| Rebotado | El servidor del destinatario lo ha rechazado, normalmente porque la dirección no existe. |
| Marcado como spam | Se entregó, y el destinatario lo ha marcado como spam. |
| No enviado | No llegó a Hermaily: el plugin muestra el motivo debajo del estado. |

En el registro de ejemplo hay un poco de todo: el correo de prueba recién enviado, aún en cola; correos de pedidos entregados, una confirmación de pedido que rebotó, un boletín que una clienta marcó como spam, un mensaje del formulario de contacto que no se envió (antes de activar Forzar remitente) y un correo que sigue esperando a un buzón lleno.

## Un mensaje en detalle

Pulsa la fecha de un mensaje para abrirlo. El plugin pregunta a Hermaily por su estado actual y muestra todos los eventos que Hermaily ha anotado: cuándo se envió, cuándo se entregó y, si tu cuenta de Hermaily los registra, cuándo se abrió o se pulsó un enlace.

![Un correo para restablecer la contraseña: enviado, entregado, abierto y con un clic](images/es/log-message.png)

Cuando algo va mal, los eventos dicen qué. Esta confirmación de pedido rebotó: el servidor del destinatario respondió que la dirección no existe.

![Una confirmación de pedido que rebotó, con la respuesta del servidor del destinatario](images/es/log-bounced.png)

| Evento | Qué ha pasado |
|---|---|
| Enviado | Hermaily pasó el mensaje al servidor del destinatario. |
| Entregado | El servidor del destinatario lo aceptó. |
| Retrasado | El servidor del destinatario pidió que se intentara más tarde. |
| Rebote | El servidor del destinatario lo rechazó. |
| Queja | El destinatario lo marcó como spam. |
| Rechazado | Hermaily se negó a enviarlo. |
| Abierto | El destinatario lo abrió (solo si el seguimiento de aperturas está activado en Hermaily). |
| Clic | El destinatario pulsó un enlace (solo si el seguimiento de clics está activado en Hermaily). |
| Error al componer | Hermaily no pudo montar el mensaje. |
| Baja | El destinatario se dio de baja. |

La columna **Detalles** muestra los datos adicionales que Hermaily anotó con el evento, como la respuesta del servidor en una entrega o un rebote. Esos datos los escriben los servidores de correo y llegan en inglés. Un mensaje con el estado No enviado nunca llegó a Hermaily, así que no tiene identificador de Hermaily ni eventos: su fila muestra el error.

## La pestaña Más plugins

La tercera pestaña muestra mis otros plugins de WordPress, por si alguno te resulta útil. La lista viene con el plugin: no se descarga nada para mostrarla. Solo los iconos de los plugins los carga tu navegador desde WordPress.org, igual que hace el instalador de plugins del propio WordPress.

![La pestaña Más plugins](images/es/more-plugins.png)

## Multisitio

En una red multisitio cada web tiene sus propios ajustes y su propio registro, así que cada una puede usar su propia clave y su propio dominio. Una clave definida en `wp-config.php` con `HERMAILY_API_KEY` vale para todas las webs de la red a la vez.

## Desactivar y borrar el plugin

- **Desactivarlo** deja de enviar por Hermaily en el acto: WordPress vuelve a enviar el correo por su cuenta. Los ajustes y el registro se conservan, por si lo vuelves a activar.
- **Borrarlo** desde **Plugins** borra también sus ajustes y su registro, en todas las webs de la red. Tu cuenta de Hermaily y su propio historial de mensajes no se ven afectados.

## Privacidad: qué se envía y qué se guarda

**Se envía a Hermaily**, y solo cuando has puesto una clave:

- cada correo que envía WordPress: remitente, destinatarios, asunto, contenido, cabeceras adicionales y adjuntos;
- cuando un administrador abre la página de ajustes (como mucho una vez al día), la clave, para saber a qué dominio pertenece;
- cuando un administrador abre un mensaje del registro o actualiza el registro, la clave y los identificadores de Hermaily de esos mensajes, para conocer su estado.

**Lo guarda el plugin**, en la base de datos de tu WordPress: sus ajustes y el registro (fecha, destinatarios, asunto, identificador de Hermaily, estado y el error, si lo hay). El contenido de los mensajes no se guarda nunca. Hermaily conserva los mensajes durante el periodo de historial de tu plan; consulta su [política de privacidad](https://hermaily.com/es/privacidad/) y sus [condiciones](https://app.hermaily.com/legal/terms).

La pestaña Más plugins no envía nada; el navegador carga los iconos desde WordPress.org.

## Problemas y preguntas frecuentes

**El correo de prueba dice que se aceptó, pero no ha llegado.**
Abre el registro y mira su estado. Entregado significa que el servidor del destinatario lo tiene: revisa la carpeta de spam. Aplazado significa que el servidor del destinatario ha pedido esperar. Rebotado muestra el motivo del servidor en los eventos del mensaje.

**Hermaily rechaza mis mensajes con «forbidden».**
El remitente no es del dominio de la clave. Pon un remitente por defecto de ese dominio y activa Forzar remitente si algún plugin envía desde otras direcciones.

**Los mensajes de mi formulario de contacto se rechazan.**
El formulario envía «desde» la dirección del visitante. Activa Forzar remitente: los mensajes saldrán desde tu remitente por defecto y, al responder, la respuesta seguirá llegando al visitante.

**¿Tengo que mantener mi antiguo plugin SMTP?**
No, y es mejor que no. Desactívalo: con dos plugins encargándose de `wp_mail()`, solo uno de ellos envía, y puede que no sea el que esperas.

**¿Qué pasa si borro la clave?**
WordPress vuelve a enviar el correo por su cuenta, como antes de instalar el plugin.

**¿Qué pasa si Hermaily está caído?**
Los mensajes enviados mientras no se puede contactar con él no se envían, y el registro anota cada uno como No enviado, con el motivo. No se reintentan después. Los mensajes que Hermaily ya ha aceptado son cosa suya, y los reintenta él.

**El registro está vacío.**
O todavía no se ha enviado nada, o **Conservar el registro durante** está a 0 (la pestaña Registro lo dice).

**La línea del dominio dice «aún sin verificar», pero ya he añadido los registros DNS.**
Los cambios de DNS tardan en propagarse, y Hermaily los comprueba de vez en cuando. Cuando Hermaily vea el dominio como verificado, el aviso desaparecerá la próxima vez que pregunte el plugin, que lo hace como mucho una vez al día. Esa línea no retiene ningún mensaje: lo que cuenta es lo que diga Hermaily cuando recibe cada uno.

**¿Funciona con WooCommerce?**
Sí. WooCommerce envía sus correos con `wp_mail()`, así que todos los correos de pedidos salen por Hermaily, con sus adjuntos.

**¿Se guarda el contenido de mis correos?**
Este plugin no lo guarda. Consulta [Privacidad](#privacidad-qué-se-envía-y-qué-se-guarda).

**¿Otra cosa?**
Pregunta en el [foro de soporte](https://wordpress.org/support/plugin/hermaily/). Allí respondo yo mismo.

## Para desarrolladores

**Añadir una etiqueta o metadatos.** El filtro `hermaily_payload` recibe el cuerpo de la petición justo antes de enviarlo a Hermaily, y los argumentos originales de `wp_mail()`. Úsalo para añadir un `tag` o `metadata`, que agrupan los mensajes en las estadísticas y los webhooks de Hermaily:

```php
add_filter( 'hermaily_payload', function ( $payload, $atts ) {
	$payload['tag'] = 'tienda';
	return $payload;
}, 10, 2 );
```

**Ganchos que respeta.** El plugin se engancha a `pre_wp_mail`, así que actúa dentro de `wp_mail()`: si un filtro `pre_wp_mail` anterior ya ha decidido el resultado, el plugin lo deja estar. Aplica `wp_mail_from`, `wp_mail_from_name` y `wp_mail_content_type` como hace `wp_mail()`, y dispara `wp_mail_succeeded` y `wp_mail_failed` con los mismos datos. La acción `phpmailer_init` no se ejecuta para los mensajes que salen por Hermaily, porque no se usa PHPMailer.

**Dónde se guardan las cosas**, por si las necesitas:

| Nombre | Tipo | Qué guarda |
|---|---|---|
| `hermaily_settings` | Opción | Los ajustes: `api_key`, `from_email`, `from_name`, `force_from`, `log_days`. |
| `hermaily_domain` | Opción | Lo último que dijo Hermaily del dominio de la clave, y hasta cuándo vale. |
| `hermaily_db_version` | Opción | La versión de la tabla del registro. |
| `{prefijo}hermaily_log` | Tabla | El registro. |
| `hermaily_purge_log` | Evento de cron | La limpieza diaria del registro. |
| `HERMAILY_API_KEY` | Constante | La clave, cuando se define en `wp-config.php`. |
