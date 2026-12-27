<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class FormatImplementationTest extends TestCase
{
    private ?string $class = null;

    private ?object $obj = null;

    #[DataProvider('dataFormatsProvider')]
    public function testClassName(string $path): void
    {
        $this->setFormat($path);
        $this->assertSame(ucfirst($this->class), $this->class, 'class name must start with uppercase character');
        $this->assertSame(0, substr_count($this->class, ' '), 'class name must not contain spaces');
        $this->assertStringEndsWith('Format', $this->class, 'class name must end with "Format"');
    }

    #[DataProvider('dataFormatsProvider')]
    public function testClassType(string $path): void
    {
        $this->setFormat($path);
        $this->assertInstanceOf(FormatAbstract::class, $this->obj);
    }

    public static function dataFormatsProvider(): array
    {
        $formats = [];
        foreach (glob(__DIR__ . '/../../formats/*.php') as $path) {
            $formats[basename($path, '.php')] = [$path];
        }
        return $formats;
    }

    private function setFormat(string $path): void
    {
        $this->class = basename($path, '.php');
        $this->assertTrue(class_exists($this->class), 'class ' . $this->class . " doesn't exist");
        $this->obj = new $this->class();
    }
}
