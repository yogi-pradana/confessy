import './bootstrap';
import axios from 'axios';

// Token-based Axios client. AuthController currently returns a plain token on
// /api/login. We store it in localStorage (or memory) and attach as
// Authorization: Bearer <token> for subsequent requests.
// Read server-provided config either from a hidden DOM element (#laravel-data)
// or from window.Laravel (back-compat). Storing JSON in a data-attribute avoids
// editors mis-parsing Blade directives inside <script> tags.
function readServerConfig() {
	const el = document.getElementById('laravel-data');
	if (el && el.dataset && el.dataset.json) {
		try {
			return JSON.parse(el.dataset.json);
		} catch (e) {
			console.warn('Invalid laravel-data JSON', e);
		}
	}
	return window.Laravel || {};
}

const serverConfig = readServerConfig();

const api = axios.create({
	baseURL: serverConfig.apiBase || '/api',
	headers: {
		'Content-Type': 'application/json',
	},
});

// allow cookies to be sent for session-based (web) auth
api.defaults.withCredentials = true;

// Restore token if available
const TOKEN_KEY = 'confesy_api_token';
function setToken(token) {
	if (token) {
		localStorage.setItem(TOKEN_KEY, token);
		api.defaults.headers.common['Authorization'] = `Bearer ${token}`;
	} else {
		localStorage.removeItem(TOKEN_KEY);
		delete api.defaults.headers.common['Authorization'];
	}
}

const savedToken = localStorage.getItem(TOKEN_KEY);
if (savedToken) setToken(savedToken);

// Optional: auto-logout or remove token on 401
api.interceptors.response.use(
	res => res,
	err => {
		if (err.response && err.response.status === 401) {
			// token invalid or expired — remove saved token
			setToken(null);
			// optionally reload or show login modal
			console.warn('Unauthorized — token removed');
		}
		return Promise.reject(err);
	}
);

// Login/logout helpers (used by your login UI if you add one)
async function login(email, password) {
	const res = await api.post('/login', { email, password });
	if (res.data && res.data.token) {
		setToken(res.data.token);
	}
	return res;
}

function logout() {
	// If server supports token revocation: call /api/logout then clear local
	api.post('/logout').catch(() => {}).finally(() => setToken(null));
}

// Expose a small API for UI code / console during development
window.ConfesyAPI = {
	api,
	login,
	logout,
	setToken
};

function el(q) { return document.querySelector(q); }
function elAll(q) { return Array.from(document.querySelectorAll(q)); }

function pickField(obj, keys) {
	for (let k of keys) {
		if (obj && Object.prototype.hasOwnProperty.call(obj, k) && obj[k] !== undefined && obj[k] !== null) return obj[k];
	}
	return '';
}

async function fetchConfessions() {
	const list = el('#confessions-list');
	list.innerHTML = '<p class="text-sm text-gray-500">Loading...</p>';
	try {
		const res = await api.get('/confessions');
		console.debug('fetchConfessions response:', res);
		let confessions = Array.isArray(res.data) ? res.data : (Array.isArray(res.data && res.data.data) ? res.data.data : []);
		// Remove confessions that are already favorited so they appear only in Favorites
		try { confessions = confessions.filter(c => !c.favorited); } catch (e) { /* if favorited flag missing, leave as-is */ }
		if (!confessions || confessions.length === 0) {
			list.innerHTML = '<p class="text-sm text-gray-500">No confessions yet.</p>';
			return;
		}

		list.innerHTML = confessions.map(c => `
			<article class="mb-4 p-4 border rounded bg-[#f8fafc]">
				<div class="flex justify-between items-start">
					<div>
						<p class="text-sm text-gray-700">${pickField(c,['message','content','body','text'])}</p>
						<p class="text-xs text-gray-500 mt-2">Status: ${pickField(c,['status','state','st'])}</p>
					</div>
					<div class="flex gap-2 items-center">
						<button data-id="${c.id}" class="reply-btn bg-[#06263a] text-white px-3 py-1 rounded">Reply</button>
						<button data-id="${c.id}" class="fav-btn border px-3 py-1 rounded">${c.favorited ? 'Unfav' : 'Fav'}</button>
						<button data-id="${c.id}" class="delete-btn border px-3 py-1 rounded flex items-center gap-2 text-red-600">
							<svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
							  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6M9 7V4a1 1 0 011-1h4a1 1 0 011 1v3" />
							</svg>
						</button>
					</div>
				</div>
			</article>
		`).join('');

		// bind actions
		elAll('.reply-btn').forEach(b => b.addEventListener('click', onReplyClick));
		elAll('.fav-btn').forEach(b => b.addEventListener('click', onFavClick));
		elAll('.delete-btn').forEach(b => b.addEventListener('click', onDeleteClick));

	} catch (err) {
		list.innerHTML = '<p class="text-sm text-red-500">Failed to load confessions</p>';
		console.error(err);
	}
}

// Favorites
async function fetchFavorites() {
	const container = el('#favorites-list');
	if(!container) return;
	container.innerHTML = '<p class="text-sm text-gray-500">Loading favorites...</p>';
	try {
		const res = await api.get('/favorites');
		console.debug('fetchFavorites response:', res);
		const items = Array.isArray(res.data) ? res.data : (Array.isArray(res.data && res.data.data) ? res.data.data : []);
		if (!items || items.length === 0) {
			container.innerHTML = '<p class="text-sm text-gray-500">No favorites yet.</p>';
			return;
		}

		// API returns Favorite models with a 'confession' relation. Normalize
		// to an array of confession objects so rendering is consistent.
		const confessions = items.map(i => (i && i.confession) ? i.confession : i);

		container.innerHTML = confessions.map(c => `
			<article class="mb-3 p-3 border rounded bg-[#f8fafc]">
				<div class="flex justify-between items-start">
					<div>
							<p class="text-sm text-gray-700">${pickField(c,['message','content','body','text'])}</p>
							<p class="text-xs text-gray-500 mt-2">Status: ${pickField(c,['status','state','st'])}</p>
					</div>
					<div class="flex gap-2">
						<button data-id="${c.id}" class="fav-unfav-btn border px-3 py-1 rounded">Unfav</button>
						<button data-id="${c.id}" class="reply-fav-btn bg-[#06263a] text-white px-3 py-1 rounded">Reply</button>
					</div>
				</div>
			</article>
		`).join('');

		elAll('.fav-unfav-btn').forEach(b => b.addEventListener('click', async (e) => {
			const id = e.currentTarget.dataset.id;
			try {
				await api.delete(`/confessions/${id}/favorite`);
				fetchFavorites();
				fetchConfessions();
			} catch (err) { console.error(err); alert('Failed to unfavorite'); }
		}));

		elAll('.reply-fav-btn').forEach(b => b.addEventListener('click', onReplyClick));

	} catch (err) {
		// If unauthenticated, show a friendly message prompting login
		if (err && err.response && (err.response.status === 401 || err.response.status === 403)) {
			container.innerHTML = '<p class="text-sm text-gray-600">Please log in to see your favorites.</p>' +
				'<p class="text-xs text-gray-500 mt-2">You can log in from the main page to access favorites.</p>';
		} else {
			container.innerHTML = '<p class="text-sm text-red-500">Failed to load favorites</p>';
			console.error(err);
		}
	}
}

let currentReplyConfession = null;
function onReplyClick(e) {
	const id = e.currentTarget.dataset.id;
	currentReplyConfession = id;
	const modal = el('#reply-modal');
	el('#reply-confession-text').textContent = 'Replying to confession #' + id;
	modal.classList.remove('hidden');
	modal.classList.add('flex');
	try { document.body.classList.add('page-dim'); } catch (e) {}
}

function onFavClick(e) {
	const id = e.currentTarget.dataset.id;
	api.post(`/confessions/${id}/favorite`).then(() => { fetchConfessions(); fetchFavorites(); }).catch(err => console.error(err));
}

// showConfirmModal: display the styled confirm modal and return a Promise<boolean>
function showConfirmModal(message, title = 'Konfirmasi') {
	return new Promise((resolve) => {
		const modal = el('#confirmModal');
		const textEl = el('#confirmModalText');
		const titleEl = el('#confirmModalTitle');
		const closeBtn = el('#confirmModalClose');
		const cancelBtn = el('#confirmModalCancel');
		const okBtn = el('#confirmModalOk');

		if (!modal) {
			// fallback to native confirm when modal not present
			resolve(window.confirm(message));
			return;
		}

		if (titleEl) titleEl.textContent = title;
		if (textEl) textEl.textContent = message;

		function cleanup() {
			modal.classList.add('hidden');
			try { document.body.classList.remove('page-dim'); } catch (e) {}
			if (okBtn) okBtn.removeEventListener('click', handleOk);
			if (cancelBtn) cancelBtn.removeEventListener('click', handleCancel);
			if (closeBtn) closeBtn.removeEventListener('click', handleCancel);
		}

		function handleOk() { cleanup(); resolve(true); }
		function handleCancel() { cleanup(); resolve(false); }

		if (okBtn) okBtn.addEventListener('click', handleOk, { once: true });
		if (cancelBtn) cancelBtn.addEventListener('click', handleCancel, { once: true });
		if (closeBtn) closeBtn.addEventListener('click', handleCancel, { once: true });

		modal.classList.remove('hidden');
		try { document.body.classList.add('page-dim'); } catch (e) {}
	});
}

async function onDeleteClick(e) {
	const id = e.currentTarget.dataset.id;
	const confirmed = await showConfirmModal('Are you sure you want to delete this confession?');
	if (!confirmed) return;
	try {
		await api.delete(`/confessions/${id}`);
		fetchConfessions();
		fetchFavorites();

		// show delete success modal
		try {
			const modal = el('#deleteSuccessModal');
			const closeBtn = el('#deleteSuccessClose');
			const okBtn = el('#deleteSuccessOk');
			const textEl = el('#deleteSuccessText');
			if (textEl) textEl.textContent = 'Pesan berhasil dihapus.';
			if (modal) {
					modal.classList.remove('hidden');
					try { document.body.classList.add('page-dim'); } catch (e) {}
					function hide() { modal.classList.add('hidden'); try { document.body.classList.remove('page-dim'); } catch (e) {} }
				if (closeBtn) closeBtn.addEventListener('click', hide);
				if (okBtn) okBtn.addEventListener('click', hide);
				// auto-hide after ~2 seconds (no OK press required)
				setTimeout(hide, 2000);
			}
		} catch (e) { console.debug('Failed to show delete success modal', e); }

	} catch (err) {
		console.error(err);
		try {
			if (err && err.response && err.response.data && err.response.data.message) {
				alert('Failed to delete confession: ' + err.response.data.message);
			} else {
				alert('Failed to delete confession');
			}
		} catch (e) { console.error('Error reporting delete failure', e); }
	}
}

el('#refresh-btn')?.addEventListener('click', fetchConfessions);
el('#delete-all-btn')?.addEventListener('click', async () => {
	const confirmedAll = await showConfirmModal('Are you sure you want to delete ALL confessions? This action cannot be undone.', 'Konfirmasi - Delete All');
	if (!confirmedAll) return;
	const btn = el('#delete-all-btn');
	try {
		if (btn) { btn.setAttribute('disabled', 'disabled'); btn.textContent = 'Deleting...'; }
		const res = await api.get('/confessions');
		const confessions = Array.isArray(res.data) ? res.data : (Array.isArray(res.data && res.data.data) ? res.data.data : []);
		if (!confessions || confessions.length === 0) {
			alert('No confessions to delete');
			return;
		}
		const ids = confessions.map(c => c.id).filter(Boolean);
		// perform delete requests in parallel but settle all
		const results = await Promise.allSettled(ids.map(id => api.delete(`/confessions/${id}`)));
		const successCount = results.filter(r => r.status === 'fulfilled').length;

		fetchConfessions();
		fetchFavorites();

		// show delete success modal with summary
		try {
			const modal = el('#deleteSuccessModal');
			const closeBtn = el('#deleteSuccessClose');
			const okBtn = el('#deleteSuccessOk');
			const textEl = el('#deleteSuccessText');
			if (textEl) textEl.textContent = `${successCount} of ${ids.length} confessions deleted.`;
			if (modal) {
				modal.classList.remove('hidden');
				function hide() { modal.classList.add('hidden'); }
				if (closeBtn) closeBtn.addEventListener('click', hide);
				if (okBtn) okBtn.addEventListener('click', hide);
				// auto-hide after ~2 seconds (no OK press required)
				setTimeout(hide, 2000);
			}
		} catch (e) { console.debug('Failed to show bulk delete modal', e); }

		if (successCount < ids.length) {
			alert(`Some deletions failed: ${ids.length - successCount} failed.`);
		}

	} catch (err) {
		console.error(err);
		alert('Failed to delete confessions');
	} finally {
		if (btn) { btn.removeAttribute('disabled'); btn.textContent = 'Delete all confessions'; }
	}
});
el('#reply-cancel')?.addEventListener('click', () => {
	el('#reply-modal').classList.add('hidden');
	el('#reply-modal').classList.remove('flex');
	try { document.body.classList.remove('page-dim'); } catch (e) {}
});

el('#reply-send')?.addEventListener('click', async () => {
	const body = el('#reply-input').value.trim();
	if (!body || !currentReplyConfession) return alert('Please write a reply');
	try {
		await api.post(`/confessions/${currentReplyConfession}/reply`, { reply: body });
		el('#reply-modal').classList.add('hidden');
		el('#reply-modal').classList.remove('flex');
		el('#reply-input').value = '';
		fetchConfessions();
		// show success modal (dashboard) similar to anonymous submit flow
		try {
			const modal = el('#replySuccessModal');
			const closeBtn = el('#replySuccessClose');
			const okBtn = el('#replySuccessOk');
			if (modal) {
				modal.classList.remove('hidden');
				try { document.body.classList.add('page-dim'); } catch (e) {}
				// attach handlers (safe to attach multiple times; they only hide)
				function hide() { modal.classList.add('hidden'); try { document.body.classList.remove('page-dim'); } catch (e) {} }
				if (closeBtn) closeBtn.addEventListener('click', hide);
				if (okBtn) okBtn.addEventListener('click', hide);
				// auto-hide after ~2 seconds (no OK press required)
				setTimeout(hide, 2000);
			}
		} catch (e) { console.debug('Failed to show reply success modal', e); alert('Reply sent'); }
	} catch (err) {
		console.error(err);
		// show a lightweight failure feedback; leave alert as fallback
		try {
			// if desired we could show a specific error modal; for now show a small window.prompt fallback
			if (err && err.response && err.response.data && err.response.data.message) {
				alert('Failed to send reply: ' + err.response.data.message);
			} else {
				alert('Failed to send reply');
			}
		} catch (e) { console.error('Error reporting failure', e); }
	}
});

// init
document.addEventListener('DOMContentLoaded', () => {

	// Attempt to fetch the current user on load. This works for both
	// - session-based auth (cookies sent because api.defaults.withCredentials = true)
	// - token-based auth (Authorization header set when token present)
	// Populate nav name, share URL and load favorites when available.
	api.get('/user').then(res => {
		console.debug('Current user:', res);
		const user = res.data && res.data.user ? res.data.user : res.data; // normalize envelope
		if (user) {
			const nameEl = document.getElementById('navUserName');
			if (nameEl) nameEl.textContent = user.name || user.username || nameEl.textContent || '';

			if (user.share_slug) {
				// Build a robust absolute share URL. Prefer serverConfig.apiBase origin
				// when available, otherwise fall back to window.location.origin.
				const apiBase = serverConfig.apiBase || '/api';
				let origin = window.location.origin;
				try {
					// new URL handles both absolute URLs and relative ones when given a base
					origin = new URL(apiBase, window.location.href).origin;
				} catch (e) {
					// fallback to current origin
					origin = window.location.origin;
				}
				const shareUrl = origin.replace(/\/$/, '') + '/r/' + encodeURIComponent(user.share_slug);
				const input = document.getElementById('shareUrl');
				if (input) {
					input.value = shareUrl;
					input.setAttribute('data-share-url', shareUrl);
				}
				const shareLink = document.getElementById('shareLink');
				if (shareLink) {
					shareLink.href = shareUrl;
					shareLink.classList.remove('hidden');
				}
				const shareBlock = document.getElementById('share-block');
				if (shareBlock) shareBlock.classList.remove('hidden');
			}

			// load favorites for authenticated user
			fetchFavorites();
		}
	}).catch(err => {
		// It's okay to fail here (user not authenticated). If we have a saved token
		// but the call failed, the interceptor will have removed the token on 401.
		console.debug('No current user (not authenticated) or failed to fetch user', err && err.response ? err.response.status : err);
	});

	// Also fetch confessions regardless of auth state (kept after the user fetch
	// so favorites can render alongside confessions)
	fetchConfessions();

	// If we have a saved token but fetching /user failed for some reason,
	// still attempt to load favorites (the token may still be valid for /favorites)
	if (savedToken) {
		fetchFavorites();
	}
});
