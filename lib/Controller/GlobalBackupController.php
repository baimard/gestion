<?php

declare(strict_types=1);

namespace OCA\Gestion\Controller;

use OCA\Gestion\Service\GlobalBackup;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\DataResponse;
use OCP\AppFramework\Http\StreamResponse;
use OCP\IRequest;

// Nextcloud requires an administrator and a CSRF token for both POST actions.
final class GlobalBackupController extends Controller {
    public function __construct(string $appName, IRequest $request, private GlobalBackup $backup) {
        parent::__construct($appName, $request);
    }

    public function download(): StreamResponse {
        return new StreamResponse($this->backup->export(), 200, [
            'Content-Type' => 'application/octet-stream',
            'Content-Disposition' => 'attachment; filename="gestion-' . gmdate('Ymd-His') . '.gestion"',
            'Cache-Control' => 'no-store',
        ]);
    }

    public function restore(string $action = 'preview'): DataResponse {
        $upload = $this->request->getUploadedFile('archive');
        if (!in_array($action, ['preview', 'restore'], true) || ($upload['error'] ?? null) !== UPLOAD_ERR_OK || !is_uploaded_file($upload['tmp_name'])) {
            return new DataResponse(['message' => 'Choose a valid backup file within the server upload limit.'], 400);
        }
        $file = fopen($upload['tmp_name'], 'rb');
        try {
            return new DataResponse(['counts' => $this->backup->read($file, $action === 'restore')]);
        } catch (\InvalidArgumentException $e) {
            return new DataResponse(['message' => $e->getMessage()], 400);
        } finally {
            fclose($file);
        }
    }
}
