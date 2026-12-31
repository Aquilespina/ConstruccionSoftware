<?php

namespace App\Mail;

use App\Models\User;
use App\Support\Clinica;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class EnlaceContrasena extends Mailable
{
    public string $clinica;

    public function __construct(public User $usuario, public string $enlace, public bool $olvidada = false)
    {
        $this->clinica = Clinica::datos()['nombre'];
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(config('mail.from.address'), $this->clinica),
            subject: ($this->olvidada ? 'Recupera tu contraseña' : 'Crea tu contraseña')." | {$this->clinica}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'correos.enlace-contrasena',
            text: 'correos.enlace-contrasena-texto',
            with: ['horas' => intdiv(config('auth.passwords.users.expire'), 60)],
        );
    }
}
