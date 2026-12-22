
<?php

// ======================================================
// 1. SESSION ET CONNEXION
// ======================================================

require_once __DIR__ . '/../includes/session_check.php';
require_once __DIR__ . '/../functions/functions.php';

$company_id = (int)($_SESSION['company_id'] ?? 0);

if ($company_id <= 0) {
    die("Session entreprise invalide. Reconnectez-vous.");
}

$message = "";

$Prenom = "";
$Nom = "";
$Identifiant = "";
$Password = "";

$id = 0;

// ======================================================
// 2. CHARGER UN UTILISATEUR POUR MODIFICATION
// ======================================================

if (isset($_GET['edit'])) {

    $id = (int)$_GET['edit'];

    $stmtEdit = mysqli_prepare(
        $conn,
        "SELECT Id, Prenom, Nom, Identifiant
         FROM Utilisateurs
         WHERE Id = ? AND company_id = ?
         LIMIT 1"
    );

    mysqli_stmt_bind_param($stmtEdit, "ii", $id, $company_id);
    mysqli_stmt_execute($stmtEdit);

    $resultEdit = mysqli_stmt_get_result($stmtEdit);
    $rowEdit = mysqli_fetch_assoc($resultEdit);

    mysqli_stmt_close($stmtEdit);

    if ($rowEdit) {

        $Prenom = $rowEdit['Prenom'];
        $Nom = $rowEdit['Nom'];
        $Identifiant = $rowEdit['Identifiant'];

    } else {

        $id = 0;
        $message = "Utilisateur introuvable ou non autorisé.";
    }
}

// ======================================================
// 3. AJOUTER UN UTILISATEUR
// ======================================================

if (isset($_POST['btn_ajouter'])) {

    $id = 0;

    $Prenom = trim($_POST['txtPrenom'] ?? '');
    $Nom = trim($_POST['txtNom'] ?? '');
    $Identifiant = trim($_POST['txtIdentifiant'] ?? '');
    $Password = $_POST['txtPassword'] ?? '';

    if (
        $Prenom === '' ||
        $Nom === '' ||
        $Identifiant === '' ||
        $Password === ''
    ) {

        $message = "Veuillez remplir tous les champs.";

    } else {

        // Vérifier si l'identifiant existe déjà
        $stmtCheck = mysqli_prepare(
            $conn,
            "SELECT Id
             FROM Utilisateurs
             WHERE Identifiant = ?
             AND company_id = ?
             LIMIT 1"
        );

        mysqli_stmt_bind_param($stmtCheck, "si", $Identifiant, $company_id);
        mysqli_stmt_execute($stmtCheck);

        $resultCheck = mysqli_stmt_get_result($stmtCheck);
        $existe = mysqli_fetch_assoc($resultCheck);

        mysqli_stmt_close($stmtCheck);

        if ($existe) {

            $message = "Cet identifiant est déjà utilisé.";

        } else {

            $save = ajout_user(
                $Prenom,
                $Nom,
                $Identifiant,
                $Password
            );

            if ($save) {
                header("Location: inscription.php");
                exit();
            } else {
                $message = "Erreur lors de l'enregistrement de l'utilisateur.";
            }
        }
    }
}

// ======================================================
// 4. MODIFIER UN UTILISATEUR
// ======================================================

if (isset($_POST['btn_modifier'])) {

    $id = (int)($_POST['txtId'] ?? 0);

    $Prenom = trim($_POST['txtPrenom'] ?? '');
    $Nom = trim($_POST['txtNom'] ?? '');
    $Identifiant = trim($_POST['txtIdentifiant'] ?? '');
    $Password = $_POST['txtPassword'] ?? '';

    if (
        $id <= 0 ||
        $Prenom === '' ||
        $Nom === '' ||
        $Identifiant === ''
    ) {

        $message = "Veuillez vérifier les informations saisies.";

    } else {

        // Vérifier que l'utilisateur appartient à l'entreprise
        $stmtUser = mysqli_prepare(
            $conn,
            "SELECT Id
             FROM Utilisateurs
             WHERE Id = ?
             AND company_id = ?
             LIMIT 1"
        );

        mysqli_stmt_bind_param($stmtUser, "ii", $id, $company_id);
        mysqli_stmt_execute($stmtUser);

        $resultUser = mysqli_stmt_get_result($stmtUser);
        $utilisateurExiste = mysqli_fetch_assoc($resultUser);

        mysqli_stmt_close($stmtUser);

        if (!$utilisateurExiste) {

            $message = "Utilisateur introuvable ou non autorisé.";

        } else {

            // Vérifier si l'identifiant est utilisé par un autre utilisateur
            $stmtCheck = mysqli_prepare(
                $conn,
                "SELECT Id
                 FROM Utilisateurs
                 WHERE Identifiant = ?
                 AND company_id = ?
                 AND Id <> ?
                 LIMIT 1"
            );

            mysqli_stmt_bind_param(
                $stmtCheck,
                "sii",
                $Identifiant,
                $company_id,
                $id
            );

            mysqli_stmt_execute($stmtCheck);

            $resultCheck = mysqli_stmt_get_result($stmtCheck);
            $identifiantExiste = mysqli_fetch_assoc($resultCheck);

            mysqli_stmt_close($stmtCheck);

            if ($identifiantExiste) {

                $message = "Cet identifiant est déjà utilisé par un autre utilisateur.";

            } else {

                if ($Password !== '') {

                    // Modification avec nouveau mot de passe
                    $stmtUpdate = mysqli_prepare(
                        $conn,
                        "UPDATE Utilisateurs
                         SET Prenom = ?,
                             Nom = ?,
                             Identifiant = ?,
                             Password = ?
                         WHERE Id = ?
                         AND company_id = ?"
                    );

                    mysqli_stmt_bind_param(
                        $stmtUpdate,
                        "ssssii",
                        $Prenom,
                        $Nom,
                        $Identifiant,
                        $Password,
                        $id,
                        $company_id
                    );

                } else {

                    // Conserver l'ancien mot de passe
                    $stmtUpdate = mysqli_prepare(
                        $conn,
                        "UPDATE Utilisateurs
                         SET Prenom = ?,
                             Nom = ?,
                             Identifiant = ?
                         WHERE Id = ?
                         AND company_id = ?"
                    );

                    mysqli_stmt_bind_param(
                        $stmtUpdate,
                        "sssii",
                        $Prenom,
                        $Nom,
                        $Identifiant,
                        $id,
                        $company_id
                    );
                }

                $ok = mysqli_stmt_execute($stmtUpdate);

                mysqli_stmt_close($stmtUpdate);

                if ($ok) {
                    header("Location: inscription.php");
                    exit();
                } else {
                    $message = "Erreur lors de la modification de l'utilisateur.";
                }
            }
        }
    }
}

// ======================================================
// 5. SUPPRIMER UN UTILISATEUR
// ======================================================

if (isset($_GET['delete'])) {

    $idDelete = (int)$_GET['delete'];

    if ($idDelete > 0) {

        $stmtDelete = mysqli_prepare(
            $conn,
            "DELETE FROM Utilisateurs
             WHERE Id = ?
             AND company_id = ?"
        );

        mysqli_stmt_bind_param(
            $stmtDelete,
            "ii",
            $idDelete,
            $company_id
        );

        $ok = mysqli_stmt_execute($stmtDelete);

        mysqli_stmt_close($stmtDelete);

        if ($ok) {
            header("Location: inscription.php");
            exit();
        } else {
            $message = "Erreur lors de la suppression.";
        }
    }
}

// ======================================================
// 6. LISTE DES UTILISATEURS
// ======================================================

$stmtListe = mysqli_prepare(
    $conn,
    "SELECT Id, Prenom, Nom, Identifiant
     FROM Utilisateurs
     WHERE company_id = ?
     ORDER BY Id DESC"
);

mysqli_stmt_bind_param($stmtListe, "i", $company_id);
mysqli_stmt_execute($stmtListe);

$result = mysqli_stmt_get_result($stmtListe);

// ======================================================
// 7. ENTÊTE
// ======================================================

include __DIR__ . '/../includes/header.php';

?>

<body>

    <?php if ($message !== "") { ?>

        <div class="message">
            <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
        </div>

    <?php } ?>

    <div class="container">

        <?php
        include __DIR__ . '/../includes/aside.php';
        include __DIR__ . '/../includes/nav.php';
        ?>

        <div class="main">

            <!-- ======================================
                 FORMULAIRE UTILISATEUR
            ======================================= -->

            <div class="sign_container">

                <h2>
                    <?php
                    echo ($id > 0)
                        ? "MODIFICATION UTILISATEUR"
                        : "AJOUT UTILISATEUR";
                    ?>
                </h2>

                <form action="" method="post" autocomplete="off">

                    <label class="lbl">Prénom</label>

                    <input
                        type="text"
                        class="Prenom"
                        name="txtPrenom"
                        autocomplete="off"
                        value="<?php echo htmlspecialchars($Prenom, ENT_QUOTES, 'UTF-8'); ?>"
                        required
                    >

                    <label class="lbl">Nom</label>

                    <input
                        type="text"
                        class="Nom"
                        name="txtNom"
                        autocomplete="off"
                        value="<?php echo htmlspecialchars($Nom, ENT_QUOTES, 'UTF-8'); ?>"
                        required
                    >

                    <label class="lbl">Identifiant</label>

                    <input
                        type="text"
                        class="Identifiant"
                        name="txtIdentifiant"
                        autocomplete="off"
                        value="<?php echo htmlspecialchars($Identifiant, ENT_QUOTES, 'UTF-8'); ?>"
                        required
                    >

                    <label class="lbl">Mot de passe</label>

                    <input
                        type="password"
                        class="Password"
                        name="txtPassword"
                        autocomplete="new-password"
                        placeholder="<?php
                        echo ($id > 0)
                            ? 'Laisser vide pour conserver le mot de passe'
                            : 'Mot de passe';
                        ?>"
                        <?php echo ($id <= 0) ? 'required' : ''; ?>
                    >

                    <input
                        type="hidden"
                        name="txtId"
                        value="<?php echo (int)$id; ?>"
                    >

                    <br>

                    <!-- BOUTONS -->

                    <?php if ($id > 0) { ?>

                        <button
                            type="submit"
                            name="btn_modifier"
                            class="btn_modifier">
                            MODIFIER
                        </button>

                        <a href="inscription.php" class="btn_ajouter">
                            ANNULER
                        </a>

                    <?php } else { ?>

                        <button
                            type="submit"
                            name="btn_ajouter"
                            class="btn_ajouter">
                            AJOUTER
                        </button>

                    <?php } ?>

                </form>

            </div>

            <!-- ======================================
                 TABLEAU DES UTILISATEURS
            ======================================= -->

            <div class="slide-table">

                <h3>Liste des utilisateurs</h3>

                <table border="1">

                    <tr>
                        <th>Prénom</th>
                        <th>Nom</th>
                        <th>Identifiant</th>
                        <th>Modifier</th>
                        <th>Supprimer</th>
                    </tr>

                    <?php if ($result && mysqli_num_rows($result) > 0) { ?>

                        <?php while ($row = mysqli_fetch_assoc($result)) { ?>

                            <tr>

                                <td>
                                    <?php echo htmlspecialchars($row['Prenom'], ENT_QUOTES, 'UTF-8'); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($row['Nom'], ENT_QUOTES, 'UTF-8'); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($row['Identifiant'], ENT_QUOTES, 'UTF-8'); ?>
                                </td>

                                <td>
                                    <a
                                        href="inscription.php?edit=<?php echo (int)$row['Id']; ?>"
                                        title="Modifier cet utilisateur"
                                    >
                                        <div class="text-center">
                                            <i class="bi bi-pencil-square fs-4"></i>
                                        </div>
                                    </a>
                                </td>

                                <td>
                                    <a
                                        href="inscription.php?delete=<?php echo (int)$row['Id']; ?>"
                                        title="Supprimer cet utilisateur"
                                        onclick="return confirm('Voulez-vous vraiment supprimer cet utilisateur ?')"
                                    >
                                        <div class="text-center">
                                            <i class="bi bi-trash fs-4"></i>
                                        </div>
                                    </a>
                                </td>

                            </tr>

                        <?php } ?>

                    <?php } else { ?>

                        <tr>
                            <td colspan="5">Aucun utilisateur</td>
                        </tr>

                    <?php } ?>

                </table>

            </div>

        </div>

    </div>

</body>
</html>

<?php

mysqli_stmt_close($stmtListe);

?>
