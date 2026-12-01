@extends('layouts.app')

@section('title', 'হিসাববই ইউজার ম্যানুয়াল')
@section('header_title', 'হিসাববই ইউজার ম্যানুয়াল')
@section('main_class', 'h-screen overflow-hidden p-0')

@section('content')
<div class="h-screen flex flex-col overflow-hidden w-full select-none bg-slate-50">
    <!-- Top Bar: Fixed Height (h-16 flex-shrink-0) -->
    <header class="h-16 flex-shrink-0 bg-white/95 backdrop-blur-xs border-b border-slate-200/90 px-3 sm:px-6 flex items-center justify-between shadow-2xs z-30">
        <!-- ফেরত বাটন (Back to Dashboard) -->
        <a href="{{ route('dashboard') }}" 
           class="inline-flex items-center gap-1.5 px-3 py-2 sm:px-3.5 sm:py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs sm:text-sm font-semibold transition-colors focus:outline-none focus:ring-2 focus:ring-slate-400">
            ← ফেরত
        </a>
        <div class="flex items-center space-x-2 mt-2">
            <button id="zoom-out" title="স্মল জুম" class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-slate-200 hover:bg-slate-300 text-slate-800">-</button>
            <button id="zoom-in" title="বড় জুম" class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-slate-200 hover:bg-slate-300 text-slate-800">+</button>
        </div>


        <!-- টাইটেল ও পেজ কাউন্টার ব্যাজ -->
        <div class="flex items-center gap-2 sm:gap-3">
            <h1 class="text-xs sm:text-base font-bold text-slate-900 tracking-tight text-center">
                হিসাববই ইউজার ম্যানুয়াল
            </h1>
            <span id="page-counter-badge" class="inline-flex items-center px-2 sm:px-2.5 py-0.5 rounded-full text-[10px] sm:text-xs font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200/80 tabular-nums">
                লোড হচ্ছে...
            </span>
        </div>

        <!-- ডাউনলোড বাটন -->
        <a href="{{ asset('manual-bn.pdf') }}" 
           download="HisabBoi_User_Manual_BN.pdf"
           class="inline-flex items-center gap-1.5 px-3 py-2 sm:px-3.5 sm:py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs sm:text-sm font-semibold shadow-xs transition-colors focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-1">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
            </svg>
            <span class="hidden sm:inline">ডাউনলোড</span>
            <span class="sm:hidden">PDF</span>
        </a>
        <div class="flex items-center space-x-2 mt-2">
            <button id="zoom-out" title="স্মল জুম" class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-slate-200 hover:bg-slate-300 text-slate-800">-</button>
            <button id="zoom-in" title="বড় জুম" class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-slate-200 hover:bg-slate-300 text-slate-800">+</button>
        </div>

    </header>

    <!-- Book Area Wrapper: flex-1 min-h-0 overflow-hidden flex items-center justify-center relative w-full h-full -->
    <div id="flipbook-parent" class="flex-1 min-h-0 w-full h-full overflow-hidden flex items-center justify-center relative">
        
        <!-- Loading Overlay with Spinner and Progress Bar -->
        <div id="loading-overlay" class="absolute inset-0 z-40 flex flex-col items-center justify-center bg-slate-50 px-4 transition-opacity duration-300">
            <div class="w-full max-w-xs sm:max-w-sm flex flex-col items-center text-center">
                <!-- Centered Spinner (Tailwind animate-spin) -->
                <div class="relative w-12 h-12 mb-4">
                    <div class="w-12 h-12 rounded-full border-4 border-slate-200"></div>
                    <div class="absolute top-0 left-0 w-12 h-12 rounded-full border-4 border-emerald-500 border-t-transparent animate-spin"></div>
                </div>

                <!-- Text -->
                <p class="text-sm sm:text-base font-bold text-slate-800 mb-3">ম্যানুয়াল লোড হচ্ছে...</p>

                <!-- Progress Bar with Tailwind classes -->
                <div class="w-full h-2.5 sm:h-3 bg-slate-200 rounded-full overflow-hidden shadow-inner">
                    <div id="progress-bar-fill" 
                         class="h-full bg-emerald-500 rounded-full transition-all duration-150 ease-out" 
                         style="width: 0%;"></div>
                </div>

                <!-- Live Percentage Counter -->
                <div class="mt-2 text-xs sm:text-sm font-semibold text-slate-600 tabular-nums">
                    <span id="progress-percentage">0%</span>
                </div>
            </div>
        </div>

        <!-- বাম পাশের তীর চিহ্ন বাটন (Previous Page Arrow) -->
        <button type="button" 
                id="manual-prev-btn"
                class="absolute left-2 sm:left-4 md:left-6 z-20 w-10 h-10 sm:w-12 sm:h-12 rounded-full bg-white/95 hover:bg-white text-slate-700 hover:text-emerald-600 shadow-xl border border-slate-200/90 flex items-center justify-center transition-all hover:scale-105 active:scale-95 disabled:opacity-20 disabled:pointer-events-none cursor-pointer focus:outline-none focus:ring-2 focus:ring-emerald-500"
                aria-label="পূর্ববর্তী পৃষ্ঠা"
                title="পূর্ববর্তী পৃষ্ঠা (←)"
                disabled>
            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 sm:w-6 sm:h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
            </svg>
        </button>

        <!-- Flipbook Container: w-full h-full -->
        <div id="flipbook" class="w-full h-full"></div>

        <!-- ডান পাশের তীর চিহ্ন বাটন (Next Page Arrow) -->
        <button type="button" 
                id="manual-next-btn"
                class="absolute right-2 sm:right-4 md:right-6 z-20 w-10 h-10 sm:w-12 sm:h-12 rounded-full bg-white/95 hover:bg-white text-slate-700 hover:text-emerald-600 shadow-xl border border-slate-200/90 flex items-center justify-center transition-all hover:scale-105 active:scale-95 disabled:opacity-20 disabled:pointer-events-none cursor-pointer focus:outline-none focus:ring-2 focus:ring-emerald-500"
                aria-label="পরবর্তী পৃষ্ঠা"
                title="পরবর্তী পৃষ্ঠা (→)"
                disabled>
            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 sm:w-6 sm:h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
            </svg>
        </button>

    </div>
</div>

{{-- External Libraries: pdf.js + StPageFlip (CDN) --}}
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/page-flip@2.0.7/dist/js/page-flip.browser.js"></script>

<script>
(function() {
    'use strict';

    const pdfUrl = '{{ asset("manual-bn.pdf") }}';
    const loadingOverlay = document.getElementById('loading-overlay');
    const progressBarFill = document.getElementById('progress-bar-fill');
    const progressPercentage = document.getElementById('progress-percentage');
    const flipbook = document.getElementById('flipbook');
    const parent = document.getElementById('flipbook-parent');
    const prevBtn = document.getElementById('manual-prev-btn');
    const nextBtn = document.getElementById('manual-next-btn');
    const pageCounterBadge = document.getElementById('page-counter-badge');

    let pageFlip = null;
    let totalPages = 0;
    let currentPageIndex = 0;

    // Configure PDF.js Worker
    if (window.pdfjsLib) {
        try {
            const workerCdn = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
            const blob = new Blob([`importScripts("${workerCdn}");`], { type: 'application/javascript' });
            window.pdfjsLib.GlobalWorkerOptions.workerSrc = URL.createObjectURL(blob);
        } catch (e) {
            window.pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
        }
    }

    function updateProgress(percent) {
        const p = Math.max(0, Math.min(100, Math.round(percent)));
        if (progressBarFill) {
            progressBarFill.style.width = p + '%';
        }
        if (progressPercentage) {
            progressPercentage.textContent = p + '%';
        }
    }

    function updateUI(pageIdx) {
        currentPageIndex = pageIdx;

        if (prevBtn) {
            prevBtn.disabled = (pageIdx <= 0);
        }
        if (nextBtn) {
            nextBtn.disabled = (pageIdx >= totalPages - 1);
        }

        if (pageCounterBadge && totalPages > 0) {
            const isPortrait = pageFlip ? (pageFlip.getOrientation() === 'portrait') : false;
            if (pageIdx === 0) {
                pageCounterBadge.textContent = `প্রচ্ছদ (১ / ${totalPages})`;
            } else if (pageIdx === totalPages - 1) {
                pageCounterBadge.textContent = `শেষ প্রচ্ছদ (${totalPages} / ${totalPages})`;
            } else if (isPortrait) {
                pageCounterBadge.textContent = `পৃষ্ঠা ${pageIdx + 1} / ${totalPages}`;
            } else {
                const left = pageIdx + 1;
                const right = Math.min(pageIdx + 2, totalPages);
                pageCounterBadge.textContent = `পৃষ্ঠা ${left}-${right} / ${totalPages}`;
            }
        }
    }

    async function loadAndInitManual() {
        try {
            if (!window.pdfjsLib) {
                throw new Error('PDF.js লাইব্রেরি লোড হতে ব্যর্থ হয়েছে।');
            }

            // Step 1: Fetch PDF with progress (0% - 30%)
            const loadingTask = window.pdfjsLib.getDocument({
                url: pdfUrl,
                cMapUrl: 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/cmaps/',
                cMapPacked: true
            });

            loadingTask.onProgress = function(data) {
                if (data.total > 0) {
                    const fetchPct = Math.round((data.loaded / data.total) * 30);
                    updateProgress(fetchPct);
                }
            };

            const pdfDoc = await loadingTask.promise;
            totalPages = pdfDoc.numPages;

            if (totalPages === 0) {
                throw new Error('PDF ফাইলে কোনো পৃষ্ঠা পাওয়া যায়নি।');
            }

            updateProgress(30);

            // Step 2: Render each page to canvas (30% - 100%)
            flipbook.innerHTML = '';

            const parentWidth = parent ? parent.clientWidth : window.innerWidth;
            const parentHeight = parent ? parent.clientHeight : (window.innerHeight - 64);
            const isMobile = window.innerWidth < 768;
            const pageAreaWidth = isMobile ? parentWidth : (parentWidth / 2);
            const pageAreaHeight = parentHeight;

            for (let i = 1; i <= totalPages; i++) {
                const page = await pdfDoc.getPage(i);

                // Compute scale so rendered canvas fits inside flipbook page area (Point 5)
                const unscaledViewport = page.getViewport({ scale: 1 });
                const scaleX = pageAreaWidth / unscaledViewport.width;
                const scaleY = pageAreaHeight / unscaledViewport.height;
                // Increase scale for clearer text. Multiply by 5 for higher DPI, cap at 6.0
                let scale = Math.min(scaleX, scaleY) * 5;
                scale = Math.min(scale, 6.0); // Cap scale at 6.0 to avoid excessive size
                scale = Math.max(scale, 1.0); // Ensure minimum readable size

                const pageViewport = page.getViewport({ scale: scale });

                const pageDiv = document.createElement('div');
                pageDiv.className = 'flip-page bg-white overflow-hidden shadow-md select-none w-full h-full';
                pageDiv.setAttribute('data-page', i.toString());

                if (i === 1 || i === totalPages) {
                    pageDiv.setAttribute('data-density', 'hard');
                } else {
                    pageDiv.setAttribute('data-density', 'soft');
                }

                const canvas = document.createElement('canvas');
                canvas.className = 'w-full h-full block object-contain';
                canvas.width = pageViewport.width;
                canvas.height = pageViewport.height;
                canvas.style.width = '100%';
                canvas.style.height = '100%';

                const ctx = canvas.getContext('2d');
                await page.render({ canvasContext: ctx, viewport: pageViewport }).promise;

                pageDiv.appendChild(canvas);
                flipbook.appendChild(pageDiv);

                // Update progress incrementally
                const renderPct = 30 + ((i / totalPages) * 70);
                updateProgress(renderPct);
            }

            // Ensure progress reaches exactly 100%
            updateProgress(100);

            await new Promise(resolve => setTimeout(resolve, 150));

            // Step 3: Initialize StPageFlip with critical settings (Point 3)
            const PageFlipClass = window.St?.PageFlip || window.PageFlip;
            if (!PageFlipClass) {
                throw new Error('StPageFlip লাইব্রেরি লোড হতে ব্যর্থ হয়েছে।');
            }

            const currentParentW = parent ? parent.clientWidth : window.innerWidth;
            const currentParentH = parent ? parent.clientHeight : (window.innerHeight - 64);

            pageFlip = new PageFlipClass(flipbook, {
                size: 'stretch',
                width: currentParentW,
                height: currentParentH,
                minWidth: 300,
                maxWidth: 1200,
                minHeight: 400,
                maxHeight: 900,
                usePortrait: true,
                showCover: true,
                drawShadow: true,
                maxShadowOpacity: 0.45,
                startPage: 0,
                flippingTime: 500,
                useMouseEvents: true,
                swipeDistance: 25,
                clickEventForward: true
            });

            pageFlip.loadFromHTML(flipbook.querySelectorAll('.flip-page'));

            // After initializing pageFlip, call pageFlip.update() once
            try {
                pageFlip.update();
            } catch (e) {
                console.warn(e);
            }

            pageFlip.on('flip', (e) => {
                updateUI(e.data);
            });

            updateUI(0);

            // Fade out loading overlay smoothly
            loadingOverlay.style.opacity = '0';
            setTimeout(() => {
                loadingOverlay.classList.add('hidden');
            }, 300);

        } catch (err) {
            console.error('Error loading manual flipbook:', err);
            loadingOverlay.innerHTML = `
                <div class="text-center p-6 max-w-sm">
                    <div class="w-12 h-12 mx-auto rounded-full bg-rose-100 text-rose-600 flex items-center justify-center mb-3">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                        </svg>
                    </div>
                    <p class="text-base font-bold text-slate-800 mb-1">ম্যানুয়াল লোড করা যায়নি</p>
                    <p class="text-xs text-slate-500 mb-4">${err.message || 'File not found: ' + pdfUrl}</p>
                    <div class="flex items-center justify-center gap-2">
                        <a href="${pdfUrl}" download="HisabBoi_User_Manual_BN.pdf" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-700 transition-colors">
                            সরাসরি ডাউনলোড করুন
                        </a>
        <div class="flex items-center space-x-2 mt-2">
            <button id="zoom-out" title="স্মল জুম" class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-slate-200 hover:bg-slate-300 text-slate-800">-</button>
            <button id="zoom-in" title="বড় জুম" class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-slate-200 hover:bg-slate-300 text-slate-800">+</button>
        </div>

                        <button type="button" onclick="location.reload()" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-slate-200 text-slate-700 text-xs font-semibold hover:bg-slate-300 transition-colors">
                            রিলোড করুন
                        </button>
                    </div>
                </div>
            `;
        }
    }

    // Navigation arrow buttons click listeners
    if (prevBtn) {
        prevBtn.addEventListener('click', () => {
            if (pageFlip) pageFlip.flipPrev();
        });
    }

    if (nextBtn) {
        nextBtn.addEventListener('click', () => {
            if (pageFlip) pageFlip.flipNext();
        });
    }

    // Keyboard navigation: ← → to flip, Esc to return to dashboard
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            e.preventDefault();
            window.location.href = "{{ route('dashboard') }}";
            return;
        }

        if (pageFlip) {
            if (e.key === 'ArrowLeft') {
                e.preventDefault();
                pageFlip.flipPrev();
            } else if (e.key === 'ArrowRight') {
                e.preventDefault();
                pageFlip.flipNext();
            }
        }
    });

    // Responsive: On window resize (debounced 150ms), recalculate parent dimensions and call pageFlip.update()
    function debounce(func, wait) {
        let timeout;
        return function(...args) {
            clearTimeout(timeout);
            timeout = setTimeout(() => func.apply(this, args), wait);
        };
    }

    window.addEventListener('resize', debounce(() => {
        if (pageFlip) {
            try {
                if (parent && pageFlip.getSettings && pageFlip.getSettings()) {
                    pageFlip.getSettings().width = parent.clientWidth;
                    pageFlip.getSettings().height = parent.clientHeight;
                }
                pageFlip.update();
            } catch (err) {
                console.warn(err);
            }
        }
    }, 150));

    // Initialize once DOM is ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', loadAndInitManual);
    } else {
        loadAndInitManual();
        // Zoom functionality
        (function() {
            const parent = document.getElementById('flipbook-parent');
            let zoom = 1;
            const minZoom = 0.5;
            const maxZoom = 3;
            const step = 0.25;
            const applyZoom = () => {
                if (parent) {
                    parent.style.transform = `scale(${zoom})`;
                    parent.style.transformOrigin = 'center top';
                }
            };
            const zoomInBtn = document.getElementById('zoom-in');
            const zoomOutBtn = document.getElementById('zoom-out');
            if (zoomInBtn) {
                zoomInBtn.addEventListener('click', () => {
                    zoom = Math.min(maxZoom, zoom + step);
                    applyZoom();
                });
            }
            if (zoomOutBtn) {
                zoomOutBtn.addEventListener('click', () => {
                    zoom = Math.max(minZoom, zoom - step);
                    applyZoom();
                });
            }
        })();
    }
})();
</script>
@endsection
