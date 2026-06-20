# EPYC — Linee guida brand & sito

Riferimento per la homepage WordPress/Elementor (`page_id 12`, front page del sito su `http://localhost:8084/`).
Tutti gli asset (logo, font) sono in `wordpress/wp-content/uploads/epyc/`.

---

## 1. Palette colori

Impostata come **Global Colors** nel kit Elementor.

| Ruolo | Nome | HEX | Uso |
|-------|------|-----|-----|
| Primary | Coral | `#F2295B` | CTA principali, accenti, "Dona ora", card Eventi |
| Secondary | Indigo | `#5B5FE3` | Sezione "Unisciti", card Coworking, stat |
| Text | Ink | `#16161D` | Testo scuro, sfondi dark, navbar scrollata |
| Accent | Sun | `#FFC93C` | Eyebrow/label, card Servizi, hover link |
| — | Teal | `#16BAC5` | Card Laboratori, CTA "Vieni a trovarci" |
| — | Paper | `#FBF7F0` | Sfondo chiaro sezioni (Chi siamo / stat) |

**Testo su fondo:**
- Su fondo chiaro (Paper): testo Ink `#16161D`, secondario `#44444C`.
- Su fondo scuro (Ink): testo `#C9C9D1`, attenuato `#9A9AA4`.
- Su card Sun (gialla): testo scuro `#3D2F00` (mai bianco — contrasto insufficiente).

**Gradiente firma** (parola "casa" nell'hero):
`linear-gradient(100deg, #FFC93C, #F2295B 45%, #5B5FE3 92%)`

---

## 2. Tipografia

Due famiglie: **Sharp Grotesk** (brand) + **Space Mono** (utility). Sharp Grotesk caricato via `@font-face` (file `.otf` in `uploads/epyc/`).

| Elemento | Font | Weight | Stile |
|----------|------|--------|-------|
| Titoli (h1–h3, hero) | Sharp Grotesk | **700** | **UPPERCASE**, letter-spacing stretto |
| Body / paragrafi | Sharp Grotesk | **300** (Light) | normale, line-height 1.65 |
| Bottoni | Space Mono | 700 | letter-spacing ~1px |
| Navbar / link | Space Mono | 700 | letter-spacing ~1px |
| Eyebrow / label / numeri stat | Space Mono | 700 | UPPERCASE, letter-spacing 2–3px |

**File font disponibili** (`uploads/epyc/`):
- `SharpGrotesk-Light.otf` → weight 300 (body)
- `SharpGrotesk-Book.otf` → weight 400
- `SharpGrotesk-Medium.otf` → weight 500
- `SharpGrotesk-Bold.otf` → weight 700 (titoli)

> Sorgente completa di tutti i pesi/larghezze: cartella `Sharp_Grotesk` (grade 05→25 = larghezze; qui usata la 20). Space Mono è caricato da Google Fonts via Elementor.

**Regole:**
- Titoli sempre maiuscolo, Sharp Grotesk 700 — eco della geometria del logo EPYC.
- Body sempre Sharp Grotesk Light 300 — niente Inter (rimosso).
- Bottoni e navbar restano Space Mono per il contrasto "tecnico/zine".

---

## 3. Logo

In `uploads/epyc/`:
- `epyc-logo-white.png` — wordmark bianco. Usare su fondo scuro / immagini (navbar, hero).
- `epyc-logo-black.png` — wordmark nero. Usare su fondo chiaro.

Sorgenti vettoriali (`.ai`/`.pdf`) e versione multicolor nella cartella di consegna originale.
Altezza logo in navbar: **34px**. Non distorcere, mantenere proporzioni.

> Nota: il logo "PYC | Villa Trabia" (albero verde) è un sub-brand diverso — **non** usarlo come logo EPYC.

---

## 4. Componenti & motion

- **Bottoni**: pill (`border-radius: 50px`), padding ~18×34px, hover = translateY(-3px) + ombra.
- **Card attività**: color-block, `border-radius: 22px`, hover = lift translateY(-12px) + ombra. Una card per colore = concept "tutti i colori di EPYC".
- **Navbar**: `position: fixed`. Trasparente sopra l'hero → fondo `rgba(22,22,29,.92)` + blur quando `scrollY > 40` (classe `.scrolled`). Mobile (`≤880px`): hamburger → menu slide-in.
- **Scroll reveal**: elementi con classe `.epyc-reveal` (opacity/translateY → visibile via IntersectionObserver). Fallback timer 4s + rispetto di `prefers-reduced-motion`.
- **Anchor**: sezioni con id `top`, `chi`, `spazio`, `cosa`, `unisciti`, `footer`. `scroll-margin-top: 96px` per non finire sotto la navbar fissa.

---

## 5. Dove si modifica

- **CSS/JS globali**: HTML widget in cima alla pagina (container `#epyc-util`) — blocco `<style>` + script reveal/navbar.
- **Colori/tipografia globali**: Elementor → Site Settings → Global Colors / Global Fonts.
- **Template pagina**: Elementor Canvas (`_wp_page_template = elementor_canvas`) — nessun header/footer del tema.
- Editor: `http://localhost:8084/wp-admin/post.php?post=12&action=elementor`

---

## 6. Componenti riutilizzabili (Elementor Templates)

Header e footer sono salvati come **container template** nella libreria Elementor — riusabili su qualsiasi pagina.

| Componente | Template | ID | Pagina sorgente (draft) |
|------------|----------|----|-----|
| Header / navbar | EPYC Header | `55` | `EPYC — Footer Template` (id `40`) |
| Footer | EPYC Footer | `51` | `EPYC — Footer Template` (id `40`) |

**Come inserirli in una nuova pagina:**
1. Modifica la pagina con Elementor (template **Elementor Canvas** per full-width senza header/footer del tema).
2. Icona cartella (Add Template) → tab **My Templates** → scegli *EPYC Header* / *EPYC Footer* → Insert.
3. Header: inseriscilo in cima; Footer: in fondo.

**Self-contained**: ogni template porta con sé il proprio `<style>` (incl. `@font-face` Sharp Grotesk e `@import` Space Mono) e `<script>` — funziona anche su pagine senza lo style globale dell'home.

> Nota tecnica: `apply-template` di Elementor **scarta i CSS classes** a livello di container. Per questo header e footer non dipendono da classi sul container: gli stili usano classi inline nel markup (`.epyc-nav`, `.epyc-foot-links`) e impostazioni native (bordi, padding). Se modifichi un componente, aggiorna la pagina sorgente (id `40`) e ri-salva il template.

**Anchor usati dall'header**: `#chi`, `#spazio`, `#cosa`, `#footer`, `#unisciti`. Su un sito multi-pagina sostituiscili con URL reali delle pagine.

---

## 7. Immagini

Attualmente foto placeholder con licenza CC (Openverse/Flickr), attribuzione salvata nella didascalia di ogni allegato in Media Library. **Sostituire con foto reali EPYC** prima del go-live.
