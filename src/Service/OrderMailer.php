<?php

namespace App\Service;

use App\Entity\Commande;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mailer\MailerInterface;

class OrderMailer
{
    private MailerInterface $mailer;

    public function __construct(MailerInterface $mailer)
    {
        $this->mailer = $mailer;
    }

    public function sendNewOrderEmail(Commande $commande): void
    {
        $email = (new TemplatedEmail())
            ->from('noreply@myshop.com')
            ->to('kchaou.ahmed114@gmail.com')
            ->subject('Nouvelle commande reçue ! - MyShop')
            ->htmlTemplate('emails/new_order.html.twig')
            ->context([
                'commande' => $commande,
                'user' => $commande->getUser(),
            ]);

        $this->mailer->send($email);
    }
}
