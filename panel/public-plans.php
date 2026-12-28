<?php

declare(strict_types=1);

/**
 * @return array<string, array{title: string, family: string, catalog: string, module: string, unit: string, unit_one: string, employees: bool}>
 */
function public_plan_products(): array
{
    return [
        'acceso' => ['title' => 'Acceso', 'family' => 'Zentra', 'catalog' => 'zentra', 'module' => 'access', 'unit' => 'instalaciones', 'unit_one' => 'instalación', 'employees' => false],
        'supervision' => ['title' => 'Supervisión', 'family' => 'Zentra', 'catalog' => 'zentra', 'module' => 'supervision', 'unit' => 'puestos', 'unit_one' => 'puesto', 'employees' => false],
        'observatorio' => ['title' => 'Observatorio', 'family' => 'Zentra', 'catalog' => 'zentra', 'module' => 'observatory', 'unit' => 'instalaciones', 'unit_one' => 'instalación', 'employees' => false],
        'indexacion' => ['title' => 'Indexación', 'family' => 'Zentra', 'catalog' => 'zentra', 'module' => 'indexing', 'unit' => 'empleados', 'unit_one' => 'empleado', 'employees' => true],
        'armerias' => ['title' => 'Armerías', 'family' => 'Forjatech', 'catalog' => 'forjatech', 'module' => '', 'unit' => 'talleres', 'unit_one' => 'taller', 'employees' => false],
        'armamento' => ['title' => 'Armamento', 'family' => 'Arzen', 'catalog' => 'arzen', 'module' => '', 'unit' => 'armas', 'unit_one' => 'arma', 'employees' => false],
        'control' => ['title' => 'Control de armamento', 'family' => 'Arzen', 'catalog' => 'arzen', 'module' => '', 'unit' => 'armas', 'unit_one' => 'arma', 'employees' => false],
    ];
}

function public_plan_url(string $product): string
{
    return '/index.php?p=planes-producto&producto='.rawurlencode($product);
}

/**
 * @return list<array<string, mixed>>
 */
function public_local_plans(string $productCode): array
{
    $statement = db()->prepare(
        'SELECT plans.*, products.code AS product_code, products.name AS product_name
         FROM plans
         JOIN products ON products.id = plans.product_id
         WHERE products.code = ?
         ORDER BY FIELD(plans.billing_cycle, \'month\', \'year\', \'once\'), plans.name'
    );
    $statement->execute([$productCode]);

    return $statement->fetchAll();
}

function public_zentra_plan_cards_html(array $product): string
{
    try {
        $catalog = zentra_pricing_catalog();
    } catch (Throwable) {
        $catalog = ['units' => [], 'discounts' => [], 'availability' => []];
    }
    $units = is_array($catalog['units'] ?? null) ? $catalog['units'] : [];
    $discounts = is_array($catalog['discounts'] ?? null) ? $catalog['discounts'] : [];
    $availability = is_array($catalog['availability'] ?? null) ? $catalog['availability'] : [];
    $module = $product['module'];
    $unitPrice = (float) ($units[$module] ?? 0);
    $html = '<div class="plan-grid">';
    foreach (plan_metal_defs() as $metalKey => $metal) {
        $available = ($availability[$metalKey] ?? true) !== false;
        $discount = (float) ($discounts[$module][$metalKey] ?? $metal['discount']);
        $net = round($unitPrice * (1 - $discount), 2);
        $min = $product['employees'] ? (int) $metal['emp_min'] : (int) $metal['min'];
        $pack = $product['employees'] ? (int) $metal['employees'] : (int) $metal['pack'];
        $range = $product['employees']
            ? ($metalKey === 'platino'
                ? number_format($min, 0, ',', '.').' o más '.$product['unit']
                : number_format($min, 0, ',', '.').'–'.number_format($pack, 0, ',', '.').' '.$product['unit'])
            : plan_range_label($min, $pack, $product['unit'], $metalKey === 'platino');
        $html .= public_metal_card_html(
            $metalKey,
            (string) $metal['label'],
            $product['title'],
            $range,
            plan_money_amount($net),
            '/mes por '.$product['unit_one'],
            'Hasta '.number_format((int) $metal['employees'], 0, ',', '.').' empleados · '.(int) $metal['posts'].' puestos por instalación',
            $available
        );
    }

    return $html.'</div>';
}

function public_local_plan_cards_html(array $product): string
{
    $plans = public_local_plans($product['catalog']);
    $groups = $product['catalog'] === 'arzen'
        ? [['needle' => 'arma', 'title' => 'Administración por arma']]
        : [
            ['needle' => 'standard', 'title' => 'Estándar'],
            ['needle' => 'taller', 'title' => 'Taller'],
        ];
    $html = '';
    foreach ($groups as $group) {
        $monthly = local_plan_unit_price($plans, 'mensual', $group['needle']);
        $annual = local_plan_unit_price($plans, 'anual', $group['needle']);
        $html .= '<h2 class="plan-sub">'.e($group['title']).'</h2><div class="plan-grid">';
        foreach (plan_local_metal_defs() as $metalKey => $metal) {
            $discount = (float) $metal['discount'];
            $monthNet = round(((float) ($monthly['unit_pesos'] ?? 0)) * (1 - $discount), 2);
            $yearNet = round(((float) ($annual['unit_pesos'] ?? 0)) * (1 - $discount), 2);
            $range = plan_range_label((int) $metal['min'], (int) $metal['pack'], $product['unit'], $metalKey === 'platino');
            $meta = $annual !== null
                ? plan_money_amount($yearNet).' /año por '.$product['unit_one']
                : 'Catálogo mensual de '.$product['title'];
            $html .= public_metal_card_html(
                $metalKey,
                (string) $metal['label'],
                $group['title'],
                $range,
                plan_money_amount($monthNet),
                '/mes por '.$product['unit_one'],
                $meta,
                $monthly !== null
            );
        }
        $html .= '</div>';
    }

    $named = '';
    foreach ($plans as $plan) {
        if ((int) ($plan['is_active'] ?? 0) !== 1) {
            continue;
        }
        $cents = $plan['price_per_unit_cents'] ?? null;
        if ($cents === null || $cents === '') {
            $cents = $plan['price_cents'] ?? 0;
        }
        $cycle = match ((string) $plan['billing_cycle']) {
            'year' => 'al año',
            'once' => 'pago único',
            default => 'al mes',
        };
        $unit = (string) ($plan['billing_unit'] ?? '');
        $price = money((int) $cents).($unit !== '' ? ' por '.$unit : '').' '.$cycle;
        $level = ((string) $plan['billing_cycle'] === 'year') ? 'Oro' : 'Bronce';
        $metalKey = $level === 'Oro' ? 'oro' : 'bronce';
        $named .= '<article class="plan-card metal-'.$metalKey.'">'
            .'<p class="plan-kicker">Nivel '.e($level).'</p>'
            .'<h3>'.e((string) $plan['name']).'</h3>'
            .'<p class="plan-price">'.e($price).'</p>'
            .'<p class="plan-meta">'.e($product['title']).' · plan guardado</p>'
            .'</article>';
    }
    if ($named !== '') {
        $html .= '<h2 class="plan-sub">Planes guardados</h2><div class="plan-grid">'.$named.'</div>';
    }

    return $html;
}

function public_metal_card_html(
    string $metalKey,
    string $level,
    string $planName,
    string $range,
    string $price,
    string $suffix,
    string $meta,
    bool $available
): string {
    return '<article class="plan-card metal-'.$metalKey.($available ? '' : ' off').'">'
        .'<p class="plan-kicker">Nivel '.e($level).'</p>'
        .'<h3>'.e($planName).'</h3>'
        .'<p class="plan-range">'.e($range).'</p>'
        .'<p class="plan-price">'.e($price).'<span>'.e($suffix).'</span></p>'
        .'<p class="plan-meta">'.e($meta).'</p>'
        .'<p class="plan-state">'.($available ? 'Disponible' : 'No disponible').'</p>'
        .'</article>';
}

function page_public_product_plans(string $productKey): void
{
    $products = public_plan_products();
    if (!isset($products[$productKey])) {
        header('Location: /');
        exit;
    }
    $product = $products[$productKey];
    $signedIn = current_user();
    $panel = $signedIn ? '/index.php?p=dashboard' : '/index.php?p=login';
    $panelLabel = $signedIn ? 'Ir al panel' : 'Ingresar';
    $cards = $product['catalog'] === 'zentra'
        ? public_zentra_plan_cards_html($product)
        : public_local_plan_cards_html($product);

    echo '<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">';
    echo wcodex_favicon_html();
    echo '<title>Planes de '.e($product['title']).' · WCodex</title>';
    echo '<style>
      :root{--ink:#1c1915;--gold:#8a6232;--paper:#f6f1e8}
      *{box-sizing:border-box} body{margin:0;color:var(--ink);background:var(--paper);font:16px/1.45 Georgia,serif;padding-bottom:56px}
      a{color:inherit} header{display:flex;justify-content:space-between;align-items:center;padding:16px 7vw;background:#120e0b;color:#f6f1e8}
      .mark{letter-spacing:.04em;font-weight:700;text-decoration:none}
      .enter{background:#d7a15a;color:#1b130c;text-decoration:none;padding:10px 16px;border-radius:999px;font:14px/1 sans-serif}
      .wrap{padding:32px 7vw 40px}
      .back{display:inline-block;margin:0 0 14px;font:13px/1 sans-serif;color:var(--gold);text-decoration:none}
      .kicker{letter-spacing:.18em;text-transform:uppercase;font:11px/1 sans-serif;color:var(--gold);margin:0 0 8px}
      h1{margin:0 0 8px;font-size:clamp(28px,4vw,40px);line-height:1.05}
      .lead{max-width:680px;margin:0 0 22px;color:#5c534a}
      .plan-sub{margin:28px 0 0;font-size:22px}
      .plan-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;margin-top:8px}
      .plan-card{padding:18px 16px;border-radius:18px;background:#fff;border:1px solid #e4ddd2;box-shadow:0 10px 24px rgba(28,25,21,.06)}
      .plan-card h3{margin:0 0 6px;font-size:22px;line-height:1.15}
      .plan-kicker{margin:0 0 8px;font:11px/1 sans-serif;letter-spacing:.16em;text-transform:uppercase;color:var(--gold)}
      .plan-range,.plan-meta{margin:0;color:#6d645b;font-size:13px}
      .plan-price{margin:12px 0 6px;font-size:26px;color:#1c1915}
      .plan-price span{display:block;margin-top:2px;font-size:13px;color:#6d645b}
      .plan-state{margin:12px 0 0;font:12px/1 sans-serif;letter-spacing:.08em;text-transform:uppercase;color:#2f7a4d}
      .plan-card.off{opacity:.55}
      .metal-bronce{box-shadow:inset 0 4px 0 #b7794a}
      .metal-plata{box-shadow:inset 0 4px 0 #8d97a3}
      .metal-oro{box-shadow:inset 0 4px 0 #c4923a}
      .metal-platino{box-shadow:inset 0 4px 0 #6f675c}
      .dock{position:fixed;z-index:6;left:0;right:0;bottom:0;min-height:36px;display:flex;justify-content:center;align-items:center;padding:8px 7vw;background:#0c0907;border-top:2px solid #d7a15a}
      .dock span{font:13px/1.2 sans-serif;letter-spacing:.08em;color:#d7a15a}
      @media (max-width:1100px){.plan-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
      @media (max-width:720px){.plan-grid{grid-template-columns:1fr}}
    </style></head><body>';
    echo '<header><a class="mark" href="/">WCodex</a><a class="enter" href="'.$panel.'">'.$panelLabel.'</a></header>';
    echo '<main class="wrap"><a class="back" href="/">← Volver al inicio</a>';
    echo '<p class="kicker">'.e($product['family']).' · Planes</p>';
    echo '<h1>'.e($product['title']).'</h1>';
    echo '<p class="lead">Estos planes salen del catálogo ya guardado en WCodex. Elige el nivel y pulsa Ingresar para continuar la compra.</p>';
    echo $cards;
    echo '</main><footer class="dock"><span>WCodex Innovation Software Solution</span></footer></body></html>';
}
