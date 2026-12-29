/* ═══════════════════════════════════════════════════════
   LAYERED — i18n.js
   The Arabic (right-to-left) version of the site.

   There's one set of pages, written in English. In Arabic, every text is
   swapped for its Arabic as it appears on the page, including what other
   scripts add later, so those scripts keep writing plain English.
   - Plain texts: AR_TEXT in js/i18n-ar.js.
   - Texts with a number, price, date or time in them: AR_PATTERNS below.
   - data-ar="…" on an element: its Arabic, for texts too short to look up.
   A text with no Arabic stays in English.

   Loaded in the <head>, before anything shows, so there's no flash of
   English. The choice is remembered, and ?lang=ar or ?lang=en in a link
   sets it. Layout differences are under "ARABIC" in css/style.css.
═══════════════════════════════════════════════════════ */

const LANG_KEY = 'layered_lang';
const PRODUCT_NAMES_KEY = 'layered_names_ar';

/* Until a visitor picks a language (the button, or ?lang= in a link), the site
   follows their device: Arabic if it's their first language, else English. */
const DEVICE_LANG = /^ar\b/i.test((navigator.languages && navigator.languages[0]) || navigator.language || '') ? 'ar' : 'en';

const LANG = (() => {
  const asked = new URLSearchParams(window.location.search).get('lang');
  try {
    if (asked === 'ar' || asked === 'en') localStorage.setItem(LANG_KEY, asked);
    const chosen = localStorage.getItem(LANG_KEY);
    return chosen === 'ar' || chosen === 'en' ? chosen : DEVICE_LANG;
  } catch (e) {
    return asked === 'ar' || asked === 'en' ? asked : DEVICE_LANG; // private mode
  }
})();
const IS_AR = LANG === 'ar';

function switchLanguage() {
  const next = IS_AR ? 'en' : 'ar';
  const url = new URL(window.location.href);
  url.searchParams.delete('lang');
  try {
    localStorage.setItem(LANG_KEY, next);
  } catch (e) {
    url.searchParams.set('lang', next);
  }
  window.umami?.track('switch_language', { to: next });
  // replace() alone wouldn't reload a page that only differs by its #anchor.
  history.replaceState(null, '', url);
  window.location.reload();
}

/* ─── WORDS WITH NUMBERS ──────────────────────────────── */
const AR_DAYS = ['الحد', 'الاتنين', 'التلات', 'الأربع', 'الخميس', 'الجمعة', 'السبت'];
const AR_MONTHS = ['يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'];

function arItems(n) {
  if (n === 1) return 'حاجة واحدة';
  if (n === 2) return 'حاجتين';
  return n >= 3 && n <= 10 ? `${n} حاجات` : `${n} حاجة`;
}

function arDaysBefore(n) {
  if (n === 1) return 'الطلب قبلها بيوم';
  if (n === 2) return 'الطلب قبلها بيومين';
  return `الطلب قبلها بـ ${n} ${n <= 10 ? 'أيام' : 'يوم'}`;
}

function arPartOfDay(hour24) {
  if (hour24 < 12) return 'الصبح';
  if (hour24 < 15) return 'الضهر';
  if (hour24 < 17) return 'العصر';
  return hour24 < 19 ? 'المغرب' : 'بالليل';
}

/* "9:00 PM" → "9 بالليل" */
function arTime(text) {
  const [, h, m, half] = text.match(/^(\d+)(?::(\d+))? ?(AM|PM)$/i) || [];
  if (!h) return text;
  const hour24 = (Number(h) % 12) + (half.toUpperCase() === 'PM' ? 12 : 0);
  return `${h}${m && m !== '00' ? `:${m}` : ''} ${arPartOfDay(hour24)}`;
}

/* "3-5 PM" → "3 - 5 العصر", "10-12 AM" or "10 AM-12 PM" → "10 الصبح - 12 الضهر".
   Keep the same as Arabic::timeSlot() on the backend. */
const SLOT = /^(\d+) ?(AM|PM)? ?- ?(\d+) ?(AM|PM)$/i;
function arSlot(text) {
  const [, from, fromHalf, to, toHalf] = text.match(SLOT) || [];
  if (!from) return text;
  const isPm = half => half.toUpperCase() === 'PM';
  const start = (Number(from) % 12) + (isPm(fromHalf || toHalf) ? 12 : 0);
  let end = (Number(to) % 12) + (isPm(toHalf) ? 12 : 0);
  if (end < start) end += 12; // "10-12 AM" ends at noon
  return start < 12 && end >= 12
    ? `${from} الصبح - ${to} ${arPartOfDay(end)}`
    : `${from} - ${to} ${arPartOfDay(start)}`;
}

/* Built word by word from the English, so it can never be out of date with
   it. A word that isn't here stays in English rather than being left out. */
const AR_ALLERGENS = {
  gluten: 'جلوتين', dairy: 'ألبان', milk: 'لبن', egg: 'بيض', eggs: 'بيض', nuts: 'مكسرات', sesame: 'سمسم',
  peanuts: 'فول سوداني', soy: 'صويا', wheat: 'قمح', hazelnuts: 'بندق', pistachios: 'فستق', almonds: 'لوز', walnuts: 'عين جمل',
};
function arAllergens(text) {
  const words = text.replace(/^contains /i, '').split(/,\s*and\s+|,\s*|\s+and\s+/i).map(w => AR_ALLERGENS[w.toLowerCase()] || w);
  const last = words.pop();
  return words.length ? `${words.join('، ')} و${last}` : last;
}

const AR_PATTERNS = [
  [/^(\d+) Items?$/, (_, n) => arItems(Number(n))],
  [/^(\d+) days? in advance$/, (_, n) => arDaysBefore(Number(n))],
  [/^Last Order (.+)$/, (_, time) => `آخر طلب ${arTime(time)}`],
  [/^1 serving$/, () => 'لواحد بس'],
  [/^(.+) servings$/, (_, n) => `تكفي ${n}`],
  [/^Only (\d+) left$/, (_, n) => `فاضل ${n} بس`],
  [/^Allergens: (.+)\.$/, (_, list) => `للحساسية: فيها ${arAllergens(list)}.`],
  [/^· from (.+)$/, (_, price) => `· من ${translate(price)}`],
  [/^\((EGP .+)\)$/, (_, price) => `(${translate(price)})`],
  [/^EGP ([\d,]+)$/, (_, n) => `${n}\u00a0جنيه`],
  [/^The kitchen's full till (.+)$/, (_, day) => `المطبخ محجوز لحد ${day}`],
  [/^Mama's kitchen is fully booked\. You can order now for (.+) delivery\.$/, (_, day) => `مطبخ ماما مليان على آخره. اطلبوا دلوقتي ويوصلكم ${day}.`],
  [/^Order by (.+) tonight for tomorrow's delivery\.$/, (_, time) => `اطلبوا قبل ${arTime(time)} ويوصلكم بكرة.`],
  [SLOT, slot => arSlot(slot)],
  [/^(.+) \(full\)$/, (_, slot) => `${arSlot(slot)} (محجوز)`],
  [/^(.+) isn't available (?:on )?that day\. Please pick another time\.$/, (_, slot) => `معاد ${arSlot(slot)} مش متاح اليوم ده. اختاروا معاد تاني.`],
  [/^Earliest delivery date for this order is (\d+)-(\d+)-(\d+)\.$/, (_, y, m, d) => `أقرب يوم للتوصيل ${Number(d)} ${AR_MONTHS[m - 1]}.`],
  [/^(.+?) (?:is|just) sold out(?: right now)?\. Please remove it from your cart\.$/, (_, names) => `${names.split(/, | and /).map(translate).join(' و')} خلصت. شيلوها من الشنطة ونكمّل.`],
  [/^Only (\d+) (.+) left\. Please lower the quantity in your cart\.$/, (_, n, name) => `فاضل ${n} بس من ${translate(name)}. قللوا العدد ونكمّل.`],
  [/^Hi! Here's my payment receipt for order #?(.+)\.$/, (_, number) => `أهلًا! ده إيصال الدفع لطلب ${number}.`],
  [/^Layered — (.+)$/, (_, name) => translate(name)],
  [/^Add (.+)$/, (_, name) => `زوّد ${translate(name)}`],
  [/^Show photo (\d+) of (.+)$/, (_, n, name) => `صورة ${n} من ${translate(name)}`],
];

/* ─── PRODUCTS ────────────────────────────────────────────
   Names stay in English in the code, the cart and the statistics, and are
   translated when shown. The Arabic names come with the products and are
   remembered for the pages that don't load them (checkout). */
let productNamesAr = {};
if (IS_AR) {
  try { productNamesAr = JSON.parse(localStorage.getItem(PRODUCT_NAMES_KEY)) || {}; } catch (e) { /* private mode */ }
}

function rememberArabicNames(products) {
  if (!IS_AR) return;
  products.forEach(p => { if (p.nameAr) productNamesAr[p.name] = p.nameAr; });
  try { localStorage.setItem(PRODUCT_NAMES_KEY, JSON.stringify(productNamesAr)); } catch (e) { /* private mode */ }
}

function productDescription(product) {
  return (IS_AR && product.descriptionAr) || product.description;
}

/* ─── TRANSLATING ─────────────────────────────────────── */
const own = (map, key) => (Object.prototype.hasOwnProperty.call(map, key) ? map[key] : undefined);

/* The Arabic for one text, or the same text if there's none. */
function translate(text) {
  if (!IS_AR) return text;
  const key = text.replace(/[’‘]/g, "'").replace(/[“”]/g, '"').replace(/\s+/g, ' ').trim();
  if (!key || !/[a-z]/i.test(key)) return text;

  const found = own(productNamesAr, key) ?? own(AR_TEXT, key);
  if (found) return found;
  for (const [pattern, toArabic] of AR_PATTERNS) {
    const match = key.match(pattern);
    if (match) return toArabic(...match);
  }
  return text;
}

if (IS_AR) {
  document.documentElement.lang = 'ar';
  document.documentElement.dir = 'rtl';

  const translateTextNode = node => {
    const parent = node.parentElement;
    if (!parent || /^(SCRIPT|STYLE|TEXTAREA)$/.test(parent.tagName)) return;
    const arabic = translate(node.nodeValue);
    if (arabic === node.nodeValue) return;
    // Keeps the spaces around it, which separate it from a bold word or link.
    const before = /^\s/.test(node.nodeValue) && !/^[.،]/.test(arabic) ? ' ' : '';
    node.nodeValue = before + arabic + (/\s$/.test(node.nodeValue) ? ' ' : '');
  };

  const translateElement = el => {
    if (el.dataset?.ar) { el.textContent = el.dataset.ar; return; }
    ['placeholder', 'aria-label', 'alt', 'title'].forEach(name => {
      const value = el.getAttribute(name);
      if (value) {
        const arabic = translate(value);
        if (arabic !== value) el.setAttribute(name, arabic);
      }
    });
    if (el.tagName === 'META' && el.name === 'description') el.content = translate(el.content);
  };

  const translateTree = root => {
    if (root.nodeType === Node.TEXT_NODE) { translateTextNode(root); return; }
    if (root.nodeType !== Node.ELEMENT_NODE) return;
    translateElement(root);
    const walker = document.createTreeWalker(root, NodeFilter.SHOW_ELEMENT | NodeFilter.SHOW_TEXT);
    while (walker.nextNode()) {
      const node = walker.currentNode;
      node.nodeType === Node.TEXT_NODE ? translateTextNode(node) : translateElement(node);
    }
  };

  new MutationObserver(changes => {
    changes.forEach(change => {
      if (change.type === 'characterData') translateTextNode(change.target);
      else change.addedNodes.forEach(translateTree);
    });
  }).observe(document.documentElement, { childList: true, characterData: true, subtree: true });
}
