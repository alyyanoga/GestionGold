
const CACHE_NAME = "gescogold-v2";

const STATIC_FILES = [
    "/GestionGold/offline.html",
    "/GestionGold/assets/style.css",
    "/GestionGold/assets/scripts.js",
    "/GestionGold/assets/Icone/gold.ico"
];

// INSTALLATION
self.addEventListener("install", event => {

    event.waitUntil(
        caches.open(CACHE_NAME)
            .then(cache => cache.addAll(STATIC_FILES))
            .then(() => self.skipWaiting())
    );

});

// ACTIVATION
self.addEventListener("activate", event => {

    event.waitUntil(
        caches.keys()
            .then(keys => {
                return Promise.all(
                    keys
                        .filter(key => key !== CACHE_NAME)
                        .map(key => caches.delete(key))
                );
            })
            .then(() => self.clients.claim())
    );

});

// GESTION DES REQUÊTES
self.addEventListener("fetch", event => {

    const request = event.request;
    const url = new URL(request.url);

    // Ignorer les requêtes externes
    if (url.origin !== self.location.origin) return;

    // Ne pas intercepter les requêtes POST
    if (request.method !== "GET") return;

    // Ne jamais mettre les fichiers PHP en cache
    if (url.pathname.endsWith(".php")) return;

    // Gestion des pages
    if (request.mode === "navigate") {

        event.respondWith(
            fetch(request).catch(() => {
                return caches.match("/GestionGold/offline.html");
            })
        );

        return;
    }

    // Ressources statiques : JavaScript, CSS, images
    const isStatic =
        /\.(js|css|png|jpg|jpeg|webp|ico|svg|woff2?)$/i.test(url.pathname);

    if (isStatic) {

        event.respondWith(

            fetch(request)
                .then(response => {

                    if (response && response.ok) {

                        const responseClone = response.clone();

                        caches.open(CACHE_NAME).then(cache => {
                            cache.put(request, responseClone);
                        });

                    }

                    return response;

                })
                .catch(() => {

                    return caches.match(request);

                })

        );

    }

});
