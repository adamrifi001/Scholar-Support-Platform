<?php
/**
 * File Upload Handler
 * 
 * Handles file uploads with validation and security checks.
 */
class FileUploader {
    private $allowedExtensions;
    private $maxFileSize; // in bytes
    private $uploadDir;
    private $errors = [];
    
    /**
     * Constructor
     * 
     * @param string $uploadDir The directory to upload files to
     * @param array $allowedExtensions Array of allowed file extensions
     * @param int $maxFileSize Maximum file size in bytes (default: 10MB)
     */
    public function __construct($uploadDir = UPLOADS_DIR, $allowedExtensions = [], $maxFileSize = 10485760) {
        $this->uploadDir = rtrim($uploadDir, '/') . '/';
        $this->allowedExtensions = $allowedExtensions ?: ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'mp4', 'zip', 'txt'];
        $this->maxFileSize = $maxFileSize;
        
        // Create upload directory if it doesn't exist
        if (!is_dir($this->uploadDir)) {
            mkdir($this->uploadDir, 0755, true);
        }
    }
    
    /**
     * Upload a file
     * 
     * @param array $file The $_FILES array element
     * @param string $customFilename Optional custom filename
     * @return array|bool Array with upload info on success, false on failure
     */
    public function upload($file, $customFilename = null) {
        // Check for errors
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $this->addError($this->getUploadErrorMessage($file['error']));
            return false;
        }
        
        // Check file size
        if ($file['size'] > $this->maxFileSize) {
            $this->addError('File size exceeds the maximum allowed size (' . formatFileSize($this->maxFileSize) . ')');
            return false;
        }
        
        // Check file extension
        $fileExtension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($fileExtension, $this->allowedExtensions)) {
            $this->addError('File type not allowed. Allowed types: ' . implode(', ', $this->allowedExtensions));
            return false;
        }
        
        // Create a safe filename
        if ($customFilename) {
            $filename = $customFilename . '.' . $fileExtension;
        } else {
            $filename = createUniqueFilename($file['name']);
        }
        
        $destination = $this->uploadDir . $filename;
        
        // Move the uploaded file
        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            $this->addError('Failed to move uploaded file');
            return false;
        }
        
        // Return upload info
        return [
            'filename' => $filename,
            'filepath' => $destination,
            'webpath' => UPLOADS_PATH . $filename,
            'size' => $file['size'],
            'type' => $file['type'],
            'extension' => $fileExtension
        ];
    }
    
    /**
     * Add an error message
     * 
     * @param string $message The error message
     */
    private function addError($message) {
        $this->errors[] = $message;
    }
    
    /**
     * Get all error messages
     * 
     * @return array Array of error messages
     */
    public function getErrors() {
        return $this->errors;
    }
    
    /**
     * Get upload error message based on PHP upload error code
     * 
     * @param int $errorCode PHP upload error code
     * @return string Human-readable error message
     */
    private function getUploadErrorMessage($errorCode) {
        switch ($errorCode) {
            case UPLOAD_ERR_INI_SIZE:
                return 'The uploaded file exceeds the upload_max_filesize directive in php.ini';
            case UPLOAD_ERR_FORM_SIZE:
                return 'The uploaded file exceeds the MAX_FILE_SIZE directive in the HTML form';
            case UPLOAD_ERR_PARTIAL:
                return 'The uploaded file was only partially uploaded';
            case UPLOAD_ERR_NO_FILE:
                return 'No file was uploaded';
            case UPLOAD_ERR_NO_TMP_DIR:
                return 'Missing a temporary folder';
            case UPLOAD_ERR_CANT_WRITE:
                return 'Failed to write file to disk';
            case UPLOAD_ERR_EXTENSION:
                return 'A PHP extension stopped the file upload';
            default:
                return 'Unknown upload error';
        }
    }
    
    /**
     * Delete a file
     * 
     * @param string $filename The filename to delete
     * @return bool True on success, false on failure
     */
    public function deleteFile($filename) {
        $filepath = $this->uploadDir . $filename;
        
        if (file_exists($filepath)) {
            return unlink($filepath);
        }
        
        return false;
    }
}