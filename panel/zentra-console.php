<?php

declare(strict_types=1);

function zentra_base_url(): string
{
    return rtrim(env_value('ZENTRA_URL') ?: 'http://zentra.test', '/');
}

function zentra_console_menu(): array
{
    return [
        'resumen' => ['label' => 'Resumen', 'path' => '/admin/dashboard'],
        'descargas' => ['label' => 'Descargas', 'path' => '/admin/descargas'],
        'planes' => ['label' => 'Planes', 'path' => ''],
        'comercial' => ['label' => 'Comercial', 'path' => '/admin/comercial'],
        'empresas' => ['label' => 'Empresas', 'path' => '/admin/companies'],
        'usuarios' => ['label' => 'Usuarios', 'path' => '/admin/users'],
        'documentos' => ['label' => 'Documentos', 'path' => '/admin/documents'],
        'ajustes' => ['label' => 'Ajustes', 'path' => '/admin/settings'],
        'apis' => ['label' => 'APIs', 'path' => ''],
        'pagos' => ['label' => 'Pagos', 'path' => '/admin/documents/expedientes'],
    ];
}

function zentra_console_path_for_page(string $page): string
{
    return match ($page) {
        'empresas' => '/admin/companies',
        'catalogos', 'planes-zentra' => '/admin/pricing',
        'comercial' => '/admin/comercial',
        'pagos' => '/admin/documents/expedientes',
        'documentos' => '/admin/documents',
        'usuarios-zentra' => '/admin/users',
        'ajustes' => '/admin/settings',
        'ajustes-zentra' => '/admin/settings',
        'descargas-zentra' => '/admin/descargas',
        default => '/admin/dashboard',
    };
}

function zentra_console_menu_active(string $currentPath, string $key, string $itemPath): bool
{
    if ($key === 'documentos') {
        return str_starts_with($currentPath, '/admin/documents')
            && !str_starts_with($currentPath, '/admin/documents/expedientes');
    }
    if ($key === 'pagos') {
        return str_starts_with($currentPath, '/admin/documents/expedientes')
            || str_starts_with($currentPath, '/billing');
    }
    if ($key === 'resumen') {
        return $currentPath === '/admin/dashboard' || $currentPath === '/admin';
    }

    return $itemPath !== '' && str_starts_with($currentPath, $itemPath);
}

function platform_url(string $path, string $query = ''): string
{
    $path = '/'.ltrim($path, '/');
    if ($path === '/admin/dashboard' && $query === '') {
        return '/index.php?p=dashboard';
    }
    $url = '/index.php?p=plataforma&path='.rawurlencode($path);
    if ($query !== '') {
        $url .= '&'.$query;
    }

    return $url;
}

function platform_nested_items(array $user): array
{
    $items = [
        'productos' => 'Productos',
        'planes' => 'Planes comerciales',
        'clientes' => 'Clientes',
        'licencias' => 'Licencias',
        'subdominios' => 'Subdominios',
    ];
    if (($user['role'] ?? '') === 'superadmin') {
        $items['personal'] = 'Personal';
    }

    return $items;
}

function platform_unified_items(array $user): array
{
    $items = [
        ['type' => 'link', 'key' => 'inicio', 'label' => 'Inicio', 'href' => '/index.php?p=dashboard'],
        ['type' => 'link', 'key' => 'productos', 'label' => 'Productos', 'href' => '/index.php?p=productos'],
        ['type' => 'link', 'key' => 'empresas', 'label' => 'Empresas', 'href' => platform_url('/admin/companies')],
        ['type' => 'link', 'key' => 'licencias', 'label' => 'Licencias', 'href' => '/index.php?p=licencias'],
        ['type' => 'link', 'key' => 'subdominios', 'label' => 'Subdominios', 'href' => '/index.php?p=subdominios'],
    ];
    $items = array_merge($items, [
        ['type' => 'link', 'key' => 'planes', 'label' => 'Planes', 'href' => '/index.php?p=planes'],
        ['type' => 'link', 'key' => 'comercial', 'label' => 'Comercial', 'href' => '/index.php?p=comercial'],
        ['type' => 'link', 'key' => 'pagos', 'label' => 'Pagos', 'href' => '/index.php?p=pagos'],
        ['type' => 'link', 'key' => 'apis', 'label' => 'APIs', 'href' => '/index.php?p=apis'],
        ['type' => 'link', 'key' => 'documentos', 'label' => 'Documentos', 'href' => '/index.php?p=documentos'],
        ['type' => 'link', 'key' => 'usuarios', 'label' => 'Usuarios', 'href' => '/index.php?p=usuarios'],
        ['type' => 'link', 'key' => 'descargas', 'label' => 'Descargas', 'href' => platform_url('/admin/descargas')],
        ['type' => 'link', 'key' => 'ajustes', 'label' => 'Ajustes', 'href' => '/index.php?p=ajustes'],
    ]);
    $items[] = ['type' => 'group', 'label' => 'Instalaciones'];
    foreach (platform_product_items() as $key => $label) {
        $items[] = ['type' => 'link', 'key' => $key, 'label' => $label, 'href' => '/index.php?p='.$key];
    }

    return $items;
}

function platform_nav_active(array $item, string $here, string $platformPath): bool
{
    $key = (string) ($item['key'] ?? '');
    if ($key === 'inicio') {
        return $here === 'dashboard'
            || $here === 'resumen-comercial'
            || $platformPath === '/admin/dashboard'
            || $platformPath === '/admin';
    }
    if ($key === 'empresas') {
        return $here === 'empresas' || $here === 'clientes' || str_starts_with($platformPath, '/admin/companies');
    }
    if ($key === 'planes') {
        return $here === 'planes' || $here === 'catalogos' || str_starts_with($platformPath, '/admin/pricing');
    }
    if ($key === 'comercial') {
        return $here === 'comercial' || str_starts_with($platformPath, '/admin/comercial');
    }
    if ($key === 'pagos') {
        return $here === 'pagos'
            || str_starts_with($platformPath, '/admin/documents/expedientes')
            || str_starts_with($platformPath, '/billing');
    }
    if ($key === 'documentos') {
        return $here === 'documentos'
            || (str_starts_with($platformPath, '/admin/documents')
                && !str_starts_with($platformPath, '/admin/documents/expedientes'));
    }
    if ($key === 'usuarios') {
        return $here === 'usuarios' || $here === 'personal' || str_starts_with($platformPath, '/admin/users');
    }
    if ($key === 'descargas') {
        return str_starts_with($platformPath, '/admin/descargas');
    }
    if ($key === 'ajustes') {
        return $here === 'ajustes' || str_starts_with($platformPath, '/admin/settings');
    }
    return $here === $key;
}

function platform_unified_nav(array $user, string $here, string $platformPath): string
{
    $html = '';
    foreach (platform_unified_items($user) as $item) {
        if (($item['type'] ?? '') === 'group') {
            $html .= '<p class="panel-side-group">'.e((string) $item['label']).'</p>';
            continue;
        }
        $html .= platform_nav_link((string) $item['href'], (string) $item['label'], platform_nav_active($item, $here, $platformPath));
    }

    return $html;
}

function platform_product_items(): array
{
    return [
        'arzen' => 'Arzen',
        'napoles' => 'Nápoles',
        'forjatech' => 'Forjatech',
    ];
}

function platform_nav_link(string $href, string $label, bool $on): string
{
    return '<a href="'.e($href).'" class="wcodex-nav-link'.($on ? ' on' : '').'"><span>'.e($label).'</span></a>';
}

function wcodex_theme_css(): string
{
    return '<style id="wcodex-theme">
      html,body,body.bg-slate-950,.bg-slate-950{background:#f6f3ee!important;color:#1c1915!important;font-family:Georgia,serif!important}
      body{overflow:auto!important}
      .h-screen.flex.overflow-hidden{height:calc(100vh - 36px)!important}
      .ui-theme-toggle{display:none!important}
      .ui-btn-primary,.ui-btn-success,.ui-btn-primary:hover,.ui-btn-success:hover{background:#8a6232!important;color:#fff!important}
      .ui-chip-success,.ui-chip-accent,.ui-chip-link{background:#f3eadc!important;color:#8a6232!important;border-color:#e4ddd2!important}
      .ui-chip-link:hover{background:#8a6232!important;color:#fff!important}
      table.empresas-grid{width:100%;border-collapse:collapse;background:#fff}
      table.empresas-grid th,table.empresas-grid td{padding:5px 8px;text-align:left;vertical-align:middle;white-space:nowrap;border-bottom:1px solid #e4ddd2;font:13px/1.3 Georgia,serif;color:#1c1915}
      table.empresas-grid th{font:11px/1.2 sans-serif;letter-spacing:.05em;text-transform:uppercase;color:#6d645b}
      table.empresas-grid .empresas-name{font-weight:600}
      table.empresas-grid .empresas-nit{margin-left:8px;color:#6d645b;font-weight:400}
      table.empresas-grid a.empresas-manage{appearance:none;display:inline;background:none;border:0;outline:0;box-shadow:none;padding:0;min-height:0;height:auto;color:#8a6232!important;font:12px/1.2 Georgia,serif;cursor:pointer;text-decoration:none;white-space:nowrap}
      table.empresas-grid a.empresas-manage:hover,table.empresas-grid a.empresas-manage:focus{background:none;border:0;outline:0;box-shadow:none;color:#5c3e1d!important}
      .text-emerald-400,.text-green-400,.text-teal-400,.text-sky-400,.text-sky-300,.text-cyan-400,.text-blue-400{color:#8a6232!important}
      .ui-btn-secondary{background:#fff!important;color:#1c1915!important;border:1px solid #e4ddd2!important}
      button.wcodex-side-toggle{position:fixed;top:50%;z-index:90;box-sizing:border-box;width:14px;min-width:14px;height:64px;min-height:64px;margin:0;padding:0;border:0;border-radius:0 3px 3px 0;background:#241c14;color:#f0e2cc;cursor:pointer;display:flex;align-items:center;justify-content:center;box-shadow:none;font:0/0 sans-serif;visibility:visible;opacity:1}
      button.wcodex-side-toggle::before{content:"";display:block;width:5px;height:5px;border-top:1.5px solid currentColor;border-right:1.5px solid currentColor;transform:rotate(-135deg);margin-left:2px}
      body.wcodex-side-collapsed button.wcodex-side-toggle{border-radius:0 3px 3px 0}
      body.wcodex-side-collapsed button.wcodex-side-toggle::before{transform:rotate(45deg);margin-left:-2px}
      button.wcodex-side-toggle:hover{color:#fff}
      button.wcodex-side-toggle:focus{outline:none}
      button.wcodex-side-toggle:focus-visible{outline:1px solid #cbb89a;outline-offset:-2px}
      @media (min-width:800px){.h-screen.flex>.fixed.inset-y-0.left-0{position:relative!important;transform:none!important;inset:auto!important;z-index:auto!important}}
      body.wcodex-side-collapsed .fixed.inset-y-0.left-0,body.wcodex-side-collapsed aside.panel-side{display:none!important;width:0!important;min-width:0!important}
      body.wcodex-side-collapsed .platform-shell{grid-template-columns:minmax(0,1fr)!important}
      aside,aside.bg-slate-900,aside .bg-slate-900{background:#241c14!important;color:#f6f3ee!important;border-color:#3a2e22!important}
      aside h1,aside .text-white,aside .text-slate-300,aside .text-slate-400{color:#f6f3ee!important}
      aside .text-violet-300,aside .text-slate-500{color:#cbb89a!important}
      aside a{color:#f0e2cc!important;border-radius:8px!important}
      aside a.bg-violet-600,aside a.on,aside a:hover,.wcodex-nav-link.on,.wcodex-nav-link:hover{background:#8a6232!important;color:#fff!important}
      .wcodex-nav-link{display:flex;align-items:center;padding:8px 10px;border-radius:8px;color:#f0e2cc!important;text-decoration:none;font:14px/1.3 sans-serif}
      .wcodex-nested-nav{margin-top:10px}
      .wcodex-nested-nav p,.panel-side-group{margin:12px 0 4px;font:11px/1.2 sans-serif;letter-spacing:.08em;text-transform:uppercase;color:#cbb89a!important}
      header,.flex-1.flex.flex-col{background:#f6f3ee!important;color:#1c1915!important}
      header .bg-slate-900,header.bg-slate-900,.bg-slate-900,.bg-slate-950,.bg-slate-800,[class*="bg-slate-950"],[class*="bg-slate-900"],[class*="bg-slate-800"],[class*="bg-slate-700"]{background:#fff!important;color:#1c1915!important;border-color:#e4ddd2!important}
      aside,.fixed.inset-y-0.left-0,aside .bg-slate-900,aside .bg-slate-950,aside .bg-slate-800,aside [class*="bg-slate-"]{background:#241c14!important;color:#f6f3ee!important}
      main .text-white,header .text-white,.text-slate-100,.text-slate-200{color:#1c1915!important}
      main .text-slate-300,main .text-slate-400,header .text-slate-400,.text-slate-500,.text-slate-600{color:#6d645b!important}
      .border-slate-800,.border-slate-700,.border-slate-700\/80,[class*="border-slate-"]{border-color:#e4ddd2!important}
      .bg-violet-600,.hover\:bg-violet-500:hover,.bg-violet-500,.bg-emerald-600,.bg-teal-600,.bg-teal-700,.bg-cyan-700,[class*="bg-teal"],[class*="bg-emerald-6"],[class*="bg-violet-6"]{background:#8a6232!important;color:#fff!important}
      [class*="bg-violet-6/"],[class*="bg-emerald-9"],[class*="bg-rose-9"]{background:#f3eadc!important;color:#8a6232!important}
      .text-violet-300,.text-violet-400,.text-emerald-400,.text-teal-300,.hover\:text-violet-200:hover,[class*="text-violet"],[class*="text-emerald"],[class*="text-sky"],[class*="text-teal"],[class*="text-cyan"]{color:#8a6232!important}
      dialog,[class*="bg-slate-950"]{background:#fff!important;color:#1c1915!important}
      main:has(> .wcodex-merge) > :not(.wcodex-merge){flex:0 0 auto!important;min-height:auto!important;height:auto!important;overflow:visible!important}
      .wcodex-merge{margin:18px 0 8px;padding:16px;background:#fff;border:1px solid #e4ddd2;color:#1c1915;flex:0 0 auto}
      .wcodex-merge h3{margin:0 0 8px;font:18px/1.25 Georgia,serif}
      .wcodex-merge p{margin:0 0 12px;font:13px/1.4 sans-serif;color:#6d645b}
      .wcodex-merge table{width:100%;border-collapse:collapse;background:#fff}
      .wcodex-merge th,.wcodex-merge td{text-align:left;padding:8px 10px;border-bottom:1px solid #e4ddd2;font:13px/1.3 Georgia,serif}
      .wcodex-merge th{font:11px/1.2 sans-serif;letter-spacing:.05em;text-transform:uppercase;color:#6d645b}
      .wcodex-merge a{color:#8a6232}
      .wcodex-merge form{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;margin:0 0 14px}
      .wcodex-merge label{display:block;font:12px/1.2 sans-serif;margin:0 0 4px}
      .wcodex-merge input,.wcodex-merge select{width:100%;padding:8px;border:1px solid #cfc6ba;background:#fff}
      .wcodex-merge .wcodex-merge-actions{grid-column:1/-1}
      .wcodex-merge button{background:#8a6232;color:#fff;border:0;padding:8px 14px;cursor:pointer}
      .ajustes-tabs{display:flex;flex-wrap:wrap;gap:8px;margin:0 0 10px}
      .ajustes-tab{display:inline-flex;align-items:center;padding:6px 12px;border-radius:8px;background:#fff;border:1px solid #e4ddd2;color:#1c1915!important;text-decoration:none;font:12px/1.2 sans-serif;font-weight:600}
      .ajustes-tab.on,.ajustes-tab:hover{background:#8a6232!important;border-color:#8a6232;color:#fff!important}
      .ajustes-actions{display:flex;gap:16px;align-items:center;margin:0 0 16px}
      .ajustes-back{color:#8a6232!important;font:14px/1.2 Georgia,serif;text-decoration:none}
      .ajustes-back:hover{text-decoration:underline}
      .ajustes-create{color:#1c1915!important;font:14px/1.2 Georgia,serif;text-decoration:none}
      .ajustes-create:hover{text-decoration:underline}
      .carousel-board{margin:0 0 12px}
      .carousel-card-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:12px}
      .carousel-card{background:#fff;border:1px solid #e4ddd2;border-radius:10px;overflow:hidden;display:flex;flex-direction:column}
      .carousel-card-preview{height:102px;background:#120e0b}
      .carousel-card-preview video,.carousel-card-preview img{display:block;width:100%;height:102px;object-fit:cover}
      .carousel-card-meta{padding:8px 10px 4px}
      .carousel-card-meta strong{display:block;font:13px/1.25 Georgia,serif}
      .carousel-card-meta span{display:block;margin-top:2px;font:11px/1.2 sans-serif;color:#6d645b}
      .carousel-card-actions{display:flex;gap:8px;padding:8px 10px 10px;margin-top:auto}
      .carousel-card-actions form{margin:0}
      .carousel-card-actions button{background:#8a6232;color:#fff;border:0;padding:5px 10px;cursor:pointer;font:12px/1.2 sans-serif}
      .carousel-card-actions .carousel-card-remove{background:#fff;color:#1c1915;border:1px solid #e4ddd2}
      .carousel-empty{margin:0;color:#6d645b}
      .carousel-modal[hidden]{display:none}
      .carousel-modal{position:fixed;inset:0;z-index:80;display:flex;align-items:center;justify-content:center;padding:16px}
      .carousel-modal-backdrop{position:absolute;inset:0;background:rgba(28,25,21,.4)}
      .carousel-modal-card{position:relative;z-index:1;width:min(36rem,calc(100vw - 32px));max-height:calc(100vh - 48px);overflow:auto;background:#fff;border:1px solid #e4ddd2;padding:14px 16px}
      .carousel-modal-head{display:flex;justify-content:space-between;align-items:center;gap:12px;margin:0 0 10px}
      .carousel-modal-head h3{margin:0;font:16px/1.25 Georgia,serif}
      .carousel-modal .form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px 12px}
      .carousel-modal .carousel-span,.carousel-modal .form-actions,.carousel-modal .carousel-media-help{grid-column:1/-1}
      .carousel-modal .carousel-media-help{margin:0;font:12px/1.4 sans-serif;color:#5c5348}
      .carousel-modal label{display:block;font:12px/1.2 sans-serif;margin:0 0 4px}
      .carousel-modal input,.carousel-modal select,.carousel-modal textarea{width:100%;padding:8px;border:1px solid #cfc6ba;background:#fff}
      .carousel-modal .carousel-file-input{position:absolute!important;width:1px!important;height:1px!important;padding:0!important;margin:-1px!important;overflow:hidden!important;clip:rect(0,0,0,0)!important;border:0!important;opacity:0!important}
      .carousel-dropzone{box-sizing:border-box;display:flex;flex-direction:column;align-items:center;justify-content:center;min-height:112px;padding:16px;border:2px dashed #cfc6ba;background:#fbf9f6;text-align:center;cursor:pointer}
      .carousel-dropzone:hover,.carousel-dropzone:focus{border-color:#8a6232;outline:none}
      .carousel-dropzone.is-drag{border-color:#8a6232;background:#fff8ea}
      .carousel-dropzone p{margin:0;font:13px/1.3 Georgia,serif;color:#1c1915}
      .carousel-dropzone span{display:block;margin-top:6px;font:12px/1.3 sans-serif;color:#6d645b}
      .carousel-dropzone [data-carousel-drop-name]{margin-top:8px;font:12px/1.3 sans-serif;color:#8a6232}
      .carousel-modal .field-check label{display:flex;align-items:center;gap:6px}
      .carousel-modal .field-check input{width:auto}
      .carousel-modal button{background:#8a6232;color:#fff;border:0;padding:6px 12px;cursor:pointer}
      .carousel-modal .carousel-modal-cancel{background:#fff;color:#1c1915;border:1px solid #e4ddd2}
      .carousel-board .ok{color:#2d6a3e}
      .carousel-board .err{color:#8a2b2b}
      header button.lg\:hidden{display:none!important}
      main .grid.grid-cols-2{grid-template-columns:repeat(2,minmax(0,1fr))!important}
      main .flex-1.min-h-0.rounded-lg{min-height:420px!important;overflow:auto!important}
      main .flex-1.overflow-y-auto{overflow:auto!important;max-height:none!important}
      input,select,textarea{background:#fff!important;color:#1c1915!important;border-color:#cfc6ba!important;font-family:sans-serif!important}
      button,a.inline-flex{border-radius:6px}
      button.wcodex-side-toggle{border-radius:0 3px 3px 0!important}
      main,.flex-1.flex.flex-col,.flex-1.flex.flex-col.min-w-0.min-h-0.overflow-y-auto{padding-bottom:56px!important}
      .panel-foot{position:fixed;z-index:20;left:0;right:0;bottom:0;min-height:36px;display:flex;justify-content:center;align-items:center;padding:8px 24px;background:#f6f3ee;border-top:1px solid #e4ddd2;font:13px/1.2 sans-serif;letter-spacing:.04em;color:#6d645b}
      body{padding-bottom:36px!important}
    </style>';
}

function platform_injected_nav(array $user, string $here, string $platformPath): string
{
    return platform_unified_nav($user, $here, $platformPath);
}

function zentra_allowed_path(string $path): bool
{
    $path = '/'.ltrim($path, '/');

    return str_starts_with($path, '/admin')
        || str_starts_with($path, '/billing')
        || str_starts_with($path, '/company')
        || str_starts_with($path, '/livewire');
}

function zentra_cookie_header(): string
{
    $cookies = $_SESSION['zentra_platform_cookies'] ?? [];
    if (!is_array($cookies) || $cookies === []) {
        return '';
    }
    $parts = [];
    foreach ($cookies as $name => $value) {
        $parts[] = $name.'='.$value;
    }

    return implode('; ', $parts);
}

function zentra_store_cookies(array $responseHeaders): void
{
    $cookies = $_SESSION['zentra_platform_cookies'] ?? [];
    if (!is_array($cookies)) {
        $cookies = [];
    }
    foreach ($responseHeaders as $header) {
        if (stripos($header, 'Set-Cookie:') !== 0) {
            continue;
        }
        $pair = trim(substr($header, 11));
        $nameValue = explode(';', $pair, 2)[0];
        if (!str_contains($nameValue, '=')) {
            continue;
        }
        [$name, $value] = explode('=', $nameValue, 2);
        $cookies[trim($name)] = trim($value);
    }
    $_SESSION['zentra_platform_cookies'] = $cookies;
}

function zentra_http(string $method, string $url, array $headers, ?string $body = null): array
{
    $headerLines = $headers;
    $cookie = zentra_cookie_header();
    if ($cookie !== '') {
        $headerLines[] = 'Cookie: '.$cookie;
    }
    $context = stream_context_create([
        'http' => [
            'method' => $method,
            'header' => implode("\r\n", $headerLines),
            'content' => $body ?? '',
            'timeout' => 30,
            'ignore_errors' => true,
            'follow_location' => 0,
        ],
    ]);
    $raw = @file_get_contents($url, false, $context);
    $responseHeaders = $http_response_header ?? [];
    zentra_store_cookies($responseHeaders);
    $status = 0;
    if (isset($responseHeaders[0]) && preg_match('/\s(\d{3})\s/', $responseHeaders[0], $match) === 1) {
        $status = (int) $match[1];
    }

    return [
        'status' => $status,
        'headers' => $responseHeaders,
        'body' => $raw === false ? '' : $raw,
    ];
}

function zentra_ensure_platform_session(): bool
{
    if (zentra_cookie_header() !== '') {
        $probe = zentra_http('GET', zentra_base_url().'/admin/dashboard', [
            'Accept: text/html',
        ]);
        if ($probe['status'] === 200 && str_contains($probe['body'], 'Resumen plataforma')) {
            return true;
        }
        if (in_array($probe['status'], [301, 302, 303, 307, 308], true)) {
            $location = zentra_header_value($probe['headers'], 'Location');
            $path = (string) (parse_url($location, PHP_URL_PATH) ?: '');
            if (str_starts_with($path, '/company')) {
                return true;
            }
        }
        $companyProbe = zentra_http('GET', zentra_base_url().'/company/dashboard', [
            'Accept: text/html',
        ]);
        if ($companyProbe['status'] === 200 && str_contains($companyProbe['body'], 'Entraste como')) {
            return true;
        }
        $_SESSION['zentra_platform_cookies'] = [];
    }

    $payload = '{}';
    $timestamp = (string) time();
    $login = zentra_http('POST', zentra_base_url().'/wcodex/platform-session', [
        'Content-Type: application/json',
        'Accept: application/json',
        'X-Wcodex-Timestamp: '.$timestamp,
        'X-Wcodex-Signature: '.sync_sign($timestamp, $payload),
    ], $payload);
    $decoded = json_decode($login['body'], true);

    return is_array($decoded) && !empty($decoded['ok']) && zentra_cookie_header() !== '';
}

function zentra_frame_url(string $path, string $query = ''): string
{
    $url = '/index.php?p=zentra-frame&path='.rawurlencode($path);
    if ($query !== '') {
        $url .= '&'.$query;
    }

    return $url;
}

function wcodex_disable_centra_platform_map(string $html): string
{
    if (!str_contains($html, 'id="platform-map"')) {
        return $html;
    }

    $html = str_replace(
        'window.initPlatformMap = initMap;',
        'window.initPlatformMap = function () {};',
        $html
    );
    $replaced = preg_replace(
        '/if \(googleMaps\.api_key\) \{\s*const script = document\.createElement\(\'script\'\);\s*script\.src = `https:\/\/maps\.googleapis\.com\/maps\/api\/js\?key=\$\{googleMaps\.api_key\}&callback=initPlatformMap`;\s*script\.async = true;\s*script\.defer = true;\s*window\.initPlatformMap = function \(\) \{\};\s*document\.head\.appendChild\(script\);\s*\} else \{\s*fallbackEl\.classList\.remove\(\'hidden\'\);\s*\}/s',
        'window.initPlatformMap = function () {};',
        $html,
        1
    );

    return is_string($replaced) ? $replaced : $html;
}

function zentra_rewrite_html(string $html): string
{
    $base = zentra_base_url();
    $rewrite = static function (string $path) use ($base): string {
        $query = '';
        if (str_contains($path, '?')) {
            [$path, $query] = explode('?', $path, 2);
        }

        return platform_url($path, $query);
    };

    $html = preg_replace_callback(
        '/\b(href|action)=([\'"])(?:'.preg_quote($base, '/').')?(\/(?:admin|billing|company)[^\'"]*)\2/i',
        static function (array $match) use ($rewrite): string {
            return $match[1].'='.$match[2].$rewrite(html_entity_decode($match[3])).$match[2];
        },
        $html
    ) ?? $html;

    $html = str_replace(
        [
            $base.'/admin',
            str_replace('/', '\\/', $base).'\\/admin',
            $base.'/company',
            str_replace('/', '\\/', $base).'\\/company',
        ],
        [
            '/index.php?p=plataforma&path=/admin',
            '\\/index.php?p=plataforma&path=\\/admin',
            '/index.php?p=plataforma&path=/company',
            '\\/index.php?p=plataforma&path=\\/company',
        ],
        $html
    );

    $markers = zentra_rows('SELECT id, trade_name, legal_name, latitude, longitude FROM zentra.security_companies WHERE deleted_at IS NULL AND latitude IS NOT NULL AND longitude IS NOT NULL');
    $clientMarkers = zentra_rows('SELECT id, name, latitude, longitude FROM zentra.clients WHERE deleted_at IS NULL AND latitude IS NOT NULL AND longitude IS NOT NULL');
    $user = current_user() ?? ['role' => 'superadmin', 'name' => 'WCodex'];
    $here = (string) ($_GET['p'] ?? 'dashboard');
    $platformPath = (string) ($_GET['path'] ?? '');
    if ($platformPath === '') {
        $platformPath = $here === 'dashboard' ? '/admin/dashboard' : zentra_console_path_for_page($here);
    }
    $maps = company_maps_config();
    $theme = wcodex_theme_css();
    if (str_contains($html, 'id="platform-map"')) {
        $theme = '<script>window.wcodexPlatformMaps = '.json_encode([
            'apiKey' => $maps['apiKey'],
            'center' => $maps['center'],
            'zoom' => $maps['zoom'],
            'empresa' => $markers,
            'clientes' => $clientMarkers,
        ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT).';</script>'
            .'<script src="/js/platform-map.js?v=1" defer></script>'
            .$theme;
    }

    $base = zentra_base_url();
    $html = str_replace(
        ['href="/build/', 'src="/build/'],
        ['href="'.$base.'/build/', 'src="'.$base.'/build/'],
        $html
    );
    $html = preg_replace('/<link\b[^>]*rel=["\'][^"\']*icon[^"\']*["\'][^>]*>/i', '', $html) ?? $html;
    $html = str_replace(
        [$base.'/favicon.ico', $base.'/favicon.svg', $base.'/favicon'],
        ['/favicon.ico', '/favicon.svg', '/favicon.ico'],
        $html
    );
    $html = preg_replace(
        '/<meta name="session-login-url" content="[^"]*">/i',
        '<meta name="session-login-url" content="/index.php?p=login">',
        $html
    ) ?? $html;
    $html = preg_replace(
        '/<meta name="session-ping-url" content="[^"]*">/i',
        '<meta name="session-ping-url" content="/index.php?p=session-ping">',
        $html
    ) ?? $html;
    $html = preg_replace(
        '/src="[^"]*\/js\/session-watch\.js"/i',
        'src="/js/session-watch.js"',
        $html
    ) ?? $html;
    $html = str_replace(
        ['>Zentra</p>', '— Zentra', 'Panel Plataforma — Zentra'],
        ['>WCodex</p>', '— WCodex', 'Panel Plataforma — WCodex'],
        $html
    );
    $html = preg_replace(
        '/<form method="POST" action="[^"]*logout[^"]*"[^>]*>.*?<\/form>/is',
        '<form method="post" action="/index.php?p=salir"><input type="hidden" name="csrf" value="'.e(csrf_token()).'"><button type="submit">Cerrar sesión</button></form>',
        $html,
        1
    ) ?? $html;
    if (!str_starts_with($platformPath, '/company')) {
        $unifiedNav = platform_unified_nav($user, $here, $platformPath);
        $replaced = preg_replace(
            '/(<nav\b[^>]*sidebar-scroll[^>]*>).*?(<\/nav>)/is',
            '$1'.$unifiedNav.'$2',
            $html,
            1
        );
        $html = is_string($replaced) ? $replaced : $html;
    }
    $html = preg_replace(
        '/<button\b[^>]*\bpanel-sidebar-toggle\b[^>]*>.*?<\/button>/is',
        '',
        $html
    ) ?? $html;
    $html = preg_replace(
        '/@media[^{]+\{(?:[^{}]|\s)*\.panel-sidebar-toggle[^{]*\{[^{}]*\}(?:[^{}]|\s)*\}/',
        '',
        $html
    ) ?? $html;
    $html = preg_replace(
        '/[^{}]*\.panel-sidebar-toggle[^{]*\{[^{}]*\}/',
        '',
        $html
    ) ?? $html;
    $html = wcodex_inject_unified_sections($html, $user, $here, $platformPath);
    $html = wcodex_disable_centra_platform_map($html);

    if (str_contains($html, '</head>')) {
        $html = str_replace('</head>', wcodex_favicon_html().$theme.'</head>', $html);
    } else {
        $html = wcodex_favicon_html().$theme.$html;
    }
    $footer = '<footer class="panel-foot">WCodex Innovation Software Solution</footer>';
    if (str_contains($html, '</body>')) {
        $html = str_replace('</body>', $footer.'</body>', $html);
    } else {
        $html .= $footer;
    }

    $toggle = wcodex_sidebar_toggle_html().panel_help_chrome($here, $platformPath);
    if (str_contains($html, '</body>')) {
        $html = str_replace('</body>', $toggle.'</body>', $html);
    } else {
        $html .= $toggle;
    }

    return $html;
}

function wcodex_inject_before_main_end(string $html, string $section): string
{
    if ($section === '' || !str_contains($html, '</main>')) {
        return $html;
    }

    $pos = stripos($html, '</main>');

    return substr($html, 0, $pos).$section.substr($html, $pos);
}

function wcodex_customer_rows(): array
{
    $linkJoin = panel_has_column('source_links', 'customer_id')
        ? 'LEFT JOIN source_links ON source_links.id = (
            SELECT MIN(sl.id) FROM source_links sl WHERE sl.customer_id = customers.id
         )'
        : 'LEFT JOIN source_links ON 1 = 0';
    [$customerSql, $customerParams] = staff_customer_sql(current_user(), 'customers.id');
    $statement = db()->prepare(
        'SELECT customers.id, customers.legal_name, customers.trade_name, customers.tax_id, customers.status,
                source_links.source_database, plans.name AS plan_name, licenses.status AS license_status
         FROM customers
         '.$linkJoin.'
         LEFT JOIN licenses ON licenses.id = (
            SELECT MAX(l.id) FROM licenses l WHERE l.customer_id = customers.id
         )
         LEFT JOIN plans ON plans.id = licenses.plan_id
         WHERE 1 = 1'.$customerSql.'
         ORDER BY customers.legal_name, customers.id'
    );
    $statement->execute($customerParams);

    return $statement->fetchAll();
}

function wcodex_status_label(string $status): string
{
    return match ($status) {
        'active' => 'Activa',
        'suspended' => 'Suspendida',
        'ended' => 'Terminada',
        'prospect' => 'Prospecto',
        default => $status !== '' ? $status : 'Sin estado',
    };
}

function wcodex_empresas_table_html(array $rows): string
{
    $body = '';
    foreach ($rows as $row) {
        $id = (int) $row['id'];
        $name = (string) (($row['trade_name'] ?? '') !== '' ? $row['trade_name'] : $row['legal_name']);
        $nit = trim((string) ($row['tax_id'] ?? ''));
        $status = wcodex_status_label((string) ($row['status'] ?? ''));
        $body .= '<tr>'
            .'<td><span class="empresas-name">'.e($name).'</span>'
            .($nit !== '' ? '<span class="empresas-nit">'.e($nit).'</span>' : '')
            .'</td>'
            .'<td>'.e(company_grid_package_label($id)).'</td>'
            .'<td>'.e(company_grid_contracted_label($id)).'</td>'
            .'<td>'.e($status).'</td>'
            .'<td><a class="empresas-manage" href="'.e(company_ficha_url($id)).'">Gestionar</a></td>'
            .'</tr>';
    }
    if ($body === '') {
        $body = '<tr><td colspan="5">No hay empresas registradas.</td></tr>';
    }

    return '<table class="empresas-grid"><thead><tr>'
        .'<th>Empresa</th><th>Paquete</th><th>Contratado</th><th>Estado</th><th>Gestionar</th>'
        .'</tr></thead><tbody>'.$body.'</tbody></table>';
}

function wcodex_empresas_unify(string $html): string
{
    $rows = wcodex_customer_rows();
    $total = 0;
    $active = 0;
    $archived = 0;
    $suspended = 0;
    foreach ($rows as $row) {
        $total++;
        $status = (string) ($row['status'] ?? '');
        if ($status === 'active') {
            $active++;
        } elseif ($status === 'ended') {
            $archived++;
        } elseif ($status === 'suspended') {
            $suspended++;
        }
    }
    $table = wcodex_empresas_table_html($rows);
    $replaced = preg_replace_callback(
        '/<table\b[^>]*>.*?<\/table>/is',
        static function () use ($table): string {
            return $table;
        },
        $html,
        1
    );
    if (is_string($replaced)) {
        $html = $replaced;
    }
    $kpiIndex = 0;
    $html = preg_replace_callback(
        '/(<p class="text-2xl font-bold text-white tabular-nums leading-none">)\d+(<\/p>)/',
        static function (array $match) use (&$kpiIndex, $suspended, $total): string {
            $kpiIndex++;
            $value = $kpiIndex === 1 ? $suspended : $total;

            return $match[1].$value.$match[2];
        },
        $html,
        2
    ) ?? $html;
    $html = preg_replace('/(Suspendidas<\/p>\s*<p class="text-sm font-bold text-white tabular-nums leading-tight mt-0.5">)\d+/', '${1}'.$suspended, $html, 1) ?? $html;
    $html = preg_replace('/(Vencidas<\/p>\s*<p class="text-sm font-bold text-white tabular-nums leading-tight mt-0.5">)\d+/', '${1}0', $html, 1) ?? $html;
    $html = preg_replace('/(Activas<\/p>\s*<p class="text-sm font-bold text-white tabular-nums leading-tight mt-0.5">)\d+/', '${1}'.$active, $html, 1) ?? $html;
    $html = preg_replace('/(Archivadas<\/p>\s*<p class="text-sm font-bold text-slate-100 tabular-nums leading-tight mt-0.5">)\d+/', '${1}'.$archived, $html, 1) ?? $html;
    $html = preg_replace_callback(
        '/href="([^"]*path=(?:\/admin\/companies\/|%2Fadmin%2Fcompanies%2F)(\d+)[^"]*)"/i',
        static function (array $match): string {
            $customerId = customer_id_for_zentra_company($match[2]);
            if ($customerId < 1) {
                return $match[0];
            }

            return 'href="'.e(company_ficha_url($customerId)).'"';
        },
        $html
    ) ?? $html;

    return $html;
}

function wcodex_usuarios_personal_html(array $user): string
{
    if (($user['role'] ?? '') !== 'superadmin') {
        return '';
    }
    $roles = ['support' => 'Soporte', 'sales' => 'Ventas', 'superadmin' => 'Superadministrador'];
    $options = '';
    foreach ($roles as $value => $label) {
        $options .= '<option value="'.e($value).'">'.e($label).'</option>';
    }
    $html = '<section class="wcodex-merge"><h3>Acceso al panel</h3>'
        .'<p>Estas cuentas entran a WCodex.</p>'
        .'<form method="post" action="/index.php?p=usuarios"><input type="hidden" name="csrf" value="'.e(csrf_token()).'">'
        .'<div><label for="staff_name">Nombre</label><input id="staff_name" name="name" required></div>'
        .'<div><label for="staff_email">Correo</label><input id="staff_email" name="email" type="email" required></div>'
        .'<div><label for="staff_password">Clave</label><input id="staff_password" name="password" type="password" required></div>'
        .'<div><label for="staff_role">Rol</label><select id="staff_role" name="role" required>'.$options.'</select></div>'
        .'<div class="wcodex-merge-actions"><button type="submit">Crear usuario del panel</button></div></form>';
    $rows = db()->query('SELECT name, email, role, is_active FROM staff_users ORDER BY name')->fetchAll();
    $html .= '<table><tr><th>Nombre</th><th>Correo</th><th>Rol</th><th>Estado</th></tr>';
    foreach ($rows as $row) {
        $html .= '<tr><td>'.e((string) $row['name']).'</td><td>'.e((string) $row['email']).'</td><td>'.e($roles[$row['role']] ?? (string) $row['role']).'</td><td>'.((int) $row['is_active'] === 1 ? 'Activo' : 'Inactivo').'</td></tr>';
    }

    return $html.'</table></section>';
}

function wcodex_inject_unified_sections(string $html, array $user, string $here, string $platformPath): string
{
    if ($here === 'empresas' || $platformPath === '/admin/companies') {
        $html = wcodex_empresas_unify($html);
        $html = staff_filter_empresas_html($html, $user);
    }
    if ($platformPath === '/admin/users') {
        $html = wcodex_inject_before_main_end($html, wcodex_usuarios_personal_html($user));
    }
    if (str_starts_with($platformPath, '/admin/settings')) {
        $html = wcodex_ajustes_rewrite($html);
    }

    return $html;
}

function wcodex_sidebar_toggle_html(): string
{
    return '<button type="button" class="wcodex-side-toggle" aria-controls="panel-side" aria-expanded="true" aria-label="Ocultar menú lateral" title="Ocultar menú lateral"></button>'
        .'<script>(function(){var key="wcodex-side-collapsed";var btn=document.querySelector(".wcodex-side-toggle");if(!btn)return;var side=document.querySelector("aside.panel-side, aside");if(side&&!side.id)side.id="panel-side";function place(){var collapsed=document.body.classList.contains("wcodex-side-collapsed");if(collapsed||!side){btn.style.left="0px";btn.style.transform="translate(0,-50%)";btn.style.visibility="visible";btn.style.opacity="1";btn.setAttribute("aria-expanded","false");btn.setAttribute("aria-label","Mostrar menú lateral");btn.title="Mostrar menú lateral";}else{var r=side.getBoundingClientRect();var edge=r.right>0?r.right:248;btn.style.left=edge+"px";btn.style.transform="translate(-50%,-50%)";btn.style.visibility="visible";btn.style.opacity="1";btn.setAttribute("aria-expanded","true");btn.setAttribute("aria-label","Ocultar menú lateral");btn.title="Ocultar menú lateral";}}function apply(collapsed){document.body.classList.toggle("wcodex-side-collapsed",collapsed);try{localStorage.setItem(key,collapsed?"1":"0");}catch(e){}place();}try{if(localStorage.getItem(key)==="1")apply(true);else place();}catch(e){place();}btn.addEventListener("click",function(){apply(!document.body.classList.contains("wcodex-side-collapsed"));});window.addEventListener("resize",place);})();</script>';
}

function zentra_header_value(array $headers, string $name): string
{
    foreach ($headers as $header) {
        if (stripos($header, $name.':') === 0) {
            return trim(substr($header, strlen($name) + 1));
        }
    }

    return '';
}

function page_zentra_frame(): void
{
    $user = require_user();
    unset($user);
    $path = (string) ($_GET['path'] ?? '/admin/dashboard');
    if (!zentra_allowed_path($path)) {
        http_response_code(404);
        exit('Ruta de Zentra no permitida.');
    }
    if (!zentra_ensure_platform_session()) {
        http_response_code(502);
        exit('No se pudo abrir la sesión de plataforma de Zentra.');
    }

    $query = $_GET;
    unset($query['p'], $query['path']);
    $url = zentra_base_url().$path.($query !== [] ? '?'.http_build_query($query) : '');
    $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    $headers = ['Accept: '.((string) ($_SERVER['HTTP_ACCEPT'] ?? '*/*'))];
    $body = null;
    if ($method !== 'GET' && $method !== 'HEAD') {
        $contentType = (string) ($_SERVER['CONTENT_TYPE'] ?? 'application/x-www-form-urlencoded');
        $headers[] = 'Content-Type: '.$contentType;
        $body = (string) file_get_contents('php://input');
    }

    $response = zentra_http($method, $url, $headers, $body);
    if (in_array($response['status'], [301, 302, 303, 307, 308], true)) {
        $location = zentra_header_value($response['headers'], 'Location');
        $parsed = parse_url($location);
        $nextPath = (string) ($parsed['path'] ?? '/admin/dashboard');
        $nextQuery = (string) ($parsed['query'] ?? '');
        if (zentra_allowed_path($nextPath)) {
            header('Location: '.(str_starts_with($nextPath, '/livewire') ? zentra_frame_url($nextPath, $nextQuery) : platform_url($nextPath, $nextQuery)));
            exit;
        }
    }

    $contentType = zentra_header_value($response['headers'], 'Content-Type');
    $disposition = zentra_header_value($response['headers'], 'Content-Disposition');
    if ($contentType !== '') {
        header('Content-Type: '.$contentType);
    }
    if ($disposition !== '') {
        header('Content-Disposition: '.$disposition);
    }
    http_response_code($response['status'] > 0 ? $response['status'] : 502);

    $payload = $response['body'];
    if (str_contains(strtolower($contentType), 'text/html')) {
        $payload = zentra_rewrite_html($payload);
    }
    echo $payload;
    exit;
}

function page_platform(array $user, string $path): void
{
    $documentsRoute = documentos_from_platform_path($path);
    $here = (string) ($_GET['p'] ?? '');
    if ($documentsRoute !== [] && !($here === 'pagos' && str_starts_with($path, '/admin/documents/expedientes'))) {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
            $vista = (string) ($documentsRoute['vista'] ?? '');
            unset($documentsRoute['vista']);
            redirect_url(documentos_url($vista, $documentsRoute));
        }
        foreach ($documentsRoute as $key => $value) {
            $_GET[$key] = $value;
        }
        page_documentos_wcodex($user);
        return;
    }
    if (str_starts_with($path, '/admin/users')) {
        page_personal($user);
        return;
    }
    if (str_starts_with($path, '/admin/comercial')) {
        page_comercial_wcodex($user);
        return;
    }
    if (preg_match('#^/admin/companies/(\d+)#', $path, $companyMatch) === 1) {
        $customerId = customer_id_for_zentra_company($companyMatch[1]);
        if ($customerId > 0) {
            staff_require_customer_access($user, $customerId);
        }
    }
    if (
        ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET'
        && str_starts_with($path, '/admin/pricing')
        && ($_GET['p'] ?? '') !== 'catalogos'
    ) {
        redirect_url('/index.php?p=planes');
    }
    if (
        ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET'
        && preg_match('#^/admin/companies/(\d+)#', $path, $companyMatch) === 1
    ) {
        $customerId = customer_id_for_zentra_company($companyMatch[1]);
        if ($customerId > 0) {
            redirect_url(company_ficha_url($customerId, company_vista_from_zentra_path($path)));
        }
    }
    if (!zentra_allowed_path($path) || str_starts_with($path, '/livewire')) {
        $path = '/admin/dashboard';
    }
    $_GET['path'] = (string) ($_GET['path'] ?? $path);
    if (!zentra_allowed_path((string) $_GET['path']) || str_starts_with((string) $_GET['path'], '/livewire')) {
        $_GET['path'] = $path;
    }
    page_zentra_frame();
}

function page_zentra_console(array $user, string $path): void
{
    page_platform($user, $path);
}
