<?php

namespace Tests\Feature;

use Anthropic\Client;
use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Illuminate\Testing\TestResponse;

/** Claude подменён заглушкой: проверяются форма запроса и поведение при сбоях. */
class AnalizaClaudeTest extends ProcesTestCase
{
    private array $cereri = [];

    private function claude(Response $raspuns): void
    {
        config(['services.anthropic.key' => 'test']);
        $stiva = HandlerStack::create(new MockHandler([$raspuns]));
        $stiva->push(Middleware::history($this->cereri));
        $this->app->bind(Client::class, fn () => new Client(
            apiKey: 'test',
            requestOptions: ['transporter' => new GuzzleClient(['handler' => $stiva, 'http_errors' => false]), 'maxRetries' => 0],
        ));
    }

    private function raspuns(string $text, string $stop = 'end_turn'): Response
    {
        return new Response(200, ['Content-Type' => 'application/json'], json_encode([
            'id' => 'msg_1', 'type' => 'message', 'role' => 'assistant', 'model' => 'claude-opus-5-5', 'stop_reason' => $stop, 'stop_sequence' => null,
            'content' => $text === '' ? [] : [['type' => 'thinking', 'thinking' => '', 'signature' => 's'], ['type' => 'text', 'text' => $text]],
            'usage' => ['input_tokens' => 1, 'output_tokens' => 1],
        ]));
    }

    private function citeste(): TestResponse
    {
        return $this->ca('Ion')->postJson('/concedii/citeste', ['text' => 'Vreau concediu 21-30 decembrie'])->assertOk();
    }

    public function test_claude_citeste_textul(): void
    {
        $this->claude($this->raspuns('{"tip":"neplatit","inceput":"2027-01-11","sfarsit":"2027-01-15"}'));
        $this->citeste()->assertExactJson(['sursa' => 'claude', 'lipsesc' => [],
            'date' => ['tip' => 'neplatit', 'inceput' => '2027-01-11', 'sfarsit' => '2027-01-15']]);

        $cerere = $this->cereri[0]['request'];
        $corp = json_decode((string) $cerere->getBody(), true);
        $this->assertSame('claude-opus-5-5', $corp['model']);
        $this->assertSame('low', $corp['output_config']['effort']);
        $this->assertSame('json_schema', $corp['output_config']['format']['type']);
        $this->assertFalse($corp['output_config']['format']['schema']['additionalProperties']);
        $this->assertSame('default', $corp['fallbacks']);
        $this->assertStringContainsString('2026-12-14', json_encode($corp['system']));
        $this->assertStringContainsString('server-side-fallback-2026-07-01', $cerere->getHeaderLine('anthropic-beta'));
    }

    public function test_datele_imposibile_de_la_claude_devin_lipsa(): void
    {
        $this->claude($this->raspuns('{"tip":"altceva","inceput":"2026-02-31","sfarsit":"mâine"}'));
        $this->citeste()->assertJson(['sursa' => 'claude', 'date' => ['tip' => 'anual', 'inceput' => null, 'sfarsit' => null], 'lipsesc' => ['inceput', 'sfarsit']]);
    }

    public function test_la_orice_esec_citeste_analizorul_local(): void
    {
        $esecuri = [
            'limită' => new Response(429, ['Content-Type' => 'application/json'], '{"type":"error","error":{"type":"rate_limit_error","message":"x"}}'),
            'cheie greșită' => new Response(401, ['Content-Type' => 'application/json'], '{"type":"error","error":{"type":"authentication_error","message":"x"}}'),
            'server' => new Response(500, [], 'eroare'),
            'refuz' => $this->raspuns('', 'refusal'),
            'tăiat' => $this->raspuns('{"tip":"an', 'max_tokens'),
            'nu e JSON' => $this->raspuns('bună'),
        ];
        foreach ($esecuri as $nume => $esec) {
            $this->claude($esec);
            $r = $this->citeste();
            $this->assertSame(['local', '2026-12-21'], [$r->json('sursa'), $r->json('date.inceput')], $nume);
        }
    }
}
