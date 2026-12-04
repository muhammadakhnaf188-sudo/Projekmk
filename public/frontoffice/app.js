(() => {
    'use strict';

    const API_BASE = `${window.location.origin}/api/passgo`;
    const CART_KEY = 'passgo_frontoffice_cart_v1';
    const FAVORITES_KEY = 'passgo_frontoffice_favorites_v1';
    const ORDERS_KEY = 'passgo_frontoffice_orders_v1';
    const TRIPS_KEY = 'passgo_frontoffice_trips_v1';
    const TRIP_BOOKING_KEY = 'passgo_frontoffice_trip_booking_v1';

    function storageKeyForUser(key, user) {
        return `${key}:${user?.id ? `user_${user.id}` : 'guest'}`;
    }

    function migrateSharedStorageToGuest() {
        for (const key of [CART_KEY, FAVORITES_KEY, ORDERS_KEY, TRIPS_KEY, TRIP_BOOKING_KEY]) {
            const legacyValue = localStorage.getItem(key);
            const guestKey = storageKeyForUser(key, null);
            if (legacyValue !== null && localStorage.getItem(guestKey) === null) {
                localStorage.setItem(guestKey, legacyValue);
            }
            localStorage.removeItem(key);
        }
    }

    migrateSharedStorageToGuest();
    const app = document.getElementById('app');
    const banner = document.getElementById('connection-banner');
    const dialogRoot = document.getElementById('dialog-root');
    const state = {
        view: 'home',
        catalog: { wisata: [], 'paket-tiket': [], 'oleh-oleh': [], 'menu-kuliner': [], 'pickup-hub': [], 'paket-anggaran': [] },
        loading: true,
        error: '',
        query: '',
        category: 'Semua',
        cart: readStorage(storageKeyForUser(CART_KEY, null), []),
        favorites: readStorage(storageKeyForUser(FAVORITES_KEY, null), []),
        recentOrders: readStorage(storageKeyForUser(ORDERS_KEY, null), []),
        user: null,
        csrfToken: '',
        authMode: 'login',
        afterLogin: '',
        loginError: '',
        loginUsername: '',
        paymentStatusError: '',
        detailId: '',
        detailType: '',
        budget: 500000,
        people: 2,
        duration: 1,
        travelStyle: 'Alam & relaksasi',
        budgetResult: [],
        budgetCalculated: false,
        tripPlans: readStorage(storageKeyForUser(TRIPS_KEY, null), []),
        tripBooking: readStorage(storageKeyForUser(TRIP_BOOKING_KEY, null), null),
        databaseTrips: [],
        tripLoadError: '',
        selectedBudgetPackageId: '',
        lastOrder: null,
    };

    function readStorage(key, fallback) {
        try {
            const value = JSON.parse(localStorage.getItem(key) || 'null');
            return Array.isArray(fallback) ? (Array.isArray(value) ? value : fallback) : (value ?? fallback);
        } catch {
            return fallback;
        }
    }

    function saveStorage(key, value) {
        localStorage.setItem(storageKeyForUser(key, state.user), JSON.stringify(value));
    }

    function persistUserStorage(user) {
        saveStorageForUser(CART_KEY, state.cart, user);
        saveStorageForUser(FAVORITES_KEY, state.favorites, user);
        saveStorageForUser(ORDERS_KEY, state.recentOrders, user);
        saveStorageForUser(TRIPS_KEY, state.tripPlans, user);
        saveStorageForUser(TRIP_BOOKING_KEY, state.tripBooking, user);
    }

    function saveStorageForUser(key, value, user) {
        localStorage.setItem(storageKeyForUser(key, user), JSON.stringify(value));
    }

    function setAuthenticatedUser(user) {
        const previousUser = state.user;
        if (String(previousUser?.id || '') === String(user?.id || '')) {
            state.user = user;
            return;
        }

        persistUserStorage(previousUser);
        state.user = user;
        state.cart = readStorage(storageKeyForUser(CART_KEY, user), []);
        state.favorites = readStorage(storageKeyForUser(FAVORITES_KEY, user), []);
        state.recentOrders = readStorage(storageKeyForUser(ORDERS_KEY, user), []);
        state.tripPlans = readStorage(storageKeyForUser(TRIPS_KEY, user), []);
        state.tripBooking = readStorage(storageKeyForUser(TRIP_BOOKING_KEY, user), null);
        state.databaseTrips = [];
        state.tripLoadError = '';
        state.lastOrder = null;
        state.paymentStatusError = '';
    }

    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, (char) => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
        })[char]);
    }

    function money(value) {
        return new Intl.NumberFormat('id-ID', {
            style: 'currency', currency: 'IDR', maximumFractionDigits: 0,
        }).format(Number(value) || 0);
    }

    function localToday() {
        return new Date(Date.now() - new Date().getTimezoneOffset() * 60000).toISOString().slice(0, 10);
    }

    function normalizeRows(response) {
        return (response.items || []).map((row) => ({
            ...(row.data && typeof row.data === 'object' ? row.data : row),
            id: row.id || row.data?.id,
        })).filter((row) => row.id);
    }

    async function getModule(module) {
        const response = await fetch(`${API_BASE}/records/${encodeURIComponent(module)}`, {
            headers: { Accept: 'application/json' },
            cache: 'no-store',
        });
        const body = await response.json().catch(() => ({}));
        if (!response.ok || body.success !== true) {
            throw new Error(body.message || `Katalog ${module} gagal dimuat (HTTP ${response.status}).`);
        }
        return normalizeRows(body);
    }

    async function loadCatalog() {
        state.loading = true;
        state.error = '';
        render();
        try {
            const modules = ['wisata', 'paket-tiket', 'oleh-oleh', 'menu-kuliner', 'pickup-hub', 'paket-anggaran'];
            const results = await Promise.all(modules.map(async (module) => {
                try {
                    return [module, await getModule(module), ''];
                } catch (error) {
                    if (['wisata', 'paket-tiket', 'oleh-oleh'].includes(module)) throw error;
                    return [module, [], error.message];
                }
            }));
            for (const [module, rows, warning] of results) {
                state.catalog[module] = rows;
                if (warning) console.warn(warning);
            }
            syncCartWithCatalog();
            state.loading = false;
            state.error = '';
            banner.hidden = false;
            banner.textContent = 'Katalog terhubung ke database PassGo. Perubahan admin muncul setelah katalog dimuat ulang.';
            render();
        } catch (error) {
            state.loading = false;
            state.error = error.message || 'Katalog tidak dapat dimuat.';
            banner.hidden = false;
            banner.textContent = 'Belum dapat terhubung ke API Laravel. Pastikan backoffice dan MySQL berjalan.';
            render();
        }
    }

    async function refreshAuthSession() {
        const response = await fetch(`${API_BASE}/auth/session`, {
            credentials: 'same-origin',
            headers: { Accept: 'application/json' },
            cache: 'no-store',
        });
        const body = await response.json().catch(() => ({}));
        if (!response.ok || body.success !== true || !body.csrf_token) {
            throw new Error(body.message || `Sesi akun gagal dimuat (HTTP ${response.status}).`);
        }
        state.csrfToken = body.csrf_token;
        setAuthenticatedUser(body.user || null);
        localStorage.removeItem('passgo_frontoffice_user_v1');
        return body;
    }

    async function postWithCsrf(url, payload) {
        for (let attempt = 0; attempt < 2; attempt += 1) {
            await refreshAuthSession();
            const hasPayload = payload !== undefined;
            const response = await fetch(url, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': state.csrfToken,
                    ...(hasPayload ? { 'Content-Type': 'application/json' } : {}),
                },
                ...(hasPayload ? { body: JSON.stringify(payload) } : {}),
            });
            if (response.status !== 419 || attempt === 1) return response;
        }
        throw new Error('Permintaan gagal karena token keamanan tidak dapat diperbarui.');
    }

    async function loadDatabaseTrips() {
        if (!state.user) {
            state.databaseTrips = [];
            state.tripLoadError = '';
            return;
        }

        try {
            const response = await fetch(`${API_BASE}/trips`, {
                credentials: 'same-origin',
                headers: { Accept: 'application/json' },
                cache: 'no-store',
            });
            const body = await response.json().catch(() => ({}));
            if (!response.ok || body.success !== true || !Array.isArray(body.items)) {
                throw new Error(body.message || `Rencana trip gagal dimuat (HTTP ${response.status}).`);
            }
            state.databaseTrips = body.items;
            state.tripLoadError = '';
        } catch (error) {
            state.tripLoadError = error.message || 'Rencana trip gagal dimuat.';
            throw error;
        }
    }

    async function loadAuthSession() {
        await refreshAuthSession();
        if (!state.loading && !state.error) syncCartWithCatalog();
        if (state.user) {
            try {
                await loadDatabaseTrips();
            } catch (error) {
                console.warn(state.tripLoadError);
            }
        }
        render();
    }

    async function submitAuth(form) {
        const formData = new FormData(form);
        const isRegister = form.dataset.form === 'register';
        const payload = isRegister
            ? {
                username: String(formData.get('username') || '').trim(),
                nama_pengguna: String(formData.get('nama_pengguna') || '').trim(),
                password: String(formData.get('password') || ''),
                password_confirmation: String(formData.get('password_confirmation') || ''),
                email: String(formData.get('email') || '').trim(),
                no_telepon: String(formData.get('no_telepon') || '').trim(),
            }
            : {
                username: String(formData.get('username') || '').trim(),
                password: String(formData.get('password') || ''),
            };
        state.loginUsername = payload.username;
        const button = form.querySelector('button[type="submit"]');
        button.disabled = true;
        button.textContent = isRegister ? 'Membuat akun...' : 'Memeriksa akun...';

        try {
            const response = await postWithCsrf(`${API_BASE}/auth/${isRegister ? 'register' : 'login'}`, payload);
            const body = await response.json().catch(() => ({}));
            if (!response.ok || body.success !== true || !body.user) {
                const detail = body.errors ? Object.values(body.errors).flat().join(' ') : body.message;
                throw new Error(detail || `Akun gagal diproses (HTTP ${response.status}).`);
            }
            setAuthenticatedUser(body.user);
            try {
                await loadDatabaseTrips();
            } catch (error) {
                console.warn(state.tripLoadError);
            }
            state.authMode = 'login';
            state.loginError = '';
            state.loginUsername = '';
            localStorage.removeItem('passgo_frontoffice_user_v1');
            const nextView = state.afterLogin || 'profile';
            state.afterLogin = '';
            toast(body.message || (isRegister ? 'Akun berhasil dibuat.' : 'Berhasil masuk.'));
            openView(nextView);
        } catch (error) {
            state.loginError = error.message || 'Akun gagal diproses.';
            render();
        }
    }

    async function logout() {
        try {
            const response = await postWithCsrf(`${API_BASE}/auth/logout`);
            const body = await response.json().catch(() => ({}));
            if (!response.ok || body.success !== true) {
                throw new Error(body.message || `Keluar gagal (HTTP ${response.status}).`);
            }
            setAuthenticatedUser(null);
            state.afterLogin = '';
            state.authMode = 'login';
            state.view = 'profile';
            render();
            toast(body.message || 'Kamu sudah keluar dari akun PassGo.');
        } catch (error) {
            toast(error.message || 'Kamu belum berhasil keluar dari akun.');
        }
    }

    function field(row, ...keys) {
        for (const key of keys) {
            if (row?.[key] !== undefined && row[key] !== null && String(row[key]).trim() !== '') return row[key];
        }
        return '';
    }

    function itemImage(row) {
        const path = String(field(row, 'gambar', 'image') || '').trim();
        if (!path) {
            const name = String(field(row, 'nama')).toLowerCase();
            if (name.includes('telaga')) return '/frontoffice/assets/telaga-sunyi.jpg';
            if (name.includes('hutan pinus')) return '/frontoffice/assets/hutan-pinus.jpg';
            if (name.includes('baturraden') || name.includes('lokawisata')) return '/frontoffice/assets/lokawisata.jpg';
            if (name.includes('getuk')) return '/frontoffice/assets/getuk.jpg';
            if (name.includes('mendoan')) return '/frontoffice/assets/mendoan.jpg';
            if (name.includes('nopia')) return '/frontoffice/assets/nopia.jpg';
            return '';
        }
        if (/^https?:\/\//i.test(path)) return path;
        if (path.startsWith('/')) return path;
        if (path.startsWith('storage/')) return `/${path}`;
        if (path.startsWith('assets/')) return `/frontoffice/${path}`;
        return '';
    }

    function imageMarkup(row, type) {
        const image = itemImage(row);
        const emoji = type === 'product'
            ? (String(field(row, 'kategori')).toLowerCase().includes('tempe') ? '🍢' : String(field(row, 'kategori')).toLowerCase().includes('getuk') ? '🍠' : '🎁')
            : type === 'ticket' ? '🎟️' : '🌲';
        const kind = type === 'product' ? 'is-product' : type === 'ticket' ? 'is-ticket' : '';
        return `<div class="card-art ${kind}">${image ? `<img src="${escapeHtml(image)}" alt="" loading="lazy" onerror="this.remove()">` : ''}<span class="art-emoji" aria-hidden="true">${emoji}</span></div>`;
    }

    function formatLocation(row) {
        return field(row, 'lokasi', 'wilayah', 'area', 'wisata', 'destinasi') || 'Banyumas';
    }

    function formatOpenHours(row) {
        const value = String(field(row, 'jam') || '');
        if (value.includes('-')) return value.replace(/\s+/g, ' ');
        const open = field(row, 'jam_buka', 'openTime');
        const close = field(row, 'jam_tutup', 'closeTime');
        return open && close ? `${open} - ${close}` : value || 'Cek lokasi';
    }

    function productPrice(row) { return Number(field(row, 'harga', 'price')) || 0; }
    function ticketPrice(row) { return Number(field(row, 'harga', 'price')) || 0; }
    function ticketCapacity(row) { return Math.max(1, Number(field(row, 'kapasitas_orang', 'kapasitas')) || 1); }
    function ticketPackageCount(row, people) { return Math.ceil(people / ticketCapacity(row)); }
    function ticketCost(row, people) { return ticketPackageCount(row, people) * ticketPrice(row); }
    function cartKey(item) { return `${item.type}:${item.id}`; }
    function cartCount() { return state.cart.reduce((sum, item) => sum + item.quantity, 0); }
    function cartTotal() { return state.cart.reduce((sum, item) => sum + item.price * item.quantity, 0); }
    function persistCart() {
        saveStorage(CART_KEY, state.cart);
        saveStorage(TRIP_BOOKING_KEY, state.tripBooking);
        document.getElementById('cart-count').textContent = String(cartCount());
    }

    function syncCartWithCatalog() {
        let removed = 0;
        state.cart = state.cart.filter((item) => {
            const rows = item.type === 'paket-tiket'
                ? state.catalog['paket-tiket']
                : item.type === 'oleh-oleh'
                    ? state.catalog['oleh-oleh']
                    : [];
            const row = rows.find((candidate) => String(candidate.id) === String(item.id));
            if (!row) {
                removed += 1;
                return false;
            }
            item.name = String(field(row, 'nama', 'name') || 'Item PassGo');
            item.subtitle = item.type === 'paket-tiket'
                ? String(field(row, 'wisata', 'destinasi') || formatLocation(row))
                : String(field(row, 'mitra', 'kategori') || 'UMKM lokal');
            item.price = item.type === 'paket-tiket' ? ticketPrice(row) : productPrice(row);
            item.stock = Math.max(0, Number(field(row, 'stok', 'stock')) || 0);
            item.peoplePerPackage = item.type === 'paket-tiket'
                ? Math.max(1, Number(field(row, 'kapasitas_orang', 'kapasitas')) || 1)
                : 1;
            item.image = itemImage(row);
            return true;
        });
        persistCart();
        if (removed) toast(`${removed} item lama dihapus karena sudah tidak ada di katalog. Keranjang diperbarui.`);
    }

    function toggleFavorite(type, id) {
        const key = `${type}:${id}`;
        state.favorites = state.favorites.includes(key)
            ? state.favorites.filter((item) => item !== key)
            : [...state.favorites, key];
        saveStorage(FAVORITES_KEY, state.favorites);
        toast(state.favorites.includes(key) ? 'Ditambahkan ke favorit.' : 'Dihapus dari favorit.');
        render();
    }

    function addToCart(type, row, quantity = 1) {
        if (state.tripBooking) {
            toast('Selesaikan atau hapus item booking Trip Bareng sebelum menambah produk lain.');
            return;
        }
        const key = `${type}:${row.id}`;
        const existing = state.cart.find((item) => cartKey(item) === key);
        const tracksStock = type === 'oleh-oleh' || type === 'paket-tiket';
        const stock = tracksStock ? Number(field(row, 'stok', 'stock')) : 20;
        const max = tracksStock && Number.isFinite(stock) ? Math.min(stock, 20) : tracksStock ? 0 : 20;
        if (tracksStock && max === 0) {
            toast('Stok item sedang habis.');
            return;
        }
        if (existing) {
            if (existing.quantity + quantity > max) {
                toast('Jumlah melebihi stok yang tersedia.');
                return;
            }
            existing.quantity += quantity;
        } else {
            state.cart.push({
                type,
                id: String(row.id),
                name: String(field(row, 'nama', 'name') || 'Item PassGo'),
                subtitle: type === 'paket-tiket' ? formatLocation(row) : String(field(row, 'mitra', 'kategori') || 'UMKM lokal'),
                price: type === 'paket-tiket' ? ticketPrice(row) : productPrice(row),
                quantity,
                stock: max,
                peoplePerPackage: type === 'paket-tiket' ? Math.max(1, Number(field(row, 'kapasitas_orang', 'kapasitas')) || 1) : 1,
                image: itemImage(row),
            });
        }
        persistCart();
        toast('Ditambahkan ke keranjang.');
    }

    function card(row, type) {
        const product = type === 'product';
        const ticket = type === 'ticket';
        const price = product ? productPrice(row) : ticket ? ticketPrice(row) : Number(field(row, 'harga', 'price')) || 0;
        const title = field(row, 'nama', 'name') || 'PassGo';
        const subtitle = product ? field(row, 'mitra', 'kategori') || 'UMKM lokal' : ticket ? field(row, 'wisata', 'destinasi') || formatLocation(row) : formatLocation(row);
        const badge = product ? field(row, 'label') : field(row, 'tag', 'badge');
        const stock = Number(field(row, 'stok', 'stock'));
        const available = !(product || ticket) || !Number.isFinite(stock) || stock > 0;
        const rating = Number(field(row, 'rating'));
        const favKey = `${product ? 'oleh-oleh' : 'wisata'}:${row.id}`;
        const favorite = state.favorites.includes(favKey);
        const action = product
            ? `<button class="btn btn-secondary btn-small" type="button" data-action="add-product" data-id="${escapeHtml(row.id)}" ${available ? '' : 'disabled'}>+ Keranjang</button>`
            : ticket
                ? `<button class="btn btn-secondary btn-small" type="button" data-action="add-ticket-package" data-id="${escapeHtml(row.id)}" ${available ? '' : 'disabled'}>+ Keranjang</button>`
            : `<button class="btn btn-secondary btn-small" type="button" data-action="open-destination" data-id="${escapeHtml(row.id)}">${ticket ? 'Pilih tiket' : 'Lihat detail'}</button>`;
        return `<article class="catalog-card">
            ${imageMarkup(row, type)}
            <div class="card-body">
                <div class="card-topline"><h3>${escapeHtml(title)}</h3>${rating ? `<span class="card-rating">★ ${escapeHtml(rating)}</span>` : ''}</div>
                <p class="card-subtitle">${escapeHtml(subtitle)}</p>
                <div class="card-meta">
                    ${badge ? `<span class="meta-pill">${escapeHtml(badge)}</span>` : ''}
                    ${product || ticket ? `<span class="meta-pill">${available ? `Stok ${escapeHtml(stock)}` : 'Habis'}</span>${ticket ? `<span class="meta-pill">${Math.max(1, Number(field(row, 'kapasitas_orang', 'kapasitas')) || 1)} orang per paket</span>` : ''}` : `<span class="meta-pill">◷ ${escapeHtml(formatOpenHours(row))}</span>`}
                </div>
                <div class="card-footer">
                    <span class="price">${money(price)}<small>${product ? ' / item' : ' / paket'}</small></span>
                    <div class="card-footer-actions">${!ticket && !product ? `<button class="favorite-button ${favorite ? 'is-favorite' : ''}" type="button" data-action="favorite" data-type="wisata" data-id="${escapeHtml(row.id)}" aria-label="${favorite ? 'Hapus favorit' : 'Simpan favorit'}">${favorite ? '♥' : '♡'}</button>` : ''}${action}</div>
                </div>
            </div>
        </article>`;
    }

    function sectionHead(kicker, title, caption, action = '') {
        return `<div class="section-head"><div><div class="section-kicker">${escapeHtml(kicker)}</div><h2>${escapeHtml(title)}</h2>${caption ? `<p>${escapeHtml(caption)}</p>` : ''}</div>${action}</div>`;
    }

    function emptyState(icon, title, text = '') {
        return `<div class="empty-state"><span aria-hidden="true" style="font-size:28px">${icon}</span><strong>${escapeHtml(title)}</strong>${text ? `<span>${escapeHtml(text)}</span>` : ''}</div>`;
    }

    function errorState() {
        return `<div class="error-state"><strong>Katalog belum tersedia</strong><span>${escapeHtml(state.error)}</span><div style="margin-top:14px"><button class="btn btn-secondary btn-small" data-action="refresh" type="button">Coba lagi</button></div></div>`;
    }

    function renderHome() {
        const destinations = [...state.catalog.wisata].slice(0, 3);
        const products = [...state.catalog['oleh-oleh']].slice(0, 4);
        const featured = products.find((item) => /best/i.test(String(field(item, 'label', 'best_seller')))) || products[0];
        return `<div class="page">
            <section class="hero">
                <div class="hero-content">
                    <span class="eyebrow">🌿 WISATA BERKELANJUTAN BANYUMAS</span>
                    <h1>Jelajah Banyumas, lebih mudah & hemat.</h1>
                    <p>Temukan destinasi alam, pesan tiket, dan bawa pulang produk UMKM lokal dalam satu perjalanan.</p>
                    <form class="hero-search" data-form="search">
                        <span aria-hidden="true">⌕</span>
                        <input name="query" value="${escapeHtml(state.query)}" placeholder="Cari destinasi atau oleh-oleh..." aria-label="Cari katalog">
                        <button type="submit">Cari</button>
                    </form>
                    <div class="hero-actions"><button class="btn btn-primary" type="button" data-view="destinations">Jelajahi wisata <span>→</span></button><button class="btn btn-light" type="button" data-view="budget">Rencanakan budget</button></div>
                </div>
                <div class="hero-stats"><div><strong>${state.catalog.wisata.length}</strong><span>Destinasi aktif</span></div><div><strong>${state.catalog['oleh-oleh'].length}</strong><span>Produk lokal</span></div><div><strong>100%</strong><span>Jelajah lokal</span></div></div>
            </section>
            <div class="quick-grid">
                <button class="quick-card" data-view="budget"><span class="quick-icon">💰</span><span><strong>Smart Budget</strong><small>Atur liburan sesuai dana</small></span></button>
                <button class="quick-card" data-view="trips"><span class="quick-icon">🧾</span><span><strong>Trip Bareng</strong><small>Rencanakan bersama teman</small></span></button>
                <button class="quick-card" data-view="tickets"><span class="quick-icon">🎟️</span><span><strong>Paket Tiket</strong><small>Pilih tiket wisata</small></span></button>
                <button class="quick-card" data-view="souvenirs"><span class="quick-icon">🎁</span><span><strong>Oleh-Oleh UMKM</strong><small>Dukung produk lokal</small></span></button>
                <button class="quick-card" data-view="cart"><span class="quick-icon">📦</span><span><strong>Pickup Hub</strong><small>Untuk pengambilan oleh-oleh</small></span></button>
            </div>
            ${sectionHead('PILIHAN UNTUKMU', 'Destinasi populer', 'Jelajahi alam Banyumas dan pilih tiket yang sesuai.', '<button class="text-button" data-view="destinations">Lihat semua →</button>')}
            ${destinations.length ? `<div class="card-grid">${destinations.map((item) => card(item, 'destination')).join('')}</div>` : state.error ? errorState() : emptyState('🌲', 'Belum ada destinasi aktif', 'Coba muat ulang atau hubungi admin PassGo.')}
            <div class="feature-band">
                <section class="feature-card"><span class="eyebrow">RENCANA TANPA RIBET</span><h3>Liburan pas dengan budget-mu.</h3><p>Atur dana, jumlah orang, dan durasi. PassGo bantu merangkum estimasi perjalanan.</p><button class="btn btn-primary" data-view="budget">Hitung rencana →</button><span class="feature-symbol" aria-hidden="true">◉</span></section>
                <section class="feature-card sun"><span class="section-kicker">DARI UMKM BANYUMAS</span><h3>${escapeHtml(featured ? field(featured, 'nama') : 'Belanja produk lokal')}</h3><p>${escapeHtml(featured ? field(featured, 'info') || 'Temukan pilihan oleh-oleh khas Banyumas.' : 'Temukan pilihan oleh-oleh dan dukung mitra lokal.')}</p><button class="btn btn-secondary" data-view="souvenirs">Lihat oleh-oleh</button><span class="feature-symbol" aria-hidden="true">✿</span></section>
            </div>
            ${sectionHead('DARI MITRA LOKAL', 'Oleh-oleh pilihan', 'Produk aktif dari katalog backoffice.', '<button class="text-button" data-view="souvenirs">Belanja semua →</button>')}
            ${products.length ? `<div class="card-grid product-grid">${products.map((item) => card(item, 'product')).join('')}</div>` : state.error ? errorState() : emptyState('🎁', 'Belum ada produk aktif')}
        </div>`;
    }

    function filteredProducts() {
        const query = state.query.trim().toLowerCase();
        return state.catalog['oleh-oleh'].filter((item) => {
            const matchesQuery = !query || [field(item, 'nama'), field(item, 'mitra'), field(item, 'kategori'), field(item, 'info')]
                .some((value) => String(value).toLowerCase().includes(query));
            const matchesCategory = state.category === 'Semua' || field(item, 'kategori') === state.category;
            return matchesQuery && matchesCategory;
        });
    }

    function renderCatalog(kind) {
        const products = kind === 'souvenirs';
        const rows = products
            ? filteredProducts()
            : state.catalog.wisata.filter((item) => !state.query || [field(item, 'nama'), formatLocation(item), field(item, 'tag')]
                .some((value) => String(value).toLowerCase().includes(state.query.toLowerCase())));
        const categories = ['Semua', ...new Set(state.catalog['oleh-oleh'].map((item) => field(item, 'kategori')).filter(Boolean))];
        const filters = products
            ? `<div class="filter-row">${categories.map((category) => `<button class="filter-chip ${state.category === category ? 'is-active' : ''}" data-action="category" data-category="${escapeHtml(category)}">${escapeHtml(category)}</button>`).join('')}</div>`
            : `<button class="btn btn-outline btn-small" data-action="refresh">↻ Muat ulang katalog</button>`;
        return `<div class="page">
            <div class="section-kicker">${products ? 'DUKUNG UMKM LOKAL' : 'TEMUKAN PETUALANGANMU'}</div>
            <h1 class="page-title">${products ? 'Oleh-Oleh Banyumas' : 'Destinasi Wisata'}</h1>
            <p class="page-intro">${products ? 'Produk dan stok mengikuti data yang dikelola di dashboard admin.' : 'Pilih destinasi, lihat detail, lalu tambahkan paket tiket ke keranjang.'}</p>
            <div class="catalog-toolbar">
                <label class="search-field"><span aria-hidden="true">⌕</span><input id="catalog-search" value="${escapeHtml(state.query)}" placeholder="${products ? 'Cari mendoan, getuk...' : 'Cari nama atau lokasi...'}" aria-label="Cari katalog"></label>
                ${filters}
            </div>
            ${rows.length ? `<div class="card-grid ${products ? 'product-grid' : ''}">${rows.map((item) => card(item, products ? 'product' : 'destination')).join('')}</div>` : state.error ? errorState() : emptyState(products ? '🎁' : '🌲', 'Tidak ada yang cocok', 'Ubah kata pencarian atau filter kategori.')}
        </div>`;
    }

    function renderTickets() {
        const query = state.query.trim().toLowerCase();
        const tickets = state.catalog['paket-tiket'].filter((item) => (
            !query || [field(item, 'nama'), field(item, 'wisata'), field(item, 'mitra')]
                .some((value) => String(value).toLowerCase().includes(query))
        ));
        return `<div class="page">
            <div class="section-kicker">TIKET WISATA PASSGO</div>
            <h1 class="page-title">Paket Tiket</h1>
            <p class="page-intro">Paket dan stok mengikuti data yang dikelola di dashboard admin.</p>
            <div class="catalog-toolbar">
                <label class="search-field"><span aria-hidden="true">⌕</span><input id="catalog-search" value="${escapeHtml(state.query)}" placeholder="Cari paket atau destinasi..." aria-label="Cari paket tiket"></label>
                <button class="btn btn-outline btn-small" data-action="refresh">↻ Muat ulang katalog</button>
            </div>
            ${tickets.length ? `<div class="card-grid">${tickets.map((item) => card(item, 'ticket')).join('')}</div>` : state.error ? errorState() : emptyState('🎟️', 'Belum ada paket tiket aktif', 'Admin dapat menambahkan paket tiket dari dashboard.') }
        </div>`;
    }

    function renderDestinationDetail() {
        const destination = state.catalog.wisata.find((item) => String(item.id) === String(state.detailId));
        if (!destination) return `<div class="page">${emptyState('🌲', 'Destinasi tidak ditemukan', 'Katalog mungkin berubah; muat ulang untuk mendapatkan data terbaru.')}<button class="btn btn-outline" data-view="destinations">Kembali</button></div>`;
        const placeName = String(field(destination, 'nama'));
        const packages = state.catalog['paket-tiket'].filter((item) => {
            const target = String(field(item, 'wisata', 'destinasi')).trim().toLowerCase();
            return target === placeName.trim().toLowerCase() || String(field(item, 'destinasi_id')) === String(destination.id);
        });
        const rating = field(destination, 'rating');
        const favorite = state.favorites.includes(`wisata:${destination.id}`);
        const detailImage = itemImage(destination);
        return `<div class="page">
            <button class="text-button" data-view="destinations">← Kembali ke destinasi</button>
            <section class="detail-hero">${detailImage ? `<img class="detail-hero-image" src="${escapeHtml(detailImage)}" alt="${escapeHtml(placeName)}" onerror="this.remove()">` : ''}<div><span class="eyebrow">📍 ${escapeHtml(formatLocation(destination))}</span><h1>${escapeHtml(placeName)}</h1><p>${escapeHtml(field(destination, 'tag') || 'Destinasi PassGo')}</p></div></section>
            <div class="detail-content">
                <section class="panel">
                    <div class="section-kicker">TENTANG DESTINASI</div><h2>${escapeHtml(placeName)}</h2>
                    <p class="page-intro">${escapeHtml(field(destination, 'deskripsi') || 'Informasi destinasi belum ditambahkan oleh admin.')}</p>
                    <div class="info-grid">
                        <div class="info-tile"><span>Jam operasional</span><strong>${escapeHtml(formatOpenHours(destination))}</strong></div>
                        <div class="info-tile"><span>Rating</span><strong>${rating ? `★ ${escapeHtml(rating)} / 5` : 'Belum dinilai'}</strong></div>
                        <div class="info-tile"><span>Harga mulai</span><strong>${money(field(destination, 'harga'))}</strong></div>
                    </div>
                    <p class="card-subtitle">📍 ${escapeHtml(formatLocation(destination))}</p>
                    <button class="btn btn-outline btn-small" data-action="favorite" data-type="wisata" data-id="${escapeHtml(destination.id)}">${favorite ? '♥ Tersimpan' : '♡ Simpan favorit'}</button>
                </section>
                <aside class="panel">
                    <div class="section-kicker">PILIHAN TIKET</div><h2>Paket tiket aktif</h2>
                    ${packages.length ? packages.map((item, index) => `<label class="ticket-option">
                        <input type="radio" name="ticket-option" value="${escapeHtml(item.id)}" ${index === 0 ? 'checked' : ''}>
                        <span class="ticket-copy"><strong>${escapeHtml(field(item, 'nama') || 'Paket tiket')}</strong><small>${Math.max(1, Number(field(item, 'kapasitas_orang', 'kapasitas')) || 1)} orang per paket · ${escapeHtml(field(item, 'deskripsi') || 'Tiket wisata PassGo')}</small></span>
                        <b class="price">${money(ticketPrice(item))}</b>
                    </label>`).join('') + `<div class="card-footer" style="margin-top:16px"><label class="qty-control"><button type="button" data-action="detail-qty" data-change="-1">−</button><span id="detail-qty">1</span><button type="button" data-action="detail-qty" data-change="1">+</button></label><button class="btn btn-secondary" data-action="add-ticket" data-destination="${escapeHtml(destination.id)}">Tambah tiket</button></div>`
                    : emptyState('🎟️', 'Belum ada paket aktif', 'Admin dapat menambahkan paket tiket dari backoffice.')}
                </aside>
            </div>
        </div>`;
    }

    function renderCart() {
        const rows = state.cart.map((item) => `<article class="cart-row">
            <div class="cart-art">${item.type === 'paket-tiket' ? '🎟️' : '🎁'}</div>
            <div class="cart-copy"><strong>${escapeHtml(item.name)}</strong><small>${escapeHtml(item.subtitle)} · ${item.type === 'paket-tiket' ? 'Tiket' : 'Produk UMKM'}</small>${item.type === 'paket-tiket' ? `<small>${item.peoplePerPackage} orang per paket · ${item.quantity * item.peoplePerPackage} orang total</small>` : ''}<b class="price">${money(item.price)}</b>${item.quantity > item.stock ? `<small class="login-error">Stok tersisa ${item.stock}; kurangi jumlah paket.</small>` : ''}</div>
            <div class="cart-actions"><div class="qty-control"><button data-action="cart-qty" data-key="${escapeHtml(cartKey(item))}" data-change="-1" aria-label="Kurangi">−</button><span>${item.quantity}</span><button data-action="cart-qty" data-key="${escapeHtml(cartKey(item))}" data-change="1" aria-label="Tambah" ${item.quantity >= item.stock ? 'disabled' : ''}>+</button></div><button class="remove-button" data-action="remove-cart" data-key="${escapeHtml(cartKey(item))}">Hapus</button></div>
        </article>`).join('');
        const hasTickets = state.cart.some((item) => item.type === 'paket-tiket');
        const hasSouvenirs = state.cart.some((item) => item.type === 'oleh-oleh');
        const stockError = state.cart.some((item) => item.quantity > item.stock);
        return `<div class="page">
            <div class="section-kicker">RINGKASAN BELANJA</div><h1 class="page-title">Keranjang</h1><p class="page-intro">Isi keranjang tersimpan di browser ini sampai pesanan dibuat.</p>
            ${state.cart.length ? `<div class="cart-layout"><div class="cart-list">${rows}<button class="text-button" data-view="souvenirs">← Lanjut belanja</button></div>
                <aside class="panel"><div class="section-kicker">TOTAL PESANAN</div><h2>Ringkasan</h2><div class="summary-line"><span>${cartCount()} paket/item</span><span>${money(cartTotal())}</span></div><div class="summary-line"><span>Biaya layanan</span><span>Rp0</span></div><div class="summary-line total"><span>Total</span><span>${money(cartTotal())}</span></div>${state.tripBooking ? `<p class="notice">Booking Trip Bareng: <b>${escapeHtml(state.tripBooking.name)}</b> · tanggal kunjungan ${escapeHtml(state.tripBooking.date)}.</p>` : ''}${hasTickets ? '<p class="card-subtitle">Jumlah orang per paket ditentukan admin; pelanggan memilih banyaknya paket.</p>' : ''}${hasSouvenirs && !hasTickets ? '<p class="card-subtitle">Produk oleh-oleh memerlukan pilihan titik pickup saat checkout.</p>' : ''}<p class="notice">Setelah pesanan dicatat, QRIS dan nominal pembayaran akan ditampilkan. Status tetap <b>Menunggu Pembayaran</b> sampai admin memverifikasi.</p>${stockError ? '<p class="login-error" role="alert">Jumlah salah satu item melebihi stok terbaru.</p>' : ''}<button class="btn btn-secondary" style="width:100%;margin-top:12px" data-view="checkout" ${stockError ? 'disabled' : ''}>Lanjut ke data pemesan →</button></aside>
            </div>` : `<div class="panel">${emptyState('🛒', 'Keranjangmu masih kosong', 'Pilih destinasi atau oleh-oleh khas Banyumas untuk memulai.') }<div class="hero-actions"><button class="btn btn-secondary" data-view="destinations">Cari tiket</button><button class="btn btn-outline" data-view="souvenirs">Belanja oleh-oleh</button></div></div>`}
        </div>`;
    }

    function renderCheckout() {
        if (!state.cart.length) return `<div class="page">${emptyState('🛒', 'Keranjangmu kosong', 'Tambahkan tiket atau produk sebelum checkout.')}<button class="btn btn-secondary" data-view="destinations">Pilih item</button></div>`;
        const hubs = state.catalog['pickup-hub'];
        const hasTickets = state.cart.some((item) => item.type === 'paket-tiket');
        const hasSouvenirs = state.cart.some((item) => item.type === 'oleh-oleh');
        const stockError = state.cart.some((item) => item.quantity > item.stock);
        const visitDateField = hasTickets
            ? state.tripBooking
                ? `<div class="field full"><label>Tanggal kunjungan</label><input type="date" value="${escapeHtml(state.tripBooking.date)}" disabled><input type="hidden" name="tanggal_kunjungan" value="${escapeHtml(state.tripBooking.date)}"><small class="card-subtitle">Mengikuti tanggal mulai Trip Bareng dan tidak dapat diubah di checkout.</small></div>`
                : `<div class="field full"><label for="checkout-visit-date">Tanggal kunjungan *</label><input id="checkout-visit-date" name="tanggal_kunjungan" type="date" min="${localToday()}" required></div>`
            : '';
        const pickupField = hasSouvenirs
            ? `<div class="field full"><label for="checkout-hub">Titik pengambilan oleh-oleh *</label><select id="checkout-hub" name="pickup_hub" required><option value="">Pilih titik pickup</option>${hubs.map((hub) => `<option value="${escapeHtml(hub.id)}">${escapeHtml(field(hub, 'nama'))} · ${escapeHtml(field(hub, 'lokasi'))}</option>`).join('')}</select></div>`
            : '';
        return `<div class="page">
            <button class="text-button" data-view="cart">← Kembali ke keranjang</button>
            <div class="section-kicker">LANGKAH TERAKHIR</div><h1 class="page-title">Data pemesan</h1><p class="page-intro">Data kontak digunakan admin untuk konfirmasi pesanan. Pembayaran tidak diproses melalui web ini.</p>
            <div class="cart-layout">
                <form class="panel" data-form="checkout">
                    <h2>Informasi kontak</h2>
                    <div class="form-grid">
                        <div class="field"><label for="checkout-name">Nama lengkap *</label><input id="checkout-name" name="nama" value="${escapeHtml(state.user?.name || '')}" maxlength="120" required autocomplete="name"></div>
                        <div class="field"><label for="checkout-phone">Nomor WhatsApp *</label><input id="checkout-phone" name="telepon" value="${escapeHtml(state.user?.phone || '')}" maxlength="30" required inputmode="tel" autocomplete="tel" placeholder="08xxxxxxxxxx"></div>
                        <div class="field full"><label for="checkout-email">Email (opsional)</label><input id="checkout-email" name="email" type="email" value="${escapeHtml(state.user?.email || '')}" maxlength="190" autocomplete="email"></div>
                        ${visitDateField}
                        ${pickupField}
                    </div>
                    <p class="notice" style="margin-top:14px">Dengan menekan tombol pesan, tanggal kunjungan tiket dan item disimpan ke database dashboard admin. Titik pickup hanya diperlukan untuk oleh-oleh. Pembayaran diperiksa manual oleh admin.</p>
                    <button class="btn btn-secondary" style="width:100%;margin-top:14px" type="submit" ${stockError ? 'disabled' : ''}>Buat pesanan · ${money(cartTotal())}</button>
                </form>
                <aside class="panel"><div class="section-kicker">ITEM PILIHAN</div><h2>Pesananmu</h2>${state.cart.map((item) => `<div class="summary-line"><span>${escapeHtml(item.name)} × ${item.quantity}${item.type === 'paket-tiket' ? `<small class="card-subtitle">${item.peoplePerPackage} orang/paket · ${item.quantity * item.peoplePerPackage} orang</small>` : ''}</span><strong>${money(item.price * item.quantity)}</strong></div>`).join('')}<div class="summary-line total"><span>Total</span><span>${money(cartTotal())}</span></div></aside>
            </div>
        </div>`;
    }

    function cheapest(rows, priceGetter) {
        return [...rows].filter((row) => priceGetter(row) > 0).sort((a, b) => priceGetter(a) - priceGetter(b))[0] || null;
    }

    function renderBudgetPackage(packageRow) {
        const stopsByDay = new Map();
        for (const stop of packageRow.rute || []) {
            const day = Number(stop.hari_ke) || 1;
            const stops = stopsByDay.get(day) || [];
            stops.push(stop);
            stopsByDay.set(day, stops);
        }
        const route = [...stopsByDay.entries()]
            .sort(([dayA], [dayB]) => dayA - dayB)
            .map(([day, stops]) => `<li><strong>Hari ${day}:</strong> ${stops.map((stop) => escapeHtml(stop.nama)).join(', ')}</li>`)
            .join('');
        const selected = String(packageRow.id) === String(state.selectedBudgetPackageId);
        return `<article class="budget-package-card ${selected ? 'is-selected' : ''}">
            <div class="budget-package-heading"><div><span class="budget-plan-status">${escapeHtml(packageRow.durasi_hari)} hari</span><h3>${escapeHtml(packageRow.nama)}</h3></div><span class="budget-package-price">${money(packageRow.anggaran_min)}–${money(packageRow.anggaran_maks)}</span></div>
            ${packageRow.deskripsi ? `<p>${escapeHtml(packageRow.deskripsi)}</p>` : ''}
            ${route ? `<ol class="budget-package-route">${route}</ol>` : `<p class="card-subtitle">Rute lokasi belum disusun admin.</p>`}
            <div class="hero-actions">
                <button class="btn ${selected ? 'btn-primary' : 'btn-outline'} btn-small" type="button" data-action="select-budget-package" data-id="${escapeHtml(packageRow.id)}">${selected ? 'Paket dipilih' : 'Pakai paket ini'}</button>
                ${selected ? '<button class="btn btn-secondary btn-small" type="button" data-action="new-trip">Rencanakan Trip Bareng</button>' : ''}
            </div>
        </article>`;
    }

    function runBudget() {
        const budget = Math.max(0, Number(state.budget) || 0);
        const people = Math.max(1, Math.min(20, Number(state.people) || 1));
        const duration = Math.max(1, Math.min(365, Number(state.duration) || 1));
        const meal = cheapest(state.catalog['menu-kuliner'], productPrice);
        const souvenir = cheapest(state.catalog['oleh-oleh'].filter((item) => Number(field(item, 'stok')) > 0), productPrice);
        const styleKeywords = {
            'Alam & relaksasi': ['alam', 'hutan', 'telaga', 'nature', 'wellness', 'relaks'],
            Petualangan: ['petualangan', 'wahana', 'adventure', 'trail', 'hutan'],
            'Edukasi & kuliner': ['edukasi', 'kuliner', 'budaya', 'keluarga', 'lokawisata'],
        };
        const keywords = styleKeywords[state.travelStyle] || [];
        const selectedPackage = state.catalog['paket-anggaran'].find((item) => String(item.id) === String(state.selectedBudgetPackageId));
        const routeLocationIds = new Set((selectedPackage?.rute || []).map((stop) => String(stop.id_lokasi)));
        const destinations = routeLocationIds.size
            ? state.catalog.wisata.filter((destination) => routeLocationIds.has(String(destination.id)))
            : state.catalog.wisata;
        const options = destinations.map((destination) => {
            const matchingTickets = state.catalog['paket-tiket'].filter((item) => (
                String(field(item, 'destinasi_id')) === String(destination.id)
                && Number(field(item, 'stok')) > 0
            ));
            const ticket = [...matchingTickets].sort((a, b) => ticketCost(a, people) - ticketCost(b, people))[0] || null;
            const ticketPackages = ticket ? ticketPackageCount(ticket, people) : 0;
            const visitCost = ticket ? ticketCost(ticket, people) : (Number(field(destination, 'harga')) || 0) * people;
            const mealCost = meal ? productPrice(meal) * people * duration : 0;
            const souvenirCost = souvenir ? productPrice(souvenir) : 0;
            const searchable = [
                field(destination, 'nama'),
                field(destination, 'tag'),
                field(destination, 'deskripsi'),
                field(destination, 'kategori'),
            ].join(' ').toLowerCase();
            const preferenceScore = keywords.reduce((score, keyword) => score + (searchable.includes(keyword) ? 1 : 0), 0);
            return {
                destination, ticket, ticketPackages, visitCost, meal, mealCost, souvenir, souvenirCost,
                total: visitCost + mealCost + souvenirCost, preferenceScore,
            };
        }).filter((plan) => plan.visitCost > 0);
        state.budgetResult = options
            .map((plan) => ({ ...plan, budget, people, duration, withinBudget: plan.total <= budget }))
            .sort((a, b) => Number(b.withinBudget) - Number(a.withinBudget)
                || b.preferenceScore - a.preferenceScore
                || a.total - b.total
                || Number(field(b.destination, 'rating')) - Number(field(a.destination, 'rating')));
        state.budgetCalculated = true;
        render();
    }

    function renderBudget() {
        const styleOptions = ['Alam & relaksasi', 'Petualangan', 'Edukasi & kuliner'];
        const packages = state.catalog['paket-anggaran'];
        const maxBudget = Math.max(5000000, ...packages.map((item) => Number(item.anggaran_maks) || 0));
        const durationOptions = [...new Set([1, 2, 3, state.duration, ...packages.map((item) => Number(item.durasi_hari) || 1)])]
            .filter((duration) => duration > 0 && duration <= 365)
            .sort((a, b) => a - b);
        return `<div class="page">
            <div class="section-kicker">RENCANA CERDAS</div><h1 class="page-title">Smart Budget Planner</h1><p class="page-intro">Paket anggaran adalah template rencana, bukan barang yang langsung dibayar. Pilih paket dan rutenya, hitung estimasi, lalu masukkan tiket ke keranjang untuk checkout. Jika ingin menyimpan rencana perjalanan, pilih “Rencanakan Trip Bareng”.</p>
            <section class="panel budget-package-section">
                <div class="section-kicker">PAKET DARI DATABASE</div><h2>Pilih paket anggaran dan rute</h2>
                ${packages.length ? `<div class="budget-package-grid">${packages.map(renderBudgetPackage).join('')}</div>` : emptyState('🧭', 'Belum ada paket anggaran', 'Admin dapat menambahkan paket dan rutenya dari Backoffice.')}
            </section>
            <div class="budget-layout">
                <section class="panel">
                    <h2>Atur perjalanan</h2>
                    <label class="field" for="budget-range"><span class="section-kicker">TOTAL ANGGARAN</span><span class="budget-number" id="budget-label">${money(state.budget)}</span><input id="budget-range" class="budget-slider" type="range" min="100000" max="${maxBudget}" step="50000" value="${state.budget}"></label>
                    <div class="form-grid" style="margin-top:18px">
                        <div class="field"><label for="budget-people">Jumlah orang</label><input id="budget-people" type="number" min="1" max="20" value="${state.people}"></div>
                        <div class="field"><label for="budget-duration">Durasi</label><select id="budget-duration">${durationOptions.map((duration) => `<option value="${duration}" ${state.duration === duration ? 'selected' : ''}>${duration} hari</option>`).join('')}</select></div>
                        <div class="field full"><label for="budget-style">Gaya perjalanan</label><select id="budget-style">${styleOptions.map((option) => `<option ${state.travelStyle === option ? 'selected' : ''}>${option}</option>`).join('')}</select></div>
                    </div>
                    <button class="btn btn-secondary" style="width:100%;margin-top:16px" data-action="calc-budget">✨ Buat rekomendasi</button>
                    <p class="card-subtitle" style="margin-top:12px">Yang sesuai anggaran ditampilkan lebih dulu. Gaya perjalanan membantu mengurutkan pilihan, bukan menghilangkan destinasi lain.</p>
                </section>
                <section class="panel">
                    <div class="section-kicker">REKOMENDASI PASSGO</div><h2>Rencana perjalanan</h2>
                    ${state.budgetResult.length ? `<div class="budget-recommendations">${state.budgetResult.map((plan) => {
                        const image = itemImage(plan.destination);
                        const percentage = Math.min(100, Math.round(plan.total / Math.max(1, plan.budget) * 100));
                        return `<article class="budget-plan ${plan.withinBudget ? 'is-affordable' : 'is-over-budget'}">
                            <div class="budget-plan-heading">
                                <div class="budget-plan-image">${image ? `<img src="${escapeHtml(image)}" alt="" loading="lazy" onerror="this.remove()">` : '<span aria-hidden="true">🌲</span>'}</div>
                                <div class="budget-plan-title"><span class="budget-plan-status">${plan.withinBudget ? 'Sesuai anggaran' : 'Melebihi anggaran'}</span><h3>${escapeHtml(field(plan.destination, 'nama'))}</h3><small>${escapeHtml(formatLocation(plan.destination))} · ${plan.people} orang · ${plan.duration} hari</small></div>
                                <button class="btn btn-outline btn-small" data-action="open-destination" data-id="${escapeHtml(plan.destination.id)}">Detail</button>
                            </div>
                            <div class="budget-breakdown">
                                <div class="summary-line"><span>🎟️ Tiket · ${plan.people} orang</span><strong>${money(plan.visitCost)}</strong></div>
                                ${plan.meal ? `<div class="summary-line"><span>🍲 Kuliner · ${plan.people} orang × ${plan.duration} hari</span><strong>${money(plan.mealCost)}</strong></div>` : `<div class="summary-line"><span>🍲 Kuliner</span><strong>Belum ada katalog aktif</strong></div>`}
                                ${plan.souvenir ? `<div class="summary-line"><span>🎁 Oleh-oleh · 1 produk</span><strong>${money(plan.souvenirCost)}</strong></div>` : ''}
                                <div class="budget-bar"><span style="width:${percentage}%"></span></div>
                                <div class="summary-line total"><span>Estimasi total</span><span>${money(plan.total)}</span></div>
                                <p class="card-subtitle">${plan.withinBudget ? `Sisa anggaran ${money(plan.budget - plan.total)}.` : `Perlu tambahan ${money(plan.total - plan.budget)}.`}</p>
                                <button class="btn btn-secondary" data-action="add-plan-items" data-destination="${escapeHtml(plan.destination.id)}" data-ticket-id="${escapeHtml(plan.ticket?.id || '')}" data-quantity="${plan.ticketPackages}">Pilih ${plan.ticketPackages} paket untuk ${plan.people} orang</button>
                            </div>
                        </article>`;
                    }).join('')}</div>` : state.budgetCalculated
                        ? `<div class="empty-state"><span style="font-size:28px">🧭</span><strong>Belum ada destinasi yang bisa dihitung</strong><span>Pastikan katalog destinasi dan harga tiket sudah diaktifkan dari dashboard admin.</span></div>`
                        : `<div class="empty-state"><span style="font-size:28px">🧭</span><strong>Mulai dari anggaranmu</strong><span>Atur dana dan jumlah orang, lalu bandingkan semua destinasi yang tersedia.</span></div>`}
                </section>
            </div>
        </div>`;
    }

    function tripBookingUnavailableStops(trip) {
        const stops = [...new Map((trip.rute || []).map((stop) => [String(stop.id_lokasi), stop])).values()];
        return stops
            .filter((stop) => !state.catalog['paket-tiket'].some((item) => (
                String(field(item, 'destinasi_id')) === String(stop.id_lokasi)
                && Number(field(item, 'stok')) > 0
            )))
            .map((stop) => String(stop.nama));
    }

    function renderTrips() {
        const tripLoadError = state.tripLoadError
            ? `<p class="notice" role="alert">Rencana trip tidak dapat dimuat: ${escapeHtml(state.tripLoadError)}</p>`
            : '';
        const databaseTrips = state.databaseTrips.length
            ? sectionHead('RENCANA TERSIMPAN', 'Trip yang baru dibuat', 'Booking mengikuti rute dan tanggal trip. Status menjadi Lunas setelah pembayaran diverifikasi admin.') + state.databaseTrips.map((trip) => {
                const status = trip.status_pemesanan || 'Belum dipesan';
                const canRetry = ['Belum dipesan', 'Dibatalkan', 'Kedaluwarsa'].includes(status);
                const route = (trip.rute || []).map((stop) => `${stop.nama} (Hari ${stop.hari_ke})`).join(' · ');
                const unavailableStops = tripBookingUnavailableStops(trip);
                const bookingUnavailable = unavailableStops.length
                    ? `<small class="card-subtitle" role="status">Tiket ${escapeHtml(unavailableStops.join(', '))} belum tersedia atau stoknya habis. Minta admin menambah stok, lalu muat ulang katalog.</small>`
                    : '';
                return `<div class="trip-card"><span class="trip-icon">🧳</span><span style="flex:1"><strong>${escapeHtml(trip.nama)}</strong><small class="card-subtitle">${escapeHtml(trip.paket || 'Tanpa paket anggaran')} · ${escapeHtml(trip.tanggal_mulai)} – ${escapeHtml(trip.tanggal_selesai)} · ${money(trip.total_anggaran)}</small><small class="card-subtitle">Rute: ${escapeHtml(route || 'Belum ada rute')}</small>${trip.kode_pesanan ? `<small class="card-subtitle">Pesanan ${escapeHtml(trip.kode_pesanan)}</small>` : ''}${bookingUnavailable}</span><span class="status-pill">${escapeHtml(status)}</span>${canRetry ? `<button class="btn btn-secondary btn-small" type="button" data-action="book-trip" data-id="${escapeHtml(trip.id)}" ${route && !unavailableStops.length ? '' : 'disabled'}>Booking sekarang</button>` : ''}</div>`;
            }).join('')
            : '';
        const localTrips = state.tripPlans.length
            ? sectionHead('TERSIMPAN DI BROWSER', 'Rencana lokal lama', 'Rencana ini hanya tersimpan di browser.') + state.tripPlans.map((trip, index) => `<div class="trip-card"><span class="trip-icon">🧳</span><span style="flex:1"><strong>${escapeHtml(trip.name)}</strong><small class="card-subtitle">${escapeHtml(trip.destination || 'Pilih destinasi')} · ${escapeHtml(trip.date || 'Tanggal belum diatur')}</small></span><button class="remove-button" data-action="remove-trip" data-index="${index}">Hapus</button></div>`).join('')
            : '';
        return `<div class="page">
            <div class="section-kicker">JALAN BARENG TEMAN</div><h1 class="page-title">Trip Bareng</h1><p class="page-intro">Paket dan rute mengikuti pilihan admin. Rencana tersimpan pada akunmu; anggota lain, pengeluaran, dan patungan dikelola admin.</p>
            <section class="feature-card"><span class="eyebrow">GROUP TRIP</span><h3>Rencana seru dimulai bersama.</h3><p>Pilih paket anggaran untuk menyimpan rute perjalanan bersama rencana trip-mu.</p><button class="btn btn-primary" data-action="new-trip">＋ Buat rencana trip</button><span class="feature-symbol" aria-hidden="true">♧</span></section>
            ${tripLoadError}${databaseTrips}${localTrips}${!databaseTrips && !localTrips && !tripLoadError ? `<div style="margin-top:18px">${emptyState('🧑‍🤝‍🧑', 'Belum ada rencana trip', 'Buat dan simpan rencana trip pertamamu.')}</div>` : ''}
            ${sectionHead('MULAI DARI SINI', 'Pilih destinasi untuk timmu', '')}
            <div class="card-grid">${state.catalog.wisata.slice(0, 3).map((item) => card(item, 'destination')).join('')}</div>
        </div>`;
    }

    function renderProfile() {
        if (!state.user) return renderLogin();
        return `<div class="page">
            <div class="section-kicker">AKUN PASSGO</div><h1 class="page-title">Profil & pesanan</h1><p class="page-intro">Profil diambil dari akun yang tersimpan di database PassGo.</p>
            <div class="profile-hero"><span class="avatar">♙</span><span><strong>${escapeHtml(state.user.name)}</strong><small>@${escapeHtml(state.user.username)} · ${escapeHtml(state.user.email || '')} · ${escapeHtml(state.user.phone || '')}</small></span><button class="btn btn-light" data-action="logout" type="button">Keluar</button></div>
            <div class="feature-band">
                <section class="panel"><div class="section-kicker">FAVORIT</div><h2>Item tersimpan</h2>${state.favorites.length ? state.favorites.map((key) => {
                    const [type, id] = key.split(':');
                    const row = (type === 'oleh-oleh' ? state.catalog['oleh-oleh'] : state.catalog.wisata).find((item) => String(item.id) === id);
                    return row ? `<div class="recent-order"><span><strong>${escapeHtml(field(row, 'nama'))}</strong><small class="card-subtitle">${type === 'oleh-oleh' ? 'Oleh-oleh UMKM' : 'Destinasi wisata'}</small></span><button class="text-button" data-action="${type === 'oleh-oleh' ? 'add-product' : 'open-destination'}" data-id="${escapeHtml(id)}">Buka →</button></div>` : '';
                }).join('') : emptyState('♡', 'Belum ada favorit', 'Simpan destinasi untuk menemukannya lagi.')}</section>
                <section class="panel"><div class="section-kicker">PESANAN DARI BROWSER INI</div><h2>Riwayat lokal</h2>${state.recentOrders.length ? state.recentOrders.map((order) => `<div class="recent-order"><span><strong>${escapeHtml(order.kode)}</strong><small class="card-subtitle">${escapeHtml(order.item)} · ${escapeHtml(order.tanggal)}</small></span><span class="status-pill">${escapeHtml(order.status)}</span></div>`).join('') : emptyState('🧾', 'Belum ada pesanan', 'Pesanan yang dibuat di web ini akan muncul di sini.')}</section>
            </div>
            <p class="notice">Akun digunakan untuk masuk kembali dan membuat pesanan atau rencana trip. Peran akun Frontoffice ditetapkan sebagai Pengguna.</p>
        </div>`;
    }

    function renderLogin() {
        const isRegister = state.authMode === 'register';
        return `<div class="page login-page">
            <div class="login-layout">
                <section class="login-story">
                    <span class="login-brand-mark" aria-hidden="true">P</span>
                    <span class="eyebrow">JELAJAH BANYUMAS</span>
                    <h1>${isRegister ? 'Buat akun PassGo.' : 'Mulai petualanganmu bersama PassGo.'}</h1>
                    <p>${isRegister ? 'Daftar sekali untuk menyimpan akun dan masuk kembali kapan pun.' : 'Masuk untuk melanjutkan rencana wisata, menyimpan favorit, dan melihat pesananmu.'}</p>
                    <div class="login-story-note"><span aria-hidden="true">🌿</span><span>Wisata lokal, tiket, dan oleh-oleh dalam satu perjalanan.</span></div>
                </section>
                <section class="panel login-panel">
                    <div class="section-kicker">${isRegister ? 'DAFTAR AKUN' : 'SELAMAT DATANG KEMBALI'}</div>
                    <h2>${isRegister ? 'Buat akun PassGo' : 'Masuk ke akun PassGo'}</h2>
                    <p class="page-intro">${isRegister ? 'Akun dan data kontak disimpan di database. Peran otomatis menjadi Pengguna.' : 'Gunakan username dan kata sandi akun PassGo yang sudah terdaftar.'}</p>
                    ${isRegister ? `<form data-form="register" autocomplete="on">
                        <div class="field"><label for="register-username">Username *</label><input id="register-username" name="username" required minlength="3" maxlength="80" autocomplete="username" placeholder="Contoh: sari_banyumas"></div>
                        <div class="field" style="margin-top:12px"><label for="register-name">Nama pengguna *</label><input id="register-name" name="nama_pengguna" required maxlength="150" autocomplete="name" placeholder="Nama yang ditampilkan"></div>
                        <div class="field" style="margin-top:12px"><label for="register-email">Email *</label><input id="register-email" name="email" type="email" required maxlength="190" autocomplete="email" placeholder="nama@email.com"></div>
                        <div class="field" style="margin-top:12px"><label for="register-phone">Nomor telepon *</label><input id="register-phone" name="no_telepon" type="tel" required maxlength="30" autocomplete="tel" placeholder="08xxxxxxxxxx"></div>
                        <div class="field" style="margin-top:12px"><label for="register-password">Kata sandi *</label><input id="register-password" name="password" type="password" required minlength="8" maxlength="255" autocomplete="new-password" placeholder="Minimal 8 karakter"></div>
                        <div class="field" style="margin-top:12px"><label for="register-password-confirmation">Ulangi kata sandi *</label><input id="register-password-confirmation" name="password_confirmation" type="password" required minlength="8" maxlength="255" autocomplete="new-password" placeholder="Ulangi kata sandi"></div>
                        ${state.loginError ? `<p class="login-error" role="alert">${escapeHtml(state.loginError)}</p>` : ''}
                        <button class="btn btn-secondary login-submit" type="submit">Buat akun</button>
                    </form><p class="card-subtitle">Sudah punya akun? <button class="text-button" type="button" data-action="show-login">Masuk</button></p>`
                        : `<form data-form="login" autocomplete="on">
                        <div class="field"><label for="login-username">Username</label><input id="login-username" name="username" value="${escapeHtml(state.loginUsername)}" required autocomplete="username" placeholder="Masukkan username"></div>
                        <div class="field" style="margin-top:14px"><label for="login-password">Kata sandi</label><input id="login-password" name="password" type="password" required autocomplete="current-password" placeholder="Masukkan kata sandi"></div>
                        ${state.loginError ? `<p class="login-error" role="alert">${escapeHtml(state.loginError)}</p>` : ''}
                        <button class="btn btn-secondary login-submit" type="submit">Masuk</button>
                    </form><p class="card-subtitle">Belum punya akun? <button class="text-button" type="button" data-action="show-register">Buat akun</button></p>`}
                    <button class="text-button login-guest" type="button" data-view="home">Jelajahi beranda</button>
                </section>
            </div>
        </div>`;
    }

    function renderReceipt() {
        const order = state.lastOrder;
        if (!order) return `<div class="page">${emptyState('🧾', 'Ringkasan pesanan tidak tersedia')}<button class="btn btn-secondary" data-view="home">Kembali ke beranda</button></div>`;
        if (['Dibayar', 'Lunas', 'Siap Diambil', 'Disiapkan UMKM', 'Selesai'].includes(order.status)) {
            return `<div class="page"><section class="panel receipt">
                <div class="receipt-mark">✓</div><div class="section-kicker">PEMBAYARAN TERVERIFIKASI</div><h1 class="page-title">Pembayaran diterima, ${escapeHtml(order.pelanggan)}.</h1>
                <p class="page-intro">Admin PassGo telah mencocokkan pembayaran QRIS-mu. Pesanan akan dilanjutkan sesuai jenis item.</p>
                <div class="receipt-code">${escapeHtml(order.kode)}</div>
                <div class="summary-line"><span>Item</span><strong>${escapeHtml(order.item)}</strong></div>
                <div class="summary-line"><span>Total dibayar</span><strong>${money(order.total)}</strong></div>
                <div class="summary-line"><span>Status</span><span class="status-pill">${escapeHtml(order.status)}</span></div>
                <div class="hero-actions" style="justify-content:center"><button class="btn btn-secondary" data-view="profile">Lihat riwayat</button><button class="btn btn-outline" data-view="home">Kembali belanja</button></div>
            </section></div>`;
        }
        return `<div class="page"><section class="panel receipt">
            <div class="receipt-mark">2</div><div class="section-kicker">LANGKAH 2 · PEMBAYARAN</div><h1 class="page-title">Pesananmu tercatat, ${escapeHtml(order.pelanggan)}.</h1>
            <p class="page-intro">Selesaikan pembayaran dengan QRIS di bawah. Pesanan dan stok sudah dicatat di dashboard admin.</p>
            <div class="receipt-code">${escapeHtml(order.kode)}</div>
            <div class="payment-layout">
                <div class="payment-qr"><img src="./assets/qris-toko-ramaa.jpeg" alt="QRIS pembayaran untuk Toko ramaa" loading="eager"></div>
                <div class="payment-details">
                    <span class="section-kicker">PEMBAYARAN QRIS</span>
                    <h2>Toko ramaa</h2>
                    <p class="card-subtitle">Pastikan nama merchant pada aplikasi pembayaran sesuai sebelum melanjutkan.</p>
                    <div class="summary-line"><span>Item</span><strong>${escapeHtml(order.item)}</strong></div>
                    <div class="summary-line payment-total"><span>Total yang dibayar</span><strong>${money(order.total)}</strong></div>
                    <div class="summary-line"><span>Status pesanan</span><span class="status-pill">${escapeHtml(order.status)}</span></div>
                    <p class="notice">QRIS ini bersifat statis. Masukkan nominal tepat <b>${money(order.total)}</b> pada aplikasi pembayaran. Transfer tidak terdeteksi otomatis; status berubah setelah admin mencocokkan mutasi.</p>
                    ${order.status === 'Menunggu Pembayaran'
                        ? `<button class="btn btn-secondary payment-notice-button" data-action="payment-notice" type="button">Saya sudah transfer · minta verifikasi</button>`
                        : `<p class="notice" role="status">Pemberitahuan pembayaran sudah masuk. Menunggu admin mencocokkan mutasi QRIS.</p>`}
                    <button class="text-button payment-check-button" data-action="check-payment" type="button">Cek status sekarang</button>
                    ${state.paymentStatusError ? `<p class="login-error" role="alert">${escapeHtml(state.paymentStatusError)} Status akan dicoba kembali otomatis.</p>` : ''}
                    <p class="card-subtitle">Halaman ini memperbarui status setelah admin mengonfirmasi pembayaran.</p>
                </div>
            </div>
            <div class="hero-actions" style="justify-content:center"><button class="btn btn-secondary" data-view="profile">Lihat riwayat</button><button class="btn btn-outline" data-view="home">Kembali belanja</button></div>
        </section></div>`;
    }

    function paymentConfirmed(status) {
        return ['Dibayar', 'Lunas', 'Siap Diambil', 'Disiapkan UMKM', 'Selesai'].includes(status);
    }

    function syncPaymentStatusPolling() {
        if (state.view !== 'receipt' || !state.lastOrder?.id || paymentConfirmed(state.lastOrder.status)) {
            if (paymentStatusTimer !== null) {
                clearInterval(paymentStatusTimer);
                paymentStatusTimer = null;
            }
            return;
        }
        if (paymentStatusTimer === null) {
            paymentStatusTimer = window.setInterval(() => checkPaymentStatus(false), 5000);
        }
    }

    function applyPaymentStatus(status) {
        const hadError = Boolean(state.paymentStatusError);
        state.paymentStatusError = '';
        const changed = status !== state.lastOrder.status;
        if (changed) {
            state.lastOrder.status = status;
            state.recentOrders = state.recentOrders.map((order) => String(order.id) === String(state.lastOrder.id)
                ? { ...order, status }
                : order);
            saveStorage(ORDERS_KEY, state.recentOrders);
        }
        if (changed || hadError) render();
        return changed;
    }

    async function checkPaymentStatus(showFeedback) {
        if (!state.lastOrder?.id || state.view !== 'receipt') return;
        try {
            const response = await fetch(`${API_BASE}/orders/${encodeURIComponent(state.lastOrder.kode)}/status`, {
                headers: { Accept: 'application/json' },
                cache: 'no-store',
            });
            const body = await response.json().catch(() => ({}));
            if (!response.ok || body.success !== true || !body.status) {
                throw new Error(body.message || `Status pembayaran gagal diperbarui (HTTP ${response.status}).`);
            }
            const changed = applyPaymentStatus(body.status);
            if (changed && paymentConfirmed(body.status)) {
                toast('Pembayaran telah dikonfirmasi admin.');
            } else if (showFeedback) {
                toast(`Status pesanan: ${body.status}.`);
            }
        } catch (error) {
            const message = error.message || 'Status pembayaran gagal diperbarui.';
            if (state.paymentStatusError !== message) {
                state.paymentStatusError = message;
                render();
            }
            if (showFeedback) toast(message);
        }
    }

    async function submitPaymentNotice(button) {
        if (!state.lastOrder?.id) return;
        button.disabled = true;
        button.textContent = 'Mengirim pemberitahuan...';
        try {
            const response = await fetch(`${API_BASE}/orders/${encodeURIComponent(state.lastOrder.kode)}/payment-notice`, {
                method: 'POST',
                headers: { Accept: 'application/json' },
            });
            const body = await response.json().catch(() => ({}));
            if (!response.ok || body.success !== true || !body.status) {
                throw new Error(body.message || `Pemberitahuan pembayaran gagal dikirim (HTTP ${response.status}).`);
            }
            applyPaymentStatus(body.status);
            toast(body.message || 'Pemberitahuan dikirim. Admin akan memverifikasi pembayaran.');
        } catch (error) {
            toast(error.message || 'Pemberitahuan pembayaran gagal dikirim.');
            button.disabled = false;
            button.textContent = 'Saya sudah transfer · minta verifikasi';
        }
    }

    let paymentStatusTimer = null;

    function render() {
        document.querySelectorAll('[data-view]').forEach((button) => {
            button.classList.toggle('is-active', button.dataset.view === state.view);
        });
        document.getElementById('cart-count').textContent = String(cartCount());
        const accountLabel = state.user ? 'Profil' : 'Masuk';
        document.getElementById('account-label').textContent = accountLabel;
        document.getElementById('mobile-account-label').textContent = accountLabel;
        document.querySelector('.profile-button').setAttribute('aria-label', state.user ? 'Buka profil akun' : 'Masuk ke akun');
        syncPaymentStatusPolling();
        if (state.loading) {
            app.innerHTML = '<div class="loading-state"><span class="loader"></span><p>Menghubungkan katalog PassGo...</p></div>';
            return;
        }
        if (state.error) {
            app.innerHTML = `<div class="page" style="padding-top:10vh">${errorState()}</div>`;
            return;
        }
        const pages = {
            home: renderHome,
            destinations: () => renderCatalog('destinations'),
            tickets: renderTickets,
            souvenirs: () => renderCatalog('souvenirs'),
            destination: renderDestinationDetail,
            cart: renderCart,
            checkout: renderCheckout,
            budget: renderBudget,
            trips: renderTrips,
            profile: renderProfile,
            receipt: renderReceipt,
        };
        app.innerHTML = (pages[state.view] || renderHome)();
        app.focus({ preventScroll: true });
    }

    let toastTimer;
    function toast(message) {
        const element = document.getElementById('toast');
        element.textContent = message;
        element.classList.add('is-visible');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => element.classList.remove('is-visible'), 2600);
    }

    function openView(view) {
        if (view === 'checkout' && !state.user) {
            state.afterLogin = 'checkout';
            state.loginError = '';
            state.authMode = 'login';
            state.view = 'profile';
            render();
            toast('Masuk ke akun PassGo untuk melanjutkan checkout.');
            window.scrollTo({ top: 0, behavior: 'smooth' });
            return;
        }
        if (!state.user && view !== 'checkout') state.afterLogin = '';
        state.view = view;
        state.query = view === 'destinations' || view === 'tickets' || view === 'souvenirs' ? state.query : '';
        state.category = 'Semua';
        render();
        if (view === 'trips' && state.user) {
            loadDatabaseTrips()
                .then(() => { if (state.view === 'trips') render(); })
                .catch((error) => {
                    console.error('Gagal memperbarui status booking Trip Bareng.', error);
                    if (state.view === 'trips') render();
                });
        }
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function openDestination(id) {
        state.detailId = String(id);
        state.detailType = 'wisata';
        state.view = 'destination';
        state.detailQuantity = 1;
        render();
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    async function submitCheckout(form) {
        const formData = new FormData(form);
        const payload = {
            nama: String(formData.get('nama') || '').trim(),
            telepon: String(formData.get('telepon') || '').trim(),
            email: String(formData.get('email') || '').trim(),
            pickup_hub: String(formData.get('pickup_hub') || '').trim(),
            tanggal_kunjungan: String(formData.get('tanggal_kunjungan') || '').trim(),
            id_perjalanan: state.tripBooking?.id || null,
            items: state.cart.map((item) => ({ type: item.type, id: item.id, quantity: item.quantity })),
        };
        const button = form.querySelector('button[type="submit"]');
        button.disabled = true;
        button.textContent = 'Menyimpan pesanan...';
        try {
            const response = await postWithCsrf(`${API_BASE}/orders`, payload);
            const body = await response.json().catch(() => ({}));
            if (!response.ok || body.success !== true) {
                const detail = body.errors ? Object.values(body.errors).flat().join(' ') : body.message;
                throw new Error(detail || `Pesanan gagal disimpan (HTTP ${response.status}).`);
            }
            state.lastOrder = body.order;
            state.paymentStatusError = '';
            if (body.order.id_perjalanan) {
                state.databaseTrips = state.databaseTrips.map((trip) => String(trip.id) === String(body.order.id_perjalanan)
                    ? { ...trip, status_pemesanan: body.order.status, kode_pesanan: body.order.kode }
                    : trip);
            }
            state.recentOrders = [body.order, ...state.recentOrders].slice(0, 20);
            saveStorage(ORDERS_KEY, state.recentOrders);
            state.cart = [];
            state.tripBooking = null;
            persistCart();
            state.view = 'receipt';
            await loadCatalog();
            state.view = 'receipt';
            render();
            window.scrollTo({ top: 0, behavior: 'smooth' });
        } catch (error) {
            toast(error.message || 'Gagal menyimpan pesanan.');
            button.disabled = false;
            button.textContent = `Buat pesanan · ${money(cartTotal())}`;
        }
    }

    async function submitTrip(form) {
        const formData = new FormData(form);
        const payload = {
            nama_perjalanan: String(formData.get('nama_perjalanan') || '').trim(),
            id_paket: String(formData.get('id_paket') || '').trim() || null,
            total_anggaran: Number(formData.get('total_anggaran')),
            tanggal_mulai: String(formData.get('tanggal_mulai') || ''),
            tanggal_selesai: String(formData.get('tanggal_selesai') || ''),
        };
        const button = form.querySelector('button[type="submit"]');
        button.disabled = true;
        button.textContent = 'Menyimpan rencana...';
        try {
            const response = await postWithCsrf(`${API_BASE}/trips`, payload);
            const body = await response.json().catch(() => ({}));
            if (!response.ok || body.success !== true || !body.trip) {
                const detail = body.errors ? Object.values(body.errors).flat().join(' ') : body.message;
                throw new Error(detail || `Trip gagal disimpan (HTTP ${response.status}).`);
            }
            state.databaseTrips = [body.trip, ...state.databaseTrips].slice(0, 10);
            dialogRoot.innerHTML = '';
            state.view = 'trips';
            toast('Rencana trip berhasil disimpan.');
            render();
        } catch (error) {
            toast(error.message || 'Gagal menyimpan trip.');
            button.disabled = false;
            button.textContent = 'Coba simpan lagi';
        }
    }

    function openTripDialog() {
        const selectedPackage = state.catalog['paket-anggaran'].find((item) => String(item.id) === String(state.selectedBudgetPackageId));
        const packageOptions = state.catalog['paket-anggaran'].map((item) => `<option value="${escapeHtml(item.id)}" ${selectedPackage && String(item.id) === String(selectedPackage.id) ? 'selected' : ''}>${escapeHtml(item.nama)} · ${money(item.anggaran_min)}–${money(item.anggaran_maks)}</option>`).join('');
        const initialBudget = selectedPackage ? selectedPackage.anggaran_maks : state.budget;
        dialogRoot.innerHTML = `<div class="dialog-backdrop" data-action="close-dialog"><section class="dialog" role="dialog" aria-modal="true" aria-labelledby="trip-dialog-title">
            <div class="dialog-head"><div><div class="section-kicker">RENCANA PERJALANAN</div><h2 id="trip-dialog-title">Buat rencana trip</h2></div><button class="dialog-close" type="button" data-action="close-dialog" aria-label="Tutup">×</button></div>
            <form data-form="trip" style="margin-top:16px"><div class="form-grid">
                <div class="field full"><label for="trip-name">Nama perjalanan *</label><input id="trip-name" name="nama_perjalanan" required maxlength="100" placeholder="Trip Baturraden Squad"></div>
                <p class="notice field full">Trip ini akan dicatat atas nama akun <strong>${escapeHtml(state.user?.name || '')}</strong>.</p>
                <div class="field full"><label for="trip-package">Paket anggaran</label><select id="trip-package" name="id_paket"><option value="">Tanpa paket anggaran</option>${packageOptions}</select></div>
                <div class="field full"><label for="trip-total-budget">Total anggaran (Rp) *</label><input id="trip-total-budget" name="total_anggaran" type="number" min="0" max="9999999999.99" step="1000" value="${escapeHtml(initialBudget)}" required></div>
                <div class="field"><label for="trip-start-date">Tanggal mulai *</label><input id="trip-start-date" name="tanggal_mulai" type="date" required></div>
                <div class="field"><label for="trip-end-date">Tanggal selesai *</label><input id="trip-end-date" name="tanggal_selesai" type="date" required></div>
            </div><p class="notice" style="margin-top:12px">Rencana ini akan tersimpan atas nama akunmu. Pembuat dicatat sebagai anggota aktif; anggota lain, pengeluaran, dan patungan dikelola admin di Backoffice.</p><button class="btn btn-secondary" type="submit" style="width:100%;margin-top:14px">Simpan rencana</button></form>
        </section></div>`;
    }

    document.addEventListener('click', (event) => {
        const viewButton = event.target.closest('[data-view]');
        if (viewButton) {
            event.preventDefault();
            const view = viewButton.dataset.view;
            if (view === 'destination') return;
            openView(view);
            return;
        }

        const button = event.target.closest('[data-action]');
        if (!button) return;
        const action = button.dataset.action;
        if (action === 'refresh') { loadCatalog(); return; }
        if (action === 'payment-notice') { submitPaymentNotice(button); return; }
        if (action === 'check-payment') { checkPaymentStatus(true); return; }
        if (action === 'open-destination') { openDestination(button.dataset.id); return; }
        if (action === 'favorite') { toggleFavorite(button.dataset.type, button.dataset.id); return; }
        if (action === 'category') { state.category = button.dataset.category; render(); return; }
        if (action === 'select-budget-package') {
            const packageRow = state.catalog['paket-anggaran'].find((item) => String(item.id) === String(button.dataset.id));
            if (!packageRow) { toast('Paket anggaran tidak ditemukan. Muat ulang katalog.'); return; }
            state.selectedBudgetPackageId = String(packageRow.id);
            state.budget = Number(packageRow.anggaran_maks) || state.budget;
            state.duration = Number(packageRow.durasi_hari) || 1;
            state.budgetCalculated = false;
            render();
            toast(`Paket ${packageRow.nama} dipilih.`);
            return;
        }
        if (action === 'add-product') {
            const row = state.catalog['oleh-oleh'].find((item) => String(item.id) === String(button.dataset.id));
            if (row) addToCart('oleh-oleh', row);
            return;
        }
        if (action === 'add-ticket-package') {
            const row = state.catalog['paket-tiket'].find((item) => String(item.id) === String(button.dataset.id));
            if (row) addToCart('paket-tiket', row);
            return;
        }
        if (action === 'book-trip') {
            const trip = state.databaseTrips.find((item) => String(item.id) === String(button.dataset.id));
            if (!trip || !Array.isArray(trip.rute) || !trip.rute.length) {
                toast('Rute paket trip belum tersedia. Lengkapi rute di dashboard admin.');
                return;
            }
            if (state.cart.length && !window.confirm('Booking Trip Bareng akan mengganti isi keranjang saat ini. Lanjutkan?')) return;
            const stops = [...new Map(trip.rute.map((stop) => [String(stop.id_lokasi), stop])).values()];
            const ticketItems = [];
            const missingStops = [];
            for (const stop of stops) {
                const tickets = state.catalog['paket-tiket'].filter((item) => (
                    String(field(item, 'destinasi_id')) === String(stop.id_lokasi)
                    && Number(field(item, 'stok')) > 0
                ));
                const ticket = cheapest(tickets, ticketPrice);
                if (!ticket) {
                    missingStops.push(stop.nama);
                    continue;
                }
                ticketItems.push({
                    type: 'paket-tiket',
                    id: String(ticket.id),
                    name: String(field(ticket, 'nama') || 'Paket tiket'),
                    subtitle: String(field(ticket, 'wisata') || stop.nama),
                    price: ticketPrice(ticket),
                    quantity: 1,
                    stock: Number(field(ticket, 'stok')) || 0,
                    peoplePerPackage: Math.max(1, Number(field(ticket, 'kapasitas_orang', 'kapasitas')) || 1),
                    image: itemImage(ticket),
                });
            }
            if (missingStops.length) {
                toast(`Tiket untuk ${missingStops.join(', ')} belum tersedia atau stoknya habis. Minta admin menambah stok, lalu muat ulang katalog.`);
                return;
            }
            if (!ticketItems.length) {
                toast('Paket trip ini belum memiliki tiket aktif.');
                return;
            }
            state.cart = ticketItems;
            state.tripBooking = {
                id: String(trip.id),
                name: String(trip.nama),
                date: String(trip.tanggal_mulai),
            };
            persistCart();
            openView('cart');
            return;
        }
        if (action === 'detail-qty') {
            state.detailQuantity = Math.max(1, Math.min(20, (state.detailQuantity || 1) + Number(button.dataset.change)));
            const value = document.getElementById('detail-qty');
            if (value) value.textContent = String(state.detailQuantity);
            return;
        }
        if (action === 'add-ticket' || action === 'add-plan-items') {
            const selectedDestination = button.dataset.destination || state.detailId;
            const destination = state.catalog.wisata.find((item) => String(item.id) === String(selectedDestination));
            if (!destination) { toast('Destinasi tidak ditemukan di katalog.'); return; }
            const selectedRadio = document.querySelector('input[name="ticket-option"]:checked');
            const destinationName = String(field(destination, 'nama')).trim().toLowerCase();
            const packageRows = state.catalog['paket-tiket'].filter((item) => (
                String(field(item, 'wisata', 'destinasi')).trim().toLowerCase() === destinationName
                || String(field(item, 'destinasi_id')) === String(destination.id)
            ));
            const requestedTicketId = button.dataset.ticketId;
            const ticket = requestedTicketId
                ? packageRows.find((item) => String(item.id) === String(requestedTicketId))
                : selectedRadio
                    ? packageRows.find((item) => String(item.id) === String(selectedRadio.value))
                    : packageRows[0];
            if (!ticket) { toast('Paket tiket aktif belum tersedia untuk destinasi ini.'); return; }
            const quantity = action === 'add-plan-items'
                ? Math.max(1, Math.min(20, Number(button.dataset.quantity) || 1))
                : state.detailQuantity || 1;
            addToCart('paket-tiket', ticket, quantity);
            if (action === 'add-plan-items') openView('cart');
            return;
        }
        if (action === 'cart-qty') {
            const item = state.cart.find((row) => cartKey(row) === button.dataset.key);
            if (!item) return;
            const quantity = item.quantity + Number(button.dataset.change);
            if (quantity <= 0) state.cart = state.cart.filter((row) => row !== item);
            else if (quantity <= item.stock) item.quantity = quantity;
            else { toast('Jumlah melebihi stok yang tersedia.'); return; }
            persistCart(); render(); return;
        }
        if (action === 'remove-cart') {
            state.cart = state.cart.filter((item) => cartKey(item) !== button.dataset.key);
            if (!state.cart.length) state.tripBooking = null;
            persistCart(); render(); toast('Item dihapus dari keranjang.'); return;
        }
        if (action === 'calc-budget') {
            state.budget = Number(document.getElementById('budget-range').value);
            state.people = Number(document.getElementById('budget-people').value);
            state.duration = Number(document.getElementById('budget-duration').value);
            state.travelStyle = document.getElementById('budget-style').value;
            runBudget(); return;
        }
        if (action === 'new-trip') {
            if (!state.user) {
                state.afterLogin = 'trips';
                state.authMode = 'login';
                state.loginError = '';
                state.view = 'profile';
                render();
                toast('Masuk ke akun PassGo untuk menyimpan rencana trip.');
                return;
            }
            openTripDialog();
            return;
        }
        if (action === 'show-register') {
            state.authMode = 'register';
            state.loginError = '';
            render();
            return;
        }
        if (action === 'show-login') {
            state.authMode = 'login';
            state.loginError = '';
            render();
            return;
        }
        if (action === 'logout') { logout(); return; }
        if (action === 'remove-trip') {
            state.tripPlans.splice(Number(button.dataset.index), 1);
            saveStorage(TRIPS_KEY, state.tripPlans);
            render(); return;
        }
        if (action === 'close-dialog' && (event.target === button || event.target.classList.contains('dialog-backdrop'))) { dialogRoot.innerHTML = ''; return; }
    });

    document.addEventListener('input', (event) => {
        if (event.target.id === 'catalog-search') {
            state.query = event.target.value;
            const cursor = event.target.selectionStart;
            render();
            const newInput = document.getElementById('catalog-search');
            if (newInput) { newInput.focus(); newInput.setSelectionRange(cursor, cursor); }
        } else if (event.target.id === 'budget-range') {
            state.budget = Number(event.target.value);
            document.getElementById('budget-label').textContent = money(state.budget);
        }
    });

    document.addEventListener('submit', (event) => {
        const form = event.target.closest('[data-form]');
        if (!form) return;
        event.preventDefault();
        if (form.dataset.form === 'checkout') { submitCheckout(form); return; }
        if (form.dataset.form === 'login' || form.dataset.form === 'register') { submitAuth(form); return; }
        if (form.dataset.form === 'search') {
            const data = new FormData(form);
            state.query = String(data.get('query') || '').trim();
            openView('destinations');
            return;
        }
        if (form.dataset.form === 'trip') {
            submitTrip(form);
        }
    });

    document.addEventListener('change', (event) => {
        if (event.target.id !== 'trip-package') return;
        const packageRow = state.catalog['paket-anggaran'].find((item) => String(item.id) === String(event.target.value));
        const budgetInput = document.getElementById('trip-total-budget');
        if (packageRow && budgetInput) budgetInput.value = String(packageRow.anggaran_maks);
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') dialogRoot.innerHTML = '';
    });

    persistCart();
    loadAuthSession().catch((error) => {
        state.loginError = error.message || 'Sesi akun belum dapat dimuat.';
        console.warn(state.loginError);
    });
    loadCatalog();
})();
