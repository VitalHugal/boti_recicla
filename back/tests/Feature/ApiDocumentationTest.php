<?php

namespace Tests\Feature;

use Illuminate\Routing\Route as RouteDefinition;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Tests\TestCase;

class ApiDocumentationTest extends TestCase
{
    private string $docsPath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->docsPath = sys_get_temp_dir().'/botirecicla-api-docs-'.Str::random(8);

        config([
            'l5-swagger.defaults.paths.docs' => $this->docsPath,
            'l5-swagger.defaults.generate_always' => false,
            'botirecicla.api_docs_enabled' => true,
        ]);

        $this->artisan('l5-swagger:generate')->assertSuccessful();
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->docsPath);

        parent::tearDown();
    }

    public function test_every_api_route_is_documented_with_its_authentication(): void
    {
        $paths = $this->spec()['paths'];

        foreach ($this->apiRoutes() as $route) {
            $path = '/'.$route->uri();

            foreach (array_diff($route->methods(), ['HEAD']) as $method) {
                $operation = $paths[$path][strtolower($method)] ?? null;

                $this->assertNotNull($operation, "{$method} {$path} is missing from the OpenAPI spec.");
                $this->assertSame(
                    $this->expectedSecurity($route),
                    $operation['security'] ?? null,
                    "{$method} {$path} documents the wrong security scheme.",
                );
            }
        }
    }

    public function test_spec_does_not_document_routes_that_do_not_exist(): void
    {
        $routes = collect($this->apiRoutes())
            ->flatMap(fn (RouteDefinition $route) => collect(array_diff($route->methods(), ['HEAD']))
                ->map(fn (string $method) => strtolower($method).' /'.$route->uri()))
            ->all();

        foreach ($this->spec()['paths'] as $path => $operations) {
            foreach (array_keys($operations) as $method) {
                $this->assertContains("{$method} {$path}", $routes, "{$method} {$path} is documented but not routed.");
            }
        }
    }

    public function test_swagger_ui_and_spec_are_served(): void
    {
        $this->get('/api/documentation')->assertOk()->assertSee('Botirecicla API');

        $this->get(route('l5-swagger.default.docs'))
            ->assertOk()
            ->assertJsonPath('info.title', 'Botirecicla API');
    }

    public function test_documentation_is_hidden_when_disabled(): void
    {
        config(['botirecicla.api_docs_enabled' => false]);

        $this->get('/api/documentation')->assertNotFound();
        $this->get(route('l5-swagger.default.docs'))->assertNotFound();
    }

    private function spec(): array
    {
        return json_decode(File::get($this->docsPath.'/api-docs.json'), true, flags: JSON_THROW_ON_ERROR);
    }

    /**
     * @return list<RouteDefinition>
     */
    private function apiRoutes(): array
    {
        return collect(Route::getRoutes()->getRoutes())
            ->filter(fn (RouteDefinition $route) => $route->uri() === 'api' || Str::startsWith($route->uri(), 'api/'))
            ->reject(fn (RouteDefinition $route) => Str::startsWith((string) $route->getName(), 'l5-swagger.'))
            ->values()
            ->all();
    }

    private function expectedSecurity(RouteDefinition $route): array
    {
        $middleware = $route->gatherMiddleware();

        return match (true) {
            in_array('static.token:totem', $middleware, true) => [['totemToken' => []]],
            in_array('static.token:partner', $middleware, true) => [['partnerToken' => []]],
            in_array('auth:sanctum', $middleware, true) => [['userToken' => []]],
            default => [],
        };
    }
}
