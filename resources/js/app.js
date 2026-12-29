const storageKeys = {
    bookmarks: 'greenlife-bookmarks-v1',
    history: 'greenlife-reading-history-v1',
    fontSize: 'greenlife-reader-font-size-v1',
};
const bookmarksUpdatedEvent = 'greenlife:bookmarks-updated';
const announceBookmarksUpdated = () => window.dispatchEvent(new CustomEvent(bookmarksUpdatedEvent));

const readStorage = (key, fallback = []) => {
    try {
        const value = JSON.parse(localStorage.getItem(key) ?? JSON.stringify(fallback));
        return Array.isArray(fallback) && !Array.isArray(value) ? fallback : value;
    } catch {
        return fallback;
    }
};

const writeStorage = (key, value) => {
    try {
        localStorage.setItem(key, JSON.stringify(value));
        return true;
    } catch {
        return false;
    }
};

const safeArticleUrl = (value) => {
    try {
        const url = new URL(value, window.location.origin);
        if (!['http:', 'https:'].includes(url.protocol)) {
            return '/';
        }
        return `${url.pathname}${url.search}${url.hash}`;
    } catch {
        return '/';
    }
};

const appendHistory = (record) => {
    const history = readStorage(storageKeys.history).filter((item) => item.id !== record.id);
    history.unshift(record);
    writeStorage(storageKeys.history, history.slice(0, 20));
};

const article = document.getElementById('article');
const articleBody = document.getElementById('article-content');

if (article && articleBody) {
    const articleId = String(article.dataset.articleId);
    const articleTitle = article.dataset.articleTitle;
    const articleUrl = article.dataset.articleUrl;
    const progressFill = document.getElementById('reading-progress-fill');
    const bookmarkButton = document.getElementById('bookmark-toggle');
    const previousHistory = readStorage(storageKeys.history).find((item) => item.id === articleId);
    const priorHistory = window.location.hash === '#devam-et' ? previousHistory : undefined;
    let currentProgress = priorHistory?.progress ?? 0;
    let lastHistorySave = 0;

    const savedBookmarks = () => readStorage(storageKeys.bookmarks);
    const refreshBookmarkButton = () => {
        const saved = savedBookmarks().some((item) => item.id === articleId);
        bookmarkButton?.setAttribute('aria-pressed', String(saved));
        if (bookmarkButton) {
            const label = bookmarkButton.querySelector('[data-bookmark-label]');
            if (label) {
                label.textContent = saved ? 'Okuma listemde' : 'Okuma listeme ekle';
            }
        }
    };

    refreshBookmarkButton();
    if (!priorHistory) {
        appendHistory({ id: articleId, title: articleTitle, url: articleUrl, progress: 0, updatedAt: Date.now() });
    }

    bookmarkButton?.addEventListener('click', () => {
        const bookmarks = savedBookmarks();
        const alreadySaved = bookmarks.some((item) => item.id === articleId);
        const updated = alreadySaved
            ? bookmarks.filter((item) => item.id !== articleId)
            : [{ id: articleId, title: articleTitle, url: articleUrl, savedAt: Date.now() }, ...bookmarks];
        writeStorage(storageKeys.bookmarks, updated.slice(0, 50));
        refreshBookmarkButton();
        announceBookmarksUpdated();
    });

    const updateProgress = () => {
        const bounds = articleBody.getBoundingClientRect();
        const total = articleBody.offsetHeight - window.innerHeight * 0.45;
        const passed = window.scrollY + window.innerHeight * 0.55 - (window.scrollY + bounds.top);
        currentProgress = total > 0 ? Math.max(0, Math.min(100, Math.round((passed / total) * 100))) : 100;
        if (progressFill) {
            progressFill.style.width = `${currentProgress}%`;
            progressFill.parentElement.setAttribute('aria-valuenow', String(currentProgress));
        }
        if (Date.now() - lastHistorySave >= 600) {
            appendHistory({ id: articleId, title: articleTitle, url: articleUrl, progress: currentProgress, updatedAt: Date.now() });
            lastHistorySave = Date.now();
        }
    };

    window.addEventListener('scroll', updateProgress, { passive: true });
    window.addEventListener('resize', updateProgress);
    window.addEventListener('pagehide', () => {
        appendHistory({ id: articleId, title: articleTitle, url: articleUrl, progress: currentProgress, updatedAt: Date.now() });
    });
    if (progressFill) {
        progressFill.style.width = `${currentProgress}%`;
        progressFill.parentElement.setAttribute('aria-valuenow', String(currentProgress));
    }
    if (window.location.hash === '#devam-et' && currentProgress > 0) {
        window.requestAnimationFrame(() => {
            const contentTop = articleBody.getBoundingClientRect().top + window.scrollY;
            window.scrollTo({ top: contentTop + articleBody.offsetHeight * currentProgress / 100, behavior: 'auto' });
        });
    }

    const modeButton = document.getElementById('reading-mode-toggle');
    modeButton?.addEventListener('click', () => {
        const enabled = document.body.classList.toggle('reading-mode');
        modeButton.setAttribute('aria-pressed', String(enabled));
        modeButton.innerHTML = enabled ? '× <span>Okuma modundan çık</span>' : '◧ <span>Okuma modu</span>';
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && document.body.classList.contains('reading-mode')) {
            document.body.classList.remove('reading-mode');
            modeButton?.setAttribute('aria-pressed', 'false');
            if (modeButton) {
                modeButton.innerHTML = '◧ <span>Okuma modu</span>';
            }
        }
    });

    let storedFontSize = 17;
    try {
        storedFontSize = Number(localStorage.getItem(storageKeys.fontSize)) || 17;
    } catch {
        storedFontSize = 17;
    }
    let fontSize = Math.max(15, Math.min(25, storedFontSize));
    articleBody.style.setProperty('--reader-size', `${fontSize}px`);
    document.querySelectorAll('[data-font-step]').forEach((button) => {
        button.addEventListener('click', () => {
            fontSize = Math.max(15, Math.min(25, fontSize + Number(button.dataset.fontStep) * 2));
            articleBody.style.setProperty('--reader-size', `${fontSize}px`);
            try {
                localStorage.setItem(storageKeys.fontSize, String(fontSize));
            } catch {
                window.alert('Yazı boyutu yalnızca bu sayfa açıkken değiştirilebilir.');
            }
        });
    });

    document.getElementById('print-article')?.addEventListener('click', () => window.print());

    const listenButton = document.getElementById('listen-article');
    let isSpeaking = false;
    let stopRequested = false;
    listenButton?.addEventListener('click', () => {
        if (!('speechSynthesis' in window) || !('SpeechSynthesisUtterance' in window)) {
            window.alert('Bu tarayıcı sesli okumayı desteklemiyor. Yazıyı ekrandan okuyabilir veya yazdırabilirsiniz.');
            return;
        }

        if (isSpeaking) {
            stopRequested = true;
            window.speechSynthesis.cancel();
            isSpeaking = false;
            listenButton.textContent = '▶ Yazıyı dinle';
            return;
        }

        const voices = window.speechSynthesis.getVoices();
        const turkishVoice = voices.find((voice) => voice.lang.toLowerCase().startsWith('tr'));
        const text = [...articleBody.querySelectorAll('p')].map((paragraph) => paragraph.textContent.trim()).join('\n');
        const chunks = text.match(/[\s\S]{1,1800}/gu) ?? [text];
        window.speechSynthesis.cancel();
        stopRequested = false;
        isSpeaking = true;
        listenButton.textContent = '■ Dinlemeyi durdur';

        chunks.forEach((chunk, index) => {
            const utterance = new SpeechSynthesisUtterance(chunk);
            utterance.lang = turkishVoice?.lang || 'tr-TR';
            if (turkishVoice) {
                utterance.voice = turkishVoice;
            }
            utterance.rate = 0.96;
            if (index === chunks.length - 1) {
                utterance.onend = () => {
                    if (stopRequested) {
                        return;
                    }
                    isSpeaking = false;
                    listenButton.textContent = '▶ Yazıyı yeniden dinle';
                };
                utterance.onerror = () => {
                    if (stopRequested) {
                        return;
                    }
                    isSpeaking = false;
                    listenButton.textContent = '▶ Yeniden dene';
                    window.alert('Sesli okuma başlatılamadı. Tarayıcının ses ayarlarını kontrol edip yeniden deneyebilirsin.');
                };
            }
            window.speechSynthesis.speak(utterance);
        });
    });

    const shareCount = document.getElementById('share-count');
    const countShare = async () => {
        const token = document.querySelector('meta[name="csrf-token"]')?.content;
        if (!token || !article.dataset.shareUrl) {
            return;
        }
        try {
            const response = await fetch(article.dataset.shareUrl, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': token, Accept: 'application/json' },
            });
            if (response.ok) {
                const result = await response.json();
                if (shareCount) {
                    shareCount.textContent = result.shares;
                }
            }
        } catch {
            // Sharing remains available when the counter endpoint is offline.
        }
    };

    document.querySelectorAll('[data-share-kind]').forEach((button) => {
        button.addEventListener('click', async () => {
            const kind = button.dataset.shareKind;
            const shareText = `${articleTitle} — GreenLife`;
            const encodedUrl = encodeURIComponent(articleUrl);
            const encodedText = encodeURIComponent(shareText);
            if (kind === 'x') {
                window.open(`https://twitter.com/intent/tweet?text=${encodedText}&url=${encodedUrl}`, '_blank', 'noopener,noreferrer');
                await countShare();
            } else if (kind === 'whatsapp') {
                window.open(`https://wa.me/?text=${encodeURIComponent(`${shareText} ${articleUrl}`)}`, '_blank', 'noopener,noreferrer');
                await countShare();
            } else if (kind === 'copy') {
                try {
                    await navigator.clipboard.writeText(articleUrl);
                } catch {
                    const helper = document.createElement('textarea');
                    helper.value = articleUrl;
                    helper.setAttribute('readonly', '');
                    helper.style.position = 'fixed';
                    helper.style.opacity = '0';
                    document.body.append(helper);
                    helper.select();
                    document.execCommand('copy');
                    helper.remove();
                }
                button.querySelector('span').textContent = 'Bağlantı kopyalandı';
                await countShare();
            }
        });
    });
}

const personalReading = document.getElementById('personal-reading');
if (personalReading) {
    const history = readStorage(storageKeys.history);
    const bookmarks = readStorage(storageKeys.bookmarks);
    const resumeContainer = document.getElementById('resume-reading');
    const historyContainer = document.getElementById('reading-history-list');
    const savedContainer = document.getElementById('saved-reading');
    const unfinished = history.find((item) => item.progress > 0 && item.progress < 100);

    if (unfinished && resumeContainer) {
        const card = document.createElement('a');
        card.className = 'resume-card';
        card.href = `${safeArticleUrl(unfinished.url).split('#')[0]}#devam-et`;
        const copy = document.createElement('span');
        copy.className = 'resume-copy';
        const label = document.createElement('small');
        label.textContent = 'KALDIĞIN YERDEN DEVAM ET';
        const title = document.createElement('b');
        title.textContent = unfinished.title;
        const progress = document.createElement('span');
        progress.className = 'resume-meter';
        const fill = document.createElement('i');
        fill.style.width = `${unfinished.progress}%`;
        progress.append(fill);
        copy.append(label, title, progress);
        const percent = document.createElement('strong');
        percent.textContent = `%${unfinished.progress} →`;
        card.append(copy, percent);
        resumeContainer.append(card);
    }

    if (history.length > 0 && historyContainer) {
        const heading = document.createElement('h3');
        heading.textContent = 'Okuma geçmişim';
        const list = document.createElement('div');
        list.className = 'history-reading-list';
        history.slice(0, 5).forEach((item) => {
            const row = document.createElement('a');
            row.className = 'history-reading-item';
            row.href = item.progress > 0 && item.progress < 100
                ? `${safeArticleUrl(item.url).split('#')[0]}#devam-et`
                : safeArticleUrl(item.url);
            const title = document.createElement('span');
            title.textContent = item.title;
            const state = document.createElement('small');
            state.textContent = item.progress >= 100 ? 'Tamamlandı' : `Okundu: %${item.progress}`;
            row.append(title, state);
            list.append(row);
        });
        historyContainer.append(heading, list);
    }

    if (savedContainer && bookmarks.length > 0) {
        const heading = document.createElement('h3');
        heading.textContent = 'Okuma listem';
        const list = document.createElement('div');
        list.className = 'saved-reading-list';
        bookmarks.forEach((item) => {
            const row = document.createElement('div');
            row.className = 'saved-reading-item';
            const link = document.createElement('a');
            link.href = safeArticleUrl(item.url);
            link.textContent = item.title;
            const remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'saved-remove';
            remove.textContent = 'Listeden çıkar';
            remove.addEventListener('click', () => {
                writeStorage(storageKeys.bookmarks, readStorage(storageKeys.bookmarks).filter((saved) => saved.id !== item.id));
                announceBookmarksUpdated();
                row.remove();
                if (!list.children.length) {
                    heading.remove();
                    personalReading.hidden = history.length === 0;
                }
            });
            row.append(link, remove);
            list.append(row);
        });
        savedContainer.append(heading, list);
    }

    personalReading.hidden = history.length === 0 && bookmarks.length === 0;
    document.getElementById('clear-reading-data')?.addEventListener('click', () => {
        writeStorage(storageKeys.history, []);
        resumeContainer?.replaceChildren();
        historyContainer?.replaceChildren();
        personalReading.hidden = bookmarks.length === 0;
    });
}

document.querySelectorAll('[data-copy-code]').forEach((button) => {
    button.addEventListener('click', async () => {
        const code = button.closest('.article-code-wrap')?.querySelector('pre code')?.textContent ?? '';
        try {
            await navigator.clipboard.writeText(code);
            button.textContent = 'Kopyalandı';
        } catch {
            const helper = document.createElement('textarea');
            helper.value = code;
            helper.setAttribute('readonly', '');
            helper.style.position = 'fixed';
            helper.style.opacity = '0';
            document.body.append(helper);
            helper.select();
            const copied = document.execCommand('copy');
            helper.remove();
            button.textContent = copied ? 'Kopyalandı' : 'Kopyalanamadı';
        }
        window.setTimeout(() => { button.textContent = 'Kodu kopyala'; }, 1800);
    });
});

const consentKey = 'greenlife-privacy-preferences-v1';
const consentPanel = document.getElementById('cookie-consent');
const readConsent = () => {
    try { return JSON.parse(localStorage.getItem(consentKey) || 'null'); } catch { return null; }
};
const showConsent = () => {
    if (!consentPanel) return;
    const saved = readConsent();
    consentPanel.hidden = false;
    document.getElementById('consent-analytics').checked = Boolean(saved?.analytics);
    document.getElementById('consent-marketing').checked = Boolean(saved?.marketing);
};
const saveConsent = (analytics, marketing) => {
    try {
        localStorage.setItem(consentKey, JSON.stringify({ essential: true, analytics, marketing, savedAt: new Date().toISOString(), version: 1 }));
        consentPanel.hidden = true;
    } catch {
        document.getElementById('consent-storage-error').textContent = 'Tercih saklanamadı. Tarayıcı depolama iznini kontrol edip yeniden deneyin.';
    }
};
if (consentPanel && !readConsent()) showConsent();
document.getElementById('cookie-settings-open')?.addEventListener('click', showConsent);
document.getElementById('cookie-essential')?.addEventListener('click', () => saveConsent(false, false));
document.getElementById('cookie-save')?.addEventListener('click', () => saveConsent(
    document.getElementById('consent-analytics').checked,
    document.getElementById('consent-marketing').checked,
));
document.getElementById('cookie-accept-all')?.addEventListener('click', () => saveConsent(true, true));

const encodeKey = (value) => {
    const padding = '='.repeat((4 - value.length % 4) % 4);
    const base64 = (value + padding).replace(/-/g, '+').replace(/_/g, '/');
    return Uint8Array.from(atob(base64), (character) => character.charCodeAt(0));
};

document.getElementById('push-enable')?.addEventListener('click', async () => {
    if (!('serviceWorker' in navigator) || !('PushManager' in window)) {
        window.alert('Bu tarayıcı web bildirimlerini desteklemiyor.');
        return;
    }
    try {
        const permission = await Notification.requestPermission();
        if (permission !== 'granted') {
            window.alert('Bildirim izni verilmedi.');
            return;
        }
        const keyResponse = await fetch(document.querySelector('meta[name="push-key-url"]').content);
        const { key } = await keyResponse.json();
        if (!key) {
            window.alert('Sunucu tarafında VAPID anahtarları ayarlanmamış. README dosyasındaki adımları izleyin.');
            return;
        }
        const registration = await navigator.serviceWorker.register('/sw.js');
        const subscription = await registration.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: encodeKey(key) });
        const response = await fetch(document.querySelector('meta[name="push-subscribe-url"]').content, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, Accept: 'application/json' },
            body: JSON.stringify(subscription),
        });
        if (!response.ok) {
            throw new Error('Abonelik kaydedilemedi.');
        }
        window.alert('GreenLife bildirimleri açıldı. Yeni yazılardan haberdar olacaksın.');
    } catch {
        window.alert('Bildirim aboneliği tamamlanamadı. Giriş yapıp tekrar deneyin.');
    }
});

document.querySelectorAll('.live-search-form').forEach((form) => {
    const input = form.querySelector('input[name="q"]');
    const results = form.querySelector('.live-search-results');
    const endpoint = form.dataset.suggestUrl;
    let debounceTimer;
    let requestController;
    let selectedIndex = -1;

    if (!input || !results || !endpoint) {
        return;
    }

    const hideResults = () => {
        results.hidden = true;
        input.setAttribute('aria-expanded', 'false');
        selectedIndex = -1;
    };

    input.addEventListener('input', () => {
        window.clearTimeout(debounceTimer);
        requestController?.abort();
        const query = input.value.trim();
        if (query.length < 2) {
            results.replaceChildren();
            hideResults();
            return;
        }

        debounceTimer = window.setTimeout(async () => {
            requestController = new AbortController();
            const url = new URL(endpoint, window.location.origin);
            url.searchParams.set('q', query);
            try {
                const response = await fetch(url, { headers: { Accept: 'application/json' }, signal: requestController.signal });
                if (!response.ok) {
                    throw new Error('Öneriler şu anda alınamadı.');
                }
                const data = await response.json();
                results.replaceChildren();
                if (data.posts.length === 0) {
                    const empty = document.createElement('p');
                    empty.className = 'live-search-empty';
                    empty.textContent = 'Bu kelimeyle eşleşen öneri bulunamadı.';
                    results.append(empty);
                } else {
                    data.posts.forEach((post) => {
                        const link = document.createElement('a');
                        link.className = 'live-search-option';
                        link.href = safeArticleUrl(post.url);
                        link.setAttribute('role', 'option');
                        const category = document.createElement('small');
                        category.textContent = post.category;
                        const title = document.createElement('b');
                        title.textContent = post.title;
                        const excerpt = document.createElement('span');
                        excerpt.textContent = post.excerpt;
                        link.append(category, title, excerpt);
                        results.append(link);
                    });
                }
                results.hidden = false;
                input.setAttribute('aria-expanded', 'true');
            } catch (error) {
                if (error.name !== 'AbortError') {
                    results.replaceChildren();
                    hideResults();
                }
            }
        }, 240);
    });

    input.addEventListener('keydown', (event) => {
        const options = [...results.querySelectorAll('.live-search-option')];
        if (results.hidden || options.length === 0) {
            if (event.key === 'Escape') {
                hideResults();
            }
            return;
        }
        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();
            selectedIndex = event.key === 'ArrowDown'
                ? (selectedIndex + 1) % options.length
                : (selectedIndex <= 0 ? options.length - 1 : selectedIndex - 1);
            options.forEach((option, index) => option.setAttribute('aria-selected', String(index === selectedIndex)));
        } else if (event.key === 'Enter' && selectedIndex >= 0) {
            event.preventDefault();
            options[selectedIndex].click();
        } else if (event.key === 'Escape') {
            hideResults();
        }
    });

    form.addEventListener('submit', () => hideResults());
    document.addEventListener('click', (event) => {
        if (!form.contains(event.target)) {
            hideResults();
        }
    });
});

document.querySelectorAll('[data-infinite-feed]').forEach((feed) => {
    const list = feed.querySelector('[data-infinite-list]');
    const pagination = feed.querySelector('[data-infinite-pagination]');
    const sentinel = feed.querySelector('.scroll-sentinel');
    const status = feed.querySelector('.load-more-status');
    if (!list || !pagination || !sentinel || !('IntersectionObserver' in window) || !('fetch' in window)) {
        return;
    }

    let observer;
    let loading = false;
    const nextPageNumber = () => {
        const nextLink = pagination.querySelector('a[rel="next"]');
        return nextLink ? Number(new URL(nextLink.href).searchParams.get('page') || 2) : null;
    };
    let page = nextPageNumber();
    if (page === null) {
        sentinel.remove();
        return;
    }

    feed.classList.add('infinite-active');
    observer = new IntersectionObserver(async (entries) => {
        if (!entries.some((entry) => entry.isIntersecting) || loading || page === null) {
            return;
        }

        loading = true;
        status.textContent = 'Yeni yazılar yükleniyor…';
        const url = new URL(feed.dataset.endpoint, window.location.origin);
        url.searchParams.set('scope', feed.dataset.scope);
        url.searchParams.set('page', String(page));
        ['category', 'query', 'year', 'month'].forEach((key) => {
            const value = feed.dataset[key];
            const parameter = key === 'query' ? 'q' : key;
            if (value) {
                url.searchParams.set(parameter, value);
            }
        });

        try {
            const response = await fetch(url, { headers: { Accept: 'application/json' } });
            if (!response.ok) {
                throw new Error('Daha fazla yazı yüklenemedi.');
            }
            const data = await response.json();
            list.insertAdjacentHTML('beforeend', data.html);
            page = data.has_more_pages ? page + 1 : null;
            if (page === null) {
                observer.disconnect();
                sentinel.remove();
                status.textContent = 'Tüm yazılar yüklendi.';
            } else {
                status.textContent = '';
            }
        } catch {
            observer.disconnect();
            feed.classList.remove('infinite-active');
            status.textContent = 'Daha fazla yazı yüklenemedi. Sayfalama bağlantılarını kullanabilirsin.';
        } finally {
            loading = false;
        }
    }, { rootMargin: '280px 0px' });
    observer.observe(sentinel);
});

const recommendationContainer = document.getElementById('recommended-posts');
if (recommendationContainer?.dataset.endpoint) {
    const url = new URL(recommendationContainer.dataset.endpoint, window.location.origin);
    readStorage(storageKeys.history).slice(0, 20).forEach((item) => {
        if (Number.isInteger(Number(item.id))) {
            url.searchParams.append('history[]', String(item.id));
        }
    });
    fetch(url, { headers: { Accept: 'application/json' } })
        .then((response) => {
            if (!response.ok) {
                throw new Error('Öneriler yüklenemedi.');
            }
            return response.json();
        })
        .then((data) => {
            recommendationContainer.innerHTML = data.html;
            const note = document.getElementById('recommendation-note');
            if (note) {
                note.textContent = data.personalized
                    ? 'Okuma geçmişinden ilgi alanlarına yakın yazılar seçildi.'
                    : 'Geçmiş yoksa son günlerin öne çıkan yazıları önerilir.';
            }
        })
        .catch(() => {
            const note = document.getElementById('recommendation-note');
            if (note) {
                note.textContent = 'Öneriler geçici olarak yüklenemedi. Trend yazılara göz atabilirsin.';
            }
        });
}

const showImageFallback = (image) => {
    if (image.classList.contains('image-unavailable')) {
        return;
    }
    image.classList.add('image-unavailable');
    image.parentElement?.setAttribute('data-image-label', image.dataset.imageLabel || 'GreenLife');
    image.removeAttribute('srcset');
    image.removeAttribute('src');
    image.removeAttribute('data-gallery-image');
    image.alt = `${image.dataset.imageLabel || 'GreenLife'} görseli yüklenemedi`;
};

document.querySelectorAll('img[data-image-fallback]').forEach((image) => {
    image.addEventListener('error', () => showImageFallback(image), { once: true });
    if (image.complete && image.naturalWidth === 0) {
        showImageFallback(image);
    }
});
document.addEventListener('error', (event) => {
    if (event.target instanceof HTMLImageElement && event.target.matches('img[data-image-fallback]')) {
        showImageFallback(event.target);
    }
}, true);

const menuToggle = document.querySelector('.menu-toggle');
const closeNavigation = () => {
    document.body.classList.remove('menu-open');
    menuToggle?.setAttribute('aria-expanded', 'false');
    menuToggle?.setAttribute('aria-label', menuToggle.dataset.openLabel || 'Menüyü aç');
};
menuToggle?.addEventListener('click', () => {
    const isExpanded = document.body.classList.toggle('menu-open');
    menuToggle.setAttribute('aria-expanded', String(isExpanded));
    menuToggle.setAttribute('aria-label', isExpanded ? menuToggle.dataset.closeLabel : menuToggle.dataset.openLabel);
});
document.querySelectorAll('#main-navigation a').forEach((link) => link.addEventListener('click', closeNavigation));
document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') {
        return;
    }

    if (document.body.classList.contains('menu-open')) {
        closeNavigation();
        menuToggle?.focus();
        return;
    }

    const openTool = document.querySelector('.header-tool[open]');
    if (openTool) {
        openTool.open = false;
        openTool.querySelector('summary')?.focus();
    }
});

const headerToolDetails = document.querySelectorAll('.header-tool');
headerToolDetails.forEach((detail) => {
    detail.querySelector('summary')?.addEventListener('click', () => {
        if (detail.open) {
            return;
        }

        headerToolDetails.forEach((otherDetail) => {
            if (otherDetail !== detail) {
                otherDetail.open = false;
            }
        });
    });
});
document.addEventListener('pointerdown', (event) => {
    if (event.target instanceof Element && event.target.closest('.header-tools')) {
        return;
    }

    headerToolDetails.forEach((detail) => {
        detail.open = false;
    });
});

const themeToggle = document.getElementById('theme-toggle');
const syncThemeControl = () => {
    if (!themeToggle) {
        return;
    }
    const isDark = document.documentElement.dataset.theme === 'dark';
    themeToggle.setAttribute('aria-label', isDark ? themeToggle.dataset.lightLabel : themeToggle.dataset.darkLabel);
    themeToggle.querySelector('[data-theme-icon="light"]')?.toggleAttribute('hidden', !isDark);
    themeToggle.querySelector('[data-theme-icon="dark"]')?.toggleAttribute('hidden', isDark);
};
syncThemeControl();
themeToggle?.addEventListener('click', () => window.requestAnimationFrame(syncThemeControl));

const savedPostsDialog = document.getElementById('saved-posts-dialog');
const savedPostsToggle = document.getElementById('saved-posts-toggle');
const savedPostsList = document.getElementById('saved-posts-list');
const savedPostsCount = document.getElementById('saved-posts-count');
const renderSavedPosts = () => {
    if (!savedPostsList) {
        return;
    }

    const bookmarks = readStorage(storageKeys.bookmarks);
    savedPostsList.replaceChildren();
    if (savedPostsCount) {
        savedPostsCount.textContent = String(bookmarks.length);
        savedPostsCount.hidden = bookmarks.length === 0;
    }

    if (bookmarks.length === 0) {
        const empty = document.createElement('p');
        empty.className = 'saved-posts-empty';
        empty.textContent = savedPostsDialog.dataset.empty;
        savedPostsList.append(empty);
        return;
    }

    bookmarks.forEach((post) => {
        const row = document.createElement('div');
        row.className = 'saved-post-row';
        const link = document.createElement('a');
        link.href = safeArticleUrl(post.url);
        link.textContent = post.title || savedPostsDialog.dataset.untitled;
        const remove = document.createElement('button');
        remove.className = 'saved-post-remove';
        remove.type = 'button';
        remove.dataset.savedPostRemove = String(post.id);
        remove.setAttribute('aria-label', `“${post.title || savedPostsDialog.dataset.untitled}” ${savedPostsDialog.dataset.removeLabel}`);
        remove.textContent = document.documentElement.lang === 'en' ? 'Remove' : 'Kaldır';
        row.append(link, remove);
        savedPostsList.append(row);
    });
};
savedPostsToggle?.addEventListener('click', () => {
    renderSavedPosts();
    if (savedPostsDialog && !savedPostsDialog.open) {
        savedPostsDialog.showModal();
        savedPostsToggle.setAttribute('aria-expanded', 'true');
    }
});
savedPostsDialog?.addEventListener('close', () => savedPostsToggle?.setAttribute('aria-expanded', 'false'));
savedPostsDialog?.querySelectorAll('[data-dialog-close]').forEach((button) => button.addEventListener('click', () => savedPostsDialog.close()));
savedPostsDialog?.addEventListener('click', (event) => {
    if (!(event.target instanceof Element)) {
        return;
    }
    const remove = event.target.closest('[data-saved-post-remove]');
    if (!remove) {
        return;
    }
    const updated = readStorage(storageKeys.bookmarks).filter((post) => String(post.id) !== remove.dataset.savedPostRemove);
    writeStorage(storageKeys.bookmarks, updated);
    announceBookmarksUpdated();
});
window.addEventListener(bookmarksUpdatedEvent, renderSavedPosts);
window.addEventListener('storage', (event) => {
    if (event.key === storageKeys.bookmarks) {
        renderSavedPosts();
    }
});
renderSavedPosts();

const compassDialog = document.getElementById('discovery-compass-dialog');
const compassToggle = document.getElementById('discovery-compass-toggle');
const compassCategory = document.getElementById('compass-category');
const compassSpin = document.getElementById('compass-spin');
const compassStatus = document.getElementById('compass-status');
const compassResult = document.getElementById('compass-result');
const compassResultImage = document.getElementById('compass-result-image');
let compassCategoriesLoaded = false;

const loadCompassDiscovery = async () => {
    if (!compassDialog || !compassStatus || !compassSpin || !compassCategory || !compassResult) {
        return;
    }

    compassSpin.disabled = true;
    compassSpin.classList.add('is-spinning');
    compassResult.hidden = true;
    compassStatus.textContent = compassDialog.dataset.loading;
    const url = new URL(compassDialog.dataset.endpoint, window.location.origin);
    if (compassCategory.value) {
        url.searchParams.set('category', compassCategory.value);
    }

    try {
        const response = await fetch(url, { headers: { Accept: 'application/json' } });
        if (!response.ok) {
            throw new Error('Keşif isteği başarısız oldu.');
        }
        const data = await response.json();
        if (!compassCategoriesLoaded) {
            data.categories.forEach((category) => {
                const option = document.createElement('option');
                option.value = category.slug;
                option.textContent = category.name;
                compassCategory.append(option);
            });
            compassCategoriesLoaded = true;
        }

        if (!data.post) {
            compassStatus.textContent = compassDialog.dataset.empty;
            return;
        }

        const resultTitle = document.getElementById('compass-result-title');
        const resultCategory = document.getElementById('compass-result-category');
        const resultExcerpt = document.getElementById('compass-result-excerpt');
        resultTitle.textContent = data.post.title;
        resultCategory.textContent = data.post.category;
        resultExcerpt.textContent = data.post.excerpt || '';
        compassResult.href = safeArticleUrl(data.post.url);
        compassResultImage.hidden = false;
        compassResultImage.alt = `${data.post.title} — ${data.post.category}`;
        compassResultImage.src = data.post.image_url;
        compassResultImage.onerror = () => {
            compassResultImage.hidden = true;
            compassResult.querySelector('.compass-result-fallback')?.classList.add('is-visible');
        };
        compassResult.querySelector('.compass-result-fallback')?.classList.remove('is-visible');
        compassResult.hidden = false;
        compassStatus.textContent = compassDialog.dataset.success;
    } catch {
        compassStatus.textContent = compassDialog.dataset.error;
    } finally {
        compassSpin.disabled = false;
        compassSpin.classList.remove('is-spinning');
    }
};
compassToggle?.addEventListener('click', () => {
    if (!compassDialog || compassDialog.open) {
        return;
    }
    compassDialog.showModal();
    compassToggle.setAttribute('aria-expanded', 'true');
    loadCompassDiscovery();
});
compassDialog?.addEventListener('close', () => compassToggle?.setAttribute('aria-expanded', 'false'));
compassDialog?.querySelectorAll('[data-dialog-close]').forEach((button) => button.addEventListener('click', () => compassDialog.close()));
compassSpin?.addEventListener('click', loadCompassDiscovery);
