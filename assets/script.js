/**
 * CampusVérité — Interactions front-end
 * - Ouverture/fermeture de la charte d'utilisation
 * - Vote "Utile" et signalement en AJAX (sans rechargement de page)
 */

(function () {
    'use strict';

    // --- Modal charte --------------------------------------------------
    var modal = document.getElementById('charte-modal');

    function openCharte() {
        if (modal) {
            modal.hidden = false;
        }
    }

    function closeCharte() {
        if (modal) {
            modal.hidden = true;
        }
    }

    document.querySelectorAll('[data-open-charte]').forEach(function (el) {
        el.addEventListener('click', openCharte);
    });

    document.querySelectorAll('[data-close-charte]').forEach(function (el) {
        el.addEventListener('click', closeCharte);
    });

    if (modal) {
        modal.addEventListener('click', function (event) {
            if (event.target === modal) {
                closeCharte();
            }
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && !modal.hidden) {
                closeCharte();
            }
        });
    }

    // --- Vote "Utile" et signalement -----------------------------------
    function post(url, id) {
        var body = new URLSearchParams();
        body.set('id', id);

        return fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: body.toString(),
        }).then(function (response) {
            if (!response.ok) {
                throw new Error('Requête échouée');
            }
            return response.json();
        });
    }

    document.querySelectorAll('[data-action="vote"]').forEach(function (button) {
        button.addEventListener('click', function () {
            if (button.disabled) {
                return;
            }
            var id = button.getAttribute('data-id');

            post('vote.php', id)
                .then(function (data) {
                    var countEl = button.querySelector('.vote-count');
                    if (countEl && typeof data.votes === 'number') {
                        countEl.textContent = data.votes;
                    }
                    button.disabled = true;
                    button.classList.add('is-active');

                    if (data.is_petition) {
                        var card = button.closest('.card');
                        var tags = card ? card.querySelector('.card-tags') : null;
                        if (tags && !tags.querySelector('.stamp-petition')) {
                            var badge = document.createElement('span');
                            badge.className = 'stamp stamp-petition';
                            badge.textContent = 'Pétition — seuil atteint';
                            tags.appendChild(badge);
                        }
                    }
                })
                .catch(function () {
                    /* En cas d'erreur réseau, on laisse le bouton actif. */
                });
        });
    });

    document.querySelectorAll('[data-action="report"]').forEach(function (button) {
        button.addEventListener('click', function () {
            if (button.disabled) {
                return;
            }

            var id = button.getAttribute('data-id');

            post('report.php', id)
                .then(function (data) {
                    button.disabled = true;
                    button.classList.add('is-active');
                    button.textContent = 'Signalé';

                    if (data.hidden) {
                        var card = button.closest('.card');
                        if (card) {
                            card.style.opacity = '0.4';
                        }
                    }
                })
                .catch(function () {
                    /* En cas d'erreur réseau, on laisse le bouton actif. */
                });
        });
    });
})();
