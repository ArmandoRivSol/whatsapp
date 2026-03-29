# ChatMovilIA

Proyecto Android Studio base para conectarse a tu API Laravel.

## Lo que incluye
- Login con correo y contraseña
- Registro
- Login biométrico con huella o rostro usando `BiometricPrompt`
- Lista de chats
- Pantalla de mensajes con texto y adjuntos
- Búsqueda de usuarios y apertura de chat directo
- Pantalla de IA (`/api/ai/chat`)
- Perfil con edición y cambio de avatar
- Activación de biometría del dispositivo

## URL actual
La app está apuntando a:

`https://seagreen-stork-453352.hostingersite.com/api/`

Si cambias de dominio, edita esta línea en:

`app/build.gradle.kts`

```kotlin
buildConfigField("String", "API_BASE_URL", "\"https://TU_DOMINIO.com/api/\"")
```

## Antes de abrir en Android Studio
Primero aplica los cambios del backend en Laravel:
- `routes/api.php`
- `app/Http/Controllers/Api/AuthController.php`
- `app/Http/Controllers/Api/ChatApiController.php`
- `app/Http/Controllers/Api/FriendApiController.php`
- `app/Http/Controllers/Api/ProfileApiController.php`
- `app/Http/Controllers/Api/AiApiController.php`

## Notas
- La biometría en Android usa la autenticación biométrica disponible del sistema: huella, rostro o la que soporte el equipo.
- La app usa la API por token Bearer.
- El botón de IA depende de que el servidor tenga configurado `OPENAI_API_KEY` o `HF_TOKEN`.
