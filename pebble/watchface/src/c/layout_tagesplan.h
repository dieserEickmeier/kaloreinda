// ─────────────────────────────────────────────────────────────────────────────
// Layout „Tagesplan“ – wird von main.c eingebunden (Build mit LAYOUT=tagesplan)
//
//   14:37                       Di       Liegst du im Plan? Die Marke ist „jetzt“
//                           27. Okt      auf der Tagesachse 7–21 Uhr. Endet ein
//   7    10    13 ▼  16    19   21       Balken links davon, bist du langsamer
//   KALORIEN          1.290 übrig        als ein gleichmäßig verteilter Tag,
//   [██████████░|░░░░░░░░░▒▒▒]           rechts davon schneller. Beim Essen ist
//   136 kcal unter Plan                  links gut, bei den Schritten rechts.
//   SCHRITTE               8.430
//   [████████████|████░░░░]
//   2.990 vor Plan
//   320 kcal aktiv          Ziel 2.530
// ─────────────────────────────────────────────────────────────────────────────
#include "layout_kit.h"

static GFont s_font_time;

#define PLAN_VON  (7 * 60)    // Tagesachse in Minuten: 7:00 …
#define PLAN_BIS  (21 * 60)   // … 21:00

// Kalorienbalken wie der Tagesbalken der App (gegessen, Bonus, über dem Ziel)
static void draw_kcal_bar(GContext *ctx, GRect r, bool valid) {
  int rad = r.size.h / 2, x0 = r.origin.x, w = r.size.w;
  graphics_context_set_fill_color(ctx, COL_TRACK);
  graphics_fill_rect(ctx, r, rad, GCornersAll);
  #if !defined(PBL_COLOR)
    graphics_context_set_stroke_color(ctx, COL_TEXT);
    graphics_draw_round_rect(ctx, r, rad);
  #endif
  if (!valid) return;
  KcalParts p = kcal_parts();
  int x_eat = w * p.eat / p.tot, x_b0 = w * p.bon0 / p.tot, x_goal = w * p.goal / p.tot;
  if (x_goal > x_b0) {
    graphics_context_set_fill_color(ctx, COL_BONUS);
    graphics_fill_rect(ctx, GRect(x0 + x_b0, r.origin.y, x_goal - x_b0, r.size.h), rad,
                       x_goal >= w ? GCornersRight : GCornerNone);
  }
  if (x_eat > 0) {
    graphics_context_set_fill_color(ctx, COL_EATEN);
    graphics_fill_rect(ctx, GRect(x0, r.origin.y, x_eat < r.size.h ? r.size.h : x_eat, r.size.h), rad,
                       x_eat >= w ? GCornersAll : GCornersLeft);
  }
  if (p.over) {
    graphics_context_set_fill_color(ctx, COL_DANGER);
    graphics_fill_rect(ctx, GRect(x0 + x_goal, r.origin.y, w - x_goal, r.size.h), rad, GCornersRight);
    graphics_fill_rect(ctx, GRect(x0 + x_goal, r.origin.y, rad, r.size.h), 0, GCornerNone);
  }
}

static void draw_steps_bar(GContext *ctx, GRect r) {
  int rad = r.size.h / 2;
  graphics_context_set_fill_color(ctx, COL_TRACK);
  graphics_fill_rect(ctx, r, rad, GCornersAll);
  #if !defined(PBL_COLOR)
    graphics_context_set_stroke_color(ctx, COL_TEXT);
    graphics_draw_round_rect(ctx, r, rad);
  #endif
  int steps = s_steps < 0 ? 0 : s_steps;
  if (steps <= 0) return;
  int x = steps >= s_step_goal ? r.size.w : r.size.w * steps / s_step_goal;
  graphics_context_set_fill_color(ctx, COL_ACCENT);
  graphics_fill_rect(ctx, GRect(r.origin.x, r.origin.y, x < r.size.h ? r.size.h : x, r.size.h), rad, GCornersAll);
}

// „Jetzt“-Marke über einem Balken: weißer Strich mit schwarzem Rand
static void draw_now_mark(GContext *ctx, int x, GRect bar) {
  int ext = 2;
  graphics_context_set_fill_color(ctx, COL_BG);
  graphics_fill_rect(ctx, GRect(x - 2, bar.origin.y - ext - 1, 5, bar.size.h + 2 * ext + 2), 0, GCornerNone);
  graphics_context_set_fill_color(ctx, COL_TEXT);
  graphics_fill_rect(ctx, GRect(x - 1, bar.origin.y - ext, 3, bar.size.h + 2 * ext), 0, GCornerNone);
}

static void canvas_update(Layer *layer, GContext *ctx) {
  GRect b = layer_get_bounds(layer);
  s_w = b.size.w; s_h = b.size.h;
  bool big = s_w >= 200;

  graphics_context_set_fill_color(ctx, COL_BG);
  graphics_fill_rect(ctx, b, 0, GCornerNone);

  GFont f_date = fonts_get_system_font(big ? FONT_KEY_GOTHIC_18_BOLD : FONT_KEY_GOTHIC_14_BOLD);
  GFont f_lab  = fonts_get_system_font(big ? FONT_KEY_GOTHIC_14_BOLD : FONT_KEY_GOTHIC_09);
  GFont f_val  = fonts_get_system_font(big ? FONT_KEY_GOTHIC_18_BOLD : FONT_KEY_GOTHIC_14_BOLD);
  GFont f_info = fonts_get_system_font(big ? FONT_KEY_GOTHIC_14_BOLD : FONT_KEY_GOTHIC_09);
  GFont f_axis = fonts_get_system_font(big ? FONT_KEY_GOTHIC_14 : FONT_KEY_GOTHIC_09);

  // ── Kopf: Uhrzeit über die ganze Breite, darunter Datum │ Warnsymbole ──
  char buf[32], num[12];
  draw_text(ctx, s_time_buf, s_font_time, GRect(SX(6), big ? -6 : -3, s_w, 64), COL_TEXT, GTextAlignmentLeft);
  snprintf(buf, sizeof(buf), "%s, %s", s_wday_buf, s_date_buf);
  draw_text(ctx, buf, f_date, GRect(SX(10), SY(52), s_w, 22), COL_MUTED, GTextAlignmentLeft);
  int icons_w = warn_icons_width(big);
  if (icons_w) draw_warn_icons(ctx, s_w - SX(8) - icons_w, SY(52) + (big ? 5 : 3), big);

  // ── Tagesachse 7–21 Uhr mit „jetzt“ ──
  int X0 = SX(10), W = s_w - 2 * SX(10);
  time_t now = time(NULL);
  struct tm *t = localtime(&now);
  int mins = t->tm_hour * 60 + t->tm_min;
  int f1000 = mins <= PLAN_VON ? 0 : mins >= PLAN_BIS ? 1000 : (mins - PLAN_VON) * 1000 / (PLAN_BIS - PLAN_VON);
  int nx = X0 + W * f1000 / 1000;

  static const int AXIS[6] = { 7, 10, 13, 16, 19, 21 };
  graphics_context_set_fill_color(ctx, COL_LINE);
  for (int i = 0; i < 6; i++) {
    int x = X0 + W * (AXIS[i] * 60 - PLAN_VON) / (PLAN_BIS - PLAN_VON);
    graphics_fill_rect(ctx, GRect(x, SY(78), 1, SY(5)), 0, GCornerNone);
    snprintf(buf, sizeof(buf), "%d", AXIS[i]);
    draw_text(ctx, buf, f_axis, GRect(x - 15, SY(80), 30, 16), COL_LINE, GTextAlignmentCenter);
  }
  // Dreieck „jetzt“ über der Achse
  graphics_context_set_fill_color(ctx, COL_TEXT);
  int tri = big ? 5 : 4;
  for (int i = 0; i < tri; i++) {
    graphics_fill_rect(ctx, GRect(nx - (tri - 1 - i), SY(71) + i, 2 * (tri - 1 - i) + 1, 1), 0, GCornerNone);
  }

  // ── Kalorien ──
  bool valid = kcal_valid(), over = valid && s_rest < 0;
  int bh = big ? 12 : 8;
  draw_text(ctx, "KALORIEN", f_lab, GRect(X0, SY(97), W / 2, 18), COL_MUTED, GTextAlignmentLeft);
  if (valid) {
    format_num(over ? -s_rest : s_rest, num, sizeof(num));
    snprintf(buf, sizeof(buf), "%s %s", num, over ? "drüber" : "übrig");
  } else {
    snprintf(buf, sizeof(buf), "kein Sync heute");
  }
  draw_text(ctx, buf, f_val, GRect(X0 + W / 3, SY(93), W - W / 3, 22),
            !valid ? COL_MUTED : over ? COL_DANGER : COL_TEXT, GTextAlignmentRight);
  GRect kbar = GRect(X0, SY(115), W, bh);
  draw_kcal_bar(ctx, kbar, valid);
  draw_now_mark(ctx, nx, kbar);
  if (valid) {
    int diff = (s_eaten > 0 ? s_eaten : 0) - s_goal * f1000 / 1000;
    format_num(diff < 0 ? -diff : diff, num, sizeof(num));
    snprintf(buf, sizeof(buf), "%s kcal %s Plan", num, diff <= 0 ? "unter" : "über");
    draw_text(ctx, buf, f_info, GRect(X0, SY(129), W, 18), diff <= 0 ? COL_ACCENT : COL_DANGER, GTextAlignmentLeft);
  }

  // ── Schritte ──
  draw_text(ctx, "SCHRITTE", f_lab, GRect(X0, SY(153), W / 2, 18), COL_MUTED, GTextAlignmentLeft);
  format_num(s_steps, num, sizeof(num));
  draw_text(ctx, num, f_val, GRect(X0 + W / 2, SY(149), W / 2, 22), COL_ACCENT, GTextAlignmentRight);
  GRect sbar = GRect(X0, SY(171), W, bh);
  draw_steps_bar(ctx, sbar);
  draw_now_mark(ctx, nx, sbar);
  if (s_steps >= 0) {
    int sdiff = s_steps - s_step_goal * f1000 / 1000;
    format_num(sdiff < 0 ? -sdiff : sdiff, num, sizeof(num));
    snprintf(buf, sizeof(buf), "%s %s Plan", num, sdiff >= 0 ? "vor dem" : "hinter dem");
    draw_text(ctx, buf, f_info, GRect(X0, SY(185), W, 18), sdiff >= 0 ? COL_ACCENT : COL_MUTED, GTextAlignmentLeft);
  }

  // ── Fuß: Aktivkalorien │ Ziel (bzw. Sync-Fehler) ──
  int ly = s_h - (big ? 24 : 17);
  graphics_context_set_fill_color(ctx, COL_LINE);
  graphics_fill_rect(ctx, GRect(SX(8), ly, s_w - 2 * SX(8), 1), 0, GCornerNone);
  const char *err = sync_error();
  if (err) {
    draw_text(ctx, err, f_info, GRect(SX(8), ly + 2, s_w - 2 * SX(8), 18), COL_DANGER, GTextAlignmentLeft);
  } else if (synced_today()) {
    format_num(s_have_bilanz ? s_aktiv : s_last_kcal, num, sizeof(num));
    snprintf(buf, sizeof(buf), "%s kcal aktiv%s", num, s_state == SYNC_SENDING ? " ..." : "");
    draw_text(ctx, buf, f_info, GRect(SX(8), ly + 2, s_w * 2 / 3, 18), COL_BONUS, GTextAlignmentLeft);
    if (valid) {
      format_num(s_goal, num, sizeof(num));
      snprintf(buf, sizeof(buf), "Ziel %s", num);
      draw_text(ctx, buf, f_info, GRect(s_w / 2, ly + 2, s_w / 2 - SX(8), 18), COL_MUTED, GTextAlignmentRight);
    }
  }
}

static void layout_init(void) {
  #if defined(PBL_PLATFORM_EMERY)
    s_font_time = fonts_load_custom_font(resource_get_handle(RESOURCE_ID_FONT_TIME_56));
  #else
    s_font_time = fonts_get_system_font(FONT_KEY_LECO_32_BOLD_NUMBERS);
  #endif
}

static void layout_deinit(void) {
  #if defined(PBL_PLATFORM_EMERY)
    fonts_unload_custom_font(s_font_time);
  #endif
}
