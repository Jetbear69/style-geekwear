// Almacenamiento de la tienda aislado por cuenta.
// Favoritos y recién vistos viven en localStorage, pero cada cliente debe
// tener su propia copia. Las llaves antiguas (style-recently-viewed y
// style-wishlist-*) eran globales y se comparten entre cuentas: no se leen
// ni se migran para evitar filtrar datos de una cuenta a otra.
(function (global) {
    "use strict";

    var PREFIX = "style";

    function resolveScope() {
        var meta = document.querySelector('meta[name="customer-id"]');
        var id = meta && meta.content ? String(meta.content).trim() : "";

        if (/^[0-9]+$/.test(id) && Number(id) > 0) {
            return "customer:" + id;
        }

        return "guest";
    }

    var scope = resolveScope();

    function recentKey() {
        return PREFIX + ":" + scope + ":recently-viewed";
    }

    function wishlistPrefix() {
        return PREFIX + ":" + scope + ":wishlist-";
    }

    function wishlistKey(productId) {
        return wishlistPrefix() + productId;
    }

    function readJson(key, fallback) {
        try {
            var raw = global.localStorage.getItem(key);
            if (!raw) {
                return fallback;
            }

            var parsed = JSON.parse(raw);

            return parsed == null ? fallback : parsed;
        } catch (error) {
            return fallback;
        }
    }

    function readRecents() {
        var items = readJson(recentKey(), []);

        return Array.isArray(items) ? items : [];
    }

    function writeRecents(items) {
        try {
            global.localStorage.setItem(
                recentKey(),
                JSON.stringify(Array.isArray(items) ? items : []),
            );
        } catch (error) {
            // Sin almacenamiento disponible: la tienda sigue funcionando.
        }
    }

    function addRecent(product, limit) {
        if (!product || product.id == null) {
            return readRecents();
        }

        var max = typeof limit === "number" && limit > 0 ? limit : 12;
        var items = readRecents().filter(function (item) {
            return String(item.id) !== String(product.id);
        });

        items.unshift(product);
        items = items.slice(0, max);
        writeRecents(items);

        return items;
    }

    function isWishlisted(productId) {
        try {
            return (
                global.localStorage.getItem(wishlistKey(productId)) === "1"
            );
        } catch (error) {
            return false;
        }
    }

    function setWishlisted(productId, active) {
        try {
            if (active) {
                global.localStorage.setItem(wishlistKey(productId), "1");
            } else {
                global.localStorage.removeItem(wishlistKey(productId));
            }
        } catch (error) {
            // Sin almacenamiento disponible: la tienda sigue funcionando.
        }
    }

    function wishlistIds() {
        var prefix = wishlistPrefix();
        var ids = [];

        try {
            for (var i = 0; i < global.localStorage.length; i++) {
                var key = global.localStorage.key(i);

                if (
                    key &&
                    key.indexOf(prefix) === 0 &&
                    global.localStorage.getItem(key) === "1"
                ) {
                    ids.push(key.slice(prefix.length));
                }
            }
        } catch (error) {
            // ignore storage errors
        }

        return ids;
    }

    global.ShopStorage = {
        scope: scope,
        recentKey: recentKey,
        wishlistKey: wishlistKey,
        wishlistPrefix: wishlistPrefix,
        readRecents: readRecents,
        writeRecents: writeRecents,
        addRecent: addRecent,
        isWishlisted: isWishlisted,
        setWishlisted: setWishlisted,
        wishlistIds: wishlistIds,
    };
})(window);
