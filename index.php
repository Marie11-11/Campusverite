<?php
/**
 * CampusVérité — Page principale
 * Plateforme anonyme de feedback étudiant (INSTI Lokossa / UNSTIM)
 */

require_once __DIR__ . '/includes/functions.php';

$pdo = get_db();

// --- Filtres actifs -------------------------------------------------------
$activeCategory = $_GET['category'] ?? '';
$activeType     = $_GET['type'] ?? '';

if (!isset(CATEGORIES[$activeCategory])) {
    $activeCategory = '';
}
if (!isset(TYPES[$activeType])) {
    $activeType = '';
}

// --- Fil d'avis (le plus récent en premier) -------------------------------
$where  = ['hidden = 0'];
$params = [];

if ($activeCategory !== '') {
    $where[] = 'category = :category';
    $params[':category'] = $activeCategory;
}
if ($activeType !== '') {
    $where[] = 'type = :type';
    $params[':type'] = $activeType;
}

$sql = 'SELECT * FROM avis WHERE ' . implode(' AND ', $where) . ' ORDER BY created_at DESC, id DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$avis = $stmt->fetchAll();

// --- Tendances / tableau de chaleur (top 5 par votes, coups de gueule) ---
$topStmt = $pdo->prepare("
    SELECT * FROM avis
    WHERE hidden = 0 AND type = 'coup_de_gueule' AND votes > 0
    ORDER BY votes DESC, created_at DESC
    LIMIT 5
");
$topStmt->execute();
$trending = $topStmt->fetchAll();
$maxVotes = $trending ? (int) $trending[0]['votes'] : 1;

// --- Petit utilitaire pour construire les liens de filtre -----------------
function filter_link(string $category, string $type): string
{
    $params = [];
    if ($category !== '') {
        $params['category'] = $category;
    }
    if ($type !== '') {
        $params['type'] = $type;
    }
    return 'index.php' . ($params ? '?' . http_build_query($params) : '') . '#fil';
}

$errorMessage = $_GET['error'] ?? '';
$justPosted   = isset($_GET['posted']);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>CampusVérité — Plateforme anonyme de feedback étudiant</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500;600&family=IBM+Plex+Sans:wght@400;500;600&family=IBM+Plex+Serif:wght@500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<div class="page">

    <header class="topbar">
        <div class="brand">
            <span class="brand-mark">CV</span>
            <div class="brand-text">
                <strong>CampusVérité</strong>
                <span>INSTI Lokossa &middot; UNSTIM &mdash; Département GEI &amp; Télécommunications</span>
            </div>
        </div>
        <nav class="topnav">
            <a href="#fil">Fil des avis</a>
            <a href="#soumettre" class="btn btn-primary btn-small">Déposer un avis</a>
        </nav>
    </header>

    <section class="hero">
        <span class="eyebrow">Registre N&deg;001 &mdash; Plateforme anonyme</span>
        <h1>La parole étudiante, consignée sans crainte ni filtre.</h1>
        <p>
            CampusVérité recueille les avis, coups de gueule et suggestions des étudiants
            concernant la vie à l'école. Aucun nom, aucun e-mail, aucune adresse IP n'est
            jamais demandé, enregistré ou affiché.
        </p>
        <div class="hero-actions">
            <a href="#soumettre" class="btn btn-primary">Déposer un avis</a>
            <button type="button" class="btn btn-ghost" data-open-charte>Lire la charte d'utilisation</button>
        </div>
    </section>

    <?php if (!empty($trending)): ?>
    <section class="panel trends" aria-labelledby="trends-title">
        <div class="panel-head">
            <h2 id="trends-title">Tendances du moment</h2>
            <p class="section-hint">Les problèmes les plus soutenus par la communauté (votes « Utile »).</p>
        </div>
        <ol class="trend-list">
            <?php foreach ($trending as $i => $row): ?>
                <?php
                $pct = $maxVotes > 0 ? max(8, (int) round(($row['votes'] / $maxVotes) * 100)) : 8;
                $excerpt = $row['content'];
                if (function_exists('mb_strlen')) {
                    if (mb_strlen($excerpt) > 90) {
                        $excerpt = mb_substr($excerpt, 0, 90) . '…';
                    }
                } elseif (strlen($excerpt) > 90) {
                    $excerpt = substr($excerpt, 0, 90) . '…';
                }
                ?>
                <li>
                    <span class="trend-rank">N&deg;<?= sprintf('%02d', $i + 1) ?></span>
                    <div class="trend-body">
                        <div class="trend-bar-track">
                            <div class="trend-bar" style="width: <?= $pct ?>%"></div>
                        </div>
                        <p class="trend-label">
                            <span class="trend-cat"><?= h(category_code($row['category'])) ?></span>
                            <?= h($excerpt) ?>
                        </p>
                    </div>
                    <span class="trend-votes"><?= (int) $row['votes'] ?> utile<?= $row['votes'] > 1 ? 's' : '' ?></span>
                </li>
            <?php endforeach; ?>
        </ol>
    </section>
    <?php endif; ?>

    <section class="panel filters" aria-label="Filtres du fil d'avis">
        <div class="panel-head">
            <h2>Fil des avis</h2>
            <p class="section-hint">Filtrez par catégorie ou par type de publication.</p>
        </div>

        <div class="filter-group">
            <span class="filter-label">Catégorie</span>
            <div class="filter-pills">
                <a class="pill <?= $activeCategory === '' ? 'is-active' : '' ?>" href="<?= h(filter_link('', $activeType)) ?>">Toutes</a>
                <?php foreach (CATEGORIES as $slug => $label): ?>
                    <a class="pill <?= $activeCategory === $slug ? 'is-active' : '' ?>" href="<?= h(filter_link($slug, $activeType)) ?>"><?= h($label) ?></a>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="filter-group">
            <span class="filter-label">Type</span>
            <div class="filter-pills">
                <a class="pill <?= $activeType === '' ? 'is-active' : '' ?>" href="<?= h(filter_link($activeCategory, '')) ?>">Tous</a>
                <?php foreach (TYPES as $slug => $label): ?>
                    <a class="pill <?= $activeType === $slug ? 'is-active' : '' ?>" href="<?= h(filter_link($activeCategory, $slug)) ?>"><?= h($label) ?></a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="feed" id="fil" aria-label="Fil d'avis">
        <?php if ($justPosted): ?>
            <div class="notice notice-success">Votre avis a été publié anonymement. Merci pour votre contribution.</div>
        <?php endif; ?>

        <?php if (empty($avis)): ?>
            <div class="empty-state">
                <p><strong>Aucun avis pour le moment.</strong></p>
                <p>Soyez la première personne à faire entendre sa voix &mdash; en toute confidentialité.</p>
            </div>
        <?php else: ?>
            <?php foreach ($avis as $row): ?>
                <?php $isGueule = $row['type'] === 'coup_de_gueule'; ?>
                <article class="card" data-id="<?= (int) $row['id'] ?>">
                    <div class="card-meta">
                        <span class="ref">Fiche N&deg;<?= sprintf('%05d', (int) $row['id']) ?></span>
                        <span class="time"><?= h(time_elapsed($row['created_at'])) ?></span>
                    </div>
                    <div class="card-tags">
                        <span class="stamp stamp-category"><?= h(category_code($row['category'])) ?> &middot; <?= h(category_label($row['category'])) ?></span>
                        <span class="stamp <?= $isGueule ? 'stamp-gueule' : 'stamp-suggestion' ?>"><?= h(type_label($row['type'])) ?></span>
                        <?php if ((int) $row['is_petition'] === 1): ?>
                            <span class="stamp stamp-petition">Pétition &mdash; seuil atteint</span>
                        <?php endif; ?>
                    </div>
                    <p class="card-content"><?= nl2br(h($row['content'])) ?></p>
                    <div class="card-actions">
                        <button type="button" class="action-btn vote-btn" data-action="vote" data-id="<?= (int) $row['id'] ?>">
                            <span class="vote-count"><?= (int) $row['votes'] ?></span>
                            <span>Utile</span>
                        </button>
                        <button type="button" class="action-btn report-btn" data-action="report" data-id="<?= (int) $row['id'] ?>">
                            Signaler
                        </button>
                    </div>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>

    <section class="panel submit-section" id="soumettre" aria-labelledby="submit-title">
        <div class="panel-head">
            <h2 id="submit-title">Déposer un avis</h2>
            <p class="section-hint">Votre message est publié sans aucune information permettant de vous identifier.</p>
        </div>

        <?php if ($errorMessage !== ''): ?>
            <div class="notice notice-error"><?= h($errorMessage) ?></div>
        <?php endif; ?>

        <form method="post" action="submit.php" id="avis-form">
            <div class="form-grid">
                <label class="field">
                    <span class="field-label">Catégorie</span>
                    <select name="category" required>
                        <option value="" disabled selected>Choisir une catégorie</option>
                        <?php foreach (CATEGORIES as $slug => $label): ?>
                            <option value="<?= h($slug) ?>"><?= h($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>

                <fieldset class="field field-type">
                    <span class="field-label">Type de publication</span>
                    <div class="type-toggle">
                        <?php foreach (TYPES as $slug => $label): ?>
                            <label class="type-option">
                                <input type="radio" name="type" value="<?= h($slug) ?>" required>
                                <span><?= h($label) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </fieldset>
            </div>

            <label class="field">
                <span class="field-label">Votre message</span>
                <textarea name="content" rows="5" maxlength="1000" placeholder="Décrivez la situation ou votre suggestion, de manière factuelle et respectueuse…" required></textarea>
            </label>

            <label class="charte-check">
                <input type="checkbox" name="charte_accepted" id="charte-checkbox" required>
                <span>J'ai lu et j'accepte la <button type="button" class="link-btn" data-open-charte>charte d'utilisation</button>.</span>
            </label>

            <div class="submit-row">
                <button type="submit" class="btn btn-primary">Publier anonymement</button>
                <p class="form-note">Aucune donnée d'identification (nom, prénom, e-mail, adresse IP) n'est collectée ni affichée.</p>
            </div>
        </form>
    </section>

    <footer class="site-footer">
        <p>CampusVérité &mdash; Projet étudiant, INSTI Lokossa / UNSTIM &mdash; Département GEI &amp; Télécommunications &hearts;.</p>
    </footer>
</div>

<div class="modal-overlay" id="charte-modal" hidden>
    <div class="modal-card" role="dialog" aria-modal="true" aria-labelledby="charte-title">
        <h2 id="charte-title">Charte d'utilisation</h2>
        <ol class="charte-rules">
            <li>CampusVérité est un espace d'expression anonyme : aucune information permettant de vous identifier ne doit être saisie dans votre message (nom, surnom, numéro, etc.).</li>
            <li>Les avis doivent rester factuels, constructifs et respectueux, même lorsqu'ils décrivent un problème ou une frustration.</li>
            <li>Tout contenu insultant, discriminatoire, diffamatoire ou visant nommément une personne est strictement interdit et pourra être signalé puis masqué.</li>
            <li>Le vote « Utile » sert à indiquer qu'un avis reflète une situation partagée par plusieurs étudiants &mdash; pas à exprimer une opinion personnelle sur son auteur.</li>
            <li>Le bouton « Signaler » permet à la communauté de remonter un contenu inapproprié ; au-delà d'un certain nombre de signalements, l'avis est automatiquement retiré du fil public.</li>
            <li>L'administration peut consulter les avis publiés pour améliorer la vie à l'école, mais ne dispose d'aucun moyen d'en retrouver l'auteur.</li>
        </ol>
        <div class="modal-actions">
            <button type="button" class="btn btn-primary" data-close-charte>J'ai compris</button>
        </div>
    </div>
</div>

<script src="assets/script.js"></script>
</body>
</html>
