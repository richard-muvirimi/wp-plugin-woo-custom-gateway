<?php

/**
 * Plugin helper functions
 *
 * @package WooCustomGateway
 * @subpackage WooCustomGateway/Helpers
 *
 * @author Richard Muvirimi <richard@tyganeutronics.com>
 * @since 1.0.0
 * @version 1.0.0
 */

namespace RichardMuvirimi\WooCustomGateway\Helpers;

use RichardMuvirimi\WooCustomGateway\Model\Gateway;
use WC_Order;

/**
 * Class to handle plugin generic functions
 *
 * @package WooCustomGateway
 * @subpackage WooCustomGateway/Helpers
 *
 * @author Richard Muvirimi <richard@tyganeutronics.com>
 * @since 1.0.0
 * @version 1.0.0
 */
class Functions
{

    /**
     * Get initialized payment gateway class
     *
     * @return Gateway|null
     * @since 1.0.0
     * @version 1.6.0
     *
     * @author Richard Muvirimi <richard@tyganeutronics.com>
     */
    public static function gateway_instance($gateway) : ?Gateway
    {
        if (function_exists('WC')) {

            if (WC()->payment_gateways) {
                $gateways = WC()->payment_gateways->payment_gateways();

                if (isset($gateways[$gateway])) {

                    $gateway = $gateways[$gateway];

                    if ($gateway instanceof Gateway) {
                        return $gateway;
                    }
                }
            }
        }
        return null;
    }

    /**
     * Get filtered gateway id
     *
     * @param int $id
     *
     * @return string
     * @since 1.3.0
     * @version 1.3.0
     *
     * @author Richard Muvirimi <richard@tyganeutronics.com>
     */
    public static function gateway_id(int $id): string
    {

        /**
         * Filter payment gateway id, has to be unique so that orders are not attributed to the wrong payment gateway
         *
         * @since 1.2.3
         * @version 1.2.3
         */
        return apply_filters(self::get_plugin_slug('-gateway-id'), self::gateway_slug() . '-' . $id, $id);
    }

    /**
     * Get unique plugin slug
     *
     * @param string $suffix
     *
     * @return string
     * @since 1.3.0
     * @version 1.3.0
     *
     * @author Richard Muvirimi <richard@tyganeutronics.com>
     */
    public static function get_plugin_slug(string $suffix = ''): string
    {
        return WOO_CUSTOM_GATEWAY_SLUG . $suffix;
    }

    /**
     * The slug name for payment gateway post types
     *
     * @return string
     * @since 1.0.0
     * @version 1.0.0
     *
     * @author Richard Muvirimi <richard@tyganeutronics.com>
     */
    public static function gateway_slug(): string
    {
        return 'woocg-post';
    }

    /**
     * Prefix order status
     *
     * @param string $status
     *
     * @author Richard Muvirimi <richard@tyganeutronics.com>
     * @since 1.6.0
     * @version 1.6.0
     *
     * @return string
     */
    public static function prefix_order_status(string $status):string{
        return str_starts_with($status, 'wc-') ? $status : 'wc-' . $status;
    }

    /**
     * Get payment note field name for a gateway
     *
     * @param string $gateway_id Gateway ID
     *
     * @return string
     * @since 1.6.4
     * @version 1.6.4
     *
     * @author Richard Muvirimi <richard@tyganeutronics.com>
     */
    public static function get_payment_note_field_name(string $gateway_id): string
    {
        return self::get_plugin_slug('-note-' . $gateway_id);
    }

    /**
     * Get the ids of published payment method posts that may be turned into gateways.
     *
     * A post only counts if it was created by the system (author 0) or by a user who can manage
     * WooCommerce. This stops payment methods published by lower privileged users, for example
     * before the post type was restricted, from going live at checkout.
     *
     * @return int[]
     * @since 1.6.7
     */
    public static function get_trusted_gateway_post_ids(): array
    {
        $posts = get_posts(
            array(
                'post_type' => self::gateway_slug(),
                'no_found_rows' => true,
                'post_status' => 'publish',
                'numberposts' => -1,
            )
        );

        $ids = array();

        foreach ($posts as $post) {
            $author = (int) $post->post_author;

            if ($author === 0 || user_can($author, 'manage_woocommerce')) {
                $ids[] = (int) $post->ID;
            }
        }

        return $ids;
    }

    /**
     * Save payment note to order
     *
     * Sanitizes and adds payment proof/note as a customer-visible order note
     *
     * @param WC_Order $order Order object
     * @param string $note Payment note/proof text
     *
     * @return void
     * @since 1.6.4
     * @version 1.6.4
     *
     * @author Richard Muvirimi <richard@tyganeutronics.com>
     */
    public static function save_payment_note_to_order(WC_Order $order, string $note): void
    {
        // Already stripped of tags by sanitize_textarea_field and escaped by WooCommerce on output.
        $note = trim(sanitize_textarea_field($note));

        /**
         * Filter the maximum length of a customer supplied payment note.
         *
         * @since 1.6.7
         */
        $max_length = (int) apply_filters(self::get_plugin_slug('-max-note-length'), 1000);

        if ($max_length > 0) {
            $note = function_exists('mb_substr') ? mb_substr($note, 0, $max_length) : substr($note, 0, $max_length);
        }

        if (!empty($note)) {
            $order->add_order_note($note, 1, true);
        }
    }

}
