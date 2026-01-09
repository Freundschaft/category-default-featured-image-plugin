<?php
/**
 * Plugin Name: Category Default Featured Image
 * Description: Sets a default featured image for posts globally and per category with priority rules.
 * Version: 1.0.0
 * Author: Qiong Wu
 * License: GPL-3.0-or-later
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class CDFI_Plugin {
    const OPTION_GLOBAL_IMAGE_ID = 'cdfi_global_image_id';
    const TERM_META_IMAGE_ID = 'cdfi_default_image_id';
    const TERM_META_PRIORITY = 'cdfi_priority';

    public static function init() {
        add_action( 'admin_menu', array( __CLASS__, 'add_settings_page' ) );
        add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
        add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_admin_assets' ) );

        add_action( 'category_add_form_fields', array( __CLASS__, 'render_category_add_fields' ) );
        add_action( 'category_edit_form_fields', array( __CLASS__, 'render_category_edit_fields' ), 10, 2 );
        add_action( 'created_category', array( __CLASS__, 'save_category_meta' ) );
        add_action( 'edited_category', array( __CLASS__, 'save_category_meta' ) );

        add_filter( 'post_thumbnail_id', array( __CLASS__, 'filter_post_thumbnail_id' ), 10, 3 );
    }

    public static function register_settings() {
        register_setting(
            'cdfi_settings',
            self::OPTION_GLOBAL_IMAGE_ID,
            array(
                'type' => 'integer',
                'sanitize_callback' => 'absint',
                'default' => 0,
            )
        );
    }

    public static function add_settings_page() {
        add_options_page(
            'Default Featured Image',
            'Default Featured Image',
            'manage_options',
            'cdfi-settings',
            array( __CLASS__, 'render_settings_page' )
        );
    }

    public static function enqueue_admin_assets( $hook_suffix ) {
        $screen = get_current_screen();
        if ( ! $screen ) {
            return;
        }

        $is_settings = ( $hook_suffix === 'settings_page_cdfi-settings' );
        $is_category = ( $screen->taxonomy === 'category' );

        if ( ! $is_settings && ! $is_category ) {
            return;
        }

        wp_enqueue_media();
        wp_enqueue_script(
            'cdfi-admin',
            plugins_url( 'assets/admin.js', __FILE__ ),
            array( 'jquery' ),
            '1.0.0',
            true
        );
        wp_enqueue_style(
            'cdfi-admin',
            plugins_url( 'assets/admin.css', __FILE__ ),
            array(),
            '1.0.0'
        );
    }

    public static function render_settings_page() {
        $image_id = absint( get_option( self::OPTION_GLOBAL_IMAGE_ID, 0 ) );
        $image_url = $image_id ? wp_get_attachment_image_url( $image_id, 'medium' ) : '';
        ?>
        <div class="wrap">
            <h1>Default Featured Image</h1>
            <form method="post" action="options.php">
                <?php settings_fields( 'cdfi_settings' ); ?>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row">Global fallback image</th>
                        <td>
                            <div class="cdfi-image-field">
                                <img class="cdfi-preview" src="<?php echo esc_url( $image_url ); ?>" alt="" />
                                <input type="hidden" name="<?php echo esc_attr( self::OPTION_GLOBAL_IMAGE_ID ); ?>" value="<?php echo esc_attr( $image_id ); ?>" />
                                <div class="cdfi-actions">
                                    <button type="button" class="button cdfi-upload-button">Select image</button>
                                    <button type="button" class="button cdfi-remove-button">Remove</button>
                                </div>
                            </div>
                            <p class="description">Used when a post has no featured image and no category fallback applies.</p>
                        </td>
                    </tr>
                </table>
                <?php submit_button(); ?>
            </form>
        </div>
        <?php
    }

    public static function render_category_add_fields() {
        self::render_category_fields( 0, false );
    }

    public static function render_category_edit_fields( $term ) {
        self::render_category_fields( $term->term_id, true );
    }

    private static function render_category_fields( $term_id, $is_edit ) {
        $image_id = $term_id ? absint( get_term_meta( $term_id, self::TERM_META_IMAGE_ID, true ) ) : 0;
        $priority = $term_id ? absint( get_term_meta( $term_id, self::TERM_META_PRIORITY, true ) ) : 0;
        $image_url = $image_id ? wp_get_attachment_image_url( $image_id, 'medium' ) : '';

        if ( $is_edit ) {
            ?>
            <?php wp_nonce_field( 'cdfi_category_meta', 'cdfi_category_meta_nonce' ); ?>
            <tr class="form-field">
                <th scope="row">Default featured image</th>
                <td>
                    <div class="cdfi-image-field">
                        <img class="cdfi-preview" src="<?php echo esc_url( $image_url ); ?>" alt="" />
                        <input type="hidden" name="cdfi_default_image_id" value="<?php echo esc_attr( $image_id ); ?>" />
                        <div class="cdfi-actions">
                            <button type="button" class="button cdfi-upload-button">Select image</button>
                            <button type="button" class="button cdfi-remove-button">Remove</button>
                        </div>
                    </div>
                    <p class="description">Used when a post in this category has no featured image.</p>
                </td>
            </tr>
            <tr class="form-field">
                <th scope="row">Fallback priority</th>
                <td>
                    <input type="number" name="cdfi_priority" value="<?php echo esc_attr( $priority ); ?>" min="0" step="1" />
                    <p class="description">Higher numbers take precedence when a post is in multiple categories.</p>
                </td>
            </tr>
            <?php
        } else {
            ?>
            <?php wp_nonce_field( 'cdfi_category_meta', 'cdfi_category_meta_nonce' ); ?>
            <div class="form-field">
                <label>Default featured image</label>
                <div class="cdfi-image-field">
                    <img class="cdfi-preview" src="<?php echo esc_url( $image_url ); ?>" alt="" />
                    <input type="hidden" name="cdfi_default_image_id" value="<?php echo esc_attr( $image_id ); ?>" />
                    <div class="cdfi-actions">
                        <button type="button" class="button cdfi-upload-button">Select image</button>
                        <button type="button" class="button cdfi-remove-button">Remove</button>
                    </div>
                </div>
                <p class="description">Used when a post in this category has no featured image.</p>
            </div>
            <div class="form-field">
                <label>Fallback priority</label>
                <input type="number" name="cdfi_priority" value="<?php echo esc_attr( $priority ); ?>" min="0" step="1" />
                <p class="description">Higher numbers take precedence when a post is in multiple categories.</p>
            </div>
            <?php
        }
    }

    public static function save_category_meta( $term_id ) {
        if ( ! current_user_can( 'manage_categories' ) ) {
            return;
        }

        if ( ! isset( $_POST['cdfi_category_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['cdfi_category_meta_nonce'] ) ), 'cdfi_category_meta' ) ) {
            return;
        }

        if ( isset( $_POST['cdfi_default_image_id'] ) ) {
            update_term_meta( $term_id, self::TERM_META_IMAGE_ID, absint( wp_unslash( $_POST['cdfi_default_image_id'] ) ) );
        }

        if ( isset( $_POST['cdfi_priority'] ) ) {
            update_term_meta( $term_id, self::TERM_META_PRIORITY, absint( wp_unslash( $_POST['cdfi_priority'] ) ) );
        }
    }

    public static function filter_post_thumbnail_id( $thumbnail_id, $post_id, $size = null ) {
        if ( $thumbnail_id ) {
            return $thumbnail_id;
        }

        $post = get_post( $post_id );
        if ( ! $post ) {
            return $thumbnail_id;
        }

        $supported_types = apply_filters( 'cdfi_supported_post_types', array( 'post' ) );
        if ( ! in_array( $post->post_type, $supported_types, true ) ) {
            return $thumbnail_id;
        }

        $terms = get_the_terms( $post_id, 'category' );
        $selected_image_id = 0;
        $selected_priority = null;
        $selected_term_id = null;

        if ( $terms && ! is_wp_error( $terms ) ) {
            foreach ( $terms as $term ) {
                $image_id = absint( get_term_meta( $term->term_id, self::TERM_META_IMAGE_ID, true ) );
                if ( ! $image_id ) {
                    continue;
                }

                $priority = absint( get_term_meta( $term->term_id, self::TERM_META_PRIORITY, true ) );
                if ( $selected_priority === null || $priority > $selected_priority || ( $priority === $selected_priority && $term->term_id < $selected_term_id ) ) {
                    $selected_priority = $priority;
                    $selected_image_id = $image_id;
                    $selected_term_id = $term->term_id;
                }
            }
        }

        if ( $selected_image_id ) {
            return $selected_image_id;
        }

        $global_image_id = absint( get_option( self::OPTION_GLOBAL_IMAGE_ID, 0 ) );
        if ( $global_image_id ) {
            return $global_image_id;
        }

        return $thumbnail_id;
    }
}

CDFI_Plugin::init();
