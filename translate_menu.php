<?php
header('Content-Type: application/json');

$rawInput = file_get_contents('php://input');
$input = json_decode($rawInput, true);
if (!is_array($input)) {
    parse_str($rawInput, $input);
}
$text = trim($input['text'] ?? $_POST['text'] ?? '');
if ($text === '') {
    echo json_encode(['error' => 'Text is required']);
    exit;
}

function translateText(string $text, string $target): string {
    $apiUrl = 'https://translate.googleapis.com/translate_a/single?client=gtx&sl=en&tl=' . rawurlencode($target) . '&dt=t&q=' . rawurlencode($text);

    $ch = curl_init($apiUrl);
    if ($ch === false) {
        return $text;
    }

    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Accept: application/json',
    ]);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);

    $response = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($response === false || $status !== 200) {
        return $text;
    }

    $data = json_decode($response, true);
    if (!is_array($data) || !isset($data[0]) || !is_array($data[0])) {
        return $text;
    }

    $translatedText = '';
    foreach ($data[0] as $segment) {
        if (isset($segment[0])) {
            $translatedText .= $segment[0];
        }
    }

    return $translatedText !== '' ? $translatedText : $text;
}

$lines = array_filter(array_map('trim', preg_split('/\r?\n/', $text)));
$englishText = implode("\n", $lines);
$tamilText = translateText($englishText, 'ta');
$hindiText = translateText($englishText, 'hi');

$tamilLines = array_map('trim', preg_split('/\r?\n/', $tamilText));
$hindiLines = array_map('trim', preg_split('/\r?\n/', $hindiText));

$items = [];
foreach ($lines as $index => $line) {
    $items[] = [
        'english' => $line,
        'tamil' => $tamilLines[$index] ?? $tamilText,
        'hindi' => $hindiLines[$index] ?? $hindiText,
    ];
}

$response = [
    'english' => $englishText,
    'tamil' => $tamilText,
    'hindi' => $hindiText,
    'items' => $items,
];

echo json_encode($response);
