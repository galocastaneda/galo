# Nör Detailing — Sitio web

Sitio web comercial de **Nör Detailing** (detailing automotor en General Roca, Río Negro), con sistema de turnos, galería de trabajos y panel de administración.

- **Frontend:** HTML5, CSS3 y JavaScript vanilla (sin frameworks).
- **Backend:** PHP 8.1 o superior (PDO).
- **Base de datos:** MySQL 5.7+ / MariaDB 10.2+.
- **Entorno local:** XAMPP.

---

## 1. Instalación en XAMPP (paso a paso)

### 1.1 Dónde colocar la carpeta

Copiá la carpeta `nordetailing` completa dentro de la carpeta `htdocs` de XAMPP:

| Sistema | Ruta |
|---|---|
| Windows | `C:\xampp\htdocs\nordetailing` |
| macOS | `/Applications/XAMPP/htdocs/nordetailing` |
| Linux | `/opt/lampp/htdocs/nordetailing` |

Tiene que quedar así: `htdocs/nordetailing/index.php`.

### 1.2 Iniciar Apache y MySQL

1. Abrí el **XAMPP Control Panel**.
2. Hacé clic en **Start** al lado de **Apache**.
3. Hacé clic en **Start** al lado de **MySQL**.
4. Ambos deben quedar en verde.

> Usá XAMPP con PHP 8.1 o superior (las versiones actuales traen PHP 8.2).

### 1.3 Crear la base de datos e importar el archivo SQL

1. Abrí en el navegador: <http://localhost/phpmyadmin>
2. Hacé clic en la pestaña **Importar** (arriba).
3. En “Archivo a importar”, elegí `nordetailing/database/nordetailing.sql`.
4. Hacé clic en **Importar** (abajo de todo).

El archivo **crea la base `nordetailing` automáticamente**, con todas las tablas y los datos iniciales. No hace falta crearla a mano.

> Si preferís crearla a mano: en phpMyAdmin hacé clic en **Nueva**, escribí `nordetailing`, elegí el cotejamiento `utf8mb4_unicode_ci` y luego importá el archivo como se indica arriba.

⚠️ **Importar el archivo de nuevo borra todos los datos** (turnos, clientes, etc.) y deja la base como recién instalada.

### 1.4 Configurar la conexión

Abrí `includes/config.php`. Con XAMPP recién instalado no hay que cambiar nada:

```php
define('DB_HOST', '127.0.0.1');
define('DB_PORT', 3306);
define('DB_NAME', 'nordetailing');
define('DB_USER', 'root');
define('DB_PASS', '');   // XAMPP: contraseña vacía por defecto
```

Si tu MySQL tiene otra contraseña, otro usuario u otro puerto, cambialos acá.

### 1.5 Abrir la página

- Sitio público: <http://localhost/nordetailing/>
- Panel de administración: <http://localhost/nordetailing/login.php>

### 1.6 Ingresar al panel administrativo

| Usuario | Contraseña |
|---|---|
| `admin` | `NorDetailing2026!` |

🔐 **Cambiá la contraseña apenas ingreses:** Panel → **Configuración** → **Mi cuenta**. Mientras uses la contraseña inicial, el Dashboard te lo va a recordar.

---

## 2. Cómo administrar el sitio

Todo se administra desde el panel; no hace falta tocar código.

### Cambiar precios
- **Servicios:** Panel → **Servicios** → *Editar* → campo **Precio**. Acepta `25000` o `25.000`. Si lo dejás vacío se muestra **“A consultar”**. La casilla *Mostrar como “Desde”* muestra “Desde $ 25.000”.
- **Paquetes:** Panel → **Paquetes** → *Editar* → **Precio**.
- **Mostrar u ocultar todos los precios** y el **símbolo de moneda:** Panel → **Configuración** → *Precios*. Ahí también podés cargar una aclaración (por ejemplo, si el precio depende del tamaño del vehículo).

### Servicios
Panel → **Servicios**: crear, editar, desactivar (deja de verse en la web sin borrarse) o eliminar. Podés cambiar nombre, descripciones, precio, orden e **imagen** (JPG, PNG o WEBP, máx. 5 MB). Si un servicio no tiene imagen, se muestra un ícono con el estilo de la marca.

### Paquetes (Básica, Premium, Élite)
Panel → **Paquetes**: marcá qué **servicios incluye** cada uno, agregá otros ítems (uno por línea), el precio, si está **destacado** (“Recomendado”) y si está activo.

### Turnos
- Las solicitudes llegan como **Pendiente**. **Nunca se confirman solas.**
- Panel → **Turnos**: filtrá por estado, fecha o nombre; **Confirmar**, **Rechazar**, **Cancelar** o **Marcar completado**.
- Dentro de cada turno podés **cambiar fecha y horario**, servicio/paquete, y escribir **observaciones internas** (el cliente no las ve).
- Botón **“Enviar confirmación por WhatsApp”**: abre WhatsApp con un mensaje listo para el cliente.
- **No se pueden confirmar dos turnos en la misma fecha y hora**: el sistema lo impide (y la base de datos también, con un índice único).

### Disponibilidad (horarios)
Panel → **Disponibilidad**:
- **Generar horarios en bloque:** elegí días, rango y cada cuántos minutos (por ejemplo, sábado y domingo de 09:00 a 17:00 cada 120 min).
- Agregar, pausar o eliminar horarios sueltos.
- **Fechas sin atención** (feriados, vacaciones).
- **Reglas:** activar/pausar las reservas online, días máximos de anticipación y días de atención.

Mientras **no haya horarios cargados**, el cliente escribe el horario que prefiere y lo coordinás vos. Una vez cargados, el cliente elige entre los disponibles (los que ya están confirmados se ocultan solos).

### Clientes
Panel → **Clientes**: se crean solos al pedir un turno (se identifican por teléfono). En cada ficha: datos, notas, **vehículos** (marca, modelo, año, patente, color) e **historial de turnos y servicios**.

### Trabajos (galería)
Panel → **Trabajos** → *Nuevo trabajo*: título, categoría, descripción, vehículo y fotos.
- Subí fotos como **General**, **Antes** o **Después**. Si un trabajo tiene fotos *Antes* y *Después*, la web muestra un **comparador deslizable**.
- Todas las fotos se abren en vista ampliada.
- Un trabajo sin fotos no aparece en la web.

### Datos de contacto y textos
Panel → **Configuración**: nombre comercial, frase de marca, textos de portada y “Nosotros”, **imagen de portada**, **WhatsApp**, Instagram, email, ubicación, dirección, horarios de atención, retiro a domicilio y datos SEO.

### Consultas
Panel → **Consultas**: mensajes del formulario de contacto, con botón para responder por WhatsApp.

---

## 3. Datos que tenés que completar o verificar antes de publicar

No se inventaron datos del negocio. Revisá estos puntos:

| Dato | Dónde | Estado actual |
|---|---|---|
| **WhatsApp** | Configuración → Contacto | `5492984886190` — tomado del borrador anterior (que usaba `542984886190`). **Verificalo** con el enlace “Probar” que aparece debajo del campo. Para celulares de Argentina WhatsApp usa el formato `549` + característica sin 0 + número sin 15. |
| Teléfono visible | Configuración → Contacto | `2984 886190` — verificar. |
| Precios de servicios y paquetes | Servicios / Paquetes | Vacíos → “A consultar”. |
| Contenido de los paquetes Básica, Premium y Élite | Paquetes | Descripción provisoria y sin servicios asignados. |
| Descripciones completas de los servicios | Servicios | Textos generales y provisorios. |
| Horarios de atención | Disponibilidad | Sin horarios cargados. Días de atención por defecto: sábado y domingo. |
| Texto de horarios | Configuración → Contacto | “Atención con turno previo, principalmente los fines de semana.” |
| Dirección física | Configuración → Contacto | Vacía (no se muestra). |
| Email | Configuración → Contacto | Vacío (no se muestra). |
| Imagen de portada | Configuración → Textos y portada | Vacía: se usa una ilustración vectorial. Recomendado: subir una foto real horizontal (mín. 1920 px). |
| Imágenes de servicios | Servicios | Sin imágenes: se usan íconos. |
| Galería | Trabajos | Vacía. Subí **solo fotos reales** de tus trabajos. |
| URL pública del sitio | Configuración → SEO | Vacía (se detecta sola). Completala al publicar, y también la línea `Sitemap:` de `robots.txt`. |
| Contraseña del panel | Configuración → Mi cuenta | Inicial. **Cambiarla.** |

---

## 4. Estructura del proyecto

```
nordetailing/
├── index.php            Inicio (hero, servicios, paquetes, trabajos, nosotros, contacto)
├── servicios.php        Detalle de servicios
├── paquetes.php         Paquetes
├── trabajos.php         Galería con filtros, lightbox y antes/después
├── reservar.php         Solicitud de turno + confirmación
├── contacto.php         Datos de contacto + formulario de consultas
├── login.php            Ingreso al panel
├── sitemap.php          Sitemap XML
├── robots.txt
├── .htaccess            Seguridad y caché (Apache)
├── api/
│   └── disponibilidad.php   Horarios libres de una fecha (JSON)
├── admin/
│   ├── index.php        Dashboard
│   ├── turnos.php       Gestión de turnos
│   ├── consultas.php    Mensajes del formulario
│   ├── clientes.php     Clientes, vehículos e historial
│   ├── servicios.php    ABM de servicios
│   ├── paquetes.php     ABM de paquetes
│   ├── trabajos.php     Galería y fotos
│   ├── disponibilidad.php  Horarios y fechas bloqueadas
│   ├── configuracion.php   Datos del negocio y cuenta
│   ├── logout.php
│   └── partials/        Cabecera y pie del panel
├── includes/
│   ├── config.php       Conexión y ajustes técnicos
│   ├── database.php     Conexión PDO
│   ├── functions.php    Sesión, seguridad, subida de imágenes, turnos
│   ├── components.php   Tarjetas, galería y formularios reutilizables
│   ├── header.php / footer.php / page-hero.php / hero-car.php
├── css/  style.css (sitio) · admin.css (panel)
├── js/   app.js (sitio) · admin.js (panel)
├── img/  favicon.svg · og-nordetailing.png
├── uploads/             Imágenes subidas desde el panel
└── database/nordetailing.sql
```

### Base de datos

`administradores`, `clientes`, `vehiculos`, `servicios`, `paquetes`, `paquete_servicios` (N a N), `horarios_disponibles`, `fechas_bloqueadas`, `turnos`, `trabajos`, `trabajo_fotos`, `consultas`, `login_intentos` y `configuracion`. Todas con claves primarias, claves foráneas (`ON DELETE CASCADE / SET NULL` según corresponda) e índices.

---

## 5. Seguridad implementada

- Consultas preparadas con **PDO** en todo el proyecto (sin concatenar datos del usuario).
- Escape de toda salida con `htmlspecialchars` (función `e()`), protección contra **XSS**.
- Contraseñas con `password_hash()` / `password_verify()`; nunca en texto plano.
- **Tokens CSRF** en todos los formularios (panel y públicos).
- Sesión con cookie `HttpOnly` + `SameSite`, `session_regenerate_id()` al ingresar, cierre por inactividad (2 h) y verificación del navegador.
- Límite de **5 intentos de login fallidos** cada 15 minutos por IP.
- Todas las páginas de `admin/` exigen sesión (redirigen a `login.php`).
- Imágenes: validación de tipo real (MIME con `finfo` + `getimagesize`), solo JPG/PNG/WEBP, máx. 5 MB, nombre aleatorio y **re-codificación con GD** (elimina metadatos y contenido oculto). La carpeta `uploads/` no ejecuta PHP.
- Formularios públicos: validación en PHP, campo trampa anti-spam y límite de envíos por IP.
- `.htaccess` bloquea el acceso a `includes/`, `database/` y archivos `.sql`/`.md`.

---

## 6. Problemas frecuentes

- **“No se pudo conectar a la base de datos”**: verificá que MySQL esté iniciado en XAMPP, que importaste el SQL y los datos de `includes/config.php`.
- **MySQL no inicia (puerto 3306 ocupado)**: cerrá otros MySQL instalados o cambiá el puerto en XAMPP y en `DB_PORT`.
- **No se suben imágenes grandes**: en `C:\xampp\php\php.ini` revisá `upload_max_filesize = 8M` y `post_max_size = 40M`, y reiniciá Apache.
- **Error al importar el SQL**: asegurate de usar MariaDB 10.2+ o MySQL 5.7+ (cualquier XAMPP actual).

---

## 7. Publicar en un hosting

1. Subí la carpeta al hosting (por FTP o el administrador de archivos).
2. Creá una base de datos desde el panel del hosting e importá `database/nordetailing.sql` con phpMyAdmin. Si el hosting no permite `CREATE DATABASE`, borrá las líneas `CREATE DATABASE...` y `USE ...` del archivo e importalo dentro de la base creada.
3. Actualizá `includes/config.php` con los datos de la base y poné `APP_DEBUG` en `false`.
4. Completá la **URL pública** en Configuración → SEO y la línea `Sitemap:` de `robots.txt`.
5. Usá HTTPS.
