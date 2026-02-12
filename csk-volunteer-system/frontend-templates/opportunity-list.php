<?php
/**
 * Frontend Template: Opportunity List
 *
 * Main public-facing volunteer opportunity browser with filter sidebar,
 * card grid, detail modal, and signup flow. Powered by Alpine.js.
 *
 * @package CSK_Volunteer
 * @since   1.0.0
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>

<div id="csk-volunteer-system" x-data="volunteerSystem" x-cloak>

    <!-- Hero Section -->
    <div class="csk-hero">
        <h1><?php esc_html_e( 'Volunteer with CSK', 'csk-volunteer' ); ?></h1>
        <p><?php esc_html_e( 'Discover opportunities to share your gifts and strengthen our community.', 'csk-volunteer' ); ?></p>
    </div>

    <!-- Navigation Tabs -->
    <div class="csk-tabs" role="tablist">
        <button class="csk-tab" :class="{ active: activeView === 'browse' }"
            @click="activeView = 'browse'" role="tab" :aria-selected="activeView === 'browse'">
            <?php esc_html_e( 'Browse Opportunities', 'csk-volunteer' ); ?>
        </button>
        <button class="csk-tab" :class="{ active: activeView === 'support' }"
            @click="activeView = 'support'" role="tab" :aria-selected="activeView === 'support'">
            <?php esc_html_e( 'Request Support', 'csk-volunteer' ); ?>
        </button>
        <button class="csk-tab" :class="{ active: activeView === 'preferences' }"
            @click="activeView = 'preferences'" role="tab" :aria-selected="activeView === 'preferences'">
            <?php esc_html_e( 'My Preferences', 'csk-volunteer' ); ?>
        </button>
    </div>

    <!-- ======== BROWSE VIEW ======== -->
    <div x-show="activeView === 'browse'" x-transition>

        <!-- Mobile Filter Toggle -->
        <button class="csk-filter-toggle" @click="toggleFilters()" aria-expanded="false" :aria-expanded="filtersVisible">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 4a1 1 0 0 1 1-1h16a1 1 0 0 1 1 1v2.586a1 1 0 0 1-.293.707l-6.414 6.414a1 1 0 0 0-.293.707V17l-4 4v-6.586a1 1 0 0 0-.293-.707L3.293 7.293A1 1 0 0 1 3 6.586V4Z"/></svg>
            <span x-text="filtersVisible ? '<?php echo esc_js( __( 'Hide Filters', 'csk-volunteer' ) ); ?>' : '<?php echo esc_js( __( 'Show Filters', 'csk-volunteer' ) ); ?>'"></span>
        </button>

        <div class="csk-main-layout">

            <!-- Sidebar Filters -->
            <aside class="csk-sidebar">
                <div class="csk-filter-panel" :class="{ collapsed: !filtersVisible }">

                    <!-- Search -->
                    <div class="csk-filter-section">
                        <div class="csk-search-wrapper">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z"/></svg>
                            <input type="search" class="csk-search-input"
                                x-model="filters.search"
                                @input="onSearchInput()"
                                placeholder="<?php esc_attr_e( 'Search opportunities...', 'csk-volunteer' ); ?>"
                                aria-label="<?php esc_attr_e( 'Search opportunities', 'csk-volunteer' ); ?>">
                        </div>
                    </div>

                    <!-- Committee -->
                    <div class="csk-filter-section">
                        <h3><?php esc_html_e( 'Committee', 'csk-volunteer' ); ?></h3>
                        <select class="csk-select" x-model="filters.committee" @change="applyFilters()"
                            aria-label="<?php esc_attr_e( 'Filter by committee', 'csk-volunteer' ); ?>">
                            <option value=""><?php esc_html_e( 'All Committees', 'csk-volunteer' ); ?></option>
                            <template x-for="c in committees" :key="c">
                                <option :value="c" x-text="c"></option>
                            </template>
                        </select>
                    </div>

                    <!-- Time Commitment -->
                    <div class="csk-filter-section">
                        <h3><?php esc_html_e( 'Time Commitment', 'csk-volunteer' ); ?></h3>
                        <div class="csk-checkbox-group">
                            <label class="csk-checkbox-label">
                                <input type="radio" name="type-filter" value="" x-model="filters.type" @change="applyFilters()">
                                <?php esc_html_e( 'All', 'csk-volunteer' ); ?>
                            </label>
                            <label class="csk-checkbox-label">
                                <input type="radio" name="type-filter" value="one-time" x-model="filters.type" @change="applyFilters()">
                                <?php esc_html_e( 'One-Time', 'csk-volunteer' ); ?>
                            </label>
                            <label class="csk-checkbox-label">
                                <input type="radio" name="type-filter" value="recurring" x-model="filters.type" @change="applyFilters()">
                                <?php esc_html_e( 'Recurring', 'csk-volunteer' ); ?>
                            </label>
                            <label class="csk-checkbox-label">
                                <input type="radio" name="type-filter" value="ongoing" x-model="filters.type" @change="applyFilters()">
                                <?php esc_html_e( 'Ongoing', 'csk-volunteer' ); ?>
                            </label>
                        </div>
                    </div>

                    <!-- Day of Week -->
                    <div class="csk-filter-section">
                        <h3><?php esc_html_e( 'Day of Week', 'csk-volunteer' ); ?></h3>
                        <div class="csk-checkbox-group">
                            <label class="csk-checkbox-label">
                                <input type="radio" name="day-filter" value="" x-model="filters.dayType" @change="applyFilters()">
                                <?php esc_html_e( 'Any', 'csk-volunteer' ); ?>
                            </label>
                            <label class="csk-checkbox-label">
                                <input type="radio" name="day-filter" value="weekday" x-model="filters.dayType" @change="applyFilters()">
                                <?php esc_html_e( 'Weekday', 'csk-volunteer' ); ?>
                            </label>
                            <label class="csk-checkbox-label">
                                <input type="radio" name="day-filter" value="weekend" x-model="filters.dayType" @change="applyFilters()">
                                <?php esc_html_e( 'Weekend', 'csk-volunteer' ); ?>
                            </label>
                        </div>
                    </div>

                    <!-- Time of Day -->
                    <div class="csk-filter-section">
                        <h3><?php esc_html_e( 'Time of Day', 'csk-volunteer' ); ?></h3>
                        <div class="csk-checkbox-group">
                            <label class="csk-checkbox-label">
                                <input type="radio" name="tod-filter" value="" x-model="filters.timeOfDay" @change="applyFilters()">
                                <?php esc_html_e( 'Any', 'csk-volunteer' ); ?>
                            </label>
                            <label class="csk-checkbox-label">
                                <input type="radio" name="tod-filter" value="morning" x-model="filters.timeOfDay" @change="applyFilters()">
                                <?php esc_html_e( 'Morning', 'csk-volunteer' ); ?>
                            </label>
                            <label class="csk-checkbox-label">
                                <input type="radio" name="tod-filter" value="afternoon" x-model="filters.timeOfDay" @change="applyFilters()">
                                <?php esc_html_e( 'Afternoon', 'csk-volunteer' ); ?>
                            </label>
                            <label class="csk-checkbox-label">
                                <input type="radio" name="tod-filter" value="evening" x-model="filters.timeOfDay" @change="applyFilters()">
                                <?php esc_html_e( 'Evening', 'csk-volunteer' ); ?>
                            </label>
                        </div>
                    </div>

                    <!-- Urgent Only Toggle -->
                    <div class="csk-filter-section">
                        <div class="csk-toggle-wrapper">
                            <button class="csk-toggle" role="switch"
                                :aria-checked="filters.urgentOnly"
                                @click="toggleUrgentOnly()"
                                aria-label="<?php esc_attr_e( 'Show only urgent needs', 'csk-volunteer' ); ?>">
                            </button>
                            <span class="csk-toggle-label"><?php esc_html_e( 'Show only urgent needs', 'csk-volunteer' ); ?></span>
                        </div>
                    </div>

                    <!-- Filter Actions -->
                    <div class="csk-filter-actions" x-show="hasActiveFilters">
                        <button class="csk-btn csk-btn-secondary csk-btn-sm csk-btn-block" @click="clearFilters()">
                            <?php esc_html_e( 'Clear All Filters', 'csk-volunteer' ); ?>
                        </button>
                    </div>

                    <!-- Result Count -->
                    <div class="csk-filter-count" x-show="!loading">
                        <span x-text="totalItems"></span> <?php esc_html_e( 'opportunities found', 'csk-volunteer' ); ?>
                    </div>
                </div>
            </aside>

            <!-- Main Content -->
            <main class="csk-content" role="main">

                <!-- Error Alert -->
                <div class="csk-alert csk-alert-error" x-show="error" x-transition>
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z"/></svg>
                    <span x-text="error"></span>
                </div>

                <!-- Loading Skeleton -->
                <div class="csk-opportunity-grid" x-show="loading">
                    <template x-for="i in 4" :key="i">
                        <div class="csk-skeleton-card">
                            <div class="csk-skeleton-line short"></div>
                            <div class="csk-skeleton-line medium" style="height:20px;margin:8px 0;"></div>
                            <div class="csk-skeleton-line"></div>
                            <div class="csk-skeleton-line medium"></div>
                            <div class="csk-skeleton-line short" style="margin-top:16px;"></div>
                        </div>
                    </template>
                </div>

                <!-- Empty State -->
                <div class="csk-empty-state" x-show="!loading && opportunities.length === 0 && !error">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z"/></svg>
                    <h3><?php esc_html_e( 'No Opportunities Found', 'csk-volunteer' ); ?></h3>
                    <p><?php esc_html_e( 'We couldn\'t find any volunteer opportunities matching your criteria. Try adjusting your filters or check back soon for new opportunities.', 'csk-volunteer' ); ?></p>
                    <button class="csk-btn csk-btn-primary" @click="clearFilters()" x-show="hasActiveFilters">
                        <?php esc_html_e( 'Clear Filters', 'csk-volunteer' ); ?>
                    </button>
                </div>

                <!-- Opportunity Cards -->
                <div class="csk-opportunity-grid" x-show="!loading && opportunities.length > 0">
                    <template x-for="opp in opportunities" :key="opp.id">
                        <article class="csk-card" :aria-label="opp.title">
                            <!-- Header: Badge & Urgent -->
                            <div class="csk-card-header">
                                <span class="csk-badge csk-badge-committee" x-text="opp.committee"></span>
                                <div style="display:flex;gap:4px;">
                                    <span class="csk-badge csk-badge-type" x-text="formatType(opp.type)"></span>
                                    <span class="csk-badge csk-badge-urgent" x-show="opp.isUrgent"><?php esc_html_e( 'URGENT', 'csk-volunteer' ); ?></span>
                                </div>
                            </div>

                            <!-- Title & Description -->
                            <h3 class="csk-card-title" x-text="opp.title"></h3>
                            <p class="csk-card-description" x-text="opp.shortDescription"></p>

                            <!-- Meta -->
                            <div class="csk-card-meta">
                                <div class="csk-card-meta-item" x-show="opp.startDate">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5"/></svg>
                                    <span x-text="formatDate(opp.startDate)"></span>
                                </div>
                                <div class="csk-card-meta-item" x-show="opp.timeOfDay">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
                                    <span x-text="formatTimeOfDay(opp.timeOfDay)"></span>
                                </div>
                                <div class="csk-card-meta-item" x-show="opp.location">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z"/></svg>
                                    <span x-text="opp.location"></span>
                                </div>
                            </div>

                            <!-- Spots Progress -->
                            <div class="csk-spots-bar">
                                <div class="csk-spots-text">
                                    <span class="filled" x-text="opp.volunteersSignedUp"></span>
                                    <span class="total"> <?php esc_html_e( 'of', 'csk-volunteer' ); ?> <span x-text="opp.volunteersNeeded"></span> <?php esc_html_e( 'spots filled', 'csk-volunteer' ); ?></span>
                                </div>
                                <div class="csk-progress" role="progressbar" :aria-valuenow="spotsPercentage(opp)" aria-valuemin="0" aria-valuemax="100">
                                    <div class="csk-progress-bar" :class="progressBarClass(opp)" :style="'width:' + spotsPercentage(opp) + '%'"></div>
                                </div>
                            </div>

                            <!-- Actions -->
                            <div class="csk-card-actions">
                                <button class="csk-btn csk-btn-secondary csk-btn-sm" @click="openDetail(opp.id)">
                                    <?php esc_html_e( 'Learn More', 'csk-volunteer' ); ?>
                                </button>
                                <button class="csk-btn csk-btn-accent csk-btn-sm" @click="openSignup(opp)"
                                    :disabled="opp.spotsRemaining <= 0"
                                    x-text="opp.spotsRemaining <= 0 ? '<?php echo esc_js( __( 'Full', 'csk-volunteer' ) ); ?>' : '<?php echo esc_js( __( 'Sign Up Now', 'csk-volunteer' ) ); ?>'">
                                </button>
                            </div>
                        </article>
                    </template>
                </div>

                <!-- Pagination -->
                <nav class="csk-pagination" x-show="totalPages > 1 && !loading" aria-label="<?php esc_attr_e( 'Pagination', 'csk-volunteer' ); ?>">
                    <button class="csk-pagination-btn" @click="goToPage(currentPage - 1)" :disabled="currentPage <= 1"
                        aria-label="<?php esc_attr_e( 'Previous page', 'csk-volunteer' ); ?>">&laquo;</button>

                    <template x-for="page in paginationPages" :key="'p-'+page">
                        <template x-if="page === '...'">
                            <span style="padding:0 8px;color:var(--csk-text-light);">&hellip;</span>
                        </template>
                    </template>
                    <template x-for="page in paginationPages" :key="'pb-'+page">
                        <template x-if="page !== '...'">
                            <button class="csk-pagination-btn" :class="{ active: currentPage === page }" @click="goToPage(page)" x-text="page"
                                :aria-current="currentPage === page ? 'page' : false"></button>
                        </template>
                    </template>

                    <button class="csk-pagination-btn" @click="goToPage(currentPage + 1)" :disabled="currentPage >= totalPages"
                        aria-label="<?php esc_attr_e( 'Next page', 'csk-volunteer' ); ?>">&raquo;</button>
                </nav>
            </main>
        </div>
    </div>

    <!-- ======== SUPPORT VIEW ======== -->
    <div x-show="activeView === 'support'" x-transition>
        <?php include CSK_VOLUNTEER_PLUGIN_DIR . 'frontend-templates/support-request-form.php'; ?>
    </div>

    <!-- ======== PREFERENCES VIEW ======== -->
    <div x-show="activeView === 'preferences'" x-transition>
        <?php include CSK_VOLUNTEER_PLUGIN_DIR . 'frontend-templates/opportunity-detail.php'; ?>
    </div>

    <!-- ======== DETAIL MODAL ======== -->
    <div class="csk-modal-overlay" :class="{ active: showDetailModal }" x-show="showDetailModal"
        x-transition:enter="transition ease-out duration-200"
        x-transition:leave="transition ease-in duration-150"
        @click.self="showDetailModal = false"
        @keydown.escape.window="showDetailModal = false"
        role="dialog" aria-modal="true"
        :aria-label="selectedOpportunity ? selectedOpportunity.title : ''">

        <div class="csk-modal" @click.stop>
            <!-- Loading -->
            <div class="csk-loading" x-show="detailLoading">
                <div class="csk-spinner"></div>
            </div>

            <template x-if="selectedOpportunity && !detailLoading">
                <div>
                    <div class="csk-modal-header">
                        <h2 x-text="selectedOpportunity.title"></h2>
                        <button class="csk-modal-close" @click="showDetailModal = false" aria-label="<?php esc_attr_e( 'Close', 'csk-volunteer' ); ?>">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                        </button>
                    </div>
                    <div class="csk-modal-body">
                        <!-- Badges -->
                        <div class="csk-detail-badges">
                            <span class="csk-badge csk-badge-committee" x-text="selectedOpportunity.committee"></span>
                            <span class="csk-badge csk-badge-type" x-text="formatType(selectedOpportunity.type)"></span>
                            <span class="csk-badge csk-badge-urgent" x-show="selectedOpportunity.isUrgent"><?php esc_html_e( 'URGENT', 'csk-volunteer' ); ?></span>
                        </div>

                        <!-- Description -->
                        <div class="csk-detail-description" x-html="selectedOpportunity.description"></div>

                        <!-- Info Grid -->
                        <div class="csk-detail-info-grid">
                            <div class="csk-detail-info-item" x-show="selectedOpportunity.startDate">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5"/></svg>
                                <div>
                                    <div class="csk-detail-info-label"><?php esc_html_e( 'When', 'csk-volunteer' ); ?></div>
                                    <div class="csk-detail-info-value" x-text="formatDateTime(selectedOpportunity.startDate)"></div>
                                </div>
                            </div>
                            <div class="csk-detail-info-item" x-show="selectedOpportunity.location">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z"/></svg>
                                <div>
                                    <div class="csk-detail-info-label"><?php esc_html_e( 'Where', 'csk-volunteer' ); ?></div>
                                    <div class="csk-detail-info-value" x-text="selectedOpportunity.location"></div>
                                </div>
                            </div>
                            <div class="csk-detail-info-item">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z"/></svg>
                                <div>
                                    <div class="csk-detail-info-label"><?php esc_html_e( 'Contact', 'csk-volunteer' ); ?></div>
                                    <div class="csk-detail-info-value" x-text="selectedOpportunity.contactPerson?.name"></div>
                                </div>
                            </div>
                            <div class="csk-detail-info-item">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 0 0 3.741-.479 3 3 0 0 0-4.682-2.72m.94 3.198.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0 1 12 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 0 1 6 18.719m12 0a5.971 5.971 0 0 0-.941-3.197m0 0A5.995 5.995 0 0 0 12 12.75a5.995 5.995 0 0 0-5.058 2.772m0 0a3 3 0 0 0-4.681 2.72 8.986 8.986 0 0 0 3.74.477m.94-3.197a5.971 5.971 0 0 0-.94 3.197M15 6.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm6 3a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Zm-13.5 0a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Z"/></svg>
                                <div>
                                    <div class="csk-detail-info-label"><?php esc_html_e( 'Spots', 'csk-volunteer' ); ?></div>
                                    <div class="csk-detail-info-value">
                                        <span x-text="selectedOpportunity.volunteersSignedUp"></span> <?php esc_html_e( 'of', 'csk-volunteer' ); ?>
                                        <span x-text="selectedOpportunity.volunteersNeeded"></span> <?php esc_html_e( 'filled', 'csk-volunteer' ); ?>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Skills -->
                        <div x-show="selectedOpportunity.skills && selectedOpportunity.skills.length > 0" style="margin-bottom:16px;">
                            <div class="csk-detail-info-label" style="margin-bottom:8px;"><?php esc_html_e( 'Skills / Tags', 'csk-volunteer' ); ?></div>
                            <div class="csk-tags">
                                <template x-for="skill in selectedOpportunity.skills" :key="skill">
                                    <span class="csk-tag" x-text="skill"></span>
                                </template>
                            </div>
                        </div>

                        <!-- Signup list -->
                        <div x-show="selectedOpportunity.signups && selectedOpportunity.signups.length > 0" style="margin-top:24px;">
                            <div class="csk-detail-info-label" style="margin-bottom:8px;"><?php esc_html_e( 'Signed Up', 'csk-volunteer' ); ?></div>
                            <ul class="csk-signup-list">
                                <template x-for="s in selectedOpportunity.signups" :key="s.email">
                                    <li>
                                        <span class="csk-signup-avatar" x-text="getInitials(s.name)"></span>
                                        <span x-text="s.name"></span>
                                    </li>
                                </template>
                            </ul>
                        </div>
                    </div>
                    <div class="csk-modal-footer">
                        <button class="csk-btn csk-btn-secondary" @click="showDetailModal = false">
                            <?php esc_html_e( 'Close', 'csk-volunteer' ); ?>
                        </button>
                        <button class="csk-btn csk-btn-accent" @click="openSignup(selectedOpportunity)"
                            :disabled="selectedOpportunity.spotsRemaining <= 0"
                            x-text="selectedOpportunity.spotsRemaining <= 0 ? '<?php echo esc_js( __( 'Full', 'csk-volunteer' ) ); ?>' : '<?php echo esc_js( __( 'Sign Up Now', 'csk-volunteer' ) ); ?>'">
                        </button>
                    </div>
                </div>
            </template>
        </div>
    </div>

    <!-- ======== SIGNUP MODAL ======== -->
    <div class="csk-modal-overlay" :class="{ active: showSignupModal }" x-show="showSignupModal"
        x-transition:enter="transition ease-out duration-200"
        x-transition:leave="transition ease-in duration-150"
        @click.self="showSignupModal = false"
        @keydown.escape.window="showSignupModal = false"
        role="dialog" aria-modal="true"
        aria-label="<?php esc_attr_e( 'Volunteer Signup', 'csk-volunteer' ); ?>">

        <div class="csk-modal" @click.stop>
            <div class="csk-modal-header">
                <h2><?php esc_html_e( 'Sign Up to Volunteer', 'csk-volunteer' ); ?></h2>
                <button class="csk-modal-close" @click="showSignupModal = false" aria-label="<?php esc_attr_e( 'Close', 'csk-volunteer' ); ?>">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <div class="csk-modal-body">
                <p style="color:var(--csk-text-secondary);margin-bottom:16px;" x-show="selectedOpportunity">
                    <?php esc_html_e( 'Signing up for:', 'csk-volunteer' ); ?>
                    <strong x-text="selectedOpportunity?.title"></strong>
                </p>

                <!-- Error -->
                <div class="csk-alert csk-alert-error" x-show="error" x-transition>
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z"/></svg>
                    <span x-text="error"></span>
                </div>

                <form @submit.prevent="submitSignup()">
                    <!-- Name -->
                    <div class="csk-form-group">
                        <label class="csk-form-label" for="signup-name">
                            <?php esc_html_e( 'Full Name', 'csk-volunteer' ); ?> <span class="required">*</span>
                        </label>
                        <input type="text" id="signup-name" class="csk-form-input"
                            :class="{ error: signupErrors.full_name }"
                            x-model="signupForm.full_name"
                            placeholder="<?php esc_attr_e( 'Your full name', 'csk-volunteer' ); ?>"
                            required>
                        <div class="csk-form-error" x-show="signupErrors.full_name" x-text="signupErrors.full_name"></div>
                    </div>

                    <!-- Email -->
                    <div class="csk-form-group">
                        <label class="csk-form-label" for="signup-email">
                            <?php esc_html_e( 'Email Address', 'csk-volunteer' ); ?> <span class="required">*</span>
                        </label>
                        <input type="email" id="signup-email" class="csk-form-input"
                            :class="{ error: signupErrors.email }"
                            x-model="signupForm.email"
                            placeholder="<?php esc_attr_e( 'your.email@example.com', 'csk-volunteer' ); ?>"
                            required>
                        <div class="csk-form-error" x-show="signupErrors.email" x-text="signupErrors.email"></div>
                    </div>

                    <!-- Phone -->
                    <div class="csk-form-group">
                        <label class="csk-form-label" for="signup-phone">
                            <?php esc_html_e( 'Phone Number', 'csk-volunteer' ); ?>
                        </label>
                        <input type="tel" id="signup-phone" class="csk-form-input"
                            x-model="signupForm.phone"
                            placeholder="<?php esc_attr_e( '(555) 123-4567', 'csk-volunteer' ); ?>">
                    </div>

                    <!-- Availability -->
                    <div class="csk-form-group">
                        <label class="csk-form-label" for="signup-availability">
                            <?php esc_html_e( 'Availability Notes', 'csk-volunteer' ); ?>
                        </label>
                        <textarea id="signup-availability" class="csk-form-textarea" rows="3"
                            x-model="signupForm.availability_notes"
                            placeholder="<?php esc_attr_e( 'Any scheduling notes or preferences...', 'csk-volunteer' ); ?>"></textarea>
                    </div>

                    <!-- Skills -->
                    <div class="csk-form-group">
                        <label class="csk-form-label" for="signup-skills">
                            <?php esc_html_e( 'Relevant Skills or Experience', 'csk-volunteer' ); ?>
                        </label>
                        <input type="text" id="signup-skills" class="csk-form-input"
                            x-model="signupForm.special_skills"
                            placeholder="<?php esc_attr_e( 'e.g., cooking, driving, languages...', 'csk-volunteer' ); ?>">
                    </div>

                    <!-- Preferred Contact -->
                    <div class="csk-form-group">
                        <label class="csk-form-label"><?php esc_html_e( 'Preferred Contact Method', 'csk-volunteer' ); ?></label>
                        <div class="csk-radio-group">
                            <label class="csk-radio-label">
                                <input type="radio" name="preferred_contact" value="email" x-model="signupForm.preferred_contact">
                                <?php esc_html_e( 'Email', 'csk-volunteer' ); ?>
                            </label>
                            <label class="csk-radio-label">
                                <input type="radio" name="preferred_contact" value="phone" x-model="signupForm.preferred_contact">
                                <?php esc_html_e( 'Phone', 'csk-volunteer' ); ?>
                            </label>
                            <label class="csk-radio-label">
                                <input type="radio" name="preferred_contact" value="both" x-model="signupForm.preferred_contact">
                                <?php esc_html_e( 'Either', 'csk-volunteer' ); ?>
                            </label>
                        </div>
                    </div>

                    <div class="csk-modal-footer" style="padding:0;border:none;margin-top:24px;">
                        <button type="button" class="csk-btn csk-btn-secondary" @click="showSignupModal = false">
                            <?php esc_html_e( 'Cancel', 'csk-volunteer' ); ?>
                        </button>
                        <button type="submit" class="csk-btn csk-btn-accent" :disabled="signupLoading">
                            <span x-show="!signupLoading"><?php esc_html_e( 'Sign Me Up!', 'csk-volunteer' ); ?></span>
                            <span x-show="signupLoading"><?php esc_html_e( 'Signing up...', 'csk-volunteer' ); ?></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

</div>

<style>
    [x-cloak] { display: none !important; }
</style>
