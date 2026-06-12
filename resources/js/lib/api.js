async function parse(response) {
    const data = await response.json().catch(() => ({}));
    if (!response.ok) {
        const message = data.message || `Request failed (${response.status})`;
        const error = new Error(message);
        error.status = response.status;
        error.errors = data.errors || {};
        throw error;
    }
    return data;
}

export function getJson(url) {
    return fetch(url, { headers: { Accept: 'application/json' } }).then(parse);
}

export function postJson(url, body, headers = {}) {
    return fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', ...headers },
        body: JSON.stringify(body),
    }).then(parse);
}

export function postForm(url, formData) {
    return fetch(url, {
        method: 'POST',
        headers: { Accept: 'application/json' },
        body: formData,
    }).then(parse);
}

export function patchJson(url, body, headers = {}) {
    return fetch(url, {
        method: 'PATCH',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', ...headers },
        body: JSON.stringify(body),
    }).then(parse);
}
