/**
 * Read More front-end behaviour, with sticky table-of-contents support.
 *
 * Collapses product descriptions behind a toggle, and makes sure
 * table-of-contents (EZ TOC) anchor links still reach headings that
 * sit inside a collapsed description: the description is expanded
 * first, then the page scrolls to the heading.
 */
document.addEventListener('DOMContentLoaded', function() {

    // --- Settings ---
    // Everything the script needs from the server arrives in the
    // wpstReadMore object (wp_localize_script): the sticky header
    // selector, the scroll offset, the toggle labels and the
    // table-of-contents selectors. Nothing theme- or plugin-specific
    // is hardcoded here, so a different theme or TOC plugin only
    // needs a settings change (or the wpst_read_more_script_data
    // filter), not a script edit. An empty selector means that
    // feature is off.
    const config = window.wpstReadMore || {};
    const STICKY_HEADER_SELECTOR = config.stickyHeaderSelector || '';
    const SCROLL_PADDING = parseInt(config.scrollOffset, 10) || 0;
    const EXPAND_LABEL = config.expandLabel || '';
    const COLLAPSE_LABEL = config.collapseLabel || '';
    const TOC_LINK_SELECTOR = config.tocLinkSelector || '';
    const TOC_STICKY_BAR_SELECTOR = config.tocStickyBarSelector || '';
    const TOC_CLOSE_ICON_SELECTOR = config.tocCloseIconSelector || '';
    const TOC_OPEN_ICON_SELECTOR = config.tocOpenIconSelector || '';
    const LONG_DESCRIPTION_SELECTOR = config.longDescriptionSelector || '';

    // Height of the sticky header, or 0 when there is none.
    function getStickyHeaderHeight() {
        if (!STICKY_HEADER_SELECTOR) {
            return 0;
        }
        const stickyHeader = document.querySelector(STICKY_HEADER_SELECTOR);
        return stickyHeader ? stickyHeader.offsetHeight : 0;
    }

    // Visitors who prefer reduced motion get instant jumps instead
    // of smooth scrolling.
    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function scrollToPosition(top) {
        window.scrollTo({
            top: top,
            behavior: prefersReducedMotion ? 'auto' : 'smooth'
        });
    }

    // --- Expand / collapse helpers ---
    // The two state classes are always kept in sync: a wrap is either
    // .collapsed or .active, never both and never neither once set up.
    function expandWrap(wrap) {
        const toggleButton = wrap.nextElementSibling;

        wrap.classList.remove('collapsed');
        wrap.classList.add('active');

        if (toggleButton && toggleButton.classList.contains('read-more-toggle')) {
            toggleButton.textContent = toggleButton.getAttribute('data-collapse-label') || COLLAPSE_LABEL;
            toggleButton.setAttribute('aria-expanded', 'true');
        }

        // Animate to the full height first, then drop the fixed
        // max-height so the block can keep growing afterwards
        // (late-loading images, web fonts, window resizes).
        wrap.style.maxHeight = wrap.scrollHeight + 'px';
        wrap.addEventListener('transitionend', function onTransitionEnd(event) {
            if (event.propertyName !== 'max-height') {
                return;
            }
            wrap.removeEventListener('transitionend', onTransitionEnd);
            if (wrap.classList.contains('active')) {
                wrap.style.maxHeight = 'none';
            }
        });
    }

    function collapseWrap(wrap, initialHeight) {
        const toggleButton = wrap.nextElementSibling;

        wrap.classList.add('collapsed');
        wrap.classList.remove('active');

        if (toggleButton && toggleButton.classList.contains('read-more-toggle')) {
            toggleButton.textContent = toggleButton.getAttribute('data-expand-label') || EXPAND_LABEL;
            toggleButton.setAttribute('aria-expanded', 'false');
        }

        // If the fixed max-height was dropped while expanded, restore
        // the current height first so the collapse transition can run.
        if (wrap.style.maxHeight === 'none' || wrap.style.maxHeight === '') {
            wrap.style.maxHeight = wrap.scrollHeight + 'px';
            void wrap.offsetHeight; // Force reflow before transitioning down.
        }
        wrap.style.maxHeight = initialHeight + 'px';
    }

    // --- "Read more" / "Show less" toggle (only runs if present on the page) ---
    const readMoreWraps = document.querySelectorAll('.read-more-wrap');

    if (readMoreWraps.length > 0) {
        readMoreWraps.forEach(wrap => {
            const initialHeight = parseInt(wrap.getAttribute('data-initial-height'), 10);
            const toggleButton = wrap.nextElementSibling;
            const hasToggle = toggleButton && toggleButton.classList.contains('read-more-toggle');

            if (!initialHeight || initialHeight < 0) {
                if (hasToggle) {
                    toggleButton.style.display = 'none';
                }
                return;
            }

            // The height measured on DOMContentLoaded is only a first
            // guess: lazy-loaded images, web fonts and viewport resizes
            // all change how tall the description really is. Re-check
            // whenever that can have happened, so a description that
            // grows past the collapsed height gains its toggle, one
            // that shrinks to fit loses it again, and an expansion
            // still animating tracks the new full height. A wrap the
            // visitor expanded (max-height dropped to 'none') is left
            // alone — it already grows freely.
            function refreshWrap() {
                if (wrap.classList.contains('active')) {
                    if (wrap.style.maxHeight && wrap.style.maxHeight !== 'none') {
                        wrap.style.maxHeight = wrap.scrollHeight + 'px';
                    }
                    return;
                }

                if (wrap.scrollHeight > initialHeight) {
                    wrap.style.maxHeight = initialHeight + 'px';
                    wrap.classList.add('collapsed');
                    if (hasToggle) {
                        toggleButton.style.display = 'block';
                        toggleButton.setAttribute('aria-expanded', 'false');
                    }
                } else {
                    wrap.style.maxHeight = '';
                    wrap.classList.remove('collapsed');
                    if (hasToggle) {
                        toggleButton.style.display = 'none';
                    }
                }
            }

            // Coalesce bursts (a gallery of images finishing, a drag
            // resize) into one re-check per frame.
            let refreshQueued = false;
            function queueRefresh() {
                if (refreshQueued) {
                    return;
                }
                refreshQueued = true;
                window.requestAnimationFrame(function() {
                    refreshQueued = false;
                    refreshWrap();
                });
            }

            refreshWrap();

            // Images without reserved dimensions are the usual cause
            // of late growth; listen for each one still loading.
            wrap.querySelectorAll('img').forEach(img => {
                if (!img.complete) {
                    img.addEventListener('load', queueRefresh, { once: true });
                    img.addEventListener('error', queueRefresh, { once: true });
                }
            });

            // Content can also change size without an image event
            // (text reflow at a new width, late embeds). Observing
            // the wrap itself would not fire while it is collapsed
            // to a fixed height, so observe its children instead;
            // changing the wrap's max-height does not resize them,
            // so this cannot loop.
            if ('ResizeObserver' in window) {
                const observer = new ResizeObserver(queueRefresh);
                Array.prototype.forEach.call(wrap.children, child => observer.observe(child));
            }

            window.addEventListener('resize', queueRefresh);

            if (document.fonts && document.fonts.ready) {
                document.fonts.ready.then(queueRefresh);
            }

            if (hasToggle) {
                toggleButton.addEventListener('click', function(e) {
                    e.preventDefault();
                    if (wrap.classList.contains('collapsed')) {
                        expandWrap(wrap);
                    } else {
                        collapseWrap(wrap, initialHeight);

                        const headerHeight = getStickyHeaderHeight();
                        const wrapPosition = wrap.getBoundingClientRect().top + window.scrollY - headerHeight - SCROLL_PADDING;

                        scrollToPosition(wrapPosition);
                    }
                });
            }
        });
    }

    // --- Scroll to a table-of-contents target, expanding its wrapper first ---
    function expandAndScroll(hash) {
        if (!hash) return;

        // Anchor ids may be percent-encoded or contain characters that
        // are not valid in a CSS selector, so look the element up by id
        // instead of passing the raw hash to querySelector().
        const targetId = decodeURIComponent(hash.substring(1));
        const targetElement = document.getElementById(targetId);
        if (!targetElement) return;

        const parentWrap = targetElement.closest('.read-more-wrap.collapsed');

        if (parentWrap) {
            expandWrap(parentWrap);
        }

        setTimeout(() => {
            const headerHeight = getStickyHeaderHeight();

            const elementPosition = targetElement.getBoundingClientRect().top;
            const offsetPosition = elementPosition + window.scrollY - headerHeight - SCROLL_PADDING;

            scrollToPosition(offsetPosition);
        }, 100);
    }

    // --- Catch table-of-contents clicks across the whole site (pages, posts, products) ---
    document.addEventListener('click', function(event) {
        const link = TOC_LINK_SELECTOR ? event.target.closest(TOC_LINK_SELECTOR) : null;

        if (link) {
            const hash = link.getAttribute('href');
            if (hash && hash.startsWith('#')) {
                event.preventDefault();

                expandAndScroll(hash);

                // Close the sticky TOC bar right away on every page.
                const stickyBar = TOC_STICKY_BAR_SELECTOR ? document.querySelector(TOC_STICKY_BAR_SELECTOR) : null;
                if (stickyBar) {
                    stickyBar.classList.remove('show');
                    stickyBar.classList.add('hide');
                }

                const closeIcon = TOC_CLOSE_ICON_SELECTOR ? document.querySelector(TOC_CLOSE_ICON_SELECTOR) : null;
                if (closeIcon) {
                    closeIcon.click();
                }

                if (history.pushState) {
                    history.pushState(null, null, hash);
                } else {
                    location.hash = hash;
                }
            }
        }
    });

    if (window.location.hash) {
        expandAndScroll(window.location.hash);
    }

    // --- Auto-expand when the "open table of contents" button is pressed ---
    const openTocButton = TOC_OPEN_ICON_SELECTOR ? document.querySelector(TOC_OPEN_ICON_SELECTOR) : null;
    const longDescriptionWrap = LONG_DESCRIPTION_SELECTOR ? document.querySelector(LONG_DESCRIPTION_SELECTOR) : null;

    if (openTocButton && longDescriptionWrap) {
        openTocButton.addEventListener('click', function() {
            if (longDescriptionWrap.classList.contains('collapsed')) {
                const toggleButton = longDescriptionWrap.nextElementSibling;
                if (toggleButton) {
                    toggleButton.click();
                }
            }
        });
    }
});
