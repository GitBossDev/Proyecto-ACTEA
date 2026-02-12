<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ActivityCategory extends Model
{
    use HasFactory;

    /**
     * Tabla de solo consulta con categorías predeterminadas
     * No se deben crear, editar ni eliminar categorías desde el CMS
     */
    protected $fillable = [
        'name',
        'name_en',
        'slug',
        'order',
    ];

    protected $casts = [
        'order' => 'integer',
    ];

    /**
     * Actividades que pertenecen a esta categoría
     */
    public function activities(): HasMany
    {
        return $this->hasMany(OtherActivity::class, 'activity_category_id');
    }

    /**
     * Actividades publicadas que pertenecen a esta categoría
     */
    public function publishedActivities(): HasMany
    {
        return $this->activities()->where('status', 'publicado');
    }

    // Scopes

    /**
     * Ordenar por campo order
     */
    public function scopeOrdered($query)
    {
        return $query->orderBy('order')
                     ->orderBy('name');
    }

    // Métodos auxiliares

    /**
     * Contar actividades publicadas en esta categoría
     */
    public function publishedActivitiesCount(): int
    {
        return $this->publishedActivities()->count();
    }

    /**
     * Contar todas las actividades en esta categoría
     */
    public function activitiesCount(): int
    {
        return $this->activities()->count();
    }
}
