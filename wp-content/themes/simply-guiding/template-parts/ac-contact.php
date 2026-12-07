<?php
/* Grøn kontaktboks med Marlene (Academy, 7. dec. 2026). Args: title, text, btn */
$c = wp_parse_args(isset($args) && is_array($args) ? $args : [], ['title' => 'Vil du vide mere?', 'text' => 'Skriv til os, så finder vi sammen ud af, hvad der passer til jer.', 'btn' => 'Kontakt os']);
$u = get_template_directory_uri();
?>
<section class="sg-acc" aria-label="<?php echo esc_attr($c['title']); ?>">
  <div class="sg-wrap">
    <div class="sg-acc__box">
      <div class="sg-acc__txt">
        <h2 class="sg-acc__title"><?php echo esc_html($c['title']); ?></h2>
        <p><?php echo esc_html($c['text']); ?></p>
        <a class="sg-btn sg-btn--white" href="#formular"><?php echo esc_html($c['btn']); ?></a>
      </div>
      <img class="sg-acc__person" src="<?php echo esc_url($u . '/assets/kontakt-marlene-v3.webp'); ?>" alt="Marlene Mohn Ishøi, driftsdirektør i Simply Guiding" loading="lazy">
    </div>
  </div>
</section>
