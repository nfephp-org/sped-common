<?php

namespace NFePHP\Common\Soap;

use SoapClient;

class SoapClientExtended extends SoapClient
{
    /**
     * __construct
     * @param mixed $wsdl NULL for non-wsdl mode or URL string for wsdl mode
     * @param array $options
     */
    public function __construct($wsdl, $options)
    {
        parent::__construct($wsdl, $options);
    }

    /**
     * __doRequest
     * Changes the original behavior of the class by removing prefixes,
     * suffixes and line breaks that are not supported by some webservices
     * due to their particular settings
     * @param string $request
     * @param string $location
     * @param string $action
     * @param int $version
     * @param bool $oneWay
     * @param string|null $uriParserClass only available since PHP 8.5
     * @return string|null
     */
    #[\ReturnTypeWillChange]
    public function __doRequest($request, $location, $action, $version, $oneWay = false, $uriParserClass = null)
    {
        $search = [":ns1","ns1:","\n","\r"];
        $args = [
            str_replace($search, '', $request),
            $location,
            $action,
            $version,
            (bool) $oneWay
        ];
        // The parent method only accepts this argument since PHP 8.5
        if (PHP_VERSION_ID >= 80500) {
            $args[] = $uriParserClass;
        }
        return parent::__doRequest(...$args);
    }
}
