{{--
  ==============================================================================
  User Manual Flipbook Modal Partial - HisabBoi (হিসাববই)
  ==============================================================================
  Features:
  - Vanilla JS + pdf.js (CDN) + StPageFlip (CDN)
  - Realistic 3D book flip physics with hard covers and dynamic shadows
  - 2-page spread on desktop, 1-page portrait on mobile
  - Lazy PDF page rendering on canvas with high-DPI scaling
  - Single Bangla User Manual PDF source (manual-bn.pdf)
  - Keyboard controls (Left/Right arrows to flip, Esc to close)
  - Focus trapping & full accessibility (aria-labels, role="dialog")
  ==============================================================================
--}}

<!-- Modal Wrapper Container (Hidden by default, opened via JS / Sidebar link) -->
<div id="manual-flipbook-modal" 
     class="fixed inset-0 z-50 hidden items-center justify-center p-1 sm:p-2 md:p-3 overflow-hidden transition-all duration-300"
     role="dialog"
     aria-modal="true"
     aria-labelledby="manual-modal-title"
     aria-hidden="true"
     data-pdf-url="{{ asset('manual-bn.pdf') }}">

    <!-- Backdrop with Blur -->
    <div id="manual-modal-backdrop" 
         class="fixed inset-0 bg-black/60 backdrop-blur-sm transition-opacity duration-300 opacity-0"
         aria-hidden="true"></div>

    <!-- Centered Modal Card Container (Expanded Size for Readability) -->
    <div id="manual-modal-container"
         class="relative w-full max-w-[97vw] 2xl:max-w-[1700px] h-[95vh] max-h-[96vh] flex flex-col bg-white rounded-2xl shadow-2xl overflow-hidden border border-slate-200/80 transform scale-95 opacity-0 transition-all duration-300 z-10">

        <!-- 1. Top Header Toolbar -->
        <header class="flex items-center justify-between px-4 sm:px-6 py-3.5 bg-slate-50/90 border-b border-slate-200/80 shrink-0">
            <!-- Left: Icon & Title -->
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-600 flex items-center justify-center shrink-0 shadow-xs">
                    <!-- Book Open SVG Icon -->
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                    </svg>
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <h2 id="manual-modal-title" class="text-sm sm:text-base font-bold text-slate-900 leading-tight">
                            {{ __('menu.user_manual') }} &bull; {{ __('menu.app_name') }}
                        </h2>
                        <span class="hidden sm:inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                            v2.4
                        </span>
                    </div>
                    <p class="text-[11px] text-slate-500 hidden sm:block">
                        {{ __('Interactive 3D Flipbook & Operations Guide') }}
                    </p>
                </div>
            </div>

            <!-- Center: Page Counter Pill -->
            <div class="flex items-center gap-2 sm:gap-3">
                <div class="hidden xs:flex items-center gap-2 bg-white px-3 py-1 rounded-full border border-slate-200 shadow-xs text-xs font-semibold text-slate-700">
                    <span id="flipbook-page-counter" class="tabular-nums">Loading...</span>
                </div>
            </div>

            <!-- Right: Download & Close Actions -->
            <div class="flex items-center gap-2 sm:gap-3">
                <!-- Download PDF Button -->
                <a href="{{ asset('manual-bn.pdf') }}" 
                   download="HisabBoi_User_Manual_BN.pdf"
                   id="manual-download-btn"
                   class="inline-flex items-center gap-1.5 px-3 py-1.5 sm:px-3.5 sm:py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold shadow-xs transition-colors focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-1"
                   aria-label="{{ __('Download User Manual PDF') }}">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                    </svg>
                    <span class="hidden md:inline">{{ __('Download PDF') }}</span>
                </a>

                <!-- Close Modal Button -->
                <button type="button"
                        id="manual-modal-close-btn"
                        class="w-8 h-8 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 hover:text-slate-900 flex items-center justify-center transition-colors focus:outline-none focus:ring-2 focus:ring-slate-400"
                        aria-label="{{ __('Close User Manual') }}">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </header>

        <!-- 2. Book Display Viewport Area -->
        <main class="relative flex-1 min-h-0 flex items-center justify-center bg-slate-100/70 p-2 sm:p-4 overflow-hidden">
            
            <!-- Overall Loading Spinner State with Progress Bar -->
            <div id="manual-flipbook-loader" class="absolute inset-0 z-20 flex flex-col items-center justify-center bg-white/95 backdrop-blur-xs transition-opacity duration-300 px-4">
                <div class="w-full max-w-xs flex flex-col items-center text-center">
                    <div class="relative w-12 h-12 mb-3">
                        <div class="w-12 h-12 rounded-full border-4 border-slate-200"></div>
                        <div class="absolute top-0 left-0 w-12 h-12 rounded-full border-4 border-emerald-500 border-t-transparent animate-spin"></div>
                    </div>
                    <p id="manual-loader-status" class="text-sm font-semibold text-slate-700 mb-2.5">বাংলা নির্দেশিকা প্রস্তুত হচ্ছে...</p>
                    <div class="w-full h-2.5 bg-slate-200 rounded-full overflow-hidden shadow-inner mb-2">
                        <div id="modal-loader-progress-bar" class="h-full bg-emerald-500 rounded-full transition-all duration-150 ease-out" style="width: 0%;"></div>
                    </div>
                    <span id="modal-loader-progress-pct" class="text-xs font-bold text-slate-600 tabular-nums">0%</span>
                </div>
            </div>

            <!-- On-Screen Left Navigation Arrow (Previous) -->
            <button type="button"
                    id="manual-nav-prev-btn"
                    class="absolute left-2 sm:left-4 z-30 w-9 h-9 sm:w-11 sm:h-11 rounded-full bg-white/95 hover:bg-white text-slate-700 hover:text-emerald-600 shadow-md border border-slate-200/90 flex items-center justify-center transition-all hover:scale-105 focus:outline-none focus:ring-2 focus:ring-emerald-500 disabled:opacity-20 disabled:pointer-events-none"
                    aria-label="{{ __('Previous Page') }}">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                </svg>
            </button>

            <!-- Flipbook Book StPageFlip Mounting Element -->
            <div class="w-full h-full flex items-center justify-center relative overflow-hidden">
                <!-- Flipbook Container -->
                <div id="manual-flipbook" class="mx-auto shadow-2xl transition-opacity duration-300 opacity-0"></div>
            </div>

            <!-- On-Screen Right Navigation Arrow (Next) -->
            <button type="button"
                    id="manual-nav-next-btn"
                    class="absolute right-2 sm:right-4 z-30 w-9 h-9 sm:w-11 sm:h-11 rounded-full bg-white/95 hover:bg-white text-slate-700 hover:text-emerald-600 shadow-md border border-slate-200/90 flex items-center justify-center transition-all hover:scale-105 focus:outline-none focus:ring-2 focus:ring-emerald-500 disabled:opacity-20 disabled:pointer-events-none"
                    aria-label="{{ __('Next Page') }}">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                </svg>
            </button>
        </main>

        <!-- 3. Bottom Status & Navigation Footer -->
        <footer class="flex items-center justify-between px-4 sm:px-6 py-2.5 bg-white border-t border-slate-200/80 shrink-0 text-xs text-slate-500">
            <!-- Left Hint -->
            <div class="hidden sm:flex items-center gap-1.5 text-[11px] text-slate-400">
                <kbd class="px-1.5 py-0.5 rounded bg-slate-100 border border-slate-200 text-slate-600 font-mono text-[10px]">&#8592;</kbd>
                <kbd class="px-1.5 py-0.5 rounded bg-slate-100 border border-slate-200 text-slate-600 font-mono text-[10px]">&#8594;</kbd>
                <span>{{ __('to flip') }}</span>
                <span class="mx-1">&bull;</span>
                <kbd class="px-1.5 py-0.5 rounded bg-slate-100 border border-slate-200 text-slate-600 font-mono text-[10px]">Esc</kbd>
                <span>{{ __('to close') }}</span>
            </div>

            <!-- Center: Subtle Progress Indicator -->
            <div class="flex-1 sm:flex-initial flex items-center justify-center gap-2">
                <span class="text-[11px] font-medium text-slate-400 hidden xs:inline">{{ __('Progress') }}</span>
                <div class="w-36 sm:w-48 h-1.5 bg-slate-100 rounded-full overflow-hidden border border-slate-200/60">
                    <div id="flipbook-progress-fill" 
                         class="h-full bg-emerald-500 rounded-full transition-all duration-300" 
                         style="width: 10%;"></div>
                </div>
                <span id="flipbook-progress-pct" class="text-[11px] font-bold text-slate-600 tabular-nums">10%</span>
            </div>

            <!-- Right: Quick Jump Buttons -->
            <div class="flex items-center gap-1">
                <button type="button" 
                        id="flip-to-start-btn" 
                        class="px-2 py-1 rounded hover:bg-slate-100 text-slate-600 hover:text-emerald-600 font-medium text-[11px] transition-colors"
                        title="{{ __('Jump to Front Cover') }}">
                    {{ __('Cover') }}
                </button>
                <span class="text-slate-300">&bull;</span>
                <button type="button" 
                        id="flip-to-end-btn" 
                        class="px-2 py-1 rounded hover:bg-slate-100 text-slate-600 hover:text-emerald-600 font-medium text-[11px] transition-colors"
                        title="{{ __('Jump to Back Cover') }}">
                    {{ __('End') }}
                </button>
            </div>
        </footer>
    </div>
</div>

{{-- External Libraries: pdf.js (PDF Rendering) + StPageFlip (Realistic 3D Book Flip) --}}
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/page-flip@2.0.7/dist/js/page-flip.browser.js"></script>

{{-- Inline Vanilla JS Flipbook Controller --}}
<script>
(function() {
    'use strict';

    // -------------------------------------------------------------------------
    // Configuration & DOM Elements
    // -------------------------------------------------------------------------
    const modal = document.getElementById('manual-flipbook-modal');
    if (!modal) return;

    const backdrop = document.getElementById('manual-modal-backdrop');
    const container = document.getElementById('manual-modal-container');
    const closeBtn = document.getElementById('manual-modal-close-btn');
    const prevBtn = document.getElementById('manual-nav-prev-btn');
    const nextBtn = document.getElementById('manual-nav-next-btn');
    const pageCounter = document.getElementById('flipbook-page-counter');
    const progressFill = document.getElementById('flipbook-progress-fill');
    const progressPct = document.getElementById('flipbook-progress-pct');
    const flipbookMount = document.getElementById('manual-flipbook');
    const loader = document.getElementById('manual-flipbook-loader');
    const loaderStatus = document.getElementById('manual-loader-status');
    const modalLoaderProgressBar = document.getElementById('modal-loader-progress-bar');
    const modalLoaderProgressPct = document.getElementById('modal-loader-progress-pct');
    const toStartBtn = document.getElementById('flip-to-start-btn');
    const toEndBtn = document.getElementById('flip-to-end-btn');

    function updateModalLoadingProgress(percent) {
        const p = Math.max(0, Math.min(100, Math.round(percent)));
        if (modalLoaderProgressBar) {
            modalLoaderProgressBar.style.width = p + '%';
        }
        if (modalLoaderProgressPct) {
            modalLoaderProgressPct.textContent = p + '%';
        }
    }

    const pdfUrl = modal.getAttribute('data-pdf-url') || '{{ asset('manual-bn.pdf') }}';

    // -------------------------------------------------------------------------
    // PDF.js Worker Configuration
    // -------------------------------------------------------------------------
    if (window.pdfjsLib) {
        try {
            const workerCdn = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
            const blob = new Blob([`importScripts("${workerCdn}");`], { type: 'application/javascript' });
            window.pdfjsLib.GlobalWorkerOptions.workerSrc = URL.createObjectURL(blob);
        } catch (e) {
            window.pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
        }
    }

    let pdfDoc = null;
    let pageFlipInstance = null;
    let isOpen = false;
    let totalPages = 0;
    let currentPageIndex = 0;
    let renderedPages = new Set();
    let renderingPages = new Set();
    let previouslyFocusedElement = null;

    // -------------------------------------------------------------------------
    // Modal Open & Close Logic
    // -------------------------------------------------------------------------
    function openModal() {
        if (isOpen) return;
        isOpen = true;
        previouslyFocusedElement = document.activeElement;

        modal.classList.remove('hidden');
        modal.classList.add('flex');
        modal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';

        requestAnimationFrame(() => {
            backdrop.classList.remove('opacity-0');
            backdrop.classList.add('opacity-100');
            container.classList.remove('scale-95', 'opacity-0');
            container.classList.add('scale-100', 'opacity-100');
        });

        setTimeout(() => {
            closeBtn.focus();
        }, 100);

        // Load PDF once on first open
        if (!pdfDoc) {
            initPdfAndFlipbook();
        } else if (pageFlipInstance) {
            updatePageFlipSize();
        }
    }

    function closeModal() {
        if (!isOpen) return;
        isOpen = false;

        backdrop.classList.remove('opacity-100');
        backdrop.classList.add('opacity-0');
        container.classList.remove('scale-100', 'opacity-100');
        container.classList.add('scale-95', 'opacity-0');

        modal.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';

        setTimeout(() => {
            modal.classList.add('hidden');
            modal.classList.remove('flex');

            if (previouslyFocusedElement && typeof previouslyFocusedElement.focus === 'function') {
                previouslyFocusedElement.focus();
            }
        }, 300);
    }

    // Expose global opener/closer functions
    window.openManualModal = openModal;
    window.closeManualModal = closeModal;

    // Attach to triggers
    document.addEventListener('click', function(e) {
        const trigger = e.target.closest('[data-open-manual], #open-manual-btn');
        if (trigger) {
            e.preventDefault();
            openModal();
        }
    });

    closeBtn.addEventListener('click', closeModal);
    backdrop.addEventListener('click', closeModal);

    // -------------------------------------------------------------------------
    // Keyboard Controls
    // -------------------------------------------------------------------------
    document.addEventListener('keydown', function(e) {
        if (!isOpen) return;

        if (e.key === 'Escape') {
            e.preventDefault();
            closeModal();
            return;
        }

        if (e.key === 'ArrowLeft') {
            e.preventDefault();
            if (pageFlipInstance) pageFlipInstance.flipPrev();
            return;
        }

        if (e.key === 'ArrowRight') {
            e.preventDefault();
            if (pageFlipInstance) pageFlipInstance.flipNext();
            return;
        }

        // Tab focus trap
        if (e.key === 'Tab') {
            const focusables = container.querySelectorAll(
                'button:not([disabled]), [href], input, select, textarea, [tabindex]:not([tabindex="-1"])'
            );
            if (focusables.length === 0) return;

            const firstElement = focusables[0];
            const lastElement = focusables[focusables.length - 1];

            if (e.shiftKey) {
                if (document.activeElement === firstElement) {
                    e.preventDefault();
                    lastElement.focus();
                }
            } else {
                if (document.activeElement === lastElement) {
                    e.preventDefault();
                    firstElement.focus();
                }
            }
        }
    });

    // -------------------------------------------------------------------------
    // PDF Document Loading & Flipbook Construction
    // -------------------------------------------------------------------------
    async function initPdfAndFlipbook() {
        try {
            loader.style.display = 'flex';
            loader.style.opacity = '1';
            updateModalLoadingProgress(5);
            if (loaderStatus) {
                loaderStatus.textContent = 'বাংলা নির্দেশিকা প্রস্তুত হচ্ছে...';
            }

            if (!window.pdfjsLib) {
                throw new Error('PDF.js library could not be loaded.');
            }

            const loadingTask = window.pdfjsLib.getDocument({
                url: pdfUrl,
                cMapUrl: 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/cmaps/',
                cMapPacked: true
            });

            loadingTask.onProgress = function(data) {
                if (data.total > 0) {
                    const fetchPct = Math.round((data.loaded / data.total) * 35);
                    updateModalLoadingProgress(fetchPct);
                }
            };

            pdfDoc = await loadingTask.promise;
            totalPages = pdfDoc.numPages;

            if (totalPages === 0) {
                throw new Error('PDF contains 0 pages.');
            }

            updateModalLoadingProgress(35);

            buildPageElements(totalPages);
            setupPageFlip();

            // Render all pages with progress update until 100%
            for (let i = 1; i <= totalPages; i++) {
                await renderPage(i);
                const renderPct = 35 + Math.round((i / totalPages) * 65);
                updateModalLoadingProgress(renderPct);
            }

            updateModalLoadingProgress(100);
            await new Promise(resolve => setTimeout(resolve, 150));

            // Hide loader after 100% complete
            loader.style.opacity = '0';
            setTimeout(() => {
                loader.style.display = 'none';
                flipbookMount.style.opacity = '1';
            }, 200);

            updateCounters(0);

        } catch (err) {
            console.error('Error loading User Manual PDF:', err);
            loader.innerHTML = `
                <div class="text-center p-6 max-w-md">
                    <div class="w-12 h-12 mx-auto rounded-full bg-rose-100 text-rose-600 flex items-center justify-center mb-3">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                        </svg>
                    </div>
                    <h3 class="text-base font-bold text-slate-800 mb-1">
                        নির্দেশিকা লোড করা যায়নি
                    </h3>
                    <p class="text-xs text-slate-500 mb-4">${err.message || 'File not found: ' + pdfUrl}</p>
                    <div class="flex items-center justify-center gap-2">
                        <a href="${pdfUrl}" download="HisabBoi_User_Manual_BN.pdf" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-700 transition-colors">
                            সরাসরি ডাউনলোড করুন
                        </a>
                        <button type="button" onclick="location.reload()" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-slate-200 text-slate-700 text-xs font-semibold hover:bg-slate-300 transition-colors">
                            রিলোড করুন
                        </button>
                    </div>
                </div>
            `;
        }
    }

    // Build page container nodes
    function buildPageElements(numPages) {
        flipbookMount.innerHTML = '';

        for (let i = 1; i <= numPages; i++) {
            const pageDiv = document.createElement('div');
            pageDiv.className = 'flip-page relative bg-white overflow-hidden select-none shadow-md';
            pageDiv.setAttribute('data-page', i.toString());

            // First and Last pages are hard book covers
            if (i === 1 || i === numPages) {
                pageDiv.setAttribute('data-density', 'hard');
            } else {
                pageDiv.setAttribute('data-density', 'soft');
            }

            // Skeleton loading placeholder
            const skeleton = document.createElement('div');
            skeleton.className = 'page-skeleton absolute inset-0 flex flex-col items-center justify-center bg-slate-50 text-slate-400 p-4 transition-opacity';
            skeleton.innerHTML = `
                <div class="w-6 h-6 border-2 border-emerald-500 border-t-transparent rounded-full animate-spin mb-2"></div>
                <span class="text-[10px] font-medium text-slate-500">পৃষ্ঠা ${i}</span>
            `;

            // Canvas for rendering PDF page (fills page container cleanly)
            const canvas = document.createElement('canvas');
            canvas.className = 'page-canvas w-full h-full block';
            canvas.style.display = 'block';
            canvas.style.width = '100%';
            canvas.style.height = '100%';

            pageDiv.appendChild(skeleton);
            pageDiv.appendChild(canvas);
            flipbookMount.appendChild(pageDiv);
        }
    }

    // Initialize PageFlip instance
    function setupPageFlip() {
        const PageFlipClass = window.St?.PageFlip || window.PageFlip;
        if (!PageFlipClass) {
            throw new Error('StPageFlip library not loaded.');
        }

        // Calculate exact dimensions matching A4 ratio (210 x 297 mm = 0.707)
        // Ensure both pages fit comfortably within the expanded modal viewport
        const mainEl = container.querySelector('main');
        const availH = mainEl ? Math.max(420, mainEl.clientHeight - 24) : 750;
        const availW = mainEl ? Math.max(300, (mainEl.clientWidth - 110) / 2) : 550;

        let pageH = Math.floor(availH);
        let pageW = Math.floor(pageH * (210 / 297));

        // If two pages side-by-side would exceed container width on desktop, scale down proportionally
        if (window.innerWidth >= 768 && pageW > availW) {
            pageW = Math.floor(availW);
            pageH = Math.floor(pageW * (297 / 210));
        } else if (window.innerWidth < 768) {
            const mobileAvailW = mainEl ? (mainEl.clientWidth - 50) : 340;
            if (pageW > mobileAvailW) {
                pageW = Math.floor(mobileAvailW);
                pageH = Math.floor(pageW * (297 / 210));
            }
        }

        pageFlipInstance = new PageFlipClass(flipbookMount, {
            width: pageW,
            height: pageH,
            size: 'fixed',
            minWidth: 260,
            maxWidth: 850,
            minHeight: 380,
            maxHeight: 1200,
            drawShadow: true,
            maxShadowOpacity: 0.45,
            showCover: true,
            usePortrait: true,
            startPage: 0,
            flippingTime: 650,
            useMouseEvents: true,
            swipeDistance: 25,
            clickEventForward: true
        });

        const pages = flipbookMount.querySelectorAll('.flip-page');
        pageFlipInstance.loadFromHTML(pages);

        pageFlipInstance.on('flip', (e) => {
            currentPageIndex = e.data;
            updateCounters(currentPageIndex);
            lazyRenderSurroundingPages(currentPageIndex);
        });
    }

    // Navigation button clicks attached once
    if (prevBtn) {
        prevBtn.addEventListener('click', () => {
            if (pageFlipInstance) pageFlipInstance.flipPrev();
        });
    }

    if (nextBtn) {
        nextBtn.addEventListener('click', () => {
            if (pageFlipInstance) pageFlipInstance.flipNext();
        });
    }

    if (toStartBtn) {
        toStartBtn.addEventListener('click', () => {
            if (pageFlipInstance) pageFlipInstance.flip(0);
        });
    }

    if (toEndBtn) {
        toEndBtn.addEventListener('click', () => {
            if (pageFlipInstance && totalPages > 0) pageFlipInstance.flip(totalPages - 1);
        });
    }

    function updatePageFlipSize() {
        if (!pageFlipInstance) return;
        try { pageFlipInstance.update(); } catch(e) {}
    }

    window.addEventListener('resize', debounce(() => {
        if (isOpen && pageFlipInstance) {
            updatePageFlipSize();
        }
    }, 200));

    // -------------------------------------------------------------------------
    // Lazy PDF Page Rendering to Canvas
    // -------------------------------------------------------------------------
    async function renderPage(pageNum) {
        if (pageNum < 1 || pageNum > totalPages) return;
        if (renderedPages.has(pageNum) || renderingPages.has(pageNum)) return;

        renderingPages.add(pageNum);

        try {
            const page = await pdfDoc.getPage(pageNum);
            const pageEl = flipbookMount.querySelector(`.flip-page[data-page="${pageNum}"]`);
            if (!pageEl) return;

            const canvas = pageEl.querySelector('.page-canvas');
            const skeleton = pageEl.querySelector('.page-skeleton');
            const ctx = canvas.getContext('2d');

            const dpr = window.devicePixelRatio || 1;
            const targetScale = Math.max(2.0, Math.min(2.6, dpr * 1.5));
            const viewport = page.getViewport({ scale: targetScale });

            canvas.width = viewport.width;
            canvas.height = viewport.height;

            const renderContext = {
                canvasContext: ctx,
                viewport: viewport
            };

            await page.render(renderContext).promise;

            renderedPages.add(pageNum);
            renderingPages.delete(pageNum);

            if (skeleton) {
                skeleton.style.opacity = '0';
                setTimeout(() => { skeleton.style.display = 'none'; }, 200);
            }

        } catch (err) {
            renderingPages.delete(pageNum);
            console.warn(`Error rendering manual page ${pageNum}:`, err);
        }
    }

    function lazyRenderSurroundingPages(pageIdx) {
        const p = pageIdx + 1; // 1-based
        renderPage(p);
        renderPage(p + 1);
        renderPage(p + 2);
        renderPage(p - 1);
    }

    // -------------------------------------------------------------------------
    // Page Counter, Progress Bar & Nav Buttons State
    // -------------------------------------------------------------------------
    function updateCounters(pageIdx) {
        if (!pageFlipInstance || totalPages === 0) return;

        const isPortrait = pageFlipInstance.getOrientation() === 'portrait';
        let displayText = '';

        if (pageIdx === 0) {
            displayText = `প্রচ্ছদ (১ / ${totalPages})`;
        } else if (pageIdx === totalPages - 1) {
            displayText = `শেষ প্রচ্ছদ (${totalPages} / ${totalPages})`;
        } else if (isPortrait) {
            displayText = `পৃষ্ঠা ${pageIdx + 1} / ${totalPages}`;
        } else {
            const leftPage = pageIdx + 1;
            const rightPage = Math.min(pageIdx + 2, totalPages);
            displayText = `পৃষ্ঠা ${leftPage}-${rightPage} / ${totalPages}`;
        }

        if (pageCounter) pageCounter.textContent = displayText;

        // Update progress bar
        const progress = Math.min(100, Math.round(((pageIdx + 1) / totalPages) * 100));
        if (progressFill) progressFill.style.width = `${progress}%`;
        if (progressPct) progressPct.textContent = `${progress}%`;

        // Update Nav Arrows
        if (prevBtn) prevBtn.disabled = (pageIdx === 0);
        if (nextBtn) nextBtn.disabled = (pageIdx >= totalPages - 1);
    }

    function debounce(func, wait) {
        let timeout;
        return function(...args) {
            clearTimeout(timeout);
            timeout = setTimeout(() => func.apply(this, args), wait);
        };
    }
})();
</script>
