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
use Piwik\Nonce;
use Piwik\Notification;
use Piwik\Piwik;
use Piwik\Plugin\ControllerAdmin;
use Piwik\Plugins\SitesManager\API as SitesApi;
use Piwik\Request;
use Piwik\View;

class Controller extends ControllerAdmin
{
    public const NONCE = 'RebelNotifications.manage';

    /**
     * The notifications, and a form to create one.
     *
     * @param string[] $notificationList what to tell the user
     * @param array<string, mixed> $form what the form to create one is filled with
     */
    public function index(array $notificationList = [], array $form = [])
    {
        Piwik::checkUserHasSuperUserAccess();

        $notifications = API::getInstance()->getAllNotifications();
        foreach ($notifications as &$notification) {
            // What was stored before the message was cleaned on saving.
            $notification['message'] = $notification['raw'] ? Message::clean((string) $notification['message']) : $notification['message'];
            $notification['audience'] = $this->describeAudience($notification);
        }

        return $this->render('manageNotifications', [
            'messages' => $notifications,
            'notificationList' => $notificationList,
            'notification' => $form + ['enabled' => 1],
        ]);
    }

    public function createNotification()
    {
        $this->checkPost();
        $values = $this->getPostedValues();

        try {
            API::getInstance()->insertNotification(...array_values($values));
        } catch (Exception $e) {
            return $this->index([$e->getMessage()], $values);
        }

        return $this->index([Piwik::translate('RebelNotifications_Created', [$values['title']])]);
    }

    public function deleteNotification()
    {
        $this->checkPost();
        $id = Request::fromPost()->getIntegerParameter('id', 0);

        API::getInstance()->deleteNotification($id);

        return $this->index([Piwik::translate('RebelNotifications_Deleted', [$id])]);
    }

    public function editNotification()
    {
        Piwik::checkUserHasSuperUserAccess();
        $id = Request::fromRequest()->getIntegerParameter('id', 0);

        foreach (API::getInstance()->getAllNotifications() as $notification) {
            if ((int) $notification['id'] === $id) {
                return $this->render('editNotification', ['notification' => $notification]);
            }
        }

        throw new Exception(Piwik::translate('RebelNotifications_ErrorNotFound'));
    }

    public function updateNotification()
    {
        $this->checkPost();
        $id = Request::fromPost()->getIntegerParameter('id', 0);
        $values = $this->getPostedValues();

        try {
            API::getInstance()->updateNotification($id, ...array_values($values));
        } catch (Exception $e) {
            return $this->render('editNotification', ['notification' => $values + ['id' => $id], 'notificationList' => [$e->getMessage()]]);
        }

        return $this->index([Piwik::translate('RebelNotifications_Updated', [$id])]);
    }

    /**
     * Shows what is in the form to the user who filled it in, as the notification it would be,
     * and the form again. Nothing is saved.
     */
    public function previewNotification()
    {
        $this->checkPost();
        $id = Request::fromPost()->getIntegerParameter('id', 0);
        $values = $this->getPostedValues();

        $notification = RebelNotifications::notification([
            'context' => in_array($values['context'], API::CONTEXTS, true) ? $values['context'] : Notification::CONTEXT_INFO,
            // One that stays would follow the user around until it is closed.
            'type' => $values['type'] === Notification::TYPE_TOAST ? Notification::TYPE_TOAST : Notification::TYPE_TRANSIENT,
        ] + $values);
        Notification\Manager::notify('RebelNotifications_preview', $notification);

        if ($id > 0) {
            return $this->render('editNotification', ['notification' => $values + ['id' => $id]]);
        }

        return $this->index([], $values);
    }

    /**
     * A change is posted by a super user with the nonce of the page it comes from.
     */
    private function checkPost(): void
    {
        Piwik::checkUserHasSuperUserAccess();

        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            throw new Exception(Piwik::translate('RebelNotifications_ErrorNotPosted'));
        }
        Nonce::checkNonce(self::NONCE, Request::fromPost()->getStringParameter('nonce', ''));
    }

    /**
     * @return array{enabled: int, title: string, message: string, context: string, priority: string, type: string, raw: int, sites: string, role: string, logins: string, starts: string, ends: string}
     */
    private function getPostedValues(): array
    {
        $post = Request::fromPost();
        $sites = $post->getParameter('sites', []);

        return [
            'enabled' => $post->getIntegerParameter('enabled', 0),
            'title' => $post->getStringParameter('title', ''),
            'message' => $post->getStringParameter('message', ''),
            'context' => $post->getStringParameter('context', ''),
            'priority' => $post->getStringParameter('priority', ''),
            'type' => $post->getStringParameter('type', ''),
            'raw' => $post->getIntegerParameter('raw', 0),
            'sites' => implode(',', array_filter(is_array($sites) ? $sites : explode(',', (string) $sites), 'is_scalar')),
            'role' => $post->getStringParameter('role', ''),
            'logins' => $post->getStringParameter('logins', ''),
            'starts' => $post->getStringParameter('starts', ''),
            'ends' => $post->getStringParameter('ends', ''),
        ];
    }

    /**
     * Who a notification is for and when, in words.
     *
     * @param array<string, mixed> $notification
     */
    private function describeAudience(array $notification): string
    {
        $parts = [];
        if (!empty($notification['role'])) {
            $parts[] = Piwik::translate('RebelNotifications_Role' . ucfirst((string) $notification['role']));
        }
        $names = array_column(SitesApi::getInstance()->getAllSites(), 'name', 'idsite');
        $sites = array_map(function (string $idSite) use ($names): string {
            return (string) ($names[$idSite] ?? $idSite);
        }, Audience::values($notification['sites'] ?? ''));
        if ($sites) {
            $parts[] = Piwik::translate('RebelNotifications_AudienceSites', [implode(', ', $sites)]);
        }
        $logins = Audience::values($notification['logins'] ?? '');
        if ($logins) {
            $parts[] = Piwik::translate('RebelNotifications_AudienceUsers', [implode(', ', $logins)]);
        }
        $parts = $parts ?: [Piwik::translate('RebelNotifications_Everybody')];
        if (!empty($notification['starts'])) {
            $parts[] = Piwik::translate('RebelNotifications_AudienceFrom', [substr((string) $notification['starts'], 0, 16)]);
        }
        if (!empty($notification['ends'])) {
            $parts[] = Piwik::translate('RebelNotifications_AudienceUntil', [substr((string) $notification['ends'], 0, 16)]);
        }

        return implode(' · ', $parts);
    }

    /**
     * @param string[]|int[] $values
     * @return array<string, string> each value with the words for it
     */
    private function labels(array $values, string $key): array
    {
        $labels = [];
        foreach ($values as $value) {
            $labels[(string) $value] = Piwik::translate('RebelNotifications_' . $key . ucfirst((string) $value));
        }

        return $labels;
    }

    /**
     * @param array<string, mixed> $variables
     */
    private function render(string $template, array $variables): string
    {
        $view = new View('@RebelNotifications/' . $template);
        $this->setBasicVariablesView($view);
        foreach ($variables + ['notificationList' => []] as $name => $value) {
            $view->assign($name, $value);
        }

        $priorities = $this->labels(API::PRIORITIES, 'Priority');
        // The API takes any priority from the lowest to the highest.
        $stored = (string) ($variables['notification']['priority'] ?? '');
        if ($stored !== '' && !isset($priorities[$stored])) {
            $priorities[$stored] = $stored;
        }

        $view->assign('contexts', $this->labels(API::CONTEXTS, 'Context'));
        $view->assign('types', $this->labels(API::TYPES, 'Type'));
        $view->assign('priorities', $priorities);
        $view->assign('roles', $this->labels(Audience::ROLES, 'Role'));
        // ponytail: every website in one list. A search field if an installation has too many to scroll.
        $view->assign('sites', array_column(SitesApi::getInstance()->getAllSites(), 'name', 'idsite'));
        $view->assign('selectedSites', Audience::values($variables['notification']['sites'] ?? ''));
        $view->assign('nonce', Nonce::getNonce(self::NONCE));

        return $view->render();
    }
}
