/* Arkle Homes Drive — Responsive Inline PDF.js Viewer
 * Renders PDF pages stacked vertically, fitted to container width, with zoom controls
 * and crisp Retina scaling for iPhone Safari, iOS PWA, Android Chrome & APK WebView.
 */
(function () {
  'use strict';

  const PDFJS_VERSION = '3.11.174';
  const PDFJS_SCRIPT = `https://cdn.jsdelivr.net/npm/pdfjs-dist@${PDFJS_VERSION}/build/pdf.min.js`;
  const PDFJS_WORKER = `https://cdn.jsdelivr.net/npm/pdfjs-dist@${PDFJS_VERSION}/build/pdf.worker.min.js`;

  let pdfjsLoadPromise = null;
  let activeInstance = null;

  function loadPdfJs() {
    if (window.pdfjsLib) {
      window.pdfjsLib.GlobalWorkerOptions.workerSrc = PDFJS_WORKER;
      return Promise.resolve(window.pdfjsLib);
    }
    if (pdfjsLoadPromise) return pdfjsLoadPromise;

    pdfjsLoadPromise = new Promise((resolve, reject) => {
      const script = document.createElement('script');
      script.src = PDFJS_SCRIPT;
      script.async = true;
      script.onload = () => {
        if (window.pdfjsLib) {
          window.pdfjsLib.GlobalWorkerOptions.workerSrc = PDFJS_WORKER;
          resolve(window.pdfjsLib);
        } else {
          reject(new Error('PDF.js failed to expose pdfjsLib'));
        }
      };
      script.onerror = () => reject(new Error('Unable to load PDF.js library'));
      document.head.appendChild(script);
    });
    return pdfjsLoadPromise;
  }

  function destroyActive() {
    if (!activeInstance) return;
    activeInstance.destroyed = true;
    try {
      if (activeInstance.resizeTimer) clearTimeout(activeInstance.resizeTimer);
      if (activeInstance.resizeHandler) {
        window.removeEventListener('resize', activeInstance.resizeHandler);
      }
      if (activeInstance.scrollEl && activeInstance.scrollHandler) {
        activeInstance.scrollEl.removeEventListener('scroll', activeInstance.scrollHandler);
      }
      if (activeInstance.loadingTask && typeof activeInstance.loadingTask.destroy === 'function') {
        activeInstance.loadingTask.destroy();
      }
    } catch {}
    activeInstance = null;
  }

  function renderFallbackIframe(container, url, allowDownload, filename, heightCss) {
    const hash = allowDownload ? '#toolbar=1' : '#toolbar=0&navpanes=0';
    const safeTitle = String(filename || 'PDF Document').replace(/["<>]/g, '');
    container.innerHTML = `
      <div class="w-100 d-flex flex-column" style="min-height: ${heightCss};">
        <div class="d-flex align-items-center justify-content-between gap-2 px-3 py-2 bg-dark text-light border-bottom border-secondary small">
          <span class="text-truncate"><i class="bi bi-file-earmark-pdf text-danger me-1"></i>${safeTitle}</span>
          <a href="${url}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-light flex-shrink-0">
            <i class="bi bi-box-arrow-up-right me-1"></i>Open
          </a>
        </div>
        <iframe src="${url}${hash}" title="${safeTitle}" style="width:100%; height:${heightCss}; border:0; background:#fff; display:block;"></iframe>
      </div>
    `;
  }

  async function render(container, url, options) {
    if (!container) return;
    destroyActive();

    const opts = Object.assign({
      filename: 'Document.pdf',
      allowDownload: true,
      maxHeightCss: '75vh',
      fallbackHeightCss: '72vh',
      initialScaleMode: 'fit',
    }, options || {});

    const state = {
      destroyed: false,
      pdfDoc: null,
      loadingTask: null,
      zoomMultiplier: 1.0,
      fitMode: opts.initialScaleMode === 'fit',
      rendering: false,
      rerenderQueued: false,
      scrollEl: null,
      scrollHandler: null,
      resizeHandler: null,
      resizeTimer: null,
      pageCanvases: [],
    };
    activeInstance = state;

    container.innerHTML = `
      <div class="arkle-pdf-viewer">
        <div class="arkle-pdf-controls">
          <div class="d-flex align-items-center gap-2">
            <span class="badge bg-secondary-subtle text-dark fw-semibold" id="arklePdfPageInfo">Loading...</span>
          </div>
          <div class="d-flex align-items-center gap-1">
            <button type="button" class="btn btn-sm btn-outline-light py-0 px-2" id="arklePdfZoomOut" title="Zoom out" aria-label="Zoom out">
              <i class="bi bi-dash-lg"></i>
            </button>
            <span class="px-1 fw-semibold" id="arklePdfZoomPct" style="min-width: 44px; text-align: center;">Fit</span>
            <button type="button" class="btn btn-sm btn-outline-light py-0 px-2" id="arklePdfZoomIn" title="Zoom in" aria-label="Zoom in">
              <i class="bi bi-plus-lg"></i>
            </button>
            <button type="button" class="btn btn-sm btn-outline-info py-0 px-2 ms-1" id="arklePdfFitBtn" title="Fit to screen width">
              Fit
            </button>
          </div>
        </div>
        <div class="arkle-pdf-scroll" id="arklePdfScroll" style="max-height: ${opts.maxHeightCss};">
          <div class="d-flex flex-column align-items-center justify-content-center text-light py-5" id="arklePdfLoader">
            <div class="spinner-border text-primary mb-3" role="status"></div>
            <div class="small">Rendering PDF preview...</div>
          </div>
        </div>
      </div>
    `;

    const scrollEl = container.querySelector('#arklePdfScroll');
    const pageInfoEl = container.querySelector('#arklePdfPageInfo');
    const zoomPctEl = container.querySelector('#arklePdfZoomPct');
    const zoomOutBtn = container.querySelector('#arklePdfZoomOut');
    const zoomInBtn = container.querySelector('#arklePdfZoomIn');
    const fitBtn = container.querySelector('#arklePdfFitBtn');
    state.scrollEl = scrollEl;

    function updatePageIndicator() {
      if (!state.pdfDoc || !state.pageCanvases.length) return;
      const scrollTop = scrollEl.scrollTop + 40;
      let currentPage = 1;
      for (let i = 0; i < state.pageCanvases.length; i++) {
        if (state.pageCanvases[i].offsetTop <= scrollTop) {
          currentPage = i + 1;
        } else {
          break;
        }
      }
      if (pageInfoEl) {
        pageInfoEl.textContent = `Page ${currentPage} / ${state.pdfDoc.numPages}`;
      }
    }

    async function renderAllPages() {
      if (state.destroyed || !state.pdfDoc) return;
      if (state.rendering) {
        state.rerenderQueued = true;
        return;
      }
      state.rendering = true;

      try {
        const availableWidth = Math.max(240, scrollEl.clientWidth - 16);
        const dpr = Math.min(window.devicePixelRatio || 1, 2);

        const firstPage = await state.pdfDoc.getPage(1);
        const baseViewport = firstPage.getViewport({ scale: 1 });
        const fitScale = availableWidth / baseViewport.width;
        const effectiveScale = state.fitMode ? fitScale : fitScale * state.zoomMultiplier;

        if (zoomPctEl) {
          zoomPctEl.textContent = state.fitMode ? 'Fit' : `${Math.round(state.zoomMultiplier * 100)}%`;
        }

        scrollEl.innerHTML = '';
        state.pageCanvases = [];

        for (let pageNum = 1; pageNum <= state.pdfDoc.numPages; pageNum++) {
          if (state.destroyed) return;
          const page = pageNum === 1 ? firstPage : await state.pdfDoc.getPage(pageNum);
          const viewport = page.getViewport({ scale: effectiveScale });

          const canvas = document.createElement('canvas');
          canvas.className = 'arkle-pdf-page-canvas';
          const ctx = canvas.getContext('2d', { alpha: false });
          canvas.width = Math.floor(viewport.width * dpr);
          canvas.height = Math.floor(viewport.height * dpr);
          canvas.style.width = `${Math.floor(viewport.width)}px`;
          canvas.style.height = `${Math.floor(viewport.height)}px`;
          canvas.setAttribute('aria-label', `PDF page ${pageNum}`);

          if (!opts.allowDownload) {
            canvas.oncontextmenu = (e) => e.preventDefault();
          }

          scrollEl.appendChild(canvas);
          state.pageCanvases.push(canvas);

          await page.render({
            canvasContext: ctx,
            viewport: viewport,
            transform: dpr !== 1 ? [dpr, 0, 0, dpr, 0, 0] : null,
          }).promise;
        }

        updatePageIndicator();
      } catch (err) {
        if (!state.destroyed) {
          renderFallbackIframe(container, url, opts.allowDownload, opts.filename, opts.fallbackHeightCss);
        }
      } finally {
        state.rendering = false;
        if (state.rerenderQueued && !state.destroyed) {
          state.rerenderQueued = false;
          renderAllPages();
        }
      }
    }

    try {
      const pdfjsLib = await loadPdfJs();
      if (state.destroyed) return;

      state.loadingTask = pdfjsLib.getDocument({
        url: url,
        withCredentials: true,
      });
      const pdfDoc = await state.loadingTask.promise;
      if (state.destroyed) return;

      state.pdfDoc = pdfDoc;
      if (pageInfoEl) {
        pageInfoEl.textContent = `Page 1 / ${pdfDoc.numPages}`;
      }

      zoomOutBtn?.addEventListener('click', () => {
        state.fitMode = false;
        state.zoomMultiplier = Math.max(0.6, +(state.zoomMultiplier - 0.25).toFixed(2));
        renderAllPages();
      });

      zoomInBtn?.addEventListener('click', () => {
        state.fitMode = false;
        state.zoomMultiplier = Math.min(3.0, +(state.zoomMultiplier + 0.25).toFixed(2));
        renderAllPages();
      });

      fitBtn?.addEventListener('click', () => {
        state.fitMode = true;
        state.zoomMultiplier = 1.0;
        renderAllPages();
      });

      state.scrollHandler = updatePageIndicator;
      scrollEl.addEventListener('scroll', state.scrollHandler, { passive: true });

      let lastWidth = scrollEl.clientWidth;
      state.resizeHandler = () => {
        if (state.resizeTimer) clearTimeout(state.resizeTimer);
        state.resizeTimer = setTimeout(() => {
          if (state.destroyed || !state.fitMode) return;
          if (Math.abs(scrollEl.clientWidth - lastWidth) > 20) {
            lastWidth = scrollEl.clientWidth;
            renderAllPages();
          }
        }, 200);
      };
      window.addEventListener('resize', state.resizeHandler);

      await renderAllPages();
    } catch (err) {
      if (!state.destroyed) {
        renderFallbackIframe(container, url, opts.allowDownload, opts.filename, opts.fallbackHeightCss);
      }
    }
  }

  window.ArklePdfViewer = {
    render: render,
    destroy: destroyActive,
  };
})();
