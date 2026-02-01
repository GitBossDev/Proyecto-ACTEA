<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\ImageService;
use App\Services\PdfService;
use App\Models\Resource as ResourceModel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class DirectUploadController extends Controller
{
    /**
     * Upload directo de imagen a MinIO sin pasar por Livewire
     */
    public function uploadImage(Request $request)
    {
        try {
            Log::info('[DIRECT UPLOAD] Inicio upload imagen', [
                'has_file' => $request->hasFile('image'),
                'files' => array_keys($request->allFiles()),
            ]);

            $validator = Validator::make($request->all(), [
                'image' => 'required|image|max:5120', // 5MB
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'errors' => $validator->errors(),
                ], 422);
            }

            $file = $request->file('image');
            $userId = auth()->id();

            Log::info('[DIRECT UPLOAD] Archivo recibido', [
                'original_name' => $file->getClientOriginalName(),
                'size' => $file->getSize(),
                'mime' => $file->getMimeType(),
            ]);

            // Procesar y almacenar en MinIO
            $imageService = app(ImageService::class);
            $resource = $imageService->processAndStore($file, 'news/images', $userId);

            Log::info('[DIRECT UPLOAD] Imagen procesada exitosamente', [
                'resource_id' => $resource->id,
                'path' => $resource->path,
            ]);

            return response()->json([
                'success' => true,
                'resource_id' => $resource->id,
                'preview_url' => $resource->preview_url,
                'url' => $resource->url,
            ]);

        } catch (\Exception $e) {
            Log::error('[DIRECT UPLOAD] Error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Error al subir imagen: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Upload directo de PDF a MinIO sin pasar por Livewire
     */
    public function uploadPdf(Request $request)
    {
        try {
            Log::info('[DIRECT UPLOAD] Inicio upload PDF', [
                'has_file' => $request->hasFile('pdf'),
                'files' => array_keys($request->allFiles()),
            ]);

            $validator = Validator::make($request->all(), [
                'pdf' => 'required|file|mimes:pdf|max:10240', // 10MB
                'filename' => 'nullable|string|max:255',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'errors' => $validator->errors(),
                ], 422);
            }

            $file = $request->file('pdf');
            $userId = auth()->id();
            $customFilename = $request->input('filename');

            Log::info('[DIRECT UPLOAD] PDF recibido', [
                'original_name' => $file->getClientOriginalName(),
                'size' => $file->getSize(),
                'custom_filename' => $customFilename,
            ]);

            // Almacenar en MinIO
            $pdfService = app(PdfService::class);
            $pdfData = $pdfService->store($file, 'news/pdfs');

            // Crear recurso
            $resource = ResourceModel::create([
                'type' => 'document',
                'path' => $pdfData['path'],
                'filename' => $customFilename ?? $pdfData['original_name'],
                'mime_type' => 'application/pdf',
                'size' => $file->getSize(),
                'user_id' => $userId,
            ]);

            Log::info('[DIRECT UPLOAD] PDF procesado exitosamente', [
                'resource_id' => $resource->id,
                'path' => $resource->path,
            ]);

            return response()->json([
                'success' => true,
                'resource_id' => $resource->id,
                'url' => $resource->url,
                'filename' => $resource->filename,
            ]);

        } catch (\Exception $e) {
            Log::error('[DIRECT UPLOAD] Error PDF', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Error al subir PDF: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Eliminar recurso
     */
    public function deleteResource(Request $request, $resourceId)
    {
        try {
            $resource = ResourceModel::findOrFail($resourceId);
            
            // Solo el dueño puede eliminar
            if ($resource->user_id !== auth()->id()) {
                return response()->json([
                    'success' => false,
                    'message' => 'No autorizado',
                ], 403);
            }

            // Eliminar archivo físico
            if ($resource->type === 'image') {
                $imageService = app(ImageService::class);
                $imageService->delete($resource->path, $resource);
            } else {
                $pdfService = app(PdfService::class);
                $pdfService->delete($resource->path);
            }

            $resource->delete();

            return response()->json([
                'success' => true,
                'message' => 'Recurso eliminado',
            ]);

        } catch (\Exception $e) {
            Log::error('[DIRECT UPLOAD] Error eliminando recurso', [
                'resource_id' => $resourceId,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Error al eliminar: ' . $e->getMessage(),
            ], 500);
        }
    }
}
