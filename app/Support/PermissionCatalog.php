<?php

namespace App\Support;

use Illuminate\Http\Request;

class PermissionCatalog
{
    /**
     * 可分配给角色的权限。账户和角色管理不在其中，只属于超级管理员 admin。
     *
     * @var array<string, array{label: string, actions: array<string, string>}>
     */
    public const MODULES = [
        'buildings' => [
            'label' => '楼栋管理',
            'actions' => ['view' => '查看', 'create' => '新增', 'update' => '编辑', 'delete' => '删除'],
        ],
        'houses' => [
            'label' => '房屋管理',
            'actions' => ['view' => '查看', 'create' => '新增', 'update' => '编辑', 'delete' => '删除'],
        ],
        'vehicles' => [
            'label' => '车辆管理',
            'actions' => ['view' => '查看', 'create' => '新增', 'update' => '编辑', 'delete' => '删除'],
        ],
        'storefronts' => [
            'label' => '门面房管理',
            'actions' => ['view' => '查看', 'create' => '新增', 'update' => '编辑', 'delete' => '删除'],
        ],
        'fee_standards' => [
            'label' => '收费标准',
            'actions' => ['view' => '查看', 'create' => '新增', 'update' => '编辑', 'delete' => '删除'],
        ],
        'payments' => [
            'label' => '缴费管理',
            'actions' => ['view' => '查看', 'create' => '收费', 'delete' => '删除'],
        ],
        'arrears' => [
            'label' => '欠费查询',
            'actions' => ['view' => '查看'],
        ],
        'logs' => [
            'label' => '操作日志',
            'actions' => ['view' => '查看'],
        ],
    ];

    /**
     * @var array<string, string>
     */
    public const EXTRA_LABELS = [
        'accounts' => '账户管理',
        'roles' => '角色管理',
        'system' => '系统',
    ];

    /**
     * @var array<string, string>
     */
    public const ACTION_LABELS = [
        'create' => '新增',
        'update' => '修改',
        'delete' => '删除',
        'print' => '打印',
    ];

    /**
     * @return list<array{module: string, label: string, items: list<array{key: string, label: string}>}>
     */
    public static function grouped(): array
    {
        $groups = [];

        foreach (self::MODULES as $module => $meta) {
            $items = [];
            foreach ($meta['actions'] as $action => $label) {
                $items[] = [
                    'key' => $module.'.'.$action,
                    'label' => $label,
                ];
            }
            $groups[] = [
                'module' => $module,
                'label' => $meta['label'],
                'items' => $items,
            ];
        }

        return $groups;
    }

    /**
     * @return list<string>
     */
    public static function keys(): array
    {
        $keys = [];
        foreach (self::grouped() as $group) {
            foreach ($group['items'] as $item) {
                $keys[] = $item['key'];
            }
        }

        return $keys;
    }

    public static function label(string $module): string
    {
        return self::MODULES[$module]['label'] ?? self::EXTRA_LABELS[$module] ?? $module;
    }

    public static function actionLabel(string $action): string
    {
        return self::ACTION_LABELS[$action] ?? $action;
    }

    /**
     * null 表示任意已登录账户；super 表示仅超级管理员；字符串或字符串列表表示需要其中任一权限。
     */
    public static function requirement(Request $request): mixed
    {
        $path = trim($request->path(), '/');
        $method = strtoupper($request->method());

        if (preg_match('#^api/admin/(me|logout)$#', $path)) {
            return null;
        }

        if (preg_match('#^api/admin/(accounts|roles|permissions)(/|$)#', $path)) {
            return 'super';
        }

        if (preg_match('#^api/admin/operation-logs(/|$)#', $path)) {
            return 'logs.view';
        }

        if (preg_match('#^api/admin/bills/arrears(/|$)#', $path)) {
            return $method === 'GET' || $method === 'HEAD' ? 'arrears.view' : 'super';
        }

        if (preg_match('#^api/admin/payment-orders(/|$)#', $path)) {
            if ($method === 'DELETE') {
                return 'payments.delete';
            }

            return ['payments.view', 'payments.create'];
        }

        if (preg_match('#^api/admin/houses/import-template$#', $path)) {
            return ['houses.view', 'houses.create'];
        }

        if (preg_match('#^api/admin/vehicles/import-template$#', $path)) {
            return ['vehicles.view', 'vehicles.create'];
        }

        if (preg_match('#^api/admin/storefronts/import-template$#', $path)) {
            return ['storefronts.view', 'storefronts.create'];
        }

        if (preg_match('#^api/admin/payments/[^/]+/receipt$#', $path)) {
            return ['payments.view', 'payments.create'];
        }

        $modules = [
            'buildings' => 'buildings',
            'houses' => 'houses',
            'vehicles' => 'vehicles',
            'storefronts' => 'storefronts',
            'fee-standards' => 'fee_standards',
            'payments' => 'payments',
        ];

        foreach ($modules as $segment => $module) {
            if (preg_match('#^api/admin/'.preg_quote($segment, '#').'(/|$)#', $path)) {
                return self::crudRequirement($module, $method);
            }
        }

        return 'super';
    }

    public static function moduleOf(Request $request): string
    {
        $path = trim($request->path(), '/');
        $map = [
            'accounts' => 'accounts',
            'roles' => 'roles',
            'permissions' => 'roles',
            'operation-logs' => 'logs',
            'buildings' => 'buildings',
            'houses' => 'houses',
            'vehicles' => 'vehicles',
            'storefronts' => 'storefronts',
            'fee-standards' => 'fee_standards',
            'bills/arrears' => 'arrears',
            'payment-orders' => 'payments',
            'payments' => 'payments',
        ];

        foreach ($map as $segment => $module) {
            if (preg_match('#^api/admin/'.preg_quote($segment, '#').'(/|$)#', $path)) {
                return $module;
            }
        }

        return 'system';
    }

    public static function actionOf(Request $request): string
    {
        $path = trim($request->path(), '/');

        if (preg_match('#/print$#', $path)) {
            return 'print';
        }

        return match (strtoupper($request->method())) {
            'DELETE' => 'delete',
            'PUT', 'PATCH' => 'update',
            default => 'create',
        };
    }

    /**
     * @return list<string>|string
     */
    private static function crudRequirement(string $module, string $method): array|string
    {
        if ($method === 'DELETE') {
            return $module.'.delete';
        }

        if (in_array($method, ['PUT', 'PATCH'], true)) {
            return $module.'.update';
        }

        if ($method === 'POST') {
            return $module.'.create';
        }

        return self::readKeys($module);
    }

    /**
     * 查询接口同时放行依赖该列表的其他业务，例如缴费要搜房屋、生成账单要读收费标准。
     *
     * @return list<string>
     */
    private static function readKeys(string $module): array
    {
        $keys = [$module.'.view', $module.'.create', $module.'.update'];

        if ($module === 'buildings') {
            array_push($keys, 'houses.view', 'houses.create', 'houses.update', 'arrears.view');
        }

        if (in_array($module, ['houses', 'vehicles', 'storefronts'], true)) {
            array_push($keys, 'payments.view', 'payments.create');
        }

        return array_values(array_unique(array_filter(
            $keys,
            static fn (string $key): bool => in_array($key, self::keys(), true),
        )));
    }
}
