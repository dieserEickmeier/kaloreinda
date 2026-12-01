// ─────────────────────────────────────────────────────────────────────────────
// Layout „Fallblatt“ – wird von main.c eingebunden (Build mit LAYOUT=fallblatt)
//
//   Di 27. Okt                         Wie eine Abfahrtstafel: jede Ziffer auf
//   [1][4] : [3][7]                    einer eigenen Klappe mit Mittelfuge.
//   ÜBRIG     [ ][1][2][9][0]          weiß, über dem Ziel „DRÜBER“ orange
//   SCHRITTE  [ ][8][4][3][0]          Limette
//   AKTIV     [ ][ ][3][2][0]          blau
// ─────────────────────────────────────────────────────────────────────────────
#include "layout_kit.h"

static GFont s_font_big;     // Ziffern der Uhrzeit
static GFont s_font_small;   // Ziffern der Zeilen

#define FB_STELLEN 5

// Eine Klappe mit Zeichen c (Leerzeichen = leere Klappe); dy verschiebt die
// Schrift, damit die Ziffer mittig auf der Fuge sitzt
static void draw_flap(GContext *ctx, GRect r, char c, GFont f, int dy, GColor col) {
  int rad = r.size.h > 40 ? 5 : 3;
  graphics_context_set_fill_color(ctx, COL_BOX);
  graphics_fill_rect(ctx, r, rad, GCornersAll);
  #if !defined(PBL_COLOR)
    graphics_context_set_stroke_color(ctx, COL_TEXT);
    graphics_draw_round_rect(ctx, r, rad);
  #endif
  if (c != ' ') {
    char s[2] = { c, '\0' };
    draw_text(ctx, s, f, GRect(r.origin.x - 4, r.origin.y + dy, r.size.w + 8, r.size.h), col, GTextAlignmentCenter);
  }
  // Mittelfuge und die beiden Scharniere
  int my = r.origin.y + r.size.h / 2;
  graphics_context_set_fill_color(ctx, COL_BG);
  graphics_fill_rect(ctx, GRect(r.origin.x, my - 1, r.size.w, 2), 0, GCornerNone);
  graphics_fill_rect(ctx, GRect(r.origin.x - 1, my - 4, 2, 8), 0, GCornerNone);
  graphics_fill_rect(ctx, GRect(r.origin.x + r.size.w - 1, my - 4, 2, 8), 0, GCornerNone);
}

// Zeile: Beschriftung links, darunter klein die Einheit, rechts 5 Klappen
static void draw_flap_row(GContext *ctx, int y, const char *label, const char *sub,
                          GColor label_col, int value, GColor col) {
  bool big = s_w >= 200;
  GFont f_lab = fonts_get_system_font(big ? FONT_KEY_GOTHIC_14_BOLD : FONT_KEY_GOTHIC_09);
  GFont f_sub = fonts_get_system_font(big ? FONT_KEY_GOTHIC_14 : FONT_KEY_GOTHIC_09);
  draw_text(ctx, label, f_lab, GRect(SX(8), y + SY(4), SX(80), 18), label_col, GTextAlignmentLeft);
  if (sub) draw_text(ctx, sub, f_sub, GRect(SX(8), y + SY(17), SX(80), 18), COL_LINE, GTextAlignmentLeft);

  char str[FB_STELLEN + 1];
  if (value < 0) snprintf(str, sizeof(str), "    -");
  else           snprintf(str, sizeof(str), "%5d", value > 99999 ? 99999 : value);
  int fw = SX(22), fh = SY(32), step = SX(25);
  for (int i = 0; i < FB_STELLEN; i++) {
    int fx = s_w - SX(8) - (FB_STELLEN - i) * step + (step - fw);
    draw_flap(ctx, GRect(fx, y, fw, fh), str[i], s_font_small, big ? 1 : -2, col);
  }
}

static void canvas_update(Layer *layer, GContext *ctx) {
  GRect b = layer_get_bounds(layer);
  s_w = b.size.w; s_h = b.size.h;
  bool big = s_w >= 200;

  graphics_context_set_fill_color(ctx, COL_BG);
  graphics_fill_rect(ctx, b, 0, GCornerNone);

  // ── Datum, Warnsymbole rechts ──
  char buf[32];
  snprintf(buf, sizeof(buf), "%s %s", s_wday_buf, s_date_buf);
  draw_text(ctx, buf, fonts_get_system_font(big ? FONT_KEY_GOTHIC_18_BOLD : FONT_KEY_GOTHIC_14_BOLD),
            GRect(SX(8), big ? 2 : 0, s_w, 22), COL_MUTED, GTextAlignmentLeft);
  int icons_w = warn_icons_width(big);
  if (icons_w) draw_warn_icons(ctx, s_w - SX(8) - icons_w, big ? 7 : 4, big);

  // ── Uhrzeit: vier große Klappen ──
  const int xs[4] = { 8, 52, 108, 152 };
  const char cs[4] = { s_time_buf[0], s_time_buf[1], s_time_buf[3], s_time_buf[4] };
  for (int i = 0; i < 4; i++) {
    draw_flap(ctx, GRect(SX(xs[i]), SY(28), SX(40), SY(62)), cs[i], s_font_big, big ? 3 : 0, COL_TEXT);
  }
  graphics_context_set_fill_color(ctx, COL_MUTED);
  int d = big ? 4 : 3;
  graphics_fill_rect(ctx, GRect(SX(100) - d / 2, SY(48), d, d), 0, GCornerNone);
  graphics_fill_rect(ctx, GRect(SX(100) - d / 2, SY(66), d, d), 0, GCornerNone);

  // ── Zeilen ──
  bool valid = kcal_valid();
  bool over  = valid && s_rest < 0;
  draw_flap_row(ctx, SY(104), over ? "DRÜBER" : "ÜBRIG", valid ? "kcal" : "kein Sync",
                over ? COL_DANGER : COL_MUTED, valid ? (over ? -s_rest : s_rest) : -1,
                over ? COL_DANGER : COL_TEXT);
  draw_flap_row(ctx, SY(146), "SCHRITTE", NULL, COL_MUTED, s_steps, COL_ACCENT);

  const char *err = sync_error();
  if (err) {
    GFont f = fonts_get_system_font(big ? FONT_KEY_GOTHIC_18_BOLD : FONT_KEY_GOTHIC_14_BOLD);
    graphics_context_set_text_color(ctx, COL_DANGER);
    graphics_draw_text(ctx, err, f, GRect(SX(8), SY(190), s_w - 2 * SX(8), SY(36)),
                       GTextOverflowModeWordWrap, GTextAlignmentLeft, NULL);
  } else {
    int aktiv = !synced_today() ? -1 : s_have_bilanz ? s_aktiv : s_last_kcal;
    draw_flap_row(ctx, SY(188), "AKTIV", s_state == SYNC_SENDING ? "..." : "kcal",
                  COL_MUTED, aktiv, PBL_IF_COLOR_ELSE(GColorVividCerulean, GColorWhite));
  }
}

static void layout_init(void) {
  #if defined(PBL_PLATFORM_EMERY)
    s_font_big   = fonts_load_custom_font(resource_get_handle(RESOURCE_ID_FONT_NUM_44));
    s_font_small = fonts_load_custom_font(resource_get_handle(RESOURCE_ID_FONT_NUM_22));
  #else
    s_font_big   = fonts_get_system_font(FONT_KEY_LECO_32_BOLD_NUMBERS);
    s_font_small = fonts_get_system_font(FONT_KEY_GOTHIC_18_BOLD);
  #endif
}

static void layout_deinit(void) {
  #if defined(PBL_PLATFORM_EMERY)
    fonts_unload_custom_font(s_font_big);
    fonts_unload_custom_font(s_font_small);
  #endif
}
