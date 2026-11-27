<?php
/* Academy (/academy/) – samler uddannelser, kurser, temadage og supervision. Tekst fra Løsninger + kundens feedback 18. nov. 2026 */
get_header();
get_template_part('template-parts/site-header');
$u = get_template_directory_uri();
get_template_part('template-parts/page-hero', null, [
  'label' => 'Academy', 'title' => 'Simply Guiding Academy',
  'lead'  => 'Uddannelser, kurser og temadage i IPS og Supported Employment – for kommunale teams, ledere og beskæftigelsesaktører.',
  'img' => 'academy-undervisning.jpg', 'img_w' => 1536, 'img_h' => 1024, 'alt' => 'Underviser og kursister på en kursusdag',
  'btn1' => 'Kontakt os', 'btn1_href' => '/kontakt/', 'btn2' => 'Se vores tilbud', 'btn2_href' => '#tilbud',
]);
$offers = [
  ['IPS-konsulentuddannelse', 'Danmarks mest omfattende IPS-uddannelse – for konsulenter og hele IPS-teams.', '/ips-konsulentuddannelse/'],
  ['Grundkursus i IPS', 'To praksisnære dage, der giver et solidt fundament i IPS-metoden.', '/grundkursus-i-ips/'],
  ['Kurser og temadage', 'Skræddersyet til jeres organisations behov, udfordringer og kompetenceløft.', '/kontakt/'],
  ['Supervision', 'Vores certificerede supervisorteam tilbyder supervision – individuelt eller for hele teamet.', '/kontakt/'],
];
?>
<div id="indhold"></div>
<section class="sg-gk3-intro" aria-labelledby="acIntroTitle">
  <div class="sg-wrap">
    <div class="sg-gk3-intro__grid">
      <div>
        <p class="sg-gk-label">Om Academy</p>
        <h2 class="sg-h2" id="acIntroTitle">Kompetenceudvikling, der virker i praksis</h2>
      </div>
      <div class="sg-gk3-intro__txt">
        <p>Simply Guiding afholder Danmarks mest omfattende IPS-uddannelse og uddanner som den eneste private aktør i Danmark kommunale IPS-teams i landets jobcentre. Vores uddannelsesforløb spænder bredt og kan tilrettelægges, uanset om det er målrettet en enkelt konsulent eller et samlet IPS-team.</p>
        <p>Vi tilbyder uddannelser, kurser og temadage – og kurser og temadage kan skræddersys til jeres organisations behov.</p>
      </div>
    </div>
  </div>
</section>

<section class="sg-ls-over sg-ac-over" id="tilbud" aria-labelledby="acOffersTitle">
  <div class="sg-wrap sg-ls-over__grid">
    <div class="sg-ls-over__side">
      <h2 class="sg-h2" id="acOffersTitle">Det tilbyder vi</h2>
    </div>
    <ol class="sg-ls-over__list">
      <?php foreach ($offers as $i => $o) : ?>
      <li><a href="<?php echo esc_url($o[2]); ?>">
        <span class="sg-ls-over__n"><?php echo sprintf('%02d', $i + 1); ?></span>
        <span class="sg-ls-over__body"><strong><?php echo esc_html($o[0]); ?></strong><span><?php echo esc_html($o[1]); ?></span></span>
        <span class="sg-ls-over__go" aria-hidden="true"><?php echo sg_arrow(); ?></span>
      </a></li>
      <?php endforeach; ?>
    </ol>
  </div>
</section>

<section class="sg-ac-cta" aria-labelledby="acCtaTitle">
  <div class="sg-wrap">
    <div class="sg-gk3-cta">
      <span class="sg-gk-ico"><?php echo sg_icon('bookopen'); ?></span>
      <div class="sg-gk3-cta__txt"><h3 id="acCtaTitle">Skal vi sammensætte et forløb til jer?</h3><p>Vores kurser og uddannelsesforløb kan sammensættes efter jeres behov. Ring på 26 34 44 54, hvis du vil høre nærmere.</p></div>
      <div class="sg-gk3-cta__btns"><a class="sg-btn sg-btn--lg" href="/kontakt/">Kontakt os</a></div>
    </div>
  </div>
</section>
<?php
get_template_part('template-parts/final-cta');
get_template_part('template-parts/site-footer');
get_footer();
