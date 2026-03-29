package com.kachbent.chatmovil.data

import okhttp3.MultipartBody
import okhttp3.RequestBody
import retrofit2.Response
import retrofit2.http.Body
import retrofit2.http.DELETE
import retrofit2.http.GET
import retrofit2.http.Multipart
import retrofit2.http.PATCH
import retrofit2.http.POST
import retrofit2.http.Part
import retrofit2.http.Path
import retrofit2.http.Query

interface ApiService {

    @POST("auth/login")
    suspend fun login(
        @Body request: LoginRequest
    ): Response<ApiResponse<Unit>>

    @POST("auth/register")
    suspend fun register(
        @Body request: RegisterRequest
    ): Response<ApiResponse<Unit>>

    @POST("auth/logout")
    suspend fun logout(): Response<ApiResponse<Unit>>

    @GET("me")
    suspend fun me(): Response<ApiResponse<Unit>>

    @GET("profile")
    suspend fun profile(): Response<ApiResponse<Unit>>

    @PATCH("profile")
    suspend fun updateProfile(
        @Body request: UpdateProfileRequest
    ): Response<ApiResponse<Unit>>

    @Multipart
    @POST("profile/avatar")
    suspend fun uploadAvatar(
        @Part avatar: MultipartBody.Part
    ): Response<ApiResponse<Unit>>

    @GET("chats")
    suspend fun chats(): Response<ApiResponse<Unit>>

    @GET("chats/{conversation}")
    suspend fun chat(
        @Path("conversation") conversationId: Int
    ): Response<ApiResponse<Unit>>

    @GET("chats/{conversation}/messages")
    suspend fun messages(
        @Path("conversation") conversationId: Int
    ): Response<ApiResponse<Unit>>

    @Multipart
    @POST("chats/{conversation}/send")
    suspend fun sendMessage(
        @Path("conversation") conversationId: Int,
        @Part("text") text: RequestBody?,
        @Part files: List<MultipartBody.Part>
    ): Response<ApiResponse<Unit>>

    @GET("users/search")
    suspend fun searchUsers(
        @Query("q") q: String
    ): Response<ApiResponse<Unit>>

    @POST("chats/start/{user}")
    suspend fun startDirect(
        @Path("user") userId: Int
    ): Response<ApiResponse<Unit>>

    @GET("friends")
    suspend fun friends(
        @Query("q") q: String? = null
    ): Response<ApiResponse<Unit>>

    @POST("friends/request/{user}")
    suspend fun sendFriendRequest(
        @Path("user") userId: Int
    ): Response<ApiResponse<Unit>>

    @POST("friends/accept/{friendRequest}")
    suspend fun acceptFriendRequest(
        @Path("friendRequest") requestId: Int
    ): Response<ApiResponse<Unit>>

    @POST("friends/reject/{friendRequest}")
    suspend fun rejectFriendRequest(
        @Path("friendRequest") requestId: Int
    ): Response<ApiResponse<Unit>>

    @DELETE("friends/remove/{user}")
    suspend fun removeFriend(
        @Path("user") userId: Int
    ): Response<ApiResponse<Unit>>

    @POST("ai/chat")
    suspend fun aiChat(
        @Body request: AiChatRequest
    ): Response<ApiResponse<Unit>>

    @POST("auth/biometric/challenge")
    suspend fun biometricChallenge(
        @Body request: BiometricChallengeRequest
    ): Response<ApiResponse<Unit>>

    @POST("auth/biometric/verify")
    suspend fun biometricVerify(
        @Body request: BiometricVerifyRequest
    ): Response<ApiResponse<Unit>>

    @POST("auth/biometric/register")
    suspend fun biometricRegister(
        @Body request: BiometricRegisterRequest
    ): Response<ApiResponse<Unit>>
}