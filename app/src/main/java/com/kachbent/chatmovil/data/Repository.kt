package com.kachbent.chatmovil.data

import android.content.Context
import android.net.Uri
import com.google.gson.GsonBuilder
import com.google.gson.JsonSyntaxException
import com.kachbent.chatmovil.BuildConfig
import okhttp3.MediaType.Companion.toMediaTypeOrNull
import okhttp3.MultipartBody
import okhttp3.OkHttpClient
import okhttp3.RequestBody.Companion.asRequestBody
import okhttp3.RequestBody.Companion.toRequestBody
import okhttp3.logging.HttpLoggingInterceptor
import retrofit2.Response
import retrofit2.Retrofit
import retrofit2.converter.gson.GsonConverterFactory
import java.io.IOException
import java.net.SocketTimeoutException
import java.net.UnknownHostException
import java.util.concurrent.TimeUnit
import javax.net.ssl.SSLException
import javax.net.ssl.TrustManager
import javax.net.ssl.X509TrustManager

class Repository(context: Context) {
    val session = SessionManager(context)

    private val api: ApiService by lazy {
        val logging = HttpLoggingInterceptor().apply {
            level = HttpLoggingInterceptor.Level.BODY
        }

        // SOLO PARA PRUEBAS. QUÍTALO EN PRODUCCIÓN.
        val trustAllCerts = arrayOf<TrustManager>(
            object : X509TrustManager {
                override fun checkClientTrusted(
                    chain: Array<java.security.cert.X509Certificate>,
                    authType: String
                ) {
                }

                override fun checkServerTrusted(
                    chain: Array<java.security.cert.X509Certificate>,
                    authType: String
                ) {
                }

                override fun getAcceptedIssuers(): Array<java.security.cert.X509Certificate> = arrayOf()
            }
        )

        val sslContext = javax.net.ssl.SSLContext.getInstance("TLS")
        sslContext.init(null, trustAllCerts, java.security.SecureRandom())

        val sslSocketFactory = sslContext.socketFactory
        val trustManager = trustAllCerts[0] as X509TrustManager

        val client = OkHttpClient.Builder()
            .sslSocketFactory(sslSocketFactory, trustManager)
            .hostnameVerifier { _, _ -> true }
            .addInterceptor { chain ->
                val builder = chain.request().newBuilder()
                    .header("Accept", "application/json")

                session.getToken()?.let {
                    builder.header("Authorization", "Bearer $it")
                }

                chain.proceed(builder.build())
            }
            .addInterceptor(logging)
            .connectTimeout(30, TimeUnit.SECONDS)
            .readTimeout(60, TimeUnit.SECONDS)
            .writeTimeout(60, TimeUnit.SECONDS)
            .build()

        Retrofit.Builder()
            .baseUrl(BuildConfig.API_BASE_URL)
            .addConverterFactory(GsonConverterFactory.create(GsonBuilder().create()))
            .client(client)
            .build()
            .create(ApiService::class.java)
    }

    private suspend fun <T> safeCall(block: suspend () -> Result<T>): Result<T> {
        return try {
            block()
        } catch (e: Throwable) {
            Result.failure(Exception(readableError(e)))
        }
    }

    private fun readableError(e: Throwable): String {
        return when (e) {
            is UnknownHostException -> "No se pudo conectar con el servidor."
            is SocketTimeoutException -> "El servidor tardó demasiado en responder."
            is SSLException -> "El teléfono está rechazando el certificado HTTPS del servidor."
            is JsonSyntaxException -> "La respuesta del servidor no coincide con el formato esperado."
            is IOException -> "Ocurrió un error de red al comunicar con el servidor."
            else -> e.message ?: "Ocurrió un error inesperado."
        }
    }

    private fun apiError(
        response: Response<*>,
        bodyError: String?,
        bodyMessage: String?,
        defaultMessage: String
    ): Exception {
        val rawError = runCatching { response.errorBody()?.string()?.trim() }.getOrNull()

        val message = when {
            !bodyError.isNullOrBlank() -> bodyError
            !bodyMessage.isNullOrBlank() -> bodyMessage
            response.code() == 401 -> "Credenciales incorrectas o sesión inválida."
            response.code() == 403 -> "Acceso denegado."
            response.code() == 404 -> "No se encontró el endpoint en el servidor."
            response.code() == 422 -> rawError?.takeIf { it.isNotBlank() } ?: "Datos inválidos."
            response.code() >= 500 -> "Error interno del servidor."
            !rawError.isNullOrBlank() -> rawError.take(250)
            else -> defaultMessage
        }

        return Exception(message)
    }

    suspend fun login(email: String, password: String): Result<UserDto> = safeCall {
        val response = api.login(LoginRequest(email, password))
        val body = response.body()

        if (response.isSuccessful && body?.ok == true && body.user != null && !body.token.isNullOrBlank()) {
            session.save(body.token, body.user)
            Result.success(body.user)
        } else {
            Result.failure(apiError(response, body?.error, body?.messageAsString(), "No se pudo iniciar sesión"))
        }
    }

    suspend fun register(name: String, email: String, password: String): Result<UserDto> = safeCall {
        val response = api.register(RegisterRequest(name, email, password))
        val body = response.body()

        if (response.isSuccessful && body?.ok == true && body.user != null && !body.token.isNullOrBlank()) {
            session.save(body.token, body.user)
            Result.success(body.user)
        } else {
            Result.failure(apiError(response, body?.error, body?.messageAsString(), "No se pudo registrar"))
        }
    }

    suspend fun me(): Result<UserDto> = safeCall {
        val response = api.me()
        val body = response.body()

        if (response.isSuccessful && body?.ok == true && body.user != null) {
            session.updateUser(body.user)
            Result.success(body.user)
        } else {
            Result.failure(apiError(response, body?.error, body?.messageAsString(), "Sesión inválida"))
        }
    }

    suspend fun getProfile(): Result<UserDto> = safeCall {
        val response = api.profile()
        val body = response.body()

        if (response.isSuccessful && body?.ok == true && body.user != null) {
            session.updateUser(body.user)
            Result.success(body.user)
        } else {
            Result.failure(apiError(response, body?.error, body?.messageAsString(), "No se pudo cargar el perfil"))
        }
    }

    suspend fun updateProfile(
        name: String,
        email: String,
        currentPassword: String,
        newPassword: String
    ): Result<UserDto> = safeCall {
        val request = UpdateProfileRequest(
            name = name,
            email = email,
            current_password = currentPassword.ifBlank { null },
            password = newPassword.ifBlank { null },
            password_confirmation = newPassword.ifBlank { null }
        )

        val response = api.updateProfile(request)
        val body = response.body()

        if (response.isSuccessful && body?.ok == true && body.user != null) {
            session.updateUser(body.user)
            Result.success(body.user)
        } else {
            Result.failure(apiError(response, body?.error, body?.messageAsString(), "No se pudo actualizar el perfil"))
        }
    }

    suspend fun uploadAvatar(context: Context, uri: Uri): Result<UserDto> = safeCall {
        val file = uriToTempFile(context, uri)

        val part = MultipartBody.Part.createFormData(
            "avatar",
            file.name,
            file.asRequestBody("image/*".toMediaTypeOrNull())
        )

        val response = api.uploadAvatar(part)
        val body = response.body()

        if (response.isSuccessful && body?.ok == true && body.user != null) {
            session.updateUser(body.user)
            Result.success(body.user)
        } else {
            Result.failure(apiError(response, body?.error, body?.messageAsString(), "No se pudo subir el avatar"))
        }
    }

    suspend fun getChats(): Result<List<ConversationDto>> = safeCall {
        val response = api.chats()
        val body = response.body()

        if (response.isSuccessful && body?.ok == true) {
            Result.success(body.conversations ?: emptyList())
        } else {
            Result.failure(apiError(response, body?.error, body?.messageAsString(), "No se pudieron cargar los chats"))
        }
    }

    suspend fun getMessages(conversationId: Int): Result<List<MessageDto>> = safeCall {
        val response = api.messages(conversationId)
        val body = response.body()

        if (response.isSuccessful && body?.ok == true) {
            Result.success(body.messages ?: emptyList())
        } else {
            Result.failure(apiError(response, body?.error, body?.messageAsString(), "No se pudieron cargar los mensajes"))
        }
    }

    suspend fun sendMessage(
        conversationId: Int,
        text: String,
        filesUris: List<Uri>,
        context: Context
    ): Result<Unit> = safeCall {
        val cleanText = text.trim()

        val textPart = if (cleanText.isNotBlank()) {
            cleanText.toRequestBody("text/plain".toMediaTypeOrNull())
        } else {
            null
        }

        val fileParts = filesUris.map { uri ->
            val file = uriToTempFile(context, uri, "attach")
            MultipartBody.Part.createFormData(
                "files[]",
                file.name,
                file.asRequestBody("application/octet-stream".toMediaTypeOrNull())
            )
        }

        val response = api.sendMessage(conversationId, textPart, fileParts)
        val body = response.body()

        if (response.isSuccessful && body?.ok == true) {
            Result.success(Unit)
        } else {
            Result.failure(
                apiError(
                    response,
                    body?.error,
                    body?.messageAsString(),
                    "No se pudo enviar el mensaje"
                )
            )
        }
    }

    suspend fun searchUsers(q: String): Result<List<UserDto>> = safeCall {
        val response = api.searchUsers(q)
        val body = response.body()

        if (response.isSuccessful && body?.ok == true) {
            Result.success(body.users ?: emptyList())
        } else {
            Result.failure(apiError(response, body?.error, body?.messageAsString(), "No se pudo buscar usuarios"))
        }
    }

    suspend fun startDirect(userId: Int): Result<Int> = safeCall {
        val response = api.startDirect(userId)
        val body = response.body()

        if (response.isSuccessful && body?.ok == true && body.conversation_id != null) {
            Result.success(body.conversation_id)
        } else {
            Result.failure(
                Exception(
                    body?.error
                        ?: body?.messageAsString()
                        ?: runCatching { response.errorBody()?.string() }.getOrNull()
                        ?: "No se pudo abrir el chat"
                )
            )
        }
    }

    suspend fun getFriends(q: String? = null): Result<ApiResponse<Unit>> = safeCall {
        val response = api.friends(q)
        val body = response.body()

        if (response.isSuccessful && body?.ok == true && body != null) {
            Result.success(body)
        } else {
            Result.failure(apiError(response, body?.error, body?.messageAsString(), "No se pudo cargar amigos"))
        }
    }

    suspend fun sendFriendRequest(userId: Int): Result<Unit> = safeCall {
        val response = api.sendFriendRequest(userId)
        val body = response.body()

        if (response.isSuccessful && body?.ok == true) {
            Result.success(Unit)
        } else {
            Result.failure(apiError(response, body?.error, body?.messageAsString(), "No se pudo enviar solicitud"))
        }
    }

    suspend fun acceptFriendRequest(requestId: Int): Result<Unit> = safeCall {
        val response = api.acceptFriendRequest(requestId)
        val body = response.body()

        if (response.isSuccessful && body?.ok == true) {
            Result.success(Unit)
        } else {
            Result.failure(apiError(response, body?.error, body?.messageAsString(), "No se pudo aceptar la solicitud"))
        }
    }

    suspend fun rejectFriendRequest(requestId: Int): Result<Unit> = safeCall {
        val response = api.rejectFriendRequest(requestId)
        val body = response.body()

        if (response.isSuccessful && body?.ok == true) {
            Result.success(Unit)
        } else {
            Result.failure(apiError(response, body?.error, body?.messageAsString(), "No se pudo rechazar la solicitud"))
        }
    }

    suspend fun aiChat(prompt: String, history: List<AiMessage>): Result<Pair<String, String?>> = safeCall {
        val response = api.aiChat(AiChatRequest(prompt, history))
        val body = response.body()

        if (response.isSuccessful && body?.ok == true && body.text != null) {
            Result.success(body.text to body.provider)
        } else {
            Result.failure(apiError(response, body?.error, body?.messageAsString(), "La IA no respondió"))
        }
    }

    suspend fun biometricChallenge(email: String, deviceId: String): Result<String> = safeCall {
        val response = api.biometricChallenge(BiometricChallengeRequest(email, deviceId))
        val body = response.body()

        if (response.isSuccessful && body?.ok == true && !body.challenge.isNullOrBlank()) {
            Result.success(body.challenge)
        } else {
            Result.failure(apiError(response, body?.error, body?.messageAsString(), "No se pudo solicitar el challenge"))
        }
    }

    suspend fun biometricVerify(email: String, deviceId: String, signatureBase64: String): Result<UserDto> = safeCall {
        val response = api.biometricVerify(BiometricVerifyRequest(email, deviceId, signatureBase64))
        val body = response.body()

        if (response.isSuccessful && body?.ok == true && body.user != null && !body.token.isNullOrBlank()) {
            session.save(body.token, body.user)
            Result.success(body.user)
        } else {
            Result.failure(apiError(response, body?.error, body?.messageAsString(), "No se pudo autenticar biométricamente"))
        }
    }

    suspend fun biometricRegister(deviceId: String, deviceName: String, publicKeyPem: String): Result<Unit> = safeCall {
        val response = api.biometricRegister(BiometricRegisterRequest(deviceId, deviceName, publicKeyPem))
        val body = response.body()

        if (response.isSuccessful && body?.ok == true) {
            Result.success(Unit)
        } else {
            Result.failure(apiError(response, body?.error, body?.messageAsString(), "No se pudo registrar la biometría"))
        }
    }

    suspend fun logout() {
        runCatching { api.logout() }
        session.clear()
    }
}