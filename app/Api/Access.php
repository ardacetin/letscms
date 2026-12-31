<?php

namespace App\Api;

use App\Enums\PanelAction;
use App\Enums\PanelArea;
use App\Models\ApiKey;
use App\Panel\PanelAccess;

/** Anahtarın kapsamı ile sahibinin panel yetkisinin kesişimi. */
class Access
{
    public function __construct(private readonly PanelAccess $panel) {}

    public function key(): ApiKey
    {
        return request()->attributes->get('api-key') ?? abort(401);
    }

    public function allows(Scope $scope, PanelAction $action, PanelArea $area = PanelArea::Content): bool
    {
        return $this->key()->has($scope) && $this->panel->allows($this->key()->owner, $area, $action);
    }

    public function require(Scope $scope, PanelAction $action, PanelArea $area = PanelArea::Content): void
    {
        abort_unless($this->key()->has($scope), 403, __('Bu işlem için anahtarda ":scope" izni gerekir.', ['scope' => $scope->value]));
        abort_unless($this->allows($scope, $action, $area), 403, __('Anahtarın sahibi panelde bu işleme yetkili değil.'));
    }
}
