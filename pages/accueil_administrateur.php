
<?php

// ======================================================
// 1. SESSION ET CONNEXION
// ======================================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../serveur/bdd.php';

// ======================================================
// 2. AUTHENTIFICATION DU SUPER ADMINISTRATEUR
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
    "SELECT Id, Prenom, Nom, Statut
     FROM administrateurs_generaux
     WHERE Id = ?
     LIMIT 1"
);

if (!$stmt) {
    http_response_code(500);
    exit('Erreur technique de vérification administrateur.');
}

mysqli_stmt_bind_param($stmt, 'i', $admin_id);
mysqli_stmt_execute($stmt);

$res = mysqli_stmt_get_result($stmt);
$admin = $res ? mysqli_fetch_assoc($res) : null;

mysqli_stmt_close($stmt);

if (!$admin || (int)$admin['Statut'] !== 1) {
    $_SESSION = [];
    session_destroy();
    header('Location: login_administrateur.php');
    exit;
}

$_SESSION['super_admin_prenom'] = $admin['Prenom'];
$_SESSION['super_admin_nom'] = $admin['Nom'];
$_SESSION['super_admin_last_activity'] = time();


// ======================================================
// 3. PROTECTION CSRF
// ======================================================

if (empty($_SESSION['csrf_saas'])) {
    $_SESSION['csrf_saas'] = bin2hex(random_bytes(32));
}

$message = '';
$message_type = 'info';


// ======================================================
// 4. FONCTION D'ENREGISTREMENT DES IMAGES
// ======================================================

function enregistrerImageEntreprise($champ, $company_id, &$fichiers_crees)
{
    if (
        !isset($_FILES[$champ]) ||
        $_FILES[$champ]['error'] === UPLOAD_ERR_NO_FILE
    ) {
        return null;
    }

    if ($_FILES[$champ]['error'] !== UPLOAD_ERR_OK) {
        throw new Exception("Erreur lors du téléchargement de " . $champ . ".");
    }

    if ($_FILES[$champ]['size'] > 3 * 1024 * 1024) {
        throw new Exception("L'image " . $champ . " dépasse 3 Mo.");
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($_FILES[$champ]['tmp_name']);

    $extensions = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png'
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

    $fichiers_crees[] = $destination;

    return 'uploads/entreprises/' . (int)$company_id . '/' . $nom_fichier;
}


// ======================================================
// 5. SUPPRESSION SECURISEE D'UN DOSSIER
// ======================================================

function supprimerDossierEntreprise($dossier)
{
    if (!file_exists($dossier) && !is_link($dossier)) {
        return true;
    }

    if (is_link($dossier) || is_file($dossier)) {
        return unlink($dossier);
    }

    if (!is_dir($dossier)) {
        return false;
    }

    $elements = scandir($dossier);

    if ($elements === false) {
        return false;
    }

    foreach ($elements as $element) {

        if ($element === '.' || $element === '..') {
            continue;
        }

        $chemin = $dossier . DIRECTORY_SEPARATOR . $element;

        if (!supprimerDossierEntreprise($chemin)) {
            return false;
        }
    }

    return rmdir($dossier);
}


// ======================================================
// 6. TRAITEMENT DES FORMULAIRES
// ======================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_saas'], (string)$_POST['csrf_token'])
    ) {

        $message = 'Le formulaire a expiré. Rechargez la page.';
        $message_type = 'danger';

    } else {

        $action = $_POST['action'] ?? '';


        // --------------------------------------------------
        // A. REINITIALISATION DU MOT DE PASSE
        // --------------------------------------------------

        if ($action === 'reinitialiser_mot_de_passe') {

            $company_mdp_id = (int)($_POST['company_id'] ?? 0);
            $utilisateur_id = (int)($_POST['utilisateur_id'] ?? 0);

            $nouveau_mdp = $_POST['nouveau_mdp'] ?? '';
            $confirmation_mdp = $_POST['confirmation_mdp'] ?? '';

            if ($company_mdp_id <= 0 || $utilisateur_id <= 0) {

                $message = 'Entreprise ou utilisateur invalide.';
                $message_type = 'danger';

            } elseif (strlen($nouveau_mdp) < 4) {

                $message = 'Le nouveau mot de passe doit contenir au moins 4 caractères.';
                $message_type = 'warning';

            } elseif ($nouveau_mdp !== $confirmation_mdp) {

                $message = 'Les deux mots de passe ne correspondent pas.';
                $message_type = 'danger';

            } else {

                // Vérifier l'existence de l'entreprise

                $stmt = mysqli_prepare(
                    $conn,
                    "SELECT id FROM entreprises WHERE id = ? LIMIT 1"
                );

                if (!$stmt) {

                    $message = 'Erreur lors de la vérification de l’entreprise.';
                    $message_type = 'danger';

                } else {

                    mysqli_stmt_bind_param($stmt, 'i', $company_mdp_id);
                    mysqli_stmt_execute($stmt);

                    $res = mysqli_stmt_get_result($stmt);
                    $entreprise_existe = $res ? mysqli_fetch_assoc($res) : null;

                    mysqli_stmt_close($stmt);

                    if (!$entreprise_existe) {

                        $message = 'Entreprise introuvable.';
                        $message_type = 'danger';

                    } else {

                        // Vérifier l'appartenance de l'utilisateur à l'entreprise

                        $stmt = mysqli_prepare(
                            $conn,
                            "SELECT Id, Prenom, Nom, Identifiant, Role
                             FROM utilisateurs
                             WHERE Id = ?
                             AND company_id = ?
                             LIMIT 1"
                        );

                        if (!$stmt) {

                            $message = 'Erreur lors de la vérification de l’utilisateur.';
                            $message_type = 'danger';

                        } else {

                            mysqli_stmt_bind_param(
                                $stmt,
                                'ii',
                                $utilisateur_id,
                                $company_mdp_id
                            );

                            mysqli_stmt_execute($stmt);

                            $res = mysqli_stmt_get_result($stmt);
                            $utilisateur = $res ? mysqli_fetch_assoc($res) : null;

                            mysqli_stmt_close($stmt);

                            if (!$utilisateur) {

                                $message = 'Utilisateur introuvable dans cette entreprise.';
                                $message_type = 'danger';

                            } else {

                                // Hachage sécurisé

                                $hash = password_hash(
                                    $nouveau_mdp,
                                    PASSWORD_DEFAULT
                                );

                                if ($hash === false) {

                                    $message = 'Impossible de sécuriser le nouveau mot de passe.';
                                    $message_type = 'danger';

                                } else {

                                    // Modifier uniquement le mot de passe

                                    $stmt = mysqli_prepare(
                                        $conn,
                                        "UPDATE utilisateurs
                                         SET Password = ?
                                         WHERE Id = ?
                                         AND company_id = ?"
                                    );

                                    if (!$stmt) {

                                        $message = 'Erreur de préparation de la modification.';
                                        $message_type = 'danger';

                                    } else {

                                        mysqli_stmt_bind_param(
                                            $stmt,
                                            'sii',
                                            $hash,
                                            $utilisateur_id,
                                            $company_mdp_id
                                        );

                                        if (mysqli_stmt_execute($stmt)) {

                                            $message =
                                                'Le mot de passe de ' .
                                                $utilisateur['Prenom'] . ' ' .
                                                $utilisateur['Nom'] .
                                                ' a été réinitialisé avec succès.';

                                            $message_type = 'success';

                                        } else {

                                            $message = 'Erreur lors de la modification du mot de passe.';
                                            $message_type = 'danger';
                                        }

                                        mysqli_stmt_close($stmt);
                                    }
                                }
                            }
                        }
                    }
                }
            }


        // --------------------------------------------------
        // B. ACTIVATION OU SUSPENSION D'UNE ENTREPRISE
        // --------------------------------------------------

        } elseif ($action === 'changer_statut') {

            $company_id = (int)($_POST['company_id'] ?? 0);
            $nouveau_statut = $_POST['statut'] ?? '';

            if ($company_id <= 0) {

                $message = 'Identifiant entreprise invalide.';
                $message_type = 'warning';

            } elseif (!in_array($nouveau_statut, ['actif', 'suspendu'], true)) {

                $message = 'Statut demandé invalide.';
                $message_type = 'danger';

            } else {

                $stmt = mysqli_prepare(
                    $conn,
                    "UPDATE entreprises SET statut = ? WHERE id = ?"
                );

                if (!$stmt) {

                    $message = 'Préparation de la modification impossible.';
                    $message_type = 'danger';

                } else {

                    mysqli_stmt_bind_param(
                        $stmt,
                        'si',
                        $nouveau_statut,
                        $company_id
                    );

                    if (mysqli_stmt_execute($stmt)) {

                        $message = $nouveau_statut === 'actif'
                            ? 'Entreprise activée.'
                            : 'Entreprise suspendue.';

                        $message_type = 'success';

                    } else {

                        $message = 'Impossible de modifier le statut.';
                        $message_type = 'danger';
                    }

                    mysqli_stmt_close($stmt);
                }
            }


        // --------------------------------------------------
// C. MODIFICATION DE LA DATE DE FIN D'ABONNEMENT
// --------------------------------------------------

} elseif ($action === 'modifier_abonnement') {

    $company_id = (int)($_POST['company_id'] ?? 0);
    $date_fin = trim($_POST['date_fin'] ?? '');

    // Vérification de la date
    $date_valide = false;

    if ($date_fin !== '') {

        $date_obj = DateTime::createFromFormat('!Y-m-d', $date_fin);

        $date_valide = $date_obj &&
            $date_obj->format('Y-m-d') === $date_fin;
    }

    if ($company_id <= 0) {

        $message = 'Entreprise invalide.';
        $message_type = 'danger';

    } elseif ($date_fin !== '' && !$date_valide) {

        $message = 'Date de fin invalide.';
        $message_type = 'danger';

    } else {

        // Rechercher le dernier abonnement de l'entreprise
        $stmt = mysqli_prepare(
            $conn,
            "SELECT id
             FROM abonnements
             WHERE company_id = ?
             ORDER BY id DESC
             LIMIT 1"
        );

        if (!$stmt) {

            $message = 'Erreur de vérification de l’abonnement.';
            $message_type = 'danger';

        } else {

            mysqli_stmt_bind_param($stmt, 'i', $company_id);
            mysqli_stmt_execute($stmt);

            $res = mysqli_stmt_get_result($stmt);

            $abonnement = $res
                ? mysqli_fetch_assoc($res)
                : null;

            mysqli_stmt_close($stmt);

            if (!$abonnement) {

                $message = 'Aucun abonnement trouvé pour cette entreprise.';
                $message_type = 'warning';

            } else {

                $abonnement_id = (int)$abonnement['id'];

                // Déterminer le statut selon la date
                $nouveau_statut = (
                    $date_fin === '' ||
                    $date_fin >= date('Y-m-d')
                ) ? 'actif' : 'suspendu';

                // Une date vide correspond à NULL
                $fin_sql = ($date_fin === '')
                    ? null
                    : $date_fin;

                // Modifier l'abonnement
                $stmt = mysqli_prepare(
                    $conn,
                    "UPDATE abonnements
                     SET date_fin = ?, statut = ?
                     WHERE id = ?
                     AND company_id = ?"
                );

                if (!$stmt) {

                    $message = 'Impossible de préparer la modification.';
                    $message_type = 'danger';

                } else {

                    mysqli_stmt_bind_param(
                        $stmt,
                        'ssii',
                        $fin_sql,
                        $nouveau_statut,
                        $abonnement_id,
                        $company_id
                    );

                    if (mysqli_stmt_execute($stmt)) {

                        mysqli_stmt_close($stmt);

                        // Synchroniser le statut de l'entreprise
                        $stmt = mysqli_prepare(
                            $conn,
                            "UPDATE entreprises
                             SET statut = ?
                             WHERE id = ?"
                        );

                        if ($stmt) {

                            mysqli_stmt_bind_param(
                                $stmt,
                                'si',
                                $nouveau_statut,
                                $company_id
                            );

                            if (mysqli_stmt_execute($stmt)) {

                                $message = 'Abonnement modifié avec succès.';
                                $message_type = 'success';

                            } else {

                                $message = 'Date modifiée, mais erreur de synchronisation du statut.';
                                $message_type = 'danger';
                            }

                            mysqli_stmt_close($stmt);

                        } else {

                            $message = 'Date modifiée, mais synchronisation du statut impossible.';
                            $message_type = 'danger';
                        }

                    } else {

                        $message = 'Erreur lors de la modification de l’abonnement.';
                        $message_type = 'danger';

                        mysqli_stmt_close($stmt);
                    }
                }
            }
        }
    }


        // --------------------------------------------------
        // C. SUPPRESSION DEFINITIVE D'UNE ENTREPRISE
        // --------------------------------------------------

        } elseif ($action === 'supprimer_entreprise') {

            $company_id = (int)($_POST['company_id'] ?? 0);
            $confirmation = trim($_POST['confirmation'] ?? '');

            if ($company_id <= 0) {

                $message = 'Identifiant entreprise invalide.';
                $message_type = 'danger';

            } elseif ($confirmation !== 'SUPPRIMER') {

                $message = 'Confirmation incorrecte. Aucune suppression effectuée.';
                $message_type = 'danger';

            } else {

                $transaction_demarre = false;

                try {

                    if (!mysqli_begin_transaction($conn)) {
                        throw new Exception('Impossible de démarrer la transaction.');
                    }

                    $transaction_demarre = true;

                    // Vérifier l'entreprise

                    $stmt = mysqli_prepare(
                        $conn,
                        "SELECT id, nom
                         FROM entreprises
                         WHERE id = ?
                         FOR UPDATE"
                    );

                    if (!$stmt) {
                        throw new Exception('Vérification de l’entreprise impossible.');
                    }

                    mysqli_stmt_bind_param($stmt, 'i', $company_id);

                    if (!mysqli_stmt_execute($stmt)) {
                        mysqli_stmt_close($stmt);
                        throw new Exception('Impossible de vérifier l’entreprise.');
                    }

                    $resultat = mysqli_stmt_get_result($stmt);

                    $entreprise = $resultat
                        ? mysqli_fetch_assoc($resultat)
                        : null;

                    mysqli_stmt_close($stmt);

                    if (!$entreprise) {
                        throw new Exception('Entreprise introuvable.');
                    }

                    // Tables contenant les données de l'entreprise

                    $tables_a_supprimer = [
                        'abonnements',
                        'brouillon_achat_or',
                        'brouillon_vente_or',
                        'caisse',
                        'clients',
                        'devise_proforma',
                        'mouvement_caisse',
                        'mouvement_totales',
                        'regiments',
                        'regiment_devise_proforma',
                        'temptransactionor',
                        'transaction_totale_or',
                        'utilisateurs',
                        'virement'
                    ];

                    foreach ($tables_a_supprimer as $table) {

                        $sql_suppression =
                            "DELETE FROM `$table` WHERE company_id = ?";

                        $stmt = mysqli_prepare($conn, $sql_suppression);

                        if (!$stmt) {
                            throw new Exception(
                                "Préparation de suppression impossible pour la table " . $table . "."
                            );
                        }

                        mysqli_stmt_bind_param($stmt, 'i', $company_id);

                        if (!mysqli_stmt_execute($stmt)) {

                            $erreur = mysqli_stmt_error($stmt);
                            mysqli_stmt_close($stmt);

                            throw new Exception(
                                "Erreur de suppression dans " . $table . " : " . $erreur
                            );
                        }

                        mysqli_stmt_close($stmt);
                    }

                    // Supprimer l'entreprise en dernier

                    $stmt = mysqli_prepare(
                        $conn,
                        "DELETE FROM entreprises WHERE id = ?"
                    );

                    if (!$stmt) {
                        throw new Exception(
                            'Préparation de suppression de l’entreprise impossible.'
                        );
                    }

                    mysqli_stmt_bind_param($stmt, 'i', $company_id);

                    if (!mysqli_stmt_execute($stmt)) {

                        $erreur = mysqli_stmt_error($stmt);
                        mysqli_stmt_close($stmt);

                        throw new Exception(
                            'Suppression de l’entreprise impossible : ' . $erreur
                        );
                    }

                    if (mysqli_stmt_affected_rows($stmt) !== 1) {
                        mysqli_stmt_close($stmt);
                        throw new Exception('L’entreprise n’a pas été supprimée.');
                    }

                    mysqli_stmt_close($stmt);

                    if (!mysqli_commit($conn)) {
                        throw new Exception('Impossible de valider la suppression.');
                    }

                    $transaction_demarre = false;

                    // Supprimer les fichiers après validation SQL

                    $dossier_entreprise =
                        __DIR__ . '/../uploads/entreprises/' . $company_id;

                    $fichiers_supprimes = supprimerDossierEntreprise(
                        $dossier_entreprise
                    );

                    if ($fichiers_supprimes) {

                        $message =
                            'L’entreprise "' . $entreprise['nom'] .
                            '" et ses données associées ont été supprimées définitivement.';

                        $message_type = 'success';

                    } else {

                        $message =
                            'Les données de l’entreprise ont été supprimées, mais certains fichiers n’ont pas pu être supprimés.';

                        $message_type = 'warning';
                    }

                } catch (Throwable $e) {

                    if ($transaction_demarre) {
                        mysqli_rollback($conn);
                    }

                    error_log(
                        'Erreur suppression entreprise ID ' .
                        $company_id . ' : ' . $e->getMessage()
                    );

                    $message = 'Suppression annulée : ' . $e->getMessage();
                    $message_type = 'danger';
                }
            }


        // --------------------------------------------------
        // D. AJOUT D'UNE NOUVELLE ENTREPRISE
        // --------------------------------------------------

        } elseif ($action === 'ajouter_entreprise') {

            $nom = trim($_POST['nom'] ?? '');
            $code = strtoupper(trim($_POST['code'] ?? ''));

            $responsable = trim($_POST['responsable'] ?? '');
            $activite = trim($_POST['activite'] ?? '');
            $adresse = trim($_POST['adresse'] ?? '');

            $telephone1 = trim($_POST['telephone1'] ?? '');
            $telephone2 = trim($_POST['telephone2'] ?? '');
            $telephone3 = trim($_POST['telephone3'] ?? '');

            $email = trim($_POST['email'] ?? '');

            $plan = trim($_POST['plan'] ?? 'essai');
            $date_fin = trim($_POST['date_fin'] ?? '');

            $prenom_admin = trim($_POST['prenom_admin'] ?? '');
            $nom_admin = trim($_POST['nom_admin'] ?? '');
            $identifiant = trim($_POST['identifiant'] ?? '');
            $mot_de_passe = $_POST['mot_de_passe'] ?? '';

            $plans_autorises = [
                'essai',
                'mensuel',
                'trimestriel',
                'annuel'
            ];

            if (
                $nom === '' ||
                $code === '' ||
                $prenom_admin === '' ||
                $nom_admin === '' ||
                $identifiant === '' ||
                $mot_de_passe === ''
            ) {

                $message = 'Les champs obligatoires doivent être renseignés.';
                $message_type = 'danger';

            } elseif (
                strlen($code) > 50 ||
                strlen($identifiant) > 280 ||
                strlen($mot_de_passe) < 4
            ) {

                $message = 'Code ou identifiant trop long, ou mot de passe inférieur à 4 caractères.';
                $message_type = 'danger';

            } elseif (!in_array($plan, $plans_autorises, true)) {

                $message = 'Formule d’abonnement invalide.';
                $message_type = 'danger';

            } elseif (
                $date_fin !== '' &&
                !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_fin)
            ) {

                $message = 'Date de fin invalide.';
                $message_type = 'danger';

            } elseif (
                $email !== '' &&
                !filter_var($email, FILTER_VALIDATE_EMAIL)
            ) {

                $message = 'Adresse e-mail invalide.';
                $message_type = 'danger';

            } else {

                if (!mysqli_begin_transaction($conn)) {

                    $message = 'Impossible de démarrer la création de l’entreprise.';
                    $message_type = 'danger';

                } else {

                    $fichiers_crees = [];

                    try {

                        // Création entreprise

                        $stmt = mysqli_prepare(
                            $conn,
                            "INSERT INTO entreprises
                            (
                                nom,
                                code,
                                statut,
                                responsable,
                                activite,
                                adresse,
                                telephone1,
                                telephone2,
                                telephone3,
                                email
                            )
                            VALUES (?, ?, 'actif', ?, ?, ?, ?, ?, ?, ?)"
                        );

                        if (!$stmt) {
                            throw new Exception('Préparation de création entreprise impossible.');
                        }

                        mysqli_stmt_bind_param(
                            $stmt,
                            'sssssssss',
                            $nom,
                            $code,
                            $responsable,
                            $activite,
                            $adresse,
                            $telephone1,
                            $telephone2,
                            $telephone3,
                            $email
                        );

                        if (!mysqli_stmt_execute($stmt)) {

                            mysqli_stmt_close($stmt);

                            throw new Exception(
                                'Code entreprise déjà utilisé ou création impossible.'
                            );
                        }

                        $new_company_id = mysqli_insert_id($conn);

                        mysqli_stmt_close($stmt);


                        // Création caisse CFA

                        $nom_caisse = 'CAISSE CFA';
                        $solde_initial = 0;

                        $stmt = mysqli_prepare(
                            $conn,
                            "INSERT INTO caisse (Caisse, Solde, company_id)
                             VALUES (?, ?, ?)"
                        );

                          $stmt = mysqli_prepare(
                            $conn,
                            "INSERT INTO caisse (Caisse, Solde, company_id)
                             VALUES (?, ?, ?)"
                        );

                        if (!$stmt) {
                            throw new Exception('Préparation de création caisse impossible.');
                        }

                        mysqli_stmt_bind_param(
                            $stmt,
                            'sii',
                            $nom_caisse,
                            $solde_initial,
                            $new_company_id
                        );

                        if (!mysqli_stmt_execute($stmt)) {

                            mysqli_stmt_close($stmt);

                            throw new Exception(
                                'Impossible de créer automatiquement la caisse CFA.'
                            );
                        }

                        mysqli_stmt_close($stmt);

                        //CREATION DU CLIENT DIRECT 
                        $sql = "INSERT INTO clients
                        (Numero, Prenom, Nom, Adresse, Telephone, Solde, company_id)
                        VALUES
                        ('411000', 'CLIENT', 'DIRECT', '', '', 0, $new_company_id)";

                        if (!mysqli_query($conn, $sql)) {
                            die("Erreur création client : " . mysqli_error($conn));
                        }

                        // Téléchargement des images

                        $logo1 = enregistrerImageEntreprise(
                            'logo1',
                            $new_company_id,
                            $fichiers_crees
                        );

                        $logo2 = enregistrerImageEntreprise(
                            'logo2',
                            $new_company_id,
                            $fichiers_crees
                        );

                        $image_fond = enregistrerImageEntreprise(
                            'image_fond',
                            $new_company_id,
                            $fichiers_crees
                        );


                        // Enregistrement des chemins

                        $stmt = mysqli_prepare(
                            $conn,
                            "UPDATE entreprises
                             SET logo1 = ?, logo2 = ?, image_fond = ?
                             WHERE id = ?"
                        );

                        if (!$stmt) {
                            throw new Exception('Préparation de sauvegarde des images impossible.');
                        }

                        mysqli_stmt_bind_param(
                            $stmt,
                            'sssi',
                            $logo1,
                            $logo2,
                            $image_fond,
                            $new_company_id
                        );

                        if (!mysqli_stmt_execute($stmt)) {

                            mysqli_stmt_close($stmt);

                            throw new Exception('Enregistrement des images impossible.');
                        }

                        mysqli_stmt_close($stmt);


                        // Création du premier administrateur

                        $hash = password_hash(
                            $mot_de_passe,
                            PASSWORD_DEFAULT
                        );

                        $role = 'Admin';

                        $stmt = mysqli_prepare(
                            $conn,
                            "INSERT INTO utilisateurs
                            (
                                Prenom,
                                Nom,
                                Identifiant,
                                Password,
                                Role,
                                company_id
                            )
                            VALUES (?, ?, ?, ?, ?, ?)"
                        );

                        if (!$stmt) {
                            throw new Exception('Préparation de création utilisateur impossible.');
                        }

                        mysqli_stmt_bind_param(
                            $stmt,
                            'sssssi',
                            $prenom_admin,
                            $nom_admin,
                            $identifiant,
                            $hash,
                            $role,
                            $new_company_id
                        );

                        if (!mysqli_stmt_execute($stmt)) {

                            mysqli_stmt_close($stmt);

                            throw new Exception(
                                'Identifiant utilisateur déjà utilisé ou création impossible.'
                            );
                        }

                        mysqli_stmt_close($stmt);


                        // Création abonnement

                        $date_debut = date('Y-m-d');
                        $fin_sql = ($date_fin === '') ? null : $date_fin;

                        $stmt = mysqli_prepare(
                            $conn,
                            "INSERT INTO abonnements
                            (company_id, plan, date_debut, date_fin, statut)
                            VALUES (?, ?, ?, ?, 'actif')"
                        );

                        if (!$stmt) {
                            throw new Exception('Préparation de création abonnement impossible.');
                        }

                        mysqli_stmt_bind_param(
                            $stmt,
                            'isss',
                            $new_company_id,
                            $plan,
                            $date_debut,
                            $fin_sql
                        );

                        if (!mysqli_stmt_execute($stmt)) {

                            mysqli_stmt_close($stmt);

                            throw new Exception('Création de l’abonnement impossible.');
                        }

                        mysqli_stmt_close($stmt);


                        // Validation

                        if (!mysqli_commit($conn)) {
                            throw new Exception('Impossible de valider la création de l’entreprise.');
                        }

                        $message =
                            'Entreprise créée avec succès. Identifiant interne : ' .
                            $new_company_id .
                            '. La caisse CFA, le compte administrateur et l’abonnement sont prêts.';

                        $message_type = 'success';

                    } catch (Throwable $e) {

                        mysqli_rollback($conn);

                        foreach ($fichiers_crees as $fichier) {

                            if (is_file($fichier)) {
                                unlink($fichier);
                            }
                        }

                        error_log('Erreur création entreprise : ' . $e->getMessage());

                        $message = $e->getMessage();
                        $message_type = 'danger';
                    }
                }
            }
        }
    }
}


// ======================================================
// 7. LISTE DES ENTREPRISES ET ABONNEMENTS
// ======================================================

$sql = "
    SELECT
        e.id,
        e.nom,
        e.code,
        e.statut,
        e.date_creation,
        a.plan,
        a.date_debut,
        a.date_fin,
        a.statut AS statut_abonnement

    FROM entreprises e

    LEFT JOIN abonnements a ON a.id = (
        SELECT MAX(a2.id)
        FROM abonnements a2
        WHERE a2.company_id = e.id
    )

    ORDER BY e.id ASC
";

$result = mysqli_query($conn, $sql);

if (!$result) {
    http_response_code(500);
    exit('Erreur lors du chargement des entreprises.');
}

$entreprises = [];

while ($row = mysqli_fetch_assoc($result)) {
    $entreprises[] = $row;
}

$nb_total = count($entreprises);

$nb_actives = 0;
$nb_suspendues = 0;

foreach ($entreprises as $e) {



    if ($e['statut'] === 'actif') {
        $nb_actives++;
    } else {
        $nb_suspendues++;
    }

    
}


// ======================================================
// 8. DETAILS D'UNE ENTREPRISE
// ======================================================

$detail = null;

$detail_id = (int)($_GET['voir'] ?? 0);

if ($detail_id > 0) {

    $stmt = mysqli_prepare(
        $conn,
        "SELECT
            e.*,
            a.plan,
            a.date_debut,
            a.date_fin,
            a.statut AS statut_abonnement,
            a.date_creation AS date_abonnement

         FROM entreprises e

         LEFT JOIN abonnements a ON a.id = (
            SELECT MAX(a2.id)
            FROM abonnements a2
            WHERE a2.company_id = e.id
         )

         WHERE e.id = ?
         LIMIT 1"
    );

    if ($stmt) {

        mysqli_stmt_bind_param($stmt, 'i', $detail_id);
        mysqli_stmt_execute($stmt);

        $r = mysqli_stmt_get_result($stmt);
        $detail = $r ? mysqli_fetch_assoc($r) : null;

        mysqli_stmt_close($stmt);
    }
}


// ======================================================
// 9. CHARGEMENT DES UTILISATEURS POUR LA GESTION DES MDP
// ======================================================

$company_mdp_id = (int)(
    $_POST['company_id']
    ?? $_GET['gerer_mdp']
    ?? 0
);

$entreprise_mdp = null;
$utilisateurs_mdp = [];

if ($company_mdp_id > 0) {

    $stmt = mysqli_prepare(
        $conn,
        "SELECT id, nom, code
         FROM entreprises
         WHERE id = ?
         LIMIT 1"
    );

    if ($stmt) {

        mysqli_stmt_bind_param($stmt, 'i', $company_mdp_id);
        mysqli_stmt_execute($stmt);

        $res = mysqli_stmt_get_result($stmt);
        $entreprise_mdp = $res ? mysqli_fetch_assoc($res) : null;

        mysqli_stmt_close($stmt);
    }

    if ($entreprise_mdp) {

        $stmt = mysqli_prepare(
            $conn,
            "SELECT Id, Prenom, Nom, Identifiant, Role
             FROM utilisateurs
             WHERE company_id = ?
             ORDER BY Id ASC"
        );

        if ($stmt) {

            mysqli_stmt_bind_param($stmt, 'i', $company_mdp_id);
            mysqli_stmt_execute($stmt);

            $res = mysqli_stmt_get_result($stmt);

            while ($res && $row = mysqli_fetch_assoc($res)) {
                $utilisateurs_mdp[] = $row;
            }

            mysqli_stmt_close($stmt);
        }
    }
}


// ======================================================
// 10. AFFICHAGE
// ======================================================

require_once __DIR__ . '/../includes/header.php';

?>

<body>

<div class="container-fluid py-4 px-lg-5">

    <!-- EN-TETE -->

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">

        <div>

            <h1 class="h3 mb-1">
                Administration générale Gesco Gold
            </h1>

            <p class="text-muted mb-0">

                Bienvenue

                <?= htmlspecialchars(
                    $admin['Prenom'] . ' ' . $admin['Nom'],
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>.

            </p>

        </div>

        <div class="d-flex gap-2 flex-wrap">

            <a class="btn btn-outline-primary" href="gestion_super_admins.php">

                <i class="bi bi-people"></i>
                Gérer les super administrateurs

            </a>

            <a class="btn btn-outline-danger" href="deconnexion_administrateur.php">

                <i class="bi bi-box-arrow-right"></i>
                Déconnexion

            </a>

        </div>

    </div>


    <!-- MESSAGES -->

    <?php if ($message !== ''): ?>

        <div class="alert alert-<?= htmlspecialchars($message_type, ENT_QUOTES, 'UTF-8') ?> alert-dismissible fade show">

            <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>

            <button
                type="button"
                class="btn-close"
                data-bs-dismiss="alert"
                aria-label="Fermer">
            </button>

        </div>

    <?php endif; ?>


    <!-- STATISTIQUES -->

    <div class="row g-3 mb-4">

        <div class="col-md-4">

            <div class="card shadow-sm h-100">

                <div class="card-body">

                    <div class="text-muted">
                        Entreprises inscrites
                    </div>

                    <div class="display-6 fw-semibold">
                        <?= $nb_total ?>
                    </div>

                </div>

            </div>

        </div>


        <div class="col-md-4">

            <div class="card shadow-sm h-100">

                <div class="card-body">

                    <div class="text-muted">
                        Entreprises actives
                    </div>

                    <div class="display-6 fw-semibold text-success">
                        <?= $nb_actives ?>
                    </div>

                </div>

            </div>

        </div>


        <div class="col-md-4">

            <div class="card shadow-sm h-100">

                <div class="card-body">

                    <div class="text-muted">
                        Entreprises suspendues
                    </div>

                    <div class="display-6 fw-semibold text-danger">
                        <?= $nb_suspendues ?>
                    </div>

                </div>

            </div>

        </div>

    </div>


    <!-- TITRE ENTREPRISES -->

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">

        <h2 class="h4 mb-0">
            Entreprises
        </h2>

        <button
            class="btn btn-warning"
            type="button"
            data-bs-toggle="collapse"
            data-bs-target="#formAjout">

            <i class="bi bi-plus-circle"></i>
            Ajouter une entreprise

        </button>

    </div>


    <!-- FORMULAIRE AJOUT ENTREPRISE -->

    <div class="collapse mb-4" id="formAjout">

        <div class="card shadow-sm">

            <div class="card-header fw-semibold">
                Nouvelle entreprise et compte administrateur initial
            </div>

            <div class="card-body">

                <form
                    method="post"
                    enctype="multipart/form-data"
                    autocomplete="off"
                    class="row g-3">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars($_SESSION['csrf_saas'], ENT_QUOTES, 'UTF-8') ?>">

                    <input type="hidden" name="action" value="ajouter_entreprise">


                    <div class="col-12">
                        <h3 class="h6">Identification de l'entreprise</h3>
                    </div>

                    <div class="col-md-6">

                        <label class="form-label">
                            Nom de l'entreprise *
                        </label>

                        <input
                            class="form-control"
                            name="nom"
                            maxlength="255"
                            required>

                    </div>

                    <div class="col-md-6">

                        <label class="form-label">
                            Code unique *
                        </label>

                        <input
                            class="form-control"
                            name="code"
                            maxlength="50"
                            placeholder="Ex. BEN-GOLD"
                            required>

                    </div>


                    <div class="col-12">

                        <hr>

                        <h3 class="h6">
                            Informations de l'entreprise
                        </h3>

                    </div>


                    <div class="col-md-6">

                        <label class="form-label">
                            Responsable
                        </label>

                        <input
                            class="form-control"
                            name="responsable"
                            maxlength="255">

                    </div>


                    <div class="col-md-6">

                        <label class="form-label">
                            Activité
                        </label>

                        <input
                            class="form-control"
                            name="activite"
                            maxlength="255">

                    </div>


                    <div class="col-md-12">

                        <label class="form-label">
                            Adresse
                        </label>

                        <input
                            class="form-control"
                            name="adresse"
                            maxlength="255">

                    </div>


                    <div class="col-md-4">

                        <label class="form-label">
                            Téléphone 1
                        </label>

                        <input
                            class="form-control"
                            name="telephone1"
                            maxlength="30">

                    </div>


                    <div class="col-md-4">

                        <label class="form-label">
                            Téléphone 2
                        </label>

                        <input
                            class="form-control"
                            name="telephone2"
                            maxlength="30">

                    </div>


                    <div class="col-md-4">

                        <label class="form-label">
                            Téléphone 3
                        </label>

                        <input
                            class="form-control"
                            name="telephone3"
                            maxlength="30">

                    </div>


                    <div class="col-md-6">

                        <label class="form-label">
                            Adresse e-mail
                        </label>

                        <input
                            class="form-control"
                            type="email"
                            name="email"
                            maxlength="150">

                    </div>


                    <div class="col-12">

                        <hr>

                        <h3 class="h6">
                            Identité visuelle
                        </h3>

                        <p class="text-muted small">
                            Formats acceptés : JPG et PNG.
                            Taille maximale : 3 Mo par image.
                        </p>

                    </div>


                    <div class="col-md-4">

                        <label class="form-label">
                            Logo 1
                        </label>

                        <input
                            class="form-control"
                            type="file"
                            name="logo1"
                            accept="image/jpeg,image/png">

                    </div>


                    <div class="col-md-4">

                        <label class="form-label">
                            Logo 2
                        </label>

                        <input
                            class="form-control"
                            type="file"
                            name="logo2"
                            accept="image/jpeg,image/png">

                    </div>


                    <div class="col-md-4">

                        <label class="form-label">
                            Image de fond de l'accueil
                        </label>

                        <input
                            class="form-control"
                            type="file"
                            name="image_fond"
                            accept="image/jpeg,image/png">

                    </div>


                    <div class="col-12">

                        <hr>

                        <h3 class="h6">
                            Abonnement
                        </h3>

                    </div>


                    <div class="col-md-4">

                        <label class="form-label">
                            Formule *
                        </label>

                        <select class="form-select" name="plan">

                            <option value="essai">Essai</option>
                            <option value="mensuel">Mensuel</option>
                            <option value="trimestriel">Trimestriel</option>
                            <option value="annuel">Annuel</option>

                        </select>

                    </div>


                    <div class="col-md-4">

                        <label class="form-label">
                            Date de fin d'abonnement
                        </label>

                        <input
                            class="form-control"
                            type="date"
                            name="date_fin">

                        <div class="form-text">
                            Laisser vide si aucune date n'est fixée.
                        </div>

                    </div>


                    <div class="col-12">

                        <hr>

                        <h3 class="h6">
                            Administrateur de l'entreprise
                        </h3>

                    </div>


                    <div class="col-md-6">

                        <label class="form-label">
                            Prénom *
                        </label>

                        <input
                            class="form-control"
                            name="prenom_admin"
                            maxlength="280"
                            required>

                    </div>


                    <div class="col-md-6">

                        <label class="form-label">
                            Nom *
                        </label>

                        <input
                            class="form-control"
                            name="nom_admin"
                            maxlength="280"
                            required>

                    </div>


                    <div class="col-md-6">

                        <label class="form-label">
                            Identifiant de connexion *
                        </label>

                        <input
                            class="form-control"
                            name="identifiant"
                            maxlength="280"
                            autocomplete="off"
                            required>

                    </div>


                    <div class="col-md-6">

                        <label class="form-label">
                            Mot de passe initial (4 caractères minimum) *
                        </label>

                        <div class="input-group">

                            <input
                                class="form-control"
                                type="password"
                                id="mot_de_passe"
                                name="mot_de_passe"
                                minlength="4"
                                autocomplete="new-password"
                                required>

                            <button
                                class="btn btn-outline-secondary"
                                type="button"
                                onclick="afficherMasquerMotDePasse()">

                                <i class="bi bi-eye" id="icone_mot_de_passe"></i>

                            </button>

                        </div>

                    </div>


                    <div class="col-12">

                        <button class="btn btn-warning" type="submit">

                            <i class="bi bi-check-circle"></i>
                            Créer l'entreprise

                        </button>

                    </div>

                </form>

            </div>

        </div>

    </div>


    <!-- ================================================== -->
    <!-- LISTE DES ENTREPRISES -->
    <!-- ================================================== -->

    <div class="card shadow-sm">

        <div class="table-responsive">

            <table class="table table-bordered table-hover table-entreprises">

                <thead class="table-light">

                    <tr>

                        <th>ID</th>
                        <th>Entreprise</th>
                        <th>Code</th>
                        <th>Statut</th>
                        <th>Abonnement</th>
                        <th>Fin</th>

                        <th class="text-center" style="min-width:600px;">

                            Actions

                        </th>

                    </tr>

                </thead>


                <tbody>

                    <?php if (!$entreprises): ?>

                        <tr>

                            <td colspan="7" class="text-center text-muted py-4">
                                Aucune entreprise enregistrée.
                            </td>

                        </tr>

                    <?php endif; ?>


                    <?php foreach ($entreprises as $e): ?>

                        <tr>

                            <td>
                                <?= (int)$e['id'] ?>
                            </td>


                            <td class="fw-semibold">

                                <?= htmlspecialchars(
                                    $e['nom'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>

                                <?php if ((int)$e['id'] === 1): ?>

                                    <span class="badge text-bg-secondary">
                                        Historique
                                    </span>

                                <?php endif; ?>

                            </td>


                            <td>

                                <?= htmlspecialchars(
                                    $e['code'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>

                            </td>


                            <td>

                                <?php if ($e['statut'] === 'actif'): ?>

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
                                    $e['plan'] ?? 'Aucun',
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>

                            </td>


                            <td>

                                <?= htmlspecialchars(
                                    $e['date_fin'] ?: '—',
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>

                            </td>


                            <td>

                                <div class="d-flex flex-wrap justify-content-center align-items-center gap-2">


                                    <!-- DETAILS -->

                                    <a
                                        class="btn btn-sm btn-outline-primary"
                                        href="?voir=<?= (int)$e['id'] ?>">

                                        <i class="bi bi-eye"></i>
                                        

                                    </a>


                                    <!-- MODIFIER -->

                                    <a
                                        class="btn btn-sm btn-outline-warning"
                                        href="modifier_entreprise.php?id=<?= (int)$e['id'] ?>">

                                        <i class="bi bi-pencil-square"></i>
                                        

                                    </a>


                                    <!-- GESTION DES MOTS DE PASSE -->

                                    <a
                                        class="btn btn-sm btn-outline-dark"
                                        href="?gerer_mdp=<?= (int)$e['id'] ?>">

                                        <i class="bi bi-key"></i>
                                       

                                    </a>


                                    <!-- SUPPRIMER -->

                                    <form
                                        method="post"
                                        class="d-inline-flex m-0"
                                        onsubmit="return confirmerSuppression(this);">

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= htmlspecialchars($_SESSION['csrf_saas'], ENT_QUOTES, 'UTF-8') ?>">

                                        <input
                                            type="hidden"
                                            name="action"
                                            value="supprimer_entreprise">

                                        <input
                                            type="hidden"
                                            name="company_id"
                                            value="<?= (int)$e['id'] ?>">

                                        <input
                                            type="hidden"
                                            name="confirmation"
                                            value="">

                                        <button
                                            class="btn btn-sm btn-danger"
                                            type="submit">

                                            <i class="bi bi-trash"></i>
                                            

                                        </button>

                                    </form>


                                    <!-- ACTIVER / SUSPENDRE -->

                                    <form
                                        method="post"
                                        class="d-inline-flex m-0"
                                        onsubmit="return confirm('Confirmer cette modification du statut ?');">

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= htmlspecialchars($_SESSION['csrf_saas'], ENT_QUOTES, 'UTF-8') ?>">

                                        <input
                                            type="hidden"
                                            name="action"
                                            value="changer_statut">

                                        <input
                                            type="hidden"
                                            name="company_id"
                                            value="<?= (int)$e['id'] ?>">

                                        <?php if ($e['statut'] === 'actif'): ?>

                                            <input
                                                type="hidden"
                                                name="statut"
                                                value="suspendu">

                                            <button
                                                class="btn btn-sm btn-outline-danger"
                                                type="submit">

                                                <i class="bi bi-pause-circle"></i>
                                                

                                            </button>

                                        <?php else: ?>

                                            <input
                                                type="hidden"
                                                name="statut"
                                                value="actif">

                                            <button
                                                class="btn btn-sm btn-outline-success"
                                                type="submit">

                                                <i class="bi bi-play-circle"></i>
                                                Activer

                                            </button>

                                        <?php endif; ?>

                                    </form>
                                    <!-- MODIFIER LA DATE D'ABONNEMENT -->

                                    <button
                                        type="button"
                                        class="btn btn-sm btn-outline-warning"
                                        data-bs-toggle="modal"
                                        data-bs-target="#modalAbonnement<?= (int)$e['id'] ?>">

                                        <i class="bi bi-calendar-date"></i>
                                        Date abonnement

                                    </button>

                                </div>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    </div>
    
    <!-- ================================================== -->
<!-- MODALES DE MODIFICATION DES ABONNEMENTS -->
<!-- ================================================== -->

<?php foreach ($entreprises as $e): ?>

    <div
        class="modal fade"
        id="modalAbonnement<?= (int)$e['id'] ?>"
        tabindex="-1"
        aria-hidden="true">

        <div class="modal-dialog modal-dialog-centered">

            <div class="modal-content">

                <form method="post">

                    <!-- EN-TÊTE -->

                    <div class="modal-header bg-warning">

                        <h5 class="modal-title">

                            <i class="bi bi-calendar-date"></i>
                            Modifier l'abonnement

                        </h5>

                        <button
                            type="button"
                            class="btn-close"
                            data-bs-dismiss="modal">
                        </button>

                    </div>


                    <!-- CONTENU -->

                    <div class="modal-body">

                        <!-- Protection CSRF -->

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= htmlspecialchars(
                                $_SESSION['csrf_saas'],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>">


                        <!-- Action -->

                        <input
                            type="hidden"
                            name="action"
                            value="modifier_abonnement">


                        <!-- Identifiant entreprise -->

                        <input
                            type="hidden"
                            name="company_id"
                            value="<?= (int)$e['id'] ?>">


                        <!-- Nom entreprise -->

                        <div class="mb-3">

                            <label class="form-label">
                                Entreprise
                            </label>

                            <input
                                type="text"
                                class="form-control"
                                value="<?= htmlspecialchars(
                                    $e['nom'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>"
                                readonly>

                        </div>


                        <!-- Date de fin -->

                        <div class="mb-3">

                            <label class="form-label">
                                Nouvelle date de fin d'abonnement
                            </label>

                            <input
                                type="date"
                                class="form-control"
                                name="date_fin"
                                value="<?= htmlspecialchars(
                                    $e['date_fin'] ?? '',
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>">

                            <small class="text-muted">

                                Choisissez la nouvelle date dans le calendrier.
                                Laissez vide pour ne pas définir de date de fin.

                            </small>

                        </div>

                    </div>


                    <!-- PIED DE FENÊTRE -->

                    <div class="modal-footer">

                        <button
                            type="button"
                            class="btn btn-secondary"
                            data-bs-dismiss="modal">

                            Annuler

                        </button>


                        <button
                            type="submit"
                            class="btn btn-warning">

                            <i class="bi bi-check-circle"></i>
                            Enregistrer

                        </button>

                    </div>

                </form>

            </div>

        </div>

    </div>

<?php endforeach; ?>

    <!-- ================================================== -->
    <!-- GESTION DES MOTS DE PASSE -->
    <!-- ================================================== -->

    <?php if ($company_mdp_id > 0): ?>

        <div class="card shadow-sm mt-4" id="gestion-mots-de-passe">

            <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">

                <strong>

                    <i class="bi bi-shield-lock"></i>
                    Gestion des mots de passe

                </strong>

                <a
                    href="accueil_administrateur.php"
                    class="btn btn-sm btn-outline-light">

                    Fermer

                </a>

            </div>


            <div class="card-body">

                <?php if (!$entreprise_mdp): ?>

                    <div class="alert alert-danger">
                        Entreprise introuvable.
                    </div>

                <?php else: ?>

                    <h5>

                        <?= htmlspecialchars(
                            $entreprise_mdp['nom'],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>

                    </h5>

                    <p class="text-muted">

                        Code :

                        <?= htmlspecialchars(
                            $entreprise_mdp['code'],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>

                    </p>


                    <div class="alert alert-info">

                        <i class="bi bi-info-circle"></i>

                        Vous pouvez réinitialiser le mot de passe du premier
                        administrateur ou de n'importe quel autre utilisateur
                        de cette entreprise.

                    </div>


                    <?php if (empty($utilisateurs_mdp)): ?>

                        <div class="alert alert-warning">

                            Aucun utilisateur enregistré pour cette entreprise.

                        </div>

                    <?php else: ?>


                        <div class="table-responsive">

                            <table class="table table-bordered table-hover align-middle">

                                <thead class="table-light">

                                    <tr>

                                        <th>ID</th>
                                        <th>Nom et prénom</th>
                                        <th>Identifiant</th>
                                        <th>Rôle</th>
                                        <th class="text-center">Action</th>

                                    </tr>

                                </thead>


                                <tbody>

                                    <?php foreach ($utilisateurs_mdp as $u): ?>

                                        <tr>

                                            <td>
                                                <?= (int)$u['Id'] ?>
                                            </td>


                                            <td>

                                                <?= htmlspecialchars(
                                                    $u['Prenom'] . ' ' . $u['Nom'],
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ) ?>

                                            </td>


                                            <td>

                                                <?= htmlspecialchars(
                                                    $u['Identifiant'],
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ) ?>

                                            </td>


                                            <td>

                                                <?php if (strcasecmp($u['Role'], 'Admin') === 0): ?>

                                                    <span class="badge text-bg-primary">
                                                        Admin
                                                    </span>

                                                <?php else: ?>

                                                    <span class="badge text-bg-secondary">

                                                        <?= htmlspecialchars(
                                                            $u['Role'],
                                                            ENT_QUOTES,
                                                            'UTF-8'
                                                        ) ?>

                                                    </span>

                                                <?php endif; ?>

                                            </td>


                                            <td class="text-center">

                                                <button
                                                    type="button"
                                                    class="btn btn-sm btn-warning"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#modalMdp<?= (int)$u['Id'] ?>">

                                                    <i class="bi bi-key"></i>
                                                    Modifier le mot de passe

                                                </button>

                                            </td>

                                        </tr>

                                    <?php endforeach; ?>

                                </tbody>

                            </table>

                        </div>


                        <!-- MODALES : PLACEES EN DEHORS DU TABLEAU -->

                        <?php foreach ($utilisateurs_mdp as $u): ?>

                            <div
                                class="modal fade"
                                id="modalMdp<?= (int)$u['Id'] ?>"
                                tabindex="-1"
                                aria-hidden="true">

                                <div class="modal-dialog modal-dialog-centered">

                                    <div class="modal-content">

                                        <form method="post" autocomplete="off">

                                            <div class="modal-header bg-warning">

                                                <h5 class="modal-title">

                                                    <i class="bi bi-key"></i>
                                                    Réinitialiser le mot de passe

                                                </h5>

                                                <button
                                                    type="button"
                                                    class="btn-close"
                                                    data-bs-dismiss="modal">
                                                </button>

                                            </div>


                                            <div class="modal-body">

                                                <input
                                                    type="hidden"
                                                    name="csrf_token"
                                                    value="<?= htmlspecialchars($_SESSION['csrf_saas'], ENT_QUOTES, 'UTF-8') ?>">

                                                <input
                                                    type="hidden"
                                                    name="action"
                                                    value="reinitialiser_mot_de_passe">

                                                <input
                                                    type="hidden"
                                                    name="company_id"
                                                    value="<?= (int)$company_mdp_id ?>">

                                                <input
                                                    type="hidden"
                                                    name="utilisateur_id"
                                                    value="<?= (int)$u['Id'] ?>">


                                                <div class="mb-3">

                                                    <label class="form-label">
                                                        Utilisateur
                                                    </label>

                                                    <input
                                                        type="text"
                                                        class="form-control"
                                                        value="<?= htmlspecialchars($u['Prenom'] . ' ' . $u['Nom'], ENT_QUOTES, 'UTF-8') ?>"
                                                        readonly>

                                                </div>


                                                <div class="mb-3">

                                                    <label class="form-label">
                                                        Identifiant
                                                    </label>

                                                    <input
                                                        type="text"
                                                        class="form-control"
                                                        value="<?= htmlspecialchars($u['Identifiant'], ENT_QUOTES, 'UTF-8') ?>"
                                                        readonly>

                                                </div>


                                                <div class="mb-3">

                                                    <label class="form-label">
                                                        Nouveau mot de passe
                                                    </label>

                                                    <input
                                                        type="password"
                                                        class="form-control"
                                                        name="nouveau_mdp"
                                                        minlength="4"
                                                        autocomplete="new-password"
                                                        required>

                                                </div>


                                                <div class="mb-3">

                                                    <label class="form-label">
                                                        Confirmer le nouveau mot de passe
                                                    </label>

                                                    <input
                                                        type="password"
                                                        class="form-control"
                                                        name="confirmation_mdp"
                                                        minlength="4"
                                                        autocomplete="new-password"
                                                        required>

                                                </div>


                                                <div class="alert alert-warning small mb-0">

                                                    <i class="bi bi-exclamation-triangle"></i>

                                                    L'ancien mot de passe sera remplacé.
                                                    Cette opération ne nécessite pas
                                                    l'ancien mot de passe.

                                                </div>

                                            </div>


                                            <div class="modal-footer">

                                                <button
                                                    type="button"
                                                    class="btn btn-secondary"
                                                    data-bs-dismiss="modal">

                                                    Annuler

                                                </button>


                                                <button
                                                    type="submit"
                                                    class="btn btn-warning">

                                                    <i class="bi bi-check-circle"></i>
                                                    Confirmer la modification

                                                </button>

                                            </div>

                                        </form>

                                    </div>

                                </div>

                            </div>

                        <?php endforeach; ?>


                    <?php endif; ?>

                <?php endif; ?>

            </div>

        </div>

    <?php endif; ?>


    <!-- ================================================== -->
    <!-- DETAILS ENTREPRISE -->
    <!-- ================================================== -->

    <?php if ($detail): ?>

        <div class="card shadow-sm mt-4" id="details">

            <div class="card-header d-flex justify-content-between">

                <strong>

                    Fiche entreprise —

                    <?= htmlspecialchars(
                        $detail['nom'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>

                </strong>

                <a
                    href="accueil_administrateur.php"
                    class="btn-close"
                    aria-label="Fermer">
                </a>

            </div>


            <div class="card-body">

                <div class="row g-3">


                    <div class="col-md-4">

                        <div class="text-muted small">
                            Identifiant
                        </div>

                        <strong>
                            <?= (int)$detail['id'] ?>
                        </strong>

                    </div>


                    <div class="col-md-4">

                        <div class="text-muted small">
                            Code
                        </div>

                        <strong>

                            <?= htmlspecialchars(
                                $detail['code'],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>

                        </strong>

                    </div>


                    <div class="col-md-4">

                        <div class="text-muted small">
                            Statut
                        </div>

                        <strong>

                            <?= htmlspecialchars(
                                $detail['statut'],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>

                        </strong>

                    </div>


                    <div class="col-md-4">

                        <div class="text-muted small">
                            Responsable
                        </div>

                        <strong>

                            <?= htmlspecialchars(
                                $detail['responsable'] ?? '—',
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>

                        </strong>

                    </div>


                    <div class="col-md-4">

                        <div class="text-muted small">
                            Activité
                        </div>

                        <strong>

                            <?= htmlspecialchars(
                                $detail['activite'] ?? '—',
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>

                        </strong>

                    </div>


                    <div class="col-md-4">

                        <div class="text-muted small">
                            Adresse
                        </div>

                        <strong>

                            <?= htmlspecialchars(
                                $detail['adresse'] ?? '—',
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>

                        </strong>

                    </div>


                    <div class="col-md-4">

                        <div class="text-muted small">
                            Téléphone 1
                        </div>

                        <strong>

                            <?= htmlspecialchars(
                                $detail['telephone1'] ?? '—',
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>

                        </strong>

                    </div>


                    <div class="col-md-4">

                        <div class="text-muted small">
                            Téléphone 2
                        </div>

                        <strong>

                            <?= htmlspecialchars(
                                $detail['telephone2'] ?? '—',
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>

                        </strong>

                    </div>


                    <div class="col-md-4">

                        <div class="text-muted small">
                            Téléphone 3
                        </div>

                        <strong>

                            <?= htmlspecialchars(
                                $detail['telephone3'] ?? '—',
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>

                        </strong>

                    </div>


                    <div class="col-md-4">

                        <div class="text-muted small">
                            E-mail
                        </div>

                        <strong>

                            <?= htmlspecialchars(
                                $detail['email'] ?? '—',
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>

                        </strong>

                    </div>


                    <div class="col-md-4">

                        <div class="text-muted small">
                            Logo 1
                        </div>

                        <?php if (!empty($detail['logo1'])): ?>

                            <img
                                src="../<?= htmlspecialchars($detail['logo1'], ENT_QUOTES, 'UTF-8') ?>"
                                alt="Logo 1"
                                style="max-width:120px;max-height:70px;">

                        <?php else: ?>

                            <strong>—</strong>

                        <?php endif; ?>

                    </div>


                    <div class="col-md-4">

                        <div class="text-muted small">
                            Logo 2
                        </div>

                        <?php if (!empty($detail['logo2'])): ?>

                            <img
                                src="../<?= htmlspecialchars($detail['logo2'], ENT_QUOTES, 'UTF-8') ?>"
                                alt="Logo 2"
                                style="max-width:120px;max-height:70px;">

                        <?php else: ?>

                            <strong>—</strong>

                        <?php endif; ?>

                    </div>


                    <div class="col-md-4">

                        <div class="text-muted small">
                            Image de fond
                        </div>

                        <?php if (!empty($detail['image_fond'])): ?>

                            <img
                                src="../<?= htmlspecialchars($detail['image_fond'], ENT_QUOTES, 'UTF-8') ?>"
                                alt="Image de fond"
                                style="max-width:160px;max-height:90px;">

                        <?php else: ?>

                            <strong>—</strong>

                        <?php endif; ?>

                    </div>


                    <div class="col-md-4">

                        <div class="text-muted small">
                            Date de création
                        </div>

                        <strong>

                            <?= htmlspecialchars(
                                $detail['date_creation'],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>

                        </strong>

                    </div>


                    <div class="col-md-4">

                        <div class="text-muted small">
                            Formule
                        </div>

                        <strong>

                            <?= htmlspecialchars(
                                $detail['plan'] ?? 'Aucun abonnement',
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>

                        </strong>

                    </div>


                    <div class="col-md-4">

                        <div class="text-muted small">
                            Statut abonnement
                        </div>

                        <strong>

                            <?= htmlspecialchars(
                                $detail['statut_abonnement'] ?? '—',
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>

                        </strong>

                    </div>


                    <div class="col-md-4">

                        <div class="text-muted small">
                            Début abonnement
                        </div>

                        <strong>

                            <?= htmlspecialchars(
                                $detail['date_debut'] ?? '—',
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>

                        </strong>

                    </div>


                    <div class="col-md-4">

                        <div class="text-muted small">
                            Fin abonnement
                        </div>

                        <strong>

                            <?= htmlspecialchars(
                                $detail['date_fin'] ?? '—',
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>

                        </strong>

                    </div>


                </div>

            </div>

        </div>

    <?php elseif ($detail_id > 0): ?>

        <div class="alert alert-warning mt-4">
            Entreprise introuvable.
        </div>

    <?php endif; ?>


</div>


<!-- ====================================================== -->
<!-- JAVASCRIPT -->
<!-- ====================================================== -->

<script>

// ======================================================
// AFFICHER / MASQUER LE MOT DE PASSE INITIAL
// ======================================================

function afficherMasquerMotDePasse() {

    const champ = document.getElementById('mot_de_passe');
    const icone = document.getElementById('icone_mot_de_passe');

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


// ======================================================
// CONFIRMATION DE SUPPRESSION DEFINITIVE
// ======================================================

function confirmerSuppression(formulaire) {

    const confirmation = confirm(
        "ATTENTION !\n\n" +
        "Vous allez supprimer définitivement cette entreprise ainsi que :\n\n" +
        "- Ses utilisateurs et leurs comptes ;\n" +
        "- Ses clients ;\n" +
        "- Ses caisses et mouvements ;\n" +
        "- Ses opérations d'achat et de vente d'or ;\n" +
        "- Ses virements ;\n" +
        "- Ses abonnements ;\n" +
        "- Ses autres données présentes dans les tables prévues ;\n" +
        "- Ses fichiers et images.\n\n" +
        "La table bareme sera conservée.\n\n" +
        "Cette opération est irréversible.\n\n" +
        "Voulez-vous continuer ?"
    );

    if (!confirmation) {
        return false;
    }

    const saisie = prompt(
        "Pour confirmer la suppression définitive, tapez exactement : SUPPRIMER"
    );

    if (saisie !== 'SUPPRIMER') {

        alert("Confirmation incorrecte. Aucune suppression effectuée.");

        return false;
    }

    formulaire.querySelector('[name="confirmation"]').value = saisie;

    return true;
}

</script>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
