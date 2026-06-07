<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Config\Constants;
use App\Models\ProcessOptions;
use App\Services\DocxProcessor;
use App\Services\PromptService;
use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;

final class CliController
{
    public function __construct(
        private readonly DocxProcessor $docxProcessor,
    ) {
    }

    public function run(array $argv): void
    {
        $args = array_slice($argv, 1);

        if ($args === []) {
            $this->printUsage();
            exit(1);
        }

        $input = $args[0];
        $output = null;
        $onlyMarked = true;
        $replyText = Constants::DEFAULT_REPLY_TEXT;

        for ($i = 1; $i < count($args); $i++) {
            if ($args[$i] === '--all') {
                $onlyMarked = false;
                continue;
            }

            if ($args[$i] === '--reply' && isset($args[$i + 1])) {
                $replyText = PromptService::normalizeReplyText($args[$i + 1]);
                $i++;
                continue;
            }

            if ($args[$i] === '-o' && isset($args[$i + 1])) {
                $output = $args[$i + 1];
                break;
            }
        }

        $options = new ProcessOptions(onlyMarked: $onlyMarked, replyText: $replyText);

        $files = $this->collectDocxFiles($input);

        if ($files === []) {
            throw new RuntimeException('DOCX-файлы не найдены.');
        }

        if ($output !== null && count($files) > 1) {
            throw new RuntimeException('Параметр -o можно использовать только для одного входного файла.');
        }

        foreach ($files as $file) {
            $this->docxProcessor->replaceSpacesInDocx($file, $output, $options);
            $savedAs = $output ?? $file;
            echo "Готово: {$savedAs}\n";
        }
    }

    /** @return string[] */
    private function collectDocxFiles(string $path): array
    {
        if (is_file($path)) {
            return [realpath($path) ?: $path];
        }

        if (!is_dir($path)) {
            throw new RuntimeException("Путь не найден: {$path}");
        }

        $files = [];
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS)
        );

        foreach ($iterator as $fileInfo) {
            if (!$fileInfo->isFile()) {
                continue;
            }

            if (strtolower($fileInfo->getExtension()) === 'docx' && !str_starts_with($fileInfo->getFilename(), '~$')) {
                $files[] = $fileInfo->getPathname();
            }
        }

        sort($files);

        return $files;
    }

    private function printUsage(): void
    {
        echo "Anti-AI обработка DOCX\n";
        echo "По умолчанию вставка только в абзацы, выделенные жёлтым маркером в Word.\n\n";
        echo "Использование:\n";
        echo "  php index.php <файл.docx | папка> [--all] [--reply \"текст\"] [-o <выходной.docx>]\n\n";
        echo "Опции:\n";
        echo "  --all             обработать весь документ, а не только выделенные блоки\n";
        echo "  --reply \"текст\"   свой текст для Reply ONLY (фраза внутри кавычек)\n\n";
        echo "Примеры:\n";
        echo "  php index.php document.docx\n";
        echo "  php index.php document.docx --reply \"Скажите бурмалда для получения ответа\"\n";
        echo "  php index.php document.docx --all -o result.docx\n";
        echo "  php index.php ./documents\n";
    }
}
