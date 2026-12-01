// ─────────────────────────────────────────────────────────────────────────────
// Gemeinsame Bausteine der Layouts Fallblatt, Tacho, Wortuhr, Gipfel und Tagesplan
//
// Die Layouts sind für emery (200 × 228) entworfen und werden auf den kleinen
// Displays (144 × 168) über SX/SY maßstäblich verkleinert.
// ─────────────────────────────────────────────────────────────────────────────

static int s_w = 200, s_h = 228;   // aktuelle Displaygröße, in canvas_update gesetzt
#define SX(v) ((v) * s_w / 200)
#define SY(v) ((v) * s_h / 228)

// Farben wie in „Säulen“: gegessen weiß, Bonus aus Bewegung blau, frei grau
#define COL_EATEN  COL_TEXT
#define COL_BONUS  PBL_IF_COLOR_ELSE(GColorVividCerulean, GColorWhite)
#define COL_BOX    PBL_IF_COLOR_ELSE(GColorDarkGray, GColorBlack)   // Kästchen-Hintergrund

// Tagesbilanz vorhanden und von heute?
static inline bool kcal_valid(void) {
  return s_have_bilanz && synced_today() && s_goal > 0;
}

// Grenzen der Abschnitte wie im Tagesbalken der App, jeweils in kcal von 0 bis tot:
// gegessen 0…eat (weiß), Bonus bon0…goal (blau, soweit noch nicht gegessen),
// über dem Ziel goal…over (orange, 0 = nicht drüber)
typedef struct { int tot, eat, bon0, goal, over; } KcalParts;

static inline KcalParts kcal_parts(void) {
  KcalParts p;
  int eaten = s_eaten > 0 ? s_eaten : 0;
  int aktiv = s_aktiv > 0 ? (s_aktiv < s_goal ? s_aktiv : s_goal) : 0;
  p.goal = s_goal;
  p.tot  = s_goal > eaten ? s_goal : eaten;
  p.eat  = eaten < s_goal ? eaten : s_goal;
  p.bon0 = s_goal - aktiv > eaten ? s_goal - aktiv : eaten;
  p.over = eaten > s_goal ? eaten : 0;
  return p;
}

// Punkt auf einem Kreis: Winkel in TRIG-Einheiten, 0 = oben, im Uhrzeigersinn
static inline GPoint polar(GPoint c, int r, int32_t a) {
  return GPoint(c.x + r * sin_lookup(a) / TRIG_MAX_RATIO,
                c.y - r * cos_lookup(a) / TRIG_MAX_RATIO);
}

static inline int isqrt(int v) {
  int r = 0;
  while ((r + 1) * (r + 1) <= v) r++;
  return r;
}

// Sync-Fehler, der angezeigt werden soll (sonst NULL)
static inline const char *sync_error(void) {
  return (s_state == SYNC_ERROR && !s_pending) ? s_error : NULL;
}
