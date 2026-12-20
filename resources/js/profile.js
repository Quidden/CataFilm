function initProfilePage() {
    const configEl = document.getElementById('profile-config');
    if (!configEl) {
        return;
    }

    let config;
    try {
        config = JSON.parse(configEl.textContent || '{}');
    } catch (error) {
        return;
    }

    const tabButtons = document.querySelectorAll('.profile-tab-btn');
    const tabPanels = document.querySelectorAll('.profile-tab-panel');
    const collectionsOverview = document.getElementById('collections-overview');
    const collectionDetailViews = document.querySelectorAll('.collection-detail-view');

    function showCollectionsOverview(updateUrl = true) {
        if (!collectionsOverview) {
            return;
        }
        collectionsOverview.classList.remove('d-none');
        collectionDetailViews.forEach((view) => view.classList.add('d-none'));

        if (updateUrl) {
            const url = new URL(window.location.href);
            url.searchParams.delete('collection');
            window.history.replaceState({}, '', url);
        }
    }

    function openCollectionDetail(collectionId) {
        if (!collectionsOverview) {
            return;
        }
        collectionsOverview.classList.add('d-none');
        collectionDetailViews.forEach((view) => {
            view.classList.toggle('d-none', view.dataset.collectionDetail !== String(collectionId));
        });

        const url = new URL(window.location.href);
        url.searchParams.set('tab', 'collections');
        url.searchParams.set('collection', String(collectionId));
        window.history.replaceState({}, '', url);
    }

    function activateTab(tabName) {
        tabButtons.forEach((btn) => {
            const isActive = btn.dataset.tab === tabName;
            btn.classList.toggle('is-active', isActive);
            btn.setAttribute('aria-selected', isActive ? 'true' : 'false');
        });

        tabPanels.forEach((panel) => {
            panel.classList.toggle('d-none', panel.dataset.tabPanel !== tabName);
        });

        showCollectionsOverview(false);

        const url = new URL(window.location.href);
        url.searchParams.delete('collection');
        if (tabName === 'profile') {
            url.searchParams.delete('tab');
        } else {
            url.searchParams.set('tab', tabName);
        }
        window.history.replaceState({}, '', url);
    }

    tabButtons.forEach((btn) => {
        btn.addEventListener('click', () => activateTab(btn.dataset.tab));
    });

    document.querySelectorAll('.collection-overview-card').forEach((card) => {
        const open = () => openCollectionDetail(card.dataset.openCollection);
        card.addEventListener('click', open);
        card.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                open();
            }
        });
    });

    document.querySelectorAll('.collection-back-btn').forEach((btn) => {
        btn.addEventListener('click', () => showCollectionsOverview(true));
    });

    document.querySelectorAll('.profile-tab-jump').forEach((btn) => {
        btn.addEventListener('click', () => activateTab(btn.dataset.tabTarget));
    });

    const isOwner = Boolean(config.isOwner);
    const apiToken = document.querySelector('meta[name="api-token"]')?.content || '';
    const apiChangePassUrl = config.apiChangePassUrl || '/api/change_pass';
    const apiStatsUrl = config.apiStatsUrl || '/api/my-movies/stats';
    const loginUrl = config.loginUrl || '/login';

    const profileApiStatus = document.getElementById('profile-api-status');
    if (profileApiStatus) {
        const savedStatus = sessionStorage.getItem('profile_api_status');
        if (savedStatus) {
            sessionStorage.removeItem('profile_api_status');
            profileApiStatus.textContent = savedStatus;
            profileApiStatus.classList.remove('d-none');
        }
    }

    const topGenresToggles = document.querySelectorAll('.top-genres-toggle');
    const topGenresLists = document.querySelectorAll('.top-genres-list');

    function renderTopGenresFromApi(panelEl, genres, sortBy) {
        panelEl.innerHTML = '';
        genres.forEach((genre) => {
            const row = document.createElement('div');
            row.className = 'd-flex align-items-center justify-content-between small';

            const nameEl = document.createElement('span');
            nameEl.className = 'text-light';
            nameEl.textContent = genre.name;

            const metaEl = document.createElement('span');
            metaEl.className = 'text-secondary d-flex align-items-center gap-1';

            const countEl = document.createElement('span');
            const count = Number(genre.moviesCount ?? 0);
            countEl.textContent = `${count} ${count === 1 ? 'movie' : 'movies'}`;

            const hasRating = genre.averageRating !== null && genre.averageRating !== undefined;
            let ratingEl = null;
            if (hasRating) {
                ratingEl = document.createElement('span');
                ratingEl.className = 'text-warning d-inline-flex align-items-center gap-1';

                const star = document.createElement('span');
                star.className = 'profile-star-icon';
                star.setAttribute('aria-hidden', 'true');

                const ratingVal = document.createElement('span');
                ratingVal.textContent = Number(genre.averageRating).toFixed(1);

                ratingEl.appendChild(star);
                ratingEl.appendChild(ratingVal);
            }

            if (sortBy === 'rating') {
                if (ratingEl) {
                    metaEl.appendChild(ratingEl);
                    const dot = document.createElement('span');
                    dot.textContent = '·';
                    metaEl.appendChild(dot);
                }
                metaEl.appendChild(countEl);
            } else {
                metaEl.appendChild(countEl);
                if (ratingEl) {
                    const dot = document.createElement('span');
                    dot.textContent = '·';
                    metaEl.appendChild(dot);
                    metaEl.appendChild(ratingEl);
                }
            }

            row.appendChild(nameEl);
            row.appendChild(metaEl);
            panelEl.appendChild(row);
        });
    }

    topGenresToggles.forEach((btn) => {
        btn.addEventListener('click', async () => {
            const targetSort = btn.dataset.genresSort;

            topGenresToggles.forEach((b) => {
                const active = b.dataset.genresSort === targetSort;
                b.classList.toggle('btn-light', active);
                b.classList.toggle('text-dark', active);
                b.classList.toggle('btn-outline-secondary', !active);
                b.classList.toggle('text-light', !active);
            });

            let activePanel = null;
            topGenresLists.forEach((list) => {
                const active = list.dataset.genresPanel === targetSort;
                list.classList.toggle('d-flex', active);
                list.classList.toggle('d-none', !active);
                if (active) {
                    activePanel = list;
                }
            });

            if (isOwner && apiToken && activePanel) {
                try {
                    const response = await fetch(`${apiStatsUrl}?genreSortBy=${encodeURIComponent(targetSort)}`, {
                        headers: {
                            'Accept': 'application/json',
                            'Authorization': `Bearer ${apiToken}`,
                        },
                    });

                    if (response.ok) {
                        const json = await response.json();
                        const genres = json.stats?.topGenres;
                        if (Array.isArray(genres) && genres.length > 0) {
                            renderTopGenresFromApi(activePanel, genres, targetSort);
                        }
                    }
                } catch (error) {
                    // Keep server-rendered genres on network error
                }
            }
        });
    });

    const changeAvatarBtn = document.getElementById('change-avatar-btn');
    const avatarInput = document.getElementById('avatar-input');
    const avatarForm = document.getElementById('avatar-upload-form');

    if (changeAvatarBtn && avatarInput && avatarForm) {
        changeAvatarBtn.addEventListener('click', () => avatarInput.click());
        avatarInput.addEventListener('change', () => {
            if (avatarInput.files && avatarInput.files.length > 0) {
                avatarForm.submit();
            }
        });
    }

    const editBioBtn = document.getElementById('edit-bio-btn');
    const cancelBioBtn = document.getElementById('cancel-bio-btn');
    const bioDisplay = document.getElementById('bio-display');
    const bioEditForm = document.getElementById('bio-edit-form');
    const bioTextarea = document.getElementById('bio-textarea');

    if (editBioBtn && cancelBioBtn && bioDisplay && bioEditForm) {
        editBioBtn.addEventListener('click', () => {
            bioDisplay.classList.add('d-none');
            editBioBtn.classList.add('d-none');
            bioEditForm.classList.remove('d-none');
            if (bioTextarea) {
                bioTextarea.focus();
            }
        });

        cancelBioBtn.addEventListener('click', () => {
            bioEditForm.classList.add('d-none');
            bioDisplay.classList.remove('d-none');
            editBioBtn.classList.remove('d-none');
        });
    }

    const changePasswordBtn = document.getElementById('change-password-btn');
    const changePasswordModal = document.getElementById('change-password-modal');
    const changePasswordClose = document.getElementById('change-password-close');
    const changePasswordCancel = document.getElementById('change-password-cancel');
    const changePasswordForm = document.getElementById('change-password-form');
    const changePasswordErrors = document.getElementById('change-password-errors');
    const changePasswordSubmit = document.getElementById('change-password-submit');

    if (changePasswordBtn && changePasswordModal) {
        const showPasswordErrors = (messages) => {
            if (!changePasswordErrors) {
                return;
            }
            if (!messages || messages.length === 0) {
                changePasswordErrors.innerHTML = '';
                changePasswordErrors.classList.add('d-none');
                return;
            }
            const ul = document.createElement('ul');
            ul.className = 'mb-0 ps-3';
            messages.forEach((msg) => {
                const li = document.createElement('li');
                li.textContent = msg;
                ul.appendChild(li);
            });
            changePasswordErrors.innerHTML = '';
            changePasswordErrors.appendChild(ul);
            changePasswordErrors.classList.remove('d-none');
        };

        const openPasswordModal = () => {
            showPasswordErrors([]);
            changePasswordModal.classList.remove('d-none');
            changePasswordModal.classList.add('d-flex');
            document.body.style.overflow = 'hidden';
        };
        const closePasswordModal = () => {
            changePasswordModal.classList.add('d-none');
            changePasswordModal.classList.remove('d-flex');
            document.body.style.overflow = '';
        };

        changePasswordBtn.addEventListener('click', openPasswordModal);
        if (changePasswordClose) {
            changePasswordClose.addEventListener('click', closePasswordModal);
        }
        if (changePasswordCancel) {
            changePasswordCancel.addEventListener('click', closePasswordModal);
        }
        changePasswordModal.addEventListener('click', (event) => {
            if (event.target === changePasswordModal) {
                closePasswordModal();
            }
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !changePasswordModal.classList.contains('d-none')) {
                closePasswordModal();
            }
        });

        if (changePasswordForm && apiToken) {
            changePasswordForm.addEventListener('submit', async (event) => {
                event.preventDefault();
                showPasswordErrors([]);

                const payload = {
                    current_password: document.getElementById('current_password')?.value ?? '',
                    new_password: document.getElementById('new_password')?.value ?? '',
                    new_password_confirmation: document.getElementById('new_password_confirmation')?.value ?? '',
                };

                if (changePasswordSubmit) {
                    changePasswordSubmit.disabled = true;
                }

                try {
                    const response = await fetch(apiChangePassUrl, {
                        method: 'PATCH',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'Authorization': `Bearer ${apiToken}`,
                        },
                        body: JSON.stringify(payload),
                    });

                    if (response.status === 401) {
                        window.location.href = loginUrl;
                        return;
                    }

                    const data = await response.json().catch(() => ({}));

                    if (!response.ok) {
                        const messages = [];
                        if (data.errors && typeof data.errors === 'object') {
                            Object.values(data.errors).forEach((arr) => {
                                if (Array.isArray(arr)) {
                                    arr.forEach((m) => messages.push(String(m)));
                                }
                            });
                        }
                        if (messages.length === 0) {
                            messages.push(data.message || 'Could not change password.');
                        }
                        showPasswordErrors(messages);
                        return;
                    }

                    sessionStorage.setItem('profile_api_status', data.message || 'Password changed successfully.');
                    window.location.reload();
                } catch (error) {
                    showPasswordErrors(['Network error. Please try again.']);
                } finally {
                    if (changePasswordSubmit) {
                        changePasswordSubmit.disabled = false;
                    }
                }
            });
        }
    }
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initProfilePage);
} else {
    initProfilePage();
}
