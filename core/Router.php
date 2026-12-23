<?php
/**
 * Admin panel route registry mapping clean URL slugs to module views.
 */
class Router {
    public static function routes() {
        return [
            'todos'            => ['view' => 'todos/index.php',      'permission' => null],
            'dashboard'        => ['view' => 'dashboard/index.php',  'permission' => null],
            'settings/general' => ['view' => 'settings/general.php', 'permission' => null],
            'profile'          => ['view' => 'profile/edit.php',     'permission' => null],
        ];
    }

    public static function resolve($route) {
        $key = trim(urldecode((string)$route), '/');
        if ($key === '') {
            $key = 'todos';
        }

        $routes = self::routes();
        if (isset($routes[$key])) {
            $target = PAGE_PATH . '/' . $routes[$key]['view'];
            if (is_file($target)) {
                return [
                    'file'       => $target,
                    'permission' => $routes[$key]['permission'],
                ];
            }
        }

        return null;
    }

    public static function dispatch($route) {
        global $mysqli, $pageTitle, $pageStyles, $pageScripts, $authUser, $siteSetting;
        $resolved = self::resolve($route);

        if ($resolved === null) {
            http_response_code(404);
            echo '<div class="content-wrapper"><section class="content"><div class="callout callout-warning"><h4>404 — Page Not Found</h4><p>The requested page <code>' . esc($route) . '</code> could not be found.</p><a href="todos" class="btn btn-primary btn-sm">Back to Todo List</a></div></section></div>';
            return false;
        }

        include_once $resolved['file'];
        return true;
    }
}
