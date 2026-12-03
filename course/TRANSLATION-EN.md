# English version of the course

Every video folder gets English files next to the Dutch ones. The Dutch files stay the source; don't change them.

| Dutch | English |
|---|---|
| `script.md` | `script.en.md` (the recorder reads it with `--lang en`) |
| `walkthrough.md` | `walkthrough.en.md` |
| `transcript.md` | `transcript.en.md` (generated from `script.en.md`: title line, blank line, each `Voice:` text as a paragraph) |
| `screenshots/<file>.png` | `screenshots/en/<file>.png` (same file names; made later on the English demo site) |

## Decisions (user, 2026-11-27)

- **American English** (color, organize, center), matching Craft's own English labels.
- The English videos show **English demo content** on the EN site (`/en/…`) with the **English control panel**. Text typed
  on screen is English. Use the demo names below, so the scripts match the demo content that will be built from them.
- Same rules as the Dutch course (`README.md`, `BRIEF.md`): every video and guide stands on its own, refer to another
  topic by its English title in italics, never by number or "next/previous". No company name; refer to the agency as "us"
  ("let us know"). Name nobody.
- Tone: The Kind Kids tone of voice (skill `the-kind-kids-tone-of-voice`): warm, down to earth, plain words, like a
  colleague showing you something. Address the viewer as "you". No corporate jargon.

## How to translate

- **Translate, don't rewrite.** Same scenes, same facts, same structure, same FAQ. Make it sound natural in English rather
  than word for word; drop Flemish idioms that don't carry over.
- **Voice lines** are written for the ear: no abbreviations, symbols or parentheses. Say "one third" not "1/3", "H two"
  not "H2" (or "heading two"). Keep each Voice line about as long as the Dutch one (the scene timing is about 2.5 words a
  second); English may be a little shorter, never much longer.
- **Captions** (`## n. …`): max ~6 words, sentence case.
- **Script header**: `- **Goal:** … **Audience:** content managers of a Rectangle site. **Language:** English. **Length:**
  about N s.` and `- **Start:** …` with the English demo names.
- **Labels** in bold, as they appear in the **English** control panel. Look them up in `course/tools/glossary-cp-en.tsv`
  (Dutch label → English source string, reverse-mapped from the translation files). When a label isn't there, find the
  English source string: the keys of `translations/nl/site.php`, field/entry type names in `config/project/`, Craft's
  `vendor/craftcms/cms/src/translations/nl/app.php` and the plugins' `vendor/*/*/src/translations/nl/*.php` (the array
  key is the English text). Plugin UI that's English in the Dutch CP (Formie, "Apply", "Cancel") stays as it is.
  Mark a label you couldn't confirm with `[label?]`. Some reverse-mapped labels can be ambiguous (one Dutch word for
  several English strings): check the context.
- Craft's English CP uses title case on some buttons ("Edit Image", "Save as a new entry"): copy the exact string.
- Walkthrough headings: "Frequently asked questions", "See also"; callouts `> **Tip:**` and `> **Note:**`.
- Screenshot placeholders: `![<English alt>](screenshots/en/<same file>.png)` and keep the `<!-- screenshot: … -->`
  comment, translated, and mention the English demo page.
- Dutch-only facts: when a Dutch text is about language itself (Dutch spelling, "kaartje" vs "kaart", the Flemish
  "gsm"), write the English equivalent ("phone"). "Kaartje" is "card". Image formats: "a web format", never WebP/AVIF.
- The multilingual part (12): the demo still has NL / FR / EN. In English the example translates the English page to
  French and Dutch where the Dutch shows NL → FR/EN; keep the facts, swap the direction only where it reads naturally.

## Demo names (Dutch → English)

The club and places keep their names; the rest is translated. Use exactly these.

| Dutch | English |
|---|---|
| De Heidestappers | De Heidestappers (the club's name; you may add "the walking club") |
| Kempen, Heverleebos, Dijle, Leuven, Heikant | unchanged |
| Ardennen | Ardennes |
| Wandelen in de Kempen | Walking in the Kempen |
| Wandelen in de Ardennen | Walking in the Ardennes |
| Wandelen met de hond | Walking with your dog |
| Wandelen met kinderen / met kleine kinderen | Walking with children / with young children |
| Wandelroutes / Routes / Onze routes | Walking routes / Routes / Our routes |
| Onze routes in de Kempen | Our routes in the Kempen |
| Ontdek onze routes | Discover our routes |
| Bekijk alle wandelroutes | See all walking routes |
| Heideroute / De Heideroute | Heath Route / The Heath Route |
| Heideroute: 8 km wandelen door paarse heide | Heath Route: an 8 km walk through purple heather |
| Heiderondje | Heath Loop |
| Route langs de beek | Brook Route |
| Vijverwandeling | Pond Walk |
| Kinderwandelingen / Gezinswandelingen | Children's walks / Family walks |
| Het bospad door de heide | The forest path through the heath |
| Over ons / Onze geschiedenis / Ons team / Onze gidsen / Onze partners | About us / Our history / Our team / Our guides / Our partners |
| Onze vereniging in cijfers | Our club in numbers |
| Contact / Contacteer ons / Contactformulier | Contact / Contact us / Contact form |
| Praktische info / Praktisch / Praktisch voor je wandeling | Practical info / Practical / Practical tips for your walk |
| Parkeren / Parkeren aan het bos / Waar parkeer je? | Parking / Parking by the forest / Where to park? |
| Meer info over parkeren | More about parking |
| Parking Heverleebos | Heverleebos car park |
| Openbaar vervoer | Public transport |
| Wat neem je mee? / Voor je vertrekt / Onderweg / Halverwege | What to bring? / Before you set off / On the way / Halfway |
| Neem water mee / stevige schoenen / Regenjas / Een kleine snack | Bring water / sturdy shoes / Raincoat / A small snack |
| Mag mijn hond mee? / Honden welkom / Waar mag je hond los lopen? | Can I bring my dog? / Dogs welcome / Where can your dog run free? |
| Hond op de heide | Dog on the heath |
| Met kinderen op stap / Met kinderen | Out with the kids / With children |
| Ook met (de) buggy. | Fine with a buggy too. |
| Nieuws / Laatste nieuws / Alle nieuws / Nieuws uit de Kempen | News / Latest news / All news / News from the Kempen |
| Nieuwe route langs de Dijle | New route along the Dijle |
| Nieuwe uitkijkpost aan de bosrand | New lookout at the edge of the forest |
| Winterse wandeltips | Winter walking tips |
| Agenda / Activiteiten / Activiteiten en uitstappen | Calendar / Activities / Activities and outings |
| Ochtendwandeling (in het Heverleebos) | Morning walk (in the Heverleebos) |
| Fotowandeling op de heide | Photo walk on the heath |
| Begeleide wandeling | Guided walk |
| Najaarswandeling 2026 / Zomerwandeling / Oude zomerwandeling | Autumn walk 2026 / Summer walk / Old summer walk |
| Wandel mee in de herfst / Schrijf je in (voor de herfstwandeling) / Inschrijven herfstwandeling | Join our autumn walk / Sign up (for the autumn walk) / Autumn walk sign-up |
| Wandel mee door de paarse heide | Walk with us through the purple heather |
| Fauna en flora / Natuurbeheer / Toegankelijkheid / Vacatures | Wildlife and plants / Nature management / Accessibility / Jobs |
| Afstand / Moeilijkheid / Makkelijk / Gratis | Distance / Difficulty / Easy / Free |
| Wandelkaart (Heideroute) / Routekaart Beekvallei | Walking map (Heath Route) / Route map Brook Valley |
| Download de wandelkaart (PDF, 56 kB) / Download de routekaart | Download the walking map (PDF, 56 kB) / Download the route map |
| Heide bij zonsopgang / Zonsopgang boven de heide, eind augustus | Heath at sunrise / Sunrise over the heath, late August |
| Heidelandschap / Uitzicht bos / Bospad / Paaltje | Heath landscape / Forest view / Forest path / Waymarker post |
| Fotoarchief De Heidestappers | De Heidestappers photo archive |
| Rust uit aan de vijver | Take a break by the pond |
| Vragen over de route? / Vragen over een wandeling? | Questions about the route? / Questions about a walk? |
| Lees de praktische info | Read the practical info |
| Coördinator gezinswandelingen / Wandelaar sinds vorig jaar / Een deelnemer | Family walks coordinator / Walker since last year / A participant |
| Collega Redacteur / Collega Communicatie / Nieuwe Collega | Colleague Editor / Colleague Communications / New Colleague |
| Contentbeheerders (user group) | Content Managers |
| Publieke bestanden / Documenten | Public files / Documents |
| Cookiebeleid / Toegankelijkheidsverklaring | Cookie policy / Accessibility statement |
| Niets gevonden? | Nothing found? |
| Klik hier / Meer info / Meer lezen | Click here / More info / Read more |
| wandelingen@voorbeeld.be, www.voorbeeld.be | walks@example.com, www.example.com |
| Boslaan 1, 3000 Leuven | Boslaan 1, 3000 Leuven (unchanged) |
| Slugs (`wandelen-met-kinderen`, `heideroute`, …) | the English title as a slug (`walking-with-children`, `heath-route`, …) |
| File names (`kaart-heideroute.png`, `uitzicht-bos.jpg`, `IMG_4031.jpg`) | unchanged (files are shared by both languages) |
| Search keywords "trektocht, hike, heidewandeling, lus" | "trek, hike, heath walk, loop" |

Anything else typed on screen: translate it naturally and list it in your report, so it can be added here and to the
English demo content.

## Video titles (Dutch → English)

Use these titles for the `# ` line of the English files and in every cross-reference (*italic* in the guides, spoken
naturally in Voice lines).

| Folder | Dutch | English |
|---|---|---|
| 01-01 | Welkom: hoe deze reeks werkt en waar je hulp vindt | Welcome: how this series works and where to find help |
| 01-02 | Inloggen en je weg vinden in het control panel | Logging in and finding your way in the control panel |
| 01-03 | Inhoud terugvinden: secties, zoeken en het potloodje | Finding content: sections, search and the pencil |
| 02-01 | Een nieuwe pagina aanmaken | Creating a new page |
| 02-02 | De paginaheader invullen: titel, afbeelding, intro en links | Filling in the page header: title, image, intro and links |
| 02-03 | Bekijken terwijl je werkt: Voorbeeld en Bekijken | Seeing your work as you go: Preview and View |
| 02-04 | Opslaan, en wat autosave wel en niet doet | Saving, and what autosave does and doesn't do |
| 02-05 | De slug aanpassen | Changing the slug |
| 02-06 | Een pagina onder een andere zetten | Putting a page under another page |
| 03-01 | Tekst opmaken | Formatting text |
| 03-02 | Tussentitels gebruiken: de kopstructuur | Using subheadings: the heading structure |
| 03-03 | Een knop of link toevoegen | Adding a button or link |
| 03-04 | Goede linkteksten schrijven | Writing good link texts |
| 03-05 | Naar een blok linken met ankers | Linking to a block with anchors |
| 03-06 | Gebroken links opsporen | Finding broken links |
| 04-01 | Rijen en kolommen: het principe | Rows and columns: the idea |
| 04-02 | Een rij toevoegen en een indeling kiezen | Adding a row and picking a layout |
| 04-03 | Rijen instellen | Setting up rows |
| 04-04 | Rijen en kolommen beheren | Managing rows and columns |
| 04-05 | Kopiëren naar een andere pagina | Copying to another page |
| 04-06 | Tekst en afbeelding | Text and image |
| 04-07 | Opvallen: call to action, citaat en cijfers | Standing out: call to action, quote and numbers |
| 04-08 | Naar andere pagina's verwijzen: overzicht en kaartje | Pointing to other pages: overview and card |
| 04-09 | Afbeeldingengalerij en video | Image gallery and video |
| 04-10 | Tabel en veelgestelde vragen | Table and FAQ |
| 04-11 | Formulier en embed | Form and embed |
| 04-12 | Mensen tonen: persoon, team en partners | Showing people: person, team and partners |
| 05-01 | Bestanden uploaden en ordenen in mappen | Uploading files and organizing them in folders |
| 05-02 | Welke afbeelding upload je, en wat doet de site ermee | Which image to upload, and what the site does with it |
| 05-03 | Alt-tekst, bijschrift en copyright | Alt text, caption and copyright |
| 05-04 | Focuspunt en afbeelding bewerken | Focal point and editing an image |
| 05-05 | Een PDF of ander bestand aanbieden | Offering a PDF or other file |
| 06-01 | Online, offline en ingepland | Live, disabled and scheduled |
| 06-02 | Werken met een concept | Working with a draft |
| 06-03 | Een previewlink delen met iemand zonder account | Sharing a preview link with someone without an account |
| 06-04 | Iets ongedaan maken: revisies en de prullenbak | Undoing things: revisions and the trash |
| 06-05 | Met meerdere mensen aan de site werken | Working on the site with several people |
| 07-01 | Bepalen hoe je pagina als kaartje verschijnt | Choosing how your page appears as a card |
| 07-02 | De SEO-tab: titel, beschrijving en delen op sociale media | The SEO tab: title, description and sharing on social media |
| 07-03 | Zoekwoorden toevoegen voor de zoekfunctie op de site | Adding keywords for the site's search |
| 08-01 | De menu's aanpassen | Editing the menus |
| 08-02 | Vaste teksten aanpassen | Editing fixed texts |
| 08-03 | Algemene inhoud op één plek | General content in one place |
| 08-04 | De vaste pagina's | The fixed pages |
| 08-05 | Categorieën beheren | Managing categories |
| 09-01 | Een nieuwsbericht plaatsen | Posting a news item |
| 09-02 | Een activiteit toevoegen aan de agenda | Adding an event to the calendar |
| 10-01 | Een formulier aanpassen en instellen wie een mail krijgt | Editing a form and choosing who gets an email |
| 10-02 | Inzendingen bekijken, exporteren en spam | Viewing and exporting submissions, and spam |
| 11-01 | Een collega toegang geven | Giving a colleague access |
| 11-02 | Een account beheren | Managing an account |
| 12-01 | Een pagina vertalen | Translating a page |
| 12-02 | Nieuwe inhoud naar de andere taal kopiëren | Copying new content to the other language |
| 13-01 | 404's opvolgen en redirects maken | Following up 404s and making redirects |
| 13-02 | De verplichte pagina's | The required pages |

## Course part names

1 Getting started · 2 Making a page · 3 Text and links · 4 The content builder: rows and columns · 5 Images and files ·
6 Publishing and working together · 7 Findability · 8 Navigation and general content · 9 News and calendar · 10 Forms ·
11 Users · 12 Multilingual · 13 After launch

## Asset folders

Asset folders are shared by all sites, but the English videos show English folder names: `demo-content.php --lang=en`
(and `--folders-only`, used by the resets) renames them, the Dutch run renames them back. Craft turns spaces in folder
names into hyphens, so the English names are single words: Wandelroutes → **Routes**, Wandeldag → **Outings**, Nieuws →
**News**, Agenda → **Calendar**, Documenten → **Documents**, Algemeen → **General**; the folder video 05-01 makes is
**Heath** (Dutch: Heideroute). Team and Partners stay. File names stay the same in both languages.

## Extra demo text from the translation (2026-11-27)

Typed or shown on screen in the English scripts; add these to the English demo content. Lines marked OPEN need a decision.

#### Batch E (06-04 … 08-03)
- Acht kilometer door paarse heide, op zijn mooist eind augustus. → Eight kilometers through purple heather, at its best in late August.
- Een lus van acht kilometer langs heide, vijver en bos. Start aan het bezoekerscentrum, met parking en koffie. → An eight kilometer loop past heath, pond and forest. Start at the visitor center, with parking and coffee.
- Met kinderen (menu) → With children; Wandelingen voor gezinnen met jonge kinderen → Walks for families with young children
- Wandelkaart (menu link) → Walking map; wandelingen gevonden → walks found; Meer over ons → More about us
- Collega Redacteur initials CR → CE
- Labels: Navigations (sidebar), Navigate buttons Entry/Url, field URL; Navigate messages raw English "Node added.", "Order updated", "Node removed"; Site settings "Social links", "Mail"
#### Batch D (05-01 … 06-03)
- Asset folders: see "Asset folders" above (Heideroute → Heath); root folder CP string "Public Files"
- Wandelkaart Heideroute (PDF title) → Walking map Heath Route; De route → The route; wandelkaart (linked word) → walking map
- Download de wandelkaart (PDF, 2 MB) → Download the walking map (PDF, 2 MB)
- De heideroute bij zonsopgang: nevel hangt over de heide, achteraan staan dennen. → The Heath Route at sunrise: mist hangs over the heath, with pine trees in the back.
- Lus van 8 km: start aan het bezoekerscentrum, langs de vijver en terug door het bos. → An 8 km loop: start at the visitor center, past the pond and back through the forest.
- Vanaf september met een nieuwe lus langs de vijver. → From September on, with a new loop past the pond.
- Guide "Joris" kept
- OPEN: 05-01 search "heide" scene behaves differently in English.
#### Batch A (01-01 … 02-06)
- Korte, veilige wandelingen met veel te ontdekken voor kleine benen. → Short, safe walks with lots to discover for little legs.
- Slugs: wandelroutes-2 → walking-routes-2; wandelroutes-in-de-winter → walking-routes-in-winter; kinderen-op-stap → out-with-the-kids; wandelen-met-kleine-kinderen → walking-with-young-children; kinderwandelingen → childrens-walks
- Search "beek" → "brook"; Bospad → Forest path
- Asset folders: see "Asset folders" above
#### Batch C (04-04 … 04-12)
- Elke route heeft een eigen kleur… → Every route has its own color…; Praktisch voor je wandeling in de Ardennen → Practical tips for your walk in the Ardennes
- wandelroutes (number label) → walking routes; Lees het volledige interview (met de gids) → Read the full interview (with the guide)
- Een dag op stap met onze gidsen, gefilmd door onze vrijwilligers → A day out with our guides, filmed by our volunteers
- Route / Afstand: 5 km → Route / Distance: 5 km; Contact_NL → Contact_EN (form must exist)
#### Batch B (03-01 … 04-03)
- stevige schoenen → sturdy shoes; zeker → definitely; parkeerplaatsen → parking spaces
- "Wil je weten waar je kan parkeren? Klik hier." → "Want to know where you can park? Click here."; waar je kan parkeren → where you can park
- wandelkaart van de gemeente → the town's walking map; Wandelroutes in de Kempen → Walking routes in the Kempen; Jaarverslag 2025 (PDF) → Annual report 2025 (PDF) (screen reader image)
- Wandelen door de heide → Walking through the heath; Heide, Vennen, Bossen → Heath, Fens, Forests
- Anchors/slugs: #parkeren → #parking, #toegankelijkheid → #accessibility, praktische-info → practical-info
- 03-04 needs an English screen reader image screenshots/en/schermlezer-links.png
#### Batch F (08-04 … 13-02)
- Natuurbeheer → Nature management; Activiteiten → Activities; Begeleide wandeling → Guided walk (categories)
- Contact_NL → Contact_EN; Admin/User Notification NL → EN; Contact Form NL → Contact Form EN (EN stencils exist)
- Organisatie / "Vul je organisatie in" → "Organization" / "Please fill in your organization" (field label in config: Organisation)
- nieuwe-collega@ → new-colleague@example.com; communicatie@ → communications@example.com
- Schrijf je in → Sign up, https://www.example.com/sign-up; dates as "November 14, 2026, 9:00"
- Redirects: /wandelkalender-2024 → /walking-calendar-2024, /agenda → /calendar, /heide → /heath, /wandelroutes/heideroute → /walking-routes/heath-route, /zomer → /summer, pond walk → /en/walking-routes/pond-walk/
- Part 12 runs EN → FR (and NL): needs an English counterpart of run.sh --state=12
