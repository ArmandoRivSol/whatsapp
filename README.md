# Laravel Messenger-like Chat (Patch)

Este ZIP **no incluye** la carpeta `vendor/` (dependencias) porque se instalan con Composer en tu PC. Incluye **todo el código de la app** (migraciones, modelos, controladores, vistas y JS) para un chat tipo Messenger con:

- Login obligatorio (middleware `auth`)
- Registro por correo: el usuario **solo captura nombre y correo**, se genera una **contraseña aleatoria** y se envía por email
- “Olvidé mi contraseña” (reset link) usando el sistema nativo de Laravel
- Sugerencia/búsqueda de usuarios + enviar solicitud, aceptar/rechazar, eliminar amigos
- Chat 1 a 1 (con polling cada ~2s para no depender de Pusher)
- Envío de **texto, imágenes, video y audio**
- **Cifrado en servidor (at-rest)**: texto y archivos se guardan cifrados usando `APP_KEY`
- Avatar de usuario

> Nota importante sobre cifrado: esto es **cifrado del lado del servidor** (at-rest). Para cifrado extremo-a-extremo real (E2EE) necesitarías llaves en el cliente y un flujo más complejo.

---

## 1) Requisitos (local)
- PHP 8.2+
- Composer
- MySQL / MariaDB
- Node (opcional si quieres assets con Vite; aquí usamos Tailwind por CDN)

## 2) Crear el proyecto Laravel base
En una carpeta nueva:

```bash
composer create-project laravel/laravel chatapp
cd chatapp
```

## 3) Copiar este patch encima
Descomprime este ZIP y copia **su contenido** dentro del proyecto `chatapp/` (sobrescribe si te lo pide).

## 4) Configurar `.env`
Crea BD en MySQL (ej: `chatapp`) y edita:

```env
APP_NAME="Chat app"
APP_ENV=local
APP_KEY=base64:...  # se genera con artisan
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=chatapp
DB_USERNAME=root
DB_PASSWORD=

MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=TU_CORREO@gmail.com
MAIL_PASSWORD=TU_APP_PASSWORD
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=TU_CORREO@gmail.com
MAIL_FROM_NAME="Chat app"
```

⚠️ **Nunca publiques tu contraseña** en GitHub ni la dejes hardcodeada. Solo en `.env`.

Genera clave:

```bash
php artisan key:generate
```

## 5) Migrar y arrancar
```bash
php artisan migrate
php artisan storage:link
php artisan serve
```

Abre: `http://127.0.0.1:8000`

## 6) Subir a Hostinger (resumen)
- Sube el proyecto completo (incluyendo vendor tras `composer install` en el servidor o local y subirlo).
- Asegura que `storage/` y `bootstrap/cache/` tengan permisos de escritura.
- Configura `.env` en el servidor.
- Ejecuta migraciones en el servidor.

---

## Ruta rápida (qué hace cada pantalla)
- `/login` login
- `/register` registro (envía contraseña al correo)
- `/password/reset` forgot password
- `/friends` sugerencias, solicitudes, amigos
- `/chat` lista de conversaciones
- `/chat/{conversation}` chat


---

## API para Android (token Bearer)

Este patch agrega una API JSON básica para consumir desde Android Studio sin CSRF ni cookies.

### Archivos agregados
- `routes/api.php`
- `app/Http/Controllers/Api/*`
- `app/Http/Middleware/ApiTokenAuth.php`
- `app/Models/ApiToken.php`
- migración `create_api_tokens_table`

### Registrar middleware (una vez)
En `app/Http/Kernel.php` agrega en `$routeMiddleware`:

```php
'auth.apitoken' => \App\Http\Middleware\ApiTokenAuth::class,
```

En Laravel 11/12 (bootstrap/app.php), agrega alias de middleware equivalente.

### Endpoints
- `POST /api/auth/login` -> {token, user}
- `POST /api/auth/register` -> {token, user}
- `POST /api/auth/logout`
- `GET /api/chats`
- `GET /api/chats/{conversation}/messages?after_id=0`
- `POST /api/chats/{conversation}/send` body: {text}
- `POST /api/chats/start/{user}`
- `POST /api/groups` body: {name, member_ids:[]}

### Header
En Android enviar:
`Authorization: Bearer <token>`

