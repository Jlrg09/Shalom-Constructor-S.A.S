<<<<<<< HEAD
# Portal corporativo Shalom Biladi

Proyecto inicial basado en la maqueta corporativa. La página se sirve desde
`index.php`; los estilos y la lógica de interfaz están en `assets/css/` y
`assets/js/`.

## Requisitos

- PHP 7.4 o posterior.
- MySQL 5.7.8 o posterior; extensiones PHP PDO MySQL y Fileinfo habilitadas.
- Composer 2 y la extensión OpenSSL de PHP para instalar y usar el envío SMTP.
- Conexión a Internet para cargar Tailwind CSS y las fuentes de Google usadas
  por la maqueta.

## Ejecutar en local

Instala las dependencias y crea tu archivo de configuración local:

```powershell
composer install
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
```

Completa los datos MySQL y SMTP en `.env` y después inicia el servidor integrado de PHP:

```powershell
php -S 127.0.0.1:8000 router.php
```

Abre <http://127.0.0.1:8000> en el navegador. También puedes usar Apache u otro
servidor configurado para PHP, apuntando la raíz del sitio a esta carpeta.

## Preparar MySQL en Hostinger

1. Crea una base de datos y un usuario MySQL desde hPanel y asígnale permisos
   sobre esa base de datos.
2. Importa `database/schema.sql` desde phpMyAdmin. El esquema crea las tablas
   de vacantes, cotizaciones, postulaciones, proyectos e historial, y carga
   las cuatro vacantes y seis proyectos actuales como datos iniciales.
3. Configura `DB_HOST`, `DB_NAME`, `DB_USER` y `DB_PASSWORD` en `.env` con los
   datos de hPanel. No subas `.env` a Git.
4. Genera un token con `php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"`
   y guárdalo como `API_TOKEN` en `.env`. Configúralo también como secreto en
   el backend externo; nunca lo envíes al navegador.

Las hojas de vida PDF (máximo 5 MB) se guardan como datos binarios en MySQL;
inclúyelas en los respaldos de la base de datos. Una cotización queda guardada
aunque falle su correo SMTP; `notification_status` y el historial registran ese
resultado.

## API para la plataforma externa

El backend externo consume `api.php` por HTTPS usando
`Authorization: Bearer <API_TOKEN>`. No necesita conectarse directamente a
MySQL ni conocer las credenciales de Hostinger. No pongas el token en el
navegador; estas rutas son para llamadas servidor a servidor. Las listas
aceptan `limit` (1–100, predeterminado 50) y `offset` (predeterminado 0).
Las respuestas son JSON e incluyen `total` con la cantidad de registros que
coinciden con la consulta, además de `limit` y `offset`, para que el cliente
pueda construir la paginación. Las listas públicas de vacantes y proyectos
aceptan también filtros `area` y `category`/`status`, respectivamente. No se
habilita CORS; no hace falta para llamadas desde un backend.

| Método y ruta | Acceso | Acción |
|---|---|---|
| `GET api.php?resource=jobs` | Público | Lista vacantes abiertas |
| `GET api.php?resource=jobs` | Token | Lista todas las vacantes |
| `GET api.php?resource=jobs&id=ID` | Token | Consulta una vacante |
| `POST api.php?resource=jobs` | Token | Crea una vacante abierta |
| `PATCH api.php?resource=jobs&id=ID` | Token | Actualiza campos de vacante y/o estado |
| `DELETE api.php?resource=jobs&id=ID` | Token | Cierra la vacante sin borrarla |
| `GET api.php?resource=projects` | Público | Lista proyectos publicados |
| `GET api.php?resource=projects&id=ID` | Token | Consulta un proyecto, incluso archivado |
| `POST api.php?resource=projects` | Token | Crea un proyecto |
| `PATCH api.php?resource=projects&id=ID` | Token | Actualiza campos o restaura/archiva |
| `DELETE api.php?resource=projects&id=ID` | Token | Archiva el proyecto sin borrar su historial |
| `GET api.php?resource=quotes` | Token | Consulta cotizaciones de la web |
| `PATCH api.php?resource=quotes&id=ID` | Token | Actualiza el estado de una cotización |
| `GET api.php?resource=applications` | Token | Consulta postulaciones de la web |
| `PATCH api.php?resource=applications&id=ID` | Token | Actualiza el estado de una postulación |
| `GET api.php?resource=applications&id=ID&attachment=cv` | Token | Descarga el CV PDF |
| `GET api.php?resource=audit&entity_type=project&entity_id=ID` | Token | Consulta trazabilidad |

Las rutas para proyectos leen/escriben la tabla `portfolio_projects`; la web
también la consulta para mostrar los proyectos actuales. El esquema
`database/schema.sql` crea esa tabla y carga los seis proyectos de muestra.
Los proyectos se retiran con borrado lógico (`visibility = archived`) para
conservar auditoría. `DELETE` en vacantes también las cierra, no las elimina.
La página pública vuelve a consultar vacantes y proyectos al entrar a sus
secciones y actualiza cada minuto la vista activa mientras se muestra su
primera página. Cada consulta trae solo una página de resultados; los filtros
se aplican en MySQL antes de paginar.

Las categorías permitidas para vacantes son `Acabados`, `Eléctricas` y
`Limpieza`; los estados son `open` y `closed`. Para proyectos, `category`
admite `Drywall`, `Pintura`, `Eléctricas` o `Limpieza`; `status` admite
`En ejecución` o `Finalizada`. Los campos traducibles de vacantes
(`title`, `requirements`, `contract_type`) y proyectos (`title`, `area`,
`norm`, `short`, `scope`) deben ser objetos con textos no vacíos en `es`,
`en`, `pt` y `fr`.

Ejemplo para crear una vacante:

```http
POST /api.php?resource=jobs
Authorization: Bearer <API_TOKEN>
Content-Type: application/json
```

```json
{
  "area": "Acabados",
  "location": "Santa Marta, Magdalena",
  "title": {"es":"Instalador","en":"Installer","pt":"Instalador","fr":"Installateur"},
  "requirements": {"es":"Experiencia requerida","en":"Experience required","pt":"Experiência necessária","fr":"Expérience requise"},
  "contract_type": {"es":"Término fijo","en":"Fixed-term","pt":"Prazo determinado","fr":"CDD"}
}
```

Ejemplo para crear un proyecto:

```http
POST /api.php?resource=projects
Authorization: Bearer <API_TOKEN>
Content-Type: application/json
```

```json
{
  "category": "Drywall",
  "status": "Finalizada",
  "location": "Santa Marta, Magdalena",
  "area": {"es":"500 m²","en":"500 m²","pt":"500 m²","fr":"500 m²"},
  "norm": {"es":"NTC","en":"NTC","pt":"NTC","fr":"NTC"},
  "year": 2026,
  "title": {"es":"Proyecto nuevo","en":"New project","pt":"Novo projeto","fr":"Nouveau projet"},
  "short": {"es":"Resumen","en":"Summary","pt":"Resumo","fr":"Résumé"},
  "scope": {"es":"Alcance del proyecto","en":"Project scope","pt":"Escopo do projeto","fr":"Portée du projet"}
}
```

`PATCH` actualiza solo los campos enviados y registra los cambios. Para cambiar
estado, envía JSON, por ejemplo
`PATCH /api.php?resource=quotes&id=12` con `{"status":"in_progress"}`.
Estados de cotización: `new`, `in_progress`, `contacted`, `won`, `lost`;
estados de postulación: `new`, `reviewing`, `interview`, `selected`,
`rejected`. Cada creación y cambio de estado registra actor, acción y detalles
en `audit_logs`. Un proyecto archivado se puede reactivar con
`PATCH /api.php?resource=projects&id=ID` y `{"visibility":"published"}`.

Los errores usan códigos HTTP adecuados y JSON, por ejemplo `400` para
solicitud inválida, `401` para token ausente/incorrecto, `404` para ID
inexistente, `413` para cuerpos mayores a 64 KB, `415` si falta JSON y `422`
para campos inválidos. En Hostinger confirma que PHP reenvíe el encabezado
`Authorization` a `api.php`.

### Tablas y campos principales

- `jobs`: vacantes que publica la página. `area` admite `Acabados`,
  `Eléctricas` o `Limpieza`; `title`, `requirements` y `contract_type` son
  objetos JSON con textos `es`, `en`, `pt` y `fr`; `location` es la ubicación;
  `status` debe ser `open` para mostrarla o `closed` para ocultarla.
- `quotes`: cotizaciones enviadas desde la web. Incluye `reference`, nombre,
  empresa, correo, teléfono, especialidades (`services`, JSON), mensaje,
  `status`, `notification_status` y fechas.
- `applications`: postulaciones recibidas desde la web. Incluye
  `application_number`, `job_id`, cargo, datos de la persona, experiencia,
  talla, estado y CV (`cv_filename`, `cv_data`). El PDF se almacena como binario
  en MySQL. `job_id` es nulo para postulaciones generales al banco de hojas de
  vida; las postulaciones a una vacante requieren que esta siga abierta.
- `portfolio_projects`: proyectos publicados en la página, con categoría,
  estado de obra, ubicación, año, visibilidad y datos traducibles para área,
  norma, título, resumen y alcance.
- `audit_logs`: historial de acciones con `entity_type` (`job`, `quote`,
  `application` o `project`), `entity_id`, `action`, `actor`, detalles JSON y
  fecha. Los endpoints escriben los cambios junto con su evento de auditoría.

La API es la interfaz recomendada para la otra plataforma: no requiere acceso
remoto ni permisos de conexión MySQL desde ese servidor. Evita modificar las
tablas directamente, ya que las rutas de escritura validan los datos y
registran cambios en `audit_logs`.

## Cotizaciones y mapa

El formulario envía la solicitud a `submit_quote.php`, valida los campos, el
token CSRF y un campo honeypot, y notifica al correo indicado en
`QUOTE_NOTIFICATION_TO`. Cada solicitud también se guarda en MySQL con
referencia `QT-AAAA-NNNNNN` y estado inicial `new`. Puedes configurar varios
destinatarios separándolos con comas o punto y coma; el primero aparece como
destinatario principal y los demás reciben el mismo correo en copia oculta. El
correo se envía por SMTP con PHPMailer e incluye una versión HTML y otra de
texto; responder al mensaje dirige la respuesta al correo del solicitante.

Por ejemplo, en `.env`:

```dotenv
QUOTE_NOTIFICATION_TO=gerencia@shalombiladi.com,socio1@ejemplo.com,socio2@ejemplo.com
```

Configura `MAIL_HOST`, `MAIL_PORT`, `MAIL_ENCRYPTION`, `MAIL_USERNAME` y
`MAIL_PASSWORD` en `.env`; el asunto, la introducción y la nota de respuesta del
correo también se pueden personalizar allí. Usa `tls` normalmente con el puerto
587 o `ssl` con el puerto 465. En producción, sirve el sitio por HTTPS y cambia
`SESSION_SECURE_COOKIE` a `true`. `.env` está excluido de Git y protegido por
`.htaccess`; en servidores Nginx configura una regla equivalente que deniegue
el acceso a los archivos `.env`.

Para un buzón de Hostinger Email, los valores habituales son
`smtp.hostinger.com`, puerto `465` con `ssl` (o `587` con `tls`) y el correo
completo como usuario. Usa la contraseña propia del buzón, no la contraseña de
inicio de sesión de hPanel; confirma los datos en la configuración manual del
buzón, ya que el proveedor o plan puede variar.

El mapa usa OpenStreetMap. El marcador de la Cra. 23B en Santa Marta es
aproximado porque el geocodificador no confirmó el número exacto del predio.

## Idiomas y traducciones

El idioma predeterminado es español. El selector admite español (`es`), inglés
(`en`), portugués (`pt`) y francés (`fr`), y conserva la vista actual al
cambiarlo. También puedes abrir un idioma directamente, por ejemplo
`http://127.0.0.1:8000/?lang=fr#portafolio`.

- `lang/es.php`, `lang/en.php`, `lang/pt.php` y `lang/fr.php` son la fuente
  única para los textos de interfaz.
- En el HTML, `t('clave')` imprime el texto traducido y escapado desde PHP.
- PHP entrega el catálogo activo a `assets/js/app.js` como JSON. Las tarjetas,
  modales y mensajes que se crean en el navegador usan ese mismo catálogo.
- Los proyectos y vacantes iniciales se cargan desde `database/schema.sql`.
  La página consulta las tablas `portfolio_projects` y `jobs` mediante la API
  al entrar en cada sección y actualiza la sección visible periódicamente.
  Los listados muestran solo datos de la API; si no está disponible, la página
  informa el error en lugar de presentar datos locales desactualizados.

Al añadir una etiqueta nueva, incorpora su clave en los cuatro catálogos y usa
`t('clave')` desde PHP o `translate('clave')` desde JavaScript. Para mensajes
con valores variables, define marcadores como `{name}` en cada idioma y pásalos
como segundo argumento a `translate`.

Las postulaciones enviadas desde la página se guardan en MySQL con número
`HV-AAAA-NNNNNN`, datos de la persona, el cargo y el PDF. El inicio de sesión
de colaboradores sigue siendo demostrativo.

## Documentos corporativos

Las páginas públicas de documentos usan `document.php?lang=es&doc=...` y
admiten los identificadores `datos`, `mision-vision`, `confidencialidad` y
`etica`. El texto real y las fechas de aprobación se añadirán cuando se reciban
las versiones confirmadas por la empresa; hasta entonces, la página indica que
el contenido está pendiente.

Cuando se entreguen los PDF, guárdalos en `documents/` con estos nombres para
habilitar automáticamente la vista y descarga:

- `politica-tratamiento-datos.pdf`
- `mision-vision.pdf`
- `politica-confidencialidad.pdf`
- `codigo-etica.pdf`

La descarga pasa por `download.php`, que solo permite los documentos definidos
en `includes/public_documents.php`. En ese mismo catálogo, las fechas de
aprobación se mantienen como `null` hasta confirmar la fecha real; luego se
registran con formato `YYYY-MM-DD`.
=======
# Shalom-Constructor-S.A.S
Pagina corporativa de Shalom Biladi S.A.S
>>>>>>> origin/main
