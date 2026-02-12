/**
 * CSK Volunteer System — API Helper
 *
 * Centralised HTTP client for all REST API interactions.
 * Handles authentication (WordPress nonces), error handling,
 * caching, and request debouncing.
 *
 * @package CSK_Volunteer
 * @since   1.0.0
 */

/* global cskData */

(function () {
    'use strict';

    /**
     * Simple in-memory cache with TTL (5 minutes default)
     */
    const cache = new Map();
    const CACHE_TTL = 5 * 60 * 1000; // 5 minutes

    /**
     * Core fetch wrapper with auth headers and error handling
     *
     * @param {string} endpoint - Relative endpoint path (e.g. 'opportunities')
     * @param {Object} options  - Fetch options override
     * @returns {Promise<Object>} Parsed JSON response
     */
    async function apiRequest(endpoint, options = {}) {
        const url = (cskData.apiUrl || '/wp-json/csk/v1/') + endpoint;

        const defaultHeaders = {
            'Content-Type': 'application/json',
            'X-WP-Nonce': cskData.nonce || '',
        };

        const config = {
            method: 'GET',
            headers: { ...defaultHeaders, ...options.headers },
            ...options,
        };

        // Don't set Content-Type for GET/HEAD
        if (config.method === 'GET' || config.method === 'HEAD') {
            delete config.body;
        }

        try {
            const response = await fetch(url, config);

            // Extract pagination headers before parsing
            const meta = {
                total: parseInt(response.headers.get('X-WP-Total')) || 0,
                totalPages: parseInt(response.headers.get('X-WP-TotalPages')) || 1,
            };

            if (!response.ok) {
                const errorData = await response.json().catch(() => ({}));
                const error = new Error(errorData.message || `HTTP ${response.status}`);
                error.status = response.status;
                error.code = errorData.code || 'unknown';
                throw error;
            }

            const data = await response.json();

            return { data, meta };
        } catch (err) {
            console.error(`[CSK API] ${config.method} ${endpoint}:`, err.message);
            throw err;
        }
    }

    /**
     * GET request with optional caching
     *
     * @param {string}  endpoint    - API endpoint
     * @param {Object}  params      - Query parameters
     * @param {boolean} useCache    - Whether to use cache (default true for GET)
     * @returns {Promise<Object>}
     */
    async function get(endpoint, params = {}, useCache = true) {
        // Build query string
        const queryParts = [];
        Object.entries(params).forEach(([key, value]) => {
            if (value !== undefined && value !== null && value !== '') {
                queryParts.push(`${encodeURIComponent(key)}=${encodeURIComponent(value)}`);
            }
        });
        const query = queryParts.length > 0 ? '?' + queryParts.join('&') : '';
        const fullEndpoint = endpoint + query;

        // Check cache
        if (useCache) {
            const cached = cache.get(fullEndpoint);
            if (cached && (Date.now() - cached.timestamp) < CACHE_TTL) {
                return cached.value;
            }
        }

        const result = await apiRequest(fullEndpoint);

        // Store in cache
        if (useCache) {
            cache.set(fullEndpoint, { value: result, timestamp: Date.now() });
        }

        return result;
    }

    /**
     * POST request
     *
     * @param {string} endpoint - API endpoint
     * @param {Object} data     - Request body
     * @returns {Promise<Object>}
     */
    async function post(endpoint, data = {}) {
        invalidateCache(endpoint);
        return apiRequest(endpoint, {
            method: 'POST',
            body: JSON.stringify(data),
        });
    }

    /**
     * PUT request
     *
     * @param {string} endpoint - API endpoint
     * @param {Object} data     - Request body
     * @returns {Promise<Object>}
     */
    async function put(endpoint, data = {}) {
        invalidateCache(endpoint);
        return apiRequest(endpoint, {
            method: 'PUT',
            body: JSON.stringify(data),
        });
    }

    /**
     * DELETE request
     *
     * @param {string} endpoint - API endpoint
     * @param {Object} data     - Optional request body
     * @returns {Promise<Object>}
     */
    async function del(endpoint, data = {}) {
        invalidateCache(endpoint);
        const options = { method: 'DELETE' };
        if (Object.keys(data).length > 0) {
            options.body = JSON.stringify(data);
        }
        return apiRequest(endpoint, options);
    }

    /**
     * Invalidate cache entries matching a prefix
     *
     * @param {string} prefix - Endpoint prefix to match
     */
    function invalidateCache(prefix) {
        const baseEndpoint = prefix.split('?')[0];
        for (const key of cache.keys()) {
            if (key.startsWith(baseEndpoint) || key.includes(baseEndpoint)) {
                cache.delete(key);
            }
        }
    }

    /**
     * Clear the entire cache
     */
    function clearCache() {
        cache.clear();
    }

    /**
     * Debounce utility
     *
     * @param {Function} fn    - Function to debounce
     * @param {number}   delay - Delay in ms (default 300)
     * @returns {Function}
     */
    function debounce(fn, delay = 300) {
        let timer;
        return function (...args) {
            clearTimeout(timer);
            timer = setTimeout(() => fn.apply(this, args), delay);
        };
    }

    /* ==================================================================
     * CONVENIENCE METHODS — Opportunity Endpoints
     * ================================================================*/

    const opportunities = {
        list: (params) => get('opportunities', params),
        get: (id) => get(`opportunities/${id}`, {}, false),
        create: (data) => post('opportunities', data),
        update: (id, data) => put(`opportunities/${id}`, data),
        delete: (id, hard = false) => del(`opportunities/${id}`, { hard }),
        duplicate: (id, overrides = {}) => post(`opportunities/${id}/duplicate`, overrides),
    };

    /* ==================================================================
     * CONVENIENCE METHODS — Signup Endpoints
     * ================================================================*/

    const signups = {
        signup: (opportunityId, data) => post(`opportunities/${opportunityId}/signup`, data),
        list: (opportunityId, status) => get(`opportunities/${opportunityId}/signups`, { status }, false),
        cancel: (signupId) => del(`signups/${signupId}`),
        complete: (signupId, hours) => put(`signups/${signupId}/complete`, { hours_completed: hours }),
        export: (opportunityId) => get(`opportunities/${opportunityId}/signups/export`, {}, false),
    };

    /* ==================================================================
     * CONVENIENCE METHODS — Support Request Endpoints
     * ================================================================*/

    const supportRequests = {
        create: (data) => post('support-requests', data),
        list: (params) => get('support-requests', params, false),
        update: (id, data) => put(`support-requests/${id}`, data),
    };

    /* ==================================================================
     * CONVENIENCE METHODS — Preference Endpoints
     * ================================================================*/

    const preferences = {
        get: (email) => get('preferences', { email }),
        save: (data) => post('preferences', data),
    };

    /* ==================================================================
     * CONVENIENCE METHODS — Template Endpoints
     * ================================================================*/

    const templates = {
        list: (committee) => get('templates', { committee }),
        save: (data) => post('templates', data),
        delete: (id) => del(`templates/${id}`),
        createOpportunity: (id, overrides) => post(`templates/${id}/create-opportunity`, overrides),
    };

    /* ==================================================================
     * CONVENIENCE METHODS — Dashboard Endpoints
     * ================================================================*/

    const dashboard = {
        stats: () => get('dashboard/stats', {}, false),
        directory: (params) => get('volunteers/directory', params, false),
        committees: () => get('committees'),
    };

    /* ==================================================================
     * EXPORT PUBLIC API
     * ================================================================*/

    window.cskAPI = {
        get,
        post,
        put,
        del,
        debounce,
        clearCache,
        invalidateCache,
        opportunities,
        signups,
        supportRequests,
        preferences,
        templates,
        dashboard,
    };

})();
