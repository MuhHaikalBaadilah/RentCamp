const TOKEN_KEY = 'rentcamp_token';
const USER_KEY = 'rentcamp_user';
const API_BASE = (import.meta.env?.VITE_API_BASE_URL || '').replace(/\/$/, '');

let unauthorizedHandler = null;

export function setUnauthorizedHandler(fn) {
    unauthorizedHandler = fn;
}

export function getStoredSession() {
    try {
        const token = localStorage.getItem(TOKEN_KEY);
        const rawUser = localStorage.getItem(USER_KEY);
        const user = rawUser ? JSON.parse(rawUser) : null;
        if (!token || !user) return { token: null, user: null };
        return { token, user };
    } catch {
        return { token: null, user: null };
    }
}

export function saveStoredSession(token, user) {
    localStorage.setItem(TOKEN_KEY, token);
    localStorage.setItem(USER_KEY, JSON.stringify(user));
}

export function clearStoredSession() {
    localStorage.removeItem(TOKEN_KEY);
    localStorage.removeItem(USER_KEY);
}

export class ApiError extends Error {
    constructor(message, status, errors = null) {
        super(message);
        this.name = 'ApiError';
        this.status = status;
        this.errors = errors;
    }
}

async function request(path, options = {}) {
    const { token } = getStoredSession();
    const headers = {
        Accept: 'application/json',
        ...(options.body ? { 'Content-Type': 'application/json' } : {}),
        ...(token ? { Authorization: `Bearer ${token}` } : {}),
        ...(options.headers || {}),
    };

    let response;
    try {
        response = await fetch(`${API_BASE}/api/${path.replace(/^\//, '')}`, {
            ...options,
            headers,
        });
    } catch {
        throw new ApiError('Tidak dapat terhubung ke server. Periksa apakah backend Laravel sedang berjalan.', 0);
    }

    if (response.status === 204) {
        return null;
    }

    let payload = null;
    try {
        payload = await response.json();
    } catch {
        payload = null;
    }

    if (!response.ok) {
        if (response.status === 401 && unauthorizedHandler && !options.skipAuthReset) {
            unauthorizedHandler();
        }
        const message = payload?.message || `Permintaan gagal dengan kode status ${response.status}.`;
        throw new ApiError(message, response.status, payload?.errors || null);
    }

    return payload;
}

export const api = {
    auth: {
        login(data) {
            return request('auth/login', {
                method: 'POST',
                body: JSON.stringify(data),
                skipAuthReset: true,
            });
        },
        register(data) {
            return request('auth/register', {
                method: 'POST',
                body: JSON.stringify(data),
                skipAuthReset: true,
            });
        },
        logout() {
            return request('auth/logout', { method: 'POST', skipAuthReset: true });
        },
    },
    dashboard: {
        summary() {
            return request('dashboard/summary');
        },
    },
    categories: {
        list() {
            return request('categories');
        },
        create(data) {
            return request('categories', { method: 'POST', body: JSON.stringify(data) });
        },
        update(id, data) {
            return request(`categories/${id}`, { method: 'PUT', body: JSON.stringify(data) });
        },
        delete(id) {
            return request(`categories/${id}`, { method: 'DELETE' });
        },
    },
    items: {
        list(page = 1) {
            return request(`items?page=${page}`);
        },
        create(data) {
            return request('items', { method: 'POST', body: JSON.stringify(data) });
        },
        update(id, data) {
            return request(`items/${id}`, { method: 'PUT', body: JSON.stringify(data) });
        },
        delete(id) {
            return request(`items/${id}`, { method: 'DELETE' });
        },
    },
    renters: {
        list(page = 1) {
            return request(`renters?page=${page}`);
        },
        create(data) {
            return request('renters', { method: 'POST', body: JSON.stringify(data) });
        },
        update(id, data) {
            return request(`renters/${id}`, { method: 'PUT', body: JSON.stringify(data) });
        },
        delete(id) {
            return request(`renters/${id}`, { method: 'DELETE' });
        },
    },
    rentals: {
        list(page = 1) {
            return request(`rentals?page=${page}`);
        },
        show(id) {
            return request(`rentals/${id}`);
        },
        create(data) {
            return request('rentals', { method: 'POST', body: JSON.stringify(data) });
        },
        returnRental(id, data) {
            return request(`rentals/${id}/return`, { method: 'PATCH', body: JSON.stringify(data) });
        },
    },
};
