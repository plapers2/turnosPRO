<p align="center">
  <img src="public/logo-turnos-pro.png" alt="TurnosPRO — Gestión de Turnos" width="420">
</p>

<p align="center">
  <strong>Plataforma web multiempresa para agendar, gestionar y hacer seguimiento de citas y turnos.</strong>
</p>

<p align="center">
  <img src="https://img.shields.io/badge/PHP-8.2%2B-777BB4?logo=php&logoColor=white" alt="PHP 8.2+">
  <img src="https://img.shields.io/badge/Laravel-12-FF2D20?logo=laravel&logoColor=white" alt="Laravel 12">
  <img src="https://img.shields.io/badge/Livewire-4-FB70A9?logo=livewire&logoColor=white" alt="Livewire 4">
  <img src="https://img.shields.io/badge/Tailwind_CSS-3-06B6D4?logo=tailwindcss&logoColor=white" alt="Tailwind CSS 3">
  <img src="https://img.shields.io/badge/MySQL-8-4479A1?logo=mysql&logoColor=white" alt="MySQL">
  <img src="https://img.shields.io/badge/Vite-7-646CFF?logo=vite&logoColor=white" alt="Vite 7">
</p>

---

## Tabla de contenido

- [Propósito](#propósito)
- [¿Qué hace?](#qué-hace)
- [Roles y permisos](#roles-y-permisos)
- [¿Cómo funciona?](#cómo-funciona)
- [Tecnologías](#tecnologías)
- [Requisitos](#requisitos)
- [Instalación](#instalación)
- [Puesta en marcha](#puesta-en-marcha)
- [Usuarios de prueba](#usuarios-de-prueba)
- [Módulos y capturas](#módulos-y-capturas)
- [Despliegue con Docker](#despliegue-con-docker)
- [Pruebas](#pruebas)
- [Estructura del proyecto](#estructura-del-proyecto)
- [Comandos útiles](#comandos-útiles)
- [Equipo](#equipo)

---

## Propósito

Muchos negocios de servicios (salones de belleza, barberías, clínicas, consultorios, spas…) todavía agendan por teléfono, WhatsApp o en una libreta. Eso produce **citas duplicadas, profesionales sobrecargados, clientes que no llegan** y ninguna información para tomar decisiones.

**TurnosPRO** centraliza todo ese proceso en una sola plataforma:

- El **cliente** reserva en línea, en un solo paso, viendo solo los horarios realmente disponibles.
- El **negocio** organiza su agenda, sus profesionales, servicios y horarios, y ve en tiempo real lo que pasa en el día.
- La **plataforma** atiende a varias empresas a la vez (multiempresa), cada una con sus propios datos, administradores y clientes.

## ¿Qué hace?

| Área | Funcionalidades |
|---|---|
| **Reservas en línea** | Flujo de reserva en un solo paso: empresa → servicios (uno o varios) → fecha y hora → profesional → confirmación. Solo se muestran los espacios en los que la empresa abre, el profesional trabaja y no hay cruces con otras citas. |
| **Gestión de citas** | Vista de lista, calendario (mes / semana / día) y mapa de disponibilidad por espacios de 30 min. Completar, marcar inasistencia, cancelar con motivo, reasignar profesional y notificar retrasos a los clientes afectados. |
| **Dashboard** | Indicadores del día, la semana o el mes: total de citas, confirmadas, canceladas, completadas e inasistencias, gráfico de ocupación (barras o líneas), tasa de citas completadas, servicios más solicitados y próximas citas. |
| **Catálogo** | Servicios con imagen, duración y precio; profesionales asignados a cada servicio; horarios de atención de la empresa y horarios de cada profesional. |
| **Clientes** | Historial por cliente (visitas completadas, servicio favorito, última cita) e **invitaciones** por enlace para que un cliente se registre directamente en la empresa. |
| **Notificaciones por correo** | Confirmación de cita, aviso al administrador, cancelación, retraso, reasignación, cita completada, credenciales de nuevos administradores y **recordatorios automáticos 24 h y 1 h antes** de la cita. Los correos de confirmación, cancelación, retraso y cierre de citas quedan registrados en un historial con su estado. |
| **Tiempo real** | Cuando una cita se crea o cambia, los paneles de la empresa se actualizan al instante y muestran un aviso (WebSockets con Laravel Reverb). |
| **Reportes PDF** | Exportación de citas filtradas por fecha y estado (a color o en blanco y negro) y comprobante PDF de cada cita. |
| **Seguridad** | Roles y permisos, autenticación en dos pasos (2FA), cambio obligatorio de contraseña en el primer ingreso, recuperación de contraseña por correo y borrado lógico con opción de restaurar. |
| **Plataforma (Master)** | Alta de empresas y tipos de empresa, creación de administradores (con credenciales enviadas por correo) y gestión del plan de los clientes (**Standard** / **Premium**). |

## Roles y permisos

El acceso se controla con [spatie/laravel-permission](https://spatie.be/docs/laravel-permission). Hay cuatro roles:

| Rol | Qué puede hacer |
|---|---|
| **Master** | Administra la plataforma: empresas, tipos de empresa, administradores y plan de suscripción de los clientes. |
| **Admin** | Administra una o varias empresas: citas, profesionales, servicios, horarios, clientes, invitaciones, historial de notificaciones, reportes PDF y dashboard. |
| **Empleado** | Profesional de la empresa: gestiona las citas de la empresa, ve un dashboard con sus propias citas y consulta los servicios y los horarios. |
| **Cliente** | Reserva citas, consulta su historial y cancela sus citas. Un cliente **Standard** ve las empresas en las que está registrado; un cliente **Premium** ve todas las empresas de la plataforma. |

> Un administrador o empleado que pertenece a varias empresas elige la **empresa activa** al iniciar sesión y puede cambiarla desde la barra superior.

## ¿Cómo funciona?

### Arquitectura

TurnosPRO es un **monolito Laravel** con interfaz reactiva construida con **Livewire** y vistas Blade. No hay API separada: los componentes Livewire hablan con el servidor y el navegador recibe eventos en tiempo real a través de **Reverb**.

```mermaid
flowchart LR
    U["Navegador<br/>Blade + Livewire + Alpine"] -->|HTTP| L["Laravel 12<br/>Controladores y componentes Livewire"]
    L --> DB[("MySQL")]
    L -->|SMTP| M["Correo"]
    L -->|eventos| Q["Cola de trabajos<br/>(tabla jobs)"]
    Q --> R["Laravel Reverb<br/>WebSockets"]
    R -->|"canal appointments.ID-empresa"| U
    S["Scheduler<br/>cada hora"] -->|recordatorios 24 h y 1 h| Q
```

### Ciclo de vida de una cita

```mermaid
flowchart TD
    A["Cliente elige empresa y servicios"] --> B["El sistema calcula los espacios libres<br/>horario de la empresa ∩ horario del profesional − citas existentes"]
    B --> C["Cliente elige fecha, hora y profesional"]
    C --> D["Transacción con bloqueo de filas<br/>evita que dos personas tomen el mismo espacio"]
    D --> E["Cita confirmada"]
    E --> F["Correo de confirmación al cliente<br/>y aviso al administrador"]
    E --> G["Evento en tiempo real<br/>actualiza los paneles de la empresa"]
    E --> H["Recordatorios automáticos<br/>24 h y 1 h antes"]
    E --> I{"Resultado"}
    I -->|el cliente asistió| J["Completada"]
    I -->|no se presentó| K["Inasistencia"]
    I -->|cancelación| L["Cancelada"]
```

Puntos clave de la implementación:

- **Disponibilidad**: se cruzan los horarios de atención de la empresa (`opening_hours`), la disponibilidad de cada profesional (`professional_availabilities`), los profesionales habilitados para cada servicio (`service_user`) y las citas ya agendadas. Cuando se reservan varios servicios, el sistema busca una cadena de espacios consecutivos (`app/Traits/BookingChainTrait.php`).
- **Concurrencia**: la creación de citas ocurre dentro de una transacción con `lockForUpdate()` para que dos clientes no puedan reservar el mismo espacio al mismo tiempo (hay una prueba para esto: `tests/Feature/ReservaConcurrenciaTest.php`).
- **Validaciones de horario**: reglas propias en `app/Rules` (`DentroHorarioEmpresa`, `SinSolapamientoEnSlots`, `HoraFinPosteriorAInicio`) impiden horarios de profesionales fuera del horario de la empresa o con cruces.
- **Auditoría**: un observer (`app/Observers/AppointmentObserver.php`) guarda cada cambio de estado en `appointment_status_logs`, invalida la caché del dashboard y emite el evento `AppointmentUpdated` por el canal `appointments.{company_id}`.
- **Cancelación desde el correo**: cada cita tiene un token de cancelación con vencimiento. El cliente puede cancelar desde el enlace del correo o desde su panel **hasta 2 horas antes** de la cita.
- **Recordatorios**: `SendReminder24hJob` y `SendReminder1hJob` se programan cada hora en `routes/console.php` y marcan cada cita para no enviar el mismo recordatorio dos veces.
- **Estados de una cita**: `confirmed` (confirmada), `completed` (completada), `cancelled` (cancelada) y `no_attend` (inasistencia).

## Tecnologías

| Capa | Tecnología |
|---|---|
| Backend | PHP 8.2+, **Laravel 12** |
| Interfaz reactiva | **Livewire 4**, Blade, Alpine.js |
| Estilos | Tailwind CSS 3 (`@tailwindcss/forms`), Material Symbols, fuente Inter |
| Autenticación | Laravel Fortify (login, registro, recuperación de contraseña, 2FA) |
| Roles y permisos | spatie/laravel-permission 6 |
| Tiempo real | Laravel Reverb + Laravel Echo + pusher-js |
| PDF | barryvdh/laravel-dompdf |
| Gráficos y calendario | Chart.js 4, FullCalendar 6 |
| Componentes de UI | SweetAlert2, Tom Select |
| Build | Vite 7 + laravel-vite-plugin |
| Base de datos | MySQL / MariaDB |

## Requisitos

| Herramienta | Versión |
|---|---|
| PHP | **8.2 o superior**, con las extensiones `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `gd`, `bcmath`, `exif`, `zip` (y `pdo_sqlite` para correr las pruebas) |
| Composer | 2.x |
| Node.js | **20.19+ o 22.12+** (lo exige Vite 7) y npm |
| MySQL / MariaDB | MySQL 8 o MariaDB 10.4+ (el proyecto funciona con el MariaDB 10.4 que trae XAMPP) |
| Git | Cualquier versión reciente |
| Servidor SMTP | Opcional. En desarrollo los correos se pueden escribir en el log |

## Instalación

### 1. Clonar el repositorio

```bash
git clone https://github.com/plapers2/turnosPRO.git
cd turnosPRO
```

### 2. Instalar dependencias

```bash
composer install
npm install
```

### 3. Crear el archivo de entorno y la clave de la aplicación

```bash
cp .env.example .env        # En Windows (CMD): copy .env.example .env
php artisan key:generate
```

### 4. Configurar el `.env`

El `.env.example` ya trae la configuración del proyecto. Normalmente solo debes revisar los datos de la base (`DB_*`) y, si vas a enviar correos reales, los de `MAIL_*`. Estas son las variables principales:

```dotenv
APP_NAME=TurnosPro
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

APP_LOCALE=es
APP_FALLBACK_LOCALE=es

# Base de datos
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=turnospro
DB_USERNAME=root
DB_PASSWORD=

SESSION_DRIVER=database
QUEUE_CONNECTION=database
CACHE_STORE=database

# Correo: en desarrollo los correos se escriben en storage/logs/laravel.log
MAIL_MAILER=log
MAIL_FROM_ADDRESS="no-reply@turnospro.test"
MAIL_FROM_NAME="${APP_NAME}"

# Tiempo real (Laravel Reverb). Los valores de ID, KEY y SECRET pueden ser cualquier texto
BROADCAST_CONNECTION=reverb
REVERB_APP_ID=100001
REVERB_APP_KEY=cambia-esta-clave
REVERB_APP_SECRET=cambia-este-secreto
REVERB_HOST=localhost
REVERB_PORT=8081
REVERB_SCHEME=http

VITE_REVERB_APP_KEY="${REVERB_APP_KEY}"
VITE_REVERB_HOST="${REVERB_HOST}"
VITE_REVERB_PORT="${REVERB_PORT}"
VITE_REVERB_SCHEME="${REVERB_SCHEME}"
```

> [!IMPORTANT]
> Las variables `VITE_REVERB_*` son obligatorias: el frontend crea la conexión de Laravel Echo al cargar la página y, sin una clave, el JavaScript de la aplicación falla. Si cambias alguna variable `VITE_*`, vuelve a ejecutar `npm run dev` o `npm run build`.

Para **enviar correos reales** (por ejemplo, con Gmail y una [contraseña de aplicación](https://support.google.com/accounts/answer/185833)):

```dotenv
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=tu-correo@gmail.com
MAIL_PASSWORD=tu-contraseña-de-aplicacion
MAIL_FROM_ADDRESS=tu-correo@gmail.com
```

También puedes usar [Mailtrap](https://mailtrap.io/) para capturar los correos sin enviarlos.

### 5. Crear la base de datos

Crea una base de datos vacía con el nombre que pusiste en `DB_DATABASE` (desde phpMyAdmin, HeidiSQL o la consola):

```sql
CREATE DATABASE turnospro CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### 6. Ejecutar migraciones y cargar datos

Elige **una** de las dos opciones:

**Opción A: datos de demostración (recomendada).** Crea el salón *Salón Pura Perfección* con 3 profesionales, 4 servicios, 3 clientes, un cliente premium y unas 385 citas (pasadas, de hoy y de los próximos 30 días), más dos empresas adicionales para el panel Master. Es el conjunto que se usó en la Feria del Software.

```bash
php artisan migrate:fresh --seed --seeder=DemoOnlySeeder
```

**Opción B: datos aleatorios.** Crea 20 empresas, servicios y profesionales con datos de Faker e imágenes de `database/seeders/images`.

```bash
php artisan migrate --seed
```

> [!WARNING]
> `migrate:fresh` **borra todas las tablas** de la base configurada. La opción B, además, vacía las carpetas `logos`, `services` y `users` de `storage/app/public`.

### 7. Enlazar la carpeta de archivos públicos

Necesario para ver los logos, las fotos de perfil y las imágenes de los servicios:

```bash
php artisan storage:link
```

## Puesta en marcha

TurnosPRO necesita **cinco procesos** en desarrollo:

| Proceso | Comando | Para qué sirve |
|---|---|---|
| Servidor web | `php artisan serve` | Sirve la aplicación en <http://127.0.0.1:8000> |
| Vite | `npm run dev` | Compila CSS/JS con recarga en caliente |
| Cola de trabajos | `php artisan queue:work` | Procesa los eventos en tiempo real y los recordatorios |
| Reverb | `php artisan reverb:start` | Servidor WebSocket (puerto `8081`) |
| Scheduler | `php artisan schedule:work` | Programa los recordatorios de 24 h y 1 h cada hora |

Los cuatro primeros se pueden levantar juntos con:

```bash
npm run start
```

Y, en otra terminal, el scheduler:

```bash
php artisan schedule:work
```

Luego abre <http://127.0.0.1:8000> e inicia sesión con alguno de los [usuarios de prueba](#usuarios-de-prueba).

> [!TIP]
> Si no necesitas tiempo real ni recordatorios, basta con `php artisan serve` y `npm run dev`. La aplicación funciona igual; solo no se actualizarán los paneles en vivo.

### En producción

```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan storage:link
php artisan config:cache && php artisan route:cache && php artisan view:cache
```

- Configura `APP_ENV=production` y `APP_DEBUG=false`.
- Ejecuta `queue:work` y `reverb:start` con un supervisor de procesos (Supervisor, systemd, etc.).
- Agrega el scheduler al cron del servidor:

  ```cron
  * * * * * cd /ruta/a/turnosPRO && php artisan schedule:run >> /dev/null 2>&1
  ```

## Usuarios de prueba

Todos usan la contraseña **`12345`**.

**Con `DemoOnlySeeder` (opción A):**

| Rol | Correo |
|---|---|
| Master | `master@gmail.com` |
| Admin (Salón Pura Perfección) | `admin@gmail.com` |
| Empleados | `laura.demo@puraperfeccion.com`, `carlos.demo@puraperfeccion.com`, `sofia.demo@puraperfeccion.com` |
| Clientes | `ana.cliente@gmail.com`, `pedro.cliente@gmail.com`, `maria.cliente@gmail.com` |
| Cliente Premium | `premium.demo@gmail.com` |

**Con `DatabaseSeeder` (opción B):** `master@gmail.com`, `admin@gmail.com`, `empleado@gmail.com`, `cliente@gmail.com` y `premium@gmail.com`.

> [!CAUTION]
> Son credenciales de demostración. No cargues estos seeders en un entorno de producción.

## Módulos y capturas

> Las capturas se tomaron con los datos de `DemoOnlySeeder`, a los que se añadieron imágenes de ejemplo para los servicios y las empresas.

### Acceso

| Inicio de sesión | Registro |
|---|---|
| ![Inicio de sesión](docs/screenshots/01-login.png) | ![Registro](docs/screenshots/01b-registro.png) |

| Recuperar contraseña | Selección de empresa activa |
|---|---|
| ![Recuperar contraseña](docs/screenshots/01c-recuperar-contrasena.png) | ![Selección de empresa](docs/screenshots/02-seleccion-empresa.png) |

### Administrador de empresa

#### Dashboard

KPIs del periodo (hoy, semana o mes), ocupación por día, tasa de citas completadas, servicios más solicitados y próximas citas.

![Dashboard del administrador](docs/screenshots/03-dashboard-admin.png)

#### Gestión de citas

Espacios libres del día, citas confirmadas pendientes por cerrar, acciones rápidas (completar, inasistencia, cancelar, reasignar), notificación de retrasos y creación de citas en nombre del cliente.

![Gestor de citas](docs/screenshots/04-gestor-citas.png)

| Lista con filtros | Calendario |
|---|---|
| ![Lista de citas](docs/screenshots/04d-gestor-citas-lista.png) | ![Calendario de citas](docs/screenshots/04b-gestor-citas-calendario.png) |

**Disponibilidad**: mapa semanal o mensual de espacios libres, parciales y llenos, filtrable por profesional y servicio.

![Disponibilidad](docs/screenshots/04c-gestor-citas-disponibilidad.png)

#### Nueva cita para un cliente

![Nueva cita desde el panel](docs/screenshots/12-nueva-cita-admin.png)

#### Profesionales y servicios

| Profesionales | Servicios |
|---|---|
| ![Profesionales](docs/screenshots/05-profesionales.png) | ![Servicios](docs/screenshots/06-servicios.png) |

#### Clientes e invitaciones

| Historial de clientes | Invitaciones |
|---|---|
| ![Clientes](docs/screenshots/07-clientes.png) | ![Invitaciones](docs/screenshots/13-invitaciones.png) |

#### Horarios

| Horarios de atención | Horarios de profesionales |
|---|---|
| ![Horarios de atención](docs/screenshots/08-horarios-atencion.png) | ![Horarios de profesionales](docs/screenshots/09-horarios-profesionales.png) |

#### Reportes y notificaciones

| Historial de notificaciones | Exportar citas a PDF |
|---|---|
| ![Notificaciones](docs/screenshots/10-notificaciones.png) | ![Exportar citas](docs/screenshots/11-exportar-citas.png) |

#### Perfil y seguridad

Datos personales, foto de perfil, cambio de contraseña y activación de la autenticación en dos pasos.

![Perfil](docs/screenshots/14-perfil.png)

### Empleado

Dashboard con sus propias citas y acceso al gestor de citas, servicios y horarios.

![Dashboard del empleado](docs/screenshots/30-dashboard-empleado.png)

### Cliente

#### Paso 1: elegir el negocio

Los negocios se agrupan por tipo de empresa. Un cliente Premium ve todas las empresas de la plataforma.

![Elegir negocio](docs/screenshots/40-cliente-inicio.png)

#### Paso 2: reservar en un solo paso

| Servicios | Fecha y hora |
|---|---|
| ![Elegir servicios](docs/screenshots/41-cliente-servicios.png) | ![Elegir fecha y hora](docs/screenshots/42-cliente-fecha-hora.png) |

![Elegir profesional y confirmar](docs/screenshots/43-cliente-profesional-confirmar.png)

#### Mis citas

Próximas citas e historial, con indicadores y cancelación desde el panel.

![Historial del cliente](docs/screenshots/45-cliente-historial.png)

#### Correo de confirmación

Incluye el detalle de la cita y un botón para cancelarla.

<p align="center">
  <img src="docs/screenshots/50-email-confirmacion.png" alt="Correo de confirmación" width="720">
</p>

### Master (plataforma)

| Empresas | Nueva empresa |
|---|---|
| ![Empresas](docs/screenshots/20-master-empresas.png) | ![Nueva empresa](docs/screenshots/24-master-crear-empresa.png) |

| Tipos de empresa | Administradores |
|---|---|
| ![Tipos de empresa](docs/screenshots/21-master-tipos-empresa.png) | ![Administradores](docs/screenshots/22-master-administradores.png) |

**Clientes y planes**: el Master puede pasar a un cliente de Standard a Premium y viceversa.

![Clientes de la plataforma](docs/screenshots/23-master-clientes.png)

## Despliegue con Docker

El repositorio incluye un `Dockerfile` basado en `php:8.2-apache` que instala las extensiones de PHP, Composer y Node.js 20, instala dependencias y compila los assets. La imagen **no incluye MySQL**, así que necesitas una base de datos accesible desde el contenedor.

El `Dockerfile` copia el proyecto completo a la imagen, **incluido tu `.env`**. Antes de construirla, cambia `DB_HOST` para que apunte a la base de datos vista desde el contenedor (por ejemplo, `host.docker.internal` si MySQL corre en tu equipo).

```bash
docker build -t turnospro .
docker run -d --name turnospro -p 8080:80 turnospro

# Primera vez: migraciones, datos y enlace de storage
docker exec turnospro php artisan migrate --seed --force
docker exec turnospro php artisan storage:link --force
```

La aplicación queda en <http://localhost:8080>. La cola, Reverb y el scheduler no se inician dentro de esta imagen; ejecútalos en contenedores o procesos aparte si los necesitas.

> [!WARNING]
> No publiques una imagen construida así: contiene el `.env` con tus contraseñas. Para distribuirla, agrega un `.dockerignore` que excluya `.env`, `vendor` y `node_modules`, y pasa la configuración como variables de entorno al ejecutar el contenedor.

## Pruebas

```bash
php artisan test
```

Las pruebas no tocan tu base de datos, no envían correos y no escriben en `storage/app/public`: usan SQLite en memoria, el mailer `array` y un disco público falso (ver `phpunit.xml` y `tests/TestCase.php`). Tampoco necesitan compilar los assets ni conexión a internet.

| Archivo | Qué cubre |
|---|---|
| `tests/Feature/Auth/*` | Inicio y cierre de sesión, registro de clientes (con contraseña segura), verificación de correo, confirmación y cambio de contraseña, y restablecimiento de contraseña (incluidos enlaces inválidos y vencidos) |
| `tests/Feature/ProfileTest.php` | Página de perfil (`/settings`), actualización de datos y cambio de contraseña |
| `tests/Feature/ReservaConcurrenciaTest.php` | Reservas: solo una gana cuando dos clientes piden el mismo horario, cruces parciales y horarios pasados |
| `tests/Feature/ExampleTest.php` | Redirecciones de la raíz según el rol y que la ruta de prueba de correos no exista fuera de `local` |

## Estructura del proyecto

```text
turnosPRO/
├── app/
│   ├── Actions/Fortify/       # Registro, reseteo y actualización de contraseña
│   ├── Events/                # AppointmentUpdated (broadcast en tiempo real)
│   ├── Http/
│   │   ├── Controllers/       # Reservas, empresas, servicios, horarios, invitaciones…
│   │   ├── Middleware/        # EnsurePasswordChanged (cambio obligatorio de contraseña)
│   │   └── Requests/          # Validación de formularios
│   ├── Jobs/                  # Recordatorios 24 h y 1 h
│   ├── Livewire/              # Componentes: citas, dashboard, servicios, usuarios…
│   ├── Mail/                  # Correos transaccionales
│   ├── Models/                # Appointment, Company, Service, User, OpeningHour…
│   ├── Observers/             # AppointmentObserver (auditoría, caché, broadcast)
│   ├── Rules/                 # Reglas de validación de horarios
│   ├── Services/              # AppointmentNotifier
│   └── Traits/                # BookingChainTrait (servicios consecutivos)
├── database/
│   ├── migrations/
│   └── seeders/               # DatabaseSeeder, DemoOnlySeeder e imágenes de ejemplo
├── docs/screenshots/          # Capturas usadas en este README
├── resources/
│   ├── css/  js/              # Tailwind, calendario, Echo/Reverb
│   └── views/                 # Blade: layouts, livewire, emails, pdf, master…
├── routes/
│   ├── web.php                # Rutas por rol (master, admin, empleado, cliente)
│   ├── auth.php
│   ├── channels.php
│   └── console.php            # Programación de los recordatorios
└── Dockerfile
```

## Comandos útiles

| Comando | Descripción |
|---|---|
| `php artisan migrate:fresh --seed --seeder=DemoOnlySeeder` | Reinicia la base con los datos de demostración |
| `php artisan optimize:clear` | Limpia caché de configuración, rutas y vistas |
| `php artisan permission:cache-reset` | Limpia la caché de roles y permisos |
| `php artisan queue:failed` | Lista los trabajos fallidos de la cola |
| `php artisan schedule:list` | Muestra las tareas programadas |
| `npm run build` | Compila los assets para producción |
| `php artisan test` | Ejecuta las pruebas |

En entorno `local` existe la ruta `/test-all-mails`, que envía todas las plantillas de correo a `test@test.com` para revisarlas en Mailtrap. Requiere iniciar sesión como admin o Master y no se registra en otros entornos.

## Equipo

Proyecto de grado del Tecnólogo en Análisis y Desarrollo de Software (SENA), presentado en **La Feria del Software**.

- **Daniel Ramírez Navarro** — [@Daniel-RN24](https://github.com/Daniel-RN24)
- **Mateo Hoyos Hernández** — [@plapers2](https://github.com/plapers2)
