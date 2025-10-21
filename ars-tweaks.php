<?php

/**
 * Plugin Name: ARS TWeaks
 * Description: Customizations for ARS Membership Portal
 * Version: 1.0
 * Author: Allen Shaw (allen@joineryhq.com)
 */
/**
 * Define a "access wp-admin area" capability, and prevent unpermissioned users from accessing wp-admin area.
 */
add_action('init', function () {
  global $wp_roles;

  // Ensure the global roles system is loaded.
  if (empty($wp_roles)) {
    $wp_roles = wp_roles();
  }

  // Define the capability name.
  $cap = 'access_wp_admin';

  // Grant it to administrator role so it appears in Members / User Role Editor.
  $wp_roles->add_cap('administrator', $cap);
});
add_action('admin_init', function () {
  if (is_admin() && !current_user_can('access_wp_admin') && !(defined('DOING_AJAX') && DOING_AJAX)) {
    wp_safe_redirect(home_url());
    exit;
  }
});
add_action( 'wp', function() { 
  // Hide admin bar if user doesn't have 'access_wp_admin'.
  if (!current_user_can('access_wp_admin')) {
    show_admin_bar(false);
  }  
});


add_filter('render_block', function ($content, $block) {
  if ($block['blockName'] !== 'core/navigation-link' || empty($block['attrs']['url'])) {
    return $content;
  }

  $url = $block['attrs']['url'];
  if ($url[0] === '#') {
    return $content; // skip anchors
  }

  // Current request path (e.g. /foo)
  $current_path = wp_parse_url(home_url(add_query_arg([], $GLOBALS['wp']->request)), PHP_URL_PATH);
  $current_path = untrailingslashit($current_path ?: '/');

  // Target path (handles absolute or site-relative links)
  $target_url = ($url[0] === '/') ? home_url($url) : $url;
  $target_path = wp_parse_url($target_url, PHP_URL_PATH);
  $target_path = untrailingslashit($target_path ?: '/');

  if ($current_path === $target_path) {
    $p = new WP_HTML_Tag_Processor($content);
    if ($p->next_tag('a')) {
      $p->add_class('is-active');
    }
    $content = $p->get_updated_html();
  }
  return $content;
}, 10, 2);

wp_enqueue_style(
  'ars-tweaks-css',
  plugin_dir_url(__FILE__) . 'style.css',
  [],
  filemtime(plugin_dir_path(__FILE__) . 'style.css')
);

add_filter('render_block', function ($block_content, $block) {
  if ($block['blockName'] === 'core/navigation-link' && $block['attrs']['url'] === '#ars-logout') {
    $logout = esc_url(wp_logout_url(home_url()));
    $block_content = str_replace('#ars-logout', $logout, $block_content);
  }
  return $block_content;
}, 10, 2);

add_action('wp_enqueue_scripts', function () {
  wp_add_inline_script(
    'jquery-core',
    "
        jQuery(function($){
            $('.ars-clickable-group').each(function(){
                var groupdiv = $(this);
                var href=groupdiv.find('a:first').attr('href');
                groupdiv.prepend('<a class=ars-clickable-group-link href=' + href + '>');
                  return;
                if (href) {
                    groupdiv.css('cursor','pointer');
                    groupdiv.on('click', function(e){
                        if(!$(e.target).is('a, button, input, .no-link')) {
                            window.location = href;
                        }
                    });
                }
            });
        });
        "
  );
});

