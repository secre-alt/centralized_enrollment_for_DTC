<?php

namespace Tests\Unit;

use App\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Symfony\Component\Yaml\Tag\TaggedValue;
use Symfony\Component\Yaml\Yaml;
use Tests\TestCase;

class DockerPackagingTest extends TestCase
{
    public function test_build_context_excludes_credentials_and_operational_data(): void
    {
        $rules = file(base_path('.dockerignore'), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        $included = function (string $path) use ($rules): bool {
            $included = true;
            $parts = explode('/', $path);
            $ancestors = [];
            while ($parts) {
                $ancestors[] = implode('/', $parts);
                array_pop($parts);
            }
            foreach ($rules as $rule) {
                if (str_starts_with($rule, '#')) {
                    continue;
                }
                $allow = str_starts_with($rule, '!');
                $pattern = ltrim($rule, '!/');
                foreach ($ancestors as $ancestor) {
                    if (fnmatch($pattern, $ancestor)) {
                        $included = $allow;
                    }
                }
            }

            return $included;
        };

        foreach (['.env', '.env.docker', 'auth.json', '.git/config', 'vendor/autoload.php',
            'node_modules/private.txt', 'storage/app/private/student.pdf',
            'storage/logs/laravel.log', 'bootstrap/cache/config.php',
            'public/storage/photo.jpg', 'public/uploads/proof.pdf',
            'database/backup.sql', 'deliverables/private.zip', 'public/hot',
            'docker/production.env', 'docker/credentials.json', 'docker/.env'] as $path) {
            $this->assertFalse($included($path), $path.' must stay outside the image');
        }
        foreach (['app/Models/User.php', 'bootstrap/app.php', 'config/app.php',
            'database/migrations/example.php', 'resources/views/auth/login.blade.php',
            'public/css/dtc-layout.css', 'public/js/dtc-feedback.js',
            'public/images/DTC-LOGO.webp', 'public/.htaccess', 'public/index.php',
            'lang/en/validation.php', 'composer.lock', 'package-lock.json',
            'vite.config.js', 'docker/entrypoint.sh'] as $path) {
            $this->assertTrue($included($path), $path.' is required by the package');
        }
    }

    public function test_compose_keeps_data_persistent_and_database_private(): void
    {
        $compose = Yaml::parseFile(base_path('compose.yaml'));
        $services = $compose['services'];
        $this->assertArrayNotHasKey('ports', $services['db']);
        $this->assertSame(['127.0.0.1:${APP_PORT:-8080}:80'], $services['app']['ports']);
        $this->assertContains('database:/var/lib/mysql', $services['db']['volumes']);
        foreach (['app', 'queue', 'scheduler'] as $service) {
            $this->assertContains('storage:/var/www/html/storage', $services[$service]['volumes']);
            $this->assertSame('service_healthy', $services[$service]['depends_on']['db']['condition']);
            $this->assertArrayNotHasKey('MYSQL_ROOT_PASSWORD', $services[$service]['environment']);
        }
        $this->assertContains('--timeout=60', $services['queue']['command']);
        $this->assertNotContains('--tries=1', $services['queue']['command']);
        $this->assertStringContainsString(':?Set APP_KEY', $services['app']['environment']['APP_KEY']);
        $this->assertStringContainsString(':?Set DB_PASSWORD', $services['db']['environment']['MYSQL_PASSWORD']);
    }

    public function test_production_exposes_only_tls_proxy_and_forces_safe_settings(): void
    {
        $compose = Yaml::parseFile(base_path('compose.production.yaml'), Yaml::PARSE_CUSTOM_TAGS);
        $services = $compose['services'];
        $ports = $services['app']['ports'];
        $this->assertInstanceOf(TaggedValue::class, $ports);
        $this->assertSame('reset', $ports->getTag());
        $this->assertSame([], $ports->getValue());
        $this->assertSame(['80:80', '443:443'], $services['proxy']['ports']);
        $this->assertSame('172.30.90.2', $services['proxy']['networks']['proxy']['ipv4_address']);
        foreach (['app', 'queue', 'scheduler'] as $service) {
            $environment = $services[$service]['environment'];
            $this->assertSame('production', $environment['APP_ENV']);
            $this->assertSame('false', $environment['APP_DEBUG']);
            $this->assertSame('true', $environment['SESSION_SECURE_COOKIE']);
            $this->assertSame('https://${DTC_DOMAIN:?Set DTC_DOMAIN}', $environment['APP_URL']);
        }
        $this->assertSame('172.30.90.2', $services['app']['environment']['TRUSTED_PROXIES']);
    }

    public function test_startup_does_not_initialize_or_rewrite_business_data(): void
    {
        $script = file_get_contents(base_path('docker/entrypoint.sh'));
        $this->assertDoesNotMatchRegularExpression('/artisan\s+(migrate|db:seed|key:generate|optimize:clear)/', $script);
        $this->assertStringContainsString('exec "$@"', $script);
        $this->assertStringNotContainsString("\r", $script);
        $this->assertStringContainsString('composer check-platform-reqs --no-dev', file_get_contents(base_path('Dockerfile')));
    }

    public function test_forwarded_headers_are_trusted_only_from_the_configured_proxy(): void
    {
        $this->assertSame([], config('trustedproxy.proxies'));
        config(['trustedproxy.proxies' => ['172.30.90.2']]);
        $middleware = new TrustProxies;
        try {
            foreach (['172.30.90.2' => true, '192.0.2.10' => false] as $remote => $trusted) {
                $request = Request::create('http://enrollment.example/login', 'GET', [], [], [], [
                    'REMOTE_ADDR' => $remote,
                    'HTTP_X_FORWARDED_PROTO' => 'https',
                    'HTTP_X_FORWARDED_FOR' => '198.51.100.10',
                ]);
                $middleware->handle($request, function (Request $request) use ($trusted, $remote) {
                    $this->assertSame($trusted, $request->isSecure());
                    $this->assertSame($trusted ? '198.51.100.10' : $remote, $request->ip());

                    return response('ok');
                });
            }
        } finally {
            Request::setTrustedProxies([], -1);
        }
    }
}
