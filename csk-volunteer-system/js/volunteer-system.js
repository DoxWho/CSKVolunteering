/**
 * CSK Volunteer System — Frontend Application
 *
 * Uses Alpine.js for reactive data binding. Manages opportunity browsing,
 * filtering, detail views, signup forms, support requests, and preferences.
 *
 * @package CSK_Volunteer
 * @since   1.0.0
 */

/* global Alpine, cskData, cskAPI */

document.addEventListener('alpine:init', () => {

    /* ==================================================================
     * MAIN VOLUNTEER SYSTEM COMPONENT
     * ================================================================*/

    Alpine.data('volunteerSystem', () => ({

        // ---- State ----
        activeView: 'browse', // browse | support | preferences
        opportunities: [],
        loading: false,
        error: null,
        successMessage: null,

        // ---- Filters ----
        filters: {
            committee: '',
            type: '',
            timeOfDay: '',
            dayType: '',
            urgentOnly: false,
            search: '',
        },
        filtersVisible: false, // mobile toggle

        // ---- Committees ----
        committees: cskData.committees || [],

        // ---- Pagination ----
        currentPage: 1,
        perPage: 20,
        totalPages: 1,
        totalItems: 0,

        // ---- Detail Modal ----
        showDetailModal: false,
        selectedOpportunity: null,
        detailLoading: false,

        // ---- Signup Modal ----
        showSignupModal: false,
        signupLoading: false,
        signupForm: {
            full_name: '',
            email: '',
            phone: '',
            availability_notes: '',
            special_skills: '',
            preferred_contact: 'email',
        },
        signupErrors: {},

        // ---- Search debounce ----
        _searchDebounce: null,

        /* ---------------------------------------------------------------
         * INIT
         * -------------------------------------------------------------*/

        init() {
            // Pre-fill from logged-in user
            if (cskData.isLoggedIn && cskData.currentUser) {
                this.signupForm.full_name = cskData.currentUser.display_name || '';
                this.signupForm.email = cskData.currentUser.user_email || '';
            }

            this.loadOpportunities();

            // Listen for escape key to close modals
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    this.closeModals();
                }
            });
        },

        /* ---------------------------------------------------------------
         * OPPORTUNITY LOADING
         * -------------------------------------------------------------*/

        async loadOpportunities() {
            this.loading = true;
            this.error = null;

            try {
                const params = {
                    page: this.currentPage,
                    per_page: this.perPage,
                };

                // Apply active filters
                if (this.filters.committee) params.committee = this.filters.committee;
                if (this.filters.type) params.type = this.filters.type;
                if (this.filters.timeOfDay) params.time_of_day = this.filters.timeOfDay;
                if (this.filters.dayType) params.day_type = this.filters.dayType;
                if (this.filters.urgentOnly) params.urgent_only = true;
                if (this.filters.search) params.search = this.filters.search;

                const result = await cskAPI.opportunities.list(params);

                this.opportunities = result.data;
                this.totalPages = result.meta.totalPages;
                this.totalItems = result.meta.total;
            } catch (err) {
                this.error = err.message || 'Failed to load opportunities. Please try again.';
            } finally {
                this.loading = false;
            }
        },

        /* ---------------------------------------------------------------
         * FILTERING
         * -------------------------------------------------------------*/

        applyFilters() {
            this.currentPage = 1;
            this.loadOpportunities();
        },

        clearFilters() {
            this.filters = {
                committee: '',
                type: '',
                timeOfDay: '',
                dayType: '',
                urgentOnly: false,
                search: '',
            };
            this.applyFilters();
        },

        onSearchInput() {
            clearTimeout(this._searchDebounce);
            this._searchDebounce = setTimeout(() => {
                this.applyFilters();
            }, 300);
        },

        toggleUrgentOnly() {
            this.filters.urgentOnly = !this.filters.urgentOnly;
            this.applyFilters();
        },

        get hasActiveFilters() {
            return (
                this.filters.committee ||
                this.filters.type ||
                this.filters.timeOfDay ||
                this.filters.dayType ||
                this.filters.urgentOnly ||
                this.filters.search
            );
        },

        toggleFilters() {
            this.filtersVisible = !this.filtersVisible;
        },

        /* ---------------------------------------------------------------
         * DETAIL VIEW
         * -------------------------------------------------------------*/

        async openDetail(opportunityId) {
            this.detailLoading = true;
            this.showDetailModal = true;
            this.error = null;

            try {
                const result = await cskAPI.opportunities.get(opportunityId);
                this.selectedOpportunity = result.data;
            } catch (err) {
                this.error = err.message || 'Failed to load details.';
                this.showDetailModal = false;
            } finally {
                this.detailLoading = false;
            }
        },

        /* ---------------------------------------------------------------
         * SIGNUP
         * -------------------------------------------------------------*/

        openSignup(opportunity) {
            this.selectedOpportunity = opportunity;
            this.showSignupModal = true;
            this.showDetailModal = false;
            this.signupErrors = {};
            this.error = null;

            // Re-fill from user
            if (cskData.isLoggedIn && cskData.currentUser) {
                if (!this.signupForm.full_name) {
                    this.signupForm.full_name = cskData.currentUser.display_name || '';
                }
                if (!this.signupForm.email) {
                    this.signupForm.email = cskData.currentUser.user_email || '';
                }
            }
        },

        validateSignupForm() {
            const errors = {};

            if (!this.signupForm.full_name.trim()) {
                errors.full_name = 'Please enter your name.';
            }

            if (!this.signupForm.email.trim()) {
                errors.email = 'Please enter your email address.';
            } else if (!this.isValidEmail(this.signupForm.email)) {
                errors.email = 'Please enter a valid email address.';
            }

            this.signupErrors = errors;
            return Object.keys(errors).length === 0;
        },

        async submitSignup() {
            if (!this.validateSignupForm()) return;

            this.signupLoading = true;
            this.error = null;

            try {
                const result = await cskAPI.signups.signup(
                    this.selectedOpportunity.id,
                    {
                        full_name: this.signupForm.full_name.trim(),
                        email: this.signupForm.email.trim(),
                        phone: this.signupForm.phone.trim(),
                        availability_notes: this.signupForm.availability_notes.trim(),
                        special_skills: this.signupForm.special_skills.trim(),
                        preferred_contact: this.signupForm.preferred_contact,
                    }
                );

                this.showToast(result.data.message || 'Thank you for signing up!', 'success');
                this.showSignupModal = false;
                this.resetSignupForm();

                // Reload to update counts
                cskAPI.clearCache();
                this.loadOpportunities();
            } catch (err) {
                if (err.code === 'duplicate') {
                    this.signupErrors.email = err.message;
                } else {
                    this.error = err.message || 'Something went wrong. Please try again.';
                }
            } finally {
                this.signupLoading = false;
            }
        },

        resetSignupForm() {
            this.signupForm = {
                full_name: cskData.currentUser?.display_name || '',
                email: cskData.currentUser?.user_email || '',
                phone: '',
                availability_notes: '',
                special_skills: '',
                preferred_contact: 'email',
            };
            this.signupErrors = {};
        },

        /* ---------------------------------------------------------------
         * PAGINATION
         * -------------------------------------------------------------*/

        goToPage(page) {
            if (page < 1 || page > this.totalPages || page === this.currentPage) return;
            this.currentPage = page;
            this.loadOpportunities();

            // Scroll to top of the component
            const el = document.getElementById('csk-volunteer-system');
            if (el) {
                el.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        },

        get paginationPages() {
            const pages = [];
            const total = this.totalPages;
            const current = this.currentPage;

            if (total <= 7) {
                for (let i = 1; i <= total; i++) pages.push(i);
            } else {
                pages.push(1);
                if (current > 3) pages.push('...');
                for (let i = Math.max(2, current - 1); i <= Math.min(total - 1, current + 1); i++) {
                    pages.push(i);
                }
                if (current < total - 2) pages.push('...');
                pages.push(total);
            }

            return pages;
        },

        /* ---------------------------------------------------------------
         * MODALS
         * -------------------------------------------------------------*/

        closeModals() {
            this.showDetailModal = false;
            this.showSignupModal = false;
        },

        /* ---------------------------------------------------------------
         * TOAST NOTIFICATIONS
         * -------------------------------------------------------------*/

        showToast(message, type = 'success') {
            const toast = document.createElement('div');
            toast.className = type === 'success' ? 'csk-success-toast' : 'csk-error-toast';
            toast.setAttribute('role', 'alert');
            toast.textContent = message;
            document.body.appendChild(toast);

            requestAnimationFrame(() => {
                toast.classList.add('show');
            });

            setTimeout(() => {
                toast.classList.remove('show');
                setTimeout(() => toast.remove(), 300);
            }, 5000);
        },

        /* ---------------------------------------------------------------
         * FORMATTING HELPERS
         * -------------------------------------------------------------*/

        formatDate(dateString) {
            if (!dateString) return '';
            const date = new Date(dateString);
            if (isNaN(date.getTime())) return dateString;
            return date.toLocaleDateString('en-US', {
                weekday: 'short',
                month: 'short',
                day: 'numeric',
                year: 'numeric',
            });
        },

        formatDateTime(dateString) {
            if (!dateString) return '';
            const date = new Date(dateString);
            if (isNaN(date.getTime())) return dateString;
            return date.toLocaleDateString('en-US', {
                weekday: 'long',
                month: 'long',
                day: 'numeric',
                year: 'numeric',
                hour: 'numeric',
                minute: '2-digit',
            });
        },

        formatTimeAgo(dateString) {
            if (!dateString) return '';
            const date = new Date(dateString);
            const now = new Date();
            const diffMs = now - date;
            const diffMins = Math.floor(diffMs / 60000);

            if (diffMins < 1) return 'just now';
            if (diffMins < 60) return `${diffMins}m ago`;
            const diffHours = Math.floor(diffMins / 60);
            if (diffHours < 24) return `${diffHours}h ago`;
            const diffDays = Math.floor(diffHours / 24);
            if (diffDays < 7) return `${diffDays}d ago`;
            return this.formatDate(dateString);
        },

        formatType(type) {
            const map = {
                'one-time': 'One-Time',
                'recurring': 'Recurring',
                'ongoing': 'Ongoing',
            };
            return map[type] || type;
        },

        formatTimeOfDay(tod) {
            const map = {
                'morning': 'Morning',
                'afternoon': 'Afternoon',
                'evening': 'Evening',
                'flexible': 'Flexible',
            };
            return map[tod] || tod || 'Flexible';
        },

        spotsPercentage(opp) {
            if (!opp.volunteersNeeded || opp.volunteersNeeded === 0) return 0;
            return Math.min(100, Math.round((opp.volunteersSignedUp / opp.volunteersNeeded) * 100));
        },

        progressBarClass(opp) {
            const pct = this.spotsPercentage(opp);
            if (pct >= 100) return 'full';
            if (pct >= 80) return 'almost-full';
            return '';
        },

        getInitials(name) {
            if (!name) return '?';
            return name
                .split(' ')
                .map((n) => n[0])
                .join('')
                .toUpperCase()
                .substring(0, 2);
        },

        isValidEmail(email) {
            return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
        },
    }));

    /* ==================================================================
     * SUPPORT REQUEST FORM COMPONENT
     * ================================================================*/

    Alpine.data('supportRequestForm', () => ({

        loading: false,
        submitted: false,
        error: null,

        form: {
            requestor_name: '',
            requestor_email: '',
            requestor_phone: '',
            support_type: '',
            support_type_other: '',
            urgency: 'routine',
            duration: '',
            privacy_level: 'sunshine-only',
            specific_committee: '',
            details: '',
            best_times: '',
            preferred_contact: 'email',
        },

        errors: {},

        init() {
            if (cskData.isLoggedIn && cskData.currentUser) {
                this.form.requestor_name = cskData.currentUser.display_name || '';
                this.form.requestor_email = cskData.currentUser.user_email || '';
            }
        },

        selectSupportType(type) {
            this.form.support_type = type;
            if (this.errors.support_type) delete this.errors.support_type;
        },

        selectUrgency(urgency) {
            this.form.urgency = urgency;
        },

        selectDuration(duration) {
            this.form.duration = duration;
            if (this.errors.duration) delete this.errors.duration;
        },

        validate() {
            const errors = {};

            if (!this.form.requestor_name.trim()) {
                errors.requestor_name = 'Please enter your name.';
            }
            if (!this.form.requestor_email.trim()) {
                errors.requestor_email = 'Please enter your email.';
            } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(this.form.requestor_email)) {
                errors.requestor_email = 'Please enter a valid email address.';
            }
            if (!this.form.support_type) {
                errors.support_type = 'Please select the type of support you need.';
            }
            if (this.form.support_type === 'other' && !this.form.support_type_other.trim()) {
                errors.support_type_other = 'Please describe the type of support you need.';
            }
            if (!this.form.duration) {
                errors.duration = 'Please select the expected duration.';
            }
            if (!this.form.details.trim()) {
                errors.details = 'Please provide some details about your request.';
            }

            this.errors = errors;
            return Object.keys(errors).length === 0;
        },

        async submitRequest() {
            if (!this.validate()) return;

            this.loading = true;
            this.error = null;

            try {
                const payload = { ...this.form };
                // Trim all string values
                Object.keys(payload).forEach((key) => {
                    if (typeof payload[key] === 'string') {
                        payload[key] = payload[key].trim();
                    }
                });

                const result = await cskAPI.supportRequests.create(payload);
                this.submitted = true;
                this.successMessage = result.data.message;
            } catch (err) {
                this.error = err.message || 'Something went wrong. Please try again.';
            } finally {
                this.loading = false;
            }
        },

        resetForm() {
            this.submitted = false;
            this.error = null;
            this.errors = {};
            this.form = {
                requestor_name: cskData.currentUser?.display_name || '',
                requestor_email: cskData.currentUser?.user_email || '',
                requestor_phone: '',
                support_type: '',
                support_type_other: '',
                urgency: 'routine',
                duration: '',
                privacy_level: 'sunshine-only',
                specific_committee: '',
                details: '',
                best_times: '',
                preferred_contact: 'email',
            };
        },
    }));

    /* ==================================================================
     * PREFERENCE CENTER COMPONENT
     * ================================================================*/

    Alpine.data('preferenceCenter', () => ({

        loading: false,
        saving: false,
        saved: false,
        error: null,

        prefs: {
            email: '',
            email_frequency: 'weekly',
            committee_interests: [],
            opportunity_types: [],
            sms_enabled: false,
            phone: '',
            newsletter_subscribed: true,
        },

        committees: cskData.committees || [],

        init() {
            if (cskData.isLoggedIn && cskData.currentUser) {
                this.prefs.email = cskData.currentUser.user_email || '';
                this.loadPreferences();
            }
        },

        async loadPreferences() {
            if (!this.prefs.email) return;
            this.loading = true;

            try {
                const result = await cskAPI.preferences.get(this.prefs.email);
                const data = result.data;

                this.prefs.email_frequency = data.email_frequency || 'weekly';
                this.prefs.committee_interests = this.parseJSON(data.committee_interests) || [];
                this.prefs.opportunity_types = this.parseJSON(data.opportunity_types) || [];
                this.prefs.sms_enabled = !!data.sms_enabled;
                this.prefs.phone = data.phone || '';
                this.prefs.newsletter_subscribed = data.newsletter_subscribed !== 0;
            } catch (err) {
                // First time — use defaults
            } finally {
                this.loading = false;
            }
        },

        toggleCommittee(committee) {
            const idx = this.prefs.committee_interests.indexOf(committee);
            if (idx === -1) {
                this.prefs.committee_interests.push(committee);
            } else {
                this.prefs.committee_interests.splice(idx, 1);
            }
        },

        isCommitteeSelected(committee) {
            return this.prefs.committee_interests.includes(committee);
        },

        toggleOpportunityType(type) {
            const idx = this.prefs.opportunity_types.indexOf(type);
            if (idx === -1) {
                this.prefs.opportunity_types.push(type);
            } else {
                this.prefs.opportunity_types.splice(idx, 1);
            }
        },

        isTypeSelected(type) {
            return this.prefs.opportunity_types.includes(type);
        },

        async savePreferences() {
            this.saving = true;
            this.saved = false;
            this.error = null;

            try {
                await cskAPI.preferences.save(this.prefs);
                this.saved = true;
                setTimeout(() => { this.saved = false; }, 3000);
            } catch (err) {
                this.error = err.message || 'Failed to save preferences.';
            } finally {
                this.saving = false;
            }
        },

        parseJSON(val) {
            if (Array.isArray(val)) return val;
            if (!val) return [];
            try {
                return JSON.parse(val);
            } catch {
                return [];
            }
        },
    }));

});
