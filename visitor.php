
<?php
if (basename($_SERVER['SCRIPT_FILENAME']) === basename(__FILE__)) {
    http_response_code(404);
    exit;
}

function record_visit(): void
{
    $dataDir = __DIR__ . '/data';

    if (!is_dir($dataDir) && !mkdir($dataDir, 0755, true) && !is_dir($dataDir)) {
        return;
    }

    $file = $dataDir . '/visitors.json';
    $handle = fopen($file, 'c+');

    if ($handle === false || !flock($handle, LOCK_EX)) {
        if (is_resource($handle)) {
            fclose($handle);
        }
        return;
    }

    $stats = json_decode(stream_get_contents($handle) ?: '', true);

    if (!is_array($stats)) {
        $stats = ['total' => 0, 'days' => []];
    }

    $today = date('Y-m-d');
    $stats['total'] = (int)($stats['total'] ?? 0) + 1;
    $stats['days'] = is_array($stats['days'] ?? null) ? $stats['days'] : [];
    $stats['days'][$today] = (int)($stats['days'][$today] ?? 0) + 1;

    rewind($handle);
    ftruncate($handle, 0);
    fwrite($handle, json_encode($stats, JSON_PRETTY_PRINT));
    fflush($handle);

    flock($handle, LOCK_UN);
    fclose($handle);
}
