<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Notification as NotificationFacade;

class DataBaruMenungguVerifikasi extends Notification
{
    public function __construct(
        public string $nama,
        public string $modul,
        public string $url,
    ) {}

    /**
     * Beri tahu verifikator di wilayah data (tidak termasuk role yang melihat semua wilayah).
     *
     * @param  string  $izin  nilai Permission verifikasi modul terkait
     */
    public static function kirim(Model $data, string $nama, string $modul, string $izin, string $url): void
    {
        $penerima = User::query()
            ->where('status', 'aktif')
            ->whereKeyNot(auth()->id())
            ->whereHas('role', fn ($q) => $q->whereJsonContains('hak_akses', $izin)->whereNotIn('slug', User::ROLE_SEMUA_WILAYAH))
            ->where(fn ($q) => $q->whereNull('kecamatan_id')->orWhere('kecamatan_id', $data->kecamatan_id))
            ->where(fn ($q) => $q->whereNull('desa_kelurahan_id')->orWhere('desa_kelurahan_id', $data->desa_kelurahan_id))
            ->get();

        if ($penerima->isNotEmpty()) {
            NotificationFacade::send($penerima, new self($nama, $modul, $url));
        }
    }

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
        return [
            'judul' => "Data {$this->modul} baru menunggu verifikasi",
            'pesan' => $this->nama,
            'url' => $this->url,
        ];
    }
}
