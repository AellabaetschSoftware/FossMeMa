<?php

namespace Tests\Feature;

use App\Providers\InstallerServiceProvider;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class InstallerDatabaseTest extends TestCase
{
    /** @var array<int, string> */
    private array $files = [];

    private string $database;

    private string $configPath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->files = [
            $marker = $this->temp('marker'),
            $key = $this->temp('key'),
            $this->configPath = $this->temp('config'),
            $this->database = $this->temp('db'),
        ];
        touch($this->database);

        config([
            'installer.enabled' => true,
            'installer.marker' => $marker,
            'installer.key_path' => $key,
            'installer.config_path' => $this->configPath,
            'installer.database_driver' => 'sqlite',
            'app.key' => '',
            // A fresh upload has no tables: an empty in-memory database stands in for it (the CI also runs on MariaDB,
            // whose test database always holds the tables of earlier tests)
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
        DB::purge('sqlite');
        (new InstallerServiceProvider($this->app))->register();
    }

    protected function tearDown(): void
    {
        foreach ($this->files as $file) {
            @unlink($file);
        }

        parent::tearDown();
    }

    private function temp(string $name): string
    {
        return sys_get_temp_dir().'/fmm-'.$name.'-'.uniqid();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge(['host' => 'localhost', 'port' => 3306, 'database' => $this->database, 'username' => 'verein', 'password' => 'geheim'], $overrides);
    }

    /**
     * @return array<string, mixed>
     */
    private function writtenConfig(): array
    {
        return include $this->configPath;
    }

    public function test_a_valid_database_is_installed(): void
    {
        $this->post('/install/database', $this->payload())->assertRedirect(route('install.club'));

        $config = $this->writtenConfig();
        $this->assertSame('production', $config['APP_ENV']);
        $this->assertSame('false', $config['APP_DEBUG']);
        $this->assertSame('http://localhost', $config['APP_URL']);
        $this->assertSame(config('app.key'), $config['APP_KEY']);
        $this->assertSame('geheim', $config['DB_PASSWORD']);
        $this->assertSame('fmm_', $config['DB_PREFIX']);

        $roles = DB::connection('install')->table('roles')->pluck('name')->all();
        sort($roles);
        $this->assertSame(['admin', 'board', 'department_head', 'readonly'], $roles);
        $this->assertGreaterThan(0, DB::connection('install')->table('settings')->count());
        $this->assertGreaterThan(0, DB::connection('install')->table('templates')->count());
        $this->assertNotSame('install', config('database.default'), 'the default connection is restored');
    }

    public function test_wrong_credentials_show_an_error_and_write_nothing(): void
    {
        $response = $this->post('/install/database', $this->payload(['database' => '/nonexistent-dir/x.sqlite']));

        $response->assertSessionHasErrors('host');
        $this->assertFileDoesNotExist($this->configPath);
    }

    public function test_tables_of_other_applications_do_not_matter_and_ours_get_the_prefix(): void
    {
        $pdo = new \PDO('sqlite:'.$this->database);
        $pdo->exec('create table users (id integer)');
        $pdo->exec('create table foreign_things (id integer)');

        $this->post('/install/database', $this->payload())->assertRedirect(route('install.club'));

        $tables = array_column($pdo->query("select name from sqlite_master where type = 'table'")->fetchAll(\PDO::FETCH_ASSOC), 'name');
        $this->assertContains('fmm_users', $tables);
        $this->assertContains('fmm_migrations', $tables);
        $this->assertContains('fmm_roles', $tables);
        $this->assertNotContains('roles', $tables, 'no table of ours without the prefix');
        $this->assertSame(0, (int) $pdo->query('select count(*) from users')->fetchColumn(), 'the foreign users table is untouched');
    }

    public function test_leftovers_with_our_prefix_that_are_not_an_installation_are_refused(): void
    {
        $pdo = new \PDO('sqlite:'.$this->database);
        $pdo->exec('create table fmm_members (id integer)');

        $this->post('/install/database', $this->payload())->assertSessionHasErrors('database');
        $this->assertFileDoesNotExist($this->configPath);
    }

    public function test_submitting_again_after_the_migrations_resumes(): void
    {
        $this->post('/install/database', $this->payload())->assertRedirect(route('install.club'));
        $this->post('/install/database', $this->payload())->assertRedirect(route('install.club'));

        $this->assertSame(4, DB::connection('install')->table('roles')->count());
        $this->assertSame(1, DB::connection('install')->table('templates')->where('name', 'Willkommensschreiben')->count());
    }

    public function test_an_unwritable_config_shows_the_manual_page_and_continues_once_uploaded(): void
    {
        config(['installer.config_path' => sys_get_temp_dir().'/fmm-missing-dir-'.uniqid().'/config.php']);

        $html = $this->post('/install/database', $this->payload())->assertOk()->getContent();

        $this->assertStringContainsString('&#039;DB_PASSWORD&#039; =&gt; &#039;geheim&#039;', $html);
        $this->assertStringContainsString('storage/app/config.php', $html);

        $this->post('/install/database/manual')->assertSessionHasErrors('config');

        // The user uploads the file
        $this->files[] = $uploaded = $this->temp('uploaded');
        config(['installer.config_path' => $uploaded]);
        file_put_contents($uploaded, html_entity_decode(strip_tags($this->extractTextarea($html))));

        $this->post('/install/database/manual')->assertRedirect(route('install.club'));
        $this->assertSame(4, DB::connection('install')->table('roles')->count());
    }

    private function extractTextarea(string $html): string
    {
        preg_match('#<textarea[^>]*>(.*?)</textarea>#s', $html, $match);

        return $match[1];
    }

    public function test_https_requests_set_secure_cookies_and_a_subdirectory_is_kept(): void
    {
        $this->call('POST', 'https://localhost/verein/install/database', $this->payload(), [], [], [
            'HTTPS' => 'on',
            'SCRIPT_NAME' => '/verein/index.php',
            'SCRIPT_FILENAME' => base_path('public/index.php'),
            'PHP_SELF' => '/verein/index.php',
        ])->assertRedirect();

        $config = $this->writtenConfig();
        $this->assertSame('https://localhost/verein', $config['APP_URL']);
        $this->assertSame('true', $config['SESSION_SECURE_COOKIE']);
    }

    public function test_quote_wrapped_passwords_are_refused(): void
    {
        $this->post('/install/database', $this->payload(['password' => "'geheim'"]))->assertSessionHasErrors('password');
        $this->assertFileDoesNotExist($this->configPath);
    }

    public function test_the_club_step_is_not_reachable_before_the_database_step(): void
    {
        $this->get('/install/club')->assertRedirect(route('install.database'));
        $this->get('/install/database')->assertOk();
    }
}
