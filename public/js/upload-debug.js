/**
 * Script de diagnóstico para uploads de Livewire
 * Detecta errores en el frontend que impiden que los uploads lleguen al servidor
 */

(function() {
    'use strict';
    
    console.log('🔍 [Upload Debug] Script cargado');
    
    // Detectar si Livewire está cargado
    function checkLivewire() {
        if (typeof window.Livewire !== 'undefined') {
            console.log('✅ [Upload Debug] Livewire está cargado');
            
            // Interceptar hooks de Livewire
            window.Livewire.hook('message.sent', (message, component) => {
                console.log('📤 [Upload Debug] Livewire mensaje enviado:', {
                    updateQueue: message.updateQueue,
                    component: component.name
                });
            });
            
            window.Livewire.hook('message.failed', (message, component) => {
                console.error('❌ [Upload Debug] Livewire mensaje falló:', {
                    updateQueue: message.updateQueue,
                    component: component.name
                });
            });
            
            window.Livewire.hook('message.received', (message, component) => {
                console.log('📥 [Upload Debug] Livewire mensaje recibido');
            });
            
        } else {
            console.error('❌ [Upload Debug] Livewire NO está cargado');
        }
    }
    
    // Interceptar XMLHttpRequest para detectar uploads
    const originalXHROpen = XMLHttpRequest.prototype.open;
    const originalXHRSend = XMLHttpRequest.prototype.send;
    
    XMLHttpRequest.prototype.open = function(method, url, ...args) {
        this._debugUrl = url;
        this._debugMethod = method;
        return originalXHROpen.call(this, method, url, ...args);
    };
    
    XMLHttpRequest.prototype.send = function(data) {
        const url = this._debugUrl || 'unknown';
        const method = this._debugMethod || 'unknown';
        
        // Detectar requests de upload
        if (url.includes('upload-file') || url.includes('livewire')) {
            console.log('🌐 [Upload Debug] XHR iniciado:', {
                method: method,
                url: url,
                hasFormData: data instanceof FormData,
                dataSize: data instanceof FormData ? 'FormData' : (data ? data.length : 0)
            });
            
            // Loggear FormData si existe
            if (data instanceof FormData) {
                console.log('📋 [Upload Debug] FormData entries:');
                for (let pair of data.entries()) {
                    if (pair[1] instanceof File) {
                        console.log(`  - ${pair[0]}: File(${pair[1].name}, ${pair[1].size} bytes, ${pair[1].type})`);
                    } else {
                        console.log(`  - ${pair[0]}: ${typeof pair[1]}`);
                    }
                }
            }
        }
        
        // Interceptar respuesta
        this.addEventListener('load', function() {
            if (url.includes('upload-file') || url.includes('livewire')) {
                console.log('✅ [Upload Debug] XHR completado:', {
                    url: url,
                    status: this.status,
                    statusText: this.statusText
                });
            }
        });
        
        this.addEventListener('error', function() {
            console.error('❌ [Upload Debug] XHR error:', {
                url: url,
                status: this.status,
                statusText: this.statusText
            });
        });
        
        this.addEventListener('abort', function() {
            console.warn('⚠️ [Upload Debug] XHR abortado:', url);
        });
        
        return originalXHRSend.call(this, data);
    };
    
    // Interceptar fetch API también
    const originalFetch = window.fetch;
    window.fetch = function(url, options = {}) {
        if (typeof url === 'string' && (url.includes('upload-file') || url.includes('livewire'))) {
            console.log('🌐 [Upload Debug] Fetch iniciado:', {
                url: url,
                method: options.method || 'GET',
                hasBody: !!options.body
            });
        }
        
        return originalFetch.call(this, url, options)
            .then(response => {
                if (typeof url === 'string' && (url.includes('upload-file') || url.includes('livewire'))) {
                    console.log('✅ [Upload Debug] Fetch completado:', {
                        url: url,
                        status: response.status,
                        ok: response.ok
                    });
                }
                return response;
            })
            .catch(error => {
                if (typeof url === 'string' && (url.includes('upload-file') || url.includes('livewire'))) {
                    console.error('❌ [Upload Debug] Fetch error:', {
                        url: url,
                        error: error.message
                    });
                }
                throw error;
            });
    };
    
    // Capturar errores globales de JavaScript
    window.addEventListener('error', function(event) {
        console.error('❌ [Upload Debug] Error global de JavaScript:', {
            message: event.message,
            filename: event.filename,
            lineno: event.lineno,
            colno: event.colno,
            error: event.error ? event.error.stack : null
        });
    });
    
    // Capturar promesas rechazadas
    window.addEventListener('unhandledrejection', function(event) {
        console.error('❌ [Upload Debug] Promesa rechazada:', {
            reason: event.reason,
            promise: event.promise
        });
    });
    
    // Esperar a que el DOM esté listo y luego verificar Livewire
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function() {
            console.log('📄 [Upload Debug] DOM cargado');
            setTimeout(checkLivewire, 1000);
        });
    } else {
        console.log('📄 [Upload Debug] DOM ya estaba listo');
        setTimeout(checkLivewire, 1000);
    }
    
    // Interceptar eventos de input file
    document.addEventListener('change', function(event) {
        if (event.target.type === 'file') {
            console.log('📁 [Upload Debug] Archivo seleccionado:', {
                name: event.target.name,
                files: Array.from(event.target.files).map(f => ({
                    name: f.name,
                    size: f.size,
                    type: f.type
                }))
            });
        }
    }, true);
    
    console.log('🔍 [Upload Debug] Interceptores instalados');
})();
