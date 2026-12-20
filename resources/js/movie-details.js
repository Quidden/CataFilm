function initMovieDetails() {
    const configEl = document.getElementById('movie-details-config');
    if (!configEl) {
        return;
    }

    let config;
    try {
        config = JSON.parse(configEl.textContent || '{}');
    } catch (error) {
        return;
    }

    const isAuthenticated = Boolean(config.isAuthenticated);
    const loginUrl = config.loginUrl || '/login';
    const csrfToken = config.csrfToken || '';
    const apiToken = document.querySelector('meta[name="api-token"]')?.content || '';
    const apiMyMoviesUrl = config.apiMyMoviesUrl || '/api/my-movies';
    const movieInternalId = config.movieInternalId;
    const createCollectionUrl = config.createCollectionUrl || '';
    const toggleCollectionUrlTemplate = config.toggleCollectionUrlTemplate || '';

    const statusButtons = document.querySelectorAll('.movie-status-btn');
    const statusLabels = document.querySelectorAll('.movie-status-label');
    const rewatchedControl = document.getElementById('rewatched-control');
    const rewatchedCountEl = document.getElementById('rewatched-count');
    const rewatchedMinus = document.getElementById('rewatched-minus');
    const rewatchedPlus = document.getElementById('rewatched-plus');
    const collectionBtn = document.getElementById('add-to-collection-btn');
    const collectionIcon = document.getElementById('add-to-collection-icon');
    const collectionText = document.getElementById('add-to-collection-text');
    const collectionsModal = document.getElementById('collections-modal');
    const collectionsModalClose = document.getElementById('collections-modal-close');
    const collectionsModalList = document.getElementById('collections-modal-list');
    const collectionsEmptyMsg = document.getElementById('collections-empty-msg');
    const collectionsErrorEl = document.getElementById('collections-modal-error');
    const toggleCreateCollectionBtn = document.getElementById('toggle-create-collection-btn');
    const createCollectionForm = document.getElementById('create-collection-form');
    const cancelCreateCollectionBtn = document.getElementById('cancel-create-collection-btn');
    const newCollectionNameInput = document.getElementById('new-collection-name');
    const newCollectionDescInput = document.getElementById('new-collection-description');
    const createCollectionSubmit = document.getElementById('create-collection-submit');
    const rateStarsContainer = document.getElementById('rate-stars');
    const rateStars = document.querySelectorAll('.rate-star');
    const catafilmRatingEl = document.getElementById('catafilm-rating-value');

    let entryId = config.entryId ?? null;
    let activeStatus = config.activeStatus ?? null;
    let rewatchedCount = Number(config.rewatchedCount ?? 0);
    let inCollection = Boolean(config.inCollection);
    let selectedRating = Number(config.selectedRating ?? 0);
    let hoverRating = 0;
    let lastConfirmedState = {
        entry_id: entryId,
        status: activeStatus,
        rewatch_count: rewatchedCount,
        rating: selectedRating,
    };
    let latestRequestId = 0;
    let requestQueue = Promise.resolve();

    function todayIsoDate() {
        const now = new Date();
        const year = now.getFullYear();
        const month = String(now.getMonth() + 1).padStart(2, '0');
        const day = String(now.getDate()).padStart(2, '0');
        return `${year}-${month}-${day}`;
    }

    function apiHeaders(hasBody = true) {
        const headers = {
            'Accept': 'application/json',
            'Authorization': `Bearer ${apiToken}`,
        };
        if (hasBody) {
            headers['Content-Type'] = 'application/json';
        }
        return headers;
    }

    function renderCollectionButton() {
        collectionText.textContent = inCollection ? 'Show in Collections' : 'Add to Collection';
        collectionIcon.classList.toggle('d-none', inCollection);
        collectionBtn.classList.toggle('btn-light', inCollection);
        collectionBtn.classList.toggle('text-dark', inCollection);
        collectionBtn.classList.toggle('btn-outline-light', !inCollection);
    }

    function showCollectionError(message) {
        if (!message) {
            collectionsErrorEl.classList.add('d-none');
            collectionsErrorEl.textContent = '';
            return;
        }
        collectionsErrorEl.textContent = message;
        collectionsErrorEl.classList.remove('d-none');
    }

    function openCollectionsModal() {
        if (!isAuthenticated) {
            window.location.href = loginUrl;
            return;
        }
        showCollectionError('');
        collectionsModal.classList.remove('d-none');
        collectionsModal.classList.add('d-flex');
        document.body.style.overflow = 'hidden';
    }

    function closeCollectionsModal() {
        collectionsModal.classList.add('d-none');
        collectionsModal.classList.remove('d-flex');
        document.body.style.overflow = '';
    }

    function formatMovieCount(count) {
        return `${count} ${count === 1 ? 'movie' : 'movies'}`;
    }

    function bindCollectionItem(btn) {
        btn.addEventListener('click', async () => {
            const collectionId = btn.dataset.collectionId;
            const url = toggleCollectionUrlTemplate.replace('/collections/0/toggle', `/collections/${collectionId}/toggle`);
            showCollectionError('');
            btn.disabled = true;

            try {
                const response = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                });

                if (response.status === 401) {
                    window.location.href = loginUrl;
                    return;
                }

                if (!response.ok) {
                    showCollectionError('Could not update collection.');
                    return;
                }

                const data = await response.json();
                const isIncluded = Boolean(data.contains_movie);
                btn.classList.toggle('is-in-collection', isIncluded);
                const checkEl = btn.querySelector('.collection-check-mark');
                if (checkEl) {
                    checkEl.textContent = isIncluded ? '✓' : '+';
                }
                const countEl = btn.querySelector('.collection-movie-count');
                if (countEl) {
                    countEl.textContent = formatMovieCount(Number(data.movies_count ?? 0));
                }

                inCollection = Boolean(data.in_any_collection);
                renderCollectionButton();
            } finally {
                btn.disabled = false;
            }
        });
    }

    function createCollectionItemElement(collection) {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'btn text-start border border-secondary rounded-0 p-2 px-3 text-white d-flex align-items-center justify-content-between gap-2 collection-item-btn is-in-collection';
        btn.dataset.collectionId = String(collection.id);

        const left = document.createElement('div');
        left.className = 'd-flex align-items-center gap-2 text-truncate';

        const check = document.createElement('span');
        check.className = 'collection-check-mark fw-semibold';
        check.style.width = '16px';
        check.textContent = '✓';

        const name = document.createElement('span');
        name.className = 'text-truncate';
        name.textContent = collection.name;

        left.appendChild(check);
        left.appendChild(name);

        const count = document.createElement('span');
        count.className = 'small text-secondary flex-shrink-0 collection-movie-count';
        count.textContent = formatMovieCount(Number(collection.movies_count ?? 1));

        btn.appendChild(left);
        btn.appendChild(count);
        bindCollectionItem(btn);

        return btn;
    }

    function renderStatus() {
        statusButtons.forEach((btn) => {
            const isActive = btn.dataset.status === activeStatus;
            btn.classList.toggle('btn-light', isActive);
            btn.classList.toggle('text-dark', isActive);
            btn.classList.toggle('fw-semibold', isActive);
            btn.classList.toggle('btn-outline-light', !isActive);
        });

        statusLabels.forEach((label) => {
            const isActive = label.dataset.statusLabel === activeStatus;
            label.classList.toggle('fw-semibold', isActive);
        });

        const showRewatched = activeStatus === 'completed';
        rewatchedControl.classList.toggle('d-none', !showRewatched);
        rewatchedControl.classList.toggle('d-flex', showRewatched);
    }

    function renderRewatched() {
        rewatchedCountEl.textContent = String(rewatchedCount);
        rewatchedMinus.disabled = rewatchedCount <= 0;
    }

    function renderRating(value) {
        rateStars.forEach((starBtn) => {
            const starValue = Number(starBtn.dataset.rateValue);
            starBtn.classList.toggle('is-active', value >= starValue);
        });
    }

    function renderAll() {
        renderStatus();
        renderRewatched();
        renderRating(hoverRating || selectedRating);
    }

    function updateCatafilmRating(rating) {
        if (!catafilmRatingEl) {
            return;
        }
        catafilmRatingEl.textContent = rating !== null && rating !== undefined
            ? `${Number(rating).toFixed(1)} / 10`
            : 'N/A';
    }

    function applyServerState(data) {
        entryId = data.entry_id ?? null;
        activeStatus = data.status ?? null;
        rewatchedCount = Number(data.rewatch_count ?? 0);
        selectedRating = Number(data.rating ?? 0);
        lastConfirmedState = {
            entry_id: entryId,
            status: activeStatus,
            rewatch_count: rewatchedCount,
            rating: selectedRating,
        };
        renderAll();

        if (Object.prototype.hasOwnProperty.call(data, 'catafilm_rating')) {
            updateCatafilmRating(data.catafilm_rating);
        }
    }

    function extractResourceState(json) {
        const item = json.data ?? json;
        return {
            entry_id: item.id ?? null,
            status: item.status ?? null,
            rewatch_count: Number(item.rewatch_count ?? 0),
            rating: Number(item.rating ?? 0),
            ...(Object.prototype.hasOwnProperty.call(json, 'catafilm_rating')
                ? { catafilm_rating: json.catafilm_rating }
                : {}),
        };
    }

    async function sendApiJson(url, method, body = null) {
        const options = {
            method,
            headers: apiHeaders(body !== null),
        };
        if (body !== null) {
            options.body = JSON.stringify(body);
        }

        const response = await fetch(url, options);

        if (response.status === 401) {
            window.location.href = loginUrl;
            return { unauthorized: true };
        }

        if (!response.ok) {
            return { ok: false };
        }

        const json = await response.json();
        return { ok: true, json };
    }

    function queueApiAction(optimisticUpdater, executor) {
        if (!isAuthenticated) {
            window.location.href = loginUrl;
            return;
        }

        if (typeof optimisticUpdater === 'function') {
            optimisticUpdater();
            renderAll();
        }

        const requestId = ++latestRequestId;

        requestQueue = requestQueue.then(async () => {
            try {
                const result = await executor();
                if (!result || result.unauthorized) {
                    return;
                }
                if (!result.ok) {
                    if (requestId === latestRequestId) {
                        applyServerState(lastConfirmedState);
                    }
                    return;
                }

                const nextState = result.state;
                entryId = nextState.entry_id ?? null;
                lastConfirmedState = {
                    entry_id: entryId,
                    status: nextState.status ?? null,
                    rewatch_count: Number(nextState.rewatch_count ?? 0),
                    rating: Number(nextState.rating ?? 0),
                };

                if (requestId === latestRequestId) {
                    applyServerState(nextState);
                } else if (Object.prototype.hasOwnProperty.call(nextState, 'catafilm_rating')) {
                    updateCatafilmRating(nextState.catafilm_rating);
                }
            } catch (error) {
                if (requestId === latestRequestId) {
                    applyServerState(lastConfirmedState);
                }
            }
        });
    }

    statusButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            const clickedStatus = btn.dataset.status;
            const nextStatus = activeStatus === clickedStatus ? null : clickedStatus;

            queueApiAction(
                () => {
                    activeStatus = nextStatus;
                    if (nextStatus === null) {
                        rewatchedCount = 0;
                        selectedRating = 0;
                        hoverRating = 0;
                    }
                },
                async () => {
                    if (nextStatus === null) {
                        if (entryId === null) {
                            return {
                                ok: true,
                                state: { entry_id: null, status: null, rewatch_count: 0, rating: 0 },
                            };
                        }
                        const res = await sendApiJson(`${apiMyMoviesUrl}/${entryId}`, 'DELETE');
                        if (!res.ok) {
                            return res;
                        }
                        return {
                            ok: true,
                            state: {
                                entry_id: null,
                                status: null,
                                rewatch_count: 0,
                                rating: 0,
                                catafilm_rating: res.json.catafilm_rating,
                            },
                        };
                    }

                    if (entryId === null) {
                        const payload = {
                            movie_id: movieInternalId,
                            status: nextStatus,
                            ...(nextStatus === 'completed' ? { watched_at: todayIsoDate() } : {}),
                        };
                        const res = await sendApiJson(apiMyMoviesUrl, 'POST', payload);
                        return res.ok ? { ok: true, state: extractResourceState(res.json) } : res;
                    }

                    const payload = {
                        status: nextStatus,
                        ...(nextStatus === 'completed' ? { watched_at: todayIsoDate() } : {}),
                    };
                    const res = await sendApiJson(`${apiMyMoviesUrl}/${entryId}`, 'PATCH', payload);
                    return res.ok ? { ok: true, state: extractResourceState(res.json) } : res;
                }
            );
        });
    });

    rewatchedPlus.addEventListener('click', () => {
        queueApiAction(
            () => {
                activeStatus = 'completed';
                rewatchedCount += 1;
            },
            async () => {
                if (entryId === null) {
                    const created = await sendApiJson(apiMyMoviesUrl, 'POST', {
                        movie_id: movieInternalId,
                        status: 'completed',
                        watched_at: todayIsoDate(),
                    });
                    if (!created.ok) {
                        return created;
                    }
                    entryId = created.json.data?.id ?? null;
                }

                const res = await sendApiJson(`${apiMyMoviesUrl}/${entryId}/rewatch`, 'POST');
                return res.ok ? { ok: true, state: extractResourceState(res.json) } : res;
            }
        );
    });

    rewatchedMinus.addEventListener('click', () => {
        if (rewatchedCount <= 0) {
            return;
        }
        const targetRewatch = Math.max(0, rewatchedCount - 1);

        queueApiAction(
            () => {
                activeStatus = 'completed';
                rewatchedCount = targetRewatch;
            },
            async () => {
                if (entryId === null) {
                    return { ok: false };
                }
                const res = await sendApiJson(`${apiMyMoviesUrl}/${entryId}`, 'PATCH', {
                    status: 'completed',
                    rewatch_count: targetRewatch,
                });
                return res.ok ? { ok: true, state: extractResourceState(res.json) } : res;
            }
        );
    });

    collectionBtn.addEventListener('click', openCollectionsModal);
    collectionsModalClose.addEventListener('click', closeCollectionsModal);

    collectionsModal.addEventListener('click', (event) => {
        if (event.target === collectionsModal) {
            closeCollectionsModal();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !collectionsModal.classList.contains('d-none')) {
            closeCollectionsModal();
        }
    });

    collectionsModalList.querySelectorAll('.collection-item-btn').forEach(bindCollectionItem);

    toggleCreateCollectionBtn.addEventListener('click', () => {
        toggleCreateCollectionBtn.classList.add('d-none');
        createCollectionForm.classList.remove('d-none');
        cancelCreateCollectionBtn.classList.remove('d-none');
        newCollectionNameInput.focus();
    });

    cancelCreateCollectionBtn.addEventListener('click', () => {
        createCollectionForm.classList.add('d-none');
        toggleCreateCollectionBtn.classList.remove('d-none');
        showCollectionError('');
    });

    createCollectionForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        const name = newCollectionNameInput.value.trim();
        const description = newCollectionDescInput.value.trim();

        if (!name) {
            return;
        }

        showCollectionError('');
        createCollectionSubmit.disabled = true;

        try {
            const response = await fetch(createCollectionUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({ name, description }),
            });

            if (response.status === 401) {
                window.location.href = loginUrl;
                return;
            }

            const data = await response.json();

            if (!response.ok) {
                showCollectionError(data.message || 'Could not create collection.');
                return;
            }

            const newItem = createCollectionItemElement(data.collection);
            collectionsModalList.prepend(newItem);
            collectionsEmptyMsg.classList.add('d-none');

            inCollection = Boolean(data.in_any_collection);
            renderCollectionButton();

            createCollectionForm.reset();
            createCollectionForm.classList.add('d-none');
            toggleCreateCollectionBtn.classList.remove('d-none');
        } finally {
            createCollectionSubmit.disabled = false;
        }
    });

    rateStars.forEach((starBtn) => {
        const value = Number(starBtn.dataset.rateValue);

        starBtn.addEventListener('mouseenter', () => {
            hoverRating = value;
            renderRating(hoverRating);
        });

        starBtn.addEventListener('focus', () => {
            hoverRating = value;
            renderRating(hoverRating);
        });

        starBtn.addEventListener('click', () => {
            const nextRating = selectedRating === value ? null : value;

            queueApiAction(
                () => {
                    selectedRating = nextRating ?? 0;
                    hoverRating = 0;
                    if (nextRating !== null && activeStatus === null) {
                        activeStatus = 'completed';
                    }
                },
                async () => {
                    if (entryId === null) {
                        if (nextRating === null) {
                            return {
                                ok: true,
                                state: { entry_id: null, status: null, rewatch_count: 0, rating: 0 },
                            };
                        }
                        const res = await sendApiJson(apiMyMoviesUrl, 'POST', {
                            movie_id: movieInternalId,
                            status: 'completed',
                            rating: nextRating,
                            watched_at: todayIsoDate(),
                        });
                        return res.ok ? { ok: true, state: extractResourceState(res.json) } : res;
                    }

                    const res = await sendApiJson(`${apiMyMoviesUrl}/${entryId}`, 'PATCH', {
                        rating: nextRating,
                    });
                    return res.ok ? { ok: true, state: extractResourceState(res.json) } : res;
                }
            );
        });
    });

    rateStarsContainer.addEventListener('mouseleave', () => {
        hoverRating = 0;
        renderRating(selectedRating);
    });

    renderStatus();
    renderRewatched();
    renderRating(selectedRating);
    renderCollectionButton();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initMovieDetails);
} else {
    initMovieDetails();
}
