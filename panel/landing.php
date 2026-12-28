<?php

declare(strict_types=1);

/**
 * @return list<array{key: string, title: string}>
 */
function landing_product_cards(): array
{
    return [
        ['key' => 'supervision', 'title' => 'Supervisión'],
        ['key' => 'observatorio', 'title' => 'Observatorio'],
        ['key' => 'indexacion', 'title' => 'Indexación'],
        ['key' => 'armerias', 'title' => 'Armerías'],
        ['key' => 'armamento', 'title' => 'Armamento'],
        ['key' => 'control', 'title' => 'Control de armamento'],
        ['key' => 'acceso', 'title' => 'Acceso'],
    ];
}

function landing_icon(string $key): string
{
    $paths = [
        'acceso' => '<path d="M15 7a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/><path d="M4 19c1.6-3.2 4-5 8-5s6.4 1.8 8 5"/><path d="M17 11h4v8h-4"/>',
        'supervision' => '<circle cx="12" cy="12" r="3"/><path d="M4 12c2.2-4.4 5-6.5 8-6.5S17.8 7.6 20 12c-2.2 4.4-5 6.5-8 6.5S6.2 16.4 4 12Z"/>',
        'observatorio' => '<path d="M12 4v3"/><path d="M12 17v3"/><path d="M4 12h3"/><path d="M17 12h3"/><circle cx="12" cy="12" r="4"/>',
        'indexacion' => '<path d="M7 4h8l4 4v12H7z"/><path d="M15 4v4h4"/><path d="M9 12h6"/><path d="M9 16h6"/>',
        'armerias' => '<path d="M4 18h16"/><path d="M6 18V9l6-4 6 4v9"/><path d="M10 18v-5h4v5"/>',
        'armamento' => '<path d="M4 14h11l5-3v6l-5-3H4z"/><path d="M7 14v4"/><path d="M10 11V8"/>',
        'control' => '<rect x="5" y="4" width="14" height="16" rx="2"/><path d="M8 9h8"/><path d="M8 13h8"/><path d="M8 17h5"/>',
    ];
    $path = $paths[$key] ?? $paths['acceso'];

    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$path.'</svg>';
}

function page_landing(): void
{
    $signedIn = current_user();
    $slideHtml = '';
    $slideIndex = 0;
    foreach (landing_carousel_public_slides() as $slide) {
        $html = landing_carousel_slide_html($slide, $slideIndex === 0);
        if ($html === '') {
            continue;
        }
        $slideHtml .= $html;
        $slideIndex++;
    }
    $productHtml = '';
    foreach (landing_product_cards() as $card) {
        $productHtml .= '<a class="product-card" href="'.e(public_plan_url($card['key'])).'">'
            .'<span class="product-icon">'.landing_icon($card['key']).'</span>'
            .'<strong>'.e($card['title']).'</strong>'
            .'<em>Conoce más</em>'
            .'</a>';
    }

    echo '<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">';
    echo wcodex_favicon_html();
    echo '<title>WCodex · Software para operar</title>';
    echo '<meta name="description" content="WCodex diseña software para empresas. Zentra para supervisión y Manejo de armamento para el taller.">';
    echo '<style>
      :root{--ink:#f6f1e8;--gold:#d7a15a;--line:rgba(255,255,255,.16)}
      *{box-sizing:border-box} body{margin:0;color:var(--ink);background:#120e0b;font:17px/1.5 Georgia,serif}
      body{padding-bottom:56px}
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
      .wrap{padding:22px 5vw 28px}
      .section-kicker{letter-spacing:.2em;text-transform:uppercase;font:11px/1 sans-serif;color:var(--gold);margin:0 0 6px}
      .wrap h2{font-size:clamp(22px,3vw,30px);line-height:1.05;margin:0 0 8px}
      .lead{max-width:760px;color:#d9cbb8;margin:0;font-size:14px}
      .intro-block{margin:0 0 16px}
      .product-grid{display:flex;gap:10px;overflow-x:auto;padding-bottom:4px}
      .product-card{display:flex;flex:1 1 0;flex-direction:column;align-items:flex-start;gap:8px;min-width:108px;min-height:118px;padding:12px 10px;border-radius:14px;background:#f6f1e8;color:#1c1915;text-decoration:none;border:1px solid #efe4d2;box-shadow:0 8px 18px rgba(0,0,0,.22);transition:transform .2s ease,box-shadow .2s ease}
      .product-card:hover,.product-card:focus-visible{transform:translateY(-3px);box-shadow:0 12px 22px rgba(0,0,0,.3)}
      .product-icon{display:flex;align-items:center;justify-content:center;width:28px;height:28px;border-radius:8px;background:#1c1915;color:#d7a15a}
      .product-icon svg{width:16px;height:16px}
      .product-card strong{font-size:13px;line-height:1.2}
      .product-card em{margin-top:auto;font:11px/1 sans-serif;letter-spacing:.08em;text-transform:uppercase;font-style:normal;color:#8a6232}
      .dock{position:fixed;z-index:6;left:0;right:0;bottom:0;min-height:36px;display:flex;justify-content:center;align-items:center;padding:8px 7vw;background:#0c0907;border-top:2px solid var(--gold);white-space:nowrap}
      .dock span{font:13px/1.2 sans-serif;letter-spacing:.08em;color:var(--gold)}
      @media (max-width:720px){.product-card{min-width:132px}}
      @media (prefers-reduced-motion:reduce){.slide,.product-card{transition:none}}
    </style></head><body>';
    $panel = $signedIn ? '/index.php?p=dashboard' : '/index.php?p=login';
    $panelLabel = $signedIn ? 'Ir al panel' : 'Ingresar';
    echo '<header><a class="mark" href="/">WCodex</a><a class="enter" href="'.$panel.'">'.$panelLabel.'</a></header>';
    echo '<section class="stage" aria-roledescription="carrusel" aria-label="WCodex">';
    echo $slideHtml;
    echo '<div class="controls"><button type="button" data-dir="-1" aria-label="Anterior">‹</button><button type="button" data-dir="1" aria-label="Siguiente">›</button></div></section>';
    echo '<main class="wrap"><section class="intro-block"><p class="section-kicker">Cómo empezar</p><h2>Selecciona un producto o un plan</h2><p class="lead">Elige Acceso, Supervisión, Observatorio, Indexación, Armerías, Armamento o Control de armamento. Pulsa Conoce más en cualquier tarjeta para ver los planes. Cuando tengas el plan, pulsa Ingresar para continuar la compra.</p></section>';
    echo '<section class="products-block" aria-label="Productos"><div class="product-grid">'.$productHtml.'</div></section></main>';
    echo '<footer class="dock"><span>WCodex Innovation Software Solution</span></footer>';
    echo '<script>
      const slides=[...document.querySelectorAll(".slide")];
      let i=0; const show=n=>{i=(n+slides.length)%slides.length; slides.forEach((s,k)=>s.classList.toggle("on",k===i));};
      document.querySelectorAll("[data-dir]").forEach(b=>b.addEventListener("click",()=>show(i+Number(b.dataset.dir))));
      if(!matchMedia("(prefers-reduced-motion: reduce)").matches){setInterval(()=>show(i+1),7000);}
    </script></body></html>';
}
