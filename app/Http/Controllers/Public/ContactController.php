<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ContactController extends Controller
{
    /**
     * Menampilkan halaman kontak publik.
     */
    public function index(): Response
    {
        return Inertia::render('Contact', [
            'title' => 'Kontak',
            'googleMapsApiKey' => (string) config('services.google_maps.api_key', ''),
            'seo' => [
                'title' => 'Kontak BATANI',
                'description' => 'Hubungi tim BATANI untuk informasi, kolaborasi, dan layanan.',
            ],
        ]);
    }

    /**
     * Menyimpan pesan kontak dari pengunjung.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email:rfc', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'subject' => ['required', 'string', 'max:200'],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
        ]);

        ContactMessage::create([
            'name' => trim($validated['name']),
            'email' => trim($validated['email']),
            'phone' => isset($validated['phone']) && trim($validated['phone']) !== ''
                ? trim($validated['phone'])
                : null,
            'subject' => trim($validated['subject']),
            'message' => trim($validated['message']),
            'status' => 'new',
        ]);

        return back()->with(
            'success',
            'Pesan Anda telah berhasil dikirim. Tim kami akan segera menghubungi Anda.'
        );
    }
}
