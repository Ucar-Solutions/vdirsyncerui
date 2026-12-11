<?php
declare(strict_types=1);
/**
 * @copyright Copyright (c) 2022 Dogan Ucar <info@ucar-solutions.de>
 *
 * @license   GNU AGPL version 3 or any later version
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as
 * published by the Free Software Foundation, either version 3 of the
 * License, or (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with this program. If not, see <http://www.gnu.org/licenses/>.
 *
 */

namespace OCA\VdirSyncerUI\Migration;

use OCA\VdirSyncerUI\AppInfo\Application;
use OCA\VdirSyncerUI\Service\SyncerService;
use OCP\DB\IResult;
use OCP\IDBConnection;
use OCP\Migration\IOutput;
use OCP\Migration\IRepairStep;

/**
 * Security cleanup (0.0.19): removes stored configs (and their pairs and
 * generated files) whose values could inject shell commands or vdirsyncer
 * config keys. Such values are no longer accepted when adding a config.
 */
class RemoveUnsafeConfigs implements IRepairStep {

    private IDBConnection $db;
    private SyncerService $syncerService;

    public function __construct(IDBConnection $db, SyncerService $syncerService) {
        $this->db            = $db;
        $this->syncerService = $syncerService;
    }

    public function getName(): string {
        return 'Remove vdirsyncerui configs with unsafe values';
    }

    public function run(IOutput $output): void {
        $qb   = $this->db->getQueryBuilder();
        $rows = $this->fetchAll($qb->select('*')->from('vdirsyncerui_config')->executeQuery());

        $unsafe = [];
        $byId   = [];
        foreach ($rows as $row) {
            $byId[(int) $row['id']] = $row;
            if (false === $this->isSafe($row)) {
                $unsafe[] = (int) $row['id'];
            }
        }

        if ([] === $unsafe) {
            return;
        }

        $qb    = $this->db->getQueryBuilder();
        $pairs = $this->fetchAll($qb->select('*')->from('vdirsyncerui_config_pairs')->executeQuery());

        foreach ($pairs as $pair) {
            $a = (int) $pair['config_id'];
            $b = (int) $pair['reference_config_id'];
            if (false === in_array($a, $unsafe, true) && false === in_array($b, $unsafe, true)) {
                continue;
            }

            if (isset($byId[$a], $byId[$b])) {
                $name = md5($byId[$a]['storage'] . $byId[$a]['collection'])
                    . md5($byId[$b]['storage'] . $byId[$b]['collection']);
                $file = Application::$DATA_DIR . '/' . $name;
                if ('' !== Application::$DATA_DIR && is_file($file)) {
                    unlink($file);
                }
            }

            $qb = $this->db->getQueryBuilder();
            $qb->delete('vdirsyncerui_config_pairs')
               ->where($qb->expr()->eq('id', $qb->createNamedParameter((int) $pair['id'])))
               ->executeStatement();
        }

        foreach ($unsafe as $id) {
            $qb = $this->db->getQueryBuilder();
            $qb->delete('vdirsyncerui_config')
               ->where($qb->expr()->eq('id', $qb->createNamedParameter($id)))
               ->executeStatement();
            $output->warning('vdirsyncerui: removed config ' . $id . ' (unsafe values)');
        }
    }

    /**
     * IResult::fetchAll() is deprecated since Nextcloud 28 (fetchAllAssociative
     * replaces it), but the latter does not exist on older versions.
     */
    private function fetchAll(IResult $result): array {
        $rows = method_exists($result, 'fetchAllAssociative')
            ? $result->fetchAllAssociative()
            : $result->fetchAll();
        $result->closeCursor();
        return $rows;
    }

    private function isSafe(array $row): bool {
        $fingerprint = $row['fingerprint'] ?? null;
        return $this->syncerService->isValidCollection((string) ($row['collection'] ?? ''))
            && $this->syncerService->isValidConfigValue((string) $row['storage'])
            && false === strpbrk((string) $row['storage'], "\"\\ \t")
            && $this->syncerService->isValidConfigValue((string) $row['username'])
            && $this->syncerService->isValidConfigValue((string) $row['password'])
            && (null === $fingerprint || '' === $fingerprint || $this->syncerService->isValidFingerprint((string) $fingerprint));
    }

}
