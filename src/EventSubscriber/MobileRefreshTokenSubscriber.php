<?php

namespace App\EventSubscriber;

use Lexik\Bundle\JWTAuthenticationBundle\Event\AuthenticationSuccessEvent;
use Lexik\Bundle\JWTAuthenticationBundle\Events;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Appli mobile : le refresh token voyage dans le JSON au lieu du cookie.
 *
 * Le site (navigateur) n'envoie pas l'en-tête et garde son cookie HttpOnly : rien ne change pour lui.
 * L'appli mobile envoie « X-Client: mobile » sur /api/login_check et /api/token/refresh. Elle range
 * le token dans le trousseau du téléphone (expo-secure-store) et le renvoie dans le corps JSON de
 * POST /api/token/refresh et /api/token/invalidate, que gesdinet sait déjà lire.
 */
final class MobileRefreshTokenSubscriber implements EventSubscriberInterface
{
    private const string CLIENT_HEADER = 'X-Client';
    private const string MOBILE_CLIENT = 'mobile';
    // Nom par défaut du paramètre et du cookie dans gesdinet (token_parameter_name)
    private const string TOKEN_NAME = 'refresh_token';

    public function __construct(private readonly RequestStack $requestStack)
    {
    }

    public static function getSubscribedEvents(): array
    {
        // Priorité négative : on passe APRÈS gesdinet (priorité 0), qui vient de créer
        // le refresh token, de le poser en cookie et de l'enlever du JSON.
        return [
            Events::AUTHENTICATION_SUCCESS => ['onAuthenticationSuccess', -10],
        ];
    }

    public function onAuthenticationSuccess(AuthenticationSuccessEvent $event): void
    {
        $request = $this->requestStack->getCurrentRequest();

        if (self::MOBILE_CLIENT !== $request?->headers->get(self::CLIENT_HEADER)) {
            return;
        }

        $response = $event->getResponse();

        foreach ($response->headers->getCookies() as $cookie) {
            if (self::TOKEN_NAME !== $cookie->getName()) {
                continue;
            }

            $data = $event->getData();
            $data[self::TOKEN_NAME] = $cookie->getValue();
            $event->setData($data);

            // Le mobile n'a pas besoin du cookie : on le retire pour qu'il ne soit pas
            // stocké en double par le gestionnaire de cookies natif du téléphone.
            $response->headers->removeCookie($cookie->getName(), $cookie->getPath(), $cookie->getDomain());

            return;
        }
    }
}
