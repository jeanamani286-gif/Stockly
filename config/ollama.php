<?php

if (!defined('STOCKLY_APP')) {
    http_response_code(403);
    exit('Accès refusé.');
}

return [
    'url' => 'http://127.0.0.1:11434/api/chat',
    'model' => 'qwen3:8b',
    'timeout' => 180,
    'temperature' => 0.3,
    'num_ctx' => 4096
];