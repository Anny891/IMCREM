<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
use LogicException;

abstract class ModelBase extends Model
{
    use SoftDeletes;

    protected static function booted(): void
    {
        // Auditoría de creación.
        static::creating(function (self $model): void {
            $actor = Auth::id();

            if ($actor === null) {
                throw new LogicException(
                    'Se requiere un usuario autenticado para crear registros.'
                );
            }

            $model->created_by = $actor;
            $model->updated_by = null;
            $model->deleted_by = null;
            $model->deleted_at = null;
        });

        // Auditoría de actualización.
        static::updating(function (self $model): void {
            $model->validarHistorial();

            $actor = Auth::id();

            if ($actor === null) {
                throw new LogicException(
                    'Se requiere un usuario autenticado para actualizar registros.'
                );
            }

            $model->updated_by = $actor;
            $model->created_by = $model->getRawOriginal('created_by');
        });

        // Auditoría de eliminación.
        static::deleting(function (self $model): void {
            if ($model->isForceDeleting()) {
                throw new LogicException(
                    'Los modelos auditados no permiten forceDelete.'
                );
            }

            if (Auth::id() === null) {
                throw new LogicException(
                    'Se requiere un usuario autenticado para eliminar registros.'
                );
            }

            $model->deleted_by = Auth::id();
        });

        // Auditoría de restauración.
        static::restoring(function (self $model): void {
            $model->validarHistorial();

            $actor = Auth::id();

            if ($actor === null) {
                throw new LogicException(
                    'Se requiere un usuario autenticado para restaurar registros.'
                );
            }

            $model->deleted_by = null;
            $model->updated_by = $actor;
            $model->created_by = $model->getRawOriginal('created_by');
        });
    }

    // Validación de operaciones comerciales.
    protected function validarEliminacion(): void
    {
        // Se redefine en los modelos que requieren protección.
    }

    // Validación de registros históricos.
    protected function validarHistorial(): void
    {
        // Se redefine en los modelos de historial.
    }

    // Persistencia del borrado lógico.
    protected function performDeleteOnModel()
    {
        $this->validarHistorial();
        $this->validarEliminacion();

        if ($this->isForceDeleting()) {
            throw new LogicException(
                'Los modelos auditados no permiten forceDelete.'
            );
        }

        $actor = Auth::id();

        if ($actor === null) {
            throw new LogicException(
                'Se requiere un usuario autenticado para eliminar registros.'
            );
        }

        return $this->getConnection()->transaction(function () use ($actor) {
            $this->setRawAttributes($this->getRawOriginal(), true);

            $this->deleted_by = $actor;

            if (! $this->saveQuietly()) {
                throw new LogicException(
                    'No se pudo guardar el responsable de la eliminación.'
                );
            }

            $this->runSoftDelete();

            return true;
        });
    }

    // Usuario que creó el registro.
    public function creador()
    {
        return $this->belongsTo(User::class, 'created_by')
            ->withTrashed();
    }

    // Usuario que modificó el registro.
    public function editor()
    {
        return $this->belongsTo(User::class, 'updated_by')
            ->withTrashed();
    }

    // Usuario que eliminó el registro.
    public function eliminador()
    {
        return $this->belongsTo(User::class, 'deleted_by')
            ->withTrashed();
    }
}