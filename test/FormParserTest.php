<?php declare(strict_types=1);

namespace Amp\Http\Server\FormParser\Test;

use Amp\Http\Server\Driver\Client;
use Amp\Http\Server\FormParser\Form;
use Amp\Http\Server\FormParser\FormParser;
use Amp\Http\Server\HttpErrorException;
use Amp\Http\Server\Request;
use Amp\PHPUnit\AsyncTestCase;
use League\Uri\Http;

class FormParserTest extends AsyncTestCase
{
    public function testRepeatedFieldsAtLimit(): void
    {
        $form = (new FormParser(3))->parseUrlEncodedBody('tag=first&tag=&tag=last%26more');

        $this->assertSame(['first', '', 'last&more'], $form->getValueArray('tag'));
    }

    public function testTooManyUrlEncodedFields(): void
    {
        $this->expectException(HttpErrorException::class);
        $this->expectExceptionMessage('Maximum number of variables exceeded');

        (new FormParser(2))->parseUrlEncodedBody('tag=first&tag=second&tag=third');
    }

    public function testIssue6(): void
    {
        $body = "foobar=" . \urlencode("&");
        $request = new Request(
            client: $this->createMock(Client::class),
            method: 'GET',
            uri: Http::createFromString('/'),
            headers: ['content-type' => 'application/x-www-form-urlencoded'],
            body: $body,
        );
        $form = (new FormParser())->parseForm($request);
        \assert($form instanceof Form);

        $this->assertSame('&', $form->getValue('foobar'));
    }
}
