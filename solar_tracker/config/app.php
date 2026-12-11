<?php
// URL path of the project on your server. XAMPP default:
// http://localhost/solar_tracker/  ->  "/solar_tracker"
const BASE_URL  = "/solar_tracker";
const APP_NAME  = "SunGrid Solar Solutions";
const PER_PAGE  = 10;

const ROLES = [
    "Admin",
    "Sales Coordinator",
    "Installation Supervisor",
    "Service Coordinator",
    "Technician",
    "Accounts Clerk",
];

// Role permission matrix: permission => roles allowed.
const PERMISSIONS = [
    "customers.manage"      => ["Admin", "Sales Coordinator"],
    "customers.view"        => ["Admin", "Sales Coordinator", "Installation Supervisor", "Service Coordinator"],
    "sites.manage"          => ["Admin", "Sales Coordinator"],
    "sites.view"            => ["Admin", "Sales Coordinator", "Installation Supervisor", "Service Coordinator"],
    "components.manage"     => ["Admin", "Installation Supervisor"],
    "components.view"       => ["Admin", "Installation Supervisor", "Service Coordinator", "Sales Coordinator"],
    "installations.manage"  => ["Admin", "Installation Supervisor"],
    "installations.view"    => ["Admin", "Sales Coordinator", "Installation Supervisor", "Service Coordinator", "Accounts Clerk"],
    "handover.manage"       => ["Admin", "Installation Supervisor"],
    "warranties.manage"     => ["Admin", "Installation Supervisor"],
    "warranties.view"       => ["Admin", "Installation Supervisor", "Service Coordinator", "Sales Coordinator", "Accounts Clerk"],
    "requests.create"       => ["Admin", "Service Coordinator"],
    "requests.assign"       => ["Admin", "Service Coordinator"],
    "requests.view"         => ["Admin", "Service Coordinator", "Installation Supervisor", "Accounts Clerk"],
    "visits.view"           => ["Admin", "Service Coordinator", "Installation Supervisor", "Accounts Clerk", "Technician"],
    "visits.close"          => ["Admin", "Technician"],
    "visits.viewall"        => ["Admin", "Service Coordinator", "Installation Supervisor", "Accounts Clerk"],
    "charges.view"          => ["Admin", "Accounts Clerk"],
    "users.manage"          => ["Admin"],
    "reports.installation"  => ["Admin", "Sales Coordinator", "Installation Supervisor", "Accounts Clerk"],
    "reports.warranty"      => ["Admin", "Installation Supervisor", "Service Coordinator", "Accounts Clerk"],
    "reports.pending"       => ["Admin", "Service Coordinator", "Installation Supervisor"],
    "reports.workload"      => ["Admin", "Service Coordinator"],
    "reports.sales"         => ["Admin", "Sales Coordinator", "Installation Supervisor", "Accounts Clerk"],
    "followups.view"        => ["Admin", "Service Coordinator", "Installation Supervisor"],
    "followups.manage"      => ["Admin", "Service Coordinator", "Installation Supervisor"],
];

// Installation history (team assignment, corrections, cancellations, status changes, follow-up dates)
// is stored inside the approved `handover_items` table. Every history row has a checklist_item that
// starts with this prefix, so it can be told apart from real handover-checklist rows.
const LOG_PREFIX = "[LOG] ";

const INSTALLATION_STATUSES = ["Planned", "In Progress", "Completed", "Cancelled"];
const INSTALLATION_TRANSITIONS = [
    "Planned"     => ["In Progress", "Cancelled"],
    "In Progress" => ["Completed", "Cancelled"],
    "Completed"   => [],
    "Cancelled"   => [],
];
const PRIORITIES = ["Low", "Medium", "High", "Critical"];
const ISSUE_CATEGORIES = [
    "Inverter Issue", "Low Power Generation", "Panel Damage / Dirt", "Wiring / Cable Fault",
    "Battery Issue", "Monitoring / Display", "Routine Maintenance", "Other",
];
const HANDOVER_DEFAULTS = [
    "Solar panels properly installed",
    "Inverter installed and working",
    "Wiring and earthing checked",
    "Net metering / grid connection verified",
    "Customer trained on system use",
    "Documents and warranty cards handed over",
];
const WARRANTY_SOON_DAYS = 30;
