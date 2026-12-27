<?php

namespace NFePHP\Common\Tests\Soap;

use NFePHP\Common\Soap\SoapClientExtended;

class SoapClientExtendedTest extends \PHPUnit\Framework\TestCase
{
    /**
     * Loading the class is enough to detect a signature that is
     * incompatible with \SoapClient::__doRequest()
     */
    public function testCanInstantiate(): void
    {
        $client = new SoapClientExtended(null, [
            'location' => 'http://localhost/',
            'uri' => 'http://localhost/',
        ]);
        $this->assertInstanceOf(\SoapClient::class, $client);
    }

    public function testRemovesPrefixesAndLineBreaksFromRequest(): void
    {
        $server = stream_socket_server('tcp://127.0.0.1:0');
        $this->assertNotFalse($server);
        $location = 'http://' . stream_socket_get_name($server, false) . '/';
        $client = new SoapClientExtended(null, [
            'location' => $location,
            'uri' => 'http://localhost/',
        ]);

        // one way: the client sends the request and does not need a response body
        $timeout = ini_set('default_socket_timeout', '1');
        try {
            @$client->__doRequest("<ns1:a xmlns:ns1=\"x\">\r\n<b/></ns1:a>", $location, 'a', SOAP_1_1, true);
        } catch (\SoapFault $e) {
            // the test server never answers
        } finally {
            ini_set('default_socket_timeout', (string) $timeout);
        }

        $connection = stream_socket_accept($server, 1);
        $this->assertNotFalse($connection);
        stream_set_timeout($connection, 1);
        $received = (string) stream_get_contents($connection);
        fclose($connection);
        fclose($server);

        $this->assertStringEndsWith("\r\n\r\n" . '<a xmlns="x"><b/></a>', $received);
    }
}
