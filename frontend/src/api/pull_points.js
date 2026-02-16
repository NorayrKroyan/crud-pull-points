import { fetchJson } from '../utils/api'

// ✅ keep same host as the browser API you tested
const API = 'http://127.0.0.1:8000/api'

export function listPullPoints(showDeleted = false) {
    const qs = showDeleted ? '?show_deleted=1' : ''
    return fetchJson(`${API}/pull-points${qs}`)
}

export function createPullPoint(payload) {
    return fetchJson(`${API}/pull-points`, {
        method: 'POST',
        body: JSON.stringify(payload),   // ✅ FIX
    })
}

export function updatePullPoint(id, payload) {
    return fetchJson(`${API}/pull-points/${id}`, {
        method: 'PUT',
        body: JSON.stringify(payload),   // ✅ FIX
    })
}


export function softDeletePullPoint(id) {
    return fetchJson(`${API}/pull-points/${id}`, { method: 'DELETE' })
}

export function restorePullPoint(id) {
    return fetchJson(`${API}/pull-points/${id}/restore`, { method: 'POST' })
}

export function searchContacts(term = '') {
    const qs = `?q=${encodeURIComponent(term || '')}&limit=25`
    return fetchJson(`${API}/lookup/contacts${qs}`)
}

export function getContact(id) {
    return fetchJson(`${API}/lookup/contacts/${Number(id)}`)
}
