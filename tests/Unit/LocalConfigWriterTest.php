<?php

namespace Tests\Unit;

use App\Installer\LocalConfigWriter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class LocalConfigWriterTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dir = sys_get_temp_dir().'/fmm-writer-'.uniqid();
        mkdir($this->dir);
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob($this->dir.'/*') ?: []);
        rmdir($this->dir);

        parent::tearDown();
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function awkwardPasswords(): array
    {
        return [
            'double quote' => ['pa"ss'], 'hash' => ['a#b'], 'dollar' => ['$HOME'], 'space' => ['spa ce'],
            'backslash' => ['back\\slash'], 'single quote inside' => ["it's"], 'equals' => ['a=b'], 'braces' => ['${X}{y}'],
        ];
    }

    #[DataProvider('awkwardPasswords')]
    public function test_values_with_special_characters_survive_a_round_trip(string $password): void
    {
        $path = $this->dir.'/config.php';

        $this->assertTrue((new LocalConfigWriter($path))->write(['DB_USERNAME' => 'user', 'DB_PASSWORD' => $password, 'APP_DEBUG' => false]));

        $values = include $path;

        $this->assertSame($password, $values['DB_PASSWORD']);
        $this->assertSame('user', $values['DB_USERNAME']);
        $this->assertSame('false', $values['APP_DEBUG']);
    }

    public function test_it_reports_an_unwritable_path(): void
    {
        $this->assertFalse((new LocalConfigWriter($this->dir.'/missing/config.php'))->write(['A' => 'b']));
    }

    public function test_the_written_file_prints_nothing_when_requested_directly(): void
    {
        $path = $this->dir.'/config.php';
        (new LocalConfigWriter($path))->write(['DB_PASSWORD' => 'secret']);

        ob_start();
        include $path;
        $output = ob_get_clean();

        $this->assertSame('', $output);
    }
}
