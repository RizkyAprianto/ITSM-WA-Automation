<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

final class OpenWaClient
{
    public function sendText(string $sessionId, string $chatId, string $text, string $key): Response
    {
        return $this->request()->timeout(20)
            ->withHeaders(['Idempotency-Key' => $key])
            ->post($this->sessionPath($sessionId).'/messages/send-text', [
                'chatId' => $chatId,
                'text' => $text,
                'linkPreview' => false,
            ]);
    }

    public function resolvePhone(string $sessionId, string $contactId): ?string
    {
        $url = $this->sessionPath($sessionId).'/contacts/'.rawurlencode($contactId).'/phone';
        $response = $this->request()->get($url);

        if ($response->notFound()) {
            return null;
        }

        $response->throw();
        $phone = $response->json('phone');

        return is_string($phone) ? $phone : null;
    }

    public function fetchMedia(string $sessionId, string $chatId, string $messageId, int $limit): ?string
    {
        $url = $this->sessionPath($sessionId).'/messages/'.rawurlencode($chatId).'/'.rawurlencode($messageId).'/media';
        $response = $this->request()->withOptions(['stream' => true, 'read_timeout' => 4])->get($url);

        if ($response->notFound()) {
            return null;
        }

        $response->throw();
        $stream = $response->toPsrResponse()->getBody();

        try {
            if ((int) $response->header('Content-Length') > $limit) {
                return null;
            }

            $bytes = '';
            while (! $stream->eof() && strlen($bytes) <= $limit) {
                $chunk = $stream->read(min(65536, $limit + 1 - strlen($bytes)));
                if ($chunk === '' && ! $stream->eof()) {
                    throw new ServiceUnavailableHttpException(null, 'Media OpenWA belum selesai dibaca.');
                }
                $bytes .= $chunk;
            }

            return strlen($bytes) <= $limit ? $bytes : null;
        } finally {
            $stream->close();
        }
    }

    private function sessionPath(string $sessionId): string
    {
        return '/api/sessions/'.rawurlencode($sessionId);
    }

    private function request(): PendingRequest
    {
        $key = config('openwa.api_key');
        if (! is_string($key) || $key === '') {
            throw new ServiceUnavailableHttpException(null, 'Kunci OpenWA belum dikonfigurasi.');
        }

        return Http::baseUrl(rtrim(config('openwa.base_url'), '/'))
            ->withHeaders(['X-API-Key' => $key])
            ->withoutRedirecting()
            ->connectTimeout(2)
            ->timeout(4);
    }
}
