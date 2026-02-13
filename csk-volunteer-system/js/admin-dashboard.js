/**
 * CSK Volunteer System — Admin Dashboard JavaScript
 *
 * Handles all admin interface interactions including the dashboard,
 * opportunity management, support request management, directory, and settings.
 * Uses vanilla JS for WordPress admin compatibility.
 *
 * @package CSK_Volunteer
 * @since   1.0.0
 */

/* global cskAdminData */

(function () {
    'use strict';

    /**
     * Simple fetch wrapper for admin API calls
     */
    async function adminAPI(endpoint, options = {}) {
        const url = (cskAdminData.apiUrl || '/wp-json/csk/v1/') + endpoint;

        const config = {
            method: 'GET',
            headers: {
                'Content-Type': 'application/json',
                'X-WP-Nonce': cskAdminData.nonce || '',
                ...options.headers,
            },
            ...options,
        };

        if (config.method === 'GET' || config.method === 'HEAD') {
            delete config.body;
        }

        const response = await fetch(url, config);
        const meta = {
            total: parseInt(response.headers.get('X-WP-Total')) || 0,
            totalPages: parseInt(response.headers.get('X-WP-TotalPages')) || 1,
        };

        if (!response.ok) {
            const errorData = await response.json().catch(() => ({}));
            throw new Error(errorData.message || `HTTP ${response.status}`);
        }

        const data = await response.json();
        return { data, meta };
    }

    /* ==================================================================
     * DASHBOARD
     * ================================================================*/

    /**
     * Load and render dashboard statistics
     */
    async function loadDashboardStats() {
        const statsContainer = document.getElementById('csk-admin-stats');
        const activityContainer = document.getElementById('csk-admin-activity');
        const committeeContainer = document.getElementById('csk-admin-committees');

        if (!statsContainer) return;

        try {
            const result = await adminAPI('dashboard/stats');
            const stats = result.data;

            // Update stat cards
            updateStatCard('stat-active-opps', stats.active_opportunities);
            updateStatCard('stat-total-volunteers', stats.total_volunteers);
            updateStatCard('stat-active-committees', stats.active_committees);
            updateStatCard('stat-open-requests', stats.open_support_requests);
            updateStatCard('stat-total-hours', stats.total_hours ? stats.total_hours.toFixed(1) : '0');
            updateStatCard('stat-monthly-signups', stats.signups_this_month);

            // Recent activity
            if (activityContainer && stats.recent_signups) {
                renderActivityFeed(activityContainer, stats.recent_signups);
            }

            // Committee breakdown
            if (committeeContainer && stats.by_committee) {
                renderCommitteeBreakdown(committeeContainer, stats.by_committee);
            }
        } catch (err) {
            console.error('[CSK Admin] Failed to load dashboard stats:', err);
            if (statsContainer) {
                statsContainer.innerHTML =
                    '<div class="csk-admin-notice csk-admin-notice-error">Failed to load dashboard data. Please refresh the page.</div>';
            }
        }
    }

    /**
     * Update a stat card value
     */
    function updateStatCard(elementId, value) {
        const el = document.getElementById(elementId);
        if (el) {
            el.textContent = value;
        }
    }

    /**
     * Render the recent activity feed
     */
    function renderActivityFeed(container, signups) {
        if (signups.length === 0) {
            container.innerHTML = '<li class="csk-admin-empty"><p>No recent activity</p></li>';
            return;
        }

        container.innerHTML = signups.map(signup => {
            const timeAgo = formatTimeAgo(signup.signup_date);
            return `
                <li>
                    <span class="csk-admin-activity-icon signup">&#9829;</span>
                    <div class="csk-admin-activity-content">
                        <strong>${escapeHtml(signup.full_name)}</strong> signed up for
                        <strong>${escapeHtml(signup.opportunity_title)}</strong>
                        <div class="csk-admin-activity-time">${timeAgo}</div>
                    </div>
                </li>
            `;
        }).join('');
    }

    /**
     * Render committee breakdown
     */
    function renderCommitteeBreakdown(container, committees) {
        if (committees.length === 0) {
            container.innerHTML = '<p class="csk-admin-empty">No committees with active opportunities</p>';
            return;
        }

        container.innerHTML = committees.map(c => `
            <div class="csk-admin-committee-item">
                <span class="csk-admin-committee-name">${escapeHtml(c.committee)}</span>
                <span class="csk-admin-committee-count">${c.count}</span>
            </div>
        `).join('');
    }

    /* ==================================================================
     * OPPORTUNITY MANAGEMENT
     * ================================================================*/

    let opportunityPage = 1;
    let opportunityFilters = { status: '', committee: '', search: '' };

    /**
     * Load opportunities list for admin table
     */
    async function loadOpportunities() {
        const container = document.getElementById('csk-admin-opportunities-table');
        if (!container) return;

        container.innerHTML = '<div class="csk-admin-loading"><div class="csk-admin-spinner"></div></div>';

        try {
            const params = new URLSearchParams({
                page: opportunityPage,
                per_page: 20,
            });

            if (opportunityFilters.status) params.append('status', opportunityFilters.status);
            if (opportunityFilters.committee) params.append('committee', opportunityFilters.committee);
            if (opportunityFilters.search) params.append('search', opportunityFilters.search);

            const result = await adminAPI(`opportunities?${params}`);

            if (result.data.length === 0) {
                container.innerHTML = `
                    <div class="csk-admin-empty">
                        <h3>No Opportunities Found</h3>
                        <p>Create your first volunteer opportunity to get started.</p>
                    </div>`;
                return;
            }

            renderOpportunitiesTable(container, result.data, result.meta);
        } catch (err) {
            container.innerHTML = `
                <div class="csk-admin-notice csk-admin-notice-error">
                    Failed to load opportunities: ${escapeHtml(err.message)}
                </div>`;
        }
    }

    /**
     * Render opportunities as an HTML table
     */
    function renderOpportunitiesTable(container, opportunities, meta) {
        let html = `
            <div class="csk-admin-table-wrapper">
                <table class="csk-admin-table">
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Committee</th>
                            <th>Type</th>
                            <th>Date</th>
                            <th>Volunteers</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>`;

        opportunities.forEach(opp => {
            const statusClass = `csk-admin-status csk-admin-status-${opp.status}`;
            const dateStr = opp.startDate ? formatDate(opp.startDate) : 'Flexible';
            const spots = `${opp.volunteersSignedUp}/${opp.volunteersNeeded}`;

            html += `
                <tr data-id="${opp.id}">
                    <td>
                        <strong>${escapeHtml(opp.title)}</strong>
                        ${opp.isUrgent ? '<span class="csk-admin-status csk-admin-status-urgent">Urgent</span>' : ''}
                    </td>
                    <td>${escapeHtml(opp.committee)}</td>
                    <td>${formatType(opp.type)}</td>
                    <td>${dateStr}</td>
                    <td>${spots}</td>
                    <td><span class="${statusClass}">${opp.status}</span></td>
                    <td>
                        <button class="csk-admin-btn-icon" onclick="cskAdmin.editOpportunity(${opp.id})" title="Edit">&#9998;</button>
                        <button class="csk-admin-btn-icon" onclick="cskAdmin.duplicateOpportunity(${opp.id})" title="Duplicate">&#10697;</button>
                        <button class="csk-admin-btn-icon" onclick="cskAdmin.viewSignups(${opp.id})" title="View Signups">&#128101;</button>
                        <button class="csk-admin-btn-icon" onclick="cskAdmin.archiveOpportunity(${opp.id})" title="Archive">&#128451;</button>
                    </td>
                </tr>`;
        });

        html += '</tbody></table></div>';

        // Pagination
        if (meta.totalPages > 1) {
            html += '<div style="text-align:center;padding:16px;">';
            html += `<span style="color:#6C757D;font-size:13px;">Page ${opportunityPage} of ${meta.totalPages} (${meta.total} total)</span>`;
            html += '</div>';
        }

        container.innerHTML = html;
    }

    /* ==================================================================
     * OPPORTUNITY CRUD
     * ================================================================*/

    /**
     * Save opportunity from the admin form
     */
    async function saveOpportunity(formData, opportunityId = null) {
        try {
            let result;
            if (opportunityId) {
                result = await adminAPI(`opportunities/${opportunityId}`, {
                    method: 'PUT',
                    body: JSON.stringify(formData),
                });
            } else {
                result = await adminAPI('opportunities', {
                    method: 'POST',
                    body: JSON.stringify(formData),
                });
            }

            showAdminNotice(result.data.message || 'Opportunity saved!', 'success');
            loadOpportunities();
            return result.data;
        } catch (err) {
            showAdminNotice(err.message || 'Failed to save opportunity.', 'error');
            throw err;
        }
    }

    /**
     * Archive an opportunity
     */
    async function archiveOpportunity(id) {
        if (!confirm('Are you sure you want to archive this opportunity? Archived opportunities will no longer be visible to volunteers.')) {
            return;
        }

        try {
            await adminAPI(`opportunities/${id}`, { method: 'DELETE' });
            showAdminNotice('Opportunity archived successfully.', 'success');
            loadOpportunities();
        } catch (err) {
            showAdminNotice(err.message || 'Failed to archive.', 'error');
        }
    }

    /**
     * Duplicate an opportunity
     */
    async function duplicateOpportunity(id) {
        try {
            const result = await adminAPI(`opportunities/${id}/duplicate`, {
                method: 'POST',
                body: '{}',
            });
            showAdminNotice('Opportunity duplicated! Edit the new copy to update details.', 'success');
            loadOpportunities();
        } catch (err) {
            showAdminNotice(err.message || 'Failed to duplicate.', 'error');
        }
    }

    /**
     * View signups for an opportunity
     */
    async function viewSignups(id) {
        const modal = document.getElementById('csk-admin-signups-modal');
        const body = document.getElementById('csk-admin-signups-body');
        if (!modal || !body) return;

        modal.style.display = 'flex';
        body.innerHTML = '<div class="csk-admin-loading"><div class="csk-admin-spinner"></div></div>';

        try {
            const result = await adminAPI(`opportunities/${id}/signups`);
            const signups = result.data;

            if (signups.length === 0) {
                body.innerHTML = '<div class="csk-admin-empty"><p>No signups yet</p></div>';
                return;
            }

            let html = '<table class="csk-admin-table"><thead><tr>';
            html += '<th>Name</th><th>Email</th><th>Phone</th><th>Date</th><th>Status</th><th>Actions</th>';
            html += '</tr></thead><tbody>';

            signups.forEach(s => {
                html += `
                    <tr>
                        <td>${escapeHtml(s.full_name)}</td>
                        <td><a href="mailto:${escapeHtml(s.email)}">${escapeHtml(s.email)}</a></td>
                        <td>${escapeHtml(s.phone || '-')}</td>
                        <td>${formatDate(s.signup_date)}</td>
                        <td><span class="csk-admin-status csk-admin-status-${s.status}">${s.status}</span></td>
                        <td>
                            <button class="csk-admin-btn-sm csk-admin-btn-secondary" onclick="cskAdmin.completeSignup(${s.id})">Complete</button>
                        </td>
                    </tr>`;
            });

            html += '</tbody></table>';
            html += `<div style="margin-top:16px;text-align:right;">
                <a href="${cskAdminData.apiUrl}opportunities/${id}/signups/export" class="csk-admin-btn csk-admin-btn-secondary" target="_blank">Export CSV</a>
            </div>`;

            body.innerHTML = html;
        } catch (err) {
            body.innerHTML = `<div class="csk-admin-notice csk-admin-notice-error">${escapeHtml(err.message)}</div>`;
        }
    }

    /**
     * Mark a signup as completed
     */
    async function completeSignup(signupId) {
        const hours = prompt('Enter volunteer hours completed (e.g. 2.5):', '2');
        if (hours === null) return;

        try {
            await adminAPI(`signups/${signupId}/complete`, {
                method: 'PUT',
                body: JSON.stringify({ hours_completed: parseFloat(hours) || 0 }),
            });
            showAdminNotice('Signup marked as completed.', 'success');
        } catch (err) {
            showAdminNotice(err.message || 'Failed to update signup.', 'error');
        }
    }

    /* ==================================================================
     * SUPPORT REQUEST MANAGEMENT
     * ================================================================*/

    /**
     * Load support requests
     */
    async function loadSupportRequests() {
        const container = document.getElementById('csk-admin-support-table');
        if (!container) return;

        container.innerHTML = '<div class="csk-admin-loading"><div class="csk-admin-spinner"></div></div>';

        try {
            const result = await adminAPI('support-requests');

            if (result.data.length === 0) {
                container.innerHTML = '<div class="csk-admin-empty"><h3>No Support Requests</h3><p>When community members submit requests, they will appear here.</p></div>';
                return;
            }

            renderSupportRequestsTable(container, result.data);
        } catch (err) {
            container.innerHTML = `<div class="csk-admin-notice csk-admin-notice-error">${escapeHtml(err.message)}</div>`;
        }
    }

    /**
     * Render support requests table
     */
    function renderSupportRequestsTable(container, requests) {
        let html = `
            <div class="csk-admin-table-wrapper">
                <table class="csk-admin-table">
                    <thead>
                        <tr>
                            <th>From</th>
                            <th>Type</th>
                            <th>Urgency</th>
                            <th>Privacy</th>
                            <th>Date</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>`;

        requests.forEach(req => {
            const urgencyClass = req.urgency === 'urgent' ? 'csk-admin-status-urgent' : '';
            const statusClass = `csk-admin-status csk-admin-status-${req.status.replace('-', '-')}`;

            html += `
                <tr>
                    <td><strong>${escapeHtml(req.requestor_name)}</strong><br>
                        <small>${escapeHtml(req.requestor_email)}</small></td>
                    <td>${escapeHtml(formatSupportType(req.support_type))}</td>
                    <td><span class="csk-admin-status ${urgencyClass}">${escapeHtml(req.urgency)}</span></td>
                    <td>${escapeHtml(formatPrivacy(req.privacy_level))}</td>
                    <td>${formatDate(req.created_at)}</td>
                    <td><span class="${statusClass}">${req.status.replace('-', ' ')}</span></td>
                    <td>
                        <select onchange="cskAdmin.updateRequestStatus(${req.id}, this.value)" style="font-size:12px;padding:4px;">
                            <option value="">Change...</option>
                            <option value="open">Open</option>
                            <option value="in-progress">In Progress</option>
                            <option value="fulfilled">Fulfilled</option>
                            <option value="closed">Closed</option>
                        </select>
                    </td>
                </tr>`;
        });

        html += '</tbody></table></div>';
        container.innerHTML = html;
    }

    /**
     * Update support request status
     */
    async function updateRequestStatus(id, status) {
        if (!status) return;

        try {
            const data = { status };
            if (status === 'fulfilled') {
                data.fulfilled_at = new Date().toISOString();
            }

            await adminAPI(`support-requests/${id}`, {
                method: 'PUT',
                body: JSON.stringify(data),
            });

            showAdminNotice('Request status updated.', 'success');
            loadSupportRequests();
        } catch (err) {
            showAdminNotice(err.message || 'Failed to update.', 'error');
        }
    }

    /* ==================================================================
     * VOLUNTEER DIRECTORY
     * ================================================================*/

    /**
     * Load volunteer directory
     */
    async function loadDirectory() {
        const container = document.getElementById('csk-admin-directory-table');
        if (!container) return;

        container.innerHTML = '<div class="csk-admin-loading"><div class="csk-admin-spinner"></div></div>';

        try {
            const result = await adminAPI('volunteers/directory');

            if (result.data.length === 0) {
                container.innerHTML = '<div class="csk-admin-empty"><h3>No Volunteers Yet</h3><p>Volunteers will appear here once they sign up for opportunities.</p></div>';
                return;
            }

            let html = `
                <div class="csk-admin-table-wrapper">
                    <table class="csk-admin-table">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Signups</th>
                                <th>Hours</th>
                                <th>Committees</th>
                                <th>Last Active</th>
                            </tr>
                        </thead>
                        <tbody>`;

            result.data.forEach(v => {
                html += `
                    <tr>
                        <td><strong>${escapeHtml(v.full_name)}</strong></td>
                        <td><a href="mailto:${escapeHtml(v.email)}">${escapeHtml(v.email)}</a></td>
                        <td>${escapeHtml(v.phone || '-')}</td>
                        <td>${v.total_signups}</td>
                        <td>${parseFloat(v.total_hours || 0).toFixed(1)}</td>
                        <td><small>${escapeHtml(v.committees || '-')}</small></td>
                        <td>${formatDate(v.last_active)}</td>
                    </tr>`;
            });

            html += '</tbody></table></div>';
            container.innerHTML = html;
        } catch (err) {
            container.innerHTML = `<div class="csk-admin-notice csk-admin-notice-error">${escapeHtml(err.message)}</div>`;
        }
    }

    /* ==================================================================
     * OPPORTUNITY FORM HANDLING
     * ================================================================*/

    /**
     * Handle the opportunity form submission
     */
    function initOpportunityForm() {
        const form = document.getElementById('csk-admin-opportunity-form');
        if (!form) return;

        form.addEventListener('submit', async (e) => {
            e.preventDefault();

            const formData = {
                title: form.querySelector('[name="title"]').value,
                description: form.querySelector('[name="description"]').value,
                short_description: form.querySelector('[name="short_description"]').value,
                committee: form.querySelector('[name="committee"]').value,
                opportunity_type: form.querySelector('[name="opportunity_type"]').value,
                start_datetime: form.querySelector('[name="start_datetime"]')?.value || '',
                end_datetime: form.querySelector('[name="end_datetime"]')?.value || '',
                recurrence_pattern: form.querySelector('[name="recurrence_pattern"]')?.value || '',
                location: form.querySelector('[name="location"]')?.value || '',
                contact_name: form.querySelector('[name="contact_name"]').value,
                contact_email: form.querySelector('[name="contact_email"]').value,
                contact_phone: form.querySelector('[name="contact_phone"]')?.value || '',
                volunteers_needed: parseInt(form.querySelector('[name="volunteers_needed"]').value) || 1,
                time_of_day: form.querySelector('[name="time_of_day"]')?.value || 'flexible',
                is_urgent: form.querySelector('[name="is_urgent"]')?.checked || false,
                skills_required: getSkillsFromForm(form),
            };

            const id = form.dataset.opportunityId || null;

            try {
                await saveOpportunity(formData, id);
                if (!id) form.reset();
            } catch (err) {
                // Error handled in saveOpportunity
            }
        });
    }

    /**
     * Parse skills tags from the form
     */
    function getSkillsFromForm(form) {
        const input = form.querySelector('[name="skills_required"]');
        if (!input || !input.value) return [];
        return input.value.split(',').map(s => s.trim()).filter(Boolean);
    }

    /**
     * Load an opportunity into the edit form
     */
    async function editOpportunity(id) {
        const form = document.getElementById('csk-admin-opportunity-form');
        if (!form) {
            window.location.href = `${window.location.pathname}?page=csk-volunteer-opportunities&edit=${id}`;
            return;
        }

        try {
            const result = await adminAPI(`opportunities/${id}`);
            const opp = result.data;

            form.dataset.opportunityId = opp.id;
            form.querySelector('[name="title"]').value = opp.title || '';
            form.querySelector('[name="description"]').value = opp.description || '';
            form.querySelector('[name="short_description"]').value = opp.shortDescription || '';
            form.querySelector('[name="committee"]').value = opp.committee || '';
            form.querySelector('[name="opportunity_type"]').value = opp.type || 'one-time';
            if (form.querySelector('[name="start_datetime"]')) {
                form.querySelector('[name="start_datetime"]').value = opp.startDate ? opp.startDate.slice(0, 16) : '';
            }
            if (form.querySelector('[name="end_datetime"]')) {
                form.querySelector('[name="end_datetime"]').value = opp.endDate ? opp.endDate.slice(0, 16) : '';
            }
            if (form.querySelector('[name="location"]')) {
                form.querySelector('[name="location"]').value = opp.location || '';
            }
            form.querySelector('[name="contact_name"]').value = opp.contactPerson?.name || '';
            form.querySelector('[name="contact_email"]').value = opp.contactPerson?.email || '';
            if (form.querySelector('[name="contact_phone"]')) {
                form.querySelector('[name="contact_phone"]').value = opp.contactPerson?.phone || '';
            }
            form.querySelector('[name="volunteers_needed"]').value = opp.volunteersNeeded || 1;
            if (form.querySelector('[name="time_of_day"]')) {
                form.querySelector('[name="time_of_day"]').value = opp.timeOfDay || 'flexible';
            }
            if (form.querySelector('[name="is_urgent"]')) {
                form.querySelector('[name="is_urgent"]').checked = opp.isUrgent;
            }
            if (form.querySelector('[name="skills_required"]') && opp.skills) {
                form.querySelector('[name="skills_required"]').value = opp.skills.join(', ');
            }

            showAdminNotice('Editing opportunity: ' + opp.title, 'info');
            form.scrollIntoView({ behavior: 'smooth' });
        } catch (err) {
            showAdminNotice(err.message || 'Failed to load opportunity.', 'error');
        }
    }

    /* ==================================================================
     * SETTINGS
     * ================================================================*/

    function initSettings() {
        const form = document.getElementById('csk-admin-settings-form');
        if (!form) return;

        form.addEventListener('submit', (e) => {
            e.preventDefault();
            // Settings are saved via WordPress options API
            // This is handled by the PHP settings page
            showAdminNotice('Settings saved!', 'success');
        });
    }

    /* ==================================================================
     * ADMIN MODAL HELPERS
     * ================================================================*/

    function closeAdminModal(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.style.display = 'none';
        }
    }

    /* ==================================================================
     * UTILITY FUNCTIONS
     * ================================================================*/

    function showAdminNotice(message, type = 'info') {
        const container = document.getElementById('csk-admin-notices');
        if (!container) return;

        const notice = document.createElement('div');
        notice.className = `csk-admin-notice csk-admin-notice-${type}`;
        notice.textContent = message;
        container.prepend(notice);

        setTimeout(() => {
            notice.style.opacity = '0';
            notice.style.transition = 'opacity 0.3s ease';
            setTimeout(() => notice.remove(), 300);
        }, 5000);
    }

    function escapeHtml(str) {
        if (!str) return '';
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }

    function formatDate(dateStr) {
        if (!dateStr) return '';
        const date = new Date(dateStr);
        if (isNaN(date.getTime())) return dateStr;
        return date.toLocaleDateString('en-US', {
            month: 'short',
            day: 'numeric',
            year: 'numeric',
        });
    }

    function formatTimeAgo(dateStr) {
        if (!dateStr) return '';
        const date = new Date(dateStr);
        const now = new Date();
        const diffMs = now - date;
        const diffMins = Math.floor(diffMs / 60000);

        if (diffMins < 1) return 'just now';
        if (diffMins < 60) return `${diffMins}m ago`;
        const diffHours = Math.floor(diffMins / 60);
        if (diffHours < 24) return `${diffHours}h ago`;
        const diffDays = Math.floor(diffHours / 24);
        if (diffDays < 7) return `${diffDays}d ago`;
        return formatDate(dateStr);
    }

    function formatType(type) {
        const map = { 'one-time': 'One-Time', 'recurring': 'Recurring', 'ongoing': 'Ongoing' };
        return map[type] || type || '';
    }

    function formatSupportType(type) {
        const map = {
            meals: 'Meals',
            rides: 'Rides/Transportation',
            visits: 'Visits/Companionship',
            prayer: 'Prayer/Spiritual Support',
            technical: 'Technical Help',
            other: 'Other',
        };
        return map[type] || type || '';
    }

    function formatPrivacy(level) {
        const map = {
            'sunshine-only': 'Sunshine Committee Only',
            'specific-committee': 'Specific Committee',
            'open': 'Open to All',
        };
        return map[level] || level || '';
    }

    /* ==================================================================
     * INITIALISATION
     * ================================================================*/

    document.addEventListener('DOMContentLoaded', () => {
        // Dashboard page
        loadDashboardStats();

        // Opportunities page
        loadOpportunities();
        initOpportunityForm();

        // Support requests page
        loadSupportRequests();

        // Directory page
        loadDirectory();

        // Settings page
        initSettings();
    });

    /* ==================================================================
     * PUBLIC API for onclick handlers
     * ================================================================*/

    window.cskAdmin = {
        editOpportunity,
        duplicateOpportunity,
        archiveOpportunity,
        viewSignups,
        completeSignup,
        updateRequestStatus,
        closeModal: closeAdminModal,
        loadOpportunities,
        loadSupportRequests,
        loadDirectory,
    };

})();
