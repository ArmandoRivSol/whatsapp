package com.kachbent.chatmovil.data

import com.google.gson.JsonElement

data class LoginRequest(
    val email: String,
    val password: String
)

data class RegisterRequest(
    val name: String,
    val email: String,
    val password: String
)

data class UpdateProfileRequest(
    val name: String? = null,
    val email: String? = null,
    val current_password: String? = null,
    val password: String? = null,
    val password_confirmation: String? = null
)

data class AiMessage(
    val role: String,
    val content: String
)

data class AiChatRequest(
    val prompt: String,
    val messages: List<AiMessage> = emptyList()
)

data class BiometricChallengeRequest(
    val email: String,
    val device_id: String
)

data class BiometricVerifyRequest(
    val email: String,
    val device_id: String,
    val signature_base64: String
)

data class BiometricRegisterRequest(
    val device_id: String,
    val device_name: String,
    val public_key_pem: String
)

data class UserDto(
    val id: Int,
    val name: String,
    val email: String,
    val avatar_path: String? = null,
    val avatar_url: String? = null,
    val must_change_password: Boolean? = null
)

data class LastMessageDto(
    val id: Int? = null,
    val sender_id: Int? = null,
    val sender_name: String? = null,
    val type: String? = null,
    val text: String? = null,
    val created_at: String? = null
)

data class ConversationDto(
    val id: Int,
    val type: String? = null,
    val name: String? = null,
    val title: String? = null,
    val avatar_url: String? = null,
    val participants: List<UserDto> = emptyList(),
    val other_user: UserDto? = null,
    val last_message: LastMessageDto? = null,
    val updated_at: String? = null
)

data class AttachmentDto(
    val id: Int? = null,
    val name: String? = null,
    val mime: String? = null,
    val size: Long? = null,
    val url: String? = null
)

data class MessageDto(
    val id: Int,
    val sender_id: Int,
    val sender_name: String? = null,
    val sender_avatar_url: String? = null,
    val type: String? = null,
    val text: String? = null,
    val created_at: String? = null,
    val attachments: List<AttachmentDto> = emptyList()
)

data class FriendRequestItemDto(
    val id: Int,
    val status: String? = null,
    val sender: UserDto? = null,
    val receiver: UserDto? = null
)

data class ApiResponse<T>(
    val ok: Boolean? = null,
    val error: String? = null,
    val message: JsonElement? = null,

    val token: String? = null,
    val user: UserDto? = null,

    val users: List<UserDto>? = null,
    val friends: List<UserDto>? = null,
    val incoming: List<FriendRequestItemDto>? = null,
    val outgoing: List<FriendRequestItemDto>? = null,

    val conversations: List<ConversationDto>? = null,
    val conversation: ConversationDto? = null,
    val conversation_id: Int? = null,

    val messages: List<MessageDto>? = null,
    val text: String? = null,
    val provider: String? = null,

    val challenge: String? = null,
    val expires_in: Int? = null
) {
    fun messageAsString(): String? {
        if (message == null || message.isJsonNull) return null
        return if (message.isJsonPrimitive && message.asJsonPrimitive.isString) {
            message.asString
        } else {
            null
        }
    }
}