<?php

namespace Lkn\WCCieloPaymentGateway\Tests\Unit\Main;

use Lkn\WCCieloPaymentGateway\Includes\LknWCCieloFraudNotice;
use PHPUnit\Framework\TestCase;
use Brain\Monkey\Functions;

/**
 * Aviso de recomendação do plugin de antifraude (Cielo).
 *
 * Bug de origem: a ação AJAX `lkn_dismiss_fraud_notice` era compartilhada com o
 * plugin woo-rede. O WordPress executa só o primeiro handler e encerra no
 * wp_send_json_*, então um dos dois avisos nunca gravava a própria dispensa.
 * Além disso, o guard só reconhecia duas pastas fixas, ignorando a pasta
 * `fraud-detection-for-woocommerce` usada no repo.
 *
 * Rodar (não depende do wp-phpunit):
 *   php vendor/bin/phpunit --no-configuration --bootstrap vendor/autoload.php \
 *     tests/Unit/Main/FraudNoticeTest.php
 */
class FraudNoticeTest extends TestCase
{
    private $options = array();
    private $isAdmin = true;
    private $can = true;
    private $plugins = array();
    private $queued = array();

    protected function setUp(): void
    {
        parent::setUp();
        \Brain\Monkey\setUp();

        if (! defined('ABSPATH')) {
            define('ABSPATH', '/tmp/wp/');
        }
        if (! defined('WP_PLUGIN_DIR')) {
            define('WP_PLUGIN_DIR', '/tmp/wp-content/plugins');
        }
        if (! defined('LKN_WC_GATEWAY_CIELO_DIR')) {
            define('LKN_WC_GATEWAY_CIELO_DIR', dirname(__DIR__, 3) . '/');
        }
        if (! defined('LKN_WC_GATEWAY_CIELO_DIR_URL')) {
            define('LKN_WC_GATEWAY_CIELO_DIR_URL', 'http://exemplo.local/wp-content/plugins/lkn-wc-gateway-cielo/');
        }
        if (! defined('LKN_WC_CIELO_VERSION')) {
            define('LKN_WC_CIELO_VERSION', '1.39.0');
        }

        $this->options = array();
        $this->isAdmin = true;
        $this->can = true;
        $this->plugins = array();
        $this->queued = array();

        Functions\when('is_admin')->justReturn(true);
        Functions\when('wp_doing_ajax')->justReturn(false);
        Functions\when('current_user_can')->justReturn(true);
        Functions\when('get_option')->alias(function ($key, $default = false) {
            return array_key_exists($key, $this->options) ? $this->options[$key] : $default;
        });
        Functions\when('update_option')->alias(function ($key, $value) {
            $this->options[$key] = $value;
            return true;
        });
        Functions\when('apply_filters')->returnArg(2);
        Functions\when('wp_create_nonce')->alias(function ($action) {
            return 'nonce-' . $action;
        });
        Functions\when('esc_attr')->returnArg();
        Functions\when('esc_html')->returnArg();
        Functions\when('esc_url')->returnArg();
        Functions\when('esc_html_e')->justReturn('');
        Functions\when('esc_html__')->returnArg();
        Functions\when('__')->returnArg();
        Functions\when('admin_url')->returnArg();
        Functions\when('wp_enqueue_style')->alias(function ($handle) {
            $this->queued[] = 'style:' . $handle;
        });
        Functions\when('wp_enqueue_script')->alias(function ($handle) {
            $this->queued[] = 'script:' . $handle;
        });
        Functions\when('get_plugins')->alias(function () {
            return $this->plugins;
        });
        Functions\when('is_plugin_active')->justReturn(false);
        Functions\when('check_ajax_referer')->justReturn(true);
        Functions\when('wp_send_json_success')->alias(function ($data = null) {
            throw new \RuntimeException('json_success');
        });
        Functions\when('wp_send_json_error')->alias(function ($data = null, $code = null) {
            throw new \RuntimeException('json_error:' . (int) $code);
        });

        // Reset dos guards estáticos entre cenários.
        $this->resetStatic('rendered', false);
        $this->resetStatic('installed', null);
    }

    protected function tearDown(): void
    {
        \Brain\Monkey\tearDown();
        parent::tearDown();
    }

    private function resetStatic(string $prop, $value): void
    {
        if (! class_exists(LknWCCieloFraudNotice::class)) {
            return;
        }

        $p = new \ReflectionProperty(LknWCCieloFraudNotice::class, $prop);
        $p->setAccessible(true);
        $p->setValue(null, $value);
    }

    public function test_ajax_action_is_not_shared_with_rede(): void
    {
        $this->assertTrue(class_exists(LknWCCieloFraudNotice::class), 'classe do aviso deve existir');
        $this->assertSame('lkn_cielo_dismiss_fraud_notice', LknWCCieloFraudNotice::AJAX_DISMISS);
        $this->assertNotSame('lkn_dismiss_fraud_notice', LknWCCieloFraudNotice::AJAX_DISMISS);
        $this->assertSame('lkn_cielo_dismiss_fraud_notice_nonce', LknWCCieloFraudNotice::NONCE_DISMISS);
        $this->assertSame('lkn_cielo_fraud_notice_dismissed', LknWCCieloFraudNotice::OPTION_DISMISSED);
        $this->assertSame(
            array('lkn_cielo_fraud_notice_dismissed', 'lkn_fraud_notice_dismissed', 'lkn_rede_fraud_notice_dismissed'),
            LknWCCieloFraudNotice::OPTIONS_DISMISSED
        );
    }

    public function test_detects_fraud_plugin_in_repo_folder(): void
    {
        $dir = WP_PLUGIN_DIR . '/fraud-detection-for-woocommerce';
        @mkdir($dir, 0777, true);
        touch($dir . '/fraud-detection-for-woocommerce.php');

        $notice = new LknWCCieloFraudNotice();

        $this->assertFalse($notice->notice_would_show(), 'pasta do repo deve desligar o aviso');

        @unlink($dir . '/fraud-detection-for-woocommerce.php');
        @rmdir($dir);
    }

    public function test_hides_when_rede_plugin_is_active(): void
    {
        Functions\when('is_plugin_active')->alias(function ($file) {
            return 'woo-rede/integration-rede-for-woocommerce.php' === $file;
        });

        $notice = new LknWCCieloFraudNotice();

        $this->assertFalse($notice->notice_would_show(), 'aviso do Cielo some quando a Rede esta ativa');
    }

    public function test_shows_when_nothing_installed_nor_dismissed(): void
    {
        $notice = new LknWCCieloFraudNotice();

        $this->assertTrue($notice->notice_would_show());
    }

    public function test_dismiss_writes_shared_options(): void
    {
        $notice = new LknWCCieloFraudNotice();

        try {
            $notice->dismiss_notice();
        } catch (\RuntimeException $e) {
            $this->assertSame('json_success', $e->getMessage());
        }

        $this->assertSame('yes', $this->options['lkn_cielo_fraud_notice_dismissed'] ?? null);
        $this->assertSame('yes', $this->options['lkn_fraud_notice_dismissed'] ?? null, 'dispensa precisa valer tambem no woo-rede');
        $this->assertSame('yes', $this->options['lkn_rede_fraud_notice_dismissed'] ?? null);
    }

    public function test_dismiss_saved_by_rede_hides_cielo_notice(): void
    {
        $this->options['lkn_fraud_notice_dismissed'] = 'yes';

        $this->assertFalse((new LknWCCieloFraudNotice())->notice_would_show());
    }

    public function test_dismiss_without_capability_is_403_and_writes_nothing(): void
    {
        Functions\when('current_user_can')->justReturn(false);

        $notice = new LknWCCieloFraudNotice();

        $caught = null;
        try {
            $notice->dismiss_notice();
        } catch (\RuntimeException $e) {
            $caught = $e->getMessage();
        }

        $this->assertSame('json_error:403', $caught);
        $this->assertArrayNotHasKey(LknWCCieloFraudNotice::OPTION_DISMISSED, $this->options);
    }

    public function test_render_uses_own_action_and_nonce(): void
    {
        $notice = new LknWCCieloFraudNotice();

        ob_start();
        $notice->maybe_render_notice();
        $html = (string) ob_get_clean();

        $this->assertStringContainsString('data-action="' . LknWCCieloFraudNotice::AJAX_DISMISS . '"', $html);
        $this->assertStringContainsString('data-nonce="nonce-' . LknWCCieloFraudNotice::NONCE_DISMISS . '"', $html);
        $this->assertStringContainsString('wordpress.org/plugins/fraud-and-scam-detection-for-woocommerce', $html);
    }
}
