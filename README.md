# Simple SEO Meta Tags

Лёгкий плагин WordPress: поля **Title** и **Description** для записей и страниц
плюс теги Open Graph / Twitter для превью в соцсетях — без тяжёлых SEO-плагинов.

Требования: WordPress 6.0+, PHP 7.4+.

## In English

Lightweight WordPress plugin, a companion of
[AEG for WordPress](https://github.com/myslonim/aeg-for-wordpress).
Requires WordPress 6.0+ and PHP 7.4+.

- **Title** and **Description** fields for posts and pages; the title goes
  through `pre_get_document_title`, so the theme prints a single `<title>`.
- Meta description, Open Graph and Twitter tags for posts and pages, with
  fallbacks: the excerpt, the AEG lead section or the first paragraphs for
  the description; the site logo or icon for the image.
- Category and tag archives: meta description from the term Description
  field, a self-referencing canonical, Open Graph and Twitter tags; pages
  2, 3 … get a page suffix, so every page has its own description.
- Author archives are left out of the built-in WordPress sitemap
  (`wp-sitemap.xml`).
- Pauses itself completely while Yoast SEO, Rank Math, All in One SEO,
  SEOPress or The SEO Framework is active.
- AEG for WordPress takes the article description from
  `Simple_SEO_Meta::get_description()`, so the meta description and the
  Schema.org description match.

The editor interface is in Russian. Bug reports and suggestions:
[Issues](https://github.com/myslonim/simple-seo-meta/issues).

## Что делает

- Блок «SEO: Title, Description и OG» в редакторе записей и страниц.
- Title подменяется через фильтр WordPress `pre_get_document_title`
  (тема выводит один `<title>`, двойного тега нет).
- В `<head>` записи или страницы выводит:
  - `meta description`;
  - `og:locale`, `og:type` (`article` для записей, `website` для страниц),
    `og:title`, `og:description`, `og:url`, `og:site_name`;
  - для записей — `article:published_time`, `article:modified_time`;
  - `og:image` с `og:image:width` / `og:image:height` / `og:image:alt`;
  - `twitter:card`, `twitter:title`, `twitter:description`, `twitter:image`.
- В `<head>` архива рубрики или метки выводит `meta description` из штатного
  поля «Описание»: только своей рубрики, не родительской; без тегов,
  шорткодов и лишних пробелов, кавычки убираются, до 160 символов.
  Со второй страницы архива добавляется « — страница N» (описание каждой
  страницы своё): суффикс сохраняется целиком, всё вместе — не длиннее
  160 символов. Длинный текст заканчивается последним целым предложением,
  которое помещается; если не помещается ни одно — обрезка по слову с «…».
  Пустое поле — тега нет
  (и суффикса без текста тоже).
- Там же, на каждой странице архива рубрики или метки:
  - `canonical` — абсолютный адрес этой самой страницы (`/page/2/` ссылается
    на себя, а не на первую страницу); `rel="prev"` / `rel="next"` нет;
  - `og:locale`, `og:type` = `website`, `og:title` и `twitter:title` —
    название рубрики или метки (со второй страницы с « — страница N»),
    `og:description` и `twitter:description` — тот же текст, что
    в `meta description` (пустое описание — этих тегов нет), `og:url` —
    адрес страницы, `og:site_name`;
  - картинка — запасная картинка сайта (логотип или значок, как у записей
    без миниатюры); нет ни того, ни другого — `og:image` нет;
  - Title архива плагин не меняет (штатный WordPress: «Название — Сайт»).
    Архивы авторов, дат и других таксономий не обрабатываются.
- Встроенная карта сайта WordPress (`wp-sitemap.xml`) — без архивов авторов:
  на большинстве сайтов у них нет своего содержания, а в адресе видно имя
  пользователя. Записи, страницы, рубрики и метки в карте остаются (пустые
  рубрики и метки WordPress в карту не включает).
- **Запасные значения**, чтобы превью и описание были всегда:
  - описание: поле Description → ручной отрывок → блок AEG «lead»
    (`data-ai-block="lead"`, без заголовков) → первые абзацы текста
    (только `<p>`: без заголовков, форм, кнопок, подписей); запасной текст —
    до 160 символов, обрезка по слову, кавычки убираются;
  - картинка: миниатюра записи → логотип сайта, если он не меньше 200×200 →
    значок сайта, если он не меньше 200×200 → что есть из двух
    (Facebook и ВКонтакте не показывают картинки меньше 200×200);
  - `twitter:card`: `summary_large_image` для горизонтальной картинки от
    300×157, иначе `summary` (квадратный значок, маленький логотип);
  - заголовок для соцсетей: поле Title → заголовок записи (без названия сайта —
    оно в `og:site_name`).
- **Не мешает другим SEO-плагинам.** Если активен Yoast SEO, Rank Math,
  All in One SEO, SEOPress или The SEO Framework, плагин полностью на паузе:
  нет блока в редакторе, нет подмены Title, нет мета-тегов. На странице
  «Плагины» показывается уведомление. Сохранённые значения не удаляются.

## Где хранит данные

Произвольные поля записи (пустое поле удаляется, а не хранится пустой строкой):

| Поле | Содержимое |
|---|---|
| `_simple_seo_title` | SEO-заголовок |
| `_simple_seo_description` | мета-описание |

## Фильтры для разработчиков

| Фильтр | Что меняет |
|---|---|
| `simple_seo_meta_post_types` | типы записей с блоком SEO (по умолчанию `post`, `page`) |
| `simple_seo_meta_description` | итоговое описание (аргументы: текст, запись, введено ли вручную) |
| `simple_seo_meta_term_description` | описание архива рубрики или метки (аргументы: текст с суффиксом страницы, рубрика или метка `WP_Term`, номер страницы; `''` — без тега) |
| `simple_seo_meta_sitemap_users` | `true` — оставить архивы авторов во встроенной карте сайта (по умолчанию `false`) |
| `simple_seo_meta_social_title` | заголовок для соцсетей |
| `simple_seo_meta_image` | картинка превью (`url`, `width`, `height`, `alt`) |
| `simple_seo_meta_conflicting_plugin` | имя «конфликтующего» SEO-плагина (`''` — нет) |

Для других плагинов: `Simple_SEO_Meta::get_description( $post )` — тот же текст,
что выводится в `meta description` (поле Description или запасное описание,
после фильтра `simple_seo_meta_description`); `''`, пока плагин на паузе.

## Вместе с AEG for WordPress

Плагин — напарник AEG: AEG строит разметку Schema.org, этот плагин выводит
мета-теги. AEG (с 1.0.0-alpha23) берёт описание статьи и страницы через
`Simple_SEO_Meta::get_description()`: и ручное, и запасное описание в разметке
AEG побайтно совпадает с `meta description` (проверка AEG TECH-017). Блок AEG
«lead» этот плагин тоже понимает. Пока плагин на паузе (Yoast SEO и др.), AEG
берёт описание из активного SEO-плагина.

## История версий

### 1.6.1
- Исправлены замечания Plugin Check: каждое значение мета-тега экранируется
  прямо при выводе, поля формы очищаются прямо при чтении из запроса.
- Добавлен `readme.txt` на английском в формате WordPress.org (Tested up to,
  Stable tag, License). Этот README остаётся описанием для GitHub.
- Мета-теги, сохранение полей и настройки — без изменений.

### 1.6.0
- Архивы меток — как архивы рубрик: `meta description` из поля «Описание»
  метки, `canonical` на саму страницу архива, Open Graph и Twitter, суффикс
  « — страница N» со второй страницы. Title — штатный WordPress.
- Встроенная карта сайта WordPress (`wp-sitemap.xml`) — без архивов авторов
  (фильтр `simple_seo_meta_sitemap_users` возвращает их).
- Записи, страницы, главная и архивы рубрик — без изменений.
- Проверено 2026-11-30 на 4seo.by (без Yoast SEO): на 3 записях, 5 страницах,
  главной и 6 архивах рубрик все мета-теги совпадают с 1.5.0 байт в байт; на
  8 архивах меток — один `canonical` на себя, по одному тегу Open Graph и
  Twitter, `meta description` у 4 меток с описанием и нет у 4 без описания;
  `?utm_source=` в canonical не попадает; в `wp-sitemap.xml` 4 раздела
  (записи, страницы, рубрики, метки), раздел авторов отвечает 404;
  Screaming Frog: описания есть у всех рубрик и меток с заполненным полем.

### 1.5.0
- Архивы рубрик: `canonical` на саму страницу архива (и для `/page/2/` …),
  теги Open Graph и Twitter (название рубрики, описание, адрес страницы,
  запасная картинка сайта); со второй страницы — « — страница N» в заголовке.
- Записи и страницы, главная, Title и `meta description` — без изменений.
- README: раздел на английском.
- Проверено 2026-11-30 на 4seo.by (без Yoast SEO): на 3 записях, 5 страницах
  и главной все мета-теги совпадают с 1.4.0 байт в байт; на шести архивах
  рубрик — один `canonical` на саму страницу (`/category/web-novosti/page/2/`
  → `/page/2/`), по одному тегу Open Graph и Twitter, описание в них = `meta
  description`, картинка — значок сайта 500×500 (`summary`); с `?utm_source=`
  canonical и `og:url` без параметра; рубрика без описания — без тегов
  описания; Screaming Frog ошибок не нашёл.

### 1.4.0
- `meta description` на архивах рубрик из штатного поля «Описание» рубрики
  (вложенные рубрики — своё описание; со второй страницы — « — страница N»,
  всего не длиннее 160 символов; длинный текст сокращается до целого
  предложения, иначе по слову с «…»).
  Пустое описание — тега нет. Нужно сайтам, где удалён Yoast SEO: раньше
  архивы рубрик оставались без описания (Screaming Frog на 4seo.by).
- Записи и страницы, Title, Open Graph и Twitter — без изменений.
- Проверено 2026-11-30 на 4seo.by (без Yoast SEO): на пяти рубриках с
  описанием (в том числе вложенной) — один `meta description`, текст совпадает
  с полем «Описание»; `/category/web-novosti/page/2/` — первое предложение и
  « — страница 2» (113 символов); рубрика без описания — тега нет; на 3 записях,
  5 страницах и главной все мета-теги совпадают с 1.3.0 байт в байт;
  Screaming Frog пустых описаний на архивах рубрик не нашёл.

### 1.3.0
- `Simple_SEO_Meta::get_description( $post )` — описание записи для других
  плагинов, ровно как в `meta description`. AEG for WordPress берёт из него
  описание для разметки: мета-описание и описание Schema.org совпадают и тогда,
  когда поле Description пустое (раньше на topseo.by совпадали 2 из 28).
- Запасное описание: после ручного отрывка — блок AEG «lead»
  (`data-ai-block="lead"`, заголовки внутри пропускаются), затем первые абзацы.
- Переносы строк в поле Description выводятся пробелами.
- Проверено 2026-11-10 на topseo.by (с AEG 1.0.0-alpha23-dev `20bd1c8`): на всех
  28 записях и страницах `meta description` = `og:description` = описание в
  разметке AEG (до установки совпадали 2 из 28), на свежей странице и из кеша;
  ручное описание (запись 631) — без изменений; запасное — до 160 символов, без
  кавычек; везде один `<title>`, теги Open Graph / Twitter на месте.

### 1.2.1
- Запасное описание берётся из первых абзацев (`<p>`): заголовки, формы,
  кнопки, подписи полей, подписи к картинкам и скрипты не попадают
  (на topseo.by в описание «Контактов» попадали «Message*Send Message» и
  заголовок страницы). Абзацы без букв и цифр («***») пропускаются.
- Запасная картинка: логотип меньше 200×200 уступает значку сайта; размеры
  значка — реальные, из файла. `twitter:card` = `summary` для квадратных и
  маленьких картинок.
- Проверено 2026-11-09 на topseo.by: «Контакты» — описание из абзацев без
  текста формы и заголовка, картинка — значок сайта 500×500, `twitter:card` =
  `summary`; запись без миниатюры — значок сайта, `summary`; записи с
  миниатюрой 1000×625 и 800×280 — `summary_large_image`; запись с ручными
  полями — текст из полей; везде один `<title>`.

### 1.2.0
- Запасные значения: описание из отрывка или начала текста (без кавычек),
  картинка из логотипа или значка сайта — теги превью есть всегда (AEG TECH-015,
  TECH-003).
- Пауза при активном Yoast SEO, Rank Math, All in One SEO, SEOPress,
  The SEO Framework — целиком (блок в редакторе и подмена Title тоже);
  определение по константам и классам плагинов, после загрузки всех плагинов.
- `og:title` / `twitter:title` без названия сайта; добавлены `og:site_name`,
  `og:locale`, `og:image:width/height/alt`, даты статьи; `og:type` = `website`
  для страниц; `twitter:card` = `summary`, если картинки нет.
- Пустое поле удаляется; ревизии не сохраняют поля; шапка плагина дополнена
  (Requires PHP / Requires at least / License / Text Domain).
- Проверено 2026-11-09 на SVU.by и Kadet.by (оба с Yoast SEO): уведомление
  «на паузе: на сайте активен Yoast SEO» на странице «Плагины»; на записях
  `<title>`, `meta description`, `og:title`, `og:description`, `og:image`,
  `twitter:card` — по одному (выводит Yoast), разметка AEG на месте.
- Проверено 2026-11-09 на topseo.by (тема Kadence, без SEO-плагина): один
  `<title>` в `<head>`, полный набор Open Graph / Twitter; запись с ручными
  Title / Description — теги из полей без изменений; записи с пустыми полями —
  запасное описание и картинка (миниатюра или логотип); страница —
  `og:type` = `website`. Замечено на будущее: запасное описание страницы
  «Контакты» захватывает текст формы и заголовков; запасной логотип 190×40
  слишком мал для превью в соцсетях.

### 1.1.0
- Title через `pre_get_document_title` (один `<title>`); Open Graph и Twitter;
  вывод выключается при активном Yoast SEO или Rank Math.

Автор: 4SEO (Андрей Черненко).
