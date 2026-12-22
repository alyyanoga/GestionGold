
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../serveur/bdd.php';

// ======================================================
// 1. AUTHENTIFICATION DE L'ADMINISTRATEUR GENERAL
// ======================================================

if (empty($_SESSION['super_admin_id'])) {
    header('Location: login_administrateur.php');
    exit;
}

if (
    empty($_SESSION['super_admin_last_activity']) ||
    (time() - (int)$_SESSION['super_admin_last_activity']) > 1800
) {
    $_SESSION = [];
    session_destroy();
    header('Location: login_administrateur.php?timeout=1');
    exit;
}

$admin_id = (int)$_SESSION['super_admin_id'];

$stmt = mysqli_prepare(
    $conn,
    "SELECT Id, Statut
     FROM administrateurs_generaux
     WHERE Id = ?
     LIMIT 1"
);

if (!$stmt) {
    http_response_code(500);
    exit('Erreur de vérification administrateur.');
}

mysqli_stmt_bind_param($stmt, 'i', $admin_id);
mysqli_stmt_execute($stmt);

$result_admin = mysqli_stmt_get_result($stmt);
$admin = $result_admin ? mysqli_fetch_assoc($result_admin) : null;

mysqli_stmt_close($stmt);

if (!$admin || (int)$admin['Statut'] !== 1) {
    $_SESSION = [];
    session_destroy();
    header('Location: login_administrateur.php');
    exit;
}

$_SESSION['super_admin_last_activity'] = time();


// ======================================================
// 2. PROTECTION CSRF
// ======================================================

if (empty($_SESSION['csrf_saas'])) {
    $_SESSION['csrf_saas'] = bin2hex(random_bytes(32));
}

$message = '';
$message_type = 'info';


// ======================================================
// 3. IDENTIFIANT DE L'ENTREPRISE
// ======================================================

$company_id = (int)($_GET['id'] ?? $_POST['company_id'] ?? 0);

if ($company_id <= 0) {
    header('Location: accueil_administrateur.php');
    exit;
}


// ======================================================
// 4. FONCTION DE TELECHARGEMENT DES IMAGES
// ======================================================

function telechargerImageModification($champ, $company_id, &$nouveaux_fichiers)
{
    if (
        !isset($_FILES[$champ]) ||
        $_FILES[$champ]['error'] === UPLOAD_ERR_NO_FILE
    ) {
        return null;
    }

    if ($_FILES[$champ]['error'] !== UPLOAD_ERR_OK) {
        throw new Exception("Erreur de téléchargement : " . $champ);
    }

    if ($_FILES[$champ]['size'] > 3 * 1024 * 1024) {
        throw new Exception("L'image " . $champ . " dépasse 3 Mo.");
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($_FILES[$champ]['tmp_name']);

    $extensions = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png'
    ];

    if (
        !isset($extensions[$mime]) ||
        !getimagesize($_FILES[$champ]['tmp_name'])
    ) {
        throw new Exception(
            "Format non autorisé pour " . $champ . ". Utilisez JPG ou PNG."
        );
    }

    $dossier = __DIR__ . '/../uploads/entreprises/' . (int)$company_id . '/';

    if (!is_dir($dossier)) {
        if (!mkdir($dossier, 0755, true)) {
            throw new Exception("Impossible de créer le dossier des images.");
        }
    }

    $nom_fichier = $champ . '_' . bin2hex(random_bytes(8)) . '.' . $extensions[$mime];

    $destination = $dossier . $nom_fichier;

    if (!move_uploaded_file($_FILES[$champ]['tmp_name'], $destination)) {
        throw new Exception("Impossible d'enregistrer " . $champ . ".");
    }

    $nouveaux_fichiers[] = $destination;

    return 'uploads/entreprises/' . (int)$company_id . '/' . $nom_fichier;
}


// ======================================================
// 5. RECUPERATION DES INFORMATIONS ACTUELLES
// ======================================================

$stmt = mysqli_prepare(
    $conn,
    "SELECT *
     FROM entreprises
     WHERE id = ?
     LIMIT 1"
);

if (!$stmt) {
    http_response_code(500);
    exit('Erreur de préparation de la recherche.');
}

mysqli_stmt_bind_param($stmt, 'i', $company_id);
mysqli_stmt_execute($stmt);

$resultat = mysqli_stmt_get_result($stmt);
$entreprise = $resultat ? mysqli_fetch_assoc($resultat) : null;

mysqli_stmt_close($stmt);

if (!$entreprise) {
    header('Location: accueil_administrateur.php');
    exit;
}


// ======================================================
// 6. TRAITEMENT DE LA MODIFICATION
// ======================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals(
        $_SESSION['csrf_saas'],
        $_POST['csrf_token'] ?? ''
    )) {

        $message = 'Le formulaire a expiré. Rechargez la page.';
        $message_type = 'danger';

    } else {

        $nom = trim($_POST['nom'] ?? '');
        $code = strtoupper(trim($_POST['code'] ?? ''));

        $responsable = trim($_POST['responsable'] ?? '');
        $activite = trim($_POST['activite'] ?? '');
        $adresse = trim($_POST['adresse'] ?? '');

        $telephone1 = trim($_POST['telephone1'] ?? '');
        $telephone2 = trim($_POST['telephone2'] ?? '');
        $telephone3 = trim($_POST['telephone3'] ?? '');

        $email = trim($_POST['email'] ?? '');

        if ($nom === '' || $code === '') {

            $message = 'Le nom et le code de l’entreprise sont obligatoires.';
            $message_type = 'danger';

        } elseif (strlen($nom) > 255 || strlen($code) > 50) {

            $message = 'Le nom ou le code dépasse la longueur autorisée.';
            $message_type = 'danger';

        } elseif (
            strlen($responsable) > 255 ||
            strlen($activite) > 255 ||
            strlen($adresse) > 255 ||
            strlen($telephone1) > 30 ||
            strlen($telephone2) > 30 ||
            strlen($telephone3) > 30 ||
            strlen($email) > 150
        ) {

            $message = 'Un ou plusieurs champs dépassent la longueur autorisée.';
            $message_type = 'danger';

        } elseif (
            $email !== '' &&
            !filter_var($email, FILTER_VALIDATE_EMAIL)
        ) {

            $message = 'Adresse e-mail invalide.';
            $message_type = 'danger';

        } else {

            // Vérifier que le code n'est pas utilisé par une autre entreprise.

            $stmt = mysqli_prepare(
                $conn,
                "SELECT id
                 FROM entreprises
                 WHERE code = ? AND id <> ?
                 LIMIT 1"
            );

            if (!$stmt) {
                $message = 'Impossible de vérifier le code entreprise.';
                $message_type = 'danger';

            } else {

                mysqli_stmt_bind_param($stmt, 'si', $code, $company_id);
                mysqli_stmt_execute($stmt);

                $res_code = mysqli_stmt_get_result($stmt);
                $code_existant = $res_code ? mysqli_fetch_assoc($res_code) : null;

                mysqli_stmt_close($stmt);

                if ($code_existant) {

                    $message = 'Ce code est déjà utilisé par une autre entreprise.';
                    $message_type = 'danger';

                } else {

                    $nouveaux_fichiers = [];
                    $anciens_fichiers = [];

                    // Conserver les anciennes images par défaut.

                    $logo1 = $entreprise['logo1'] ?? null;
                    $logo2 = $entreprise['logo2'] ?? null;
                    $image_fond = $entreprise['image_fond'] ?? null;

                    try {

                        // Télécharger uniquement les nouvelles images sélectionnées.

                        $nouveau_logo1 = telechargerImageModification(
                            'logo1',
                            $company_id,
                            $nouveaux_fichiers
                        );

                        $nouveau_logo2 = telechargerImageModification(
                            'logo2',
                            $company_id,
                            $nouveaux_fichiers
                        );

                        $nouvelle_image_fond = telechargerImageModification(
                            'image_fond',
                            $company_id,
                            $nouveaux_fichiers
                        );

                        if ($nouveau_logo1 !== null) {
                            $logo1 = $nouveau_logo1;
                        }

                        if ($nouveau_logo2 !== null) {
                            $logo2 = $nouveau_logo2;
                        }

                        if ($nouvelle_image_fond !== null) {
                            $image_fond = $nouvelle_image_fond;
                        }

                        // Préparer les anciens fichiers à supprimer
                        // uniquement après la réussite de la mise à jour.

                        if ($nouveau_logo1 !== null && !empty($entreprise['logo1'])) {
                            $anciens_fichiers[] = $entreprise['logo1'];
                        }

                        if ($nouveau_logo2 !== null && !empty($entreprise['logo2'])) {
                            $anciens_fichiers[] = $entreprise['logo2'];
                        }

                        if ($nouvelle_image_fond !== null && !empty($entreprise['image_fond'])) {
                            $anciens_fichiers[] = $entreprise['image_fond'];
                        }

                        mysqli_begin_transaction($conn);

                        $stmt = mysqli_prepare(
                            $conn,
                            "UPDATE entreprises SET
                                nom = ?,
                                code = ?,
                                responsable = ?,
                                activite = ?,
                                adresse = ?,
                                telephone1 = ?,
                                telephone2 = ?,
                                telephone3 = ?,
                                email = ?,
                                logo1 = ?,
                                logo2 = ?,
                                image_fond = ?
                             WHERE id = ?"
                        );

                        if (!$stmt) {
                            throw new Exception('Préparation de la modification impossible.');
                        }

                        mysqli_stmt_bind_param(
                            $stmt,
                            'ssssssssssssi',
                            $nom,
                            $code,
                            $responsable,
                            $activite,
                            $adresse,
                            $telephone1,
                            $telephone2,
                            $telephone3,
                            $email,
                            $logo1,
                            $logo2,
                            $image_fond,
                            $company_id
                        );

                        if (!mysqli_stmt_execute($stmt)) {
                            throw new Exception('Impossible d’enregistrer les modifications.');
                        }

                        mysqli_stmt_close($stmt);

                        mysqli_commit($conn);

                        // Supprimer les anciens fichiers seulement après validation SQL.

                        foreach ($anciens_fichiers as $ancien) {

                            $prefixe = 'uploads/entreprises/' . $company_id . '/';

                            if (strpos($ancien, $prefixe) === 0) {

                                $chemin = __DIR__ . '/../' . $ancien;

                                if (is_file($chemin)) {
                                    unlink($chemin);
                                }
                            }
                        }

                        $message = 'Les informations de l’entreprise ont été modifiées avec succès.';
                        $message_type = 'success';

                        // Recharger les informations actualisées.

                        $stmt = mysqli_prepare(
                            $conn,
                            "SELECT *
                             FROM entreprises
                             WHERE id = ?
                             LIMIT 1"
                        );

                        mysqli_stmt_bind_param($stmt, 'i', $company_id);
                        mysqli_stmt_execute($stmt);

                        $r = mysqli_stmt_get_result($stmt);
                        $entreprise = $r ? mysqli_fetch_assoc($r) : $entreprise;

                        mysqli_stmt_close($stmt);

                    } catch (Throwable $e) {

                        if ($conn->errno || mysqli_connect_errno() === 0) {
                            mysqli_rollback($conn);
                        }

                        // Nettoyer les nouvelles images en cas d'échec.

                        foreach ($nouveaux_fichiers as $fichier) {
                            if (is_file($fichier)) {
                                unlink($fichier);
                            }
                        }

                        error_log(
                            'Erreur modification entreprise : ' . $e->getMessage()
                        );

                        $message = $e->getMessage();
                        $message_type = 'danger';
                    }
                }
            }
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<body>

<div class="container-fluid py-4 px-lg-5">

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">

        <div>
            <h1 class="h3 mb-1">Modifier une entreprise</h1>
            <p class="text-muted mb-0">
                Entreprise n° <?= (int)$entreprise['id'] ?>
            </p>
        </div>

        <a
            href="accueil_administrateur.php?voir=<?= (int)$company_id ?>"
            class="btn btn-outline-secondary">

            <i class="bi bi-arrow-left"></i>
            Retour

        </a>

    </div>


    <?php if ($message !== ''): ?>

        <div class="alert alert-<?= htmlspecialchars($message_type, ENT_QUOTES, 'UTF-8') ?> alert-dismissible fade show">

            <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>

            <button
                type="button"
                class="btn-close"
                data-bs-dismiss="alert">
            </button>

        </div>

    <?php endif; ?>


    <div class="card shadow-sm">

        <div class="card-header fw-semibold">
            Informations de l'entreprise
        </div>

        <div class="card-body">

            <form
                method="post"
                enctype="multipart/form-data"
                class="row g-3">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars($_SESSION['csrf_saas'], ENT_QUOTES, 'UTF-8') ?>">

                <input
                    type="hidden"
                    name="company_id"
                    value="<?= (int)$company_id ?>">


                <!-- IDENTIFICATION -->

                <div class="col-12">
                    <h2 class="h6">Identification</h2>
                </div>

                <div class="col-md-6">

                    <label class="form-label">Nom de l'entreprise *</label>

                    <input
                        type="text"
                        class="form-control"
                        name="nom"
                        maxlength="255"
                        value="<?= htmlspecialchars($entreprise['nom'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                        required>

                </div>

                <div class="col-md-6">

                    <label class="form-label">Code unique *</label>

                    <input
                        type="text"
                        class="form-control"
                        name="code"
                        maxlength="50"
                        value="<?= htmlspecialchars($entreprise['code'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                        required>

                </div>


                <!-- INFORMATIONS GENERALES -->

                <div class="col-12">
                    <hr>
                    <h2 class="h6">Informations générales</h2>
                </div>

                <div class="col-md-6">

                    <label class="form-label">Responsable</label>

                    <input
                        type="text"
                        class="form-control"
                        name="responsable"
                        maxlength="255"
                        value="<?= htmlspecialchars($entreprise['responsable'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

                </div>

                <div class="col-md-6">

                    <label class="form-label">Activité</label>

                    <input
                        type="text"
                        class="form-control"
                        name="activite"
                        maxlength="255"
                        value="<?= htmlspecialchars($entreprise['activite'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

                </div>

                <div class="col-md-12">

                    <label class="form-label">Adresse</label>

                    <input
                        type="text"
                        class="form-control"
                        name="adresse"
                        maxlength="255"
                        value="<?= htmlspecialchars($entreprise['adresse'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

                </div>

                <div class="col-md-4">

                    <label class="form-label">Téléphone 1</label>

                    <input
                        type="text"
                        class="form-control"
                        name="telephone1"
                        maxlength="30"
                        value="<?= htmlspecialchars($entreprise['telephone1'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

                </div>

                <div class="col-md-4">

                    <label class="form-label">Téléphone 2</label>

                    <input
                        type="text"
                        class="form-control"
                        name="telephone2"
                        maxlength="30"
                        value="<?= htmlspecialchars($entreprise['telephone2'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

                </div>

                <div class="col-md-4">

                    <label class="form-label">Téléphone 3</label>

                    <input
                        type="text"
                        class="form-control"
                        name="telephone3"
                        maxlength="30"
                        value="<?= htmlspecialchars($entreprise['telephone3'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

                </div>

                <div class="col-md-6">

                    <label class="form-label">Adresse e-mail</label>

                    <input
                        type="email"
                        class="form-control"
                        name="email"
                        maxlength="150"
                        value="<?= htmlspecialchars($entreprise['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

                </div>


                <!-- IMAGES -->

                <div class="col-12">
                    <hr>
                    <h2 class="h6">Identité visuelle</h2>

                    <p class="text-muted small">
                        Formats acceptés : JPG et PNG. Taille maximale : 3 Mo par image.
                        Laisser le champ vide pour conserver l'image actuelle.
                    </p>
                </div>


                <div class="col-md-4">

                    <label class="form-label">Logo 1 actuel</label>

                    <?php if (!empty($entreprise['logo1'])): ?>

                        <div class="mb-2">
                            <img
                                src="../<?= htmlspecialchars($entreprise['logo1'], ENT_QUOTES, 'UTF-8') ?>"
                                alt="Logo 1"
                                style="max-width:150px;max-height:90px;object-fit:contain;">
                        </div>

                    <?php else: ?>

                        <p class="text-muted small">Aucun logo enregistré.</p>

                    <?php endif; ?>

                    <label class="form-label">Remplacer le logo 1</label>

                    <input
                        type="file"
                        class="form-control"
                        name="logo1"
                        accept="image/jpeg,image/png">

                </div>


                <div class="col-md-4">

                    <label class="form-label">Logo 2 actuel</label>

                    <?php if (!empty($entreprise['logo2'])): ?>

                        <div class="mb-2">
                            <img
                                src="../<?= htmlspecialchars($entreprise['logo2'], ENT_QUOTES, 'UTF-8') ?>"
                                alt="Logo 2"
                                style="max-width:150px;max-height:90px;object-fit:contain;">
                        </div>

                    <?php else: ?>

                        <p class="text-muted small">Aucun logo enregistré.</p>

                    <?php endif; ?>

                    <label class="form-label">Remplacer le logo 2</label>

                    <input
                        type="file"
                        class="form-control"
                        name="logo2"
                        accept="image/jpeg,image/png">

                </div>


                <div class="col-md-4">

                    <label class="form-label">Image de fond actuelle</label>

                    <?php if (!empty($entreprise['image_fond'])): ?>

                        <div class="mb-2">
                            <img
                                src="../<?= htmlspecialchars($entreprise['image_fond'], ENT_QUOTES, 'UTF-8') ?>"
                                alt="Image de fond"
                                style="max-width:180px;max-height:100px;object-fit:cover;">
                        </div>

                    <?php else: ?>

                        <p class="text-muted small">Aucune image de fond enregistrée.</p>

                    <?php endif; ?>

                    <label class="form-label">Remplacer l'image de fond</label>

                    <input
                        type="file"
                        class="form-control"
                        name="image_fond"
                        accept="image/jpeg,image/png">

                </div>


                <!-- BOUTONS -->

                <div class="col-12">
                    <hr>

                    <button type="submit" class="btn btn-warning">

                        <i class="bi bi-check-circle"></i>
                        Enregistrer les modifications

                    </button>

                    <a
                        href="accueil_administrateur.php"
                        class="btn btn-outline-secondary">

                        Annuler

                    </a>

                </div>

            </form>

        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
