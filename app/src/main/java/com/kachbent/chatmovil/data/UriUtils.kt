package com.kachbent.chatmovil.data

import android.content.Context
import android.net.Uri
import java.io.File

fun uriToTempFile(context: Context, uri: Uri, prefix: String = "upload"): File {
    val input = context.contentResolver.openInputStream(uri) ?: error("No se pudo abrir el archivo")
    val suffix = context.contentResolver.getType(uri)?.substringAfterLast('/')?.let { ".$it" } ?: ".tmp"
    val file = File.createTempFile(prefix, suffix, context.cacheDir)
    input.use { inputStream ->
        file.outputStream().use { output ->
            inputStream.copyTo(output)
        }
    }
    return file
}
