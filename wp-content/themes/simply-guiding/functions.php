<?php
if (!defined('ABSPATH')) exit;

function sg_enqueue_assets() {
    // Versionsnummer = filens indhold (md5). Så får en halvt uploadet fil (midt i et deploy) aldrig samme adresse
    // som den færdige fil, og en browser kan ikke blive hængende i en ødelagt version i sin cache.
    $style_path = get_stylesheet_directory() . '/style.css';
    $script_path = get_template_directory() . '/script.js';
    $v = function ($f) { return file_exists($f) ? substr(md5_file($f), 0, 10) : '1.0'; };
    wp_enqueue_style('simply-guiding-style', get_stylesheet_uri(), [], $v($style_path));
    wp_enqueue_script('simply-guiding-script', get_template_directory_uri() . '/script.js', [], $v($script_path), true);
}
add_action('wp_enqueue_scripts', 'sg_enqueue_assets');

function sg_theme_setup() {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
}
add_action('after_setup_theme', 'sg_theme_setup');

// Undersider med egen skabelon (page-<slug>.php) skal findes i WordPress. Oprettes én gang med samme adresse som på det gamle site.
add_action('init', function () {
    $pages = ['saadan-arbejder-vi' => 'Sådan arbejder vi', 'projekter' => 'Projekter', 'indsatser' => 'Indsatser', 'loesninger' => 'Løsninger', 'om-os' => 'Om os', 'kontakt' => 'Kontakt', 'tak' => 'Tak', 'hvad-er-ips' => 'Hvad er IPS?', 'grundkursus-i-ips' => 'Grundkursus i IPS', 'ips-konsulentuddannelse' => 'IPS-konsulentuddannelse', 'cases' => 'Cases', 'cookies-og-privatlivspolitik' => 'Cookies og privatlivspolitik', 'blog' => 'Blog', 'postkort-2026' => 'Postkort 2026', 'omraade' => 'Områder', 'academy' => 'Academy'];
    $done = (array) get_option('sg_pages_created', []);
    if (get_option('sg_page_saadan_created')) $done['saadan-arbejder-vi'] = 1;
    foreach ($pages as $slug => $title) {
        if (!empty($done[$slug])) continue;
        if (!get_page_by_path($slug)) {
            wp_insert_post(['post_type' => 'page', 'post_status' => 'publish', 'post_title' => $title, 'post_name' => $slug]);
        }
        $done[$slug] = 1;
    }
    update_option('sg_pages_created', $done);
});

/*
 * Nyhedsbrev → Mailchimp via pluginnet "MC4WP: Mailchimp for WordPress" (samme som på det gamle site).
 * Vores egen formular (#sgSignup) sender felterne EMAIL og FNAME med det første MC4WP-formular-id,
 * så pluginnet tilmelder til den liste, der er valgt i pluginnets formular. Uden pluginnet sendes intet.
 */
function sg_mc4wp_form_id() {
    if (!function_exists('mc4wp_get_forms')) return 0;
    $forms = mc4wp_get_forms(['numberposts' => 1]);
    return $forms ? (int) $forms[0]->ID : 0;
}
function sg_signup_fields() {
    $id = sg_mc4wp_form_id();
    if (!$id) return;
    printf('<input type="hidden" name="_mc4wp_form_id" value="%d"><input type="hidden" name="_mc4wp_form_element_id" value="sgSignup"><input type="hidden" name="_mc4wp_timestamp" value="%d">', $id, time());
    echo '<label style="display:none !important">Udfyld ikke dette felt: <input type="text" name="_mc4wp_honeypot" value="" tabindex="-1" autocomplete="off"></label>';
}
function sg_signup_response() {
    $id = sg_mc4wp_form_id();
    if (!$id || !function_exists('mc4wp_get_form')) return '';
    try { $form = mc4wp_get_form($id); } catch (Exception $e) { return ''; }
    return trim(wp_strip_all_tags($form->get_response_html('sgSignup')));
}

/* Tabel som responsivt gitter: første række er overskrifter; på mobil vises hver række som et kort med etiketter. */
function sg_table($rows) {
    $head = array_shift($rows);
    echo '<div class="sg-table" role="table"><div class="sg-table__row sg-table__head" role="row">';
    foreach ($head as $h) echo '<span role="columnheader">' . esc_html($h) . '</span>';
    echo '</div>';
    foreach ($rows as $r) {
        echo '<div class="sg-table__row" role="row">';
        foreach ($r as $i => $cell) {
            if ($i === 0 && strpos($cell, ':') !== false) {
                list($t, $sub) = array_map('trim', explode(':', $cell, 2));
                echo '<span role="cell" class="sg-table__name"><b>' . esc_html($t) . ':</b> ' . esc_html($sub) . '</span>';
            } elseif ($i === 0) {
                echo '<span role="cell" class="sg-table__name"><b>' . esc_html($cell) . '</b></span>';
            } else {
                echo '<span role="cell" data-label="' . esc_attr($head[$i]) . '">' . str_replace("\n", '<br><br>', esc_html($cell)) . '</span>';
            }
        }
        echo '</div>';
    }
    echo '</div>';
}

/*
 * Formularer (kontakt + kursustilmelding): sendes til admin-post.php og videre som mail til Simply Guiding.
 * Spam-værn: skjult honeypot-felt + mindst 3 sekunder fra siden blev vist. Efter afsendelse → /tak/.
 */
define('SG_FORM_TO', 'kontakt@simplyguiding.dk');
function sg_form_open($type) {
    echo '<form class="sg-form" method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
    echo '<input type="hidden" name="action" value="sg_form"><input type="hidden" name="sg_type" value="' . esc_attr($type) . '">';
    echo '<input type="hidden" name="sg_t" value="' . time() . '"><input type="hidden" name="sg_from" value="' . esc_url(home_url(add_query_arg([]))) . '">';
    echo '<label class="sg-hp" aria-hidden="true">Udfyld ikke dette felt <input type="text" name="sg_website" tabindex="-1" autocomplete="off"></label>';
}
function sg_form_handle() {
    $back = isset($_POST['sg_from']) ? esc_url_raw(wp_unslash($_POST['sg_from'])) : home_url('/');
    $spam = !empty($_POST['sg_website']) || (time() - (int) ($_POST['sg_t'] ?? 0)) < 3;
    $type = sanitize_key($_POST['sg_type'] ?? 'kontakt');
    $labels = [
        'navn' => 'Navn', 'lokation' => 'Lokation', 'email' => 'E-mail', 'telefon' => 'Telefon', 'besked' => 'Besked',
        'organisation' => 'Organisation / Arbejdssted', 'stilling' => 'Nuværende stilling', 'deltagertype' => 'Deltagertype',
        'dato' => 'Kursusdato', 'cvr' => 'CVR-nummer', 'ean' => 'EAN-nummer', 'reference' => 'Fakturareference',
        'selvbetaler' => 'Selvbetaler (faktura via mail)', 'betingelser' => 'Accepterer handelsbetingelser',
    ];
    $email = sanitize_email(wp_unslash($_POST['email'] ?? ''));
    if ($spam || !is_email($email) || empty($_POST['navn'])) {
        wp_safe_redirect(add_query_arg('sg_fejl', '1', $back) . '#formular'); exit;
    }
    $lines = [];
    foreach ($labels as $k => $label) {
        if (!isset($_POST[$k]) || $_POST[$k] === '') continue;
        $v = is_array($_POST[$k]) ? implode(', ', array_map('sanitize_text_field', wp_unslash($_POST[$k]))) : sanitize_textarea_field(wp_unslash($_POST[$k]));
        $lines[] = $label . ': ' . $v;
    }
    $subject = $type === 'grundkursus' ? 'Ny tilmelding til: Grundkursus i IPS' : 'Ny henvendelse fra Simplyguiding.dk'; // samme emner som Ninja Forms på det gamle site
    // Test af fejl-advarslen: står TESTFEJL-SG i beskeden, sendes ingen mail, og henvendelsen markeres som ikke sendt.
    $sent = strpos((string) ($_POST['besked'] ?? ''), 'TESTFEJL-SG') !== false ? false : wp_mail(SG_FORM_TO, $subject, sg_form_source($back) . "\n\n" . implode("\n", $lines) . "\n\nSendt fra: " . $back, ['Reply-To: ' . $email, 'Bcc: frederikbaastrup@gmail.com' /* MIDLERTIDIG test af Brevo 16. dec. 2026 – fjernes igen */]);
    sg_save_submission($type, sanitize_text_field(wp_unslash($_POST['navn'])), $email, sanitize_text_field(wp_unslash($_POST['telefon'] ?? '')), $lines, $back, $sent);
    wp_safe_redirect(add_query_arg('fra', rawurlencode(strtok($back, '#')), home_url('/tak/'))); exit;
}
add_action('admin_post_nopriv_sg_form', 'sg_form_handle');
add_action('admin_post_sg_form', 'sg_form_handle');

/* Succeshistorierne ligger under /cases/<slug>/ (som på det gamle site) og bruger alle page-case.php */
add_filter('template_include', function ($t) {
    if (is_page()) {
        $p = get_queried_object();
        if ($p && $p->post_parent && get_post_field('post_name', $p->post_parent) === 'cases') {
            $case = locate_template('page-case.php');
            if ($case) return $case;
        }
    }
    return $t;
});
add_action('init', function () {
    if (get_option('sg_cases_created')) return;
    $parent = get_page_by_path('cases');
    if (!$parent) return; // oprettes først, når /cases/ findes (næste sidevisning)
    foreach (['sannes-historie' => 'Sanne', 'kadans-historie' => 'Kadan', 'sofies-historie' => 'Sofie', 'martins-historie' => 'Martin', 'annas-historie' => 'Anna', 'gunhilds-historie' => 'Gunhild'] as $slug => $title) {
        if (!get_page_by_path('cases/' . $slug)) {
            wp_insert_post(['post_type' => 'page', 'post_status' => 'publish', 'post_title' => $title, 'post_name' => $slug, 'post_parent' => $parent->ID]);
        }
    }
    update_option('sg_cases_created', 1);
}, 20);

/* Nyheder: /blog/ er indlægssiden, og indlæg ligger direkte under roden (/<slug>/) som på det gamle site. Sættes én gang. */
add_action('init', function () {
    if (get_option('sg_reading_set')) return;
    $blog = get_page_by_path('blog');
    if (!$blog) return;
    $front = get_page_by_path('forside');
    if (!$front) { $fid = wp_insert_post(['post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Forside', 'post_name' => 'forside']); } else { $fid = $front->ID; }
    update_option('show_on_front', 'page');
    update_option('page_on_front', $fid);
    update_option('page_for_posts', $blog->ID);
    update_option('permalink_structure', '/%postname%/');
    flush_rewrite_rules(false);
    update_option('sg_reading_set', 1);
}, 30);

/* Indlæg, hvis udvalgte billede ikke kom med i importen, får det samme billede som på det gamle site */
function sg_post_fallback_img($post = null) {
    $map = [
        'uddannelsesprogram-for-kommunale-medarbejdere-der-arbejder-med-ungeloeft-initiativet' => 'uddannelse-integreret.jpg',
        'evaluering-af-ips-ung' => 'ips-match.jpg',
        'unges-stemme-i-eget-liv' => 'loesninger-beskaeftigelse.jpg',
        'recharge-tilpasset-forloeb-for-12-17-aarige-med-sociale-og-psykiske-udfordringer' => 'loesninger-boern-unge.jpg',
        'naar-ips-teamet-faar-professionel-hjaelp-bliver-resultaterne-endnu-bedre' => 'news/naar-ips-teamet.jpg',
        '25-millioner-skal-sikre-at-psykisk-syge-kommer-i-arbejde' => 'ips-hero.jpg',
        'ips-inspireret-mindset-i-aalborg-kommune' => 'blog-aalborg-mindset.jpg',
        'et-nyt-digitalt-staasted-til-simply-guiding' => 'blog-ny-hjemmeside.jpg',
    ];
    $slug = get_post_field('post_name', $post);
    return isset($map[$slug]) ? get_template_directory_uri() . '/assets/' . $map[$slug] : '';
}
/* Rester af WPBakery/Uncode-koder i importerede indlæg fjernes ved visning (teksten bevares) */
add_filter('the_content', function ($c) {
    if (!is_singular('post')) return $c;
    $c = preg_replace('/\[vc_raw_html[^\]]*\].*?\[\/vc_raw_html\]/s', '', $c);
    return preg_replace('/\[\/?(vc_|uncode)[^\]]*\]/', '', $c);
}, 9);

/* Dato på dansk uanset sidens sprogindstilling, fx "29. oktober 2025". */
function sg_date_da($post = null) {
    $ts = get_post_time('U', false, $post);
    $m = ['januar','februar','marts','april','maj','juni','juli','august','september','oktober','november','december'];
    return date_i18n('j', $ts) . '. ' . $m[(int) date_i18n('n', $ts) - 1] . ' ' . date_i18n('Y', $ts);
}

/* Gamle adresser, der skal til forsiden (301) */
add_action('template_redirect', function () {
    $path = trim((string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
    if (in_array($path, ['postkort-26', 'postkort-2026'], true)) {
        wp_redirect(home_url('/'), 301);
        exit;
    }
}, 1);


/* Grønt flueben (check123.svg) og liste med flueben */
function sg_check_svg() {
    return '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M22 11.0857V12.0057C21.9988 14.1621 21.3005 16.2604 20.0093 17.9875C18.7182 19.7147 16.9033 20.9782 14.8354 21.5896C12.7674 22.201 10.5573 22.1276 8.53447 21.3803C6.51168 20.633 4.78465 19.2518 3.61096 17.4428C2.43727 15.6338 1.87979 13.4938 2.02168 11.342C2.16356 9.19029 2.99721 7.14205 4.39828 5.5028C5.79935 3.86354 7.69279 2.72111 9.79619 2.24587C11.8996 1.77063 14.1003 1.98806 16.07 2.86572M22 4L12 14.01L9 11.01" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
}
function sg_checks($items, $class = 'sg-checks') {
    echo '<ul class="' . esc_attr($class) . '">';
    foreach ($items as $i) echo '<li>' . sg_check_svg() . '<span>' . esc_html($i) . '</span></li>';
    echo '</ul>';
}

/* Holdet: bruges på Om os og områdesiderne */
function sg_team_members($set = 'default') {
    $lars = ['team-lars.jpg', 'Lars Olaf Nielsen', 'Direktør', '+4551905606', '51 90 56 06', 'lars@simplyguiding.dk'];
    $marlene = ['team-marlene.jpg', 'Marlene Mohn Ishøi', 'Driftsdirektør', '+4551909603', '51 90 96 03', 'marlene@simplyguiding.dk'];
    $tania = ['team-tania.jpg', 'Tania Cortes', 'Økonomiansvarlig', '+4551903726', '51 90 37 26', 'tania@simplyguiding.dk'];
    $bianca = ['team-bianca.jpg', 'Bianca Bandholm Thomsen', 'Fagchef for Academy og Udvikling', '+4552151491', '52 15 14 91', 'bianca@simplyguiding.dk'];
    if ($set === 'academy') return [$lars, $marlene, $bianca]; // Academy og områdesider: Bianca i stedet for Tania (7. dec. 2026)
    if ($set === 'all') { // Om os: hele holdet (16. dec. 2026). Uden telefon/mail = kun navn og titel.
        $c = function ($img, $name, $role) { return [$img, $name, $role, '', '', '']; };
        return [$lars, $marlene, $bianca, $tania,
            $c('team-august.jpg', 'August Bagge Petterson', 'IPS-konsulent'),
            $c('team-dorthe.jpg', 'Dorthe Pedersen', 'IPS-konsulent'),
            $c('team-eva.jpg', 'Eva Wearne', 'IPS/SE-konsulent og fidelity reviewer'),
            $c('team-celine.jpg', 'Celine Viuff Bang', 'IPS-konsulent'),
            $c('', 'Morten Kelum', 'IPS Ung-konsulent'), // billede mangler
            $c('team-monika.jpg', 'Monika Parlar', 'IPS Ung-konsulent'),
            $c('team-helle-s.jpg', 'Helle Storm', 'IPS-konsulent og faglig konsulent, pension og forsikring'),
            $c('team-helle-j.jpg', 'Helle Johansen', 'IPS-konsulent og fidelity reviewer'),
            $c('team-siri.jpg', 'Siri', 'Ungekonsulent og familiebehandler'),
        ];
    }
    return [$lars, $marlene, $bianca, $tania]; // Bianca med (14. dec. 2026)
}

/* Små linjeikoner til punkter og kort */
function sg_icon($name) {
    $p = [
        'pin'    => '<path d="M12 21s-6.5-5.6-6.5-11a6.5 6.5 0 0 1 13 0c0 5.4-6.5 11-6.5 11z"/><circle cx="12" cy="10" r="2.4"/>',
        'globe'  => '<circle cx="12" cy="12" r="8.5"/><path d="M3.5 12h17M12 3.5c2.4 2.6 3.6 5.4 3.6 8.5s-1.2 5.9-3.6 8.5c-2.4-2.6-3.6-5.4-3.6-8.5s1.2-5.9 3.6-8.5z"/>',
        'anchor' => '<circle cx="12" cy="5" r="2"/><path d="M12 7v14M7 11h10M4.5 14a7.5 7.5 0 0 0 15 0"/>',
        'arrow'  => '<path d="M4 12h15M13 6l6 6-6 6"/>',
        'people' => '<circle cx="9" cy="8" r="3"/><path d="M3.5 19a5.5 5.5 0 0 1 11 0"/><circle cx="17" cy="9" r="2.3"/><path d="M15.5 14.2A4.5 4.5 0 0 1 21 18.5"/>',
        'spark'  => '<path d="M12 3v4M12 17v4M3 12h4M17 12h4M6 6l2.5 2.5M15.5 15.5 18 18M6 18l2.5-2.5M15.5 8.5 18 6"/>',
        'shield' => '<path d="M12 3 4.5 6v5.5c0 4.6 3.2 8.3 7.5 9.5 4.3-1.2 7.5-4.9 7.5-9.5V6z"/><path d="m9 12 2 2 4-4"/>',
        'heart'  => '<path d="M12 20s-7.5-4.6-7.5-10A4.3 4.3 0 0 1 12 7.4 4.3 4.3 0 0 1 19.5 10c0 5.4-7.5 10-7.5 10z"/>',
        'book'   => '<path d="M4 5.5A1.5 1.5 0 0 1 5.5 4H11v15H5.5A1.5 1.5 0 0 1 4 17.5zM20 5.5A1.5 1.5 0 0 0 18.5 4H13v15h5.5a1.5 1.5 0 0 0 1.5-1.5z"/>',
        'bolt'   => '<path d="M13 3 5 13.5h6L10 21l8-10.5h-6z"/>',
        'user'   => '<circle cx="12" cy="8" r="3.5"/><path d="M5 20a7 7 0 0 1 14 0"/>',
        'puzzle' => '<path d="m12 3 8.5 4.5L12 12 3.5 7.5z"/><path d="m3.5 12 8.5 4.5 8.5-4.5M3.5 16.5 12 21l8.5-4.5"/>',
        'bookopen' => '<path d="M12 6.5C10.3 5.2 7.8 4.5 4 4.5v13c3.8 0 6.3.7 8 2 1.7-1.3 4.2-2 8-2v-13c-3.8 0-6.3.7-8 2z"/><path d="M12 6.5v13"/>',
        'briefcase' => '<rect x="3" y="7" width="18" height="13" rx="2"/><path d="M9 7V5.5A1.5 1.5 0 0 1 10.5 4h3A1.5 1.5 0 0 1 15 5.5V7M3 12.5h18M10.5 12.5v1.5h3v-1.5"/>',
        'phone'  => '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2"/>',
        'mail'   => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
        'building' => '<path d="M4 21V5a1 1 0 0 1 1-1h9a1 1 0 0 1 1 1v16M15 9h4a1 1 0 0 1 1 1v11M3 21h18M8 8h3M8 12h3M8 16h3"/>',
        'map'    => '<path d="M9 4 3.5 6v14L9 18l6 2 5.5-2V4L15 6z"/><path d="M9 4v14M15 6v14"/>',
        'clock'  => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'card'   => '<rect x="3" y="5.5" width="18" height="13" rx="2"/><path d="M3 10h18M7 15h3"/>',
        'tag'    => '<path d="M3.5 12.5V4.5a1 1 0 0 1 1-1h8l8 8-9 9-8-8z"/><circle cx="8.5" cy="8.5" r="1.5"/>',
        'calendar' => '<rect x="3.5" y="5" width="17" height="15" rx="2"/><path d="M3.5 10h17M8 3v4M16 3v4M9 15l2 2 4-4"/>',
        'unlock' => '<rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7.5a4 4 0 0 1 7.6-1.7"/><path d="M12 15v2"/>',
        'family' => '<circle cx="8.5" cy="6.5" r="2.5"/><path d="M4 20v-5a4.5 4.5 0 0 1 9 0"/><circle cx="16.5" cy="11" r="1.8"/><path d="M13.5 20v-2.6a3 3 0 0 1 6 0V20"/>',
        'steps'  => '<path d="M3 20h5v-5h5v-5h5V5h3"/>',
        'handshake' => '<path d="m3 12 4-4 4 2 3-2 3 1 4 3"/><path d="m7 12 3 3a1.4 1.4 0 0 0 2-2M10 15l1.5 1.5a1.4 1.4 0 0 0 2-2M12.5 16.5l.8.8a1.4 1.4 0 0 0 2-2l-2.3-2.3"/>',
    ];
    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($p[$name] ?? $p['arrow']) . '</svg>';
}

/* Områdesider: /omraade/<slug>/ bruger omraade-side.php med indhold fra content/omraade/<slug>.php. /omraade/ selv viderestilles til Løsninger. */
add_filter('template_include', function ($t) {
    if (is_page()) {
        $p = get_queried_object();
        if ($p && $p->post_parent && get_post_field('post_name', $p->post_parent) === 'omraade') {
            $f = locate_template('omraade-side.php');
            if ($f) return $f;
        }
    }
    return $t;
});
add_action('template_redirect', function () {
    if (is_page('omraade')) { wp_redirect(home_url('/loesninger/'), 301); exit; }
    if (is_page('projekter')) { wp_redirect(home_url('/indsatser/'), 301); exit; } /* Projekter skjult 27. nov. 2026 */
});
add_action('init', function () {
    if (get_option('sg_omraade_created')) return;
    $parent = get_page_by_path('omraade');
    if (!$parent) return;
    foreach (['jobcentre' => 'Jobcentre', 'boern-unge-familier' => 'Børn, unge og familier', 'forsikring-pension' => 'Forsikring og pension'] as $slug => $title) {
        if (!get_page_by_path('omraade/' . $slug)) {
            wp_insert_post(['post_type' => 'page', 'post_status' => 'publish', 'post_title' => $title, 'post_name' => $slug, 'post_parent' => $parent->ID]);
        }
    }
    update_option('sg_omraade_created', 1);
}, 20);

/* Tynd, lang pil til tekstlinks */
function sg_arrow() {
    return '<svg class="sg-arrow" viewBox="0 0 28 14" fill="none" stroke="currentColor" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 7h25M20 1.5 26 7l-6 5.5"/></svg>';
}


/*
 * SEO-titler og -beskrivelser (Rank Math) – overført fra det gamle site (WXR-eksport 11. nov. 2026) pr. adresse.
 * Skrives i Rank Maths egne felter én gang (kun hvor feltet er tomt), så de står klar, når Rank Math er aktiveret.
 * Uden Rank Math bruger temaet selv felterne til <title> og meta description.
 */
function sg_seo_map() {
    return [
        'blog' => ['Nyheder | Læs det seneste fra Simply Guiding', 'Læs de seneste nyheder om Simply Guiding her.'],
        'forside' => ['Simply Guiding | Vi matcher mennesker med muligheder', 'Simply Guiding hjælper mennesker, der lever med sociale, psykiske og fysiske udfordringer, tilbage til arbejdslivet. Læs om os her.'],
        'loesninger' => ['Løsninger | Læs mere om vores løsninger – Simply Guiding', 'Simply Guiding tilbyder en række løsninger og indsatser skræddersyet til specifikke målgrupper. Her kan du læse mere om vores løsninger.'],
        'saadan-arbejder-vi' => ['Sådan arbejder vi | Læs om vores metoder her', 'Simply Guidings medarbejdere uddannes og arbejder metodebaseret – fx IPS, Supported Employment og IPS UNG/Supported Education (SEd).'],
        'projekter' => ['Vores projekter | Oversigt over aktuelle projekter', 'Simply Guiding har udviklet en række projekter. På denne side kan du læse mere om vores aktuelle projekter og indsatsområder.'],
        'om-os' => ['Om os | Hvem er Simply Guiding? Se teamet her', 'Hos Simply Guiding sørger vi for, at historien ikke gentager sig. Sammen skaber vi et nyt ståsted i livet for mennesket bag borgeren. Mød holdet her.'],
        'cases/gunhilds-historie' => ['Læs Gunhilds historie her – Simply Guiding', 'Efter flere års kamp med sine psykiske lidelser endte Gunhild i et ressourceforløb, hjalp vi hende på arbejdsmarkedet. Læs mere her.'],
        'cases/ips-inspireret-mindset-i-aalborg-kommune' => ['IPS-inspireret mindset i Aalborg Kommune – Simply Guiding', 'Omkring 140 medarbejdere og ledere i Uddannelseshuset i Aalborg Kommune har været gennem forløbet IPS-inspireret mindset. Læs, hvilket aftryk det har sat.'],
        'cases/aouns-historie' => ['Aouns historie: Ungeindsats med XL Byg Søborg – Simply Guiding', 'Da Aoun startede i XL Byg Søborg, sagde han ikke meget. Butikschef Sune Baltzersen fortæller, hvad forandringen har krævet, og hvad andre arbejdsgivere kan tage med.'],
        'cases' => ['Cases | Se vores cases her – Simply Guiding', 'Er du interesseret i at vide, hvad borgerne siger? Så kan du se et overblik over vores cases her.'],
        'cases/sannes-historie' => ['Læs Sannes historie her – Simply Guiding', 'Læs historien om, hvordan vi med IPS-metoden hjalp Sanne i job, efter hun havde været ledig i mere end syv år.'],
        'cases/kadans-historie' => ['Læs Kadans historie her – Simply Guiding', 'Læs om syriske Kadans vej til job som maler efter 1½ år i Danmark. Kadans IPS integrationskonsulent ved Simply Guiding er en succeshistorie.'],
        'cases/martins-historie' => ['Læs Martins historie her – Simply Guiding', 'Før IPS-forløbet havde Martin på 37 år aldrig været ansat et sted i mere end et par uger ad gangen. Læs hans succeshistorie her.'],
        'cases/annas-historie' => ['Læs Annas historie her – Simply Guiding', 'Efter blot 5 måneders forløb hos Simply Guiding blev 41-årige Anna selvforsørgende. Før var hun ramt af stress. Læs hendes historie her.'],
        'cases/sofies-historie' => ['Læs Sofies historie her – Simply Guiding', 'Læs Sofies fortælling om, hvordan hun udviklede sig fra indlagt på psykiatrisk afdeling til at starte på en uddannelse som jordbrugsteknolog.'],
        'kontakt' => ['Kontakt os | Udfyld formularen her', 'Har du spørgsmål, eller ønsker du at indgå et samarbejde med os? Så er vi klar til at hjælpe dig videre. Du kan også ringe til os på 26 34 44 54.'],
        'cookies-og-privatlivspolitik' => ['', 'Her kan du læse vores privatlivspolitik.'],
        'hvad-er-ips' => ['Hvad er IPS? Læs om IPS-metoden her – Simply Guiding', 'IPS er en beskæftigelsesindsats, der er målrettet mennesker med en psykisk lidelse eller psykisk sårbarhed. Læs mere om IPS her.'],
        'ips-konsulentuddannelse' => ['IPS-uddannelse | Bliv IPS-konsulent | Se indhold her', 'Tag Danmarks mest omfattende IPS-uddannelse og bliv klædt på til at arbejde som IPS-konsulent. Læs mere om vores kurser her.'],
        'indsatser' => ['Indsatser | Se alle vores indsatser her – Simply Guiding', 'Simply Guiding hjælper kommuner og beskæftigelsesaktører med målrettede indsatser og uddannelser, der skaber varig inklusion. Se indsatser.'],
        'grundkursus-i-ips' => ['Grundkursus i IPS – Simply Guiding', 'Et praksisnært grundkursus, der giver dig et solidt og anvendeligt fundament i IPS-metoden. Du bliver klædt på til at omsætte metoden direkte i praksis.'],
        'omraade/jobcentre' => ['Ekstern beskæftigelsesaktør til jobcentre – Simply Guiding', 'Simply Guiding hjælper jobcentre med at skabe et nyt ståsted i livet for borgere i en sårbar situation. Specialister i IPS og Supported Employment.'],
        'omraade/boern-unge-familier' => ['Ekstern aktør for børn, unge og familier – Simply Guiding', 'Simply Guiding hjælper børn, unge og familier tilbage i trivsel, i skole og til et nyt ståsted i livet. Se vores forløb for børn- og familieafdelinger.'],
        'omraade/forsikring-pension' => ['Hjælp til sygemeldte for forsikring og pension – Simply Guiding', 'Simply Guiding hjælper sygemeldte tilbage i arbejde – hurtigt, trygt og med afsæt i den enkeltes situation. For forsikrings- og pensionsselskaber.'],
    ];
}
add_action('init', function () {
    if (get_option('sg_seo_seeded') === '2') return; // 2: nye cases (14. dec. 2026)
    foreach (sg_seo_map() as $path => $m) {
        $p = $path === 'forside' ? get_post((int) get_option('page_on_front')) : get_page_by_path($path);
        if (!$p) continue;
        if ($m[0] !== '' && get_post_meta($p->ID, 'rank_math_title', true) === '') update_post_meta($p->ID, 'rank_math_title', $m[0]);
        if ($m[1] !== '' && get_post_meta($p->ID, 'rank_math_description', true) === '') update_post_meta($p->ID, 'rank_math_description', $m[1]);
    }
    update_option('sg_seo_seeded', '2');
}, 30);
if (!defined('RANK_MATH_VERSION')) {
    add_filter('pre_get_document_title', function ($t) {
        $id = is_front_page() ? (int) get_option('page_on_front') : (is_home() ? (int) get_option('page_for_posts') : (is_singular() ? get_queried_object_id() : 0));
        $v = $id ? get_post_meta($id, 'rank_math_title', true) : '';
        return $v !== '' ? $v : $t;
    }, 20);
    add_action('wp_head', function () {
        $id = is_front_page() ? (int) get_option('page_on_front') : (is_home() ? (int) get_option('page_for_posts') : (is_singular() ? get_queried_object_id() : 0));
        $d = $id ? get_post_meta($id, 'rank_math_description', true) : '';
        if ($d === '' && is_singular('post')) $d = wp_trim_words(get_the_excerpt($id), 28, '…');
        if ($d !== '') echo '<meta name="description" content="' . esc_attr($d) . '">' . "\n";
    }, 1);
}

/* Google Search Console-verifikation (overført fra det gamle site, hvor den lå i GDPR Cookie Compliance) */
add_action('wp_head', function () {
    echo '<meta name="google-site-verification" content="rI9cWHHXule_HqpSp0AMqRU5LfUoHfhlJy_925qK6_A" />' . "\n";
}, 2);

/* Dokument-layout (lodret side med sidebar) – se inc/doc.php */
require_once get_template_directory() . '/inc/doc.php';

/* Forslag i dokument-layout vises på ?ny=1 og skal ikke indekseres */
add_filter('wp_robots', function ($r) { if (isset($_GET['ny'])) { $r['noindex'] = true; $r['nofollow'] = true; } return $r; });
add_filter('rank_math/frontend/robots', function ($r) { if (isset($_GET['ny'])) { $r['index'] = 'noindex'; $r['follow'] = 'nofollow'; } return $r; });

/* Forløb på områdesiderne som kort: mørkegrønt navnefelt + Målgruppe / Indsats (afløser tabellen) */
function sg_forloeb_cards($rows) {
    echo '<ol class="sg-fcards">';
    foreach ($rows as $i => $r) {
        $fmt = function ($t) { return str_replace("\n", '</p><p>', esc_html($t)); };
        echo '<li class="sg-fcard">';
        echo '<div class="sg-fcard__name"><span class="sg-fcard__no">' . sprintf('%02d', $i + 1) . '</span><h3>' . esc_html($r[0]) . '</h3></div>';
        echo '<div class="sg-fcard__col"><p class="sg-fcard__label">' . sg_icon('people') . 'Målgruppe</p><p>' . $fmt($r[1]) . '</p></div>';
        echo '<div class="sg-fcard__col"><p class="sg-fcard__label">' . sg_icon('spark') . 'Indsats</p><p>' . $fmt($r[2]) . '</p></div>';
        echo '</li>';
    }
    echo '</ol>';
}


/* Nyheder: 18 indlæg pr. side på /blog/ og i kategorier/arkiver (17. nov. 2026) */
add_action('pre_get_posts', function ($q) {
    if (!is_admin() && $q->is_main_query() && ($q->is_home() || $q->is_archive())) $q->set('posts_per_page', 18);
});

/* Kommunebåndet: våben + navn for alle kommuner, vi har samarbejdet med (kundens liste 30. nov. 2026; Rebild mangler våben/logo) */
function sg_kommuner() {
    return ['Assens', 'Brøndby', 'Brønderslev', 'Faaborg-Midtfyn', 'Favrskov', 'Faxe', 'Frederiksberg', 'Gladsaxe', 'Halsnæs', 'Hedensted', 'Herlev', 'Herning', 'Hvidovre', 'Hjørring', 'Ikast-Brande', 'Høje-Taastrup', 'Kalundborg', 'Køge', 'Langeland', 'Nordfyn', 'Nyborg', 'Odder', 'Odense', 'Ringkøbing-Skjern', 'Slagelse', 'Stevns', 'Svendborg', 'Sønderborg', 'Thisted', 'Vallensbæk', 'Vejle', 'Varde', 'Ærø', 'Aabenraa', 'Aalborg', 'Randers'];
}
function sg_logo_list($hidden = false) {
    /* Kommunernes officielle logoer, hentet fra deres hjemmesider 30. nov. 2026. Højde pr. logo udligner den visuelle vægt. */
    $u = get_template_directory_uri();
    $logos = [
        ['assens', 'Assens Kommune', 30],
        ['brondby', 'Brøndby Kommune', 32],
        ['bronderslev', 'Brønderslev Kommune', 24],
        ['faaborg-midtfyn', 'Faaborg-Midtfyn Kommune', 42],
        ['favrskov', 'Favrskov Kommune', 31],
        ['faxe', 'Faxe Kommune', 15],
        ['gladsaxe', 'Gladsaxe Kommune', 23],
        ['halsnaes', 'Halsnæs Kommune', 31],
        ['hedensted', 'Hedensted Kommune', 29],
        ['herlev', 'Herlev Kommune', 27],
        ['herning', 'Herning Kommune', 32],
        ['hvidovre', 'Hvidovre Kommune', 31],
        ['hjoerring', 'Hjørring Kommune', 42],
        ['ikast-brande', 'Ikast-Brande Kommune', 28],
        ['hoeje-taastrup', 'Høje-Taastrup Kommune', 29],
        ['kalundborg', 'Kalundborg Kommune', 29],
        ['koege', 'Køge Kommune', 28],
        ['nyborg', 'Nyborg Kommune', 19],
        ['odder', 'Odder Kommune', 34],
        ['odense', 'Odense Kommune', 29],
        ['rebild', 'Rebild Kommune', 30],
        ['ringkoebing-skjern', 'Ringkøbing-Skjern Kommune', 25],
        ['stevns', 'Stevns Kommune', 29],
        ['svendborg', 'Svendborg Kommune', 32],
        ['soenderborg', 'Sønderborg Kommune', 30],
        ['thisted', 'Thisted Kommune', 14],
        ['vallensbaek', 'Vallensbæk Kommune', 24],
        ['vejle', 'Vejle Kommune', 32],
        ['varde', 'Varde Kommune', 29],
        ['aeroe', 'Ærø Kommune', 22],
        ['aabenraa', 'Aabenraa Kommune', 29],
        ['aalborg', 'Aalborg Kommune', 28],
        ['randers', 'Randers Kommune', 19],
    ];
    echo '<ul class="sg-logos__list sg-logos__list--off"' . ($hidden ? ' aria-hidden="true"' : '') . '>';
    $dir = get_template_directory() . '/assets/logos/';
    foreach ($logos as $l) {
        $sz = @getimagesize($dir . $l[0] . '.png');
        $w = $sz ? round($sz[0] * $l[2] / $sz[1]) : 0; // fast bredde, så båndet ikke ændrer længde, mens billederne hentes
        printf('<li><img src="%s/assets/logos/%s.png" alt="%s" width="%d" height="%d" style="height:%dpx;width:%dpx" decoding="async"></li>', esc_url($u), $l[0], $hidden ? '' : esc_attr($l[1]), $w, $l[2], $l[2], $w);
    }
    echo '</ul>';
}


/* Case: IPS-inspireret mindset i Aalborg Kommune (14. dec. 2026). Lå først som nyhed (11. dec.) – indlægget lægges i papirkurven, og den gamle adresse viderestilles. */
add_action('init', function () {
    if (get_option('sg_case_aalborg_mindset')) return;
    $parent = get_page_by_path('cases');
    if (!$parent) return;
    $slug = 'ips-inspireret-mindset-i-aalborg-kommune';
    if (!get_page_by_path('cases/' . $slug)) {
        wp_insert_post(['post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'IPS-inspireret mindset i Aalborg Kommune', 'post_name' => $slug, 'post_parent' => $parent->ID]);
    }
    $old = get_page_by_path($slug, OBJECT, 'post');
    if ($old) wp_trash_post($old->ID);
    update_option('sg_case_aalborg_mindset', 1);
}, 20);
add_action('template_redirect', function () {
    if (trim(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/') === 'ips-inspireret-mindset-i-aalborg-kommune') {
        wp_redirect(home_url('/cases/ips-inspireret-mindset-i-aalborg-kommune/'), 301); exit;
    }
}, 1);

/* Case: Aoun og XL Byg Søborg (14. dec. 2026) */
add_action('init', function () {
    if (get_option('sg_case_aoun')) return;
    $parent = get_page_by_path('cases');
    if (!$parent) return;
    if (!get_page_by_path('cases/aouns-historie')) {
        wp_insert_post(['post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Aoun', 'post_name' => 'aouns-historie', 'post_parent' => $parent->ID]);
    }
    update_option('sg_case_aoun', 1);
}, 20);

/*
 * Henvendelser i kontrolpanelet (14. dec. 2026): hver indsendelse fra sitets formularer gemmes som en privat post,
 * så man under "Henvendelser" kan se, hvem der har skrevet, og om mailen til kontakt@ blev sendt. Slettes automatisk efter 12 måneder (GDPR).
 */
add_action('init', function () {
    register_post_type('sg_henvendelse', [
        'labels' => ['name' => 'Henvendelser', 'singular_name' => 'Henvendelse', 'menu_name' => 'Henvendelser', 'all_items' => 'Alle henvendelser', 'edit_item' => 'Henvendelse', 'search_items' => 'Søg i henvendelser', 'not_found' => 'Ingen henvendelser endnu'],
        'public' => false, 'show_ui' => true, 'show_in_menu' => true, 'show_in_rest' => false, 'exclude_from_search' => true,
        'menu_icon' => 'dashicons-email-alt', 'menu_position' => 25, 'supports' => ['title'],
        'capability_type' => 'page', 'capabilities' => ['create_posts' => 'do_not_allow'], 'map_meta_cap' => true,
    ]);
});
function sg_save_submission($type, $navn, $email, $tlf, $lines, $from, $sent) {
    $forms = ['kontakt' => 'Kontakt', 'grundkursus' => 'Grundkursus i IPS', 'guide' => 'Leadgenerator'];
    $id = wp_insert_post(['post_type' => 'sg_henvendelse', 'post_status' => 'private', 'post_title' => $navn . ' – ' . ($forms[$type] ?? ucfirst($type)), 'post_content' => implode("\n", $lines)]);
    if (!$id || is_wp_error($id)) return;
    foreach (['sg_type' => $forms[$type] ?? $type, 'sg_email' => $email, 'sg_tlf' => $tlf, 'sg_from' => $from, 'sg_sent' => $sent ? 1 : 0] as $k => $v) update_post_meta($id, $k, $v);
}
add_filter('manage_sg_henvendelse_posts_columns', function () {
    return ['cb' => '<input type="checkbox">', 'title' => 'Navn', 'sg_type' => 'Formular', 'sg_email' => 'E-mail', 'sg_tlf' => 'Telefon', 'sg_sent' => 'Mail sendt', 'date' => 'Modtaget'];
});
add_action('manage_sg_henvendelse_posts_custom_column', function ($col, $id) {
    $v = get_post_meta($id, $col, true);
    if ($col === 'sg_email' && $v) echo '<a href="mailto:' . esc_attr($v) . '">' . esc_html($v) . '</a>';
    elseif ($col === 'sg_sent') echo $v ? '✓' : '<strong style="color:#b32d2e">Nej – tjek</strong>';
    else echo esc_html($v);
}, 10, 2);
add_action('add_meta_boxes_sg_henvendelse', function ($post) {
    add_meta_box('sg_henv', 'Indhold', function ($post) {
        $from = get_post_meta($post->ID, 'sg_from', true);
        echo '<pre style="white-space:pre-wrap;font:14px/1.6 -apple-system,system-ui,sans-serif;margin:0">' . esc_html($post->post_content) . '</pre>';
        if ($from) echo '<p>Sendt fra: <a href="' . esc_url($from) . '" target="_blank">' . esc_html($from) . '</a></p>';
        echo '<p>Mail til ' . esc_html(SG_FORM_TO) . ': ' . (get_post_meta($post->ID, 'sg_sent', true) ? 'sendt' : '<strong>ikke sendt</strong>') . '</p>';
    }, 'sg_henvendelse', 'normal', 'high');
});
add_action('sg_purge_submissions', function () {
    foreach (get_posts(['post_type' => 'sg_henvendelse', 'post_status' => 'any', 'numberposts' => 200, 'fields' => 'ids', 'date_query' => [['before' => '12 months ago']]]) as $id) wp_delete_post($id, true);
});
add_action('init', function () { if (!wp_next_scheduled('sg_purge_submissions')) wp_schedule_event(time() + 3600, 'daily', 'sg_purge_submissions'); });
/* Fejlede mails: rødt tal ved "Henvendelser" i menuen og en besked øverst i kontrolpanelet, så ingen henvendelse bliver overset. */
function sg_unsent_count() {
    return count(get_posts(['post_type' => 'sg_henvendelse', 'post_status' => 'any', 'numberposts' => 50, 'fields' => 'ids', 'meta_key' => 'sg_sent', 'meta_value' => '0']));
}
add_action('admin_menu', function () {
    global $menu; $n = sg_unsent_count(); if (!$n) return;
    foreach ($menu as $i => $m) if (($m[2] ?? '') === 'edit.php?post_type=sg_henvendelse') $menu[$i][0] .= ' <span class="awaiting-mod">' . $n . '</span>';
}, 99);
add_action('admin_notices', function () {
    if (!current_user_can('edit_pages') || !($n = sg_unsent_count())) return;
    echo '<div class="notice notice-error"><p><strong>' . $n . ' henvendelse' . ($n > 1 ? 'r' : '') . ' blev ikke sendt som mail.</strong> Indholdet er gemt – se under <a href="' . esc_url(admin_url('edit.php?post_type=sg_henvendelse')) . '">Henvendelser</a> og svar afsenderen direkte.</p></div>';
});
/*
 * Cookie-samtykke (14. dec. 2026). Uden samtykke: Matomo tæller uden cookies (requireCookieConsent), Leadinfo indlæses ikke.
 * "Accepter alle" → Matomo må sætte cookies, og Leadinfo (ønsket af Kristian Frost) indlæses. Valget gemmes 12 mdr. i cookien sg_consent.
 * Link med class "sg-cookie-open" (footer) åbner banneret igen.
 */
add_action('wp_head', function () { ?>
<script>window._paq=window._paq||[];_paq.push(['requireCookieConsent']);
(function(){var c=(document.cookie.match(/(?:^|; )sg_consent=([^;]+)/)||[])[1];window.sgConsent=c||null;
window.sgLoadLeadinfo=function(){if(window.leadinfo)return;(function(l,e,a,d,i,n,f,o){if(!l[i]){l.GlobalLeadinfoNamespace=l.GlobalLeadinfoNamespace||[];l.GlobalLeadinfoNamespace.push(i);l[i]=function(){(l[i].q=l[i].q||[]).push(arguments)};l[i].t=l[i].t||n;l[i].q=l[i].q||[];o=e.createElement(a);f=e.getElementsByTagName(a)[0];o.async=1;o.src=d;f.parentNode.insertBefore(o,f);}}(window,document,'script','https://cdn.leadinfo.net/ping.js','leadinfo','LI-6B06FCE1C7898'));};
<?php if (!is_user_logged_in()) : ?>if(c==='all'||c==='stats'){_paq.push(['rememberCookieConsentGiven']);}if(c==='all'||c==='leadinfo'){window.sgLoadLeadinfo();}<?php endif; ?>})();</script>
<?php }, 0);
add_action('wp_footer', function () { ?>
<div class="sg-cookie" id="sgCookie" role="dialog" aria-labelledby="sgCookieT" hidden>
  <p class="sg-cookie__t" id="sgCookieT">Vi bruger cookies</p>
  <p class="sg-cookie__p">Simply Guiding vil gerne bruge cookies til statistik (Matomo) og til at se, hvilke virksomheder der besøger siden (Leadinfo). De sættes kun, hvis du accepterer, og du kan altid ændre dit valg. <a href="/cookies-og-privatlivspolitik/">Læs mere</a></p>
  <div class="sg-cookie__cats" id="sgCookieCats" hidden>
    <label class="sg-cookie__cat"><input type="checkbox" checked disabled><span><b>Nødvendige</b> Husker dit cookievalg (sg_consent, sg_cid). Altid aktive.</span></label>
    <label class="sg-cookie__cat"><input type="checkbox" name="stats"><span><b>Statistik</b> Matomo på vores egen server – hvilke sider der besøges (_pk_id, _pk_ses).</span></label>
    <label class="sg-cookie__cat"><input type="checkbox" name="leadinfo"><span><b>Virksomhedsbesøg</b> Leadinfo – viser, hvilke virksomheder der besøger siden.</span></label>
  </div>
  <div class="sg-cookie__b"><button type="button" class="sg-btn sg-cookie__btn" data-c="necessary">Afvis</button><button type="button" class="sg-btn sg-cookie__btn" data-c="all">Accepter</button></div>
  <button type="button" class="sg-cookie__more" id="sgCookieMore">Tilpas</button>
</div>
<script>(function(){var b=document.getElementById('sgCookie');if(!b)return;var cats=document.getElementById('sgCookieCats'),more=document.getElementById('sgCookieMore');
function show(){var c=window.sgConsent;cats.querySelector('[name=stats]').checked=(c==='all'||c==='stats');cats.querySelector('[name=leadinfo]').checked=(c==='all'||c==='leadinfo');b.hidden=false;}
function save(v){document.cookie='sg_consent='+v+';path=/;max-age=31536000;SameSite=Lax;Secure';
var id=(document.cookie.match(/(?:^|; )sg_cid=([^;]+)/)||[])[1];if(!id){id=(window.crypto&&crypto.randomUUID)?crypto.randomUUID():String(Date.now())+Math.random().toString(16).slice(2);document.cookie='sg_cid='+id+';path=/;max-age=31536000;SameSite=Lax;Secure';}
try{var fd=new FormData();fd.append('id',id);fd.append('c',v);fd.append('u',location.pathname);navigator.sendBeacon('<?php echo esc_url_raw(rest_url('sg/v1/consent')); ?>',fd);}catch(x){}
window._paq=window._paq||[];if(v==='all'||v==='stats'){_paq.push(['rememberCookieConsentGiven']);}else{_paq.push(['forgetCookieConsentGiven']);}
if(v==='all'||v==='leadinfo'){window.sgLoadLeadinfo&&window.sgLoadLeadinfo();}window.sgConsent=v;b.hidden=true;}
if(!window.sgConsent)show();
more.addEventListener('click',function(){if(cats.hidden){cats.hidden=false;more.textContent='Gem mine valg';}else{var s=cats.querySelector('[name=stats]').checked,l=cats.querySelector('[name=leadinfo]').checked;save(s&&l?'all':s?'stats':l?'leadinfo':'necessary');}});
b.addEventListener('click',function(e){var v=e.target.getAttribute&&e.target.getAttribute('data-c');if(v)save(v);});
document.addEventListener('click',function(e){var a=e.target.closest&&e.target.closest('.sg-cookie-open');if(a){e.preventDefault();cats.hidden=false;more.textContent='Gem mine valg';show();}});})();</script>
<?php });

/*
 * Log over cookie-samtykker (14. dec. 2026) – dokumentation jf. cookiebekendtgørelsen. Gemmer tidspunkt, anonymt samtykke-ID (cookien sg_cid),
 * valg, bannerversion og side. Ingen IP-adresse. Slettes efter 12 måneder. Vises under Værktøjer → Cookie-samtykker.
 */
define('SG_CONSENT_VERSION', '2026-12-14b');
function sg_consent_table() { global $wpdb; return $wpdb->prefix . 'sg_consent'; }
add_action('init', function () {
    if (get_option('sg_consent_db') === '1') return;
    global $wpdb; require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    dbDelta('CREATE TABLE ' . sg_consent_table() . ' (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  ts datetime NOT NULL,
  cid varchar(64) NOT NULL,
  choice varchar(16) NOT NULL,
  version varchar(16) NOT NULL,
  page varchar(190) NOT NULL DEFAULT \'\',
  PRIMARY KEY  (id),
  KEY ts (ts)
) ' . $wpdb->get_charset_collate() . ';');
    update_option('sg_consent_db', '1');
});
add_action('rest_api_init', function () {
    register_rest_route('sg/v1', '/consent', ['methods' => 'POST', 'permission_callback' => '__return_true', 'callback' => function ($r) {
        $choice = $r->get_param('c'); if (!in_array($choice, ['all', 'necessary', 'stats', 'leadinfo'], true)) return new WP_REST_Response(null, 400);
        $cid = substr(preg_replace('/[^a-zA-Z0-9-]/', '', (string) $r->get_param('id')), 0, 64); if ($cid === '') return new WP_REST_Response(null, 400);
        global $wpdb;
        $wpdb->insert(sg_consent_table(), ['ts' => current_time('mysql'), 'cid' => $cid, 'choice' => $choice, 'version' => SG_CONSENT_VERSION, 'page' => substr(sanitize_text_field((string) $r->get_param('u')), 0, 190)]);
        return new WP_REST_Response(null, 204);
    }]);
});
add_action('sg_purge_submissions', function () { global $wpdb; $wpdb->query($wpdb->prepare('DELETE FROM ' . sg_consent_table() . ' WHERE ts < %s', gmdate('Y-m-d H:i:s', strtotime('-12 months')))); });
add_action('admin_menu', function () {
    add_management_page('Cookie-samtykker', 'Cookie-samtykker', 'manage_options', 'sg-consent', function () {
        global $wpdb; $t = sg_consent_table();
        if (isset($_GET['csv']) && check_admin_referer('sg_consent_csv')) {
            // CSV håndteres i admin_init nedenfor
        }
        $tot = $wpdb->get_results("SELECT choice, COUNT(*) n FROM $t WHERE ts >= DATE_SUB(NOW(), INTERVAL 30 DAY) GROUP BY choice", OBJECT_K);
        $rows = $wpdb->get_results("SELECT * FROM $t ORDER BY id DESC LIMIT 100");
        echo '<div class="wrap"><h1>Cookie-samtykker</h1><p>Log over besøgendes valg i cookie-banneret (dokumentation). Der gemmes ingen IP-adresser, og poster slettes automatisk efter 12 måneder. Bannerversion: ' . esc_html(SG_CONSENT_VERSION) . '.</p>';
        echo '<p><strong>Seneste 30 dage:</strong> Accepteret ' . (int) ($tot['all']->n ?? 0) . ' · Afvist ' . (int) ($tot['necessary']->n ?? 0) . '</p>';
        echo '<p><a class="button" href="' . esc_url(wp_nonce_url(admin_url('tools.php?page=sg-consent&sg_csv=1'), 'sg_consent_csv')) . '">Hent hele loggen som CSV</a></p>';
        echo '<table class="widefat striped"><thead><tr><th>Tidspunkt</th><th>Samtykke-ID</th><th>Valg</th><th>Version</th><th>Side</th></tr></thead><tbody>';
        foreach ($rows as $x) echo '<tr><td>' . esc_html($x->ts) . '</td><td><code>' . esc_html($x->cid) . '</code></td><td>' . (['all' => 'Accepteret alle', 'necessary' => 'Afvist', 'stats' => 'Kun statistik', 'leadinfo' => 'Kun Leadinfo'][$x->choice] ?? $x->choice) . '</td><td>' . esc_html($x->version) . '</td><td>' . esc_html($x->page) . '</td></tr>';
        if (!$rows) echo '<tr><td colspan="5">Ingen valg registreret endnu.</td></tr>';
        echo '</tbody></table></div>';
    });
});
add_action('admin_init', function () {
    if (empty($_GET['sg_csv']) || ($_GET['page'] ?? '') !== 'sg-consent' || !current_user_can('manage_options')) return;
    check_admin_referer('sg_consent_csv');
    global $wpdb; $rows = $wpdb->get_results('SELECT ts, cid, choice, version, page FROM ' . sg_consent_table() . ' ORDER BY id', ARRAY_A);
    header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename=cookie-samtykker.csv');
    $o = fopen('php://output', 'w'); fputcsv($o, ['tidspunkt', 'samtykke_id', 'valg', 'version', 'side']); foreach ($rows as $r) fputcsv($o, $r); fclose($o); exit;
});
/* Favicon (14. dec. 2026): det aflange grønne pil-mærke med luft omkring – bevidst. Bruges kun, hvis der ikke er valgt et webstedsikon i WordPress. */
add_action('wp_head', function () {
    if (has_site_icon()) return;
    $i = get_template_directory_uri() . '/assets/icons/';
    echo '<link rel="icon" href="' . esc_url($i . 'favicon.ico?v=3') . '" sizes="any">' . "\n";
    echo '<link rel="icon" type="image/svg+xml" href="' . esc_url($i . 'favicon.svg?v=3') . '">' . "\n";
    echo '<link rel="icon" type="image/png" sizes="32x32" href="' . esc_url($i . 'favicon-32.png?v=3') . '">' . "\n";
    echo '<link rel="icon" type="image/png" sizes="192x192" href="' . esc_url($i . 'icon-192.png?v=3') . '">' . "\n";
    echo '<link rel="apple-touch-icon" href="' . esc_url($i . 'apple-touch-icon.png?v=3') . '">' . "\n";
}, 2);
/* SEO-titler og metabeskrivelser (godkendt af Frederik 14. dec. 2026) – skrives én gang til Rank Math (overskriver). */
add_action('init', function () {
    if (get_option('sg_seo_v3') === '1') return;
    $m = [
        'forside' => ['Simply Guiding – Et nyt ståsted i livet', 'Simply Guiding hjælper mennesker i en sårbar situation tilbage til fællesskabet, til jobbet eller i uddannelse. Læs mere om os her.'],
        'omraade' => ['Vores områder – Find den rette indsats | Simply Guiding', 'Indsatser for jobcentre, børn, unge og familier samt forsikring og pension. Find dit område, og se, hvordan vi kan hjælpe jer.'],
        'omraade/jobcentre' => ['Ekstern aktør for jobcentre – Se indsatserne | Simply Guiding', 'Vi hjælper borgere på alle forsørgelsesgrundlag tættere på job og uddannelse med IPS og Supported Employment. Se, hvordan vi arbejder med jobcentre.'],
        'omraade/boern-unge-familier' => ['Indsatser for børn, unge og familier | Simply Guiding', 'Vi hjælper børn, unge og familier tilbage i trivsel, i skole og til et nyt ståsted i livet. Se vores forløb, og kontakt os for et uforpligtende møde.'],
        'omraade/forsikring-pension' => ['Hjælp til sygemeldte – forsikring og pension | Simply Guiding', 'Vi hjælper sygemeldte tilbage i arbejde – hurtigt, trygt og med afsæt i den enkeltes situation. Læs, hvordan vi samarbejder med forsikrings- og pensionsselskaber.'],
        'loesninger' => ['Løsninger – Se, hvad vi kan hjælpe med | Simply Guiding', 'Beskæftigelses-, unge-, forsikrings- og familieindsatser samt Academy. Se alle vores løsninger, og find den, der passer til jer.'],
        'indsatser' => ['Vores indsatser – Se aktuelle projekter | Simply Guiding', 'Få overblik over Simply Guidings aktuelle indsatser og projekter for kommuner, unge og sygemeldte. Læs mere, og kontakt os.'],
        'saadan-arbejder-vi' => ['Sådan arbejder vi – IPS og Supported Employment | Simply Guiding', 'Vi arbejder metodebaseret med IPS, Supported Employment og IPS UNG. Læs, hvordan vi skaber varige resultater for borgerne.'],
        'hvad-er-ips' => ['Hvad er IPS? Læs om metoden her | Simply Guiding', 'IPS (Individuelt Planlagt job med Støtte) hjælper mennesker med psykiske udfordringer i ordinært job eller uddannelse. Læs, hvordan metoden virker.'],
        'academy' => ['Simply Guiding Academy – IPS-uddannelse og kurser', 'Uddannelse, supervision og kurser i IPS for kommuner, ledere og teams. Se vores uddannelser, og find det rette forløb for jer.'],
        'grundkursus-i-ips' => ['Grundkursus i IPS 2027 – Tilmeld dig her | Simply Guiding', 'Fire hold i 2027. Pris 8.900 kr. (ledige og selvbetalere 6.900 kr.). Se datoer og tilmeldingsfrister, og sikr dig en plads på holdet.'],
        'ips-konsulentuddannelse' => ['IPS-konsulentuddannelsen – Se forløbet | Simply Guiding', 'Bliv uddannet IPS-konsulent hos Simply Guiding. Læs om indhold, form og opstart, og kontakt os for at høre mere om uddannelsen.'],
        'cases' => ['Succeshistorier – Læs, hvad IPS kan | Simply Guiding', 'Læs historier fra kandidater, arbejdsgivere og kommuner, vi har arbejdet sammen med. Se, hvordan et nyt ståsted kan se ud.'],
        'blog' => ['Hverdagen i SG – Nyheder og artikler | Simply Guiding', 'Nyheder, artikler og pressemeddelelser fra Simply Guiding om vores indsatser, metoder og mennesker. Læs med her.'],
        'om-os' => ['Om os – Mød holdet bag Simply Guiding', 'Simply Guiding er en specialiseret beskæftigelsesaktør med høj faglighed. Mød holdet, og læs, hvad vi står for.'],
        'kontakt' => ['Kontakt os – Book et uforpligtende møde | Simply Guiding', 'Ring på 26 34 44 54, eller skriv til os. Vi vender hurtigt tilbage og finder sammen ud af, hvordan vi kan hjælpe jer.'],
        'cookies-og-privatlivspolitik' => ['Cookies og privatlivspolitik | Simply Guiding', 'Læs, hvordan Simply Guiding bruger cookies og behandler personoplysninger, og hvordan du ændrer dine valg.'],
        'cases/ips-inspireret-mindset-i-aalborg-kommune' => ['IPS-inspireret mindset i Aalborg Kommune | Simply Guiding', 'Omkring 140 medarbejdere og ledere i Uddannelseshuset har fået et fælles fagligt sprog. Læs, hvilket aftryk forløbet har sat.'],
        'cases/aouns-historie' => ['Aouns historie – Ungeindsats med XL Byg | Simply Guiding', 'Da Aoun startede i XL Byg Søborg, sagde han ikke meget. Læs, hvad forandringen har krævet, og hvad andre arbejdsgivere kan lære.'],
        'cases/sannes-historie' => ['Sannes historie – Tilbage i job efter 7 år | Simply Guiding', 'Sanne havde været ledig i over syv år. Læs, hvordan IPS-metoden hjalp hende tilbage på arbejdsmarkedet.'],
        'cases/kadans-historie' => ['Kadans historie – Fra Syrien til job som maler | Simply Guiding', 'Efter 1½ år i Danmark fik Kadan job som maler. Læs hans historie, og se, hvordan IPS gjorde forskellen.'],
        'cases/sofies-historie' => ['Sofies historie – Fra patient til studerende | Simply Guiding', 'Sofie gik fra at være patient til at være studerende. Læs, hvordan et personligt IPS-forløb gjorde forskellen.'],
        'cases/martins-historie' => ['Martins historie – Drømmejobbet kom uventet | Simply Guiding', 'Med ADHD var det svært for Martin at holde fast i et job. Læs, hvordan han og virksomheden fandt hinanden.'],
        'cases/annas-historie' => ['Annas historie – Fra sygemelding til eget B&B | Simply Guiding', 'Efter 18 måneders sygemelding var 41-årige Anna selvforsørgende efter 5 måneder. Læs hendes historie her.'],
        'cases/gunhilds-historie' => ['Gunhilds historie – Vejen tilbage til arbejdet | Simply Guiding', 'Efter flere år med psykiske lidelser fandt Gunhild vej tilbage til arbejdsmarkedet. Læs hendes historie her.'],
    ];
    foreach ($m as $path => $v) {
        $p = $path === 'forside' ? get_post((int) get_option('page_on_front')) : get_page_by_path($path);
        if (!$p) continue;
        update_post_meta($p->ID, 'rank_math_title', $v[0]);
        update_post_meta($p->ID, 'rank_math_description', $v[1]);
    }
    if ($t = get_page_by_path('tak')) update_post_meta($t->ID, 'rank_math_robots', ['noindex', 'follow']);
    if ($s = get_page_by_path('sample-page')) wp_trash_post($s->ID);
    update_option('sg_seo_v3', '1');
}, 40);

/* Øverst i formular-mails: hvilken side henvendelsen kom fra (titel + adresse), 14. dec. 2026 */
function sg_form_source($url) {
    $clean = strtok($url, '#?');
    $id = url_to_postid($clean);
    if (!$id && untrailingslashit($clean) === untrailingslashit(home_url())) $id = (int) get_option('page_on_front');
    $title = $id ? wp_strip_all_tags(get_the_title($id)) : '';
    return 'Sendt fra siden: ' . ($title !== '' ? $title . ' – ' : '') . $clean;
}

/* Forudindlæs skrifttyperne øverst på siden (hero-H1 og brødtekst) – 14. dec. 2026, efter at skrifterne blev flyttet ud af style.css */
add_action('wp_head', function () {
    $f = get_template_directory_uri() . '/assets/fonts/';
    foreach (['nohemi-600', 'general-sans-400'] as $n) echo '<link rel="preload" href="' . esc_url($f . $n . '.woff2') . '" as="font" type="font/woff2" crossorigin>' . "\n";
}, 1);

/* Lead-guide (fane + fuldskærm), se template-parts/guide-launcher.php */
add_action('wp_footer', function () {
    if (!isset($_GET['guide'])) return; // kun forhåndsvisning – ikke på live-sitet endnu
    if (is_page(['kontakt', 'tak', 'cookies-og-privatlivspolitik'])) return;
    get_template_part('template-parts/guide-launcher');
}, 5);

/* Nyhed: Et nyt digitalt ståsted til Simply Guiding (16. dec. 2026). Oprettes én gang; tekst i content/posts/ny-hjemmeside.html. */
add_action('init', function () {
    if (get_option('sg_post_ny_hjemmeside')) return;
    $slug = 'et-nyt-digitalt-staasted-til-simply-guiding';
    if (!get_page_by_path($slug, OBJECT, 'post')) {
        $cat = get_category_by_slug('nyheder');
        if (!$cat) { $last = get_posts(['numberposts' => 1]); $c = $last ? get_the_category($last[0]->ID) : []; $cat = $c ? $c[0] : null; }
        $id = wp_insert_post([
            'post_type' => 'post', 'post_status' => 'publish', 'post_name' => $slug,
            'post_title' => 'Et nyt digitalt ståsted til Simply Guiding',
            'post_excerpt' => 'Simply Guiding har fået en ny hjemmeside. Læs om vores fire områder og vores metoder, og mød holdet bag.',
            'post_content' => file_get_contents(__DIR__ . '/content/posts/ny-hjemmeside.html'),
            'post_category' => $cat ? [$cat->term_id] : [],
        ]);
        if ($id && !is_wp_error($id)) {
            update_post_meta($id, 'rank_math_title', 'Et nyt digitalt ståsted til Simply Guiding | Simply Guiding');
            update_post_meta($id, 'rank_math_description', 'Simply Guiding har fået en ny hjemmeside. Læs om vores fire områder og vores metoder, og mød holdet bag.');
        }
    }
    update_option('sg_post_ny_hjemmeside', 1);
});

/* Leadgenerator (21. dec. 2026): 1:1-klon af sg-lead-generator.vercel.app i guide/.
   Siderne vises på /guide/ og /guide/<område>/ (uden .html); filerne serveres som de er, med <base> til guide/,
   så assets virker. /api/send modtager forslaget (samme JSON som på Vercel) → mail + Henvendelser. */
function sg_guide_pages() { return ['jobcentre', 'boern-unge-familier', 'forsikring-pension', 'academy']; }
add_action('parse_request', function () {
    $path = trim(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
    if ($path === 'api/send') { sg_guide_send(); exit; }
    if ($path === 'guide/index.html') { wp_redirect(home_url('/guide/'), 301); exit; }
    if (preg_match('#^guide/([a-z-]+)\.html$#', $path, $m) && in_array($m[1], sg_guide_pages(), true)) { wp_redirect(home_url('/guide/' . $m[1] . '/'), 301); exit; }
    if ($path !== 'guide' && !preg_match('#^guide/([a-z-]+)$#', $path, $m)) return;
    $slug = $path === 'guide' ? 'index' : $m[1];
    if ($slug !== 'index' && !in_array($slug, sg_guide_pages(), true)) return;
    $html = file_get_contents(get_template_directory() . '/guide/' . $slug . '.html');
    if ($html === false) return;
    $base = get_template_directory_uri() . '/guide/';
    foreach (['flow.css', 'flow.js'] as $asset) { // cache-busting, så rettelser slår igennem
        $html = str_replace('assets/' . $asset . '"', 'assets/' . $asset . '?v=' . filemtime(get_template_directory() . '/guide/assets/' . $asset) . '"', $html);
    }
    $html = preg_replace('#<head>#', '<head>' . "\n  " . '<base href="' . esc_url($base) . '">', $html, 1);
    $html = preg_replace_callback('#href="(index|' . implode('|', sg_guide_pages()) . ')\.html"#', function ($m) {
        return 'href="' . esc_url(home_url($m[1] === 'index' ? '/guide/' : '/guide/' . $m[1] . '/')) . '"';
    }, $html);
    status_header(200);
    header('Content-Type: text/html; charset=utf-8');
    header('X-Robots-Tag: noindex');
    echo $html;
    exit;
}, 0);

function sg_guide_send() {
    header('Content-Type: application/json; charset=utf-8');
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { status_header(405); echo '{"ok":false}'; return; }
    $d = json_decode(file_get_contents('php://input'), true);
    if (!is_array($d)) { status_header(400); echo '{"ok":false}'; return; }
    if (!empty($d['website'])) { echo '{"ok":true}'; return; } // honeypot
    $s = function ($v) { return sanitize_text_field(is_scalar($v) ? (string) $v : ''); };
    $org = $s($d['org'] ?? ''); $name = $s($d['name'] ?? ''); $phone = $s($d['phone'] ?? ''); $email = sanitize_email($d['email'] ?? ''); $area = $s($d['area'] ?? '');
    if ($org === '' || $name === '' || $phone === '') { status_header(400); echo '{"ok":false}'; return; }
    $lines = ['Område: ' . $area, 'Organisation: ' . $org, 'Navn: ' . $name, 'Telefon: ' . $phone, 'E-mail: ' . ($email ?: '–'), '', 'Svar:'];
    foreach ((array) ($d['answers'] ?? []) as $a) if (is_array($a)) $lines[] = '- ' . $s($a['short'] ?? '') . ': ' . $s($a['answer'] ?? '');
    $lines[] = ''; $lines[] = 'Forslag:';
    foreach ((array) ($d['plan'] ?? []) as $p) if (is_array($p)) $lines[] = '- ' . $s($p['title'] ?? '') . ': ' . $s($p['items'] ?? '');
    $headers = $email ? ['Reply-To: ' . $name . ' <' . $email . '>'] : [];
    $headers[] = 'Bcc: frederikbaastrup@gmail.com'; // MIDLERTIDIG
    $sent = wp_mail('kristian@frostkommunikation.dk' /* MIDLERTIDIG – skiftes til SG_FORM_TO */, 'Ny henvendelse fra leadgeneratoren: ' . $area, implode("\n", $lines) . "\n\nSendt fra: " . home_url('/guide/'), $headers);
    sg_save_submission('guide', $name . ' (' . $org . ')', $email, $phone, $lines, home_url('/guide/'), $sent);
    echo wp_json_encode(['ok' => (bool) $sent]);
}

/* Kommentarer slået helt fra (22. dec. 2026): ingen kommentarer/pingbacks, ingen menupunkter, eksisterende skjules. */
add_action('init', function () {
    foreach (get_post_types() as $pt) { if (post_type_supports($pt, 'comments')) { remove_post_type_support($pt, 'comments'); remove_post_type_support($pt, 'trackbacks'); } }
    if (get_option('default_comment_status') !== 'closed') { update_option('default_comment_status', 'closed'); update_option('default_ping_status', 'closed'); }
}, 100);
add_filter('comments_open', '__return_false', 20);
add_filter('pings_open', '__return_false', 20);
add_filter('comments_array', '__return_empty_array', 10);
add_filter('xmlrpc_methods', function ($m) { unset($m['pingback.ping'], $m['pingback.extensions.getPingbacks']); return $m; });
add_filter('wp_headers', function ($h) { unset($h['X-Pingback']); return $h; });
add_filter('rest_endpoints', function ($e) { unset($e['/wp/v2/comments'], $e['/wp/v2/comments/(?P<id>[\d]+)']); return $e; });
add_filter('feed_links_show_comments_feed', '__return_false');
add_action('admin_menu', function () { remove_menu_page('edit-comments.php'); remove_submenu_page('options-general.php', 'options-discussion.php'); });
add_action('admin_init', function () {
    global $pagenow;
    if ($pagenow === 'edit-comments.php' || $pagenow === 'options-discussion.php') { wp_safe_redirect(admin_url()); exit; }
    remove_meta_box('dashboard_recent_comments', 'dashboard', 'normal');
});
add_action('admin_bar_menu', function ($bar) { $bar->remove_node('comments'); }, 999);

/* Indlæg, hvor temaets eget billede skal bruges i stedet for det uploadede (22. dec. 2026). */
function sg_thumb_override($post = null) {
    $map = []; // fx 'slug' => 'blog-jul-2026.jpg' (afventer godkendelse)
    $p = get_post($post);
    return ($p && isset($map[$p->post_name])) ? get_template_directory_uri() . '/assets/' . $map[$p->post_name] : '';
}
add_filter('post_thumbnail_html', function ($html, $post_id) {
    $src = sg_thumb_override($post_id);
    return $src ? '<img src="' . esc_url($src) . '" alt="" width="1600" height="1050" loading="lazy" decoding="async">' : $html;
}, 10, 2);
add_filter('post_thumbnail_url', function ($url, $post) { $src = sg_thumb_override($post); return $src ?: $url; }, 10, 2);

/* Bruger til Marlene (22. dec. 2026): Forfatter, mail med link til at vælge adgangskode. Køres én gang. */
add_action('init', function () {
    if (get_option('sg_user_marlene')) return;
    update_option('sg_user_marlene', 1);
    if (email_exists('marlene@simplyguiding.dk') || username_exists('marlene')) return;
    $id = wp_insert_user([
        'user_login' => 'marlene', 'user_email' => 'marlene@simplyguiding.dk', 'user_pass' => wp_generate_password(24),
        'first_name' => 'Marlene', 'last_name' => 'Mohn Ishøi', 'display_name' => 'Marlene Mohn Ishøi', 'role' => 'author', 'locale' => 'da_DK',
    ]);
    if (!is_wp_error($id)) wp_new_user_notification($id, null, 'user');
});
