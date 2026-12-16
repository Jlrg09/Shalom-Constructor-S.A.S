<?php
declare(strict_types=1);

header('Cache-Control: no-store, private');

require __DIR__ . '/includes/app_config.php';
loadAppEnvironment(__DIR__ . '/.env');
setAppTimezone();
startAppSession();

require __DIR__ . '/includes/i18n.php';

$locale = $_GET['lang'] ?? 'es';
if (!is_string($locale) || !in_array($locale, SUPPORTED_LOCALES, true)) {
    http_response_code(400);
    exit('Idioma no soportado.');
}

$quoteCsrfToken = $_SESSION['quote_csrf_token'] ?? null;
if (!is_string($quoteCsrfToken) || strlen($quoteCsrfToken) !== 64) {
    $quoteCsrfToken = bin2hex(random_bytes(32));
    $_SESSION['quote_csrf_token'] = $quoteCsrfToken;
}
$applicationCsrfToken = $_SESSION['application_csrf_token'] ?? null;
if (!is_string($applicationCsrfToken) || strlen($applicationCsrfToken) !== 64) {
    $applicationCsrfToken = bin2hex(random_bytes(32));
    $_SESSION['application_csrf_token'] = $applicationCsrfToken;
}

$translations = loadTranslations($locale);
$translationsJson = json_encode(
    $translations,
    JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_THROW_ON_ERROR
);
$localeJson = json_encode($locale, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_THROW_ON_ERROR);
$supportedLocalesJson = json_encode(
    SUPPORTED_LOCALES,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_THROW_ON_ERROR
);
?>
<!DOCTYPE html>
<html lang="<?= $locale ?>">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= t('page_title') ?></title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Hanken+Grotesk:wght@300;400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet" />
  <script>
    tailwind.config = {
      theme: {
        extend: {
          colors: {
            brand: {
              orange: '#FF8800',
              orangeHover: '#E67A00',
              orangeSoft: '#FFF7ED',
              slate: '#1B365D',
              slateHover: '#142947',
              black: '#111827',
              carbon: '#1E1E1E',
              warm: '#FAF9F6',
              surface: '#F3F4F6',
              border: '#E5E7EB',
              emerald: '#0F766E'
            }
          },
          fontFamily: {
            display: ['"Plus Jakarta Sans"', 'sans-serif'],
            sans: ['"Hanken Grotesk"', 'sans-serif']
          }
        }
      }
    };
  </script>
  <link rel="stylesheet" href="assets/css/styles.css" />
  <script>
    window.shalomLocale = <?= $localeJson ?>;
    window.shalomTranslations = <?= $translationsJson ?>;
    window.shalomSupportedLocales = <?= $supportedLocalesJson ?>;
  </script>
</head>
<body class="min-h-screen flex flex-col bg-white text-brand-black selection:bg-brand-orange selection:text-white">

  <!-- =========================================================
       NAVBAR CORPORATIVO
  ========================================================== -->
  <header class="sticky top-0 z-40 bg-white/95 backdrop-blur-md border-b border-brand-border">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
      <div class="flex items-center justify-between h-20">

        <!-- Logo Oficial Shalom Biladi con margen de respeto -->
        <button type="button" onclick="navigateTo('inicio')" class="flex items-center gap-3.5 py-2 pr-4 group focus:outline-none text-left" aria-label="<?= t('aria_home') ?>">
          <div class="w-10 h-10 flex items-center justify-center shrink-0">
            <svg viewBox="0 0 64 76" class="w-9 h-10 transition-transform duration-300 group-hover:scale-105" fill="none" xmlns="http://www.w3.org/2000/svg">
              <path d="M33.5 3C22.8 3 15.2 9.4 13.4 17.6L8.2 23.8C6.6 25.7 6.3 28.4 7.4 30.6L10.3 36.4C11.1 38 12.7 39 14.5 39H17.2L15.4 46.8C14.9 48.9 15.6 51.1 17.2 52.6L29.6 64.5C31.2 66 33.7 65.8 35.1 64.1L47.8 48.6C53.2 42 56 33.6 55.4 25.1C54.6 12.6 45.4 3 33.5 3Z" fill="#FF8800"/>
              <path d="M21 22.5L27.5 24.5L23.5 28.2L21 22.5Z" fill="#FFFFFF"/>
              <path d="M41.5 16.5C46.2 21.8 47.6 30.2 44.2 37.8L32.4 55.2L29.2 47.4C35.8 42.6 40.4 33.4 41.5 16.5Z" fill="#FFFFFF"/>
            </svg>
          </div>
          <div class="flex flex-col">
            <span class="font-brand font-extrabold text-xl tracking-tight text-brand-carbon leading-none">Shalom Biladi</span>
            <span class="text-[11px] font-medium text-neutral-500 tracking-wider uppercase mt-1"><?= t('brand_tagline') ?></span>
          </div>
        </button>

        <!-- Pestañas de Vistas Desktop -->
        <nav class="hidden lg:flex items-center gap-1.5 text-[14px] font-medium" aria-label="<?= t('aria_primary_nav') ?>">
          <button type="button" onclick="navigateTo('inicio')" data-nav="inicio" class="nav-tab px-3.5 py-2 rounded-lg transition-all duration-150" data-i18n="nav_home"><?= t('nav_home') ?></button>
          <button type="button" onclick="navigateTo('empresa')" data-nav="empresa" class="nav-tab px-3.5 py-2 rounded-lg transition-all duration-150" data-i18n="nav_company"><?= t('nav_company') ?></button>
          <button type="button" onclick="navigateTo('portafolio')" data-nav="portafolio" class="nav-tab px-3.5 py-2 rounded-lg transition-all duration-150" data-i18n="nav_portfolio"><?= t('nav_portfolio') ?></button>
          <button type="button" onclick="navigateTo('trabaja')" data-nav="trabaja" class="nav-tab px-3.5 py-2 rounded-lg transition-all duration-150" data-i18n="nav_careers"><?= t('nav_careers') ?></button>
          <button type="button" onclick="navigateTo('soy-shalom')" data-nav="soy-shalom" class="nav-tab px-3.5 py-2 rounded-lg inline-flex items-center gap-1.5 transition-all duration-150">
            <span class="w-1.5 h-1.5 rounded-full bg-brand-orange"></span>
            <span data-i18n="nav_soy_shalom"><?= t('nav_soy_shalom') ?></span>
          </button>
        </nav>

        <!-- Selector Idioma Híbrido + CTA -->
        <div class="hidden lg:flex items-center gap-3">
          <div class="relative" id="lang-dropdown-wrapper">
            <div class="inline-flex items-center bg-brand-surface border border-brand-border rounded-lg p-1 text-xs font-semibold" role="group" aria-label="<?= t('aria_language_selector') ?>">
              <button type="button" onclick="setLanguage('es')" id="btn-lang-es" class="px-2.5 py-1.5 rounded-md <?= $locale === 'es' ? 'bg-brand-slate text-white' : 'text-neutral-600 hover:text-brand-black' ?> transition-all duration-150">ES</button>
              <button type="button" onclick="setLanguage('en')" id="btn-lang-en" class="px-2.5 py-1.5 rounded-md <?= $locale === 'en' ? 'bg-brand-slate text-white' : 'text-neutral-600 hover:text-brand-black' ?> transition-all duration-150">EN</button>
              <button type="button" onclick="toggleLangDropdown()" id="btn-lang-more" class="px-2 py-1.5 rounded-md text-neutral-600 hover:text-brand-black hover:bg-white transition-all duration-150 inline-flex items-center gap-1" aria-expanded="false" aria-label="<?= t('aria_more_languages') ?>">
                <span id="extra-lang-badge" class="<?= in_array($locale, ['pt', 'fr'], true) ? '' : 'hidden' ?> text-[11px] font-bold text-brand-orange"><?= in_array($locale, ['pt', 'fr'], true) ? strtoupper($locale) : '' ?></span>
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                </svg>
              </button>
            </div>

            <div id="lang-dropdown-menu" class="hidden absolute right-0 mt-2 w-44 rounded-xl bg-white border border-brand-border shadow-lg py-1.5 z-50 text-xs">
              <p class="px-3 py-1 text-[10px] font-bold uppercase tracking-wider text-neutral-400" data-i18n="more_langs_lbl"><?= t('more_langs_lbl') ?></p>
              <button type="button" onclick="setLanguage('pt')" id="btn-lang-pt" class="w-full text-left px-3 py-2 hover:bg-brand-surface flex items-center justify-between text-neutral-700 font-medium <?= $locale === 'pt' ? 'bg-brand-surface font-bold text-brand-black' : '' ?>">
                <span>Português (PT)</span>
                <span class="lang-check <?= $locale === 'pt' ? '' : 'hidden' ?> text-brand-orange font-bold">✓</span>
              </button>
              <button type="button" onclick="setLanguage('fr')" id="btn-lang-fr" class="w-full text-left px-3 py-2 hover:bg-brand-surface flex items-center justify-between text-neutral-700 font-medium <?= $locale === 'fr' ? 'bg-brand-surface font-bold text-brand-black' : '' ?>">
                <span>Français (FR)</span>
                <span class="lang-check <?= $locale === 'fr' ? '' : 'hidden' ?> text-brand-orange font-bold">✓</span>
              </button>
            </div>
          </div>

          <button type="button" onclick="goToQuote()" class="inline-flex items-center justify-center px-4 py-2.5 rounded-lg bg-brand-orange hover:bg-brand-orangeHover text-white font-semibold text-sm transition-colors duration-150 shadow-sm" data-i18n="cta_quote"><?= t('cta_quote') ?></button>
        </div>

        <!-- Controles Mobile -->
        <div class="flex items-center gap-2 lg:hidden">
          <div class="inline-flex items-center bg-brand-surface border border-brand-border rounded-lg p-0.5 text-xs font-semibold">
            <button type="button" onclick="setLanguage('es')" id="btn-lang-es-m" class="px-2 py-1 rounded <?= $locale === 'es' ? 'bg-brand-slate text-white' : 'text-neutral-600' ?>">ES</button>
            <button type="button" onclick="setLanguage('en')" id="btn-lang-en-m" class="px-2 py-1 rounded <?= $locale === 'en' ? 'bg-brand-slate text-white' : 'text-neutral-600' ?>">EN</button>
            <select id="mobile-extra-lang" onchange="if(this.value) setLanguage(this.value)" aria-label="<?= t('aria_other_languages') ?>" class="bg-transparent text-neutral-600 font-semibold px-1 py-1 focus:outline-none">
              <option value="">+</option>
              <option value="pt" <?= $locale === 'pt' ? 'selected' : '' ?>>PT</option>
              <option value="fr" <?= $locale === 'fr' ? 'selected' : '' ?>>FR</option>
            </select>
          </div>
          <button type="button" id="mobile-menu-btn" class="p-2.5 rounded-lg text-brand-black hover:bg-brand-surface transition-colors" aria-label="<?= t('aria_open_menu') ?>">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
            </svg>
          </button>
        </div>
      </div>
    </div>

    <!-- Menú Desplegable Mobile -->
    <div id="mobile-menu" class="hidden lg:hidden bg-white border-b border-brand-border px-4 pt-3 pb-6 space-y-1.5">
      <button type="button" onclick="navigateTo('inicio'); closeMobileMenu();" data-nav-m="inicio" class="nav-tab-m w-full text-left block px-3 py-2.5 rounded-lg text-base font-medium" data-i18n="nav_home"><?= t('nav_home') ?></button>
      <button type="button" onclick="navigateTo('empresa'); closeMobileMenu();" data-nav-m="empresa" class="nav-tab-m w-full text-left block px-3 py-2.5 rounded-lg text-base font-medium" data-i18n="nav_company"><?= t('nav_company') ?></button>
      <button type="button" onclick="navigateTo('portafolio'); closeMobileMenu();" data-nav-m="portafolio" class="nav-tab-m w-full text-left block px-3 py-2.5 rounded-lg text-base font-medium" data-i18n="nav_portfolio"><?= t('nav_portfolio') ?></button>
      <button type="button" onclick="navigateTo('trabaja'); closeMobileMenu();" data-nav-m="trabaja" class="nav-tab-m w-full text-left block px-3 py-2.5 rounded-lg text-base font-medium" data-i18n="nav_careers"><?= t('nav_careers') ?></button>
      <button type="button" onclick="navigateTo('soy-shalom'); closeMobileMenu();" data-nav-m="soy-shalom" class="nav-tab-m w-full text-left flex items-center gap-2 px-3 py-2.5 rounded-lg text-base font-semibold">
        <span class="w-2 h-2 rounded-full bg-brand-orange"></span>
        <span data-i18n="nav_soy_shalom"><?= t('nav_soy_shalom') ?></span>
      </button>
      <div class="pt-2">
        <button type="button" onclick="goToQuote(); closeMobileMenu();" class="w-full inline-flex items-center justify-center px-5 py-3 rounded-lg bg-brand-orange text-white font-semibold text-base" data-i18n="cta_quote"><?= t('cta_quote') ?></button>
      </div>
    </div>
  </header>

  <!-- CONTENEDOR PRINCIPAL DE VISTAS INDEPENDIENTES -->
  <main class="flex-1">

    <!-- =========================================================
         VISTA 1: INICIO (Luminoso, limpio, enfoque acabados finos)
    ========================================================== -->
    <section id="view-inicio" class="page-view">
      <div class="relative overflow-hidden bg-brand-warm blueprint-grid-light border-b border-brand-border">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-14 pb-16 lg:pt-22 lg:pb-24">
          <div class="grid lg:grid-cols-12 gap-12 lg:gap-10 items-center">
            
            <div class="lg:col-span-7 space-y-6">
              <div class="inline-flex items-center gap-2.5 px-3.5 py-1.5 rounded-full bg-white border border-brand-border text-xs font-semibold text-brand-slate shadow-2xs">
                <span class="w-2 h-2 rounded-full bg-brand-orange"></span>
                <span data-i18n="hero_badge"><?= t('hero_badge') ?></span>
              </div>

              <h1 class="text-4xl sm:text-5xl lg:text-[54px] font-extrabold text-brand-carbon leading-[1.08]" data-i18n="hero_title"><?= t('hero_title') ?></h1>

              <p class="text-lg sm:text-xl text-neutral-600 max-w-2xl leading-relaxed font-normal" data-i18n="hero_subtitle"><?= t('hero_subtitle') ?></p>

              <div class="flex flex-col sm:flex-row gap-3.5 pt-1">
                <button type="button" onclick="goToQuote()" class="inline-flex items-center justify-center gap-2 px-7 py-3.5 rounded-lg bg-brand-orange hover:bg-brand-orangeHover text-white font-semibold text-base transition-colors duration-150 shadow-sm" data-i18n="cta_quote"><?= t('cta_quote') ?></button>
                <button type="button" onclick="navigateTo('portafolio')" class="inline-flex items-center justify-center gap-2 px-7 py-3.5 rounded-lg bg-white hover:bg-brand-surface text-brand-slate border border-brand-border font-semibold text-base transition-colors duration-150" data-i18n="cta_portfolio"><?= t('cta_portfolio') ?></button>
              </div>
            </div>

            <!-- Tarjeta Arquitectónica Luminosa con Azul Pizarra y Naranja -->
            <div class="lg:col-span-5">
              <div class="relative rounded-2xl bg-white p-7 sm:p-8 shadow-lg border border-brand-border">
                <div class="flex items-center justify-between pb-5 border-b border-brand-border">
                  <div>
                    <p class="text-xs uppercase tracking-widest text-brand-orange font-bold" data-i18n="hero_card_kicker"><?= t('hero_card_kicker') ?></p>
                    <p class="font-brand text-xl font-bold text-brand-carbon mt-1">Shalom Biladi</p>
                  </div>
                  <span class="px-3 py-1 rounded-md bg-brand-slate/10 text-brand-slate text-xs font-bold">
                    RETIE · HSEQ
                  </span>
                </div>

                <!-- Esquema limpio de las 4 especialidades -->
                <div class="my-5 grid grid-cols-2 gap-3">
                  <div class="p-3.5 rounded-xl bg-brand-warm border border-brand-border">
                    <span class="text-[11px] font-bold text-brand-orange uppercase">01 · <?= t('hero_specialty_1') ?></span>
                    <p class="text-sm font-bold text-brand-carbon mt-0.5" data-i18n="s1_t"><?= t('s1_t') ?></p>
                  </div>
                  <div class="p-3.5 rounded-xl bg-brand-warm border border-brand-border">
                    <span class="text-[11px] font-bold text-brand-slate uppercase">02 · <?= t('hero_specialty_2') ?></span>
                    <p class="text-sm font-bold text-brand-carbon mt-0.5" data-i18n="s2_t"><?= t('s2_t') ?></p>
                  </div>
                  <div class="p-3.5 rounded-xl bg-brand-warm border border-brand-border">
                    <span class="text-[11px] font-bold text-brand-slate uppercase">03 · <?= t('hero_specialty_3') ?></span>
                    <p class="text-sm font-bold text-brand-carbon mt-0.5" data-i18n="s3_t"><?= t('s3_t') ?></p>
                  </div>
                  <div class="p-3.5 rounded-xl bg-brand-warm border border-brand-border">
                    <span class="text-[11px] font-bold text-brand-emerald uppercase">04 · <?= t('hero_specialty_4') ?></span>
                    <p class="text-sm font-bold text-brand-carbon mt-0.5" data-i18n="s4_t"><?= t('s4_t') ?></p>
                  </div>
                </div>

                <div class="grid grid-cols-3 gap-4 pt-4 border-t border-brand-border">
                  <div>
                    <p class="font-brand text-xl font-extrabold text-brand-orange">100%</p>
                    <p class="text-xs text-neutral-500 mt-0.5 leading-snug" data-i18n="stat_1"><?= t('stat_1') ?></p>
                  </div>
                  <div>
                    <p class="font-brand text-xl font-extrabold text-brand-slate">4</p>
                    <p class="text-xs text-neutral-500 mt-0.5 leading-snug" data-i18n="stat_2"><?= t('stat_2') ?></p>
                  </div>
                  <div>
                    <p class="font-brand text-xl font-extrabold text-brand-emerald">PILA</p>
                    <p class="text-xs text-neutral-500 mt-0.5 leading-snug" data-i18n="stat_3"><?= t('stat_3') ?></p>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- 3 Pilares Operativos -->
          <div class="grid md:grid-cols-3 gap-6 mt-14 pt-10 border-t border-brand-border">
            <div class="flex items-start gap-4">
              <div class="w-10 h-10 rounded-lg bg-brand-orange/15 text-brand-orange flex items-center justify-center shrink-0 font-brand font-bold text-sm">01</div>
              <div>
                <h2 class="font-bold text-base text-brand-carbon" data-i18n="pillar_1_t"><?= t('pillar_1_t') ?></h2>
                <p class="text-sm text-neutral-600 mt-1 leading-relaxed" data-i18n="pillar_1_d"><?= t('pillar_1_d') ?></p>
              </div>
            </div>
            <div class="flex items-start gap-4">
              <div class="w-10 h-10 rounded-lg bg-brand-slate/10 text-brand-slate flex items-center justify-center shrink-0 font-brand font-bold text-sm">02</div>
              <div>
                <h2 class="font-bold text-base text-brand-carbon" data-i18n="pillar_2_t"><?= t('pillar_2_t') ?></h2>
                <p class="text-sm text-neutral-600 mt-1 leading-relaxed" data-i18n="pillar_2_d"><?= t('pillar_2_d') ?></p>
              </div>
            </div>
            <div class="flex items-start gap-4">
              <div class="w-10 h-10 rounded-lg bg-brand-emerald/10 text-brand-emerald flex items-center justify-center shrink-0 font-brand font-bold text-sm">03</div>
              <div>
                <h2 class="font-bold text-base text-brand-carbon" data-i18n="pillar_3_t"><?= t('pillar_3_t') ?></h2>
                <p class="text-sm text-neutral-600 mt-1 leading-relaxed" data-i18n="pillar_3_d"><?= t('pillar_3_d') ?></p>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Vista Previa de Obras Destacadas + Accesos Rápidos -->
      <div class="py-16 lg:py-20 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-10">
            <div>
              <span class="text-xs font-bold uppercase tracking-widest text-brand-orange" data-i18n="home_feat_kicker"><?= t('home_feat_kicker') ?></span>
              <h2 class="text-2xl sm:text-3xl font-extrabold text-brand-carbon mt-1.5" data-i18n="home_feat_title"><?= t('home_feat_title') ?></h2>
            </div>
            <button type="button" onclick="navigateTo('portafolio')" class="self-start sm:self-end text-sm font-bold text-brand-slate hover:text-brand-orange transition-colors duration-150" data-i18n="home_feat_all"><?= t('home_feat_all') ?></button>
          </div>

          <div id="home-featured-grid" class="grid md:grid-cols-3 gap-6">
            <!-- 3 proyectos destacados renderizados por JS -->
          </div>

          <!-- Accesos rápidos limpios y luminosos -->
          <div class="grid md:grid-cols-2 gap-6 mt-12">
            <div class="p-7 rounded-2xl bg-brand-warm border border-brand-border flex flex-col sm:flex-row sm:items-center justify-between gap-4">
              <div>
                <span class="text-xs font-bold uppercase tracking-wider text-brand-orange" data-i18n="home_card1_k"><?= t('home_card1_k') ?></span>
                <h3 class="text-lg font-bold text-brand-carbon mt-1" data-i18n="home_card1_t"><?= t('home_card1_t') ?></h3>
              </div>
              <button type="button" onclick="navigateTo('empresa')" class="shrink-0 px-4 py-2.5 rounded-lg bg-brand-slate hover:bg-brand-slateHover text-white text-xs font-semibold transition-colors duration-150" data-i18n="home_card1_btn"><?= t('home_card1_btn') ?></button>
            </div>

            <div class="p-7 rounded-2xl bg-brand-orangeSoft border border-brand-orange/25 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
              <div>
                <span class="text-xs font-bold uppercase tracking-wider text-brand-orange" data-i18n="home_card2_k"><?= t('home_card2_k') ?></span>
                <h3 class="text-lg font-bold text-brand-carbon mt-1" data-i18n="home_card2_t"><?= t('home_card2_t') ?></h3>
              </div>
              <div class="flex items-center gap-2 shrink-0">
                <button type="button" onclick="navigateTo('trabaja')" class="px-3.5 py-2.5 rounded-lg bg-brand-orange hover:bg-brand-orangeHover text-white text-xs font-semibold transition-colors duration-150" data-i18n="home_card2_b1"><?= t('home_card2_b1') ?></button>
                <button type="button" onclick="navigateTo('soy-shalom')" class="px-3.5 py-2.5 rounded-lg bg-white hover:bg-brand-surface text-brand-slate border border-brand-border text-xs font-semibold transition-colors duration-150">
                  Soy Shalom
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- =========================================================
         VISTA 2: NOSOTROS Y SERVICIOS (4 Especialidades de Acabados)
    ========================================================== -->
    <section id="view-empresa" class="page-view hidden">
      <!-- Encabezado de Vista -->
      <div class="bg-brand-warm border-b border-brand-border py-14 lg:py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <div class="grid lg:grid-cols-12 gap-10 items-start">
            <div class="lg:col-span-5 space-y-4">
              <span class="text-xs font-bold uppercase tracking-widest text-brand-orange" data-i18n="about_kicker"><?= t('about_kicker') ?></span>
              <h1 class="text-3xl sm:text-4xl font-extrabold text-brand-carbon leading-tight" data-i18n="about_title"><?= t('about_title') ?></h1>
              <p class="text-base text-neutral-600 leading-relaxed" data-i18n="about_desc"><?= t('about_desc') ?></p>
              <div class="pt-1 flex flex-wrap gap-2">
                <span class="px-3 py-1.5 rounded-md bg-white border border-brand-border text-xs font-semibold text-brand-slate" data-i18n="val_1"><?= t('val_1') ?></span>
                <span class="px-3 py-1.5 rounded-md bg-white border border-brand-border text-xs font-semibold text-brand-slate" data-i18n="val_2"><?= t('val_2') ?></span>
                <span class="px-3 py-1.5 rounded-md bg-white border border-brand-border text-xs font-semibold text-brand-slate" data-i18n="val_3"><?= t('val_3') ?></span>
                <span class="px-3 py-1.5 rounded-md bg-white border border-brand-border text-xs font-semibold text-brand-slate" data-i18n="val_4"><?= t('val_4') ?></span>
              </div>
            </div>

            <div class="lg:col-span-7 grid sm:grid-cols-2 gap-5">
              <div class="bg-white p-7 rounded-xl border border-brand-border shadow-xs">
                <div class="w-9 h-9 rounded-lg bg-brand-orange/15 text-brand-orange flex items-center justify-center mb-4">
                  <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                  </svg>
                </div>
                <h2 class="text-lg font-bold text-brand-carbon" data-i18n="mission_t"><?= t('mission_t') ?></h2>
                <p class="text-sm text-neutral-600 mt-2 leading-relaxed" data-i18n="mission_d"><?= t('mission_d') ?></p>
              </div>

              <div class="bg-white p-7 rounded-xl border border-brand-border shadow-xs">
                <div class="w-9 h-9 rounded-lg bg-brand-slate/10 text-brand-slate flex items-center justify-center mb-4">
                  <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/>
                  </svg>
                </div>
                <h2 class="text-lg font-bold text-brand-carbon" data-i18n="vision_t"><?= t('vision_t') ?></h2>
                <p class="text-sm text-neutral-600 mt-2 leading-relaxed" data-i18n="vision_d"><?= t('vision_d') ?></p>
              </div>
              <a href="document.php?lang=<?= rawurlencode($locale) ?>&amp;doc=mision-vision" class="sm:col-span-2 inline-flex items-center gap-2 text-sm font-bold text-brand-slate hover:text-brand-orange">
                <?= t('doc_mission_vision_link') ?> →
              </a>
            </div>
          </div>
        </div>
      </div>

      <!-- Catálogo de las 4 Especialidades de Acabados -->
      <div class="py-16 lg:py-20 bg-white border-b border-brand-border">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <div class="max-w-2xl mb-12">
            <span class="text-xs font-bold uppercase tracking-widest text-brand-orange" data-i18n="serv_kicker"><?= t('serv_kicker') ?></span>
            <h2 class="text-3xl font-extrabold text-brand-carbon mt-2" data-i18n="serv_title"><?= t('serv_title') ?></h2>
            <p class="text-base text-neutral-600 mt-2.5" data-i18n="serv_subtitle"><?= t('serv_subtitle') ?></p>
          </div>

          <div class="grid md:grid-cols-2 gap-6">
            <!-- 1. Drywall -->
            <article class="group p-7 rounded-2xl bg-brand-warm border border-brand-border hover:border-brand-orange transition-all duration-150 flex flex-col justify-between">
              <div>
                <div class="flex items-center justify-between mb-5">
                  <div class="w-11 h-11 rounded-xl bg-white border border-brand-border group-hover:border-brand-orange text-brand-slate group-hover:text-brand-orange flex items-center justify-center transition-colors duration-150">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M4 5a1 1 0 011-1h14a1 1 0 011 1v2a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM4 13a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H5a1 1 0 01-1-1v-6zM16 13a1 1 0 011-1h2a1 1 0 011 1v6a1 1 0 01-1 1h-2a1 1 0 01-1-1v-6z"/>
                    </svg>
                  </div>
                  <span class="text-xs font-bold text-neutral-400 font-mono">01 / <?= t('service_tag_1') ?></span>
                </div>
                <h3 class="text-xl font-bold text-brand-carbon" data-i18n="s1_t"><?= t('s1_t') ?></h3>
                <p class="text-sm text-neutral-600 mt-2.5 leading-relaxed" data-i18n="s1_d"><?= t('s1_d') ?></p>
              </div>
              <button type="button" onclick="selectServiceAndGoQuote('drywall')" class="mt-6 inline-flex items-center gap-1.5 text-sm font-bold text-brand-slate group-hover:text-brand-orange transition-colors duration-150" data-i18n="serv_cta"><?= t('serv_cta') ?></button>
            </article>

            <!-- 2. Pintura -->
            <article class="group p-7 rounded-2xl bg-brand-warm border border-brand-border hover:border-brand-orange transition-all duration-150 flex flex-col justify-between">
              <div>
                <div class="flex items-center justify-between mb-5">
                  <div class="w-11 h-11 rounded-xl bg-white border border-brand-border group-hover:border-brand-orange text-brand-slate group-hover:text-brand-orange flex items-center justify-center transition-colors duration-150">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01"/>
                    </svg>
                  </div>
                  <span class="text-xs font-bold text-neutral-400 font-mono">02 / <?= t('service_tag_2') ?></span>
                </div>
                <h3 class="text-xl font-bold text-brand-carbon" data-i18n="s2_t"><?= t('s2_t') ?></h3>
                <p class="text-sm text-neutral-600 mt-2.5 leading-relaxed" data-i18n="s2_d"><?= t('s2_d') ?></p>
              </div>
              <button type="button" onclick="selectServiceAndGoQuote('painting')" class="mt-6 inline-flex items-center gap-1.5 text-sm font-bold text-brand-slate group-hover:text-brand-orange transition-colors duration-150" data-i18n="serv_cta_paint"><?= t('serv_cta_paint') ?></button>
            </article>

            <!-- 3. Instalaciones Eléctricas -->
            <article class="group p-7 rounded-2xl bg-brand-warm border border-brand-border hover:border-brand-orange transition-all duration-150 flex flex-col justify-between">
              <div>
                <div class="flex items-center justify-between mb-5">
                  <div class="w-11 h-11 rounded-xl bg-white border border-brand-border group-hover:border-brand-orange text-brand-slate group-hover:text-brand-orange flex items-center justify-center transition-colors duration-150">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                    </svg>
                  </div>
                  <span class="text-xs font-bold text-neutral-400 font-mono">03 / <?= t('service_tag_3') ?></span>
                </div>
                <h3 class="text-xl font-bold text-brand-carbon" data-i18n="s3_t"><?= t('s3_t') ?></h3>
                <p class="text-sm text-neutral-600 mt-2.5 leading-relaxed" data-i18n="s3_d"><?= t('s3_d') ?></p>
              </div>
              <button type="button" onclick="selectServiceAndGoQuote('electrical')" class="mt-6 inline-flex items-center gap-1.5 text-sm font-bold text-brand-slate group-hover:text-brand-orange transition-colors duration-150" data-i18n="serv_cta_elec"><?= t('serv_cta_elec') ?></button>
            </article>

            <!-- 4. Limpieza Profunda -->
            <article class="group p-7 rounded-2xl bg-brand-warm border border-brand-border hover:border-brand-orange transition-all duration-150 flex flex-col justify-between">
              <div>
                <div class="flex items-center justify-between mb-5">
                  <div class="w-11 h-11 rounded-xl bg-white border border-brand-border group-hover:border-brand-orange text-brand-emerald group-hover:text-brand-orange flex items-center justify-center transition-colors duration-150">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"/>
                    </svg>
                  </div>
                  <span class="text-xs font-bold text-neutral-400 font-mono">04 / <?= t('service_tag_4') ?></span>
                </div>
                <h3 class="text-xl font-bold text-brand-carbon" data-i18n="s4_t"><?= t('s4_t') ?></h3>
                <p class="text-sm text-neutral-600 mt-2.5 leading-relaxed" data-i18n="s4_d"><?= t('s4_d') ?></p>
              </div>
              <button type="button" onclick="selectServiceAndGoQuote('cleaning')" class="mt-6 inline-flex items-center gap-1.5 text-sm font-bold text-brand-slate group-hover:text-brand-orange transition-colors duration-150" data-i18n="serv_cta_clean"><?= t('serv_cta_clean') ?></button>
            </article>
          </div>
        </div>
      </div>

      <!-- Documentación institucional -->
      <div class="py-16 bg-brand-slate text-white blueprint-grid-slate">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <div class="max-w-3xl mb-8">
            <span class="text-xs font-bold uppercase tracking-widest text-brand-orange"><?= t('docs_kicker') ?></span>
            <h2 class="text-2xl sm:text-3xl font-extrabold text-white mt-2"><?= t('docs_title') ?></h2>
            <p class="text-sm text-blue-100 mt-2.5 leading-relaxed"><?= t('docs_description') ?></p>
          </div>

          <div class="grid sm:grid-cols-2 xl:grid-cols-4 gap-3.5">
            <a href="document.php?lang=<?= rawurlencode($locale) ?>&amp;doc=datos" class="block p-5 rounded-xl bg-white/10 hover:bg-white/15 border border-white/15 hover:border-brand-orange transition-all duration-150">
              <p class="text-xs text-brand-orange font-bold"><?= t('doc_type_policy') ?></p>
              <p class="text-sm font-semibold text-white mt-2"><?= t('doc_data_title') ?></p>
              <p class="text-xs text-blue-200 mt-3"><?= t('doc_card_view') ?> →</p>
            </a>

            <a href="document.php?lang=<?= rawurlencode($locale) ?>&amp;doc=mision-vision" class="block p-5 rounded-xl bg-white/10 hover:bg-white/15 border border-white/15 hover:border-brand-orange transition-all duration-150">
              <p class="text-xs text-brand-orange font-bold"><?= t('doc_type_company') ?></p>
              <p class="text-sm font-semibold text-white mt-2"><?= t('doc_mission_vision_title') ?></p>
              <p class="text-xs text-blue-200 mt-3"><?= t('doc_card_view') ?> →</p>
            </a>

            <a href="document.php?lang=<?= rawurlencode($locale) ?>&amp;doc=confidencialidad" class="block p-5 rounded-xl bg-white/10 hover:bg-white/15 border border-white/15 hover:border-brand-orange transition-all duration-150">
              <p class="text-xs text-brand-orange font-bold"><?= t('doc_type_policy') ?></p>
              <p class="text-sm font-semibold text-white mt-2"><?= t('doc_confidentiality_title') ?></p>
              <p class="text-xs text-blue-200 mt-3"><?= t('doc_card_view') ?> →</p>
            </a>

            <a href="document.php?lang=<?= rawurlencode($locale) ?>&amp;doc=etica" class="block p-5 rounded-xl bg-white/10 hover:bg-white/15 border border-white/15 hover:border-brand-orange transition-all duration-150">
              <p class="text-xs text-brand-orange font-bold"><?= t('doc_type_policy') ?></p>
              <p class="text-sm font-semibold text-white mt-2"><?= t('doc_ethics_title') ?></p>
              <p class="text-xs text-blue-200 mt-3"><?= t('doc_card_view') ?> →</p>
            </a>
          </div>
        </div>
      </div>
    </section>

    <!-- =========================================================
         VISTA 3: PORTAFOLIO Y COTIZAR (Especialidades de Acabados)
    ========================================================== -->
    <section id="view-portafolio" class="page-view hidden">
      <div class="py-14 lg:py-20 bg-brand-warm border-b border-brand-border">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6 mb-10">
            <div>
              <span class="text-xs font-bold uppercase tracking-widest text-brand-orange" data-i18n="port_kicker"><?= t('port_kicker') ?></span>
              <h1 class="text-3xl sm:text-4xl font-extrabold text-brand-carbon mt-2" data-i18n="port_title"><?= t('port_title') ?></h1>
            </div>

            <div class="flex flex-wrap items-center gap-3">
              <div class="inline-flex flex-wrap gap-1.5 bg-white p-1.5 rounded-xl border border-brand-border" id="category-filters">
                <button type="button" data-cat="all" class="cat-btn px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-brand-slate text-white transition-all duration-150" data-i18n="f_all"><?= t('f_all') ?></button>
                <button type="button" data-cat="Drywall" class="cat-btn px-3.5 py-1.5 rounded-lg text-xs font-semibold text-neutral-600 hover:text-brand-black transition-all duration-150" data-i18n="f_drywall"><?= t('f_drywall') ?></button>
                <button type="button" data-cat="Pintura" class="cat-btn px-3.5 py-1.5 rounded-lg text-xs font-semibold text-neutral-600 hover:text-brand-black transition-all duration-150" data-i18n="f_paint"><?= t('f_paint') ?></button>
                <button type="button" data-cat="Eléctricas" class="cat-btn px-3.5 py-1.5 rounded-lg text-xs font-semibold text-neutral-600 hover:text-brand-black transition-all duration-150" data-i18n="f_elec"><?= t('f_elec') ?></button>
                <button type="button" data-cat="Limpieza" class="cat-btn px-3.5 py-1.5 rounded-lg text-xs font-semibold text-neutral-600 hover:text-brand-black transition-all duration-150" data-i18n="f_clean"><?= t('f_clean') ?></button>
              </div>

              <select id="status-filter" onchange="loadPublishedProjects(1)" class="bg-white border border-brand-border rounded-xl px-3.5 py-2 text-xs font-semibold text-brand-carbon focus:outline-none focus:border-brand-orange">
                <option value="all" data-i18n="st_all"><?= t('st_all') ?></option>
                <option value="En ejecución" data-i18n="st_active"><?= t('st_active') ?></option>
                <option value="Finalizada" data-i18n="st_done"><?= t('st_done') ?></option>
              </select>
            </div>
          </div>

          <div id="projects-grid" class="grid md:grid-cols-2 lg:grid-cols-3 gap-6">
            <!-- Renderizado dinámico -->
          </div>
          <div id="projects-pagination" class="mt-8 flex justify-center" role="navigation" aria-label="<?= htmlspecialchars(t('pagination_label'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"></div>
        </div>
      </div>

      <!-- Formulario de Cotización & Contacto -->
      <div id="bloque-cotizar" class="py-16 lg:py-20 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <div class="max-w-2xl mb-12">
            <span class="text-xs font-bold uppercase tracking-widest text-brand-orange" data-i18n="cont_kicker"><?= t('cont_kicker') ?></span>
            <h2 class="text-3xl font-extrabold text-brand-carbon mt-2" data-i18n="cont_title"><?= t('cont_title') ?></h2>
            <p class="text-base text-neutral-600 mt-2.5" data-i18n="cont_subtitle"><?= t('cont_subtitle') ?></p>
          </div>

          <div class="grid lg:grid-cols-12 gap-10 items-start">
            <form id="contact-form" method="post" action="submit_quote.php" onsubmit="handleFormSubmit(event)" class="lg:col-span-7 bg-brand-warm p-7 sm:p-9 rounded-2xl border border-brand-border space-y-5">
              <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($quoteCsrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" />
              <input type="hidden" name="locale" value="<?= htmlspecialchars($locale, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" />
              <div class="absolute -left-[10000px] top-auto h-px w-px overflow-hidden" aria-hidden="true">
                <label for="f-website">Website</label>
                <input type="text" id="f-website" name="website" tabindex="-1" autocomplete="off" />
              </div>
              <div class="grid sm:grid-cols-2 gap-5">
                <div>
                  <label for="f-name" class="block text-xs font-bold uppercase tracking-wider text-brand-slate mb-2" data-i18n="lbl_name"><?= t('lbl_name') ?></label>
                  <input type="text" id="f-name" name="name" maxlength="120" required placeholder="<?= t('placeholder_quote_name') ?>" class="w-full px-4 py-3 rounded-lg bg-white border border-brand-border text-sm focus:outline-none focus:border-brand-orange" />
                </div>
                <div>
                  <label for="f-company" class="block text-xs font-bold uppercase tracking-wider text-brand-slate mb-2" data-i18n="lbl_company"><?= t('lbl_company') ?></label>
                  <input type="text" id="f-company" name="company" maxlength="160" placeholder="<?= t('placeholder_quote_company') ?>" class="w-full px-4 py-3 rounded-lg bg-white border border-brand-border text-sm focus:outline-none focus:border-brand-orange" />
                </div>
              </div>

              <div class="grid sm:grid-cols-2 gap-5">
                <div>
                  <label for="f-email" class="block text-xs font-bold uppercase tracking-wider text-brand-slate mb-2" data-i18n="lbl_email"><?= t('lbl_email') ?></label>
                  <input type="email" id="f-email" name="email" maxlength="254" required placeholder="<?= t('placeholder_quote_email') ?>" class="w-full px-4 py-3 rounded-lg bg-white border border-brand-border text-sm focus:outline-none focus:border-brand-orange" />
                </div>
                <div>
                  <label for="f-phone" class="block text-xs font-bold uppercase tracking-wider text-brand-slate mb-2" data-i18n="lbl_phone"><?= t('lbl_phone') ?></label>
                  <input type="tel" id="f-phone" name="phone" maxlength="30" required placeholder="<?= t('placeholder_quote_phone') ?>" class="w-full px-4 py-3 rounded-lg bg-white border border-brand-border text-sm focus:outline-none focus:border-brand-orange" />
                </div>
              </div>

              <div>
                <div class="flex items-center justify-between mb-2">
                  <span class="block text-xs font-bold uppercase tracking-wider text-brand-slate" data-i18n="lbl_service"><?= t('lbl_service') ?></span>
                  <span class="text-[11px] text-neutral-500" data-i18n="lbl_service_hint"><?= t('lbl_service_hint') ?></span>
                </div>
                <div class="grid sm:grid-cols-2 gap-2.5" id="f-services-group">
                  <label class="cursor-pointer select-none">
                    <input type="checkbox" name="services[]" value="drywall" class="peer sr-only" checked />
                    <div class="px-3.5 py-2.5 rounded-lg bg-white border border-brand-border peer-checked:border-brand-orange peer-checked:bg-brand-orangeSoft text-sm font-medium text-brand-carbon flex items-center justify-between transition-all duration-150">
                      <span data-i18n="s1_t"><?= t('s1_t') ?></span>
                      <span class="w-4 h-4 rounded border border-neutral-300 peer-checked:border-brand-orange flex items-center justify-center text-[11px] font-bold text-brand-orange">✓</span>
                    </div>
                  </label>
                  <label class="cursor-pointer select-none">
                    <input type="checkbox" name="services[]" value="painting" class="peer sr-only" />
                    <div class="px-3.5 py-2.5 rounded-lg bg-white border border-brand-border peer-checked:border-brand-orange peer-checked:bg-brand-orangeSoft text-sm font-medium text-brand-carbon flex items-center justify-between transition-all duration-150">
                      <span data-i18n="s2_t"><?= t('s2_t') ?></span>
                      <span class="w-4 h-4 rounded border border-neutral-300 peer-checked:border-brand-orange flex items-center justify-center text-[11px] font-bold text-brand-orange">✓</span>
                    </div>
                  </label>
                  <label class="cursor-pointer select-none">
                    <input type="checkbox" name="services[]" value="electrical" class="peer sr-only" />
                    <div class="px-3.5 py-2.5 rounded-lg bg-white border border-brand-border peer-checked:border-brand-orange peer-checked:bg-brand-orangeSoft text-sm font-medium text-brand-carbon flex items-center justify-between transition-all duration-150">
                      <span data-i18n="s3_t"><?= t('s3_t') ?></span>
                      <span class="w-4 h-4 rounded border border-neutral-300 peer-checked:border-brand-orange flex items-center justify-center text-[11px] font-bold text-brand-orange">✓</span>
                    </div>
                  </label>
                  <label class="cursor-pointer select-none">
                    <input type="checkbox" name="services[]" value="cleaning" class="peer sr-only" />
                    <div class="px-3.5 py-2.5 rounded-lg bg-white border border-brand-border peer-checked:border-brand-orange peer-checked:bg-brand-orangeSoft text-sm font-medium text-brand-carbon flex items-center justify-between transition-all duration-150">
                      <span data-i18n="s4_t"><?= t('s4_t') ?></span>
                      <span class="w-4 h-4 rounded border border-neutral-300 peer-checked:border-brand-orange flex items-center justify-center text-[11px] font-bold text-brand-orange">✓</span>
                    </div>
                  </label>
                </div>
                <p id="services-error" class="hidden text-xs text-red-600 font-medium mt-1.5" data-i18n="err_service"><?= t('err_service') ?></p>
              </div>

              <div>
                <label for="f-message" class="block text-xs font-bold uppercase tracking-wider text-brand-slate mb-2" data-i18n="lbl_msg"><?= t('lbl_msg') ?></label>
                <textarea id="f-message" name="message" rows="4" maxlength="5000" required placeholder="<?= t('placeholder_quote_details') ?>" class="w-full px-4 py-3 rounded-lg bg-white border border-brand-border text-sm focus:outline-none focus:border-brand-orange"></textarea>
              </div>

              <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pt-1">
                <div class="flex items-center gap-2 text-xs text-neutral-500">
                  <span class="w-2 h-2 rounded-full bg-brand-emerald"></span>
                  <span data-i18n="recaptcha_note"><?= t('recaptcha_note') ?></span>
                </div>
                <button id="quote-submit" type="submit" class="px-7 py-3.5 rounded-lg bg-brand-orange hover:bg-brand-orangeHover text-white font-semibold text-sm transition-colors duration-150 shadow-sm" data-i18n="btn_send"><?= t('btn_send') ?></button>
              </div>

              <div id="form-feedback" class="hidden p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-sm" role="status" aria-live="polite"></div>
            </form>

            <div class="lg:col-span-5 space-y-5">
              <a href="https://wa.me/573000000000?text=<?= rawurlencode($translations['wa_message']) ?>" target="_blank" rel="noopener" class="flex items-center justify-between p-5 rounded-xl bg-brand-emerald hover:bg-teal-800 text-white transition-colors duration-150 shadow-sm">
                <div class="flex items-center gap-4">
                  <div class="w-11 h-11 rounded-lg bg-white/15 flex items-center justify-center shrink-0">
                    <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 24 24">
                      <path d="M12.031 6.172c-3.181 0-5.767 2.586-5.768 5.766-.001 1.298.38 2.27 1.019 3.287l-.582 2.128 2.182-.573c.978.58 1.911.928 3.145.929 3.178 0 5.767-2.587 5.768-5.766.001-3.187-2.575-5.77-5.764-5.771zm3.392 8.244c-.144.405-.837.774-1.17.824-.299.045-.677.063-1.092-.069-.252-.08-.575-.187-.988-.365-1.739-.751-2.874-2.502-2.961-2.617-.087-.116-.708-.94-.708-1.793s.448-1.273.607-1.446c.159-.173.346-.217.462-.217l.332.006c.106.005.249-.04.39.298.144.347.491 1.2.534 1.287.043.087.072.188.014.304-.058.116-.087.188-.173.289l-.26.304c-.087.086-.177.18-.076.354.101.174.449.741.964 1.201.662.591 1.221.774 1.394.86s.274.072.376-.043c.101-.116.433-.506.549-.68.116-.173.231-.145.39-.087s1.011.477 1.184.564.289.13.332.202c.045.072.045.419-.1.824z"/>
                    </svg>
                  </div>
                  <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-teal-100">WhatsApp Business</p>
                    <p class="text-base font-bold" data-i18n="wa_cta"><?= t('wa_cta') ?></p>
                  </div>
                </div>
                <span class="text-lg font-bold">→</span>
              </a>

              <div class="flex items-center justify-between p-5 rounded-xl bg-brand-warm border border-brand-border">
                <div class="flex items-center gap-4">
                  <div class="w-11 h-11 rounded-lg bg-brand-slate text-white flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                    </svg>
                  </div>
                  <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-neutral-500" data-i18n="email_lbl"><?= t('email_lbl') ?></p>
                    <p class="text-sm font-bold text-brand-carbon">contacto@shalombiladi.com</p>
                  </div>
                </div>
                <button type="button" onclick="copyEmail()" class="px-3 py-1.5 rounded-lg bg-white border border-brand-border text-xs font-semibold hover:border-brand-orange transition-colors duration-150" id="copy-btn" data-i18n="copy_btn"><?= t('copy_btn') ?></button>
              </div>

              <div class="rounded-2xl overflow-hidden border border-brand-border bg-white">
                <div class="p-4 flex items-center justify-between border-b border-brand-border bg-brand-warm">
                  <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-brand-orange" data-i18n="loc_kicker"><?= t('loc_kicker') ?></p>
                    <p class="text-sm font-semibold text-brand-carbon" data-i18n="map_address"><?= t('map_address') ?></p>
                  </div>
                  <span class="text-xs text-neutral-500 font-mono"><?= t('footer_region') ?> CO</span>
                </div>
                <iframe
                  class="block h-56 w-full border-0"
                  title="<?= t('map_address') ?>"
                  src="https://www.openstreetmap.org/export/embed.html?bbox=-74.194356%2C11.223332%2C-74.182356%2C11.231332&amp;layer=mapnik&amp;marker=11.227332%2C-74.188356"
                  loading="lazy"
                  referrerpolicy="no-referrer-when-downgrade"
                  allowfullscreen>
                </iframe>
                <div class="space-y-2 p-4">
                  <p class="text-xs leading-relaxed text-neutral-600" data-i18n="map_approx"><?= t('map_approx') ?></p>
                  <a
                    class="inline-flex text-sm font-semibold text-brand-slate underline decoration-brand-orange underline-offset-2 hover:text-brand-orange"
                    href="https://www.openstreetmap.org/?mlat=11.227332&amp;mlon=-74.188356#map=17/11.227332/-74.188356"
                    target="_blank"
                    rel="noopener noreferrer"
                    data-i18n="map_open"><?= t('map_open') ?></a>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- =========================================================
         VISTA 4: TRABAJA CON NOSOTROS
    ========================================================== -->
    <section id="view-trabaja" class="page-view hidden">
      <div class="bg-brand-warm border-b border-brand-border py-14 lg:py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6">
            <div class="max-w-2xl">
              <span class="text-xs font-bold uppercase tracking-widest text-brand-orange" data-i18n="car_kicker"><?= t('car_kicker') ?></span>
              <h1 class="text-3xl sm:text-4xl font-extrabold text-brand-carbon mt-2" data-i18n="car_title"><?= t('car_title') ?></h1>
              <p class="text-base text-neutral-600 mt-3 leading-relaxed" data-i18n="car_subtitle"><?= t('car_subtitle') ?></p>
            </div>

            <div class="inline-flex flex-wrap gap-1.5 bg-white p-1.5 rounded-xl border border-brand-border" id="job-filters">
              <button type="button" data-area="all" class="job-cat-btn px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-brand-slate text-white transition-all duration-150" data-i18n="jf_all"><?= t('jf_all') ?></button>
              <button type="button" data-area="Acabados" class="job-cat-btn px-3.5 py-1.5 rounded-lg text-xs font-semibold text-neutral-600 hover:text-brand-black transition-all duration-150" data-i18n="jf_field"><?= t('jf_field') ?></button>
              <button type="button" data-area="Eléctricas" class="job-cat-btn px-3.5 py-1.5 rounded-lg text-xs font-semibold text-neutral-600 hover:text-brand-black transition-all duration-150" data-i18n="jf_eng"><?= t('jf_eng') ?></button>
              <button type="button" data-area="Limpieza" class="job-cat-btn px-3.5 py-1.5 rounded-lg text-xs font-semibold text-neutral-600 hover:text-brand-black transition-all duration-150" data-i18n="jf_hseq"><?= t('jf_hseq') ?></button>
            </div>
          </div>
        </div>
      </div>

      <div class="py-14 lg:py-20 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <div id="jobs-grid" class="grid md:grid-cols-2 gap-6">
            <!-- Renderizado dinámico por JS -->
          </div>
          <div id="jobs-pagination" class="mt-8 flex justify-center" role="navigation" aria-label="<?= htmlspecialchars(t('pagination_label'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"></div>

          <div class="mt-10 p-7 rounded-2xl bg-brand-warm border border-brand-border flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
              <h2 class="text-base font-bold text-brand-carbon" data-i18n="car_open_t"><?= t('car_open_t') ?></h2>
              <p class="text-sm text-neutral-600 mt-1" data-i18n="car_open_d"><?= t('car_open_d') ?></p>
            </div>
            <button type="button" onclick="openJobModal()" class="shrink-0 px-5 py-3 rounded-lg bg-brand-slate hover:bg-brand-slateHover text-white text-sm font-semibold transition-colors duration-150" data-i18n="car_open_btn"><?= t('car_open_btn') ?></button>
          </div>
        </div>
      </div>
    </section>

    <!-- =========================================================
         VISTA 5: SOY SHALOM (Diseño luminoso, limpio y moderno)
    ========================================================== -->
    <section id="view-soy-shalom" class="page-view hidden bg-brand-warm blueprint-grid-light py-14 lg:py-20">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Cabecera luminosa -->
        <div class="bg-white rounded-2xl p-7 sm:p-10 border border-brand-border shadow-xs mb-10 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
          <div class="max-w-2xl">
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-brand-orangeSoft border border-brand-orange/30 text-brand-orange text-xs font-bold mb-3">
              <span class="w-2 h-2 rounded-full bg-brand-orange"></span>
              <span data-i18n="ss_badge"><?= t('ss_badge') ?></span>
            </div>
            <h1 class="text-3xl sm:text-4xl font-extrabold text-brand-carbon" data-i18n="ss_title"><?= t('ss_title') ?></h1>
            <p class="text-base text-neutral-600 mt-2.5 leading-relaxed" data-i18n="ss_subtitle"><?= t('ss_subtitle') ?></p>
          </div>

          <button type="button" onclick="openStaffModal('ss_c1_t')" class="self-start lg:self-center inline-flex items-center gap-2 px-6 py-3.5 rounded-xl bg-brand-orange hover:bg-brand-orangeHover text-white font-semibold text-sm transition-colors duration-150 shadow-sm shrink-0">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
            </svg>
            <span data-i18n="ss_login_btn"><?= t('ss_login_btn') ?></span>
          </button>
        </div>

        <!-- 4 Tarjetas Luminosas -->
        <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-6">
          <!-- 1. GesDoc -->
          <div class="p-6 rounded-2xl bg-white border border-brand-border hover:border-brand-orange shadow-xs hover:shadow-md transition-all duration-150 flex flex-col justify-between group">
            <div>
              <div class="flex items-center justify-between mb-4">
                <div class="w-11 h-11 rounded-xl bg-brand-orangeSoft text-brand-orange flex items-center justify-center">
                  <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                  </svg>
                </div>
                <span class="text-[11px] font-mono text-neutral-400 bg-brand-surface px-2 py-0.5 rounded">gesdoc.shalombiladi.com</span>
              </div>
              <h2 class="text-lg font-bold text-brand-carbon" data-i18n="ss_c1_t"><?= t('ss_c1_t') ?></h2>
              <p class="text-sm text-neutral-600 mt-2 leading-relaxed" data-i18n="ss_c1_d"><?= t('ss_c1_d') ?></p>
            </div>
            <button type="button" onclick="openStaffModal('ss_c1_t')" class="mt-6 inline-flex items-center gap-1.5 text-sm font-bold text-brand-orange group-hover:translate-x-0.5 transition-transform duration-150" data-i18n="ss_access"><?= t('ss_access') ?></button>
          </div>

          <!-- 2. SSO -->
          <div class="p-6 rounded-2xl bg-white border border-brand-border hover:border-brand-slate shadow-xs hover:shadow-md transition-all duration-150 flex flex-col justify-between group">
            <div>
              <div class="flex items-center justify-between mb-4">
                <div class="w-11 h-11 rounded-xl bg-brand-slate/10 text-brand-slate flex items-center justify-center">
                  <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/>
                  </svg>
                </div>
                <span class="text-[11px] font-mono text-neutral-400 bg-brand-surface px-2 py-0.5 rounded">auth.shalombiladi.com</span>
              </div>
              <h2 class="text-lg font-bold text-brand-carbon" data-i18n="ss_c2_t"><?= t('ss_c2_t') ?></h2>
              <p class="text-sm text-neutral-600 mt-2 leading-relaxed" data-i18n="ss_c2_d"><?= t('ss_c2_d') ?></p>
            </div>
            <button type="button" onclick="openStaffModal('ss_c2_t')" class="mt-6 inline-flex items-center gap-1.5 text-sm font-bold text-brand-slate group-hover:text-brand-orange transition-colors duration-150" data-i18n="ss_c2_cta"><?= t('ss_c2_cta') ?></button>
          </div>

          <!-- 3. HSEQ / EPP -->
          <div class="p-6 rounded-2xl bg-white border border-brand-border hover:border-brand-emerald shadow-xs hover:shadow-md transition-all duration-150 flex flex-col justify-between group">
            <div>
              <div class="flex items-center justify-between mb-4">
                <div class="w-11 h-11 rounded-xl bg-brand-emerald/10 text-brand-emerald flex items-center justify-center">
                  <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                  </svg>
                </div>
                <span class="text-[11px] font-mono text-brand-emerald bg-brand-emerald/10 px-2 py-0.5 rounded font-semibold">HSEQ · EPP</span>
              </div>
              <h2 class="text-lg font-bold text-brand-carbon" data-i18n="ss_c3_t"><?= t('ss_c3_t') ?></h2>
              <p class="text-sm text-neutral-600 mt-2 leading-relaxed" data-i18n="ss_c3_d"><?= t('ss_c3_d') ?></p>
            </div>
            <button type="button" onclick="openStaffModal('ss_c3_t')" class="mt-6 inline-flex items-center gap-1.5 text-sm font-bold text-brand-emerald group-hover:text-brand-orange transition-colors duration-150" data-i18n="ss_c3_cta"><?= t('ss_c3_cta') ?></button>
          </div>

          <!-- 4. Soporte -->
          <div class="p-6 rounded-2xl bg-white border border-brand-border hover:border-brand-slate shadow-xs hover:shadow-md transition-all duration-150 flex flex-col justify-between group">
            <div>
              <div class="flex items-center justify-between mb-4">
                <div class="w-11 h-11 rounded-xl bg-brand-surface text-brand-carbon flex items-center justify-center">
                  <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M18.364 5.636l-3.536 3.536m0 5.656l3.536 3.536M9.172 9.172L5.636 5.636m3.536 9.192l-3.536 3.536M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-5 0a4 4 0 11-8 0 4 4 0 018 0z"/>
                  </svg>
                </div>
                <span class="text-[11px] font-mono text-neutral-400 bg-brand-surface px-2 py-0.5 rounded"><?= t('ss_c4_t') ?></span>
              </div>
              <h2 class="text-lg font-bold text-brand-carbon" data-i18n="ss_c4_t"><?= t('ss_c4_t') ?></h2>
              <p class="text-sm text-neutral-600 mt-2 leading-relaxed" data-i18n="ss_c4_d"><?= t('ss_c4_d') ?></p>
            </div>
            <button type="button" onclick="openStaffModal('ss_c4_t')" class="mt-6 inline-flex items-center gap-1.5 text-sm font-bold text-brand-slate group-hover:text-brand-orange transition-colors duration-150" data-i18n="ss_c4_cta"><?= t('ss_c4_cta') ?></button>
          </div>
        </div>
      </div>
    </section>

  </main>

  <!-- =========================================================
       FOOTER CORPORATIVO (Equilibrado con Azul Pizarra)
  ========================================================== -->
  <footer class="bg-brand-slate text-blue-100 border-t border-slate-800">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14">
      <div class="grid md:grid-cols-12 gap-10 pb-10 border-b border-white/10">
        
        <div class="md:col-span-5 space-y-4">
          <div class="flex items-center gap-3">
            <svg viewBox="0 0 64 76" class="w-8 h-9" fill="none">
              <path d="M33.5 3C22.8 3 15.2 9.4 13.4 17.6L8.2 23.8C6.6 25.7 6.3 28.4 7.4 30.6L10.3 36.4C11.1 38 12.7 39 14.5 39H17.2L15.4 46.8C14.9 48.9 15.6 51.1 17.2 52.6L29.6 64.5C31.2 66 33.7 65.8 35.1 64.1L47.8 48.6C53.2 42 56 33.6 55.4 25.1C54.6 12.6 45.4 3 33.5 3Z" fill="#FF8800"/>
              <path d="M21 22.5L27.5 24.5L23.5 28.2L21 22.5Z" fill="#FFFFFF"/>
              <path d="M41.5 16.5C46.2 21.8 47.6 30.2 44.2 37.8L32.4 55.2L29.2 47.4C35.8 42.6 40.4 33.4 41.5 16.5Z" fill="#FFFFFF"/>
            </svg>
            <span class="font-brand font-extrabold text-xl text-white">Shalom Biladi</span>
          </div>
          <p class="text-sm text-blue-200 max-w-sm leading-relaxed" data-i18n="footer_desc"><?= t('footer_desc') ?></p>
        </div>

        <div class="md:col-span-3 space-y-2.5 text-sm">
          <p class="text-xs font-bold uppercase tracking-wider text-white mb-3" data-i18n="footer_nav"><?= t('footer_nav') ?></p>
          <button type="button" onclick="navigateTo('inicio')" class="block text-left hover:text-brand-orange transition-colors duration-150" data-i18n="nav_home"><?= t('nav_home') ?></button>
          <button type="button" onclick="navigateTo('empresa')" class="block text-left hover:text-brand-orange transition-colors duration-150" data-i18n="nav_company"><?= t('nav_company') ?></button>
          <button type="button" onclick="navigateTo('portafolio')" class="block text-left hover:text-brand-orange transition-colors duration-150" data-i18n="nav_portfolio"><?= t('nav_portfolio') ?></button>
          <button type="button" onclick="navigateTo('trabaja')" class="block text-left hover:text-brand-orange transition-colors duration-150" data-i18n="nav_careers"><?= t('nav_careers') ?></button>
        </div>

        <div class="md:col-span-4 space-y-2.5 text-sm">
          <p class="text-xs font-bold uppercase tracking-wider text-white mb-3" data-i18n="footer_legal"><?= t('footer_legal') ?></p>
          <a href="document.php?lang=<?= rawurlencode($locale) ?>&amp;doc=datos" class="block hover:text-brand-orange transition-colors duration-150"><?= t('doc_data_title') ?></a>
          <a href="document.php?lang=<?= rawurlencode($locale) ?>&amp;doc=confidencialidad" class="block hover:text-brand-orange transition-colors duration-150"><?= t('doc_confidentiality_title') ?></a>
          <a href="document.php?lang=<?= rawurlencode($locale) ?>&amp;doc=etica" class="block hover:text-brand-orange transition-colors duration-150"><?= t('doc_ethics_title') ?></a>
          <button type="button" onclick="navigateTo('soy-shalom')" class="inline-flex items-center gap-1.5 pt-1 text-brand-orange font-semibold hover:text-orange-300 transition-colors duration-150" data-i18n="nav_soy_shalom"><?= t('nav_soy_shalom') ?></button>
        </div>
      </div>

      <div class="pt-6 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-blue-200/80">
        <p>© 2026 Shalom Constructor S.A.S. (Shalom Biladi). <span data-i18n="rights"><?= t('rights') ?></span></p>
        <p>shalombiladi.com · <?= t('footer_region') ?></p>
      </div>
    </div>
  </footer>

  <!-- Botón Flotante WhatsApp Business -->
  <a href="https://wa.me/573000000000?text=<?= rawurlencode($translations['wa_message']) ?>" target="_blank" rel="noopener" aria-label="<?= t('aria_whatsapp') ?>" class="fixed bottom-5 right-5 z-40 p-3.5 rounded-full bg-brand-emerald hover:bg-teal-800 text-white shadow-lg transition-transform duration-150 hover:scale-105 flex items-center justify-center">
    <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 24 24">
      <path d="M12.031 6.172c-3.181 0-5.767 2.586-5.768 5.766-.001 1.298.38 2.27 1.019 3.287l-.582 2.128 2.182-.573c.978.58 1.911.928 3.145.929 3.178 0 5.767-2.587 5.768-5.766.001-3.187-2.575-5.77-5.764-5.771zm3.392 8.244c-.144.405-.837.774-1.17.824-.299.045-.677.063-1.092-.069-.252-.08-.575-.187-.988-.365-1.739-.751-2.874-2.502-2.961-2.617-.087-.116-.708-.94-.708-1.793s.448-1.273.607-1.446c.159-.173.346-.217.462-.217l.332.006c.106.005.249-.04.39.298.144.347.491 1.2.534 1.287.043.087.072.188.014.304-.058.116-.087.188-.173.289l-.26.304c-.087.086-.177.18-.076.354.101.174.449.741.964 1.201.662.591 1.221.774 1.394.86s.274.072.376-.043c.101-.116.433-.506.549-.68.116-.173.231-.145.39-.087s1.011.477 1.184.564.289.13.332.202c.045.072.045.419-.1.824z"/>
    </svg>
  </a>

  <!-- =========================================================
       MODAL FICHA TÉCNICA DE OBRA
  ========================================================== -->
  <div id="project-modal" class="hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4" onclick="closeProjectModal()">
    <div class="bg-white rounded-2xl max-w-2xl w-full overflow-hidden shadow-2xl border border-brand-border" onclick="event.stopPropagation()">
      <div class="p-6 sm:p-8 bg-brand-slate text-white blueprint-grid-slate flex items-start justify-between gap-4">
        <div>
          <div class="flex items-center gap-2 mb-2">
            <span id="pm-cat" class="px-2.5 py-0.5 rounded bg-brand-orange text-white text-xs font-bold"><?= t('pm_cat_lbl') ?></span>
            <span id="pm-status" class="px-2.5 py-0.5 rounded bg-white/15 text-blue-100 text-xs font-medium"><?= t('pm_status_lbl') ?></span>
          </div>
          <h3 id="pm-title" class="text-xl sm:text-2xl font-extrabold text-white"><?= t('pm_title_lbl') ?></h3>
          <p id="pm-loc" class="text-xs text-blue-200 mt-1"><?= t('pm_location_lbl') ?></p>
        </div>
        <button type="button" onclick="closeProjectModal()" class="p-2 rounded-lg bg-white/10 hover:bg-white/20 text-white text-sm">✕</button>
      </div>

      <div class="p-6 sm:p-8 space-y-6">
        <div>
          <p class="text-xs font-bold uppercase tracking-wider text-neutral-400 mb-1.5" data-i18n="pm_scope_lbl"><?= t('pm_scope_lbl') ?></p>
          <p id="pm-desc" class="text-sm text-neutral-700 leading-relaxed"></p>
        </div>

        <div class="grid grid-cols-3 gap-4 p-4 rounded-xl bg-brand-warm border border-brand-border text-sm">
          <div>
            <p class="text-xs text-neutral-500" data-i18n="pm_area_lbl"><?= t('pm_area_lbl') ?></p>
            <p id="pm-area" class="font-bold text-brand-carbon mt-0.5"></p>
          </div>
          <div>
            <p class="text-xs text-neutral-500" data-i18n="pm_norm_lbl"><?= t('pm_norm_lbl') ?></p>
            <p id="pm-norm" class="font-bold text-brand-carbon mt-0.5"></p>
          </div>
          <div>
            <p class="text-xs text-neutral-500" data-i18n="pm_year_lbl"><?= t('pm_year_lbl') ?></p>
            <p id="pm-year" class="font-bold text-brand-carbon mt-0.5"></p>
          </div>
        </div>

        <div class="flex justify-end gap-3 pt-2">
          <button type="button" onclick="closeProjectModal()" class="px-4 py-2.5 rounded-lg border border-brand-border text-sm font-semibold text-neutral-700 hover:bg-brand-surface" data-i18n="close_btn"><?= t('close_btn') ?></button>
          <button type="button" onclick="quoteFromModal()" class="px-5 py-2.5 rounded-lg bg-brand-orange hover:bg-brand-orangeHover text-white text-sm font-semibold" data-i18n="pm_quote_btn"><?= t('pm_quote_btn') ?></button>
        </div>
      </div>
    </div>
  </div>

  <!-- =========================================================
       MODAL POSTULACIÓN LABORAL (Trabaja con nosotros)
  ========================================================== -->
  <div id="job-modal" class="hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 overflow-y-auto" onclick="closeJobModal()">
    <div class="bg-white rounded-2xl max-w-xl w-full overflow-hidden shadow-2xl border border-brand-border my-8" onclick="event.stopPropagation()">
      <div class="p-6 bg-brand-slate text-white blueprint-grid-slate flex items-start justify-between gap-4">
        <div>
          <span class="text-xs font-bold uppercase tracking-wider text-brand-orange" data-i18n="jm_kicker"><?= t('jm_kicker') ?></span>
          <h3 id="jm-role" class="text-xl font-extrabold text-white mt-1"><?= t('pm_role_placeholder') ?></h3>
        </div>
        <button type="button" onclick="closeJobModal()" class="p-1.5 rounded-lg bg-white/10 hover:bg-white/20 text-white">✕</button>
      </div>

      <form id="job-form" method="post" action="submit_application.php" enctype="multipart/form-data" onsubmit="handleJobSubmit(event)" class="p-6 space-y-4">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($applicationCsrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" />
        <input type="hidden" name="locale" value="<?= htmlspecialchars($locale, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" />
        <input type="hidden" name="role" id="jf-role-input" />
        <input type="hidden" name="job_id" id="jf-job-id" />
        <div class="absolute -left-[10000px] top-auto h-px w-px overflow-hidden" aria-hidden="true">
          <label for="jf-website">Website</label>
          <input type="text" id="jf-website" name="website" tabindex="-1" autocomplete="off" />
        </div>
        <div class="grid sm:grid-cols-2 gap-4">
          <div>
            <label for="jf-name" class="block text-xs font-bold uppercase tracking-wider text-brand-slate mb-1.5" data-i18n="jm_fullname"><?= t('jm_fullname') ?></label>
            <input type="text" id="jf-name" name="name" maxlength="160" required placeholder="<?= t('placeholder_job_name') ?>" class="w-full px-3.5 py-2.5 rounded-lg bg-brand-warm border border-brand-border text-sm focus:outline-none focus:border-brand-orange" />
          </div>
          <div>
            <label for="jf-doc" class="block text-xs font-bold uppercase tracking-wider text-brand-slate mb-1.5" data-i18n="jm_doc"><?= t('jm_doc') ?></label>
            <input type="text" id="jf-doc" name="doc" maxlength="60" required placeholder="<?= t('placeholder_job_doc') ?>" class="w-full px-3.5 py-2.5 rounded-lg bg-brand-warm border border-brand-border text-sm font-mono focus:outline-none focus:border-brand-orange" />
          </div>
        </div>

        <div class="grid sm:grid-cols-2 gap-4">
          <div>
            <label for="jf-phone" class="block text-xs font-bold uppercase tracking-wider text-brand-slate mb-1.5" data-i18n="jm_phone"><?= t('jm_phone') ?></label>
            <input type="tel" id="jf-phone" name="phone" maxlength="30" required placeholder="<?= t('placeholder_job_phone') ?>" class="w-full px-3.5 py-2.5 rounded-lg bg-brand-warm border border-brand-border text-sm focus:outline-none focus:border-brand-orange" />
          </div>
          <div>
            <label for="jf-city" class="block text-xs font-bold uppercase tracking-wider text-brand-slate mb-1.5" data-i18n="jm_city"><?= t('jm_city') ?></label>
            <input type="text" id="jf-city" name="city" maxlength="120" required placeholder="<?= t('placeholder_job_city') ?>" class="w-full px-3.5 py-2.5 rounded-lg bg-brand-warm border border-brand-border text-sm focus:outline-none focus:border-brand-orange" />
          </div>
        </div>

        <div class="grid sm:grid-cols-2 gap-4">
          <div>
            <label for="jf-exp" class="block text-xs font-bold uppercase tracking-wider text-brand-slate mb-1.5" data-i18n="jm_exp"><?= t('jm_exp') ?></label>
            <input type="number" id="jf-exp" name="experience" min="0" max="45" required placeholder="<?= t('placeholder_job_experience') ?>" class="w-full px-3.5 py-2.5 rounded-lg bg-brand-warm border border-brand-border text-sm focus:outline-none focus:border-brand-orange" />
          </div>
          <div>
            <label for="jf-size" class="block text-xs font-bold uppercase tracking-wider text-brand-slate mb-1.5" data-i18n="jm_size"><?= t('jm_size') ?></label>
            <select id="jf-size" name="uniform_size" class="w-full px-3.5 py-2.5 rounded-lg bg-brand-warm border border-brand-border text-sm focus:outline-none focus:border-brand-orange">
              <option value="S"><?= t('uniform_size_s') ?></option>
              <option value="M" selected><?= t('uniform_size_m') ?></option>
              <option value="L"><?= t('uniform_size_l') ?></option>
              <option value="XL"><?= t('uniform_size_xl') ?></option>
            </select>
          </div>
        </div>

        <div>
          <label class="block text-xs font-bold uppercase tracking-wider text-brand-slate mb-1.5" data-i18n="jm_cv"><?= t('jm_cv') ?></label>
          <input type="file" id="jf-cv" name="cv" accept=".pdf,application/pdf" required onchange="validateCvFile(this)" class="w-full text-xs text-neutral-600 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-brand-slate file:text-white hover:file:bg-brand-slateHover cursor-pointer bg-brand-warm border border-brand-border rounded-lg p-1.5" />
          <p id="cv-status" class="text-xs text-neutral-500 mt-1"></p>
        </div>

        <div id="job-feedback" class="hidden p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs leading-relaxed"></div>

        <div class="flex justify-end gap-3 pt-2">
          <button type="button" onclick="closeJobModal()" class="px-4 py-2.5 rounded-lg border border-brand-border text-xs font-semibold text-neutral-700 hover:bg-brand-surface" data-i18n="close_btn"><?= t('close_btn') ?></button>
          <button type="submit" class="px-5 py-2.5 rounded-lg bg-brand-orange hover:bg-brand-orangeHover text-white text-xs font-semibold" data-i18n="jm_submit"><?= t('jm_submit') ?></button>
        </div>
      </form>
    </div>
  </div>

  <!-- =========================================================
       MODAL ACCESO COLABORADORES — SOY SHALOM (Luminoso)
  ========================================================== -->
  <div id="staff-modal" class="hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4" onclick="closeStaffModal()">
    <div class="bg-white text-brand-carbon rounded-2xl max-w-md w-full p-6 sm:p-8 shadow-2xl border border-brand-border" onclick="event.stopPropagation()">
      <div class="flex items-start justify-between gap-4 pb-4 border-b border-brand-border">
        <div>
          <span class="text-xs font-bold uppercase tracking-wider text-brand-orange"><?= t('staff_access_title') ?></span>
          <h3 id="sm-service" class="text-xl font-extrabold text-brand-carbon mt-1"><?= t('staff_default_service') ?></h3>
        </div>
        <button type="button" onclick="closeStaffModal()" class="p-1.5 rounded-lg hover:bg-brand-surface text-neutral-500">✕</button>
      </div>

      <form onsubmit="handleStaffLogin(event)" class="mt-5 space-y-4">
        <p class="text-xs text-neutral-600 leading-relaxed" data-i18n="sm_desc"><?= t('sm_desc') ?></p>
        <div>
          <label class="block text-xs font-bold uppercase tracking-wider text-brand-slate mb-1.5" data-i18n="sm_user"><?= t('sm_user') ?></label>
          <input type="text" id="sm-user-input" required placeholder="<?= t('placeholder_staff_user') ?>" class="w-full px-3.5 py-2.5 rounded-lg bg-brand-warm border border-brand-border text-sm text-brand-carbon font-mono focus:outline-none focus:border-brand-orange" />
        </div>
        <div>
          <label class="block text-xs font-bold uppercase tracking-wider text-brand-slate mb-1.5" data-i18n="sm_pass"><?= t('sm_pass') ?></label>
          <input type="password" required placeholder="••••••••" class="w-full px-3.5 py-2.5 rounded-lg bg-brand-warm border border-brand-border text-sm text-brand-carbon focus:outline-none focus:border-brand-orange" />
        </div>

        <div id="staff-feedback" class="hidden p-3.5 rounded-xl bg-brand-orangeSoft border border-brand-orange/30 text-brand-carbon text-xs leading-relaxed"></div>

        <div class="pt-2 flex flex-col gap-2.5">
          <button type="submit" class="w-full py-3 rounded-lg bg-brand-orange hover:bg-brand-orangeHover text-white font-semibold text-sm transition-colors duration-150" data-i18n="sm_btn"><?= t('sm_btn') ?></button>
          <p class="text-[11px] text-center text-neutral-500"><?= t('staff_secure_connection') ?></p>
        </div>
      </form>
    </div>
  </div>

  <dialog id="quote-success-modal" aria-labelledby="quote-success-title" aria-describedby="quote-success-greeting" class="quote-success-dialog max-h-[90vh] w-[calc(100%-2rem)] max-w-xl overflow-visible border-0 bg-transparent p-0 text-brand-carbon">
    <section class="max-h-[90vh] overflow-y-auto rounded-2xl border border-brand-border bg-white shadow-2xl">
      <div class="p-6 text-center sm:p-8">
        <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-full bg-emerald-50 text-brand-emerald ring-8 ring-emerald-50/60">
          <svg class="h-9 w-9" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="m5 12 4 4L19 6"/>
          </svg>
        </div>
        <h2 id="quote-success-title" tabindex="-1" class="text-2xl font-extrabold text-brand-slate outline-none sm:text-3xl" data-i18n="quote_success_title"><?= t('quote_success_title') ?></h2>
        <p id="quote-success-greeting" class="mt-2 text-sm leading-relaxed text-neutral-600 sm:text-base"></p>
      </div>

      <div class="mx-5 mb-5 rounded-xl border border-brand-border bg-brand-warm p-4 sm:mx-8 sm:mb-6 sm:p-5">
        <h3 class="mb-3 text-xs font-bold uppercase tracking-wider text-brand-orange" data-i18n="quote_success_summary"><?= t('quote_success_summary') ?></h3>
        <dl class="grid gap-3 text-sm sm:grid-cols-2">
          <div>
            <dt class="text-xs font-semibold text-neutral-500" data-i18n="lbl_name"><?= t('lbl_name') ?></dt>
            <dd id="quote-success-name" class="mt-0.5 break-words font-semibold text-brand-carbon"></dd>
          </div>
          <div>
            <dt class="text-xs font-semibold text-neutral-500" data-i18n="lbl_company"><?= t('lbl_company') ?></dt>
            <dd id="quote-success-company" class="mt-0.5 break-words font-semibold text-brand-carbon"></dd>
          </div>
          <div>
            <dt class="text-xs font-semibold text-neutral-500" data-i18n="lbl_email"><?= t('lbl_email') ?></dt>
            <dd id="quote-success-email" class="mt-0.5 break-words font-semibold text-brand-carbon"></dd>
          </div>
          <div>
            <dt class="text-xs font-semibold text-neutral-500" data-i18n="lbl_phone"><?= t('lbl_phone') ?></dt>
            <dd id="quote-success-phone" class="mt-0.5 break-words font-semibold text-brand-carbon"></dd>
          </div>
          <div class="sm:col-span-2">
            <dt class="text-xs font-semibold text-neutral-500" data-i18n="lbl_service"><?= t('lbl_service') ?></dt>
            <dd id="quote-success-services" class="mt-0.5 break-words font-semibold text-brand-carbon"></dd>
          </div>
          <div class="sm:col-span-2">
            <dt class="text-xs font-semibold text-neutral-500" data-i18n="lbl_msg"><?= t('lbl_msg') ?></dt>
            <dd id="quote-success-message" class="mt-0.5 max-h-24 overflow-y-auto whitespace-pre-wrap break-words text-neutral-700"></dd>
          </div>
        </dl>
      </div>

      <div class="px-5 pb-5 sm:px-8 sm:pb-7">
        <button id="quote-success-close" type="button" class="w-full rounded-lg bg-brand-orange px-5 py-3 font-semibold text-white shadow-sm transition-colors hover:bg-brand-orangeHover focus:outline-none focus:ring-2 focus:ring-brand-orange focus:ring-offset-2" onclick="closeQuoteSuccessModal()" data-i18n="quote_success_close"><?= t('quote_success_close') ?></button>
      </div>
    </section>
  </dialog>

  <!-- =========================================================
       LÓGICA DE VISTAS INDEPENDIENTES E INTERNACIONALIZACIÓN
  ========================================================== -->
  <script src="assets/js/app.js?v=<?= rawurlencode((string) hash_file('sha256', __DIR__ . '/assets/js/app.js')) ?>" defer></script>
</body>
</html>