<?php
require_once __DIR__ . '/../includes/session_check.php';

    include "../includes/header.php";
    include(__DIR__ . "/../functions/functions.php");
    include "../includes/aside.php";

    
   
    ?>
    <body>
        <?php
        $page = "situation_comptes";
         include "../includes/nav_gestion_clients.php";
        ?>
        <form action="" method="post">
          <div class="container_situation_compte">
              <div class="header_section_compte">

                <select name="type_solde_compte" id="type_solde_compte" class="type_solde_compte">
                                    <option value="Tous">TOUS</option>
                                    <option value="Plus">PLUS(+)</option>
                                    <option value="Moins">MOINS(-)</option>
                                    <option value="Solde">SOLDE</option>
                  </select>
                  <button type="button" name="btn_affiche_compte" class="btn_affiche_compte" id="btn_affiche_compte" onclick="imprimerReleveSoldes()"> Afficher</button>
              </div>
       
              <div class="middle_content_compte">
                    <div class="middle_content_table_compte">
                        <table border="1" class="table_compte">

                            <thead>
                                <tr>
                                    <th>Nom Compte</th>
                                    <th>Solde Compte</th>
                                </tr>
                            </thead>

                            <tbody id="tableauCompte"></tbody>
                        </table>
                    </div>
              </div>
             <input type="text" class="solde_compte" name="solde_compte" id="solde_compte" readonly>
          </div>
        
        </form>
    </body>

    <script>
console.log("TEST : JavaScript de situation_comptes chargé");

document.addEventListener("DOMContentLoaded", function () {
    console.log("TEST : DOM chargé");

    if (typeof chargerTableCompte === "function") {
        console.log("TEST : fonction disponible");
        chargerTableCompte();
    } else {
        console.log("ERREUR : chargerTableCompte() introuvable");
    }
});
</script>

<script>
document.addEventListener("DOMContentLoaded", function () {

    const filtre = document.getElementById("type_solde_compte");

    // Chargement initial
    chargerTableCompte();

    // Filtrage au changement
    filtre.addEventListener("change", function () {
        chargerTableCompte();
    });

});
</script>
    </html>