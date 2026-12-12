<?php
/**
 * Enumerations used across the system
 */

// Roles
const ROLE_RESIDENT           = 'resident';
const ROLE_PUROK_OFFICER      = 'purok_officer';
const ROLE_BARANGAY_SECRETARY = 'barangay_secretary';
const ROLE_STAFF              = 'staff';
const ROLE_ADMIN              = 'admin';

const ROLE_LABELS = [
    ROLE_RESIDENT           => 'Resident',
    ROLE_PUROK_OFFICER      => 'Purok Officer',
    ROLE_BARANGAY_SECRETARY => 'Barangay Secretary',
    ROLE_STAFF              => 'Staff',
    ROLE_ADMIN              => 'Administrator',
];

// Report statuses
const REPORT_STATUSES = [
    'submitted'         => 'Submitted',
    'pending_review'    => 'Pending Review',
    'verified'          => 'Verified',
    'needs_clarification' => 'Needs Clarification',
    'assigned'          => 'Assigned',
    'in_progress'       => 'In Progress',
    'completed'         => 'Completed',
    'resolved'          => 'Resolved',
    'duplicate'         => 'Duplicate',
    'invalid'           => 'Invalid',
    'outside_coverage'  => 'Outside Coverage',
];

// Request statuses
const REQUEST_STATUSES = [
    'submitted'         => 'Submitted',
    'under_review'      => 'Under Review',
    'needs_information' => 'Needs Information',
    'accepted'          => 'Accepted / Scheduled',
    'in_progress'       => 'In Progress',
    'completed'         => 'Completed',
    'rejected'          => 'Rejected',
    'cancelled'         => 'Cancelled',
];

// Notification types
const NOTIF_SUBMISSION    = 'submission';
const NOTIF_VERIFICATION  = 'verification';
const NOTIF_CLARIFICATION = 'clarification';
const NOTIF_ASSIGNMENT    = 'assignment';
const NOTIF_STATUS        = 'status_change';
const NOTIF_COMPLETION    = 'completion';
const NOTIF_ANNOUNCEMENT  = 'announcement';
const NOTIF_SYSTEM        = 'system';

// Audit actions
const AUDIT_LOGIN           = 'LOGIN';
const AUDIT_LOGOUT          = 'LOGOUT';
const AUDIT_REGISTER        = 'REGISTER';
const AUDIT_CREATE_REPORT   = 'CREATE_REPORT';
const AUDIT_UPDATE_REPORT   = 'UPDATE_REPORT';
const AUDIT_VERIFY_REPORT   = 'VERIFY_REPORT';
const AUDIT_FORWARD_REPORT  = 'FORWARD_REPORT';
const AUDIT_CREATE_REQUEST  = 'CREATE_REQUEST';
const AUDIT_UPDATE_REQUEST  = 'UPDATE_REQUEST';
const AUDIT_ASSIGN          = 'ASSIGN';
const AUDIT_COMPLETE        = 'COMPLETE';
const AUDIT_CREATE_ANNOUNCEMENT = 'CREATE_ANNOUNCEMENT';
const AUDIT_CREATE_USER     = 'CREATE_USER';
const AUDIT_UPDATE_USER     = 'UPDATE_USER';
const AUDIT_DEACTIVATE_USER = 'DEACTIVATE_USER';