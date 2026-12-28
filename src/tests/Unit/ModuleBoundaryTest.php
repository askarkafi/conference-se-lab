<?php

namespace Tests\Unit;

use FilesystemIterator;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

final class ModuleBoundaryTest extends TestCase
{
    public function test_module_imports_only_use_the_approved_dependency_direction(): void
    {
        $root = dirname(__DIR__, 2).'/app/Modules';
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
        $checked = 0;
        foreach ($files as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }

            $module = explode(DIRECTORY_SEPARATOR, substr($file->getPathname(), strlen($root) + 1))[0];
            $source = file_get_contents($file->getPathname());
            preg_match_all('/^use App\\\\Modules\\\\([A-Za-z]+)\\\\([^;]+);/m', $source, $imports, PREG_SET_ORDER);
            foreach ($imports as [, $target, $name]) {
                $this->assertTrue(
                    $module === $target || (str_starts_with($name, 'Contracts\\') && match ($module) {
                        'Conference' => $target === 'Identity',
                        'Submission' => in_array($target, ['Identity', 'Conference'], true),
                        'Review' => in_array($target, ['Identity', 'Conference', 'Submission'], true),
                        'Program' => in_array($target, ['Identity','Conference','Decision','Notification'], true),
                        'Attendance' => in_array($target, ['Identity', 'Conference', 'Registration'], true),
                        'Publication' => in_array($target, ['Identity', 'Conference', 'Submission', 'Decision'], true),
                        'Registration' => in_array($target, ['Identity','Conference'], true),
                        'Decision' => in_array($target, ['Identity','Conference','Submission','Review','Notification'], true),
                        'Audit' => in_array($target, ['Identity','Conference','Submission','Review','Decision','Registration'], true),
                        default => false,
                    }),
                    "$module cannot import $target\\$name",
                );
            }
            $checked++;
        }

        $this->assertGreaterThanOrEqual(10, $checked);
    }
}
