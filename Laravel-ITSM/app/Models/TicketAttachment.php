<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class TicketAttachment extends Model
{
    public function canPreview(): bool
    {
        return in_array($this->mime_type, ['application/pdf', 'image/jpeg', 'image/png'], true);
    }
}
