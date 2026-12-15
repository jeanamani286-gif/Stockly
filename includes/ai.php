<?php

if (!defined('STOCKLY_APP')) {
    http_response_code(403);
    exit('Accès refusé.');
}

function stocklyAI(array $messages): string
{
    $config = require __DIR__ . '/../config/ollama.php';

    if (!function_exists('curl_init')) {
        throw new RuntimeException(
            'L’extension PHP cURL doit être activée.'
        );
    }

    $data = [
        'model' => $config['model'],
        'messages' => $messages,
        'stream' => false,
        'think' => false,
        'options' => [
            'temperature' => $config['temperature'],
            'num_ctx' => $config['num_ctx']
        ]
    ];

    $ch = curl_init($config['url']);

    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json'
        ],
        CURLOPT_POSTFIELDS => json_encode(
            $data,
            JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
        ),
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => $config['timeout']
    ]);

    $response = curl_exec($ch);
    $error = curl_error($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    curl_close($ch);

    if ($response === false) {
        error_log('[Stockly AI] ' . $error);

        throw new RuntimeException(
            'Impossible de communiquer avec Ollama.'
        );
    }

    if ($status !== 200) {
        throw new RuntimeException(
            'Erreur Ollama : HTTP ' . $status
        );
    }

    $result = json_decode($response, true);

    $answer = $result['message']['content'] ?? '';

    if (!is_string($answer) || trim($answer) === '') {
        throw new RuntimeException(
            'L’intelligence artificielle n’a pas répondu.'
        );
    }

    return trim($answer);
}