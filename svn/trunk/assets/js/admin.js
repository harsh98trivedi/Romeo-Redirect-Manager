(function initRomeoAdmin() {
    function start() {
    
    // Format large numbers for UI (e.g. 1.5k, 2M+)
    function formatBigNumber(n) {
        n = parseInt(n) || 0;
        if (n >= 1000000000) return (n / 1000000000).toFixed(1).replace(/\.0$/, '') + 'B+';
        if (n >= 1000000) return (n / 1000000).toFixed(1).replace(/\.0$/, '') + 'M+';
        if (n >= 1000) return (n / 1000).toFixed(1).replace(/\.0$/, '') + 'k';
        return n.toLocaleString();
    }
    
    function initCustomSelects() {
        const selects = document.querySelectorAll('select.rr-select:not(.rr-select-native), select.rr-input:not(.rr-select-native)');
        
        selects.forEach(select => {
            if (select.closest('.rr-select-custom')) return; // Already initialized

            // Wrap and hide native select
            const wrapper = document.createElement('div');
            wrapper.className = 'rr-select-custom';
            select.parentNode.insertBefore(wrapper, select);
            wrapper.appendChild(select);
            select.classList.add('rr-select-native');

            // Create trigger
            const trigger = document.createElement('div');
            trigger.className = 'rr-select-trigger';
            const initialText = select.options[select.selectedIndex]?.text || 'Select...';
            const initialVal = select.value;
            trigger.innerHTML = `<span class="rr-selected-text" title="${initialText.replace(/"/g, '&quot;')}">${initialText}</span><span class="dashicons dashicons-arrow-down-alt2"></span>`;
            trigger.title = initialText;
            if (['301','302','307','308'].includes(initialVal)) {
                trigger.setAttribute('data-code', initialVal);
            }
            wrapper.appendChild(trigger);

            // Create dropdown menu
            const menu = document.createElement('div');
            menu.className = 'rr-select-dropdown';
            Array.from(select.options).forEach((option, idx) => {
                const optDiv = document.createElement('div');
                optDiv.className = 'rr-select-option' + (select.selectedIndex === idx ? ' selected' : '');
                optDiv.textContent = option.text;
                optDiv.dataset.value = option.value;
                optDiv.addEventListener('click', (e) => {
                    e.stopPropagation();
                    select.value = option.value;
                    const selectedTextEl = trigger.querySelector('.rr-selected-text');
                    if (selectedTextEl) {
                        selectedTextEl.textContent = option.text;
                        selectedTextEl.title = option.text;
                    }
                    trigger.title = option.text;
                    
                    if (['301','302','307','308'].includes(option.value)) {
                        trigger.setAttribute('data-code', option.value);
                    } else {
                        trigger.removeAttribute('data-code');
                    }

                    menu.classList.remove('show');
                    trigger.classList.remove('active');
                    
                    // Highlight selected
                    menu.querySelectorAll('.rr-select-option').forEach(o => o.classList.remove('selected'));
                    optDiv.classList.add('selected');
                    
                    // Dispatch change event to native select
                    select.dispatchEvent(new Event('change', { bubbles: true }));
                });
                menu.appendChild(optDiv);
            });
            wrapper.appendChild(menu);

            // Toggle logic
            trigger.addEventListener('click', (e) => {
                e.stopPropagation();
                
                // Close all other dropdowns
                document.querySelectorAll('.rr-select-dropdown.show').forEach(openMenu => {
                    if (openMenu !== menu) {
                        openMenu.classList.remove('show');
                        openMenu.previousSibling.classList.remove('active');
                    }
                });

                menu.classList.toggle('show');
                trigger.classList.toggle('active');
            });
        });
    }

    // Global click listener to close dropdowns
    document.addEventListener('click', () => {
        document.querySelectorAll('.rr-select-dropdown.show').forEach(menu => {
            menu.classList.remove('show');
            menu.previousSibling.classList.remove('active');
        });
    });

    function syncCustomSelects() {
        document.querySelectorAll('.rr-select-custom').forEach(wrapper => {
            const select = wrapper.querySelector('select');
            const triggerText = wrapper.querySelector('.rr-selected-text');
            const options = wrapper.querySelectorAll('.rr-select-option');
            
            if (select && triggerText) {
                const selectedOption = select.options[select.selectedIndex];
                triggerText.textContent = selectedOption ? selectedOption.text : 'Select...';
                
                const trigger = wrapper.querySelector('.rr-select-trigger');
                if (trigger && ['301','302','307','308'].includes(select.value)) {
                    trigger.setAttribute('data-code', select.value);
                } else if (trigger) {
                    trigger.removeAttribute('data-code');
                }

                options.forEach(opt => {
                    opt.classList.toggle('selected', opt.dataset.value === select.value);
                });
            }
        });
    }

    initCustomSelects();
    
    const dom = {
        btnNew: document.getElementById('rr-btn-new'),
        panel: document.getElementById('rr-creator-panel'),
        btnCancel: document.getElementById('rr-cancel'),
        form: document.getElementById('rr-form'),
        targetType: document.getElementById('rr-target-type'),
        groupUrl: document.getElementById('rr-group-url'),
        groupPost: document.getElementById('rr-group-post'),
        postSearchInput: document.getElementById('rr-post-search-input'),
        searchResults: document.getElementById('rr-search-results'),
        targetPostId: document.getElementById('rr-target-post-id'),
        selectedPost: document.getElementById('rr-selected-post'),
        modalTitle: document.getElementById('rr-modal-title'),
        btnSave: document.getElementById('rr-save-btn'),
        conflictWarning: document.getElementById('rr-conflict-warning'),
        overrideCheck: document.getElementById('rr-override-check'),
        slugInput: document.querySelector('[name="slug"]')
    };

    let isEditing = false;
    let editId = null;

    // Toggle Panel
    if (dom.btnNew) {
        dom.btnNew.addEventListener('click', () => {
            resetForm();
            dom.panel.classList.remove('hidden');
            dom.modalTitle.textContent = 'Create New Redirect';
            dom.btnSave.textContent = 'Save Redirect';
        });
    }

    if (dom.btnCancel) {
        dom.btnCancel.addEventListener('click', () => {
            dom.panel.classList.add('hidden');
            resetForm();
        });
    }

    // ── Auto-open creator panel when ?rr_open=new is in the URL ──
    // (used by the dashboard widget "Create Redirect" button)
    (function() {
        const params = new URLSearchParams(window.location.search);
        
        // Handle search param
        const searchParam = params.get('rr_s');
        if (searchParam) {
            const cardSearch = document.getElementById('rr-card-search');
            if (cardSearch) {
                cardSearch.value = searchParam;
                // Trigger search after a small delay to ensure cards are loaded/ready
                setTimeout(() => {
                    cardSearch.dispatchEvent(new Event('input', { bubbles: true }));
                }, 500);
            }
        }

        if (params.get('rr_open') === 'new' && dom.panel && dom.btnNew) {
            resetForm();
            dom.panel.classList.remove('hidden');
            dom.modalTitle.textContent = 'Create New Redirect';
            dom.btnSave.textContent = 'Save Redirect';
            setTimeout(() => {
                dom.panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
                setTimeout(() => dom.form.querySelector('[name="slug"]')?.focus(), 400);
            }, 100);
            // Clean URL without reloading
            const clean = new URL(window.location.href);
            clean.searchParams.delete('rr_open');
            clean.searchParams.delete('rr_s');
            window.history.replaceState({}, '', clean.toString());
        }
    })();


    function resetForm() {
        dom.form.reset();
        isEditing = false;
        editId = null;
        dom.targetType.value = 'url';
        dom.targetType.dispatchEvent(new Event('change'));
        
        // Reset Search
        const cardSearch = document.getElementById('rr-card-search');
        if(cardSearch) cardSearch.value = '';

        dom.targetPostId.value = '';
        dom.selectedPost.classList.add('hidden');
        dom.postSearchInput.classList.remove('hidden');
        dom.searchResults.innerHTML = '';
        dom.searchResults.classList.add('hidden');
        if (dom.conflictWarning) dom.conflictWarning.classList.add('hidden');
        if (dom.overrideCheck) {
            dom.overrideCheck.checked = false;
            updateOverrideCheckboxState(dom.overrideCheck);
        }
        syncCustomSelects();
    }

    // Toggle Types
    if (dom.targetType) {
        dom.targetType.addEventListener('change', (e) => {
            if(e.target.value === 'url') {
                dom.groupUrl.classList.remove('hidden');
                dom.groupPost.classList.add('hidden');
                document.querySelector('[name="target_url"]').setAttribute('required', 'required');
                dom.targetPostId.removeAttribute('required');
            } else {
                dom.groupUrl.classList.add('hidden');
                dom.groupPost.classList.remove('hidden');
                document.querySelector('[name="target_url"]').removeAttribute('required');
            }
        });
    }

    // Card Search (Client Side) - Enhanced
    const cardSearch = document.getElementById('rr-card-search');
    const cardGrid = document.getElementById('rr-card-grid');

    if(cardSearch && cardGrid) {
        let noResultsMsg = document.getElementById('rr-no-results-msg');
        if (!noResultsMsg) {
            noResultsMsg = document.createElement('div');
            noResultsMsg.id = 'rr-no-results-msg';
            noResultsMsg.className = 'rr-no-results hidden';
            noResultsMsg.innerHTML = '<div class="rr-empty-state"><span class="dashicons dashicons-search" style="font-size: 48px; width: 48px; height: 48px; color: #cbd5e1; margin-bottom: 16px;"></span><h3>No redirects found</h3><p>Try adjusting your search terms.</p></div>';
            if (cardGrid.parentNode) {
                cardGrid.parentNode.insertBefore(noResultsMsg, cardGrid.nextSibling);
            }
        }

        cardSearch.addEventListener('input', (e) => {
            const terms = e.target.value.toLowerCase().split(' ').filter(t => t.length > 0);
            const cards = cardGrid.getElementsByClassName('rr-card');
            let visibleCount = 0;

            Array.from(cards).forEach(card => {
                const slug = (card.getAttribute('data-slug') || '').toLowerCase();
                const target = (card.getAttribute('data-target') || '').toLowerCase();
                const code = (card.getAttribute('data-code') || '').toLowerCase();
                const combined = slug + ' ' + target + ' ' + code;
                
                // Check if ALL terms are present in the combined string (AND logic)
                const match = terms.every(term => combined.includes(term));

                if (match) {
                    card.style.display = '';
                    // Use a timeout to allow display change before opacity transition if needed
                    // card.style.opacity = '1'; // Removed explicit opacity to rely on CSS default
                    visibleCount++;
                } else {
                    card.style.display = 'none';
                }
            });

            if (visibleCount === 0 && terms.length > 0) {
                noResultsMsg.classList.remove('hidden');
            } else {
                noResultsMsg.classList.add('hidden');
            }
            updateReportSummary();
        });
    }

    // Filters and View Toggles
    const filterBtns = document.querySelectorAll('.rr-filter-btn');
    const viewBtns = document.querySelectorAll('.rr-view-btn');
    const reportSummary = document.getElementById('rr-report-summary');
    let currentFilter = 'all';

    function updateReportSummary() {
        if (!reportSummary) return;
        const cards = document.querySelectorAll('.rr-card');
        let total = 0, counts = { '301': 0, '302': 0, '307': 0, '308': 0 };
        cards.forEach(card => {
            if (card.style.display !== 'none') {
                total++;
                const code = card.getAttribute('data-code');
                if (counts[code] !== undefined) counts[code]++;
            }
        });
        
        reportSummary.innerHTML = `Showing <strong>${total}</strong> redirects ` + 
            `<span class="rr-summary-chips">` +
            `<span class="rr-summary-chip" data-filter="301" style="--chip-color: #3b82f6;">301: <strong>${counts['301']}</strong></span>` +
            `<span class="rr-summary-chip" data-filter="302" style="--chip-color: #f59e0b;">302: <strong>${counts['302']}</strong></span>` +
            `<span class="rr-summary-chip" data-filter="307" style="--chip-color: #8b5cf6;">307: <strong>${counts['307']}</strong></span>` +
            `<span class="rr-summary-chip" data-filter="308" style="--chip-color: #ec4899;">308: <strong>${counts['308']}</strong></span>` +
            `</span>`;
    }

    // Interactive chips click to filter
    if (reportSummary) {
        reportSummary.addEventListener('click', (e) => {
            const chip = e.target.closest('.rr-summary-chip');
            if (chip) {
                const filterValue = chip.getAttribute('data-filter');
                const targetBtn = document.querySelector(`.rr-filter-btn[data-filter="${filterValue}"]`);
                if (targetBtn) targetBtn.click();
            }
        });
    }

    if (filterBtns.length > 0) {
        filterBtns.forEach(btn => {
            btn.addEventListener('click', (e) => {
                filterBtns.forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
                currentFilter = btn.getAttribute('data-filter');
                filterCards();
            });
        });
    }

    function filterCards() {
        const cards = document.querySelectorAll('.rr-card');
        const searchInput = document.getElementById('rr-card-search');
        let terms = [];
        if (searchInput && searchInput.value) {
            terms = searchInput.value.toLowerCase().split(' ').filter(t => t.length > 0);
        }

        let visibleCount = 0;
        cards.forEach(card => {
            let showByFilter = (currentFilter === 'all' || card.getAttribute('data-code') === currentFilter);
            let showBySearch = true;

            if (terms.length > 0) {
                const slug = (card.getAttribute('data-slug') || '').toLowerCase();
                const target = (card.getAttribute('data-target') || '').toLowerCase();
                const code = (card.getAttribute('data-code') || '').toLowerCase();
                const combined = slug + ' ' + target + ' ' + code;
                showBySearch = terms.every(term => combined.includes(term));
            }

            if (showByFilter && showBySearch) {
                card.style.display = '';
                visibleCount++;
            } else {
                card.style.display = 'none';
            }
        });

        // Toggle No Results Message
        const noResults = document.getElementById('rr-no-results');
        if (noResults) {
            if (visibleCount === 0) {
                const h3 = noResults.querySelector('h3');
                if (h3) {
                    if (currentFilter !== 'all') {
                        h3.textContent = 'No redirects found for ' + currentFilter;
                    } else if (searchInput && searchInput.value) {
                        h3.textContent = 'No results for "' + searchInput.value + '"';
                    } else {
                        h3.textContent = 'No redirects found';
                    }
                }
                noResults.classList.remove('hidden');
            } else {
                noResults.classList.add('hidden');
            }
        }

        updateReportSummary();
    }

    // Sorting 
    const sortSelect = document.getElementById('rr-sort-select');
    if (sortSelect) {
        sortSelect.addEventListener('change', () => {
            sortCards();
        });
    }

    function sortCards() {
        if (!cardGrid) return;
        const cards = Array.from(cardGrid.querySelectorAll('.rr-card'));
        const sortVal = sortSelect ? sortSelect.value : 'date-desc';
        
        cards.sort((a, b) => {
            if (sortVal === 'name-asc') {
                return (a.getAttribute('data-slug') || '').localeCompare(b.getAttribute('data-slug') || '');
            } else if (sortVal === 'hits-desc') {
                const hA = parseInt(a.getAttribute('data-hits')) || 0;
                const hB = parseInt(b.getAttribute('data-hits')) || 0;
                if (hB !== hA) return hB - hA;
            } else if (sortVal.startsWith('type-')) {
                const tTarget = sortVal.split('-')[1]; // page, post, url
                const tA = a.getAttribute('data-ptype') || '';
                const tB = b.getAttribute('data-ptype') || '';
                if (tA === tTarget && tB !== tTarget) return -1;
                if (tB === tTarget && tA !== tTarget) return 1;
            }
            // fallback: date (timestamp)
            const dA = parseInt(a.getAttribute('data-added')) || 0;
            const dB = parseInt(b.getAttribute('data-added')) || 0;
            return dB - dA;
        });
        
        cards.forEach(card => cardGrid.appendChild(card));
    }

    if (viewBtns.length > 0 && cardGrid) {
        // Load saved view from cookie
        const savedView = getCookie('rr_preferred_view');
        if (savedView === 'list') {
            cardGrid.classList.remove('card-view');
            cardGrid.classList.add('list-view');
            document.querySelector('.rr-view-btn[data-view="list"]')?.classList.add('active');
            document.querySelector('.rr-view-btn[data-view="card"]')?.classList.remove('active');
        }

        viewBtns.forEach(btn => {
            btn.addEventListener('click', (e) => {
                viewBtns.forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
                const view = btn.getAttribute('data-view');
                
                if (view === 'list') {
                    cardGrid.classList.remove('card-view');
                    cardGrid.classList.add('list-view');
                } else {
                    cardGrid.classList.remove('list-view');
                    cardGrid.classList.add('card-view');
                }
                
                // Save to cookie (30 days)
                setCookie('rr_preferred_view', view, 30);
            });
        });
    }
    
    // Initial summary
    updateReportSummary();



    // Slug Conflict Check (Debounced)
    let slugTimeout = null;
    if (dom.slugInput) {
        dom.slugInput.addEventListener('input', (e) => {
             clearTimeout(slugTimeout);
             const slug = e.target.value.trim();
             
             if (slug.length < 1) {
                 dom.conflictWarning.classList.add('hidden');
                 return;
             }

             slugTimeout = setTimeout(() => {
                 const formData = new FormData();
                 formData.append('action', 'romerema_check_conflict');
                 formData.append('slug', slug);
                 formData.append('nonce', romerema_vars.check_nonce);
                 
                 fetch(ajaxurl, { method: 'POST', body: formData })
                 .then(res => res.json())
                 .then(res => {
                     if (res.success && res.data.exists) {
                         dom.conflictWarning.classList.remove('hidden');
                         // Ensure checkbox visual state is correct when warning appears
                         if (dom.overrideCheck) updateOverrideCheckboxState(dom.overrideCheck);
                         
                         const link = document.getElementById('rr-conflict-link');
                         if(link && res.data.url) {
                             link.href = res.data.url;
                             link.textContent = res.data.url;
                             link.classList.remove('hidden');
                         } else if (link) {
                             link.classList.add('hidden');
                         }
                     } else {
                         dom.conflictWarning.classList.add('hidden');
                     }
                 });
             }, 300);
        });
    }

    // Internal Post Search (Debounced)
    let searchTimeout = null;
    if (dom.postSearchInput) {
        dom.postSearchInput.addEventListener('input', (e) => {
            clearTimeout(searchTimeout);
            const term = e.target.value;
            if(term.length < 2) {
                dom.searchResults.classList.add('hidden');
                return;
            }

            searchTimeout = setTimeout(() => {
                fetch(ajaxurl + '?action=romerema_search_posts&nonce=' + romerema_vars.nonce + '&term=' + term)
                .then(res => res.json())
                .then(data => {
                    dom.searchResults.innerHTML = '';
                    if(data.success && data.data.length > 0) {
                        data.data.forEach(post => {
                            const div = document.createElement('div');
                            div.className = 'rr-result-item';
                            div.innerHTML = `<span>${post.title}</span> <span class="rr-badge" style="background:#f1f5f9">${post.type}</span>`;
                            div.onclick = () => selectPost(post);
                            dom.searchResults.appendChild(div);
                        });
                        dom.searchResults.classList.remove('hidden');
                    } else {
                        dom.searchResults.innerHTML = '<div style="padding:10px;text-align:center;color:#666">No results found</div>';
                        dom.searchResults.classList.remove('hidden');
                    }
                });
            }, 300);
        });
    }

    function selectPost(post) {
        dom.targetPostId.value = post.id;
        dom.selectedPost.querySelector('.text').textContent = post.title;
        dom.selectedPost.classList.remove('hidden');
        dom.postSearchInput.classList.add('hidden');
        dom.searchResults.classList.add('hidden');
    }

    const removeSelectionBtn = document.querySelector('.rr-remove-selection');
    if (removeSelectionBtn) {
        removeSelectionBtn.addEventListener('click', () => {
            dom.targetPostId.value = '';
            dom.selectedPost.classList.add('hidden');
            dom.postSearchInput.classList.remove('hidden');
            dom.postSearchInput.value = '';
            dom.postSearchInput.focus();
        });
    }

    // Save Form
    if (dom.form) {
        dom.form.addEventListener('submit', (e) => {
            handleFormSubmit(e);
        });
        
        // Keyboard Shortcuts
        dom.form.addEventListener('keydown', (e) => {
            // Ctrl/Cmd + Enter anywhere in form
            if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') {
                e.preventDefault();
                handleFormSubmit(e);
            }
        });
    }

    // Enter on Target URL input
    if (dom.form) {
        const targetUrlInput = dom.form.querySelector('[name="target_url"]');
        if (targetUrlInput) {
            targetUrlInput.addEventListener('keydown', (e) => {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    handleFormSubmit(e);
                }
            });
        }
    }

    // ── Build a redirect card HTML from data ──
    function buildRedirectCard(r, siteUrl, dateFmt) {
        const src  = siteUrl + r.slug;
        const tgt  = r.type === 'post' ? '#' : r.target;
        const tgtDisplay = r.type === 'post' ? ('Post #' + r.target) : r.target;
        const typeLabel  = r.type === 'post' ? 'PAGE REDIRECT' : 'URL REDIRECT';
        const override   = r.override ? '1' : '0';
        const hits = r.hits || 0;
        const ptype = r.ptype || (r.type === 'post' ? 'post' : 'url');
        const addedTs = Math.floor(Date.now() / 1000);
        const trash = `<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>`;
        return `<div class="rr-card" id="card-${r.id}"
                    data-slug="${r.slug.toLowerCase()}"
                    data-target="${tgtDisplay.toLowerCase()}"
                    data-code="${r.code}"
                    data-hits="${hits}"
                    data-ptype="${ptype}"
                    data-added="${addedTs}"
                    style="position:relative;opacity:0;transform:translateY(16px) scale(0.98)">
            <div class="rr-card-slug-wrap">
                <div class="rr-card-slug" title="/${r.slug}" data-copy="${src}">
                    <span class="slash">/</span><span class="rr-slug-text">${r.slug}</span>
                </div>
                <button class="rr-slug-copy rr-copy-btn" data-copy="${src}" title="Copy source URL">
                    <span class="dashicons dashicons-admin-page"></span>
                </button>
            </div>
            <div class="rr-card-info">
                <div class="rr-card-info-inner">
                    <span class="rr-info-label">${typeLabel}</span>
                    <span class="rr-info-value" title="${tgt}" data-copy="${tgt}">${tgtDisplay}</span>
                </div>
                <button class="rr-inline-copy rr-copy-btn" data-copy="${tgt}" title="Copy target URL">
                    <span class="dashicons dashicons-admin-page"></span>
                </button>
            </div>
            <div class="rr-card-footer">
                <div class="rr-status-block">
                    <div class="rr-status-dot code-${r.code}"></div>
                    <span class="rr-status-label">${r.code} Redirect</span>
                </div>
                <div class="rr-hits-badge">
                    <span class="rr-hits-num">${formatBigNumber(hits)}</span>
                    <span class="rr-hits-lbl">HITS</span>
                </div>
                <div class="rr-date-badge">${dateFmt}</div>
            </div>
            <div class="rr-card-bottom">
                <label class="rr-checkbox-wrapper rr-card-select" title="Select">
                    <input type="checkbox" class="rr-bulk-checkbox" value="${r.id}">
                    <span class="rr-checkbox-style"></span>
                </label>
                <div class="rr-card-actions-group">
                    <a href="${src}" target="_blank" class="rr-action-btn" title="Open source URL">
                        <span class="dashicons dashicons-external"></span>
                    </a>
                    <button class="rr-action-btn rr-edit-btn" title="Edit"
                        data-id="${r.id}" data-slug="${r.slug}" data-type="${r.type}"
                        data-target="${r.target}" data-code="${r.code}" data-override="${override}">
                        <span class="dashicons dashicons-edit"></span>
                    </button>
                    <button onclick="rrDelete('${r.id}')" class="rr-action-btn rr-delete-action-btn" title="Delete">
                        ${trash}
                    </button>
                </div>
            </div>
        </div>`;
    }

    // ── Toast notification ──
    function showToast(message, type = 'success') {
        const existing = document.querySelector('.rr-toast');
        if (existing) existing.remove();
        const t = document.createElement('div');
        t.className = `rr-toast rr-toast-${type}`;
        t.textContent = message;
        document.body.appendChild(t);
        requestAnimationFrame(() => t.classList.add('rr-toast-show'));
        setTimeout(() => { t.classList.remove('rr-toast-show'); setTimeout(() => t.remove(), 300); }, 2800);
    }

    function handleFormSubmit(e) {
        if(e) e.preventDefault();
        
        // Auto-add https:// support
        const targetUrlInput = dom.form.querySelector('[name="target_url"]');
        const slugInput = dom.form.querySelector('[name="slug"]');
        
        if (slugInput) {
            slugInput.value = slugInput.value.toLowerCase();
        }

        if (dom.targetType.value === 'url' && targetUrlInput && targetUrlInput.value.trim() !== '') {
            let val = targetUrlInput.value.trim();
            if (!/^https?:\/\//i.test(val)) {
                targetUrlInput.value = 'https://' + val;
            } else {
                targetUrlInput.value = val;
            }
        }
        
        const formData = new FormData(dom.form);
        formData.append('action', 'romerema_save_redirect');
        formData.append('nonce', romerema_vars.nonce);
        
        if (isEditing && editId) {
            formData.append('id', editId);
        }

        if (dom.overrideCheck && dom.overrideCheck.checked) {
            formData.append('override', 'true');
        } else {
            formData.append('override', 'false');
        }

        // Validation for internal posts
        if(dom.targetType.value === 'post' && !dom.targetPostId.value) {
            alert('Please select a post');
            return;
        }

        // ── Spinner animation on button ──
        const originalHTML = dom.btnSave.innerHTML;
        dom.btnSave.innerHTML = `<span class="rr-btn-spinner"></span> Saving…`;
        dom.btnSave.classList.add('rr-btn-loading');
        dom.btnSave.disabled = true;

        fetch(ajaxurl, { method: 'POST', body: formData })
        .then(res => res.json())
        .then(res => {
            if(res.success) {
                const d = res.data;
                const r = d.redirect;
                const wasEdit = d.is_edit;

                // ── Success button flash ──
                dom.btnSave.innerHTML = `<span style="font-size:16px;">✓</span> ${wasEdit ? 'Updated!' : 'Saved!'}`;
                dom.btnSave.classList.remove('rr-btn-loading');
                dom.btnSave.classList.add('rr-btn-saved');

                setTimeout(() => {
                    // Close & reset panel
                    dom.panel.classList.add('hidden');
                    resetForm();
                    dom.btnSave.innerHTML = originalHTML;
                    dom.btnSave.classList.remove('rr-btn-saved');
                    dom.btnSave.disabled = false;

                    const grid = document.getElementById('rr-card-grid');
                    const noResults = document.getElementById('rr-no-results');

                    if (wasEdit) {
                        // ── Update existing card in place ──
                        const existing = document.getElementById('card-' + r.id);
                        if (existing) {
                            const tmp = document.createElement('div');
                            tmp.innerHTML = buildRedirectCard(r, d.site_url, d.date_fmt);
                            const newCard = tmp.firstElementChild;
                            // keep stagger state clean by stripping inline overrides
                            newCard.style.opacity = '';
                            newCard.style.transform = '';
                            newCard.style.transition = 'box-shadow 0.2s ease';
                            existing.replaceWith(newCard);
                            // pulse highlight
                            newCard.style.boxShadow = '0 0 0 3px rgba(250,60,52,0.25)';
                            setTimeout(() => {
                                newCard.style.boxShadow = '';
                                newCard.style.transition = ''; // Cleanup so CSS hovers work
                            }, 900);
                        }
                        sortCards(); // Ensure updated card sits at right spot
                        showToast('Redirect updated ✓');
                    } else {
                        // ── Prepend new card with fly-in ──
                        if (noResults) noResults.classList.add('hidden');
                        const tmp = document.createElement('div');
                        tmp.innerHTML = buildRedirectCard(r, d.site_url, d.date_fmt);
                        const newCard = tmp.firstElementChild;
                        if (grid) grid.prepend(newCard);
                        sortCards(); // Ensure it takes its correct place if sort is active
                        // Animate in
                        requestAnimationFrame(() => {
                            requestAnimationFrame(() => {
                                newCard.style.transition = 'opacity 0.4s ease, transform 0.4s cubic-bezier(0.16,1,0.3,1)';
                                newCard.style.opacity = '1';
                                newCard.style.transform = 'translateY(0) scale(1)';
                                
                                // Clean up inline overrides after animation completes
                                setTimeout(() => {
                                    newCard.style.transition = '';
                                    newCard.style.transform = '';
                                    if(newCard.style.opacity === '1') newCard.style.opacity = '';
                                }, 450);
                            });
                        });
                        // Update the "Showing N redirects" counter if present
                        const countEl = document.querySelector('.rr-count-num');
                        if (countEl) countEl.textContent = parseInt(countEl.textContent || '0', 10) + 1;
                        showToast('Redirect created ✓');
                    }
                }, 700);
            } else {
                alert(res.data);
                dom.btnSave.innerHTML = originalHTML;
                dom.btnSave.classList.remove('rr-btn-loading');
                dom.btnSave.disabled = false;
            }
        })
        .catch(err => {
            console.error(err);
            alert('An error occurred');
            dom.btnSave.innerHTML = originalHTML;
            dom.btnSave.classList.remove('rr-btn-loading');
            dom.btnSave.disabled = false;
        });
    }

    // Global Actions (Edit/Delete)
    window.rrDelete = function(id) {

        if(!confirm('Are you sure you want to delete this redirect?')) return;
        
        const card = document.getElementById('card-' + id);
        if (!card) return;

        // Cancel any pending entry animation and clear inline styles
        if (card._rrAnimTimer) clearTimeout(card._rrAnimTimer);
        card.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
        card.style.pointerEvents = 'none';
        card.style.opacity = '0.4';

        const formData = new FormData();
        formData.append('action', 'romerema_delete_redirect');
        formData.append('id', id);
        formData.append('nonce', romerema_vars.delete_nonce);

        fetch(ajaxurl, { method: 'POST', body: formData })
        .then(res => res.json())
        .then(res => {
            if(res.success) {
                card.style.transform = 'scale(0.88) translateY(8px)';
                card.style.opacity = '0';
                setTimeout(() => card.remove(), 320);
            } else {
                alert('Error deleting');
                card.style.opacity = '1';
                card.style.pointerEvents = 'auto';
            }
        });
    }

    window.rrEdit = function(data) {

        
        // Open Panel
        dom.panel.classList.remove('hidden');
        dom.modalTitle.textContent = 'Edit Redirect';
        dom.btnSave.textContent = 'Update Redirect';
        isEditing = true;
        editId = data.id;

        // Scroll into view & focus input
        dom.panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
        setTimeout(() => { dom.form.querySelector('[name="slug"]').focus(); }, 400);

        // Populate Form
        dom.form.querySelector('[name="slug"]').value = data.slug;
        dom.form.querySelector('[name="code"]').value = data.code;
        
        if (data.override === '1') {
            dom.overrideCheck.checked = true;
            // Update visual state
            updateOverrideCheckboxState(dom.overrideCheck);
            // Trigger conflict check
            dom.slugInput.dispatchEvent(new Event('input'));
        } else {
            dom.overrideCheck.checked = false;
            // Update visual state
            updateOverrideCheckboxState(dom.overrideCheck);
            dom.slugInput.dispatchEvent(new Event('input')); 
        }
        
        dom.targetType.value = data.type;
        // Trigger change to toggle views
        dom.targetType.dispatchEvent(new Event('change'));

        if(data.type === 'url') {
            dom.form.querySelector('[name="target_url"]').value = data.target;
        } else {
            if (data.target_title) {
                dom.targetPostId.value = data.target;
                dom.selectedPost.querySelector('.text').textContent = data.target_title;
                dom.selectedPost.classList.remove('hidden');
                dom.postSearchInput.classList.add('hidden');
            } else {
                 // Fallback if title missing (deleted post)
                 dom.targetPostId.value = data.target;
                 dom.selectedPost.querySelector('.text').textContent = "Post #" + data.target;
                 dom.selectedPost.classList.remove('hidden');
                 dom.postSearchInput.classList.add('hidden');
            }
        }
        syncCustomSelects();
    };

    // Event delegation for edit buttons
    document.addEventListener('click', function(e) {
        const editBtn = e.target.closest('.rr-edit-btn');
        if (editBtn) {
            e.preventDefault();
            const data = {
                id: editBtn.dataset.id,
                slug: editBtn.dataset.slug,
                type: editBtn.dataset.type,
                target: editBtn.dataset.target,
                code: editBtn.dataset.code,
                target: editBtn.dataset.target,
                code: editBtn.dataset.code,
                override: editBtn.dataset.override,
                target_title: editBtn.dataset.targetTitle || null
            };
            window.rrEdit(data);
        }
    });

    // 404 Settings Logic
    const form404 = document.getElementById('rr-404-form');
    if (form404) {
        const dom404 = {
            inputType: document.getElementById('rr-input-type'),
            viewUrl: document.getElementById('rr-view-url'),
            viewPost: document.getElementById('rr-view-post'),
            btns: document.querySelectorAll('.rr-segment-btn'),
            searchInput: document.getElementById('rr-404-post-search-input'),
            searchResults: document.getElementById('rr-404-search-results'),
            targetPostId: document.getElementById('rr-404-target-post-id'),
            selectedPost: document.getElementById('rr-404-selected-post'),
            removeSelection: document.querySelector('.rr-404-remove-selection')
        };

        // Tab Switching Logic (Delegation)
        form404.addEventListener('click', (e) => {
            const btn = e.target.closest('.rr-segment-btn');
            if (btn) {
                // Update Active State
                const allBtns = form404.querySelectorAll('.rr-segment-btn');
                allBtns.forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
                
                // Get Elements Dynamically
                const inputType = document.getElementById('rr-input-type');
                const viewUrl = document.getElementById('rr-view-url');
                const viewPost = document.getElementById('rr-view-post');
                const viewHome = document.getElementById('rr-view-home');

                // Update Value
                const val = btn.dataset.value;
                if(inputType) inputType.value = val;

                // Reset All Views
                if (viewUrl) viewUrl.classList.add('hidden');
                if (viewPost) viewPost.classList.add('hidden');
                if (viewHome) viewHome.classList.add('hidden');

                // Toggle logic
                if (val === 'url') {
                    if (viewUrl) viewUrl.classList.remove('hidden');
                } else if (val === 'post') {
                    if (viewPost) viewPost.classList.remove('hidden');
                } else if (val === 'home') {
                    if (viewHome) viewHome.classList.remove('hidden');
                }
            }
        });

        // Search & Suggestions
        let searchTimeout404 = null;
        if (dom404.searchInput) {
            
            // Intelligent Defaults (on click/focus)
            dom404.searchInput.addEventListener('click', () => {
                 if(dom404.searchInput.value.length === 0) {
                     fetchSuggestions(''); 
                 }
            });

            dom404.searchInput.addEventListener('input', (e) => {
                clearTimeout(searchTimeout404);
                const term = e.target.value;
                searchTimeout404 = setTimeout(() => {
                    fetchSuggestions(term);
                }, 300);
            });

            function fetchSuggestions(term) {
                 const queryTerm = term || ''; // Empty string fetches defaults
                 
                 fetch(ajaxurl + '?action=romerema_search_posts&nonce=' + romerema_vars.nonce + '&term=' + queryTerm)
                    .then(res => res.json())
                    .then(data => {
                        dom404.searchResults.innerHTML = '';
                        if(data.success && data.data.length > 0) {
                            // Header for defaults
                            if(queryTerm === '') {
                                const header = document.createElement('div');
                                header.style.padding = '8px 12px';
                                header.style.fontSize = '11px';
                                header.style.color = '#94a3b8';
                                header.style.fontWeight = '600';
                                header.style.textTransform = 'uppercase';
                                header.textContent = 'Recent Pages';
                                dom404.searchResults.appendChild(header);
                            }

                            data.data.forEach(post => {
                                const div = document.createElement('div');
                                div.className = 'rr-result-item';
                                div.innerHTML = `<span>${post.title}</span> <span class="rr-badge" style="background:#f1f5f9">${post.type}</span>`;
                                div.onclick = () => {
                                    dom404.targetPostId.value = post.id;
                                    dom404.selectedPost.querySelector('.text').textContent = post.title;
                                    dom404.selectedPost.classList.remove('hidden');
                                    dom404.searchInput.classList.add('hidden');
                                    dom404.searchResults.classList.add('hidden');
                                };
                                dom404.searchResults.appendChild(div);
                            });
                            dom404.searchResults.classList.remove('hidden');
                        } else {
                            if (queryTerm.length > 0) {
                                dom404.searchResults.innerHTML = '<div style="padding:10px;text-align:center;color:#666">No results found</div>';
                                dom404.searchResults.classList.remove('hidden');
                            }
                        }
                    });
            }
        }

        // Remove Selection
        if (dom404.removeSelection) {
            dom404.removeSelection.addEventListener('click', () => {
                dom404.targetPostId.value = '';
                dom404.selectedPost.classList.add('hidden');
                dom404.searchInput.classList.remove('hidden');
                dom404.searchInput.value = '';
                dom404.searchInput.focus();
            });
        }

        // Save
        form404.addEventListener('submit', (e) => {
            e.preventDefault();
            const btn = document.getElementById('rr-save-404-btn');
            
            // Sync Type Input from Active Tab to ensure correctness
            const activeBtn = form404.querySelector('.rr-segment-btn.active');
            const typeInput = document.getElementById('rr-input-type');
            let currentTypeValue = '';

            if(activeBtn && typeInput) {
                currentTypeValue = activeBtn.dataset.value;
                typeInput.value = currentTypeValue;
            }

            // Validation
            if (currentTypeValue === 'post') {
                const postId = document.getElementsByName('target_post_id')[0]?.value;
                if (!postId || postId === '0') {
                    alert('Please select a target page for the 404 redirect.');
                    return;
                }
            } else if (currentTypeValue === 'url') {
                const urlInput = document.getElementsByName('url_404')[0];
                if (!urlInput || !urlInput.value.trim()) {
                    alert('Please enter a destination URL for the 404 redirect.');
                    urlInput?.focus();
                    return;
                }
                let val = urlInput.value.trim();
                if (!/^https?:\/\//i.test(val)) {
                    urlInput.value = 'https://' + val;
                } else {
                    urlInput.value = val;
                }
            }

            const headerBtn = document.getElementById('rr-btn-header-save-404');
            const originalText = btn ? btn.innerHTML : 'Save 404 Settings';
            const originalHeader = headerBtn ? headerBtn.innerHTML : 'Save 404 Settings';

            if (btn) {
                btn.innerHTML = '<span class="dashicons dashicons-update" style="animation:spin 1.5s linear infinite;"></span> Saving...';
                btn.disabled = true;
            }
            if (headerBtn) {
                headerBtn.innerHTML = '<span class="dashicons dashicons-update" style="animation:spin 1.5s linear infinite;"></span> Saving...';
                headerBtn.disabled = true;
            }

            const formData = new FormData(form404);
            formData.append('action', 'romerema_save_404');
            formData.append('nonce', romerema_vars.save_404_nonce);

            fetch(ajaxurl, { method: 'POST', body: formData })
            .then(res => res.json())
            .then(res => {
                if (res.success) {
                    const msg = document.getElementById('rr-save-404-success-msg');
                    if (msg) {
                        msg.classList.remove('hidden');
                        setTimeout(() => msg.classList.add('hidden'), 4000);
                    }
                    
                    // Update metric cards
                    const statType = document.getElementById('rr-stat-404-type');
                    const statDest = document.getElementById('rr-stat-404-dest');
                    if (currentTypeValue === 'home') {
                        if (statType) statType.textContent = 'Homepage';
                        if (statDest) statDest.textContent = window.romerema_vars.site_url || '/';
                    } else if (currentTypeValue === 'post') {
                        if (statType) statType.textContent = 'WordPress Page';
                        const selectEl = document.getElementsByName('target_post_id')[0];
                        if (statDest && selectEl) statDest.textContent = selectEl.options[selectEl.selectedIndex]?.text || 'Internal Page';
                    } else {
                        if (statType) statType.textContent = 'External URL';
                        const urlVal = document.getElementsByName('url_404')[0]?.value || '';
                        if (statDest) statDest.textContent = urlVal;
                    }
                } else {
                    alert('Error saving settings: ' + (res.data || 'Unknown error'));
                }
            })
            .catch(err => alert('Error saving settings: ' + err.message))
            .finally(() => {
                if (btn) {
                    btn.innerHTML = originalText;
                    btn.disabled = false;
                }
                if (headerBtn) {
                    headerBtn.innerHTML = originalHeader;
                    headerBtn.disabled = false;
                }
            });
        });
    }

    // ── 404 Enable/Disable toggle (404 Settings page) ──
    const toggle404 = document.getElementById('rr-404-enabled-check');
    if (toggle404) {
        toggle404.addEventListener('change', () => {
            const enabled = toggle404.checked;
            const desc = document.getElementById('rr-404-toggle-desc');
            const row  = document.getElementById('rr-404-toggle-row');
            const statStatus = document.getElementById('rr-stat-404-status');

            const fd = new FormData();
            fd.append('action', 'romerema_toggle_404');
            fd.append('nonce', toggle404.dataset.nonce);
            fd.append('enabled', enabled ? 'true' : 'false');

            fetch(ajaxurl, { method: 'POST', body: fd })
            .then(r => r.json())
            .then(r => {
                if (r.success) {
                    if (desc) desc.textContent = enabled
                        ? 'Active — 404 Not Found errors are automatically captured and redirected.'
                        : 'Inactive — 404 errors will display the standard theme 404 page.';
                    if (statStatus) {
                        statStatus.textContent = enabled ? 'Active (redirecting)' : 'Inactive (disabled)';
                        statStatus.style.color = enabled ? '#15803d' : '#b45309';
                    }
                    if (row) {
                        row.classList.toggle('rr-404-toggle-active', enabled);
                        row.classList.toggle('rr-404-toggle-inactive', !enabled);
                    }
                } else {
                    toggle404.checked = !enabled; // revert
                }
            })
            .catch(() => { toggle404.checked = !enabled; });
        });
    }

    // ==========================================
    // BULK ACTIONS LOGIC
    // ==========================================
    const bulkBar = document.getElementById('rr-bulk-bar');

    const selectedCount = document.getElementById('rr-selected-count');
    const bulkDeleteBtn = document.getElementById('rr-bulk-delete-btn');
    const bulkClearBtn = document.getElementById('rr-bulk-clear-btn');
    let selectedIds = new Set();

    // Toggle Checkbox
    document.addEventListener('change', (e) => {
        // Bulk Selection Logic
        if (e.target.classList.contains('rr-bulk-checkbox')) {
            const id = e.target.value;
            if (e.target.checked) {
                selectedIds.add(id);
                // Visual feedback on card
                e.target.closest('.rr-card').style.borderColor = getComputedStyle(document.documentElement).getPropertyValue('--rr-primary');
                e.target.closest('.rr-card').style.backgroundColor = '#fff1f2'; // Very light pink
                e.target.closest('.rr-card').classList.add('is-selected');
            } else {
                selectedIds.delete(id);
                e.target.closest('.rr-card').style.borderColor = 'transparent'; // Reset
                e.target.closest('.rr-card').style.backgroundColor = 'white';
                e.target.closest('.rr-card').classList.remove('is-selected');
            }
            updateBulkUI();
        }
    });
    
    // Function to update override checkbox visual state (for edit form only)
    function updateOverrideCheckboxState(checkbox) {
        const checkboxBox = checkbox.nextElementSibling;
        
        if (checkboxBox) {
            if (checkbox.checked) {
                checkboxBox.style.backgroundColor = '#fb923c'; // Strong orange fill
                checkboxBox.style.borderColor = '#ea580c';     // Solid darker orange border
                checkboxBox.style.boxShadow = 'none';          // Ensure flat
            } else {
                checkboxBox.style.backgroundColor = 'white';   // White background
                checkboxBox.style.borderColor = '#fb923c';     // Orange border
                checkboxBox.style.boxShadow = 'none';          // Ensure flat
            }
        }
    }
    
    // Initialize edit form override checkbox
    const editFormOverride = document.getElementById('rr-override-check');
    if (editFormOverride) {
        updateOverrideCheckboxState(editFormOverride);
        editFormOverride.addEventListener('change', () => {
            updateOverrideCheckboxState(editFormOverride);
            
            // If we're editing a redirect, update it in real-time
            if (isEditing && editId) {
                const isChecked = editFormOverride.checked;
                
                // Send AJAX request to update override state
                const formData = new FormData();
                formData.append('action', 'romerema_toggle_override');
                formData.append('id', editId);
                formData.append('state', isChecked);
                formData.append('nonce', romerema_vars.nonce);

                fetch(ajaxurl, { method: 'POST', body: formData })
                .then(res => res.json())
                .then(res => {
                    if(res.success) {
                        // Update the card's override indicator if it exists
                        const card = document.querySelector(`[data-id="${editId}"]`)?.closest('.rr-card');
                        if (card) {
                            const indicator = card.querySelector('.rr-override-indicator');
                            if (isChecked) {
                                // Show indicator if it doesn't exist
                                if (!indicator) {
                                    const footer = card.querySelector('.rr-card-footer');
                                    if (footer) {
                                        const newIndicator = document.createElement('div');
                                        newIndicator.className = 'rr-override-indicator';
                                        newIndicator.style.cssText = 'display: inline-flex; align-items: center; gap: 8px;';
                                        newIndicator.innerHTML = `
                                            <div style="width: 6px; height: 6px; border-radius: 50%; background: #f97316; flex-shrink: 0;"></div>
                                            <span style="font-size: 13px; font-weight: 600; color: #ea580c;">Overridden</span>
                                        `;
                                        footer.appendChild(newIndicator);
                                    }
                                }
                            } else {
                                // Hide/remove indicator
                                if (indicator) {
                                    indicator.remove();
                                }
                            }
                        }
                    } else {
                        // Revert on failure
                        editFormOverride.checked = !isChecked;
                        updateOverrideCheckboxState(editFormOverride);
                        alert('Failed to update override setting.');
                    }
                })
                .catch(err => {
                    editFormOverride.checked = !isChecked;
                    updateOverrideCheckboxState(editFormOverride);
                    alert('Network error.');
                });
            }
        });
    }

    function updateBulkUI() {
        selectedCount.textContent = selectedIds.size;
        
        if (selectedIds.size > 0) {
            bulkBar.classList.remove('hidden');
        } else {
            bulkBar.classList.add('hidden');
        }
    }

    // Clear Action
    if (bulkClearBtn) {
        bulkClearBtn.addEventListener('click', () => {
            selectedIds.forEach(id => {
                const checkedBox = document.querySelector(`.rr-bulk-checkbox[value="${id}"]`);
                if (checkedBox) {
                    checkedBox.checked = false;
                    const card = checkedBox.closest('.rr-card');
                    if (card) {
                        card.style.borderColor = 'transparent';
                        card.style.backgroundColor = 'white';
                        card.classList.remove('is-selected');
                    }
                }
            });
            selectedIds.clear();
            updateBulkUI();
        });
    }

    // Bulk Delete Action
    if (bulkDeleteBtn) {
        bulkDeleteBtn.addEventListener('click', () => {
            if (selectedIds.size === 0) return;

            if (!confirm(`Are you sure you want to delete ${selectedIds.size} redirects?`)) {
                return;
            }

            const btnText = bulkDeleteBtn.innerHTML;
            bulkDeleteBtn.textContent = 'Deleting...';
            bulkDeleteBtn.disabled = true;

            const formData = new FormData();
            formData.append('action', 'romerema_bulk_delete');
            formData.append('nonce', romerema_vars.delete_nonce);
            
            // Append IDs as array
            selectedIds.forEach(id => formData.append('ids[]', id));

            fetch(ajaxurl, { method: 'POST', body: formData })
            .then(res => res.json())
            .then(res => {
                if (res.success) {
                    // Remove cards from DOM
                    selectedIds.forEach(id => {
                        const card = document.getElementById('card-' + id);
                        if (card) {
                            // Cancel any pending stagger animation
                            if (card._rrAnimTimer) clearTimeout(card._rrAnimTimer);
                            card.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
                            card.style.transform = 'scale(0.88) translateY(8px)';
                            card.style.opacity = '0';
                            setTimeout(() => card.remove(), 320);
                        }
                    });

                    // Reset
                    selectedIds.clear();
                    updateBulkUI();
                    
                    // Reset button
                    bulkDeleteBtn.innerHTML = btnText;
                    bulkDeleteBtn.disabled = false;
                } else {
                    alert('Error deleting items');
                    bulkDeleteBtn.innerHTML = btnText;
                    bulkDeleteBtn.disabled = false;
                }
            })
            .catch(err => {
                console.error(err);
                alert('Request failed');
                bulkDeleteBtn.innerHTML = btnText;
                bulkDeleteBtn.disabled = false;
            });
        });
    }
    // ==========================================
    // EXPORT / IMPORT LOGIC
    // ==========================================
    
    // ==========================================
    // EXPORT / IMPORT LOGIC (CSV & JSON)
    // ==========================================
    
    // Export Dropdown
    const btnExport = document.getElementById('rr-btn-export');
    const exportDropdown = document.getElementById('rr-export-dropdown');
    const btnExportCsv = document.getElementById('rr-export-csv');
    const btnExportJson = document.getElementById('rr-export-json');

    if (btnExport) {
        btnExport.addEventListener('click', (e) => {
            e.preventDefault();
            const originalBtn = btnExport.innerHTML;
            btnExport.innerHTML = '<span class="dashicons dashicons-update" style="animation:spin 1.5s linear infinite;"></span> Exporting...';
            btnExport.style.pointerEvents = 'none';

            fetch(ajaxurl + '?action=romerema_export_redirects&nonce=' + romerema_vars.export_nonce)
            .then(res => res.json())
            .then(res => {
                btnExport.innerHTML = originalBtn;
                btnExport.style.pointerEvents = 'auto';

                if(res.success) {
                    const dataStr = JSON.stringify(res.data, null, 2);
                    const blob = new Blob([dataStr], { type: "application/json" });
                    const url = URL.createObjectURL(blob);
                    const a = document.createElement('a');
                    a.href = url;
                    const date = new Date();
                    const months = ["Jan", "Feb", "Mar", "Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"];
                    const day = String(date.getDate()).padStart(2, '0');
                    const month = months[date.getMonth()];
                    const year = date.getFullYear();
                    const dateStr = `${day}-${month}-${year}`;
                    a.download = `romeo-redirects-backup-${dateStr}.json`;
                    document.body.appendChild(a);
                    a.click();
                    document.body.removeChild(a);
                    URL.revokeObjectURL(url);
                } else {
                    alert('Export failed: ' + (res.data || 'Unknown error'));
                }
            })
            .catch(err => {
                btnExport.innerHTML = originalBtn;
                btnExport.style.pointerEvents = 'auto';
                console.error(err);
                alert('Export failed: ' + err.message);
            });
        });
    }

    // Live Import Preview & Commit (CSV & JSON)
    const btnImport = document.getElementById('rr-btn-import');
    const fileInput = document.getElementById('rr-import-file');
    const importModal = document.getElementById('rr-import-modal');
    const btnCloseImport = document.getElementById('rr-btn-close-import');
    const btnCancelImport = document.getElementById('rr-btn-cancel-import');
    const btnMerge = document.getElementById('rr-btn-merge');
    const btnOverwrite = document.getElementById('rr-btn-overwrite');
    const importUpdateCheckbox = document.getElementById('rr-import-update');
    
    let pendingImportValidatedItems = null;

    if (btnImport && fileInput) {
        btnImport.addEventListener('click', () => {
            fileInput.value = '';
            fileInput.click();
        });

        fileInput.addEventListener('change', (e) => {
            const file = e.target.files[0];
            if (!file) return;

            const reader = new FileReader();
            reader.onload = (ev) => {
                const rawFileContent = ev.target.result;
                const fileName = file.name;

                // Call Preview AJAX to analyze changes before applying
                const formData = new FormData();
                formData.append('action', 'romerema_preview_import');
                formData.append('nonce', romerema_vars.preview_import_nonce);
                formData.append('data', rawFileContent);
                formData.append('filename', fileName);

                const originalBtnText = btnImport.innerHTML;
                btnImport.innerHTML = '<span class="dashicons dashicons-update" style="animation:spin 2s linear infinite;"></span> Analyzing...';
                btnImport.style.pointerEvents = 'none';

                fetch(ajaxurl, { method: 'POST', body: formData })
                .then(res => res.json())
                .then(res => {
                    btnImport.innerHTML = originalBtnText;
                    btnImport.style.pointerEvents = 'auto';

                    if (!res.success) {
                        alert(res.data || 'Error previewing import file.');
                        return;
                    }

                    const data = res.data;
                    pendingImportValidatedItems = data.raw;

                    // Update filename label
                    const filenameEl = document.getElementById('rr-import-filename-label');
                    if (filenameEl) filenameEl.textContent = `File: ${fileName} (${data.summary.total} rules detected)`;

                    // Update summary stats
                    const statTotal = document.getElementById('rr-import-stat-total');
                    const statNew = document.getElementById('rr-import-stat-new');
                    const statUpdates = document.getElementById('rr-import-stat-updates');
                    const statIdentical = document.getElementById('rr-import-stat-identical');

                    if (statTotal) statTotal.textContent = data.summary.total;
                    if (statNew) statNew.textContent = data.summary.new;
                    if (statUpdates) statUpdates.textContent = data.summary.update;
                    if (statIdentical) statIdentical.textContent = data.summary.identical;

                    // Render diff table
                    const tbody = document.getElementById('rr-import-preview-tbody');
                    if (tbody) {
                        tbody.innerHTML = '';
                        (data.items || []).slice(0, 100).forEach(item => {
                            const tr = document.createElement('tr');
                            tr.style.borderBottom = '1px solid #f1f5f9';

                            let badgeHtml = '';
                            if (item.status === 'new') {
                                badgeHtml = '<span style="background:#dcfce7; color:#15803d; font-weight:700; padding:2px 7px; border-radius:4px; font-size:11px;">NEW</span>';
                            } else if (item.status === 'update') {
                                badgeHtml = '<span style="background:#dbeafe; color:#1e40af; font-weight:700; padding:2px 7px; border-radius:4px; font-size:11px;">UPDATE</span>';
                            } else if (item.status === 'identical') {
                                badgeHtml = '<span style="background:#f1f5f9; color:#64748b; font-weight:600; padding:2px 7px; border-radius:4px; font-size:11px;">UNCHANGED</span>';
                            } else {
                                badgeHtml = '<span style="background:#fee2e2; color:#b91c1c; font-weight:700; padding:2px 7px; border-radius:4px; font-size:11px;">INVALID</span>';
                            }

                            let destHtml = '';
                            if (item.status === 'update') {
                                destHtml = `<span style="text-decoration:line-through; color:#94a3b8; font-size:11.5px;">${escapeHtml(item.old_target || '')}</span> <span style="color:#2563eb; font-weight:600;">&rarr; ${escapeHtml(item.target || '410 Gone')}</span>`;
                            } else {
                                destHtml = `<span style="font-family:monospace; font-size:12px; color:#334155;">${escapeHtml(item.target || (item.code === 410 ? '410 Gone' : ''))}</span>`;
                            }

                            tr.innerHTML = `
                                <td style="padding:8px 12px;">${badgeHtml}</td>
                                <td style="padding:8px 12px; font-weight:600; color:#1e293b;">/${escapeHtml(item.slug || '')}</td>
                                <td style="padding:8px 12px;">${destHtml}</td>
                                <td style="padding:8px 12px; font-weight:600; color:#475569;">${item.code || 301}</td>
                            `;
                            tbody.appendChild(tr);
                        });

                        if (data.items.length > 100) {
                            const extraTr = document.createElement('tr');
                            extraTr.innerHTML = `<td colspan="4" style="text-align:center; padding:8px; color:#64748b; font-size:12px;">... and ${data.items.length - 100} more rows</td>`;
                            tbody.appendChild(extraTr);
                        }
                    }

                    if (importModal) importModal.classList.remove('hidden');
                })
                .catch(err => {
                    btnImport.innerHTML = originalBtnText;
                    btnImport.style.pointerEvents = 'auto';
                    console.error(err);
                    alert('Error reading import file.');
                });
            };
            reader.readAsText(file);
        });
    }

    if (btnCloseImport) {
        btnCloseImport.addEventListener('click', () => {
            if (importModal) importModal.classList.add('hidden');
            pendingImportValidatedItems = null;
        });
    }
    if (btnCancelImport) {
        btnCancelImport.addEventListener('click', () => {
            if (importModal) importModal.classList.add('hidden');
            pendingImportValidatedItems = null;
        });
    }

    function doImport(mode) {
        if (!pendingImportValidatedItems || !pendingImportValidatedItems.length) return;
        
        const btn = mode === 'merge' ? btnMerge : btnOverwrite;
        const originalText = btn.textContent;
        btn.textContent = 'Importing...';
        btn.disabled = true;
        
        const otherBtn = mode === 'merge' ? btnOverwrite : btnMerge;
        if (otherBtn) otherBtn.disabled = true;

        const updateExisting = importUpdateCheckbox ? importUpdateCheckbox.checked : true;

        const formData = new FormData();
        formData.append('action', 'romerema_import_redirects');
        formData.append('nonce', romerema_vars.import_nonce);
        formData.append('data', JSON.stringify(pendingImportValidatedItems));
        formData.append('mode', mode);
        formData.append('update_existing', updateExisting);

        fetch(ajaxurl, { method: 'POST', body: formData })
        .then(res => res.json())
        .then(res => {
            if(res.success) {
                const logsStr = res.data.logs.join("\n");
                const importStatusText = document.getElementById('rr-import-status-text');
                const importLogsContent = document.getElementById('rr-import-logs-content');
                if (importStatusText && importLogsContent) {
                    importStatusText.textContent = `Completed processing. Success: ${res.data.success_count} | Failed: ${res.data.failed_count}`;
                    importLogsContent.textContent = logsStr;
                    
                    if (importModal) importModal.classList.add('hidden');
                    const logsModal = document.getElementById('rr-import-logs-modal');
                    if (logsModal) logsModal.classList.remove('hidden');
                } else {
                    alert('Successfully imported ' + res.data.success_count + ' redirects.');
                    location.reload();
                }
            } else {
                alert('Import failed: ' + (res.data || 'Unknown error'));
                btn.textContent = originalText;
                btn.disabled = false;
                if(otherBtn) otherBtn.disabled = false;
            }
        })
        .catch(err => {
            console.error(err);
            alert('Import error');
            btn.textContent = originalText;
            btn.disabled = false;
            if(otherBtn) otherBtn.disabled = false;
        });
    }

    const btnCloseLogs = document.getElementById('rr-btn-close-logs');
    const btnCloseLogsIcon = document.getElementById('rr-btn-close-logs-icon');
    if (btnCloseLogs) btnCloseLogs.addEventListener('click', () => location.reload());
    if (btnCloseLogsIcon) btnCloseLogsIcon.addEventListener('click', () => location.reload());

    if(btnMerge) btnMerge.addEventListener('click', () => doImport('merge'));
    if(btnOverwrite) {
        btnOverwrite.addEventListener('click', () => {
             if(confirm('Are you sure you want to OVERWRITE? This will delete all existing redirects and replace them with the file!')) {
                 doImport('overwrite');
             }
        });
    }

    // Select All Logic
    const btnSelectAll = document.getElementById('rr-bulk-select-all-btn');
    if(btnSelectAll) {
        btnSelectAll.addEventListener('click', () => {
             const visibleCheckboxes = Array.from(document.querySelectorAll('.rr-bulk-checkbox')).filter(cb => {
                 const card = cb.closest('.rr-card');
                 return card && card.style.display !== 'none';
             });

             const allChecked = visibleCheckboxes.length > 0 && visibleCheckboxes.every(cb => cb.checked);
             
             visibleCheckboxes.forEach(cb => {
                 const card = cb.closest('.rr-card');
                 if(!card) return;

                 if (allChecked) {
                     // Deselect
                     cb.checked = false;
                     selectedIds.delete(cb.value);
                     card.style.borderColor = '#e2e8f0';
                     card.style.backgroundColor = '#ffffff';
                     card.classList.remove('is-selected');
                 } else {
                     // Select
                     if(!cb.checked) {
                         cb.checked = true;
                         selectedIds.add(cb.value);
                         card.style.borderColor = getComputedStyle(document.documentElement).getPropertyValue('--rr-primary');
                         card.style.backgroundColor = '#fff1f2';
                         card.classList.add('is-selected');
                     }
                 }
             });
             updateBulkUI();
        });
    }

// ==========================================
// DRAG SELECTION LOGIC (with auto-scroll)
// ==========================================
 const grid = document.getElementById('rr-card-grid');
 if (grid) {
     let isDragging = false;
     let startX, startY;
     let box = null;
     let lastMouseX = 0, lastMouseY = 0;
     let scrollAnimFrame = null;
     const SCROLL_ZONE = 60;  // px from edge to trigger scroll
     const SCROLL_SPEED = 12; // px per frame

     function autoScroll() {
         if (!isDragging || !box) return;

         const vh = window.innerHeight;
         let scrolled = false;

         if (lastMouseY < SCROLL_ZONE) {
             window.scrollBy(0, -SCROLL_SPEED);
             scrolled = true;
         } else if (lastMouseY > vh - SCROLL_ZONE) {
             window.scrollBy(0, SCROLL_SPEED);
             scrolled = true;
         }

         if (scrolled) {
             // Re-calculate box position after scroll
             updateDragBox(lastMouseX, lastMouseY);
         }

         scrollAnimFrame = requestAnimationFrame(autoScroll);
     }

     function updateDragBox(currentX, currentY) {
         if (!box) return;
         const mainArea = document.querySelector('[data-view="card"]') || grid;
         const containerRect = mainArea.getBoundingClientRect();
         const scrollX = window.scrollX || window.pageXOffset;
         const scrollY = window.scrollY || window.pageYOffset;

         // Clamp horizontal coordinates strictly to the container bounds
         const minX = containerRect.left + scrollX;
         const maxX = containerRect.right + scrollX;

         const absCurrentX = Math.max(minX, Math.min(currentX + scrollX, maxX));
         const absCurrentY = currentY + scrollY;
         const absStartX   = Math.max(minX, Math.min(startX, maxX));
         const absStartY   = startY;

         const width  = Math.abs(absCurrentX - absStartX);
         const height = Math.abs(absCurrentY - absStartY);
         const left   = Math.min(absCurrentX, absStartX);
         const top    = Math.min(absCurrentY, absStartY);

         box.style.width  = width  + 'px';
         box.style.height = height + 'px';
         box.style.left   = left   + 'px';
         box.style.top    = top    + 'px';

         // PREVIEW PHASE: show subtle border on cards inside the drag box
         const boxRect = box.getBoundingClientRect();
         document.querySelectorAll('.rr-card').forEach(card => {
             if (card.style.display === 'none') return;
             if (card.classList.contains('is-selected')) return;
             const r = card.getBoundingClientRect();
             const hit = !(boxRect.right < r.left || boxRect.left > r.right || boxRect.bottom < r.top || boxRect.top > r.bottom);
             card.classList.toggle('drag-preview', hit);
         });
     }

     document.addEventListener('mousedown', (e) => {
         // Only allow drag selection in CARD VIEW
         if (!grid.classList.contains('card-view')) return;

         // Check validity: must be inside card view section, but NOT on search or filters
         const mainArea = e.target.closest('[data-view="card"]');
         if (!mainArea) return;
         if (e.target.closest('.rr-search-container') || e.target.closest('.rr-filters')) return;
         if (e.target.closest('button') || e.target.closest('a') || e.target.closest('input') || e.target.closest('select') || e.target.closest('.rr-modal-overlay')) return;
         // Do NOT start drag if user clicks directly on a card (that's for checkbox only)
         if (e.target.closest('.rr-card')) return;

         isDragging = true;
         const scrollX = window.scrollX || window.pageXOffset;
         const scrollY = window.scrollY || window.pageYOffset;
         const containerRect = mainArea.getBoundingClientRect();
         const minX = containerRect.left + scrollX;
         const maxX = containerRect.right + scrollX;

         startX = Math.max(minX, Math.min(e.clientX + scrollX, maxX));
         startY = e.clientY + scrollY;
         lastMouseX = e.clientX;
         lastMouseY = e.clientY;

         box = document.createElement('div');
         box.className = 'rr-drag-box';
         box.style.position = 'absolute'; // absolute so it moves with page scroll
         document.body.appendChild(box);

         // Disable text selection globally
         document.body.style.userSelect = 'none';
         document.body.style.webkitUserSelect = 'none';

         // Start auto-scroll loop
         scrollAnimFrame = requestAnimationFrame(autoScroll);
     });

     document.addEventListener('mousemove', (e) => {
         if (!isDragging || !box) return;
         e.preventDefault();

         lastMouseX = e.clientX;
         lastMouseY = e.clientY;

         updateDragBox(e.clientX, e.clientY);
     });

     document.addEventListener('mouseup', () => {
         if (isDragging && box) {
             cancelAnimationFrame(scrollAnimFrame);
             // COMMIT PHASE: turn all previewed cards into fully selected
             document.querySelectorAll('.rr-card.drag-preview').forEach(card => {
                 card.classList.remove('drag-preview');
                 const cb = card.querySelector('.rr-bulk-checkbox');
                 if (cb && !cb.checked) {
                     cb.checked = true;
                     if (selectedIds && !selectedIds.has(cb.value)) {
                         selectedIds.add(cb.value);
                         card.style.borderColor = getComputedStyle(document.documentElement).getPropertyValue('--rr-primary');
                         card.style.backgroundColor = '#fff1f2';
                         card.classList.add('is-selected');
                     }
                 }
             });
             box.remove();
             box = null;
             updateBulkUI();
         }
         isDragging = false;
         document.body.style.userSelect = '';
         document.body.style.webkitUserSelect = '';
     });
 }

 // ==========================================
 // COPY FUNCTIONALITY
 // ==========================================
  document.addEventListener('click', (e) => {
      const btn = e.target.closest('.rr-copy-btn');
      const textElement = e.target.closest('.rr-card-slug, .rr-info-value');
      
      if(btn || textElement) {
          e.preventDefault();
          e.stopPropagation();
          
          const target = btn || textElement;
          const textToCopy = target.dataset.copy;
          
          if(textToCopy) {
              fallbackCopyTextToClipboard(textToCopy);
              
              // Find associated button for feedback if text was clicked
              let feedbackBtn = btn;
              if (textElement) {
                  feedbackBtn = textElement.closest('.rr-card-slug-wrap, .rr-card-info')?.querySelector('.rr-copy-btn');
              }
              
              if (feedbackBtn) showCopyFeedback(feedbackBtn);
          }
      }
  });

 function fallbackCopyTextToClipboard(text) {
     if (!navigator.clipboard) {
         const textArea = document.createElement("textarea");
         textArea.value = text;
         
         // Avoid scrolling to bottom
         textArea.style.top = "0";
         textArea.style.left = "0";
         textArea.style.position = "fixed";
         
         document.body.appendChild(textArea);
         textArea.focus();
         textArea.select();
         
         try {
             document.execCommand('copy');
         } catch (err) {
             console.error('Fallback: Oops, unable to copy', err);
         }
         
         document.body.removeChild(textArea);
         return;
     }
     navigator.clipboard.writeText(text).then(function() {
         // Success
     }, function(err) {
         console.error('Async: Could not copy text: ', err);
     });
 }

 function showCopyFeedback(btn) {
     const icon = btn.querySelector('.dashicons');
     if(icon) {
         const originalClass = icon.className;
         icon.className = 'dashicons dashicons-yes';
         icon.style.color = '#10b981'; // Green
         btn.style.backgroundColor = '#dcfce7'; // Light Green Bg
         
         setTimeout(() => {
              icon.className = originalClass;
              icon.style.color = '';
              btn.style.backgroundColor = '';
         }, 1500);
     }
 }

  // Cookie Helpers
  function setCookie(name, value, days) {
      let expires = "";
      if (days) {
          let date = new Date();
          date.setTime(date.getTime() + (days * 24 * 60 * 60 * 1000));
          expires = "; expires=" + date.toUTCString();
      }
      document.cookie = name + "=" + (value || "") + expires + "; path=/";
  }

  function getCookie(name) {
      let nameEQ = name + "=";
      let ca = document.cookie.split(';');
      for (let i = 0; i < ca.length; i++) {
          let c = ca[i];
          while (c.charAt(0) == ' ') c = c.substring(1, c.length);
          if (c.indexOf(nameEQ) == 0) return c.substring(nameEQ.length, c.length);
      }
      return null;
  }

  // ── Staggered card entry animation on page load ──
  // Store timer IDs on each card element so delete can cancel them
  (function animateCardsIn() {
      const cards = document.querySelectorAll('.rr-card');
      cards.forEach((card, i) => {
          card.style.opacity = '0';
          card.style.transform = 'translateY(18px) scale(0.98)';
          card.style.transition = 'none';
          const tid = setTimeout(() => {
              card._rrAnimTimer = null;
              card.style.transition = 'opacity 0.35s ease, transform 0.35s cubic-bezier(0.16,1,0.3,1)';
              card.style.opacity = '1';
              card.style.transform = 'translateY(0) scale(1)';
          }, 40 + i * 35); // 35ms stagger per card
          card._rrAnimTimer = tid;
      });
  })();

  // ==========================================================================
  // Romeo Sitemap Scanner & SEO Inspector Controller (Unified Card UI)
  // ==========================================================================
  (function initSitemapScanner() {
      const scanBtn = document.getElementById('rr-sitemap-scan-btn');
      if (!scanBtn) return;

      const togglePanelBtn = document.getElementById('rr-sitemap-toggle-btn');
      const scanPanel = document.getElementById('rr-sitemap-panel');
      const stopBtn = document.getElementById('rr-sitemap-stop-btn');
      const resetUrlBtn = document.getElementById('rr-sitemap-reset-url');
      const urlInput = document.getElementById('rr-sitemap-url-input');
      const batchSizeSelect = document.getElementById('rr-sitemap-batch-size');
      const exportBtn = document.getElementById('rr-sitemap-export-btn');
      const clearBtn = document.getElementById('rr-sitemap-clear-btn');
      const searchInput = document.getElementById('rr-sitemap-search');
      const filterBtns = document.querySelectorAll('.rr-filters .rr-filter-btn');
      const sortSelect = document.getElementById('rr-sitemap-sort-select');
      const reportSummary = document.getElementById('rr-sitemap-report-summary');
      const viewBtns = document.querySelectorAll('.rr-view-toggles .rr-view-btn');

      const progressBox = document.getElementById('rr-sitemap-progress-box');
      const progStatus = document.getElementById('rr-sitemap-prog-status');
      const progPercent = document.getElementById('rr-sitemap-prog-percent');
      const barFill = document.getElementById('rr-sitemap-bar-fill');
      const progCounts = document.getElementById('rr-sitemap-prog-counts');
      const progTime = document.getElementById('rr-sitemap-prog-time');
      const scanIcon = document.getElementById('rr-sitemap-scan-icon');
      const scanBtnText = document.getElementById('rr-sitemap-scan-btn-text');

      const cardGrid = document.getElementById('rr-sitemap-card-grid');
      const noResultsState = document.getElementById('rr-sitemap-no-results');

      let currentScanData = null;
      let isScanning = false;
      let abortRequested = false;
      let scanTimerInterval = null;
      let scanStartTime = 0;
      let activeFilter = 'all';
      let activeSearch = '';
      let activeSort = 'default';

      // Toggle configuration panel
      if (togglePanelBtn && scanPanel) {
          togglePanelBtn.addEventListener('click', () => {
              scanPanel.classList.toggle('hidden');
              if (!scanPanel.classList.contains('hidden')) {
                  scanPanel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
              }
          });
      }

      // Reset to default WP sitemap
      if (resetUrlBtn && urlInput) {
          resetUrlBtn.addEventListener('click', () => {
              if (window.romerema_vars && window.romerema_vars.default_sitemap) {
                  urlInput.value = window.romerema_vars.default_sitemap;
              }
          });
      }

      // View Toggles (Card View vs List View)
      if (viewBtns.length && cardGrid) {
          viewBtns.forEach(btn => {
              btn.addEventListener('click', () => {
                  const view = btn.getAttribute('data-view') || 'card';
                  viewBtns.forEach(b => b.classList.remove('active'));
                  btn.classList.add('active');
                  if (view === 'card') {
                      cardGrid.classList.remove('list-view');
                      cardGrid.classList.add('card-view');
                  } else {
                      cardGrid.classList.remove('card-view');
                      cardGrid.classList.add('list-view');
                  }
              });
          });
      }

      // Load initial stored scan results
      function loadStoredResults() {
          if (!window.romerema_vars || !window.romerema_vars.sitemap_nonce) return;
          const fd = new FormData();
          fd.append('action', 'romerema_sitemap_get_results');
          fd.append('nonce', window.romerema_vars.sitemap_nonce);

          fetch(ajaxurl, { method: 'POST', body: fd })
              .then(r => r.json())
              .then(res => {
                  if (res.success && res.data && res.data.items && res.data.items.length > 0) {
                      currentScanData = res.data;
                      renderFullUI(currentScanData);
                  }
              })
              .catch(err => console.error('Error loading sitemap results:', err));
      }

      loadStoredResults();

      // Start Scan Handler
      scanBtn.addEventListener('click', () => {
          if (isScanning) return;
          const sitemapUrl = urlInput.value.trim();
          if (!sitemapUrl) {
              alert('Please enter a valid Sitemap URL.');
              return;
          }

          startScan(sitemapUrl);
      });

      // Stop Scan Handler
      if (stopBtn) {
          stopBtn.addEventListener('click', () => {
              if (!isScanning) return;
              abortRequested = true;
              stopBtn.textContent = 'Stopping...';
              stopBtn.disabled = true;
          });
      }

      // Clear Results Handler
      if (clearBtn) {
          clearBtn.addEventListener('click', () => {
              if (!confirm('Are you sure you want to clear all stored sitemap scan results?')) return;
              const fd = new FormData();
              fd.append('action', 'romerema_sitemap_clear_results');
              fd.append('nonce', window.romerema_vars.sitemap_nonce);

              fetch(ajaxurl, { method: 'POST', body: fd })
                  .then(r => r.json())
                  .then(res => {
                      if (res.success) {
                          currentScanData = null;
                          if (reportSummary) reportSummary.innerHTML = '';
                          renderCards([]);
                          if (noResultsState) noResultsState.classList.remove('hidden');
                          clearBtn.disabled = true;
                          clearBtn.style.opacity = '0.6';
                          clearBtn.style.cursor = 'not-allowed';
                          exportBtn.disabled = true;
                          exportBtn.style.opacity = '0.6';
                          exportBtn.style.cursor = 'not-allowed';
                          if (scanPanel) scanPanel.classList.remove('hidden');
                      }
                  });
          });
      }

      // Export Issues to CSV
      if (exportBtn) {
          exportBtn.addEventListener('click', () => {
              if (!currentScanData || !currentScanData.items || !currentScanData.items.length) return;
              exportToCSV(currentScanData.items);
          });
      }

      // Search & Filter Events
      if (searchInput) {
          searchInput.addEventListener('input', (e) => {
              activeSearch = e.target.value.trim().toLowerCase();
              filterAndRenderCards();
          });
      }

      if (sortSelect) {
          sortSelect.addEventListener('change', (e) => {
              activeSort = e.target.value;
              filterAndRenderCards();
          });
      }

      filterBtns.forEach(btn => {
          btn.addEventListener('click', () => {
              filterBtns.forEach(b => b.classList.remove('active'));
              btn.classList.add('active');
              activeFilter = btn.getAttribute('data-filter') || 'all';
              filterAndRenderCards();
          });
      });

      // Interactive summary chips click handler
      if (reportSummary) {
          reportSummary.addEventListener('click', (e) => {
              const chip = e.target.closest('.rr-summary-chip');
              if (chip) {
                  const filterValue = chip.getAttribute('data-filter');
                  const targetBtn = document.querySelector(`.rr-filters .rr-filter-btn[data-filter="${filterValue}"]`);
                  if (targetBtn) targetBtn.click();
              }
          });
      }

      // ── Core Scan Runner ──
      async function startScan(sitemapUrl) {
          isScanning = true;
          abortRequested = false;
          scanBtn.disabled = true;
          if (stopBtn) {
              stopBtn.classList.remove('hidden');
              stopBtn.disabled = false;
              stopBtn.textContent = 'Stop Scan';
          }
          if (scanIcon) {
              scanIcon.classList.remove('rr-spin-icon-hidden');
              scanIcon.classList.add('rr-spin-icon');
          }
          if (scanBtnText) scanBtnText.textContent = 'Scanning...';
          if (progressBox) progressBox.classList.remove('hidden');
          if (noResultsState) noResultsState.classList.add('hidden');

          progStatus.textContent = 'Fetching and parsing XML sitemap...';
          progPercent.textContent = '0%';
          barFill.style.width = '0%';
          progCounts.textContent = '0 / 0 URLs checked';

          scanStartTime = Date.now();
          scanTimerInterval = setInterval(() => {
              const elapsedSec = Math.floor((Date.now() - scanStartTime) / 1000);
              progTime.textContent = elapsedSec + 's elapsed';
          }, 1000);

          try {
              // 1. Fetch URLs
              const fetchFd = new FormData();
              fetchFd.append('action', 'romerema_sitemap_fetch_urls');
              fetchFd.append('nonce', window.romerema_vars.sitemap_nonce);
              fetchFd.append('sitemap_url', sitemapUrl);

              const fetchRes = await fetch(ajaxurl, { method: 'POST', body: fetchFd }).then(r => r.json());

              if (!fetchRes.success || !fetchRes.data || !fetchRes.data.urls || !fetchRes.data.urls.length) {
                  throw new Error(fetchRes.data || 'No URLs found in the sitemap.');
              }

              const urls = fetchRes.data.urls;
              const totalUrls = urls.length;
              
              // Smart Adaptive Batch Calculation
              const mode = batchSizeSelect ? batchSizeSelect.value : 'auto';
              let dynamicBatchSize = 10;
              const isAutoMode = (mode === 'auto');

              if (isAutoMode) {
                  if (totalUrls <= 40) {
                      dynamicBatchSize = 10;
                  } else if (totalUrls <= 300) {
                      dynamicBatchSize = 15;
                  } else {
                      dynamicBatchSize = 25;
                  }
              } else {
                  dynamicBatchSize = parseInt(mode, 10) || 10;
              }

              progStatus.textContent = `Found ${totalUrls} URLs. Starting inspection...`;
              const allResults = [];
              let processedCount = 0;
              let urlIndex = 0;
              let batchNumber = 1;

              // 2. Process URLs in Dynamic Adaptive Batches
              while (urlIndex < totalUrls) {
                  if (abortRequested) {
                      progStatus.textContent = 'Scan stopped. Saving partial results...';
                      break;
                  }

                  const chunkSize = Math.min(dynamicBatchSize, totalUrls - urlIndex);
                  const currentBatch = urls.slice(urlIndex, urlIndex + chunkSize);
                  const modeLabel = isAutoMode ? `Smart Auto: ${chunkSize}/req` : `${chunkSize} URLs/batch`;
                  
                  progStatus.textContent = `Checking URLs ${urlIndex + 1}–${urlIndex + currentBatch.length} of ${totalUrls} (${modeLabel})...`;

                  const batchStartTime = Date.now();
                  const batchFd = new FormData();
                  batchFd.append('action', 'romerema_sitemap_scan_batch');
                  batchFd.append('nonce', window.romerema_vars.sitemap_nonce);
                  currentBatch.forEach(u => batchFd.append('urls[]', u));

                  let batchRes;
                  try {
                      batchRes = await fetch(ajaxurl, { method: 'POST', body: batchFd }).then(r => r.json());
                  } catch (e) {
                      batchRes = { success: false };
                  }

                  const batchDuration = (Date.now() - batchStartTime) / 1000;

                  if (batchRes && batchRes.success && batchRes.data && batchRes.data.results) {
                      allResults.push(...batchRes.data.results);
                      processedCount += currentBatch.length;

                      // Smart Auto Adaptive Throttling
                      if (isAutoMode) {
                          if (batchDuration > 4.5 && dynamicBatchSize > 5) {
                              // Server is taking longer, throttle down for stability
                              dynamicBatchSize = Math.max(5, dynamicBatchSize - 5);
                          } else if (batchDuration < 1.2 && dynamicBatchSize < 25 && totalUrls - urlIndex > 30) {
                              // Server is super fast, scale up throughput
                              dynamicBatchSize = Math.min(25, dynamicBatchSize + 5);
                          }
                      }
                  } else {
                      currentBatch.forEach(u => {
                          allResults.push({
                              url: u,
                              initial_code: 0,
                              final_code: 0,
                              final_url: u,
                              hops: 0,
                              chain: [],
                              issues: ['error'],
                              is_healthy: false,
                              error_message: 'Request failed.'
                          });
                      });
                      processedCount += currentBatch.length;
                      if (isAutoMode && dynamicBatchSize > 5) {
                          dynamicBatchSize = 5; // throttle down on failure
                      }
                  }

                  urlIndex += chunkSize;
                  batchNumber++;

                  const percent = Math.min(100, Math.round((processedCount / totalUrls) * 100));
                  barFill.style.width = percent + '%';
                  progPercent.textContent = percent + '%';
                  progCounts.textContent = `${processedCount} / ${totalUrls} URLs checked`;
              }

              // 3. Save Results
              progStatus.textContent = 'Analyzing redirect chains & saving results...';
              const saveFd = new FormData();
              saveFd.append('action', 'romerema_sitemap_save_results');
              saveFd.append('nonce', window.romerema_vars.sitemap_nonce);
              saveFd.append('sitemap_url', sitemapUrl);
              saveFd.append('total_urls', allResults.length);
              saveFd.append('results', JSON.stringify(allResults));

              const saveRes = await fetch(ajaxurl, { method: 'POST', body: saveFd }).then(r => r.json());

              if (saveRes.success && saveRes.data && saveRes.data.data) {
                  currentScanData = saveRes.data.data;
                  renderFullUI(currentScanData);
                  progStatus.textContent = abortRequested ? 'Scan stopped. Partial results saved.' : '✓ Scan completed successfully!';
              } else {
                  throw new Error('Failed to save scan results.');
              }

          } catch (err) {
              alert('Sitemap Scan Error: ' + err.message);
              progStatus.textContent = 'Error during scan: ' + err.message;
          } finally {
              isScanning = false;
              clearInterval(scanTimerInterval);
              scanBtn.disabled = false;
              if (stopBtn) stopBtn.classList.add('hidden');
              if (scanIcon) {
                  scanIcon.classList.remove('rr-spin-icon');
                  scanIcon.classList.add('rr-spin-icon-hidden');
              }
              if (scanBtnText) scanBtnText.textContent = 'Start Sitemap Scan';
              setTimeout(() => {
                  if (progressBox) progressBox.classList.add('hidden');
              }, 3000);
          }
      }

      // ── UI Rendering ──
      function renderFullUI(data) {
          if (!data || !data.items) return;

          // Enable actions
          if (clearBtn) {
              clearBtn.disabled = false;
              clearBtn.style.opacity = '1';
              clearBtn.style.cursor = 'pointer';
          }
          if (exportBtn) {
              exportBtn.disabled = false;
              exportBtn.style.opacity = '1';
              exportBtn.style.cursor = 'pointer';
          }

          filterAndRenderCards();
      }

      function filterAndRenderCards() {
          if (!currentScanData || !currentScanData.items) return;

          let filtered = currentScanData.items.slice();

          // Filter
          if (activeFilter === 'issues') {
              filtered = filtered.filter(item => !item.is_healthy);
          } else if (activeFilter === '404') {
              filtered = filtered.filter(item => item.issues && item.issues.includes('404'));
          } else if (activeFilter === '301') {
              filtered = filtered.filter(item => item.issues && item.issues.includes('301'));
          } else if (activeFilter === '302') {
              filtered = filtered.filter(item => item.issues && (item.issues.includes('302') || item.issues.includes('307') || item.issues.includes('308')));
          } else if (activeFilter === 'chain') {
              filtered = filtered.filter(item => item.issues && item.issues.includes('chain'));
          } else if (activeFilter === 'external') {
              filtered = filtered.filter(item => item.issues && item.issues.includes('external'));
          } else if (activeFilter === 'duplicate') {
              filtered = filtered.filter(item => item.issues && item.issues.includes('duplicate'));
          } else if (activeFilter === '200' || activeFilter === 'healthy') {
              filtered = filtered.filter(item => item.is_healthy);
          }

          // Search
          if (activeSearch) {
              filtered = filtered.filter(item => {
                  const u = (item.url || '').toLowerCase();
                  const dest = (item.final_url || '').toLowerCase();
                  const code = String(item.initial_code || '');
                  return u.includes(activeSearch) || dest.includes(activeSearch) || code.includes(activeSearch);
              });
          }

          // Sort
          if (activeSort === 'issues-first') {
              filtered.sort((a, b) => (a.is_healthy === b.is_healthy ? 0 : a.is_healthy ? 1 : -1));
          } else if (activeSort === 'code-desc') {
              filtered.sort((a, b) => (b.initial_code || 0) - (a.initial_code || 0));
          } else if (activeSort === 'name-asc') {
              filtered.sort((a, b) => (a.url || '').localeCompare(b.url || ''));
          }

          // Update Summary Chips Bar
          updateReportSummary(currentScanData.items, filtered.length);

          // Render Cards
          if (filtered.length === 0) {
              cardGrid.innerHTML = '';
              if (noResultsState) {
                  noResultsState.classList.remove('hidden');
                  noResultsState.querySelector('h3').textContent = 'No matching sitemap URLs found';
                  noResultsState.querySelector('p').textContent = 'Try adjusting your search query or filter selection.';
                  cardGrid.appendChild(noResultsState);
              }
          } else {
              if (noResultsState) noResultsState.classList.add('hidden');
              renderCards(filtered);
          }
      }

      function updateReportSummary(allItems, filteredCount) {
          if (!reportSummary) return;

          let c404 = 0, c301 = 0, c302 = 0, cChain = 0, c200 = 0;
          allItems.forEach(item => {
              if (item.issues && item.issues.includes('404')) c404++;
              if (item.issues && item.issues.includes('301')) c301++;
              if (item.issues && (item.issues.includes('302') || item.issues.includes('307') || item.issues.includes('308'))) c302++;
              if (item.issues && item.issues.includes('chain')) cChain++;
              if (item.is_healthy) c200++;
          });

          reportSummary.innerHTML = `Showing <strong>${filteredCount}</strong> sitemap URLs ` +
              `<span class="rr-summary-chips">` +
              `<span class="rr-summary-chip" data-filter="404" style="--chip-color: #ef4444;">404: <strong>${c404}</strong></span>` +
              `<span class="rr-summary-chip" data-filter="301" style="--chip-color: #3b82f6;">301: <strong>${c301}</strong></span>` +
              `<span class="rr-summary-chip" data-filter="302" style="--chip-color: #f59e0b;">302: <strong>${c302}</strong></span>` +
              `<span class="rr-summary-chip" data-filter="chain" style="--chip-color: #f97316;">Chains: <strong>${cChain}</strong></span>` +
              `<span class="rr-summary-chip" data-filter="200" style="--chip-color: #10b981;">200 OK: <strong>${c200}</strong></span>` +
              `</span>`;
      }

      function renderCards(items) {
          if (!cardGrid) return;
          cardGrid.innerHTML = '';

          items.forEach((item, index) => {
              // Extract display slug / path from source URL
              let displaySlug = 'home';
              try {
                  const parsed = new URL(item.url);
                  displaySlug = parsed.pathname.replace(/^\/+|\/+$/g, '');
                  if (!displaySlug) displaySlug = 'home';
                  if (parsed.search) displaySlug += parsed.search;
              } catch(e) {
                  displaySlug = item.url;
              }

              const card = document.createElement('div');
              card.className = 'rr-card';
              card.id = `sm-card-${index}`;
              card.setAttribute('data-code', item.initial_code || '200');
              card.style.position = 'relative';

              const initCode = item.initial_code || 200;
              const finalCode = item.final_code || 200;

              // Status dot class & label
              let codeClass = 'code-' + initCode;
              let statusLabel = initCode + ' Redirect';
              if (initCode === 200) {
                  codeClass = 'code-200';
                  statusLabel = '200 OK Clean';
              } else if (initCode === 404) {
                  codeClass = 'code-404';
                  statusLabel = '404 Not Found';
              } else if (initCode === 301) {
                  codeClass = 'code-301';
                  statusLabel = '301 Permanent';
              } else if (initCode === 302 || initCode === 307) {
                  codeClass = 'code-302';
                  statusLabel = initCode + ' Temporary';
              } else if (initCode === 308) {
                  codeClass = 'code-308';
                  statusLabel = '308 Permanent';
              }

              // Target label & display text
              let targetLabel = 'Destination URL';
              let targetDisplay = item.final_url || item.url;
              if (item.is_healthy) {
                  targetLabel = 'Sitemap URL Status';
                  targetDisplay = '200 OK — Clean & Healthy';
              } else if (item.issues && item.issues.includes('404')) {
                  targetLabel = 'Broken Link';
                  targetDisplay = '404 Not Found (Broken in Sitemap)';
              } else if (item.hops > 1) {
                  targetLabel = `Redirect Chain (${item.hops} hops)`;
                  targetDisplay = item.final_url || item.url;
              } else if (item.issues && item.issues.includes('external')) {
                  targetLabel = 'External Redirect';
                  targetDisplay = item.final_url;
              }

              // Diagnosis tag in footer
              let diagnosisTagHtml = '';
              if (item.issues && item.issues.includes('chain')) {
                  diagnosisTagHtml = '<div class="rr-override-indicator" style="background:#fff7ed; border-color:#fed7aa;"><div class="rr-override-dot" style="background:#f97316;"></div><span style="color:#c2410c;">Chain (' + item.hops + ' hops)</span></div>';
              } else if (item.issues && item.issues.includes('external')) {
                  diagnosisTagHtml = '<div class="rr-override-indicator" style="background:#f0fdfa; border-color:#99f6e4;"><div class="rr-override-dot" style="background:#0d9488;"></div><span style="color:#0f766e;">External</span></div>';
              } else if (item.issues && item.issues.includes('duplicate')) {
                  diagnosisTagHtml = '<div class="rr-override-indicator" style="background:#faf5ff; border-color:#e9d5ff;"><div class="rr-override-dot" style="background:#9333ea;"></div><span style="color:#7e22ce;">Duplicate Target</span></div>';
              } else if (item.is_healthy) {
                  diagnosisTagHtml = '<div class="rr-override-indicator" style="background:#f0fdf4; border-color:#bbf7d0;"><div class="rr-override-dot" style="background:#16a34a;"></div><span style="color:#15803d;">Clean</span></div>';
              }

              card.innerHTML = `
                  <!-- Slug row: /slug text + inline copy button -->
                  <div class="rr-card-slug-wrap">
                      <span class="rr-card-slug" title="${escapeHtml(item.url)}" data-copy="${escapeHtml(item.url)}">
                          <span class="slash">/</span><span class="rr-slug-text">${escapeHtml(displaySlug)}</span>
                      </span>
                      <button class="rr-slug-copy rr-copy-btn" data-copy="${escapeHtml(item.url)}" title="Copy source URL">
                          <span class="dashicons dashicons-admin-page"></span>
                      </button>
                  </div>

                  <!-- Info: target URL + copy -->
                  <div class="rr-card-info">
                      <div class="rr-card-info-inner">
                          <span class="rr-info-label">${escapeHtml(targetLabel)}</span>
                          <span class="rr-info-value" title="${escapeHtml(targetDisplay)}" data-copy="${escapeHtml(item.final_url || item.url)}">${escapeHtml(targetDisplay)}</span>
                      </div>
                      <button class="rr-inline-copy rr-copy-btn" data-copy="${escapeHtml(item.final_url || item.url)}" title="Copy URL">
                          <span class="dashicons dashicons-admin-page"></span>
                      </button>
                  </div>

                  <!-- Footer: status + diagnosis tag -->
                  <div class="rr-card-footer">
                      <div class="rr-status-block">
                          <div class="rr-status-dot ${codeClass}"></div>
                          <span class="rr-status-label">${escapeHtml(statusLabel)}</span>
                      </div>
                      ${diagnosisTagHtml}
                  </div>

                  <!-- Bottom bar: status text LEFT ......... [open | Fix / Redirect RIGHT] -->
                  <div class="rr-card-bottom">
                      <div style="font-size: 11.5px; color: #94a3b8; font-weight: 500;">
                          ${item.is_healthy ? '<span style="color:#16a34a;">● Verified Clean</span>' : '<span style="color:#f0405f;">● Action Recommended</span>'}
                      </div>
                      <div class="rr-card-actions-group">
                          <a href="${escapeHtml(item.url)}" target="_blank" rel="noopener noreferrer" class="rr-action-btn" title="Open URL in new tab">
                              <span class="dashicons dashicons-external"></span>
                          </a>
                          ${!item.is_healthy ? `
                              <button type="button" class="rr-action-btn rr-fix-btn" title="Create / Fix Redirect in Romeo" data-url="${escapeHtml(item.url)}" data-target="${escapeHtml(item.final_url || window.romerema_vars.site_url)}">
                                  <span class="dashicons dashicons-plus-alt2" style="color:var(--rr-primary);"></span>
                              </button>
                          ` : ''}
                      </div>
                  </div>
              `;

              // Hook copy buttons inside card
              card.querySelectorAll('.rr-copy-btn').forEach(cBtn => {
                  cBtn.addEventListener('click', (e) => {
                      e.stopPropagation();
                      copyToClipboard(cBtn.getAttribute('data-copy') || '', cBtn);
                  });
              });

              // Hook fix / create redirect button
              const fixBtn = card.querySelector('.rr-fix-btn');
              if (fixBtn) {
                  fixBtn.addEventListener('click', (e) => {
                      e.stopPropagation();
                      createDirectRedirect(fixBtn.getAttribute('data-url'), fixBtn.getAttribute('data-target'), fixBtn);
                  });
              }

              cardGrid.appendChild(card);
          });
      }

      // One-click Create/Fix Redirect AJAX
      function createDirectRedirect(sourceUrl, targetUrl, btn) {
          if (!window.romerema_vars || !window.romerema_vars.sitemap_nonce) return;
          btn.disabled = true;

          const fd = new FormData();
          fd.append('action', 'romerema_sitemap_create_redirect');
          fd.append('nonce', window.romerema_vars.sitemap_nonce);
          fd.append('source_url', sourceUrl);
          fd.append('target_url', targetUrl);
          fd.append('code', '301');

          fetch(ajaxurl, { method: 'POST', body: fd })
              .then(r => r.json())
              .then(res => {
                  if (res.success) {
                      btn.innerHTML = '<span class="dashicons dashicons-yes" style="color:#10b981;"></span>';
                      btn.title = 'Redirect rule created!';
                      btn.style.borderColor = '#10b981';
                      btn.style.background = '#f0fdf4';
                  } else {
                      btn.disabled = false;
                      alert(res.data || 'Failed to create redirect.');
                  }
              })
              .catch(err => {
                  btn.disabled = false;
                  alert('Network error: ' + err.message);
              });
      }

      // Export items array to CSV
      function exportToCSV(items) {
          const headers = ['Source URL', 'Initial Code', 'Final Code', 'Final URL', 'Hops', 'Issues', 'Is Healthy', 'Is External'];
          const rows = items.map(item => [
              `"${(item.url || '').replace(/"/g, '""')}"`,
              item.initial_code || 0,
              item.final_code || 0,
              `"${(item.final_url || '').replace(/"/g, '""')}"`,
              item.hops || 0,
              `"${(item.issues || []).join(', ')}"`,
              item.is_healthy ? 'Yes' : 'No',
              item.is_external ? 'Yes' : 'No'
          ]);

          const csvContent = 'data:text/csv;charset=utf-8,' + [headers.join(','), ...rows.map(r => r.join(','))].join('\n');
          const encodedUri = encodeURI(csvContent);
          const link = document.createElement('a');
          link.setAttribute('href', encodedUri);
          link.setAttribute('download', `sitemap-issues-${new Date().toISOString().slice(0, 10)}.csv`);
          document.body.appendChild(link);
          link.click();
          document.body.removeChild(link);
      }
  })();

  function escapeHtml(str) {
      if (!str) return '';
      return String(str)
          .replace(/&/g, '&amp;')
          .replace(/</g, '&lt;')
          .replace(/>/g, '&gt;')
          .replace(/"/g, '&quot;')
          .replace(/'/g, '&#039;');
  }
    // ==========================================
    // 410 GONE CODE SELECTION TOGGLE
    // ==========================================
    const codeSelect = document.getElementById('rr-code-select');
    const targetOptionalLabel = document.getElementById('rr-target-optional-label');
    const targetUrlInput = document.querySelector('input[name="target_url"]');

    if (codeSelect) {
        codeSelect.addEventListener('change', () => {
            if (codeSelect.value === '410') {
                if (targetOptionalLabel) targetOptionalLabel.classList.remove('hidden');
                if (targetUrlInput) targetUrlInput.placeholder = '(Optional: sends 410 Gone header to crawlers)';
            } else {
                if (targetOptionalLabel) targetOptionalLabel.classList.add('hidden');
                if (targetUrlInput) targetUrlInput.placeholder = 'https://www.google.com';
            }
        });
    }

    // ==========================================
    // REDIRECT TESTER & DEBUGGER
    // ==========================================
    function openRedirectTester() {
        const modal = document.getElementById('rr-tester-modal');
        if (modal) {
            modal.classList.remove('hidden');
            const input = document.getElementById('rr-tester-input');
            if (input) setTimeout(() => input.focus(), 80);
        }
    }

    function closeRedirectTester() {
        const modal = document.getElementById('rr-tester-modal');
        if (modal) {
            modal.classList.add('hidden');
        }
    }

    // Direct and Delegated Click Handlers for Opening/Closing
    document.addEventListener('click', (e) => {
        const openBtn = e.target.closest('#rr-btn-open-tester');
        if (openBtn) {
            e.preventDefault();
            openRedirectTester();
            return;
        }

        const closeBtn = e.target.closest('#rr-btn-close-tester');
        if (closeBtn) {
            e.preventDefault();
            closeRedirectTester();
            return;
        }

        // Click outside (backdrop) to close
        const modal = document.getElementById('rr-tester-modal');
        if (modal && !modal.classList.contains('hidden') && e.target === modal) {
            closeRedirectTester();
        }
    });

    // Close on Escape Key
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            closeRedirectTester();
        }
    });

    // Execute URL Redirect Test
    function runRedirectTest() {
        const testerInput = document.getElementById('rr-tester-input');
        const testerBtn = document.getElementById('rr-tester-btn');
        const testerOutput = document.getElementById('rr-tester-output');
        const testerVerdictTitle = document.getElementById('rr-tester-verdict-title');
        const testerVerdictCode = document.getElementById('rr-tester-verdict-code');
        const testerStepsList = document.getElementById('rr-tester-steps-list');

        if (!testerInput) return;
        const urlVal = testerInput.value.trim();
        if (!urlVal) {
            testerInput.focus();
            return;
        }

        const originalBtn = testerBtn ? testerBtn.innerHTML : 'Test URL';
        if (testerBtn) {
            testerBtn.innerHTML = '<span class="dashicons dashicons-update" style="animation:spin 2s linear infinite;"></span> Testing...';
            testerBtn.disabled = true;
        }

        const nonce = (window.romerema_vars && window.romerema_vars.test_nonce) ? window.romerema_vars.test_nonce : '';
        const formData = new FormData();
        formData.append('action', 'romerema_test_redirect');
        formData.append('nonce', nonce);
        formData.append('url', urlVal);

        fetch(ajaxurl, { method: 'POST', body: formData })
        .then(res => res.json())
        .then(res => {
            if (testerBtn) {
                testerBtn.innerHTML = originalBtn;
                testerBtn.disabled = false;
            }

            if (!res.success) {
                alert(res.data || 'Failed to evaluate test URL.');
                return;
            }

            const data = res.data;
            if (testerOutput) testerOutput.classList.remove('hidden');

            // Verdict Header
            if (testerVerdictTitle) testerVerdictTitle.textContent = data.verdict_label || 'Evaluated';
            if (testerVerdictCode) {
                testerVerdictCode.textContent = 'HTTP ' + (data.final_status_code || 200);

                if (data.verdict === 'redirect') {
                    testerVerdictCode.style.background = '#dbeafe';
                    testerVerdictCode.style.color = '#1e40af';
                } else if (data.verdict === '410_gone') {
                    testerVerdictCode.style.background = '#ede9fe';
                    testerVerdictCode.style.color = '#6d28d9';
                } else if (data.verdict === 'loop') {
                    testerVerdictCode.style.background = '#fee2e2';
                    testerVerdictCode.style.color = '#991b1b';
                } else if (data.verdict === 'standard_404') {
                    testerVerdictCode.style.background = '#fee2e2';
                    testerVerdictCode.style.color = '#b91c1c';
                } else {
                    testerVerdictCode.style.background = '#dcfce7';
                    testerVerdictCode.style.color = '#15803d';
                }
            }

            // Render Step Timeline
            if (testerStepsList) {
                testerStepsList.innerHTML = '';
                (data.steps || []).forEach(step => {
                    const stepCard = document.createElement('div');
                    stepCard.style.background = '#ffffff';
                    stepCard.style.border = '1px solid #e2e8f0';
                    stepCard.style.borderRadius = '8px';
                    stepCard.style.padding = '12px 14px';

                    let iconColor = '#3b82f6';
                    let iconDash = 'dashicons-info';
                    if (step.type === 'success') {
                        iconColor = '#10b981';
                        iconDash = 'dashicons-yes-alt';
                    } else if (step.type === 'warning') {
                        iconColor = '#f59e0b';
                        iconDash = 'dashicons-warning';
                    } else if (step.type === 'danger') {
                        iconColor = '#ef4444';
                        iconDash = 'dashicons-dismiss';
                    }

                    stepCard.innerHTML = `
                        <div style="display:flex; align-items:center; gap:8px; margin-bottom:4px;">
                            <span class="dashicons ${iconDash}" style="color:${iconColor}; font-size:18px; width:18px; height:18px;"></span>
                            <strong style="font-size:13.5px; color:#1e293b;">${escapeHtml(step.title || '')}</strong>
                        </div>
                        <p style="margin:0; font-size:12.5px; color:#475569; line-height:1.5;">${step.details || ''}</p>
                    `;
                    testerStepsList.appendChild(stepCard);
                });
            }
        })
        .catch(err => {
            if (testerBtn) {
                testerBtn.innerHTML = originalBtn;
                testerBtn.disabled = false;
            }
            console.error(err);
            alert('Network error testing URL.');
        });
    }

    // Direct Form Listener
    const testerFormEl = document.getElementById('rr-tester-form');
    if (testerFormEl) {
        testerFormEl.addEventListener('submit', (e) => {
            e.preventDefault();
            e.stopPropagation();
            runRedirectTest();
        });
    }

    // Delegated Form Submit Listener (prevents accidental page reload)
    document.addEventListener('submit', (e) => {
        if (e.target && e.target.id === 'rr-tester-form') {
            e.preventDefault();
            e.stopPropagation();
            runRedirectTest();
        }
    });

    // ==========================================
    // CHAIN & LOOP FLATTENING
    // ==========================================
    // Single Flatten
    document.querySelectorAll('.rr-btn-flatten-single').forEach(btn => {
        btn.addEventListener('click', function() {
            const sourceSlug = this.dataset.source;
            if (!sourceSlug) return;

            const originalBtn = this.innerHTML;
            this.innerHTML = '<span class="dashicons dashicons-update" style="animation:spin 2s linear infinite;"></span> Flattening...';
            this.disabled = true;

            const formData = new FormData();
            formData.append('action', 'romerema_flatten_chain');
            formData.append('nonce', romerema_vars.chains_nonce);
            formData.append('source', sourceSlug);

            fetch(ajaxurl, { method: 'POST', body: formData })
            .then(res => res.json())
            .then(res => {
                if (res.success) {
                    this.innerHTML = '<span class="dashicons dashicons-yes"></span> Flattened (1 Hop)';
                    this.style.background = '#10b981';
                    this.style.borderColor = '#10b981';
                    const tr = this.closest('tr');
                    if (tr) {
                        const hopsCell = tr.children[1];
                        if (hopsCell) hopsCell.innerHTML = '<span style="background:#dcfce7; color:#15803d; padding:3px 8px; border-radius:999px; font-size:11.5px; font-weight:700;">1 hop</span>';
                    }
                } else {
                    alert(res.data || 'Failed to flatten chain.');
                    this.innerHTML = originalBtn;
                    this.disabled = false;
                }
            })
            .catch(err => {
                console.error(err);
                this.innerHTML = originalBtn;
                this.disabled = false;
                alert('Network error flattening chain.');
            });
        });
    });

    // Bulk Flatten All
    const btnFlattenAll = document.getElementById('rr-btn-flatten-all');
    if (btnFlattenAll) {
        btnFlattenAll.addEventListener('click', () => {
            if (!confirm('Flatten all redirect chains? Each starting rule will be updated to point directly to its final destination in 1 hop.')) {
                return;
            }

            const originalBtn = btnFlattenAll.innerHTML;
            btnFlattenAll.innerHTML = '<span class="dashicons dashicons-update" style="animation:spin 2s linear infinite;"></span> Flattening All...';
            btnFlattenAll.disabled = true;

            const formData = new FormData();
            formData.append('action', 'romerema_flatten_all_chains');
            formData.append('nonce', romerema_vars.chains_nonce);

            fetch(ajaxurl, { method: 'POST', body: formData })
            .then(res => res.json())
            .then(res => {
                if (res.success) {
                    alert(`Successfully flattened ${res.data.flattened_count} chains! Page will now reload.`);
                    location.reload();
                } else {
                    alert(res.data || 'Failed to flatten chains.');
                    btnFlattenAll.innerHTML = originalBtn;
                    btnFlattenAll.disabled = false;
                }
            })
            .catch(err => {
                console.error(err);
                btnFlattenAll.innerHTML = originalBtn;
                btnFlattenAll.disabled = false;
                alert('Network error flattening chains.');
            });
        });
    }

    // ==========================================
    // 404 LOGS PAGE LOGIC
    // ==========================================
    const table404 = document.getElementById('rr-404-table');
    const tbody404 = document.getElementById('rr-404-tbody');
    const search404 = document.getElementById('rr-404-search-input');
    const sort404 = document.getElementById('rr-404-sort-select');
    const btnLoadMore404 = document.getElementById('rr-404-load-more-btn');
    const pageInfo404 = document.getElementById('rr-404-page-info');
    const btnClear404 = document.getElementById('rr-btn-clear-404-logs');
    const form404Settings = document.getElementById('rr-404-settings-form');

    let current404Page = 1;
    let total404Pages = 1;
    let total404Items = 0;
    let loaded404Count = 0;
    let searchDebounceTimeout = null;

    function fetch404Logs(page = 1, append = false) {
        if (!tbody404) return;

        if (!append) {
            tbody404.innerHTML = `
                <tr>
                    <td colspan="5" style="text-align: center; padding: 40px; color: #94a3b8;">
                        <span class="dashicons dashicons-update" style="animation: spin 2s linear infinite; font-size: 24px; width: 24px; height: 24px;"></span>
                        <p style="margin: 8px 0 0;">Loading 404 logs...</p>
                    </td>
                </tr>
            `;
        } else if (btnLoadMore404) {
            btnLoadMore404.disabled = true;
            const updateIcon = btnLoadMore404.querySelector('.dashicons');
            if (updateIcon) updateIcon.style.animation = 'spin 1s linear infinite';
            const loadText = btnLoadMore404.querySelector('.rr-load-more-text');
            if (loadText) loadText.textContent = 'Loading...';
        }

        const formData = new FormData();
        formData.append('action', 'romerema_get_404_logs');
        formData.append('nonce', romerema_vars.logs_404_nonce);
        formData.append('page', page);
        formData.append('per_page', 5);
        formData.append('search', search404 ? search404.value.trim() : '');
        formData.append('sort', sort404 ? sort404.value : 'last_seen|DESC');

        fetch(ajaxurl, { method: 'POST', body: formData })
        .then(res => res.json())
        .then(res => {
            if (btnLoadMore404) {
                btnLoadMore404.disabled = false;
                const updateIcon = btnLoadMore404.querySelector('.dashicons');
                if (updateIcon) updateIcon.style.animation = '';
                const loadText = btnLoadMore404.querySelector('.rr-load-more-text');
                if (loadText) loadText.textContent = 'Load More';
            }

            if (!res.success) {
                if (!append) tbody404.innerHTML = `<tr><td colspan="5" style="text-align:center; padding:30px; color:#ef4444;">Failed to load 404 logs.</td></tr>`;
                return;
            }

            const data = res.data;
            current404Page = data.page || 1;
            total404Pages = data.pages || 1;
            total404Items = data.total || 0;

            if (!append) {
                tbody404.innerHTML = '';
                loaded404Count = 0;
            }

            if (!data.items || !data.items.length) {
                if (!append) {
                    tbody404.innerHTML = `
                        <tr>
                            <td colspan="5" style="text-align: center; padding: 48px 20px; color: #64748b;">
                                <span class="dashicons dashicons-yes-alt" style="font-size: 40px; width: 40px; height: 40px; color: #10b981; margin-bottom: 8px;"></span>
                                <p style="margin: 0; font-size: 14px; font-weight: 600;">No 404 errors recorded.</p>
                                <p style="margin: 4px 0 0; font-size: 12.5px; color: #94a3b8;">Broken requests will aggregate here automatically without database bloat.</p>
                            </td>
                        </tr>
                    `;
                    if (pageInfo404) pageInfo404.innerHTML = `Showing <strong style="color:#1e293b;">0</strong> 404 URLs`;
                    if (btnLoadMore404) btnLoadMore404.style.display = 'none';
                }
                return;
            }

            data.items.forEach(row => {
                loaded404Count++;
                const tr = document.createElement('tr');
                tr.style.borderBottom = '1px solid #f1f5f9';
                tr.dataset.id = row.id;

                const urlEscaped = escapeHtml(row.url);
                const rawSlug = row.url.replace(/^\/+|\/+$/g, '');

                tr.innerHTML = `
                    <td style="padding: 14px 20px; vertical-align: middle;">
                        <a href="${urlEscaped}" target="_blank" style="font-weight: 600; color: #1e293b; text-decoration: none; word-break: break-all;">${urlEscaped}</a>
                    </td>
                    <td style="padding: 14px 16px; text-align: center; vertical-align: middle;">
                        <span style="display: inline-flex; align-items: center; justify-content: center; min-width: 26px; height: 22px; padding: 0 8px; border-radius: 999px; background: #fee2e2; color: #b91c1c; font-weight: 700; font-size: 12px;">
                            ${parseInt(row.hit_count, 10).toLocaleString()}
                        </span>
                    </td>
                    <td style="padding: 14px 16px; color: #475569; font-size: 12.5px; white-space: nowrap; vertical-align: middle;">
                        ${escapeHtml(row.last_seen || '')}
                    </td>
                    <td style="padding: 14px 16px; color: #64748b; font-size: 12.5px; white-space: nowrap; vertical-align: middle;">
                        ${escapeHtml(row.first_seen || '')}
                    </td>
                    <td style="padding: 14px 20px; text-align: right; white-space: nowrap; vertical-align: middle;">
                        <div style="display: inline-flex; align-items: center; justify-content: flex-end; gap: 8px;">
                            <a href="${adminurl_helper(rawSlug)}" class="rr-btn rr-btn-outline rr-404-add-redirect-btn" style="height: 32px; padding: 0 12px; font-size: 12px; font-weight: 600; border-radius: 8px; display: inline-flex; align-items: center; gap: 5px; text-decoration: none; white-space: nowrap;">
                                <span class="dashicons dashicons-plus-alt2" style="font-size: 14px; width: 14px; height: 14px;"></span> <span>Add Redirect</span>
                            </a>
                            <button type="button" class="rr-action-btn rr-delete-404-btn" data-id="${row.id}" title="Delete Log Entry" style="width: 32px; height: 32px; border-radius: 8px; border: 1px solid #e2e8f0; background: #ffffff; display: inline-flex; align-items: center; justify-content: center; cursor: pointer;">
                                <span class="dashicons dashicons-trash" style="font-size: 16px; width: 16px; height: 16px;"></span>
                            </button>
                        </div>
                    </td>
                `;
                tbody404.appendChild(tr);
            });

            if (pageInfo404) {
                pageInfo404.innerHTML = `Showing <strong style="color:#1e293b;">${loaded404Count}</strong> of <strong style="color:#1e293b;">${total404Items}</strong> 404 URLs`;
            }

            if (btnLoadMore404) {
                if (loaded404Count < total404Items && current404Page < total404Pages) {
                    btnLoadMore404.style.display = 'inline-flex';
                } else {
                    btnLoadMore404.style.display = 'none';
                }
            }
        })
        .catch(err => {
            console.error(err);
            if (btnLoadMore404) {
                btnLoadMore404.disabled = false;
                const updateIcon = btnLoadMore404.querySelector('.dashicons');
                if (updateIcon) updateIcon.style.animation = '';
                const loadText = btnLoadMore404.querySelector('.rr-load-more-text');
                if (loadText) loadText.textContent = 'Load More';
            }
            if (!append) tbody404.innerHTML = `<tr><td colspan="5" style="text-align:center; padding:30px; color:#ef4444;">Network error loading logs.</td></tr>`;
        });
    }

    function adminurl_helper(slug) {
        return `${romerema_vars.admin_url}admin.php?page=romeo-redirect-manager&prefill_slug=${encodeURIComponent(slug)}`;
    }

    if (table404) {
        fetch404Logs(1, false);

        if (search404) {
            search404.addEventListener('input', () => {
                clearTimeout(searchDebounceTimeout);
                searchDebounceTimeout = setTimeout(() => fetch404Logs(1, false), 350);
            });
        }

        if (sort404) {
            sort404.addEventListener('change', () => fetch404Logs(1, false));
        }

        if (btnLoadMore404) {
            btnLoadMore404.addEventListener('click', () => {
                if (loaded404Count < total404Items && current404Page < total404Pages) {
                    fetch404Logs(current404Page + 1, true);
                }
            });
        }

        // Delegated delete handler on table
        table404.addEventListener('click', (e) => {
            const delBtn = e.target.closest('.rr-delete-404-btn');
            if (!delBtn) return;
            const id = delBtn.dataset.id;
            if (!id) return;
            
            const tr = delBtn.closest('tr');
            if (tr) tr.style.opacity = '0.4';

            const delData = new FormData();
            delData.append('action', 'romerema_delete_404_log');
            delData.append('nonce', romerema_vars.logs_404_nonce);
            delData.append('id', id);

            fetch(ajaxurl, { method: 'POST', body: delData })
            .then(r => r.json())
            .then(res => {
                if (res.success) {
                    if (tr) tr.remove();
                    loaded404Count = Math.max(0, loaded404Count - 1);
                    total404Items = Math.max(0, total404Items - 1);
                    if (pageInfo404) {
                        pageInfo404.innerHTML = `Showing <strong style="color:#1e293b;">${loaded404Count}</strong> of <strong style="color:#1e293b;">${total404Items}</strong> 404 URLs`;
                    }
                    if (tbody404.children.length === 0) {
                        fetch404Logs(1, false);
                    }
                } else {
                    if (tr) tr.style.opacity = '1';
                    alert('Failed to delete row.');
                }
            });
        });

        if (btnClear404) {
            btnClear404.addEventListener('click', () => {
                if (!confirm('Are you sure you want to delete all 404 error logs? This cannot be undone.')) {
                    return;
                }

                const formData = new FormData();
                formData.append('action', 'romerema_clear_404_logs');
                formData.append('nonce', romerema_vars.logs_404_nonce);

                fetch(ajaxurl, { method: 'POST', body: formData })
                .then(res => res.json())
                .then(res => {
                    if (res.success) {
                        fetch404Logs(1);
                        const statUrls = document.getElementById('rr-stat-total-404-urls');
                        if (statUrls) statUrls.textContent = '0';
                    } else {
                        alert('Failed to clear logs.');
                    }
                });
            });
        }

        if (form404Settings) {
            form404Settings.addEventListener('submit', (e) => {
                e.preventDefault();
                const saveBtn = document.getElementById('rr-save-404-settings-btn');
                const msgEl = document.getElementById('rr-404-settings-msg');
                const origText = saveBtn.innerHTML;

                saveBtn.innerHTML = '<span class="dashicons dashicons-update" style="animation:spin 2s linear infinite;"></span> Saving...';
                saveBtn.disabled = true;

                const loggingEnabled = document.getElementById('rr-setting-logging-enabled').checked;
                const ignoreProbes = document.getElementById('rr-setting-ignore-probes').checked;
                const pruneDays = document.getElementById('rr-setting-prune-days').value;
                const customPatterns = document.getElementById('rr-setting-custom-patterns').value;

                const formData = new FormData();
                formData.append('action', 'romerema_save_404_settings');
                formData.append('nonce', romerema_vars.logs_404_nonce);
                formData.append('logging_enabled', loggingEnabled);
                formData.append('ignore_probes', ignoreProbes);
                formData.append('prune_days', pruneDays);
                formData.append('custom_patterns', customPatterns);

                fetch(ajaxurl, { method: 'POST', body: formData })
                .then(res => res.json())
                .then(res => {
                    saveBtn.innerHTML = origText;
                    saveBtn.disabled = false;
                    if (res.success) {
                        if (msgEl) {
                            msgEl.textContent = 'Settings saved!';
                            msgEl.classList.remove('hidden');
                            setTimeout(() => msgEl.classList.add('hidden'), 3000);
                        }
                    } else {
                        alert(res.data || 'Failed to save settings.');
                    }
                });
            });
        }
    }

    // Auto-open creator modal if prefill_slug query param is present
    const urlParams = new URLSearchParams(window.location.search);
    const prefillSlug = urlParams.get('prefill_slug');
    if (prefillSlug) {
        const creatorPanel = document.getElementById('rr-creator-panel');
        const slugInput = document.querySelector('input[name="slug"]');
        if (creatorPanel && slugInput) {
            creatorPanel.classList.remove('hidden');
            slugInput.value = prefillSlug;
            slugInput.focus();
        }
    }
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', start);
} else {
    start();
}
})();


