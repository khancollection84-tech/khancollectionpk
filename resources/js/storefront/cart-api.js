// Thin fetch() client for the JSON cart / wishlist endpoints.
// Sends the CSRF token + Accept: application/json and turns every failure into a friendly red error toast.
import { showToast } from './toast';

const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';

function friendlyMessage(status, data) {
    if (status === 419) return 'Your session has expired. Please refresh the page and try again.';
    if (status === 429) return 'Too many requests. Please wait a moment and try again.';
    if (status === 422) {
        const first = data?.errors ? Object.values(data.errors).flat()[0] : null;
        return first || data?.message || 'That could not be completed. Please review your bag.';
    }
    if (status === 403) return data?.message || 'You cannot do that with this account.';
    if (status === 404) return 'That piece is no longer in your bag.';
    return 'Something went wrong. Please try again.';
}

export class ApiError extends Error {
    constructor(status, message) {
        super(message);
        this.status = status;
    }
}

export async function request(method, url, body) {
    let response;

    try {
        response = await fetch(url, {
            method,
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrf(),
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: body === undefined ? undefined : JSON.stringify(body),
        });
    } catch (networkError) {
        const message = 'You appear to be offline. Please check your connection.';
        showToast(message, 4200, { error: true });
        throw new ApiError(0, message);
    }

    if (response.ok) return response.json();

    const data = await response.json().catch(() => null);
    const message = friendlyMessage(response.status, data);
    showToast(message, response.status === 419 ? 6000 : 4200, { error: true });
    throw new ApiError(response.status, message);
}
