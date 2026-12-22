
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../serveur/bdd.php';

// ======================================================
// 1. AUTHENTIFICATION ET SECURITE
// ======================================================

if (empty($_SESSION['super_admin_id'])) {
    header('Location: login_administrateur.php');
    exit;
}

// Expiration de session : 30 minutes
if (
    empty($_SESSION['super_admin_last_activity']) ||
    time() - (int) $_SESSION['super_admin_last_activity'] > 1800
) {
    $_SESSION = [];
    session_destroy();

    header('Location: login_administrateur.php?timeout=1');
    exit;
}

$admin_id = (int) $_SESSION['super_admin_id'];

// Vérifier le compte connecté
$stmt = mysqli_prepare(
    $conn,
    "SELECT Id, Prenom, Nom, Identifiant, Statut
     FROM administrateurs_generaux
     WHERE Id = ?
     LIMIT 1"
);

if (!$stmt) {
    die('Erreur lors de la vérification du compte administrateur.');
}

mysqli_stmt_bind_param($stmt, 'i', $admin_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$admin_connecte = $result ? mysqli_fetch_assoc($result) : null;

mysqli_stmt_close($stmt);

if (!$admin_connecte || (int) $admin_connecte['Statut'] !== 1) {
    $_SESSION = [];
    session_destroy();

    header('Location: login_administrateur.php');
    exit;
}

// Actualisation de la session
$_SESSION['super_admin_last_activity'] = time();
$_SESSION['super_admin_prenom'] = $admin_connecte['Prenom'];
$_SESSION['super_admin_nom'] = $admin_connecte['Nom'];

// Protection CSRF
if (empty($_SESSION['csrf_super_admins'])) {
    $_SESSION['csrf_super_admins'] = bin2hex(random_bytes(32));
}

$message = '';
$message_type = 'info';

// ======================================================
// 2. TRAITEMENT DES FORMULAIRES
// ======================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $csrf_session = $_SESSION['csrf_super_admins'] ?? '';
    $csrf_formulaire = $_POST['csrf_token'] ?? '';

    if (
        !is_string($csrf_formulaire) ||
        !hash_equals($csrf_session, $csrf_formulaire)
    ) {
        $message = 'Formulaire expiré. Rechargez la page.';
        $message_type = 'danger';

    } else {

        $action = $_POST['action'] ?? '';

        // --------------------------------------------------
        // A. AJOUTER UN SUPER ADMINISTRATEUR
        // --------------------------------------------------

        if ($action === 'ajouter') {

            $prenom = trim($_POST['prenom'] ?? '');
            $nom = trim($_POST['nom'] ?? '');
            $identifiant = trim($_POST['identifiant'] ?? '');
            $password = $_POST['password'] ?? '';

            if (
                $prenom === '' ||
                $nom === '' ||
                $identifiant === '' ||
                $password === ''
            ) {
                $message = 'Tous les champs sont obligatoires.';
                $message_type = 'danger';

            } elseif (
                mb_strlen($prenom, 'UTF-8') > 120 ||
                mb_strlen($nom, 'UTF-8') > 120 ||
                mb_strlen($identifiant, 'UTF-8') > 190 ||
                mb_strlen($password, 'UTF-8') < 4
            ) {
                $message = 'Vérifiez les longueurs des champs. Le mot de passe doit contenir au moins 4 caractères.';
                $message_type = 'danger';

            } else {

                $hash = password_hash($password, PASSWORD_DEFAULT);

                $stmt = mysqli_prepare(
                    $conn,
                    "INSERT INTO administrateurs_generaux
                    (Prenom, Nom, Identifiant, Password, Statut)
                    VALUES (?, ?, ?, ?, 1)"
                );

                if (!$stmt) {

                    $message = 'Erreur lors de la préparation de la création.';
                    $message_type = 'danger';

                } else {

                    mysqli_stmt_bind_param(
                        $stmt,
                        'ssss',
                        $prenom,
                        $nom,
                        $identifiant,
                        $hash
                    );

                    if (mysqli_stmt_execute($stmt)) {

                        $message = 'Super administrateur créé avec succès.';
                        $message_type = 'success';

                    } else {

                        $message = mysqli_stmt_errno($stmt) === 1062
                            ? 'Cet identifiant est déjà utilisé.'
                            : 'Impossible de créer ce compte.';

                        $message_type = 'danger';
                    }

                    mysqli_stmt_close($stmt);
                }
            }

        // --------------------------------------------------
        // B. MODIFIER UN SUPER ADMINISTRATEUR
        // --------------------------------------------------

        } elseif ($action === 'modifier') {

            $id = (int) ($_POST['id'] ?? 0);
            $prenom = trim($_POST['prenom'] ?? '');
            $nom = trim($_POST['nom'] ?? '');
            $identifiant = trim($_POST['identifiant'] ?? '');

            if (
                $id <= 0 ||
                $prenom === '' ||
                $nom === '' ||
                $identifiant === ''
            ) {
                $message = 'Informations de modification invalides.';
                $message_type = 'danger';

            } elseif (
                mb_strlen($prenom, 'UTF-8') > 120 ||
                mb_strlen($nom, 'UTF-8') > 120 ||
                mb_strlen($identifiant, 'UTF-8') > 190
            ) {
                $message = 'Un des champs dépasse la longueur autorisée.';
                $message_type = 'danger';

            } else {

                $stmt = mysqli_prepare(
                    $conn,
                    "UPDATE administrateurs_generaux
                     SET Prenom = ?, Nom = ?, Identifiant = ?
                     WHERE Id = ?"
                );

                if (!$stmt) {

                    $message = 'Erreur lors de la préparation de la modification.';
                    $message_type = 'danger';

                } else {

                    mysqli_stmt_bind_param(
                        $stmt,
                        'sssi',
                        $prenom,
                        $nom,
                        $identifiant,
                        $id
                    );

                    if (mysqli_stmt_execute($stmt)) {

                        $message = 'Informations modifiées avec succès.';
                        $message_type = 'success';

                        if ($id === $admin_id) {
                            $_SESSION['super_admin_prenom'] = $prenom;
                            $_SESSION['super_admin_nom'] = $nom;
                        }

                    } else {

                        $message = mysqli_stmt_errno($stmt) === 1062
                            ? 'Cet identifiant est déjà utilisé.'
                            : 'Erreur lors de la modification.';

                        $message_type = 'danger';
                    }

                    mysqli_stmt_close($stmt);
                }
            }

        // --------------------------------------------------
        // C. MODIFIER LE MOT DE PASSE
        // --------------------------------------------------

        } elseif ($action === 'mot_de_passe') {

            $id = (int) ($_POST['id'] ?? 0);
            $password = $_POST['password'] ?? '';

            if (
                $id <= 0 ||
                !is_string($password) ||
                mb_strlen($password, 'UTF-8') < 4
            ) {
                $message = 'Le nouveau mot de passe doit contenir au moins 4 caractères.';
                $message_type = 'danger';

            } else {

                $hash = password_hash($password, PASSWORD_DEFAULT);

                $stmt = mysqli_prepare(
                    $conn,
                    "UPDATE administrateurs_generaux
                     SET Password = ?
                     WHERE Id = ?"
                );

                if (!$stmt) {

                    $message = 'Erreur lors de la préparation du changement de mot de passe.';
                    $message_type = 'danger';

                } else {

                    mysqli_stmt_bind_param(
                        $stmt,
                        'si',
                        $hash,
                        $id
                    );

                    if (
                        mysqli_stmt_execute($stmt) &&
                        mysqli_stmt_affected_rows($stmt) >= 0
                    ) {
                        $message = 'Mot de passe modifié avec succès.';
                        $message_type = 'success';
                    } else {
                        $message = 'Impossible de modifier le mot de passe.';
                        $message_type = 'danger';
                    }

                    mysqli_stmt_close($stmt);
                }
            }

        // --------------------------------------------------
        // D. ACTIVER OU SUSPENDRE UN COMPTE
        // --------------------------------------------------

        } elseif ($action === 'statut') {

            $id = (int) ($_POST['id'] ?? 0);
            $statut = (int) ($_POST['statut'] ?? -1);

            if (
                $id <= 0 ||
                !in_array($statut, [0, 1], true)
            ) {
                $message = 'Demande invalide.';
                $message_type = 'danger';

            } elseif ($id === $admin_id && $statut === 0) {

                $message = 'Vous ne pouvez pas suspendre votre propre compte.';
                $message_type = 'warning';

            } else {

                try {

                    mysqli_begin_transaction($conn);

                    // Verrouiller les comptes actifs
                    $check = mysqli_prepare(
                        $conn,
                        "SELECT Id
                         FROM administrateurs_generaux
                         WHERE Statut = 1
                         FOR UPDATE"
                    );

                    if (!$check) {
                        throw new Exception('Erreur lors de la vérification des comptes actifs.');
                    }

                    mysqli_stmt_execute($check);

                    $r = mysqli_stmt_get_result($check);
                    $comptes_actifs = [];

                    while ($row = mysqli_fetch_assoc($r)) {
                        $comptes_actifs[] = (int) $row['Id'];
                    }

                    mysqli_stmt_close($check);

                    // Vérifier l'existence du compte
                    $verif = mysqli_prepare(
                        $conn,
                        "SELECT Id
                         FROM administrateurs_generaux
                         WHERE Id = ?
                         LIMIT 1"
                    );

                    if (!$verif) {
                        throw new Exception('Erreur lors de la vérification du compte.');
                    }

                    mysqli_stmt_bind_param($verif, 'i', $id);
                    mysqli_stmt_execute($verif);

                    $res_verif = mysqli_stmt_get_result($verif);
                    $compte_existe = mysqli_fetch_assoc($res_verif);

                    mysqli_stmt_close($verif);

                    if (!$compte_existe) {
                        throw new Exception('Ce super administrateur n’existe pas.');
                    }

                    // Empêcher la suspension du dernier compte actif
                    if (
                        $statut === 0 &&
                        in_array($id, $comptes_actifs, true)
                    ) {

                        $autres_actifs = array_filter(
                            $comptes_actifs,
                            function ($compte_id) use ($id) {
                                return $compte_id !== $id;
                            }
                        );

                        if (count($autres_actifs) < 1) {
                            throw new Exception(
                                'Impossible de suspendre le dernier super administrateur actif.'
                            );
                        }
                    }

                    $stmt = mysqli_prepare(
                        $conn,
                        "UPDATE administrateurs_generaux
                         SET Statut = ?
                         WHERE Id = ?"
                    );

                    if (!$stmt) {
                        throw new Exception('Erreur lors de la préparation du changement de statut.');
                    }

                    mysqli_stmt_bind_param(
                        $stmt,
                        'ii',
                        $statut,
                        $id
                    );

                    if (!mysqli_stmt_execute($stmt)) {
                        mysqli_stmt_close($stmt);
                        throw new Exception('Modification du statut impossible.');
                    }

                    mysqli_stmt_close($stmt);

                    mysqli_commit($conn);

                    $message = $statut === 1
                        ? 'Compte activé avec succès.'
                        : 'Compte suspendu avec succès.';

                    $message_type = 'success';

                } catch (Throwable $e) {

                    mysqli_rollback($conn);

                    $message = $e->getMessage();
                    $message_type = 'danger';
                }
            }

        // --------------------------------------------------
        // E. SUPPRIMER UN SUPER ADMINISTRATEUR
        // --------------------------------------------------

        } elseif ($action === 'supprimer') {

            $id = (int) ($_POST['id'] ?? 0);

            if ($id <= 0) {

                $message = 'Identifiant invalide.';
                $message_type = 'danger';

            } elseif ($id === $admin_id) {

                $message = 'Vous ne pouvez pas supprimer votre propre compte.';
                $message_type = 'warning';

            } else {

                try {

                    mysqli_begin_transaction($conn);

                    // Verrouiller les comptes actifs
                    $check = mysqli_prepare(
                        $conn,
                        "SELECT Id
                         FROM administrateurs_generaux
                         WHERE Statut = 1
                         FOR UPDATE"
                    );

                    if (!$check) {
                        throw new Exception('Erreur lors de la vérification des comptes actifs.');
                    }

                    mysqli_stmt_execute($check);

                    $r = mysqli_stmt_get_result($check);
                    $comptes_actifs = [];

                    while ($row = mysqli_fetch_assoc($r)) {
                        $comptes_actifs[] = (int) $row['Id'];
                    }

                    mysqli_stmt_close($check);

                    // Vérifier l'existence du compte
                    $verif = mysqli_prepare(
                        $conn,
                        "SELECT Id
                         FROM administrateurs_generaux
                         WHERE Id = ?
                         LIMIT 1"
                    );

                    if (!$verif) {
                        throw new Exception('Erreur lors de la vérification du compte.');
                    }

                    mysqli_stmt_bind_param($verif, 'i', $id);
                    mysqli_stmt_execute($verif);

                    $res_verif = mysqli_stmt_get_result($verif);
                    $compte_existe = mysqli_fetch_assoc($res_verif);

                    mysqli_stmt_close($verif);

                    if (!$compte_existe) {
                        throw new Exception('Ce super administrateur n’existe pas.');
                    }

                    // Protéger le dernier administrateur actif
                    if (in_array($id, $comptes_actifs, true)) {

                        $autres_actifs = array_filter(
                            $comptes_actifs,
                            function ($compte_id) use ($id) {
                                return $compte_id !== $id;
                            }
                        );

                        if (count($autres_actifs) < 1) {
                            throw new Exception(
                                'Impossible de supprimer le dernier super administrateur actif.'
                            );
                        }
                    }

                    $stmt = mysqli_prepare(
                        $conn,
                        "DELETE FROM administrateurs_generaux
                         WHERE Id = ?"
                    );

                    if (!$stmt) {
                        throw new Exception('Erreur lors de la préparation de la suppression.');
                    }

                    mysqli_stmt_bind_param($stmt, 'i', $id);

                    if (!mysqli_stmt_execute($stmt)) {
                        mysqli_stmt_close($stmt);
                        throw new Exception('Suppression impossible.');
                    }

                    if (mysqli_stmt_affected_rows($stmt) !== 1) {
                        mysqli_stmt_close($stmt);
                        throw new Exception('Aucun compte n’a été supprimé.');
                    }

                    mysqli_stmt_close($stmt);

                    mysqli_commit($conn);

                    $message = 'Super administrateur supprimé avec succès.';
                    $message_type = 'success';

                } catch (Throwable $e) {

                    mysqli_rollback($conn);

                    $message = $e->getMessage();
                    $message_type = 'danger';
                }
            }
        }
    }
}

// ======================================================
// 3. CHARGEMENT DES SUPER ADMINISTRATEURS
// ======================================================

$result = mysqli_query(
    $conn,
    "SELECT Id, Prenom, Nom, Identifiant, Statut, Date_creation
     FROM administrateurs_generaux
     ORDER BY Id DESC"
);

$administrateurs = [];

if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $administrateurs[] = $row;
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<body>

<div class="container-fluid py-4 px-lg-5">

    <!-- EN-TETE -->

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">

        <div>

            <h1 class="h3 mb-1">
                Gestion des super administrateurs
            </h1>

            <p class="text-muted mb-0">
                Connecté :
                <?= htmlspecialchars(
                    $admin_connecte['Prenom'] . ' ' . $admin_connecte['Nom'],
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>
            </p>

        </div>

        <div class="d-flex gap-2 flex-wrap">

            <a href="accueil_administrateur.php"
               class="btn btn-outline-secondary">

                <i class="bi bi-arrow-left"></i>
                Retour

            </a>

            <a href="deconnexion_administrateur.php"
               class="btn btn-outline-danger">

                <i class="bi bi-box-arrow-right"></i>
                Déconnexion

            </a>

        </div>

    </div>

    <!-- MESSAGES -->

    <?php if ($message !== ''): ?>

        <div class="alert alert-<?= htmlspecialchars($message_type, ENT_QUOTES, 'UTF-8') ?> alert-dismissible fade show">

            <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>

            <button type="button"
                    class="btn-close"
                    data-bs-dismiss="alert"
                    aria-label="Fermer">
            </button>

        </div>

    <?php endif; ?>


    <!-- FORMULAIRE AJOUT -->

    <div class="card shadow-sm mb-4">

        <div class="card-header fw-semibold">

            <i class="bi bi-person-plus"></i>
            Ajouter un super administrateur

        </div>

        <div class="card-body">

            <form method="post"
                  autocomplete="off"
                  class="row g-3">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars($_SESSION['csrf_super_admins'], ENT_QUOTES, 'UTF-8') ?>"
                >

                <input
                    type="hidden"
                    name="action"
                    value="ajouter"
                >

                <div class="col-md-3">

                    <label class="form-label">
                        Prénom *
                    </label>

                    <input
                        type="text"
                        name="prenom"
                        class="form-control"
                        maxlength="120"
                        required
                    >

                </div>

                <div class="col-md-3">

                    <label class="form-label">
                        Nom *
                    </label>

                    <input
                        type="text"
                        name="nom"
                        class="form-control"
                        maxlength="120"
                        required
                    >

                </div>

                <div class="col-md-3">

                    <label class="form-label">
                        Identifiant *
                    </label>

                    <input
                        type="text"
                        name="identifiant"
                        class="form-control"
                        maxlength="190"
                        autocomplete="off"
                        required
                    >

                </div>

                <div class="col-md-3">

                    <label class="form-label">
                        Mot de passe *
                    </label>

                    <div class="input-group">

                        <input
                            type="password"
                            name="password"
                            class="form-control champ-password"
                            minlength="4"
                            autocomplete="new-password"
                            placeholder="4 caractères minimum"
                            required
                        >

                        <button
                            class="btn btn-outline-secondary"
                            type="button"
                            onclick="afficherMasquerMotDePasse(this)"
                            title="Afficher ou masquer le mot de passe"
                        >
                            <i class="bi bi-eye"></i>
                        </button>

                    </div>

                </div>

                <div class="col-12">

                    <button class="btn btn-warning" type="submit">

                        <i class="bi bi-plus-circle"></i>
                        Créer le compte

                    </button>

                </div>

            </form>

        </div>

    </div>


    <!-- LISTE DES ADMINISTRATEURS -->

    <div class="card shadow-sm">

        <div class="card-header fw-semibold">

            <i class="bi bi-people"></i>

            Liste des super administrateurs
            (<?= count($administrateurs) ?>)

        </div>

        <div class="table-responsive">

            <table class="table table-bordered table-hover align-middle mb-0">

                <thead class="table-light">

                    <tr>

                        <th>ID</th>
                        <th>Prénom et nom</th>
                        <th>Identifiant</th>
                        <th>Statut</th>
                        <th>Date de création</th>
                        <th class="text-end">Actions</th>

                    </tr>

                </thead>

                <tbody>

                <?php if (!$administrateurs): ?>

                    <tr>

                        <td colspan="6"
                            class="text-center text-muted py-4">

                            Aucun super administrateur.

                        </td>

                    </tr>

                <?php endif; ?>


                <?php foreach ($administrateurs as $a): ?>

                    <?php $id_admin = (int) $a['Id']; ?>

                    <!-- LIGNE PRINCIPALE -->

                    <tr>

                        <td>
                            <?= $id_admin ?>
                        </td>

                        <td>

                            <strong>
                                <?= htmlspecialchars(
                                    $a['Prenom'] . ' ' . $a['Nom'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </strong>

                            <?php if ($id_admin === $admin_id): ?>

                                <span class="badge text-bg-primary">
                                    Vous
                                </span>

                            <?php endif; ?>

                        </td>

                        <td>
                            <?= htmlspecialchars(
                                $a['Identifiant'],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>
                        </td>

                        <td>

                            <?php if ((int) $a['Statut'] === 1): ?>

                                <span class="badge text-bg-success">
                                    Actif
                                </span>

                            <?php else: ?>

                                <span class="badge text-bg-danger">
                                    Suspendu
                                </span>

                            <?php endif; ?>

                        </td>

                        <td>
                            <?= htmlspecialchars(
                                $a['Date_creation'],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>
                        </td>

                        <td class="text-end">

                            <!-- MODIFIER -->

                            <button
                                class="btn btn-sm btn-outline-primary"
                                type="button"
                                data-bs-toggle="collapse"
                                data-bs-target="#modifier<?= $id_admin ?>"
                                title="Modifier les informations"
                            >

                                <i class="bi bi-pencil"></i>

                            </button>


                            <!-- MOT DE PASSE -->

                            <button
                                class="btn btn-sm btn-outline-warning"
                                type="button"
                                data-bs-toggle="collapse"
                                data-bs-target="#password<?= $id_admin ?>"
                                title="Modifier le mot de passe"
                            >

                                <i class="bi bi-key"></i>

                            </button>


                            <?php if ($id_admin !== $admin_id): ?>

                                <!-- ACTIVER / SUSPENDRE -->

                                <form
                                    method="post"
                                    class="d-inline"
                                    onsubmit="return confirm('Confirmer cette modification du statut ?');"
                                >

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= htmlspecialchars($_SESSION['csrf_super_admins'], ENT_QUOTES, 'UTF-8') ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="action"
                                        value="statut"
                                    >

                                    <input
                                        type="hidden"
                                        name="id"
                                        value="<?= $id_admin ?>"
                                    >

                                    <?php if ((int) $a['Statut'] === 1): ?>

                                        <input
                                            type="hidden"
                                            name="statut"
                                            value="0"
                                        >

                                        <button
                                            class="btn btn-sm btn-outline-danger"
                                            type="submit"
                                            title="Suspendre"
                                        >

                                            <i class="bi bi-pause-circle"></i>

                                        </button>

                                    <?php else: ?>

                                        <input
                                            type="hidden"
                                            name="statut"
                                            value="1"
                                        >

                                        <button
                                            class="btn btn-sm btn-outline-success"
                                            type="submit"
                                            title="Activer"
                                        >

                                            <i class="bi bi-check-circle"></i>

                                        </button>

                                    <?php endif; ?>

                                </form>


                                <!-- SUPPRIMER -->

                                <form
                                    method="post"
                                    class="d-inline"
                                    onsubmit="return confirm('Attention : supprimer définitivement ce compte ?');"
                                >

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= htmlspecialchars($_SESSION['csrf_super_admins'], ENT_QUOTES, 'UTF-8') ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="action"
                                        value="supprimer"
                                    >

                                    <input
                                        type="hidden"
                                        name="id"
                                        value="<?= $id_admin ?>"
                                    >

                                    <button
                                        class="btn btn-sm btn-outline-danger"
                                        type="submit"
                                        title="Supprimer"
                                    >

                                        <i class="bi bi-trash"></i>

                                    </button>

                                </form>

                            <?php endif; ?>

                        </td>

                    </tr>


                    <!-- FORMULAIRE MODIFICATION -->

                    <tr class="collapse"
                        id="modifier<?= $id_admin ?>">

                        <td colspan="6">

                            <form method="post"
                                  class="row g-2">

                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?= htmlspecialchars($_SESSION['csrf_super_admins'], ENT_QUOTES, 'UTF-8') ?>"
                                >

                                <input
                                    type="hidden"
                                    name="action"
                                    value="modifier"
                                >

                                <input
                                    type="hidden"
                                    name="id"
                                    value="<?= $id_admin ?>"
                                >

                                <div class="col-md-3">

                                    <input
                                        type="text"
                                        class="form-control"
                                        name="prenom"
                                        maxlength="120"
                                        value="<?= htmlspecialchars($a['Prenom'], ENT_QUOTES, 'UTF-8') ?>"
                                        placeholder="Prénom"
                                        required
                                    >

                                </div>

                                <div class="col-md-3">

                                    <input
                                        type="text"
                                        class="form-control"
                                        name="nom"
                                        maxlength="120"
                                        value="<?= htmlspecialchars($a['Nom'], ENT_QUOTES, 'UTF-8') ?>"
                                        placeholder="Nom"
                                        required
                                    >

                                </div>

                                <div class="col-md-4">

                                    <input
                                        type="text"
                                        class="form-control"
                                        name="identifiant"
                                        maxlength="190"
                                        value="<?= htmlspecialchars($a['Identifiant'], ENT_QUOTES, 'UTF-8') ?>"
                                        placeholder="Identifiant"
                                        required
                                    >

                                </div>

                                <div class="col-md-2">

                                    <button
                                        type="submit"
                                        class="btn btn-primary w-100"
                                    >

                                        Enregistrer

                                    </button>

                                </div>

                            </form>

                        </td>

                    </tr>


                    <!-- FORMULAIRE MOT DE PASSE -->

                    <tr class="collapse"
                        id="password<?= $id_admin ?>">

                        <td colspan="6">

                            <form method="post"
                                  autocomplete="off"
                                  class="row g-2">

                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?= htmlspecialchars($_SESSION['csrf_super_admins'], ENT_QUOTES, 'UTF-8') ?>"
                                >

                                <input
                                    type="hidden"
                                    name="action"
                                    value="mot_de_passe"
                                >

                                <input
                                    type="hidden"
                                    name="id"
                                    value="<?= $id_admin ?>"
                                >

                                <div class="col-md-9">

                                    <div class="input-group">

                                        <input
                                            type="password"
                                            name="password"
                                            class="form-control champ-password"
                                            minlength="4"
                                            autocomplete="new-password"
                                            placeholder="Nouveau mot de passe (4 caractères minimum)"
                                            required
                                        >

                                        <button
                                            class="btn btn-outline-secondary"
                                            type="button"
                                            onclick="afficherMasquerMotDePasse(this)"
                                            title="Afficher ou masquer le mot de passe"
                                        >

                                            <i class="bi bi-eye"></i>

                                        </button>

                                    </div>

                                </div>

                                <div class="col-md-3">

                                    <button
                                        type="submit"
                                        class="btn btn-warning w-100"
                                    >

                                        Modifier le mot de passe

                                    </button>

                                </div>

                            </form>

                        </td>

                    </tr>

                <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>


<!-- ======================================================
     JAVASCRIPT
====================================================== -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js"></script>

<script>
function afficherMasquerMotDePasse(bouton) {

    const groupe = bouton.closest('.input-group');

    if (!groupe) {
        return;
    }

    const champ = groupe.querySelector('.champ-password');
    const icone = bouton.querySelector('i');

    if (!champ || !icone) {
        return;
    }

    if (champ.type === 'password') {

        champ.type = 'text';

        icone.classList.remove('bi-eye');
        icone.classList.add('bi-eye-slash');

    } else {

        champ.type = 'password';

        icone.classList.remove('bi-eye-slash');
        icone.classList.add('bi-eye');

    }
}
</script>

</body>
</html>
