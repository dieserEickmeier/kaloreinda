// ─────────────────────────────────────────────────────────────────────────────
// Layout „Tacho“ – wird von main.c eingebunden (Build mit LAYOUT=tacho)
//
// Rundinstrument wie im Auto: Die Skala ist das Kalorienziel des Tages, der
// Zeiger steht beim Gegessenen. Der Bogen färbt sich wie der Tagesbalken
// (gegessen weiß, Bonus aus Bewegung blau, über dem Ziel orange), hinter dem
// Ziel liegt außen der „rote Bereich“. In der Mitte Uhrzeit und Rest, unten
// ein Kilometerzähler mit den Schritten.
// ─────────────────────────────────────────────────────────────────────────────
#include "layout_kit.h"

static GFont s_font_time;
static GFont s_font_odo;

#define TACHO_A0  DEG_TO_TRIGANGLE(-130)   // Skalenanfang (links unten)
#define TACHO_SPAN DEG_TO_TRIGANGLE(260)   // Skalenlänge im Uhrzeigersinn

// Bogenstück auf dem Ring zwischen zwei Winkeln
static void tacho_arc(GContext *ctx, GPoint c, int r_out, int thick, int32_t a0, int32_t a1, GColor col) {
  if (a1 <= a0) return;
  graphics_context_set_fill_color(ctx, col);
  graphics_fill_radial(ctx, GRect(c.x - r_out, c.y - r_out, 2 * r_out, 2 * r_out),
                       GOvalScaleModeFitCircle, thick, a0, a1);
}

static void canvas_update(Layer *layer, GContext *ctx) {
  GRect b = layer_get_bounds(layer);
  s_w = b.size.w; s_h = b.size.h;
  bool big = s_w >= 200;

  graphics_context_set_fill_color(ctx, COL_BG);
  graphics_fill_rect(ctx, b, 0, GCornerNone);

  GPoint c   = GPoint(SX(100), SY(106));
  int    R   = SX(84);             // Mitte der Spur
  int    th  = big ? 10 : 7;       // Spurbreite
  int    ro  = R + th / 2;         // Außenradius der Spur

  // ── Ecken: Datum links oben, Warnsymbole rechts oben ──
  char buf[32];
  snprintf(buf, sizeof(buf), "%s %s", s_wday_buf, s_date_buf);
  char *dot = strchr(buf, '.');                  // „Di 27.“ – der Monat passt nicht in die Ecke
  if (dot) dot[1] = '\0';
  draw_text(ctx, buf, fonts_get_system_font(big ? FONT_KEY_GOTHIC_14_BOLD : FONT_KEY_GOTHIC_09),
            GRect(SX(8), 0, 60, 18), COL_MUTED, GTextAlignmentLeft);
  int icons_w = warn_icons_width(big);
  if (icons_w) draw_warn_icons(ctx, s_w - SX(8) - icons_w, big ? 4 : 2, big);

  // ── Skala ──
  bool valid = kcal_valid();
  KcalParts p = kcal_parts();
  int M = valid ? p.goal + p.goal * 18 / 100 : 1;    // Skalenende: 18 % hinter dem Ziel
  if (valid && p.over > M) M = p.over;
  #define ANG(v) (TACHO_A0 + (int32_t)((int64_t)TACHO_SPAN * ((v) < M ? (v) : M) / M))

  tacho_arc(ctx, c, ro, th, TACHO_A0, TACHO_A0 + TACHO_SPAN, COL_TRACK);
  #if !defined(PBL_COLOR)
    graphics_context_set_stroke_color(ctx, COL_TEXT);   // Schwarzweiß: Spur als Umriss
    graphics_draw_arc(ctx, GRect(c.x - ro, c.y - ro, 2 * ro, 2 * ro), GOvalScaleModeFitCircle,
                      TACHO_A0, TACHO_A0 + TACHO_SPAN);
  #endif
  // Teilstriche innen, jeder fünfte länger
  graphics_context_set_stroke_color(ctx, COL_LINE);
  for (int i = 0; i <= 20; i++) {
    int32_t a = TACHO_A0 + TACHO_SPAN * i / 20;
    graphics_context_set_stroke_width(ctx, i % 5 ? 1 : 2);
    graphics_draw_line(ctx, polar(c, R - th / 2 - SX(4), a), polar(c, R - th / 2 - SX(i % 5 ? 8 : 12), a));
  }
  graphics_context_set_stroke_width(ctx, 1);

  if (valid) {
    // roter Bereich außen hinter dem Ziel
    tacho_arc(ctx, c, ro + (big ? 5 : 4), 2, ANG(p.goal), TACHO_A0 + TACHO_SPAN, COL_DANGER);
    tacho_arc(ctx, c, ro, th, TACHO_A0, ANG(p.eat), COL_EATEN);
    tacho_arc(ctx, c, ro, th, ANG(p.bon0), ANG(p.goal), COL_BONUS);
    if (p.over) tacho_arc(ctx, c, ro, th, ANG(p.goal), ANG(p.over), COL_DANGER);
    // Zielmarke quer über die Spur
    graphics_context_set_stroke_color(ctx, COL_TEXT);
    graphics_context_set_stroke_width(ctx, 2);
    graphics_draw_line(ctx, polar(c, R - th / 2 - 1, ANG(p.goal)), polar(c, ro + 1, ANG(p.goal)));
    // Zeiger: vom Innenkreis bis über die Spur hinaus
    int eaten = s_eaten > 0 ? s_eaten : 0;
    GColor ncol = s_rest < 0 ? COL_DANGER : PBL_IF_COLOR_ELSE(GColorYellow, GColorWhite);
    GPoint n0 = polar(c, R - (big ? 22 : 13), ANG(eaten));
    graphics_context_set_stroke_color(ctx, ncol);
    graphics_context_set_stroke_width(ctx, big ? 4 : 3);
    graphics_draw_line(ctx, n0, polar(c, ro, ANG(eaten)));
    graphics_context_set_fill_color(ctx, ncol);
    graphics_fill_circle(ctx, n0, big ? 4 : 3);
    graphics_context_set_stroke_width(ctx, 1);
  }
  #undef ANG

  // ── Mitte: Uhrzeit und Rest ──
  int th_time = big ? 40 : 32;
  draw_text(ctx, s_time_buf, s_font_time, GRect(c.x - 70, c.y - th_time + (big ? -4 : -4), 140, th_time + 12),
            COL_TEXT, GTextAlignmentCenter);
  GFont f_rest = fonts_get_system_font(big ? FONT_KEY_GOTHIC_18_BOLD : FONT_KEY_GOTHIC_14_BOLD);
  if (valid) {
    char num[12];
    format_num(s_rest < 0 ? -s_rest : s_rest, num, sizeof(num));
    snprintf(buf, sizeof(buf), "%s %s", num, s_rest < 0 ? "drüber" : "übrig");
  } else {
    snprintf(buf, sizeof(buf), "kein Sync heute");
  }
  draw_text(ctx, buf, f_rest, GRect(c.x - 60, c.y + (big ? 12 : 8), 120, 22),
            valid && s_rest < 0 ? COL_DANGER : COL_MUTED, GTextAlignmentCenter);

  // ── Kilometerzähler: Schritte ──
  char odo[8];
  int st = s_steps < 0 ? 0 : (s_steps > 99999 ? 99999 : s_steps);
  snprintf(odo, sizeof(odo), "%05d", st);
  int bw = SX(17), bh = SY(24), bstep = SX(19);
  int ox = c.x - (5 * bstep - (bstep - bw)) / 2, oy = SY(172);
  for (int i = 0; i < 5; i++) {
    GRect r = GRect(ox + i * bstep, oy, bw, bh);
    graphics_context_set_fill_color(ctx, COL_BOX);
    graphics_fill_rect(ctx, r, 2, GCornersAll);
    #if !defined(PBL_COLOR)
      graphics_context_set_stroke_color(ctx, COL_TEXT);
      graphics_draw_round_rect(ctx, r, 2);
    #endif
    char s[2] = { odo[i], '\0' };
    draw_text(ctx, s, s_font_odo, GRect(r.origin.x - 3, r.origin.y + (big ? -1 : -3), bw + 6, bh + 4),
              COL_ACCENT, GTextAlignmentCenter);
  }

  // ── Fuß: Aktivkalorien │ Ziel (bzw. Sync-Fehler) ──
  GFont f_foot = fonts_get_system_font(big ? FONT_KEY_GOTHIC_14_BOLD : FONT_KEY_GOTHIC_09);
  int fy = s_h - (big ? 20 : 14);
  const char *err = sync_error();
  if (err) {
    draw_text(ctx, err, f_foot, GRect(SX(8), fy, s_w - 2 * SX(8), 18), COL_DANGER, GTextAlignmentCenter);
  } else if (synced_today()) {
    char num[12];
    format_num(s_have_bilanz ? s_aktiv : s_last_kcal, num, sizeof(num));
    snprintf(buf, sizeof(buf), "%s aktiv%s", num, s_state == SYNC_SENDING ? " ..." : "");
    draw_text(ctx, buf, f_foot, GRect(SX(8), fy, s_w / 2, 18), COL_BONUS, GTextAlignmentLeft);
    if (valid) {
      format_num(s_goal, num, sizeof(num));
      snprintf(buf, sizeof(buf), "Ziel %s", num);
      draw_text(ctx, buf, f_foot, GRect(s_w / 2, fy, s_w / 2 - SX(8), 18), COL_MUTED, GTextAlignmentRight);
    }
  }
}

static void layout_init(void) {
  #if defined(PBL_PLATFORM_EMERY)
    s_font_time = fonts_load_custom_font(resource_get_handle(RESOURCE_ID_FONT_TIME_40));
    s_font_odo  = fonts_load_custom_font(resource_get_handle(RESOURCE_ID_FONT_NUM_20));
  #else
    s_font_time = fonts_get_system_font(FONT_KEY_LECO_32_BOLD_NUMBERS);
    s_font_odo  = fonts_get_system_font(FONT_KEY_GOTHIC_14_BOLD);
  #endif
}

static void layout_deinit(void) {
  #if defined(PBL_PLATFORM_EMERY)
    fonts_unload_custom_font(s_font_time);
    fonts_unload_custom_font(s_font_odo);
  #endif
}
