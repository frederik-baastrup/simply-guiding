<?php
/* Grøn kontaktboks (Academy). Args: title, text, btn, img, alt. Bianca som standard (14. dec. 2026, før Marlene). */
$c = wp_parse_args(isset($args) && is_array($args) ? $args : [], ['title' => 'Vil du vide mere?', 'text' => 'Skriv til os, så finder vi sammen ud af, hvad der passer til jer.', 'btn' => 'Kontakt os', 'img' => 'kontakt-bianca-crop.webp', 'alt' => 'Bianca Bandholm Thomsen, fagchef for Academy og Udvikling i Simply Guiding']);
$u = get_template_directory_uri();
?>
<section class="sg-acc" aria-label="<?php echo esc_attr($c['title']); ?>">
  <div class="sg-wrap">
    <div class="sg-acc__box">
      <div class="sg-acc__txt">
        <h2 class="sg-acc__title"><?php echo esc_html($c['title']); ?></h2>
        <p><?php echo esc_html($c['text']); ?></p>
        <a class="sg-btn" href="#formular"><?php echo esc_html($c['btn']); ?></a>
      </div>
      <img class="sg-acc__person" src="<?php echo esc_url($u . '/assets/' . $c['img']); ?>" alt="<?php echo esc_attr($c['alt']); ?>" loading="lazy">
    </div>
  </div>
</section>
