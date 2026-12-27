# Conversão de PFX legado

Muitos certificados A1 ainda são entregues com cifras que vêm desativadas por padrão no OpenSSL 3 (RC2 e outras). Nesses casos `Certificate::readPfx()` falha com `digital envelope routines::unsupported`.

`LegacyPfx::convert()` regrava o PFX com as cifras atuais, mantendo o certificado, a chave privada, a cadeia e a senha. Assim não é preciso ativar o provider `legacy` para o servidor inteiro.

## static function convert(string $content, string $password): string

Use **uma única vez**, ao receber o arquivo, e guarde o PFX convertido. A conversão nunca é feita por `readPfx()`.

```php
use NFePHP\Common\Certificate;
use NFePHP\Common\Certificate\LegacyPfx;

$pfx = LegacyPfx::convert(file_get_contents('<CAMINHO PARA O ARQUIVO PFX>'), '<SENHA>');
// guarde $pfx no lugar do original

$cert = Certificate::readPfx($pfx, '<SENHA>');
```

Se a senha estiver errada, o arquivo for inválido ou a conversão não for possível, será lançada uma `CertificateException`.

## Requisitos

Para abrir um PFX legado, a conversão executa o comando `openssl` com o provider `legacy` ativo somente naquele processo. É necessário ter:

- a função `proc_open` habilitada no PHP;
- o comando `openssl` 3 disponível no PATH;
- o provider `legacy` instalado. No Debian 13, ele está no pacote `openssl-provider-legacy`.

A chave privada e a senha não são gravadas em disco nem passadas na linha de comando.
