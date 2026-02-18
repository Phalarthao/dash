(() => {
    const createForm = document.querySelector('#create-form');
    const dropzone = document.querySelector('#dropzone');
    const fileInput = document.querySelector('#file-input');
    const folderInput = document.querySelector('#folder-input');
    const siteSelect = document.querySelector('#site-select');
    const uploadLog = document.querySelector('#upload-log');

    const logMessage = (message, tone = 'info') => {
        if (!uploadLog) return;
        uploadLog.textContent = message;
        uploadLog.dataset.tone = tone;
    };

    const postForm = async (data) => {
        const response = await fetch('/api.php', {
            method: 'POST',
            body: data,
        });
        return response.json();
    };

    if (createForm) {
        createForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            const formData = new FormData(createForm);
            formData.append('action', 'create_site');
            const result = await postForm(formData);
            if (result.ok) {
                window.location.reload();
                return;
            }
            alert(result.error || 'Unable to create site');
        });
    }

    const uploadFiles = async (files) => {
        if (!siteSelect || !siteSelect.value) {
            logMessage('Select a site before uploading.', 'error');
            return;
        }
        if (!files || files.length === 0) {
            return;
        }

        const data = new FormData();
        data.append('action', 'upload');
        data.append('subdomain', siteSelect.value);

        Array.from(files).forEach((file) => {
            data.append('files[]', file, file.name);
            const rel = file.webkitRelativePath || file.name;
            data.append('paths[]', rel);
        });

        logMessage('Uploading files...', 'info');
        const result = await postForm(data);
        if (result.ok) {
            logMessage(`Uploaded ${result.stored} of ${result.total} files.`, 'success');
            return;
        }
        logMessage(result.error || 'Upload failed.', 'error');
    };

    if (dropzone) {
        dropzone.addEventListener('dragover', (event) => {
            event.preventDefault();
            dropzone.classList.add('active');
        });

        dropzone.addEventListener('dragleave', () => {
            dropzone.classList.remove('active');
        });

        dropzone.addEventListener('drop', (event) => {
            event.preventDefault();
            dropzone.classList.remove('active');
            uploadFiles(event.dataTransfer.files);
        });
    }

    if (fileInput) {
        fileInput.addEventListener('change', (event) => {
            uploadFiles(event.target.files);
            fileInput.value = '';
        });
    }

    if (folderInput) {
        folderInput.addEventListener('change', (event) => {
            uploadFiles(event.target.files);
            folderInput.value = '';
        });
    }

    document.querySelectorAll('.copy-btn').forEach((button) => {
        button.addEventListener('click', async () => {
            const url = button.getAttribute('data-copy-url');
            if (!url) return;
            try {
                await navigator.clipboard.writeText(url);
                button.textContent = 'Copied';
                setTimeout(() => {
                    button.textContent = 'Copy URL';
                }, 1500);
            } catch (err) {
                alert('Copy failed.');
            }
        });
    });
})();
