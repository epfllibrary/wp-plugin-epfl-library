<?php
/**
 * Plugin Name: EPFL Library Plugins
 * Description:
 *   1) Automatically inserts a BEAST search bar on Library pages.
 *   2) Automatically inserts an Infoscience search bar on Infoscience pages.
 * Version: 3.0
 * Author: Sylvain VUILLEUMIER
 * Author URI: https://people.epfl.ch/sylvain.vuilleumier
 * License: GPL-3.0-only
 * License URI: https://www.gnu.org/licenses/gpl-3.0.html
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License version 3 only,
 * as published by the Free Software Foundation.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
 * See the GNU General Public License version 3 for more details.
 *
 * ------------------------------------------------------------
 * Architecture (simple)
 * ------------------------------------------------------------
 * - PHP (this file): generates the HTML and decides whether the
 *   search bar should appear on the page.
 * - JS (assets/searchbars.js): handles DOM placement and form
 *   redirections on submit.
 */

// Security: prevent direct access to the file.
defined('ABSPATH') || exit;

/**
 * Plugin constants (maintenance).
 */
define('EPFL_LIBRARY_PLUGINS_VERSION', '3.0');

// Post meta used to hide the search bar.
// "hide_beastbox" = legacy name (backward compatibility)
// "hide_searchbar" = recommended name
define('EPFL_LIBRARY_PLUGINS_META_HIDE', 'hide_beastbox');
define('EPFL_LIBRARY_PLUGINS_META_HIDE_NEW', 'hide_searchbar');

// Determine current language.
// Uses Polylang if available, otherwise defaults to "fr".
function epfl_library_plugins_current_lang(): string {
    return function_exists('pll_current_language') ? (string) pll_current_language() : 'fr';
}

/**
 * Indicates whether the search bar should be hidden.
 *
 * Compatibility:
 * - hide_beastbox  → legacy name (historical)
 * - hide_searchbar → recommended name
 */
function epfl_library_plugins_is_hidden(int $post_id): bool {

    // Legacy meta (backward compatibility)
    $hide_old = get_post_meta($post_id, EPFL_LIBRARY_PLUGINS_META_HIDE, true);

    // New recommended meta
    $hide_new = get_post_meta($post_id, EPFL_LIBRARY_PLUGINS_META_HIDE_NEW, true);

    // If either meta is set → hide the search bar
    return !empty($hide_old) || !empty($hide_new);
}

/**
 * Load assets (CSS/JS) only on the frontend and only
 * when the search bar is expected to be displayed.
 */
function epfl_library_plugins_enqueue_assets(): void {
    // Do nothing in admin or feeds.
    if (is_admin() || is_feed()) {
        return;
    }

    $post_id = (int) get_queried_object_id();
    if ($post_id <= 0) {
        return;
    }

    // If the "hide_beastbox" meta is present, the search bar is not displayed
    // → therefore assets are not loaded.
    if (epfl_library_plugins_is_hidden($post_id)) {
        return;
    }

    $base_url = plugin_dir_url(__FILE__);

    wp_enqueue_style(
        'epfl-library-searchbars',
        $base_url . 'assets/searchbars.css',
        array(),
        EPFL_LIBRARY_PLUGINS_VERSION
    );

    wp_enqueue_script(
        'epfl-library-beastbox',
        $base_url . 'assets/searchbars.js',
        array('jquery'),
        EPFL_LIBRARY_PLUGINS_VERSION,
        true
    );
}
add_action('wp_enqueue_scripts', 'epfl_library_plugins_enqueue_assets');

/**
 * IMPORTANT NOTE (clarity):
 *
 * The final placement of the search bar is NOT handled in PHP.
 *
 * → The HTML is injected into the WordPress content by this PHP plugin.
 * → The actual placement in the page (e.g., before .hero, otherwise before .entry-title)
 *   is handled on the frontend by assets/searchbars.js (jQuery).
 *
 * This avoids tight coupling with the WordPress theme in PHP.
 */

/**
 * Returns the HTML for the BEAST search bar.
 */
function epfl_library_plugins_beastbox_html(string $lang): string {
    // Default French texts.
    $trad = array(
        'search_barcontent'       => 'Chercher dans le catalogue BEAST',
        'lang'                    => 'fr',
        'inscrire_message'        => 'Inscription',
        'inscrire_url'            => 'https://go.epfl.ch/inscrire',
        'compte_lecteur_message'  => 'Mon compte',
        'compte_lecteur_url'      => 'https://go.epfl.ch/beast-compte',
    );

    // English variant.
    if ($lang === 'en') {
        $trad = array(
            'search_barcontent'       => 'Search in the BEAST catalog',
            'lang'                    => 'en',
            'inscrire_message'        => 'Registration',
            'inscrire_url'            => 'https://go.epfl.ch/registration',
            'compte_lecteur_message'  => 'My account',
            'compte_lecteur_url'      => 'https://go.epfl.ch/beast-account',
        );
    }

    // Escaping.
    $lang_attr   = esc_attr($trad['lang']);
    $placeholder = esc_attr($trad['search_barcontent']);

    $inscrire_url     = esc_url($trad['inscrire_url']);
    $inscrire_message = esc_html($trad['inscrire_message']);

    $compte_url     = esc_url($trad['compte_lecteur_url']);
    $compte_message = esc_html($trad['compte_lecteur_message']);

	// HTML (heredoc syntax for readability).
    $html = <<<HTML
<div class="container rounded-sm mb-5" id="searchbar" data-lang="{$lang_attr}">
  <div class="epfl-searchbar-inner">
    <form name="beast" method="get" action="">
      <div class="form-row align-items-center">
        <div class="col-12 col-lg-8">
          <div class="epfl-input-group">
            <label class="sr-only" for="querytext">Search</label>
            <input
              type="text"
              class="epfl-input"
              id="querytext"
              name="querytext"
              placeholder="{$placeholder}"
              aria-label="{$placeholder}"
            />
            <button type="submit" class="epfl-search-button" aria-label="Search">
              <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <path d="M21 21l-4.3-4.3m1.8-5.2a7 7 0 11-14 0 7 7 0 0114 0z"
                      stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/>
              </svg>
            </button>
          </div>
        </div>

        <div class="col-12 col-lg-4">
          <div class="epfl-links">
            <a href="{$inscrire_url}">{$inscrire_message}</a>
            <a href="{$compte_url}">{$compte_message}</a>
          </div>
        </div>
      </div>
    </form>
  </div>
</div>
HTML;

    /*
     * Lien "Nouveautés" (désactivé volontairement)
     * FR: <a href="https://go.epfl.ch/acquisitions">Nouveautés</a>
     * EN: <a href="https://go.epfl.ch/new-acquisitions">New acquisitions</a>
     */

    return $html;
}

/**
 * Returns the HTML for the Infoscience search bar.
 */
function epfl_library_plugins_infosciencebox_html(string $lang): string {
    // Textes FR par défaut.
    $trad = array(
        'search_barcontent' => 'Rechercher sur Infoscience',
        'lang'              => 'fr',
        'aide_message'      => 'Aide',
        'aide_url'          => 'https://go.epfl.ch/aide-infoscience',
        'config_researchoutputs_label' => 'Travaux académiques',
        'config_orgunit_label'         => 'Unités EPFL',
        'config_person_label'          => 'Membres EPFL ',
    );

    // English variant.
    if ($lang === 'en') {
        $trad = array(
            'search_barcontent' => 'Search on Infoscience',
            'lang'              => 'en',
            'aide_message'      => 'Help',
            'aide_url'          => 'https://go.epfl.ch/help-infoscience',
            'config_researchoutputs_label' => 'Scholarly Works',
            'config_orgunit_label'         => 'EPFL Units',
            'config_person_label'          => 'EPFL people',
        );
    }

    // Escaping.
    $lang_attr   = esc_attr($trad['lang']);
    $placeholder = esc_attr($trad['search_barcontent']);
    $aide_url    = esc_url($trad['aide_url']);
    $aide_msg    = esc_html($trad['aide_message']);
    $config_researchoutputs_label = esc_html($trad['config_researchoutputs_label']);
    $config_person_label          = esc_html($trad['config_person_label']);
    $config_orgunit_label         = esc_html($trad['config_orgunit_label']);

    return <<<HTML
<div class="container rounded-sm mb-5" id="infosciencebar" data-lang="{$lang_attr}">
  <div class="epfl-searchbar-inner">
    <form name="infoscience" method="get" action="">
      <div class="form-row align-items-center">
        <div class="col-sm-12 col-md-11 col-lg-11">
          <div class="epfl-input-group">
            <label class="sr-only" for="infoscience_querytext">Search</label>
            <input
              type="text"
              class="epfl-input"
              id="infoscience_querytext"
              name="query"
              placeholder="{$placeholder}"
              aria-label="{$placeholder}"
            />

            <label class="sr-only" for="infoscience_configuration">Search category</label>
            <select id="infoscience_configuration" class="epfl-select" aria-label="Search category">
              <option value="researchoutputs">{$config_researchoutputs_label}</option>
              <option value="person">{$config_person_label}</option>
              <option value="orgunit">{$config_orgunit_label}</option>
            </select>

            <button type="submit" class="epfl-search-button" aria-label="Search">
              <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <path d="M21 21l-4.3-4.3m1.8-5.2a7 7 0 11-14 0 7 7 0 0114 0z"
                      stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/>
              </svg>
            </button>
          </div>
        </div>

        <div class="col-sm-12 col-md-1 col-lg-1">
          <div class="epfl-links">
            <a href="{$aide_url}">{$aide_msg}</a>
          </div>
        </div>
      </div>
    </form>
  </div>
</div>
HTML;
}

/**
 * Appends the search bar at the end of the content.
 * - If the URL contains "infoscience" → add Infoscience search bar.
 * - Otherwise → add BEAST search bar.
 */
function epfl_library_plugins_insert_searchbox(string $content): string {
    if (is_admin() || is_feed()) {
        return $content;
    }

    $post_id = (int) get_the_ID();
    if ($post_id <= 0) {
        return $content;
    }

    if (epfl_library_plugins_is_hidden($post_id)) {
        return $content;
    }

    $lang = epfl_library_plugins_current_lang();

    global $wp;
    $current_path = isset($wp->request) ? (string) $wp->request : '';

    // Main condition. If the URL contains "infoscience" → add Infoscience search bar.
    if (strpos($current_path, 'infoscience') !== false) {
        return $content . epfl_library_plugins_infosciencebox_html($lang);
    }

    // Otherwise → default to BEAST search bar.
    return $content . epfl_library_plugins_beastbox_html($lang);
}
add_filter('the_content', 'epfl_library_plugins_insert_searchbox');
