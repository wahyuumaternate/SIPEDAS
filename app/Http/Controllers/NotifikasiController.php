<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NotifikasiController extends Controller
{
    public function buka(Request $request, string $notifikasi): RedirectResponse
    {
        $item = $request->user()->notifications()->findOrFail($notifikasi);
        $item->markAsRead();

        $url = $item->data['url'] ?? route('dashboard');

        // Hanya tautan internal aplikasi.
        return redirect()->to(str_starts_with($url, url('/')) ? $url : route('dashboard'));
    }

    public function bacaSemua(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return back();
    }
}
