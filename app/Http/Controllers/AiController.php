<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\Message;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AiController extends Controller
{
    public function ask(Request $request, Conversation $conversation)
    {
        $me = $request->user();
        abort_unless($conversation->participants()->where('user_id', $me->id)->exists(), 403);

        $data = $request->validate([
            'prompt' => ['required','string','max:2000'],
        ]);

        // ✅ HuggingFace Router (OpenAI-compatible)
        $hfToken = env('HF_TOKEN');
        if (!$hfToken) {
            return response()->json(['ok'=>false,'error'=>'Falta configurar HF_TOKEN en .env'], 500);
        }

        $model = env('HF_MODEL', 'katanemo/Arch-Router-1.5B:hf-inference');
        $baseUrl = rtrim(env('HF_BASE_URL', 'https://router.huggingface.co/v1'), '/');
        $url = $baseUrl . '/chat/completions';

        // Contexto (últimos 8 mensajes)
        $recent = Message::where('conversation_id', $conversation->id)
            ->orderByDesc('id')
            ->limit(8)
            ->get()
            ->reverse()
            ->map(function ($m) use ($me) {
                $role = ((int)$m->sender_id === (int)$me->id) ? 'user' : 'assistant';
                $text = $m->body ?? $m->bodyPlain() ?? '';
                return ['role' => $role, 'content' => $text];
            })
            ->values()
            ->all();

        $messages = array_merge(
            [[
                'role' => 'system',
                'content' => 'Eres un asistente dentro de un chat. Responde en español, breve y útil. Si falta contexto, pregunta. No inventes datos.'
            ]],
            $recent,
            [[ 'role' => 'user', 'content' => trim($data['prompt']) ]]
        );

        try {
            $resp = Http::withToken($hfToken)
                ->acceptJson()
                ->timeout(60)
                ->post($url, [
                    'model' => $model,
                    'messages' => $messages,
                    'temperature' => (float) env('HF_TEMPERATURE', 0.5),
                    'max_tokens' => (int) env('HF_MAX_TOKENS', 220),
                ]);

            if (!$resp->ok()) {
                Log::warning('HF error '.$resp->status().': '.$resp->body());
                return response()->json([
                    'ok' => false,
                    'error' => 'La IA no pudo responder (HF '.$resp->status().'). Intenta de nuevo.'
                ], 500);
            }

            $json = $resp->json();
            $out = $json['choices'][0]['message']['content'] ?? '';
            $out = trim((string)$out);
            if ($out === '') $out = '(Sin respuesta)';

            // ✅ No guardamos en messages para evitar problemas de esquemas/SQLite.
            // La IA vive sólo en su panel.
            return response()->json(['ok'=>true,'text'=>$out]);

        } catch (\Throwable $e) {
            Log::error('HF exception: '.$e->getMessage());
            return response()->json(['ok'=>false,'error'=>'Falló IA. Intenta de nuevo.'], 500);
        }
    }
}
