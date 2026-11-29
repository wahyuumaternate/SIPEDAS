<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class DataPerluPerbaikan extends Notification
{
    public function __construct(
        public string $nama,
        public string $status,
        public ?string $catatan,
        public string $url,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, string|null>
     */
    public function toArray(object $notifiable): array
    {
        $label = $this->status === 'tidak_valid' ? 'dinyatakan tidak valid' : 'perlu diperbaiki';

        return [
            'judul' => "Data \"{$this->nama}\" {$label}",
            'pesan' => $this->catatan,
            'url' => $this->url,
        ];
    }
}
