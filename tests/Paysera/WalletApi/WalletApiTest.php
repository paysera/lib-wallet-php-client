<?php

class Paysera_WalletApi_WalletApiTest extends PHPUnit_Framework_TestCase
{
    /**
     * @dataProvider dataProviderForSentCertificateTest
     *
     * @param string|Paysera_WalletApi_Http_ClientCertificate $authentication
     * @param Paysera_WalletApi_Entity_MacAccessToken|null    $token
     * @param array                                           $expectedCall
     */
    public function testSentCertificate($authentication, $token, array $expectedCall)
    {
        $webClient = $this->getMock('Paysera_WalletApi_Http_ClientInterface');
        $request = null;
        $webClient
            ->expects($this->once())
            ->method('makeRequest')
            ->willReturnCallback(function (Paysera_WalletApi_Http_Request $sentRequest) use (&$request) {
                $request = $sentRequest;

                return new Paysera_WalletApi_Http_Response(200, array(), '{}');
            })
        ;
        $container = new Paysera_WalletApi_Container();
        $container->setWebClient($webClient);
        $router = new Paysera_WalletApi_Util_Router('https://wallet.example.com');
        $api = new Paysera_WalletApi('client', $authentication, $router, $container);

        $api->basicClient('/rest/v1/', $token)->get('user/me');

        $this->assertEquals($expectedCall, array(
            'uri' => $request->getFullUri(),
            'certificate' => $request->getClientCertificate(),
            'macId' => preg_match('/^MAC id="([^"]+)"/', (string) $request->getHeaderBag()->getHeader('Authorization'), $match) === 1
                ? $match[1]
                : null,
        ));
    }

    public function dataProviderForSentCertificateTest()
    {
        $certificate = new Paysera_WalletApi_Http_ClientCertificate();
        $certificate->setCertificatePath('/client.crt')->setPrivateKeyPath('/client.key');
        $token = new Paysera_WalletApi_Entity_MacAccessToken();
        $token->setMacId('user-token')->setMacKey('key');
        $uri = 'https://wallet.example.com/rest/v1/user/me';

        return array(
            'A call with a token carries the certificate and is signed with the token' => array(
                'authentication' => $certificate,
                'token' => $token,
                'expectedCall' => array('uri' => $uri, 'certificate' => $certificate, 'macId' => 'user-token'),
            ),
            'A call without a token carries the certificate only' => array(
                'authentication' => $certificate,
                'token' => null,
                'expectedCall' => array('uri' => $uri, 'certificate' => $certificate, 'macId' => null),
            ),
            'A client with a MAC secret sends no certificate with a token' => array(
                'authentication' => 'secret',
                'token' => $token,
                'expectedCall' => array('uri' => $uri, 'certificate' => null, 'macId' => 'user-token'),
            ),
        );
    }
}
