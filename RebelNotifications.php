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

use Piwik\Common;
use Piwik\Db;
use Piwik\DbHelper;
use Piwik\Notification;
use Piwik\Piwik;
use Piwik\Session;
use Piwik\Session\SessionNamespace;

class RebelNotifications extends \Piwik\Plugin
{
    private const TABLE = 'rebel_notifications';

    /**
     * @var array<string, string> what is remembered when there is no session to keep it in
     */
    private static $shown = [];

    public function registerEvents()
    {
        return [
            'Login.authenticate.successful' => 'getNotifications',
            'Request.dispatch' => 'onPageLoad',
            'AssetManager.getStylesheetFiles' => 'getStylesheetFiles',
            'Db.getTablesInstalled' => 'getTablesInstalled',
        ];
    }

    /**
     * Shows the user who logs in the enabled notifications that are for them now, also those
     * they closed before.
     *
     * @param string $login
     */
    public function getNotifications($login = '')
    {
        $this->remember([]);
        $this->show((string) ($login ?: Piwik::getCurrentUserLogin()));
    }

    /**
     * When the setting asks for it, a page that is opened shows what is new and takes away what
     * is over. The parts a page fetches afterwards are left alone.
     *
     * @param string $module
     */
    public function onPageLoad(&$module)
    {
        if ($module === 'API' || Common::isXmlHttpRequest() || Piwik::isUserIsAnonymous()) {
            return;
        }
        if ((new SystemSettings())->onPageLoad->getValue()) {
            $this->show((string) Piwik::getCurrentUserLogin());
        }
    }

    /**
     * Shows the notifications that are for the user now and were not shown as they are since
     * the login, and takes away those that are not for the user any more. One the user closed
     * stays closed until it is changed.
     */
    private function show(string $login): void
    {
        $shown = $this->remembered();
        $before = $shown;
        $current = [];

        foreach (Db::fetchAll('SELECT * FROM `' . Common::prefixTable(self::TABLE) . '` WHERE `enabled` = 1') as $row) {
            if (!Audience::includes($row, $login)) {
                continue;
            }
            $id = (string) $row['id'];
            $current[$id] = md5((string) json_encode($row));
            if (($shown[$id] ?? '') !== $current[$id]) {
                Notification\Manager::notify('RebelNotifications_' . $id, self::notification($row));
            }
        }
        foreach (array_diff_key($shown, $current) as $id => $unused) {
            Notification\Manager::cancel('RebelNotifications_' . $id);
        }

        if ($current !== $before) {
            $this->remember($current);
        }
    }

    /**
     * @return array<string, string> the notifications shown since the login, by ID: what they were then
     */
    private function remembered(): array
    {
        if (!Session::isWritable() || !Session::isReadable()) {
            return self::$shown;
        }

        return (new SessionNamespace('RebelNotifications'))->shown ?? [];
    }

    /**
     * @param array<string, string> $shown
     */
    private function remember(array $shown): void
    {
        self::$shown = $shown;
        if (Session::isWritable() && Session::isReadable()) {
            $session = new SessionNamespace('RebelNotifications');
            $session->shown = $shown;
        }
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function notification(array $row): Notification
    {
        $raw = (bool) $row['raw'];
        // Cleaned here as well: a message stored before it was cleaned on saving is shown as HTML.
        $notification = new Notification($raw ? Message::clean((string) $row['message']) : (string) $row['message']);
        $notification->title = $row['title'];
        $notification->context = $row['context'];
        $notification->priority = (int) $row['priority'];
        $notification->raw = $raw;
        $notification->type = $row['type'];

        return $notification;
    }

    public function getStylesheetFiles(&$stylesheets)
    {
        $stylesheets[] = "plugins/RebelNotifications/stylesheets/rebel.less";
        $stylesheets[] = "plugins/RebelNotifications/stylesheets/menuIcon.less";
    }

    public function getTablesInstalled(&$allTablesInstalled)
    {
        $allTablesInstalled[] = Common::prefixTable(self::TABLE);
    }

    public function install()
    {
        // DbHelper creates the table with the character set and engine Matomo is configured for.
        DbHelper::createTable(self::TABLE, "
            `id` int(24) NOT NULL AUTO_INCREMENT,
            `enabled` int NOT NULL,
            `title` varchar(255) NOT NULL,
            `message` text,
            `context` varchar(128) NOT NULL,
            `priority` varchar(128) NOT NULL,
            `type` varchar(128) NOT NULL,
            `raw` int NOT NULL,
            `flags` varchar(255),
            `sites` text,
            `role` varchar(20) NOT NULL DEFAULT '',
            `logins` text,
            `starts` datetime NULL,
            `ends` datetime NULL,
            `timestamp` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`)");
    }

    public function uninstall()
    {
        Db::dropTables(Common::prefixTable(self::TABLE));
    }
}
