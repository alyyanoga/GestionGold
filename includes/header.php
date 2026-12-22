
<!DOCTYPE html>
<html lang="fr">

<!-- Enregistrement PWA -->
<script>
if ("serviceWorker" in navigator) {

    window.addEventListener("load", async () => {

        const registration = await navigator.serviceWorker.register(
            "/GestionGold/service-worker.js",
            { updateViaCache: "none" }
        );

        registration.update();

    });

}
</script>


<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Gesco Gold</title>

    <!-- PWA -->
    <link rel="manifest" href="/GestionGold/manifest.json">
    <meta name="theme-color" content="#b8860b">

    <!-- Icône -->
    <link rel="icon" href="/GestionGold/assets/Icone/icon-512.png">
    <link rel="apple-touch-icon"
          href="/GestionGold/assets/Icone/icon-512.png">

    <!-- Bootstrap : chargé en premier -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <link rel="stylesheet"
      href="/GestionGold/assets/style.css?v=<?php echo filemtime($_SERVER['DOCUMENT_ROOT'] . '/GestionGold/assets/style.css'); ?>">

    <!-- JavaScript -->
    <script src="/GestionGold/assets/scripts.js?v=<?php echo filemtime($_SERVER['DOCUMENT_ROOT'] . '/GestionGold/assets/scripts.js'); ?>" defer></script>

</head>

