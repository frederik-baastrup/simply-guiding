<?php
/* Undersidehero: tekst på grønt mønster + billede, med logo-bar under. Args: label, title, lead, img, img_w, img_h, alt */
$a = wp_parse_args(isset($args) && is_array($args) ? $args : [], ['label' => '', 'title' => '', 'lead' => '', 'img' => '', 'img_w' => 1600, 'img_h' => 1054, 'alt' => '', 'video' => '', 'poster' => '', 'btn1' => 'Kontakt os og hør mere', 'btn1_href' => '/kontakt/', 'btn2' => 'Læs mere', 'btn2_href' => '#indhold', 'full' => false, 'img_pos' => '', 'ai' => false]);
$u = get_template_directory_uri();
$logos = [
  ['aalborg', 'Aalborg Kommune'], ['varde', 'Varde Kommune'], ['svendborg', 'Svendborg Kommune'], ['soenderborg', 'Sønderborg Kommune'],
  ['koege', 'Køge Kommune'], ['faaborg-midtfyn', 'Faaborg-Midtfyn Kommune', 'is-tall'], ['gladsaxe', 'Gladsaxe Kommune'],
];
$logo_list = function ($hidden) use ($u, $logos) {
  echo '<ul class="sg-logos__list"' . ($hidden ? ' aria-hidden="true"' : '') . '>';
  foreach ($logos as $l) {
    printf('<li><img src="%s/assets/%s.png" alt="%s"%s></li>', esc_url($u), $l[0], $hidden ? '' : esc_attr($l[1]), isset($l[2]) ? ' class="' . $l[2] . '"' : '');
  }
  echo '</ul>';
};
$front = !(isset($_GET['hero']) && $_GET['hero'] === 'old') && !$a['full'] && ($a['img'] || $a['video']);
if ($front) : ?>
<div class="sg-hero-wrap">
  <section class="sg-hero sg-hero--sub" aria-labelledby="sgPageTitle">
    <div class="sg-hero--sub__media<?php echo $a['ai'] ? ' sg-ai' : ''; ?>">
      <?php if ($a['video']) : ?><video src="<?php echo esc_url($u . '/assets/' . $a['video']); ?>" poster="<?php echo esc_url($u . '/assets/' . $a['poster']); ?>" autoplay muted loop playsinline aria-hidden="true"></video>
      <?php else : ?><img src="<?php echo esc_url($u . '/assets/' . $a['img']); ?>" alt="<?php echo esc_attr($a['alt']); ?>" width="<?php echo (int) $a['img_w']; ?>" height="<?php echo (int) $a['img_h']; ?>"<?php echo $a['img_pos'] ? ' style="object-position:' . esc_attr($a['img_pos']) . '"' : ''; ?> fetchpriority="high"><?php endif; ?>
      <?php if ($a['ai']) : ?><span class="sg-ai-badge">AI-genereret illustration</span><?php endif; ?>
    </div>
    <div class="sg-hero__inner">
      <?php if ($a['label']) : ?><p class="sg-pill"><?php echo esc_html($a['label']); ?></p><?php endif; ?>
      <h1 id="sgPageTitle"><?php echo esc_html($a['title']); ?></h1>
      <p class="sg-hero__lead"><?php echo esc_html($a['lead']); ?></p>
      <div class="sg-hero__actions">
        <a class="sg-btn sg-btn--lg<?php echo strpos($a['btn1_href'], '#') === 0 ? ' sg-btn--down' : ''; ?>" href="<?php echo esc_url($a['btn1_href'], ['tel', 'https', 'http']); ?>"><?php echo esc_html($a['btn1']); ?><?php if (strpos($a['btn1_href'], '#') === 0) : ?><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14M6 13l6 6 6-6"/></svg><?php endif; ?></a>
        <?php if ($a['btn2']) : ?><?php if ($a['btn2']) : ?><a class="sg-btn sg-btn--lg sg-btn--ghost" href="<?php echo esc_url($a['btn2_href']); ?>"><?php echo esc_html($a['btn2']); ?></a><?php endif; ?><?php endif; ?>
      </div>
    </div>
    <div class="sg-hero-bottom">
      <div class="sg-hero__notch">
        <div class="sg-hero__notch-inner">
          <div class="sg-logos" aria-label="Kommuner vi har samarbejdet med"><div class="sg-logos__track"><?php sg_logo_list(false); sg_logo_list(true); ?></div></div>
        </div>
        <svg class="sg-hero__curve" viewBox="0 0 200 64" preserveAspectRatio="none" aria-hidden="true"><path d="M0 0 C100 0 100 64 200 64 L0 64 Z" fill="#fff"/></svg>
      </div>
      <p class="sg-hero__stat">Ring på&nbsp;<a href="tel:+4526344454">26 34 44 54</a>&nbsp;for at høre mere</p>
    </div>
  </section>
  <div class="sg-hero-rule" aria-hidden="true"></div>
</div>
<?php return; endif; ?>
<div class="sg-hero-wrap">
  <section class="sg-hero sg-hero--split<?php echo ($a['img'] || $a['video']) ? '' : ' sg-hero--noimg'; echo $a['full'] ? ' sg-hero--full' : ''; echo (isset($_GET['hero']) && $_GET['hero'] === 'cover' && ($a['img'] || $a['video'])) ? ' sg-hero--cover' : ''; ?>" aria-labelledby="sgPageTitle">
    <div class="sg-split">
      <div class="sg-split__copy">
        <?php if ($a['label']) : ?><p class="sg-pill"><?php echo esc_html($a['label']); ?></p><?php endif; ?>
        <h1 id="sgPageTitle"><?php echo esc_html($a['title']); ?></h1>
        <p class="sg-hero__lead"><?php echo esc_html($a['lead']); ?></p>
        <div class="sg-hero__actions">
          <a class="sg-btn sg-btn--lg<?php echo strpos($a['btn1_href'], '#') === 0 ? ' sg-btn--down' : ''; ?>" href="<?php echo esc_url($a['btn1_href'], ['tel', 'https', 'http']); ?>"><?php echo esc_html($a['btn1']); ?><?php if (strpos($a['btn1_href'], '#') === 0) : ?><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14M6 13l6 6 6-6"/></svg><?php endif; ?></a>
          <?php if ($a['btn2']) : ?><?php if ($a['btn2']) : ?><a class="sg-btn sg-btn--lg sg-btn--ghost" href="<?php echo esc_url($a['btn2_href']); ?>"><?php echo esc_html($a['btn2']); ?></a><?php endif; ?><?php endif; ?>
        </div>
      </div>
      <?php if ($a['video']) : ?>
      <div class="sg-split__media"><video src="<?php echo esc_url($u . '/assets/' . $a['video']); ?>" poster="<?php echo esc_url($u . '/assets/' . $a['poster']); ?>" autoplay muted loop playsinline aria-hidden="true"></video></div>
      <?php elseif ($a['img']) : ?>
      <div class="sg-split__media<?php echo $a['ai'] ? ' sg-ai' : ''; ?>">
        <img src="<?php echo esc_url($u . '/assets/' . $a['img']); ?>" alt="<?php echo esc_attr($a['alt']); ?>" width="<?php echo (int) $a['img_w']; ?>" height="<?php echo (int) $a['img_h']; ?>"<?php echo $a['img_pos'] ? ' style="object-position:' . esc_attr($a['img_pos']) . '"' : ''; ?> fetchpriority="high">
        <?php if ($a['ai']) : ?><span class="sg-ai-badge">AI-genereret illustration</span><?php endif; ?>
      </div>
      <?php endif; ?>
    </div>
  </section>
  <!-- Logo-bar som på det gamle site: hvid fane med skrå sider op i hero'en, label + streg + logo-slider -->
  <div class="sg-logobar">
    <div class="sg-logobar__tab" aria-hidden="true"></div>
    <div class="sg-logobar__inner">
      <p class="sg-logobar__label">Vi har bl.a. samarbejdet med</p>
      <div class="sg-logos" aria-label="Kommuner vi har samarbejdet med">
        <div class="sg-logos__track"><?php sg_logo_list(false); sg_logo_list(true); ?></div>
      </div>
    </div>
  </div>
</div>

