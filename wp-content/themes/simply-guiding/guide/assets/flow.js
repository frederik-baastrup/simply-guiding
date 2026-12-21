// Fælles motor. Hver side sætter sit eget window.FLOW, før denne fil indlæses
const { STEPS, MODULES, FAQ } = window.FLOW;

const $ = id => document.getElementById(id);
const welcome = $("welcome"), quiz = $("quiz"), result = $("result");
const topbar = $("topbar"), pager = $("pager"), bar = $("bar");
const reduceMotion = matchMedia("(prefers-reduced-motion: reduce)").matches;
const KEYS = "12345";
const TICK = '<span class="check" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg></span>';
// Fra simplyguiding.dk/om-os
const TEAM = [
  { name: "Lars Olaf Nielsen", title: "Direktør", phone: "51 90 56 06", img: "assets/team/lars.jpg" },
  { name: "Marlene Mohn Ishøi", title: "Driftsdirektør", phone: "51 90 96 03", img: "assets/team/marlene.jpg" },
];
const answers = {};
let current = -1; // -1 er velkomsten, STEPS.length er resultatet
let busy = false, timer;
let editing = false; // sat, når man retter et svar fra forslaget
let sent = false;
const contact = { org: "", name: "", phone: "", email: "", website: "" };
const PROMISE = "Vi kontakter dig inden for to arbejdsdage til en uforpligtende dialog om jeres behov og mulighederne for et samarbejde.";

// Måling i Simply Guidings egen Matomo, uden cookies. Svar og kontaktoplysninger sendes aldrig med
const measured = location.protocol === "https:" || location.hostname === "127.0.0.1";
const paq = window._paq = window._paq || [];
const tracked = new Set();
function track(action) {
  if (!measured || tracked.has(action)) return;
  tracked.add(action);
  paq.push(["trackEvent", "Leadgenerator", action, FLOW.area]);
}
if (measured) {
  const base = "https://simplyguiding.dk/wp-content/";
  paq.push(["disableCookies"], ["setCustomUrl", location.origin + location.pathname], ["setReferrerUrl", document.referrer.split(/[?#]/)[0]],
    ["setTrackerUrl", base + "plugins/matomo/app/matomo.php"], ["setSiteId", "1"], ["trackPageView"]);
  document.head.append(Object.assign(document.createElement("script"), { async: true, src: base + "uploads/matomo/matomo.js" }));
}

function el(tag, props = {}, ...children) {
  const node = Object.assign(document.createElement(tag), props);
  node.append(...children);
  return node;
}

const isAnswered = step => step.multi ? answers[step.key]?.length > 0 : !!answers[step.key];
const isPicked = (step, value) => step.multi ? !!answers[step.key]?.includes(value) : answers[step.key] === value;
const labelOf = step => step.options.filter(o => isPicked(step, o.value)).map(o => o.label).join(", ");
const firstOpen = () => { const i = STEPS.findIndex(s => !isAnswered(s)); return i === -1 ? STEPS.length : i; };

// push: læg skærmen i browserens historik, så dens egen tilbageknap også bevarer svarene
function show(i, dir = "up", push = true) {
  if (push && i !== current) history.pushState({ step: i }, "", location.pathname + location.search);
  if (i === 0 && push) track("1 Startet");
  if (i === STEPS.length) track("2 Forslag vist");
  current = i;
  const inQuiz = i >= 0 && i < STEPS.length;
  welcome.hidden = i !== -1;
  topbar.hidden = i === -1;
  quiz.hidden = !inQuiz;
  pager.hidden = !inQuiz;
  result.hidden = i !== STEPS.length;
  document.body.classList.toggle("app", i < STEPS.length);
  bar.style.width = `${(Math.max(i, 0) / STEPS.length) * 100}%`;
  if (i === STEPS.length) editing = false;
  if (inQuiz) renderStep(dir);
  if (i === STEPS.length) renderResult();
  window.scrollTo(0, 0);
}

function renderStep(dir) {
  const step = STEPS[current];
  $("prev").setAttribute("aria-label", current === 0 ? "Tilbage til forsiden" : "Forrige spørgsmål");
  $("next").hidden = !isAnswered(step);
  $("next").firstChild.textContent = editing ? "Se forslaget" : "Næste";

  const titleId = `q-${step.key}`;
  const choices = el("div", { className: `choices n${step.options.length}`, role: step.multi ? "group" : "radiogroup" });
  choices.setAttribute("aria-labelledby", titleId);
  step.options.forEach((opt, n) => {
    const btn = el("button", { type: "button", className: "choice", role: step.multi ? "checkbox" : "radio" });
    btn.setAttribute("aria-checked", isPicked(step, opt.value));
    btn.append(el("span", {}, el("b", { textContent: opt.label }), el("span", { className: "sub", textContent: opt.text })));
    btn.insertAdjacentHTML("beforeend", TICK);
    btn.addEventListener("click", () => choose(n));
    choices.append(btn);
  });

  const no = el("p", { className: "q-no", textContent: `Spørgsmål ${current + 1} af ${STEPS.length}` });
  const title = el("h2", { id: titleId, tabIndex: -1, textContent: step.title });

  quiz.replaceChildren(el("div", { className: `q ${reduceMotion ? "" : `enter-${dir}`}` },
    no, title,
    el("p", { className: "hint", textContent: step.hint }),
    choices,
    el("p", { className: "keys-hint", innerHTML: `Du kan også bruge tasterne <kbd>1</kbd>–<kbd>${step.options.length}</kbd>` }),
  ));
  title.focus({ preventScroll: true });
}

function choose(n) {
  if (busy) return;
  const step = STEPS[current];
  const choices = quiz.querySelector(".choices");
  const buttons = [...choices.children];
  const value = step.options[n].value;
  sent = false;

  // Flere svar: slå til og fra, og gå først videre med »Næste«
  if (step.multi) {
    const picked = step.options.map(o => o.value).filter(v => isPicked(step, v) !== (v === value));
    answers[step.key] = picked;
    buttons[n].setAttribute("aria-checked", picked.includes(value));
    $("next").hidden = !picked.length;
    return;
  }

  // Ét svar: blinker kort som bekræftelse og går så videre
  answers[step.key] = value;
  buttons.forEach((b, i) => b.setAttribute("aria-checked", i === n));
  choices.classList.add("locked");
  busy = true;
  timer = setTimeout(() => {
    busy = false;
    // Har man rettet et tidligere svar, springer man til det første ubesvarede
    show(firstOpen(), "up");
  }, reduceMotion ? 0 : 420);
}

// Nulstiller alle svar og går tilbage til forsiden
function restart() {
  Object.keys(answers).forEach(k => delete answers[k]);
  editing = sent = false;
  show(-1);
}

// Del linket til forslaget. På iPad og telefon med delemenuen, ellers kopieres linket
async function share(btn) {
  const url = location.href;
  const label = btn.querySelector("span");
  if (navigator.share) {
    try { await navigator.share({ title: FLOW.shareTitle, url }); } catch {}
    return;
  }
  try {
    await navigator.clipboard.writeText(url);
    label.textContent = "Linket er kopieret";
  } catch {
    label.textContent = "Kopiér linket fra adresselinjen";
  }
  setTimeout(() => { label.textContent = "Del med din leder"; }, 2500);
}

function caseBox(c) {
  if (!c) return [];
  return [el("figure", { className: "case" },
    el("span", { className: "label", textContent: c.label }),
    ...(c.text ? [el("p", { textContent: c.text })] : []),
    ...(c.quote ? [el("blockquote", { textContent: c.quote })] : []),
    ...(c.by ? [el("figcaption", { textContent: c.by })] : []),
  )];
}

// Mailen som reserve, hvis siden ikke kan sende henvendelsen
function mailLink(plan) {
  const body = ["Hej Simply Guiding", "", FLOW.mailIntro, "",
    `${FLOW.orgLabel}: ${contact.org}`, `Navn: ${contact.name}`, `Telefon: ${contact.phone}`, ...(contact.email ? [`E-mail: ${contact.email}`] : []), "",
    ...STEPS.map(s => `${s.title} ${labelOf(s)}`), "",
    "Forslag:", ...plan.map(p => `${p.title}: ${p.items.map(id => MODULES[id].name).join(", ")}`),
  ].join("\n");
  return `mailto:kontakt@simplyguiding.dk?subject=${encodeURIComponent(FLOW.mailSubject)}&body=${encodeURIComponent(body)}`;
}

function contactForm(plan) {
  const box = el("section", { className: "send" });
  const thanks = () => {
    const h = el("h3", { tabIndex: -1, textContent: "Tak, vi har modtaget jeres forslag" });
    box.replaceChildren(h, el("p", { textContent: PROMISE }));
    return h;
  };
  if (sent) { thanks(); return box; }

  const field = (key, label, props) => {
    const input = el("input", { name: key, value: contact[key], maxLength: 200, ...props });
    input.addEventListener("input", () => { contact[key] = input.value; });
    return el("label", {}, el("span", { textContent: label }), input);
  };
  const trap = field("website", "Lad feltet stå tomt", { tabIndex: -1, autocomplete: "off" });
  trap.className = "trap";
  trap.setAttribute("aria-hidden", "true");

  const submit = el("button", { type: "submit", className: "btn", textContent: "Send til Simply Guiding" });
  const status = el("p", { className: "send-status" });
  status.setAttribute("role", "alert");
  const phone = { type: "tel", autocomplete: "tel", required: true, maxLength: 40, pattern: "(?:[^0-9]*[0-9]){8,}[^0-9]*", title: "Skriv et telefonnummer med mindst otte cifre" };
  const form = el("form", {},
    el("div", { className: "fields" },
      field("org", FLOW.orgLabel, { autocomplete: "organization", required: true }),
      field("name", "Dit navn", { autocomplete: "name", required: true }),
      field("phone", "Telefon", phone),
      field("email", "E-mail (valgfrit)", { type: "email", autocomplete: "email" }),
      trap,
    ),
    el("p", { className: "small", textContent: "Vi bruger kun oplysningerne til at kontakte dig om henvendelsen." }),
    submit, status,
  );
  form.addEventListener("submit", async e => {
    e.preventDefault();
    if (submit.disabled) return;
    submit.disabled = true;
    submit.textContent = "Sender …";
    status.replaceChildren();
    try {
      const res = await fetch("/api/send", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
          ...contact, area: FLOW.area,
          answers: STEPS.map(s => ({ short: s.short, answer: labelOf(s) })),
          plan: plan.map(p => ({ title: p.title, items: p.items.map(id => MODULES[id].name).join(", ") })),
        }),
        signal: AbortSignal.timeout(15000),
      });
      if (!res.ok || !(await res.json()).ok) throw new Error();
      sent = true;
      track("3 Sendt");
      thanks().focus();
    } catch {
      submit.disabled = false;
      submit.textContent = "Prøv igen";
      status.append("Vi kunne ikke sende forslaget herfra. ", el("a", { href: mailLink(plan), textContent: "Send det som mail i stedet", onclick: () => track("3 Åbnet som mail") }), ".");
    }
  });
  box.append(el("h3", { textContent: "Send forslaget til os" }), el("p", { textContent: PROMISE }), form);
  return box;
}

function renderResult() {
  const plan = FLOW.buildPlan(answers);

  const timeline = el("ol", { className: "timeline" });
  plan.forEach((phase, i) => {
    timeline.append(el("li", { className: "phase" },
      el("span", { className: "phase-no", textContent: i + 1 }),
      el("div", {},
        el("h3", { textContent: phase.title }),
        el("p", { className: "when", textContent: phase.when }),
        el("p", { className: "why", textContent: phase.why }),
        el("div", { className: "modules" }, ...phase.items.map(id => el("div", { className: "module" }, el("b", { textContent: MODULES[id].name }), el("p", { textContent: MODULES[id].text })))),
      ),
    ));
  });

  // Svarene, med mulighed for at rette hvert enkelt
  const list = el("dl");
  STEPS.forEach((step, i) => {
    const edit = el("button", { type: "button", textContent: "Ret" });
    edit.setAttribute("aria-label", `Ret ${step.short.toLowerCase()}`);
    edit.addEventListener("click", () => { editing = true; show(i, "down"); });
    list.append(el("dt", { textContent: step.short }), el("dd", { textContent: labelOf(step) }), edit);
  });

  const again = el("button", { type: "button", className: "btn ghost", textContent: "Start forfra" });
  again.addEventListener("click", restart);

  const title = el("h2", { tabIndex: -1, textContent: FLOW.resultTitle(answers) });
  const no = el("p", { className: "q-no", textContent: "Jeres forslag" });

  // Svarene i adressen, så forslaget kan deles og åbnes igen
  if (FLOW.shareAnswers) history.replaceState({ step: STEPS.length }, "", "#" + new URLSearchParams(answers).toString());

  const shareBtn = el("button", { type: "button", className: "nav-btn" });
  shareBtn.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 15V3M7 8l5-5 5 5"/><path d="M5 12v7a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-7"/></svg><span>Del med din leder</span>';
  shareBtn.addEventListener("click", () => share(shareBtn));
  const printBtn = el("button", { type: "button", className: "nav-btn" });
  printBtn.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9V3h12v6"/><rect x="3" y="9" width="18" height="8" rx="2"/><path d="M6 14h12v7H6z"/></svg><span>Print eller gem som PDF</span>';
  printBtn.addEventListener("click", () => window.print());

  const faq = el("section", { className: "faq" },
    el("h3", { textContent: "Det spørger mange om" }),
    el("div", { className: "faq-list" }, ...FAQ.map(([q, a]) => el("details", {}, el("summary", { textContent: q }), el("p", { textContent: a })))),
  );

  const contactTitle = FLOW.contactTitles?.[answers.timing] ?? (answers.timing === "snart"
    ? FLOW.contactTitleSoon
    : FLOW.contactTitle);

  result.replaceChildren(el("div", { className: `result-inner ${reduceMotion ? "" : "enter-up"}` },
    el("img", { className: "print-logo", src: "assets/logo.svg", alt: "Simply Guiding" }),
    no, title,
    el("p", { className: "lead", textContent: FLOW.lead }),
    el("div", { className: "answers" }, el("h3", { textContent: "Forslaget bygger på jeres svar" }), el("p", { className: "edit-hint", textContent: "Du kan rette et svar her. De andre bliver stående." }), list),
    el("div", { className: "share" }, ...(FLOW.shareAnswers ? [shareBtn] : []), printBtn),
    timeline,
    ...[FLOW.case?.(answers)].flat().flatMap(caseBox),
    faq,
    el("section", { className: "contact" },
      el("div", {},
        el("h3", { textContent: contactTitle }),
        el("div", { className: "people" }, ...TEAM.map(p => el("div", { className: "person" },
          el("img", { src: p.img, alt: "", width: 240, height: 240 }),
          el("div", {}, el("b", { textContent: p.name }), el("span", { textContent: p.title }), el("a", { href: `tel:+45${p.phone.replaceAll(" ", "")}`, textContent: p.phone })),
        ))),
      ),
    ),
    contactForm(plan),
    el("div", { className: "cta" }, again),
    FLOW.draft ? el("p", { className: "draft", textContent: FLOW.draft }) : "",
  ));
  bar.style.width = "100%";
  title.focus({ preventScroll: true });
}

$("start").addEventListener("click", () => show(0));
// Tilbage: forrige spørgsmål, eller forsiden fra det første
$("prev").addEventListener("click", () => show(current - 1, "down"));
$("restart").addEventListener("click", restart);
$("next").addEventListener("click", () => {
  if (busy || current < 0 || !isAnswered(STEPS[current])) return;
  show(editing ? firstOpen() : current + 1, "up");
});

// Tastatur: Enter starter, tallene vælger, pilene skifter spørgsmål
document.addEventListener("keydown", e => {
  if (e.metaKey || e.ctrlKey || e.altKey) return;
  if (current === -1 && e.key === "Enter") { e.preventDefault(); show(0); return; }
  if (current < 0 || current >= STEPS.length) return;
  const n = KEYS.indexOf(e.key.toUpperCase());
  if (n > -1 && n < STEPS[current].options.length) { e.preventDefault(); choose(n); }
  else if (e.key === "ArrowUp" || e.key === "Escape") { e.preventDefault(); $("prev").click(); }
  else if (e.key === "ArrowDown" || (e.key === "Enter" && e.target.tagName !== "BUTTON")) { e.preventDefault(); $("next").click(); }
});

// Ved print skal svarene under »Det spørger mange om« med
addEventListener("beforeprint", () => document.querySelectorAll(".faq details").forEach(d => d.open = true));

// Browserens tilbage og frem. Man kan ikke springe forbi et ubesvaret spørgsmål
addEventListener("popstate", e => {
  clearTimeout(timer);
  busy = editing = false;
  show(Math.min(e.state?.step ?? -1, firstOpen()), "down", false);
});

// Åbner et delt link direkte på forslaget, hvis alle svar er gyldige
const shared = new URLSearchParams(location.hash.slice(1));
const sharedValues = s => (s.multi ? (shared.get(s.key) ?? "").split(",") : [shared.get(s.key)]);
if (FLOW.shareAnswers && STEPS.every(s => sharedValues(s).every(v => s.options.some(o => o.value === v)))) {
  STEPS.forEach(s => { answers[s.key] = s.multi ? sharedValues(s) : shared.get(s.key); });
  history.replaceState({ step: STEPS.length }, "");
  show(STEPS.length, "up", false);
} else {
  history.replaceState({ step: -1 }, "");
  show(-1, "up", false);
}
