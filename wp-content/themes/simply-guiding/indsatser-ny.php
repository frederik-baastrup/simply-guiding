<?php
/* Indsatser – forslag (?ny=1, 26. nov. 2026): alle indsatser samlet pr. område, hentet fra content/omraade/*.php */
get_header();
get_template_part('template-parts/site-header');
get_template_part('template-parts/page-hero', null, [
  'label' => 'Indsatser', 'title' => 'Overblik over indsatser',
  'lead'  => 'Med afsæt i dokumenterede metoder som Supported Employment og IPS skaber vi forløb, der bygger på håb, drømme og individuelle styrker.',
  'btn2' => 'Se indsatserne',
]);
$groups = [
  ['jobcentre', 'Jobcentre', 'Indsatser for borgere i jobcentret.'],
  ['boern-unge-familier', 'Børn, unge og familier', 'Indsatser for børne- og familieafdelinger og ungeenheder.'],
  ['forsikring-pension', 'Forsikring og pension', 'Indsatser for sygemeldte kunder i forsikrings- og pensionsselskaber.'],
];
?>
<div id="indhold"></div>

<nav class="sg-in-tabs" aria-label="Områder">
  <div class="sg-wrap">
    <?php foreach ($groups as $g) : ?><a href="#<?php echo esc_attr($g[0]); ?>"><?php echo esc_html($g[1]); ?></a><?php endforeach; ?>
    <a href="#academy">Academy</a>
  </div>
</nav>

<?php foreach ($groups as $g) : $c = require get_template_directory() . '/content/omraade/' . $g[0] . '.php'; ?>
<section class="sg-tablesec sg-forloeb sg-in-group" id="<?php echo esc_attr($g[0]); ?>" aria-labelledby="in-<?php echo esc_attr($g[0]); ?>">
  <div class="sg-wrap">
    <div class="sg-in-head">
      <div><p class="sg-gk-label"><?php echo esc_html($g[2]); ?></p><h2 class="sg-h2" id="in-<?php echo esc_attr($g[0]); ?>"><?php echo esc_html($g[1]); ?></h2></div>
      <a class="sg-btn sg-btn--outline" href="/omraade/<?php echo esc_attr($g[0]); ?>/">Læs om <?php echo esc_html(mb_strtolower($g[1])); ?></a>
    </div>
    <?php sg_forloeb_cards($c['table']); ?>
  </div>
</section>
<?php endforeach; ?>

<section class="sg-ac-cta" id="academy" aria-labelledby="inAcTitle">
  <div class="sg-wrap">
    <div class="sg-gk3-cta">
      <span class="sg-gk-ico"><?php echo sg_icon('bookopen'); ?></span>
      <div class="sg-gk3-cta__txt"><h3 id="inAcTitle">Uddannelse og kurser i Academy</h3><p>IPS-konsulentuddannelse, grundkursus, kurser, temadage og supervision for kommunale teams og beskæftigelsesaktører.</p></div>
      <div class="sg-gk3-cta__btns"><a class="sg-btn sg-btn--lg" href="/academy/">Se Academy</a></div>
    </div>
  </div>
</section>

<?php
get_template_part('template-parts/final-cta');
get_template_part('template-parts/site-footer');
get_footer();
