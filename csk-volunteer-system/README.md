# CSK Volunteer Management System

A comprehensive WordPress plugin for Congregation Shaarei Kodesh (CSK), Boca Raton, FL. This system enables congregants to discover volunteer opportunities, sign up to help, request community support, and allows coordinators to manage the entire volunteer lifecycle.

## Features

### For Volunteers (Congregants)
- **Browse Opportunities** — Filter by committee, time commitment, day, time of day, urgency
- **Full-text Search** — Find opportunities by keyword
- **Detailed Views** — See descriptions, dates, locations, contacts, and who has signed up
- **Easy Signup** — Pre-filled forms for logged-in members, email confirmations
- **Calendar Integration** — Download .ics files to add events to your calendar
- **Communication Preferences** — Control email frequency, committee interests, SMS

### For Members Needing Support
- **Private Request Form** — Request meals, rides, visits, prayer, or tech help
- **Privacy Controls** — Choose who sees your request (Sunshine Committee only, specific committee, or open)
- **Urgency Levels** — Mark requests as routine, soon, or urgent

### For Coordinators (Admins)
- **Dashboard** — Stats, recent activity, committee breakdown at a glance
- **Opportunity CRUD** — Create, edit, duplicate, archive opportunities
- **Signup Management** — View signups, mark complete, log hours, export CSV
- **Support Request Tracking** — View, assign, update status of support requests
- **Volunteer Directory** — See all volunteers with participation history and hours
- **Template Library** — Save and reuse templates for recurring events
- **Settings** — Configure ShulCloud integration, email options, preferences

## Installation

1. Upload the `csk-volunteer-system` folder to `/wp-content/plugins/`
2. Activate the plugin through the WordPress **Plugins** menu
3. Configure settings at **CSK Volunteers > Settings**
4. Add the shortcode `[csk_volunteer_system]` to any page

## Shortcodes

| Shortcode | Description |
|---|---|
| `[csk_volunteer_system]` | Main volunteer browser with filters and signup |
| `[csk_volunteer_system committee="Sunshine"]` | Filter to a specific committee |
| `[csk_support_request]` | Community support request form (standalone) |

## Plugin Structure

```
csk-volunteer-system/
├── csk-volunteer-system.php          # Main plugin bootstrap
├── css/
│   ├── volunteer-system.css          # Frontend responsive styles
│   └── admin-styles.css              # WP admin dashboard styles
├── js/
│   ├── api.js                        # REST API client with caching
│   ├── volunteer-system.js           # Alpine.js frontend app
│   └── admin-dashboard.js            # Admin interface JS
├── includes/
│   ├── class-csk-volunteer-db.php    # Database layer (tables, CRUD)
│   ├── class-csk-volunteer-api.php   # REST API endpoints
│   ├── class-csk-shulcloud-sync.php  # ShulCloud integration
│   └── email-templates.php           # HTML email templates
├── admin-templates/
│   ├── dashboard.php                 # Admin dashboard page
│   ├── opportunity-form.php          # Create/edit opportunities
│   └── settings.php                  # Plugin settings page
└── frontend-templates/
    ├── opportunity-list.php          # Main public opportunity browser
    ├── opportunity-detail.php        # Preference center
    └── support-request-form.php      # Support request form
```

## REST API Endpoints

All endpoints are under the `csk/v1` namespace.

### Public Endpoints
| Method | Endpoint | Description |
|---|---|---|
| GET | `/opportunities` | List opportunities with filters |
| GET | `/opportunities/{id}` | Get single opportunity with signups |
| POST | `/opportunities/{id}/signup` | Sign up for an opportunity |
| POST | `/support-requests` | Submit a support request |
| GET | `/preferences?email=...` | Get communication preferences |
| POST | `/preferences` | Save communication preferences |
| GET | `/committees` | List all committees |

### Admin Endpoints (requires `csk_manage_volunteers` capability)
| Method | Endpoint | Description |
|---|---|---|
| POST | `/opportunities` | Create opportunity |
| PUT | `/opportunities/{id}` | Update opportunity |
| DELETE | `/opportunities/{id}` | Archive/delete opportunity |
| POST | `/opportunities/{id}/duplicate` | Duplicate opportunity |
| GET | `/opportunities/{id}/signups` | List signups |
| GET | `/opportunities/{id}/signups/export` | Export signups as CSV |
| PUT | `/signups/{id}/complete` | Mark signup complete with hours |
| GET | `/support-requests` | List all support requests |
| PUT | `/support-requests/{id}` | Update request status |
| GET | `/dashboard/stats` | Dashboard statistics |
| GET | `/volunteers/directory` | Volunteer directory |
| GET/POST | `/templates` | Manage opportunity templates |

## Database Tables

The plugin creates these custom tables on activation:

- `{prefix}_csk_volunteer_opportunities` — Volunteer opportunities
- `{prefix}_csk_volunteer_signups` — Signup records
- `{prefix}_csk_support_requests` — Support requests
- `{prefix}_csk_volunteer_preferences` — Communication preferences
- `{prefix}_csk_volunteer_templates` — Opportunity templates

## CSK Committees

The system comes pre-configured with all CSK committees:

- Membership, Haverim, Programming, Kiddush & Meal Help
- Israel, Youth, Strategic Planning, Spiritual Life & Holidays
- Social Action, Fundraising, High Holidays, Sunshine
- Sisterhood/Kol Isha, Men's Club, Ritual, House & Renovation, Gala

## Technology Stack

- **Backend**: PHP 7.4+, WordPress 5.9+, WordPress REST API
- **Frontend**: Alpine.js 3.x, Vanilla CSS (custom properties, mobile-first)
- **Database**: WordPress custom tables via `dbDelta()`
- **Integration**: ShulCloud API (optional)
- **Accessibility**: WCAG 2.1 AA compliant

## Design System

**Colour Palette:**
- Primary: `#1B4F72` (deep blue)
- Secondary: `#D4AF37` (gold)
- Accent: `#27AE60` (green)
- Error: `#E74C3C`
- Success: `#2ECC71`

**Typography:** System font stack with Open Sans for headings

## Requirements

- WordPress 5.9 or higher
- PHP 7.4 or higher
- MySQL 5.7+ or MariaDB 10.3+

## ShulCloud Integration

To enable member synchronisation:

1. Go to **CSK Volunteers > Settings**
2. Enter your ShulCloud API URL and API Key
3. Member data will sync nightly at 2:00 AM

## Scheduled Tasks

| Event | Schedule | Description |
|---|---|---|
| `csk_nightly_member_sync` | Daily 2:00 AM | Sync members from ShulCloud |
| `csk_daily_volunteer_digest` | Daily 8:00 AM | Send daily digest emails |
| `csk_weekly_volunteer_newsletter` | Monday 10:00 AM | Send weekly newsletter |

## License

GPL v2 or later

## Credits

Built for Congregation Shaarei Kodesh, 19785-4 Hampton Drive, Boca Raton, FL 33434-2839.
