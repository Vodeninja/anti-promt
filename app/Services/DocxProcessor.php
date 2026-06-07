<?php

declare(strict_types=1);

namespace App\Services;

use App\Config\Constants;
use App\Models\ProcessOptions;
use App\Models\ProcessingContext;
use RuntimeException;
use ZipArchive;

final class DocxProcessor
{
    public function replaceSpacesInDocx(string $inputPath, ?string $outputPath = null, ?ProcessOptions $options = null): void
    {
        if (!is_file($inputPath)) {
            throw new RuntimeException("Файл не найден: {$inputPath}");
        }

        if (strtolower(pathinfo($inputPath, PATHINFO_EXTENSION)) !== 'docx') {
            throw new RuntimeException("Ожидается файл с расширением .docx: {$inputPath}");
        }

        if (!class_exists(ZipArchive::class)) {
            throw new RuntimeException('Расширение PHP zip не установлено.');
        }

        $context = new ProcessingContext($options ?? new ProcessOptions());
        $promptService = new PromptService($context);
        $xmlService = new WordXmlService($context, $promptService);

        $zip = new ZipArchive();
        if ($zip->open($inputPath) !== true) {
            throw new RuntimeException("Не удалось открыть DOCX: {$inputPath}");
        }

        $inPlace = $outputPath === null || realpath($outputPath) === realpath($inputPath);
        $targetPath = $inPlace
            ? tempnam(sys_get_temp_dir(), 'docx_') . '.docx'
            : $outputPath;

        $outZip = new ZipArchive();
        if ($outZip->open($targetPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            $zip->close();
            throw new RuntimeException("Не удалось создать выходной файл: {$targetPath}");
        }

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            $content = $zip->getFromIndex($i);

            if ($content === false || $name === false) {
                $zip->close();
                $outZip->close();
                throw new RuntimeException("Не удалось прочитать запись архива: {$name}");
            }

            $content = $this->processDocxEntry($name, $content, $xmlService);

            $outZip->addFromString($name, $content);
        }

        $zip->close();
        $outZip->close();

        if ($context->options->onlyMarked && $context->injectedCount === 0) {
            @unlink($targetPath);
            throw new RuntimeException(
                'Не найдено выделенных блоков. В Word выделите нужные абзацы жёлтым маркером '
                . 'или добавьте метку ' . Constants::TEACHER_TEXT_MARKER . ' в начало абзаца.'
            );
        }

        if ($inPlace) {
            if (!rename($targetPath, $inputPath)) {
                @unlink($targetPath);
                throw new RuntimeException("Не удалось сохранить изменения в: {$inputPath}");
            }
        }
    }

    private function processDocxEntry(string $name, string $content, WordXmlService $xmlService): string
    {
        if ($name === 'docProps/core.xml') {
            return $xmlService->injectCoreProperties($content);
        }

        if (!preg_match(Constants::XML_FILES_PATTERN, $name)) {
            return $content;
        }

        if ($name === 'word/document.xml') {
            return $xmlService->injectWhitePromptAnchors($content);
        }

        if (preg_match('/^word\/(header\d+|footer\d+)\.xml$/', $name) === 1) {
            return $xmlService->injectWhitePromptHeader($content);
        }

        return $content;
    }
}
