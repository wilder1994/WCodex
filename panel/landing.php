<?php

declare(strict_types=1);

function page_landing(): void
{
    $signedIn = current_user();
    $products = db()->query('SELECT id, code, name FROM products ORDER BY id')->fetchAll();
    $planColumns = panel_has_column('plans', 'billing_unit')
        ? 'product_id, name, plan_type, price_cents, currency, duration_days, billing_cycle, billing_unit, price_per_unit_cents'
        : 'product_id, name, plan_type, price_cents, currency, duration_days, billing_cycle';
    $plans = db()->query('SELECT '.$planColumns.' FROM plans WHERE is_active = 1 ORDER BY name')->fetchAll();
    $byProduct = [];
    foreach ($plans as $plan) {
        $byProduct[(int) $plan['product_id']][] = $plan;
    }
    $cards = [
        'forjatech' => [
            'title' => 'Manejo de armamento',
            'text' => 'El taller de armería: órdenes, clientes y la licencia del taller en un solo lugar.',
            'image' => '/media/wcodex-hero-armory.jpg',
        ],
        'zentra' => [
            'title' => 'Zentra',
            'text' => 'Supervisión de campo, accesos y observatorio para la empresa de seguridad.',
            'image' => '/media/wcodex-hero-supervision.jpg',
        ],
        'arzen' => [
            'title' => 'Arzen',
            'text' => 'La operación de la empresa en su propio sitio, con su marca.',
            'image' => '/media/wcodex-hero-software.jpg',
        ],
    ];
    $cycles = ['month' => 'al mes', 'year' => 'al año', 'once' => 'pago único'];
    $cardHtml = '';
    $planHtml = '';
    foreach ($products as $product) {
        $code = (string) $product['code'];
        $copy = $cards[$code] ?? [
            'title' => (string) $product['name'],
            'text' => 'Producto de software de WCodex.',
            'image' => '/media/wcodex-hero-software.jpg',
        ];
        $anchor = 'planes-'.$code;
        $cardHtml .= '<a class="product" href="#'.$anchor.'">'
            .'<img src="'.e($copy['image']).'" alt="">'
            .'<span><strong>'.e($copy['title']).'</strong><em>'.e($copy['text']).'</em></span></a>';
        $rows = $byProduct[(int) $product['id']] ?? [];
        $planHtml .= '<section class="plans" id="'.$anchor.'"><h2>'.e($copy['title']).'</h2>';
        if ($rows === []) {
            $planHtml .= '<p class="empty">Este producto todavía no tiene planes publicados.</p>';
        } else {
            $planHtml .= '<ul>';
            foreach ($rows as $plan) {
                $cycle = $cycles[$plan['billing_cycle']] ?? (string) $plan['billing_cycle'];
                $price = money((int) $plan['price_cents']).' '.$cycle;
                if (!empty($plan['billing_unit']) && isset($plan['price_per_unit_cents']) && $plan['price_per_unit_cents'] !== null) {
                    $price = money((int) $plan['price_per_unit_cents']).' por '.$plan['billing_unit'].' '.$cycle;
                }
                $planHtml .= '<li><b>'.e($plan['name']).'</b><span>'.e($plan['plan_type']).' · '.e($price).'</span></li>';
            }
            $planHtml .= '</ul>';
        }
        $planHtml .= '</section>';
    }

    echo '<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">';
    echo '<title>WCodex · Software para operar</title>';
    echo '<meta name="description" content="WCodex diseña software para empresas. Zentra para supervisión y Manejo de armamento para el taller.">';
    echo '<style>
      :root{--ink:#f6f1e8;--gold:#d7a15a;--line:rgba(255,255,255,.16)}
      *{box-sizing:border-box} body{margin:0;color:var(--ink);background:#120e0b;font:17px/1.5 Georgia,serif}
      body{padding-bottom:36px}
      a{color:inherit} header{position:absolute;z-index:3;inset:0 0 auto 0;display:flex;justify-content:space-between;align-items:center;padding:16px 7vw}
      .mark{letter-spacing:.04em;font-weight:700;text-decoration:none}
      .enter{background:var(--gold);color:#1b130c;text-decoration:none;padding:10px 16px;border-radius:999px;font:14px/1 sans-serif}
      .stage{position:relative;height:50vh;min-height:300px;overflow:hidden;background:#120e0b}
      .slide{position:absolute;inset:0;opacity:0;transition:opacity .6s ease}
      .slide.on{opacity:1}
      .slide img,.slide video{width:100%;height:100%;object-fit:cover}
      .veil{position:absolute;inset:0;background:linear-gradient(90deg,rgba(12,9,7,.82),rgba(12,9,7,.28) 70%)}
      .copy{position:absolute;z-index:2;left:0;top:0;max-width:560px;padding:64px 7vw 0}
      .copy p.kicker{letter-spacing:.18em;text-transform:uppercase;font:11px sans-serif;color:var(--gold);margin:0}
      h1{font-size:clamp(22px,3.2vw,36px);line-height:1;margin:4px 0 6px}
      .copy p{margin:0;font-size:14px;line-height:1.35}
      .controls{position:absolute;z-index:3;left:7vw;bottom:16px;display:flex;gap:8px}
      .controls button{background:transparent;color:#fff;border:1px solid var(--line);width:36px;height:36px;border-radius:50%;cursor:pointer}
      .wrap{padding:36px 7vw 28px} h2{font-size:28px;margin:0 0 6px}
      .lead{max-width:680px;color:#d9cbb8;margin:0;font-size:15px}
      .products{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:14px;margin-top:16px}
      .product{display:block;text-decoration:none;background:#1c1612;border:1px solid var(--line);overflow:hidden}
      .product img{width:100%;height:140px;object-fit:cover;display:block}
      .product span{display:block;padding:8px 12px 10px}
      .product strong{display:block;font-size:16px;line-height:1.2} .product em{display:block;margin-top:2px;font-style:normal;color:#d9cbb8;font-size:13px;line-height:1.3}
      .plan-row{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px;margin-top:22px;align-items:start}
      .plans{margin:0;scroll-margin-top:16px} .plans h2{font-size:20px} .plans ul{list-style:none;padding:0;margin:8px 0 0;display:grid;gap:8px}
      .plans li{display:flex;flex-direction:column;gap:2px;padding:8px 10px;border:1px solid var(--line);background:#1c1612;font-size:14px}
      .plans li span{color:#d9cbb8} .empty{color:#d9cbb8;margin:8px 0 0;font-size:14px}
      .dock{position:fixed;z-index:6;left:0;right:0;bottom:0;min-height:36px;display:flex;justify-content:center;align-items:center;padding:8px 7vw;background:#0c0907;border-top:2px solid var(--gold);white-space:nowrap}
      .dock span{font:13px/1.2 sans-serif;letter-spacing:.08em;color:var(--gold)}
      @media (max-width:720px){.plan-row{grid-template-columns:1fr}}
      @media (prefers-reduced-motion:reduce){.slide{transition:none}}
    </style></head><body>';
    $panel = $signedIn ? '/index.php?p=dashboard' : '/index.php?p=login';
    $panelLabel = $signedIn ? 'Ir al panel' : 'Ingresar';
    echo '<header><a class="mark" href="/">WCodex</a><a class="enter" href="'.$panel.'">'.$panelLabel.'</a></header>';
    echo '<section class="stage" aria-roledescription="carrusel" aria-label="WCodex">';
    echo '<article class="slide on"><video autoplay muted loop playsinline poster="/media/wcodex-hero-software.jpg"><source src="/media/wcodex-hero.mp4" type="video/mp4"></video><div class="veil"></div><div class="copy"><p class="kicker">Desarrollo de software</p><h1>Software para operar la empresa.</h1><p>WCodex diseña productos que una empresa usa todos los días: supervisión, taller y la marca de cada cliente.</p></div></article>';
    echo '<article class="slide"><img src="/media/wcodex-hero-supervision.jpg" alt=""><div class="veil"></div><div class="copy"><p class="kicker">Zentra</p><h1>Supervisión, accesos y observatorio.</h1><p>La operación de la empresa de seguridad, con sus clientes y su gente, en un solo producto.</p></div></article>';
    echo '<article class="slide"><img src="/media/wcodex-hero-armory.jpg" alt=""><div class="veil"></div><div class="copy"><p class="kicker">Manejo de armamento</p><h1>El taller, con orden.</h1><p>Órdenes, clientes y licencia del taller de armería, listos para quien opera el banco de trabajo.</p></div></article>';
    echo '<div class="controls"><button type="button" data-dir="-1" aria-label="Anterior">‹</button><button type="button" data-dir="1" aria-label="Siguiente">›</button></div></section>';
    echo '<main class="wrap"><p class="kicker">Productos</p><h2>Elige por dónde empezar.</h2><p class="lead">Cada tarjeta abre los planes de ese producto. Los precios son los que ya están guardados en WCodex.</p><div class="products">'.$cardHtml.'</div><div class="plan-row">'.$planHtml.'</div></main>';
    echo '<footer class="dock"><span>WCodex Innovation Software Solution</span></footer>';
    echo '<script>
      const slides=[...document.querySelectorAll(".slide")];
      let i=0; const show=n=>{i=(n+slides.length)%slides.length; slides.forEach((s,k)=>s.classList.toggle("on",k===i));};
      document.querySelectorAll("[data-dir]").forEach(b=>b.addEventListener("click",()=>show(i+Number(b.dataset.dir))));
      if(!matchMedia("(prefers-reduced-motion: reduce)").matches){setInterval(()=>show(i+1),7000);}
    </script></body></html>';
}
