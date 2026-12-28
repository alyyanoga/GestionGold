function toggleSidebar(){
    document.getElementById("sidebar").classList.toggle("active");
}

function ouvrirModal(){

    document.getElementById("modalClient").style.display = "block";

}

function fermerModal(){

    document.getElementById("modalClient").style.display = "none";
}

function ouvrirModalEngagementAchat() {

    const modal = document.getElementById("modalClientEngagementAchat");

    if (!modal) {
        console.error("Modal introuvable");
        return;
    }

    modal.style.display = "block";
    modal.style.visibility = "visible";
    modal.classList.add("active");

    console.log("Modal ouvert");

    actualiserListeClientsEngagement();
}

function fermerModalEngagementAchat(){

    document.getElementById("modalClientEngagementAchat").style.display = "none";
}


function ouvrirModalEngagementVente() {

    const modal = document.getElementById("modalClientEngagementVente");

    if (!modal) {
        console.error("Modal introuvable");
        return;
    }

    modal.style.display = "block";
    modal.style.visibility = "visible";
    modal.classList.add("active");

    console.log("Modal ouvert");

    actualiserListeClientsEngagementVente();
}

function fermerModalEngagementVente(){

    document.getElementById("modalClientEngagementVente").style.display = "none";
}

let typeSelectionEngagement = "";

function ouvrirModal(type){

    typeSelectionEngagement = type;

    document.getElementById("modalClientEngagementAchat").style.display = "block";

}

let typeSelectionEngagementVente = "";

function ouvrirModal(type){

    typeSelectionEngagementVente = type;

    document.getElementById("modalClientEngagementVente").style.display = "block";

}

let typeSelection = "";

function ouvrirModal(type){

    typeSelection = type;

    document.getElementById("modalClient").style.display = "block";

}

async function selectionnerClient(Nom, Numero, IdClient, Solde) {

    document.getElementById("txtNomComplet").value = Nom;
    document.getElementById("txtRepClient").value = Nom;
    document.getElementById("txtCompte").value = Numero;
    document.getElementById("txtIdClient").value = IdClient;
    document.getElementById("txtSolde").value = Solde;

    document.getElementById("txtMontant").disabled = false;
    document.getElementById("txtDate").disabled = false;
    document.getElementById("txtRepClient").disabled = false;
    document.getElementById("txtcheckbox").disabled = false;
    document.getElementById("btn_valider").disabled = false;

    document.getElementById("modalClient").style.display = "none";

    // Récupérer le régiment
    const numero = await chargerDernierRegimentDepotRetrait(IdClient);

    if (!numero) {
        return;
    }

    // Recharger la page en conservant le régiment
    window.location.href =
        window.location.pathname +
        "?txtIdClient=" + encodeURIComponent(IdClient) +
        "&txtRegiment=" + encodeURIComponent(numero);
}


async function selectionnerVirementClient(Nom, IdClient, Numero, Solde) {

    if (typeSelection === "debiteur") {

        let crediteur = document.getElementById("txtCrediteur").value;

        if (crediteur === Nom) {
            alert("Le débiteur et le créditeur doivent être différents");
            return;
        }

        // Récupérer le régiment uniquement pour le débiteur
        const numero = await chargerDernierRegimentDepotRetrait(IdClient);

        if (!numero) {
            return;
        }

        // Afficher le régiment
        document.getElementById("txtRegiment").value = numero;

        document.getElementById("txtDebiteur").value = Nom;
        document.getElementById("txtIdClientDebiteur").value = IdClient;
        document.getElementById("txtCompteDebiteur").value = Numero;
        document.getElementById("txtSoldeDebiteur").value = Solde;

    } 
    else if (typeSelection === "crediteur") {

        let debiteur = document.getElementById("txtDebiteur").value;

        if (debiteur === Nom) {
            alert("Le débiteur et le créditeur doivent être différents");
            return;
        }

        // Ne pas générer un nouveau régiment
        document.getElementById("txtCrediteur").value = Nom;
        document.getElementById("txtIdClientCrediteur").value = IdClient;
        document.getElementById("txtCompteCrediteur").value = Numero;
        document.getElementById("txtSoldeCrediteur").value = Solde;
    }

    document.getElementById("modalClient").style.display = "none";
}

//SELECTIONNER CLIENT GOLD
function selectionnerClientGold(Nom, rep_client, Numero, IdClient, SoldeClient){


    let typeOperation = document.getElementById("type_operation").value;

    console.log("Type opération :", typeOperation);

    document.getElementById("nom_client").value = Nom;
    document.getElementById("rep_client").value = rep_client;
    document.getElementById("numero_compte").value = Numero;
    document.getElementById("txtIdClient").value = IdClient;
   document.getElementById("solde_client").value = Number(SoldeClient).toLocaleString('fr-FR', {
    maximumFractionDigits: 0
});

    document.getElementById("modalClient").style.display = "none";

    console.log(document.getElementById("type_operation").value);
    fetch("../functions/modifier_temp_transaction.php", {
        method: "POST",
        headers: {
            "Content-Type": "application/x-www-form-urlencoded"
        },
        body:
            "txt_nom_client=" + encodeURIComponent(Nom) +
            "&txt_rep_client=" + encodeURIComponent(rep_client) +
            "&txt_numero_compte=" + encodeURIComponent(Numero) +
            "&txtIdClient=" + encodeURIComponent(IdClient) +
            "&solde_client=" + encodeURIComponent(SoldeClient) +
            "&txt_type_operation=" + encodeURIComponent(typeOperation)
    })
    .then(response => response.json())
    .then(data => {
        console.log(data);
    });

    // Modifier l'URL sans recharger la page
    let nouvelleUrl = window.location.pathname + "?txtIdClient=" + IdClient;
    history.pushState(null, "", nouvelleUrl);

    console.log("ID Client :", IdClient);

    // Ici tu peux appeler une fonction AJAX si tu veux charger les opérations
    // chargerOperationsClient(IdClient);
}


// SELECTIONNER CLIENT GOLD ENGAGEMENT ACHAT
// SELECTIONNER CLIENT GOLD ENGAGEMENT ACHAT
function selectionnerClientGoldEngagement(Nom, rep_client, Numero, IdClient, SoldeClient) {

    // REMPLIR LES CHAMPS
    document.getElementById("nom_client").value = Nom;
    document.getElementById("rep_client").value = rep_client;
    document.getElementById("numero_compte").value = Numero;
    document.getElementById("txtIdClient").value = IdClient;
    document.getElementById("txtSoldeClient").value = SoldeClient;

    chargerDernierRegiment(IdClient);

    // FERMER LE MODAL
    const modal = document.getElementById("modalClientEngagementAchat");

    if (modal) {
        modal.style.display = "none";
        modal.style.visibility = "hidden";
        modal.classList.remove("active");
    }

    // MODIFIER L'URL SANS RECHARGER
    let nouvelleUrl = window.location.pathname +
        "?txtIdClient=" + encodeURIComponent(IdClient);

    history.pushState(null, "", nouvelleUrl);

    // CHARGER LES OPERATIONS DU CLIENT
    chargerOperationsClientEngagementAchat(IdClient);

    

    console.log("ID Client :", IdClient);
}

//--------------ENGAGEMENT VENTE-------------------------///
function selectionnerClientGoldEngagementVente(Nom, rep_client, Numero, IdClient, SoldeClient) {

    // REMPLIR LES CHAMPS
    document.getElementById("nom_client").value = Nom;
    document.getElementById("rep_client").value = rep_client;
    document.getElementById("numero_compte").value = Numero;
    document.getElementById("txtIdClient").value = IdClient;
    document.getElementById("txtSoldeClient").value = SoldeClient;

    chargerDernierRegiment(IdClient);

    // FERMER LE MODAL
    const modal = document.getElementById("modalClientEngagementVente");

    if (modal) {
        modal.style.display = "none";
        modal.style.visibility = "hidden";
        modal.classList.remove("active");
    }

    // MODIFIER L'URL SANS RECHARGER
    let nouvelleUrl = window.location.pathname +
        "?txtIdClient=" + encodeURIComponent(IdClient);

    history.pushState(null, "", nouvelleUrl);

    // CHARGER LES OPERATIONS DU CLIENT
    chargerOperationsClientEngagementVente(IdClient);

    

    console.log("ID Client :", IdClient);
}


function chargerOperationsClientEngagementAchat(IdClient) {

    fetch("../functions/charger_operations_engagement_achat.php", {
        method: "POST",
        headers: {
            "Content-Type": "application/x-www-form-urlencoded"
        },
        body: "txtIdClient=" + encodeURIComponent(IdClient)
    })

    .then(response => response.json())

    .then(data => {

        console.log("Opérations du client :", data);

        const tbody = document.getElementById("tableEngagementAchat");

        if (!tbody) {
            console.error("Tableau tableEngagementAchat introuvable.");
            return;
        }

        // VIDER LE TABLEAU
        tbody.innerHTML = "";

        if (data.success) {

            if (data.operations.length === 0) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="6">Aucune opération trouvée.</td>
                    </tr>
                `;
                return;
            }

            // PARCOURIR LES OPERATIONS
            data.operations.forEach(operation => {

                console.log("Opération reçue :", operation);

                const ligne = document.createElement("tr");

                ligne.style.cursor = "pointer";

                ligne.innerHTML = `
                <td>${Number(operation.Base ?? 0).toLocaleString('fr-FR')}</td>
                <td>${operation.PoidsAir ?? ''}</td>
                <td>${operation.PoidsEau ?? ''}</td>
                <td>${operation.Densite ?? ''}</td>
                <td>${operation.Carat ?? ''}</td>
                <td>${Number(operation.Montant ?? 0).toLocaleString('fr-FR')}</td>
            `;
               // CLIQUER SUR UNE LIGNE
ligne.addEventListener("click", function () {

    // RETIRER L'ANCIENNE SELECTION
    tbody.querySelectorAll("tr").forEach(tr => {
        tr.classList.remove("ligne-selectionnee");
    });

    // SELECTIONNER LA LIGNE
    ligne.classList.add("ligne-selectionnee");

   console.log("PROPRIETES :", JSON.stringify(operation, null, 2));

    // RECUPERER L'ID DE L'OPERATION
    document.getElementById("id_operation").value = operation.Id;

    console.log("ID de l'opération sélectionnée :", operation.Id);

    // REMPLIR LES INPUTS BAMAKO
    document.getElementById("base_bamako").value =
        Number(operation.Base ?? 0).toLocaleString('fr-FR');

    document.getElementById("poids_air_bamako").value =
        operation.PoidsAir ?? '';

    document.getElementById("poids_eau_bamako").value =
        operation.PoidsEau ?? '';

    document.getElementById("densite_bamako").value =
        operation.Densite ?? '';

    document.getElementById("carat_bamako").value =
        operation.Carat ?? '';

    document.getElementById("montant_bamako").value =
        Number(operation.Montant ?? 0).toLocaleString('fr-FR');

    // REMPLIR LES INPUTS DUBAI INITIALEMENT
    document.getElementById("base_dubai").value =
        Number(operation.Base ?? 0).toLocaleString('fr-FR');

    document.getElementById("poids_eau_dubai").value =
        operation.PoidsEau ?? '';

    document.getElementById("densite_dubai").value =
        operation.Densite ?? '';

   // document.getElementById("carat_dubai").value =
    //    operation.Carat ?? '';

    // CALCULER LA DIFFERENCE
    calculerDifferenceMontant();

    console.log("Opération sélectionnée :", operation);

});

                tbody.appendChild(ligne);

            });

        } else {

            console.error("Erreur PHP :", data.message);

        }

    })

    .catch(error => {
        console.error("Erreur chargement opérations :", error);
    });
}

//----------CHARGER OPERATION CLIENT ENGAGEMENT VENTE-------//
function chargerOperationsClientEngagementVente(IdClient) {

    fetch("../functions/charger_operations_engagement_vente.php", {
        method: "POST",
        headers: {
            "Content-Type": "application/x-www-form-urlencoded"
        },
        body: "txtIdClient=" + encodeURIComponent(IdClient)
    })

    .then(response => response.json())

    .then(data => {

        console.log("Opérations du client :", data);

        const tbody = document.getElementById("tableEngagementVente");

        if (!tbody) {
            console.error("Tableau tableEngagementAchat introuvable.");
            return;
        }

        // VIDER LE TABLEAU
        tbody.innerHTML = "";

        if (data.success) {

            if (data.operations.length === 0) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="6">Aucune opération trouvée.</td>
                    </tr>
                `;
                return;
            }

            // PARCOURIR LES OPERATIONS
            data.operations.forEach(operation => {

                console.log("Opération reçue :", operation);

                const ligne = document.createElement("tr");

                ligne.style.cursor = "pointer";

                ligne.innerHTML = `
                <td>${Number(operation.Base ?? 0).toLocaleString('fr-FR')}</td>
                <td>${operation.PoidsAir ?? ''}</td>
                <td>${operation.PoidsEau ?? ''}</td>
                <td>${operation.Densite ?? ''}</td>
                <td>${operation.Carat ?? ''}</td>
                <td>${Number(operation.Montant ?? 0).toLocaleString('fr-FR')}</td>
            `;
               // CLIQUER SUR UNE LIGNE
ligne.addEventListener("click", function () {

    // RETIRER L'ANCIENNE SELECTION
    tbody.querySelectorAll("tr").forEach(tr => {
        tr.classList.remove("ligne-selectionnee");
    });

    // SELECTIONNER LA LIGNE
    ligne.classList.add("ligne-selectionnee");

   console.log("PROPRIETES :", JSON.stringify(operation, null, 2));

    // RECUPERER L'ID DE L'OPERATION
    document.getElementById("id_operation").value = operation.Id;

    console.log("ID de l'opération sélectionnée :", operation.Id);

    // REMPLIR LES INPUTS BAMAKO
    document.getElementById("base_bamako").value =
        Number(operation.Base ?? 0).toLocaleString('fr-FR');

    document.getElementById("poids_air_bamako").value =
        operation.PoidsAir ?? '';

    document.getElementById("poids_eau_bamako").value =
        operation.PoidsEau ?? '';

    document.getElementById("densite_bamako").value =
        operation.Densite ?? '';

    document.getElementById("carat_bamako").value =
        operation.Carat ?? '';

    document.getElementById("montant_bamako").value =
        Number(operation.Montant ?? 0).toLocaleString('fr-FR');

    // REMPLIR LES INPUTS DUBAI INITIALEMENT
    document.getElementById("base_dubai").value =
        Number(operation.Base ?? 0).toLocaleString('fr-FR');

    document.getElementById("poids_eau_dubai").value =
        operation.PoidsEau ?? '';

    document.getElementById("densite_dubai").value =
        operation.Densite ?? '';

   // document.getElementById("carat_dubai").value =
    //    operation.Carat ?? '';

    // CALCULER LA DIFFERENCE
    calculerDifferenceMontant();

    console.log("Opération sélectionnée :", operation);

});

                tbody.appendChild(ligne);

            });

        } else {

            console.error("Erreur PHP :", data.message);

        }

    })

    .catch(error => {
        console.error("Erreur chargement opérations :", error);
    });
}


//----------SEPARATEUR DE MILLIER A LA SAISIE DE MONTANT 
document.addEventListener('DOMContentLoaded', function () {

    const input = document.getElementById('txtMontant');

    input.addEventListener('input', function () {

        let valeur = this.value.replace(/\s/g, '');

        // Vérifier si le nombre est négatif
        const negatif = valeur.startsWith('-');

        // Autoriser chiffres, point, virgule et -
        valeur = valeur.replace(/[^0-9.,-]/g, '');

        // Supprimer tous les - puis le remettre au début si nécessaire
        valeur = valeur.replace(/-/g, '');

        // Transformer la virgule en point
        valeur = valeur.replace(',', '.');

        // Un seul point décimal
        const parties = valeur.split('.');
        if (parties.length > 2) {
            valeur = parties[0] + '.' + parties.slice(1).join('');
        }

        const hasDecimal = valeur.includes('.');

        let [entier, decimal] = valeur.split('.');

        // Séparateur de milliers
        entier = entier.replace(/\B(?=(\d{3})+(?!\d))/g, ' ');

        let resultat = hasDecimal
            ? entier + '.' + (decimal || '')
            : entier;

        this.value = negatif ? '-' + resultat : resultat;

    });

});

//----------SEPARATEUR DE MILLIER A LA SAISIE DE MONTANT USD
document.addEventListener('DOMContentLoaded', function () {

    const input = document.getElementById('txtMontantUSD');

    // 🔴 sécurité obligatoire
    if (!input) {
        console.log("❌ txtMontantUSD introuvable");
        return;
    }

    input.addEventListener('input', function () {

        let valeur = this.value;

        // vérifier signe négatif
        let negatif = valeur.startsWith('-');

        // garder uniquement les chiffres
        valeur = valeur.replace(/[^\d]/g, '');

        // si vide
        if (valeur === '') {
            this.value = negatif ? '-' : '';
            return;
        }

        // format milliers
        valeur = valeur.replace(/\B(?=(\d{3})+(?!\d))/g, ' ');

        // réappliquer signe
        this.value = negatif ? '-' + valeur : valeur;
    });

});

/*------SELECTION CAISSE */

function selectionnerCaisse(Caisse){
    document.getElementById("txtCaisse").value = Caisse;

    
    document.getElementById("modalClient").style.display = "none";

      // envoyer vers PHP
    // afficher les opérations du client
   //  window.location.href = window.location.pathname + "?txtIdCaisse=" + Id;
}

document.addEventListener("DOMContentLoaded", function () {

    const selectOperation = document.getElementById("typeOperation");
    const btnValider = document.getElementById("btn_valider_caisse");

    // 🔴 sécurité : éviter crash si élément introuvable
    if (!selectOperation) {
        console.log("❌ typeOperation introuvable");
        return;
    }

    if (!btnValider) {
        console.log("❌ btn_valider_caisse introuvable");
        return;
    }

    // état initial du bouton
    btnValider.disabled = true;

    selectOperation.addEventListener("change", function () {

        const value = this.value;

        if (value === "Depot" || value === "Retrait") {
            btnValider.disabled = false;
        } else {
            btnValider.disabled = true;
        }

    });

});

//SELECTION TYPE OPRATION GOLD

document.addEventListener("DOMContentLoaded", function () {

    const selectOperations = document.getElementById("type_operation");
    const btnCreer = document.getElementById("btn_creer");

    if (!selectOperations) {
        console.log("❌ select_operation introuvable");
        return;
    }

    if (!btnCreer) {
        console.log("❌ btn_creer introuvable");
        return;
    }

    btnCreer.disabled = true;

    selectOperations.addEventListener("change", function () {

        if (this.value !== "choisir") {
            btnCreer.disabled = false;
        } else {
            btnCreer.disabled = true;
        }

    });

});

function filtrerClient() {

    let input = document.getElementById("rechercheClient");
    let filtre = input.value.toLowerCase();

    let table = document.getElementById("tableClient");
    let tr = table.getElementsByTagName("tr");

    for (let i = 1; i < tr.length; i++) {

        let tdPrenom = tr[i].getElementsByTagName("td")[1];
        let tdNom = tr[i].getElementsByTagName("td")[2];

        if (tdPrenom || tdNom) {

            let prenom = tdPrenom.textContent.toLowerCase();
            let nom = tdNom.textContent.toLowerCase();

            if (prenom.includes(filtre) || nom.includes(filtre)) {

                tr[i].style.display = "";

            } else {

                tr[i].style.display = "none";
            }
        }
    }
}


// ======================================================
// SELECTION CLIENT POUR ACHAT DE DEVISE
// ======================================================

async function selectionnerClientDevise(Compte, Nom, IdClient, Solde) {

    console.log("CLIC CLIENT DÉTECTÉ");
    console.log({ Compte, Nom, IdClient, Solde });

    try {

        // Vérifier le chargement du régiment
        console.log("Chargement du régiment...");

        const numero = await chargerDernierRegimentDevise(IdClient);

        console.log("Numéro reçu :", numero);

        if (!numero) {
            console.error("Aucun numéro de régiment reçu.");
            return;
        }

        // Vérifier les champs HTML
        const champs = [
            "txtRegiment",
            "txtCompte",
            "txtNomComplet",
            "txtRepClient",
            "txtIdClient",
            "txtSolde"
        ];

        for (const id of champs) {
            if (!document.getElementById(id)) {
                console.error("Champ HTML introuvable :", id);
                return;
            }
        }

        // Remplir les champs
        document.getElementById("txtRegiment").value = numero;
        document.getElementById("txtCompte").value = Compte;
        document.getElementById("txtNomComplet").value = Nom;
        document.getElementById("txtRepClient").value = Nom;
        document.getElementById("txtIdClient").value = IdClient;
        document.getElementById("txtSolde").value = Solde;

        document.getElementById("modalClient").style.display = "none";

        console.log("Client sélectionné avec succès.");

    } catch (erreur) {

        console.error("ERREUR SÉLECTION CLIENT :", erreur);

    }
}
/// FOCUS SUR INPUT MONTANT DOLLARS
document.addEventListener("DOMContentLoaded", function () {
    const params = new URLSearchParams(window.location.search);

    if (params.get("focus") === "montant") {
        const txt = document.getElementById("txtMontantUSD");
        if (txt) {
            txt.focus();
        }
    }
});

//CALCULER LE MONTANT CFA
function calculerDHS() {

    let montantUSD = document.getElementById("txtMontantUSD").value;

    // Supprimer les espaces des milliers
    montantUSD = montantUSD.replace(/\s/g, '');

    montantUSD = parseFloat(montantUSD) || 0;

    let tauxDHS = 3.67;

    let montantDHS = (montantUSD * tauxDHS).toFixed(2);

    document.getElementById("txtMontantDHS").value =
        montantDHS.replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
}

//CALCULER LE MONTANT CFA
function calculerCFA() {

    let montantUSD = document.getElementById("txtMontantUSD").value.replace(/\s/g, '');
    let tauxCFA = document.getElementById("txtTaux").value.replace(/\s/g, '');

    montantUSD = parseFloat(montantUSD) || 0;
    tauxCFA = parseFloat(tauxCFA) || 0;

    let montant = (montantUSD * tauxCFA).toFixed(2);

    document.getElementById("txtMontantCFA").value =
        montant.replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
}


// POUR AFFICHER LA LISTE CLIENT DEVISE EN RESPONSIVE
function AfficheModal(){
    document.getElementById("modalClient").style.display = "block";
}

function filtrerClientDevise() {

    let filtre = document
        .getElementById("rechercheClientDevise")
        .value
        .toLowerCase();

    let lignes = document.querySelectorAll("#tableClientDevise tr");

    lignes.forEach((ligne, index) => {

        if (index === 0) return; // ignorer l'en-tête

        let texte = ligne.textContent.toLowerCase();

        ligne.style.display =
            texte.includes(filtre) ? "" : "none";
    });
}


//----------PARCOURIR LES CHAMPS INPUTS AVEC BOUTON ENTRER (FORMULAIRE DEVISE)
document.addEventListener('DOMContentLoaded', function () {

    const champs = [
        document.getElementById('txtMontantUSD'),
        document.getElementById('txtTaux')
    ];

    const btnValider = document.getElementById('btn_valider_devise');

    champs.forEach((champ, index) => {

        champ.addEventListener('keydown', function (e) {

            if (e.key === 'Enter') {

                e.preventDefault();

                if (index < champs.length - 1) {
                    champs[index + 1].focus();
                } else {
                    btnValider.click();
                }

            }

        });

    });

});




// ACTIVATION DES INPUTS (Base, poids, densite, carat, Montant)





async function active_input() {

    try {

        const response = await fetch(
            "../functions/save_regiment.php",
            {
                method: "POST",
                cache: "no-store"
            }
        );

        const texte = await response.text();

        console.log("Réponse du serveur :", texte);

        if (!response.ok) {
            throw new Error("Erreur HTTP " + response.status);
        }

        const data = JSON.parse(texte);

        if (!data.success) {
            throw new Error(data.message);
        }

        // Afficher le nouveau numéro
        document.getElementById("rgmt").value = data.rgmt;

        // Activer les champs
        document.getElementById("base").disabled = false;
        document.getElementById("poids_air").disabled = false;
        document.getElementById("poids_eau").disabled = false;
        document.getElementById("carat").disabled = false;

        document.getElementById("base").focus();

        console.log("Nouveau règlement créé :", data.rgmt);

    } catch (error) {

        console.error("Détail de l'erreur :", error);

        alert("Erreur : " + error.message);

    }
}





///SEPARATEUR DE MILLIER DANS LE TABLEAU
function formatNombre(valeur, decimals = 0) {

    if (valeur === null || valeur === undefined || valeur === '') return '';

    valeur = Number(valeur);

    let facteur = Math.pow(10, decimals);

    // suppression des décimales supplémentaires sans arrondi
    valeur = Math.trunc(valeur * facteur) / facteur;

    return valeur.toLocaleString('fr-FR', {
        minimumFractionDigits: decimals,
        maximumFractionDigits: decimals
    });
}

//AJOUT DANS TABLEAU TEMPTRANSACTIOROR

document.addEventListener("DOMContentLoaded", function () {

    const btn = document.getElementById("btn_plus");

    if (!btn) return;

    btn.addEventListener("click", function (e) {

        e.preventDefault();

        // 🔴 récupérer au clic
        let base = parseFloat(document.getElementById('base').value.replace(/\s/g, "")) || 0;
        let poids_air = parseFloat(document.getElementById('poids_air').value.replace(/\s/g, "")) || 0;
        let poids_eau = parseFloat(document.getElementById('poids_eau').value.replace(/\s/g, "")) || 0;
        let prix = nombre(document.getElementById('txt_prix_unitaire'));
        let densite = nombre(document.getElementById('densite'));
        let carat = nombre(document.getElementById('carat'));
        let montant = parseFloat(document.getElementById('achat_gold_montant').value.replace(/\s/g, "")) || 0;


        let id_client = document.getElementById('txtIdClient').value.trim();
        let numero = document.getElementById('numero_compte').value.trim();
        let client = document.getElementById('nom_client').value.trim();
        let rep_client = document.getElementById('rep_client').value.trim();
        let regiment = document.getElementById('rgmt').value.trim();
        let type_operation = document.getElementById('type_operation').value.trim();
        let date = document.getElementById('date').value.trim();




        // 🔴 validation
        if (
    !client ||
    base === "" || base == null ||
    poids_air === "" || poids_air == null ||
    poids_eau === "" || poids_eau == null ||
    carat === "" || carat == null
) {
    alert("Champs incomplets");
    return;
}
        fetch('../functions/ajout_barre.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded'
            },
            
            body:
                '&txt_base=' + encodeURIComponent(base) +
                '&txt_poids_air=' + encodeURIComponent(poids_air) +
                '&txt_poids_eau=' + encodeURIComponent(poids_eau) +
                '&txt_densite=' + encodeURIComponent(densite) +
                '&txt_prix_unitaire=' + encodeURIComponent(prix) +
                '&txt_carat=' + encodeURIComponent(carat)+
                '&txt_montant=' + encodeURIComponent(montant)+
                '&txtIdClient='+ encodeURIComponent(id_client)+
                '&txt_nom_client='+ encodeURIComponent(client)+
                '&txt_rep_client='+ encodeURIComponent(rep_client)+
                '&txt_rgmt=' + encodeURIComponent(regiment)+
                '&txt_numero_compte=' + encodeURIComponent(numero)+
                '&txt_type_operation=' + encodeURIComponent(type_operation)+
                '&txt_date=' + encodeURIComponent(date)


        })

        .then(res => res.json())
        .then(data => {
            

            console.log(data);

              if (!data.success) {
        alert(data.message);
        return;
    }

           if (data.success && data.id) {

          console.log("Données reçues :", data);
    document.getElementById('tableauTransaction')
    .insertAdjacentHTML('beforeend', `
            <tr data-id="${data.id}">
            <td>${formatNombre(data.base)}</td>
            <td>${formatNombre(data.poids_air,2)}</td>
            <td>${formatNombre(data.poids_eau,2)}</td>
            <td>${formatNombre(data.densite,2)}</td>
            <td>${Number(data.carat).toFixed(2).replace('.', ',')}</td>
            <td>${formatNombre(data.montant)}</td>
        </tr>
    `);

} else {
    console.log("❌ ID manquant :", data);
}
            // 🔴 VIDER LES INPUTS
    
    document.getElementById("poids_air").value = "";
    document.getElementById("poids_eau").value = "";
    document.getElementById("densite").value="";
    document.getElementById("carat").value = "";
    document.getElementById("achat_gold_montant").value = "";

    // optionnel : remettre focus
    document.getElementById("poids_air").focus();

      // 🔥 ICI TU APPELLES LE CALCUL
   // calculerTotaux();
      getTotalPoids();
     // calculerDensiteGlobal();
    //Nombre de ligne dans le tableau
    document.getElementById('numero_barre').value=compterLignes();

    

        });

    });

/** =====================================================
 * MODIFIER OU SELECTIONNER UNE LIGNE DU TABLEAU TEMPORAIRE
 * ===================================================== */

document.addEventListener("click", async function (e) {

    let row = e.target.closest("#tableauTransaction tr");

    if (!row) return;

    let cells = row.querySelectorAll("td");

    if (cells.length < 6) return;

    // 1. Récupérer l'identifiant
    let id = row.dataset.id;

    if (!id) {
        console.error("Identifiant de l'opération introuvable.");
        alert("Impossible de récupérer l'identifiant de cette opération.");
        return;
    }

    // 2. Remplir les champs
    document.getElementById("base").value =
        cells[0].innerText.trim();

    document.getElementById("poids_air").value =
        Number(cells[1].innerText.replace(",", ".")).toFixed(2);

    document.getElementById("densite").value =
        Number(cells[3].innerText.replace(",", ".")).toFixed(2);

    document.getElementById("carat").value =
        Number(cells[4].innerText.replace(",", ".")).toFixed(2);

    document.getElementById("poids_eau").value =
        Number(cells[2].innerText.replace(",", ".")).toFixed(2);

    document.getElementById("achat_gold_montant").value =
        cells[5].innerText.trim();

    // 3. Activer les champs
    activerChampsTransaction();

    // 4. Supprimer de la base temporaire
    try {

        let response = await fetch("../functions/delete_barre.php", {
            method: "POST",
            headers: {
                "Content-Type": "application/x-www-form-urlencoded"
            },
            body: "id=" + encodeURIComponent(id)
        });

        let resultat = await response.json();

        if (!response.ok || !resultat.success) {
            throw new Error(resultat.message || "Suppression impossible.");
        }

        // 5. Supprimer la ligne du tableau
        row.remove();

    // 6. Compter les lignes restantes
let lignesRestantes = document.querySelectorAll(
    "#tableauTransaction tbody tr[data-id]"
).length;

console.log("Opérations restantes :", lignesRestantes);

// 7. Actualiser les totaux


    getTotalPoids();



// 8. Actualiser le compteur
let nombre = compterLignes();

console.log("Nouveau nombre de lignes :", nombre);

        console.log("Nouveau nombre de lignes :", nombre);

    } catch (erreur) {

        console.error("Erreur de suppression :", erreur);

        alert(
            "Les champs sont renseignés, mais la suppression a échoué : " +
            erreur.message
        );
    }

});

function activerChampsTransaction() {

    document.getElementById("base").disabled = false;
    document.getElementById("poids_air").disabled = false;
    document.getElementById("poids_eau").disabled = false;
    document.getElementById("carat").disabled = false;

    document.getElementById("base").focus();
}



/** =====================================================
 * ACTIVER LES CHAMPS DE TRANSACTION
 * ===================================================== */

function activerChampsTransaction() {

    document.getElementById("base").disabled = false;
    document.getElementById("poids_air").disabled = false;
    document.getElementById("poids_eau").disabled = false;
    document.getElementById("carat").disabled = false;

    document.getElementById("base").focus();

}
});

/** =====================================================
 * MODIFIER LE MOUVEMENT DES BARRES DU REGLEMENT EN COURS
 * ===================================================== */

document.addEventListener("DOMContentLoaded", function () {

    const selectOperation = document.getElementById("type_operation");
    const champRgmt = document.getElementById("rgmt");

    if (!selectOperation || !champRgmt) return;

    selectOperation.addEventListener("change", async function () {

        const type_operation = this.value.trim();
        const rgmt = champRgmt.value.trim();

        if (!rgmt) {
            console.log(
                "Type choisi avant la création du règlement :",
                type_operation
            );
            return;
        }

        if (!type_operation) {
            alert("Veuillez choisir un type d'opération.");
            return;
        }

        try {

            const response = await fetch(
                "../functions/modifier_mouvement_temp.php",
                {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/x-www-form-urlencoded"
                    },
                    body: new URLSearchParams({
                        rgmt: rgmt,
                        type_operation: type_operation
                    })
                }
            );

            const data = await response.json();

            console.log("Réponse modification :", data);

            if (!response.ok || !data.success) {
                alert(
                    data.message ||
                    "Erreur lors de la modification."
                );
                return;
            }

            console.log(
                "Mouvement modifié pour le règlement " + rgmt
            );

        } catch (error) {

            console.error("Erreur :", error);

            alert(
                "Impossible de modifier le type d'opération."
            );

        }

    });

});

function toNumber(text) {

    if (!text) return 0;

    return parseFloat(
        text
            .replace(/\s/g, '')   // enlève espaces
            .replace(',', '.')    // virgule → point
    ) || 0;
}

// CALCULER POIDS TOTAL

async function getTotalPoids() {

    try {

        const response = await fetch("../functions/get_total_poids.php");
        const data = await response.json();

        if (!response.ok || !data.success) {
            throw new Error(data.message || "Erreur de calcul des totaux.");
        }

        let DensiteGlobal = document.getElementById("densite_montant");
        let AirTotal = document.getElementById("poids_air_montant");
        let EauTotal = document.getElementById("poids_eau_montant");
        let CaratGlobal = document.getElementById("carat_montant");
        let moyenneBase = document.getElementById("base_montant");
        let MontantTotal = document.getElementById("somme_montant");

        console.log("Totaux reçus :", data);

        // Vérifier si le tableau est vide
        let totalAir = Number(data.totalPoidsAir) || 0;
        let totalEau = Number(data.totalPoidsEau) || 0;
        let totalMontant = Number(data.totalMontant) || 0;

        if (totalAir === 0 && totalEau === 0 && totalMontant === 0) {

            moyenneBase.value = "";
            AirTotal.value = "";
            EauTotal.value = "";
            DensiteGlobal.value = "";
            CaratGlobal.value = "";
            MontantTotal.value = "";

            console.log("Tableau vide : tous les totaux sont vidés.");

            return;
        }

        // Moyenne de la base
        moyenneBase.value = Number(data.moyenneBase).toLocaleString('fr-FR', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });

        // Totaux des poids
        AirTotal.value = totalAir.toFixed(2);
        EauTotal.value = totalEau.toFixed(2);

        // Montant total
        MontantTotal.value = totalMontant.toLocaleString('fr-FR', {
            minimumFractionDigits: 0,
            maximumFractionDigits: 0
        });

        // Calcul densité globale
        if (totalEau > 0) {

            let densiteReelleTotal = totalAir / totalEau;

            let densite = Math.floor(
                (densiteReelleTotal + Number.EPSILON) * 100
            ) / 100;

            DensiteGlobal.value = densite.toFixed(2);

            // Recherche du carat global
            const responseCarat = await fetch(
                '../functions/get_carat_global.php',
                {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded'
                    },
                    body: 'txt_densite_montant=' + encodeURIComponent(densite)
                }
            );

            if (!responseCarat.ok) {
                throw new Error("Erreur lors de la recherche du carat.");
            }

            const carat = await responseCarat.text();

            CaratGlobal.value = carat.trim();

        } else {

            DensiteGlobal.value = "";
            CaratGlobal.value = "";

        }

    } catch(error) {

        console.error("Erreur :", error);

    }
}
//Function nombre de ligne dans la table
function compterLignes() {

    let rows = document.querySelectorAll("#tableauTransaction tr");

    let nombre = 0;

    rows.forEach(function(row) {
        if (row.querySelectorAll("td").length >= 6) {
            nombre++;
        }
    });

    document.getElementById("numero_barre").value = nombre;

    console.log("Nombre de lignes :", nombre);

    return nombre;
}

//Calcule 
document.addEventListener("DOMContentLoaded", function () {

    const poidsAir = document.getElementById("poids_air");
    const poidsEau = document.getElementById("poids_eau");

   

    const densite = document.getElementById("densite");
    const carat = document.getElementById("carat");

    

    const baseInput = document.getElementById("base");

    const prixInput = document.getElementById("txt_prix_unitaire");
    const montantInput = document.getElementById("achat_gold_montant");

    /*-------------Ca-------------------- */

    // 🔵 Prix unitaire
    function calculerPrixUnitaire() {

       let base = nombre(document.getElementById("base"));
    let c = nombre(carat);

    let prix = (base / 24) * c;

    // Affichage dans le champ
    prixInput.value = Math.floor(prix).toLocaleString('fr-FR');

    return prix;
    }

    // 🔴 Montant
    function calculerMontant() {

        let prix = calculerPrixUnitaire();
        let poids = parseFloat(poidsAir.value.replace(/\s/g, "").replace(",", ".")) || 0;

        let montant = Math.floor((prix * poids) + 0.5);

        montantInput.value = montant.toLocaleString('fr-FR');
    }
///--------------CALCULE DENSITE----------------////
    function calculerDensite() {
        

        let air = parseFloat(
        poidsAir.value.replace(/\s/g, "").replace(",", ".")
        ) || 0;

        let eau = parseFloat(
        poidsEau.value.replace(/\s/g, "").replace(",", ".")
        ) || 0;

        if (eau > 0) {
   
        let densiteReelle = air / eau;

// valeur exacte pour AJAX
densite.dataset.valeur = densiteReelle;

// affichage seulement
densite.value = (Math.trunc(densiteReelle * 100) / 100).toFixed(2);

            // 🔥 AJAX carat
            fetch('../functions/get_carat.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: 'densite=' + encodeURIComponent(densite.value)
            })
            .then(res => res.text())
            .then(data => {

                carat.value = data;

                // 🔥 prix + montant immédiat
                prixInput.value = calculerPrixUnitaire().toFixed(2);
                calculerMontant();

            });

        } else {

            densite.value = "";
            carat.value = "";
            prixInput.value = "";
            montantInput.value = "";
        }
    }

    poidsAir.addEventListener("input", calculerDensite);
    poidsEau.addEventListener("input", calculerDensite);
    carat.addEventListener("input", function () {
    calculerPrixUnitaire();
    calculerMontant();
});
    carat.addEventListener("input", calculerMontant);

});

//----------PARCOURIR LES CHAMPS INPUTS AVEC BOUTON ENTRER
document.addEventListener('DOMContentLoaded', function () {

    const champs = [
        document.getElementById('base'),
        document.getElementById('poids_air'),
        document.getElementById('poids_eau'),
        document.getElementById('carat')
    ];

    const btnValider = document.getElementById('btn_plus');

    champs.forEach((champ, index) => {

        champ.addEventListener('keydown', function (e) {

            if (e.key === 'Enter') {

                e.preventDefault();

                if (index < champs.length - 1) {
                    champs[index + 1].focus();
                } else {
                    btnValider.click();
                }

            }

        });

    });

});


//--------------CALCULE DENSITE GLOBALE--------///
const poidsAirTotal = document.getElementById("poids_air_montant");
const poidsEauTotal = document.getElementById("poids_eau_montant");
const DenstiteGlobal = document.getElementById("densite_montant");
const CaratGlobal = document.getElementById("carat_montant");


function calculerDensiteGlobal() {

        let airTotal = parseFloat(poidsAirTotal.value) || 0;
        let eauTotal = parseFloat(poidsEauTotal.value) || 0;

        if (eauTotal > 0) {

           let densiteReelleTotal = airTotal / eauTotal;

// valeur exacte pour AJAX
DenstiteGlobal.dataset.valeur = densiteReelleTotal;

// affichage seulement
DenstiteGlobal.value = (Math.trunc(densiteReelleTotal * 100) / 100).toFixed(2);

            // 🔥 AJAX carat
            fetch('../functions/get_carat_global.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: 'densite_montant=' + encodeURIComponent(DenstiteGlobal.value)
            })
            .then(res => res.text())
            .then(data => {

                CaratGlobal.value = data;

                // 🔥 prix + montant immédiat
              //  prixInput.value = calculerPrixUnitaire().toFixed(2);
              //  calculerMontant();

            });

        } else {

          //  densite.value = "";
            //carat.value = "";
            //prixInput.value = "";
            //montantInput.value = "";
        }
    }

   // poidsAirTotal.addEventListener("input", calculerDensiteGlobal);
   // poidsEauTotal.addEventListener("input", calculerDensiteGlobal);
    ///CaratGlobal.addEventListener("input", calculerMontant);


////SAISIE DE SEPARATEUR DE MILLIER, LE NOMBRE DECIMAL ET LE SIGNE MOINS



function nombre(input) {
   
    let valeur = (input.value || '')
        .replace(/\s/g, '')
        .replace(',', '.')
        .replace(/[^0-9.-]/g, '');

    return parseFloat(valeur) || 0;
}

///SEPARATEUR DANS INPUT BASE
document.addEventListener('DOMContentLoaded', function () {

    const base = document.getElementById('base');
    const poidsAir = document.getElementById('poids_air');
    const poidsEau = document.getElementById('poids_eau');

    formatNombreInput(base);
    formatNombreInput(poidsAir);
    formatNombreInput(poidsEau);

});

//Fonction FORMATAGE NOMBRE
function formatNombreInput(input) {

    input.addEventListener('input', function () {

        let valeur = this.value;

        let negatif = valeur.startsWith('-');

        valeur = valeur.replace(/[^0-9.,]/g, '');
        valeur = valeur.replace(',', '.');

        let parts = valeur.split('.');
        if (parts.length > 2) {
            valeur = parts[0] + '.' + parts.slice(1).join('');
        }

        let [entier, decimal] = valeur.split('.');

        entier = (entier || '').replace(/\B(?=(\d{3})+(?!\d))/g, ' ');

        let resultat = decimal !== undefined
            ? entier + '.' + decimal
            : entier;

        input.value = negatif ? '-' + resultat : resultat;
    });
}

//---------ESPACE BROUILLON------------//

function ouvrirModalBrouillon(){

    document.getElementById("modalBrouillon").style.display = "block";

}

function ouvrirModalBrouillonVente(){

    document.getElementById("modalBrouillon").style.display = "block";

}

function fermerModalBrouillon(){

    document.getElementById("modalBrouillon").style.display = "none";
}



/**------- TRANSFERT DANS TABLE BROUILLON ACHAT + REGIMENT ----------- */

document.addEventListener("DOMContentLoaded", function () {

    const btn = document.getElementById("btn_valide_achat");

    if (!btn) {
        return;
    }

    btn.addEventListener("click", function (e) {

        e.preventDefault();

        if (btn.disabled) {
            return;
        }

        btn.disabled = true;

        // --------------------------------------------------
        // 1. LECTURE DE LA REPONSE JSON
        // --------------------------------------------------

        function lireReponse(xhr) {

            try {

                let texte = xhr.responseText
                    .replace(/^\uFEFF/, "")
                    .trim();

                let debut = texte.indexOf("{");
                let fin = texte.lastIndexOf("}");

                if (debut === -1 || fin === -1 || fin < debut) {
                    throw new Error("Réponse JSON introuvable.");
                }

                let reponse = JSON.parse(
                    texte.substring(debut, fin + 1)
                );

                console.log("Réponse transfert :", reponse);

                return reponse;

            } catch (erreur) {

                console.error(
                    "Réponse PHP invalide :",
                    xhr.responseText,
                    erreur
                );

                alert(
                    "La réponse du serveur est invalide. " +
                    "Vérifie la console et la base de données. " +
                    "Ne relance pas immédiatement le transfert."
                );

                return null;
            }
        }

        // --------------------------------------------------
        // 2. RECUPERATION DES SIX VALEURS
        // --------------------------------------------------

        const baseMontant =
            document.getElementById("base_montant").value;

        const poidsAirMontant =
            document.getElementById("poids_air_montant").value;

        const poidsEauMontant =
            document.getElementById("poids_eau_montant").value;

        const densiteMontant =
            document.getElementById("densite_montant").value;

        const caratMontant =
            document.getElementById("carat_montant").value;

        const sommeMontant =
            document.getElementById("somme_montant").value;

        console.log("Valeurs globales envoyées :", {
            baseMontant,
            poidsAirMontant,
            poidsEauMontant,
            densiteMontant,
            caratMontant,
            sommeMontant
        });

        // --------------------------------------------------
        // 3. PREPARATION DES DONNEES POST
        // --------------------------------------------------

        const donnees = new URLSearchParams();

        donnees.append("base_montant", baseMontant);
        donnees.append("poids_air_montant", poidsAirMontant);
        donnees.append("poids_eau_montant", poidsEauMontant);
        donnees.append("densite_montant", densiteMontant);
        donnees.append("carat_montant", caratMontant);
        donnees.append("somme_montant", sommeMontant);

        // --------------------------------------------------
        // 4. ENVOI AU SERVEUR
        // --------------------------------------------------

        const xhr = new XMLHttpRequest();

        xhr.open(
            "POST",
            "../functions/transfert_brouillon_ahat.php",
            true
        );

        xhr.setRequestHeader(
            "Content-Type",
            "application/x-www-form-urlencoded"
        );

        xhr.onload = function () {

            const reponse = lireReponse(xhr);

            // Réponse invalide
            if (!reponse) {
                btn.disabled = true;
                return;
            }

            // --------------------------------------------------
            // 5. VERIFIER LE RESULTAT
            // --------------------------------------------------

            if (!reponse.success) {

                alert(
                    "Échec du transfert : " +
                    (reponse.message || "Erreur inconnue.")
                );

                btn.disabled = false;
                return;
            }

            // --------------------------------------------------
            // 6. RECUPERER LE REGLEMENT CONFIRME PAR PHP
            // --------------------------------------------------

            const rgmt = reponse.rgmt;

            if (!rgmt) {

                alert(
                    "Transfert enregistré, mais le numéro de règlement " +
                    "n'a pas été reçu. Vérifie la facture avant de continuer."
                );

                btn.disabled = true;
                return;
            }

            console.log("Mode :", reponse.mode);
            console.log("Règlement :", rgmt);
            console.log("Nombre d'opérations :", reponse.nombre_operations);

            // --------------------------------------------------
            // 7. MESSAGE DE SUCCES
            // --------------------------------------------------

            if (reponse.mode === "modification") {

                alert("Modification enregistrée avec succès.");

            } else {

                alert("Nouvel achat enregistré avec succès.");

            }

            // --------------------------------------------------
            // 8. GENERATION DE LA FACTURE PDF
            // --------------------------------------------------

            window.open(
                "../pdf/facture_a_gold.php?rgmt=" +
                encodeURIComponent(rgmt),
                "_blank"
            );

            // --------------------------------------------------
            // 9. VIDER LE TABLEAU DES OPERATIONS
            // --------------------------------------------------

            document.getElementById("tableauTransaction").innerHTML = "";

            // --------------------------------------------------
            // 10. REMISE A ZERO DES INFORMATIONS CLIENT
            // --------------------------------------------------

            document.getElementById("txtIdClient").value = "";
            document.getElementById("txt_prix_unitaire").value = "";
            document.getElementById("nom_client").value = "";
            document.getElementById("rep_client").value = "";

            document.getElementById("numero_compte").value = "";
            document.getElementById("type_operation").value = "Choisir";
            document.getElementById("numero_barre").value = "0";
            document.getElementById("solde_client").value = "0";

            

            // --------------------------------------------------
            // 12. REMISE A ZERO DES INFORMATIONS OR
            // --------------------------------------------------

            document.getElementById("base").value = "";
            document.getElementById("poids_air").value = "";
            document.getElementById("poids_eau").value = "";
            document.getElementById("densite").value = "";
            document.getElementById("carat").value = "";
            document.getElementById("achat_gold_montant").value = "";

            // --------------------------------------------------
            // 13. REMISE A ZERO DES SIX MONTANTS
            // --------------------------------------------------

            document.getElementById("base_montant").value = "";
            document.getElementById("poids_air_montant").value = "";
            document.getElementById("poids_eau_montant").value = "";
            document.getElementById("densite_montant").value = "";
            document.getElementById("carat_montant").value = "";
            document.getElementById("somme_montant").value = "";

            // --------------------------------------------------
            // 14. RECHARGER LES BROUILLONS
            // --------------------------------------------------

            rechargerBrouillon();

            ouvrirModalBrouillon();

            // --------------------------------------------------
            // 15. REACTIVER LE BOUTON
            // --------------------------------------------------

            btn.disabled = false;

        };

        // --------------------------------------------------
        // 16. ERREUR SERVEUR / RESEAU
        // --------------------------------------------------

        xhr.onerror = function () {

            alert(
                "Erreur réseau pendant le transfert. " +
                "Le résultat de l'enregistrement est incertain. " +
                "Vérifie les tables avant de recommencer."
            );

            btn.disabled = true;

        };

        // Envoi des six valeurs au PHP
        xhr.send(donnees.toString());

    });

});






/**------- TRANSFERT COMPLET VENTE D'OR -------*/

/**-------TRANSFERT DANS TABLE BROUILLON VENTE + REGIMENT----------- */

document.addEventListener("DOMContentLoaded", function () {

    const btn = document.getElementById("btn_valide_vente");

    if (!btn) {
        return;
    }

    btn.addEventListener("click", function (e) {

        e.preventDefault();

        if (btn.disabled) {
            return;
        }

        btn.disabled = true;

        // --------------------------------------------------
        // 1. LECTURE DE LA REPONSE JSON
        // --------------------------------------------------

        function lireReponse(xhr) {

            try {

                let texte = xhr.responseText
                    .replace(/^\uFEFF/, "")
                    .trim();

                let debut = texte.indexOf("{");
                let fin = texte.lastIndexOf("}");

                if (debut === -1 || fin === -1 || fin < debut) {
                    throw new Error("Réponse JSON introuvable.");
                }

                let reponse = JSON.parse(
                    texte.substring(debut, fin + 1)
                );

                console.log("Réponse transfert :", reponse);

                return reponse;

            } catch (erreur) {

                console.error(
                    "Réponse PHP invalide :",
                    xhr.responseText,
                    erreur
                );

                alert(
                    "La réponse du serveur est invalide. " +
                    "Vérifie la console et la base de données. " +
                    "Ne relance pas immédiatement le transfert."
                );

                return null;
            }
        }

        // --------------------------------------------------
        // 2. RECUPERATION DES SIX VALEURS
        // --------------------------------------------------

        const baseMontant =
            document.getElementById("base_montant").value;

        const poidsAirMontant =
            document.getElementById("poids_air_montant").value;

        const poidsEauMontant =
            document.getElementById("poids_eau_montant").value;

        const densiteMontant =
            document.getElementById("densite_montant").value;

        const caratMontant =
            document.getElementById("carat_montant").value;

        const sommeMontant =
            document.getElementById("somme_montant").value;

        console.log("Valeurs globales envoyées :", {
            baseMontant,
            poidsAirMontant,
            poidsEauMontant,
            densiteMontant,
            caratMontant,
            sommeMontant
        });

        // --------------------------------------------------
        // 3. PREPARATION DES DONNEES POST
        // --------------------------------------------------

        const donnees = new URLSearchParams();

        donnees.append("base_montant", baseMontant);
        donnees.append("poids_air_montant", poidsAirMontant);
        donnees.append("poids_eau_montant", poidsEauMontant);
        donnees.append("densite_montant", densiteMontant);
        donnees.append("carat_montant", caratMontant);
        donnees.append("somme_montant", sommeMontant);

        // --------------------------------------------------
        // 4. ENVOI AU SERVEUR
        // --------------------------------------------------

        const xhr = new XMLHttpRequest();

        xhr.open(
            "POST",
            "../functions/transfert_brouillon_vente.php",
            true
        );

        xhr.setRequestHeader(
            "Content-Type",
            "application/x-www-form-urlencoded"
        );

        xhr.onload = function () {

            const reponse = lireReponse(xhr);

            // Réponse invalide
            if (!reponse) {
                btn.disabled = true;
                return;
            }

            // --------------------------------------------------
            // 5. VERIFIER LE RESULTAT
            // --------------------------------------------------

            if (!reponse.success) {

                alert(
                    "Échec du transfert : " +
                    (reponse.message || "Erreur inconnue.")
                );

                btn.disabled = false;
                return;
            }

            // --------------------------------------------------
            // 6. RECUPERER LE REGLEMENT CONFIRME PAR PHP
            // --------------------------------------------------

            const rgmt = reponse.rgmt;

            if (!rgmt) {

                alert(
                    "Transfert enregistré, mais le numéro de règlement " +
                    "n'a pas été reçu. Vérifie la facture avant de continuer."
                );

                btn.disabled = true;
                return;
            }

            console.log("Mode :", reponse.mode);
            console.log("Règlement :", rgmt);
            console.log("Nombre d'opérations :", reponse.nombre_operations);

            // --------------------------------------------------
            // 7. MESSAGE DE SUCCES
            // --------------------------------------------------

            if (reponse.mode === "modification") {

                alert("Modification enregistrée avec succès.");

            } else {

                alert("Nouvel achat enregistré avec succès.");

            }

            // --------------------------------------------------
            // 8. GENERATION DE LA FACTURE PDF
            // --------------------------------------------------

            window.open(
                "../pdf/facture_v_gold.php?rgmt=" +
                encodeURIComponent(rgmt),
                "_blank"
            );

            // --------------------------------------------------
            // 9. VIDER LE TABLEAU DES OPERATIONS
            // --------------------------------------------------

            document.getElementById("tableauTransaction").innerHTML = "";

            // --------------------------------------------------
            // 10. REMISE A ZERO DES INFORMATIONS CLIENT
            // --------------------------------------------------

            document.getElementById("txtIdClient").value = "";
            document.getElementById("txt_prix_unitaire").value = "";
            document.getElementById("nom_client").value = "";
            document.getElementById("rep_client").value = "";

            document.getElementById("numero_compte").value = "";
            document.getElementById("type_operation").value = "Choisir";
            document.getElementById("numero_barre").value = "0";
            document.getElementById("solde_client").value = "0";

            

            // --------------------------------------------------
            // 12. REMISE A ZERO DES INFORMATIONS OR
            // --------------------------------------------------

            document.getElementById("base").value = "";
            document.getElementById("poids_air").value = "";
            document.getElementById("poids_eau").value = "";
            document.getElementById("densite").value = "";
            document.getElementById("carat").value = "";
            document.getElementById("achat_gold_montant").value = "";

            // --------------------------------------------------
            // 13. REMISE A ZERO DES SIX MONTANTS
            // --------------------------------------------------

            document.getElementById("base_montant").value = "";
            document.getElementById("poids_air_montant").value = "";
            document.getElementById("poids_eau_montant").value = "";
            document.getElementById("densite_montant").value = "";
            document.getElementById("carat_montant").value = "";
            document.getElementById("somme_montant").value = "";

            // --------------------------------------------------
            // 14. RECHARGER LES BROUILLONS
            // --------------------------------------------------

            rechargerBrouillonVente();

            ouvrirModalBrouillon();

            // --------------------------------------------------
            // 15. REACTIVER LE BOUTON
            // --------------------------------------------------

            btn.disabled = false;

        };

        // --------------------------------------------------
        // 16. ERREUR SERVEUR / RESEAU
        // --------------------------------------------------

        xhr.onerror = function () {

            alert(
                "Erreur réseau pendant le transfert. " +
                "Le résultat de l'enregistrement est incertain. " +
                "Vérifie les tables avant de recommencer."
            );

            btn.disabled = true;

        };

        // Envoi des six valeurs au PHP
        xhr.send(donnees.toString());

    });

});

/** ============================================
 * MODIFICATION DU REPRESENTANT CLIENT
 * TABLE : temptransactionor
 * COLONNE : NomRepClient
 * ============================================ */

document.addEventListener("DOMContentLoaded", function () {

    const inputRepClient = document.getElementById("rep_client");
    const inputRgmt = document.getElementById("rgmt");

    if (!inputRepClient || !inputRgmt) return;

    inputRepClient.addEventListener("change", async function () {

        const rgmt = inputRgmt.value.trim();
        const rep_client = inputRepClient.value.trim();

        if (rgmt === "") {
            alert("Numéro de règlement introuvable.");
            return;
        }

        try {

            const response = await fetch("../functions/modifier_rep_client_temp.php", {
                method: "POST",
                headers: {
                    "Content-Type": "application/x-www-form-urlencoded"
                },
                body: new URLSearchParams({
                    rgmt: rgmt,
                    rep_client: rep_client
                })
            });

            const data = await response.json();

            if (!response.ok || !data.success) {
                alert(data.message || "Erreur lors de la modification.");
                return;
            }

            console.log(data.message);

        } catch (error) {

            console.error("Erreur :", error);
            alert("Impossible de communiquer avec le serveur.");

        }

    });

});


// VISUALISATION DE LA FACTURE AVANT VALIDER 
document.addEventListener("DOMContentLoaded", function () {

    const btn = document.getElementById("btn_affiche_achat");

    if (!btn) {
        console.log("Bouton btn_affiche_achat introuvable.");
        return;
    }

  
btn.addEventListener("click", function () {

    let rgmt = document.getElementById("rgmt").value.trim();
    let rep_client = document.getElementById("rep_client").value.trim();
    let nom_client = document.getElementById("nom_client").value.trim();
    let numero_compte = document.getElementById("numero_compte").value.trim();
    let type_operation = document.getElementById("type_operation").value.trim();
    let user = document.getElementById("txtUser").value.trim();

    console.log("Valeur de user :", user);

    let url = "../pdf/facture_gold_view.php?" +
        "rgmt=" + encodeURIComponent(rgmt) +
        "&txtUser=" + encodeURIComponent(user) +
        "&rep_client=" + encodeURIComponent(rep_client) +
        "&nom_client=" + encodeURIComponent(nom_client) +
        "&numero_compte=" + encodeURIComponent(numero_compte) +
        "&type_operation=" + encodeURIComponent(type_operation);

    console.log("URL générée :", url);

    window.open(url, "_blank");

});
});

// VISUALISATION DE LA FACTURE VENTE AVANT VALIDER 
document.addEventListener("DOMContentLoaded", function () {

    const btn = document.getElementById("btn_affiche_vente");

    if (!btn) {
        console.log("Bouton btn_affiche_achat introuvable.");
        return;
    }

  
btn.addEventListener("click", function () {

    let rgmt = document.getElementById("rgmt").value.trim();
    let rep_client = document.getElementById("rep_client").value.trim();
    let nom_client = document.getElementById("nom_client").value.trim();
    let numero_compte = document.getElementById("numero_compte").value.trim();
    let type_operation = document.getElementById("type_operation").value.trim();
    let user = document.getElementById("txtUser").value.trim();

    console.log("Valeur de user :", user);

    let url = "../pdf/facture_gold_view.php?" +
        "rgmt=" + encodeURIComponent(rgmt) +
        "&txtUser=" + encodeURIComponent(user) +
        "&rep_client=" + encodeURIComponent(rep_client) +
        "&nom_client=" + encodeURIComponent(nom_client) +
        "&numero_compte=" + encodeURIComponent(numero_compte) +
        "&type_operation=" + encodeURIComponent(type_operation);

    console.log("URL générée :", url);

    window.open(url, "_blank");

});
});




function rechargerBrouillon() {

    let xhr = new XMLHttpRequest();

    xhr.open("GET", "../functions/charger_brouillon.php", true);

    xhr.onload = function () {

        if (this.status == 200) {

            document.getElementById("tbodyBrouillon").innerHTML =
                this.responseText;
        }
    };

    xhr.send();
}

function rechargerBrouillonVente() {

    let xhr = new XMLHttpRequest();

    xhr.open("GET", "../functions/charger_brouillon_vente.php", true);

    xhr.onload = function () {

        if (this.status == 200) {

            document.getElementById("tbodyBrouillon").innerHTML =
                this.responseText;
        }
    };

    xhr.send();
}

/*----------FORMULAIRE VALIDATION FINALE----------- */
function fermerModalValidation(){

    document.getElementById("modalValidation").style.display = "none";
} 

function OuvrirModalValidation(){

    document.getElementById("modalValidation").style.display = "block";
} 

// SELECTION OPERATION BROUILLON POUR VALIDATION

document.addEventListener("click", function (e) {

    let row = e.target.closest("#tbodyBrouillon tr");

    if (!row) return;

    let id = row.getAttribute("data-id");

    let cells = row.querySelectorAll("td");

    // 🔵 remplir inputs
    document.getElementById("txt_id_op").value = cells[0].innerText;
    document.getElementById("txt_Date").value = cells[1].innerText;
    document.getElementById("txt_numero").value = cells[2].innerText;
    document.getElementById("txt_Client").value = cells[3].innerText;
    document.getElementById("txt_Rep_client").value = cells[4].innerText;
    
    let quantite = parseFloat(
    cells[5].innerText
        .replace(/\s/g, '')
        .replace(',', '.')
) || 0;

let PoidsEau = parseFloat(
    cells[10].innerText
        .replace(/\s/g, '')
        .replace(',', '.')
) || 0;


let Carat = parseFloat(
    cells[12].innerText
        .replace(/\s/g, '')
        .replace(',', '.')
) || 0;


let Densite = parseFloat(
    cells[11].innerText
        .replace(/\s/g, '')
        .replace(',', '.')
) || 0;
    document.getElementById("txt_Quantite").value = quantite;
    document.getElementById("txt_PoidsEau").value = PoidsEau;
      document.getElementById("txt_Densite").value = Densite;
        document.getElementById("txt_Carat").value = Carat;
    document.getElementById("txt_Base").value = cells[6].innerText;
    document.getElementById("txt_Montant").value =cells[7].innerText;
    document.getElementById("txt_Mouvement").value = cells[8].innerText;
    document.getElementById("txt_Rgmt").value = cells[9].innerText;
    document.getElementById("txt_User").value = cells[13].innerText;
   
    let Rgmt = cells[9].innerText;
    document.getElementById("txt_Rgmt").value = Rgmt;

    let numero = cells[2].innerText.trim();

    document.getElementById("txt_numero").value = numero;

    OuvrirModalValidation();
    recupererSoldeClient(numero);
    recupererSoldeCaisse();
    recuperer_id_client(numero)
    
});



/**--------MODIFICATION OPERATION BROUILLON----------- */

document.addEventListener("DOMContentLoaded", function () {

    const btn = document.getElementById("btn_modif_achat");

    if (!btn) return;

    btn.addEventListener("click", function () {

        let Rgmt = document.getElementById("txt_Rgmt").value.trim();

        if (Rgmt === "") {
            alert("Regiment introuvable.");
            return;
        }

        
fetch("../functions/modification_brouillon.php", {
    method: "POST",
    headers: {
        "Content-Type": "application/x-www-form-urlencoded"
    },
    body: "Rgmt=" + encodeURIComponent(Rgmt)
})

.then(async response => {

    const texte = await response.text();

    console.log("STATUT HTTP :", response.status);
    console.log("REPONSE PHP BRUTE :", texte);

    let data;

    try {
        data = JSON.parse(texte);
    } catch (e) {
        throw new Error(
            "Réponse PHP invalide : " + texte
        );
    }

    if (!response.ok) {
        throw new Error(
            data.message || "Erreur HTTP " + response.status
        );
    }

    return data;
})

.then(data => {

    console.log("DONNEES RECUES :", data);

    if (data.success) {

        document.getElementById("numero_compte").value = data.numero_compte;
        document.getElementById("nom_client").value = data.client;
        document.getElementById("rep_client").value = data.rep_client;
        document.getElementById("rgmt").value = data.rgmt;
        document.getElementById("type_operation").value = data.type_operation;
        document.getElementById("solde_client").value = data.solde_client;

        fermerModalValidation();
        fermerModalBrouillon();

        rechargerBrouillon();
        chargerTableTemp();
         getTotalPoids();

        document.getElementById("base").disabled = false;
        document.getElementById("poids_air").disabled = false;
        document.getElementById("poids_eau").disabled = false;
        document.getElementById("carat").disabled = false;

        document.getElementById("base").focus();

    } else {

        alert(data.message || "Modification impossible.");

    }

})

.catch(error => {

    console.error("ERREUR MODIFICATION :", error);

    alert("Erreur : " + error.message);

});

    });

});




/**--------MODIFICATION OPERATION BROUILLON VENTE----------- */

document.addEventListener("DOMContentLoaded", function () {

    const btn = document.getElementById("btn_modif_vente");

    if (!btn) return;

    btn.addEventListener("click", function () {

        let Rgmt = document.getElementById("txt_Rgmt").value.trim();

        if (Rgmt === "") {
            alert("Regiment introuvable.");
            return;
        }

        fetch("../functions/modification_brouillon_vente.php", {
            method: "POST",
            headers: {
                "Content-Type": "application/x-www-form-urlencoded"
            },
            body: "Rgmt=" + encodeURIComponent(Rgmt)
        })

        .then(response => response.json())

        .then(data => {

            if (data.success) {

                document.getElementById("numero_compte").value = data.numero_compte;
                document.getElementById("nom_client").value = data.client;
                document.getElementById("rep_client").value = data.rep_client;
                document.getElementById("rgmt").value = data.rgmt;
                document.getElementById("type_operation").value = data.type_operation;
                document.getElementById("solde_client").value = data.solde_client;

                // Fermer les fenêtres
                fermerModalValidation();
                fermerModalBrouillon();

                // Recharger les données
                rechargerBrouillonVente();
                chargerTableTemp();

                // Activer les champs sans générer un nouveau Rgmt
                document.getElementById("base").disabled = false;
                document.getElementById("poids_air").disabled = false;
                document.getElementById("poids_eau").disabled = false;
                document.getElementById("carat").disabled = false;

                document.getElementById("base").focus();

            } else {

                alert(data.message);

            }

        })

        .catch(error => {

            console.error(error);
            alert("Erreur de communication avec le serveur.");

        });

    });

});




/**--------SUPPRESSION OPERATION BROUILLON----------- */
document.addEventListener("DOMContentLoaded", function () {

    const btn = document.getElementById("btn_supprimer_achat");

    btn.addEventListener("click", function () {

        let Rgmt = document.getElementById("txt_Rgmt").value.trim();

        if (Rgmt === "") {
            alert("Regiment introuvable.");
            return;
        }

        fetch("../functions/delete_brouillon.php", {
            method: "POST",
            headers: {
                "Content-Type": "application/x-www-form-urlencoded"
            },
            body: "Rgmt=" + encodeURIComponent(Rgmt)
        })
        .then(response => response.json())
        .then(data => {

            if (data.success) {

                fermerModalValidation(); 
                rechargerBrouillon();               

            } else {

                alert(data.message);

            }

        })
        .catch(error => {

            console.error(error);
            alert("Erreur de communication avec le serveur.");

        });

    });

});

/**--------SUPPRESSION OPERATION BROUILLON- VENTE---------- */
document.addEventListener("DOMContentLoaded", function () {

    const btn = document.getElementById("btn_supprimer_vente");

    btn.addEventListener("click", function () {

        let Rgmt = document.getElementById("txt_Rgmt").value.trim();

        if (Rgmt === "") {
            alert("Regiment introuvable.");
            return;
        }

        fetch("../functions/delete_brouillon_vente.php", {
            method: "POST",
            headers: {
                "Content-Type": "application/x-www-form-urlencoded"
            },
            body: "Rgmt=" + encodeURIComponent(Rgmt)
        })
        .then(response => response.json())
        .then(data => {

            if (data.success) {

                fermerModalValidation(); 
                rechargerBrouillonVente();               

            } else {

                alert(data.message);

            }

        })
        .catch(error => {

            console.error(error);
            alert("Erreur de communication avec le serveur.");

        });

    });

});

function chargerTableTemp() {

    fetch("../functions/afficher_table_temp.php")
        .then(response => response.text())
        .then(html => {
            document.getElementById("tableauTransaction").innerHTML = html;
              //Nombre de ligne dans le tableau
        document.getElementById('numero_barre').value=compterLignes();
      
        })
        .catch(error => console.error(error));
}

/**----RECUPERER LE SOLDE CLIENT */
function recupererSoldeClient($compteClient) {

    fetch("../functions/recuperer_solde_client.php", {
        method: "POST",
        headers: {
            "Content-Type": "application/x-www-form-urlencoded"
        },
        body: "txt_numero=" + encodeURIComponent($compteClient)
    })
    .then(response => response.json())
    .then(data => {

        if (data.success) {

            document.getElementById("txt_solde_client").value = data.solde;

        } else {

            alert(data.message);

        }

    })
    .catch(error => console.log(error));
}

/** Récupérer le solde de la caisse */
function recupererSoldeCaisse() {

    fetch("../functions/solde_caisse.php")
        .then(response => response.json())
        .then(data => {

            if (data.success) {

                document.getElementById("txt_solde_caisse").value = data.solde;

            } else {

                alert(data.message);

            }

        })
        .catch(error => console.error(error));
}

/**----RECUPERER LE ID CLIENT */
function recuperer_id_client($compteClient) {

    fetch("../functions/recuperer_id_client.php", {
        method: "POST",
        headers: {
            "Content-Type": "application/x-www-form-urlencoded"
        },
        body: "txt_numero=" + encodeURIComponent($compteClient)
    })
    .then(response => response.json())
    .then(data => {

        if (data.success) {

            document.getElementById("txt_id_client").value = data.id;

        } else {

            alert(data.message);

        }

    })
    .catch(error => console.log(error));
}


//---- Modification type_operation dans la base temptransactionor ---//

document.addEventListener("DOMContentLoaded", function () {

    const typeOperation = document.getElementById("type_operation");

    if (!typeOperation) {
        console.error("Le champ #type_operation est introuvable.");
        return;
    }

    typeOperation.addEventListener("change", function () {

        let mouvement = this.value;

        console.log("Nouveau mouvement :", mouvement);

        fetch("../functions/modifier_type_operation.php", {
            method: "POST",
            headers: {
                "Content-Type": "application/x-www-form-urlencoded"
            },
            body: "txt_type_operation=" + encodeURIComponent(mouvement)
        })
        .then(response => {
            if (!response.ok) {
                throw new Error("Erreur HTTP : " + response.status);
            }
            return response.json();
        })
        .then(data => {

            console.log("Réponse PHP :", data);

            // Si la table est vide, on arrête simplement le traitement
            if (data.vide === true) {
                console.log("Aucune transaction : aucune modification effectuée.");
                return;
            }

            if (!data.success) {
                console.error("Erreur :", data.message);
                return;
            }

            console.log("Mouvement mis à jour :", data.mouvement);

        })
        .catch(error => {
            console.error("Erreur AJAX :", error);
        });

    });

});



//----Modification Representant client dans la base temptransactionor---///

document.addEventListener("DOMContentLoaded", function () {

    // Récupérer le select
    const typeOperation = document.getElementById("rep_client");

    // Vérifier qu'il existe
    if (!typeOperation) {
        console.error("❌ Le champ #Rep Client est introuvable.");
        return;
    }

    // Détecter le changement
    typeOperation.addEventListener("change", function () {

        let RepClient = this.value;

        console.log("Nouveau Rep Client :", RepClient);

        fetch("../functions/modifier_rep_client.php", {
            method: "POST",
            headers: {
                "Content-Type": "application/x-www-form-urlencoded"
            },
            body: "txt_rep_client=" + encodeURIComponent(RepClient)
        })
        .then(response => {
            if (!response.ok) {
                throw new Error("Erreur HTTP : " + response.status);
            }
            return response.json();
        })
        .then(data => {
            console.log("Réponse PHP :", data);

            if (!data.success) {
                console.error(data.message);
            }
        })
        .catch(error => {
            console.error("Erreur AJAX :", error);
        });

    });

});

/*--------------------CHARGER LE DERNIER REGIMENT DEPOT ET RETRAIT ARGENT---------*/
async function chargerDernierRegimentDepotRetrait(IdClient) {

    try {
        const response = await fetch("../functions/charger_dernier_regiment_depot_retrait.php", {
            method: "POST",
            headers: {
                "Content-Type": "application/x-www-form-urlencoded"
            },
            body: "txtIdClient=" + encodeURIComponent(IdClient)
        });

        const data = await response.json();

        if (data.success) {
            console.log("Régiment récupéré :", data.numero);
            return data.numero;
        }

        alert(data.message);
        return null;

    } catch (error) {
        console.error("Erreur régiment :", error);
        return null;
    }
}
 /*-------DEVISE REGIMENT*****/
async function chargerDernierRegimentDevise(IdClient) {

    try {
        const response = await fetch("../functions/charger_dernier_regiment_depot_retrait.php", {
            method: "POST",
            headers: {
                "Content-Type": "application/x-www-form-urlencoded"
            },
            body: "txtIdClient=" + encodeURIComponent(IdClient)
        });

        const data = await response.json();

        if (data.success) {
            console.log("Régiment récupéré :", data.numero);
            return data.numero;
        }

        alert(data.message);
        return null;

    } catch (error) {
        console.error("Erreur régiment :", error);
        return null;
    }
}

/**-------------------------------------ENGAGEMENT--------------------------------------- */

/**------------------recuperer le regiment pour Engagement------------------------------------- */
function chargerDernierRegiment(IdClient) {

    fetch("../functions/charger_dernier_regiment.php", {
        method: "POST",
        headers: {
            "Content-Type": "application/x-www-form-urlencoded"
        },
        body: "txtIdClient=" + encodeURIComponent(IdClient)
    })
    .then(response => response.json())
    .then(data => {

        if (data.success) {

            document.getElementById("rgmt_engagement").value = data.numero;

            console.log("Régiment attribué :", data.numero);

        } else {
            alert(data.message);
        }

    })
    .catch(error => {
        console.error("Erreur régiment :", error);
    });
}


function calculerMontantDubai() {

    // Récupération des valeurs
    let base = parseFloat(
        document.getElementById("base_dubai").value.replace(/\s/g, '').replace(',', '.')
    ) || 0;

    let carat = parseFloat(
        document.getElementById("carat_dubai").value.replace(/\s/g, '').replace(',', '.')
    ) || 0;

    let poids = parseFloat(
        document.getElementById("poids_air_dubai").value.replace(/\s/g, '').replace(',', '.')
    ) || 0;

    // Calcul
    if (base > 0 && carat > 0 && poids > 0) {

        let prixUnitaire = (base / 24) * carat;

        let montant = Math.floor((prixUnitaire * poids) + 0.5);

        document.getElementById("montant_dubai").value =
            montant.toLocaleString('fr-FR');
        
            calculerDifferenceMontant();

    } else {

        document.getElementById("montant_dubai").value = '';

    }
}
// DÉCLENCHEMENT AUTOMATIQUE DU CALCUL
["base_dubai", "carat_dubai", "poids_air_dubai"].forEach(id => {

    document.getElementById(id).addEventListener("input", calculerMontantDubai);
    });

// FONCTION CALCUL DE LA DIFFERENCE DUBAI ET BAMAKO

function convertirEnNombre(valeur) {
    return parseFloat(
        String(valeur || '0')
            .replace(/[\s\u00A0\u202F]/g, '')
            .replace(',', '.')
    ) || 0;
}

function calculerDifferenceMontant() {

    let montantDubai = convertirEnNombre(
        document.getElementById("montant_dubai").value
    );

    let montantBko = convertirEnNombre(
        document.getElementById("montant_bamako").value
    );

    let difference = montantDubai - montantBko;

    document.getElementById("difference_montant").value =
        difference.toLocaleString('fr-FR');

    console.log("Montant Dubai :", montantDubai);
    console.log("Montant Bamako :", montantBko);
    console.log("Différence :", difference);
}
//--------------VALIDATION ENGAGEMENT--------------------//

function preparerValidationEngagement() {

    const montantDubai = convertirEnNombre(
        document.getElementById("montant_dubai").value
    );

    const montantBamako = convertirEnNombre(
        document.getElementById("montant_bamako").value
    );

    const difference = convertirEnNombre(
        document.getElementById("difference_montant").value
    );

    let mouvement = "";

    if (montantDubai >= montantBamako) {
        mouvement = "Depot";
    } else {
        mouvement = "Retrait";
    }

    console.log("Mouvement :", mouvement);
    console.log("Montant à traiter :", difference);

    return {
        mouvement: mouvement,
        montant: difference
    };
}

function preparerValidationEngagementVente() {

    const montantDubai = convertirEnNombre(
        document.getElementById("montant_dubai").value
    );

    const montantBamako = convertirEnNombre(
        document.getElementById("montant_bamako").value
    );

    const difference = convertirEnNombre(
        document.getElementById("difference_montant").value
    );

    let mouvement = "";

    if (montantDubai >= montantBamako) {
        mouvement = "Depot";
    } else {
        mouvement = "Retrait";
    }

    console.log("Mouvement :", mouvement);
    console.log("Montant à traiter :", difference);

    return {
        mouvement: mouvement,
        montant: difference
    };
}

//--------------VALIDATION ENGAGEMENT VENTE--------------------//


document.addEventListener("DOMContentLoaded", function () {

    const btnValider = document.getElementById("btn_valider_engagement_vente");

    if (!btnValider) {
        console.error("Bouton VALIDER introuvable !");
        return;
    }

    btnValider.addEventListener("click", function () {

        console.log("Clic sur VALIDER détecté.");

        const IdClient = document.getElementById("txtIdClient").value;
        const idOperation = document.getElementById("id_operation").value;

        // VERIFICATION DU CLIENT
        if (!IdClient) {
            alert("Veuillez sélectionner un client.");
            return;
        }

        // VERIFICATION DE L'OPERATION
        if (!idOperation) {
            alert("Veuillez sélectionner une opération dans le tableau.");
            return;
        }

        // RECUPERATION DES 12 VALEURS
        const donnees = new URLSearchParams();

        donnees.append("txtIdClient", IdClient);
        donnees.append("id_operation", idOperation);

        // INFORMATIONS COMPLEMENTAIRES
        donnees.append("txtUser", document.getElementById("txtUser").value);
        donnees.append("txt_numero_compte", document.getElementById("numero_compte").value);
        donnees.append("txt_nom_client", document.getElementById("nom_client").value);
        donnees.append("txt_rep_client", document.getElementById("rep_client").value);
        donnees.append("txt_rgmt", document.getElementById("rgmt_engagement").value);
        donnees.append("txt_date", document.getElementById("date").value);
        donnees.append("txt_prix_unitaire", document.getElementById("txt_prix_unitaire").value);

        // BAMAKO
        donnees.append("base_bamako", document.getElementById("base_bamako").value);
        donnees.append("poids_air_bamako", document.getElementById("poids_air_bamako").value);
        donnees.append("poids_eau_bamako", document.getElementById("poids_eau_bamako").value);
        donnees.append("densite_bamako", document.getElementById("densite_bamako").value);
        donnees.append("carat_bamako", document.getElementById("carat_bamako").value);
        donnees.append("montant_bamako", document.getElementById("montant_bamako").value);

        // DUBAI
        donnees.append("base_dubai", document.getElementById("base_dubai").value);
        donnees.append("poids_air_dubai", document.getElementById("poids_air_dubai").value);
        donnees.append("poids_eau_dubai", document.getElementById("poids_eau_dubai").value);
        donnees.append("densite_dubai", document.getElementById("densite_dubai").value);
        donnees.append("carat_dubai", document.getElementById("carat_dubai").value);
        donnees.append("montant_dubai", document.getElementById("montant_dubai").value);

        // DIFFERENCE
        donnees.append(
            "difference_montant",
            document.getElementById("difference_montant").value
        );

        // CONTROLE CONSOLE
        console.log("ID client envoyé :", IdClient);
        console.log("ID opération envoyé :", idOperation);
        console.log("Données envoyées :", donnees.toString());

        // OUVRIR UN NOUVEL ONGLET EN ATTENDANT LA VALIDATION
        const fenetreFacture = window.open("about:blank", "_blank");



        // ENVOI AU PHP
        fetch("../functions/valider_solde_engagement_vente.php", {
            method: "POST",
            headers: {
                "Content-Type": "application/x-www-form-urlencoded"
            },
            body: donnees.toString()
        })

        .then(async response => {

            const texte = await response.text();

            console.log("Réponse brute du PHP :", texte);

            try {
                return JSON.parse(texte);
            } catch (e) {
                throw new Error("Le PHP ne renvoie pas du JSON valide. Vérifie la console.");
            }

        })

        .then(data => {

            console.log("Réponse PHP :", data);

            if (data.success) {

    // METTRE A JOUR LE SOLDE CLIENT
    document.getElementById("txtSoldeClient").value =
        data.nouveau_solde;

    // Actualiser la liste des clients du modal
    actualiserListeClientsEngagementVente();

    // VIDER LES INPUTS BAMAKO ET DUBAI
    viderChampsEngagementVente();

    // RECHARGER LE TABLEAU DES OPERATIONS
    const IdClient = document.getElementById("txtIdClient").value;

    chargerOperationsClientEngagementVente(IdClient); 

    chargerDernierRegiment(IdClient);

  const rgmt = String(data.reglement || "").trim();

if (rgmt !== "" && fenetreFacture) {

    fenetreFacture.location.href =
        "../pdf/facture_engagement_vente.php?rgmt=" +
        encodeURIComponent(rgmt);

} else if (rgmt !== "") {

    window.open(
        "../pdf/facture_engagement_vente.php?rgmt=" +
        encodeURIComponent(rgmt),
        "_blank"
    );

} else {

    if (fenetreFacture) {
        fenetreFacture.close();
    }

    console.error("Numéro de règlement introuvable :", rgmt);
}

} else {

    alert(data.message);

}

        })

        .catch(error => {
            console.error("Erreur :", error);
            alert("Une erreur est survenue lors de la validation.");
        });

    });

});


//-------------VALIDATION ENGAGEMENT ACHAT-------------------//
document.addEventListener("DOMContentLoaded", function () {

    const btnValider = document.getElementById("btn_valider_engagement");

    if (!btnValider) {
        console.error("Bouton VALIDER introuvable !");
        return;
    }

    btnValider.addEventListener("click", function () {

        console.log("Clic sur VALIDER détecté.");

        const IdClient = document.getElementById("txtIdClient").value;
        const idOperation = document.getElementById("id_operation").value;

        // VERIFICATION DU CLIENT
        if (!IdClient) {
            alert("Veuillez sélectionner un client.");
            return;
        }

        // VERIFICATION DE L'OPERATION
        if (!idOperation) {
            alert("Veuillez sélectionner une opération dans le tableau.");
            return;
        }

        // RECUPERATION DES 12 VALEURS
        const donnees = new URLSearchParams();

        donnees.append("txtIdClient", IdClient);
        donnees.append("id_operation", idOperation);

        // INFORMATIONS COMPLEMENTAIRES
        donnees.append("txtUser", document.getElementById("txtUser").value);
        donnees.append("txt_numero_compte", document.getElementById("numero_compte").value);
        donnees.append("txt_nom_client", document.getElementById("nom_client").value);
        donnees.append("txt_rep_client", document.getElementById("rep_client").value);
        donnees.append("txt_rgmt", document.getElementById("rgmt_engagement").value);
        donnees.append("txt_date", document.getElementById("date").value);
        donnees.append("txt_prix_unitaire", document.getElementById("txt_prix_unitaire").value);

        // BAMAKO
        donnees.append("base_bamako", document.getElementById("base_bamako").value);
        donnees.append("poids_air_bamako", document.getElementById("poids_air_bamako").value);
        donnees.append("poids_eau_bamako", document.getElementById("poids_eau_bamako").value);
        donnees.append("densite_bamako", document.getElementById("densite_bamako").value);
        donnees.append("carat_bamako", document.getElementById("carat_bamako").value);
        donnees.append("montant_bamako", document.getElementById("montant_bamako").value);

        // DUBAI
        donnees.append("base_dubai", document.getElementById("base_dubai").value);
        donnees.append("poids_air_dubai", document.getElementById("poids_air_dubai").value);
        donnees.append("poids_eau_dubai", document.getElementById("poids_eau_dubai").value);
        donnees.append("densite_dubai", document.getElementById("densite_dubai").value);
        donnees.append("carat_dubai", document.getElementById("carat_dubai").value);
        donnees.append("montant_dubai", document.getElementById("montant_dubai").value);

        // DIFFERENCE
        donnees.append(
            "difference_montant",
            document.getElementById("difference_montant").value
        );

        // CONTROLE CONSOLE
        console.log("ID client envoyé :", IdClient);
        console.log("ID opération envoyé :", idOperation);
        console.log("Données envoyées :", donnees.toString());

        // OUVRIR UN NOUVEL ONGLET EN ATTENDANT LA VALIDATION
        const fenetreFacture = window.open("about:blank", "_blank");



        // ENVOI AU PHP
        fetch("../functions/valider_solde_engagement.php", {
            method: "POST",
            headers: {
                "Content-Type": "application/x-www-form-urlencoded"
            },
            body: donnees.toString()
        })

        .then(async response => {

            const texte = await response.text();

            console.log("Réponse brute du PHP :", texte);

            try {
                return JSON.parse(texte);
            } catch (e) {
                throw new Error("Le PHP ne renvoie pas du JSON valide. Vérifie la console.");
            }

        })

        .then(data => {

            console.log("Réponse PHP :", data);

            if (data.success) {

    // METTRE A JOUR LE SOLDE CLIENT
    document.getElementById("txtSoldeClient").value =
        data.nouveau_solde;

    // Actualiser la liste des clients du modal
    actualiserListeClientsEngagement();

    // VIDER LES INPUTS BAMAKO ET DUBAI
    viderChampsEngagement();

    // RECHARGER LE TABLEAU DES OPERATIONS
    const IdClient = document.getElementById("txtIdClient").value;

    chargerOperationsClientEngagementAchat(IdClient); 

    chargerDernierRegiment(IdClient);

  const rgmt = String(data.reglement || "").trim();

if (rgmt !== "" && fenetreFacture) {

    fenetreFacture.location.href =
        "../pdf/facture_engagement_achat.php?rgmt=" +
        encodeURIComponent(rgmt);

} else if (rgmt !== "") {

    window.open(
        "../pdf/facture_engagement_achat.php?rgmt=" +
        encodeURIComponent(rgmt),
        "_blank"
    );


} else {

    if (fenetreFacture) {
        fenetreFacture.close();
    }

    console.error("Numéro de règlement introuvable :", rgmt);
}

} else {

    alert(data.message);

}

        })

        .catch(error => {
            console.error("Erreur :", error);
            alert("Une erreur est survenue lors de la validation.");
        });

    });

});



//---------------ACTUALISE LA LISTE CLIENT ENGAGEMENT-------------------//
function actualiserListeClientsEngagement() {

    console.log("Actualisation de la liste des clients...");

    fetch("../functions/charger_clients_engagement.php")

    .then(async response => {

        const texte = await response.text();

        console.log("Réponse PHP clients :", texte);

        if (!response.ok) {
            throw new Error("Erreur HTTP : " + response.status);
        }

        return JSON.parse(texte);
    })

    .then(data => {

        console.log("Clients reçus :", data);

        if (!data.success) {
            console.error("Impossible de charger les clients.");
            return;
        }

        const table = document.getElementById("tableClient");

        table.innerHTML = `
            <tr>
                <th>Numero</th>
                <th>Prenom</th>
                <th>Nom</th>
                <th>Telephone</th>
                <th>Solde</th>
            </tr>
        `;

        data.clients.forEach(client => {

            const ligne = document.createElement("tr");

            ligne.className = "select_client";

            ligne.innerHTML = `
                <td>${client.Numero ?? ""}</td>
                <td>${client.Prenom ?? ""}</td>
                <td>${client.Nom ?? ""}</td>
                <td>${client.Telephone ?? ""}</td>
                <td>${Number(client.Solde ?? 0).toLocaleString("fr-FR")}</td>
            `;

            ligne.onclick = function () {

                const nomComplet =
                    `${client.Prenom} ${client.Nom} ${client.Telephone}`;

                selectionnerClientGoldEngagement(
                    nomComplet,
                    nomComplet,
                    client.Numero,
                    client.Id,
                    client.Solde
                );
            };

            table.appendChild(ligne);
        });

        // Vérifier si le client actuellement sélectionné possède encore des opérations
            const idClientActuel = document.getElementById("txtIdClient")?.value;

            if (
                idClientActuel &&
                !data.clients.some(client => String(client.Id) === String(idClientActuel))
            ) {
                viderInformationsClientEngagement();
            }

    })

    .catch(error => {
        console.error("Erreur actualisation clients :", error);
    });
}


//---------------ACTUALISE LA LISTE CLIENT ENGAGEMENT VENTE-------------------//
function actualiserListeClientsEngagementVente() {

    console.log("Actualisation de la liste des clients...");

    fetch("../functions/charger_clients_engagement_vente.php")

    .then(async response => {

        const texte = await response.text();

        console.log("Réponse PHP clients :", texte);

        if (!response.ok) {
            throw new Error("Erreur HTTP : " + response.status);
        }

        return JSON.parse(texte);
    })

    .then(data => {

        console.log("Clients reçus :", data);

        if (!data.success) {
            console.error("Impossible de charger les clients.");
            return;
        }

        const table = document.getElementById("tableClient");

        table.innerHTML = `
            <tr>
                <th>Numero</th>
                <th>Prenom</th>
                <th>Nom</th>
                <th>Telephone</th>
                <th>Solde</th>
            </tr>
        `;

        data.clients.forEach(client => {

            const ligne = document.createElement("tr");

            ligne.className = "select_client";

            ligne.innerHTML = `
                <td>${client.Numero ?? ""}</td>
                <td>${client.Prenom ?? ""}</td>
                <td>${client.Nom ?? ""}</td>
                <td>${client.Telephone ?? ""}</td>
                <td>${Number(client.Solde ?? 0).toLocaleString("fr-FR")}</td>
            `;

            ligne.onclick = function () {

                const nomComplet =
                    `${client.Prenom} ${client.Nom} ${client.Telephone}`;

                selectionnerClientGoldEngagementVente(
                    nomComplet,
                    nomComplet,
                    client.Numero,
                    client.Id,
                    client.Solde
                );
            };

            table.appendChild(ligne);
        });

        // Vérifier si le client actuellement sélectionné possède encore des opérations
            const idClientActuel = document.getElementById("txtIdClient")?.value;

            if (
                idClientActuel &&
                !data.clients.some(client => String(client.Id) === String(idClientActuel))
            ) {
                viderInformationsClientEngagementVente();
            }

    })

    .catch(error => {
        console.error("Erreur actualisation clients :", error);
    });
}

/*-----------VIDE L'ENGAGEMENT-----------*/
function viderChampsEngagement() {

    const champs = [
        "base_bamako",
        "poids_air_bamako",
        "poids_eau_bamako",
        "densite_bamako",
        "carat_bamako",
        "montant_bamako",

        "base_dubai",
        "poids_air_dubai",
        "poids_eau_dubai",
        "densite_dubai",
        "carat_dubai",
        "montant_dubai",

        "difference_montant"
    ];

    champs.forEach(id => {
        const champ = document.getElementById(id);

        if (champ) {
            champ.value = "";
        }
    });

    const idOperation = document.getElementById("id_operation");

    if (idOperation) {
        idOperation.value = "";
    }
}


/*-----------VIDE L'ENGAGEMENT VENTE-----------*/
function viderChampsEngagementVente() {

    const champs = [
        "base_bamako",
        "poids_air_bamako",
        "poids_eau_bamako",
        "densite_bamako",
        "carat_bamako",
        "montant_bamako",

        "base_dubai",
        "poids_air_dubai",
        "poids_eau_dubai",
        "densite_dubai",
        "carat_dubai",
        "montant_dubai",

        "difference_montant"
    ];

    champs.forEach(id => {
        const champ = document.getElementById(id);

        if (champ) {
            champ.value = "";
        }
    });

    const idOperation = document.getElementById("id_operation");

    if (idOperation) {
        idOperation.value = "";
    }
}

//--------VIDE LES INFOS DU CLIENT ENGAGEMENT**********//
function viderInformationsClientEngagement() {

    const champs = [
        "txtIdClient",
        "txt_prix_unitaire",
        "txtSoldeClient",
        "numero_compte",
        "nom_client",
        "rep_client",
        "rgmt_engagement"
    ];

    champs.forEach(id => {

        const champ = document.getElementById(id);

        if (champ) {
            champ.value = "";
        }

    });

    // Vider le tableau des opérations
    const tbody = document.getElementById("tableEngagementAchat");

    if (tbody) {
        tbody.innerHTML = `
            <tr>
                <td colspan="6">Aucune opération sélectionnée.</td>
            </tr>
        `;
    }

    console.log("Toutes les informations du client ont été effacées.");
}


//--------VIDE LES INFOS DU CLIENT ENGAGEMENT VENTE**********//
function viderInformationsClientEngagementVente() {

    const champs = [
        "txtIdClient",
        "txt_prix_unitaire",
        "txtSoldeClient",
        "numero_compte",
        "nom_client",
        "rep_client",
        "rgmt_engagement"
    ];

    champs.forEach(id => {

        const champ = document.getElementById(id);

        if (champ) {
            champ.value = "";
        }

    });

    // Vider le tableau des opérations
    const tbody = document.getElementById("tableEngagementVente");

    if (tbody) {
        tbody.innerHTML = `
            <tr>
                <td colspan="6">Aucune opération sélectionnée.</td>
            </tr>
        `;
    }

    console.log("Toutes les informations du client ont été effacées.");
}


/*---------SITUATION COMPTE---------------*/

function chargerTableCompte() {


    console.log("chargerTableCompte() exécutée");

    let typeSolde = document.getElementById("type_solde_compte").value;

    console.log("Type de solde :", typeSolde);
 

    fetch("../functions/afficher_table_situation_compte.php?type_solde=" + encodeURIComponent(typeSolde))
        .then(response => {

            if (!response.ok) {
                throw new Error("Erreur HTTP : " + response.status);
            }

            return response.json();
        })
        .then(data => {

            // Afficher le tableau
            document.getElementById("tableauCompte").innerHTML = data.html;

            // Afficher le total dans l'input
            document.getElementById("solde_compte").value =
                Number(data.total).toLocaleString('fr-FR', {
                    maximumFractionDigits: 0
                });
        })
        .catch(error => {
            console.error("Erreur :", error);
        });
}


// Chargement automatique
document.addEventListener("DOMContentLoaded", function () {

    chargerTableCompte();

    document.getElementById("type_solde_compte").addEventListener("change", function () {
        chargerTableCompte();
    });

});
function imprimerReleveSoldes() {

    let typeSolde = document.getElementById("type_solde_compte").value;

    window.open(
        "../pdf/releve_situation_compte.php?type_solde=" +
        encodeURIComponent(typeSolde),
        "_blank"
    );
}