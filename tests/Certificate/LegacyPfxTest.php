<?php

namespace NFePHP\Common\Tests\Certificate;

use NFePHP\Common\Certificate;
use NFePHP\Common\Certificate\LegacyPfx;
use NFePHP\Common\Exception\CertificateException;

class LegacyPfxTest extends \PHPUnit\Framework\TestCase
{
    private const CERTS = __DIR__ . '/../fixtures/certs/';

    /**
     * DER of the OID pbeWithSHA1And40BitRC2-CBC (1.2.840.113549.1.12.1.6)
     */
    private const RC2_40 = '2a864886f70d010c0106';

    /**
     * @return array<string, array{string, string}>
     */
    public static function legacyFiles(): array
    {
        return [
            'e-CNPJ' => ['expected.pfx', 'associacao'],
            'e-CPF' => ['e-CPF_123456.pfx', '123456'],
        ];
    }

    /**
     * @dataProvider legacyFiles
     */
    public function testConvertLegacyPfx(string $file, string $password): void
    {
        $this->requireLegacyProvider();
        $original = (string) file_get_contents(self::CERTS . $file);
        $this->assertStringContainsString(self::RC2_40, bin2hex($original));

        $converted = LegacyPfx::convert($original, $password);

        $this->assertStringNotContainsString(self::RC2_40, bin2hex($converted));
        $certificate = Certificate::readPfx($converted, $password);
        $this->assertTrue($certificate->verify('nfe', $certificate->sign('nfe')));
        $this->assertSame($this->fingerprints($original, $password), $this->fingerprints($converted, $password));
    }

    public function testConvertKeepsCurrentPfxReadable(): void
    {
        $original = (string) file_get_contents(self::CERTS . 'certificado_teste.pfx');

        $converted = LegacyPfx::convert($original, 'associacao');

        $certificate = Certificate::readPfx($converted, 'associacao');
        $this->assertSame('NFe - Associacao NF-e:99999090910270', $certificate->getCompanyName());
    }

    /**
     * @dataProvider legacyFiles
     */
    public function testWrongPasswordIsNotExposed(string $file): void
    {
        try {
            LegacyPfx::convert((string) file_get_contents(self::CERTS . $file), 'wrong-secret');
            $this->fail('CertificateException was expected');
        } catch (CertificateException $e) {
            $this->assertStringNotContainsString('wrong-secret', $e->getMessage());
        }
    }

    public function testInvalidContent(): void
    {
        $this->expectException(CertificateException::class);
        LegacyPfx::convert('not a pfx', 'associacao');
    }

    private function requireLegacyProvider(): void
    {
        exec('openssl list -providers -provider legacy 2>&1', $output, $code);
        if ($code !== 0) {
            $this->markTestSkipped('The openssl legacy provider is not available');
        }
    }

    /**
     * Fingerprints of every certificate in the PFX, read by the openssl command line
     * @return string[]
     */
    private function fingerprints(string $pfx, string $password): array
    {
        $file = (string) tempnam(sys_get_temp_dir(), 'pfx');
        file_put_contents($file, $pfx);
        exec(
            'openssl pkcs12 -legacy -nokeys -in ' . escapeshellarg($file)
            . ' -passin ' . escapeshellarg("pass:{$password}") . ' 2>&1',
            $output
        );
        unlink($file);
        preg_match_all('/-----BEGIN CERT.+?-----END CERTIFICATE-----/s', implode("\n", $output), $certs);
        $this->assertNotEmpty($certs[0]);
        $list = array_map(static function (string $cert): string {
            return (string) openssl_x509_fingerprint($cert, 'sha256');
        }, $certs[0]);
        sort($list);
        return $list;
    }
}
