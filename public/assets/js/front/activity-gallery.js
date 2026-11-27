(function () {
    'use strict';

    var dataEl = document.getElementById('md-activity-albums-data');
    if (!dataEl) {
        return;
    }

    var albums = {};
    try {
        albums = JSON.parse(dataEl.textContent || '{}') || {};
    } catch (err) {
        albums = {};
    }

    // ---------------------------------------------------------
    // 1. Client-side Category Filter (No query-string SEO bloat)
    // ---------------------------------------------------------
    var filterButtons = Array.prototype.slice.call(document.querySelectorAll('[data-activity-filter]'));
    var cards = Array.prototype.slice.call(document.querySelectorAll('[data-activity-card]'));
    var emptyState = document.querySelector('[data-activity-filter-empty]');

    var ALL_SPAN_CLASSES = [
        'md:col-span-12', 'lg:col-span-12',
        'md:col-span-7', 'lg:col-span-8',
        'md:col-span-6', 'lg:col-span-6',
        'md:col-span-5', 'lg:col-span-4',
        'min-h-[340px]', 'sm:min-h-[420px]', 'lg:min-h-[460px]',
        'min-h-[300px]', 'sm:min-h-[340px]'
    ];

    function rebalanceBentoSpans(visibleCards) {
        var count = visibleCards.length;
        visibleCards.forEach(function (card, idx) {
            ALL_SPAN_CLASSES.forEach(function (cls) { card.classList.remove(cls); });

            if (count === 1) {
                card.classList.add('md:col-span-12', 'lg:col-span-12', 'min-h-[340px]', 'sm:min-h-[420px]', 'lg:min-h-[460px]');
                return;
            }
            if (count === 2) {
                card.classList.add('md:col-span-6', 'lg:col-span-6', 'min-h-[340px]', 'sm:min-h-[420px]');
                return;
            }
            var pos = idx % 5;
            if (pos === 0) {
                card.classList.add('md:col-span-7', 'lg:col-span-8', 'min-h-[340px]', 'sm:min-h-[420px]', 'lg:min-h-[460px]');
            } else if (pos === 1) {
                card.classList.add('md:col-span-5', 'lg:col-span-4', 'min-h-[340px]', 'sm:min-h-[420px]', 'lg:min-h-[460px]');
            } else {
                card.classList.add('md:col-span-6', 'lg:col-span-4', 'min-h-[300px]', 'sm:min-h-[340px]');
            }
        });
    }

    function applyFilter(category) {
        var visibleCards = [];

        cards.forEach(function (card) {
            var match = category === 'all' || card.getAttribute('data-category') === category;
            card.classList.toggle('hidden', !match);
            if (match) {
                visibleCards.push(card);
            }
        });

        rebalanceBentoSpans(visibleCards);

        filterButtons.forEach(function (btn) {
            var isFilterTab = btn.closest('[role="group"]');
            if (!isFilterTab) {
                return;
            }
            var active = btn.getAttribute('data-activity-filter') === category;
            btn.setAttribute('aria-pressed', active ? 'true' : 'false');
            btn.classList.toggle('border-[#0B1829]', active);
            btn.classList.toggle('bg-[#0B1829]', active);
            btn.classList.toggle('text-white', active);
            btn.classList.toggle('border-[#D8E1EC]', !active);
            btn.classList.toggle('bg-white', !active);
            btn.classList.toggle('text-[#3F4F63]', !active);

            var countBadge = btn.querySelector('span:last-child');
            if (countBadge) {
                countBadge.classList.toggle('bg-white/18', active);
                countBadge.classList.toggle('text-white', active);
                countBadge.classList.toggle('bg-[#EEF2F7]', !active);
                countBadge.classList.toggle('text-[#526071]', !active);
            }
        });

        if (emptyState) {
            emptyState.classList.toggle('hidden', visibleCards.length > 0);
        }
    }

    // Balance initial layout cleanly when total albums is 1 or 2
    if (cards.length > 0 && cards.length <= 2) {
        rebalanceBentoSpans(cards);
    }

    filterButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            applyFilter(btn.getAttribute('data-activity-filter') || 'all');
        });
    });

    // ---------------------------------------------------------
    // 2. Copy Shareable Hash Link (#album-<slug>)
    // ---------------------------------------------------------
    function buildAlbumShareUrl(slug) {
        return window.location.origin + window.location.pathname + '#album-' + slug;
    }

    function copyText(text, onDone) {
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).then(onDone).catch(function () {
                fallbackCopy(text, onDone);
            });
            return;
        }
        fallbackCopy(text, onDone);
    }

    function fallbackCopy(text, onDone) {
        var ta = document.createElement('textarea');
        ta.value = text;
        ta.setAttribute('readonly', '');
        ta.style.position = 'fixed';
        ta.style.opacity = '0';
        document.body.appendChild(ta);
        ta.select();
        try {
            document.execCommand('copy');
        } catch (e) {
            // ignore
        }
        document.body.removeChild(ta);
        if (onDone) {
            onDone();
        }
    }

    document.addEventListener('click', function (event) {
        var copyBtn = event.target.closest('[data-copy-album-link]');
        if (!copyBtn) {
            return;
        }
        event.preventDefault();
        event.stopPropagation();
        var slug = copyBtn.getAttribute('data-copy-album-link');
        var label = copyBtn.querySelector('[data-copy-label]');
        copyText(buildAlbumShareUrl(slug), function () {
            if (label) {
                var prev = label.textContent;
                label.textContent = 'Đã chép';
                setTimeout(function () {
                    label.textContent = prev || 'Chia sẻ';
                }, 1800);
            }
        });
    });

    // ---------------------------------------------------------
    // 3. Quiet Luxury Fullscreen Lightbox (Lazy Photo Loading)
    // ---------------------------------------------------------
    var lightbox = document.getElementById('md-activity-lightbox');
    if (!lightbox) {
        return;
    }

    var lbCategory = document.getElementById('md-lb-category');
    var lbMetaSep = document.getElementById('md-lb-meta-sep');
    var lbMeta = document.getElementById('md-lb-meta');
    var lbTitle = document.getElementById('md-lb-title');
    var lbCounter = document.getElementById('md-lb-counter');
    var lbCopyBtn = document.getElementById('md-lb-copy');
    var lbCopyLabel = document.getElementById('md-lb-copy-label');
    var lbCloseBtn = document.getElementById('md-lb-close');
    var lbPrevBtn = document.getElementById('md-lb-prev');
    var lbNextBtn = document.getElementById('md-lb-next');
    var lbStage = document.getElementById('md-lb-stage');
    var lbMediaHost = document.getElementById('md-lb-media-host');
    var lbSpinner = document.getElementById('md-lb-spinner');
    var lbImage = null;
    var lbCaption = document.getElementById('md-lb-caption');
    var lbThumbs = document.getElementById('md-lb-thumbs');

    function ensureLightboxImage() {
        if (!lbImage && lbMediaHost) {
            lbImage = document.createElement('img');
            lbImage.id = 'md-lb-image';
            lbImage.className = 'max-h-full max-w-full rounded-[2px] object-contain opacity-0 transition-opacity duration-200 select-none';
            lbMediaHost.appendChild(lbImage);
        }
        return lbImage;
    }

    var activeAlbum = null;
    var activeIndex = 0;
    var lastFocusedEl = null;
    var touchStartX = null;

    function preloadPhoto(index) {
        if (!activeAlbum || !activeAlbum.photos || !activeAlbum.photos[index]) {
            return;
        }
        var img = new Image();
        img.src = activeAlbum.photos[index].src;
    }

    function renderThumbnails(album) {
        lbThumbs.innerHTML = '';
        if (!album.photos || album.photos.length <= 1) {
            return;
        }

        album.photos.forEach(function (photo, idx) {
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.setAttribute('data-lb-thumb-idx', String(idx));
            btn.setAttribute('aria-label', 'Xem ảnh ' + (idx + 1));
            btn.className = 'h-13 w-20 shrink-0 overflow-hidden rounded-[2px] border-2 border-transparent opacity-60 transition-all hover:opacity-100 cursor-pointer focus-visible:outline-2 focus-visible:outline-[#C9A96E]';

            var img = document.createElement('img');
            img.src = photo.thumb || photo.src;
            img.alt = photo.alt || album.title;
            img.loading = 'lazy';
            img.decoding = 'async';
            img.className = 'h-full w-full object-cover';

            btn.appendChild(img);
            btn.addEventListener('click', function () {
                showPhoto(idx);
            });
            lbThumbs.appendChild(btn);
        });
    }

    function updateThumbActiveState() {
        var thumbBtns = lbThumbs.querySelectorAll('[data-lb-thumb-idx]');
        Array.prototype.forEach.call(thumbBtns, function (btn) {
            var idx = parseInt(btn.getAttribute('data-lb-thumb-idx'), 10);
            var isCurrent = idx === activeIndex;
            btn.classList.toggle('border-[#C9A96E]', isCurrent);
            btn.classList.toggle('border-transparent', !isCurrent);
            btn.classList.toggle('opacity-100', isCurrent);
            btn.classList.toggle('opacity-60', !isCurrent);
            if (isCurrent && btn.scrollIntoView) {
                btn.scrollIntoView({ behavior: 'smooth', inline: 'center', block: 'nearest' });
            }
        });
    }

    function showPhoto(index) {
        if (!activeAlbum || !activeAlbum.photos || !activeAlbum.photos.length) {
            return;
        }

        var total = activeAlbum.photos.length;
        activeIndex = ((index % total) + total) % total;
        var photo = activeAlbum.photos[activeIndex];

        lbCounter.textContent = (activeIndex + 1) + ' / ' + total;
        lbPrevBtn.classList.toggle('hidden', total <= 1);
        lbNextBtn.classList.toggle('hidden', total <= 1);

        var captionText = photo.caption || (activeIndex === 0 ? activeAlbum.description : '');
        lbCaption.textContent = captionText || '';

        var imgEl = ensureLightboxImage();
        if (imgEl) {
            imgEl.classList.add('opacity-0');
        }
        lbSpinner.classList.remove('hidden');

        var loader = new Image();
        loader.onload = function () {
            if (!activeAlbum || activeAlbum.photos[activeIndex] !== photo) {
                return;
            }
            var targetImg = ensureLightboxImage();
            if (targetImg) {
                targetImg.src = photo.src;
                targetImg.alt = photo.alt || activeAlbum.title;
                targetImg.classList.remove('opacity-0');
            }
            lbSpinner.classList.add('hidden');
        };
        loader.onerror = function () {
            lbSpinner.classList.add('hidden');
            var targetImg = ensureLightboxImage();
            if (targetImg) {
                targetImg.src = photo.thumb || photo.src;
                targetImg.alt = photo.alt || activeAlbum.title;
                targetImg.classList.remove('opacity-0');
            }
        };
        loader.src = photo.src;

        updateThumbActiveState();

        if (total > 1) {
            preloadPhoto((activeIndex + 1) % total);
            preloadPhoto((activeIndex - 1 + total) % total);
        }
    }

    function openAlbum(slug, photoIndex) {
        var album = albums[slug];
        if (!album || !album.photos || !album.photos.length) {
            return;
        }

        activeAlbum = album;
        lastFocusedEl = document.activeElement;

        lbCategory.textContent = album.categoryLabel || '';
        var metaParts = [];
        if (album.location) metaParts.push(album.location);
        if (album.eventDate) metaParts.push(album.eventDate);
        lbMeta.textContent = metaParts.join(' · ');
        if (lbMetaSep) {
            lbMetaSep.classList.toggle('sm:inline', metaParts.length > 0);
        }
        lbTitle.textContent = album.title || '';

        renderThumbnails(album);

        lightbox.hidden = false;
        lightbox.removeAttribute('inert');
        document.body.style.overflow = 'hidden';

        showPhoto(photoIndex || 0);

        if (window.history && window.history.replaceState) {
            window.history.replaceState(null, '', '#album-' + slug);
        }

        lbCloseBtn.focus();
    }

    function closeLightbox() {
        if (!activeAlbum) {
            return;
        }
        activeAlbum = null;
        lightbox.hidden = true;
        lightbox.setAttribute('inert', '');
        document.body.style.overflow = '';
        if (lbImage && lbImage.parentNode) {
            lbImage.parentNode.removeChild(lbImage);
            lbImage = null;
        }

        if (window.history && window.history.replaceState && window.location.hash.indexOf('#album-') === 0) {
            window.history.replaceState(null, '', window.location.pathname + window.location.search);
        }

        if (lastFocusedEl && typeof lastFocusedEl.focus === 'function') {
            lastFocusedEl.focus();
        }
    }

    document.addEventListener('click', function (event) {
        var trigger = event.target.closest('[data-open-album]');
        if (!trigger) {
            return;
        }
        event.preventDefault();
        var startIdx = parseInt(trigger.getAttribute('data-open-index') || '0', 10);
        if (isNaN(startIdx) || startIdx < 0) {
            startIdx = 0;
        }
        openAlbum(trigger.getAttribute('data-open-album'), startIdx);
    });

    lbCloseBtn.addEventListener('click', closeLightbox);
    lbPrevBtn.addEventListener('click', function () { showPhoto(activeIndex - 1); });
    lbNextBtn.addEventListener('click', function () { showPhoto(activeIndex + 1); });

    lbStage.addEventListener('click', function (event) {
        if (event.target === lbStage) {
            closeLightbox();
        }
    });

    lbCopyBtn.addEventListener('click', function () {
        if (!activeAlbum) {
            return;
        }
        copyText(buildAlbumShareUrl(activeAlbum.slug), function () {
            if (lbCopyLabel) {
                lbCopyLabel.textContent = 'Đã sao chép';
                setTimeout(function () {
                    lbCopyLabel.textContent = 'Sao chép link';
                }, 1800);
            }
        });
    });

    document.addEventListener('keydown', function (event) {
        if (!activeAlbum) {
            return;
        }
        if (event.key === 'Escape') {
            closeLightbox();
        } else if (event.key === 'ArrowLeft') {
            event.preventDefault();
            showPhoto(activeIndex - 1);
        } else if (event.key === 'ArrowRight') {
            event.preventDefault();
            showPhoto(activeIndex + 1);
        }
    });

    lbStage.addEventListener('touchstart', function (event) {
        if (event.touches && event.touches.length === 1) {
            touchStartX = event.touches[0].clientX;
        }
    }, { passive: true });

    lbStage.addEventListener('touchend', function (event) {
        if (touchStartX === null || !event.changedTouches || !event.changedTouches.length) {
            return;
        }
        var dx = event.changedTouches[0].clientX - touchStartX;
        touchStartX = null;
        if (Math.abs(dx) >= 48) {
            showPhoto(dx < 0 ? activeIndex + 1 : activeIndex - 1);
        }
    }, { passive: true });

    // Auto-open album when arriving via deep link (#album-<slug>)
    function checkHashDeepLink() {
        var hash = window.location.hash || '';
        if (hash.indexOf('#album-') === 0) {
            var slug = decodeURIComponent(hash.slice('#album-'.length));
            if (albums[slug]) {
                openAlbum(slug, 0);
            }
        }
    }

    window.addEventListener('hashchange', checkHashDeepLink);
    checkHashDeepLink();
})();
