<?php

class Paysera_WalletApi_Listener_ClientCertificateSetter implements Paysera_WalletApi_EventDispatcher_EventSubscriberInterface
{
    /**
     * @var Paysera_WalletApi_Http_ClientCertificate
     */
    private $clientCertificate;

    /**
     * @param Paysera_WalletApi_Http_ClientCertificate $clientCertificate
     */
    public function __construct(Paysera_WalletApi_Http_ClientCertificate $clientCertificate)
    {
        $this->clientCertificate = $clientCertificate;
    }

    public function onBeforeRequest(Paysera_WalletApi_Event_RequestEvent $event)
    {
        $request = $event->getRequest();
        if ($request->getClientCertificate() === null) {
            $request->setClientCertificate(clone $this->clientCertificate);
        }
    }

    public static function getSubscribedEvents()
    {
        return array(
            Paysera_WalletApi_Events::BEFORE_REQUEST => array('onBeforeRequest', 100),
        );
    }
}
