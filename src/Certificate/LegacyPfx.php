<?php

/**
 * Converts legacy PFX files (PKCS # 12) to the ciphers currently enabled in OpenSSL
 * @category   NFePHP
 * @package    NFePHP\Common\Certificate
 * @copyright  Copyright (c) 2008-2026
 * @license    http://www.gnu.org/licenses/lesser.html LGPL v3
 * @link       http://github.com/nfephp-org/sped-common for the canonical source repository
 */

namespace NFePHP\Common\Certificate;

use NFePHP\Common\Exception\CertificateException;

class LegacyPfx
{
    /**
     * Name of the environment variable used to pass the password to openssl
     */
    private const PASSWORD_ENV = 'NFEPHP_PFX_PASSWORD';

    /**
     * Returns the same certificate, private key and chain in a PFX that can be
     * read by OpenSSL 3 without enabling the legacy provider on the server.
     *
     * This must be called only once, before storing the PFX. It is never called
     * by Certificate::readPfx().
     *
     * @param string $content original PFX
     * @param string $password the converted PFX keeps the same password
     * @return string converted PFX
     * @throws CertificateException
     */
    public static function convert(string $content, string $password): string
    {
        $original = self::read($content, $password) ?? self::readLegacy($content, $password);
        if ($original === null) {
            throw CertificateException::unableToConvert();
        }
        $converted = '';
        $options = empty($original['chain']) ? [] : ['extracerts' => $original['chain']];
        $exported = openssl_pkcs12_export(
            $original['cert'],
            $converted,
            $original['pkey'],
            $password,
            $options
        );
        $check = $exported ? self::read($converted, $password) : null;
        if (
            $check === null
            || count($check['chain']) !== count($original['chain'])
            || openssl_x509_fingerprint($check['cert'], 'sha256')
                !== openssl_x509_fingerprint($original['cert'], 'sha256')
        ) {
            throw CertificateException::unableToConvert();
        }
        return $converted;
    }

    /**
     * Read the PFX using only what is enabled in PHP
     * @return array{cert: string, pkey: string, chain: string[]}|null
     */
    private static function read(string $content, string $password): ?array
    {
        $certs = [];
        if (!openssl_pkcs12_read($content, $certs, $password) || empty($certs['pkey'])) {
            return null;
        }
        return self::split($certs['pkey'], array_merge([$certs['cert'] ?? ''], $certs['extracerts'] ?? []));
    }

    /**
     * Read the PFX with the openssl command line, enabling the legacy provider
     * only for this process. The private key goes through pipes and the password
     * through the process environment, so nothing is written to disk.
     * @return array{cert: string, pkey: string, chain: string[]}|null
     */
    private static function readLegacy(string $content, string $password): ?array
    {
        if (!function_exists('proc_open')) {
            return null;
        }
        $process = @proc_open(
            ['openssl', 'pkcs12', '-legacy', '-noenc', '-passin', 'env:' . self::PASSWORD_ENV],
            [['pipe', 'r'], ['pipe', 'w'], ['pipe', 'w']],
            $pipes,
            null,
            array_merge(getenv(), [self::PASSWORD_ENV => $password])
        );
        if (!is_resource($process)) {
            return null;
        }
        @fwrite($pipes[0], $content);
        fclose($pipes[0]);
        $pem = (string) stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        if (proc_close($process) !== 0) {
            return null;
        }
        $label = '(?:[A-Z]+ )?PRIVATE KEY';
        if (!preg_match("/-----BEGIN {$label}-----.+?-----END {$label}-----/s", $pem, $key)) {
            return null;
        }
        preg_match_all('/-----BEGIN CERTIFICATE-----.+?-----END CERTIFICATE-----/s', $pem, $certs);
        return self::split($key[0], $certs[0]);
    }

    /**
     * Separates the certificate that matches the private key from its chain
     * @param string $pkey
     * @param string[] $certs
     * @return array{cert: string, pkey: string, chain: string[]}|null
     */
    private static function split(string $pkey, array $certs): ?array
    {
        $certs = array_filter($certs);
        foreach ($certs as $i => $cert) {
            if (openssl_x509_check_private_key($cert, $pkey)) {
                unset($certs[$i]);
                return ['cert' => $cert, 'pkey' => $pkey, 'chain' => array_values($certs)];
            }
        }
        return null;
    }
}
