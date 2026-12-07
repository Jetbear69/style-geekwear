<?php

namespace App\Services;

use Kreait\Firebase\Factory;
use Kreait\Firebase\Messaging\CloudMessage;
use Illuminate\Support\Facades\Log;
use Throwable;

class PushNotificationService
{
    public static function sendToAdmins(string $title, string $message, array $data = []): void
    {
        $credentials = config('firebase.credentials');

        if (! is_string($credentials) || ! is_file($credentials)) {
            Log::warning('[PushNotificationService] No se encontró el archivo de credenciales de Firebase.');

            return;
        }

        try {
            $messaging = (new Factory())
                ->withServiceAccount($credentials)
                ->createMessaging();

            $payload = CloudMessage::fromArray([
                'topic' => config('firebase.admin_topic', 'administradores'),
                'notification' => [
                    'title' => $title,
                    'body' => $message,
                ],
                'data' => self::stringifyData($data),
                'android' => [
                    'priority' => 'high',
                ],
            ]);

            $messaging->send($payload);
        } catch (Throwable $e) {
            Log::error('[PushNotificationService] Error enviando notificación: '.$e->getMessage());
        }
    }

    private static function stringifyData(array $data): array
    {
        $result = [];

        foreach ($data as $key => $value) {
            if (is_scalar($value) || $value === null) {
                $result[(string) $key] = is_bool($value)
                    ? ($value ? '1' : '0')
                    : (string) $value;
                continue;
            }

            $result[(string) $key] = json_encode($value, JSON_UNESCAPED_UNICODE) ?: '';
        }

        return $result;
    }
}
