// ─────────────────────────────────────────────────────────────────────────────
// Layout „Leiste“ – wird von main.c eingebunden (Build mit LAYOUT=leiste)
//
// Varianten (eigene Builds, gleiche Datei):
//   leiste_links  Leiste links, Uhrzeit rechts
//   leiste_hell   weißer Hauptbereich mit schwarzen Ziffern, Leiste schwarz
//   leiste_farbe  Leiste in Limette mit schwarzer Schrift, Säulen in einer Mulde
//   leiste_ringe  statt der Säulen zwei Ringe mit dem Wert in der Mitte
//
//                    ┌──────┐   „Säulen“ im Stil von TimeStyle: links die
//      1 8           │  DI  │   Uhrzeit groß und gestapelt (Stunden weiß,
//                    │ [27] │   Minuten Limette), rechts eine Seitenleiste mit
//                    │ OKT  │   Widgets: oben das Datum, in der Mitte die beiden
//      4 7           │ ▮  ▮ │   Säulen (Kalorien wie der Tagesbalken, Schritte
//                    │ ▮  ▮ │   bis zum Ziel) mit ihren Werten, unten die
//                    │1.290 │   Aktivkalorien.
//   [Warnsymbole]    │ 8,4k │
//                    │ ⚡320 │
//                    └──────┘
// ─────────────────────────────────────────────────────────────────────────────
#include "layout_kit.h"

// Ziffern der Uhrzeit als Bild (Space Grotesk Bold, resources/images/ziffern_*.png):
// eigene Schriften dürfen im SDK nicht so groß sein. Breite und Lage jeder Ziffer
// im Streifen; erzeugt mit einem Canvas-Skript aus der Schrift.
#if defined(PBL_PLATFORM_EMERY)
  #define ZF_H 79   // Schriftgröße 108 px
  static const uint16_t ZF_X[10] = { 0, 61, 102, 158, 216, 280, 338, 396, 451, 511 };
  static const uint8_t  ZF_W[10] = { 60, 40, 55, 57, 63, 57, 57, 54, 59, 57 };
#else
  #define ZF_H 57   // Schriftgröße 78 px
  static const uint16_t ZF_X[10] = { 0, 44, 74, 115, 157, 204, 246, 288, 328, 372 };
  static const uint8_t  ZF_W[10] = { 43, 29, 40, 41, 46, 41, 41, 39, 43, 41 };
#endif
static GBitmap *s_ziffern;
static GBitmap *s_ziffer[10];

// Zwei Ziffern mittig im Bereich x0 … x0 + w ab y, in Farbe col
static void draw_digit_pair(GContext *ctx, char a, char b, int x0, int w, int y, GColor col) {
  int da = a - '0', db = b - '0', gap = s_w >= 200 ? 6 : 4;
  if (da < 0 || da > 9 || db < 0 || db > 9) return;
  int x = x0 + (w - ZF_W[da] - gap - ZF_W[db]) / 2;
  graphics_context_set_compositing_mode(ctx, GCompOpSet);   // transparenter Hintergrund
  for (int k = 0; k < 2; k++) {
    int d = k ? db : da;
    GColor *pal = gbitmap_get_palette(s_ziffer[d]);
    if (pal) pal[1] = col;
    graphics_draw_bitmap_in_rect(ctx, s_ziffer[d], GRect(x, y, ZF_W[d], ZF_H));
    x += ZF_W[d] + gap;
  }
  graphics_context_set_compositing_mode(ctx, GCompOpAssign);
}

#define LEISTE_SEG 10

#if defined(LAYOUT_LEISTE_LINKS)
  #define LEISTE_LINKS
#elif defined(LAYOUT_LEISTE_HELL)
  #define LEISTE_HELL
#elif defined(LAYOUT_LEISTE_FARBE)
  #define LEISTE_FARBE
#elif defined(LAYOUT_LEISTE_RINGE)
  #define LEISTE_RINGE
#endif

// Hauptbereich: Hintergrund, Stunden, Minuten, Fehler, Hinweise
#if defined(LEISTE_HELL)
  #define COL_MAIN     GColorWhite
  #define COL_HH       GColorBlack
  #define COL_MM       PBL_IF_COLOR_ELSE(GColorIslamicGreen, GColorBlack)
  #define COL_MAIN_ERR PBL_IF_COLOR_ELSE(GColorRed, GColorBlack)
  #define COL_MAIN_MUT PBL_IF_COLOR_ELSE(GColorDarkGray, GColorBlack)
#else
  #define COL_MAIN     COL_BG
  #define COL_HH       COL_TEXT
  #define COL_MM       COL_ACCENT
  #define COL_MAIN_ERR COL_DANGER
  #define COL_MAIN_MUT COL_MUTED
#endif

// Leiste: Hintergrund, Schrift, Schritte, „drüber“, Aktivkalorien
#if defined(LEISTE_FARBE)
  #define COL_SIDE       COL_ACCENT
  #define COL_ON_SIDE    GColorBlack
  #define COL_SIDE_STEPS GColorBlack
  #define COL_SIDE_OVER  PBL_IF_COLOR_ELSE(GColorDarkCandyAppleRed, GColorBlack)
  #define COL_SIDE_AKT   GColorBlack
#else
  #if defined(LEISTE_HELL)
    #define COL_SIDE     GColorBlack
  #else
    #define COL_SIDE     PBL_IF_COLOR_ELSE(GColorDarkGray, GColorBlack)   // Schwarzweiß: mit Rahmen
  #endif
  #define COL_ON_SIDE    GColorWhite
  #define COL_SIDE_STEPS COL_ACCENT
  #define COL_SIDE_OVER  PBL_IF_COLOR_ELSE(GColorMelon, GColorWhite)
  #define COL_SIDE_AKT   PBL_IF_COLOR_ELSE(GColorPictonBlue, GColorWhite)
#endif

// Leere Segmente: schwarz auf der grauen Leiste, sonst grau (auf Schwarz bzw. in der Mulde)
#if defined(LEISTE_HELL) || defined(LEISTE_FARBE)
  #define COL_SEG_OFF COL_TRACK
#else
  #define COL_SEG_OFF COL_BG
#endif

static void fill_poly(GContext *ctx, GPoint *pts, int n, GColor col) {
  GPath path = { .num_points = n, .points = pts, .rotation = 0, .offset = GPointZero };
  graphics_context_set_fill_color(ctx, col);
  gpath_draw_filled(ctx, &path);
}

// Ein Segment der Säule (Index i von unten)
static GRect seg_rect(GRect r, int i) {
  int y0 = r.origin.y + r.size.h - (i + 1) * r.size.h / LEISTE_SEG;
  int y1 = r.origin.y + r.size.h - i * r.size.h / LEISTE_SEG;
  return GRect(r.origin.x, y0 + 1, r.size.w, y1 - y0 - 2);
}

static void fill_seg(GContext *ctx, GRect seg, GColor col) {
  graphics_context_set_fill_color(ctx, col);
  graphics_fill_rect(ctx, seg, 2, GCornersAll);
}

// Kalorien-Säule wie in „Säulen“: gegessen weiß, frei dunkel, Bonus blau, drüber orange
static inline void draw_kcal_col(GContext *ctx, GRect r, bool valid) {
  const int n = LEISTE_SEG;
  int n_goal = 0, n_basis = 0, n_eat = 0;
  if (valid) {
    KcalParts p = kcal_parts();
    int aktiv = s_aktiv > 0 ? (s_aktiv < s_goal ? s_aktiv : s_goal) : 0;
    n_goal  = (p.goal * n + p.tot / 2) / p.tot;
    if (p.over && n_goal >= n) n_goal = n - 1;           // drüber → mindestens ein oranges Segment
    n_basis = ((p.goal - aktiv) * n + p.tot / 2) / p.tot;
    if (aktiv > 0 && n_basis >= n_goal) n_basis = n_goal - 1;
    n_eat   = (p.eat * n + p.tot / 2) / p.tot;
    if (s_eaten > 0 && n_eat == 0) n_eat = 1;
    if (s_rest > 0 && n_eat >= n_goal) n_eat = n_goal - 1;   // noch etwas frei → sichtbar
    if (s_rest <= 0 && s_eaten >= s_goal) n_eat = n_goal;    // genau im Ziel → voll
  }
  for (int i = 0; i < n; i++) {
    GRect seg = seg_rect(r, i);
    if (!valid)            fill_seg(ctx, seg, COL_SEG_OFF);
    else if (i >= n_goal)  fill_seg(ctx, seg, COL_DANGER);
    else if (i < n_eat)    fill_seg(ctx, seg, COL_EATEN);
    else if (i >= n_basis) fill_seg(ctx, seg, COL_BONUS);
    else                   fill_seg(ctx, seg, COL_SEG_OFF);
    #if !defined(PBL_COLOR)
      if (valid && i < n_goal && i >= n_eat && i >= n_basis) {   // Schwarzweiß: Bonus als Rahmen
        graphics_context_set_stroke_color(ctx, COL_TEXT);
        graphics_draw_rect(ctx, seg);
      }
    #endif
  }
}

static inline void draw_steps_col(GContext *ctx, GRect r) {
  int steps = s_steps < 0 ? 0 : s_steps;
  int on = (steps * LEISTE_SEG + s_step_goal / 2) / s_step_goal;
  if (on > LEISTE_SEG) on = LEISTE_SEG;
  for (int i = 0; i < LEISTE_SEG; i++) {
    fill_seg(ctx, seg_rect(r, i), i < on ? COL_ACCENT : COL_SEG_OFF);
    #if !defined(PBL_COLOR)
      graphics_context_set_stroke_color(ctx, COL_TEXT);
      graphics_draw_rect(ctx, seg_rect(r, i));
    #endif
  }
}

#if defined(LEISTE_RINGE)
// Bogen von a bis b (Anteile von tot), 0 = oben, im Uhrzeigersinn
static void ring_arc(GContext *ctx, GRect r, int th, int a, int b, int tot, GColor col) {
  if (b <= a || tot <= 0) return;
  graphics_context_set_fill_color(ctx, col);
  graphics_fill_radial(ctx, r, GOvalScaleModeFitCircle, th,
                       TRIG_MAX_ANGLE * a / tot, TRIG_MAX_ANGLE * b / tot);
}

static void ring_track(GContext *ctx, GRect r, int th) {
  ring_arc(ctx, r, th, 0, 1, 1, COL_SEG_OFF);
  #if !defined(PBL_COLOR)
    GPoint c = grect_center_point(&r);
    graphics_context_set_stroke_color(ctx, COL_TEXT);
    graphics_draw_circle(ctx, c, r.size.w / 2);
    graphics_draw_circle(ctx, c, r.size.w / 2 - th);
  #endif
}

// Kalorienring mit den Abschnitten des Tagesbalkens
static void draw_kcal_ring(GContext *ctx, GRect r, int th, bool valid) {
  ring_track(ctx, r, th);
  if (!valid) return;
  KcalParts p = kcal_parts();
  ring_arc(ctx, r, th, p.bon0, p.goal, p.tot, COL_BONUS);
  ring_arc(ctx, r, th, 0, p.eat, p.tot, COL_EATEN);
  if (p.over) ring_arc(ctx, r, th, p.goal, p.tot, p.tot, COL_DANGER);
}

static void draw_steps_ring(GContext *ctx, GRect r, int th) {
  ring_track(ctx, r, th);
  int steps = s_steps < 0 ? 0 : s_steps;
  ring_arc(ctx, r, th, 0, steps < s_step_goal ? steps : s_step_goal, s_step_goal, COL_ACCENT);
}
#endif

// Warnsymbole im Hauptbereich (auf Weiß in einer schwarzen Pille)
static void main_icons(GContext *ctx, int x, int y, int w, bool big) {
  #if defined(LEISTE_HELL)
    graphics_context_set_fill_color(ctx, GColorBlack);
    graphics_fill_rect(ctx, GRect(x - 5, y - 3, w + 10, ICON_H(big) + 6), (ICON_H(big) + 6) / 2, GCornersAll);
  #endif
  draw_warn_icons(ctx, x, y, big);
}

static void canvas_update(Layer *layer, GContext *ctx) {
  GRect b = layer_get_bounds(layer);
  s_w = b.size.w; s_h = b.size.h;
  bool big = s_w >= 200;

  graphics_context_set_fill_color(ctx, COL_MAIN);
  graphics_fill_rect(ctx, b, 0, GCornerNone);

  int sw = SX(60), main_w = s_w - sw;
  #if defined(LEISTE_LINKS)
    int sx = 0, mx = sw;                   // Seitenleiste links
  #else
    int sx = main_w, mx = 0;               // Seitenleiste rechts
  #endif

  // ── Uhrzeit: Stunden über Minuten, mittig im Hauptbereich ──
  int gap_t = big ? 14 : 10;
  // Block mittig über dem Fuß; stehen dort Fehler und Warnsymbole übereinander, mehr Platz
  bool two_lines = warn_icons_width(big) && (sync_error() || !synced_today());
  int foot  = (big ? 20 : 14) + (two_lines ? ICON_H(big) + 6 : 0);
  int y_hh  = (s_h - foot - 2 * ZF_H - gap_t) / 2;
  if (y_hh < 2) y_hh = 2;
  draw_digit_pair(ctx, s_time_buf[0], s_time_buf[1], mx, main_w, y_hh, COL_HH);
  draw_digit_pair(ctx, s_time_buf[3], s_time_buf[4], mx, main_w, y_hh + ZF_H + gap_t, COL_MM);

  // ── Fuß im Hauptbereich: Warnsymbole bzw. Sync-Fehler ──
  GFont f_info = fonts_get_system_font(big ? FONT_KEY_GOTHIC_14_BOLD : FONT_KEY_GOTHIC_09);
  int fy = s_h - (big ? 20 : 14);
  const char *err = sync_error();
  int icons_w = warn_icons_width(big);
  int ix = mx + (main_w - icons_w) / 2;
  if (err) {
    draw_text(ctx, err, f_info, GRect(mx + SX(6), fy, main_w - SX(10), 18), COL_MAIN_ERR, GTextAlignmentCenter);
  } else if (!synced_today()) {
    draw_text(ctx, "Noch kein Sync heute", f_info, GRect(mx + SX(6), fy, main_w - SX(10), 18), COL_MAIN_MUT, GTextAlignmentCenter);
  } else if (icons_w) {
    main_icons(ctx, ix, s_h - ICON_H(big) - (big ? 9 : 6), icons_w, big);   // Abstand zum Displayrand
  }
  if (icons_w && (err || !synced_today())) {   // Symbole dann darüber
    main_icons(ctx, ix, fy - ICON_H(big) - 4, icons_w, big);
  }

  // ── Seitenleiste ──
  graphics_context_set_fill_color(ctx, COL_SIDE);
  graphics_fill_rect(ctx, GRect(sx, 0, sw, s_h), 0, GCornerNone);
  #if !defined(PBL_COLOR)
    graphics_context_set_fill_color(ctx, COL_TEXT);
    graphics_fill_rect(ctx, GRect(sx ? sx : sw - 1, 0, 1, s_h), 0, GCornerNone);
  #endif
  int cx = sx + sw / 2;

  // Datum: Wochentag, Tag im Kästchen, Monat (wie das TimeStyle-Datum)
  char buf[16];
  GFont f_wd  = fonts_get_system_font(big ? FONT_KEY_GOTHIC_18_BOLD : FONT_KEY_GOTHIC_14_BOLD);
  GFont f_day = fonts_get_system_font(big ? FONT_KEY_GOTHIC_24_BOLD : FONT_KEY_GOTHIC_18_BOLD);
  snprintf(buf, sizeof(buf), "%s", s_wday_buf);
  for (char *q = buf; *q; q++) if (*q >= 'a' && *q <= 'z') *q -= 32;
  draw_text(ctx, buf, f_wd, GRect(sx, SY(2), sw, 22), COL_ON_SIDE, GTextAlignmentCenter);
  int bw = SX(34), bh = SY(28), by = SY(26);
  graphics_context_set_fill_color(ctx, COL_ON_SIDE);
  graphics_fill_rect(ctx, GRect(cx - bw / 2, by, bw, bh), 3, GCornersAll);
  int day = atoi(s_date_buf);
  snprintf(buf, sizeof(buf), "%d", day);
  draw_text(ctx, buf, f_day, GRect(sx, by + (big ? -3 : -3), sw, bh + 6), COL_SIDE, GTextAlignmentCenter);
  const char *mon = strchr(s_date_buf, ' ');
  snprintf(buf, sizeof(buf), "%s", mon ? mon + 1 : "");
  for (char *q = buf; *q; q++) if (*q >= 'a' && *q <= 'z') *q -= 32;
  draw_text(ctx, buf, f_wd, GRect(sx, by + bh - 1, sw, 22), COL_ON_SIDE, GTextAlignmentCenter);

  bool valid = kcal_valid(), over = valid && s_rest < 0;
  char kc[12], st[12];   // noch übrig, Schritte kurz („8,4k“)
  if (valid) format_num(over ? -s_rest : s_rest, kc, sizeof(kc));
  else       snprintf(kc, sizeof(kc), "-");
  int steps = s_steps < 0 ? 0 : s_steps;
  if (s_steps < 0)       snprintf(st, sizeof(st), "-");
  else if (steps < 1000) snprintf(st, sizeof(st), "%d", steps);
  else                   snprintf(st, sizeof(st), "%d,%dk", steps / 1000, steps % 1000 / 100);
  GColor col_kc = over ? COL_SIDE_OVER : COL_ON_SIDE;

#if defined(LEISTE_RINGE)
  // Ringe: Kalorien oben, Schritte darunter, Wert jeweils in der Mitte
  int d = sw - SX(8), th = big ? 6 : 4;
  GFont f_ring = fonts_get_system_font(big ? FONT_KEY_GOTHIC_14_BOLD : FONT_KEY_GOTHIC_09);
  int ty = big ? -10 : -7;   // Text senkrecht mittig
  GRect r1 = GRect(cx - d / 2, SY(107) - d / 2, d, d), r2 = GRect(cx - d / 2, SY(165) - d / 2, d, d);
  draw_kcal_ring(ctx, r1, th, valid);
  draw_steps_ring(ctx, r2, th);
  draw_text(ctx, kc, f_ring, GRect(sx, SY(107) + ty, sw, 18), col_kc, GTextAlignmentCenter);
  draw_text(ctx, st, f_ring, GRect(sx, SY(165) + ty, sw, 18), COL_SIDE_STEPS, GTextAlignmentCenter);
#else
  // Säulen: Kalorien │ Schritte, darunter die Werte
  GFont f_val = fonts_get_system_font(big ? FONT_KEY_GOTHIC_18_BOLD : FONT_KEY_GOTHIC_14_BOLD);
  int colw = SX(18), gap = SX(8), cy0 = SY(80), ch = SY(92);
  #if defined(LEISTE_FARBE)
    graphics_context_set_fill_color(ctx, GColorBlack);   // Mulde hinter den Säulen
    graphics_fill_rect(ctx, GRect(cx - gap / 2 - colw - 3, cy0 - 3, 2 * colw + gap + 6, ch + 6), 4, GCornersAll);
  #endif
  draw_kcal_col(ctx, GRect(cx - gap / 2 - colw, cy0, colw, ch), valid);
  draw_steps_col(ctx, GRect(cx + gap / 2, cy0, colw, ch));
  draw_text(ctx, kc, f_val, GRect(sx, cy0 + ch + (big ? 0 : -1), sw, 22), col_kc, GTextAlignmentCenter);
  draw_text(ctx, st, f_val, GRect(sx, cy0 + ch + (big ? 17 : 12), sw, 22), COL_SIDE_STEPS, GTextAlignmentCenter);
#endif

  // Aktivkalorien mit Blitz
  if (synced_today()) {
    char num[12];
    format_num(s_have_bilanz ? s_aktiv : s_last_kcal, num, sizeof(num));
    GFont f_akt = fonts_get_system_font(big ? FONT_KEY_GOTHIC_14_BOLD : FONT_KEY_GOTHIC_09);
    int tw = text_width(num, f_akt), bolt_w = big ? 8 : 6, ay = s_h - (big ? 20 : 14);
    int x = cx - (tw + bolt_w + 3) / 2;
    int k = big ? 1 : 0;   // Blitz etwas größer auf emery
    GPoint bolt[6] = { GPoint(x + 5 + k, ay + 3), GPoint(x, ay + 10 + k), GPoint(x + 4, ay + 10 + k),
                       GPoint(x + 3, ay + 15 + 2 * k), GPoint(x + 8 + k, ay + 8 + k), GPoint(x + 4 + k, ay + 8 + k) };
    GColor acol = COL_SIDE_AKT;
    fill_poly(ctx, bolt, 6, acol);
    draw_text(ctx, num, f_akt, GRect(x + bolt_w + 3, ay, tw + 4, 18), acol, GTextAlignmentLeft);
  }
}

static void layout_init(void) {
  s_ziffern = gbitmap_create_with_resource(RESOURCE_ID_ZIFFERN);
  for (int d = 0; d < 10; d++) {
    s_ziffer[d] = gbitmap_create_as_sub_bitmap(s_ziffern, GRect(ZF_X[d], 0, ZF_W[d], ZF_H));
  }
}

static void layout_deinit(void) {
  for (int d = 0; d < 10; d++) gbitmap_destroy(s_ziffer[d]);
  gbitmap_destroy(s_ziffern);
}
