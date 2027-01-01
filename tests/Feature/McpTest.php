<?php

namespace Tests\Feature;

use App\Api\Operations;
use App\Models\ApiKey;
use App\Settings\Settings;
use Illuminate\Support\Facades\Auth;
use Illuminate\Testing\TestResponse;
use Tests\Support\MakesContent;
use Tests\Support\ManagesSettings;
use Tests\TestCase;

/** Yapay zekâ araçlarının bağlandığı MCP ucu. */
class McpTest extends TestCase
{
    use MakesContent;
    use ManagesSettings;

    private const VERSION = '2026-07-28';

    private function open(array $scopes = ['content:read', 'content:write', 'content:publish', 'settings:read', 'settings:draft']): string
    {
        $this->publishSettings('api', ['mcp_enabled' => true, 'rate' => 600]);

        return ApiKey::issue($this->admin(), 'Yardımcı', $scopes, null)[1];
    }

    private function modern(string $key, string $method, array $params = [], array $headers = [], string $version = self::VERSION): TestResponse
    {
        Auth::forgetGuards();
        $meta = ['io.modelcontextprotocol/protocolVersion' => $version, 'io.modelcontextprotocol/clientCapabilities' => (object) []];

        return $this->withToken($key)->postJson('/api/mcp', ['jsonrpc' => '2.0', 'id' => 7, 'method' => $method, 'params' => ['_meta' => $meta] + $params],
            $headers + ['MCP-Protocol-Version' => $version, 'Mcp-Method' => $method, 'Mcp-Name' => $params['name'] ?? '']);
    }

    private function legacy(string $key, string $method, array $params = []): TestResponse
    {
        Auth::forgetGuards();

        return $this->withToken($key)->postJson('/api/mcp', ['jsonrpc' => '2.0', 'id' => 'a', 'method' => $method, 'params' => (object) $params], ['MCP-Protocol-Version' => '2025-06-18']);
    }

    private function tool(string $key, string $tool, array $arguments = []): array
    {
        return $this->modern($key, 'tools/call', ['name' => $tool, 'arguments' => $arguments])->assertOk()->assertJsonPath('result.resultType', 'complete')->json('result');
    }

    public function test_mcp_and_rest_open_separately_and_need_a_key(): void
    {
        $this->postJson('/api/mcp')->assertNotFound();
        $key = $this->open();
        $this->withToken($key)->getJson('/api/v1')->assertNotFound();
        $this->flushHeaders()->postJson('/api/mcp')->assertUnauthorized()->assertHeader('WWW-Authenticate', 'Bearer');
        $this->withToken($key)->get('/api/mcp')->assertStatus(405)->assertHeader('Allow', 'POST');
        $this->delete('/api/mcp')->assertStatus(405);

        $this->publishSettings('api', ['mcp_enabled' => false]);
        $this->modern($key, 'tools/list')->assertNotFound();
    }

    public function test_modern_client_discovers_and_lists_only_allowed_tools(): void
    {
        $key = $this->open(['content:read']);
        $this->modern($key, 'server/discover')->assertOk()->assertJsonPath('result.supportedVersions.0', self::VERSION)
            ->assertJsonPath('result.cacheScope', 'private')->assertJsonPath('result.resultType', 'complete')
            ->assertJsonStructure(['result' => ['capabilities' => ['tools'], 'ttlMs', 'instructions', '_meta' => ['io.modelcontextprotocol/serverInfo' => ['name', 'version']]]]);

        $tools = $this->modern($key, 'tools/list')->assertOk()->json('result.tools');
        $this->assertSame(['get_site', 'list_types', 'list_content', 'get_content', 'list_media'], array_column($tools, 'name'));
        $this->assertSame([true], array_values(array_unique(array_column(array_column($tools, 'annotations'), 'readOnlyHint'))));
        $this->assertSame(['type' => 'object', 'additionalProperties' => false], $tools[0]['inputSchema']);

        // Listede görünmeyen araç adıyla çağrılırsa da çalışmaz.
        $this->assertTrue($this->tool($key, 'create_content', ['type' => 'pages', 'title' => ['tr' => 'X']])['isError']);
    }

    public function test_modern_protocol_errors(): void
    {
        $key = $this->open();
        $this->modern($key, 'tools/list', version: '1900-01-01')->assertBadRequest()->assertJsonPath('error.code', -32022)->assertJsonPath('error.data.requested', '1900-01-01')->assertJsonPath('error.data.supported.0', self::VERSION);
        $this->modern($key, 'tools/list', headers: ['Mcp-Method' => 'tools/call'])->assertBadRequest()->assertJsonPath('error.code', -32020);
        $this->modern($key, 'tools/call', ['name' => 'get_site'], ['Mcp-Name' => 'baska'])->assertBadRequest()->assertJsonPath('error.code', -32020);
        $this->modern($key, 'tools/call', ['name' => 'get_site'], ['Mcp-Name' => '=?base64?'.base64_encode('get_site').'?='])->assertOk();
        $this->modern($key, 'tools/call', ['name' => 'olmayan'])->assertBadRequest()->assertJsonPath('error.code', -32602);
        $this->modern($key, 'resources/list')->assertNotFound()->assertJsonPath('error.code', -32601)->assertJsonPath('id', 7);
        $this->modern($key, 'tools/list', headers: ['Origin' => 'https://kotu.example'])->assertForbidden();
        $this->withToken($key)->postJson('/api/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list'], ['Mcp-Method' => 'tools/list'])->assertBadRequest()->assertJsonPath('error.code', -32602);
        $this->withToken($key)->call('POST', '/api/mcp', server: ['HTTP_AUTHORIZATION' => "Bearer $key", 'CONTENT_TYPE' => 'application/json'], content: '{bozuk')->assertBadRequest()->assertJsonPath('error.code', -32700);
        $this->withToken($key)->postJson('/api/mcp', [['jsonrpc' => '2.0', 'id' => 1, 'method' => 'ping']])->assertBadRequest()->assertJsonPath('error.code', -32600);
    }

    public function test_older_clients_connect_with_initialize(): void
    {
        $key = $this->open(['content:read']);
        $this->legacy($key, 'initialize', ['protocolVersion' => '2025-06-18', 'capabilities' => (object) [], 'clientInfo' => ['name' => 'x', 'version' => '1']])->assertOk()
            ->assertJsonPath('result.protocolVersion', '2025-06-18')->assertJsonPath('id', 'a')->assertHeaderMissing('Mcp-Session-Id');
        $this->legacy($key, 'initialize', ['protocolVersion' => '2030-01-01'])->assertJsonPath('result.protocolVersion', '2025-11-25');
        $this->withToken($key)->postJson('/api/mcp', ['jsonrpc' => '2.0', 'method' => 'notifications/initialized'])->assertStatus(202)->assertNoContent(202);
        $this->assertSame('{}', json_encode(json_decode($this->legacy($key, 'ping')->getContent())->result));
        $this->legacy($key, 'tools/list')->assertOk()->assertJsonCount(5, 'result.tools')->assertJsonMissingPath('result.resultType');
        $this->legacy($key, 'tools/call', ['name' => 'get_site', 'arguments' => (object) []])->assertJsonPath('result.structuredContent.default_locale', 'tr');
        $this->legacy($key, 'olmayan')->assertOk()->assertJsonPath('error.code', -32601);
    }

    public function test_tools_share_the_rules_of_the_api(): void
    {
        $key = $this->open();
        $made = $this->tool($key, 'create_content', ['type' => 'pages', 'title' => ['tr' => 'Atölye'], 'body' => ['tr' => '<p>Metin</p>']])['structuredContent'];
        $this->get('/atolye')->assertNotFound();
        $this->tool($key, 'publish_content', ['type' => 'pages', 'id' => $made['id'], 'version' => $made['version']]);
        $this->get('/atolye')->assertOk()->assertSee('Metin');

        $stale = $this->tool($key, 'update_content', ['type' => 'pages', 'id' => $made['id'], 'version' => $made['version'], 'title' => ['tr' => 'X']]);
        $this->assertTrue($stale['isError']);
        $this->assertStringContainsString('Yeniden okuyup', $stale['content'][0]['text']);

        $settings = $this->tool($key, 'get_settings', ['section' => 'genel'])['structuredContent'];
        $this->tool($key, 'draft_settings', ['section' => 'genel', 'version' => $settings['version'], 'values' => ['phone' => '0212 222 22 22']]);
        app(Settings::class)->reload();
        $this->assertNotSame('0212 222 22 22', app(Settings::class)->get('genel.phone'));
        $this->assertTrue($this->tool($key, 'get_settings', ['section' => 'yetkiler'])['isError']);
        $this->assertTrue($this->tool($key, 'get_settings', ['section' => 'eposta'])['isError']);
        $this->assertStringNotContainsString('mailchimp_key', json_encode($this->tool($key, 'get_settings', ['section' => 'entegrasyonlar'])));
    }

    public function test_every_tool_description_and_schema_is_usable(): void
    {
        foreach (app(Operations::class)->all() as $name => $operation) {
            $this->assertMatchesRegularExpression('/^[a-z_]{3,64}$/', $name);
            $this->assertNotSame('', $operation->description);
            $this->assertSame([], array_diff($operation->required, array_keys($operation->input)), $name);
        }
    }
}
