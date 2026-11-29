<?php

/**
 * The Rebel Notification plugin for Matomo.
 *
 * Copyright (C) Digitalist Open Cloud <cloud@digitalist.com>
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program.  If not, see <https://www.gnu.org/licenses/>.
 */

namespace Piwik\Plugins\RebelNotifications;

use Exception;
use Piwik\Date;
use Piwik\Piwik;
use Piwik\Plugins\SitesManager\API as SitesApi;
use Piwik\Plugins\UsersManager\Model as UsersModel;

/**
 * Who a notification is for, and when: the websites, the role, the users, and from when to when.
 * A notification without any of them is for everybody, always.
 */
class Audience
{
    public const SUPER_USER = 'superuser';
    // The roles a notification can ask for, with the least first. A role includes those after it.
    public const ROLES = ['view', 'write', 'admin', self::SUPER_USER];

    /**
     * The values to store, in the order sites, role, logins, starts, ends.
     *
     * @return array<int, string|null>
     */
    public static function check(string $sites, string $role, string $logins, string $starts, string $ends): array
    {
        $idSites = self::values($sites);
        $unknown = array_diff($idSites, array_map('strval', SitesApi::getInstance()->getAllSitesId()));
        if ($unknown) {
            throw new Exception(Piwik::translate('RebelNotifications_ErrorSites', [implode(', ', array_map('intval', $unknown))]));
        }
        if ($role !== '' && !in_array($role, self::ROLES, true)) {
            throw new Exception(Piwik::translate('RebelNotifications_ErrorOneOf', ['role', implode(', ', self::ROLES)]));
        }

        $users = new UsersModel();
        $names = self::values($logins);
        foreach ($names as $name) {
            if (!$users->userExists($name)) {
                throw new Exception(Piwik::translate('RebelNotifications_ErrorUser', [$name]));
            }
        }

        $starts = self::time($starts);
        $ends = self::time($ends);
        if ($starts !== null && $ends !== null && $ends <= $starts) {
            throw new Exception(Piwik::translate('RebelNotifications_ErrorPeriod'));
        }

        return [implode(',', $idSites), $role, implode(',', $names), $starts, $ends];
    }

    /**
     * Whether a user is shown a notification now.
     *
     * @param array<string, mixed> $notification a row of the table
     */
    public static function includes(array $notification, string $login, ?string $now = null): bool
    {
        $now = $now ?? Date::now()->getDatetime();
        if (!empty($notification['starts']) && $now < $notification['starts']) {
            return false;
        }
        if (!empty($notification['ends']) && $now >= $notification['ends']) {
            return false;
        }

        $logins = self::values($notification['logins'] ?? '');
        if ($logins && !in_array($login, $logins, true)) {
            return false;
        }

        $role = (string) ($notification['role'] ?? '');
        $idSites = self::values($notification['sites'] ?? '');
        $isSuperUser = Piwik::hasTheUserSuperUserAccess($login);
        if ($role === self::SUPER_USER || $isSuperUser || (!$idSites && $role === '')) {
            return $isSuperUser || $role !== self::SUPER_USER;
        }

        // On one of the websites, or on any website when none is named, the user has the role or more.
        $needed = (int) array_search($role === '' ? 'view' : $role, self::ROLES, true);
        foreach ((new UsersModel())->getSitesAccessFromUser($login) as $access) {
            $has = array_search($access['access'], self::ROLES, true);
            if ($has !== false && $has >= $needed && (!$idSites || in_array((string) $access['site'], $idSites, true))) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param mixed $list
     * @return string[]
     */
    public static function values($list): array
    {
        return array_values(array_unique(array_filter(array_map('trim', explode(',', (string) $list)), function (string $value): bool {
            return $value !== '';
        })));
    }

    /**
     * A time in UTC as it is stored, or null when none is given.
     */
    private static function time(string $time): ?string
    {
        $time = trim(str_replace('T', ' ', $time));
        if ($time === '') {
            return null;
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}( \d{2}:\d{2}(:\d{2})?)?$/', $time)) {
            throw new Exception(Piwik::translate('RebelNotifications_ErrorTime'));
        }

        try {
            return Date::factory($time)->getDatetime();
        } catch (Exception $e) {
            throw new Exception(Piwik::translate('RebelNotifications_ErrorTime'));
        }
    }
}
