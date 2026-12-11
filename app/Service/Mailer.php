<?php

declare(strict_types=1);

namespace App\Service;

/**
 * Outgoing e-mail boundary.
 *
 * The application only depends on this interface: a real SMTP transport can
 * replace the simulated log mailer without changing the business services.
 */
interface Mailer
{
    public function envoyer(string $destinataire, string $sujet, string $corps): void;
}
