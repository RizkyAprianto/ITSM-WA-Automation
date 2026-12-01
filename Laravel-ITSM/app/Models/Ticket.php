<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class Ticket extends Model
{
    public const STATUSES = [
        'baru' => 'Baru', 'ditugaskan' => 'Ditugaskan', 'diproses' => 'Diproses',
        'selesai' => 'Selesai', 'ditutup' => 'Ditutup',
    ];

    public const CATEGORIES = [
        'reset_ad' => 'Reset login AD', 'unlock_ad' => 'Unlock login AD',
        'akses_usb' => 'Akses USB', 'akses_wifi' => 'Akses WiFi',
        'akses_usb_wifi' => 'Akses USB dan WiFi', 'hardening_laptop' => 'Hardening laptop',
        'hardening_komputer' => 'Hardening komputer',
    ];

    public function attachments(): HasMany
    {
        return $this->hasMany(TicketAttachment::class);
    }
}
