<?php
declare(strict_types=1);

/**
 * Layanan AI Server-Side untuk Pasar Sleman 2.
 * Membaca .env secara aman di server (tidak pernah diekspos ke frontend/klien)
 * dan memanggil modul resmi @google/genai melalui Node.js CLI bridge (ai/cli.mjs).
 */

function load_project_env(?string $envPath = null): void
{
    static $loaded = false;
    if ($loaded) {
        return;
    }
    $loaded = true;

    $file = $envPath ?? (dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env');
    if (!is_file($file) || !is_readable($file)) {
        return;
    }

    $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return;
    }

    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '#')) {
            continue;
        }
        $pos = strpos($trimmed, '=');
        if ($pos === false) {
            continue;
        }
        $name  = trim(substr($trimmed, 0, $pos));
        $value = trim(substr($trimmed, $pos + 1));
        if (
            (str_starts_with($value, '"') && str_ends_with($value, '"')) ||
            (str_starts_with($value, "'") && str_ends_with($value, "'"))
        ) {
            $value = substr($value, 1, -1);
        }
        if ($name !== '' && getenv($name) === false) {
            putenv("{$name}={$value}");
            $_ENV[$name] = $value;
        }
    }
}

/**
 * Memanggil modul @google/genai (ai/cli.mjs) dengan input/output JSON yang aman.
 */
function call_pasar_sleman_ai(string $action, array $payload): array
{
    load_project_env();

    $cliPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'ai' . DIRECTORY_SEPARATOR . 'cli.mjs';
    if (!is_file($cliPath)) {
        return [
            'ok'     => false,
            'source' => 'fallback',
            'error'  => [
                'code'        => 'MISSING_AI_MODULE',
                'userMessage' => 'Modul AI (ai/cli.mjs) belum ditemukan.',
            ],
            'data'   => null,
        ];
    }

    $nodeBin = getenv('NODE_BINARY') ?: 'node';
    $cmd     = escapeshellarg($nodeBin) . ' ' . escapeshellarg($cliPath);

    $descriptors = [
        0 => ['pipe', 'r'],
        1 => ['pipe', 'w'],
        2 => ['pipe', 'w'],
    ];

    $process = @proc_open($cmd, $descriptors, $pipes, dirname(__DIR__));
    if (!is_resource($process)) {
        return [
            'ok'     => false,
            'source' => 'fallback',
            'error'  => [
                'code'        => 'NODE_UNAVAILABLE',
                'userMessage' => 'Runtime Node.js tidak dapat dijalankan dari PHP. Pastikan Node.js terpasang di PATH.',
            ],
            'data'   => null,
        ];
    }

    $jsonInput = json_encode(['action' => $action, 'payload' => $payload], JSON_UNESCAPED_UNICODE);
    fwrite($pipes[0], $jsonInput ?: '{}');
    fclose($pipes[0]);

    $stdout = stream_get_contents($pipes[1]) ?: '';
    $stderr = stream_get_contents($pipes[2]) ?: '';
    fclose($pipes[1]);
    fclose($pipes[2]);
    proc_close($process);

    $decoded = json_decode($stdout, true);
    if (!is_array($decoded)) {
        return [
            'ok'     => false,
            'source' => 'fallback',
            'error'  => [
                'code'        => 'INVALID_AI_RESPONSE',
                'userMessage' => 'Respons layanan AI tidak valid.',
                'detail'      => trim($stderr ?: $stdout),
            ],
            'data'   => null,
        ];
    }

    return $decoded;
}

function ai_chat_asisten(string $message, array $faqContext = [], ?array $merchantContext = null, string $role = 'pedagang'): array
{
    return call_pasar_sleman_ai('chat', [
        'message'         => $message,
        'faqContext'      => $faqContext,
        'merchantContext' => $merchantContext,
        'role'            => $role,
    ]);
}

function ai_analyze_image(string $imagePath, string $mode = 'komoditas', string $prompt = ''): array
{
    return call_pasar_sleman_ai('vision', [
        'imagePath' => $imagePath,
        'mode'      => $mode,
        'prompt'    => $prompt,
    ]);
}

function ai_smart_search(string $query, array $records = [], string $task = 'search_komoditas'): array
{
    return call_pasar_sleman_ai('search', [
        'query'   => $query,
        'records' => $records,
        'task'    => $task,
    ]);
}

function ai_extract_structured(string $rawText): array
{
    return call_pasar_sleman_ai('extract', [
        'rawText' => $rawText,
    ]);
}
