<?php
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}

class FWR_Elementor_Widget extends \Elementor\Widget_Base {

    public function get_name() {
        return 'form_wa_redirect';
    }

    public function get_title() {
        return esc_html__('WhatsApp Form Redirect', 'form-wa-redirect');
    }

    public function get_icon() {
        return 'eicon-form-horizontal';
    }

    public function get_categories() {
        return ['basic'];
    }

    protected function render() {
        echo do_shortcode('[form_wa_redirect]');
    }

    public function get_script_depends() {
        return [];
    }

    public function get_style_depends() {
        return [];
    }
}