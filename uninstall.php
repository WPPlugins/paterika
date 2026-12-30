<?php
/**
 * Delete site preferences and document overrides on uninstall.
 *
 * @package Paterika
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;
delete_option( 'paterika_options' );
delete_post_meta_by_key( '_paterika_mode' );
