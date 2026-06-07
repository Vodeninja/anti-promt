<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\ProcessOptions;
use RuntimeException;
use Throwable;

final class UploadService
{
    public function __construct(
        private readonly DocxProcessor $docxProcessor,
    ) {
    }

    /** @return array<int, array<string, mixed>> */
    public function normalizeUploadedFiles(): array
    {
        if (!isset($_FILES['files'])) {
            return [];
        }

        $files = $_FILES['files'];
        if (!is_array($files['name'] ?? null)) {
            return [$files];
        }

        $normalized = [];
        $count = count($files['name']);

        for ($i = 0; $i < $count; $i++) {
            $normalized[] = [
                'name' => $files['name'][$i],
                'type' => $files['type'][$i],
                'tmp_name' => $files['tmp_name'][$i],
                'error' => $files['error'][$i],
                'size' => $files['size'][$i],
            ];
        }

        return $normalized;
    }

    public function createProcessOptionsFromRequest(): ProcessOptions
    {
        $mode = strtolower((string) ($_POST['mode'] ?? 'marked'));
        $replyText = PromptService::normalizeReplyText((string) ($_POST['reply_text'] ?? ''));

        return new ProcessOptions(
            onlyMarked: $mode !== 'all',
            replyText: $replyText,
        );
    }

    public function makeDownloadName(string $originalName): string
    {
        $name = preg_replace('/\.docx$/i', '_modified.docx', $originalName);
        return $name !== null && $name !== '' ? $name : 'modified.docx';
    }

    public function processUploadedDocx(array $upload, ?ProcessOptions $options = null): string
    {
        if (($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Ошибка загрузки файла.');
        }

        $originalName = (string) ($upload['name'] ?? 'document.docx');
        if (strtolower(pathinfo($originalName, PATHINFO_EXTENSION)) !== 'docx') {
            throw new RuntimeException("Файл «{$originalName}» не является .docx");
        }

        $tmpInput = (string) ($upload['tmp_name'] ?? '');
        if ($tmpInput === '' || !is_uploaded_file($tmpInput)) {
            throw new RuntimeException('Некорректный загруженный файл.');
        }

        $tmpOutput = tempnam(sys_get_temp_dir(), 'docx_out_') . '.docx';

        if (!copy($tmpInput, $tmpOutput)) {
            @unlink($tmpOutput);
            throw new RuntimeException('Не удалось подготовить временный файл.');
        }

        try {
            $this->docxProcessor->replaceSpacesInDocx($tmpOutput, $tmpOutput, $options);
            return $tmpOutput;
        } catch (Throwable $e) {
            @unlink($tmpOutput);
            throw $e;
        }
    }
}
