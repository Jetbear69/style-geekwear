<?php

test('webhook rejects requests without a valid signature', function () {
    config(['services.mercadopago.webhook_secret' => 'test-secret']);

    $this->postJson('/webhooks/mercadopago', [
        'type' => 'payment',
        'data' => ['id' => '123456'],
    ])->assertUnauthorized();
});

test('webhook ignores requests without a payment id', function () {
    config(['services.mercadopago.webhook_secret' => 'test-secret']);

    $this->postJson('/webhooks/mercadopago', [])->assertOk();
});
