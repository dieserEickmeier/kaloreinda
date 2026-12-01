// ─────────────────────────────────────────────────────────────────────────────
// Layout „Wortuhr“ – wird von main.c eingebunden (Build mit LAYOUT=wortuhr)
//
//   E S K I S T A F Ü N F      Die Uhrzeit in Worten („ES IST FÜNF NACH HALB
//   Z E H N Z W A N Z I G      DREI“), die vier Punkte darunter zählen die
//   ...                        Minuten dazwischen. Die übrigen Buchstaben
//   Z E H N E U N K U H R      füllen sich von unten grün mit den Schritten.
//          ● ● ○ ○
//   1.290 übrig        8.430
//   Di 27. Okt  320 kcal aktiv
// ─────────────────────────────────────────────────────────────────────────────
#include "layout_kit.h"

static GFont s_font_num;

static const char *WU_ROWS[10] = {
  "ESKISTAFÜNF", "ZEHNZWANZIG", "DREIVIERTEL", "VORFUNKNACH", "HALBAELFÜNF",
  "EINSXAMZWEI", "DREIPMJVIER", "SECHSNLACHT", "SIEBENZWÖLF", "ZEHNEUNKUHR",
};

typedef struct { uint8_t row, a, b; } WuWord;   // Zeile, erster und letzter Buchstabe

#define WU_ES      {0, 0, 1}
#define WU_IST     {0, 3, 5}
#define WU_FUENF   {0, 7, 10}
#define WU_ZEHN    {1, 0, 3}
#define WU_ZWANZIG {1, 4, 10}
#define WU_VIERTEL {2, 4, 10}
#define WU_VOR     {3, 0, 2}
#define WU_NACH    {3, 7, 10}
#define WU_HALB    {4, 0, 3}
#define WU_UHR     {9, 8, 10}
#define WU_EIN     {5, 0, 2}

// Stunden 0 (= zwölf) bis 11
static const WuWord WU_HOURS[12] = {
  {8, 6, 10}, {5, 0, 3}, {5, 7, 10}, {6, 0, 3}, {6, 7, 10}, {4, 7, 10},
  {7, 0, 4},  {8, 0, 5}, {7, 7, 10}, {9, 3, 6}, {9, 0, 3},  {4, 5, 7},
};

// Leuchtende Wörter für h:m, Rückgabe = Anzahl
static int wu_words(int h, int m, WuWord *w) {
  int n = 0, f = m / 5;
  w[n++] = (WuWord)WU_ES; w[n++] = (WuWord)WU_IST;
  switch (f) {
    case 1:  w[n++] = (WuWord)WU_FUENF;   w[n++] = (WuWord)WU_NACH; break;
    case 2:  w[n++] = (WuWord)WU_ZEHN;    w[n++] = (WuWord)WU_NACH; break;
    case 3:  w[n++] = (WuWord)WU_VIERTEL; w[n++] = (WuWord)WU_NACH; break;
    case 4:  w[n++] = (WuWord)WU_ZWANZIG; w[n++] = (WuWord)WU_NACH; break;
    case 5:  w[n++] = (WuWord)WU_FUENF;   w[n++] = (WuWord)WU_VOR;  w[n++] = (WuWord)WU_HALB; break;
    case 6:  w[n++] = (WuWord)WU_HALB; break;
    case 7:  w[n++] = (WuWord)WU_FUENF;   w[n++] = (WuWord)WU_NACH; w[n++] = (WuWord)WU_HALB; break;
    case 8:  w[n++] = (WuWord)WU_ZWANZIG; w[n++] = (WuWord)WU_VOR;  break;
    case 9:  w[n++] = (WuWord)WU_VIERTEL; w[n++] = (WuWord)WU_VOR;  break;
    case 10: w[n++] = (WuWord)WU_ZEHN;    w[n++] = (WuWord)WU_VOR;  break;
    case 11: w[n++] = (WuWord)WU_FUENF;   w[n++] = (WuWord)WU_VOR;  break;
  }
  int hh = (f >= 5 ? h + 1 : h) % 12;
  if (f == 0) {
    w[n++] = (WuWord)WU_UHR;
    w[n++] = hh == 1 ? (WuWord)WU_EIN : WU_HOURS[hh];   // „ES IST EIN UHR“
  } else {
    w[n++] = WU_HOURS[hh];
  }
  return n;
}

// Nächster Buchstabe aus einem UTF-8-Text (Ü/Ö sind zwei Bytes)
static const char *wu_next(const char *p, char *out) {
  int len = ((unsigned char)*p >= 0xC0) ? 2 : 1;
  memcpy(out, p, len);
  out[len] = '\0';
  return p + len;
}

static void canvas_update(Layer *layer, GContext *ctx) {
  GRect b = layer_get_bounds(layer);
  s_w = b.size.w; s_h = b.size.h;
  bool big = s_w >= 200;

  graphics_context_set_fill_color(ctx, COL_BG);
  graphics_fill_rect(ctx, b, 0, GCornerNone);

  time_t now = time(NULL);
  struct tm *t = localtime(&now);
  WuWord words[8];
  int nw = wu_words(t->tm_hour, t->tm_min, words);

  // ── Buchstabenraster 11 × 10 ──
  GFont f_letter = fonts_get_system_font(big ? FONT_KEY_GOTHIC_18_BOLD : FONT_KEY_GOTHIC_14_BOLD);
  int cw = big ? 18 : 13, ch = big ? 33 : 24;   // Zellenbreite, Zeilenhöhe × 2
  int x0 = (s_w - 11 * cw) / 2, y0 = big ? 1 : 0;
  #if defined(PBL_COLOR)
    int steps  = s_steps < 0 ? 0 : s_steps;
    int n_fill = steps >= s_step_goal ? 110 : steps * 110 / s_step_goal;   // gefüllte Buchstaben
  #endif
  for (int r = 0; r < 10; r++) {
    const char *p = WU_ROWS[r];
    for (int c = 0; c < 11; c++) {
      char letter[3];
      p = wu_next(p, letter);
      bool lit = false;
      for (int i = 0; i < nw; i++) {
        if (words[i].row == r && c >= words[i].a && c <= words[i].b) { lit = true; break; }
      }
      GColor col;
      if (lit) col = COL_TEXT;
      else {
        #if defined(PBL_COLOR)
          col = (9 - r) * 11 + c < n_fill ? GColorIslamicGreen : GColorDarkGray;
        #else
          continue;   // Schwarzweiß: nur die leuchtenden Wörter
        #endif
      }
      draw_text(ctx, letter, f_letter, GRect(x0 + c * cw - 2, y0 + r * ch / 2 - (big ? 2 : 1), cw + 4, 22),
                col, GTextAlignmentCenter);
    }
  }

  // ── Minutenpunkte ──
  int dy = y0 + 10 * ch / 2 + (big ? 8 : 4);
  int dr = big ? 3 : 2, dstep = big ? 18 : 13;
  for (int i = 0; i < 4; i++) {
    graphics_context_set_fill_color(ctx, i < t->tm_min % 5 ? COL_TEXT : COL_LINE);
    graphics_fill_circle(ctx, GPoint(s_w / 2 - 3 * dstep / 2 + i * dstep, dy), dr);
  }

  // Warnsymbole rechts in der Zeile der Minutenpunkte
  int icons_w = warn_icons_width(big);
  if (icons_w) draw_warn_icons(ctx, s_w - SX(8) - icons_w, dy - ICON_H(big) / 2, big);

  // ── Fuß: Rest │ Schritte, darunter Datum │ Aktivkalorien ──
  int ly = dy + (big ? 11 : 7);
  graphics_context_set_fill_color(ctx, COL_LINE);
  graphics_fill_rect(ctx, GRect(SX(8), ly, s_w - 2 * SX(8), 1), 0, GCornerNone);

  char buf[32], num[12];
  bool valid = kcal_valid(), over = valid && s_rest < 0;
  GFont f_lab = fonts_get_system_font(big ? FONT_KEY_GOTHIC_14 : FONT_KEY_GOTHIC_09);
  int vy = ly + (big ? 1 : 0), num_h = big ? 22 : 18;
  if (valid) format_num(over ? -s_rest : s_rest, num, sizeof(num));
  else       snprintf(num, sizeof(num), "-");
  draw_text(ctx, num, s_font_num, GRect(SX(8), vy, s_w / 2, num_h + 6), over ? COL_DANGER : COL_TEXT, GTextAlignmentLeft);
  draw_text(ctx, over ? "drüber" : "übrig", f_lab,
            GRect(SX(8) + text_width(num, s_font_num) + 4, vy + num_h - (big ? 14 : 10), 60, 16),
            over ? COL_DANGER : COL_MUTED, GTextAlignmentLeft);
  format_num(s_steps, num, sizeof(num));
  draw_text(ctx, num, s_font_num, GRect(s_w / 2, vy, s_w / 2 - SX(8), num_h + 6), COL_ACCENT, GTextAlignmentRight);

  int fy = s_h - (big ? 17 : 12);
  GFont f_foot = fonts_get_system_font(big ? FONT_KEY_GOTHIC_14_BOLD : FONT_KEY_GOTHIC_09);
  const char *err = sync_error();
  if (err) {
    draw_text(ctx, err, f_foot, GRect(SX(8), fy, s_w - 2 * SX(8), 18), COL_DANGER, GTextAlignmentLeft);
  } else {
    snprintf(buf, sizeof(buf), "%s %s", s_wday_buf, s_date_buf);
    draw_text(ctx, buf, f_foot, GRect(SX(8), fy, s_w / 2, 18), COL_MUTED, GTextAlignmentLeft);
    if (synced_today()) {
      format_num(s_have_bilanz ? s_aktiv : s_last_kcal, num, sizeof(num));
      snprintf(buf, sizeof(buf), "%s%s aktiv", s_state == SYNC_SENDING ? "... " : "", num);
      draw_text(ctx, buf, f_foot, GRect(s_w / 2 - 10, fy, s_w / 2 + 10 - SX(8), 18), COL_BONUS, GTextAlignmentRight);
    }
  }
}

static void layout_init(void) {
  #if defined(PBL_PLATFORM_EMERY)
    s_font_num = fonts_load_custom_font(resource_get_handle(RESOURCE_ID_FONT_NUM_22));
  #else
    s_font_num = fonts_get_system_font(FONT_KEY_GOTHIC_18_BOLD);
  #endif
}

static void layout_deinit(void) {
  #if defined(PBL_PLATFORM_EMERY)
    fonts_unload_custom_font(s_font_num);
  #endif
}
