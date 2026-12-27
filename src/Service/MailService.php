<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\Reservation;
use App\View\SallePresentation;
use App\View\View;

final class MailService
{
    /**
     * Envoie un e-mail de confirmation lors de la création d'une réservation.
     * Supporte :
     *  1. API HTTP Resend (RESEND_API_KEY) — recommandé sur Render (port 443)
     *  2. Serveur SMTP (MAIL_HOST, MAIL_PORT, MAIL_USERNAME, MAIL_PASSWORD)
     *  3. Mode aperçu local si aucun fournisseur n'est encore configuré
     *
     * @return array{sent:bool,mode:string,detail:string,to:string,subject:string,html:string}
     */
    public function envoyerConfirmationReservation(Reservation $reservation): array
    {
        $salleNom = $reservation->salle->nom ?? ('Salle #' . $reservation->salle_id);
        $batiment = $reservation->salle->batiment ?? 'Campus';
        $debut = $reservation->date_debut->format('d/m/Y à H:i');
        $fin = $reservation->date_fin->format('d/m/Y à H:i');
        $duree = SallePresentation::formatDuree($reservation->date_debut, $reservation->date_fin);

        $subject = sprintf('Confirmation de votre réservation #%d — %s', (int) $reservation->id, $salleNom);

        $html = sprintf(
            '<div style="font-family:Arial,sans-serif;max-width:600px;margin:0 auto;border:1px solid #ece1e6;border-radius:12px;overflow:hidden;">'
            . '<div style="background:#881337;color:#ffffff;padding:24px 28px;">'
            . '<h2 style="margin:0;font-size:20px;">Réservation confirmée</h2>'
            . '<p style="margin:6px 0 0;opacity:0.9;font-size:14px;">CampusSpace — Gestion des salles</p>'
            . '</div>'
            . '<div style="padding:24px 28px;color:#2c1020;line-height:1.6;">'
            . '<p>Bonjour <strong>%s</strong>,</p>'
            . '<p>Votre réservation a bien été enregistrée et confirmée. Voici le récapitulatif :</p>'
            . '<table style="width:100%%;border-collapse:collapse;margin:16px 0;background:#fcf8f9;border-radius:8px;">'
            . '<tr><td style="padding:10px 14px;color:#7c6571;">Référence</td><td style="padding:10px 14px;font-weight:700;">#%d</td></tr>'
            . '<tr><td style="padding:10px 14px;color:#7c6571;">Salle</td><td style="padding:10px 14px;font-weight:700;">%s (%s)</td></tr>'
            . '<tr><td style="padding:10px 14px;color:#7c6571;">Début</td><td style="padding:10px 14px;">%s</td></tr>'
            . '<tr><td style="padding:10px 14px;color:#7c6571;">Fin</td><td style="padding:10px 14px;">%s (%s)</td></tr>'
            . '<tr><td style="padding:10px 14px;color:#7c6571;">Motif</td><td style="padding:10px 14px;">%s</td></tr>'
            . '</table>'
            . '<p style="font-size:13px;color:#7c6571;">Vous pouvez consulter ou annuler votre réservation à tout moment depuis votre espace connecté.</p>'
            . '</div></div>',
            View::e((string) $reservation->responsable),
            (int) $reservation->id,
            View::e($salleNom),
            View::e($batiment),
            View::e($debut),
            View::e($fin),
            View::e($duree),
            View::e((string) $reservation->motif)
        );

        return $this->send((string) $reservation->email, $subject, $html);
    }

    /**
     * @return array{sent:bool,mode:string,detail:string,to:string,subject:string,html:string}
     */
    public function envoyerAnnulationReservation(Reservation $reservation): array
    {
        $salleNom = $reservation->salle->nom ?? ('Salle #' . $reservation->salle_id);
        $subject = sprintf('Annulation de votre réservation #%d — %s', (int) $reservation->id, $salleNom);
        $html = sprintf(
            '<div style="font-family:Arial,sans-serif;max-width:600px;margin:0 auto;border:1px solid #e5e7eb;border-radius:12px;overflow:hidden;">'
            . '<div style="background:#991b1b;color:#ffffff;padding:22px 26px;">'
            . '<h2 style="margin:0;font-size:19px;">Réservation annulée</h2>'
            . '</div>'
            . '<div style="padding:22px 26px;color:#1f2937;line-height:1.6;">'
            . '<p>Bonjour <strong>%s</strong>,</p>'
            . '<p>Votre réservation <strong>#%d</strong> pour la salle <strong>%s</strong> (%s) a bien été annulée et le créneau a été libéré.</p>'
            . '</div></div>',
            View::e((string) $reservation->responsable),
            (int) $reservation->id,
            View::e($salleNom),
            View::e($reservation->date_debut->format('d/m/Y H:i'))
        );

        return $this->send((string) $reservation->email, $subject, $html);
    }

    /**
     * @return array{sent:bool,mode:string,detail:string,to:string,subject:string,html:string}
     */
    public function send(string $to, string $subject, string $html): array
    {
        $resendKey = $this->env('RESEND_API_KEY');
        if ($resendKey !== '') {
            $res = $this->sendViaResend($resendKey, $to, $subject, $html);
            if ($res['sent']) {
                return $res;
            }
        }

        $host = $this->env('MAIL_HOST');
        $user = $this->env('MAIL_USERNAME');
        $pass = $this->env('MAIL_PASSWORD');

        if ($host !== '' && $user !== '' && $pass !== '') {
            return $this->sendViaSmtp($host, $user, $pass, $to, $subject, $html);
        }

        return [
            'sent' => false,
            'mode' => 'preview',
            'detail' => 'Service d’envoi d’e-mail en mode aperçu (configurez RESEND_API_KEY ou MAIL_HOST/MAIL_USERNAME/MAIL_PASSWORD sur Render pour l’envoi réel).',
            'to' => $to,
            'subject' => $subject,
            'html' => $html,
        ];
    }

    /**
     * @return array{sent:bool,mode:string,detail:string,to:string,subject:string,html:string}
     */
    private function sendViaResend(string $apiKey, string $to, string $subject, string $html): array
    {
        $from = $this->env('MAIL_FROM', 'CampusSpace <onboarding@resend.dev>');
        $payload = json_encode([
            'from' => $from,
            'to' => [$to],
            'subject' => $subject,
            'html' => $html,
        ]);

        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => "Authorization: Bearer {$apiKey}\r\nContent-Type: application/json\r\n",
                'content' => (string) $payload,
                'timeout' => 10,
                'ignore_errors' => true,
            ],
        ]);

        $resp = @file_get_contents('https://api.resend.com/emails', false, $context);
        $statusLine = $http_response_header[0] ?? '';
        $ok = str_contains($statusLine, ' 200') || str_contains($statusLine, ' 201');

        return [
            'sent' => $ok,
            'mode' => 'resend',
            'detail' => $ok
                ? "Un e-mail de confirmation a été envoyé à {$to}."
                : 'Échec Resend : ' . ($resp ?: $statusLine),
            'to' => $to,
            'subject' => $subject,
            'html' => $html,
        ];
    }

    /**
     * Client SMTP natif PHP (support STARTTLS port 587 et SSL port 465).
     *
     * @return array{sent:bool,mode:string,detail:string,to:string,subject:string,html:string}
     */
    private function sendViaSmtp(
        string $host,
        string $username,
        string $password,
        string $to,
        string $subject,
        string $html
    ): array {
        $port = (int) $this->env('MAIL_PORT', '587');
        $encryption = strtolower($this->env('MAIL_ENCRYPTION', $port === 465 ? 'ssl' : 'tls'));
        $fromEmail = $this->env('MAIL_FROM_ADDRESS', $username);
        $fromName = $this->env('MAIL_FROM_NAME', 'CampusSpace');

        $remote = ($encryption === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;
        $socket = @stream_socket_client($remote, $errno, $errstr, 10, STREAM_CLIENT_CONNECT);

        if (!$socket) {
            return [
                'sent' => false,
                'mode' => 'smtp',
                'detail' => "Connexion SMTP impossible ({$errstr}).",
                'to' => $to,
                'subject' => $subject,
                'html' => $html,
            ];
        }

        stream_set_timeout($socket, 10);

        $read = static function () use ($socket): string {
            $data = '';
            while (($line = fgets($socket, 515)) !== false) {
                $data .= $line;
                if (isset($line[3]) && $line[3] === ' ') {
                    break;
                }
            }

            return $data;
        };

        $cmd = static function (string $command) use ($socket, $read): string {
            fwrite($socket, $command . "\r\n");

            return $read();
        };

        try {
            $read();
            $cmd('EHLO campusspace.local');

            if ($encryption === 'tls') {
                $resp = $cmd('STARTTLS');
                if (!str_starts_with($resp, '220')) {
                    throw new \RuntimeException('STARTTLS refusé par le serveur SMTP.');
                }
                if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    throw new \RuntimeException('Échec de négociation TLS.');
                }
                $cmd('EHLO campusspace.local');
            }

            $authResp = $cmd('AUTH LOGIN');
            if (!str_starts_with($authResp, '334')) {
                throw new \RuntimeException('AUTH LOGIN non supporté.');
            }
            $cmd(base64_encode($username));
            $passResp = $cmd(base64_encode($password));
            if (!str_starts_with($passResp, '235')) {
                throw new \RuntimeException('Identifiants SMTP refusés.');
            }

            $cmd("MAIL FROM:<{$fromEmail}>");
            $rcptResp = $cmd("RCPT TO:<{$to}>");
            if (!str_starts_with($rcptResp, '250') && !str_starts_with($rcptResp, '251')) {
                throw new \RuntimeException('Destinataire rejeté par SMTP.');
            }

            $cmd('DATA');
            $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
            $headers = [
                "From: {$fromName} <{$fromEmail}>",
                "To: <{$to}>",
                "Subject: {$encodedSubject}",
                'MIME-Version: 1.0',
                'Content-Type: text/html; charset=UTF-8',
                'Content-Transfer-Encoding: base64',
            ];
            $message = implode("\r\n", $headers) . "\r\n\r\n" . chunk_split(base64_encode($html)) . "\r\n.";
            $dataResp = $cmd($message);
            $cmd('QUIT');
            fclose($socket);

            $ok = str_starts_with($dataResp, '250');

            return [
                'sent' => $ok,
                'mode' => 'smtp',
                'detail' => $ok
                    ? "Un e-mail de confirmation a été envoyé à {$to}."
                    : 'Erreur SMTP lors de l’envoi : ' . trim($dataResp),
                'to' => $to,
                'subject' => $subject,
                'html' => $html,
            ];
        } catch (\Throwable $e) {
            @fclose($socket);

            return [
                'sent' => false,
                'mode' => 'smtp',
                'detail' => 'Erreur SMTP : ' . $e->getMessage(),
                'to' => $to,
                'subject' => $subject,
                'html' => $html,
            ];
        }
    }

    private function env(string $key, string $default = ''): string
    {
        $val = $_ENV[$key] ?? getenv($key);

        return ($val === false || $val === null || $val === '') ? $default : (string) $val;
    }
}
