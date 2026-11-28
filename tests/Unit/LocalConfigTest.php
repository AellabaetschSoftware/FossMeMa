<?php

namespace Tests\Unit;

use App\Support\LocalConfig;
use Illuminate\Support\Env;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class LocalConfigTest extends TestCase
{
    private string $file;

    protected function setUp(): void
    {
        parent::setUp();

        $this->file = tempnam(sys_get_temp_dir(), 'fmm-config-');
    }

    protected function tearDown(): void
    {
        @unlink($this->file);

        foreach (['FMM_TEST_A', 'FMM_TEST_B', 'FMM_TEST_BOOL', 'FMM_TEST_NULL', 'FMM_TEST_FALSE'] as $key) {
            putenv($key);
            unset($_ENV[$key], $_SERVER[$key]);
        }

        parent::tearDown();
    }

    public function test_values_become_environment_variables_readable_by_env(): void
    {
        file_put_contents($this->file, LocalConfig::render(['FMM_TEST_A' => 'hello']));

        LocalConfig::load($this->file);

        $this->assertSame('hello', Env::get('FMM_TEST_A'));
        $this->assertSame('hello', getenv('FMM_TEST_A'));
    }

    public function test_a_real_server_variable_wins_over_the_file(): void
    {
        putenv('FMM_TEST_B=from-server');
        file_put_contents($this->file, LocalConfig::render(['FMM_TEST_B' => 'from-file']));

        LocalConfig::load($this->file);

        $this->assertSame('from-server', Env::get('FMM_TEST_B'));
    }

    public function test_a_missing_file_is_ignored(): void
    {
        LocalConfig::load($this->file.'.does-not-exist');

        $this->assertNull(Env::get('FMM_TEST_A'));
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function awkwardValues(): array
    {
        return [
            'double quote' => ['pa"ss'],
            'hash' => ['a#b'],
            'dollar' => ['$HOME'],
            'space' => ['spa ce'],
            'backslash' => ['back\\slash'],
            'inner single quotes' => ["a'quote'b"],
            'equals' => ['a=b'],
            'multibyte' => ['Müller-Straße €'],
        ];
    }

    #[DataProvider('awkwardValues')]
    public function test_render_and_load_round_trip_special_characters(string $value): void
    {
        file_put_contents($this->file, LocalConfig::render(['FMM_TEST_A' => $value]));

        LocalConfig::load($this->file);

        $this->assertSame($value, Env::get('FMM_TEST_A'));
    }

    public function test_values_wrapped_in_quotes_are_reported_as_not_representable(): void
    {
        // Laravel's env() strips one pair of surrounding quotes, so such a value could not be read back
        $this->assertFalse(LocalConfig::isRepresentable("'secret'"));
        $this->assertFalse(LocalConfig::isRepresentable('"secret"'));
        $this->assertTrue(LocalConfig::isRepresentable("it's"));
        $this->assertTrue(LocalConfig::isRepresentable('a"b'));
        $this->assertTrue(LocalConfig::isRepresentable(''));
    }

    public function test_booleans_and_null_are_kept_as_strings_env_understands(): void
    {
        file_put_contents($this->file, LocalConfig::render(['FMM_TEST_BOOL' => true, 'FMM_TEST_FALSE' => false, 'FMM_TEST_NULL' => null]));

        LocalConfig::load($this->file);

        $this->assertTrue(Env::get('FMM_TEST_BOOL'));
        $this->assertFalse(Env::get('FMM_TEST_FALSE'));
        $this->assertNull(Env::get('FMM_TEST_NULL'));
    }

    public function test_the_rendered_file_prints_nothing_when_it_is_requested_as_a_page(): void
    {
        file_put_contents($this->file, LocalConfig::render(['FMM_TEST_A' => 'secret']));

        ob_start();
        include $this->file;
        $output = ob_get_clean();

        $this->assertSame('', $output);
    }
}
