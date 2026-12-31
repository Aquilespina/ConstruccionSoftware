<?php

namespace App\Mail;

use Illuminate\Support\Facades\Http;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\MessageConverter;

/**
 * Envía el correo por HTTPS a un script de Google (Gmail), porque Render gratis bloquea los puertos SMTP.
 */
class AppsScriptTransport extends AbstractTransport
{
    public function __construct(private string $url, private string $clave)
    {
        parent::__construct();
        // Con varias cuentas abiertas, Google muestra «/macros/u/3/s/…», que fuera del navegador da 404
        $this->url = preg_replace('#/macros/u/\d+/#', '/macros/', $url);
    }

    protected function doSend(SentMessage $message): void
    {
        $correo = MessageConverter::toEmail($message->getOriginalMessage());

        foreach ($message->getEnvelope()->getRecipients() as $destinatario) {
            $respuesta = Http::connectTimeout(8)->timeout(20)->post($this->url, [
                'clave' => $this->clave,
                'para' => $destinatario->getAddress(),
                'asunto' => $correo->getSubject(),
                'texto' => (string) $correo->getTextBody(),
                'html' => (string) $correo->getHtmlBody(),
                'nombre' => ($correo->getFrom()[0] ?? null)?->getName() ?? '',
            ]);

            // Apps Script responde 200 aunque falle: solo vale un {"ok": true}
            if (! $respuesta->successful() || $respuesta->json('ok') !== true) {
                $motivo = $respuesta->json('error');
                throw new TransportException('Apps Script no envió el correo: '
                    .(is_string($motivo) ? $motivo : "respuesta inesperada (HTTP {$respuesta->status()})"));
            }
        }
    }

    public function __toString(): string
    {
        return 'apps_script';
    }
}
