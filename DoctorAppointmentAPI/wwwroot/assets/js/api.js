const API_BASE_URL = '/api';

const api = {
    get: async (url) => {
        const token = localStorage.getItem('token');
        const headers = {
            'Content-Type': 'application/json'
        };
        if (token) {
            headers['Authorization'] = `Bearer ${token}`;
        }
        const response = await fetch(`${API_BASE_URL}${url}`, { headers });
        if (response.status === 401) {
            localStorage.removeItem('token');
            localStorage.removeItem('user');
            window.location.href = '/login.html';
        }
        return response.json();
    },

    post: async (url, data) => {
        const token = localStorage.getItem('token');
        const headers = {
            'Content-Type': 'application/json'
        };
        if (token) {
            headers['Authorization'] = `Bearer ${token}`;
        }
        const response = await fetch(`${API_BASE_URL}${url}`, {
            method: 'POST',
            headers,
            body: JSON.stringify(data)
        });
        if (response.status === 401) {
            localStorage.removeItem('token');
            localStorage.removeItem('user');
            window.location.href = '/login.html';
        }
        return response.json();
    },

    put: async (url, data) => {
        const token = localStorage.getItem('token');
        const headers = {
            'Content-Type': 'application/json'
        };
        if (token) {
            headers['Authorization'] = `Bearer ${token}`;
        }
        const response = await fetch(`${API_BASE_URL}${url}`, {
            method: 'PUT',
            headers,
            body: JSON.stringify(data)
        });
        if (response.status === 401) {
            api.logout();
        }
        return response.json();
    },

    delete: async (url) => {
        const token = localStorage.getItem('token');
        const headers = {
            'Content-Type': 'application/json'
        };
        if (token) {
            headers['Authorization'] = `Bearer ${token}`;
        }
        const response = await fetch(`${API_BASE_URL}${url}`, {
            method: 'DELETE',
            headers
        });
        if (response.status === 401) {
            api.logout();
        }
        return response.json();
    },

    logout: () => {
        localStorage.removeItem('token');
        localStorage.removeItem('user');
        window.location.href = '/login.html';
    },

    getUser: () => {
        const user = localStorage.getItem('user');
        return user ? JSON.parse(user) : null;
    },

    isLoggedIn: () => {
        return !!localStorage.getItem('token');
    },

    guard: (role) => {
        if (!api.isLoggedIn()) {
            window.location.href = '/login.html';
            return null;
        }
        const user = api.getUser();
        if (role && user.role !== role && user.userType !== role) {
            window.location.href = '/index.html';
            return null;
        }
        return user;
    },

    formatDate: (dateStr) => {
        if (!dateStr) return '—';
        const d = new Date(dateStr);
        return d.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' });
    },

    formatTime: (timeStr) => {
        if (!timeStr) return '—';
        // Handle "HH:mm:ss"
        const parts = timeStr.split(':');
        if (parts.length < 2) return timeStr;
        let [h, m] = parts;
        h = parseInt(h);
        const ampm = h >= 12 ? 'PM' : 'AM';
        h = h % 12 || 12;
        return `${h}:${m} ${ampm}`;
    }
};

// Deprecated: use api.guard instead
function checkAuth(role) {
    return api.guard(role);
}
