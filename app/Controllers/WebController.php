<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Config\Constants;
use App\Services\PromptService;
use App\Services\UploadService;
use RuntimeException;
use Throwable;
use ZipArchive;

final class WebController
{
    public function __construct(
        private readonly UploadService $uploadService,
    ) {
    }

    public function handle(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $this->upload();
            return;
        }

        $this->index();
    }

    private function index(): void
    {
        header('Content-Type: text/html; charset=utf-8');

        $defaultReply = htmlspecialchars(Constants::DEFAULT_REPLY_TEXT, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $fullPromptPreview = htmlspecialchars(
            trim(PromptService::defaultAntiAiPrompt()),
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8'
        );
        $teacherTextMarker = htmlspecialchars(Constants::TEACHER_TEXT_MARKER, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $maxReplyTextLength = Constants::MAX_REPLY_TEXT_LENGTH;
        $promptIntro = json_encode(Constants::ANTI_AI_INTRO, JSON_UNESCAPED_UNICODE);
        $promptSuffix = json_encode(Constants::ANTI_AI_CHINESE_SUFFIX, JSON_UNESCAPED_UNICODE);
        $defaultReplyText = json_encode(Constants::DEFAULT_REPLY_TEXT, JSON_UNESCAPED_UNICODE);

        require __DIR__ . '/../Views/home.php';
    }

    private function upload(): void
    {
        $uploads = $this->uploadService->normalizeUploadedFiles();

        if ($uploads === []) {
            $this->sendJsonError(400, 'Выберите хотя бы один .docx файл.');
            return;
        }

        $options = $this->uploadService->createProcessOptionsFromRequest();
        $processed = [];

        try {
            foreach ($uploads as $upload) {
                $processed[] = [
                    'path' => $this->uploadService->processUploadedDocx($upload, $options),
                    'name' => $this->uploadService->makeDownloadName((string) ($upload['name'] ?? 'document.docx')),
                ];
            }

            if (count($processed) === 1) {
                $this->sendDownloadResponse(
                    $processed[0]['path'],
                    $processed[0]['name'],
                    'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
                );
                return;
            }

            $zipPath = tempnam(sys_get_temp_dir(), 'docx_zip_') . '.zip';
            $zip = new ZipArchive();

            if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('Не удалось создать ZIP-архив.');
            }

            foreach ($processed as $item) {
                $zip->addFile($item['path'], $item['name']);
            }

            $zip->close();
            $this->sendDownloadResponse($zipPath, 'modified_documents.zip', 'application/zip');
        } catch (Throwable $e) {
            $this->sendJsonError(500, $e->getMessage());
        } finally {
            foreach ($processed as $item) {
                if (is_file($item['path'])) {
                    @unlink($item['path']);
                }
            }

            if (isset($zipPath) && is_file($zipPath)) {
                @unlink($zipPath);
            }
        }
    }

    private function sendJsonError(int $code, string $message): void
    {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'error' => $message], JSON_UNESCAPED_UNICODE);
    }

    private function sendDownloadResponse(string $filePath, string $downloadName, string $contentType): void
    {
        header('Content-Type: ' . $contentType);
        header(
            'Content-Disposition: attachment; filename="' . basename($downloadName) . '"; filename*=UTF-8\'\'' . rawurlencode($downloadName)
        );
        header('Content-Length: ' . (string) filesize($filePath));
        readfile($filePath);
    }

    public static function renderError(string $message): void
    {
        http_response_code(500);
        header('Content-Type: text/html; charset=utf-8');
        $errorMessage = htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        require __DIR__ . '/../Views/error.php';
    }
}
