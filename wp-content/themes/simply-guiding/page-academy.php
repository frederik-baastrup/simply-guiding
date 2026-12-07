<?php
/* Academy (/academy/) – tekst fra kunden 30. nov. 2026 */
get_header();
get_template_part('template-parts/site-header');
$u = get_template_directory_uri();
get_template_part('template-parts/page-hero', null, [
  'label' => 'Uddannelse', 'title' => 'Simply Guiding Academy',
  'lead'  => 'Uddannelse, kurser og supervision til jeres beskæftigelsesindsats. Et nyt fagligt ståsted for ledere og medarbejdere.',
  'img' => 'academy-undervisning.jpg', 'img_w' => 1536, 'img_h' => 1024, 'alt' => 'Underviser fra Simply Guiding Academy underviser en gruppe IPS-konsulenter',
  'btn1' => 'Book et uforpligtende møde', 'btn1_href' => '#formular', 'btn2' => 'Se uddannelser og kurser', 'btn2_href' => '#uddannelser',
]);
$why = [
  'skal starte et nyt IPS-team og har brug for en grundig uddannelse',
  'skal løfte teamets kvalitet og resultater',
  'oplever, at metoden glider, og at fidelity-målingen nærmer sig',
  'mangler en leder eller fagkoordinator, der kan holde retningen i teamet',
  'vil give medarbejdere uden for IPS-teamet et fælles fagligt mindset',
  'har brug for en temadag eller et kursus, der rammer ned i deres konkrete udfordringer',
];
$mindset = ['Suspender din forforståelse', 'Tro på mennesket, også i praksis', 'Få øje på ressourcerne', 'Vær det vikarierende håb', 'Tænk place, then train'];
$points = [
  ['pin', 'Undervisning og træning dér, hvor arbejdet foregår', 'Vi underviser og træner jeres medarbejdere med afsæt i deres egen hverdag, fx i forbindelse med konkrete sager og udfordringer.'],
  ['steps', 'Målt på resultater', 'Vi måler ikke på, om deltagerne har været på kursus, men på kvalitet, metodefidelitet og de resultater og effekter, jeres team skaber for og med borgerne.'],
  ['puzzle', 'Skræddersyet til jer', 'Vores kurser og temadage tager udgangspunkt i jeres udfordringer og jeres behov for kompetenceløft – begge dele med afsæt i en dialog med jer.'],
];
$edu = [
  ['IPS-konsulentuddannelsen', 'Danmarks mest omfattende IPS-uddannelse målrettet medarbejdere i kommuner og jobcentre, der skal arbejde selvstændigt med IPS. Undervisning, træning med egne kandidater og løbende supervision. Uddannelsen afsluttes med en fidelity-evaluering og titlen »Certificeret Advanced Practitioner«.', '/ips-konsulentuddannelse/'],
  ['Grundkursus i IPS', 'To intensive dage i Odense for fagprofessionelle, der arbejder med – eller vil arbejde med – beskæftigelse, psykiatri og recovery. Kurset kræver ingen forudsætninger og er åbent for alle, også selvbetalere. En gang om året udbydes de to dage som online kursus.', '/grundkursus-i-ips/'],
  ['Ungeløftet', 'Træning i IPS-metoden målrettet kommunale ungeteams, så teamet kan hjælpe unge i en sårbar situation videre mod uddannelse og job.', '/kontakt/'],
  ['Job Development-træning', 'Træning i jobudvikling og virksomhedskontakt on location for kommunale teams. Vi øver pitchet, kører med ud til virksomhederne og samler op på erfaringerne.', '/kontakt/'],
];
$sup = [
  ['Fidelity-partnerskab', 'Eksisterende kommunale IPS-teams.', 'Et længerevarende partnerskab, hvor vi gennemfører fidelity-målinger og sikrer, at teamet holder fast i metoden og de faglige kompetencer.'],
  ['Teamleder-supervision', 'IPS-ledere og fagkoordinatorer i kommunerne.', '1:1-sparring, supervision af praksis og feedback samt en introduktion til resultatbaseret ledelse.'],
  ['Ledersupervision', 'Ledere og fagkoordinatorer i jobcentre.', 'Supervision, der hjælper lederen med at fastholde mindset og praksis i IPS-teamet.'],
  ['Interim-teamleder', 'Kommunale IPS-teams.', 'Vi træder ind som midlertidig teamleder og styrker teamets resultater og metodefidelitet.'],
  ['Supervision for private aktører', 'Private aktører, der arbejder med et IPS-inspireret mindset.', 'Supervision, der forankrer et IPS-inspireret mindset i hverdagen, så det ikke forsvinder efter første kursusdag.'],
];
$kurser = [
  ['Temadage og kursusdage', 'Jobcentre, ungeenheder og andre beskæftigelsesaktører.', 'Faglig opkvalificering, fx IPS-inspireret mindset, Supported Employment, jobudvikling, jobrettet fokus og beskæftigelsesfaglighed.'],
  ['Fagoplæg', 'Medarbejdere i jobcentre, psykiatri, bosteder og hos private aktører.', 'Faglig inspiration om IPS, Supported Employment, beskæftigelsesfaglighed og motivation.'],
];
$pp = [
  ['Et nyt fagligt ståsted', 'Arbejdet med unge i sårbare positioner', 'Deltagerne får et skarpere blik på deres eget faglige mindset og deres position i mødet med den unge. De går hjem med inspiration til relationsarbejde og motivation samt konkrete værktøjer til vejledning og samtaler, som kan bruges direkte i hverdagen.'],
  ['Fra inddragelse til deltagelse', 'Når unge får reel indflydelse på eget liv', 'Deltagerne lærer forskellen på at inddrage unge og at lade dem deltage. De får redskaber til at styrke den unges beslutningskraft, metoder til samskabelse og værktøjer til samtaler og visuel vejledning.'],
];
$how = [
  ['pin', 'Vi starter dér, hvor I er', 'Et nystartet team har brug for noget andet end et erfarent team, som er gået i stå. Vi tager udgangspunkt i jeres hverdag og jeres situation.'],
  ['bookopen', 'Vi træner og underviser', 'Viden ændrer ikke praksis af sig selv. Derfor kombinerer vi undervisning med træning, supervision og opfølgning ude i den virkelige verden.'],
  ['handshake', 'Vi gør os selv overflødige', 'Vi lykkes, når vi bliver overflødige. Når I kan holde fast i metoden og løbende skabe resultater, så er vi i mål.'],
];
?>
<div id="indhold"></div>

<!-- Derfor kontakter man os -->
<section class="sg-gk-intro sg-ar-why" aria-labelledby="acWhyTitle">
  <div class="sg-wrap sg-ar-why__grid">
    <div class="sg-ar-why__card">
      <img src="<?php echo esc_url($u . '/assets/academy-jobudvikling.jpg'); ?>" alt="" loading="lazy">
      <h2 class="sg-h2" id="acWhyTitle">Derfor kontakter <span class="sg-rot" aria-live="off"><span class="is-on">jobcentre</span><span>ungeenheder</span><span>kommuner</span><span>ledere og teams</span></span> Simply Guiding</h2>
      <p>Simply Guiding Academy er jeres eksterne kompetence- og uddannelsesafdeling. Vi udbyder uddannelser, kurser, temadage og supervision til jobcentre, ungeenheder og andre aktører inden for beskæftigelsesområdet.</p>
    </div>
    <div class="sg-ar-why__main">
      <p class="sg-gk-sub">Ledere og teams kontakter os, når de …</p>
      <ol class="sg-ar-reasons">
        <?php foreach ($why as $i => $it) : ?>
        <li><span><?php echo sprintf('%02d', $i + 1); ?></span><p><?php echo esc_html($it); ?></p></li>
        <?php endforeach; ?>
      </ol>
    </div>
  </div>
</section>

<!-- Vi underviser i det, vi selv gør -->
<section class="sg-gk-format sg-ar-meet" aria-labelledby="acMeetTitle">
  <div class="sg-wrap sg-gk-split sg-gk-split--media sg-gk-split--flip">
    <div class="sg-gk-split__media sg-os-tall"><img src="<?php echo esc_url($u . '/assets/academy-samtale.jpg'); ?>" alt="Underviser i samtale med en kursist" loading="lazy"></div>
    <div class="sg-gk-split__main">
      <h2 class="sg-h2" id="acMeetTitle">Vi underviser i det, som vi selv gør i praksis</h2>
      <p class="sg-gk-lead">Simply Guiding Academy bygger på 11 års erfaring som beskæftigelsesaktør. Med afsæt i den erfaring har vi udviklet vores eget IPS-inspirerede mindset – en særlig måde at møde mennesker i en udsat position.</p>
      <ul class="sg-ac-mindset">
        <?php foreach ($mindset as $m) : ?><li><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg><?php echo esc_html($m); ?></li><?php endforeach; ?>
      </ul>
      <p class="sg-ac-mindset__btn"><a class="sg-btn sg-btn--outline" href="/saadan-arbejder-vi/">Læs mere om vores mindset</a></p>
      <ul class="sg-ar-points">
        <?php foreach ($points as $pt) : ?>
        <li><span class="sg-gk-ico"><?php echo sg_icon($pt[0]); ?></span><div><h3><?php echo esc_html($pt[1]); ?></h3><p><?php echo esc_html($pt[2]); ?></p></div></li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>
</section>

<?php get_template_part('template-parts/stats', null, ['title' => 'Når uddannelse og undervisning bliver til praksis', 'items' => [
  ['140', 'ledere og medarbejdere', 'Uddannelseshuset i Aalborg Kommune har fået et fælles fagligt sprog på tværs af seks afdelinger.'],
  ['IPS UNG', 'konsulenter i Randers', 'Vi har uddannet Randers Kommunes IPS UNG-konsulenter til at arbejde selvstændigt med metoden.'],
  ['11', 'år i praksis', 'Med 11 års erfaring fra beskæftigelsesområdet hjælper vi ledere og teams med at blive endnu bedre – med afsæt i et IPS-inspireret mindset.'],
]]); ?>



<!-- Uddannelser -->
<section class="sg-ls-over sg-ac-over" id="uddannelser" aria-labelledby="acEduTitle">
  <div class="sg-wrap sg-ls-over__grid">
    <div class="sg-ls-over__side sg-ac-edu-card">
      <img src="<?php echo esc_url($u . '/assets/academy-team-traening.jpg'); ?>" alt="" loading="lazy">
      <h2 class="sg-h2" id="acEduTitle">Uddannelser</h2>
      <p class="sg-ac-side-btn"><a class="sg-btn" href="#formular">Book et uforpligtende møde</a></p>
    </div>
    <div class="sg-ac-edu">
      <?php foreach ($edu as $i => $o) : $feat = $i < 2; ?>
      <article class="sg-ac-edu__item<?php echo $feat ? ' is-feat' : ''; ?>">
        <span class="sg-ac-edu__n"><?php echo sprintf('%02d', $i + 1); ?></span>
        <div class="sg-ac-edu__body">
          <h3><?php echo esc_html($o[0]); ?></h3>
          <p><?php echo esc_html($o[1]); ?></p>
          <?php if ($feat) : ?><a class="sg-btn" href="<?php echo esc_url($o[2]); ?>"><?php echo $i === 0 ? 'Se IPS-konsulentuddannelsen' : 'Se grundkursus i IPS'; ?></a><?php endif; ?>
        </div>
      </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- Supervision og ledelse -->
<section class="sg-tablesec sg-forloeb sg-ac-grey" id="supervision" aria-labelledby="acSupTitle">
  <div class="sg-wrap">
    <div class="sg-sechead"><h2 class="sg-h2" id="acSupTitle">Supervision og ledelse</h2></div>
    <?php sg_forloeb_cards($sup); ?>
  </div>
</section>
<?php get_template_part('template-parts/ac-contact'); ?>

<!-- Kurser, temadage og oplæg -->
<section class="sg-tablesec sg-forloeb" id="kurser" aria-labelledby="acKurTitle">
  <div class="sg-wrap">
    <div class="sg-sechead"><h2 class="sg-h2" id="acKurTitle">Kurser, temadage og oplæg</h2><p>Vi tilpasser alle kurser, temadage og oplæg til jeres organisation og jeres behov for et kompetenceløft.</p></div>
    <?php sg_forloeb_cards($kurser); ?>

    <div class="sg-ac-pp">
      <div class="sg-ac-pp__head">
        <h3>Heldagskurser i samarbejde med Pædagogisk Praksis</h3>
        <p>Sammen med Ronny Højgaard fra Pædagogisk Praksis udbyder vi to heldagskurser til fagpersoner, der arbejder med unge i en sårbar situation, typisk i en beskæftigelses- eller uddannelsesrettet kontekst. Kurserne kombinerer Simply Guidings IPS-inspirerede mindset med pædagogiske og didaktiske metoder.</p>
      </div>
      <div class="sg-ac-pp__grid">
        <?php foreach ($pp as $k) : ?>
        <article class="sg-ac-pp__card">
          <p class="sg-ac-pp__meta"><?php echo sg_icon('people'); ?>Heldagskursus, op til 20 deltagere</p>
          <h4><?php echo esc_html($k[0]); ?></h4>
          <p class="sg-ac-pp__sub"><?php echo esc_html($k[1]); ?></p>
          <p><?php echo esc_html($k[2]); ?></p>
          <a class="sg-btn sg-ac-pp__cta" href="#formular">Book heldagskursus</a>
        </article>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>
<?php get_template_part('template-parts/ac-contact', null, ['title' => 'Skal vi skræddersy et kursus til jer?']); ?>

<?php get_template_part('template-parts/quote', null, [
  'label' => '', 'cls' => 'sg-quote--ac',
  'quote' => '»Noget af undervisningen er blevet så integreret<br> i vores praksis, at vi nærmest ikke tænker over,<br> at det stammer fra kurset.«', 'logo' => 'aalborg.png',
  'name' => '<strong>Sysser Nielsen</strong> – Konstitueret afdelingsleder', 'role' => 'Uddannelseshuset, Job og Social<br>Aalborg Kommune',
  'btn_text' => 'Læs casen fra Aalborg', 'btn_href' => '/uddannelsesprogram-for-kommunale-medarbejdere-der-arbejder-med-ungeloeft-initiativet/',
]); ?>

<!-- Sådan går vi til opgaverne -->
<section class="sg-gk-topics sg-ar-how" aria-labelledby="acHowTitle">
  <div class="sg-wrap">
    <div class="sg-headline"><h2 class="sg-h2" id="acHowTitle">Sådan går vi til alle opgaver i Simply Guiding Academy</h2></div>
    <ul class="sg-gk-topics__grid sg-gk-topics__grid--text">
      <?php foreach ($how as $h) : ?>
      <li><span class="sg-gk-ico"><?php echo sg_icon($h[0]); ?></span><h3><?php echo esc_html($h[1]); ?></h3><p><?php echo esc_html($h[2]); ?></p></li>
      <?php endforeach; ?>
    </ul>
  </div>
</section>

<?php

get_template_part('template-parts/team', null, ['title' => 'Holdet bag Simply Guiding Academy', 'id' => 'holdet', 'set' => 'academy']);
get_template_part('template-parts/faq', null, ['title' => 'Ofte stillede spørgsmål', 'items' => [
  ['Kan I tilpasse et forløb til vores kommune, organisation eller virksomhed?', 'Ja. Kurser, temadage, oplæg og supervision kan skræddersys til jeres udfordringer og behov for kompetenceløft.'],
  ['Hvor foregår undervisningen?', 'Det afhænger af forløbet. Grundkurset i IPS foregår hos os i Odense. Temadage, supervision og træning foregår typisk hos jer og ude i praksis.'],
  ['Hvad er forskellen på grundkurset og IPS-konsulentuddannelsen?', 'Grundkurset giver en introduktion til IPS-metoden på to dage. IPS-konsulentuddannelsen er et års uddannelse med en månedlig uddannelsesdag og aktionslæring derimellem – for medarbejdere, der skal arbejde selvstændigt med IPS. Den afsluttes med certificering.'],
  ['Kan man deltage i grundkurset uden forudsætninger?', 'Ja. Grundkurset kræver ingen forudsætninger og er åbent for alle, også selvbetalere. En gang om året udbydes de to dage som online kursus.'],
  ['Hvordan måler I, om et forløb virker?', 'Vi måler ikke på, om deltagerne har været på kursus, men på kvalitet, metodefidelitet og de resultater og effekter, jeres team skaber for og med borgerne.'],
]]);
get_template_part('template-parts/contact-form', null, ['title' => 'Et nyt fagligt ståsted i livet']);
get_template_part('template-parts/site-footer');
get_footer();
