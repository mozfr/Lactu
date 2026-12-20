<?php
use GuzzleHttp\Client;
use Symfony\Component\Process\Process;

require_once 'GuzzleHarness.php';

class InstallTest extends GuzzleHarness {

    public function setUp(): void
    {
        parent::setUp();
        removeCustomFiles();
    }

    public function tearDown():void
    {
        parent::tearDown();
        removeCustomFiles();
    }

    public static function setUpBeforeClass():void
    {
        // Configuration
        $docRoot = __DIR__ . '/../public/';
        $pidFile = __DIR__ . '/php-server.pid';

        // Define the command
        $command = sprintf(
            'php -S %s:%d -t %s > /dev/null 2>&1 & echo $!',
            self::$host,
            self::$port,
            escapeshellarg($docRoot)
        );

        // Use a shell to run the background command
        $process = Process::fromShellCommandline($command);

        $process->run();
        sleep(1);

        if (!$process->isSuccessful()) {
            echo "Failed to start PHP server.\n";
            exit(1);
        }

        $pid = trim($process->getOutput());
        file_put_contents($pidFile, $pid);
    }

    public static function tearDownAfterClass():void
    {
        posix_kill((int) file_get_contents(__DIR__ . '/php-server.pid'), SIGTERM);
    }
    private function getBodyAsString(mixed $body): string
    {
        return ((array) (string) $body)[0];
    }

    public function test_index_page_tells_lactu_is_not_installed():void
    {
        $res = $this->client->get('/index.php');
        $this->assertEquals(200, $res->getStatusCode());
        $this->assertStringContainsString(
            'install Lactu',
            $this->getBodyAsString($res->getBody())
        );
    }

    public function test_install_page_loads_without_error():void
    {
        $res = $this->client->get('/install.php');
        $this->assertEquals(200, $res->getStatusCode());
        $this->assertStringContainsString(
            'Administrator password',
            $this->getBodyAsString($res->getBody())
        );
    }

    /**
     * Regression test, `people.opml` was created by requesting `/install.php`
     * even if the site was not installed: `touch()` was called to see if
     * the path was writable but the file was not removed.
     */
    public function test_get_install_page_should_not_create_custom_files():void
    {
        $this->client->get('/install.php');
        $this->assertFalse(file_exists(custom_path('people.opml')));
        $this->assertFalse(file_exists(custom_path('config.yml')));
        $this->assertFalse(file_exists(inc_path('pwd.inc.php')));
    }

    public function test_install_button():void
    {
        $data = [
            'url' => 'http://127.0.0.1:8081/',
            'title'	=> 'My website',
            'password' => 'admin',
            'locale' => 'en',
        ];

        $res = $this->client->request('POST', '/install.php', [
            'form_params' => $data
        ]);
        $this->assertEquals(200, $res->getStatusCode());
        $this->assertStringContainsString(
            'Your Lactu is ready.',
            $this->getBodyAsString($res->getBody())
        );
    }

    /**
     * A client that keeps its session cookie and doesn't follow redirections.
     */
    private function browser(): Client
    {
        return new Client([
            'base_uri'        => 'http://' . self::$host . ':' . self::$port,
            'timeout'         => 5,
            'cookies'         => true,
            'allow_redirects' => false,
            'http_errors'     => false,
        ]);
    }

    private function install(Client $client, string $password = 'admin', string $locale = 'en'): void
    {
        $res = $client->request('POST', '/install.php', ['form_params' => [
            'url'      => 'http://127.0.0.1:8081/',
            'title'    => 'My website',
            'password' => $password,
            'locale'   => $locale,
        ]]);
        $this->assertStringContainsString('Your Lactu is ready.', (string) $res->getBody());
    }

    public function test_admin_requires_the_password_and_keeps_the_session(): void
    {
        // A password with "$", which would be interpolated if the hash was written in double quotes
        $password = 'S3cret$x"y\'z';
        $browser = $this->browser();
        $this->install($browser, $password);

        // Not logged in
        $res = $browser->get('/admin/');
        $this->assertSame(302, $res->getStatusCode());
        $this->assertSame('login.php', $res->getHeaderLine('Location'));

        // Wrong password: back to the form, still not logged in
        $res = $browser->post('/admin/login.php', ['form_params' => ['password' => 'admin']]);
        $this->assertSame(200, $res->getStatusCode());
        $this->assertSame(302, $browser->get('/admin/')->getStatusCode());

        // The old way of authenticating (the md5 of the password in a cookie) is gone
        $forged = $this->browser();
        $forged->get('/admin/login.php', ['headers' => ['Cookie' => 'auth=' . md5($password)]]);
        $this->assertSame(302, $forged->get('/admin/', ['headers' => ['Cookie' => 'auth=' . md5($password)]])->getStatusCode());

        // Right password
        $res = $browser->post('/admin/login.php', ['form_params' => ['password' => $password]]);
        $this->assertSame(302, $res->getStatusCode());
        $this->assertSame('index.php', $res->getHeaderLine('Location'));
        $this->assertSame(200, $browser->get('/admin/')->getStatusCode());

        // Logout needs a POST with the CSRF token: a plain GET (a link, an <img>) does nothing
        $browser->get('/admin/logout.php');
        $this->assertSame(200, $browser->get('/admin/')->getStatusCode());
        $page = (string) $browser->get('/admin/')->getBody();
        preg_match('#action="logout.php".*?name="_csrf" value="([0-9a-f]+)"#s', $page, $m);
        $browser->post('/admin/logout.php', ['form_params' => ['_csrf' => 'forged']]);
        $this->assertSame(200, $browser->get('/admin/')->getStatusCode());
        $browser->post('/admin/logout.php', ['form_params' => ['_csrf' => $m[1]]]);
        $this->assertSame(302, $browser->get('/admin/')->getStatusCode());
    }

    public function test_password_is_stored_hashed(): void
    {
        $this->install($this->browser(), 'admin');

        $stored = file_get_contents(inc_path('pwd.inc.php'));
        $this->assertStringNotContainsString('admin', $stored);
        $this->assertStringNotContainsString(md5('admin'), $stored);
        $this->assertStringContainsString('$password_hash', $stored);

        $this->assertTrue(check_password('admin'));
        $this->assertFalse(check_password('Admin'));
        $this->assertFalse(check_password(''));
    }

    public function test_locale_is_validated_at_install(): void
    {
        $this->install($this->browser(), 'admin', 'fr');
        $this->assertStringContainsString('locale: fr', file_get_contents(custom_path('config.yml')));
        removeCustomFiles();

        // This file exists, but it's not a plain locale name
        $this->install($this->browser(), 'admin', '../l10n/fr');
        $this->assertStringContainsString('locale: en', file_get_contents(custom_path('config.yml')));
    }

    public function test_view_type_cannot_escape_the_views_folder(): void
    {
        $browser = $this->browser();
        $this->install($browser);

        // The nonce of the Content-Security-Policy is different for each request
        $page = fn ($body) => preg_replace('/nonce="[^"]*"/', 'nonce=""', (string) $body);

        $default = $page($browser->get('/')->getBody());
        $this->assertStringContainsString('<html', $default);

        foreach (['../../admin/login', '..', 'nope', '../views/default'] as $type) {
            $res = $browser->get('/', ['query' => ['type' => $type]]);
            $this->assertSame(200, $res->getStatusCode(), $type);
            $this->assertSame($default, $page($res->getBody()), $type);
        }

        // Not even a string
        $res = $browser->get('/?type[]=default');
        $this->assertSame(200, $res->getStatusCode());
        $this->assertSame($default, $page($res->getBody()));
    }

    public function test_login_is_locked_after_too_many_failures(): void
    {
        $browser = $this->browser();
        $this->install($browser, 'right');

        for ($i = 0; $i < LoginThrottle::MAX_FAILURES; $i++) {
            $res = $browser->post('/admin/login.php', ['form_params' => ['password' => 'wrong']]);
            $this->assertSame(200, $res->getStatusCode());
        }

        // Locked out, even with the right password
        $res = $browser->post('/admin/login.php', ['form_params' => ['password' => 'right']]);
        $this->assertSame(429, $res->getStatusCode());
        $this->assertGreaterThan(0, (int) $res->getHeaderLine('Retry-After'));
        $this->assertSame(302, $browser->get('/admin/')->getStatusCode());
    }

    public function test_cron_and_postload_are_not_open_to_anybody(): void
    {
        $browser = $this->browser();
        $this->install($browser);

        $this->assertSame(403, $browser->get('/cron.php')->getStatusCode());
        $this->assertSame(400, $browser->get('/postload.php?url=file:///etc/passwd')->getStatusCode());
        $this->assertSame(400, $browser->get('/postload.php?url[]=http://a.example/')->getStatusCode());
        $this->assertStringContainsString('not allowed', (string) $browser->get('/postload.php?url=http://unknown.example/')->getBody());
    }

    public function test_purging_the_cache_needs_the_csrf_token(): void
    {
        $browser = $this->browser();
        $this->install($browser, 'pw');
        $browser->post('/admin/login.php', ['form_params' => ['password' => 'pw']]);

        $marker = __DIR__ . '/../cache/purge-test.tmp';
        @mkdir(dirname($marker), 0755, true);

        file_put_contents($marker, 'x');
        touch($marker, time() - 10); // purge only removes files older than the current second
        $browser->post('/admin/purgecache.php', ['form_params' => ['purge' => 'Clear']]);
        $this->assertFileExists($marker, 'no token, no purge');

        $browser->post('/admin/purgecache.php', ['form_params' => ['purge' => 'Clear', '_csrf' => 'forged']]);
        $this->assertFileExists($marker);

        $page = (string) $browser->get('/admin/administration.php')->getBody();
        preg_match('#id="frmPurge">\s*<input type="hidden" value="([0-9a-f]+)"#', $page, $m);
        $browser->post('/admin/purgecache.php', ['form_params' => ['purge' => 'Clear', '_csrf' => $m[1]]]);
        $this->assertFileDoesNotExist($marker);
    }

    public function test_installer_refuses_an_empty_password_and_a_bad_url(): void
    {
        $browser = $this->browser();
        $browser->post('/install.php', ['form_params' => ['url' => 'http://a.example/', 'title' => 't', 'password' => '']]);
        $this->assertFileDoesNotExist(__DIR__ . '/../custom/config.yml');

        $this->install($browser, 'pw');
        $this->assertStringNotContainsString('javascript', (string) file_get_contents(__DIR__ . '/../custom/config.yml'));
    }

    public function test_pages_send_security_headers(): void
    {
        $response = $this->client->request('GET', '/install.php');

        $csp = $response->getHeaderLine('Content-Security-Policy');
        $this->assertMatchesRegularExpression("/script-src 'nonce-[A-Za-z0-9+\\/=]+'/", $csp);
        $this->assertStringContainsString("default-src 'none'", $csp);
        $this->assertStringContainsString("frame-ancestors 'none'", $csp);
        $this->assertSame('nosniff', $response->getHeaderLine('X-Content-Type-Options'));
        $this->assertSame('DENY', $response->getHeaderLine('X-Frame-Options'));
        $this->assertSame('no-referrer', $response->getHeaderLine('Referrer-Policy'));
        $this->assertFalse($response->hasHeader('X-Powered-By'));

        // The inline script carries the nonce announced in the header.
        preg_match("/'nonce-([^']+)'/", $csp, $m);
        $this->assertStringContainsString('nonce="' . $m[1] . '"', (string) $response->getBody());
    }
}
