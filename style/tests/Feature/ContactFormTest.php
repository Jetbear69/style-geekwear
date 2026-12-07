<?php

use App\Mail\ContactMessage;
use Illuminate\Support\Facades\Mail;

test('contact form sends an email to the configured mailbox', function () {
    Mail::fake();
    config(['mail.contact_to' => 'soporte@tutienda.com']);

    $this->post(route('shop.contact.send'), [
        'name' => 'Cliente Demo',
        'email' => 'cliente@example.com',
        'subject' => 'producto',
        'message' => 'Quisiera saber si tienen tallas disponibles de la polera negra.',
    ])->assertRedirect(route('shop.contact'));

    Mail::assertSent(ContactMessage::class, function (ContactMessage $mail) {
        return $mail->hasTo('soporte@tutienda.com')
            && $mail->senderEmail === 'cliente@example.com';
    });
});

test('contact form rejects an invalid submission and sends nothing', function () {
    Mail::fake();

    $this->post(route('shop.contact.send'), [
        'name' => 'AB123',
        'email' => 'no-es-correo',
        'subject' => 'inventado',
        'message' => 'corto',
    ])->assertSessionHasErrors(['name', 'email', 'subject', 'message']);

    Mail::assertNothingSent();
});
