<?php

namespace app\common\concern;

use app\common\attribute\Permission;
use ReflectionMethod;
use think\exception\HttpResponseException;

trait InteractsWithActionPermission
{
    protected function checkActionPermission(): void
    {
        foreach ($this->getActionPermissions() as $permission) {
            if ($permission->allowSuperAdmin && $this->isActionPermissionSuperUser($permission)) {
                continue;
            }

            if ($this->passesActionPermission($permission)) {
                continue;
            }

            $this->denyActionPermission($permission);
        }
    }

    protected function getActionPermissions(): array
    {
        $method = $this->getCurrentActionReflection();
        if (!$method) {
            return [];
        }

        return array_map(
            static fn ($attribute) => $attribute->newInstance(),
            $method->getAttributes(Permission::class)
        );
    }

    protected function getCurrentActionReflection(): ?ReflectionMethod
    {
        $action = (string) $this->request->action();
        $class = static::class;

        if (method_exists($class, $action)) {
            $method = new ReflectionMethod($class, $action);
            return $method->isPublic() ? $method : null;
        }

        $target = strtolower($action);
        foreach (get_class_methods($class) as $methodName) {
            if (strtolower($methodName) === $target) {
                $method = new ReflectionMethod($class, $methodName);
                return $method->isPublic() ? $method : null;
            }
        }

        return null;
    }

    protected function passesActionPermission(Permission $permission): bool
    {
        if (empty($permission->codes)) {
            return true;
        }

        foreach ($permission->codes as $code) {
            $passed = $this->hasActionPermission($code, $permission);

            if ($permission->mode === 'any' && $passed) {
                return true;
            }

            if ($permission->mode === 'all' && !$passed) {
                return false;
            }
        }

        return $permission->mode === 'all';
    }

    protected function hasActionPermission(string $code, Permission $permission): bool
    {
        return false;
    }

    protected function isActionPermissionSuperUser(Permission $permission): bool
    {
        return false;
    }

    protected function denyActionPermission(Permission $permission): void
    {
        $response = method_exists($this, 'error')
            ? $this->error($permission->message, 403)
            : json(['code' => 403, 'msg' => $permission->message, 'data' => null], 403);

        throw new HttpResponseException($response);
    }
}
