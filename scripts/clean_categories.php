<?php
// Deduplicate categories.json keeping the last occurrence of each name (case-insensitive)
$path = __DIR__ . '/../categories.json';
if (!file_exists($path)) {
    echo "categories.json not found\n";
    exit(1);
}
$content = file_get_contents($path);
$cats = json_decode($content, true);
if (!is_array($cats)) {
    echo "categories.json parse error\n";
    exit(1);
}
$map = [];
// iterate forward but overwrite so last occurrence remains
foreach ($cats as $c) {
    $nameKey = mb_strtolower(trim($c['name'] ?? ''));
    if ($nameKey === '') continue;
    $map[$nameKey] = $c; // this will keep last occurrence
}
$clean = array_values($map);
file_put_contents($path, json_encode($clean, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
echo "Deduped categories.json — kept " . count($clean) . " items\n";
return 0;
