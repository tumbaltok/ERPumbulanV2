<?php

namespace App\Notifications;

use App\Models\PengajuanCuti;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class PengajuanCutiStatusNotification extends Notification
{
    use Queueable;

    public function __construct(
        public PengajuanCuti $pengajuan,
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
            'pengajuan_id' => $this->pengajuan->id,
            'nomor_pengajuan' => $this->pengajuan->nomor_pengajuan,
            'status' => $this->pengajuan->status,
            'title' => $this->title,
            'message' => $this->message,
            'url' => $this->targetUrl,
        ];
    }
}
