/**
 * Papeterie — Interactions et animations de la page d'accueil
 */
(function () {
    'use strict';

    var prefersReducedMotion = window.matchMedia &&
        window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    // 1. Barre de navigation sticky + barre de progression au scroll
    var nav = document.getElementById('landing-nav');
    var progressBar = document.getElementById('scroll-progress');
    if (nav || progressBar) {
        var onScroll = function () {
            var y = window.scrollY || window.pageYOffset || 0;
            if (nav) {
                if (y > 16) {
                    nav.classList.add('is-scrolled');
                } else {
                    nav.classList.remove('is-scrolled');
                }
            }
            if (progressBar) {
                var docHeight = document.documentElement.scrollHeight - window.innerHeight;
                var ratio = docHeight > 0 ? Math.min(Math.max(y / docHeight, 0), 1) : 0;
                progressBar.style.transform = 'scaleX(' + ratio.toFixed(4) + ')';
            }
        };
        onScroll();
        window.addEventListener('scroll', onScroll, { passive: true });
    }

    // 2. Apparition au défilement (IntersectionObserver avec mode dégradé sûr)
    var revealEls = document.querySelectorAll('.reveal');
    if (revealEls.length > 0 && !prefersReducedMotion && 'IntersectionObserver' in window) {
        document.documentElement.classList.add('js-reveal');

        var revealObserver = new IntersectionObserver(function (entries, obs) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    obs.unobserve(entry.target);
                }
            });
        }, {
            threshold: 0.08,
            rootMargin: '0px 0px -20px 0px'
        });

        revealEls.forEach(function (el) {
            var rect = el.getBoundingClientRect();
            if (rect.top < window.innerHeight * 0.95) {
                el.classList.add('is-visible');
            } else {
                revealObserver.observe(el);
            }
        });
    } else {
        revealEls.forEach(function (el) {
            el.classList.add('is-visible');
        });
    }

    // 3. Compteurs animés pour les indicateurs clés
    var metricEls = document.querySelectorAll('.metric-value[data-count]');
    if (metricEls.length > 0 && !prefersReducedMotion && 'IntersectionObserver' in window) {
        var animateCounter = function (el) {
            var target = parseInt(el.getAttribute('data-count') || '0', 10);
            var prefix = el.getAttribute('data-prefix') || '';
            var suffix = el.getAttribute('data-suffix') || '';
            var duration = 900;
            var startTime = null;

            var step = function (timestamp) {
                if (!startTime) {
                    startTime = timestamp;
                }
                var progress = Math.min((timestamp - startTime) / duration, 1);
                var eased = 1 - Math.pow(1 - progress, 3);
                var current = Math.round(eased * target);
                el.textContent = prefix + current + suffix;

                if (progress < 1) {
                    window.requestAnimationFrame(step);
                } else {
                    el.textContent = prefix + target + suffix;
                }
            };

            window.requestAnimationFrame(step);
        };

        var metricsObserver = new IntersectionObserver(function (entries, obs) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    animateCounter(entry.target);
                    obs.unobserve(entry.target);
                }
            });
        }, { threshold: 0.4 });

        metricEls.forEach(function (el) {
            metricsObserver.observe(el);
        });
    }

    // 4. Sélecteur de rôles interactif
    var switcher = document.querySelector('[data-roles-switcher]');
    if (switcher) {
        var tabs = switcher.querySelectorAll('[data-role-target]');
        var panels = switcher.querySelectorAll('[data-role-panel]');

        tabs.forEach(function (tab) {
            tab.addEventListener('click', function () {
                var target = tab.getAttribute('data-role-target');

                tabs.forEach(function (t) {
                    var active = t === tab;
                    t.classList.toggle('is-active', active);
                    t.setAttribute('aria-selected', active ? 'true' : 'false');
                });

                panels.forEach(function (panel) {
                    var match = panel.getAttribute('data-role-panel') === target;
                    panel.classList.toggle('is-active', match);
                    if (match) {
                        panel.removeAttribute('hidden');
                    } else {
                        panel.setAttribute('hidden', '');
                    }
                });
            });
        });
    }

    // 5. Catalogue Split Maître-Détail : sélection et filtrage en direct
    var searchInput = document.getElementById('landing-product-search');
    var catButtons = document.querySelectorAll('[data-cat-filter]');
    var productsGrid = document.getElementById('landing-products-grid');
    var emptyState = document.getElementById('landing-products-empty');
    var countBadge = document.getElementById('landing-products-count');
    var detailPanel = document.getElementById('landing-product-detail');

    if (productsGrid) {
        var productItems = productsGrid.querySelectorAll('.product-list-item');
        var activeCat = 'all';

        var detailTitle = document.getElementById('detail-title');
        var detailRef = document.getElementById('detail-ref');
        var detailCat = document.getElementById('detail-cat');
        var detailDesc = document.getElementById('detail-desc');
        var detailPrice = document.getElementById('detail-price');
        var detailStockBadge = document.getElementById('detail-stock-badge');
        var detailStockLabel = document.getElementById('detail-stock-label');
        var detailStockText = document.getElementById('detail-stock-text');
        var detailStockFill = document.getElementById('detail-stock-fill');

        var selectProduct = function (item) {
            if (!item) {
                return;
            }
            productItems.forEach(function (el) {
                var active = el === item;
                el.classList.toggle('is-active', active);
                el.setAttribute('aria-selected', active ? 'true' : 'false');
            });

            if (!detailPanel) {
                return;
            }

            detailPanel.classList.add('is-updating');
            window.setTimeout(function () {
                var stockClass = item.getAttribute('data-detail-stock-class') || 'stock-ok';
                var stockLabel = item.getAttribute('data-detail-stock-label') || '';
                var stockPct = item.getAttribute('data-detail-stock-pct') || '50';

                if (detailTitle) detailTitle.textContent = item.getAttribute('data-detail-title') || '';
                if (detailRef) detailRef.textContent = item.getAttribute('data-detail-ref') || '';
                if (detailCat) detailCat.textContent = item.getAttribute('data-detail-cat') || '';
                if (detailDesc) detailDesc.textContent = item.getAttribute('data-detail-desc') || '';
                if (detailPrice) detailPrice.textContent = item.getAttribute('data-detail-price') || '0';
                if (detailStockLabel) detailStockLabel.textContent = stockLabel;
                if (detailStockText) detailStockText.textContent = stockLabel;

                if (detailStockBadge) {
                    detailStockBadge.className = 'product-stock ' + stockClass;
                }
                if (detailStockFill) {
                    detailStockFill.className = 'product-stock-fill ' + stockClass;
                    detailStockFill.style.width = stockPct + '%';
                }

                detailPanel.classList.remove('is-updating');
            }, 90);
        };

        productItems.forEach(function (item) {
            item.addEventListener('click', function () {
                selectProduct(item);
            });
        });

        var applyProductFilters = function () {
            var query = searchInput ? searchInput.value.trim().toLowerCase() : '';
            var visibleCount = 0;
            var firstVisible = null;
            var activeStillVisible = false;

            productItems.forEach(function (item) {
                var name = item.getAttribute('data-product-name') || '';
                var cat = item.getAttribute('data-product-cat') || '';
                var matchesQuery = query === '' || name.indexOf(query) !== -1;
                var matchesCat = activeCat === 'all' || cat === activeCat;

                if (matchesQuery && matchesCat) {
                    item.removeAttribute('hidden');
                    visibleCount++;
                    if (!firstVisible) {
                        firstVisible = item;
                    }
                    if (item.classList.contains('is-active')) {
                        activeStillVisible = true;
                    }
                } else {
                    item.setAttribute('hidden', '');
                }
            });

            if (countBadge) {
                countBadge.textContent = visibleCount + ' article' + (visibleCount > 1 ? 's' : '');
            }

            if (detailPanel) {
                if (visibleCount === 0) {
                    detailPanel.setAttribute('hidden', '');
                } else {
                    detailPanel.removeAttribute('hidden');
                    if (!activeStillVisible && firstVisible) {
                        selectProduct(firstVisible);
                    }
                }
            }

            if (emptyState) {
                if (visibleCount === 0) {
                    emptyState.removeAttribute('hidden');
                } else {
                    emptyState.setAttribute('hidden', '');
                }
            }
        };

        if (searchInput) {
            searchInput.addEventListener('input', applyProductFilters);
        }

        catButtons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                activeCat = btn.getAttribute('data-cat-filter') || 'all';
                catButtons.forEach(function (b) {
                    b.classList.toggle('is-active', b === btn);
                });
                applyProductFilters();
            });
        });
    }

    // 6. Effet spotlight au survol des cartes (souris)
    if (!prefersReducedMotion) {
        var spotlightCards = document.querySelectorAll('.landing-card, .product-card');
        spotlightCards.forEach(function (card) {
            card.addEventListener('mousemove', function (e) {
                var rect = card.getBoundingClientRect();
                var x = ((e.clientX - rect.left) / rect.width) * 100;
                var y = ((e.clientY - rect.top) / rect.height) * 100;
                card.style.setProperty('--mx', x.toFixed(1) + '%');
                card.style.setProperty('--my', y.toFixed(1) + '%');
            });
        });
    }
})();
