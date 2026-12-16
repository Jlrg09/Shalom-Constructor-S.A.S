let currentView = 'inicio';
    const currentLang = window.shalomLocale;
    let currentCategory = 'all';
    let currentJobArea = 'all';
    const publicPageSize = 9;
    const publicRefreshInterval = 60000;
    let currentProjectPage = 1;
    let currentJobPage = 1;
    let projectTotal = 0;
    let jobTotal = 0;
    let projectRequestId = 0;
    let jobRequestId = 0;
    let homeRequestId = 0;
    let lastProjectRefresh = 0;
    let lastJobRefresh = 0;
    let lastHomeRefresh = 0;
    let featuredProjectsData = [];
    let projectLoadFailed = false;
    let jobLoadFailed = false;
    let homeLoadFailed = false;

    const validViews = ['inicio', 'empresa', 'portafolio', 'trabaja', 'soy-shalom'];

    function navigateTo(view, scrollTargetId = null) {
      if (!validViews.includes(view)) view = 'inicio';
      const viewChanged = currentView !== view;
      currentView = view;

      validViews.forEach(v => {
        const el = document.getElementById(`view-${v}`);
        if (el) {
          if (v === view) {
            el.classList.remove('hidden');
          } else {
            el.classList.add('hidden');
          }
        }
      });

      document.querySelectorAll('.nav-tab').forEach(btn => {
        const isActive = btn.getAttribute('data-nav') === view;
        if (view === 'soy-shalom' && isActive) {
          btn.className = 'nav-tab px-3.5 py-2 rounded-lg inline-flex items-center gap-1.5 bg-brand-orangeSoft text-brand-orange font-bold border border-brand-orange/30 transition-all duration-150';
        } else if (isActive) {
          btn.className = 'nav-tab px-3.5 py-2 rounded-lg bg-brand-slate text-white font-semibold transition-all duration-150';
        } else {
          btn.className = 'nav-tab px-3.5 py-2 rounded-lg text-neutral-600 hover:text-brand-carbon hover:bg-brand-surface transition-all duration-150' + (btn.getAttribute('data-nav') === 'soy-shalom' ? ' inline-flex items-center gap-1.5 font-semibold text-brand-slate' : '');
        }
      });

      document.querySelectorAll('.nav-tab-m').forEach(btn => {
        const isActive = btn.getAttribute('data-nav-m') === view;
        btn.className = isActive
          ? 'nav-tab-m w-full text-left flex items-center gap-2 px-3 py-2.5 rounded-lg text-base font-bold bg-brand-slate text-white'
          : 'nav-tab-m w-full text-left flex items-center gap-2 px-3 py-2.5 rounded-lg text-base font-medium text-neutral-700 hover:bg-brand-surface';
      });

      if (window.location.hash !== `#${view}`) {
        history.replaceState(null, '', `#${view}`);
      }

      if (scrollTargetId) {
        setTimeout(() => {
          const target = document.getElementById(scrollTargetId);
          if (target) target.scrollIntoView({ behavior: 'smooth' });
        }, 40);
      } else {
        window.scrollTo({ top: 0, behavior: 'smooth' });
      }

      if (viewChanged) {
        refreshPageData(view, true);
      } else if (Date.now() - getLastRefresh(view) >= publicRefreshInterval) {
        refreshPageData(view, false);
      }
    }

    function getLastRefresh(view) {
      if (view === 'inicio') return lastHomeRefresh;
      if (view === 'portafolio') return lastProjectRefresh;
      if (view === 'trabaja') return lastJobRefresh;
      return Date.now();
    }

    function refreshPageData(view, resetPage) {
      if (view === 'inicio') {
        loadHomeFeatured();
      } else if (view === 'portafolio' && (resetPage || currentProjectPage === 1)) {
        loadPublishedProjects(resetPage ? 1 : currentProjectPage);
      } else if (view === 'trabaja' && (resetPage || currentJobPage === 1)) {
        loadPublishedJobs(resetPage ? 1 : currentJobPage);
      }
    }

    function goToQuote() {
      navigateTo('portafolio', 'bloque-cotizar');
    }

    function selectServiceAndGoQuote(serviceVal) {
      const checkboxes = document.querySelectorAll('input[name="services[]"]');
      checkboxes.forEach(cb => {
        cb.checked = cb.value === serviceVal;
      });
      const errEl = document.getElementById('services-error');
      if (errEl) errEl.classList.add('hidden');
      navigateTo('portafolio', 'bloque-cotizar');
    }

    const i18n = window.shalomTranslations;

    function translate(key, values = {}) {
      const template = i18n[key];
      if (typeof template !== 'string') {
        throw new Error(`Missing translation: ${key}`);
      }

      return template.replace(/\{(\w+)\}/g, (placeholder, name) => {
        if (!Object.prototype.hasOwnProperty.call(values, name)) {
          throw new Error(`Missing value "${name}" for translation: ${key}`);
        }
        return String(values[name]);
      });
    }

    function localizedText(values, context) {
      const value = values && values[currentLang];
      if (typeof value !== 'string' || value.length === 0) {
        throw new Error(`Missing ${currentLang} content for ${context}`);
      }
      return value;
    }

    let projectsData = [];
    let jobsData = [];

    function setLanguage(lang) {
      if (!window.shalomSupportedLocales.includes(lang)) {
        throw new RangeError(`Unsupported language: ${lang}`);
      }

      const url = new URL(window.location.href);
      url.searchParams.set('lang', lang);
      window.location.assign(url.toString());
    }

    function toggleLangDropdown() {
      const menu = document.getElementById('lang-dropdown-menu');
      menu.classList.toggle('hidden');
    }

    document.addEventListener('click', (e) => {
      const wrapper = document.getElementById('lang-dropdown-wrapper');
      const menu = document.getElementById('lang-dropdown-menu');
      if (wrapper && menu && !wrapper.contains(e.target)) {
        menu.classList.add('hidden');
      }
    });

    function buildProjectCardHTML(p) {
      const catLabels = {
        Drywall: i18n.f_drywall,
        Pintura: i18n.f_paint,
        Eléctricas: i18n.f_elec,
        Limpieza: i18n.f_clean
      };
      const statusLabels = {
        'En ejecución': i18n.st_active,
        'Finalizada': i18n.st_done
      };
      const isRunning = p.status === 'En ejecución';
      const titleText = localizedText(p.title, `project ${p.id} title`);
      const shortText = localizedText(p.short, `project ${p.id} summary`);
      const areaText = localizedText(p.area, `project ${p.id} area`);

      return `
        <article class="bg-white rounded-2xl border border-brand-border hover:border-brand-orange overflow-hidden flex flex-col justify-between transition-all duration-150 shadow-xs hover:shadow-md">
          <div>
            <div class="h-40 bg-brand-slate blueprint-grid-slate relative p-5 flex flex-col justify-between">
              <div class="flex items-center justify-between gap-2">
                <span class="px-2.5 py-1 rounded-md bg-brand-orange text-white text-xs font-bold">${escapeHtml(catLabels[p.category])}</span>
                <span class="px-2.5 py-1 rounded-md text-xs font-semibold ${isRunning ? 'bg-amber-400/20 text-amber-200 border border-amber-300/30' : 'bg-emerald-400/20 text-emerald-200 border border-emerald-300/30'}">
                  ${escapeHtml(statusLabels[p.status])}
                </span>
              </div>
              <div class="flex items-end justify-between text-blue-100 text-xs">
                <span>📍 ${escapeHtml(p.location)}</span>
                <span class="font-mono text-blue-200">${escapeHtml(areaText)}</span>
              </div>
            </div>
            <div class="p-6">
              <h3 class="text-lg font-bold text-brand-carbon leading-snug">${escapeHtml(titleText)}</h3>
              <p class="text-sm text-neutral-600 mt-2.5 leading-relaxed">${escapeHtml(shortText)}</p>
            </div>
          </div>
          <div class="px-6 pb-6 pt-2">
            <button type="button" onclick="openProjectModal(${p.id})" class="inline-flex items-center gap-1.5 text-sm font-bold text-brand-orange hover:text-brand-orangeHover transition-colors duration-150">
              ${i18n.view_spec}
            </button>
          </div>
        </article>
      `;
    }

    function renderHomeFeatured() {
      const grid = document.getElementById('home-featured-grid');
      if (!grid) return;
      grid.innerHTML = homeLoadFailed
        ? `<p class="md:col-span-3 text-center text-sm text-red-700 py-8">${escapeHtml(i18n.projects_load_error)}</p>`
        : featuredProjectsData.length
          ? featuredProjectsData.map(buildProjectCardHTML).join('')
          : `<p class="md:col-span-3 text-center text-sm text-neutral-500 py-8">${escapeHtml(i18n.no_items)}</p>`;
    }

    function renderProjects() {
      const grid = document.getElementById('projects-grid');
      if (!grid) return;
      const statusVal = document.getElementById('status-filter').value;

      const filtered = projectsData.filter(p => {
        const matchCat = currentCategory === 'all' || p.category === currentCategory;
        const matchStatus = statusVal === 'all' || p.status === statusVal;
        return matchCat && matchStatus;
      });

      grid.innerHTML = projectLoadFailed
        ? `<p class="md:col-span-2 lg:col-span-3 text-center text-sm text-red-700 py-8">${escapeHtml(i18n.projects_load_error)}</p>`
        : filtered.length
          ? filtered.map(buildProjectCardHTML).join('')
          : `<p class="md:col-span-2 lg:col-span-3 text-center text-sm text-neutral-500 py-8">${escapeHtml(i18n.no_items)}</p>`;
      renderPagination('projects-pagination', currentProjectPage, Math.ceil(projectTotal / publicPageSize), loadPublishedProjects);
    }

    function renderPagination(containerId, page, totalPages, onPageChange) {
      const container = document.getElementById(containerId);
      if (!container) return;
      container.innerHTML = '';
      container.classList.toggle('hidden', totalPages <= 1);
      if (totalPages <= 1) return;

      const previous = document.createElement('button');
      previous.type = 'button';
      previous.textContent = translate('pagination_previous');
      previous.disabled = page <= 1;
      previous.className = 'px-3 py-2 rounded-lg border border-brand-border text-sm font-semibold text-brand-slate disabled:opacity-40 disabled:cursor-not-allowed hover:bg-brand-surface';
      previous.addEventListener('click', () => onPageChange(page - 1));

      const pageLabel = document.createElement('span');
      pageLabel.className = 'px-4 py-2 text-sm text-neutral-600';
      pageLabel.setAttribute('aria-live', 'polite');
      pageLabel.textContent = translate('pagination_page', { page, total: totalPages });

      const next = document.createElement('button');
      next.type = 'button';
      next.textContent = translate('pagination_next');
      next.disabled = page >= totalPages;
      next.className = previous.className;
      next.addEventListener('click', () => onPageChange(page + 1));

      container.append(previous, pageLabel, next);
    }

    async function loadHomeFeatured() {
      const requestId = ++homeRequestId;
      lastHomeRefresh = Date.now();
      try {
        const response = await fetch('api.php?resource=projects&limit=3&offset=0', {
          headers: { Accept: 'application/json' },
          credentials: 'same-origin',
          cache: 'no-store'
        });
        const result = await response.json();
        if (!response.ok || !Array.isArray(result.data)) {
          throw new Error('Published portfolio projects could not be loaded.');
        }
        if (requestId !== homeRequestId) return;
        featuredProjectsData = result.data;
        homeLoadFailed = false;
        renderHomeFeatured();
      } catch (error) {
        if (requestId === homeRequestId) {
          homeLoadFailed = true;
          featuredProjectsData = [];
          renderHomeFeatured();
          console.error('Could not load featured portfolio projects.', error);
        }
      }
    }

    async function loadPublishedProjects(page = currentProjectPage) {
      const requestId = ++projectRequestId;
      lastProjectRefresh = Date.now();
      const status = document.getElementById('status-filter').value;
      const params = new URLSearchParams({
        resource: 'projects',
        limit: String(publicPageSize),
        offset: String((page - 1) * publicPageSize)
      });
      if (currentCategory !== 'all') params.set('category', currentCategory);
      if (status !== 'all') params.set('status', status);

      try {
        const response = await fetch(`api.php?${params.toString()}`, {
          headers: { Accept: 'application/json' },
          credentials: 'same-origin',
          cache: 'no-store'
        });
        const result = await response.json();
        if (!response.ok || !Array.isArray(result.data) || !Number.isInteger(result.total)) {
          throw new Error('Published portfolio projects could not be loaded.');
        }
        if (requestId !== projectRequestId) return;
        if (page > 1 && (page - 1) * publicPageSize >= result.total) {
          return loadPublishedProjects(Math.max(1, Math.ceil(result.total / publicPageSize)));
        }
        currentProjectPage = page;
        projectTotal = result.total;
        projectsData = result.data;
        projectLoadFailed = false;
        renderProjects();
      } catch (error) {
        if (requestId === projectRequestId) {
          projectLoadFailed = true;
          projectTotal = 0;
          projectsData = [];
          renderProjects();
          console.error('Could not load live portfolio projects.', error);
        }
      }
    }

    function renderJobs() {
      const grid = document.getElementById('jobs-grid');
      if (!grid) return;

      const filtered = jobsData.filter(j => currentJobArea === 'all' || j.area === currentJobArea);

      const areaLabels = {
        Acabados: i18n.jf_field,
        Eléctricas: i18n.jf_eng,
        Limpieza: i18n.jf_hseq
      };

      grid.innerHTML = jobLoadFailed
        ? `<p class="md:col-span-2 text-center text-sm text-red-700 py-8">${escapeHtml(i18n.jobs_load_error)}</p>`
        : filtered.length ? filtered.map(j => {
        const title = localizedText(j.title, `job ${j.id} title`);
        const reqs = localizedText(j.reqs, `job ${j.id} requirements`);
        const contract = localizedText(j.contract, `job ${j.id} contract`);
        return `
          <article class="p-6 rounded-2xl bg-brand-warm border border-brand-border hover:border-brand-orange transition-all duration-150 flex flex-col justify-between">
            <div>
              <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                <span class="px-2.5 py-1 rounded-md bg-brand-slate text-white text-xs font-semibold">${escapeHtml(areaLabels[j.area])}</span>
                <span class="text-xs font-semibold text-brand-orange bg-brand-orangeSoft px-2.5 py-1 rounded-md border border-brand-orange/20">${escapeHtml(contract)}</span>
              </div>
              <h2 class="text-lg font-bold text-brand-carbon">${escapeHtml(title)}</h2>
              <p class="text-xs text-neutral-500 mt-1">📍 ${escapeHtml(j.location)}</p>
              <p class="text-sm text-neutral-600 mt-3 leading-relaxed">${escapeHtml(reqs)}</p>
            </div>
            <div class="pt-5 mt-5 border-t border-brand-border flex items-center justify-between">
              <span class="text-xs text-neutral-500 font-mono">REF-SB-${escapeHtml(j.id)}</span>
              <button type="button" class="job-apply-btn inline-flex items-center gap-1.5 text-sm font-bold text-brand-orange hover:text-brand-orangeHover transition-colors duration-150" data-job-id="${escapeHtml(j.id)}">
                ${i18n.car_apply_btn}
              </button>
            </div>
          </article>
        `;
      }).join('') : `<p class="md:col-span-2 text-center text-sm text-neutral-500 py-8">${escapeHtml(i18n.no_items)}</p>`;
      renderPagination('jobs-pagination', currentJobPage, Math.ceil(jobTotal / publicPageSize), loadPublishedJobs);

      grid.querySelectorAll('.job-apply-btn').forEach(button => {
        button.addEventListener('click', () => {
          const job = jobsData.find(item => String(item.id) === button.dataset.jobId);
          if (!job) return;
          openJobModal(localizedText(job.title, `job ${job.id} title`), job.id);
        });
      });
    }

    function escapeHtml(value) {
      return String(value).replace(/[&<>"']/g, character => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;'
      })[character]);
    }

    async function loadPublishedJobs(page = currentJobPage) {
      const requestId = ++jobRequestId;
      lastJobRefresh = Date.now();
      const params = new URLSearchParams({
        resource: 'jobs',
        limit: String(publicPageSize),
        offset: String((page - 1) * publicPageSize)
      });
      if (currentJobArea !== 'all') params.set('area', currentJobArea);
      try {
        const response = await fetch(`api.php?${params.toString()}`, {
          headers: { Accept: 'application/json' },
          credentials: 'same-origin',
          cache: 'no-store'
        });
        const result = await response.json();
        if (!response.ok || !Array.isArray(result.data) || !Number.isInteger(result.total)) {
          throw new Error('Public jobs could not be loaded.');
        }
        if (requestId !== jobRequestId) return;
        if (page > 1 && (page - 1) * publicPageSize >= result.total) {
          return loadPublishedJobs(Math.max(1, Math.ceil(result.total / publicPageSize)));
        }
        currentJobPage = page;
        jobTotal = result.total;
        jobsData = result.data;
        jobLoadFailed = false;
        renderJobs();
      } catch (error) {
        if (requestId === jobRequestId) {
          jobLoadFailed = true;
          jobTotal = 0;
          jobsData = [];
          renderJobs();
          console.error('Could not load live job postings.', error);
        }
      }
    }

    document.querySelectorAll('.job-cat-btn').forEach(btn => {
      btn.addEventListener('click', () => {
        currentJobArea = btn.getAttribute('data-area');
        document.querySelectorAll('.job-cat-btn').forEach(b => {
          b.className = 'job-cat-btn px-3.5 py-1.5 rounded-lg text-xs font-semibold text-neutral-600 hover:text-brand-black transition-all duration-150';
        });
        btn.className = 'job-cat-btn px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-brand-slate text-white transition-all duration-150';
        loadPublishedJobs(1);
      });
    });

    function openJobModal(roleTitle = i18n.general_application_role, jobId = null) {
      document.getElementById('jm-role').textContent = roleTitle;
      document.getElementById('jf-role-input').value = roleTitle;
      document.getElementById('jf-job-id').value = jobId === null ? '' : String(jobId);
      const feedback = document.getElementById('job-feedback');
      feedback.classList.remove('bg-red-50', 'border-red-200', 'text-red-900');
      feedback.classList.add('bg-emerald-50', 'border-emerald-200', 'text-emerald-900');
      feedback.classList.add('hidden');
      document.getElementById('cv-status').textContent = '';
      document.getElementById('job-modal').classList.remove('hidden');
    }

    function closeJobModal() {
      document.getElementById('job-modal').classList.add('hidden');
    }

    function validateCvFile(input) {
      const status = document.getElementById('cv-status');
      const file = input.files && input.files[0];
      if (!file) {
        status.textContent = '';
        return;
      }
      if (file.type !== 'application/pdf') {
        status.className = 'text-xs text-red-600 mt-1 font-medium';
        status.textContent = i18n.cv_invalid_pdf;
        input.value = '';
        return;
      }
      if (file.size > 5 * 1024 * 1024) {
        status.className = 'text-xs text-red-600 mt-1 font-medium';
        status.textContent = i18n.cv_too_large;
        input.value = '';
        return;
      }
      status.className = 'text-xs text-emerald-700 mt-1 font-medium';
      status.textContent = `✓ ${file.name} (${(file.size / 1024 / 1024).toFixed(2)} MB)`;
    }

    async function handleJobSubmit(e) {
      e.preventDefault();
      const form = e.currentTarget;
      const name = document.getElementById('jf-name').value.trim();
      const doc = document.getElementById('jf-doc').value.trim();
      const role = document.getElementById('jf-role-input').value;
      const feedback = document.getElementById('job-feedback');
      const submitButton = form.querySelector('button[type="submit"]');
      feedback.classList.add('hidden');
      submitButton.disabled = true;
      try {
        const response = await fetch(form.action, {
          method: 'POST',
          body: new FormData(form),
          headers: { Accept: 'application/json' },
          credentials: 'same-origin'
        });
        const result = await response.json();
        if (!response.ok || result.success !== true) {
          throw new Error(result.error === 'rate_limited' ? 'rate_limited' : 'submit_failed');
        }

        feedback.textContent = translate('job_feedback_received', {
          radicado: result.application_number,
          name,
          doc,
          role
        });
        feedback.classList.remove('bg-red-50', 'border-red-200', 'text-red-900');
        feedback.classList.add('bg-emerald-50', 'border-emerald-200', 'text-emerald-900');
        feedback.classList.remove('hidden');
        form.reset();
        document.getElementById('cv-status').textContent = '';
      } catch (error) {
        feedback.textContent = translate(error.message === 'rate_limited' ? 'job_submit_later' : 'job_submit_error');
        feedback.classList.remove('bg-emerald-50', 'border-emerald-200', 'text-emerald-900');
        feedback.classList.add('bg-red-50', 'border-red-200', 'text-red-900');
        feedback.classList.remove('hidden');
      } finally {
        submitButton.disabled = false;
      }
    }

    function openStaffModal(serviceName) {
      const translatedService = i18n[serviceName];
      if (typeof translatedService !== 'string') {
        throw new Error(`Missing translation: ${serviceName}`);
      }
      document.getElementById('sm-service').textContent = translatedService;
      document.getElementById('staff-feedback').classList.add('hidden');
      document.getElementById('staff-modal').classList.remove('hidden');
    }

    function closeStaffModal() {
      document.getElementById('staff-modal').classList.add('hidden');
    }

    function handleStaffLogin(e) {
      e.preventDefault();
      const user = document.getElementById('sm-user-input').value.trim();
      const service = document.getElementById('sm-service').textContent;
      const feedback = document.getElementById('staff-feedback');

      feedback.textContent = translate('staff_feedback_verifying', { user, service });
      feedback.classList.remove('hidden');
    }

    document.querySelectorAll('.cat-btn').forEach(btn => {
      btn.addEventListener('click', () => {
        currentCategory = btn.getAttribute('data-cat');
        document.querySelectorAll('.cat-btn').forEach(b => {
          b.className = 'cat-btn px-3.5 py-1.5 rounded-lg text-xs font-semibold text-neutral-600 hover:text-brand-black transition-all duration-150';
        });
        btn.className = 'cat-btn px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-brand-slate text-white transition-all duration-150';
        loadPublishedProjects(1);
      });
    });

    let activeProjectTitle = '';
    function openProjectModal(id) {
      const p = projectsData.find(item => item.id === id)
        || (featuredProjectsData || []).find(item => item.id === id);
      if (!p) return;
      activeProjectTitle = localizedText(p.title, `project ${p.id} title`);

      const catLabels = {
        Drywall: i18n.f_drywall,
        Pintura: i18n.f_paint,
        Eléctricas: i18n.f_elec,
        Limpieza: i18n.f_clean
      };
      const statusLabels = {
        'En ejecución': i18n.st_active,
        'Finalizada': i18n.st_done
      };

      document.getElementById('pm-cat').textContent = catLabels[p.category] || p.category;
      document.getElementById('pm-status').textContent = statusLabels[p.status] || p.status;
      document.getElementById('pm-title').textContent = activeProjectTitle;
      document.getElementById('pm-loc').textContent = `📍 ${p.location}`;
      document.getElementById('pm-desc').textContent = localizedText(p.scope, `project ${p.id} scope`);
      document.getElementById('pm-area').textContent = localizedText(p.area, `project ${p.id} area`);
      document.getElementById('pm-norm').textContent = localizedText(p.norm, `project ${p.id} standard`);
      document.getElementById('pm-year').textContent = p.year;

      document.getElementById('project-modal').classList.remove('hidden');
    }

    function closeProjectModal() {
      document.getElementById('project-modal').classList.add('hidden');
    }

    function quoteFromModal() {
      closeProjectModal();
      const msgField = document.getElementById('f-message');
      msgField.value = translate('quote_modal_message', { title: activeProjectTitle });
      navigateTo('portafolio', 'bloque-cotizar');
    }

    async function handleFormSubmit(e) {
      e.preventDefault();
      const form = e.currentTarget;
      const name = document.getElementById('f-name').value.trim();
      const company = document.getElementById('f-company').value.trim();
      const email = document.getElementById('f-email').value.trim();
      const phone = document.getElementById('f-phone').value.trim();
      const message = document.getElementById('f-message').value.trim();
      const serviceKeys = {
        drywall: 's1_t',
        painting: 's2_t',
        electrical: 's3_t',
        cleaning: 's4_t'
      };
      const selectedServices = Array.from(document.querySelectorAll('input[name="services[]"]:checked')).map(cb => {
        const key = serviceKeys[cb.value];
        if (!key) {
          throw new Error(`Unknown service selected: ${cb.value}`);
        }
        return i18n[key];
      });
      const errEl = document.getElementById('services-error');
      const feedback = document.getElementById('form-feedback');
      const submitButton = document.getElementById('quote-submit');

      if (selectedServices.length === 0) {
        errEl.classList.remove('hidden');
        return;
      }
      errEl.classList.add('hidden');

      feedback.classList.add('hidden');
      feedback.textContent = '';
      submitButton.disabled = true;
      submitButton.textContent = i18n.quote_sending;

      try {
        const response = await fetch(form.action, {
          method: 'POST',
          body: new FormData(form),
          headers: { Accept: 'application/json' },
          credentials: 'same-origin'
        });
        const result = await response.json();

        if (!response.ok || result.success !== true) {
          throw new Error(result.error === 'rate_limited' ? 'rate_limited' : 'send_failed');
        }

        document.getElementById('quote-success-greeting').textContent = translate('quote_success_greeting', { name });
        document.getElementById('quote-success-name').textContent = name;
        document.getElementById('quote-success-company').textContent = company || i18n.quote_company_not_provided;
        document.getElementById('quote-success-email').textContent = email;
        document.getElementById('quote-success-phone').textContent = phone;
        document.getElementById('quote-success-services').textContent = selectedServices.join(', ');
        document.getElementById('quote-success-message').textContent = message;
        form.reset();
        document.getElementById('quote-success-modal').showModal();
        document.getElementById('quote-success-title').focus();
      } catch (error) {
        const messageKey = error.message === 'rate_limited' ? 'quote_send_later' : 'quote_send_error';
        feedback.classList.remove('bg-emerald-50', 'border-emerald-200', 'text-emerald-900');
        feedback.classList.add('bg-red-50', 'border-red-200', 'text-red-900');
        feedback.textContent = i18n[messageKey];
        feedback.classList.remove('hidden');
      } finally {
        submitButton.disabled = false;
        submitButton.textContent = i18n.btn_send;
      }
    }

    function closeQuoteSuccessModal() {
      const modal = document.getElementById('quote-success-modal');
      if (modal.open) {
        modal.close();
        document.getElementById('quote-submit').focus();
      }
    }

    function copyEmail() {
      const temp = document.createElement('textarea');
      temp.value = 'contacto@shalombiladi.com';
      document.body.appendChild(temp);
      temp.select();
      document.execCommand('copy');
      document.body.removeChild(temp);

      const btn = document.getElementById('copy-btn');
      btn.textContent = i18n.copied_btn;
      setTimeout(() => {
        btn.textContent = i18n.copy_btn;
      }, 2000);
    }

    document.addEventListener('visibilitychange', () => {
      if (!document.hidden) refreshPageData(currentView, false);
    });
    window.setInterval(() => {
      if (document.hidden) return;
      if (currentView === 'inicio') {
        loadHomeFeatured();
      } else if (currentView === 'portafolio' && currentProjectPage === 1) {
        loadPublishedProjects(1);
      } else if (currentView === 'trabaja' && currentJobPage === 1) {
        loadPublishedJobs(1);
      }
    }, publicRefreshInterval);

    document.getElementById('mobile-menu-btn').addEventListener('click', () => {
      document.getElementById('mobile-menu').classList.toggle('hidden');
    });
    function closeMobileMenu() {
      document.getElementById('mobile-menu').classList.add('hidden');
    }

    // Inicialización según hash de URL (permite abrir directamente #trabaja o #soy-shalom)
    const initialHash = window.location.hash.replace('#', '');
    navigateTo(validViews.includes(initialHash) ? initialHash : 'inicio');
    renderHomeFeatured();
    renderProjects();
    renderJobs();
