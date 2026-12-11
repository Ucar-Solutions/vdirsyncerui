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

namespace OCA\VdirSyncerUI\Service;

use DateTime;
use OCA\VdirSyncerUI\AppInfo\Application;
use OCA\VdirSyncerUI\Db\Config\VdirSyncerUIConfig;
use OCA\VdirSyncerUI\Db\Config\VdirSyncerUIConfigRepository;
use OCA\VdirSyncerUI\Db\Pair\VdirSyncerUIConfigPair;
use OCA\VdirSyncerUI\Exception\CouldNotFindEntityException;
use Psr\Log\LoggerInterface;

class SyncerService {

    public const INTERVAL  = 1;
    public const LOG_LEVEL = "DEBUG";
    public const TEMPLATE  = '[general]
status_path = "${statusDir}"

[pair ${pairName}]
conflict_resolution = "a wins"
a = "${principalName}"
b = "${referenceName}"
collections = [["${collectionNamePrincipal}", "${collectionPrincipal}", "${collectionReference}"]]
metadata = ["color", "displayname"]

[storage ${principalName}]
type = "caldav"
url = "${principalURL}"
username = "${principalUser}"
password = "${principalPassword}"
# verify = ${verifyPrincipal}
# verify_fingerprint = "${verifyFingerprintPrincipal}"

[storage ${referenceName}]
type = "caldav"
url = "${referenceURL}"
username = "${referenceUser}"
password = "${referencePassword}"
# verify = ${verifyReference}
# verify_fingerprint = "${verifyFingerprintReference}"
';

    private VdirSyncerUIConfigRepository $vdirsyncerUiConfigRepository;
    private LoggerInterface              $logger;

    public function __construct(
        VdirSyncerUIConfigRepository $vdirsyncerUiConfigRepository,
        LoggerInterface              $logger
    ) {
        $this->vdirsyncerUiConfigRepository = $vdirsyncerUiConfigRepository;
        $this->logger                       = $logger;
    }

    public function generatePairName(VdirSyncerUIConfig $config, VdirSyncerUIConfig $reference): string {
        return "{$config->getUniqueId()}{$reference->getUniqueId()}";
    }

    public function fillTemplate(VdirSyncerUIConfigPair $pair): array {

        /** @var VdirSyncerUIConfig $config */
        $config = $this->vdirsyncerUiConfigRepository->findById((int) $pair->getConfigId());
        /** @var VdirSyncerUIConfig $reference */
        $reference = $this->vdirsyncerUiConfigRepository->findById((int) $pair->getReferenceConfigId());

        if (false === $config instanceof VdirSyncerUIConfig) {
            throw new CouldNotFindEntityException('config is not given');
        }

        if (false === $reference instanceof VdirSyncerUIConfig) {
            throw new CouldNotFindEntityException('reference is not given');
        }

        $content                 = SyncerService::TEMPLATE;
        $pairName                = $this->generatePairName($config, $reference);
        $statusDir               = Application::$STATUS_DIR;
        $collectionNamePrincipal = "{$config->getCollection()}{$reference->getCollection()}";
        $collectionNameReference = "{$reference->getCollection()}{$config->getCollection()}";
        $principalName           = bin2hex(random_bytes(16));
        $referenceName           = bin2hex(random_bytes(16));

        $content = str_replace('${pairName}', $pairName, $content);
        $content = str_replace('${statusDir}', $statusDir, $content);
        $content = str_replace('${principalName}', $principalName, $content);
        $content = str_replace('${referenceName}', $referenceName, $content);
        $content = str_replace('${collectionNamePrincipal}', $this->toml((string) $collectionNamePrincipal), $content);
        $content = str_replace('${collectionNameReference}', $this->toml((string) $collectionNameReference), $content);
        $content = str_replace('${collectionPrincipal}', $this->toml((string) $config->getCollection()), $content);
        $content = str_replace('${collectionReference}', $this->toml((string) $reference->getCollection()), $content);

        $content = str_replace('${principalURL}', $this->toml((string) $config->getStorage()), $content);
        $content = str_replace('${principalUser}', $this->toml((string) $config->getUsername()), $content);
        $content = str_replace('${principalPassword}', $this->toml((string) $config->getPassword()), $content);
        $content = str_replace('${referenceURL}', $this->toml((string) $reference->getStorage()), $content);
        $content = str_replace('${referenceUser}', $this->toml((string) $reference->getUsername()), $content);
        $content = str_replace('${referencePassword}', $this->toml((string) $reference->getPassword()), $content);

        if (null !== $config->getFingerprint()) {
            $content = str_replace('# verify = ${verifyPrincipal}', 'verify = ${verifyPrincipal}', $content);
            $content = str_replace('# verify_fingerprint = "${verifyFingerprintPrincipal}"', 'verify_fingerprint = "${verifyFingerprintPrincipal}"', $content);
            $content = str_replace('${verifyPrincipal}', $config->getFingerprint() === null ? 'true' : 'false', $content);
            $content = str_replace('${verifyFingerprintPrincipal}', $this->toml((string) $config->getFingerprint()), $content);
        }

        if (null !== $reference->getFingerprint()) {
            $content = str_replace('# verify = ${verifyReference}', 'verify = ${verifyReference}', $content);
            $content = str_replace('# verify_fingerprint = "${verifyFingerprintReference}"', 'verify_fingerprint = "${verifyFingerprintReference}"', $content);
            $content = str_replace('${verifyReference}', $reference->getFingerprint() === null ? 'true' : 'false', $content);
            $content = str_replace('${verifyFingerprintReference}', $this->toml((string) $reference->getFingerprint()), $content);
        }

        return [
            'content'                 => $content,
            'pairname'                => $pairName,
            'collectionnamePrincipal' => $collectionNamePrincipal,
            'collectionnameReference' => $collectionNameReference
        ];
    }

    public function sync(): void {
        $this->logger->debug('starting syncer job: ' . (new DateTime())->format('Y-m-d H:i:s'));
        $all = $this->vdirsyncerUiConfigRepository->findAll();

        foreach ($all as $vdirsyncerUiConfig) {

            foreach ($vdirsyncerUiConfig->getPairs() as $pair) {

                $result                  = $this->fillTemplate($pair);
                $pairName                = $result['pairname'];
                $collectionNamePrincipal = $result['collectionnamePrincipal'];
                $configPath              = Application::$DATA_DIR . '/' . $pairName;

                $this->logger->debug('configPath: ' . $configPath);
                if (false === $this->isSafeToExecute($pairName, $collectionNamePrincipal)) {
                    $this->logger->warning('skipping sync for pair with invalid name or collection: ' . $pairName);
                    continue;
                }

                [$output, $resultCode] = $this->run(
                    [
                        'vdirsyncer', '-v', SyncerService::LOG_LEVEL,
                        '--config', $configPath,
                        'sync', '--force-delete', $pairName . '/' . $collectionNamePrincipal
                    ]
                );

                $this->logger->debug('result sync: ' . json_encode($output, JSON_PRETTY_PRINT));
                $this->logger->debug('result code sync: ' . $resultCode);

            }
        }

        $this->logger->debug('ending syncer job: ' . (new DateTime())->format('Y-m-d H:i:s'));

    }

    public function discover(): void {
        $this->logger->debug('starting discover job: ' . (new DateTime())->format('Y-m-d H:i:s'));
        $all = $this->vdirsyncerUiConfigRepository->findAll();

        foreach ($all as $vdirsyncerUiConfig) {

            foreach ($vdirsyncerUiConfig->getPairs() as $pair) {

                $result     = $this->fillTemplate($pair);
                $pairName   = $result['pairname'];
                $configPath = Application::$DATA_DIR . '/' . $pairName;

                $this->logger->debug('configPath: ' . $configPath);
                if (false === $this->isSafeToExecute($pairName, $result['collectionnamePrincipal'])) {
                    $this->logger->warning('skipping discover for pair with invalid name or collection: ' . $pairName);
                    continue;
                }

                [$output, $resultCode] = $this->run(
                    [
                        'vdirsyncer', '-v', SyncerService::LOG_LEVEL,
                        '--config', $configPath,
                        'discover', $pairName
                    ]
                );

                $this->logger->debug('result discover: ' . json_encode($output, JSON_PRETTY_PRINT));
                $this->logger->debug('result code discover: ' . $resultCode);

            }
        }

        $this->logger->debug('ending discover job: ' . (new DateTime())->format('Y-m-d H:i:s'));

    }

    /**
     * collection names end up in a config file and in a command line, so only
     * a conservative set of characters is allowed (no quotes, backslashes,
     * shell metacharacters or control characters).
     */
    public function isValidCollection(string $collection): bool {
        return 1 === preg_match('/^[\p{L}\p{N}][\p{L}\p{N} ._-]{0,99}$/u', $collection);
    }

    /**
     * values written into the generated TOML config must not contain
     * control characters (newlines would allow key injection).
     */
    public function isValidConfigValue(string $value): bool {
        return 0 === preg_match('/[\x00-\x1F\x7F]/', $value);
    }

    public function isValidUrl(string $url): bool {
        if (false === filter_var($url, FILTER_VALIDATE_URL)) {
            return false;
        }
        $scheme = parse_url($url, PHP_URL_SCHEME);
        return is_string($scheme) && in_array(strtolower($scheme), ['http', 'https'], true);
    }

    public function isValidFingerprint(string $fingerprint): bool {
        return 1 === preg_match('/^[A-Fa-f0-9:]+$/', $fingerprint);
    }

    private function isSafeToExecute(string $pairName, string $collection): bool {
        return 1 === preg_match('/^[a-f0-9]{64}$/', $pairName)
            && 1 === preg_match('/^[\p{L}\p{N}][\p{L}\p{N} ._-]{0,199}$/u', $collection);
    }

    /**
     * runs a command without a shell; stdin answers vdirsyncer's prompts.
     *
     * @param string[] $command
     * @return array{0: string[], 1: int}
     */
    private function run(array $command): array {
        $process = proc_open(
            $command,
            [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes
        );

        if (false === is_resource($process)) {
            $this->logger->error('could not start vdirsyncer');
            return [[], -1];
        }

        fwrite($pipes[0], "y\ny\n");
        fclose($pipes[0]);
        $stdout = stream_get_contents($pipes[1]);
        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $code = proc_close($process);

        return [explode("\n", trim((string) $stdout . "\n" . (string) $stderr)), $code];
    }

    private function toml(string $value): string {
        return str_replace(['\\', '"'], ['\\\\', '\\"'], $value);
    }

}
