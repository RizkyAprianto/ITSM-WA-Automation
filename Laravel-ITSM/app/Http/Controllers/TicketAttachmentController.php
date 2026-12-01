<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;

final class TicketAttachmentController extends Controller
{
    public function __invoke(Ticket $ticket, string $attachment, string $mode): BinaryFileResponse
    {
        Gate::authorize('view', $ticket);
        $file = $ticket->attachments()->findOrFail($attachment);
        $inline = $mode === 'lihat';
        abort_if($inline && ! $file->canPreview(), 404);

        $disk = Storage::disk('ticket_attachments');
        $root = realpath($disk->path(''));
        $path = realpath($disk->path($file->file_path));
        abort_unless($root && $path && str_starts_with($path, $root.DIRECTORY_SEPARATOR)
            && is_file($path) && is_readable($path), 404);

        $name = basename(str_replace('\\', '/', $file->file_name));

        return response()->file($path, [
            'Content-Type' => $inline ? $file->mime_type : 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'SAMEORIGIN',
        ])->setContentDisposition(
            $inline ? ResponseHeaderBag::DISPOSITION_INLINE : ResponseHeaderBag::DISPOSITION_ATTACHMENT,
            $name,
            'lampiran-'.$file->getKey(),
        );
    }
}
