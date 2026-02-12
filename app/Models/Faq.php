<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Faq extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'question',
        'question_en',
        'answer',
        'answer_en',
        'category',
        'category_en',
        'category_order',
        'question_order',
        'status',
        'user_id',
    ];

    protected $casts = [
        'category_order' => 'integer',
        'question_order' => 'integer',
    ];

    /**
     * Usuario creador de la FAQ
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Scopes

    /**
     * FAQs publicadas
     */
    public function scopePublished($query)
    {
        return $query->where('status', 'publicado');
    }

    /**
     * FAQs pendientes de aprobación
     */
    public function scopePending($query)
    {
        return $query->where('status', 'pendiente');
    }

    /**
     * Borradores
     */
    public function scopeDraft($query)
    {
        return $query->where('status', 'borrador');
    }

    /**
     * Ordenar por categoría y luego por orden de pregunta
     */
    public function scopeOrdered($query)
    {
        return $query->orderBy('category_order')
                     ->orderBy('question_order')
                     ->orderBy('id');
    }

    /**
     * Filtrar por categoría
     */
    public function scopeByCategory($query, string $category)
    {
        return $query->where('category', $category);
    }

    // Métodos auxiliares

    /**
     * Verificar si está publicada
     */
    public function isPublished(): bool
    {
        return $this->status === 'publicado';
    }

    /**
     * Verificar si está pendiente de aprobación
     */
    public function isPending(): bool
    {
        return $this->status === 'pendiente';
    }

    /**
     * Verificar si es un borrador
     */
    public function isDraft(): bool
    {
        return $this->status === 'borrador';
    }

    /**
     * Obtener todas las categorías únicas
     */
    public static function getCategories(): array
    {
        return self::select('category')
            ->distinct()
            ->orderBy('category')
            ->pluck('category')
            ->toArray();
    }
}
