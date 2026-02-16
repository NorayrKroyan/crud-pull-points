export async function fetchJson(url, opts = {}) {
    const headers = { ...(opts.headers || {}) }

    let body = opts.body

    // If body is a plain object, send JSON
    if (body && typeof body === 'object' && !(body instanceof FormData)) {
        headers['Content-Type'] = headers['Content-Type'] || 'application/json'
        body = JSON.stringify(body)
    } else {
        headers['Content-Type'] = headers['Content-Type'] || 'application/json'
    }

    const res = await fetch(url, {
        ...opts,
        headers, // IMPORTANT: keep after ...opts
        body,
    })

    const text = await res.text()
    let data = null
    try { data = text ? JSON.parse(text) : null } catch { data = text }

    if (!res.ok) {
        const msg =
            (data && (data.message || data.error)) ||
            `HTTP ${res.status} ${res.statusText}`
        throw new Error(msg)
    }

    return data
}
