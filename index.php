
<?php
require_once __DIR__ . '/visitor.php';
record_visit();

$artDir = __DIR__ . '/art';
$stateFile = __DIR__ . '/data/artwork.json';
$artFiles = glob($artDir . '/*.txt') ?: [];

$activeArtwork = '';
$totalCharacters = 0;
$processNumber = 0;
$processPercentage = 0;

if (!$artFiles) {
    $visibleArt = "No .txt artwork files found in the art folder.";
} else {
    $handle = fopen($stateFile, 'c+');

    if ($handle === false || !flock($handle, LOCK_EX)) {
        $visibleArt = "Could not read the artwork state.";
    } else {
        $saved = json_decode(stream_get_contents($handle) ?: '', true);

        $fileName = is_array($saved) ? ($saved['file'] ?? '') : '';
        $position = is_array($saved) ? (int)($saved['position'] ?? 0) : 0;

        $chosenFile = null;
        foreach ($artFiles as $candidate) {
            if (basename($candidate) === $fileName) {
                $chosenFile = $candidate;
                break;
            }
        }

        $characters = [];
        if ($chosenFile !== null) {
            $contents = file_get_contents($chosenFile);
            if ($contents !== false) {
                $characters = preg_split('//u', $contents, -1, PREG_SPLIT_NO_EMPTY) ?: [];
            }
        }

        if ($chosenFile !== null && $characters && $position >= count($characters)) {
            rewind($handle);
            ftruncate($handle, 0);
            fwrite($handle, "{}");
            fflush($handle);

            $previousFile = basename($chosenFile);
            $choices = array_values(array_filter(
                $artFiles,
                static fn($candidate) => basename($candidate) !== $previousFile
            ));

            if (!$choices) {
                $choices = $artFiles;
            }

            $chosenFile = $choices[array_rand($choices)];
            $contents = file_get_contents($chosenFile);
            $characters = $contents === false
                ? []
                : (preg_split('//u', $contents, -1, PREG_SPLIT_NO_EMPTY) ?: []);
            $position = 0;

        } elseif ($chosenFile === null || !$characters) {
            $chosenFile = $artFiles[array_rand($artFiles)];
            $contents = file_get_contents($chosenFile);
            $characters = $contents === false
                ? []
                : (preg_split('//u', $contents, -1, PREG_SPLIT_NO_EMPTY) ?: []);
            $position = 0;
        }

        if ($characters && $position < count($characters)) {
            $position += 10;
        }

        $position = min($position, count($characters));
        $visibleArt = implode('', array_slice($characters, 0, $position));

        $activeArtwork = basename($chosenFile);
        $totalCharacters = count($characters);
        $processNumber = $position;
        $processPercentage = $totalCharacters > 0
            ? round(($processNumber / $totalCharacters) * 100)
            : 0;

        rewind($handle);
        ftruncate($handle, 0);
        fwrite($handle, json_encode([
            'file' => $activeArtwork,
            'position' => $position
        ], JSON_PRETTY_PRINT));
        fflush($handle);

        flock($handle, LOCK_UN);
        fclose($handle);
    }
}

$statsFile = __DIR__ . '/data/visitors.json';
$stats = is_file($statsFile)
    ? json_decode(file_get_contents($statsFile), true)
    : [];

$totalVisits = is_array($stats) ? ($stats['total'] ?? 0) : 0;
?>

<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>ASCII Artwork</title>
</head>
<body>

<p>Total visits: <?php echo (int)$totalVisits; ?></p>
<p>Progress: <?php echo $processNumber; ?> / <?php echo $totalCharacters; ?> characters (<?php echo $processPercentage; ?>%)</p>

<pre><?php echo htmlspecialchars($visibleArt, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></pre>

</body>
</html>
