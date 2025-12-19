/**
 * ChunkedUploader Class
 * Handles breaking large files into chunks and uploading them sequentially
 */
class ChunkedUploader {
    constructor(file, options = {}) {
        this.file = file;
        this.url = options.url || '../api/upload.php';
        this.chunkSize = options.chunkSize || 2 * 1024 * 1024; // 2MB default
        this.onProgress = options.onProgress || (() => {});
        this.onSuccess = options.onSuccess || (() => {});
        this.onError = options.onError || (() => {});
        
        this.totalChunks = Math.ceil(this.file.size / this.chunkSize);
        this.currentChunk = 0;
        this.uuid = this.generateUUID();
        this.aborted = false;
        this.xhr = null;
    }

    generateUUID() {
        return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function(c) {
            var r = Math.random() * 16 | 0, v = c == 'x' ? r : (r & 0x3 | 0x8);
            return v.toString(16);
        });
    }

    start() {
        this.uploadNextChunk();
    }

    abort() {
        this.aborted = true;
        if (this.xhr) {
            this.xhr.abort();
        }
    }

    uploadNextChunk() {
        if (this.aborted) return;
        
        const start = this.currentChunk * this.chunkSize;
        const end = Math.min(start + this.chunkSize, this.file.size);
        const chunk = this.file.slice(start, end);
        
        const formData = new FormData();
        formData.append('file', chunk);
        formData.append('chunk_index', this.currentChunk);
        formData.append('total_chunks', this.totalChunks);
        formData.append('uuid', this.uuid);
        formData.append('original_name', this.file.name);
        
        // Pass any extra data needed
        formData.append('file_type', this.file.type.startsWith('image/') ? 'image' : 'video');

        this.xhr = new XMLHttpRequest();
        this.xhr.open('POST', this.url, true);

        this.xhr.onload = () => {
            if (this.xhr.status === 200) {
                try {
                    const response = JSON.parse(this.xhr.responseText);
                    if (response.success) {
                        this.currentChunk++;
                        
                        // Calculate overall progress
                        const percent = Math.round((this.currentChunk / this.totalChunks) * 100);
                        this.onProgress(percent);

                        if (this.currentChunk < this.totalChunks) {
                            this.uploadNextChunk();
                        } else {
                            this.onSuccess(response);
                        }
                    } else {
                        this.onError(response.message);
                    }
                } catch (e) {
                    this.onError('Invalid server response');
                }
            } else {
                this.onError('Upload failed');
            }
        };

        this.xhr.onerror = () => {
            this.onError('Network error');
        };

        this.xhr.send(formData);
    }
}
