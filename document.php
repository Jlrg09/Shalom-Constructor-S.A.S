<?php
declare(strict_types=1);

require __DIR__ . '/includes/i18n.php';
require __DIR__ . '/includes/public_documents.php';

$locale = $_GET['lang'] ?? 'es';
if (!is_string($locale) || !in_array($locale, SUPPORTED_LOCALES, true)) {
    http_response_code(400);
    exit('Idioma no soportado.');
}

$translations = loadTranslations($locale);
$documentKey = $_GET['doc'] ?? '';
$documents = publicDocumentCatalog();
if (!is_string($documentKey) || !array_key_exists($documentKey, $documents)) {
    http_response_code(404);
    exit(t('doc_not_found'));
}

$document = $documents[$documentKey];
$pageTitle = t($document['title_key']);
$pdfPath = __DIR__ . DIRECTORY_SEPARATOR . 'documents' . DIRECTORY_SEPARATOR . $document['filename'];
$pdfAvailable = is_file($pdfPath) && is_readable($pdfPath);
$approvalDate = $document['approval_date'];

if ($approvalDate !== null) {
    if (!is_string($approvalDate)) {
        throw new UnexpectedValueException('Document approval date must be a string or null.');
    }

    $parsedDate = DateTimeImmutable::createFromFormat('!Y-m-d', $approvalDate);
    $dateErrors = DateTimeImmutable::getLastErrors();
    $dateHasErrors = $dateErrors !== false
        && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0);
    if ($parsedDate === false || $dateHasErrors) {
        throw new UnexpectedValueException('Document approval date must use YYYY-MM-DD format.');
    }

    $approvalDate = $parsedDate->format('Y-m-d');
}

$portalUrl = 'index.php?lang=' . rawurlencode($locale);
$homeUrl = $portalUrl . '#inicio';
$companyUrl = $portalUrl . '#empresa';
$portfolioUrl = $portalUrl . '#portafolio';
$careersUrl = $portalUrl . '#trabaja';
$staffUrl = $portalUrl . '#soy-shalom';
$documentUrl = 'document.php?lang=' . rawurlencode($locale) . '&amp;doc=';
$pdfViewUrl = 'documents/' . rawurlencode($document['filename']);
$pdfDownloadUrl = 'download.php?lang=' . rawurlencode($locale) . '&amp;document=' . rawurlencode($documentKey);
$whatsappUrl = 'https://wa.me/573000000000?text=' . rawurlencode($translations['wa_message']);
?>
<!DOCTYPE html>
<html lang="<?= $locale ?>">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= $pageTitle ?> | Shalom Biladi</title>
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
</head>
<body class="min-h-screen flex flex-col bg-white text-brand-black selection:bg-brand-orange selection:text-white">
  <header class="sticky top-0 z-40 bg-white/95 backdrop-blur-md border-b border-brand-border">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
      <div class="flex items-center justify-between h-20">
        <a href="<?= htmlspecialchars($homeUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" class="flex items-center gap-3.5 py-2 pr-4 group" aria-label="<?= t('aria_home') ?>">
          <div class="w-10 h-10 flex items-center justify-center shrink-0">
            <svg viewBox="0 0 64 76" class="w-9 h-10 transition-transform duration-300 group-hover:scale-105" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
              <path d="M33.5 3C22.8 3 15.2 9.4 13.4 17.6L8.2 23.8C6.6 25.7 6.3 28.4 7.4 30.6L10.3 36.4C11.1 38 12.7 39 14.5 39H17.2L15.4 46.8C14.9 48.9 15.6 51.1 17.2 52.6L29.6 64.5C31.2 66 33.7 65.8 35.1 64.1L47.8 48.6C53.2 42 56 33.6 55.4 25.1C54.6 12.6 45.4 3 33.5 3Z" fill="#FF8800"/>
              <path d="M21 22.5L27.5 24.5L23.5 28.2L21 22.5Z" fill="#FFFFFF"/>
              <path d="M41.5 16.5C46.2 21.8 47.6 30.2 44.2 37.8L32.4 55.2L29.2 47.4C35.8 42.6 40.4 33.4 41.5 16.5Z" fill="#FFFFFF"/>
            </svg>
          </div>
          <span class="flex flex-col">
            <span class="font-brand font-extrabold text-xl tracking-tight text-brand-carbon leading-none">Shalom Biladi</span>
            <span class="text-[11px] font-medium text-neutral-500 tracking-wider uppercase mt-1"><?= t('brand_tagline') ?></span>
          </span>
        </a>

        <nav class="hidden lg:flex items-center gap-1.5 text-[14px] font-medium" aria-label="<?= t('aria_primary_nav') ?>">
          <a href="<?= htmlspecialchars($homeUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" class="px-3.5 py-2 rounded-lg text-neutral-600 hover:text-brand-carbon hover:bg-brand-surface transition-all duration-150"><?= t('nav_home') ?></a>
          <a href="<?= htmlspecialchars($companyUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" aria-current="page" class="px-3.5 py-2 rounded-lg bg-brand-slate text-white font-semibold transition-all duration-150"><?= t('nav_company') ?></a>
          <a href="<?= htmlspecialchars($portfolioUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" class="px-3.5 py-2 rounded-lg text-neutral-600 hover:text-brand-carbon hover:bg-brand-surface transition-all duration-150"><?= t('nav_portfolio') ?></a>
          <a href="<?= htmlspecialchars($careersUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" class="px-3.5 py-2 rounded-lg text-neutral-600 hover:text-brand-carbon hover:bg-brand-surface transition-all duration-150"><?= t('nav_careers') ?></a>
          <a href="<?= htmlspecialchars($staffUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" class="px-3.5 py-2 rounded-lg inline-flex items-center gap-1.5 text-brand-slate hover:bg-brand-surface transition-all duration-150 font-semibold">
            <span class="w-1.5 h-1.5 rounded-full bg-brand-orange" aria-hidden="true"></span>
            <?= t('nav_soy_shalom') ?>
          </a>
        </nav>

        <div class="hidden lg:flex items-center gap-3">
          <nav class="inline-flex items-center bg-brand-surface border border-brand-border rounded-lg p-1 text-xs font-semibold" aria-label="<?= t('aria_language_selector') ?>">
            <?php foreach (SUPPORTED_LOCALES as $supportedLocale): ?>
              <a
                href="document.php?lang=<?= rawurlencode($supportedLocale) ?>&amp;doc=<?= rawurlencode($documentKey) ?>"
                lang="<?= $supportedLocale ?>"
                <?= $supportedLocale === $locale ? 'aria-current="page"' : '' ?>
                class="px-2.5 py-1.5 rounded-md <?= $supportedLocale === $locale ? 'bg-brand-slate text-white' : 'text-neutral-600 hover:text-brand-black hover:bg-white' ?> transition-all duration-150"
              ><?= strtoupper($supportedLocale) ?></a>
            <?php endforeach; ?>
          </nav>
          <a href="<?= htmlspecialchars($portfolioUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" class="inline-flex items-center justify-center px-4 py-2.5 rounded-lg bg-brand-orange hover:bg-brand-orangeHover text-white font-semibold text-sm transition-colors duration-150 shadow-sm">
            <?= t('cta_quote') ?>
          </a>
        </div>

        <div class="flex items-center gap-2 lg:hidden">
          <select
            aria-label="<?= t('aria_other_languages') ?>"
            class="bg-brand-surface border border-brand-border rounded-lg text-xs font-semibold px-2 py-2 focus:outline-none"
            onchange="if (this.value) window.location.href = this.value"
          >
            <?php foreach (SUPPORTED_LOCALES as $supportedLocale): ?>
              <option value="document.php?lang=<?= rawurlencode($supportedLocale) ?>&amp;doc=<?= rawurlencode($documentKey) ?>" <?= $supportedLocale === $locale ? 'selected' : '' ?>><?= strtoupper($supportedLocale) ?></option>
            <?php endforeach; ?>
          </select>
          <button type="button" id="document-menu-btn" class="p-2.5 rounded-lg text-brand-black hover:bg-brand-surface transition-colors" aria-label="<?= t('aria_open_menu') ?>" aria-expanded="false" aria-controls="document-mobile-menu">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
            </svg>
          </button>
        </div>
      </div>
    </div>
    <nav id="document-mobile-menu" class="hidden lg:hidden bg-white border-b border-brand-border px-4 pt-3 pb-6 space-y-1.5" aria-label="<?= t('aria_primary_nav') ?>">
      <a href="<?= htmlspecialchars($homeUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" class="block px-3 py-2.5 rounded-lg text-base font-medium text-neutral-700 hover:bg-brand-surface"><?= t('nav_home') ?></a>
      <a href="<?= htmlspecialchars($companyUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" aria-current="page" class="block px-3 py-2.5 rounded-lg text-base font-bold bg-brand-slate text-white"><?= t('nav_company') ?></a>
      <a href="<?= htmlspecialchars($portfolioUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" class="block px-3 py-2.5 rounded-lg text-base font-medium text-neutral-700 hover:bg-brand-surface"><?= t('nav_portfolio') ?></a>
      <a href="<?= htmlspecialchars($careersUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" class="block px-3 py-2.5 rounded-lg text-base font-medium text-neutral-700 hover:bg-brand-surface"><?= t('nav_careers') ?></a>
      <a href="<?= htmlspecialchars($staffUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" class="block px-3 py-2.5 rounded-lg text-base font-semibold text-neutral-700 hover:bg-brand-surface"><?= t('nav_soy_shalom') ?></a>
      <a href="<?= htmlspecialchars($portfolioUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" class="mt-2 inline-flex w-full items-center justify-center px-5 py-3 rounded-lg bg-brand-orange text-white font-semibold text-base"><?= t('cta_quote') ?></a>
    </nav>
  </header>

  <main class="flex-1">
    <section class="bg-brand-warm blueprint-grid-light border-b border-brand-border py-12 sm:py-16">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="max-w-4xl">
          <p class="text-xs font-bold uppercase tracking-widest text-brand-orange"><?= t('doc_page_kicker') ?></p>
          <h1 class="font-brand text-3xl sm:text-4xl lg:text-5xl font-extrabold text-brand-carbon leading-tight mt-2"><?= $pageTitle ?></h1>
          <p class="text-base sm:text-lg text-neutral-600 mt-4 leading-relaxed"><?= t('doc_page_intro') ?></p>
        </div>
      </div>
    </section>

    <section class="py-12 sm:py-16 bg-white">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <article class="max-w-4xl mx-auto bg-white rounded-2xl border border-brand-border shadow-sm p-6 sm:p-9">
          <?php if ($document['is_policy']): ?>
            <div class="mb-7 p-4 sm:p-5 rounded-xl bg-brand-warm border border-brand-border">
              <p class="text-xs font-bold uppercase tracking-wider text-neutral-500"><?= t('doc_approved_date') ?></p>
              <p class="mt-1 font-semibold text-brand-carbon">
                <?php if ($approvalDate === null): ?>
                  <?= t('doc_approval_pending') ?>
                <?php else: ?>
                  <time datetime="<?= htmlspecialchars($approvalDate, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"><?= htmlspecialchars($approvalDate, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></time>
                <?php endif; ?>
              </p>
            </div>
          <?php endif; ?>

          <section aria-labelledby="document-content-heading">
            <h2 id="document-content-heading" class="text-xl font-bold text-brand-carbon"><?= $pageTitle ?></h2>
            <p class="text-sm sm:text-base text-neutral-600 leading-relaxed mt-3"><?= t('doc_content_pending') ?></p>
          </section>

          <section class="mt-8 pt-6 border-t border-brand-border" aria-labelledby="document-pdf-heading">
            <h2 id="document-pdf-heading" class="text-sm font-bold text-brand-carbon"><?= t('doc_pdf_download') ?></h2>
            <?php if ($pdfAvailable): ?>
              <div class="flex flex-wrap gap-3 mt-4">
                <a href="<?= htmlspecialchars($pdfViewUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" target="_blank" rel="noopener" class="inline-flex items-center justify-center px-4 py-2.5 rounded-lg border border-brand-border text-sm font-semibold text-brand-slate hover:bg-brand-surface">
                  <?= t('doc_pdf_view') ?>
                </a>
                <a href="<?= $pdfDownloadUrl ?>" class="inline-flex items-center justify-center px-4 py-2.5 rounded-lg bg-brand-orange hover:bg-brand-orangeHover text-white text-sm font-semibold">
                  <?= t('doc_pdf_download') ?>
                </a>
              </div>
            <?php else: ?>
              <p class="text-sm text-neutral-600 mt-2" role="status"><?= t('doc_pdf_unavailable') ?></p>
            <?php endif; ?>
          </section>
        </article>
      </div>
    </section>
  </main>

  <footer class="bg-brand-slate text-blue-100 border-t border-slate-800">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14">
      <div class="grid md:grid-cols-12 gap-10 pb-10 border-b border-white/10">
        <div class="md:col-span-5 space-y-4">
          <div class="flex items-center gap-3">
            <svg viewBox="0 0 64 76" class="w-8 h-9" fill="none" aria-hidden="true">
              <path d="M33.5 3C22.8 3 15.2 9.4 13.4 17.6L8.2 23.8C6.6 25.7 6.3 28.4 7.4 30.6L10.3 36.4C11.1 38 12.7 39 14.5 39H17.2L15.4 46.8C14.9 48.9 15.6 51.1 17.2 52.6L29.6 64.5C31.2 66 33.7 65.8 35.1 64.1L47.8 48.6C53.2 42 56 33.6 55.4 25.1C54.6 12.6 45.4 3 33.5 3Z" fill="#FF8800"/>
              <path d="M21 22.5L27.5 24.5L23.5 28.2L21 22.5Z" fill="#FFFFFF"/>
              <path d="M41.5 16.5C46.2 21.8 47.6 30.2 44.2 37.8L32.4 55.2L29.2 47.4C35.8 42.6 40.4 33.4 41.5 16.5Z" fill="#FFFFFF"/>
            </svg>
            <span class="font-brand font-extrabold text-xl text-white">Shalom Biladi</span>
          </div>
          <p class="text-sm text-blue-200 max-w-sm leading-relaxed"><?= t('footer_desc') ?></p>
        </div>

        <div class="md:col-span-3 space-y-2.5 text-sm">
          <p class="text-xs font-bold uppercase tracking-wider text-white mb-3"><?= t('footer_nav') ?></p>
          <a href="<?= htmlspecialchars($homeUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" class="block hover:text-brand-orange transition-colors duration-150"><?= t('nav_home') ?></a>
          <a href="<?= htmlspecialchars($companyUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" class="block hover:text-brand-orange transition-colors duration-150"><?= t('nav_company') ?></a>
          <a href="<?= htmlspecialchars($portfolioUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" class="block hover:text-brand-orange transition-colors duration-150"><?= t('nav_portfolio') ?></a>
          <a href="<?= htmlspecialchars($careersUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" class="block hover:text-brand-orange transition-colors duration-150"><?= t('nav_careers') ?></a>
        </div>

        <div class="md:col-span-4 space-y-2.5 text-sm">
          <p class="text-xs font-bold uppercase tracking-wider text-white mb-3"><?= t('footer_legal') ?></p>
          <a href="<?= $documentUrl ?>datos" class="block hover:text-brand-orange transition-colors duration-150"><?= t('doc_data_title') ?></a>
          <a href="<?= $documentUrl ?>confidencialidad" class="block hover:text-brand-orange transition-colors duration-150"><?= t('doc_confidentiality_title') ?></a>
          <a href="<?= $documentUrl ?>etica" class="block hover:text-brand-orange transition-colors duration-150"><?= t('doc_ethics_title') ?></a>
          <a href="<?= htmlspecialchars($staffUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" class="inline-flex items-center gap-1.5 pt-1 text-brand-orange font-semibold hover:text-orange-300 transition-colors duration-150"><?= t('nav_soy_shalom') ?></a>
        </div>
      </div>

      <div class="pt-6 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-blue-200/80">
        <p>© 2026 Shalom Constructor S.A.S. (Shalom Biladi). <?= t('rights') ?></p>
        <p>shalombiladi.com · <?= t('footer_region') ?></p>
      </div>
    </div>
  </footer>

  <a href="<?= htmlspecialchars($whatsappUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" target="_blank" rel="noopener" aria-label="<?= t('aria_whatsapp') ?>" class="fixed bottom-5 right-5 z-40 p-3.5 rounded-full bg-brand-emerald hover:bg-teal-800 text-white shadow-lg transition-transform duration-150 hover:scale-105 flex items-center justify-center">
    <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
      <path d="M12.031 6.172c-3.181 0-5.767 2.586-5.768 5.766-.001 1.298.38 2.27 1.019 3.287l-.582 2.128 2.182-.573c.978.58 1.911.928 3.145.929 3.178 0 5.767-2.587 5.768-5.766.001-3.187-2.575-5.77-5.764-5.771zm3.392 8.244c-.144.405-.837.774-1.17.824-.299.045-.677.063-1.092-.069-.252-.08-.575-.187-.988-.365-1.739-.751-2.874-2.502-2.961-2.617-.087-.116-.708-.94-.708-1.793s.448-1.273.607-1.446c.159-.173.346-.217.462-.217l.332.006c.106.005.249-.04.39.298.144.347.491 1.2.534 1.287.043.087.072.188.014.304-.058.116-.087.188-.173.289l-.26.304c-.087.086-.177.18-.076.354.101.174.449.741.964 1.201.662.591 1.221.774 1.394.86s.274.072.376-.043c.101-.116.433-.506.549-.68.116-.173.231-.145.39-.087s1.011.477 1.184.564.289.13.332.202c.045.072.045.419-.1.824z"/>
    </svg>
  </a>

  <script>
    const menuButton = document.getElementById('document-menu-btn');
    const mobileMenu = document.getElementById('document-mobile-menu');
    menuButton.addEventListener('click', () => {
      const isExpanded = menuButton.getAttribute('aria-expanded') === 'true';
      menuButton.setAttribute('aria-expanded', String(!isExpanded));
      mobileMenu.classList.toggle('hidden', isExpanded);
    });
  </script>
</body>
</html>
