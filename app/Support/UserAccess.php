<?php

namespace App\Support;

use Illuminate\Support\Facades\Auth;
use App\Models\User;
use Spatie\Permission\Models\Role;

/**
 * Qué puede hacer un usuario con las cuentas de los demás.
 * Quien administra roles (role.update) puede todo; los demás no pueden dar ni tocar un acceso superior al suyo.
 */
class UserAccess
{
    /** Permisos que dan control sobre cuentas, roles o todos los patios. */
    private const CONTROL = ['user.create', 'user.update', 'user.delete', 'role.create', 'role.update', 'role.delete', YardAccess::PERMISSION];

    /** Error si no puede guardar estos datos, o null. $target es el usuario que se edita; null si se está creando. */
    public function saveError(array $data, ?User $target): ?string {
        $actor = Auth::user();
        if (!$actor || $actor->can('role.update')) {
            return null;
        }
        $roles = $this->ids($data['roles'] ?? []);
        $current = $target ? $this->ids($target->roles->pluck('id')->all()) : [];
        $self = $target && $target->id === $actor->id;

        if ($target && !$self && $this->above($actor, $current)) {
            return 'No puede modificar a un usuario con más permisos que usted';
        }
        if ($roles !== $current) {
            if ($self) {
                return 'No puede cambiar sus propios roles';
            }
            if (!$actor->can('user.create')) {
                return 'No tiene permiso para asignar roles';
            }
            if ($this->above($actor, $roles)) {
                return 'No puede asignar un rol con más permisos que el suyo';
            }
        }
        if ($self && $this->ids($data['yards'] ?? []) !== $this->ids($target->yards()->pluck('yards.id')->all())) {
            return 'No puede cambiar sus propios patios';
        }
        if ($target && !$self && !empty($data['password']) && !$actor->can('user.create')) {
            return 'No tiene permiso para cambiar la contraseña de otro usuario';
        }
        return null;
    }

    public function deleteError(User $target): ?string {
        $actor = Auth::user();
        return $actor && !$actor->can('role.update') && $this->above($actor, $this->ids($target->roles->pluck('id')->all()))
            ? 'No puede eliminar a un usuario con más permisos que usted'
            : null;
    }

    private function above(User $actor, array $roles): bool {
        $missing = array_values(array_filter(self::CONTROL, fn ($permission) => !$actor->can($permission)));
        return $roles && Role::whereIn('id', $roles)
            ->whereHas('permissions', fn ($query) => $query->whereIn('name', $missing))
            ->exists();
    }

    private function ids(?array $values): array {
        $ids = array_values(array_unique(array_map('intval', $values ?? [])));
        sort($ids);
        return $ids;
    }
}
