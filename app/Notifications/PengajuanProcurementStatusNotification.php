<?php

namespace App\Notifications;

use App\Models\Procurement;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class PengajuanProcurementStatusNotification extends Notification
{
    use Queueable;

    public function __construct(
        public Procurement $procurement,
        public string $title,
        public string $message,
        public string $targetUrl
    ) {
    }

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'procurement_id' => $this->procurement->id,
            'tipe' => $this->procurement->tipe,
            'nomor_pengajuan' => $this->procurement->nomor_pengajuan,
            'status' => $this->procurement->status,
            'title' => $this->title,
            'message' => $this->message,
            'url' => $this->targetUrl,
        ];
    }
}
