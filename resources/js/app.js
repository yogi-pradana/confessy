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
		const confessions = Array.isArray(res.data) ? res.data : (Array.isArray(res.data && res.data.data) ? res.data.data : []);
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
}

function onFavClick(e) {
	const id = e.currentTarget.dataset.id;
	api.post(`/confessions/${id}/favorite`).then(() => { fetchConfessions(); fetchFavorites(); }).catch(err => console.error(err));
}

function onDeleteClick(e) {
	const id = e.currentTarget.dataset.id;
	if (!confirm('Are you sure you want to delete this confession?')) return;
	api.delete(`/confessions/${id}`).then(() => {
		fetchConfessions();
		fetchFavorites();
	}).catch(err => {
		console.error(err);
		alert('Failed to delete confession');
	});
}

el('#refresh-btn')?.addEventListener('click', fetchConfessions);
el('#reply-cancel')?.addEventListener('click', () => {
	el('#reply-modal').classList.add('hidden');
	el('#reply-modal').classList.remove('flex');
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
		alert('Reply sent');
	} catch (err) {
		console.error(err);
		alert('Failed to send reply');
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
