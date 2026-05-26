<?php
$files = [
    'app/Traits/ArchivoTraits.php' => [
        'search' => '$datos = fopen($path, "a");',
        'replace' => "if (!is_dir(dirname(\$path))) { @mkdir(dirname(\$path), 0777, true); }\n        \$datos = fopen(\$path, \"a\");"
    ],
    'app/Http/Controllers/ArchivoController.php' => [
        'search' => '$writer->openToFile($path);',
        'replace' => "if (!is_dir(dirname(\$path))) { @mkdir(dirname(\$path), 0777, true); }\n        \$writer->openToFile(\$path);"
    ]
];

foreach ($files as $file => $data) {
    if (file_exists($file)) {
        $content = file_get_contents($file);
        $content = str_replace($data['search'], $data['replace'], $content);
        file_put_contents($file, $content);
        echo "Patched $file\n";
    } else {
        echo "File not found: $file\n";
    }
}
