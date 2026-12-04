<?php

namespace Tests\Unit;

use App\Support\PrivateFilePath;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PrivateFilePathTest extends TestCase
{
    #[DataProvider('unsafePaths')]
    public function test_it_rejects_unsafe_paths(string $path): void
    {
        $this->assertFalse(PrivateFilePath::isSafe($path));
    }

    public static function unsafePaths(): array
    {
        return [
            ['../private.jpg'],
            ['repair-receipts/../private.jpg'],
            ['/private.jpg'],
            ['C:\\private.jpg'],
            ['\\\\server\\share\\private.jpg'],
            ['repair-receipts\\private.jpg'],
            ["repair-receipts/\0private.jpg"],
            ['repair-receipts//private.jpg'],
            ['repair-receipts/ /private.jpg'],
        ];
    }

    public function test_it_accepts_a_relative_storage_path(): void
    {
        $this->assertTrue(PrivateFilePath::isSafe('repair-receipts/receipt-123.jpg'));
    }
}
