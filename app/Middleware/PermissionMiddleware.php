<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;
use App\Core\Response;
use App\Helpers\Security;

class PermissionMiddleware
{
    public function handle(Request $request, ?string $permissionKey = null): bool
    {
        if (!$permissionKey) {
            return true;
        }
        if (!Security::adminHasPermission($permissionKey)) {
            if ($request->isAjax()) {
                Response::json(['error' => 'Insufficient permissions for this action (' . $permissionKey . ').'], 403);
                return false;
            }
            Response::forbidden('Your administrator role does not have permission to access this module (' . $permissionKey . ').');
            return false;
        }
        return true;
    }
}

