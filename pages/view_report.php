<!-- Report Directory (fragment: needs the Material Icons font loaded by the host page) -->
<style>
    * {
        box-sizing: border-box
    }

    body {
        background: #f4f7fc;
        padding: 24px;
        font-family: system-ui, 'Segoe UI', Roboto, sans-serif;
        margin: 0
    }

    .app-container {
        max-width: 1400px;
        margin: 0 auto
    }

    /* Header */
    .block-header {
        margin-bottom: 20px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px
    }

    .block-header h2 {
        font-size: 1.9rem;
        font-weight: 500;
        color: #1e2b3c;
        letter-spacing: -.02em;
        margin: 0
    }

    /* Favorites toggle */
    .fav-toggle-btn {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: #fff;
        border: 1px solid #d0dae8;
        border-radius: 30px;
        padding: 10px 20px;
        font-size: .95rem;
        font-weight: 500;
        color: #3e4c5c;
        cursor: pointer;
        transition: all .15s;
        box-shadow: 0 2px 6px rgba(0, 0, 0, .04)
    }

    .fav-toggle-btn:hover {
        background: #f0f7ff;
        border-color: #2f6b9e;
        color: #2f6b9e
    }

    .fav-toggle-btn.active {
        background: #2f6b9e;
        color: #fff;
        border-color: #2f6b9e
    }

    .fav-toggle-btn .material-icons {
        font-size: 20px
    }

    .fav-count-badge {
        background: #e74c3c;
        color: #fff;
        border-radius: 12px;
        padding: 2px 8px;
        font-size: .75rem;
        font-weight: 600;
        min-width: 20px;
        text-align: center
    }

    /* Favorites panel */
    .favorites-panel {
        background: #fff;
        border-radius: 18px;
        box-shadow: 0 6px 18px rgba(0, 20, 40, .05);
        border: 1px solid #eef3fa;
        margin-bottom: 24px;
        overflow: hidden;
        display: none
    }

    .favorites-panel.show {
        display: block
    }

    .favorites-panel-header {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 18px 24px;
        background: linear-gradient(135deg, #ffb347, #ff8c42);
        color: #fff
    }

    .favorites-panel-header .material-icons {
        font-size: 24px
    }

    .favorites-panel-header span {
        font-size: 1.15rem;
        font-weight: 600;
        letter-spacing: -.01em
    }

    .favorites-panel-header .fav-clear-all {
        margin-left: auto;
        background: rgba(255, 255, 255, .2);
        border: 1px solid rgba(255, 255, 255, .4);
        color: #fff;
        border-radius: 20px;
        padding: 6px 14px;
        font-size: .85rem;
        font-weight: 500;
        cursor: pointer;
        transition: background .15s;
        display: flex;
        align-items: center;
        gap: 4px
    }

    .favorites-panel-header .fav-clear-all:hover {
        background: rgba(255, 255, 255, .35)
    }

    .favorites-panel-body {
        padding: 16px 24px 20px
    }

    .fav-list {
        list-style: none;
        margin: 0;
        padding: 0;
        display: flex;
        flex-wrap: wrap;
        gap: 10px
    }

    .fav-item {
        display: flex;
        align-items: center;
        gap: 8px;
        background: #f8fafd;
        border: 1px solid #e2eaf3;
        border-radius: 10px;
        padding: 8px 12px;
        font-size: .9rem;
        color: #1e3b5a;
        transition: all .15s;
        max-width: 100%;
        cursor: pointer
    }

    .fav-item:hover {
        background: #eef5ff;
        border-color: #b8cfe8;
        box-shadow: 0 2px 8px rgba(47, 107, 158, .12)
    }

    .fav-item .material-icons {
        font-size: 18px;
        color: #ff8c42
    }

    .fav-item .fav-label {
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        max-width: 240px;
        font-weight: 500
    }

    .fav-item .fav-path {
        font-size: .75rem;
        color: #8a9bb0;
        margin-left: 4px;
        font-weight: 400
    }

    .fav-item .fav-remove {
        background: none;
        border: none;
        color: #b0bec5;
        cursor: pointer;
        padding: 2px;
        display: flex;
        align-items: center;
        border-radius: 4px;
        transition: all .15s
    }

    .fav-item .fav-remove:hover {
        color: #e74c3c;
        background: #fdecea
    }

    .fav-item .fav-remove .material-icons {
        font-size: 16px;
        color: inherit
    }

    .fav-empty {
        color: #8a9bb0;
        font-size: .95rem;
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 8px 0
    }

    .fav-empty .material-icons {
        font-size: 22px;
        color: #c5d3e3
    }

    /* Search / filter bar */
    .search-filter-bar {
        display: flex;
        flex-wrap: wrap;
        gap: 16px;
        align-items: center;
        background: #fff;
        padding: 12px 20px;
        border-radius: 40px;
        box-shadow: 0 4px 12px rgba(0, 0, 0, .04);
        margin-bottom: 28px
    }

    .search-box {
        display: flex;
        align-items: center;
        flex: 2 1 280px;
        background: #f1f5f9;
        border-radius: 30px;
        padding: 4px 16px;
        gap: 8px
    }

    .search-box i {
        color: #7b8a9b;
        font-size: 22px
    }

    .search-box input {
        border: none;
        background: transparent;
        padding: 10px 0;
        font-size: 1rem;
        width: 100%;
        outline: none
    }

    .filter-box {
        display: flex;
        align-items: center;
        gap: 10px;
        background: #f1f5f9;
        border-radius: 30px;
        padding: 4px 16px;
        flex: 1 1 200px
    }

    .filter-box label {
        display: flex;
        align-items: center;
        gap: 4px;
        font-size: .95rem;
        font-weight: 500;
        color: #1e2b3c
    }

    .filter-box select {
        border: none;
        background: transparent;
        padding: 10px 6px;
        font-size: .95rem;
        outline: none;
        cursor: pointer;
        color: #1e2b3c;
        font-weight: 500
    }

    .clear-btn {
        display: flex;
        align-items: center;
        gap: 6px;
        background: #fff;
        border: 1px solid #d0dae8;
        border-radius: 30px;
        padding: 8px 18px;
        font-size: .95rem;
        font-weight: 500;
        color: #3e4c5c;
        cursor: pointer;
        transition: all .15s
    }

    .clear-btn:hover {
        background: #e9eef5;
        border-color: #b0bed0
    }

    /* Folder card */
    .folder-card {
        background: #fff;
        border-radius: 18px;
        box-shadow: 0 6px 18px rgba(0, 20, 40, .05);
        overflow: hidden;
        transition: box-shadow .2s, border .2s;
        border: 1px solid #eef3fa;
        margin-bottom: 24px
    }

    .folder-card:hover {
        box-shadow: 0 10px 24px rgba(0, 20, 40, .08)
    }

    .folder-card.nav-highlight {
        border: 2px solid #ff8c42;
        box-shadow: 0 0 0 4px rgba(255, 140, 66, .2), 0 10px 24px rgba(0, 20, 40, .08);
        animation: navPulse 1.2s ease-in-out
    }

    @keyframes navPulse {
        0% {
            box-shadow: 0 0 0 0 rgba(255, 140, 66, .6)
        }

        70% {
            box-shadow: 0 0 0 12px rgba(255, 140, 66, 0)
        }

        100% {
            box-shadow: 0 0 0 4px rgba(255, 140, 66, .2)
        }
    }

    .subfolder-toggle.nav-highlight,
    .report-link.nav-highlight,
    .nested-report-link.nav-highlight {
        background: #fff3e0 !important;
        border-left-color: #ff8c42 !important;
        box-shadow: 0 0 0 2px rgba(255, 140, 66, .3);
        animation: navPulseLight 1.2s ease-in-out
    }

    @keyframes navPulseLight {
        0% {
            background: #ffe0b2
        }

        100% {
            background: #fff3e0
        }
    }

    /* Folder header */
    .folder-header {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 18px 24px;
        background: #fff;
        cursor: pointer;
        user-select: none;
        border-bottom: 1px solid #eef3fa;
        transition: background .15s
    }

    .folder-header:hover {
        background: #f9fcff
    }

    .folder-header .material-icons {
        font-size: 26px;
        color: #2f6b9e
    }

    .folder-header span {
        font-size: 1.15rem;
        font-weight: 550;
        color: #162b3c;
        letter-spacing: -.01em
    }

    .folder-header .chevron {
        margin-left: auto;
        color: #7b8a9b;
        transition: transform .25s;
        font-size: 28px
    }

    .folder-card.collapsed .chevron {
        transform: rotate(-90deg)
    }

    /* Favorite star button */
    .fav-star-btn {
        background: none;
        border: none;
        cursor: pointer;
        padding: 4px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        transition: all .15s;
        color: #c5d3e3;
        flex-shrink: 0
    }

    .fav-star-btn:hover {
        background: #fff8e1;
        color: #ffb347
    }

    .fav-star-btn.favorited {
        color: #ff8c42
    }

    .fav-star-btn .material-icons {
        font-size: 20px;
        color: inherit !important
    }

    .folder-header .fav-star-btn {
        margin-left: 4px
    }

    /* Folder content */
    .folder-content {
        padding: 8px 16px 16px 24px;
        background: #fff
    }

    .folder-card.collapsed .folder-content {
        display: none
    }

    /* Tree list */
    .tree-list {
        list-style: none;
        margin: 0;
        padding: 0
    }

    .tree-list li {
        margin: 2px 0
    }

    .subfolder-toggle {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 10px 12px 10px 8px;
        border-radius: 10px;
        color: #1e3b5a;
        font-weight: 500;
        font-size: 1rem;
        cursor: pointer;
        transition: background .1s
    }

    .subfolder-toggle:hover {
        background: #f2f7ff
    }

    .subfolder-toggle .material-icons {
        font-size: 22px;
        color: #4b7aa8
    }

    .report-link {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 10px 12px 10px 8px;
        border-radius: 10px;
        color: #1e3b5a;
        font-weight: 450;
        text-decoration: none;
        transition: background .1s;
        border-left: 4px solid transparent
    }

    .report-link:hover {
        background: #f2f7ff;
        border-left-color: #2f6b9e;
        text-decoration: none;
        color: #1e3b5a
    }

    .report-link .material-icons {
        font-size: 20px;
        color: #6c8db0
    }

    .folder-card.hidden {
        display: none !important
    }

    /* No results */
    .no-results {
        display: none;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        padding: 60px 20px;
        background: #fff;
        border-radius: 20px;
        color: #6f7d8c;
        font-size: 1.2rem;
        gap: 12px;
        box-shadow: 0 6px 18px rgba(0, 0, 0, .03);
        margin-top: 24px
    }

    .no-results .material-icons {
        font-size: 48px;
        color: #b6c6d8
    }

    .no-results.show {
        display: flex
    }

    /* Responsive */
    @media (max-width:600px) {
        body {
            padding: 16px
        }

        .search-filter-bar {
            border-radius: 24px;
            padding: 10px 16px
        }

        .folder-header {
            padding: 14px 18px
        }

        .folder-header span {
            font-size: 1rem
        }

        .folder-content {
            padding: 4px 10px 12px 18px
        }

        .block-header {
            flex-direction: column;
            align-items: flex-start
        }

        .fav-item .fav-label {
            max-width: 140px
        }
    }

    /* Bootstrap-like row/col helpers */
    .row {
        display: flex;
        flex-wrap: wrap;
        margin-left: -15px;
        margin-right: -15px
    }

    .col-xs-12,
    .col-sm-12,
    .col-md-6,
    .col-lg-6 {
        position: relative;
        min-height: 1px;
        padding-left: 15px;
        padding-right: 15px
    }

    @media (min-width:992px) {
        .col-md-6 {
            float: left;
            width: 50%
        }
    }

    @media (min-width:1200px) {
        .col-lg-6 {
            float: left;
            width: 50%
        }
    }

    .row::after {
        content: "";
        display: table;
        clear: both
    }

    /* Nested subfolders */
    .nested-container {
        margin-left: 36px;
        border-left: 2px solid #e2eaf3;
        padding-left: 8px;
        overflow: hidden
    }

    .nested-toggle {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 8px 12px 8px 8px;
        border-radius: 8px;
        color: #1e3b5a;
        font-weight: 450;
        font-size: .95rem;
        cursor: pointer;
        transition: background .1s
    }

    .nested-toggle:hover {
        background: #f2f7ff
    }

    .nested-toggle .material-icons {
        font-size: 20px;
        color: #5f84aa
    }

    .nested-toggle .chevron-small {
        margin-left: auto;
        color: #8fa6be;
        transition: transform .2s;
        font-size: 20px
    }

    .chevron-small {
        margin-left: auto;
        color: #8fa6be;
        transition: transform .2s;
        font-size: 20px
    }

    .nested-subfolder.collapsed .chevron-small {
        transform: rotate(-90deg)
    }

    .nested-content {
        margin-left: 28px;
        border-left: 2px solid #eef3fa;
        padding-left: 6px
    }

    .nested-subfolder.collapsed .nested-content {
        display: none
    }

    .nested-report-link {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 8px 10px 8px 8px;
        border-radius: 8px;
        color: #1e3b5a;
        font-weight: 400;
        text-decoration: none;
        font-size: .93rem;
        border-left: 3px solid transparent
    }

    .nested-report-link:hover {
        background: #f2f7ff;
        border-left-color: #4b7aa8;
        text-decoration: none;
        color: #1e3b5a
    }

    .nested-report-link .material-icons {
        font-size: 18px;
        color: #7b98b8
    }

    .hidden-by-filter {
        display: none !important
    }

    /* Toast */
    .toast {
        position: fixed;
        bottom: 30px;
        left: 50%;
        transform: translateX(-50%) translateY(100px);
        background: #2e3e50;
        color: #fff;
        padding: 12px 24px;
        border-radius: 30px;
        font-size: .9rem;
        font-weight: 500;
        box-shadow: 0 8px 24px rgba(0, 0, 0, .2);
        opacity: 0;
        transition: all .3s;
        z-index: 9999;
        display: flex;
        align-items: center;
        gap: 8px;
        pointer-events: none
    }

    .toast.show {
        opacity: 1;
        transform: translateX(-50%) translateY(0)
    }

    .toast .material-icons {
        font-size: 20px
    }
</style>

<div class="app-container">
    <!-- Header with favorites toggle -->
    <div class="block-header">
        <h2>REPORT DIRECTORY</h2>
        <button type="button" class="fav-toggle-btn" id="favToggleBtn">
            <i class="material-icons">star</i>
            <span>My Favorites</span>
            <span class="fav-count-badge" id="favCountBadge">0</span>
        </button>
    </div>

    <!-- Favorites panel -->
    <div class="favorites-panel" id="favoritesPanel">
        <div class="favorites-panel-header">
            <i class="material-icons">star</i>
            <span>Saved Shortcuts</span>
            <button type="button" class="fav-clear-all" id="favClearAll">
                <i class="material-icons" style="font-size:16px;">delete_sweep</i>
                Clear All
            </button>
        </div>
        <div class="favorites-panel-body">
            <ul class="fav-list" id="favList"></ul>
            <div class="fav-empty" id="favEmpty">
                <i class="material-icons">star_border</i>
                No favorites yet. Click the ⭐ icon next to any folder or report to save it here.
            </div>
        </div>
    </div>

    <!-- Search & filter bar -->
    <div class="search-filter-bar">
        <div class="search-box">
            <i class="material-icons">search</i>
            <input type="text" id="reportSearch" placeholder="Search reports by name or number..." autocomplete="off">
        </div>
        <div class="filter-box">
            <label for="folderFilter">
                <i class="material-icons" style="font-size:16px;vertical-align:middle;">filter_list</i>
                Filter:
            </label>
            <select id="folderFilter">
                <option value="all">All Folders</option>
                <option value="account">Account</option>
                <option value="credit">Credit</option>
                <option value="monthly">Monthly Closing</option>
            </select>
        </div>
        <button type="button" class="clear-btn" id="clearSearch">
            <i class="material-icons" style="font-size:16px;vertical-align:middle;">clear</i>
            Clear
        </button>
    </div>

    <!-- Two-column layout -->
    <div class="row" id="reportContainer">
        <div class="col-xs-12 col-sm-12 col-md-6 col-lg-6" id="leftColumn"></div>
        <div class="col-xs-12 col-sm-12 col-md-6 col-lg-6" id="rightColumn"></div>
    </div>

    <!-- No results -->
    <div class="no-results" id="noResults">
        <i class="material-icons">search_off</i>
        No reports found matching your search.
    </div>
</div>

<!-- Toast -->
<div class="toast" id="toast">
    <i class="material-icons" id="toastIcon">star</i>
    <span id="toastMessage">Added to favorites</span>
</div>

<script>
    (function() {
        // ============================================================
        // FAVORITES MANAGER
        // ============================================================
        const STORAGE_KEY = 'report_directory_favorites_v1';
        let favorites = [];

        function loadFavorites() {
            try {
                const raw = localStorage.getItem(STORAGE_KEY);
                if (raw) {
                    favorites = JSON.parse(raw);
                    if (!Array.isArray(favorites)) favorites = [];
                }
            } catch (e) {
                favorites = [];
            }
        }

        function saveFavorites() {
            try {
                localStorage.setItem(STORAGE_KEY, JSON.stringify(favorites));
            } catch (e) {}
        }

        function isFavorited(id) {
            return favorites.some(f => f.id === id);
        }

        function addFavorite(fav) {
            if (isFavorited(fav.id)) return false;
            favorites.push(fav);
            saveFavorites();
            renderFavoritesPanel();
            updateFavoriteButtons();
            return true;
        }

        function removeFavorite(id) {
            const before = favorites.length;
            favorites = favorites.filter(f => f.id !== id);
            if (favorites.length !== before) {
                saveFavorites();
                renderFavoritesPanel();
                updateFavoriteButtons();
                return true;
            }
            return false;
        }

        function clearAllFavorites() {
            if (favorites.length === 0) return;
            if (!confirm('Remove all saved favorites?')) return;
            favorites = [];
            saveFavorites();
            renderFavoritesPanel();
            updateFavoriteButtons();
            showToast('All favorites cleared', 'delete_sweep');
        }

        // ----- UI references -----
        const favToggleBtn = document.getElementById('favToggleBtn');
        const favoritesPanel = document.getElementById('favoritesPanel');
        const favList = document.getElementById('favList');
        const favEmpty = document.getElementById('favEmpty');
        const favCountBadge = document.getElementById('favCountBadge');
        const favClearAll = document.getElementById('favClearAll');
        const toast = document.getElementById('toast');
        const toastIcon = document.getElementById('toastIcon');
        const toastMessage = document.getElementById('toastMessage');

        let toastTimer = null;

        function showToast(msg, icon) {
            toastMessage.textContent = msg;
            toastIcon.textContent = icon || 'star';
            toast.classList.add('show');
            if (toastTimer) clearTimeout(toastTimer);
            toastTimer = setTimeout(() => toast.classList.remove('show'), 2200);
        }

        // ============================================================
        // NAVIGATION: click a favorite to open the report / scroll to the folder
        // ============================================================
        function navigateToFavorite(fav) {
            if (fav.type === 'report' && fav.url && fav.url !== '#' && !fav.url.startsWith('javascript')) {
                window.location.href = fav.url;
                return;
            }

            let targetEl = null;
            if (fav.navId) {
                targetEl = document.querySelector(`[data-nav-id="${CSS.escape(fav.navId)}"]`);
            }

            if (!targetEl && fav.type === 'folder') {
                const cards = document.querySelectorAll('.folder-card');
                for (const card of cards) {
                    const headerSpan = card.querySelector('.folder-header span');
                    if (headerSpan && headerSpan.textContent.trim() === fav.label) {
                        targetEl = card.querySelector('.folder-header');
                        break;
                    }
                }
            }

            if (!targetEl) {
                showToast('Could not locate item in directory', 'error_outline');
                return;
            }

            expandAncestors(targetEl);
            favoritesPanel.classList.remove('show');
            favToggleBtn.classList.remove('active');

            setTimeout(() => {
                targetEl.scrollIntoView({
                    behavior: 'smooth',
                    block: 'center'
                });
                const highlightTarget = targetEl.classList.contains('folder-header') ?
                    targetEl.closest('.folder-card') : targetEl;
                highlightTarget.classList.add('nav-highlight');
                setTimeout(() => highlightTarget.classList.remove('nav-highlight'), 2500);
            }, 100);
        }

        function expandAncestors(el) {
            let node = el;
            while (node) {
                if (node.classList && node.classList.contains('folder-card')) node.classList.remove('collapsed');
                if (node.classList && node.classList.contains('nested-subfolder')) node.classList.remove('collapsed');
                node = node.parentElement;
            }
        }

        function renderFavoritesPanel() {
            favList.innerHTML = '';
            if (favorites.length === 0) {
                favEmpty.style.display = 'flex';
                favCountBadge.textContent = '0';
                favCountBadge.style.display = 'none';
                return;
            }
            favEmpty.style.display = 'none';
            favCountBadge.textContent = favorites.length;
            favCountBadge.style.display = 'inline-block';

            favorites.forEach(function(fav) {
                const li = document.createElement('li');
                li.className = 'fav-item';
                li.title = 'Click to go to ' + fav.label;

                li.addEventListener('click', function(e) {
                    if (e.target.closest('.fav-remove')) return;
                    navigateToFavorite(fav);
                });

                const icon = document.createElement('i');
                icon.className = 'material-icons';
                icon.textContent = fav.type === 'folder' ? 'folder' : 'description';

                const label = document.createElement('span');
                label.className = 'fav-label';
                label.textContent = fav.label;

                if (fav.path) {
                    const pathSpan = document.createElement('span');
                    pathSpan.className = 'fav-path';
                    pathSpan.textContent = '› ' + fav.path;
                    label.appendChild(pathSpan);
                }

                const removeBtn = document.createElement('button');
                removeBtn.className = 'fav-remove';
                removeBtn.title = 'Remove from favorites';
                removeBtn.innerHTML = '<i class="material-icons">close</i>';
                removeBtn.addEventListener('click', function(e) {
                    e.stopPropagation();
                    removeFavorite(fav.id);
                    showToast('Removed from favorites', 'star_border');
                });

                li.appendChild(icon);
                li.appendChild(label);
                li.appendChild(removeBtn);
                favList.appendChild(li);
            });
        }

        function updateFavoriteButtons() {
            document.querySelectorAll('.fav-star-btn').forEach(function(btn) {
                const id = btn.dataset.favId;
                if (id) {
                    btn.classList.toggle('favorited', isFavorited(id));
                    const icon = btn.querySelector('.material-icons');
                    if (icon) icon.textContent = isFavorited(id) ? 'star' : 'star_border';
                }
            });
        }

        // ----- Build favorite payloads from DOM elements -----
        function buildFavoriteFromFolderHeader(headerEl) {
            const card = headerEl.closest('.folder-card');
            if (!card) return null;
            const id = 'folder:' + card.dataset.folderId;
            const label = card.dataset.folderName ?
                card.querySelector('.folder-header span').textContent : 'Folder';
            const path = card.dataset.folder || '';
            const navId = card.dataset.folderId;
            return {
                id: id,
                type: 'folder',
                label: label.trim(),
                path: path,
                url: '#',
                navId: navId,
                navTarget: 'folder'
            };
        }

        function collectPathParts(startEl) {
            const parts = [];
            let node = startEl;
            while (node) {
                if (node.classList && node.classList.contains('folder-card')) {
                    parts.unshift(node.dataset.folderId || '');
                    break;
                }
                if (node.classList && node.classList.contains('nested-subfolder')) {
                    const parentToggle = node.querySelector(':scope > .subfolder-toggle .subfolder-name');
                    if (parentToggle) parts.unshift(parentToggle.textContent.trim());
                }
                if (node.classList && node.classList.contains('subfolder-toggle')) {
                    const nameEl = node.querySelector('.subfolder-name');
                    if (nameEl) parts.unshift(nameEl.textContent.trim());
                }
                node = node.parentElement;
            }
            const unique = [];
            parts.forEach(p => {
                if (p && unique[unique.length - 1] !== p) unique.push(p);
            });
            return unique;
        }

        function buildFavoriteFromSubfolderToggle(toggleEl) {
            const nameSpan = toggleEl.querySelector('.subfolder-name');
            if (!nameSpan) return null;
            const label = nameSpan.textContent.trim();
            const uniqueParts = collectPathParts(toggleEl);
            const id = 'subfolder:' + uniqueParts.join('/');

            let navId = toggleEl.dataset.navId;
            if (!navId) {
                navId = 'sub-' + uniqueParts.join('-').replace(/[^a-zA-Z0-9_-]/g, '_');
                toggleEl.dataset.navId = navId;
            }
            return {
                id: id,
                type: 'folder',
                label: label,
                path: uniqueParts.slice(1).join(' › '),
                url: '#',
                navId: navId,
                navTarget: 'subfolder'
            };
        }

        function buildFavoriteFromReportLink(linkEl) {
            const nameSpan = linkEl.querySelector('.report-name');
            if (!nameSpan) return null;
            const label = nameSpan.textContent.trim();
            const href = linkEl.getAttribute('href') || '#';

            // path of ancestor folders (folder card shows its visible name here)
            const parts = [];
            let node = linkEl;
            while (node) {
                if (node.classList && node.classList.contains('folder-card')) {
                    const headerSpan = node.querySelector('.folder-header span');
                    if (headerSpan) parts.unshift(headerSpan.textContent.trim());
                    break;
                }
                if (node.classList && node.classList.contains('nested-subfolder')) {
                    const parentToggle = node.querySelector(':scope > .subfolder-toggle .subfolder-name');
                    if (parentToggle) parts.unshift(parentToggle.textContent.trim());
                }
                if (node.classList && node.classList.contains('subfolder-toggle')) {
                    const nameEl = node.querySelector('.subfolder-name');
                    if (nameEl) parts.unshift(nameEl.textContent.trim());
                }
                node = node.parentElement;
            }
            const uniqueParts = [];
            parts.forEach(p => {
                if (p && uniqueParts[uniqueParts.length - 1] !== p) uniqueParts.push(p);
            });

            const displayPath = uniqueParts.join(' › ');
            const id = 'report:' + uniqueParts.join('/') + '::' + label;

            let navId = linkEl.dataset.navId;
            if (!navId) {
                navId = 'rep-' + uniqueParts.join('-').replace(/[^a-zA-Z0-9_-]/g, '_') + '-' + label.replace(/[^a-zA-Z0-9_-]/g, '_');
                linkEl.dataset.navId = navId;
            }
            return {
                id: id,
                type: 'report',
                label: label,
                path: displayPath,
                url: href,
                navId: navId,
                navTarget: 'report'
            };
        }

        // ----- Attach star buttons -----
        function makeStarBtn(fav, title) {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'fav-star-btn';
            btn.dataset.favId = fav.id;
            btn.title = title;
            btn.innerHTML = '<i class="material-icons">star_border</i>';
            btn.addEventListener('click', function(e) {
                e.stopPropagation();
                e.preventDefault();
                toggleFavorite(fav);
            });
            return btn;
        }

        function attachFavoriteStars() {
            // Folder headers
            document.querySelectorAll('.folder-header').forEach(function(header) {
                if (header.querySelector('.fav-star-btn')) return;
                const fav = buildFavoriteFromFolderHeader(header);
                if (!fav) return;
                const btn = makeStarBtn(fav, 'Save folder to favorites');
                const chevron = header.querySelector('.chevron');
                if (chevron) header.insertBefore(btn, chevron);
                else header.appendChild(btn);
            });

            // Subfolder toggles
            document.querySelectorAll('.subfolder-toggle').forEach(function(toggle) {
                if (toggle.querySelector('.fav-star-btn')) return;
                const fav = buildFavoriteFromSubfolderToggle(toggle);
                if (!fav) return;
                toggle.appendChild(makeStarBtn(fav, 'Save subfolder to favorites'));
            });

            // Report links
            document.querySelectorAll('.report-link, .nested-report-link').forEach(function(link) {
                if (link.querySelector('.fav-star-btn')) return;
                const fav = buildFavoriteFromReportLink(link);
                if (!fav) return;
                const btn = makeStarBtn(fav, 'Save report to favorites');
                btn.style.marginLeft = 'auto';
                link.appendChild(btn);
            });

            updateFavoriteButtons();
        }

        function toggleFavorite(fav) {
            if (isFavorited(fav.id)) {
                removeFavorite(fav.id);
                showToast('Removed from favorites', 'star_border');
            } else {
                addFavorite(fav);
                showToast('Added to favorites', 'star');
            }
        }

        // ============================================================
        // DIRECTORY DATA
        // ============================================================
        const directoryData = [
            // ---------- LEFT COLUMN ----------
            {
                id: 'folder-account-01',
                folderName: '01-Operational Report',
                dataFolder: 'account',
                column: 'left',
                items: [{
                        type: 'subfolder',
                        name: '1.Account',
                        children: [
                            // >>> General_Journal opens index.php?page=generl_journal (pages/generl_journal.php)
                            {
                                type: 'subfolder',
                                name: '22-General Journal',
                                children: [{
                                    type: 'report',
                                    name: 'General Journal',
                                    page: 'general_journal_view',
                                    reportKey: 'general_journal_view'
                                }]
                            },
                            {
                                type: 'subfolder',
                                name: '23_GL Statement',
                                children: [{
                                    type: 'report',
                                    name: 'Gl Statement',
                                    page: 'gl_statement_view',
                                    reportKey: 'gl_statement_view'
                                }]
                            },
                            {
                                type: 'subfolder',
                                name: '24-Trial Balance',
                                children: [{
                                    type: 'report',
                                    name: '10-Branch Trial Balance',
                                    page: 'trial_balance_view',
                                    reportKey: 'trial_balance_view'
                                }]
                            },
                            {
                                type: 'subfolder',
                                name: '25-Profit and Loss Standard',
                                children: [{
                                    type: 'report',
                                    name: 'PROFIT AND LOSS STANDARD',
                                    reportKey: 'monthly_retention'
                                }]
                            },
                            {
                                type: 'subfolder',
                                name: '26-Balance Sheet Standard',
                                children: [{
                                    type: 'report',
                                    name: 'BALANCE SHEET STANDARD',
                                    reportKey: 'monthly_retention'
                                }]
                            },
                            {
                                type: 'subfolder',
                                name: '27-TB_Movement',
                                children: [{
                                    type: 'report',
                                    name: '03-TRIAL BALANCE DETAIL',
                                    reportKey: 'monthly_retention'
                                }]
                            },
                            {
                                type: 'subfolder',
                                name: '28.GL_With_Beginning',
                                children: [{
                                    type: 'report',
                                    name: 'General Ledger',
                                    reportKey: 'monthly_retention'
                                }]
                            },
                            {
                                type: 'subfolder',
                                name: '29.Inter Branch',
                                children: [{
                                        type: 'report',
                                        name: 'Fund Management Report',
                                        reportKey: 'monthly_retention'
                                    },
                                    {
                                        type: 'report',
                                        name: 'Monthly Interest Fund Charge',
                                        reportKey: 'monthly_retention'
                                    },
                                    {
                                        type: 'report',
                                        name: 'Inter Branch ',
                                        reportKey: 'monthly_retention'
                                    }
                                ]
                            }
                        ]
                    },
                    {
                        type: 'subfolder',
                        name: '2.Credit',
                        children: [{
                                type: 'subfolder',
                                name: '01-Loan Repayment',
                                children: [{
                                        type: 'report',
                                        name: 'Loan Paid & Unpaid',
                                        page: 'loan_paid_unpaid_view',
                                        reportKey: 'loan_paid_unpaid_view'
                                    },
                                    {
                                        type: 'report',
                                        name: 'Loan repayment Detail by Branch',
                                        page: 'loanrepayment_detail_by_branch_view',
                                        reportKey: 'loanrepayment_detail_by_branch_view'
                                    },
                                    {
                                        type: 'report',
                                        name: 'Loan repayment Detail by Credit Officer',
                                        // MUST match the filename in your screenshot exactly:
                                        page: 'loanrepayment_detail_by_credit_officer_view',
                                        reportKey: 'loanrepayment_detail_by_credit_officer_view'
                                    }, {
                                        type: 'report',
                                        name: 'Loan repayment Summary by CO',
                                        page: 'loanrepayment_summary_by_co_view',
                                        reportKey: 'loanrepayment_summary_by_co_view'
                                    }
                                ]

                            },
                            {
                                type: 'subfolder',
                                name: '02-PAR',
                                children: [{
                                        type: 'report',
                                        name: '1.PAR'
                                    },
                                    {
                                        type: 'report',
                                        name: 'Credit Officers Information'
                                    },
                                    {
                                        type: 'report',
                                        name: 'Incentive Report'
                                    }
                                ]
                            },
                            {
                                type: 'subfolder',
                                name: '03-Outstanding',
                                children: [{
                                        type: 'report',
                                        name: 'Loan Payoff Report'
                                    },
                                    {
                                        type: 'report',
                                        name: 'Loan Payoff byYear_2026'
                                    },
                                    {
                                        type: 'report',
                                        name: 'PayOff'
                                    },
                                    {
                                        type: 'report',
                                        name: 'Loan Close DoneBy'
                                    },
                                    {
                                        type: 'report',
                                        name: 'Loan List'
                                    },
                                    {
                                        type: 'report',
                                        name: 'OUTSTANDING LOAN BY CO'
                                    },
                                    {
                                        type: 'report',
                                        name: 'OUTSTANDING LOAN BY CO SUMMARY'
                                    },
                                    {
                                        type: 'report',
                                        name: 'OUTSTANDING LOAN HQ'
                                    },
                                    {
                                        type: 'report',
                                        name: 'OUTSTANDING LOAN By RefNO'
                                    },
                                    {
                                        type: 'report',
                                        name: 'Staff Loan Payoff'
                                    },
                                    {
                                        type: 'report',
                                        name: 'Loan Payoff Report '
                                    },
                                    {
                                        type: 'report',
                                        name: 'Loan_Provision '
                                    }
                                ]
                            },
                            {
                                type: 'subfolder',
                                name: '04-Disbursement',
                                children: [{
                                        type: 'report',
                                        name: 'Customer Info Details Verified after DB'
                                    },
                                    {
                                        type: 'report',
                                        name: 'Disbursement for Restructure'
                                    },
                                    {
                                        type: 'report',
                                        name: 'Loan Disburse By CO'
                                    }
                                ]
                            },
                            {
                                type: 'subfolder',
                                name: '05-Cash_MGT',
                                children: [{
                                        type: 'report',
                                        name: 'Cash_MGT'
                                    },
                                    {
                                        type: 'report',
                                        name: 'Income Audit'
                                    }
                                ]
                            },
                            {
                                type: 'subfolder',
                                name: '06-Customer Arrear',
                                children: [{
                                        type: 'report',
                                        name: 'Customer Arrear By RefNo'
                                    },
                                    {
                                        type: 'report',
                                        name: 'Customer Arrear Detail'
                                    },
                                    {
                                        type: 'report',
                                        name: '1-Customer and Amt Arrear by Aging Report'
                                    }
                                ]
                            },
                            {
                                type: 'subfolder',
                                name: '07-Schedule_New',
                                children: [{
                                        type: 'report',
                                        name: 'Customer Disbursement Schedule'
                                    },
                                    {
                                        type: 'report',
                                        name: 'schedules Repayment Detail'
                                    },
                                    {
                                        type: 'report',
                                        name: '2.Repayment and Liquid Statement'
                                    }
                                ]
                            },
                            {
                                type: 'subfolder',
                                name: '08-AIR-Daily',
                                children: [{
                                        type: 'report',
                                        name: 'AIR Balance'
                                    },
                                    {
                                        type: 'report',
                                        name: 'AIR-Daily'
                                    },
                                    {
                                        type: 'report',
                                        name: 'AIR-Daily-By-Branch'
                                    }
                                ]
                            },
                            {
                                type: 'subfolder',
                                name: '09-Penalty',
                                children: [{
                                    type: 'report',
                                    name: 'Penalty'
                                }]
                            },
                            {
                                type: 'subfolder',
                                name: '10-Daily-Income',
                                children: [{
                                        type: 'report',
                                        name: 'CUSTOMER TRANSACTION REPORT'
                                    },
                                    {
                                        type: 'report',
                                        name: 'DAILY INCOME SUMMARY'
                                    },
                                    {
                                        type: 'report',
                                        name: 'DAILY INCOME DETAIL'
                                    }
                                ]
                            },
                            {
                                type: 'subfolder',
                                name: '11-Interest_Inspectoin',
                                children: [{
                                    type: 'report',
                                    name: 'Inspectoin'
                                }]
                            },
                            {
                                type: 'subfolder',
                                name: '16-Liquid',
                                children: [{
                                        type: 'report',
                                        name: 'Liquid Customer Transaction Detail'
                                    },
                                    {
                                        type: 'report',
                                        name: '1.Customer Deposit Balance'
                                    },
                                    {
                                        type: 'report',
                                        name: '1.Repayment Upload V1'
                                    }
                                ]
                            },
                            {
                                type: 'subfolder',
                                name: '17-Repayment_Upload',
                                children: [{
                                        type: 'report',
                                        name: '1. Repayment Upload Report'
                                    },
                                    {
                                        type: 'report',
                                        name: '2.Account Upload'
                                    }
                                ]
                            },
                            {
                                type: 'subfolder',
                                name: '18-Loans Arrear Listing',
                                children: [{
                                        type: 'report',
                                        name: '16-Loan_Provision'
                                    },
                                    {
                                        type: 'report',
                                        name: 'Loans Arrear Listing'
                                    },
                                    {
                                        type: 'report',
                                        name: 'Provision By Loan Ref No'
                                    }
                                ]
                            },
                            {
                                type: 'subfolder',
                                name: '19-Loan_Maturity',
                                children: [{
                                        type: 'report',
                                        name: 'LoanMaturity'
                                    },
                                    {
                                        type: 'report',
                                        name: 'Report of client at Maturity Date'
                                    }
                                ]
                            },
                            {
                                type: 'subfolder',
                                name: '20-Loan by Dealer report',
                                children: [{
                                        type: 'report',
                                        name: '1.Transfer to Dealer Report'
                                    },
                                    {
                                        type: 'report',
                                        name: '2.Listing of Dealer Loan report'
                                    },
                                    {
                                        type: 'report',
                                        name: '4.Summary of Dealer Loan by period'
                                    }
                                ]
                            },
                            {
                                type: 'subfolder',
                                name: '28-Collateral',
                                children: [{
                                        type: 'report',
                                        name: '2-Collateral Listing Closed'
                                    },
                                    {
                                        type: 'report',
                                        name: '2.1-Collateral List'
                                    },
                                    {
                                        type: 'report',
                                        name: '3.Collateral List by category'
                                    }
                                ]
                            },
                            {
                                type: 'subfolder',
                                name: '30-Payoff',
                                children: [{
                                    type: 'report',
                                    name: 'Loan Payoff by Loan Ref'
                                }]
                            },
                            {
                                type: 'subfolder',
                                name: '34-Waived Report',
                                children: [{
                                        type: 'report',
                                        name: 'Customer Waived Report'
                                    },
                                    {
                                        type: 'report',
                                        name: 'Test Customer Waived Report'
                                    }
                                ]
                            }
                        ]
                    },
                    {
                        type: 'subfolder',
                        name: '3.Monthly closing'
                    }
                ]
            },
            {
                id: 'folder-nbc',
                folderName: '02-NBC_Report',
                dataFolder: 'monthly',
                column: 'left',
                items: [{
                        type: 'subfolder',
                        name: '0-CUSTOMER_TRANSACTION_REPORT'
                    },
                    {
                        type: 'subfolder',
                        name: '02-Financial Statement'
                    },
                    {
                        type: 'subfolder',
                        name: '17-Loans_Breakdown_By_Category'
                    },
                    {
                        type: 'subfolder',
                        name: '19-Weighted Average'
                    },
                    {
                        type: 'subfolder',
                        name: '20-NIX-Conver-to-USD'
                    },
                    {
                        type: 'subfolder',
                        name: '21-NIF_Convert-To-USD'
                    },
                    {
                        type: 'subfolder',
                        name: '28-NBC Trail Balance'
                    },
                    {
                        type: 'subfolder',
                        name: 'A.16-Loan_Provision'
                    },
                    {
                        type: 'subfolder',
                        name: 'B.16-Loan_Impairment'
                    },
                    {
                        type: 'subfolder',
                        name: 'C.16-Loan_Provision_Old classs'
                    },
                    {
                        type: 'subfolder',
                        name: 'SDD Report'
                    },
                    // {
                    //     type: 'report',
                    //     name: '7-Loan mature less than 1M',
                    //     reportKey: 'disbursement_over_the_month'
                    // },
                    // {
                    //     type: 'report',
                    //     name: '12-13-14-15_NBC_Loan_List',
                    //     reportKey: 'disbursement_over_the_month'
                    // }
                ]
            },
            {
                id: 'folder-cifrs-04-left',
                folderName: '04-CIFRS',
                dataFolder: 'monthly',
                column: 'left',
                items: [{
                        type: 'subfolder',
                        name: '1.Loan List for Amortised Fee'
                    },
                    {
                        type: 'subfolder',
                        name: '2.CIFRS Loan Impairment_V2'
                    }
                ]
            },

            // ---------- RIGHT COLUMN ----------
            {
                id: 'folder-fixed-03',
                folderName: '03-Fixed_Assets_Report',
                dataFolder: 'credit',
                column: 'right',
                items: [{
                        type: 'subfolder',
                        name: '1-Fixed_Asset_Information'
                    },
                    {
                        type: 'subfolder',
                        name: '2-Fixed_Asset_Depreciation'
                    },
                    {
                        type: 'subfolder',
                        name: '3-FA_Catagory_Details'
                    },
                    {
                        type: 'subfolder',
                        name: '4-FA_Retired'
                    },
                    {
                        type: 'subfolder',
                        name: '5-Fixed Asset Summary'
                    },
                    {
                        type: 'subfolder',
                        name: '6-YCP-Accessory'
                    }
                ]
            },
            {
                id: 'folder-loan-disb',
                folderName: '3. Loan Disbursement',
                dataFolder: 'credit',
                column: 'right',
                items: [{
                    type: 'report',
                    name: '1.Disbursement over the Month',
                    reportKey: 'disbursement_over_the_month'
                }]
            },
            {
                id: 'folder-monthly-tax',
                folderName: '05-Monthly Tax',
                dataFolder: 'monthly',
                column: 'right',
                items: [{
                        type: 'report',
                        name: '1.Sale Finance Report'
                    },
                    {
                        type: 'report',
                        name: '2.Purchase Finance Report'
                    },
                    {
                        type: 'report',
                        name: '3.E-Filing-Withholding'
                    }
                ]
            },
            {
                id: 'folder-mgt-report',
                folderName: '06-MGT Report',
                dataFolder: 'monthly',
                column: 'right',
                items: [{
                        type: 'report',
                        name: '1.Disbursement over the Month',
                        page: 'disbursement_over_the_month',
                        reportKey: 'disbursement_over_the_month'
                    },
                    {
                        type: 'report',
                        name: '2.Loan quality by branch'
                    },
                    {
                        type: 'report',
                        name: '3.Disbursement by threshold'
                    },
                    {
                        type: 'report',
                        name: '4.Nb of client in each area'
                    },
                    {
                        type: 'report',
                        name: '5.Paidoff by threshold'
                    },
                    {
                        type: 'report',
                        name: '6.PAR by branch in percentage'
                    },
                    {
                        type: 'report',
                        name: '7.Loan Paidoff over the Month'
                    },
                    {
                        type: 'report',
                        name: '8.Loan Classification report'
                    }
                ]
            }
        ];

        // ============================================================
        // REPORT LINK DEFAULTS  (query-string values added to specific reports)
        // ============================================================
        const today = new Date().toISOString().slice(0, 10);
        const REPORT_DEFAULTS = {
            general_journal: {
                start_date: today,
                end_date: today,
                currency: 'USD'
            }
        };

        // ============================================================
        // RENDER DIRECTORY
        // ============================================================
        const leftCol = document.getElementById('leftColumn');
        const rightCol = document.getElementById('rightColumn');
        const noResultsDiv = document.getElementById('noResults');
        const searchInput = document.getElementById('reportSearch');
        const folderFilter = document.getElementById('folderFilter');
        const clearBtn = document.getElementById('clearSearch');

        let navCounter = 0;

        function renderItems(items, parentList, depth = 0) {
            items.forEach(function(item) {
                const li = document.createElement('li');

                if (item.type === 'subfolder') {
                    const subContainer = document.createElement('div');
                    subContainer.className = 'nested-subfolder';

                    const toggle = document.createElement('div');
                    toggle.className = 'subfolder-toggle';
                    toggle.dataset.navId = 'sub-' + (++navCounter) + '-' + item.name.replace(/[^a-zA-Z0-9_-]/g, '_');
                    toggle.innerHTML = `
          <i class="material-icons">folder_open</i>
          <span class="subfolder-name">${item.name}</span>
          <i class="material-icons chevron-small">expand_more</i>
        `;

                    const hasChildren = item.children && item.children.length > 0;
                    let childrenContainer = null;

                    if (hasChildren) {
                        childrenContainer = document.createElement('div');
                        childrenContainer.className = 'nested-content';
                        const childUl = document.createElement('ul');
                        childUl.className = 'tree-list';
                        renderItems(item.children, childUl, depth + 1);
                        childrenContainer.appendChild(childUl);
                    }

                    toggle.addEventListener('click', function(e) {
                        e.stopPropagation();
                        if (hasChildren) subContainer.classList.toggle('collapsed');
                    });

                    subContainer.classList.add('collapsed');
                    subContainer.appendChild(toggle);
                    if (childrenContainer) subContainer.appendChild(childrenContainer);

                    if (depth > 0) {
                        const wrapper = document.createElement('div');
                        wrapper.className = 'nested-container';
                        wrapper.appendChild(subContainer);
                        li.appendChild(wrapper);
                    } else {
                        li.appendChild(subContainer);
                    }

                } else if (item.type === 'report') {
                    const link = document.createElement('a');
                    link.dataset.navId = 'rep-' + (++navCounter) + '-' + item.name.replace(/[^a-zA-Z0-9_-]/g, '_');

                    // Build the report URL (adds default filters for reports listed in REPORT_DEFAULTS)
                    const params = new URLSearchParams(Object.assign({
                            page: item.page || 'report_view',
                            report: item.reportKey || '#'
                        },
                        REPORT_DEFAULTS[item.reportKey] || {}
                    ));
                    link.href = 'index.php?' + params.toString();

                    link.className = 'report-link';
                    link.innerHTML = `
          <i class="material-icons">description</i>
          <span class="report-name">${item.name}</span>
        `;
                    link.dataset.reportName = item.name.toLowerCase();

                    if (depth > 0) {
                        link.classList.remove('report-link');
                        link.classList.add('nested-report-link');
                        const wrapper = document.createElement('div');
                        wrapper.className = 'nested-container';
                        wrapper.appendChild(link);
                        li.appendChild(wrapper);
                    } else {
                        li.appendChild(link);
                    }
                }

                parentList.appendChild(li);
            });
        }

        function createFolderCard(folder) {
            const card = document.createElement('div');
            card.className = 'folder-card collapsed';
            card.dataset.folder = folder.dataFolder;
            card.dataset.folderId = folder.id;
            card.dataset.folderName = folder.folderName.toLowerCase();

            const header = document.createElement('div');
            header.className = 'folder-header';
            header.innerHTML = `
      <i class="material-icons">folder_open</i>
      <span>${folder.folderName}</span>
      <i class="material-icons chevron">expand_more</i>
    `;
            header.addEventListener('click', function(e) {
                e.stopPropagation();
                card.classList.toggle('collapsed');
            });
            card.appendChild(header);

            const contentDiv = document.createElement('div');
            contentDiv.className = 'folder-content';
            const ul = document.createElement('ul');
            ul.className = 'tree-list';
            renderItems(folder.items, ul, 0);
            contentDiv.appendChild(ul);
            card.appendChild(contentDiv);
            return card;
        }

        leftCol.innerHTML = '';
        rightCol.innerHTML = '';

        directoryData.forEach(function(folder) {
            const card = createFolderCard(folder);
            (folder.column === 'left' ? leftCol : rightCol).appendChild(card);
        });

        const allFolderCards = Array.from(document.querySelectorAll('.folder-card'));

        // ============================================================
        // FILTER + SEARCH
        // ============================================================
        function applyFilterAndSearch() {
            const searchTerm = searchInput.value.trim().toLowerCase();
            const filterValue = folderFilter.value;
            let anyVisible = false;

            allFolderCards.forEach(function(card) {
                const matchesFilter = filterValue === 'all' || card.dataset.folder === filterValue;

                let matchesSearch = true;
                if (searchTerm !== '') {
                    const texts = [card.dataset.folderName || ''];

                    card.querySelectorAll('.report-link, .nested-report-link').forEach(function(link) {
                        texts.push(link.dataset.reportName || link.querySelector('.report-name')?.textContent.toLowerCase() || '');
                    });

                    card.querySelectorAll('.subfolder-toggle').forEach(function(sub) {
                        const nameSpan = sub.querySelector('.subfolder-name');
                        if (nameSpan) texts.push(nameSpan.textContent.toLowerCase());
                    });

                    matchesSearch = texts.some(t => t.indexOf(searchTerm) !== -1);
                }

                const visible = matchesFilter && matchesSearch;
                card.classList.toggle('hidden', !visible);
                if (visible) anyVisible = true;
            });

            noResultsDiv.classList.toggle('show', !anyVisible);
        }
        // ============================================================
        // OPEN FOLDER FROM ?path=A|B|C  (used by the report path links)
        // ============================================================
        function openPathFromUrl() {
            const raw = new URLSearchParams(window.location.search).get('path');
            if (!raw) return;
            const parts = raw.split('|').map(function(s) {
                return s.trim();
            }).filter(Boolean);
            if (!parts.length) return;

            const card = allFolderCards.find(function(c) {
                return c.querySelector('.folder-header span').textContent.trim() === parts[0];
            });
            if (!card) return;

            card.classList.remove('collapsed');
            let scope = card;
            let target = card;

            for (let i = 1; i < parts.length; i++) {
                const toggle = Array.from(scope.querySelectorAll('.subfolder-toggle')).find(function(t) {
                    return t.querySelector('.subfolder-name').textContent.trim() === parts[i];
                });
                if (toggle) {
                    const sub = toggle.closest('.nested-subfolder');
                    sub.classList.remove('collapsed');
                    scope = sub;
                    target = toggle;
                    continue;
                }
                const rep = Array.from(scope.querySelectorAll('.report-name')).find(function(r) {
                    return r.textContent.trim() === parts[i];
                });
                if (rep) target = rep.closest('a');
                break;
            }

            setTimeout(function() {
                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'center'
                });
                const hl = target.classList.contains('folder-card') ? target : target;
                hl.classList.add('nav-highlight');
                setTimeout(function() {
                    hl.classList.remove('nav-highlight');
                }, 2500);
            }, 150);
        }
        searchInput.addEventListener('input', applyFilterAndSearch);
        folderFilter.addEventListener('change', applyFilterAndSearch);
        clearBtn.addEventListener('click', function() {
            searchInput.value = '';
            folderFilter.value = 'all';
            applyFilterAndSearch();
        });

        // ============================================================
        // INIT
        // ============================================================
        loadFavorites();
        renderFavoritesPanel();
        attachFavoriteStars();
        applyFilterAndSearch();
        openPathFromUrl(); // <-- add this line

        favToggleBtn.addEventListener('click', function() {
            const isOpen = favoritesPanel.classList.toggle('show');
            favToggleBtn.classList.toggle('active', isOpen);
        });

        favClearAll.addEventListener('click', clearAllFavorites);
    })();
</script>