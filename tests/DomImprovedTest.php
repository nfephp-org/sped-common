<?php

namespace NFePHP\Common\Tests;

use NFePHP\Common\DOMImproved;
use NFePHP\Common\Strings;

class DomImprovedTest extends \PHPUnit\Framework\TestCase
{
    public function testInstanciate()
    {
        $dom = new DOMImproved();
        $this->assertInstanceOf(DOMImproved::class, $dom);
    }

    public function testAddArrayChild()
    {
        $this->assertTrue(true);
    }
    /**
     * @return array<string, array{string, string, string}>
     */
    public static function childContents(): array
    {
        return [
            'raw' => ['PEÇAS & CIA', '<x>PEÇAS &amp; CIA</x>', 'PEÇAS & CIA'],
            'raw without spaces' => ['AT&T', '<x>AT&amp;T</x>', 'AT&T'],
            'only ampersand' => ['&', '<x>&amp;</x>', '&'],
            'already escaped' => ['PEÇAS &amp; CIA', '<x>PEÇAS &amp; CIA</x>', 'PEÇAS & CIA'],
            'raw and escaped' => ['A &amp; B & C', '<x>A &amp; B &amp; C</x>', 'A & B & C'],
            'query string' => ['https://a.gov.br/q?a=1&b=2', '<x>https://a.gov.br/q?a=1&amp;b=2</x>', 'https://a.gov.br/q?a=1&b=2'],
            'incomplete entity' => ['A &amp B', '<x>A &amp;amp B</x>', 'A &amp B'],
            'html entity' => ['A&nbsp;B', '<x>A&amp;nbsp;B</x>', 'A&nbsp;B'],
            'less and greater than' => ['A < B > C', '<x>A &lt; B &gt; C</x>', 'A < B > C'],
        ];
    }

    /**
     * @dataProvider childContents
     */
    public function testAddChild(string $content, string $xml, string $text): void
    {
        $dom = new DOMImproved('1.0', 'UTF-8');
        $root = $dom->createElement('root');
        $dom->appendChild($root);

        $dom->addChild($root, 'x', $content, true);

        $this->assertSame([], $dom->errors);
        $this->assertSame($xml, $dom->saveXML($root->firstChild));
        $this->assertSame($text, $root->firstChild->textContent);
    }

    /**
     * Values already handled by Strings must not be escaped again
     */
    public function testAddChildAfterReplaceUnacceptableCharacters(): void
    {
        foreach (['PEÇAS & CIA' => 'PEÇAS & CIA', 'PEÇAS &amp; CIA' => 'PEÇAS & CIA', 'A &amp; B & C' => 'A & B & C'] as $content => $text) {
            $dom = new DOMImproved('1.0', 'UTF-8');
            $root = $dom->createElement('root');
            $dom->addChild($root, 'x', Strings::replaceUnacceptableCharacters($content), true);
            $this->assertSame($text, $root->firstChild->textContent);
        }
    }
    public function testAppChild()
    {
        $this->assertTrue(true);
    }
    public function testAppChildBefore()
    {
        $this->assertTrue(true);
    }
    public function testAppExternalChild()
    {
        $this->assertTrue(true);
    }
    public function testAppExternalChildBefore()
    {
        $this->assertTrue(true);
    }
    public function testGetChaveWithAlphanumericCnpj()
    {
        $xml = '<NFe xmlns="http://www.portalfiscal.inf.br/nfe">'
            . '<infNFe Id="NFe520604VL1J4ZDW000163550120000007801267301615" versao="4.00"></infNFe>'
            . '</NFe>';
        $dom = new DOMImproved();
        $dom->loadXMLString($xml);
        $this->assertEquals(
            '520604VL1J4ZDW000163550120000007801267301615',
            $dom->getChave()
        );
    }
    public function testGetNode()
    {
        $this->assertTrue(true);
    }
    public function testGetNodeValue()
    {
        $this->assertTrue(true);
    }
    public function testGetValue()
    {
        $this->assertTrue(true);
    }
    public function testLoadXMLFile()
    {
        $this->assertTrue(true);
    }
    public function testLoadXMLString()
    {
        $this->assertTrue(true);
    }
}
