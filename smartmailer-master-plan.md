# SmartMailer SaaS Platform — Complete Master Plan

> **Purpose:** This document is a complete specification for building a multi-tenant email marketing SaaS platform (similar to Mailchimp). Feed this to Claude Code CLI to build the project step by step.

> **Tech Stack:** PHP (Laravel 11) + MySQL 8 + Redis + n8n + Unlayer Email Editor + Bootstrap 5 + jQuery/Alpine.js

> **Working Directory:** Create the project in `./SmartMailer`

---

## TABLE OF CONTENTS

1. [Project Structure](#1-project-structure)
2. [Database Schema](#2-database-schema)
3. [Authentication & Multi-Tenancy](#3-authentication--multi-tenancy)
4. [Super Admin Panel](#4-super-admin-panel)
5. [Client Dashboard](#5-client-dashboard)
6. [Contact Management](#6-contact-management)
7. [Email Template Builder](#7-email-template-builder)
8. [Campaign Management](#8-campaign-management)
9. [n8n Integration & Sending Engine](#9-n8n-integration--sending-engine)
10. [Tracking System](#10-tracking-system)
11. [Analytics & Reporting](#11-analytics--reporting)
12. [Billing & Plans (Stripe)](#12-billing--plans-stripe)
13. [Security Implementation](#13-security-implementation)
14. [Performance Optimizations](#14-performance-optimizations)
15. [API Endpoints Summary](#15-api-endpoints-summary)
16. [Build Phases](#16-build-phases)

---

## 1. PROJECT STRUCTURE

```
SmartMailer/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Admin/                    # Super admin controllers
│   │   │   │   ├── DashboardController.php
│   │   │   │   ├── ClientController.php
│   │   │   │   ├── PlanController.php
│   │   │   │   ├── GlobalSuppressionController.php
│   │   │   │   ├── SmtpPoolController.php
│   │   │   │   └── SystemHealthController.php
│   │   │   ├── Client/                   # Client-facing controllers
│   │   │   │   ├── DashboardController.php
│   │   │   │   ├── ContactController.php
│   │   │   │   ├── ListController.php
│   │   │   │   ├── TemplateController.php
│   │   │   │   ├── CampaignController.php
│   │   │   │   ├── AutomationController.php
│   │   │   │   ├── AnalyticsController.php
│   │   │   │   ├── TeamController.php
│   │   │   │   ├── SmtpAccountController.php
│   │   │   │   ├── BrandKitController.php
│   │   │   │   ├── ImageLibraryController.php
│   │   │   │   └── SettingsController.php
│   │   │   ├── Auth/
│   │   │   │   ├── LoginController.php
│   │   │   │   ├── RegisterController.php
│   │   │   │   ├── TwoFactorController.php
│   │   │   │   └── ForgotPasswordController.php
│   │   │   ├── Api/                      # API for n8n webhooks & external integrations
│   │   │   │   ├── WebhookController.php       # n8n triggers
│   │   │   │   ├── TrackingController.php      # open/click tracking
│   │   │   │   ├── UnsubscribeController.php   # unsubscribe handling
│   │   │   │   ├── BounceController.php        # SES/SendGrid bounce webhooks
│   │   │   │   └── ContactApiController.php    # external contact API
│   │   │   └── Billing/
│   │   │       └── StripeWebhookController.php
│   │   ├── Middleware/
│   │   │   ├── TenantIsolation.php       # CRITICAL: injects client_id into every query
│   │   │   ├── CheckPlanLimits.php       # checks quota before actions
│   │   │   ├── ApiKeyAuth.php            # API key authentication for webhooks
│   │   │   ├── RoleAccess.php            # admin/editor/viewer permissions
│   │   │   └── RateLimiter.php           # per-client rate limiting
│   │   └── Requests/                     # Form validation requests
│   │       ├── ContactImportRequest.php
│   │       ├── CampaignRequest.php
│   │       └── TemplateRequest.php
│   ├── Models/
│   │   ├── Client.php
│   │   ├── User.php
│   │   ├── Plan.php
│   │   ├── Contact.php
│   │   ├── ContactList.php
│   │   ├── ContactListPivot.php
│   │   ├── Template.php
│   │   ├── TemplateVersion.php
│   │   ├── TemplateFolder.php
│   │   ├── SavedBlock.php
│   │   ├── GlobalBlock.php
│   │   ├── BrandKit.php
│   │   ├── ImageLibrary.php
│   │   ├── Campaign.php
│   │   ├── CampaignSend.php
│   │   ├── SmtpAccount.php
│   │   ├── Automation.php
│   │   ├── AutomationStep.php
│   │   ├── SuppressionList.php
│   │   ├── GlobalSuppression.php
│   │   ├── EmailEvent.php
│   │   ├── AuditLog.php
│   │   ├── ClientUsage.php
│   │   └── Setting.php
│   ├── Services/
│   │   ├── TenantService.php             # resolves current tenant
│   │   ├── CampaignService.php           # campaign business logic
│   │   ├── ContactImportService.php      # CSV/Excel import logic
│   │   ├── TemplateRenderService.php     # merge tag replacement
│   │   ├── TrackingService.php           # open/click tracking logic
│   │   ├── DeliverabilityService.php     # spam score, pre-send checks
│   │   ├── EncryptionService.php         # AES-256 for SMTP passwords
│   │   ├── UsageLimitService.php         # plan limit checks
│   │   ├── AiTemplateService.php         # Claude API for AI generation
│   │   └── StripeService.php             # billing logic
│   ├── Scopes/
│   │   └── TenantScope.php              # global scope adding WHERE client_id = ?
│   ├── Traits/
│   │   └── BelongsToTenant.php          # trait for all tenant-scoped models
│   ├── Jobs/
│   │   ├── ProcessContactImport.php     # background CSV processing
│   │   ├── PreRenderCampaign.php        # pre-generate personalized emails
│   │   └── ProcessBounce.php
│   └── Events/
│       ├── CampaignScheduled.php
│       ├── ContactImported.php
│       └── EmailBounced.php
├── database/
│   └── migrations/                       # All migration files (see Section 2)
├── resources/
│   └── views/
│       ├── admin/                        # Super admin blade templates
│       ├── client/                       # Client dashboard blade templates
│       ├── auth/                         # Login/register views
│       ├── emails/                       # System email templates
│       └── layouts/
│           ├── admin.blade.php           # Admin layout
│           └── client.blade.php          # Client layout
├── routes/
│   ├── web.php                           # Web routes
│   ├── api.php                           # API routes (webhooks, tracking)
│   └── admin.php                         # Admin routes
├── public/
│   ├── tracking/
│   │   └── pixel.php                     # Open tracking pixel endpoint
│   └── assets/
├── config/
│   └── SmartMailer.php                       # App-specific config
├── storage/
│   └── app/
│       ├── imports/                      # Temp CSV uploads
│       └── images/                       # Client image libraries
└── n8n/
    ├── workflows/
    │   ├── campaign-dispatcher.json      # Main sending workflow
    │   ├── bounce-handler.json           # Bounce processing
    │   ├── automation-trigger.json       # Welcome series, re-engagement
    │   └── warmup-scheduler.json         # IP warming workflow
    └── README.md                         # n8n setup instructions
```

---

## 2. DATABASE SCHEMA

Create Laravel migrations for ALL of the following tables. Use `php artisan make:migration` for each.

### 2.1 Platform-Level Tables

```sql
-- Plans / Pricing Tiers
CREATE TABLE plans (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL,                          -- Free, Starter, Pro, Enterprise
    slug VARCHAR(50) NOT NULL UNIQUE,
    max_contacts INT UNSIGNED DEFAULT 500,
    max_emails_per_month INT UNSIGNED DEFAULT 1000,
    max_templates INT UNSIGNED DEFAULT 5,
    max_users TINYINT UNSIGNED DEFAULT 1,
    max_image_storage_mb INT UNSIGNED DEFAULT 50,
    features JSON NOT NULL,                             -- {"automations": false, "ab_testing": false, "ai_generation_monthly": 3, "html_editor": false, "brand_kit": false, "conditional_content": false, "custom_domain": false, "white_label": false}
    price_monthly DECIMAL(10,2) DEFAULT 0.00,
    price_yearly DECIMAL(10,2) DEFAULT 0.00,
    is_active TINYINT(1) DEFAULT 1,
    sort_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Client Accounts (Tenants)
CREATE TABLE clients (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    company_name VARCHAR(200) NOT NULL,
    subdomain VARCHAR(100) UNIQUE,                      -- clientname.SmartMailer.com
    custom_domain VARCHAR(200) UNIQUE DEFAULT NULL,
    plan_id BIGINT UNSIGNED NOT NULL,
    status ENUM('trial','active','suspended','cancelled') DEFAULT 'trial',
    trial_ends_at TIMESTAMP NULL,
    stripe_customer_id VARCHAR(100) DEFAULT NULL,
    stripe_subscription_id VARCHAR(100) DEFAULT NULL,
    api_key VARCHAR(64) UNIQUE,                         -- for external API access
    api_secret VARCHAR(64),                             -- hashed
    timezone VARCHAR(50) DEFAULT 'UTC',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (plan_id) REFERENCES plans(id),
    INDEX idx_status (status),
    INDEX idx_subdomain (subdomain)
);

-- Client Monthly Usage Tracking
CREATE TABLE client_usage (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    client_id BIGINT UNSIGNED NOT NULL,
    month CHAR(7) NOT NULL,                             -- '2026-02'
    emails_sent INT UNSIGNED DEFAULT 0,
    contacts_count INT UNSIGNED DEFAULT 0,
    api_calls INT UNSIGNED DEFAULT 0,
    ai_generations INT UNSIGNED DEFAULT 0,
    image_storage_used_mb DECIMAL(10,2) DEFAULT 0.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE,
    UNIQUE KEY unique_client_month (client_id, month),
    INDEX idx_month (month)
);

-- Global Suppression List (shared across all clients)
CREATE TABLE global_suppressions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(320) NOT NULL UNIQUE,
    reason ENUM('hard_bounce','complaint','spam_trap','manual') NOT NULL,
    source_client_id BIGINT UNSIGNED DEFAULT NULL,
    added_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_email (email)
);
```

### 2.2 User / Auth Tables

```sql
-- Users (belongs to a client)
CREATE TABLE users (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    client_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(150) NOT NULL,
    email VARCHAR(320) NOT NULL,
    password VARCHAR(255) NOT NULL,                     -- bcrypt hashed
    role ENUM('super_admin','admin','editor','viewer') DEFAULT 'admin',
    two_factor_secret VARCHAR(255) DEFAULT NULL,        -- encrypted TOTP secret
    two_factor_enabled TINYINT(1) DEFAULT 0,
    email_verified_at TIMESTAMP NULL,
    last_login_at TIMESTAMP NULL,
    last_login_ip VARCHAR(45) DEFAULT NULL,
    failed_login_attempts TINYINT UNSIGNED DEFAULT 0,
    locked_until TIMESTAMP NULL,
    status ENUM('active','inactive','suspended') DEFAULT 'active',
    remember_token VARCHAR(100) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE,
    UNIQUE KEY unique_email_client (email, client_id),
    INDEX idx_client (client_id),
    INDEX idx_role (role)
);

-- Audit Log
CREATE TABLE audit_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    client_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED DEFAULT NULL,
    action VARCHAR(100) NOT NULL,                       -- 'contact.created', 'campaign.sent', 'template.deleted'
    entity_type VARCHAR(50) DEFAULT NULL,               -- 'contact', 'campaign', 'template'
    entity_id BIGINT UNSIGNED DEFAULT NULL,
    details JSON DEFAULT NULL,                          -- {"old": {...}, "new": {...}}
    ip_address VARCHAR(45) DEFAULT NULL,
    user_agent VARCHAR(500) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE,
    INDEX idx_client_action (client_id, action),
    INDEX idx_created (created_at)
);
```

### 2.3 Contact Management Tables

```sql
-- Contacts
CREATE TABLE contacts (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    client_id BIGINT UNSIGNED NOT NULL,
    email VARCHAR(320) NOT NULL,
    first_name VARCHAR(100) DEFAULT NULL,
    last_name VARCHAR(100) DEFAULT NULL,
    phone VARCHAR(30) DEFAULT NULL,
    company VARCHAR(200) DEFAULT NULL,
    tags JSON DEFAULT NULL,                             -- ["buyer", "costa-blanca", "vip"]
    custom_fields JSON DEFAULT NULL,                    -- {"birthday": "1990-05-15", "city": "Alicante"}
    lead_score INT DEFAULT 0,
    engagement_tier ENUM('hot','active','lukewarm','cold','dead') DEFAULT 'active',
    status ENUM('subscribed','unsubscribed','bounced','complained','pending') DEFAULT 'subscribed',
    consent_date TIMESTAMP NULL,
    consent_source VARCHAR(200) DEFAULT NULL,           -- 'import_csv', 'signup_form', 'manual'
    timezone VARCHAR(50) DEFAULT NULL,
    last_opened_at TIMESTAMP NULL,
    last_clicked_at TIMESTAMP NULL,
    last_emailed_at TIMESTAMP NULL,
    total_opens INT UNSIGNED DEFAULT 0,
    total_clicks INT UNSIGNED DEFAULT 0,
    total_emails_received INT UNSIGNED DEFAULT 0,
    double_opt_in_token VARCHAR(64) DEFAULT NULL,
    double_opt_in_confirmed_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE,
    UNIQUE KEY unique_email_client (email, client_id),
    INDEX idx_client_status (client_id, status),
    INDEX idx_client_engagement (client_id, engagement_tier),
    INDEX idx_client_tags (client_id, (CAST(tags AS CHAR(500)))),
    INDEX idx_lead_score (client_id, lead_score),
    INDEX idx_last_opened (client_id, last_opened_at)
);

-- Contact Lists
CREATE TABLE contact_lists (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    client_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(200) NOT NULL,
    description TEXT DEFAULT NULL,
    type ENUM('static','dynamic') DEFAULT 'static',
    filter_rules JSON DEFAULT NULL,                     -- for dynamic lists: {"tag": "buyer", "engagement": "active", "location": "Alicante"}
    contacts_count INT UNSIGNED DEFAULT 0,              -- cached count
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE,
    INDEX idx_client (client_id)
);

-- Contact <-> List Pivot
CREATE TABLE contact_list_pivot (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    client_id BIGINT UNSIGNED NOT NULL,
    contact_id BIGINT UNSIGNED NOT NULL,
    list_id BIGINT UNSIGNED NOT NULL,
    added_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE,
    FOREIGN KEY (contact_id) REFERENCES contacts(id) ON DELETE CASCADE,
    FOREIGN KEY (list_id) REFERENCES contact_lists(id) ON DELETE CASCADE,
    UNIQUE KEY unique_contact_list (contact_id, list_id),
    INDEX idx_client (client_id),
    INDEX idx_list (list_id)
);

-- Suppression List (per client)
CREATE TABLE suppression_lists (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    client_id BIGINT UNSIGNED NOT NULL,
    email VARCHAR(320) NOT NULL,
    reason ENUM('unsubscribed','hard_bounce','complaint','manual') NOT NULL,
    campaign_id BIGINT UNSIGNED DEFAULT NULL,
    added_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE,
    UNIQUE KEY unique_email_client (email, client_id),
    INDEX idx_client (client_id)
);
```

### 2.4 Template Tables

```sql
-- Email Templates
CREATE TABLE templates (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    client_id BIGINT UNSIGNED NOT NULL,
    folder_id BIGINT UNSIGNED DEFAULT NULL,
    name VARCHAR(200) NOT NULL,
    category ENUM('newsletter','promotion','announcement','welcome','transactional','reengagement','event','custom') DEFAULT 'custom',
    mode ENUM('wysiwyg','html','ai','plaintext') DEFAULT 'wysiwyg',
    html_content LONGTEXT DEFAULT NULL,                 -- final rendered HTML
    json_design JSON DEFAULT NULL,                      -- Unlayer editor JSON state (for re-editing)
    plain_text_content TEXT DEFAULT NULL,
    thumbnail_path VARCHAR(500) DEFAULT NULL,
    is_locked TINYINT(1) DEFAULT 0,                     -- locked by admin, editors can only change text
    is_platform_template TINYINT(1) DEFAULT 0,          -- provided by you, visible to all clients
    created_by BIGINT UNSIGNED DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE,
    FOREIGN KEY (folder_id) REFERENCES template_folders(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_client_category (client_id, category),
    INDEX idx_platform (is_platform_template)
);

-- Template Version History
CREATE TABLE template_versions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    template_id BIGINT UNSIGNED NOT NULL,
    version_number INT UNSIGNED NOT NULL,
    html_content LONGTEXT DEFAULT NULL,
    json_design JSON DEFAULT NULL,
    plain_text_content TEXT DEFAULT NULL,
    created_by BIGINT UNSIGNED DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (template_id) REFERENCES templates(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_template (template_id)
);

-- Template Folders
CREATE TABLE template_folders (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    client_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(200) NOT NULL,
    parent_folder_id BIGINT UNSIGNED DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE,
    FOREIGN KEY (parent_folder_id) REFERENCES template_folders(id) ON DELETE CASCADE,
    INDEX idx_client (client_id)
);

-- Saved Reusable Blocks (headers, footers, CTAs)
CREATE TABLE saved_blocks (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    client_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(200) NOT NULL,
    category ENUM('header','footer','product_card','cta','social','divider','custom') DEFAULT 'custom',
    html_content TEXT NOT NULL,
    json_design JSON DEFAULT NULL,
    thumbnail_path VARCHAR(500) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE,
    INDEX idx_client (client_id)
);

-- Global Blocks (update once, updates everywhere)
CREATE TABLE global_blocks (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    client_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(200) NOT NULL,
    identifier VARCHAR(100) NOT NULL,                   -- 'footer', 'header' - used in templates
    html_content TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE,
    UNIQUE KEY unique_identifier_client (identifier, client_id)
);

-- Brand Kit (per client)
CREATE TABLE brand_kits (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    client_id BIGINT UNSIGNED NOT NULL UNIQUE,
    logo_url VARCHAR(500) DEFAULT NULL,
    primary_color CHAR(7) DEFAULT '#2563EB',            -- hex color
    secondary_color CHAR(7) DEFAULT '#1E40AF',
    accent_color CHAR(7) DEFAULT '#F59E0B',
    font_heading VARCHAR(100) DEFAULT 'Arial',
    font_body VARCHAR(100) DEFAULT 'Arial',
    footer_html TEXT DEFAULT NULL,
    social_links JSON DEFAULT NULL,                     -- {"facebook": "url", "instagram": "url", "linkedin": "url"}
    company_address TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE
);

-- Image Library
CREATE TABLE image_library (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    client_id BIGINT UNSIGNED NOT NULL,
    filename VARCHAR(255) NOT NULL,
    original_filename VARCHAR(255) NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    file_size INT UNSIGNED DEFAULT 0,                   -- bytes
    width INT UNSIGNED DEFAULT NULL,
    height INT UNSIGNED DEFAULT NULL,
    mime_type VARCHAR(50) NOT NULL,
    alt_text VARCHAR(500) DEFAULT NULL,
    folder VARCHAR(100) DEFAULT 'general',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE,
    INDEX idx_client (client_id),
    INDEX idx_folder (client_id, folder)
);

-- AI Template Generations (for tracking usage)
CREATE TABLE ai_generations (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    client_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    generation_type ENUM('template','subject_line','content_rewrite') DEFAULT 'template',
    prompt TEXT NOT NULL,
    generated_html LONGTEXT DEFAULT NULL,
    model_used VARCHAR(50) DEFAULT 'claude-sonnet-4-20250514',
    tokens_used INT UNSIGNED DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_client_month (client_id, created_at)
);
```

### 2.5 Campaign Tables

```sql
-- Campaigns
CREATE TABLE campaigns (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    client_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(200) NOT NULL,
    subject VARCHAR(500) NOT NULL,
    subject_b VARCHAR(500) DEFAULT NULL,                -- A/B test variant
    preview_text VARCHAR(200) DEFAULT NULL,             -- inbox preview text
    from_name VARCHAR(200) NOT NULL,
    from_email VARCHAR(320) NOT NULL,
    reply_to VARCHAR(320) DEFAULT NULL,
    template_id BIGINT UNSIGNED DEFAULT NULL,
    list_id BIGINT UNSIGNED DEFAULT NULL,
    segment_rules JSON DEFAULT NULL,                    -- additional filtering on top of list
    html_content LONGTEXT NOT NULL,                     -- final email HTML
    plain_text_content TEXT DEFAULT NULL,
    smtp_account_id BIGINT UNSIGNED DEFAULT NULL,
    status ENUM('draft','scheduled','queued','sending','paused','sent','cancelled','failed') DEFAULT 'draft',
    ab_test_enabled TINYINT(1) DEFAULT 0,
    ab_test_percentage TINYINT UNSIGNED DEFAULT 10,     -- % of list to test
    ab_winner_criteria ENUM('open_rate','click_rate') DEFAULT 'open_rate',
    ab_test_duration_hours TINYINT UNSIGNED DEFAULT 4,  -- hours before picking winner
    scheduled_at TIMESTAMP NULL,
    started_at TIMESTAMP NULL,
    completed_at TIMESTAMP NULL,
    total_recipients INT UNSIGNED DEFAULT 0,
    total_sent INT UNSIGNED DEFAULT 0,
    total_delivered INT UNSIGNED DEFAULT 0,
    total_opened INT UNSIGNED DEFAULT 0,
    total_clicked INT UNSIGNED DEFAULT 0,
    total_bounced INT UNSIGNED DEFAULT 0,
    total_unsubscribed INT UNSIGNED DEFAULT 0,
    total_complained INT UNSIGNED DEFAULT 0,
    pre_rendered TINYINT(1) DEFAULT 0,
    spam_score DECIMAL(3,1) DEFAULT NULL,               -- pre-send spam check score
    created_by BIGINT UNSIGNED DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE,
    FOREIGN KEY (template_id) REFERENCES templates(id) ON DELETE SET NULL,
    FOREIGN KEY (list_id) REFERENCES contact_lists(id) ON DELETE SET NULL,
    FOREIGN KEY (smtp_account_id) REFERENCES smtp_accounts(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_client_status (client_id, status),
    INDEX idx_scheduled (status, scheduled_at)
);

-- Campaign Individual Sends (this table gets BIG — partition by month)
CREATE TABLE campaign_sends (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    client_id BIGINT UNSIGNED NOT NULL,
    campaign_id BIGINT UNSIGNED NOT NULL,
    contact_id BIGINT UNSIGNED NOT NULL,
    ab_variant ENUM('A','B') DEFAULT NULL,
    personalized_html LONGTEXT DEFAULT NULL,            -- pre-rendered personalized HTML (optional)
    status ENUM('pending','queued','sent','delivered','opened','clicked','bounced','failed','skipped') DEFAULT 'pending',
    sent_at TIMESTAMP NULL,
    delivered_at TIMESTAMP NULL,
    opened_at TIMESTAMP NULL,
    clicked_at TIMESTAMP NULL,
    bounced_at TIMESTAMP NULL,
    bounce_type ENUM('hard','soft') DEFAULT NULL,
    bounce_reason VARCHAR(500) DEFAULT NULL,
    retry_count TINYINT UNSIGNED DEFAULT 0,
    next_retry_at TIMESTAMP NULL,
    smtp_message_id VARCHAR(200) DEFAULT NULL,          -- for tracking bounces back to this send
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE,
    FOREIGN KEY (campaign_id) REFERENCES campaigns(id) ON DELETE CASCADE,
    FOREIGN KEY (contact_id) REFERENCES contacts(id) ON DELETE CASCADE,
    INDEX idx_campaign_status (campaign_id, status),
    INDEX idx_client_campaign (client_id, campaign_id),
    INDEX idx_status_retry (status, next_retry_at),
    INDEX idx_smtp_message (smtp_message_id),
    INDEX idx_sent_at (sent_at)
) PARTITION BY RANGE (YEAR(created_at) * 100 + MONTH(created_at)) (
    PARTITION p202602 VALUES LESS THAN (202603),
    PARTITION p202603 VALUES LESS THAN (202604),
    PARTITION p202604 VALUES LESS THAN (202605),
    PARTITION p202605 VALUES LESS THAN (202606),
    PARTITION p202606 VALUES LESS THAN (202607),
    PARTITION p_future VALUES LESS THAN MAXVALUE
);

-- Email Events (opens, clicks, etc.)
CREATE TABLE email_events (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    client_id BIGINT UNSIGNED NOT NULL,
    campaign_send_id BIGINT UNSIGNED NOT NULL,
    campaign_id BIGINT UNSIGNED NOT NULL,
    contact_id BIGINT UNSIGNED NOT NULL,
    event_type ENUM('open','click','unsubscribe','complaint','bounce') NOT NULL,
    link_url VARCHAR(2000) DEFAULT NULL,                -- for click events
    user_agent VARCHAR(500) DEFAULT NULL,
    ip_address VARCHAR(45) DEFAULT NULL,
    device_type ENUM('desktop','mobile','tablet','unknown') DEFAULT 'unknown',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE,
    INDEX idx_campaign (campaign_id),
    INDEX idx_contact (contact_id),
    INDEX idx_event_type (client_id, event_type, created_at),
    INDEX idx_created (created_at)
);

-- Campaign Queue (for n8n dispatcher)
CREATE TABLE campaign_queue (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    client_id BIGINT UNSIGNED NOT NULL,
    campaign_id BIGINT UNSIGNED NOT NULL UNIQUE,
    priority TINYINT UNSIGNED DEFAULT 5,                -- 1=highest (enterprise), 5=lowest (free)
    status ENUM('waiting','processing','completed','failed') DEFAULT 'waiting',
    batch_size INT UNSIGNED DEFAULT 50,
    current_offset INT UNSIGNED DEFAULT 0,
    total_to_send INT UNSIGNED DEFAULT 0,
    started_at TIMESTAMP NULL,
    completed_at TIMESTAMP NULL,
    last_batch_at TIMESTAMP NULL,
    error_message TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE,
    FOREIGN KEY (campaign_id) REFERENCES campaigns(id) ON DELETE CASCADE,
    INDEX idx_status_priority (status, priority, created_at)
);
```

### 2.6 SMTP & Settings Tables

```sql
-- SMTP Accounts (per client)
CREATE TABLE smtp_accounts (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    client_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(100) NOT NULL,                         -- 'My SES Account', 'SendGrid Main'
    provider ENUM('ses','sendgrid','mailgun','postmark','smtp','platform') DEFAULT 'smtp',
    host VARCHAR(200) NOT NULL,
    port SMALLINT UNSIGNED DEFAULT 587,
    username VARCHAR(200) NOT NULL,
    password_encrypted TEXT NOT NULL,                    -- AES-256 encrypted
    encryption ENUM('tls','ssl','none') DEFAULT 'tls',
    from_email VARCHAR(320) DEFAULT NULL,
    from_name VARCHAR(200) DEFAULT NULL,
    daily_limit INT UNSIGNED DEFAULT 500,
    hourly_limit INT UNSIGNED DEFAULT 100,
    sent_today INT UNSIGNED DEFAULT 0,
    sent_this_hour INT UNSIGNED DEFAULT 0,
    last_hour_reset_at TIMESTAMP NULL,
    is_verified TINYINT(1) DEFAULT 0,                   -- tested and working
    is_default TINYINT(1) DEFAULT 0,
    reputation_score DECIMAL(3,1) DEFAULT 100.0,        -- 0-100 based on bounces/complaints
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE,
    INDEX idx_client (client_id)
);

-- Automations
CREATE TABLE automations (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    client_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(200) NOT NULL,
    trigger_type ENUM('contact_added','tag_added','contact_updated','date_field','manual','engagement_drop') NOT NULL,
    trigger_config JSON DEFAULT NULL,                   -- {"tag": "new_subscriber", "list_id": 5}
    status ENUM('active','paused','draft') DEFAULT 'draft',
    total_enrolled INT UNSIGNED DEFAULT 0,
    total_completed INT UNSIGNED DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE,
    INDEX idx_client_status (client_id, status)
);

-- Automation Steps (sequence of emails)
CREATE TABLE automation_steps (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    automation_id BIGINT UNSIGNED NOT NULL,
    step_order TINYINT UNSIGNED NOT NULL,
    step_type ENUM('email','delay','condition','tag','remove_tag') NOT NULL,
    config JSON NOT NULL,                               -- email: {"template_id": 1, "subject": "..."}, delay: {"hours": 24}, condition: {"opened_previous": true}
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (automation_id) REFERENCES automations(id) ON DELETE CASCADE,
    INDEX idx_automation_order (automation_id, step_order)
);

-- Automation Enrollments (tracking who is where in the sequence)
CREATE TABLE automation_enrollments (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    client_id BIGINT UNSIGNED NOT NULL,
    automation_id BIGINT UNSIGNED NOT NULL,
    contact_id BIGINT UNSIGNED NOT NULL,
    current_step INT UNSIGNED DEFAULT 0,
    status ENUM('active','completed','paused','cancelled') DEFAULT 'active',
    next_action_at TIMESTAMP NULL,                      -- when to execute next step
    enrolled_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    completed_at TIMESTAMP NULL,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE,
    FOREIGN KEY (automation_id) REFERENCES automations(id) ON DELETE CASCADE,
    FOREIGN KEY (contact_id) REFERENCES contacts(id) ON DELETE CASCADE,
    UNIQUE KEY unique_automation_contact (automation_id, contact_id),
    INDEX idx_next_action (status, next_action_at)
);

-- Client Settings (key-value)
CREATE TABLE settings (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    client_id BIGINT UNSIGNED NOT NULL,
    setting_key VARCHAR(100) NOT NULL,
    setting_value TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE,
    UNIQUE KEY unique_client_key (client_id, setting_key)
);
```

### 2.7 Default Data Seeders

Create Laravel seeders for:

```php
// Plans seeder
$plans = [
    ['name' => 'Free', 'slug' => 'free', 'max_contacts' => 500, 'max_emails_per_month' => 1000, 'max_templates' => 5, 'max_users' => 1, 'max_image_storage_mb' => 50, 'price_monthly' => 0, 'features' => json_encode(['automations' => false, 'ab_testing' => false, 'ai_generation_monthly' => 3, 'html_editor' => false, 'brand_kit' => false, 'conditional_content' => false, 'custom_domain' => false, 'white_label' => false, 'dark_mode_preview' => false, 'template_lock' => false, 'version_history_limit' => 3, 'saved_blocks_limit' => 5, 'stock_photos' => false, 'pre_send_checks' => 'basic'])],
    ['name' => 'Starter', 'slug' => 'starter', 'max_contacts' => 2000, 'max_emails_per_month' => 10000, 'max_templates' => 20, 'max_users' => 3, 'max_image_storage_mb' => 500, 'price_monthly' => 19.00, 'features' => json_encode(['automations' => false, 'ab_testing' => false, 'ai_generation_monthly' => 20, 'html_editor' => true, 'brand_kit' => true, 'conditional_content' => false, 'custom_domain' => false, 'white_label' => false, 'dark_mode_preview' => false, 'template_lock' => false, 'version_history_limit' => 10, 'saved_blocks_limit' => 20, 'stock_photos' => true, 'pre_send_checks' => 'full'])],
    ['name' => 'Pro', 'slug' => 'pro', 'max_contacts' => 10000, 'max_emails_per_month' => 50000, 'max_templates' => 999999, 'max_users' => 10, 'max_image_storage_mb' => 2048, 'price_monthly' => 49.00, 'features' => json_encode(['automations' => true, 'ab_testing' => true, 'ai_generation_monthly' => 100, 'html_editor' => true, 'brand_kit' => true, 'conditional_content' => true, 'custom_domain' => true, 'white_label' => false, 'dark_mode_preview' => true, 'template_lock' => true, 'version_history_limit' => 999999, 'saved_blocks_limit' => 999999, 'stock_photos' => true, 'pre_send_checks' => 'full'])],
    ['name' => 'Enterprise', 'slug' => 'enterprise', 'max_contacts' => 999999, 'max_emails_per_month' => 999999, 'max_templates' => 999999, 'max_users' => 999999, 'max_image_storage_mb' => 10240, 'price_monthly' => 149.00, 'features' => json_encode(['automations' => true, 'ab_testing' => true, 'ai_generation_monthly' => 999999, 'html_editor' => true, 'brand_kit' => true, 'conditional_content' => true, 'custom_domain' => true, 'white_label' => true, 'dark_mode_preview' => true, 'template_lock' => true, 'version_history_limit' => 999999, 'saved_blocks_limit' => 999999, 'stock_photos' => true, 'pre_send_checks' => 'full_custom'])],
];

// Super admin user seeder (client_id = 1 is the platform owner)
// Create a "Platform" client first, then create the super admin user under it
```

---

## 3. AUTHENTICATION & MULTI-TENANCY

### 3.1 Tenant Isolation (CRITICAL)

This is the most important security feature. Every database model that belongs to a client MUST use a global scope.

**Create a `BelongsToTenant` trait:**

```php
// app/Traits/BelongsToTenant.php
// This trait:
// 1. Adds a global scope that automatically appends WHERE client_id = ? to EVERY query
// 2. Automatically sets client_id when creating new records
// 3. The client_id comes from the authenticated user's client_id (Auth::user()->client_id)
// 4. Super admins can bypass the scope when needed

// Apply this trait to ALL models: Contact, ContactList, Template, Campaign, CampaignSend, 
// SmtpAccount, Automation, SuppressionList, AuditLog, SavedBlock, GlobalBlock, BrandKit, 
// ImageLibrary, Setting, etc.
```

**Create `TenantIsolation` middleware:**

```php
// app/Http/Middleware/TenantIsolation.php
// This middleware:
// 1. Runs on EVERY client route
// 2. Extracts client_id from authenticated user
// 3. Sets it in a singleton TenantService so it's available everywhere
// 4. Verifies the client account is active (not suspended/cancelled)
// 5. If client is suspended, redirect to a "Account Suspended" page
```

### 3.2 Authentication Flow

```
Registration:
1. User fills form: company name, name, email, password
2. System creates: client record (plan = Free, status = trial) → user record (role = admin)
3. Send email verification
4. After verification → redirect to onboarding wizard

Login:
1. Email + Password
2. If 2FA enabled → prompt for TOTP code
3. Rate limit: 5 failed attempts → lock for 15 minutes
4. On success: update last_login_at, last_login_ip
5. Set session with client_id and user role

Roles:
- super_admin: can access /admin routes, can impersonate any client
- admin: full access to their client dashboard, can manage team
- editor: can create/edit contacts, templates, campaigns. Cannot manage team or billing.
- viewer: read-only access to dashboard and analytics
```

### 3.3 Route Structure

```php
// routes/web.php

// Public routes
Route::get('/', 'HomeController@index');                    // Landing page
Route::get('/register', 'Auth\RegisterController@show');
Route::post('/register', 'Auth\RegisterController@register');
Route::get('/login', 'Auth\LoginController@show');
Route::post('/login', 'Auth\LoginController@login');
Route::get('/forgot-password', 'Auth\ForgotPasswordController@show');

// Tracking routes (no auth needed)
Route::get('/t/o/{hash}', 'Api\TrackingController@open');       // open tracking pixel
Route::get('/t/c/{hash}', 'Api\TrackingController@click');      // click tracking redirect
Route::get('/unsubscribe/{token}', 'Api\UnsubscribeController@show');
Route::post('/unsubscribe/{token}', 'Api\UnsubscribeController@process');

// Client dashboard routes (requires auth + tenant isolation)
Route::middleware(['auth', 'tenant', 'verified'])->prefix('dashboard')->group(function () {
    Route::get('/', 'Client\DashboardController@index');
    
    // Contacts
    Route::resource('contacts', 'Client\ContactController');
    Route::post('contacts/import', 'Client\ContactController@import');
    Route::get('contacts/export', 'Client\ContactController@export');
    Route::post('contacts/bulk-action', 'Client\ContactController@bulkAction');
    
    // Lists
    Route::resource('lists', 'Client\ListController');
    
    // Templates
    Route::resource('templates', 'Client\TemplateController');
    Route::post('templates/{id}/duplicate', 'Client\TemplateController@duplicate');
    Route::get('templates/{id}/versions', 'Client\TemplateController@versions');
    Route::post('templates/{id}/restore/{version}', 'Client\TemplateController@restore');
    Route::post('templates/ai-generate', 'Client\TemplateController@aiGenerate');
    Route::resource('template-folders', 'Client\TemplateFolderController');
    Route::resource('saved-blocks', 'Client\SavedBlockController');
    Route::resource('global-blocks', 'Client\GlobalBlockController');
    
    // Brand Kit
    Route::get('brand-kit', 'Client\BrandKitController@edit');
    Route::put('brand-kit', 'Client\BrandKitController@update');
    
    // Image Library
    Route::get('images', 'Client\ImageLibraryController@index');
    Route::post('images/upload', 'Client\ImageLibraryController@upload');
    Route::delete('images/{id}', 'Client\ImageLibraryController@destroy');
    
    // Campaigns
    Route::resource('campaigns', 'Client\CampaignController');
    Route::post('campaigns/{id}/schedule', 'Client\CampaignController@schedule');
    Route::post('campaigns/{id}/send-now', 'Client\CampaignController@sendNow');
    Route::post('campaigns/{id}/pause', 'Client\CampaignController@pause');
    Route::post('campaigns/{id}/cancel', 'Client\CampaignController@cancel');
    Route::post('campaigns/{id}/test-send', 'Client\CampaignController@testSend');
    Route::get('campaigns/{id}/preview', 'Client\CampaignController@preview');
    Route::get('campaigns/{id}/stats', 'Client\CampaignController@stats');
    Route::get('campaigns/{id}/spam-check', 'Client\CampaignController@spamCheck');
    
    // Automations
    Route::resource('automations', 'Client\AutomationController');
    Route::post('automations/{id}/activate', 'Client\AutomationController@activate');
    Route::post('automations/{id}/pause', 'Client\AutomationController@pause');
    
    // Analytics
    Route::get('analytics', 'Client\AnalyticsController@index');
    Route::get('analytics/campaigns', 'Client\AnalyticsController@campaigns');
    Route::get('analytics/contacts', 'Client\AnalyticsController@contacts');
    Route::get('analytics/engagement', 'Client\AnalyticsController@engagement');
    
    // Team Management
    Route::resource('team', 'Client\TeamController');
    
    // SMTP Accounts
    Route::resource('smtp-accounts', 'Client\SmtpAccountController');
    Route::post('smtp-accounts/{id}/test', 'Client\SmtpAccountController@test');
    Route::post('smtp-accounts/{id}/set-default', 'Client\SmtpAccountController@setDefault');
    
    // Settings
    Route::get('settings', 'Client\SettingsController@index');
    Route::put('settings', 'Client\SettingsController@update');
    Route::get('settings/api-keys', 'Client\SettingsController@apiKeys');
    Route::post('settings/api-keys/regenerate', 'Client\SettingsController@regenerateApiKey');
    
    // Billing
    Route::get('billing', 'Client\BillingController@index');
    Route::post('billing/subscribe', 'Client\BillingController@subscribe');
    Route::post('billing/cancel', 'Client\BillingController@cancel');
    Route::get('billing/invoices', 'Client\BillingController@invoices');
    
    // GDPR
    Route::get('gdpr/export/{contact_id}', 'Client\GdprController@exportContactData');
    Route::delete('gdpr/delete/{contact_id}', 'Client\GdprController@deleteContactData');
});

// Super Admin routes
Route::middleware(['auth', 'role:super_admin'])->prefix('admin')->group(function () {
    Route::get('/', 'Admin\DashboardController@index');
    Route::resource('clients', 'Admin\ClientController');
    Route::post('clients/{id}/suspend', 'Admin\ClientController@suspend');
    Route::post('clients/{id}/activate', 'Admin\ClientController@activate');
    Route::post('clients/{id}/impersonate', 'Admin\ClientController@impersonate');
    Route::resource('plans', 'Admin\PlanController');
    Route::get('global-suppressions', 'Admin\GlobalSuppressionController@index');
    Route::get('smtp-pool', 'Admin\SmtpPoolController@index');
    Route::get('system-health', 'Admin\SystemHealthController@index');
    Route::get('revenue', 'Admin\RevenueController@index');
});

// API routes (for n8n webhooks and external integrations)
Route::middleware(['api.key'])->prefix('api/v1')->group(function () {
    Route::post('webhooks/campaign-status', 'Api\WebhookController@campaignStatus');
    Route::post('webhooks/bounce', 'Api\BounceController@handle');
    Route::post('webhooks/complaint', 'Api\BounceController@complaint');
    Route::post('contacts', 'Api\ContactApiController@store');
    Route::get('contacts', 'Api\ContactApiController@index');
    Route::delete('contacts/{id}', 'Api\ContactApiController@destroy');
});

// Stripe webhook (separate auth)
Route::post('webhooks/stripe', 'Billing\StripeWebhookController@handle');
```

---

## 4. SUPER ADMIN PANEL

### Pages to build:

**4.1 Dashboard** (`/admin`)
- Total clients count (by status: trial, active, suspended)
- Total emails sent this month (all clients combined)
- Revenue dashboard: MRR, new signups this month, churn
- Graph: emails sent per day (last 30 days)
- Graph: new signups per week
- Recent activity feed (latest client signups, campaigns sent)
- System health: n8n queue depth, MySQL size, Redis memory

**4.2 Client Management** (`/admin/clients`)
- Table: company name, plan, status, contacts count, emails sent this month, created date
- Search/filter by name, plan, status
- Actions: view details, suspend, activate, delete, impersonate
- Client detail page: full usage stats, audit log, SMTP accounts, campaigns list

**4.3 Plan Management** (`/admin/plans`)
- CRUD for plans
- Edit limits, features, pricing

**4.4 Global Suppression List** (`/admin/global-suppressions`)
- View/search all globally suppressed emails
- Add/remove entries
- Import from file

**4.5 System Health** (`/admin/system-health`)
- MySQL: database size, slow queries, connection count
- Redis: memory usage, key count
- n8n: queue depth, active workflows, failed executions
- Sending: total emails today, bounce rate, complaint rate

---

## 5. CLIENT DASHBOARD

### Main Dashboard Page (`/dashboard`)
- Welcome message with client name
- Quick stats cards: total contacts, total campaigns, emails sent this month, average open rate
- Usage bar: "2,340 / 10,000 emails used this month"
- Recent campaigns table (last 5) with status and key metrics
- Quick actions: "Create Campaign", "Import Contacts", "Create Template"
- Engagement overview chart (opens/clicks last 30 days)

---

## 6. CONTACT MANAGEMENT

### 6.1 Contact List Page (`/dashboard/contacts`)
- Paginated table (50 per page) with columns: email, name, status, tags, lead score, engagement tier, last activity, created
- Search bar (searches email, name, company)
- Filters: status, engagement tier, tags, list membership, date range
- Sort by any column
- Bulk actions: select all / select visible → tag, untag, delete, add to list, remove from list, export selected
- "Add Contact" button → modal form
- "Import" button → CSV upload page
- "Export" button → download filtered results as CSV

### 6.2 Contact Import (`/dashboard/contacts/import`)
- Step 1: Upload CSV/Excel file (drag and drop or file picker). Max 50MB.
- Step 2: Column mapping — show first 5 rows preview, let user map CSV columns to contact fields (email, first_name, last_name, phone, company, tags, custom fields)
- Step 3: Options — choose list to add to, set consent source, handle duplicates (skip/update/overwrite)
- Step 4: Processing — show progress bar. Process in background via Laravel job.
- Step 5: Results — "Imported 950 contacts, 30 duplicates skipped, 20 invalid emails"
- Use Papa Parse (JS) for client-side CSV preview, server-side processing with Laravel Excel or League\Csv

### 6.3 Contact Export
- Export current filtered view as CSV
- Include fields: email, first_name, last_name, phone, company, tags, status, lead_score, created_at
- Download as `contacts_export_2026-02-20.csv`

### 6.4 Single Contact View (`/dashboard/contacts/{id}`)
- All contact details editable
- Tags (add/remove with autocomplete)
- Custom fields (key-value pairs)
- Activity timeline: emails sent, opens, clicks, bounces, list changes
- Lists this contact belongs to
- Lead score breakdown
- Quick actions: unsubscribe, delete, add to list

---

## 7. EMAIL TEMPLATE BUILDER

### 7.1 Template List Page (`/dashboard/templates`)
- Grid view (thumbnails) and list view toggle
- Filter by category, folder
- Folders sidebar for organization
- "Create Template" button with mode selection:
  - Drag & Drop Builder (WYSIWYG)
  - HTML Code Editor
  - AI Generate
  - Plain Text
  - Start from Template Library

### 7.2 WYSIWYG Editor (`/dashboard/templates/create?mode=wysiwyg`)

**Use Unlayer (https://unlayer.com) embedded editor.** It's free for basic use and provides:
- Drag & drop blocks: text, image, button, divider, spacer, social, video, HTML, columns
- Style panel: fonts, colors, spacing, borders, backgrounds
- Mobile responsive design built-in
- Merge tag dropdown: click to insert {{first_name}}, {{company}}, etc.
- Undo/redo
- Save design as JSON (for re-editing) + export as HTML

**Integration code:**
```html
<!-- Include Unlayer -->
<script src="https://editor.unlayer.com/embed.js"></script>
<div id="editor-container" style="height: 800px;"></div>
<script>
  unlayer.init({
    id: 'editor-container',
    projectId: YOUR_UNLAYER_PROJECT_ID, // free tier available
    displayMode: 'email',
    features: {
      textEditor: { spellChecker: true },
      preview: true,
    },
    mergeTags: {
      first_name: { name: "First Name", value: "{{first_name}}" },
      last_name: { name: "Last Name", value: "{{last_name}}" },
      email: { name: "Email", value: "{{email}}" },
      company: { name: "Company", value: "{{company}}" },
      unsubscribe_url: { name: "Unsubscribe URL", value: "{{unsubscribe_url}}" },
      view_in_browser: { name: "View in Browser", value: "{{view_in_browser_url}}" },
      current_year: { name: "Current Year", value: "{{current_year}}" },
    },
    // Load brand kit colors
    appearance: {
      theme: 'modern_light',
    },
  });

  // Save template
  function saveTemplate() {
    unlayer.exportHtml(function(data) {
      var json = data.design;  // save this to templates.json_design
      var html = data.html;    // save this to templates.html_content
      // POST to /dashboard/templates via AJAX
    });
  }

  // Load existing template for editing
  function loadTemplate(jsonDesign) {
    unlayer.loadDesign(jsonDesign);
  }
</script>
```

### 7.3 HTML Code Editor (`/dashboard/templates/create?mode=html`)
- Use CodeMirror or Monaco editor (VS Code editor in browser)
- Split view: code on left, live preview on right (use iframe for preview)
- Syntax highlighting for HTML/CSS
- Auto-complete for merge tags
- HTML validation warnings
- "Paste HTML" option for importing from other tools
- Auto-inject responsive meta tags if missing

### 7.4 AI Template Generation (`/dashboard/templates/create?mode=ai`)
- Text area for prompt: "Describe the email you want..."
- Options: category dropdown, color scheme preference, tone (formal/casual/friendly)
- "Generate" button → calls Claude API → returns HTML
- Preview the generated HTML
- "Edit in WYSIWYG" or "Edit HTML" buttons to refine
- Track usage against monthly AI generation limit

**Claude API call for template generation:**
```php
// app/Services/AiTemplateService.php
// System prompt: "You are an email template designer. Generate responsive HTML email templates. 
// Use inline CSS (email clients don't support external CSS). Make it mobile-responsive.
// Use table-based layout for maximum email client compatibility.
// Include merge tags: {{first_name}}, {{unsubscribe_url}}, {{view_in_browser_url}}.
// Include an unsubscribe link in the footer.
// Brand colors: {primary}, {secondary}, {accent} from client's brand kit."
```

### 7.5 Template Library (`/dashboard/templates/library`)
- Show platform-provided templates (is_platform_template = 1)
- Categories: Newsletter, Promotion, Welcome, Announcement, etc.
- Click to preview → "Use This Template" copies it to client's templates for customization

### 7.6 Pre-Send Quality Checks

When a template or campaign is being finalized, run these checks and show a scorecard:

```php
// app/Services/DeliverabilityService.php
class DeliverabilityService {
    public function checkTemplate(string $html, string $subject): array {
        $issues = [];
        $score = 100;
        
        // Subject line checks
        if (strlen($subject) > 60) $issues[] = ['warn', 'Subject line is long (>60 chars)'];
        if (preg_match('/[A-Z]{5,}/', $subject)) { $issues[] = ['error', 'Subject contains excessive caps']; $score -= 15; }
        if (str_contains($subject, '!!!')) { $issues[] = ['error', 'Multiple exclamation marks in subject']; $score -= 10; }
        
        // Spam word detection
        $spamWords = ['FREE', 'ACT NOW', 'LIMITED TIME', 'CLICK HERE', 'BUY NOW', 'WINNER', 'CONGRATULATIONS', 'NO OBLIGATION', 'RISK FREE'];
        foreach ($spamWords as $word) {
            if (stripos($html, $word) !== false) { $issues[] = ['warn', "Contains spam trigger: '$word'"]; $score -= 5; }
        }
        
        // Link checks
        if (substr_count($html, '<a ') > 15) { $issues[] = ['warn', 'Too many links (>15)']; $score -= 5; }
        
        // Image ratio
        $imageCount = substr_count($html, '<img');
        $textLength = strlen(strip_tags($html));
        if ($imageCount > 0 && $textLength < 500) { $issues[] = ['warn', 'Low text-to-image ratio']; $score -= 10; }
        
        // Missing essentials
        if (stripos($html, '{{unsubscribe_url}}') === false && stripos($html, 'unsubscribe') === false) { $issues[] = ['error', 'Missing unsubscribe link']; $score -= 20; }
        
        // Missing alt text on images
        if (preg_match('/<img(?![^>]*alt=)[^>]*>/i', $html)) { $issues[] = ['warn', 'Some images missing alt text']; $score -= 3; }
        
        // Email size
        $sizeKb = strlen($html) / 1024;
        if ($sizeKb > 100) { $issues[] = ['warn', "Email is large ({$sizeKb}KB). Recommend under 100KB."]; $score -= 5; }
        
        return ['score' => max(0, $score), 'issues' => $issues];
    }
}
```

---

## 8. CAMPAIGN MANAGEMENT

### 8.1 Campaign List Page (`/dashboard/campaigns`)
- Table: name, status, list, sent/delivered/opened/clicked, scheduled date, created date
- Status badges: Draft, Scheduled, Sending, Sent, Paused, Cancelled
- Filter by status
- Quick actions: edit (if draft), view stats, duplicate, delete

### 8.2 Campaign Creation Wizard (`/dashboard/campaigns/create`)

**Step 1: Setup**
- Campaign name (internal)
- From name, from email, reply-to email
- Select SMTP account (or use default)

**Step 2: Recipients**
- Select list
- Optional: add segment filters on top of list (tag equals, engagement tier, custom field matches)
- Show estimated recipient count
- Exclude contacts: by tag, by status, or from another list

**Step 3: Content**
- Select template (from client's templates)
- OR create new template inline
- Edit subject line
- Edit preview text
- A/B test toggle: if enabled, enter Subject B, set test % and duration
- Preview: desktop/mobile toggle
- Test send: enter email address → send preview

**Step 4: Review & Send**
- Summary: from, to, subject, estimated recipients
- Deliverability score (from DeliverabilityService)
- Issues/warnings list
- Options: "Send Now" / "Schedule for later" (date/time picker with timezone)
- Confirm button

**Step 5: On Send/Schedule**
```php
// When "Send Now" or scheduled time arrives:
// 1. Create campaign_sends records for all eligible contacts (status=pending)
//    - Skip contacts in suppression list
//    - Skip contacts in global suppression list
//    - Skip unsubscribed/bounced contacts
// 2. If pre_render is enabled: run PreRenderCampaign job (personalize all HTML)
// 3. Add to campaign_queue table
// 4. Trigger n8n webhook: POST /api/v1/webhooks/campaign-status
//    Body: { "campaign_id": 123, "client_id": 5, "action": "start", "total": 950 }
// 5. Update campaign status to 'queued'
```

### 8.3 Campaign Stats Page (`/dashboard/campaigns/{id}/stats`)
- Real-time stats (poll every 10 seconds while sending):
  - Sent / Delivered / Opened / Clicked / Bounced / Unsubscribed
  - Percentages and progress bars
- Timeline chart: sends/opens/clicks over time
- Link click breakdown: which links were clicked and how many times
- Device breakdown: desktop/mobile/tablet
- Bounce details: list of bounced emails with reasons
- A/B test results (if enabled): which variant won and why

---

## 9. N8N INTEGRATION & SENDING ENGINE

### 9.1 Campaign Dispatcher Workflow

This is the main n8n workflow that sends emails. It runs as a loop.

```
WORKFLOW: Campaign Dispatcher

Trigger: Cron (every 1 minute) OR Webhook from Laravel

Step 1: [MySQL Node] Check campaign_queue for next campaign
  Query: SELECT cq.*, c.html_content, c.subject, c.from_name, c.from_email, c.reply_to,
         c.plain_text_content, cl.api_key, sa.*
         FROM campaign_queue cq
         JOIN campaigns c ON c.id = cq.campaign_id
         JOIN clients cl ON cl.id = cq.client_id
         LEFT JOIN smtp_accounts sa ON sa.id = c.smtp_account_id
         WHERE cq.status = 'waiting' OR cq.status = 'processing'
         ORDER BY cq.priority ASC, cq.created_at ASC
         LIMIT 1
  
  If no results → stop (nothing to send)

Step 2: [MySQL Node] Update queue status to 'processing'

Step 3: [MySQL Node] Fetch batch of pending sends
  Query: SELECT cs.id, cs.contact_id, cs.personalized_html,
         ct.email, ct.first_name, ct.last_name, ct.company
         FROM campaign_sends cs
         JOIN contacts ct ON ct.id = cs.contact_id
         WHERE cs.campaign_id = {campaign_id}
         AND cs.status = 'pending'
         AND ct.status = 'subscribed'
         LIMIT {batch_size}  -- typically 50

  If no results → mark queue as 'completed', update campaign status to 'sent' → stop

Step 4: [SplitInBatches Node] Loop through contacts

Step 5: [IF Node] Check suppression
  - Check if email exists in suppression_lists (client level)
  - Check if email exists in global_suppressions
  - If suppressed → update campaign_send status to 'skipped' → skip to next

Step 6: [Function Node] Personalize email
  - Replace {{first_name}} with contact's first_name (or fallback "there")
  - Replace {{last_name}} with contact's last_name
  - Replace {{email}} with contact's email
  - Replace {{company}} with contact's company
  - Replace {{unsubscribe_url}} with https://yourdomain.com/unsubscribe/{unique_token}
  - Replace {{view_in_browser_url}} with https://yourdomain.com/view/{campaign_send_id}
  - Replace {{current_year}} with current year
  - Wrap all <a href="..."> links with tracking redirect:
    Original: <a href="https://example.com">
    Tracked:  <a href="https://yourdomain.com/t/c/{hash}?url=https://example.com">
  - Add open tracking pixel before </body>:
    <img src="https://yourdomain.com/t/o/{hash}" width="1" height="1" style="display:none;">

Step 7: [SMTP Node / HTTP Node] Send email
  - Use client's SMTP credentials (decrypted)
  - Set headers: From, Reply-To, List-Unsubscribe, List-Unsubscribe-Post
  - Send both HTML and plain text (multipart/alternative)
  - Capture SMTP message ID

Step 8: [MySQL Node] Update campaign_send
  - status = 'sent'
  - sent_at = NOW()
  - smtp_message_id = {message_id from SMTP}

Step 9: [MySQL Node] Update campaign counters
  - INCREMENT campaigns.total_sent

Step 10: [Wait Node] Throttle delay
  - Random delay between 2-8 seconds between emails
  - After full batch: wait 30 seconds before next batch

Step 11: [MySQL Node] Update queue offset
  - current_offset += batch_size
  - last_batch_at = NOW()

Step 12: Loop back to Step 3 for next batch

IMPORTANT:
- Check SMTP hourly/daily limits before each batch
- If bounce rate > 3% during sending → pause campaign, alert admin
- If SMTP error rate > 5% → pause and switch to backup SMTP (if available)
- Log all errors to campaign_queue.error_message
```

### 9.2 Bounce Handler Workflow

```
WORKFLOW: Bounce Handler

Trigger: Webhook POST /api/v1/webhooks/bounce
  (Called by SES/SendGrid/Mailgun when bounces occur)

Step 1: Parse webhook payload
  - Extract: email, bounce type (hard/soft), reason, smtp_message_id

Step 2: [MySQL Node] Find the campaign_send by smtp_message_id

Step 3: [MySQL Node] Update campaign_send
  - status = 'bounced', bounce_type, bounce_reason, bounced_at = NOW()

Step 4: [MySQL Node] Create email_event
  - event_type = 'bounce'

Step 5: [IF Node] If hard bounce:
  - Update contact status to 'bounced'
  - Add to client's suppression_list (reason = 'hard_bounce')
  - Add to global_suppressions if repeated across clients
  - Decrement SMTP account reputation_score

Step 6: [MySQL Node] Update campaign counters
  - INCREMENT campaigns.total_bounced

Step 7: [IF Node] Check campaign bounce rate
  - If (total_bounced / total_sent) > 0.03 → pause campaign, notify admin
```

### 9.3 Automation Trigger Workflow

```
WORKFLOW: Automation Processor

Trigger: Cron (every 5 minutes)

Step 1: [MySQL Node] Fetch due automation enrollments
  Query: SELECT ae.*, a.*, ct.*
         FROM automation_enrollments ae
         JOIN automations a ON a.id = ae.automation_id
         JOIN contacts ct ON ct.id = ae.contact_id
         WHERE ae.status = 'active'
         AND ae.next_action_at <= NOW()
         LIMIT 100

Step 2: [Loop] For each enrollment:
  - Fetch current step from automation_steps
  - Execute step:
    - 'email': send personalized email (similar to campaign send)
    - 'delay': set next_action_at = NOW() + delay hours
    - 'condition': check if condition met → advance or skip
    - 'tag': add tag to contact
  - Advance to next step or mark as completed
```

### 9.4 Retry Failed Sends Workflow

```
WORKFLOW: Retry Failed

Trigger: Cron (every 15 minutes)

Step 1: [MySQL Node] Fetch failed sends ready for retry
  Query: SELECT * FROM campaign_sends 
         WHERE status = 'failed' 
         AND retry_count < 3 
         AND next_retry_at <= NOW()

Step 2: Retry sending (same as campaign dispatcher Step 6-8)

Step 3: If still fails:
  - Increment retry_count
  - Set next_retry_at: attempt 1 = +5min, attempt 2 = +30min, attempt 3 = +2hours
  - After 3 failures: mark as permanently failed
```

### 9.5 Engagement Scoring Workflow

```
WORKFLOW: Update Engagement Scores

Trigger: Cron (daily at 2 AM)

Step 1: [MySQL Node] Update lead scores based on activity
  - +5 points for each open in last 30 days
  - +10 points for each click in last 30 days
  - -2 points for each day since last open (max -60)
  - Score range: 0-100

Step 2: [MySQL Node] Update engagement tiers
  - lead_score >= 80 → 'hot'
  - lead_score >= 50 → 'active'
  - lead_score >= 20 → 'lukewarm'
  - lead_score >= 1 → 'cold'
  - lead_score = 0 AND last_opened_at < 180 days ago → 'dead'

Step 3: [MySQL Node] Auto-suppress dead contacts
  - Contacts with tier = 'dead' → don't include in sends (but don't delete)
```

---

## 10. TRACKING SYSTEM

### 10.1 Open Tracking

```php
// routes: GET /t/o/{hash}
// Controller: Api\TrackingController@open

// The {hash} is a base64 encoded string containing: campaign_send_id:contact_id:campaign_id
// On hit:
// 1. Decode hash
// 2. Record email_event (event_type = 'open', user_agent, ip, device_type)
// 3. Update campaign_sends: opened_at = NOW() (only first open)
// 4. Update contacts: last_opened_at = NOW(), total_opens++
// 5. Update campaigns: total_opened++ (only count first open per contact)
// 6. Return 1x1 transparent GIF pixel
//    header('Content-Type: image/gif');
//    echo base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7');
```

### 10.2 Click Tracking

```php
// routes: GET /t/c/{hash}?url={original_url}
// Controller: Api\TrackingController@click

// On hit:
// 1. Decode hash → get campaign_send_id, contact_id, campaign_id
// 2. Validate and sanitize the redirect URL
// 3. Record email_event (event_type = 'click', link_url, user_agent, ip, device_type)
// 4. Update campaign_sends: clicked_at = NOW() (only first click)
// 5. Update contacts: last_clicked_at = NOW(), total_clicks++
// 6. Update campaigns: total_clicked++ (only count first click per contact)
// 7. 302 redirect to original URL
```

### 10.3 Unsubscribe Handling

```php
// routes: GET /unsubscribe/{token}
// The {token} is a unique per-contact hash (stored in contacts.double_opt_in_token or generated)

// Show page with options:
// - "Unsubscribe from this type of email" (if preference center enabled)
// - "Unsubscribe from all emails"
// - Optional: feedback reason (too many emails, not relevant, didn't subscribe)

// On POST:
// 1. Update contact status to 'unsubscribed'
// 2. Add to suppression_list (reason = 'unsubscribed')
// 3. Record email_event (event_type = 'unsubscribe')
// 4. Update campaign: total_unsubscribed++
// 5. Show confirmation page
```

---

## 11. ANALYTICS & REPORTING

### 11.1 Client Analytics Dashboard (`/dashboard/analytics`)

**Overview Cards:**
- Total contacts (with % growth this month)
- Emails sent this month (with usage bar)
- Average open rate (last 30 days)
- Average click rate (last 30 days)

**Charts (use Chart.js):**
- Line chart: emails sent per day (last 30 days)
- Line chart: opens and clicks per day (last 30 days)
- Bar chart: campaign performance comparison (last 10 campaigns)
- Pie chart: contact engagement tiers breakdown
- Pie chart: device type breakdown (desktop/mobile/tablet)

**Campaign Performance Table:**
- All campaigns with: sent, delivered, opened %, clicked %, bounced %, unsubscribed %
- Sortable by any metric
- Export to CSV

### 11.2 Real-Time Campaign Dashboard

While a campaign is sending, show live updating stats:
- Progress bar: "Sending... 456 / 1000"
- Live counters: sent, opens, clicks (update every 10 seconds via AJAX poll)
- Activity feed: "john@email.com opened • 2 seconds ago"

---

## 12. BILLING & PLANS (STRIPE)

### 12.1 Integration

```php
// Use Laravel Cashier for Stripe integration
// composer require laravel/cashier

// Billing page shows:
// - Current plan name and limits
// - Usage this month (contacts, emails, storage)
// - Upgrade/downgrade buttons
// - Payment method management
// - Invoice history with PDF downloads

// Stripe Webhook Handler:
// - invoice.paid → keep client active
// - invoice.payment_failed → send warning email, give 3 day grace period
// - customer.subscription.deleted → downgrade to Free plan
// - customer.subscription.updated → update client's plan_id
```

### 12.2 Usage Limit Enforcement

```php
// app/Services/UsageLimitService.php
// Check before every action:
// - Before adding contact: is contacts_count < plan.max_contacts?
// - Before sending campaign: is emails_sent + recipients < plan.max_emails_per_month?
// - Before creating template: is template_count < plan.max_templates?
// - Before inviting team member: is users_count < plan.max_users?
// - Before uploading image: is total image storage < plan.max_image_storage_mb?
// - Before AI generation: is ai_generations this month < plan.features.ai_generation_monthly?
// If over limit → show upgrade prompt instead of action
```

---

## 13. SECURITY IMPLEMENTATION

### 13.1 Checklist (implement all of these)

```
[x] Passwords hashed with bcrypt (Laravel default)
[x] CSRF tokens on all forms (Laravel default)
[x] SQL injection prevention via Eloquent ORM / prepared statements
[x] XSS prevention: escape all output with {{ }} in Blade templates
[x] Rate limiting on login: 5 attempts per 15 minutes per IP
[x] Rate limiting on API: per client based on plan
[x] SMTP passwords encrypted with AES-256 before storing in DB
[x] API keys hashed (store hash, show key only once on creation)
[x] Session timeout: 30 minutes inactivity
[x] HTTPS everywhere (enforce via middleware)
[x] Tenant isolation via global scopes (NEVER trust client_id from frontend)
[x] Input validation on all form submissions (Laravel Request classes)
[x] File upload validation: check MIME type, max size, scan for PHP code
[x] Webhook signature verification for Stripe, SES, SendGrid
[x] Audit logging for all destructive actions
[x] 2FA via TOTP (Google Authenticator compatible)
[x] Content Security Policy headers
[x] CORS configuration for API endpoints
[x] Database backups: daily automated MySQL dumps
```

### 13.2 Encryption Service

```php
// app/Services/EncryptionService.php
// Use Laravel's built-in encrypt() / decrypt() which uses AES-256-CBC
// Use this for: SMTP passwords, API secrets, 2FA secrets
// NEVER store these in plain text
```

### 13.3 Abuse Detection

```php
// Run via n8n cron job (daily):
// 1. For each client on shared SMTP:
//    - Calculate bounce rate for last 7 days
//    - Calculate complaint rate for last 7 days
//    - If bounce_rate > 5% → auto-pause their campaigns, notify super admin
//    - If complaint_rate > 0.1% → auto-suspend client, notify super admin
// 2. Check for suspicious activity:
//    - Client sending same email to 10+ different lists (spam pattern)
//    - Sudden spike in sends (10x normal volume)
```

---

## 14. PERFORMANCE OPTIMIZATIONS

### 14.1 Database

```sql
-- Key indexes (already defined above, but emphasizing critical ones)
ALTER TABLE contacts ADD INDEX idx_client_email (client_id, email);
ALTER TABLE contacts ADD INDEX idx_client_status (client_id, status);
ALTER TABLE campaign_sends ADD INDEX idx_campaign_status (campaign_id, status);
ALTER TABLE campaign_sends ADD INDEX idx_smtp_message (smtp_message_id);
ALTER TABLE email_events ADD INDEX idx_campaign_created (campaign_id, created_at);

-- campaign_sends table is PARTITIONED by month (see schema above)

-- Archive old data (run monthly):
-- Move campaign_sends older than 6 months to campaign_sends_archive table
-- Move email_events older than 6 months to email_events_archive table
```

### 14.2 Redis Caching

```php
// Cache these with Redis:
// - Dashboard stats: cache for 5 minutes (key: "dashboard_stats:{client_id}")
// - Contact counts per list: cache for 10 minutes
// - Plan features: cache for 1 hour (key: "plan:{plan_id}")
// - Client settings: cache for 30 minutes
// - Brand kit: cache for 1 hour
// - SMTP account details: cache for 15 minutes (clear on update)

// Use Redis for:
// - Session storage (faster than file/database)
// - Queue driver for Laravel jobs (contact imports, pre-rendering)
// - Real-time campaign progress (SET campaign_progress:{id} "456/1000")
```

### 14.3 Application Level

```
- Paginate all lists: 50 items per page
- Lazy load contact activity timeline
- Debounce search inputs: 300ms
- Use Laravel Queues for: CSV imports, campaign pre-rendering, image optimization
- Gzip all responses (configure in web server)
- CDN for static assets (JS, CSS, images)
- Image optimization on upload: compress to max 200KB, resize to max 1200px width
```

---

## 15. API ENDPOINTS SUMMARY

### External API (for clients to integrate)

```
POST   /api/v1/contacts              - Add a contact
GET    /api/v1/contacts              - List contacts (paginated)
GET    /api/v1/contacts/{id}         - Get single contact
PUT    /api/v1/contacts/{id}         - Update contact
DELETE /api/v1/contacts/{id}         - Delete contact
POST   /api/v1/contacts/tags         - Add tags to contacts (bulk)

GET    /api/v1/lists                 - List all lists
POST   /api/v1/lists/{id}/contacts   - Add contact to list

GET    /api/v1/campaigns             - List campaigns
POST   /api/v1/campaigns/{id}/send   - Trigger send

Authentication: API Key in header: X-API-Key: {client_api_key}
Rate limit: Based on plan (Free: 100/hour, Starter: 500/hour, Pro: 2000/hour)
```

### Internal Webhooks (for n8n)

```
POST   /api/v1/webhooks/campaign-status   - n8n reports campaign progress
POST   /api/v1/webhooks/bounce            - SES/SendGrid bounce notifications
POST   /api/v1/webhooks/complaint         - Complaint notifications
POST   /api/v1/webhooks/stripe            - Stripe payment events

Authentication: Internal API key (shared secret between Laravel and n8n)
```

---

## 16. BUILD PHASES

### Phase 1: Foundation (Week 1-2)
```
1. Create Laravel 11 project
2. Configure MySQL database connection
3. Create ALL migration files from Section 2
4. Run migrations and seeders
5. Implement BelongsToTenant trait and TenantScope
6. Implement TenantIsolation middleware
7. Build auth system: registration, login, email verification, 2FA
8. Build super admin panel: dashboard, client management, plan management
9. Build client dashboard layout (Bootstrap 5 sidebar + topbar)
10. Build client main dashboard page with placeholder stats
```

### Phase 2: Contact Management (Week 3)
```
1. Build Contact CRUD (index with search/filter/sort, create, edit, delete)
2. Build CSV import system (upload, column mapping, background processing)
3. Build CSV export
4. Build bulk actions (tag, delete, add to list)
5. Build single contact detail page with activity timeline
6. Build Contact Lists CRUD (static and dynamic)
7. Build contact <-> list management
8. Implement duplicate detection on import
```

### Phase 3: Template System (Week 4-5)
```
1. Build template list page (grid + list view)
2. Integrate Unlayer WYSIWYG editor
3. Build HTML code editor (Monaco/CodeMirror)
4. Build plain text editor
5. Build AI template generation (Claude API integration)
6. Build template library (platform templates)
7. Build template version history
8. Build saved blocks and global blocks
9. Build brand kit management
10. Build image library with upload/management
11. Build template folders
12. Implement DeliverabilityService (spam check)
13. Build template preview (desktop/mobile toggle)
```

### Phase 4: Campaign System & n8n (Week 6-7)
```
1. Build campaign creation wizard (4 steps)
2. Build campaign list page with status management
3. Build campaign scheduling system
4. Build campaign pre-rendering (personalize all emails in advance)
5. Create n8n Campaign Dispatcher workflow
6. Create n8n Bounce Handler workflow  
7. Create n8n Retry Failed workflow
8. Build real-time campaign progress (AJAX polling)
9. Implement SMTP account management (CRUD + test connection)
10. Implement sending throttling and rate limiting
11. Build A/B testing logic
12. Build campaign stats page
```

### Phase 5: Tracking & Analytics (Week 8)
```
1. Build open tracking pixel endpoint
2. Build click tracking redirect endpoint
3. Build unsubscribe page and handler
4. Implement tracking hash generation (secure, unique per send)
5. Build analytics dashboard with Chart.js
6. Build campaign comparison charts
7. Implement engagement scoring (n8n workflow)
8. Build device detection for events
```

### Phase 6: Billing & Security Hardening (Week 9)
```
1. Integrate Stripe via Laravel Cashier
2. Build billing page (plan display, upgrade/downgrade, payment method)
3. Implement usage limit enforcement across all features
4. Implement Stripe webhook handler
5. Build EncryptionService for SMTP passwords
6. Implement audit logging
7. Implement abuse detection
8. Add rate limiting on all endpoints
9. Add Content Security Policy headers
10. Security audit: check all queries use tenant scope
```

### Phase 7: Automations & Polish (Week 10)
```
1. Build automation CRUD (trigger + step builder)
2. Create n8n Automation Processor workflow
3. Build welcome series automation template
4. Build re-engagement automation template
5. Add onboarding wizard for new clients
6. GDPR tools: contact data export, right to be forgotten
7. Mobile responsive testing and fixes
8. Performance testing and optimization
9. Create 10-20 platform email templates
10. Write API documentation
```

---

## ENVIRONMENT VARIABLES (.env)

```env
APP_NAME=SmartMailer
APP_ENV=production
APP_KEY=
APP_URL=https://app.SmartMailer.com

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=SmartMailer
DB_USERNAME=SmartMailer_user
DB_PASSWORD=

REDIS_HOST=127.0.0.1
REDIS_PORT=6379

CACHE_DRIVER=redis
SESSION_DRIVER=redis
QUEUE_CONNECTION=redis

# Stripe
STRIPE_KEY=pk_live_xxx
STRIPE_SECRET=sk_live_xxx
STRIPE_WEBHOOK_SECRET=whsec_xxx

# Claude API (for AI template generation)
ANTHROPIC_API_KEY=sk-ant-xxx

# Unlayer (for WYSIWYG editor)
UNLAYER_PROJECT_ID=xxx

# Platform SMTP (shared pool)
PLATFORM_SMTP_HOST=email-smtp.us-east-1.amazonaws.com
PLATFORM_SMTP_PORT=587
PLATFORM_SMTP_USERNAME=xxx
PLATFORM_SMTP_PASSWORD=xxx

# Tracking domain
TRACKING_DOMAIN=https://track.SmartMailer.com

# Encryption key for SMTP passwords (separate from APP_KEY)
SMTP_ENCRYPTION_KEY=

# n8n Webhook URL
N8N_WEBHOOK_BASE_URL=https://n8n.SmartMailer.com
N8N_API_KEY=

# Unsplash API (stock photos)
UNSPLASH_ACCESS_KEY=
```

---

## NOTES FOR CLAUDE CODE CLI

1. **Start by creating the Laravel project:** `composer create-project laravel/laravel SmartMailer`
2. **Install key packages early:**
   - `composer require laravel/cashier` (Stripe)
   - `composer require maatwebsite/excel` (CSV/Excel import)
   - `composer require pragmarx/google2fa-laravel` (2FA)
   - `composer require intervention/image` (image processing)
3. **Build in order of the phases** — each phase builds on the previous
4. **Test tenant isolation thoroughly** — create 2 test clients and verify data never leaks
5. **Use Laravel's built-in features:** Eloquent ORM, Blade templates, Form Requests, Middleware, Jobs/Queues
6. **Frontend:** Bootstrap 5 + jQuery for simplicity. Use Alpine.js for reactive UI where needed. Chart.js for analytics charts.
7. **All n8n workflows** should be exported as JSON files in the `/n8n/workflows/` directory
8. **Every model with client_id** must use the `BelongsToTenant` trait — no exceptions
9. **Database:** Create all migration files FIRST before creating any models or controllers
10. **SMTP passwords** must ALWAYS be encrypted before storage — never plain text
