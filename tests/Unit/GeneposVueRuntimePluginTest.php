<?php

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class GeneposVueRuntimePluginTest extends TestCase
{
    #[Test]
    public function vue_runtime_entry_is_registered_in_core_vite_config(): void
    {
        $viteConfig = file_get_contents( base_path( 'vite.config.js' ) );

        $this->assertNotFalse( $viteConfig );
        $this->assertStringContainsString( 'resources/ts/vue-runtime.ts', $viteConfig );
    }

    #[Test]
    public function layouts_load_vue_runtime_before_other_scripts(): void
    {
        $layouts = [
            resource_path( 'views/layout/dashboard.blade.php' ),
            resource_path( 'views/layout/dashboard-blank.blade.php' ),
            resource_path( 'views/layout/base.blade.php' ),
            resource_path( 'views/layout/default.blade.php' ),
        ];

        foreach ( $layouts as $layout ) {
            $this->assertFileExists( $layout );
            $contents = file_get_contents( $layout );
            $this->assertStringContainsString(
                'resources/ts/vue-runtime.ts',
                $contents,
                "Expected {$layout} to load the shared Vue runtime."
            );
        }
    }

    #[Test]
    public function vue_runtime_source_exposes_shared_helpers(): void
    {
        $source = file_get_contents( resource_path( 'ts/vue-runtime.ts' ) );

        $this->assertNotFalse( $source );
        $this->assertStringContainsString( 'window.GenePOSVue', $source );
        $this->assertStringContainsString( 'window.ns.vue', $source );
        $this->assertStringContainsString( 'function nsCreateApp', $source );
        $this->assertStringContainsString( 'function nsRegisterComponent', $source );
        $this->assertStringContainsString( 'window.nsCreateApp', $source );
        $this->assertStringContainsString( 'window.nsRegisterComponent', $source );
    }

    #[Test]
    public function genepos_vue_plugin_rewrites_vue_imports_to_shared_runtime(): void
    {
        $plugin = file_get_contents( resource_path( 'vite-plugin-genepos-vue.js' ) );

        $this->assertNotFalse( $plugin );
        $this->assertStringContainsString( 'export function geneposVueRuntime', $plugin );
        $this->assertStringContainsString( 'source === "vue"', $plugin );
        $this->assertStringContainsString( 'globalThis.ns?.vue ?? globalThis.GenePOSVue', $plugin );
        $this->assertStringContainsString( 'export function nsCreateApp', $plugin );
        $this->assertStringContainsString( 'export function nsRegisterComponent', $plugin );
    }

    #[Test]
    public function module_vite_factory_enables_shared_runtime_plugin(): void
    {
        $factory = file_get_contents( resource_path( 'vite-genepos-module.js' ) );

        $this->assertNotFalse( $factory );
        $this->assertStringContainsString( 'export function defineGenePOSModuleConfig', $factory );
        $this->assertStringContainsString( 'geneposVueRuntime()', $factory );
        $this->assertStringContainsString( 'outDir: "Public/build"', $factory );
    }

    #[Test]
    public function reference_modules_use_shared_module_vite_config(): void
    {
        $configs = [
            'NsAppointments' => base_path( 'modules/NsAppointments/vite.config.js' ),
            'CloudDeployer' => base_path( 'modules/CloudDeployer/vite.config.js' ),
        ];

        /**
         * The reference modules are optional in a checkout:
         * assert only the ones that are actually installed.
         */
        $checked = 0;

        foreach ( $configs as $module => $path ) {
            if ( ! is_file( $path ) ) {
                continue;
            }

            $this->assertStringContainsString( 'defineGenePOSModuleConfig', file_get_contents( $path ), $module . ' should use the shared module vite config.' );
            $checked++;
        }

        if ( $checked === 0 ) {
            $this->markTestSkipped( 'No reference modules are installed in this checkout.' );
        }
    }
}
