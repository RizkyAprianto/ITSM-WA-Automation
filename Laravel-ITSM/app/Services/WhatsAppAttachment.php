<?php

namespace App\Services;

use finfo;
use ZipArchive;

final class WhatsAppAttachment
{
    public const MAX_BYTES = 5_000_000;

    private const MIME = [
        'pdf' => 'application/pdf',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    ];

    public function __construct(private OpenWaClient $openWa) {}

    public function read(array $media, string $sessionId, string $chatId, string $messageId): ?array
    {
        if (is_numeric($media['sizeBytes'] ?? null) && (float) $media['sizeBytes'] > self::MAX_BYTES) {
            return null;
        }

        $providedName = is_string($media['filename'] ?? null) ? $media['filename'] : '';
        $name = trim(preg_replace('/[\x00-\x1F\x7F]/', '', basename(str_replace('\\', '/', $providedName))));
        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));

        if ($name === '') {
            $extension = array_search($media['mimetype'] ?? null, self::MIME, true) ?: '';
            $name = 'lampiran.'.$extension;
        }

        if (! isset(self::MIME[$extension]) || mb_strlen($name) > 255) {
            return null;
        }

        $encoded = $media['data'] ?? null;
        if (is_string($encoded) && $encoded !== '') {
            $encoded = preg_replace('/\Adata:[^,]{1,150};base64,/', '', $encoded);
            if (strlen($encoded) > 4 * (int) ceil(self::MAX_BYTES / 3)) {
                return null;
            }
            $bytes = base64_decode($encoded, true);
        } elseif (($media['omitted'] ?? false) === true) {
            $bytes = $this->openWa->fetchMedia($sessionId, $chatId, $messageId, self::MAX_BYTES);
        } else {
            return null;
        }

        if (! is_string($bytes) || $bytes === '' || strlen($bytes) > self::MAX_BYTES) {
            return null;
        }

        $detected = (new finfo(FILEINFO_MIME_TYPE))->buffer($bytes);
        $allowed = match ($extension) {
            'docx', 'xlsx' => in_array($detected, [self::MIME[$extension], 'application/zip'], true)
                && $this->matchesOfficePackage($bytes, $extension),
            default => $detected === self::MIME[$extension],
        };

        return $allowed ? [
            'bytes' => $bytes,
            'name' => $name,
            'extension' => $extension,
            'mime' => self::MIME[$extension],
        ] : null;
    }

    private function matchesOfficePackage(string $bytes, string $extension): bool
    {
        $file = tmpfile();
        if ($file === false) {
            throw new \RuntimeException('Tidak bisa membuka berkas sementara.');
        }

        try {
            if (fwrite($file, $bytes) !== strlen($bytes)) {
                throw new \RuntimeException('Tidak bisa menulis berkas sementara.');
            }
            fflush($file);

            $zip = new ZipArchive;
            if ($zip->open(stream_get_meta_data($file)['uri'], ZipArchive::RDONLY) !== true) {
                return false;
            }

            try {
                $part = $extension === 'docx' ? 'word/document.xml' : 'xl/workbook.xml';
                if ($zip->locateName($part) === false || $zip->locateName('[Content_Types].xml') === false) {
                    return false;
                }

                for ($index = 0; $index < $zip->numFiles; $index++) {
                    $entry = $zip->getNameIndex($index);
                    if (is_string($entry) && str_ends_with(strtolower($entry), '/vbaproject.bin')) {
                        return false;
                    }
                }

                return true;
            } finally {
                $zip->close();
            }
        } finally {
            fclose($file);
        }
    }
}
