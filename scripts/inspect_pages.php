<?php
$html = file_get_contents(__DIR__ . '/manual_bn.html');
$parts = explode('<div class="page', $html);
array_shift($parts);
foreach ($parts as $i => $part) {
    echo "=== PAGE " . ($i + 1) . " ===\n";
    echo substr($part, 0, 150) . "\n...\n";
}
