<?php

namespace CloudFileStorage;

class GoogleDrive {
    private $service;
    private $db;
    private $rootFolderId;

    public function __construct(Database $db, $serviceAccountJsonPath, $rootFolderId) {
        $this->db = $db;
        $this->rootFolderId = $rootFolderId;

        $client = new \Google_Client();
        $client->setAuthConfig($serviceAccountJsonPath);
        $client->addScope(\Google_Service_Drive::DRIVE);

        $this->service = new \Google_Service_Drive($client);
    }

    public function listFiles($folderId, $pageSize = 50) {
        try {
            $optParams = [
                'spaces' => 'drive',
                'pageSize' => $pageSize,
                'q' => "'{$folderId}' in parents and trashed=false",
                'fields' => 'files(id, name, mimeType, createdTime, modifiedTime, size, owners)',
            ];

            $results = $this->service->files->listFiles($optParams);
            return $results->getFiles();
        } catch (\Exception $e) {
            throw new \Exception('Error listing files: ' . $e->getMessage());
        }
    }

    public function getFolderMetadata($folderId) {
        try {
            return $this->service->files->get($folderId, [
                'fields' => 'id, name, mimeType, createdTime, owners',
            ]);
        } catch (\Exception $e) {
            throw new \Exception('Error getting folder metadata: ' . $e->getMessage());
        }
    }

    public function createFolder($parentFolderId, $folderName) {
        try {
            $fileMetadata = new \Google_Service_Drive_DriveFile([
                'name' => $folderName,
                'mimeType' => 'application/vnd.google-apps.folder',
                'parents' => [$parentFolderId],
            ]);

            $folder = $this->service->files->create($fileMetadata, [
                'fields' => 'id, name',
            ]);

            return $folder;
        } catch (\Exception $e) {
            throw new \Exception('Error creating folder: ' . $e->getMessage());
        }
    }

    public function deleteFile($fileId) {
        try {
            $this->service->files->delete($fileId);
            return true;
        } catch (\Exception $e) {
            throw new \Exception('Error deleting file: ' . $e->getMessage());
        }
    }

    public function uploadFile($parentFolderId, $filePath, $fileName = null) {
        try {
            if (!file_exists($filePath)) {
                throw new \Exception('File not found: ' . $filePath);
            }

            $fileName = $fileName ?: basename($filePath);
            $mimeType = mime_content_type($filePath);

            $fileMetadata = new \Google_Service_Drive_DriveFile([
                'name' => $fileName,
                'parents' => [$parentFolderId],
            ]);

            $content = file_get_contents($filePath);

            $file = $this->service->files->create($fileMetadata, [
                'data' => $content,
                'mimeType' => $mimeType,
                'uploadType' => 'multipart',
                'fields' => 'id, name, size',
            ]);

            return $file;
        } catch (\Exception $e) {
            throw new \Exception('Error uploading file: ' . $e->getMessage());
        }
    }

    public function downloadFile($fileId) {
        try {
            return $this->service->files->get($fileId, [
                'alt' => 'media',
            ]);
        } catch (\Exception $e) {
            throw new \Exception('Error downloading file: ' . $e->getMessage());
        }
    }

    public function shareFile($fileId, $emailAddress, $role = 'reader') {
        try {
            $permission = new \Google_Service_Drive_Permission([
                'type' => 'user',
                'role' => $role,
                'emailAddress' => $emailAddress,
            ]);

            return $this->service->permissions->create($fileId, $permission, [
                'fields' => 'id',
            ]);
        } catch (\Exception $e) {
            throw new \Exception('Error sharing file: ' . $e->getMessage());
        }
    }

    public function syncFolderStructure($parentGoogleId, $parentDbId = null) {
        try {
            $files = $this->listFiles($parentGoogleId);

            foreach ($files as $file) {
                if ($file->getMimeType() === 'application/vnd.google-apps.folder') {
                    // Check if folder exists in DB
                    $existing = $this->db->fetch(
                        'SELECT id FROM google_folders WHERE google_folder_id = ?',
                        [$file->getId()]
                    );

                    if (!$existing) {
                        $folder_id = $this->db->insert('google_folders', [
                            'google_folder_id' => $file->getId(),
                            'name' => $file->getName(),
                            'parent_id' => $parentDbId,
                        ]);
                    } else {
                        $folder_id = $existing['id'];
                    }

                    // Recursively sync subfolders
                    $this->syncFolderStructure($file->getId(), $folder_id);
                }
            }

            return true;
        } catch (\Exception $e) {
            throw new \Exception('Error syncing folder structure: ' . $e->getMessage());
        }
    }
}
