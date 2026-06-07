<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Controllers\CliController;
use App\Controllers\WebController;
use App\Services\DocxProcessor;
use App\Services\UploadService;

$docxProcessor = new DocxProcessor();

if (PHP_SAPI !== 'cli') {
    try {
        (new WebController(new UploadService($docxProcessor)))->handle();
    } catch (Throwable $e) {
        WebController::renderError($e->getMessage());
    }
    return;
}

$isCliExecution = isset($argv) && realpath((string) $argv[0]) === __FILE__;

if ($isCliExecution) {
    try {
        (new CliController($docxProcessor))->run($argv);
    } catch (Throwable $e) {
        fwrite(STDERR, 'Ошибка: ' . $e->getMessage() . PHP_EOL);
        exit(1);
    }
}
