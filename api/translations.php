<?php
header('Content-Type: application/json');

$jsonFile = __DIR__ . '/../languages/translations.json';
if (file_exists($jsonFile)) {
    readfile($jsonFile);
} else {
    echo json_encode(['error' => 'Translations not found']);
}
