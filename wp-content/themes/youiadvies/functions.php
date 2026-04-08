<?php
if (!defined('ABSPATH')) exit;

// Theme setup
add_action('after_setup_theme', function() {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('html5', ['search-form', 'comment-form', 'gallery', 'caption']);
    add_theme_support('custom-logo');

    register_nav_menus(['primary' => 'Primair menu']);
});

// Enqueue styles
add_action('wp_enqueue_scripts', function() {
    wp_enqueue_style(
        'youiadvies-style',
        get_stylesheet_uri(),
        [],
        '1.0'
    );
});

// Handle contact form submission
add_action('admin_post_youi_contact',        'youi_handle_contact');
add_action('admin_post_nopriv_youi_contact', 'youi_handle_contact');

function youi_handle_contact() {
    if (!isset($_POST['youi_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['youi_nonce'])), 'youi_contact_form')) {
        wp_die('Ongeldige aanvraag.');
    }

    $naam       = sanitize_text_field($_POST['naam'] ?? '');
    $achternaam = sanitize_text_field($_POST['achternaam'] ?? '');
    $email      = sanitize_email($_POST['email'] ?? '');
    $telefoon   = sanitize_text_field($_POST['telefoon'] ?? '');
    $dienst     = sanitize_text_field($_POST['dienst'] ?? '');
    $bericht    = sanitize_textarea_field($_POST['bericht'] ?? '');

    if (empty($naam) || empty($email) || !is_email($email)) {
        wp_safe_redirect(add_query_arg('contact', 'error', wp_get_referer()));
        exit;
    }

    $to      = get_option('admin_email');
    $subject = 'Nieuw contactformulier: ' . $naam . ' ' . $achternaam;
    $body    = "Naam: {$naam} {$achternaam}\n"
             . "E-mail: {$email}\n"
             . "Telefoon: {$telefoon}\n"
             . "Dienst: {$dienst}\n\n"
             . "Bericht:\n{$bericht}";

    $headers = [
        'Content-Type: text/plain; charset=UTF-8',
        'Reply-To: ' . $naam . ' ' . $achternaam . ' <' . $email . '>',
    ];

    wp_mail($to, $subject, $body, $headers);

    wp_safe_redirect(add_query_arg('contact', 'success', wp_get_referer()));
    exit;
}
