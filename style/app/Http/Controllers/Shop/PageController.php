<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreContactRequest;
use App\Mail\ContactMessage;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class PageController extends Controller
{
    public function about(): View
    {
        return view('shop.pages.about');
    }

    public function shipping(): View
    {
        return view('shop.pages.shipping');
    }

    public function refunds(): View
    {
        return view('shop.pages.refunds');
    }

    public function faq(): View
    {
        return view('shop.pages.faq');
    }

    public function privacy(): View
    {
        return view('shop.pages.privacy');
    }

    public function terms(): View
    {
        return view('shop.pages.terms');
    }

    public function contact(): View
    {
        return view('shop.pages.contact', [
            'storePhone' => trim((string) Setting::get('store_phone', '')),
            'storeEmail' => trim((string) Setting::get('store_email', '')),
            'whatsappUrl' => $this->whatsappUrl(),
        ]);
    }

    public function sendContact(StoreContactRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $subjects = [
            'producto' => 'Consulta sobre un producto',
            'pedido' => 'Consulta sobre un pedido',
            'envios' => 'Información sobre envíos',
            'cambios' => 'Cambios o problemas con un producto',
            'otro' => 'Otro motivo',
        ];

        try {
            Mail::to(config('mail.contact_to'))
                ->send(new ContactMessage(
                    senderName: $data['name'],
                    senderEmail: $data['email'],
                    subjectLabel: $subjects[$data['subject']] ?? 'Otro motivo',
                    bodyMessage: $data['message'],
                ));
        } catch (\Throwable $e) {
            report($e);

            return redirect()
                ->route('shop.contact')
                ->withInput()
                ->with('contact_error', 'No pudimos enviar tu mensaje en este momento. Intenta nuevamente en unos minutos o escríbenos por WhatsApp.');
        }

        return redirect()
            ->route('shop.contact')
            ->with('contact_success', 'Gracias por escribirnos. Te responderemos a la brevedad posible por correo electrónico.');
    }

    private function whatsappUrl(): ?string
    {
        $phone = preg_replace('/\D+/', '', (string) Setting::get('store_phone', ''));

        if ($phone === '') {
            return null;
        }

        $text = rawurlencode('Hola Style Geek Wear, necesito ayuda con mi consulta.');

        return "https://wa.me/{$phone}?text={$text}";
    }
}
