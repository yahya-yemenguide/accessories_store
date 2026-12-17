<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

/** Read-only regression checks; no seed, migration or database reset. */
final class DarViewRepairTest extends TestCase
{
    public function test_marketing_initialization_is_executed_before_the_portal(): void
    {
        $source = File::get(resource_path('views/admin/marketing/index.blade.php'));
        $compiled = app('blade.compiler')->compileString($source);
        $this->assertMatchesRegularExpression(
            '/^\s*<\?php\s+\$marketingPermissions\s*=.*?\$marketingTabs\s*=\s*\[\];.*?\?>\s*<style>/s',
            $compiled
        );
        $this->assertStringNotContainsString('@endphp', $compiled);
        token_get_all($compiled, TOKEN_PARSE);
        $this->assertTrue(true);
    }

    public function test_live_client_is_available_in_each_layout(): void
    {
        $this->assertFileExists(resource_path('js/shared/dar-live.js'));
        foreach (['admin', 'front', 'customer'] as $layout) {
            $source = File::get(resource_path('views/layouts/'.$layout.'.blade.php'));
            $this->assertStringContainsString('name="dar-live-base"', $source, $layout);
            $this->assertStringContainsString('js/shared/dar-live.js', $source, $layout);
        }
    }

    public function test_all_blade_templates_compile_to_valid_php(): void
    {
        $compiler = app('blade.compiler');
        foreach (File::allFiles(resource_path('views')) as $file) {
            if (!str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }
            try {
                token_get_all($compiler->compileString(File::get($file->getPathname())), TOKEN_PARSE);
            } catch (\Throwable $e) {
                $this->fail($file->getRelativePathname().': '.$e->getMessage());
            }
        }
        $this->assertTrue(true);
    }
}
