package com.kachbent.chatmovil

import android.net.Uri
import android.os.Bundle
import android.widget.Toast
import androidx.activity.compose.rememberLauncherForActivityResult
import androidx.activity.compose.setContent
import androidx.activity.result.contract.ActivityResultContracts
import androidx.compose.foundation.background
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.AccountCircle
import androidx.compose.material.icons.filled.Add
import androidx.compose.material.icons.filled.ArrowBack
import androidx.compose.material.icons.filled.Face
import androidx.compose.material.icons.filled.Logout
import androidx.compose.material.icons.filled.Person
import androidx.compose.material.icons.filled.Psychology
import androidx.compose.material.icons.filled.Search
import androidx.compose.material3.AlertDialog
import androidx.compose.material3.Button
import androidx.compose.material3.Card
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.FloatingActionButton
import androidx.compose.material3.HorizontalDivider
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.Scaffold
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.material3.TopAppBar
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateListOf
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.saveable.rememberSaveable
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.layout.ContentScale
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.unit.dp
import androidx.fragment.app.FragmentActivity
import androidx.navigation.NavType
import androidx.navigation.compose.NavHost
import androidx.navigation.compose.composable
import androidx.navigation.compose.rememberNavController
import androidx.navigation.navArgument
import coil.compose.AsyncImage
import com.kachbent.chatmovil.biometric.BiometricHelper
import com.kachbent.chatmovil.data.AiMessage
import com.kachbent.chatmovil.data.ConversationDto
import com.kachbent.chatmovil.data.MessageDto
import com.kachbent.chatmovil.data.Repository
import com.kachbent.chatmovil.data.UserDto
import kotlinx.coroutines.launch
import java.net.URLDecoder
import java.net.URLEncoder
import java.nio.charset.StandardCharsets

class MainActivity : FragmentActivity() {
    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        val repository = Repository(applicationContext)

        setContent {
            MaterialTheme {
                ChatMovilApp(repository = repository, activity = this)
            }
        }
    }
}

@Composable
fun ChatMovilApp(repository: Repository, activity: FragmentActivity) {
    val navController = rememberNavController()
    val startDestination = if (repository.session.isLoggedIn()) "splash" else "login"

    NavHost(navController = navController, startDestination = startDestination) {
        composable("splash") {
            SplashScreen(
                repository = repository,
                onReady = {
                    navController.navigate("chats") {
                        popUpTo("splash") { inclusive = true }
                    }
                },
                onInvalid = {
                    navController.navigate("login") {
                        popUpTo("splash") { inclusive = true }
                    }
                }
            )
        }

        composable("login") {
            LoginScreen(
                repository = repository,
                activity = activity,
                onLogged = {
                    navController.navigate("chats") {
                        popUpTo("login") { inclusive = true }
                    }
                }
            )
        }

        composable("chats") {
            ChatsScreen(
                repository = repository,
                onOpenChat = { convId, title ->
                    val encoded = URLEncoder.encode(title, StandardCharsets.UTF_8.toString())
                    navController.navigate("chat/$convId/$encoded")
                },
                onOpenUsers = { navController.navigate("users") },
                onOpenAi = { navController.navigate("ai") },
                onOpenProfile = { navController.navigate("profile") }
            )
        }

        composable("users") {
            UsersScreen(
                repository = repository,
                onBack = { navController.popBackStack() },
                onOpenChat = { convId, title ->
                    val encoded = URLEncoder.encode(title, StandardCharsets.UTF_8.toString())
                    navController.navigate("chat/$convId/$encoded")
                }
            )
        }

        composable(
            route = "chat/{conversationId}/{title}",
            arguments = listOf(
                navArgument("conversationId") { type = NavType.IntType },
                navArgument("title") { type = NavType.StringType }
            )
        ) { backStackEntry ->
            val conversationId = backStackEntry.arguments?.getInt("conversationId") ?: 0
            val title = backStackEntry.arguments?.getString("title") ?: "Chat"

            ChatScreen(
                repository = repository,
                conversationId = conversationId,
                title = title,
                onBack = { navController.popBackStack() }
            )
        }

        composable("ai") {
            AiScreen(
                repository = repository,
                onBack = { navController.popBackStack() }
            )
        }

        composable("profile") {
            ProfileScreen(
                repository = repository,
                activity = activity,
                onBack = { navController.popBackStack() },
                onLogout = {
                    navController.navigate("login") {
                        popUpTo(0)
                    }
                }
            )
        }
    }
}

@Composable
fun SplashScreen(repository: Repository, onReady: () -> Unit, onInvalid: () -> Unit) {
    val context = LocalContext.current

    LaunchedEffect(Unit) {
        val me = repository.me()
        if (me.isSuccess) {
            onReady()
        } else {
            repository.session.clear()
            Toast.makeText(context, "Tu sesión expiró", Toast.LENGTH_SHORT).show()
            onInvalid()
        }
    }

    Box(
        modifier = Modifier.fillMaxSize(),
        contentAlignment = Alignment.Center
    ) {
        CircularProgressIndicator()
    }
}

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun LoginScreen(repository: Repository, activity: FragmentActivity, onLogged: () -> Unit) {
    val scope = rememberCoroutineScope()
    val context = LocalContext.current
    val biometric = remember { BiometricHelper(activity, repository) }

    var isRegister by rememberSaveable { mutableStateOf(false) }
    var name by rememberSaveable { mutableStateOf("") }
    var email by rememberSaveable { mutableStateOf(repository.session.getEmail()) }
    var password by rememberSaveable { mutableStateOf("") }
    var loading by rememberSaveable { mutableStateOf(false) }
    var error by rememberSaveable { mutableStateOf<String?>(null) }

    Scaffold(
        topBar = { TopAppBar(title = { Text("ChatMovilIA") }) }
    ) { padding ->
        Column(
            modifier = Modifier
                .fillMaxSize()
                .padding(padding)
                .padding(20.dp),
            verticalArrangement = Arrangement.Center
        ) {
            Text(
                text = if (isRegister) "Crear cuenta" else "Iniciar sesión",
                style = MaterialTheme.typography.headlineMedium,
                fontWeight = FontWeight.Bold
            )

            Spacer(modifier = Modifier.height(16.dp))

            if (isRegister) {
                OutlinedTextField(
                    value = name,
                    onValueChange = { name = it },
                    label = { Text("Nombre") },
                    modifier = Modifier.fillMaxWidth()
                )
                Spacer(modifier = Modifier.height(10.dp))
            }

            OutlinedTextField(
                value = email,
                onValueChange = { email = it },
                label = { Text("Correo") },
                keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Email),
                modifier = Modifier.fillMaxWidth()
            )

            Spacer(modifier = Modifier.height(10.dp))

            OutlinedTextField(
                value = password,
                onValueChange = { password = it },
                label = { Text("Contraseña") },
                modifier = Modifier.fillMaxWidth()
            )

            Spacer(modifier = Modifier.height(16.dp))

            Button(
                onClick = {
                    loading = true
                    error = null

                    scope.launch {
                        try {
                            val result = if (isRegister) {
                                repository.register(name, email, password)
                            } else {
                                repository.login(email, password)
                            }

                            loading = false

                            result.onSuccess {
                                Toast.makeText(context, "Bienvenido ${it.name}", Toast.LENGTH_SHORT).show()
                                onLogged()
                            }.onFailure {
                                error = it.message ?: "Error al iniciar sesión"
                            }
                        } catch (e: Throwable) {
                            loading = false
                            error = e.message ?: "Se produjo un error inesperado"
                            Toast.makeText(context, error, Toast.LENGTH_LONG).show()
                        }
                    }
                },
                modifier = Modifier.fillMaxWidth(),
                enabled = !loading
            ) {
                Text(if (isRegister) "Registrarme" else "Entrar")
            }

            Spacer(modifier = Modifier.height(8.dp))

            if (biometric.isAvailable()) {
                Button(
                    onClick = {
                        if (email.isBlank()) {
                            error = "Escribe tu correo para usar biometría"
                            return@Button
                        }

                        biometric.loginWithBiometric(email) { result ->
                            result.onSuccess {
                                onLogged()
                            }.onFailure {
                                error = it.message ?: "No se pudo iniciar con biometría"
                            }
                        }
                    },
                    modifier = Modifier.fillMaxWidth(),
                    enabled = !loading
                ) {
                    Icon(Icons.Default.Face, contentDescription = null)
                    Spacer(modifier = Modifier.size(8.dp))
                    Text("Entrar con huella o rostro")
                }
            }

            Spacer(modifier = Modifier.height(8.dp))

            TextButton(onClick = { isRegister = !isRegister }) {
                Text(if (isRegister) "Ya tengo cuenta" else "Crear cuenta nueva")
            }

            if (loading) {
                Spacer(modifier = Modifier.height(16.dp))
                CircularProgressIndicator()
            }

            error?.let {
                Spacer(modifier = Modifier.height(12.dp))
                Text(it, color = MaterialTheme.colorScheme.error)
            }
        }
    }
}

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun ChatsScreen(
    repository: Repository,
    onOpenChat: (Int, String) -> Unit,
    onOpenUsers: () -> Unit,
    onOpenAi: () -> Unit,
    onOpenProfile: () -> Unit
) {
    val scope = rememberCoroutineScope()

    var loading by remember { mutableStateOf(true) }
    var error by remember { mutableStateOf<String?>(null) }
    var chats by remember { mutableStateOf<List<ConversationDto>>(emptyList()) }

    fun load() {
        scope.launch {
            loading = true

            repository.getChats()
                .onSuccess {
                    chats = it
                    error = null
                }
                .onFailure {
                    error = it.message ?: "No se pudieron cargar los chats"
                }

            loading = false
        }
    }

    LaunchedEffect(Unit) { load() }

    Scaffold(
        topBar = {
            TopAppBar(
                title = { Text("Chats") },
                actions = {
                    IconButton(onClick = onOpenAi) {
                        Icon(Icons.Default.Psychology, contentDescription = "IA")
                    }
                    IconButton(onClick = onOpenProfile) {
                        Icon(Icons.Default.Person, contentDescription = "Perfil")
                    }
                }
            )
        },
        floatingActionButton = {
            FloatingActionButton(onClick = onOpenUsers) {
                Icon(Icons.Default.Add, contentDescription = "Nuevo chat")
            }
        }
    ) { padding ->
        Box(
            modifier = Modifier
                .fillMaxSize()
                .padding(padding)
        ) {
            when {
                loading -> {
                    Box(
                        modifier = Modifier.fillMaxSize(),
                        contentAlignment = Alignment.Center
                    ) {
                        CircularProgressIndicator()
                    }
                }

                error != null -> {
                    ErrorView(message = error!!, onRetry = { load() })
                }

                else -> {
                    LazyColumn {
                        items(chats) { conv ->
                            ConversationItem(conv) {
                                onOpenChat(conv.id, conv.title ?: conv.name ?: "Chat")
                            }
                            HorizontalDivider()
                        }
                    }
                }
            }
        }
    }
}

@Composable
fun ConversationItem(conv: ConversationDto, onClick: () -> Unit) {
    Row(
        modifier = Modifier
            .fillMaxWidth()
            .clickable(onClick = onClick)
            .padding(16.dp),
        verticalAlignment = Alignment.CenterVertically
    ) {
        AvatarImage(conv.avatar_url)
        Spacer(modifier = Modifier.size(12.dp))

        Column(modifier = Modifier.weight(1f)) {
            Text(
                text = conv.title ?: conv.name ?: "Chat",
                fontWeight = FontWeight.Bold
            )
            Text(
                text = conv.last_message?.text ?: "Sin mensajes",
                maxLines = 1
            )
        }

        Text(conv.last_message?.created_at?.takeLast(8) ?: "")
    }
}

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun UsersScreen(
    repository: Repository,
    onBack: () -> Unit,
    onOpenChat: (Int, String) -> Unit
) {
    val scope = rememberCoroutineScope()
    val context = LocalContext.current

    var query by rememberSaveable { mutableStateOf("") }
    var users by remember { mutableStateOf<List<UserDto>>(emptyList()) }
    var loading by remember { mutableStateOf(false) }
    var dialogUser by remember { mutableStateOf<UserDto?>(null) }
    var toastMessage by remember { mutableStateOf<String?>(null) }

    Scaffold(
        topBar = {
            TopAppBar(
                title = { Text("Buscar usuarios") },
                navigationIcon = {
                    IconButton(onClick = onBack) {
                        Icon(Icons.Default.ArrowBack, contentDescription = null)
                    }
                }
            )
        }
    ) { padding ->
        Column(
            modifier = Modifier
                .fillMaxSize()
                .padding(padding)
                .padding(16.dp)
        ) {
            OutlinedTextField(
                value = query,
                onValueChange = { query = it },
                modifier = Modifier.fillMaxWidth(),
                label = { Text("Buscar por nombre o correo") },
                trailingIcon = {
                    IconButton(
                        onClick = {
                            loading = true
                            scope.launch {
                                repository.searchUsers(query)
                                    .onSuccess { users = it }
                                    .onFailure { toastMessage = it.message ?: "No se pudo buscar" }
                                loading = false
                            }
                        }
                    ) {
                        Icon(Icons.Default.Search, contentDescription = null)
                    }
                }
            )

            Spacer(modifier = Modifier.height(12.dp))

            if (loading) {
                CircularProgressIndicator()
            }

            LazyColumn {
                items(users) { user ->
                    Card(
                        modifier = Modifier
                            .fillMaxWidth()
                            .padding(vertical = 6.dp)
                            .clickable { dialogUser = user }
                    ) {
                        Row(
                            modifier = Modifier
                                .fillMaxWidth()
                                .padding(14.dp),
                            verticalAlignment = Alignment.CenterVertically
                        ) {
                            AvatarImage(user.avatar_url)
                            Spacer(modifier = Modifier.size(12.dp))
                            Column {
                                Text(user.name, fontWeight = FontWeight.Bold)
                                Text(user.email)
                            }
                        }
                    }
                }
            }
        }
    }

    dialogUser?.let { user ->
        AlertDialog(
            onDismissRequest = { dialogUser = null },
            title = { Text(user.name) },
            text = { Text(user.email) },
            confirmButton = {
                TextButton(
                    onClick = {
                        scope.launch {
                            repository.startDirect(user.id)
                                .onSuccess { convId ->
                                    dialogUser = null
                                    onOpenChat(convId, user.name)
                                }
                                .onFailure { toastMessage = it.message ?: "No se pudo abrir el chat" }
                        }
                    }
                ) {
                    Text("Abrir chat")
                }
            },
            dismissButton = {
                TextButton(
                    onClick = {
                        scope.launch {
                            repository.sendFriendRequest(user.id)
                                .onSuccess { toastMessage = "Solicitud enviada" }
                                .onFailure { toastMessage = it.message ?: "No se pudo enviar solicitud" }
                            dialogUser = null
                        }
                    }
                ) {
                    Text("Agregar")
                }
            }
        )
    }

    LaunchedEffect(toastMessage) {
        toastMessage?.let {
            Toast.makeText(context, it, Toast.LENGTH_SHORT).show()
            toastMessage = null
        }
    }
}

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun ChatScreen(
    repository: Repository,
    conversationId: Int,
    title: String,
    onBack: () -> Unit
) {
    val scope = rememberCoroutineScope()
    val context = LocalContext.current

    var loading by remember { mutableStateOf(true) }
    var messages by remember { mutableStateOf<List<MessageDto>>(emptyList()) }
    var text by rememberSaveable { mutableStateOf("") }
    val attachments = remember { mutableStateListOf<Uri>() }

    val picker = rememberLauncherForActivityResult(
        ActivityResultContracts.GetMultipleContents()
    ) { uris ->
        attachments.clear()
        attachments.addAll(uris)
    }

    fun load() {
        scope.launch {
            loading = true
            repository.getMessages(conversationId)
                .onSuccess { messages = it }
                .onFailure { Toast.makeText(context, it.message, Toast.LENGTH_SHORT).show() }
            loading = false
        }
    }

    LaunchedEffect(conversationId) { load() }

    Scaffold(
        topBar = {
            TopAppBar(
                title = {
                    Text(URLDecoder.decode(title, StandardCharsets.UTF_8.toString()))
                },
                navigationIcon = {
                    IconButton(onClick = onBack) {
                        Icon(Icons.Default.ArrowBack, contentDescription = null)
                    }
                }
            )
        }
    ) { padding ->
        Column(
            modifier = Modifier
                .fillMaxSize()
                .padding(padding)
        ) {
            if (loading) {
                Box(
                    modifier = Modifier
                        .weight(1f)
                        .fillMaxWidth(),
                    contentAlignment = Alignment.Center
                ) {
                    CircularProgressIndicator()
                }
            } else {
                LazyColumn(
                    modifier = Modifier
                        .weight(1f)
                        .fillMaxWidth()
                        .padding(12.dp)
                ) {
                    items(messages) { msg ->
                        val mine = msg.sender_id == repository.session.getUserId()

                        Row(
                            modifier = Modifier.fillMaxWidth(),
                            horizontalArrangement = if (mine) Arrangement.End else Arrangement.Start
                        ) {
                            Card(
                                modifier = Modifier
                                    .padding(vertical = 4.dp)
                                    .fillMaxWidth(0.8f)
                            ) {
                                Column(modifier = Modifier.padding(12.dp)) {
                                    if (!mine) {
                                        Text(
                                            text = msg.sender_name ?: "",
                                            fontWeight = FontWeight.Bold
                                        )
                                    }

                                    Text(
                                        text = msg.text ?: if (msg.attachments.isNotEmpty()) "Adjunto" else ""
                                    )

                                    if (msg.attachments.isNotEmpty()) {
                                        Spacer(modifier = Modifier.height(6.dp))
                                        msg.attachments.forEach { att ->
                                            Text("📎 ${att.name ?: "archivo"}")
                                        }
                                    }
                                }
                            }
                        }
                    }
                }
            }

            if (attachments.isNotEmpty()) {
                Text(
                    text = "Adjuntos: ${attachments.size}",
                    modifier = Modifier.padding(horizontal = 16.dp, vertical = 4.dp),
                    color = MaterialTheme.colorScheme.primary
                )
            }

            Row(
                modifier = Modifier
                    .fillMaxWidth()
                    .padding(12.dp),
                verticalAlignment = Alignment.CenterVertically
            ) {
                IconButton(onClick = { picker.launch("*/*") }) {
                    Icon(Icons.Default.Add, contentDescription = null)
                }

                OutlinedTextField(
                    value = text,
                    onValueChange = { text = it },
                    modifier = Modifier.weight(1f),
                    label = { Text("Mensaje") }
                )

                Spacer(modifier = Modifier.size(8.dp))

                Button(
                    onClick = {
                        scope.launch {
                            repository.sendMessage(
                                conversationId = conversationId,
                                text = text,
                                filesUris = attachments.toList(),
                                context = context
                            ).onSuccess {
                                text = ""
                                attachments.clear()
                                load()
                            }.onFailure {
                                Toast.makeText(context, it.message, Toast.LENGTH_SHORT).show()
                            }
                        }
                    }
                ) {
                    Text("Enviar")
                }
            }
        }
    }
}

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun AiScreen(repository: Repository, onBack: () -> Unit) {
    val scope = rememberCoroutineScope()
    val context = LocalContext.current

    var prompt by rememberSaveable { mutableStateOf("") }
    val history = remember { mutableStateListOf<AiMessage>() }
    var loading by remember { mutableStateOf(false) }

    Scaffold(
        topBar = {
            TopAppBar(
                title = { Text("IA") },
                navigationIcon = {
                    IconButton(onClick = onBack) {
                        Icon(Icons.Default.ArrowBack, contentDescription = null)
                    }
                }
            )
        }
    ) { padding ->
        Column(
            modifier = Modifier
                .fillMaxSize()
                .padding(padding)
        ) {
            LazyColumn(
                modifier = Modifier
                    .weight(1f)
                    .padding(12.dp)
            ) {
                items(history) { msg ->
                    val mine = msg.role == "user"

                    Row(
                        modifier = Modifier.fillMaxWidth(),
                        horizontalArrangement = if (mine) Arrangement.End else Arrangement.Start
                    ) {
                        Card(
                            modifier = Modifier
                                .padding(vertical = 4.dp)
                                .fillMaxWidth(0.82f)
                        ) {
                            Column(modifier = Modifier.padding(12.dp)) {
                                Text(
                                    text = if (mine) "Tú" else "IA",
                                    fontWeight = FontWeight.Bold
                                )
                                Spacer(modifier = Modifier.height(4.dp))
                                Text(msg.content)
                            }
                        }
                    }
                }
            }

            Row(
                modifier = Modifier
                    .fillMaxWidth()
                    .padding(12.dp),
                verticalAlignment = Alignment.CenterVertically
            ) {
                OutlinedTextField(
                    value = prompt,
                    onValueChange = { prompt = it },
                    modifier = Modifier.weight(1f),
                    label = { Text("Pregúntale a la IA") }
                )

                Spacer(modifier = Modifier.size(8.dp))

                Button(
                    onClick = {
                        if (prompt.isBlank()) return@Button

                        val userText = prompt
                        prompt = ""
                        history.add(AiMessage("user", userText))
                        loading = true

                        scope.launch {
                            repository.aiChat(userText, history.toList())
                                .onSuccess { (text, provider) ->
                                    history.add(AiMessage("assistant", text))
                                    provider?.let {
                                        Toast.makeText(context, "Proveedor: $it", Toast.LENGTH_SHORT).show()
                                    }
                                }
                                .onFailure {
                                    Toast.makeText(context, it.message, Toast.LENGTH_SHORT).show()
                                }

                            loading = false
                        }
                    }
                ) {
                    Text("Enviar")
                }
            }

            if (loading) {
                Row(
                    modifier = Modifier
                        .fillMaxWidth()
                        .padding(bottom = 12.dp),
                    horizontalArrangement = Arrangement.Center
                ) {
                    CircularProgressIndicator()
                }
            }
        }
    }
}

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun ProfileScreen(
    repository: Repository,
    activity: FragmentActivity,
    onBack: () -> Unit,
    onLogout: () -> Unit
) {
    val scope = rememberCoroutineScope()
    val context = LocalContext.current
    val biometric = remember { BiometricHelper(activity, repository) }

    var loading by remember { mutableStateOf(true) }
    var user by remember { mutableStateOf<UserDto?>(null) }
    var name by rememberSaveable { mutableStateOf("") }
    var email by rememberSaveable { mutableStateOf("") }
    var currentPassword by rememberSaveable { mutableStateOf("") }
    var newPassword by rememberSaveable { mutableStateOf("") }

    val imagePicker = rememberLauncherForActivityResult(
        ActivityResultContracts.GetContent()
    ) { uri ->
        if (uri != null) {
            scope.launch {
                repository.uploadAvatar(context, uri)
                    .onSuccess {
                        user = it
                        name = it.name
                        email = it.email
                        Toast.makeText(context, "Avatar actualizado", Toast.LENGTH_SHORT).show()
                    }
                    .onFailure {
                        Toast.makeText(context, it.message, Toast.LENGTH_SHORT).show()
                    }
            }
        }
    }

    LaunchedEffect(Unit) {
        repository.getProfile()
            .onSuccess {
                user = it
                name = it.name
                email = it.email
            }
            .onFailure {
                Toast.makeText(context, it.message, Toast.LENGTH_SHORT).show()
            }

        loading = false
    }

    Scaffold(
        topBar = {
            TopAppBar(
                title = { Text("Perfil") },
                navigationIcon = {
                    IconButton(onClick = onBack) {
                        Icon(Icons.Default.ArrowBack, contentDescription = null)
                    }
                },
                actions = {
                    IconButton(
                        onClick = {
                            scope.launch {
                                repository.logout()
                                onLogout()
                            }
                        }
                    ) {
                        Icon(Icons.Default.Logout, contentDescription = null)
                    }
                }
            )
        }
    ) { padding ->
        if (loading) {
            Box(
                modifier = Modifier
                    .fillMaxSize()
                    .padding(padding),
                contentAlignment = Alignment.Center
            ) {
                CircularProgressIndicator()
            }
        } else {
            Column(
                modifier = Modifier
                    .fillMaxSize()
                    .padding(padding)
                    .padding(16.dp)
            ) {
                Box(
                    modifier = Modifier.fillMaxWidth(),
                    contentAlignment = Alignment.Center
                ) {
                    Column(horizontalAlignment = Alignment.CenterHorizontally) {
                        LargeAvatar(user?.avatar_url)
                        TextButton(onClick = { imagePicker.launch("image/*") }) {
                            Text("Cambiar foto")
                        }
                    }
                }

                OutlinedTextField(
                    value = name,
                    onValueChange = { name = it },
                    label = { Text("Nombre") },
                    modifier = Modifier.fillMaxWidth()
                )

                Spacer(modifier = Modifier.height(10.dp))

                OutlinedTextField(
                    value = email,
                    onValueChange = { email = it },
                    label = { Text("Correo") },
                    modifier = Modifier.fillMaxWidth()
                )

                Spacer(modifier = Modifier.height(10.dp))

                OutlinedTextField(
                    value = currentPassword,
                    onValueChange = { currentPassword = it },
                    label = { Text("Contraseña actual") },
                    modifier = Modifier.fillMaxWidth()
                )

                Spacer(modifier = Modifier.height(10.dp))

                OutlinedTextField(
                    value = newPassword,
                    onValueChange = { newPassword = it },
                    label = { Text("Nueva contraseña") },
                    modifier = Modifier.fillMaxWidth()
                )

                Spacer(modifier = Modifier.height(12.dp))

                Button(
                    onClick = {
                        scope.launch {
                            repository.updateProfile(name, email, currentPassword, newPassword)
                                .onSuccess {
                                    user = it
                                    Toast.makeText(context, "Perfil actualizado", Toast.LENGTH_SHORT).show()
                                    currentPassword = ""
                                    newPassword = ""
                                }
                                .onFailure {
                                    Toast.makeText(context, it.message, Toast.LENGTH_SHORT).show()
                                }
                        }
                    },
                    modifier = Modifier.fillMaxWidth()
                ) {
                    Text("Guardar cambios")
                }

                Spacer(modifier = Modifier.height(8.dp))

                if (biometric.isAvailable()) {
                    Button(
                        onClick = {
                            val userEmail = email.ifBlank { repository.session.getEmail() }
                            biometric.enableBiometric(userEmail) { result ->
                                result.onSuccess {
                                    Toast.makeText(context, "Biometría activada", Toast.LENGTH_SHORT).show()
                                }.onFailure {
                                    Toast.makeText(context, it.message, Toast.LENGTH_SHORT).show()
                                }
                            }
                        },
                        modifier = Modifier.fillMaxWidth()
                    ) {
                        Icon(Icons.Default.Face, contentDescription = null)
                        Spacer(modifier = Modifier.size(8.dp))
                        Text("Activar huella o rostro")
                    }
                }
            }
        }
    }
}

@Composable
fun ErrorView(message: String, onRetry: () -> Unit) {
    Box(
        modifier = Modifier.fillMaxSize(),
        contentAlignment = Alignment.Center
    ) {
        Column(horizontalAlignment = Alignment.CenterHorizontally) {
            Text(message)
            Spacer(modifier = Modifier.height(8.dp))
            Button(onClick = onRetry) {
                Text("Reintentar")
            }
        }
    }
}

@Composable
fun AvatarImage(url: String?) {
    if (!url.isNullOrBlank()) {
        AsyncImage(
            model = url,
            contentDescription = null,
            modifier = Modifier
                .size(52.dp)
                .clip(CircleShape),
            contentScale = ContentScale.Crop
        )
    } else {
        Box(
            modifier = Modifier
                .size(52.dp)
                .clip(CircleShape)
                .background(MaterialTheme.colorScheme.primaryContainer),
            contentAlignment = Alignment.Center
        ) {
            Icon(
                Icons.Default.AccountCircle,
                contentDescription = null,
                modifier = Modifier.size(32.dp)
            )
        }
    }
}

@Composable
fun LargeAvatar(url: String?) {
    if (!url.isNullOrBlank()) {
        AsyncImage(
            model = url,
            contentDescription = null,
            modifier = Modifier
                .size(120.dp)
                .clip(CircleShape),
            contentScale = ContentScale.Crop
        )
    } else {
        Box(
            modifier = Modifier
                .size(120.dp)
                .clip(CircleShape)
                .background(MaterialTheme.colorScheme.primaryContainer),
            contentAlignment = Alignment.Center
        ) {
            Icon(
                Icons.Default.AccountCircle,
                contentDescription = null,
                modifier = Modifier.size(70.dp)
            )
        }
    }
}