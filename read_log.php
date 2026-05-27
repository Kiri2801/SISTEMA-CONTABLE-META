<?php
$log = file_get_contents(__DIR__ . '/storage/logs/laravel.log');
// Extract lines with [CSC]
$lines = explode("\n", $log);
foreach ($lines as $line) {
    if (strpos($line, '[CSC]') !== false) {
        // Parse the JSON part from the line
        // Laravel log format: [date] local.INFO: [CSC] PASO X ... {"key":"val"} []
        preg_match('/\[CSC\][^\{]*(\{.*\})?/', $line, $m);
        // Extract human-readable message
        preg_match('/local\.\w+: (.+?)(\{".*)?$/', trim($line), $msg);
        if (!empty($msg)) {
            $text = trim($msg[1]);
            $json = isset($msg[2]) ? json_decode(trim($msg[2]), true) : [];
            echo $text;
            if ($json) {
                foreach ($json as $k => $v) echo " | $k=$v";
            }
            echo "\n";
        } else {
            echo trim($line) . "\n";
        }
    }
}
