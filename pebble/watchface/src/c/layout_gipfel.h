// ─────────────────────────────────────────────────────────────────────────────
// Layout „Gipfel“ – wird von main.c eingebunden (Build mit LAYOUT=gipfel)
//
//   14:37                 NOCH ÜBRIG     Das Schrittziel ist ein Berg: Der Punkt
//   Di 27. Okt                 1.290     wandert mit jedem Schritt den Grat
//              ☀            ⚑            hinauf, der gegangene Weg leuchtet
//                         /\             Limette. Die Fahne wird beim Ziel grün.
//              /\    /\  /  \            Über den Himmel zieht die Sonne mit der
//        /\  /    \/    \/    \          Tageszeit (6–21 Uhr), nachts der Mond.
//   8.430 / 10.000          320 aktiv
// ─────────────────────────────────────────────────────────────────────────────
#include "layout_kit.h"

static GFont s_font_time;
static GFont s_font_val;

// Grat von links unten bis zum Gipfel und die rechte Flanke (emery-Koordinaten)
#define GIPFEL_GRAT 6
static const GPoint GRAT[GIPFEL_GRAT] = {
  {0, 206}, {30, 178}, {52, 188}, {84, 140}, {102, 154}, {130, 100},
};
static const GPoint FLANKE[4] = { {150, 126}, {172, 146}, {200, 162}, {200, 206} };
static const GPoint SCHNEE[6] = { {130, 100}, {120, 117}, {126, 114}, {131, 120}, {138, 112}, {141, 113} };

static GPoint gp(GPoint p) { return GPoint(SX(p.x), SY(p.y)); }

static void fill_poly(GContext *ctx, GPoint *pts, int n, GColor col) {
  GPath path = { .num_points = n, .points = pts, .rotation = 0, .offset = GPointZero };
  graphics_context_set_fill_color(ctx, col);
  gpath_draw_filled(ctx, &path);
}

static void canvas_update(Layer *layer, GContext *ctx) {
  GRect b = layer_get_bounds(layer);
  s_w = b.size.w; s_h = b.size.h;
  bool big = s_w >= 200;

  graphics_context_set_fill_color(ctx, COL_BG);
  graphics_fill_rect(ctx, b, 0, GCornerNone);

  // ── Himmel: Sonne 6–21 Uhr, sonst Mond ──
  time_t now = time(NULL);
  struct tm *t = localtime(&now);
  int mins = t->tm_hour * 60 + t->tm_min;
  bool day = mins >= 6 * 60 && mins < 21 * 60;
  int f1000 = day ? (mins - 6 * 60) * 1000 / (15 * 60)
                  : ((mins - 21 * 60 + 24 * 60) % (24 * 60)) * 1000 / (9 * 60);
  int sx = SX(22 + 156 * f1000 / 1000);
  int sy = SY(100) - SY(42) * sin_lookup(TRIG_MAX_ANGLE / 2 * f1000 / 1000) / TRIG_MAX_RATIO;
  if (day) {
    graphics_context_set_fill_color(ctx, PBL_IF_COLOR_ELSE(GColorYellow, GColorWhite));
    graphics_fill_circle(ctx, GPoint(sx, sy), big ? 7 : 5);
  } else {
    graphics_context_set_fill_color(ctx, COL_MUTED);
    graphics_fill_circle(ctx, GPoint(sx, sy), big ? 6 : 4);
    graphics_context_set_fill_color(ctx, COL_BG);
    graphics_fill_circle(ctx, GPoint(sx + (big ? 3 : 2), sy - 2), big ? 5 : 3);
  }

  // ── Berg ──
  GPoint grat[GIPFEL_GRAT], berg[GIPFEL_GRAT + 4], schnee[6];
  for (int i = 0; i < GIPFEL_GRAT; i++) berg[i] = grat[i] = gp(GRAT[i]);
  for (int i = 0; i < 4; i++) berg[GIPFEL_GRAT + i] = gp(FLANKE[i]);
  for (int i = 0; i < 6; i++) schnee[i] = gp(SCHNEE[i]);
  fill_poly(ctx, berg, GIPFEL_GRAT + 4, PBL_IF_COLOR_ELSE(GColorDarkGray, GColorBlack));
  #if !defined(PBL_COLOR)
    graphics_context_set_stroke_color(ctx, COL_TEXT);
    for (int i = 1; i < GIPFEL_GRAT + 4; i++) graphics_draw_line(ctx, berg[i - 1], berg[i]);
  #endif
  fill_poly(ctx, schnee, 6, COL_TEXT);

  // Weg: ganzer Grat gepunktet, der gegangene Teil durchgezogen in Limette
  int len[GIPFEL_GRAT], tot = 0;
  for (int i = 1; i < GIPFEL_GRAT; i++) {
    int dx = grat[i].x - grat[i - 1].x, dy = grat[i].y - grat[i - 1].y;
    len[i] = isqrt(dx * dx + dy * dy);
    tot += len[i];
  }
  graphics_context_set_fill_color(ctx, COL_MUTED);
  for (int i = 1; i < GIPFEL_GRAT; i++) {
    for (int d = 0; d < len[i]; d += 6) {
      GPoint q = GPoint(grat[i - 1].x + (grat[i].x - grat[i - 1].x) * d / len[i],
                        grat[i - 1].y + (grat[i].y - grat[i - 1].y) * d / len[i]);
      graphics_fill_rect(ctx, GRect(q.x - 1, q.y - 1, 2, 2), 0, GCornerNone);
    }
  }
  int steps = s_steps < 0 ? 0 : s_steps;
  bool done = steps >= s_step_goal;
  int left = done ? tot : tot * steps / s_step_goal;
  GPoint hiker = grat[0];
  graphics_context_set_stroke_color(ctx, COL_ACCENT);
  graphics_context_set_stroke_width(ctx, big ? 3 : 2);
  for (int i = 1; i < GIPFEL_GRAT && left > 0; i++) {
    int k = left < len[i] ? left : len[i];
    GPoint e = GPoint(grat[i - 1].x + (grat[i].x - grat[i - 1].x) * k / len[i],
                      grat[i - 1].y + (grat[i].y - grat[i - 1].y) * k / len[i]);
    graphics_draw_line(ctx, grat[i - 1], e);
    hiker = e;
    left -= k;
  }
  graphics_context_set_stroke_width(ctx, 1);

  // Fahne auf dem Gipfel, grün beim erreichten Ziel
  GPoint top = grat[GIPFEL_GRAT - 1];
  int pole = SY(22);
  graphics_context_set_stroke_color(ctx, COL_TEXT);
  graphics_context_set_stroke_width(ctx, 2);
  graphics_draw_line(ctx, top, GPoint(top.x, top.y - pole));
  graphics_context_set_stroke_width(ctx, 1);
  GPoint flag[3] = { GPoint(top.x + 1, top.y - pole), GPoint(top.x + SX(17), top.y - pole + SY(5)),
                     GPoint(top.x + 1, top.y - pole + SY(11)) };
  fill_poly(ctx, flag, 3, done ? COL_ACCENT : COL_MUTED);

  // Wanderer
  graphics_context_set_fill_color(ctx, COL_BG);
  graphics_fill_circle(ctx, hiker, big ? 7 : 5);
  graphics_context_set_fill_color(ctx, COL_ACCENT);
  graphics_fill_circle(ctx, hiker, big ? 5 : 3);

  // ── Oben: Uhrzeit, Datum │ noch übrig, Warnsymbole ──
  draw_text(ctx, s_time_buf, s_font_time, GRect(SX(8), big ? -4 : -3, SX(130), 50), COL_TEXT, GTextAlignmentLeft);
  char buf[32], num[12];
  snprintf(buf, sizeof(buf), "%s %s", s_wday_buf, s_date_buf);
  GFont f_small = fonts_get_system_font(big ? FONT_KEY_GOTHIC_14_BOLD : FONT_KEY_GOTHIC_09);
  draw_text(ctx, buf, f_small, GRect(SX(10), big ? 42 : 32, SX(100), 18), COL_MUTED, GTextAlignmentLeft);

  bool valid = kcal_valid(), over = valid && s_rest < 0;
  draw_text(ctx, !valid ? "KEIN SYNC" : over ? "ÜBER ZIEL" : "NOCH ÜBRIG", f_small,
            GRect(s_w / 2, big ? 2 : 0, s_w / 2 - SX(8), 18), over ? COL_DANGER : COL_MUTED, GTextAlignmentRight);
  if (valid) format_num(over ? -s_rest : s_rest, num, sizeof(num));
  else       snprintf(num, sizeof(num), "-");
  draw_text(ctx, num, s_font_val, GRect(s_w / 2 - 20, big ? 14 : 9, s_w / 2 + 20 - SX(8), 32),
            over ? COL_DANGER : COL_TEXT, GTextAlignmentRight);
  int icons_w = warn_icons_width(big);
  if (icons_w) draw_warn_icons(ctx, s_w - SX(8) - icons_w, big ? 46 : 34, big);

  // ── Fuß: Schritte │ Aktivkalorien (bzw. Sync-Fehler) ──
  GFont f_foot = fonts_get_system_font(big ? FONT_KEY_GOTHIC_18_BOLD : FONT_KEY_GOTHIC_14_BOLD);
  int fy = s_h - (big ? 22 : 17);
  format_num(s_steps, num, sizeof(num));
  if (done) {
    snprintf(buf, sizeof(buf), "%s Gipfel!", num);
  } else {
    char goal[12];
    format_num(s_step_goal, goal, sizeof(goal));
    snprintf(buf, sizeof(buf), "%s / %s", num, goal);
  }
  draw_text(ctx, buf, f_foot, GRect(SX(8), fy, s_w * 2 / 3, 22), COL_ACCENT, GTextAlignmentLeft);
  const char *err = sync_error();
  if (err) {
    draw_text(ctx, err, f_small, GRect(s_w / 2, fy + (big ? 3 : 2), s_w / 2 - SX(8), 18), COL_DANGER, GTextAlignmentRight);
  } else if (synced_today()) {
    format_num(s_have_bilanz ? s_aktiv : s_last_kcal, num, sizeof(num));
    snprintf(buf, sizeof(buf), "%s%s aktiv", s_state == SYNC_SENDING ? "... " : "", num);
    draw_text(ctx, buf, f_foot, GRect(s_w / 2, fy, s_w / 2 - SX(8), 22), COL_BONUS, GTextAlignmentRight);
  }
}

static void layout_init(void) {
  #if defined(PBL_PLATFORM_EMERY)
    s_font_time = fonts_load_custom_font(resource_get_handle(RESOURCE_ID_FONT_TIME_40));
    s_font_val  = fonts_load_custom_font(resource_get_handle(RESOURCE_ID_FONT_NUM_26));
  #else
    s_font_time = fonts_get_system_font(FONT_KEY_LECO_32_BOLD_NUMBERS);
    s_font_val  = fonts_get_system_font(FONT_KEY_GOTHIC_24_BOLD);
  #endif
}

static void layout_deinit(void) {
  #if defined(PBL_PLATFORM_EMERY)
    fonts_unload_custom_font(s_font_time);
    fonts_unload_custom_font(s_font_val);
  #endif
}
