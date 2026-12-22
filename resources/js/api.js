export async function api(url, { method = 'GET', body = null, headers = {} } = {}) {
    const token = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

    const response = await fetch(url, {
        method,
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': token,
            ...headers,
        },
        body: body === null ? undefined : JSON.stringify(body),
    });

    if (response.status === 204) {
        return { ok: true, status: 204, data: null };
    }

    let data = null;
    try {
        data = await response.json();
    } catch {
        data = null;
    }

    return { ok: response.ok, status: response.status, data };
}

window.api = api;
