<?php

declare(strict_types=1);

return [
    'business_records' => [
        'customer' => [
            'label' => 'Customers',
            'singular' => 'Customer',
            'module' => 'CRM',
            'permission' => 'crm.customer',
            'prefix' => 'CUS',
            'statuses' => ['ACTIVE', 'INACTIVE', 'PROSPECT'],
        ],
        'lead' => [
            'label' => 'Leads',
            'singular' => 'Lead',
            'module' => 'CRM',
            'permission' => 'crm.lead',
            'prefix' => 'LEAD',
            'statuses' => ['NEW', 'QUALIFIED', 'WON', 'LOST'],
        ],
        'follow-up' => [
            'label' => 'Follow Ups',
            'singular' => 'Follow Up',
            'module' => 'CRM',
            'permission' => 'crm.follow-up',
            'prefix' => 'FUP',
            'statuses' => ['PLANNED', 'COMPLETED', 'CANCELLED'],
        ],
        'employee' => [
            'label' => 'Employees',
            'singular' => 'Employee',
            'module' => 'HR',
            'permission' => 'hr.employee',
            'prefix' => 'EMP',
            'statuses' => ['ACTIVE', 'INACTIVE', 'PROBATION'],
        ],
        'attendance' => [
            'label' => 'Attendance',
            'singular' => 'Attendance Record',
            'module' => 'HR',
            'permission' => 'hr.attendance',
            'prefix' => 'ATT',
            'statuses' => ['PRESENT', 'LATE', 'ABSENT', 'REMOTE'],
        ],
        'payroll' => [
            'label' => 'Payroll',
            'singular' => 'Payroll Record',
            'module' => 'HR',
            'permission' => 'hr.payroll',
            'prefix' => 'PAY',
            'statuses' => ['DRAFT', 'APPROVED', 'PAID'],
        ],
        'leave' => [
            'label' => 'Leave',
            'singular' => 'Leave Request',
            'module' => 'HR',
            'permission' => 'hr.leave',
            'prefix' => 'LEV',
            'statuses' => ['PENDING', 'APPROVED', 'REJECTED', 'CANCELLED'],
        ],
    ],
];
