<?php

namespace App\Mail;

use App\Models\SallaStore;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/**
 * Welcomes a merchant who installed Botzo from the Salla app store and shows the first steps.
 */
class SallaWelcomeMail extends Mailable
{
    use Queueable, SerializesModels;

    public const SUPPORT_EMAIL = 'support@botzo.sa';

    public function __construct(public SallaStore $store)
    {
    }

    public function build()
    {
        $domain = trim((string) $this->store->store_domain);

        return $this->subject('أهلًا بك في بوت زو، موتشي جاهز في متجرك')
            ->replyTo(self::SUPPORT_EMAIL, 'دعم بوت زو')
            ->view('emails.salla_welcome')
            ->with([
                'storeName' => $this->store->store_name ?: 'متجرك',
                'storeUrl' => $domain === '' ? null : 'https://'.preg_replace('#^https?://#i', '', $domain),
                'appsUrl' => 'https://s.salla.sa',
                'supportEmail' => self::SUPPORT_EMAIL,
                'logoUrl' => 'https://botzo.sa/images/brand/botzo-favicon-app.png',
            ]);
    }
}
