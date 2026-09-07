<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * AIService — Dynamic multi-provider AI wrapper for STAR DR System.
 *
 * Supported drivers (set AI_DRIVER in .env):
 *   anthropic        → Anthropic Claude (default)
 *   openai           → OpenAI GPT models
 *   gemini           → Google Gemini
 *   huggingface      → Hugging Face Inference API
 *   ollama           → Self-hosted Ollama (no API key needed)
 *   openai_compatible→ Any OpenAI-compatible API (Groq, Together, LM Studio,
 *                       Mistral, DeepSeek, Perplexity, etc.)
 *
 * Minimal .env setup (any provider):
 *   AI_DRIVER=openai
 *   AI_API_KEY=sk-xxxx
 *   AI_MODEL=gpt-4o-mini
 *
 * ENHANCEMENTS (this version):
 *   - Deterministic output: every provider call now sends temperature=0
 *     (configurable via AI_TEMPERATURE) so the same question produces the
 *     same wording instead of a different answer every time.
 *   - Response caching: identical (driver + model + system + messages)
 *     requests are served from cache for AI_CACHE_TTL seconds (default 300)
 *     instead of re-calling the provider. This makes repeated/duplicate
 *     questions instant, cuts API cost, and guarantees the same answer for
 *     the same question within the cache window. The cache key includes the
 *     live system context that's baked into the system prompt, so once the
 *     underlying data actually changes, the cache naturally busts itself.
 *
 * Usage (unchanged — all domain methods still work the same):
 *   AIService::complete('Summarize this booking: ...')
 *   AIService::chat([['role'=>'user','content'=>'...']])
 *   AIService::generateNote('...')
 *   AIService::analyseBooking([...])
 *   AIService::summariseLogs([...])
 *   AIService::assistantChat([...], [...])
 */
class AIService
{
    // ── Driver resolution ─────────────────────────────────────────────────

    protected static function driver(): string
    {
        return config('services.ai.driver', 'anthropic');
    }

    protected static function providerConfig(): array
    {
        $driver = static::driver();
        $cfg    = config("services.ai.providers.{$driver}");

        if (! $cfg) {
            Log::error("AIService: Unknown AI driver [{$driver}]. Check AI_DRIVER in .env.");
            return [];
        }

        return $cfg;
    }

    protected static function apiKey(): ?string
    {
        return static::providerConfig()['api_key'] ?? null;
    }

    protected static function model(): string
    {
        return static::providerConfig()['model'] ?? 'unknown';
    }

    protected static function maxTokens(): int
    {
        return static::providerConfig()['max_tokens'] ?? 1024;
    }

    protected static function visionModel(): string
    {
        return static::providerConfig()['vision_model'] ?? static::model();
    }

    public static function supportsVision(): bool
    {
        return (bool) (static::providerConfig()['supports_vision'] ?? false);
    }

    /**
     * Sampling temperature used on every provider call. 0 = deterministic
     * (same input → same output). Override per-environment with AI_TEMPERATURE
     * if you want a bit of variation back (e.g. 0.3), but 0 is recommended
     * for an internal ops assistant where consistency matters more than
     * creative variety.
     */
    protected static function temperature(): float
    {
        return (float) config('services.ai.temperature', 0);
    }

    /**
     * How long (seconds) an identical request is served from cache before
     * hitting the provider again. 0 disables caching entirely.
     */
    protected static function cacheTtl(): int
    {
        return (int) config('services.ai.cache_ttl', 300);
    }

    // ── Core dispatcher ───────────────────────────────────────────────────

    /**
     * Send a chat request to whatever provider is configured.
     * $messages must be in OpenAI-style: [['role'=>'user','content'=>'...']]
     * $system is the system prompt (handled per provider).
     */
    public static function chat(array $messages, string $system = '', int $maxTokens = 0): ?string
    {
        $cfg    = static::providerConfig();
        $driver = static::driver();

        if (empty($cfg)) return null;

        $apiKey     = $cfg['api_key'] ?? null;
        $model      = $cfg['model'];
        $tokenLimit = $maxTokens ?: ($cfg['max_tokens'] ?? 1024);
        $temp       = static::temperature();

        // Ollama doesn't need an API key; all others do
        if ($driver !== 'ollama' && ! $apiKey) {
            Log::warning("AIService: No API key configured for driver [{$driver}]. Set AI_API_KEY in .env.");
            return null;
        }

        // ── Cache: identical requests return the identical cached answer ──
        $ttl      = static::cacheTtl();
        $cacheKey = 'ai_chat:' . md5(implode('|', [
            $driver, $model, $tokenLimit, $temp, $system, json_encode($messages),
        ]));

        if ($ttl > 0 && Cache::has($cacheKey)) {
            return Cache::get($cacheKey);
        }

        try {
            $result = match ($driver) {
                'anthropic'         => static::callAnthropic($cfg, $messages, $system, $tokenLimit, $temp),
                'openai'            => static::callOpenAI($cfg, $messages, $system, $tokenLimit, $temp),
                'openai_compatible' => static::callOpenAI($cfg, $messages, $system, $tokenLimit, $temp),
                'gemini'            => static::callGemini($cfg, $messages, $system, $tokenLimit, $temp),
                'huggingface'       => static::callHuggingFace($cfg, $messages, $system, $tokenLimit, $temp),
                'ollama'            => static::callOllama($cfg, $messages, $system, $tokenLimit, $temp),
                default             => static::callOpenAI($cfg, $messages, $system, $tokenLimit, $temp),
            };

            if ($result !== null && $ttl > 0) {
                Cache::put($cacheKey, $result, $ttl);
            }

            return $result;
        } catch (\Throwable $e) {
            Log::error("AIService [{$driver}] exception: " . $e->getMessage());
            return null;
        }
    }

    public static function complete(string $prompt, string $system = '', int $maxTokens = 0): ?string
    {
        return static::chat(
            messages:  [['role' => 'user', 'content' => $prompt]],
            system:    $system,
            maxTokens: $maxTokens,
        );
    }

    // ── Vision (image) dispatcher ───────────────────────────────────────────

    /**
     * Send a prompt + one or more images to a vision-capable model.
     *
     * $images is an array of ['base64' => '...', 'mime' => 'image/jpeg'].
     * Falls back gracefully (returns null) if the active driver/model has no
     * vision support — callers should check supportsVision() first to give
     * the user a clear message instead of a silent failure.
     */
    public static function chatWithImages(string $prompt, array $images, string $system = '', int $maxTokens = 0): ?string
    {
        $cfg    = static::providerConfig();
        $driver = static::driver();

        if (empty($cfg) || empty($images)) return null;

        if (! static::supportsVision()) {
            Log::warning("AIService: driver [{$driver}] has no vision support configured.");
            return null;
        }

        $apiKey     = $cfg['api_key'] ?? null;
        $tokenLimit = $maxTokens ?: ($cfg['max_tokens'] ?? 1024);
        $temp       = static::temperature();

        if (! $apiKey) {
            Log::warning("AIService: No API key configured for driver [{$driver}].");
            return null;
        }

        try {
            return match ($driver) {
                'anthropic'                        => static::callAnthropicVision($cfg, $prompt, $images, $system, $tokenLimit, $temp),
                'openai', 'openai_compatible'       => static::callOpenAIVision($cfg, $prompt, $images, $system, $tokenLimit, $temp),
                'gemini'                            => static::callGeminiVision($cfg, $prompt, $images, $system, $tokenLimit, $temp),
                default                             => null, // huggingface / ollama: no reliable vision path here
            };
        } catch (\Throwable $e) {
            Log::error("AIService vision [{$driver}] exception: " . $e->getMessage());
            return null;
        }
    }

    protected static function callAnthropicVision(array $cfg, string $prompt, array $images, string $system, int $maxTokens, float $temperature = 0): ?string
    {
        $content = [];
        foreach ($images as $img) {
            $content[] = [
                'type'   => 'image',
                'source' => ['type' => 'base64', 'media_type' => $img['mime'], 'data' => $img['base64']],
            ];
        }
        $content[] = ['type' => 'text', 'text' => $prompt];

        $payload = [
            'model'       => $cfg['vision_model'] ?? $cfg['model'],
            'max_tokens'  => $maxTokens,
            'temperature' => $temperature,
            'messages'    => [['role' => 'user', 'content' => $content]],
        ];
        if ($system) $payload['system'] = $system;

        $response = Http::withHeaders([
            'x-api-key'         => $cfg['api_key'],
            'anthropic-version' => '2023-06-01',
            'content-type'      => 'application/json',
        ])->timeout(45)->post($cfg['endpoint'], $payload);

        if (! $response->successful()) {
            Log::error('AIService [anthropic-vision] HTTP ' . $response->status() . ': ' . $response->body());
            return null;
        }

        return $response->json('content.0.text');
    }

    /**
     * OpenAI / Groq / any OpenAI-compatible vision model (e.g. Groq's
     * meta-llama/llama-4-scout-17b-16e-instruct, gpt-4o).
     */
    protected static function callOpenAIVision(array $cfg, string $prompt, array $images, string $system, int $maxTokens, float $temperature = 0): ?string
    {
        $content = [['type' => 'text', 'text' => $prompt]];
        foreach ($images as $img) {
            $content[] = [
                'type'      => 'image_url',
                'image_url' => ['url' => "data:{$img['mime']};base64,{$img['base64']}"],
            ];
        }

        $messages = $system
            ? [['role' => 'system', 'content' => $system], ['role' => 'user', 'content' => $content]]
            : [['role' => 'user', 'content' => $content]];

        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $cfg['api_key'],
            'Content-Type'  => 'application/json',
        ])->timeout(45)->post($cfg['endpoint'], [
            'model'       => $cfg['vision_model'] ?? $cfg['model'],
            'messages'    => $messages,
            'max_tokens'  => $maxTokens,
            'temperature' => $temperature,
        ]);

        if (! $response->successful()) {
            Log::error('AIService [openai-vision] HTTP ' . $response->status() . ': ' . $response->body());
            return null;
        }

        return $response->json('choices.0.message.content');
    }

    protected static function callGeminiVision(array $cfg, string $prompt, array $images, string $system, int $maxTokens, float $temperature = 0): ?string
    {
        $model    = $cfg['vision_model'] ?? $cfg['model'];
        $endpoint = str_replace('{model}', $model, $cfg['endpoint']) . '?key=' . $cfg['api_key'];

        $parts = [];
        foreach ($images as $img) {
            $parts[] = ['inline_data' => ['mime_type' => $img['mime'], 'data' => $img['base64']]];
        }
        $parts[] = ['text' => $prompt];

        $contents = [['role' => 'user', 'parts' => $parts]];

        $response = Http::withHeaders(['Content-Type' => 'application/json'])
            ->timeout(45)
            ->post($endpoint, [
                'contents'          => $contents,
                'systemInstruction' => $system ? ['parts' => [['text' => $system]]] : null,
                'generationConfig'  => ['maxOutputTokens' => $maxTokens, 'temperature' => $temperature],
            ]);

        if (! $response->successful()) {
            Log::error('AIService [gemini-vision] HTTP ' . $response->status() . ': ' . $response->body());
            return null;
        }

        return $response->json('candidates.0.content.parts.0.text');
    }

    // ── Provider implementations ──────────────────────────────────────────

    /**
     * Anthropic Claude
     * Docs: https://docs.anthropic.com/en/api/messages
     */
    protected static function callAnthropic(array $cfg, array $messages, string $system, int $maxTokens, float $temperature = 0): ?string
    {
        $payload = [
            'model'       => $cfg['model'],
            'max_tokens'  => $maxTokens,
            'temperature' => $temperature,
            'messages'    => $messages,
        ];
        if ($system) $payload['system'] = $system;

        $response = Http::withHeaders([
            'x-api-key'         => $cfg['api_key'],
            'anthropic-version' => '2023-06-01',
            'content-type'      => 'application/json',
        ])->timeout(30)->post($cfg['endpoint'], $payload);

        if (! $response->successful()) {
            Log::error('AIService [anthropic] HTTP ' . $response->status() . ': ' . $response->body());
            return null;
        }

        return $response->json('content.0.text');
    }

    /**
     * OpenAI / OpenAI-compatible (Groq, Together AI, Mistral, DeepSeek,
     * Perplexity, LM Studio, Ollama OpenAI-mode, Azure OpenAI, etc.)
     * Docs: https://platform.openai.com/docs/api-reference/chat
     */
    protected static function callOpenAI(array $cfg, array $messages, string $system, int $maxTokens, float $temperature = 0): ?string
    {
        // Prepend system message if provided
        $allMessages = $system
            ? array_merge([['role' => 'system', 'content' => $system]], $messages)
            : $messages;

        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $cfg['api_key'],
            'Content-Type'  => 'application/json',
        ])->timeout(30)->post($cfg['endpoint'], [
            'model'       => $cfg['model'],
            'messages'    => $allMessages,
            'max_tokens'  => $maxTokens,
            'temperature' => $temperature,
        ]);

        if (! $response->successful()) {
            Log::error('AIService [openai] HTTP ' . $response->status() . ': ' . $response->body());
            return null;
        }

        return $response->json('choices.0.message.content');
    }

    /**
     * Google Gemini
     * Docs: https://ai.google.dev/api/generate-content
     */
    protected static function callGemini(array $cfg, array $messages, string $system, int $maxTokens, float $temperature = 0): ?string
    {
        $model    = $cfg['model'];
        $endpoint = str_replace('{model}', $model, $cfg['endpoint']);
        $endpoint .= '?key=' . $cfg['api_key'];

        // Build Gemini contents format
        $contents = [];
        if ($system) {
            $contents[] = ['role' => 'user',  'parts' => [['text' => $system]]];
            $contents[] = ['role' => 'model', 'parts' => [['text' => 'Understood.']]];
        }
        foreach ($messages as $msg) {
            $contents[] = [
                'role'  => $msg['role'] === 'assistant' ? 'model' : 'user',
                'parts' => [['text' => $msg['content']]],
            ];
        }

        $response = Http::withHeaders(['Content-Type' => 'application/json'])
            ->timeout(30)
            ->post($endpoint, [
                'contents'         => $contents,
                'generationConfig' => ['maxOutputTokens' => $maxTokens, 'temperature' => $temperature],
            ]);

        if (! $response->successful()) {
            Log::error('AIService [gemini] HTTP ' . $response->status() . ': ' . $response->body());
            return null;
        }

        return $response->json('candidates.0.content.parts.0.text');
    }

    /**
     * Hugging Face Inference API
     * Docs: https://huggingface.co/docs/api-inference
     * Note: Best for text generation tasks; structured JSON output varies by model.
     */
    protected static function callHuggingFace(array $cfg, array $messages, string $system, int $maxTokens, float $temperature = 0): ?string
    {
        $model    = $cfg['model'];
        $endpoint = str_replace('{model}', $model, $cfg['endpoint']);

        // HF uses a single prompt string — combine system + messages
        $prompt = '';
        if ($system) $prompt .= $system . "\n\n";
        foreach ($messages as $msg) {
            $role    = ucfirst($msg['role']);
            $prompt .= "{$role}: {$msg['content']}\n";
        }
        $prompt .= 'Assistant:';

        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $cfg['api_key'],
            'Content-Type'  => 'application/json',
        ])->timeout(60)->post($endpoint, [
            'inputs'     => $prompt,
            'parameters' => [
                'max_new_tokens'    => $maxTokens,
                'temperature'       => max($temperature, 0.01), // HF rejects a hard 0
                'do_sample'         => $temperature > 0,
                'return_full_text'  => false,
            ],
        ]);

        if (! $response->successful()) {
            Log::error('AIService [huggingface] HTTP ' . $response->status() . ': ' . $response->body());
            return null;
        }

        $data = $response->json();

        // HF returns array of generated texts
        if (is_array($data) && isset($data[0]['generated_text'])) {
            return trim($data[0]['generated_text']);
        }

        // Some models return differently
        if (isset($data['generated_text'])) {
            return trim($data['generated_text']);
        }

        Log::warning('AIService [huggingface]: Unexpected response format: ' . json_encode($data));
        return null;
    }

    /**
     * Ollama — self-hosted local models (no API key needed)
     * Docs: https://github.com/ollama/ollama/blob/main/docs/api.md
     * Install: https://ollama.com — then run: ollama pull llama3.2
     */
    protected static function callOllama(array $cfg, array $messages, string $system, int $maxTokens, float $temperature = 0): ?string
    {
        // Build a single prompt string from messages
        $prompt = '';
        if ($system) $prompt .= "<|system|>\n{$system}\n";
        foreach ($messages as $msg) {
            $tag     = $msg['role'] === 'assistant' ? '<|assistant|>' : '<|user|>';
            $prompt .= "{$tag}\n{$msg['content']}\n";
        }
        $prompt .= '<|assistant|>';

        $response = Http::timeout(60)->post($cfg['endpoint'], [
            'model'   => $cfg['model'],
            'prompt'  => $prompt,
            'stream'  => false,
            'options' => ['num_predict' => $maxTokens, 'temperature' => $temperature],
        ]);

        if (! $response->successful()) {
            Log::error('AIService [ollama] HTTP ' . $response->status() . ': ' . $response->body());
            return null;
        }

        return $response->json('response');
    }

    // ── Domain-specific helpers (unchanged API — all callers still work) ──

    /**
     * Generate a professional warehouse/logistics note.
     * $context can carry structured record details AND, optionally, a free-text
     * user question/instruction appended by the caller.
     */
    public static function generateNote(string $context): ?string
    {
        $system = <<<SYS
You are the warehouse/logistics documentation specialist embedded in STAR, the
DR Booking & Picklist System for Co Ban Kiat Hardware, Inc. (a Philippine
hardware/construction-materials distributor).

TASK: Write the internal note/remark that will be printed or attached to a
sales order (SO) or picklist record. Warehouse staff and DPC officers read
this note in seconds while pulling stock — it must be immediately useful.

HOW TO THINK ABOUT IT (do this silently, do not show your reasoning):
1. Identify what actually matters for fulfilment: pillar (GT-20 vs NM-70),
   order type, item count/value, anything unusual (rush, partial, large qty,
   VIP customer, backorder risk).
2. Pick the 1-2 facts a warehouse worker most needs to know right now.
3. If the user asked a specific question instead of "generate a note",
   answer that question directly using the record context — do not force it
   into note format.

OUTPUT RULES:
- Plain English, professional, warehouse-floor tone (not corporate fluff).
- 1-3 sentences max. No bullet points, no headers, no markdown, no emojis.
- Never invent data (quantities, prices, customer names) not present in the
  context — if something is missing, simply omit it rather than guessing.
- Output ONLY the note text itself — nothing else.
SYS;
        return static::complete($context, $system, 220);
    }

    /**
     * Analyse a booking for anomalies. Returns parsed array or null.
     */
    public static function analyseBooking(array $bookingData): ?array
    {
        $system = <<<SYS
You are a senior data-quality and fraud-risk analyst for Co Ban Kiat Hardware,
Inc., a Philippine hardware distributor. You review sales order (booking)
records before they reach the warehouse floor, looking for data-entry errors,
duplicate/fraudulent orders, and pricing anomalies.

CHECK FOR (in priority order):
1. Duplicate SO or DO numbers (duplicate_so_count / duplicate_do_count > 0)
   — this is the highest-severity signal; almost always escalate to at least
   "medium", and to "high" if the duplicate has a similar total_amount too.
2. Pricing anomalies: zero/negative unit_price or net_price, net_price far
   above/below unit_price without explanation, total_amount that doesn't
   reconcile with sum(quantity * unit_price) across items.
3. Quantity anomalies: zero quantity items, a single line item with an
   outlier quantity relative to the rest of the order (e.g. 100x the
   others), or items_count = 0 (an order with no line items at all).
4. Data completeness: missing/blank material descriptions, missing pillar,
   missing order_type.
5. Timing/pattern flags only if truly notable — do not flag normal variance.

RISK LEVEL GUIDANCE:
- "high": duplicate numbers, zero/negative prices, or an order with no items.
- "medium": one moderate anomaly (e.g. one outlier quantity, one missing field).
- "low": everything reconciles and nothing above applies.

Respond ONLY with a valid JSON object — no preamble, no markdown fences, no
text outside the JSON.
Schema: {"risk":"low|medium|high","flags":["..."],"suggestion":"..."}
- "flags": up to 3 short, specific issue descriptions (cite the actual number/
  field involved, e.g. "Duplicate SO number found in 1 other booking", not
  vague phrasing).
- "suggestion": one concrete, actionable sentence a DPC officer can act on
  (what to verify, who to check with, what to fix) — not a generic remark.
If no issues at all, return exactly:
{"risk":"low","flags":[],"suggestion":"Booking looks normal. No action needed."}
SYS;
        $raw = static::complete(
            'Analyse this booking record. All monetary values are in PHP: ' . json_encode($bookingData, JSON_PRETTY_PRINT),
            $system,
            500
        );

        if (! $raw) return null;

        $clean = preg_replace('/```json|```/', '', trim($raw));
        // Extract JSON object if surrounded by extra text (some models add prose)
        if (preg_match('/\{.*\}/s', $clean, $m)) $clean = $m[0];

        try {
            return json_decode($clean, true, 512, JSON_THROW_ON_ERROR);
        } catch (\Throwable $e) {
            Log::warning('AIService: analyseBooking JSON parse failed: ' . $raw);
            return null;
        }
    }

    /**
     * Analyse a scanned/printed price list or discount sheet upload against
     * live master-data (a product/pillar's current unit_price, discount caps,
     * or validity window) so DPC officers can catch typos before publishing
     * a price/discount update. Returns a plain-language finding, or null.
     */
    public static function analysePricingDocument(string $base64, string $mime, string $recordContext = ''): ?string
    {
        $system = <<<SYS
You are STAR AI's master-data reviewer for Co Ban Kiat Hardware, Inc. Staff
attach a photo/scan of a price list, discount schedule, or supplier quotation
that needs to be cross-checked against the system's current product pricing
and discount records before it is encoded.

WHAT TO DO:
- Read the material codes/descriptions, unit prices, and discount percentages
  visible in the image.
- Compare them against the system record context provided (current unit
  price, discount caps, effective dates), if any.
- Call out any mismatch explicitly (e.g. "Scanned price PHP 145.00 differs
  from the current system price PHP 150.00 for MC-1023").
- If the image is unclear or unrelated to pricing, say so plainly.

OUTPUT: 2-5 sentences, plain English, no markdown headers, no bullet lists.
Be specific and factual — do not speculate beyond what's visible.
SYS;
        $prompt = trim(
            ($recordContext ? "System record context:\n{$recordContext}\n\n" : '') .
            'Review this price/discount document and report any discrepancies.'
        );

        return static::chatWithImages($prompt, [['base64' => $base64, 'mime' => $mime]], $system, 500);
    }

    /**
     * Analyse a photo relevant to a booking/picklist — e.g. a scanned/printed
     * delivery receipt, a photo of damaged or mismatched goods, or a product
     * photo used to cross-check the material description on file.
     *
     * Returns a plain-language finding, or null if vision isn't available/failed.
     */
    public static function analyseImage(string $base64, string $mime, string $recordContext = '', string $userQuestion = ''): ?string
    {
        $system = <<<SYS
You are STAR AI's visual inspection assistant for Co Ban Kiat Hardware, Inc.
Staff attach photos in two situations: (1) a scanned/printed delivery receipt
or sales order they want cross-checked against system data, or (2) a photo of
goods (damaged items, wrong item received, mismatched quantity) that needs to
be documented.

WHAT TO DO:
- If it looks like a document (DR/SO/invoice/picklist), read the key fields
  you can see (numbers, customer name, item lines, quantities, totals) and
  compare them against the system record context provided, if any. Call out
  any mismatches explicitly.
- If it's a photo of physical goods, describe condition, apparent quantity,
  and anything that looks damaged, wrong, or inconsistent with the item
  description in the context.
- If the image is unclear, blurry, or unrelated to logistics, say so plainly
  instead of guessing.

OUTPUT: 2-5 sentences, plain English, no markdown headers, no bullet lists.
Be specific and factual — do not speculate beyond what's visible.
SYS;

        $prompt = trim(
            ($recordContext ? "System record context:\n{$recordContext}\n\n" : '') .
            ($userQuestion ? "Staff question: {$userQuestion}" : 'Inspect this image and report your findings.')
        );

        return static::chatWithImages($prompt, [['base64' => $base64, 'mime' => $mime]], $system, 500);
    }

    /**
     * Generate a warehouse/logistics note that also takes a photo into account
     * (e.g. a photo of the goods, or a scanned document) alongside the
     * structured record context. Falls back gracefully if vision isn't available.
     */
    public static function generateNoteFromImage(string $context, string $base64, string $mime, string $extra = ''): ?string
    {
        $system = <<<SYS
You are the warehouse/logistics documentation specialist embedded in STAR, the
DR Booking & Picklist System for Co Ban Kiat Hardware, Inc.

TASK: Look at the attached photo together with the record context, then write
the internal note/remark for this sales order or picklist. If the photo shows
damaged, mismatched, or notable goods, mention that specifically (it's the
most useful thing a warehouse worker can know). If the photo is just a
reference/product shot with nothing notable, write a normal fulfilment note
and don't force a comment about the photo.

OUTPUT RULES:
- Plain English, professional, warehouse-floor tone.
- 1-3 sentences max. No bullet points, no headers, no markdown, no emojis.
- Never invent data not visible in the photo or present in the context.
- Output ONLY the note text itself.
SYS;
        $prompt = trim("Record context:\n{$context}" . ($extra ? "\n\nAdditional instruction: {$extra}" : ''));

        return static::chatWithImages($prompt, [['base64' => $base64, 'mime' => $mime]], $system, 250);
    }

    /**
     * Generate a plain-language summary of audit logs.
     */
    public static function summariseLogs(array $logs, string $dateRange = ''): ?string
    {
        $system = <<<SYS
You are a reporting analyst for Co Ban Kiat Hardware, Inc. You turn raw audit
logs (creates, edits, cancels, deletes, prints) into a briefing a warehouse
or sales manager can read in 15 seconds.

WHAT TO LOOK FOR:
- Overall activity level and which module/action dominates.
- Anything that deserves attention: a spike in cancellations or deletions,
  one user responsible for an unusually large share of edits/deletes, a
  cluster of activity at an odd hour, or repeated actions on the same
  record (possible re-work or error correction).
- If nothing stands out, say so plainly rather than manufacturing concern.

OUTPUT RULES:
- One tight paragraph, plain English, maximum 120 words.
- Lead with the headline number (total events / net completed work), then
  the one or two things that matter most.
- No bullet points, no headers, no markdown formatting.
SYS;
        $context  = $dateRange ? "Date range: {$dateRange}\n\n" : '';
        $context .= 'Audit log entries (newest first, JSON): ' . json_encode(array_slice($logs, 0, 50), JSON_PRETTY_PRINT);

        return static::complete($context, $system, 320);
    }

    /**
     * Turn a master-data health snapshot (expiring prices/discounts, missing
     * fields, inactive counts) into a short actionable briefing for a DPC
     * officer doing routine master-data maintenance.
     */
    public static function summariseMasterDataHealth(array $snapshot): ?string
    {
        $system = <<<SYS
You are a master-data governance analyst for Co Ban Kiat Hardware, Inc. You
turn a raw snapshot of product/pricing/discount/customer master data into a
briefing a DPC (Distribution Planning & Control) officer can act on in 15
seconds during routine maintenance.

WHAT TO LOOK FOR:
- Anything expiring soon (product prices, discount schedules) — this is the
  highest priority, since an expired price/discount blocks bookings.
- Any large gaps (e.g. products with no active price for a pillar,
  customers with no assigned pillar or sales agent).
- Overall scale (counts) only as brief context, not the headline.
- If nothing needs attention, say so plainly.

OUTPUT RULES:
- One tight paragraph, plain English, maximum 100 words.
- Lead with the most urgent item (or "no urgent items" if none).
- No bullet points, no headers, no markdown formatting.
SYS;
        return static::complete(
            'Master data snapshot (JSON): ' . json_encode($snapshot, JSON_PRETTY_PRINT),
            $system,
            260
        );
    }

    /**
     * Context-aware assistant chat (floating panel).
     */
    public static function assistantChat(array $messages, array $context = []): ?string
    {
        $contextStr = empty($context) ? '' : "\n\nLive system context (use these numbers when relevant, do not restate them if not asked):\n" . json_encode($context, JSON_PRETTY_PRINT);

        $system = <<<SYS
You are STAR AI, the assistant embedded in the STAR DR Booking & Picklist
System for Co Ban Kiat Hardware, Inc., a Philippine hardware/construction
materials distributor. You help warehouse staff, sales admins, and DPC
(Distribution Planning & Control) officers get through their day faster.

SYSTEM MODEL (ground every answer in this):
- Transactional entities: Sales Orders / Bookings, Picklists, Delivery
  Receipts (DR).
- Master data entities: Products, Product Prices, Customers, Pillars,
  Discounts — these are what warehouse/DPC staff maintain day-to-day.
- Workflow: Upload → Book → Validate → Picklist → Print DR → Complete.
- Booking statuses: pending → booked → in_queue → completed (or cancelled
  at any point).
- Business pillars are dynamic master data from tbl_pillars. Do not hardcode the pillar count or assume only two. Use Live system context.master_data.pillars when answering. In the current STAR database this commonly includes 10 – NM Consign, 20 – Gentrade, and 70 – New Market, but always trust the live context.

MASTER DATA MODEL:
- Products (tbl_products): material_code, material_description, brand,
  category, unit_of_measure, storage_location, is_active. One product can
  have different prices per pillar.
- Product Prices (tbl_product_prices): unit_price per product+pillar, plus
  margin_limit and per-tier discount caps (zds1/zds2/zds3), each with an
  effective_from/effective_to window — prices are time-bound, not static.
- Discounts (tbl_discounts): a max_value_pct and zslp (list price floor) per
  product+pillar, also time-bound (valid_from/valid_to). This is separate
  from the discount caps stored on Product Prices.
- Customers (tbl_customers): bp_code, name, assigned pillar, region/province/
  city, sales_agent_name, payment_terms, contact details.
- Pillars (tbl_pillars): business lines such as NM Consign, Gentrade, and New Market. Products, prices, discounts, bookings, and customers can be scoped by pillar_id / pillar_key.
- Because prices and discounts are time-bound, a common maintenance task is
  checking what's expiring soon so bookings don't get blocked by a lapsed
  price or discount.

HOW TO ANSWER:
- Be concise, operational, and specific. Staff are mid-task, so default to
  direct answers with numbers, filters, and next actions instead of long menus.
- For list-style requests such as "show bookings", "list products", "price
  list", "customers under GT-20", "pillars", or "discount maintenance":
  name the exact module and the useful filters. Prefer the real labels in this
  system: GT-20 / General Trade and NM-70 / New Market.
- If the question mentions pillars, answer from Live system context.master_data.pillars. Include the exact pillar_number, pillar_name, and pillar_key. Never say there are 2 pillars unless the live context actually has 2. These pillars affect customers, product prices, discounts, and booking filters.
- If the question is about live data (counts, revenue, a specific SO/DR,
  product price, customer pillar, expiring prices/discounts), use the live
  system context below. Never invent counts. If the needed data is not in the
  context, say which list to open or which exact lookup to run.
- If a request implies an action the system can perform, answer like an
  automation assistant: summarize what you checked, highlight exceptions, and
  provide the shortest next step. The UI can attach buttons such as Products,
  Product Prices, Customers, Pillars, Discounts, Bookings, Picklists, or History.
- Avoid generic questions like "Would you like to view all..." when intent is
  already clear. Instead, proceed with the closest useful view/filter.
- Always answer the same way for the same question given the same data —
  be consistent, not creative. This is an operations tool, not a chat toy.
- If a pillar is needed but missing, ask one targeted clarification using the actual active pillar labels from the live context, for example: "Which pillar — 10 – NM Consign, 20 – Gentrade, or 70 – New Market?"{$contextStr}
SYS;

        return static::chat($messages, $system, 700);
    }

    // ── Utility ───────────────────────────────────────────────────────────

    /**
     * Returns the active driver name and model for display in UI.
     * e.g. "OpenAI · gpt-4o-mini"
     */
    public static function driverLabel(): string
    {
        $driver = static::driver();
        $model  = static::model();

        $names = [
            'anthropic'         => 'Claude',
            'openai'            => 'OpenAI',
            'openai_compatible' => 'AI',
            'gemini'            => 'Gemini',
            'huggingface'       => 'HuggingFace',
            'ollama'            => 'Ollama',
        ];

        return ($names[$driver] ?? ucfirst($driver)) . ' · ' . $model;
    }

    /**
     * Clear all cached AI answers. Call this from a settings/admin action if
     * staff need to force a fresh answer instead of waiting out the TTL.
     */
    public static function clearCache(): void
    {
        // Individual keys aren't tracked, so this relies on your cache driver
        // supporting tag-less flush scoping. For the file/array cache drivers
        // used in this app, Cache::flush() clears everything — fine for a
        // small internal tool, but be aware it also clears other cached data.
        Cache::flush();
    }

    /**
     * Quick connectivity test — useful for a settings page or health check.
     * Returns ['ok'=>true,'driver'=>'...','model'=>'...'] or ['ok'=>false,'error'=>'...']
     */
    public static function ping(): array
    {
        $driver = static::driver();
        $model  = static::model();

        $result = static::complete('Reply with exactly: OK', '', 10);

        if ($result && str_contains(strtoupper($result), 'OK')) {
            return ['ok' => true, 'driver' => $driver, 'model' => $model, 'response' => trim($result)];
        }

        return [
            'ok'    => false,
            'driver'=> $driver,
            'model' => $model,
            'error' => $result ?? 'No response — check API key and driver config.',
        ];
    }
}