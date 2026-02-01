/**
 * Sistema de upload directo a MinIO sin Livewire
 * Maneja uploads de imágenes y PDFs de forma simple y directa
 */

document.addEventListener('DOMContentLoaded', function() {
    console.log('[DirectUpload] Inicializando sistema de upload directo');
    
    // Configurar upload de imagen
    const imageInput = document.getElementById('direct-image-input');
    if (imageInput) {
        imageInput.addEventListener('change', function(e) {
            handleFileUpload(e.target.files[0], 'image');
        });
    }
    
    // Configurar upload de PDF
    const pdfInput = document.getElementById('direct-pdf-input');
    if (pdfInput) {
        pdfInput.addEventListener('change', function(e) {
            handleFileUpload(e.target.files[0], 'pdf');
        });
    }
});

/**
 * Maneja el upload de un archivo
 */
async function handleFileUpload(file, type) {
    if (!file) return;
    
    console.log('[DirectUpload] Subiendo archivo', {
        name: file.name,
        size: file.size,
        type: type
    });
    
    const container = document.querySelector(`[data-upload-type="${type}"]`);
    const uploadArea = container.querySelector('.upload-area');
    const progressContainer = container.querySelector('.upload-progress');
    const progressBar = progressContainer.querySelector('div > div');
    const previewContainer = container.querySelector('.upload-preview');
    
    // Validar tamaño
    const maxSize = type === 'image' ? 5 * 1024 * 1024 : 10 * 1024 * 1024;
    if (file.size > maxSize) {
        alert(`El archivo es demasiado grande. Máximo: ${maxSize / 1024 / 1024}MB`);
        return;
    }
    
    // Mostrar progreso
    uploadArea.classList.add('hidden');
    progressContainer.classList.remove('hidden');
    
    try {
        // Preparar FormData
        const formData = new FormData();
        formData.append(type === 'image' ? 'image' : 'pdf', file);
        
        // Obtener CSRF token
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
        
        // Upload con fetch y tracking de progreso
        const xhr = new XMLHttpRequest();
        
        // Tracking de progreso
        xhr.upload.addEventListener('progress', (e) => {
            if (e.lengthComputable) {
                const percent = (e.loaded / e.total) * 100;
                progressBar.style.width = percent + '%';
            }
        });
        
        // Manejar respuesta
        xhr.addEventListener('load', () => {
            if (xhr.status === 200) {
                const response = JSON.parse(xhr.responseText);
                console.log('[DirectUpload] Upload exitoso', response);
                
                // Guardar resource ID en campo oculto
                const resourceIdField = document.querySelector(`input[name="${type === 'image' ? 'main_image_resource_id' : 'pdf_resource_id'}"]`);
                if (resourceIdField) {
                    resourceIdField.value = response.resource_id;
                }
                
                // Mostrar preview
                showPreview(container, response, type);
                
            } else {
                const error = JSON.parse(xhr.responseText);
                console.error('[DirectUpload] Error en upload', error);
                alert('Error al subir archivo: ' + (error.message || 'Error desconocido'));
                resetUploadUI(container);
            }
        });
        
        xhr.addEventListener('error', () => {
            console.error('[DirectUpload] Error de red');
            alert('Error de red al subir archivo');
            resetUploadUI(container);
        });
        
        // Enviar request
        const endpoint = type === 'image' ? '/api/upload/image' : '/api/upload/pdf';
        xhr.open('POST', endpoint);
        xhr.setRequestHeader('X-CSRF-TOKEN', csrfToken);
        xhr.send(formData);
        
    } catch (error) {
        console.error('[DirectUpload] Excepción', error);
        alert('Error al subir archivo: ' + error.message);
        resetUploadUI(container);
    }
}

/**
 * Muestra preview del archivo subido
 */
function showPreview(container, response, type) {
    const progressContainer = container.querySelector('.upload-progress');
    const previewContainer = container.querySelector('.upload-preview');
    
    progressContainer.classList.add('hidden');
    previewContainer.classList.remove('hidden');
    
    if (type === 'image') {
        const img = previewContainer.querySelector('img');
        img.src = response.preview_url;
    } else {
        const span = previewContainer.querySelector('span');
        span.textContent = response.filename;
    }
    
    // Configurar botón de eliminar
    const deleteBtn = previewContainer.querySelector('button');
    deleteBtn.onclick = async () => {
        if (confirm('¿Eliminar este archivo?')) {
            await deleteResource(response.resource_id, container, type);
        }
    };
}

/**
 * Elimina un recurso
 */
async function deleteResource(resourceId, container, type) {
    try {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
        
        const response = await fetch(`/api/resource/${resourceId}`, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json',
            }
        });
        
        if (response.ok) {
            console.log('[DirectUpload] Recurso eliminado');
            resetUploadUI(container);
            
            // Limpiar campo oculto
            const resourceIdField = document.querySelector(`input[name="${type === 'image' ? 'main_image_resource_id' : 'pdf_resource_id'}"]`);
            if (resourceIdField) {
                resourceIdField.value = '';
            }
        } else {
            alert('Error al eliminar archivo');
        }
    } catch (error) {
        console.error('[DirectUpload] Error eliminando recurso', error);
        alert('Error al eliminar archivo');
    }
}

/**
 * Resetea la UI de upload
 */
function resetUploadUI(container) {
    const uploadArea = container.querySelector('.upload-area');
    const progressContainer = container.querySelector('.upload-progress');
    const previewContainer = container.querySelector('.upload-preview');
    const progressBar = progressContainer.querySelector('div > div');
    
    uploadArea.classList.remove('hidden');
    progressContainer.classList.add('hidden');
    previewContainer.classList.add('hidden');
    progressBar.style.width = '0%';
}
