package com.kachbent.chatmovil.data

import android.content.Context
import android.content.SharedPreferences

class SessionManager(context: Context) {
    private val prefs: SharedPreferences = context.getSharedPreferences("chat_movil_session", Context.MODE_PRIVATE)

    fun save(token: String, user: UserDto) {
        prefs.edit()
            .putString("token", token)
            .putInt("user_id", user.id)
            .putString("name", user.name)
            .putString("email", user.email)
            .putString("avatar_url", user.avatar_url)
            .apply()
    }

    fun updateUser(user: UserDto) {
        prefs.edit()
            .putInt("user_id", user.id)
            .putString("name", user.name)
            .putString("email", user.email)
            .putString("avatar_url", user.avatar_url)
            .apply()
    }

    fun getToken(): String? = prefs.getString("token", null)
    fun getUserId(): Int = prefs.getInt("user_id", 0)
    fun getEmail(): String = prefs.getString("email", "") ?: ""
    fun getName(): String = prefs.getString("name", "") ?: ""
    fun getAvatarUrl(): String? = prefs.getString("avatar_url", null)
    fun isLoggedIn(): Boolean = !getToken().isNullOrBlank()

    fun clear() {
        prefs.edit().clear().apply()
    }
}
