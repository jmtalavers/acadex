<?php

namespace App\Enums;

enum Role: string
{
    case SuperAdministrator = 'super_administrator';
    case SchoolAdministrator = 'school_administrator';
    case Registrar = 'registrar';
    case AccountingStaff = 'accounting_staff';
    case DepartmentHead = 'department_head';
    case Faculty = 'faculty';
    case Student = 'student';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdministrator => 'Super Administrator',
            self::SchoolAdministrator => 'School Administrator',
            self::Registrar => 'Registrar',
            self::AccountingStaff => 'Accounting Staff',
            self::DepartmentHead => 'Department Head',
            self::Faculty => 'Faculty',
            self::Student => 'Student',
        };
    }

    /** @return list<string> */
    public function permissions(): array
    {
        return match ($this) {
            self::SuperAdministrator, self::SchoolAdministrator => ['admin.view', 'users.manage', 'settings.manage', 'audit.view', 'academic.manage', 'records.manage'],
            self::Student => ['student-portal.view'],
            self::Registrar => ['registrar.view', 'academic.manage', 'records.manage'],
            self::AccountingStaff => ['accounting.view'],
            self::DepartmentHead => ['department.view'],
            self::Faculty => ['faculty.view'],
        };
    }

    public function home(): string
    {
        return match ($this) {
            self::SuperAdministrator, self::SchoolAdministrator => '/admin',
            self::Registrar => '/registrar',
            self::AccountingStaff => '/accounting',
            self::DepartmentHead => '/department',
            self::Faculty => '/faculty',
            self::Student => '/student',
        };
    }

    public function isAdministrator(): bool
    {
        return in_array($this, [self::SuperAdministrator, self::SchoolAdministrator], true);
    }
}
