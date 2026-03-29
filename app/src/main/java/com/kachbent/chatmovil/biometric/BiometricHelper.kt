package com.kachbent.chatmovil.biometric

import android.os.Build
import android.provider.Settings
import android.util.Base64
import androidx.biometric.BiometricManager
import androidx.biometric.BiometricPrompt
import androidx.fragment.app.FragmentActivity
import com.kachbent.chatmovil.data.Repository
import kotlinx.coroutines.CoroutineScope
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.launch
import java.security.KeyPairGenerator
import java.security.KeyStore
import java.security.Signature
import java.security.spec.RSAKeyGenParameterSpec
import javax.security.auth.x500.X500Principal
import android.security.keystore.KeyGenParameterSpec
import android.security.keystore.KeyProperties

class BiometricHelper(
    private val activity: FragmentActivity,
    private val repository: Repository,
) {
    private val alias = "chatmovil_bio_key"

    fun isAvailable(): Boolean {
        val manager = BiometricManager.from(activity)
        val authenticators = BiometricManager.Authenticators.BIOMETRIC_STRONG or BiometricManager.Authenticators.BIOMETRIC_WEAK
        return manager.canAuthenticate(authenticators) == BiometricManager.BIOMETRIC_SUCCESS
    }

    fun deviceId(): String = Settings.Secure.getString(activity.contentResolver, Settings.Secure.ANDROID_ID) ?: "android-device"

    fun deviceName(): String = "${Build.MANUFACTURER} ${Build.MODEL}".trim()

    fun enableBiometric(email: String, onResult: (Result<Unit>) -> Unit) {
        try {
            val publicKeyPem = ensureKeyPairAndGetPublicPem()
            CoroutineScope(Dispatchers.Main).launch {
                onResult(repository.biometricRegister(deviceId(), deviceName(), publicKeyPem))
            }
        } catch (e: Exception) {
            onResult(Result.failure(e))
        }
    }

    fun loginWithBiometric(email: String, onResult: (Result<Unit>) -> Unit) {
        CoroutineScope(Dispatchers.Main).launch {
            val challengeResult = repository.biometricChallenge(email, deviceId())
            challengeResult.onFailure {
                onResult(Result.failure(it))
                return@launch
            }

            val signature = getSignatureForSigning()
            val prompt = BiometricPrompt(
                activity,
                activity.mainExecutor,
                object : BiometricPrompt.AuthenticationCallback() {
                    override fun onAuthenticationSucceeded(result: BiometricPrompt.AuthenticationResult) {
                        try {
                            val crypto = result.cryptoObject?.signature ?: signature
                            crypto.update(challengeResult.getOrNull()!!.toByteArray(Charsets.UTF_8))
                            val signed = crypto.sign()
                            val signature64 = Base64.encodeToString(signed, Base64.NO_WRAP)
                            CoroutineScope(Dispatchers.Main).launch {
                                val verify = repository.biometricVerify(email, deviceId(), signature64)
                                onResult(verify.map { Unit })
                            }
                        } catch (e: Exception) {
                            onResult(Result.failure(e))
                        }
                    }

                    override fun onAuthenticationError(errorCode: Int, errString: CharSequence) {
                        onResult(Result.failure(Exception(errString.toString())))
                    }
                }
            )

            val promptInfo = BiometricPrompt.PromptInfo.Builder()
                .setTitle("Entrar con huella o rostro")
                .setSubtitle("Autentícate para continuar")
                .setNegativeButtonText("Cancelar")
                .build()

            prompt.authenticate(promptInfo, BiometricPrompt.CryptoObject(signature))
        }
    }

    private fun ensureKeyPairAndGetPublicPem(): String {
        val keyStore = KeyStore.getInstance("AndroidKeyStore").apply { load(null) }
        if (!keyStore.containsAlias(alias)) {
            val generator = KeyPairGenerator.getInstance(KeyProperties.KEY_ALGORITHM_RSA, "AndroidKeyStore")
            val spec = KeyGenParameterSpec.Builder(
                alias,
                KeyProperties.PURPOSE_SIGN or KeyProperties.PURPOSE_VERIFY,
            )
                .setDigests(KeyProperties.DIGEST_SHA256, KeyProperties.DIGEST_SHA512)
                .setSignaturePaddings(KeyProperties.SIGNATURE_PADDING_RSA_PKCS1)
                .setAlgorithmParameterSpec(RSAKeyGenParameterSpec(2048, RSAKeyGenParameterSpec.F4))
                .setCertificateSubject(X500Principal("CN=ChatMovilIA"))
                .setCertificateSerialNumber(java.math.BigInteger.ONE)
                .setUserAuthenticationRequired(true)
                .build()
            generator.initialize(spec)
            generator.generateKeyPair()
        }
        val cert = keyStore.getCertificate(alias) ?: error("No se pudo obtener la llave pública")
        val encoded = Base64.encodeToString(cert.publicKey.encoded, Base64.NO_WRAP)
        val chunks = encoded.chunked(64).joinToString("\n")
        return "-----BEGIN PUBLIC KEY-----\n$chunks\n-----END PUBLIC KEY-----"
    }

    private fun getSignatureForSigning(): Signature {
        val keyStore = KeyStore.getInstance("AndroidKeyStore").apply { load(null) }
        val privateKey = keyStore.getKey(alias, null) ?: error("Primero activa la biometría")
        return Signature.getInstance("SHA256withRSA").apply {
            initSign(privateKey as java.security.PrivateKey)
        }
    }
}
