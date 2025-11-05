<?php

// Load environment variables from .env file
$dotenv = file_get_contents(__DIR__ . '/.env');
$lines = explode("\n", $dotenv);

foreach ($lines as $line) {
    if (strpos(trim($line), '#') === 0 || empty(trim($line))) {
        continue;
    }

    list($name, $value) = explode('=', $line, 2);
    $name = trim($name);
    $value = trim($value);

    if (!array_key_exists($name, $_SERVER) && !array_key_exists($name, $_ENV)) {
        putenv(sprintf('%s=%s', $name, $value));
        $_ENV[$name] = $value;
        $_SERVER[$name] = $value;
    }
}
