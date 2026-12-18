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

namespace OCA\VdirSyncerUI\Controller;

use Exception;
use OCA\VdirSyncerUI\AppInfo\Application;
use OCA\VdirSyncerUI\Db\Config\VdirSyncerUIConfig;
use OCA\VdirSyncerUI\Db\Config\VdirSyncerUIConfigRepository;
use OCA\VdirSyncerUI\Db\Pair\VdirSyncerUIConfigPair;
use OCA\VdirSyncerUI\Db\Pair\VdirSyncerUIConfigPairRepository;
use OCA\VdirSyncerUI\Exception\CouldNotFindEntityException;
use OCA\VdirSyncerUI\Exception\CouldNotHandleFileException;
use OCA\VdirSyncerUI\Service\SyncerDataService;
use OCA\VdirSyncerUI\Service\SyncerService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\JSONResponse;
use OCP\AppFramework\Http\Response;
use OCP\IRequest;
use Psr\Log\LoggerInterface;

class VdirSyncerUIController extends Controller {

    private VdirSyncerUIConfigRepository     $vdirsyncerUiConfigRepository;
    private VdirSyncerUIConfigPairRepository $vdirsyncerUiConfigPairRepository;
    private string                           $userId;
    private SyncerService                    $syncerService;
    private SyncerDataService                $syncerDataService;
    private LoggerInterface                  $logger;

    public function __construct(
        string                           $appName,
        IRequest                         $request,
        VdirSyncerUIConfigRepository     $vdirsyncerUiConfigPair,
        VdirSyncerUIConfigPairRepository $vdirsyncerUiConfigPairRepository,
        SyncerService                    $syncerService,
        SyncerDataService                $syncerDataService,
        LoggerInterface                  $logger,
                                         $userId
    ) {
        parent::__construct($appName, $request);

        $this->vdirsyncerUiConfigRepository     = $vdirsyncerUiConfigPair;
        $this->vdirsyncerUiConfigPairRepository = $vdirsyncerUiConfigPairRepository;
        $this->syncerService                    = $syncerService;
        $this->userId                           = $userId;
        $this->syncerDataService                = $syncerDataService;
        $this->logger                           = $logger;
    }

    /**
     * adds a new resource to the database in order to make them configurable
     *
     * @param string $vdirsyncerUIStorage
     * @param string $vdirsyncerUICollection
     * @param string $vdirsyncerUIUsername
     * @param string $vdirsyncerUIPassword
     * @param string $vdirsyncerUIFingerprint
     * @return JSONResponse
     *
     * @NoAdminRequired
     * @UseSession
     * @BruteForceProtection(action=sudo)
     * @throws \OCP\DB\Exception
     */
    #[\OCP\AppFramework\Http\Attribute\NoAdminRequired]
    #[\OCP\AppFramework\Http\Attribute\UseSession]
    #[\OCP\AppFramework\Http\Attribute\BruteForceProtection(action: 'sudo')]
    public function add(
        string $vdirsyncerUIStorage,
        string $vdirsyncerUICollection,
        string $vdirsyncerUIUsername,
        string $vdirsyncerUIPassword,
        string $vdirsyncerUIFingerprint
    ): Response {

        if (false === $this->syncerService->isValidUrl($vdirsyncerUIStorage)) {
            $this->logger->warning('invalid storage ' . $vdirsyncerUIStorage);
            return new JSONResponse(
                [
                    'message' => 'Invalid storage',
                    'code'    => 'invalid_storage'
                ],
                Http::STATUS_BAD_REQUEST
            );
        }

        if (
            false === $this->syncerService->isValidConfigValue($vdirsyncerUIStorage)
            || false !== strpbrk($vdirsyncerUIStorage, "\"\\ \t")
        ) {
            $this->logger->warning('invalid storage characters');
            return new JSONResponse(
                ['message' => 'Invalid storage', 'code' => 'invalid_storage'],
                Http::STATUS_BAD_REQUEST
            );
        }

        if (false === $this->syncerService->isValidCollection($vdirsyncerUICollection)) {
            $this->logger->warning('invalid collection name submitted');
            return new JSONResponse(
                [
                    'message' => 'Invalid collection name',
                    'code'    => 'invalid_collection'
                ],
                Http::STATUS_BAD_REQUEST
            );
        }

        if (
            false === $this->syncerService->isValidConfigValue($vdirsyncerUIUsername)
            || false === $this->syncerService->isValidConfigValue($vdirsyncerUIPassword)
        ) {
            $this->logger->warning('invalid username or password characters');
            return new JSONResponse(
                ['message' => 'Invalid username or password', 'code' => 'invalid_credentials'],
                Http::STATUS_BAD_REQUEST
            );
        }

        if (
            "" !== trim($vdirsyncerUIFingerprint)
            && false === $this->syncerService->isValidFingerprint(trim($vdirsyncerUIFingerprint))
        ) {
            $this->logger->warning('invalid fingerprint');
            return new JSONResponse(
                ['message' => 'Invalid fingerprint', 'code' => 'invalid_fingerprint'],
                Http::STATUS_BAD_REQUEST
            );
        }

        if (true === $this->vdirsyncerUiConfigRepository->isDuplicatedForUser(
                $vdirsyncerUIStorage,
                $vdirsyncerUICollection,
                $vdirsyncerUIUsername,
                $this->userId
            )
        ) {
            $this->logger->warning('collection already exists');
            return new JSONResponse(
                [
                    'message' => 'collection already exists',
                    'code'    => 'duplicate_collection'
                ],
                Http::STATUS_BAD_REQUEST
            );
        }

        $vDirSyncerUIConfig = new VdirSyncerUIConfig();
        $vDirSyncerUIConfig->setStorage($vdirsyncerUIStorage);
        $vDirSyncerUIConfig->setCollection($vdirsyncerUICollection);
        $vDirSyncerUIConfig->setUsername($vdirsyncerUIUsername);
        $vDirSyncerUIConfig->setPassword($vdirsyncerUIPassword);
        $vDirSyncerUIConfig->setUserId($this->userId);
        $vDirSyncerUIConfig->setFingerprint(
            "" === trim($vdirsyncerUIFingerprint)
                ? null
                : trim($vdirsyncerUIFingerprint)
        );

        $vDirSyncerUIConfig = $this->vdirsyncerUiConfigRepository->insert($vDirSyncerUIConfig);
        return new JSONResponse(
            [
                'status' => 'success',
                'data'   => $vDirSyncerUIConfig
            ]
        );
    }

    /**
     * @param string $configId
     * @param string $referenceConfigId
     * @return Response
     * @NoAdminRequired
     * @throws \OCP\DB\Exception
     */
    #[\OCP\AppFramework\Http\Attribute\NoAdminRequired]
    public function pair(string $configId, string $referenceConfigId): Response {
        if (
            false === $this->isOwner((int) $configId)
            || false === $this->isOwner((int) $referenceConfigId)
        ) {
            return new JSONResponse(['message' => 'No Data found'], Http::STATUS_NOT_FOUND);
        }

        $vDirSyncerUIConfig = new VdirSyncerUIConfigPair();
        $vDirSyncerUIConfig->setConfigId((int) $configId);
        $vDirSyncerUIConfig->setReferenceConfigId((int) $referenceConfigId);

        $configPaired    = $this->vdirsyncerUiConfigPairRepository->isPaired(
            $vDirSyncerUIConfig->getConfigId(),
            $vDirSyncerUIConfig->getReferenceConfigId()
        );
        $referencePaired = $this->vdirsyncerUiConfigPairRepository->isPaired(
            $vDirSyncerUIConfig->getReferenceConfigId(),
            $vDirSyncerUIConfig->getConfigId()
        );

        if (true === $configPaired || true === $referencePaired) {
            $this->logger->warning('resources already paired');
            return new JSONResponse(
                [
                    'message' => 'Resources already paired',
                    'code'    => 'already_paired'
                ],
                Http::STATUS_BAD_REQUEST
            );
        }

        try {

            $this->vdirsyncerUiConfigPairRepository->insert($vDirSyncerUIConfig);
            $result = $this->syncerService->fillTemplate($vDirSyncerUIConfig);

            $pairName = $result['pairname'];

            $this->syncerDataService->deleteFile($pairName);
            $this->syncerDataService->writeData($pairName, $result['content']);

            return new JSONResponse(
                [
                    'data' => $vDirSyncerUIConfig
                ]
            );
        } catch (CouldNotFindEntityException|CouldNotHandleFileException $exception) {
            $this->vdirsyncerUiConfigPairRepository->delete($vDirSyncerUIConfig);
            $this->logger->error($exception->getMessage() . ' ' . $exception->getTraceAsString());
        }

        return new JSONResponse(
            [
                'message' => 'Could not insert data',
                'code'    => 'insert_failed'
            ],
            Http::STATUS_BAD_REQUEST
        );
    }

    /**
     * @param string $id
     * @return Response
     * @NoAdminRequired
     */
    #[\OCP\AppFramework\Http\Attribute\NoAdminRequired]
    public function delete(string $id): Response {

        if (false === $this->isOwner((int) $id)) {
            return new JSONResponse(['message' => 'No Data found'], Http::STATUS_NOT_FOUND);
        }

        try {
            $entity = $this->vdirsyncerUiConfigRepository->findById((int) $id);
            $entity = $this->vdirsyncerUiConfigRepository->delete($entity);
        } catch (Exception $exception) {
            $this->logger->error($exception->getMessage() . ' ' . $exception->getTraceAsString());
            return new JSONResponse(
                [
                    'message' => 'No Data found',
                    'code'    => 'not_found'
                ],
                Http::STATUS_BAD_REQUEST
            );
        }

        return new JSONResponse(
            [
                'status' => 'success',
                'data'   => $entity,
            ]
        );
    }

    /**
     * @param string $id
     * @return Response
     * @NoAdminRequired
     */
    #[\OCP\AppFramework\Http\Attribute\NoAdminRequired]
    public function deletePair(string $id): Response {
        try {
            $entity = $this->vdirsyncerUiConfigPairRepository->findById((int) $id);

            if (
                false === $this->isOwner((int) $entity->getConfigId())
                || false === $this->isOwner((int) $entity->getReferenceConfigId())
            ) {
                return new JSONResponse(['message' => 'No Data found'], Http::STATUS_NOT_FOUND);
            }

            $entity =$this->vdirsyncerUiConfigPairRepository->delete($entity);

            $pairName = $this->syncerService->generatePairName(
                $this->vdirsyncerUiConfigRepository->findById($entity->getConfigId()),
                $this->vdirsyncerUiConfigRepository->findById($entity->getReferenceConfigId())
            );
            $fileName = Application::$DATA_DIR . '/' . $pairName;

            if (true === is_file($fileName)) {
                unlink($fileName);
            }

        } catch (Exception $exception) {
            $this->logger->error($exception->getMessage() . ' ' . $exception->getTraceAsString());
            return new JSONResponse(
                [
                    'message' => 'No Data found',
                    'code'    => 'not_found'
                ],
                Http::STATUS_BAD_REQUEST
            );
        }

        return new JSONResponse(
            [
                'status' => 'success',
                'data'   => $entity,
            ]
        );
    }

    /**
     * true if the config exists and belongs to the current user
     */
    private function isOwner(int $configId): bool {
        try {
            $config = $this->vdirsyncerUiConfigRepository->findById($configId);
        } catch (Exception $exception) {
            return false;
        }
        return $config instanceof VdirSyncerUIConfig && $config->getUserId() === $this->userId;
    }

}
