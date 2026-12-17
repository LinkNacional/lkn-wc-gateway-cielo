<?php

namespace Lkn\WCCieloPaymentGateway\Tests\Unit\Main;

use Lkn\WCCieloPaymentGateway\Includes\LknWCCieloPayment;
use PHPUnit\Framework\TestCase;
use Brain\Monkey\Functions;

/**
 * Link de changelog na lista de plugins (issue #234).
 *
 * O link entra em `plugin_row_meta`, logo depois de "Ver detalhes", apontando
 * para o changelog do plugin no wp.org (versão free). O PRO usa a API da
 * Link Nacional e tem teste próprio no repositório dele.
 */
class ChangelogLinkTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        \Brain\Monkey\setUp();

        if (! defined('ABSPATH')) {
            define('ABSPATH', '/tmp/wp/');
        }
        if (! defined('LKN_WC_CIELO_VERSION')) {
            define('LKN_WC_CIELO_VERSION', '1.39.0');
        }
        if (! defined('LKN_WC_CIELO_FILE_BASENAME')) {
            define('LKN_WC_CIELO_FILE_BASENAME', 'lkn-wc-gateway-cielo/lkn-wc-gateway-cielo.php');
        }

        Functions\when('__')->returnArg();
        Functions\when('esc_html__')->returnArg();
        Functions\when('esc_url')->returnArg();
        Functions\when('esc_html')->returnArg();
    }

    protected function tearDown(): void
    {
        \Brain\Monkey\tearDown();
        parent::tearDown();
    }

    private function plugin(): LknWCCieloPayment
    {
        return (new \ReflectionClass(LknWCCieloPayment::class))->newInstanceWithoutConstructor();
    }

    public function test_adds_changelog_link_to_own_plugin_row(): void
    {
        $plugin = $this->plugin();

        $this->assertTrue(
            method_exists($plugin, 'lkn_wc_cielo_changelog_link'),
            'método do link de changelog deve existir'
        );

        $meta = $plugin->lkn_wc_cielo_changelog_link(
            array('By Link Nacional', 'View details'),
            'lkn-wc-gateway-cielo/lkn-wc-gateway-cielo.php'
        );

        $this->assertCount(3, $meta);
        $link = end($meta);
        $this->assertStringContainsString('https://br.wordpress.org/plugins/lkn-wc-gateway-cielo/#developers', $link);
        $this->assertStringContainsString('Changelog', $link);
    }

    public function test_does_not_touch_other_plugin_rows(): void
    {
        $plugin = $this->plugin();

        if (! method_exists($plugin, 'lkn_wc_cielo_changelog_link')) {
            $this->fail('método do link de changelog deve existir');
        }

        $original = array('By Link Nacional', 'View details');
        $meta = $plugin->lkn_wc_cielo_changelog_link($original, 'outro-plugin/outro-plugin.php');

        $this->assertSame($original, $meta);
    }
}
