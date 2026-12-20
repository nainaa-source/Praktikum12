(() => {
    'use strict';

    const root = document.getElementById('api-demo');
    if (!root) return;

    const endpoint = root.dataset.endpoint;
    const csrfToken = root.dataset.csrf;
    const authenticated = root.dataset.authenticated === '1';
    const isAdmin = root.dataset.role === 'admin';

    const container = document.getElementById('daftar-artikel');
    const message = document.getElementById('pesan-api');
    const form = document.getElementById('form-artikel');
    const titleInput = document.getElementById('judul');
    const bodyInput = document.getElementById('isi');
    const idInput = document.getElementById('artikel-id');
    const submitButton = document.getElementById('tombol-simpan');
    const cancelButton = document.getElementById('batal-edit');
    const formTitle = document.getElementById('form-title');
    const reloadButton = document.getElementById('muat-ulang');

    function showMessage(text, type = '') {
        message.textContent = text;
        message.className = `api-message ${type}`.trim();
    }

    async function sendRequest(url, options = {}) {
        const headers = {
            Accept: 'application/json',
            ...(options.headers || {})
        };

        const response = await fetch(url, {
            credentials: 'same-origin',
            ...options,
            headers
        });

        let result;
        try {
            result = await response.json();
        } catch (_error) {
            throw new Error(`Server tidak mengirim JSON yang valid (HTTP ${response.status}).`);
        }

        if (!response.ok || !result.success) {
            throw new Error(result.message || `Request gagal (HTTP ${response.status}).`);
        }
        return result;
    }

    function createArticleCard(article) {
        const card = document.createElement('article');
        card.className = 'api-article';

        const heading = document.createElement('h4');
        heading.textContent = article.judul;

        const content = document.createElement('p');
        content.textContent = article.isi;

        const meta = document.createElement('small');
        meta.textContent = `ID: ${article.id} | Status: ${article.status} | Dibuat: ${article.created_at}`;

        card.append(heading, content, meta);

        // Tombol ubah/hapus hanya untuk admin (server tetap memeriksa ulang: 403 jika bukan admin).
        if (authenticated && isAdmin) {
            const actions = document.createElement('div');
            actions.className = 'article-actions';

            const editButton = document.createElement('button');
            editButton.type = 'button';
            editButton.className = 'secondary';
            editButton.textContent = 'Ubah (PUT)';
            editButton.addEventListener('click', () => startEdit(article));

            const patchButton = document.createElement('button');
            patchButton.type = 'button';
            patchButton.className = 'secondary';
            patchButton.textContent = 'Ubah judul (PATCH)';
            patchButton.addEventListener('click', () => patchTitle(article));

            const deleteButton = document.createElement('button');
            deleteButton.type = 'button';
            deleteButton.className = 'danger';
            deleteButton.textContent = 'Hapus (DELETE)';
            deleteButton.addEventListener('click', () => deleteArticle(article.id));

            actions.append(editButton, patchButton, deleteButton);
            card.appendChild(actions);
        }

        return card;
    }

    async function loadArtikel() {
        container.setAttribute('aria-busy', 'true');
        container.textContent = 'Memuat data artikel...';
        try {
            const result = await sendRequest(endpoint, { method: 'GET' });
            container.replaceChildren();

            if (!Array.isArray(result.data) || result.data.length === 0) {
                container.textContent = 'Belum ada artikel.';
                return;
            }

            result.data.forEach((article) => {
                container.appendChild(createArticleCard(article));
            });
        } catch (error) {
            container.textContent = `Gagal memuat data: ${error.message}`;
            console.error(error);
        } finally {
            container.setAttribute('aria-busy', 'false');
        }
    }

    function startEdit(article) {
        idInput.value = article.id;
        titleInput.value = article.judul;
        bodyInput.value = article.isi;
        formTitle.textContent = `Ubah artikel #${article.id} melalui Fetch (PUT)`;
        submitButton.textContent = 'Simpan perubahan';
        cancelButton.hidden = false;
        titleInput.focus();
        form.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    function resetForm() {
        form.reset();
        idInput.value = '';
        formTitle.textContent = 'Tambah artikel melalui Fetch (POST)';
        submitButton.textContent = 'Simpan artikel';
        cancelButton.hidden = true;
    }

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const payload = {
            judul: titleInput.value.trim(),
            isi: bodyInput.value.trim()
        };
        if (!payload.judul || !payload.isi) {
            showMessage('Judul dan isi wajib diisi.', 'error');
            return;
        }

        const editingId = idInput.value;
        const method = editingId ? 'PUT' : 'POST';
        const url = editingId ? `${endpoint}?id=${encodeURIComponent(editingId)}` : endpoint;
        submitButton.disabled = true;
        showMessage(method === 'POST' ? 'Mengirim data baru...' : 'Memperbarui artikel...');

        try {
            const result = await sendRequest(url, {
                method,
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': csrfToken
                },
                body: JSON.stringify(payload)
            });
            showMessage(result.message, 'success');
            resetForm();
            await loadArtikel();
        } catch (error) {
            showMessage(`Gagal: ${error.message}`, 'error');
        } finally {
            submitButton.disabled = false;
        }
    });

    async function patchTitle(article) {
        const newTitle = window.prompt(`Judul baru untuk artikel #${article.id}:`, article.judul);
        if (newTitle === null) return;
        if (newTitle.trim() === '') {
            showMessage('Judul tidak boleh kosong.', 'error');
            return;
        }
        showMessage('Memperbarui judul (PATCH)...');
        try {
            const result = await sendRequest(`${endpoint}?id=${encodeURIComponent(article.id)}`, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': csrfToken
                },
                body: JSON.stringify({ judul: newTitle.trim() })
            });
            showMessage(result.message, 'success');
            await loadArtikel();
        } catch (error) {
            showMessage(`Gagal: ${error.message}`, 'error');
        }
    }

    async function deleteArticle(id) {
        if (!window.confirm(`Hapus artikel dengan ID ${id}?`)) return;
        showMessage('Menghapus artikel...');
        try {
            const result = await sendRequest(`${endpoint}?id=${encodeURIComponent(id)}`, {
                method: 'DELETE',
                headers: { 'X-CSRF-Token': csrfToken }
            });
            showMessage(result.message, 'success');
            if (idInput.value === String(id)) resetForm();
            await loadArtikel();
        } catch (error) {
            showMessage(`Gagal: ${error.message}`, 'error');
        }
    }

    cancelButton.addEventListener('click', resetForm);
    reloadButton.addEventListener('click', loadArtikel);
    loadArtikel();
})();
