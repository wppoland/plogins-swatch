<?php

declare(strict_types=1);

namespace Swatch\Admin;

defined('ABSPATH') || exit;

use Swatch\Contract\HasHooks;
use Swatch\Service\SwatchData;
use Swatch\Service\Settings as SettingsStore;

/**
 * Admin settings page registered under the WooCommerce submenu.
 *
 * Stores settings in the `swatch_settings` option (array): the master toggle and
 * the default swatch type. All output is escaped; all input is sanitised on save.
 * The save capability is aligned to manage_woocommerce so shop managers can save.
 */
final class Settings implements HasHooks
{
    private const PAGE = 'swatch-settings';

    private ?ProUpsell $proUpsell = null;

    public function __construct(private readonly SettingsStore $store)
    {
    }

    private function proUpsell(): ProUpsell
    {
        return $this->proUpsell ??= new ProUpsell();
    }

    public function registerHooks(): void
    {
        add_action('admin_menu', [$this, 'addMenuPage']);
        add_filter('plugin_action_links_' . plugin_basename(\Swatch\PLUGIN_FILE), [$this, 'actionLinks']);
        add_action('admin_init', [$this, 'registerSettings']);
        add_action('admin_init', [$this, 'addPrivacyPolicyContent']);
        add_action('admin_enqueue_scripts', [$this, 'enqueueAssets']);
        $this->proUpsell()->registerHooks();
    }

    /**
     * @param array<int|string, string> $links
     * @return array<int|string, string>
     */
    public function actionLinks(array $links): array
    {
        array_unshift($links, sprintf('<a href="%s">%s</a>', esc_url(admin_url('admin.php?page=' . self::PAGE)), esc_html__('Swatch Settings', 'plogins-swatch')));

        return $links;
    }

    /**
     * Load the scoped admin stylesheet only on the Swatch settings screen.
     *
     * @param string $hook The current admin page hook suffix.
     */
    public function enqueueAssets(string $hook): void
    {
        if (! str_contains($hook, self::PAGE)) {
            return;
        }

        wp_enqueue_style(
            'swatch-admin',
            \Swatch\Plugin::instance()->url('assets/css/admin.css'),
            [],
            \Swatch\VERSION,
        );

        wp_enqueue_script(
            'swatch-admin',
            \Swatch\Plugin::instance()->url('assets/js/admin.js'),
            [],
            \Swatch\VERSION,
            ['in_footer' => true, 'strategy' => 'defer'],
        );
    }

    public function addMenuPage(): void
    {
        add_submenu_page(
            'woocommerce',
            __('Swatch Settings', 'plogins-swatch'),
            __('Swatch', 'plogins-swatch'),
            'manage_woocommerce',
            self::PAGE,
            [$this, 'renderPage'],
        );
    }

    public function registerSettings(): void
    {
        register_setting(
            self::PAGE,
            SettingsStore::OPTION,
            [
                'type'              => 'array',
                'sanitize_callback' => [$this, 'sanitize'],
            ],
        );

        add_filter(
            'option_page_capability_' . self::PAGE,
            static fn (): string => 'manage_woocommerce',
        );
    }

    public function renderPage(): void
    {
        if (! current_user_can('manage_woocommerce')) {
            return;
        }

        $settings     = $this->store->all();
        $defaults     = $this->store->defaults();
        $enabled      = $this->store->isEnabled();
        $type         = (string) ($settings['default_type'] ?? 'button');
        $optionName   = SettingsStore::OPTION;
        ?>
        <div class="wrap swatch-settings">
            <h1><?php echo esc_html(get_admin_page_title()); ?></h1>

            <?php $this->proUpsell()->banner(); ?>

            <p class="swatch-intro"><?php esc_html_e('Swatch turns WooCommerce variation dropdowns into accessible colour dots and labelled buttons, so shoppers pick a variation in one tap instead of scanning a select menu. It works out of the box, the settings below are only for fine-tuning.', 'plogins-swatch'); ?></p>

            <div class="swatch-cols">
            <form method="post" action="options.php">
                <?php settings_fields(self::PAGE); ?>

                <section class="swatch-section">
                    <h2><?php esc_html_e('Storefront display', 'plogins-swatch'); ?></h2>
                    <p class="swatch-section__hint"><?php esc_html_e('Controls whether swatches appear on single product pages, and what an unconfigured attribute looks like.', 'plogins-swatch'); ?></p>

                    <table class="form-table" role="presentation">
                        <tbody>
                            <tr>
                                <th scope="row">
                                    <?php esc_html_e('Enable swatches', 'plogins-swatch'); ?>
                                    <?php if ((bool) ($defaults['enabled'] ?? true) === true) : ?>
                                        <span class="swatch-default-tag"><?php esc_html_e('On by default', 'plogins-swatch'); ?></span>
                                    <?php endif; ?>
                                </th>
                                <td>
                                    <label for="swatch_enabled">
                                        <input
                                            type="checkbox"
                                            id="swatch_enabled"
                                            name="<?php echo esc_attr($optionName); ?>[enabled]"
                                            value="1"
                                            aria-describedby="swatch_enabled_desc"
                                            data-swatch-master
                                            <?php checked($enabled, true); ?>
                                        />
                                        <?php esc_html_e('Show swatches on product pages.', 'plogins-swatch'); ?>
                                    </label>
                                    <p class="description" id="swatch_enabled_desc"><?php esc_html_e('When off, shoppers see the standard WooCommerce variation dropdowns and no swatch styles or scripts load, nothing is lost, the look just reverts to default. Your per-term colours and labels are kept.', 'plogins-swatch'); ?></p>
                                </td>
                            </tr>
                            <?php
                            /*
                             * The shop-loop switch is downstream of the master switch: with
                             * swatches off, ticking it changes nothing on the storefront. The
                             * row says so out loud (server-rendered, so it is right with
                             * JavaScript off too) and reads as inactive until swatches are on.
                             */
                            ?>
                            <tr class="swatch-dependent<?php echo $enabled ? '' : ' is-inactive'; ?>" data-swatch-dependent>
                                <th scope="row">
                                    <?php esc_html_e('Swatches in the shop loop', 'plogins-swatch'); ?>
                                </th>
                                <td>
                                    <label for="swatch_archive_enabled">
                                        <input
                                            type="checkbox"
                                            id="swatch_archive_enabled"
                                            name="<?php echo esc_attr($optionName); ?>[archive_enabled]"
                                            value="1"
                                            aria-describedby="swatch_archive_enabled_desc"
                                            <?php checked((bool) ($settings['archive_enabled'] ?? false), true); ?>
                                        />
                                        <?php esc_html_e('Also show swatches under products in shop and category listings.', 'plogins-swatch'); ?>
                                    </label>
                                    <p class="description" id="swatch_archive_enabled_desc"><?php esc_html_e('Off by default because it changes how your shop page looks. Colour and label swatches render here exactly as they do on the product page.', 'plogins-swatch'); ?></p>
                                    <p class="swatch-dependency" data-swatch-dependency role="status" <?php echo $enabled ? 'hidden' : ''; ?>>
                                        <?php esc_html_e('Swatches are off above, so nothing renders in the shop loop yet. This choice is still saved and takes effect the moment you switch swatches on.', 'plogins-swatch'); ?>
                                    </p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    <label for="swatch_default_type"><?php esc_html_e('Default swatch type', 'plogins-swatch'); ?></label>
                                </th>
                                <td>
                                    <select id="swatch_default_type" name="<?php echo esc_attr($optionName); ?>[default_type]" aria-describedby="swatch_default_type_desc">
                                        <option value="button" <?php selected($type, 'button'); ?>><?php esc_html_e('Button / label', 'plogins-swatch'); ?></option>
                                        <option value="color" <?php selected($type, 'color'); ?>><?php esc_html_e('Colour', 'plogins-swatch'); ?></option>
                                    </select>
                                    <?php if ($type === (string) ($defaults['default_type'] ?? 'button')) : ?>
                                        <span class="swatch-default-tag"><?php esc_html_e('Default', 'plogins-swatch'); ?></span>
                                    <?php endif; ?>

                                    <div class="swatch-preview" aria-hidden="true">
                                        <span class="swatch-preview__label"><?php esc_html_e('Colour:', 'plogins-swatch'); ?></span>
                                        <span class="swatch-preview__chip swatch-preview__chip--blue"></span>
                                        <span class="swatch-preview__chip swatch-preview__chip--green"></span>
                                        <span class="swatch-preview__label" style="margin-left:8px;"><?php esc_html_e('Button:', 'plogins-swatch'); ?></span>
                                        <span class="swatch-preview__pill"><?php esc_html_e('Small', 'plogins-swatch'); ?></span>
                                        <span class="swatch-preview__pill"><?php esc_html_e('Large', 'plogins-swatch'); ?></span>
                                    </div>

                                    <p class="description" id="swatch_default_type_desc"><?php esc_html_e('Applied to any attribute you have not given its own type. “Colour” renders colour dots (you set a colour per term); “Button / label” renders the term name as a pill. A Colour attribute whose terms have no colour set falls back to the dropdown automatically, so this choice never breaks a product.', 'plogins-swatch'); ?></p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </section>

                <section class="swatch-section">
                    <h2><?php esc_html_e('Per-attribute setup', 'plogins-swatch'); ?></h2>
                    <p class="swatch-section__hint"><?php esc_html_e('Colours and labels live with each attribute, not here, so they stay correct as your catalogue grows.', 'plogins-swatch'); ?></p>
                    <p class="description">
                        <?php
                        printf(
                            /* translators: %s: link to the WooCommerce Attributes screen. */
                            esc_html__('Set a swatch colour or label on each term under %s. Override the default type per attribute on the same screen. Anything left unset uses the default above.', 'plogins-swatch'),
                            '<a href="' . esc_url(admin_url('edit.php?post_type=product&page=product_attributes')) . '">' . esc_html__('Products > Attributes', 'plogins-swatch') . '</a>'
                        );
                        ?>
                    </p>
                </section>

                <section class="swatch-section">
                    <h2><?php esc_html_e('Ecosystem integrations', 'plogins-swatch'); ?></h2>
                    <table class="form-table" role="presentation">
                        <tbody>
                            <tr>
                                <th scope="row"><?php esc_html_e('Sieve (Faceted Filters)', 'plogins-swatch'); ?></th>
                                <td>
                                    <?php if (class_exists('\Sieve\Plugin')) : ?>
                                        <p class="description" style="color:#007017;font-weight:600;">
                                            <?php esc_html_e('Sieve is active. Its swatch filters show the colour set here for any term that has no Sieve colour of its own.', 'plogins-swatch'); ?>
                                        </p>
                                    <?php else : ?>
                                        <p class="description">
                                            <?php
                                            printf(
                                                /* translators: %s: partner plugin name, linked to its search on the Add Plugins screen. */
                                                esc_html__('Install %s to let shoppers filter products by the swatch colours you set here.', 'plogins-swatch'),
                                                '<a href="' . esc_url(admin_url('plugin-install.php?s=' . rawurlencode('Sieve - Faceted Filter for WooCommerce') . '&tab=search&type=term')) . '">' . esc_html('Sieve - Faceted Filter for WooCommerce') . '</a>'
                                            );
                                            ?>
                                        </p>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"><?php esc_html_e('Peek (Product Preview)', 'plogins-swatch'); ?></th>
                                <td>
                                    <?php if (did_action('peek/booted') > 0) : ?>
                                        <p class="description" style="color:#007017;font-weight:600;">
                                            <?php esc_html_e('Peek is active. Variable products opened in its quick view show the same swatches as the product page.', 'plogins-swatch'); ?>
                                        </p>
                                    <?php else : ?>
                                        <p class="description">
                                            <?php
                                            printf(
                                                /* translators: %s: partner plugin name, linked to its search on the Add Plugins screen. */
                                                esc_html__('Install %s to let shoppers pick swatches in a quick view without leaving the shop page.', 'plogins-swatch'),
                                                '<a href="' . esc_url(admin_url('plugin-install.php?s=' . rawurlencode('Peek - Product Preview for WooCommerce') . '&tab=search&type=term')) . '">' . esc_html('Peek - Product Preview for WooCommerce') . '</a>'
                                            );
                                            ?>
                                        </p>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </section>

                <?php submit_button(); ?>
            </form>

                <?php $this->proUpsell()->aside(); ?>
            </div>

            <?php
            $this->renderCompanionCard();
            $this->proUpsell()->cards();
            ?>
        </div>
        <?php
    }

    /**
     * Cross-recommendation card for sister plugins (Marks - Sale & Stock Badges).
     * Strictly scoped to the Swatch settings screen per WordPress.org Guideline 11.
     */
    private function renderCompanionCard(): void
    {
        $isMarksActive = defined('\\Marks\\VERSION') || (function_exists('is_plugin_active') && (is_plugin_active('marks/plogins-sale-stock-badges.php') || is_plugin_active('plogins-sale-stock-badges/plogins-sale-stock-badges.php')));

        ?>
        <div class="card" style="max-width: 800px; margin-top: 24px; padding: 18px 22px;">
            <h2 class="title" style="margin-top: 0; font-size: 15px;"><?php echo esc_html__('Complementary integration: Marks - Sale & Stock Badges for WooCommerce', 'plogins-swatch'); ?></h2>
            <p style="color: #50575e; line-height: 1.5;">
                <?php echo esc_html__('Pair variation swatches with eye-catching product badges (sale percentage, new arrival, low stock) to highlight key products across shop archives and single product pages.', 'plogins-swatch'); ?>
            </p>
            <?php if ($isMarksActive) : ?>
                <p style="color: #007017; font-weight: 600; margin-bottom: 0;">
                    <span class="dashicons dashicons-yes-alt" style="vertical-align: text-bottom;"></span>
                    <?php echo esc_html__('Marks is active.', 'plogins-swatch'); ?>
                </p>
            <?php else : ?>
                <p style="margin-bottom: 0;">
                    <a href="<?php echo esc_url(admin_url('plugin-install.php?s=' . rawurlencode('Marks - Sale & Stock Badges for WooCommerce') . '&tab=search&type=term')); ?>" class="button button-secondary">
                        <?php echo esc_html__('Explore Marks Badges', 'plogins-swatch'); ?> &rarr;
                    </a>
                </p>
            <?php endif; ?>
        </div>
        <?php
    }

    /**
     * Sanitise submitted settings, preserving defaults for fields not on the form.
     *
     * @param mixed $raw
     * @return array<string, mixed>
     */
    public function sanitize(mixed $raw): array
    {
        if (! is_array($raw)) {
            $raw = [];
        }

        $defaults = $this->store->defaults();

        $type = isset($raw['default_type']) ? sanitize_key((string) $raw['default_type']) : 'button';
        if (! in_array($type, SwatchData::validTypes(), true)) {
            $type = 'button';
        }

        $sanitized = array_merge($defaults, [
            'enabled'      => ! empty($raw['enabled']),
            'archive_enabled' => ! empty($raw['archive_enabled']),
            'default_type' => $type,
        ]);

        $this->store->flush();

        return $sanitized;
    }

    /**
     * Adds a pointer to the plugin's privacy notice to the Privacy Policy guide.
     */
    public function addPrivacyPolicyContent(): void
    {
        if (! function_exists('wp_add_privacy_policy_content')) {
            return;
        }

        wp_add_privacy_policy_content(
            'Swatch - Variation Swatches for WooCommerce',
            wp_kses_post(wpautop(sprintf(
                /* translators: %s: link to the privacy notice */
                __('What this plugin stores and sends is described at %s.', 'plogins-swatch'),
                '<a href="https://plogins.com/plogins-swatch/privacy/">plogins.com/plogins-swatch/privacy/</a>',
            ))),
        );
    }
}
